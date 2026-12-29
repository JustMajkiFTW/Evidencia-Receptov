<?php
/**
 * Môj účet (4.0): prihlasovacie meno, e-mail, rodina, stiahnutie údajov a zmazanie
 * vlastného účtu (GDPR čl. 17). Zmazanie potvrdí heslom. Jediný správca rodiny s ďalšími
 * členmi ani jediný správca appky sa zmazať nemôže (ucet_zmazanie_prekazka).
 */
const APP_BEZ_RODINY = true;
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/kucharky.php'; // 4.0: posledný člen — zmaže sa aj kuchárka rodiny (priečinok)
require_once __DIR__ . '/includes/dvojfaktor.php';

require_login();
enforce_session_idle_timeout();

$userId = (int) get_current_user_id($pdo);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$ja = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

/** 4.5: overenie hesla s tou istou brzdou pokusov ako pri prihlásení. Vráti chybu, alebo null. */
function ucet_heslo_chyba(PDO $pdo, array $ja, string $zleHeslo): ?string
{
    if (login_is_throttled($pdo, (string) ($ja['username'] ?? ''))) {
        return 'Priveľa pokusov. Skús to o hodinu.';
    }
    if (attempt_password_login($pdo, (string) ($ja['username'] ?? ''), (string) ($_POST['heslo'] ?? '')) === null) {
        return $zleHeslo;
    }
    unset($_SESSION['auth_heslo']); // overenie mohlo heslo prehashovať — inak by človeka odhlásilo
    return null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcia'] ?? '') === 'zmazat') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif (($chybaHesla = ucet_heslo_chyba($pdo, $ja, 'Heslo nesedí. Účet ostal.')) !== null) {
        stranka_hlaska($chybaHesla, 'danger');
    } elseif (empty($_POST['potvrdenie'])) {
        stranka_hlaska('Zaškrtni, že chceš účet naozaj zmazať.', 'danger');
    } else {
        $v = ucet_zmaz($pdo, $userId);
        if ($v['success']) {
            logout_user();
            header('Location: login.php?zmazany=1');
            exit;
        }
        stranka_hlaska($v['error'], 'danger');
    }
    header('Location: ucet.php');
    exit;
}

/** 4.1: uloží e-mail a zruší odkazy na obnovu hesla poslané na starý. */
function ucet_uloz_email(PDO $pdo, int $userId, string $email): void
{
    try {
        $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, $userId]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') {
            throw $e;
        }
        stranka_hlaska('Tento e-mail už niekto používa.', 'danger');
        return;
    }
    try {
        $pdo->prepare('DELETE FROM heslo_obnova WHERE user_id = ?')->execute([$userId]);
    } catch (Throwable) {
        // bez sql/migracia-4.1.sql
    }
    stranka_hlaska('E-mail je uložený.');
}

// 4.1: e-mail na obnovu hesla — účty spred registrácie ho nemajú. Mení sa len so správnym heslom.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcia'] ?? '') === 'email') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif (($chybaHesla = ucet_heslo_chyba($pdo, $ja, 'Heslo nesedí. E-mail ostal.')) !== null) {
        stranka_hlaska($chybaHesla, 'danger');
    } elseif (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        stranka_hlaska('E-mail nie je platný.', 'danger');
    } else {
        // Pri overení e-mailom by preklep účet zamkol — nová adresa platí až po kóde, ktorý na ňu príde.
        if (($ja['dvojfaktor'] ?? '') === 'email' && mail_zapnuty() && $email !== ($ja['email'] ?? '')) {
            $novy = ['id' => $userId, 'sposob' => 'novy_email', 'email' => $email];
            $chybaKodu = dvojfaktor_posli_kod($pdo, array_merge($ja, ['email' => $email]), $novy);
            if ($chybaKodu === null) {
                $_SESSION['df_nastavenie'] = $novy;
                header('Location: ucet.php#dvojite');
                exit;
            }
            stranka_hlaska($chybaKodu, 'danger');
        } else {
            ucet_uloz_email($pdo, $userId, $email);
        }
    }
    header('Location: ucet.php');
    exit;
}

// 4.1: dvojité overenie. Zapne sa až po správnom kóde — tak sa nikto nezamkne preklepom v e-maile
// alebo nedokončeným nastavením appky.
$dfAkcia = (string) ($_POST['akcia'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST' && str_starts_with($dfAkcia, 'df_') && dvojfaktor_dostupny($pdo)) {
    $nastavenie = $_SESSION['df_nastavenie'] ?? null;
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif ($dfAkcia === 'df_zrus') {
        unset($_SESSION['df_nastavenie']);
    } elseif ($dfAkcia === 'df_potvrd' && $nastavenie && $nastavenie['id'] === $userId) {
        $kod = preg_replace('/\s+/', '', (string) ($_POST['kod'] ?? '')) ?? '';
        $krok = $nastavenie['sposob'] === 'appka' ? totp_over($nastavenie['tajomstvo'], $kod) : null;
        if ($nastavenie['sposob'] === 'novy_email' && dvojfaktor_mail_kod_sedi($nastavenie, $kod)) {
            unset($_SESSION['df_nastavenie']);
            ucet_uloz_email($pdo, $userId, $nastavenie['email']);
        } elseif ($krok !== null || ($nastavenie['sposob'] === 'email' && dvojfaktor_mail_kod_sedi($nastavenie, $kod))) {
            dvojfaktor_zapni($pdo, $userId, $nastavenie['sposob'], $nastavenie['tajomstvo'] ?? null, $krok);
            unset($_SESSION['df_nastavenie']);
            stranka_hlaska('Dvojité overenie je zapnuté. Pri ďalšom prihlásení sa bude pýtať kód, aj na zapamätaných zariadeniach.');
        } else {
            $_SESSION['df_nastavenie']['pokusy'] = ($nastavenie['pokusy'] ?? 0) + 1;
            if ($_SESSION['df_nastavenie']['pokusy'] >= DF_POKUSY) {
                unset($_SESSION['df_nastavenie']);
            }
            stranka_hlaska('Kód nesedí.', 'danger');
        }
    } elseif (($chybaHesla = ucet_heslo_chyba($pdo, $ja, 'Heslo nesedí.')) !== null) {
        stranka_hlaska($chybaHesla, 'danger');
    } elseif ($dfAkcia === 'df_vypni') {
        dvojfaktor_vypni($pdo, $userId);
        unset($_SESSION['df_nastavenie']);
        stranka_hlaska('Dvojité overenie je vypnuté.');
    } elseif ($dfAkcia === 'df_appka') {
        $_SESSION['df_nastavenie'] = ['id' => $userId, 'sposob' => 'appka', 'tajomstvo' => totp_tajomstvo_nove()];
    } elseif ($dfAkcia === 'df_email') {
        $novy = ['id' => $userId, 'sposob' => 'email'];
        $chybaKodu = dvojfaktor_posli_kod($pdo, $ja, $novy);
        if ($chybaKodu === null) {
            $_SESSION['df_nastavenie'] = $novy;
        } else {
            stranka_hlaska($chybaKodu, 'danger');
        }
    }
    header('Location: ucet.php#dvojite');
    exit;
}

$dfZapnute = $ja['dvojfaktor'] ?? null;
$dfNastavenie = ($_SESSION['df_nastavenie']['id'] ?? null) === $userId ? $_SESSION['df_nastavenie'] : null;

$hlaska = stranka_hlaska();
$rodina = rodiny_zapnute($pdo) && !empty($ja['family_id']) ? rodina_info($pdo, (int) $ja['family_id']) : null;
$prekazka = ucet_zmazanie_prekazka($pdo, $userId);
$poslednyVRodine = $rodina && count(rodina_clenovia($pdo, (int) $rodina['id'])) === 1;

$doAppky = $rodina || !rodiny_zapnute($pdo);
stranka_zaciatok('Môj účet', $doAppky ? 'index.php' : 'rodina.php', $doAppky ? 'Späť do appky' : 'Späť na Rodinu');
stranka_vypis_hlasku($hlaska);
?>
    <ul class="sukromie-zoznam ucet-udaje">
        <li><span>Prihlasovacie meno:</span> <b translate="no"><?= htmlspecialchars((string) ($ja['username'] ?? '')) ?></b></li>
        <?php if (!empty($ja['email'])): ?><li><span>E-mail:</span> <b translate="no"><?= htmlspecialchars((string) $ja['email']) ?></b></li><?php endif; ?>
        <?php if ($rodina): ?><li><span>Rodina:</span> <b translate="no"><?= htmlspecialchars($rodina['nazov']) ?></b></li><?php endif; ?>
    </ul>

    <a href="moje-udaje.php" class="btn btn-primary btn-lg sukromie-tlacidlo" download>
        <i class="bi bi-download me-2" aria-hidden="true"></i>Stiahnuť moje údaje
    </a>

    <?php if (array_key_exists('email', $ja)): ?>
    <h2>Môj e-mail</h2>
    <p>Slúži na obnovu zabudnutého hesla. Nikto z rodiny ho nevidí.</p>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="akcia" value="email">
        <label class="form-label" for="ucetEmail">E-mail</label>
        <input type="email" class="form-control form-control-lg mb-3" id="ucetEmail" name="email" required maxlength="190" autocomplete="email" value="<?= htmlspecialchars((string) ($ja['email'] ?? '')) ?>">
        <label class="form-label" for="ucetEmailHeslo">Na potvrdenie napíš svoje heslo</label>
        <input type="password" class="form-control form-control-lg mb-3" id="ucetEmailHeslo" name="heslo" required autocomplete="current-password">
        <button type="submit" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-envelope me-2" aria-hidden="true"></i>Uložiť e-mail
        </button>
    </form>
    <?php endif; ?>

    <?php if (array_key_exists('dvojfaktor', $ja)): ?>
    <h2 id="dvojite">Dvojité overenie</h2>
    <?php if ($dfNastavenie): ?>
        <?php if ($dfNastavenie['sposob'] === 'appka'): ?>
        <p>V overovacej appke (napríklad Google Authenticator) pridaj účet.</p>
        <p><b>Máš otvorený počítač?</b> Odfoť v overovacej appke v telefóne tento QR kód.</p>
        <?php // 4.1.1: QR kód kreslí prehliadač (qrcode.js), tajný kľúč nikam neodchádza ?>
        <div id="dfQr" class="bg-white rounded-4 p-2 mx-auto mb-3" style="max-width:260px" role="img" aria-label="QR kód pre overovaciu appku"
             data-odkaz="<?= htmlspecialchars(totp_odkaz($dfNastavenie['tajomstvo'], (string) $ja['username'])) ?>"></div>
        <p><b>Si na telefóne?</b> Ťukni na tlačidlo.</p>
        <p><a class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo" href="<?= htmlspecialchars(totp_odkaz($dfNastavenie['tajomstvo'], (string) $ja['username'])) ?>">Otvoriť overovaciu appku</a></p>
        <p>Keď to nejde, v appke vyber zadanie kľúča a vlož tento:</p>
        <p class="fs-4 text-break" translate="no"><code id="dfKluc"><?= htmlspecialchars(trim(chunk_split($dfNastavenie['tajomstvo'], 4, ' '))) ?></code></p>
        <p><button type="button" id="dfKopirovat" class="btn btn-outline-secondary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-clipboard me-2" aria-hidden="true"></i><span>Skopírovať kľúč</span>
        </button></p>
        <p>Potom sem napíš kód, ktorý appka ukáže.</p>
        <script src="qrcode.js?v=1.4.4"></script>
        <script>
        (function () {
            const box = document.getElementById('dfQr');
            const qr = qrcode(0, 'M');
            qr.addData(box.dataset.odkaz);
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 4, margin: 16, scalable: true });

            const tlacidlo = document.getElementById('dfKopirovat');
            tlacidlo.addEventListener('click', async () => {
                const kluc = document.getElementById('dfKluc').textContent.replace(/\s+/g, '');
                let ok = true;
                try {
                    await navigator.clipboard.writeText(kluc);
                } catch (e) { // bez HTTPS schránka nie je — starší spôsob
                    const t = document.createElement('textarea');
                    t.value = kluc;
                    document.body.appendChild(t);
                    t.select();
                    ok = document.execCommand('copy');
                    t.remove();
                }
                tlacidlo.querySelector('span').textContent = ok ? 'Skopírované' : 'Nepodarilo sa, prepíš ručne';
            });
        })();
        </script>
        <?php else: ?>
        <p><?= $dfNastavenie['sposob'] === 'novy_email' ? 'Poslali sme kód na nový e-mail. Kým ho nenapíšeš, platí starý.' : 'Poslali sme kód na tvoj e-mail. Napíš ho sem.' ?></p>
        <?php endif; ?>
        <form method="post" class="stranka-formular">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="akcia" value="df_potvrd">
            <label class="form-label" for="dfKod">Kód</label>
            <input type="text" class="form-control form-control-lg mb-3 text-center fs-2" id="dfKod" name="kod" required inputmode="numeric" autocomplete="one-time-code" maxlength="7">
            <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo"><?= $dfNastavenie['sposob'] === 'novy_email' ? 'Potvrdiť e-mail' : 'Potvrdiť a zapnúť' ?></button>
        </form>
        <form method="post" class="stranka-formular mt-2">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <input type="hidden" name="akcia" value="df_zrus">
            <button type="submit" class="btn btn-outline-secondary btn-lg w-100 sukromie-tlacidlo">Zrušiť</button>
        </form>
    <?php else: ?>
        <?php if ($dfZapnute === 'email'): ?>
        <p><b>Zapnuté: kód e-mailom.</b> Pri prihlásení heslom príde kód na tvoj e-mail.</p>
        <?php elseif ($dfZapnute === 'appka'): ?>
        <p><b>Zapnuté: overovacia appka.</b> Keď ju nemáš po ruke, pri prihlásení si vieš dať poslať kód e-mailom.</p>
        <?php else: ?>
        <p>Vypnuté. Po zapnutí appka pri prihlásení heslom vypýta ešte kód. Odtlačok a Face ID kód nepýtajú.</p>
        <?php endif; ?>
        <form method="post" class="stranka-formular">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
            <label class="form-label" for="dfHeslo">Na potvrdenie napíš svoje heslo</label>
            <input type="password" class="form-control form-control-lg mb-3" id="dfHeslo" name="heslo" required autocomplete="current-password">
            <?php if ($dfZapnute === null && dvojfaktor_mail_ide($ja)): ?>
            <button type="submit" name="akcia" value="df_email" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo mb-2">
                <i class="bi bi-envelope me-2" aria-hidden="true"></i>Zapnúť kód e-mailom
            </button>
            <?php elseif ($dfZapnute === null): ?>
            <p>Kód e-mailom sa dá zapnúť, keď máš vyplnený e-mail a appka vie posielať maily.</p>
            <?php endif; ?>
            <?php if ($dfZapnute !== 'appka'): ?>
            <button type="submit" name="akcia" value="df_appka" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo mb-2">
                <i class="bi bi-phone me-2" aria-hidden="true"></i>Pridať overovaciu appku
            </button>
            <?php endif; ?>
            <?php if ($dfZapnute !== null): ?>
            <button type="submit" name="akcia" value="df_vypni" class="btn btn-outline-danger btn-lg w-100 sukromie-tlacidlo">Vypnúť dvojité overenie</button>
            <?php endif; ?>
        </form>
    <?php endif; ?>
    <?php endif; ?>

    <h2>Zmazať môj účet</h2>
    <?php if ($prekazka !== null): ?>
    <p><?= htmlspecialchars($prekazka) ?></p>
    <?php else: ?>
    <p>Appka zmaže tvoj účet, prihlásenia, odtlačky, odber upozornení a záznamy o použití AI. Vrátiť sa to nedá.</p>
    <?php if ($poslednyVRodine): ?>
    <p><b>Si posledný člen rodiny. Zmaže sa aj celá rodina so všetkými receptami, fotkami, nákupom a objednávkami.</b></p>
    <?php elseif ($rodina): ?>
    <p>Recepty a história varenia ostanú rodine, už bez tvojho mena.</p>
    <?php endif; ?>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="akcia" value="zmazat">
        <label class="form-label" for="ucetHeslo">Na potvrdenie napíš svoje heslo</label>
        <input type="password" class="form-control form-control-lg mb-3" id="ucetHeslo" name="heslo" required autocomplete="current-password">
        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="potvrdenie" value="1" id="ucetPotvrdenie" required>
            <label class="form-check-label" for="ucetPotvrdenie">Áno, chcem účet natrvalo zmazať</label>
        </div>
        <button type="submit" class="btn btn-danger btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-trash me-2" aria-hidden="true"></i>Zmazať účet
        </button>
    </form>
    <?php endif; ?>
<?php
stranka_koniec();
