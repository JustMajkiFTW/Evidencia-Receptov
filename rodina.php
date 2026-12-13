<?php
/**
 * Rodina (4.0): bez rodiny — založiť novú alebo sa pripojiť pozývacím kódom;
 * v rodine — názov, členovia a pozvánka. Správca rodiny (family_admin) vidí pozývací
 * kód a odkaz, vie vygenerovať nový kód, zmeniť rolu člena a vyhodiť člena.
 * Nastavenia celej appky (AI, suroviny, weby) má len správca appky v Správe.
 * 4.0: správca rodiny vidí aj limity rodiny (nastavuje ich správca appky) a nahrá
 * kuchárky v PDF rodiny (súbor r{id}-….pdf, limit max_kucharok).
 */
const APP_BEZ_RODINY = true; // sem smie aj človek, ktorý ešte nemá rodinu (auth_obnov_rolu)
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/asistent.php';
require_once __DIR__ . '/includes/hlas.php';
require_once __DIR__ . '/includes/kucharky.php';
require_once __DIR__ . '/includes/zdielanie.php';

require_login();
enforce_session_idle_timeout();

if (!rodiny_zapnute($pdo)) {
    header('Location: index.php');
    exit;
}

$userId = (int) get_current_user_id($pdo);
$rodinaId = rodina_id();
$spravca = je_spravca_rodiny();
$pozvanka = rodina_kod_cisti((string) ($_GET['pozvanka'] ?? ''));
$zdielanie = $rodinaId !== null && zdielanie_zapnute($pdo); // 4.2: spriatelené rodiny

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcia = (string) ($_POST['akcia'] ?? '');
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif ($rodinaId === null && $akcia === 'zalozit') {
        $v = rodina_zaloz($pdo, $userId, (string) ($_POST['nazov'] ?? ''));
        if ($v['success']) {
            stranka_hlaska('Rodina je založená. Pošli členom pozvánku.');
        } else {
            stranka_hlaska($v['error'], 'danger');
        }
    } elseif ($rodinaId === null && $akcia === 'pripojit') {
        $v = rodina_pripoj($pdo, $userId, (string) ($_POST['kod'] ?? ''));
        if ($v['success']) {
            stranka_hlaska('Vitaj v rodine „' . $v['nazov'] . '“.');
            header('Location: index.php');
            exit;
        }
        stranka_hlaska($v['error'], 'danger');
    } elseif ($rodinaId !== null && $spravca && $akcia === 'novy_kod') {
        rodina_novy_kod($pdo, $rodinaId);
        stranka_hlaska('Nový pozývací kód je hotový. Starý kód ani starý odkaz už neplatia.');
    } elseif ($rodinaId !== null && $spravca && $akcia === 'rola') {
        $v = rodina_zmen_rolu($pdo, $rodinaId, (int) ($_POST['clen'] ?? 0), (string) ($_POST['rola'] ?? ''));
        stranka_hlaska($v['success'] ? 'Rola je zmenená.' : $v['error'], $v['success'] ? 'success' : 'danger');
    } elseif ($rodinaId !== null && $spravca && $akcia === 'kucharka_nahraj' && kucharky_available($pdo)) {
        // 4.0: kuchárka rodiny — uloží sa a hneď spracuje (text strán pre Varečku)
        if (!rodina_ai_povolena($rodinaId)) { // 4.3: PDF spracúva a číta len AI
            stranka_hlaska('Kuchárky si nahráte, keď správca appky povolí vašej rodine umelú inteligenciu.', 'danger');
        } elseif ($chyba = rodina_limit_prekroceny($pdo, 'max_kucharok', $rodinaId)) {
            stranka_hlaska($chyba, 'danger');
        } else {
            $v = kucharky_nahraj($_FILES['kucharka'] ?? [], kucharky_predpona_rodiny($rodinaId));
            if (!$v['success']) {
                stranka_hlaska($v['error'], 'danger');
            } else {
                $s = kucharky_spracuj($pdo, $v['subor']);
                if (!$s['success']) {
                    kucharky_zmaz($pdo, $v['subor']); // nečitateľné PDF na serveri nenecháme
                }
                stranka_hlaska($s['success'] ? 'Kuchárka je nahratá. Varečka v nej už vie hľadať.' : $s['error'], $s['success'] ? 'success' : 'danger');
            }
        }
    } elseif ($rodinaId !== null && $spravca && $akcia === 'kucharka_zmaz' && kucharky_available($pdo)) {
        $stmt = $pdo->prepare('SELECT subor FROM kucharky WHERE id = ? AND family_id = ?');
        $stmt->execute([(int) ($_POST['kucharka'] ?? 0), $rodinaId]);
        $subor = $stmt->fetchColumn();
        $v = $subor !== false ? kucharky_zmaz($pdo, (string) $subor) : ['success' => false, 'error' => 'Kuchárka sa nenašla.'];
        stranka_hlaska($v['success'] ? 'Kuchárka je zmazaná.' : $v['error'], $v['success'] ? 'success' : 'danger');
    } elseif ($zdielanie && $spravca && $akcia === 'zd_kod') {
        zdielanie_novy_kod($pdo, $rodinaId);
        stranka_hlaska('Kód na zdieľanie je hotový. Kto už recepty vidí, vidí ich ďalej.');
    } elseif ($zdielanie && $spravca && $akcia === 'zd_poziadat') {
        $v = zdielanie_poziadaj($pdo, $rodinaId, $userId, (string) ($_POST['kod'] ?? ''));
        stranka_hlaska($v['success'] ? 'Žiadosť je odoslaná. Teraz ju musia povoliť.' : $v['error'], $v['success'] ? 'success' : 'danger');
    } elseif ($zdielanie && $spravca && ($akcia === 'zd_povolit' || $akcia === 'zd_odmietnut')) {
        zdielanie_odpovedz($pdo, $rodinaId, (int) ($_POST['rodina'] ?? 0), $akcia === 'zd_povolit');
        stranka_hlaska($akcia === 'zd_povolit' ? 'Povolené. Teraz vidia vaše recepty.' : 'Žiadosť je odmietnutá.');
    } elseif ($zdielanie && $spravca && $akcia === 'zd_zrusit') {
        zdielanie_zrus($pdo, $rodinaId, (int) ($_POST['rodina'] ?? 0));
        stranka_hlaska('Prístup je zrušený.');
    } elseif ($zdielanie && $spravca && $akcia === 'zd_prestat') {
        zdielanie_zrus($pdo, (int) ($_POST['rodina'] ?? 0), $rodinaId);
        stranka_hlaska('Tieto recepty už nevidíte.');
    } elseif ($rodinaId !== null && $spravca && $akcia === 'vyhodit') {
        $v = rodina_vyhod($pdo, $rodinaId, $userId, (int) ($_POST['clen'] ?? 0));
        stranka_hlaska($v['success'] ? 'Člen už v rodine nie je.' : $v['error'], $v['success'] ? 'success' : 'danger');
    } else {
        stranka_hlaska('Na toto nemáš oprávnenie.', 'danger');
    }
    header('Location: rodina.php' . (str_starts_with($akcia, 'zd_') ? '#spriatelene' : ''));
    exit;
}

$hlaska = stranka_hlaska();
$rodina = $rodinaId !== null ? rodina_info($pdo, $rodinaId) : null;
$clenovia = $rodina ? rodina_clenovia($pdo, $rodinaId) : [];
$csrf = csrf_token();
// 4.0: limity rodiny a kuchárky (len pre správcu rodiny)
$limity = [];
$kucharkyRodiny = [];
if ($rodina && $spravca && rodina_limity_zapnute($pdo)) {
    $pocty = rodina_pocty($pdo, $rodinaId);
    foreach (RODINA_LIMITY as $kluc => [$nazov, $jednotka, $ikona]) {
        $limity[$kluc] = ['nazov' => $nazov, 'jednotka' => $jednotka, 'ikona' => $ikona, 'pocet' => $pocty[$kluc] ?? null,
            'max' => rodina_limit($kluc, rodina_limit_predvoleny($kluc), $rodinaId)];
    }
}
if ($rodina && $spravca && kucharky_available($pdo)) {
    $stmt = $pdo->prepare('SELECT id, nazov, stav, pocet_stran FROM kucharky WHERE family_id = ? ORDER BY nazov');
    $stmt->execute([$rodinaId]);
    $kucharkyRodiny = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

stranka_zaciatok($rodina ? 'Rodina' : 'Vyber si rodinu', $rodina ? 'index.php' : null);
stranka_vypis_hlasku($hlaska);

if (!$rodina): ?>
    <p class="sukromie-uvod">Recepty, nákup a objednané jedlo zdieľaš s rodinou. Založ novú rodinu, alebo sa pripoj k tej, ktorá ťa pozvala.</p>

    <h2>Mám pozývací kód</h2>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="pripojit">
        <label class="form-label" for="rodinaKod">Pozývací kód</label>
        <input type="text" class="form-control form-control-lg mb-3 rodina-kod-pole" id="rodinaKod" name="kod" required
               maxlength="20" autocomplete="off" autocapitalize="characters" value="<?= htmlspecialchars($pozvanka) ?>">
        <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Pripojiť sa k rodine
        </button>
    </form>

    <h2>Založiť novú rodinu</h2>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="zalozit">
        <label class="form-label" for="rodinaNazov">Názov rodiny</label>
        <input type="text" class="form-control form-control-lg mb-3" id="rodinaNazov" name="nazov" required minlength="2" maxlength="80"
               placeholder="napr. Novákovci">
        <button type="submit" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-house-heart me-2" aria-hidden="true"></i>Založiť rodinu
        </button>
    </form>

    <div class="mt-4">
        <a href="ucet.php" class="btn btn-outline-secondary sukromie-tlacidlo"><i class="bi bi-person-gear me-2" aria-hidden="true"></i>Môj účet</a>
        <a href="logout.php" class="btn btn-outline-secondary sukromie-tlacidlo"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Odhlásiť sa</a>
    </div>
<?php else: ?>
    <p class="sukromie-uvod"><b translate="no"><?= htmlspecialchars($rodina['nazov']) ?></b> · <span><?= htmlspecialchars(rola_rodiny_nazov($_SESSION['auth_rola_rodiny'] ?? null)) ?></span></p>

    <?php if ($spravca): ?>
    <?php if (!rodina_ai_povolena($rodinaId)): ?>
    <div class="alert alert-info" role="status">Umelá inteligencia zatiaľ nie je povolená. Napíš na recepty@cambalik.eu.</div>
    <?php endif; ?>
    <h2>Pozvať do rodiny</h2>
    <p>Pošli členovi odkaz. Kto ho otvorí, zaregistruje sa a bude rovno v rodine. Prihlásený člen môže zadať aj samotný kód.</p>
    <p class="mb-0">Pozývací kód:</p>
    <p class="rodina-kod" translate="no" aria-label="<?= htmlspecialchars(implode(' ', str_split($rodina['kod']))) ?>"><?= htmlspecialchars(chunk_split($rodina['kod'], 5, ' ')) ?></p>
    <div class="input-group input-group-lg mb-3">
        <input type="text" class="form-control" id="rodinaOdkaz" readonly value="<?= htmlspecialchars(rodina_odkaz($rodina['kod'])) ?>" aria-label="Odkaz na pozvánku">
        <button type="button" class="btn btn-primary" id="rodinaZdielat"><i class="bi bi-share me-1" aria-hidden="true"></i>Poslať</button>
    </div>
    <form method="post" onsubmit="return confirm('Starý kód aj odkaz prestanú platiť. Pokračovať?');">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="novy_kod">
        <button type="submit" class="btn btn-outline-secondary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-arrow-repeat me-2" aria-hidden="true"></i>Vygenerovať nový kód
        </button>
    </form>
    <?php endif; ?>

    <h2>Členovia</h2>
    <ul class="list-unstyled rodina-clenovia">
        <?php foreach ($clenovia as $c): $ja = (int) $c['id'] === $userId; ?>
        <li class="rodina-clen">
            <div class="rodina-clen-meno">
                <i class="bi bi-person-circle me-2" aria-hidden="true"></i><span translate="no" id="clen<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['meno']) ?></span>
                <?= $ja ? ' <small>(ty)</small>' : '' ?>
                <small class="d-block"><?= htmlspecialchars(rola_rodiny_nazov($c['rola_rodiny'])) ?></small>
            </div>
            <?php if ($spravca && !$ja): ?>
            <form method="post" class="rodina-clen-akcie">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="clen" value="<?= (int) $c['id'] ?>">
                <label class="visually-hidden" for="rola<?= (int) $c['id'] ?>"><span>Rola pre:</span> <span translate="no"><?= htmlspecialchars($c['meno']) ?></span></label>
                <select class="form-select form-select-lg" id="rola<?= (int) $c['id'] ?>" name="rola">
                    <?php foreach (RODINA_ROLY_POPIS as $kluc => $popis): ?>
                    <option value="<?= $kluc ?>"<?= $c['rola_rodiny'] === $kluc ? ' selected' : '' ?>><?= htmlspecialchars($popis) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" name="akcia" value="rola" class="btn btn-outline-primary btn-lg" aria-describedby="clen<?= (int) $c['id'] ?>">Zmeniť rolu</button>
                <?php if ($c['rola_rodiny'] !== 'family_admin'): ?>
                <button type="submit" name="akcia" value="vyhodit" class="btn btn-outline-danger btn-lg" aria-describedby="clen<?= (int) $c['id'] ?>"
                        onclick="return confirm('Vyhodiť tohto člena z rodiny? Jeho recepty v rodine ostanú.');">Vyhodiť</button>
                <?php endif; ?>
            </form>
            <?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($zdielanie): $prehlad = zdielanie_prehlad($pdo, $rodinaId);
        // Riadok s rodinou a tlačidlami ($tlacidla: akcia => [nápis, trieda, otázka na potvrdenie])
        $riadok = static function (int $id, string $nazov, string $popis, array $tlacidla) use ($csrf): void { ?>
        <li class="rodina-clen">
            <div class="rodina-clen-meno"><i class="bi bi-house-heart me-2" aria-hidden="true"></i><span translate="no"><?= htmlspecialchars($nazov) ?></span>
                <small class="d-block"><?= htmlspecialchars($popis) ?></small></div>
            <?php if ($tlacidla): ?>
            <form method="post" class="rodina-clen-akcie">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="rodina" value="<?= $id ?>">
                <?php foreach ($tlacidla as $akcia => [$napis, $trieda, $otazka]): ?>
                <button type="submit" name="akcia" value="<?= $akcia ?>" class="btn <?= $trieda ?> btn-lg"<?php if ($otazka !== ''): ?> onclick="return confirm('<?= $otazka ?>');"<?php endif; ?>><?= $napis ?></button>
                <?php endforeach; ?>
            </form>
            <?php endif; ?>
        </li>
    <?php }; ?>
    <h2 id="spriatelene">Spriatelené rodiny</h2>
    <p>Po povolení si iná rodina pozrie vaše recepty. Nič v nich nezmení a nevidí nákup ani históriu varenia.</p>
    <?php if (zdielanie_povolene($pdo)): ?>
    <a href="spriatelene.php" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo mb-3"><i class="bi bi-journal-bookmark me-2" aria-hidden="true"></i>Recepty od priateľov</a>
    <?php endif; ?>
    <ul class="list-unstyled rodina-clenovia">
        <?php
        foreach ($prehlad['ziadosti'] as $id => $nazov) {
            $riadok($id, $nazov, 'Chce vidieť vaše recepty.', $spravca
                ? ['zd_povolit' => ['Povoliť', 'btn-primary', ''], 'zd_odmietnut' => ['Odmietnuť', 'btn-outline-danger', '']] : []);
        }
        foreach ($prehlad['vidia_nas'] as $id => $nazov) {
            $riadok($id, $nazov, 'Vidí vaše recepty.', $spravca
                ? ['zd_zrusit' => ['Zrušiť prístup', 'btn-outline-danger', 'Táto rodina prestane vidieť vaše recepty. Pokračovať?']] : []);
        }
        foreach ($prehlad['vidime'] as $id => $nazov) {
            $riadok($id, $nazov, 'Vidíte ich recepty.', $spravca
                ? ['zd_prestat' => ['Prestať pozerať', 'btn-outline-secondary', 'Prestanete vidieť recepty tejto rodiny. Pokračovať?']] : []);
        }
        foreach ($prehlad['cakame'] as $id => $nazov) {
            $riadok($id, $nazov, 'Čaká sa na povolenie.', $spravca
                ? ['zd_prestat' => ['Zrušiť žiadosť', 'btn-outline-secondary', '']] : []);
        }
        ?>
    </ul>
    <?php if ($spravca): $kodZdielania = zdielanie_kod($pdo, $rodinaId); ?>
    <h3 class="h5 mt-4">Náš kód na zdieľanie</h3>
    <p>Pošli ho rodine, ktorá si chce pozerať vaše recepty. Do vašej rodiny sa s ním nedostane.</p>
    <?php if ($kodZdielania !== null): ?>
    <p class="rodina-kod" translate="no" id="zdielanieKod"><?= htmlspecialchars(chunk_split($kodZdielania, 5, ' ')) ?></p>
    <?php endif; ?>
    <form method="post"<?php if ($kodZdielania !== null): ?> onsubmit="return confirm('Starý kód na zdieľanie prestane platiť. Pokračovať?');"<?php endif; ?>>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="zd_kod">
        <button type="submit" class="btn btn-outline-secondary btn-lg w-100 sukromie-tlacidlo"><?= $kodZdielania === null ? 'Vytvoriť kód' : 'Vygenerovať nový kód' ?></button>
    </form>
    <form method="post" class="stranka-formular mt-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="zd_poziadat">
        <label class="form-label" for="zdKod">Kód inej rodiny</label>
        <input type="text" class="form-control form-control-lg mb-3 rodina-kod-pole" id="zdKod" name="kod" required maxlength="20" autocomplete="off" autocapitalize="characters">
        <button type="submit" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-envelope-paper-heart me-2" aria-hidden="true"></i>Požiadať o recepty
        </button>
    </form>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($spravca && kucharky_available($pdo)): ?>
    <h2>Kuchárky v PDF</h2>
    <p>Varečka v kuchárkach rodiny hľadá recepty. Nahraj PDF s textom (nie sken).</p>
    <?php if ($kucharkyRodiny): ?>
    <ul class="list-unstyled rodina-clenovia">
        <?php foreach ($kucharkyRodiny as $k): ?>
        <li class="rodina-clen rodina-kucharka">
            <div class="rodina-clen-meno"><i class="bi bi-book me-2" aria-hidden="true"></i><span translate="no"><?= htmlspecialchars((string) $k['nazov']) ?></span>
                <small class="d-block"><?= $k['stav'] === 'ok' ? (int) $k['pocet_stran'] . ' strán' : ($k['stav'] === 'bez_textu' ? 'bez textu (sken)' : 'nepodarilo sa prečítať') ?></small></div>
            <form method="post" class="rodina-clen-akcie" onsubmit="return confirm('Zmazať túto kuchárku?');">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="akcia" value="kucharka_zmaz">
                <input type="hidden" name="kucharka" value="<?= (int) $k['id'] ?>">
                <button type="submit" class="btn btn-outline-danger btn-lg">Zmazať</button>
            </form>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
        <input type="hidden" name="akcia" value="kucharka_nahraj">
        <label class="form-label" for="rodinaKucharka">Kuchárka (PDF)</label>
        <input type="file" class="form-control form-control-lg mb-3" id="rodinaKucharka" name="kucharka" accept="application/pdf,.pdf" required>
        <button type="submit" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-upload me-2" aria-hidden="true"></i>Nahrať kuchárku
        </button>
    </form>
    <?php endif; ?>

    <?php if ($limity): ?>
    <h2>Limity rodiny</h2>
    <p>Limity nastavuje správca appky. Ak potrebujete viac, ozvi sa mu.</p>
    <ul class="list-unstyled rodina-limity">
        <?php foreach ($limity as $l): ?>
        <li><i class="bi <?= $l['ikona'] ?> me-2" aria-hidden="true"></i><span><?= htmlspecialchars($l['nazov']) ?></span>:
            <b><?= $l['pocet'] !== null ? (int) $l['pocet'] . ' / ' : '' ?><?= $l['max'] > 0 ? (int) $l['max'] : 'bez limitu' ?></b>
            <small><?= htmlspecialchars($l['jednotka']) ?></small></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <a href="ucet.php" class="btn btn-outline-secondary sukromie-tlacidlo mt-4"><i class="bi bi-person-gear me-2" aria-hidden="true"></i>Môj účet</a>
    <?php if ($spravca): ?>
    <script>
    (function () {
        const pole = document.getElementById('rodinaOdkaz');
        document.getElementById('rodinaZdielat').addEventListener('click', async () => {
            const odkaz = pole.value;
            if (navigator.share) {
                try { await navigator.share({ title: 'Pozvánka do rodiny', text: 'Pridaj sa k našej rodine v appke Recepty:', url: odkaz }); return; } catch (e) { /* zrušené */ }
            }
            try { await navigator.clipboard.writeText(odkaz); alert('Odkaz je skopírovaný.'); } catch (e) { pole.select(); alert('Odkaz je označený. Podrž na ňom prst a vyber Kopírovať.'); }
        });
    })();
    </script>
    <?php endif; ?>
<?php endif;
stranka_koniec();
