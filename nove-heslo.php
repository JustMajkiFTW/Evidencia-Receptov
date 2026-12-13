<?php
/**
 * Nové heslo z odkazu v maile (4.1). Otvorenie odkazu token neminie (poštové programy
 * odkazy vopred navštevujú) — minie ho až odoslanie formulára.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/obnova.php';

header('Referrer-Policy: no-referrer'); // token v adrese nesmie odísť na CDN
header('Cache-Control: no-store');

$token = (string) ($_REQUEST['token'] ?? '');
$zapnuta = obnova_zapnuta($pdo);
$chyba = null;

if ($zapnuta && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $chyba = 'Vypršala platnosť formulára. Obnov stránku a skús to znova.';
    } else {
        $v = obnova_nastav($pdo, $token, (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''));
        if ($v['success']) {
            logout_user(); // na zariadení mohol byť prihlásený niekto iný
            header('Location: login.php?nove-heslo=1');
            exit;
        }
        $chyba = $v['error'];
    }
}
$ucet = $zapnuta ? obnova_ucet($pdo, $token) : null;

stranka_zaciatok('Nové heslo', 'login.php', 'Späť na prihlásenie');
?>
    <?php if (!$ucet): ?>
    <div class="alert alert-warning" role="alert">Odkaz už neplatí. Požiadaj o nový.</div>
    <a href="zabudnute-heslo.php" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">Poslať nový odkaz</a>
    <?php else: ?>
    <p class="sukromie-uvod"><span>Účet:</span> <b translate="no"><?= htmlspecialchars((string) $ucet['username']) ?></b></p>
    <?php if ($chyba): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1" data-fokus><?= htmlspecialchars($chyba) ?></div>
    <?php endif; ?>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
        <input type="text" name="username" value="<?= htmlspecialchars((string) $ucet['username']) ?>" autocomplete="username" hidden>
        <div class="mb-3">
            <label class="form-label" for="noveHeslo">Nové heslo</label>
            <input type="password" class="form-control form-control-lg" id="noveHeslo" name="password" required minlength="8" autocomplete="new-password" aria-describedby="noveHesloPopis">
            <div class="form-text" id="noveHesloPopis">Aspoň 8 znakov.</div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="noveHeslo2">Heslo ešte raz</label>
            <input type="password" class="form-control form-control-lg" id="noveHeslo2" name="password2" required minlength="8" autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-check-lg me-2" aria-hidden="true"></i>Uložiť heslo
        </button>
    </form>
    <?php endif; ?>
<?php
stranka_koniec();
