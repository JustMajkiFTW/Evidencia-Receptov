<?php
/**
 * Zabudnuté heslo (4.1): človek napíše meno alebo e-mail a dostane odkaz na nové heslo.
 * Odpoveď je vždy rovnaká, aby sa nedalo zisťovať, kto má účet.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/obnova.php';

remember_restore($pdo);
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$zapnuta = obnova_zapnuta($pdo);
$chyba = null;
$odoslane = false;

if ($zapnuta && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $chyba = 'Vypršala platnosť formulára. Obnov stránku a skús to znova.';
    } elseif (!obnova_poziadaj($pdo, (string) ($_POST['kto'] ?? ''))) {
        $chyba = 'Z tohto pripojenia prišlo veľa žiadostí. Skús to o hodinu.';
    } else {
        $odoslane = true;
    }
}

stranka_zaciatok('Zabudnuté heslo', 'login.php', 'Späť na prihlásenie');
?>
    <?php if (!$zapnuta): ?>
    <p>Obnova hesla e-mailom nie je zapnutá. Napíš správcovi appky.</p>
    <p><a href="mailto:recepty@cambalik.eu" class="login-mail" translate="no">recepty@cambalik.eu</a></p>
    <?php elseif ($odoslane): ?>
    <div class="alert alert-success" role="status" tabindex="-1" data-fokus>Ak taký účet existuje a má e-mail, poslali sme naň odkaz. Platí jednu hodinu.</div>
    <p>Pozri aj priečinok so spamom. Keď mail nepríde, napíš na recepty@cambalik.eu.</p>
    <?php else: ?>
    <p class="sukromie-uvod">Napíš prihlasovacie meno alebo e-mail. Pošleme ti odkaz na nové heslo.</p>
    <?php if ($chyba): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1" data-fokus><?= htmlspecialchars($chyba) ?></div>
    <?php endif; ?>
    <form method="post" class="stranka-formular">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <label class="form-label" for="obnovaKto">Prihlasovacie meno alebo e-mail</label>
        <input type="text" class="form-control form-control-lg mb-3" id="obnovaKto" name="kto" required maxlength="190" autocomplete="username" autocapitalize="none">
        <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-envelope me-2" aria-hidden="true"></i>Poslať odkaz
        </button>
    </form>
    <?php endif; ?>
<?php
stranka_koniec();
