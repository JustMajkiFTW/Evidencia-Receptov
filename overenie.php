<?php
/**
 * Druhý krok prihlásenia (4.1): kód z e-mailu alebo z overovacej appky. Kým kód nie je
 * zadaný, človek NIE JE prihlásený — v session je len $_SESSION['df_cakam'] z login.php.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/dvojfaktor.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$stav = $_SESSION['df_cakam'] ?? null;
$ucet = is_array($stav) && time() - (int) $stav['od'] <= DF_PLATNOST_S ? dvojfaktor_ucet($pdo, (int) $stav['id']) : null;
if (!$ucet || dvojfaktor_sposob($ucet) === null) {
    unset($_SESSION['df_cakam']);
    header('Location: login.php?timeout=1');
    exit;
}
$sposob = dvojfaktor_sposob($ucet);
$chyba = null;
$info = null;
if (!empty($stav['chyba'])) { // kód sa po hesle nepodarilo poslať
    $chyba = $stav['chyba'];
    unset($_SESSION['df_cakam']['chyba'], $stav['chyba']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $chyba = 'Vypršala platnosť formulára. Obnov stránku a skús to znova.';
    } elseif (($_POST['akcia'] ?? '') === 'posli') {
        $chyba = dvojfaktor_posli_kod($pdo, $ucet, $stav);
        $info = $chyba === null ? 'Poslali sme kód na tvoj e-mail.' : null;
        $_SESSION['df_cakam'] = $stav;
    } else {
        $chyba = dvojfaktor_over($pdo, $ucet, $stav, (string) ($_POST['kod'] ?? ''));
        if ($chyba === null) {
            unset($_SESSION['df_cakam']);
            start_authenticated_session($ucet);
            if (!empty($stav['zapamatat'])) {
                remember_create($pdo, (int) $ucet['id']);
            }
            header('Location: ' . $stav['ciel']);
            exit;
        }
        $stav['pokusy'] = (int) ($stav['pokusy'] ?? 0) + 1;
        $_SESSION['df_cakam'] = $stav;
        if ($stav['pokusy'] >= DF_POKUSY) {
            unset($_SESSION['df_cakam']);
            header('Location: login.php?vela-kodov=1');
            exit;
        }
    }
}

stranka_zaciatok('Overenie prihlásenia', 'login.php', 'Späť na prihlásenie');
?>
    <?php if ($sposob === 'appka'): ?>
    <p class="sukromie-uvod">Napíš šesťmiestny kód z overovacej appky.</p>
    <?php elseif (!empty($stav['kod'])): ?>
    <p class="sukromie-uvod">Poslali sme ti e-mail so šesťmiestnym kódom. Napíš ho sem. Platí 10 minút.</p>
    <?php endif; ?>
    <?php if ($sposob === 'email' && empty($stav['kod'])): ?>
    <p>Kód zatiaľ neprišiel. Ťukni na „Poslať nový kód". Keď to nejde, prihlás sa odtlačkom alebo napíš správcovi appky.</p>
    <?php endif; ?>
    <?php if ($chyba): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1" data-fokus><?= htmlspecialchars($chyba) ?></div>
    <?php elseif ($info): ?>
    <div class="alert alert-success" role="status"><?= htmlspecialchars($info) ?></div>
    <?php endif; ?>

    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label class="form-label" for="dfKod">Kód</label>
        <input type="text" class="form-control form-control-lg mb-3 text-center fs-2" id="dfKod" name="kod" required
               inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus>
        <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-check-lg me-2" aria-hidden="true"></i>Prihlásiť sa
        </button>
    </form>

    <?php if (dvojfaktor_mail_ide($ucet)): ?>
    <form method="post" class="stranka-formular mt-3">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="akcia" value="posli">
        <button type="submit" class="btn btn-outline-secondary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-envelope me-2" aria-hidden="true"></i><?= $sposob === 'appka' ? 'Poslať kód e-mailom' : 'Poslať nový kód' ?>
        </button>
    </form>
    <?php endif; ?>
<?php
stranka_koniec();
