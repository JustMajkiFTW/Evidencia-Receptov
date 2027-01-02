<?php
/**
 * Správa — Používatelia (len správca appky): nový účet, nové heslo a zmazanie; od 4.0 aj rodiny
 * (prehľad a zablokovanie). Členov svojej rodiny spravuje správca rodiny na stránke rodina.php.
 * Kategórie receptov sú od verzie 2.1 na vlastnej stránke kategorie.php.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sprava.php';
require_once __DIR__ . '/../includes/hlas.php';
require_once __DIR__ . '/../includes/kucharky.php'; // 4.0: zmazanie rodiny maže aj jej kuchárky (priečinok)
require_once __DIR__ . '/../includes/dvojfaktor.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/rozhovor.php';
require_admin();

// Hlas Varečky (3.7): ukážka hlasu Google na vypočutie (GET ?ukazka=Sulafat vráti MP3)
if (isset($_GET['ukazka'])) {
    session_write_close();
    $zvuk = hlas_ukazka((string) $_GET['ukazka']);
    if (!$zvuk['ok']) {
        http_response_code(503);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Ukážka nejde: ' . $zvuk['chyba'];
        exit;
    }
    header('Content-Type: ' . $zvuk['mime']);
    header('Content-Length: ' . strlen($zvuk['data']));
    header('Cache-Control: private, max-age=86400');
    echo $zvuk['data'];
    exit;
}

$currentUser = current_user();
$message = null;
$error = null;
// 4.0: pozerateľ je rola v rodine (rodina.php) — tu len Používateľ / Správca appky
$rodinyZapnute = rodiny_zapnute($pdo);
$rolyAppky = $rodinyZapnute ? array_intersect_key(ROLY, ['user' => 1, 'admin' => 1]) : ROLY;

function generate_temp_password(): string
{
    return bin2hex(random_bytes(5)); // 10-znakové čitateľné heslo
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Vypršala platnosť formulára, skús to znova.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'create_user') {
            $username = trim($_POST['username'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '') ?: $username;
            $role = isset($rolyAppky[$_POST['role'] ?? '']) ? (string) $_POST['role'] : 'user';
            $password = trim($_POST['password'] ?? '') ?: generate_temp_password();

            if ($username === '') {
                $error = 'Meno je povinné.';
            } elseif ($rodinyZapnute && ($chyba = rodina_limit_prekroceny($pdo, 'max_clenov'))) { // 4.0: limit členov rodiny
                $error = $chyba;
            } else {
                $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
                $check->execute([$username]);
                if ($check->fetch()) {
                    $error = 'Toto používateľské meno už existuje.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO users (username, password_hash, role, full_name) VALUES (?, ?, ?, ?)'
                    );
                    $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT), $role, $fullName]);
                    if ($rodinyZapnute && rodina_id() !== null) { // 4.0: nový účet zo Správy je v rodine správcu appky
                        $pdo->prepare("UPDATE users SET family_id = ?, rola_rodiny = 'member' WHERE id = ?")
                            ->execute([rodina_id(), (int) $pdo->lastInsertId()]);
                    }
                    $message = "Používateľ „{$username}“ vytvorený. Heslo: {$password} (pošli mu ho, appka ho už nikde nezobrazí).";
                }
            }
        } elseif ($action === 'zmen_rolu') {
            // Rola existujúceho účtu (3.8): Používateľ / Pozerateľ / Admin. Platí hneď, aj bez odhlásenia.
            $userId = (int) ($_POST['user_id'] ?? 0);
            $novaRola = (string) ($_POST['role'] ?? '');
            $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
            $roleStmt->execute([$userId]);
            $staraRola = $roleStmt->fetchColumn();
            $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
            if (!isset($rolyAppky[$novaRola]) || $staraRola === false) {
                $error = 'Vyber jednu z rolí.';
            } elseif ($userId === $currentUser['id']) {
                $error = 'Vlastnú rolu si zmeniť nemôžeš (aby si si nezobral Správu).';
            } elseif ($staraRola === 'admin' && $novaRola !== 'admin' && $adminCount <= 1) {
                $error = 'Posledný administrátor musí ostať administrátorom.';
            } else {
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$novaRola, $userId]);
                $message = 'Rola zmenená na ' . rola_nazov($novaRola) . '.';
            }
        } elseif ($action === 'uzivatel_rozhovor') { // 4.5
            $povolit = !empty($_POST['povolit']);
            rozhovor_povol($pdo, 'users', (int) ($_POST['user_id'] ?? 0), $povolit);
            $message = $povolit ? 'Používateľ má povolený Rozhovor.' : 'Rozhovor je pre používateľa vypnutý.';
        } elseif ($action === 'vypni_dvojfaktor') { // 4.1: stratený telefón či nedostupný e-mail
            dvojfaktor_vypni($pdo, (int) ($_POST['user_id'] ?? 0));
            $message = 'Dvojité overenie je vypnuté.';
        } elseif ($action === 'reset_password') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            $newPassword = trim($_POST['new_password'] ?? '') ?: generate_temp_password();
            $stmt = $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            // Nové heslo odhlási používateľa zo všetkých zapamätaných zariadení.
            remember_forget_user($pdo, $userId);
            // 3.21: zmena hesla odhlási aj otvorené prihlásenia (auth_obnov_rolu) — admina,
            // ktorý mení heslo sám sebe, ale nechá prihláseného na tomto zariadení.
            if ($userId === (int) $currentUser['id']) {
                unset($_SESSION['auth_heslo']);
            }
            $message = "Nové heslo nastavené: {$newPassword}";
        } elseif ($action === 'hlas_vyber') {
            $hlas = (string) ($_POST['hlas'] ?? '');
            if (hlas_uloz_volbu($hlas)) {
                $message = 'Varečka bude hovoriť hlasom ' . $hlas . '. Pozdrav a sprievodca sa novým hlasom pripravia pri ďalšom otvorení appky.';
            } else {
                $error = isset(HLAS_GOOGLE_ZENSKE[$hlas])
                    ? 'Hlas sa nepodarilo uložiť — appka nemôže zapisovať do priečinka includes/cache/hlas na serveri.'
                    : 'Vyber jeden z hlasov.';
            }
        } elseif ($action === 'delete_user') {
            $userId = (int) ($_POST['user_id'] ?? 0);
            if ($userId === $currentUser['id']) {
                $error = 'Nemôžeš zmazať sám seba.';
            } else {
                $countStmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'");
                $adminCount = (int) $countStmt->fetchColumn();
                $roleStmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
                $roleStmt->execute([$userId]);
                $targetRole = $roleStmt->fetchColumn();
                if ($targetRole === 'admin' && $adminCount <= 1) {
                    $error = 'Nemôžeš zmazať posledného administrátora.';
                } else {
                    // 3.23: aj jeho prihlásenia, odtlačky, záznamy AI a pokusy o prihlásenie
                    $jehoRodina = $rodinyZapnute ? $pdo->query('SELECT family_id FROM users WHERE id = ' . $userId)->fetchColumn() : null;
                    zmaz_pouzivatela($pdo, $userId);
                    $rodinaZmazana = false;
                    if ($jehoRodina) { // 4.0: prázdna rodina sa zmaže, rodina bez správcu dostane nového
                        rodina_po_odchode($pdo, (int) $jehoRodina);
                        $rodinaZmazana = !rodina_info($pdo, (int) $jehoRodina);
                    }
                    $message = $rodinaZmazana
                        ? 'Používateľ zmazaný. Bol posledný v rodine, preto sa zmazala aj celá rodina s receptami.'
                        : 'Používateľ zmazaný aj s prihláseniami a záznamami o použití AI. Recepty a história varenia ostali bez mena.';
                }
            }
        }
    }
}

$users = $pdo->query($rodinyZapnute
    ? 'SELECT u.id, u.username, u.full_name, u.role, u.created_at, u.rola_rodiny, u.family_id, r.nazov AS rodina
       FROM users u LEFT JOIN rodiny r ON r.id = u.family_id ORDER BY r.nazov IS NULL, r.nazov, u.id'
    : 'SELECT id, username, full_name, role, created_at FROM users ORDER BY id')->fetchAll();

// 4.0: koľko členov má rodina — pri poslednom členovi upozorní, že sa zmaže celá rodina
$clenovRodiny = array_count_values(array_map('strval', array_filter(array_column($users, 'family_id'))));
$sDvojfaktorom = dvojfaktor_dostupny($pdo) // 4.1: komu sa dá dvojité overenie vypnúť
    ? array_flip(array_map('intval', $pdo->query('SELECT id FROM users WHERE dvojfaktor IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN)))
    : [];
$credCounts = [];
foreach ($pdo->query('SELECT user_id, COUNT(*) c FROM webauthn_credentials GROUP BY user_id') as $row) {
    $credCounts[$row['user_id']] = (int) $row['c'];
}

// Upozornenia (3.3): na koľkých zariadeniach ich kto má zapnuté — kto má 0, toho treba poprosiť o zapnutie.
$pushCounts = [];
foreach ($pdo->query('SELECT user_id, COUNT(*) c FROM push_subscriptions GROUP BY user_id') as $row) {
    $pushCounts[$row['user_id']] = (int) $row['c'];
}

/** „upozornenia vypnuté", „upozornenia na 1 zariadení", „upozornenia na 3 zariadeniach" */
function upozornenia_text(int $pocet): string
{
    return $pocet === 0 ? 'upozornenia vypnuté' : 'upozornenia na ' . $pocet . ' ' . ($pocet === 1 ? 'zariadení' : 'zariadeniach');
}

/** „bez odtlačku", „odtlačok na 1 zariadení", „odtlačok na 3 zariadeniach" */
function odtlacok_text(int $pocet): string
{
    return $pocet === 0 ? 'bez odtlačku' : 'odtlačok na ' . $pocet . ' ' . ($pocet === 1 ? 'zariadení' : 'zariadeniach');
}

/** Iniciály do krúžku: „Eva Čambáliková" → „EČ", „dedo" → „D". */
function inicialy(string $meno): string
{
    $vysledok = '';
    foreach (preg_split('/\s+/u', trim($meno)) ?: [] as $slovo) {
        if ($slovo !== '' && mb_strlen($vysledok) < 2) {
            $vysledok .= mb_strtoupper(mb_substr($slovo, 0, 1));
        }
    }
    return $vysledok;
}

// 4.5: komu je povolený Rozhovor (jemu samému alebo celej rodine)
$rozhovorZapnuty = ai_env('ROZHOVOR') === '1' && rozhovor_stlpce($pdo);
$idPovolenych = static fn(string $sql): array => array_flip(array_map('intval', $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN)));
$rozhovorOsobne = $rozhovorZapnuty ? $idPovolenych('SELECT id FROM users WHERE rozhovor_povoleny = 1') : [];
$rozhovorRodiny = $rozhovorZapnuty ? $idPovolenych('SELECT id FROM rodiny WHERE rozhovor_povoleny = 1') : [];

$csrfToken = csrf_token();
sprava_zaciatok($pdo, 'pouzivatelia', 'Používatelia');
?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="sprava-mriezka">
        <section aria-labelledby="pouzivateliaNadpis">
            <h2 class="sprava-nadpis" id="pouzivateliaNadpis">Účty v appke <span class="sprava-pocet"><?= count($users) ?></span></h2>
            <ul class="sprava-zoznam">
                <?php foreach ($users as $u):
                    $meno = trim((string) $u['full_name']) ?: $u['username'];
                    $jaSam = (int) $u['id'] === $currentUser['id'];
                    $vytvoreny = strtotime((string) $u['created_at']); ?>
                    <li class="sprava-polozka sprava-pouzivatel">
                        <div class="sprava-pouzivatel-hlava">
                            <span class="sprava-inicialy" aria-hidden="true"><?= htmlspecialchars(inicialy($meno)) ?></span>
                            <div class="sprava-pouzivatel-info">
                                <div class="sprava-pouzivatel-meno">
                                    <?= htmlspecialchars($meno) ?>
                                    <span class="sprava-odznak<?= $u['role'] === 'admin' ? ' je-admin' : ($u['role'] === 'viewer' ? ' je-pozeratel' : '') ?>"><?= htmlspecialchars(rola_nazov($u['role'])) ?></span>
                                    <?php if ($jaSam): ?><span class="sprava-odznak je-ty">Ty</span><?php endif; ?>
                                    <?php $cezRodinu = isset($rozhovorRodiny[(int) ($u['family_id'] ?? 0)]);
                                        $osobne = isset($rozhovorOsobne[(int) $u['id']]); ?>
                                    <?php if ($rozhovorZapnuty && $u['role'] !== 'admin' && ($cezRodinu || $osobne)): ?><span class="sprava-odznak je-ty"><?= $cezRodinu ? 'Rozhovor cez rodinu' : 'Rozhovor' ?></span><?php endif; ?>
                                </div>
                                <div class="sprava-pouzivatel-detail">
                                    Prihlasovacie meno <strong><?= htmlspecialchars($u['username']) ?></strong>
                                    <?php if ($rodinyZapnute): ?>· <?= !empty($u['rodina']) ? 'rodina <strong translate="no">' . htmlspecialchars($u['rodina']) . '</strong> (' . htmlspecialchars(rola_rodiny_nazov($u['rola_rodiny'])) . ')' : 'bez rodiny' ?><?php endif; ?>
                                    · <?= odtlacok_text((int) ($credCounts[$u['id']] ?? 0)) ?>
                                    · <?php $pocetPush = (int) ($pushCounts[$u['id']] ?? 0); ?><span class="<?= $pocetPush === 0 ? 'sprava-varovanie' : '' ?>"><i class="bi <?= $pocetPush === 0 ? 'bi-bell-slash' : 'bi-bell' ?>" aria-hidden="true"></i> <?= upozornenia_text($pocetPush) ?></span><?= $vytvoreny ? ' · od ' . str_replace(' ', "\u{00A0}", date('j. n. Y', $vytvoreny)) : '' ?>
                                </div>
                            </div>
                        </div>
                        <div class="sprava-akcie">
                            <?php if ($rozhovorZapnuty && $u['role'] !== 'admin'): // správca appky ho má vždy ?>
                            <form method="post">
                                <input type="hidden" name="action" value="uzivatel_rozhovor">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <input type="hidden" name="povolit" value="<?= $osobne ? '' : '1' ?>">
                                <button type="submit" class="btn sprava-tlacidlo <?= $osobne ? 'sprava-vedlajsie' : 'sprava-hlavne' ?>"><i class="bi bi-soundwave" aria-hidden="true"></i><?= $osobne ? 'Vypnúť Rozhovor' : 'Povoliť Rozhovor' ?><span class="visually-hidden"> pre <?= htmlspecialchars($meno) ?></span></button>
                            </form>
                            <?php endif; ?>
                            <?php if (isset($sDvojfaktorom[(int) $u['id']])): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="vypni_dvojfaktor">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-shield-slash" aria-hidden="true"></i>Vypnúť dvojité overenie<span class="visually-hidden"> pre <?= htmlspecialchars($meno) ?></span></button>
                            </form>
                            <?php endif; ?>
                            <details class="sprava-rozbal">
                                <summary class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-key" aria-hidden="true"></i>Nové heslo</summary>
                                <form method="post" class="sprava-rozbal-form">
                                    <input type="hidden" name="action" value="reset_password">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <label class="form-label" for="heslo-<?= (int) $u['id'] ?>">Nové heslo pre <?= htmlspecialchars($meno) ?></label>
                                    <input type="text" name="new_password" id="heslo-<?= (int) $u['id'] ?>" class="form-control"
                                           autocomplete="new-password" autocapitalize="none" spellcheck="false"
                                           placeholder="Prázdne = appka vygeneruje">
                                    <div class="sprava-pomoc">Používateľ sa odhlási zo všetkých zariadení a prihlási sa novým heslom.</div>
                                    <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-check-lg" aria-hidden="true"></i>Nastaviť heslo</button>
                                </form>
                            </details>
                            <?php if (!$jaSam): ?>
                            <details class="sprava-rozbal">
                                <summary class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-person-gear" aria-hidden="true"></i>Rola</summary>
                                <form method="post" class="sprava-rozbal-form">
                                    <input type="hidden" name="action" value="zmen_rolu">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <label class="form-label" for="rola-<?= (int) $u['id'] ?>">Rola pre <?= htmlspecialchars($meno) ?></label>
                                    <select name="role" id="rola-<?= (int) $u['id'] ?>" class="form-select">
                                        <?php foreach ($rolyAppky as $kluc => $nazov): ?>
                                        <option value="<?= $kluc ?>"<?= $u['role'] === $kluc ? ' selected' : '' ?>><?= htmlspecialchars(ROLY_POPIS[$kluc]) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="sprava-pomoc"><?= $rodinyZapnute ? 'Správca appky má Správu: AI hlas, suroviny, weby a rodiny. Pozerateľa nastavuje správca rodiny v časti Rodina.' : 'Pozerateľ appku a recepty len pozerá — nič nepridá, neupraví ani neohodnotí.' ?> Zmena platí hneď.</div>
                                    <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-check-lg" aria-hidden="true"></i>Uložiť rolu</button>
                                </form>
                            </details>
                            <?php $poslednyVRodine = !empty($u['family_id']) && ($clenovRodiny[(string) $u['family_id']] ?? 0) === 1; ?>
                            <form method="post" onsubmit="return confirm('Naozaj zmazať používateľa <?= htmlspecialchars(addslashes($meno), ENT_QUOTES) ?>?<?= $poslednyVRodine ? ' Je posledný v rodine — zmaže sa aj celá rodina s receptami.' : '' ?>');">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <button type="submit" class="btn sprava-tlacidlo sprava-zmazat" title="Zmazať používateľa">
                                    <i class="bi bi-trash" aria-hidden="true"></i><span class="sprava-skryt-pc">Zmazať</span>
                                    <span class="visually-hidden"> používateľa <?= htmlspecialchars($meno) ?></span>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <!-- 4.0: karty vpravo v jednom stĺpci a na pevno (nelepia sa pri scrollovaní, je ich viac) -->
        <div class="sprava-stlpec">
        <section class="sprava-karta" aria-labelledby="novyNadpis">
            <h2 class="sprava-karta-nadpis" id="novyNadpis"><i class="bi bi-person-plus" aria-hidden="true"></i>Pridať používateľa</h2>
            <p class="sprava-popis"><?= $rodinyZapnute ? 'Ľudia sa vedia zaregistrovať aj sami. Účet vytvorený tu bude v tvojej rodine.' : 'Verejná registrácia nie je, účty vytváraš tu.' ?> Heslo mu potom pošli, appka ho ukáže len raz.</p>
            <form method="post" class="sprava-formular">
                <input type="hidden" name="action" value="create_user">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <div>
                    <label class="form-label" for="novyMeno">Prihlasovacie meno</label>
                    <input type="text" name="username" id="novyMeno" class="form-control" required
                           autocomplete="off" autocapitalize="none" spellcheck="false" placeholder="napr. mama">
                </div>
                <div>
                    <label class="form-label" for="novyCele">Celé meno <span class="sprava-nepovinne">(nepovinné)</span></label>
                    <input type="text" name="full_name" id="novyCele" class="form-control" autocomplete="off" placeholder="napr. Eva Nováková">
                </div>
                <div>
                    <label class="form-label" for="novyRola">Rola</label>
                    <select name="role" id="novyRola" class="form-select">
                        <?php foreach ($rolyAppky as $kluc => $nazov): ?>
                        <option value="<?= $kluc ?>"><?= htmlspecialchars(ROLY_POPIS[$kluc]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="novyHeslo">Heslo <span class="sprava-nepovinne">(nepovinné)</span></label>
                    <input type="text" name="password" id="novyHeslo" class="form-control" autocomplete="new-password"
                           autocapitalize="none" spellcheck="false" placeholder="Prázdne = appka vygeneruje">
                </div>
                <button type="submit" class="btn sprava-tlacidlo sprava-hlavne sprava-formular-odoslat">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>Vytvoriť používateľa
                </button>
            </form>
        </section>

        <?php if ($rodinyZapnute): ?>
        <!-- 4.0: rodiny, ich limity a zablokovanie sú na vlastnej stránke Správa → Rodiny -->
        <section class="sprava-karta" aria-labelledby="rodinyNadpis">
            <h2 class="sprava-karta-nadpis" id="rodinyNadpis"><i class="bi bi-house-heart" aria-hidden="true"></i>Rodiny</h2>
            <p class="sprava-popis">Všetky rodiny, ich limity AI, receptov, kuchárok a členov a zablokovanie.</p>
            <a href="rodiny.php" class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-chevron-right" aria-hidden="true"></i>Otvoriť Rodiny</a>
        </section>
        <?php endif; ?>

        <!-- Hlas Varečky (3.7): ženské hlasy Google Chirp 3 HD, ukážka na vypočutie a výber pre celú appku -->
        <section class="sprava-karta" aria-labelledby="hlasNadpis">
            <h2 class="sprava-karta-nadpis" id="hlasNadpis"><i class="bi bi-stars" aria-hidden="true"></i>Hlas Varečky</h2>
            <?php if (ai_env('HLAS_GOOGLE_API_KEY') === ''): ?>
            <p class="sprava-popis">Výber hlasu ide s Google Cloud Text-to-Speech — v <code>.env</code> chýba <code>HLAS_GOOGLE_API_KEY</code>.
                Bez neho hovorí Varečka hlasom Gemini (<code>HLAS_GEMINI</code>).</p>
            <?php else: $vybrany = hlas_volba() ?? (preg_match('/Chirp3-HD-(\w+)$/', hlas_google_meno(), $m) ? $m[1] : 'Kore'); ?>
            <p class="sprava-popis">Ťukni na ▶ a vypočuj si ukážku. Vybraný hlas platí pre všetkých v appke.</p>
            <form method="post" class="sprava-hlasy">
                <input type="hidden" name="action" value="hlas_vyber">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                <?php foreach (HLAS_GOOGLE_ZENSKE as $hlas => $popis): ?>
                <div class="sprava-hlas">
                    <input class="form-check-input" type="radio" name="hlas" id="hlas-<?= $hlas ?>" value="<?= $hlas ?>"<?= $hlas === $vybrany ? ' checked' : '' ?>>
                    <label class="sprava-hlas-meno" for="hlas-<?= $hlas ?>"><strong><?= $hlas ?></strong><small><?= htmlspecialchars($popis) ?></small></label>
                    <button type="button" class="btn sprava-tlacidlo sprava-vedlajsie sprava-hlas-ukazka" data-hlas="<?= $hlas ?>" aria-label="Vypočuť hlas <?= $hlas ?>">
                        <i class="bi bi-play-fill" aria-hidden="true"></i>
                    </button>
                </div>
                <?php endforeach; ?>
                <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-check-lg" aria-hidden="true"></i>Použiť vybraný hlas</button>
            </form>
            <script>
            (function () {
                const prehravac = new Audio();
                prehravac.setAttribute('playsinline', '');
                document.querySelectorAll('.sprava-hlas-ukazka').forEach((btn) => btn.addEventListener('click', () => {
                    document.querySelectorAll('.sprava-hlas-ukazka i').forEach((i) => { i.className = 'bi bi-play-fill'; });
                    btn.querySelector('i').className = 'bi bi-hourglass-split';
                    prehravac.src = '?ukazka=' + encodeURIComponent(btn.dataset.hlas);
                    prehravac.onplaying = () => { btn.querySelector('i').className = 'bi bi-volume-up-fill'; };
                    prehravac.onended = prehravac.onerror = () => { btn.querySelector('i').className = 'bi bi-play-fill'; };
                    prehravac.play().catch(() => { btn.querySelector('i').className = 'bi bi-play-fill'; });
                    const radio = document.getElementById('hlas-' + btn.dataset.hlas);
                    if (radio) radio.checked = true;
                }));
            })();
            </script>
            <?php endif; ?>
        </section>
        </div>
    </div>
<?php sprava_koniec($pdo); ?>
</body>
</html>
