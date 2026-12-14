<?php
// Session štartuje includes/config.php — až po nastavení parametrov cookie.
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/obnova.php';
require_once __DIR__ . '/includes/dvojfaktor.php';

// Číslo receptu z upozornenia (login.php?recept=12) — po prihlásení sa otvorí práve ten recept.
$openRecipeId = (isset($_REQUEST['recept']) && ctype_digit((string) $_REQUEST['recept'])) ? (int) $_REQUEST['recept'] : 0;
// Rovnako objednávka (login.php?objednavka=5, verzia 2.5) — po prihlásení sa otvorí jej náhľad.
$openObjednavkaId = (isset($_REQUEST['objednavka']) && ctype_digit((string) $_REQUEST['objednavka'])) ? (int) $_REQUEST['objednavka'] : 0;
// 3.24: tip „suroviny sú v akcii" (login.php?tip=3) je zrušený spolu s letákmi.
$afterLoginUrl = 'index.php' . ($openRecipeId > 0 ? '?recept=' . $openRecipeId
    : ($openObjednavkaId > 0 ? '?objednavka=' . $openObjednavkaId : ''));

// Jazyk prihlasovacej stránky (3.8): odkaz Slovenčina / Čeština dole — zapamätá sa v cookie.
if (isset($_GET['jazyk']) && isset(JAZYKY[$_GET['jazyk']])) {
    $_SESSION['jazyk'] = (string) $_GET['jazyk'];
    jazyk_cookie((string) $_GET['jazyk']);
}

// Zariadenie so „Zostať prihlásený" sem nemá prečo chodiť — rovno ho pustíme do appky.
remember_restore($pdo);

if (is_logged_in()) {
    header('Location: ' . $afterLoginUrl);
    exit;
}

$error = null;
$timeout = isset($_GET['timeout']);
$zmazany = isset($_GET['zmazany']);      // 4.0: po zmazaní vlastného účtu (ucet.php)
$zablokovana = isset($_GET['zablokovana']); // 4.0: rodina zablokovaná správcom appky
$registracia = rodiny_zapnute($pdo);     // 4.0: registrácia len s rodinami (sql/migracia-4.0.sql)
$obnova = obnova_zapnuta($pdo);          // 4.1: zabudnuté heslo e-mailom
$noveHeslo = isset($_GET['nove-heslo']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'password_login') {

    // 1. Kontrola CSRF tokenu
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Vypršala platnosť formulára. Obnov stránku a skús to znova.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        // 2. Pokus o prihlásenie
        $user = attempt_password_login($pdo, $username, $password);

        if (!$user) {
            $error = 'Nesprávne používateľské meno alebo heslo.';
        } else {
            // 4.1: s dvojitým overením sa ešte neprihlasuje — najprv kód (overenie.php).
            // „Zostať prihlásený" vznikne až po ňom, inak by kód obišlo.
            $ucet = dvojfaktor_dostupny($pdo) ? dvojfaktor_ucet($pdo, (int) $user['id']) : null;
            if ($ucet && dvojfaktor_sposob($ucet) !== null) {
                session_regenerate_id(true);
                $stav = ['id' => (int) $user['id'], 'od' => time(), 'zapamatat' => !empty($_POST['remember']), 'ciel' => $afterLoginUrl];
                if (dvojfaktor_sposob($ucet) === 'email') {
                    $stav['chyba'] = dvojfaktor_posli_kod($pdo, $ucet, $stav); // ukáže ju overenie.php
                }
                $_SESSION['df_cakam'] = $stav;
                header('Location: overenie.php');
                exit;
            }
            // 3. Úspešné prihlásenie -> presmerovanie
            start_authenticated_session($user);
            if (!empty($_POST['remember'])) {
                remember_create($pdo, (int) $user['id']);
            }
            header('Location: ' . $afterLoginUrl);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html <?= preklad_html_atributy() ?>>
<head>
    <meta charset="UTF-8">
    <script src="theme.js"></script>
    <?= preklad_hlavicka() ?>
    <script src="instalacia.js?v=1"></script>
    <script>
        // Telefón v prehliadači (3.8): najprv „Nainštaluj si appku", prihlásenie až potom (instalacia.js)
        // (nie po odoslaní formulára — chyba prihlásenia musí byť vidieť)
        if (window.Instalacia && Instalacia.ukazatNaPrihlaseni() && <?= json_encode($_SERVER['REQUEST_METHOD'] !== 'POST') ?>) {
            document.documentElement.classList.add('ukaz-instalaciu');
        }
    </script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prihlásenie — Evidencia receptov</title>
    <link rel="manifest" href="manifest.json?v=6">
    <meta name="theme-color" content="#B93815">
    <link rel="icon" type="image/png" sizes="192x192" href="app-icons/icon-192.png?v=5">
    <link rel="apple-touch-icon" sizes="180x180" href="app-icons/apple-touch-icon.png?v=5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Recepty">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/400.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/700.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource-variable/newsreader@5.3.0/index.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/ibm-plex-mono@5.3.0/500.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=86">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height:100vh;">
<button id="themeToggle" type="button" class="btn btn-outline-secondary theme-toggle-floating"
        title="Zmeniť motív" aria-label="Zmeniť motív">
    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
</button>
<!-- Inštalácia appky (3.8): na telefóne v prehliadači namiesto prihlásenia, kým ju nepreskočí -->
<div class="card app-card shadow-sm mx-3 instalacia-karta" style="max-width:420px; width:100%;" aria-labelledby="instalaciaNadpis">
    <div class="card-body p-4">
        <div class="text-center mb-3">
            <img src="app-icons/icon-192.png?v=5" alt="" width="72" height="72" class="app-logo-ikona">
            <h1 class="h4 mt-2 mb-1" id="instalaciaNadpis">Nainštaluj si appku</h1>
            <p class="instalacia-uvod mb-0">Na ploche budeš mať ikonu <b>Recepty</b>. Appka sa otvorí cez celú obrazovku a pôjdu v nej upozornenia.</p>
        </div>
        <div id="instalaciaObsah"></div>
        <button type="button" class="btn btn-link w-100 instalacia-preskocit" id="instalaciaPreskocit">Pokračovať v prehliadači</button>
    </div>
</div>

<div class="card app-card shadow-sm mx-3 login-karta" style="max-width:380px; width:100%;">
    <div class="card-body p-4">
        <div class="text-center mb-3">
            <img src="app-icons/icon-192.png?v=5" alt="" width="64" height="64" class="app-logo-ikona">
            <h1 class="h4 mt-2 mb-0">Evidencia receptov</h1>
        </div>

        <?php if ($timeout): ?>
            <div class="alert alert-warning py-2">Boli ste odhlásený po dlhšej nečinnosti.</div>
        <?php endif; ?>
        <?php if ($zmazany): ?>
            <div class="alert alert-success py-2" role="status">Účet je zmazaný.</div>
        <?php endif; ?>
        <?php if ($noveHeslo): ?>
            <div class="alert alert-success py-2" role="status">Heslo je zmenené. Prihlás sa novým heslom. Odtlačok si potom v appke pridaj znova.</div>
        <?php endif; ?>
        <?php if (isset($_GET['vela-kodov'])): ?>
            <div class="alert alert-danger py-2" role="alert">Kód päťkrát nesedel. Prihlás sa znova.</div>
        <?php endif; ?>
        <?php if ($zablokovana): ?>
            <div class="alert alert-warning py-2" role="alert">Tvoja rodina je v appke zablokovaná. Ozvi sa správcovi appky.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <div id="webauthnError" class="alert alert-danger py-2 d-none" role="alert"></div>

        <form method="post" autocomplete="on">
            <input type="hidden" name="action" value="password_login">
            <?php if ($openRecipeId > 0): ?><input type="hidden" name="recept" value="<?= $openRecipeId ?>"><?php endif; ?>
            <?php if ($openObjednavkaId > 0): ?><input type="hidden" name="objednavka" value="<?= $openObjednavkaId ?>"><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="mb-3">
                <label class="form-label" for="loginUsername">Prihlasovacie meno</label>
                <input type="text" name="username" id="loginUsername" class="form-control" required autofocus autocomplete="username" autocapitalize="none">
            </div>
            <div class="mb-3">
                <label class="form-label" for="loginPassword">Heslo</label>
                <input type="password" name="password" id="loginPassword" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="remember" value="1" id="loginRemember" checked>
                <label class="form-check-label" for="loginRemember">Zostať prihlásený na tomto zariadení</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i>Prihlásiť sa
            </button>
        </form>

        <?php if ($obnova): ?>
        <!-- 4.1: odkaz na nové heslo e-mailom -->
        <div class="login-zabudnute mt-2 text-center"><a href="zabudnute-heslo.php" class="login-mail">Zabudnuté heslo?</a></div>
        <?php else: ?>
        <!-- 4.1: bez nastaveného mailu ostáva len informácia -->
        <details class="login-zabudnute mt-3">
            <summary><span>Zabudnuté heslo?</span> <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
            <p class="mt-2 mb-1">Napíš správcovi appky alebo sa ozvi správcovi rodiny.</p>
            <p class="mb-0"><a href="mailto:recepty@cambalik.eu" class="login-mail" translate="no">recepty@cambalik.eu</a></p>
        </details>
        <?php endif; ?>

        <div class="d-flex align-items-center my-3 text-secondary small">
            <hr class="flex-grow-1"><span class="px-2">alebo</span><hr class="flex-grow-1">
        </div>

        <button type="button" id="passkeyBtn" class="btn btn-outline-primary w-100 fw-semibold">
            <i class="bi bi-fingerprint me-1"></i>Prihlásiť sa odtlačkom / Face ID
        </button>

        <?php if ($registracia): ?>
        <!-- 4.0: registrácia (meno, e-mail, heslo), potom rodina -->
        <a href="registracia.php" class="btn btn-outline-secondary w-100 mt-3 fw-semibold login-registracia">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Nemám účet — zaregistrovať sa
        </a>
        <?php endif; ?>

        <!-- PC (3.8): keď to prehliadač vie, ponuka nainštalovať appku do počítača (instalacia.js) -->
        <button type="button" class="btn btn-outline-secondary w-100 mt-3" id="instalaciaPc" hidden>
            <i class="bi bi-download me-1" aria-hidden="true"></i>Nainštalovať appku do počítača
        </button>

        <!-- Jazyk (3.8): po prihlásení sa dá zmeniť v Nastaveniach -->
        <nav class="login-jazyk" aria-label="Jazyk" translate="no">
            <?php foreach (JAZYKY as $kod => $nazov): ?>
            <a href="?jazyk=<?= $kod ?>"<?= aktualny_jazyk() === $kod ? ' class="is-active" aria-current="true"' : '' ?>><?= $nazov ?></a>
            <?php endforeach; ?>
        </nav>
        <!-- 3.23: Ochrana súkromia aj pred prihlásením -->
        <p class="login-sukromie"><a href="sukromie.php">Ochrana súkromia</a></p>
    </div>
</div>

<script src="webauthn-client.js?v=22"></script>
<script>
(function () {
    const errBox = document.getElementById('webauthnError');
    const usernameInput = document.getElementById('loginUsername');
    const passkeyBtn = document.getElementById('passkeyBtn');
    const afterLoginUrl = <?= json_encode($afterLoginUrl) ?>;
    let running = false;

    /**
     * silent = automatický pokus pri načítaní stránky: keď ho používateľ zruší
     * alebo ho prehliadač nepovolí, nič nevypisujeme — stránka ostane ako bežné prihlásenie.
     */
    async function passkeyLogin(username, silent) {
        if (running) return;
        running = true;
        errBox.classList.add('d-none');
        passkeyBtn.disabled = true;
        try {
            // „Zostať prihlásený" platí aj pre prihlásenie odtlačkom / Face ID.
            await loginWithPasskey(username, document.getElementById('loginRemember').checked);
            window.location.href = afterLoginUrl;
        } catch (e) {
            if (!silent) {
                errBox.textContent = e.message || 'Prihlásenie zlyhalo.';
                errBox.classList.remove('d-none');
            }
            passkeyBtn.disabled = false;
            running = false;
        }
    }

    passkeyBtn.addEventListener('click', () => passkeyLogin(usernameInput.value.trim(), false));

    // Inštalácia appky (3.8)
    const instalaciaObsah = document.getElementById('instalaciaObsah');
    if (window.Instalacia) {
        Instalacia.napoj(instalaciaObsah);
        Instalacia.ponukniNaPc(document.getElementById('instalaciaPc'));
    }
    document.getElementById('instalaciaPreskocit').addEventListener('click', () => {
        if (window.Instalacia) Instalacia.preskoc();
        document.documentElement.classList.remove('ukaz-instalaciu');
        usernameInput.focus();
    });
    const ukazujeInstalaciu = document.documentElement.classList.contains('ukaz-instalaciu');

    // Zariadenie, na ktorom je uložená biometria: meno predvyplníme a odtlačok /
    // Face ID vyvoláme hneď, bez klikania. Po nesprávnom hesle (odoslaný formulár)
    // to nerobíme, aby sa výzva neplietla do písania hesla.
    const savedUser = getPasskeyUser();
    const formWasSubmitted = <?= json_encode($_SERVER['REQUEST_METHOD'] === 'POST') ?>;
    if (savedUser && window.PublicKeyCredential) {
        if (!usernameInput.value) usernameInput.value = savedUser;
        if (!formWasSubmitted && !ukazujeInstalaciu) passkeyLogin(savedUser, true);
    }
})();
</script>
</body>
</html>
