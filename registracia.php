<?php
/**
 * Registrácia (4.0): prihlasovacie meno, e-mail a heslo — nič viac (GDPR, minimalizácia údajov).
 * Po registrácii si človek založí rodinu alebo sa pripojí pozývacím kódom (rodina.php).
 * Odkaz na pozvánku: registracia.php?pozvanka=KOD — kód sa vyplní a po registrácii sa rovno pripojí.
 * Bez sql/migracia-4.0.sql je registrácia vypnutá (účty zakladá admin v Správe).
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/mail.php';

$pozvanka = rodina_kod_cisti((string) ($_REQUEST['pozvanka'] ?? ''));

remember_restore($pdo);
if (is_logged_in()) {
    // Prihlásený s pozvánkou → pripojenie k rodine; inak rovno do appky
    header('Location: ' . ($pozvanka !== '' ? 'rodina.php?pozvanka=' . rawurlencode($pozvanka) : 'index.php'));
    exit;
}

$zapnuta = rodiny_zapnute($pdo);
$chyba = null;
$hodnoty = ['username' => '', 'email' => ''];
$rodinaPozvanky = $zapnuta && $pozvanka !== '' ? rodina_podla_kodu($pdo, $pozvanka) : null;

if ($zapnuta && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $hodnoty = ['username' => trim((string) ($_POST['username'] ?? '')), 'email' => trim((string) ($_POST['email'] ?? ''))];
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $chyba = 'Vypršala platnosť formulára. Obnov stránku a skús to znova.';
    } else {
        $vysledok = registruj_pouzivatela($pdo, $hodnoty['username'], $hodnoty['email'],
            (string) ($_POST['password'] ?? ''), (string) ($_POST['password2'] ?? ''));
        if (!$vysledok['success']) {
            $chyba = $vysledok['error'];
        } else {
            $novy = ['id' => $vysledok['id'], 'username' => $hodnoty['username'], 'role' => 'user', 'full_name' => null];
            start_authenticated_session($novy);
            // 4.1: uvítací mail až po odpovedi, aby registrácia nečakala na poštový server
            if (mail_zapnuty()) {
                [$komu, $meno, $jazyk] = [mb_strtolower($hodnoty['email'], 'UTF-8'), $hodnoty['username'], aktualny_jazyk()];
                po_odpovedi(static function () use ($komu, $meno, $jazyk): void {
                    mail_uvitanie($komu, $meno, $jazyk);
                });
            }
            if ($rodinaPozvanky) {
                $pripojenie = rodina_pripoj($pdo, (int) $vysledok['id'], $pozvanka);
                if ($pripojenie['success']) {
                    stranka_hlaska('Vitaj v rodine „' . $pripojenie['nazov'] . '“.');
                    header('Location: index.php');
                    exit;
                }
                stranka_hlaska($pripojenie['error'], 'danger'); // 4.0: napr. rodina je plná
            }
            header('Location: rodina.php');
            exit;
        }
    }
}

stranka_zaciatok('Registrácia', 'login.php', 'Späť na prihlásenie');
?>
    <?php if (!$zapnuta): ?>
    <p>Registrácia zatiaľ nie je zapnutá. Účet ti založí správca appky.</p>
    <?php else: ?>
    <p class="sukromie-uvod">Založ si účet. Potom si vytvoríš rodinu, alebo sa pripojíš k rodine, ktorá ťa pozvala.</p>
    <?php if ($rodinaPozvanky): ?>
    <div class="alert alert-info" role="status">
        <span>Pozvánka do rodiny:</span> <b translate="no"><?= htmlspecialchars($rodinaPozvanky['nazov']) ?></b><br>
        <span>Po registrácii budeš rovno v nej.</span>
    </div>
    <?php elseif ($pozvanka !== ''): ?>
    <div class="alert alert-warning" role="status">Pozývací kód z odkazu už neplatí. Po registrácii zadáš nový.</div>
    <?php endif; ?>
    <?php if ($chyba): ?>
    <div class="alert alert-danger" role="alert" tabindex="-1" data-fokus id="regChyba"><?= htmlspecialchars($chyba) ?></div>
    <?php endif; ?>

    <form method="post" class="stranka-formular" autocomplete="on">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <?php if ($pozvanka !== ''): ?><input type="hidden" name="pozvanka" value="<?= htmlspecialchars($pozvanka) ?>"><?php endif; ?>
        <div class="mb-3">
            <label class="form-label" for="regMeno">Prihlasovacie meno</label>
            <input type="text" class="form-control form-control-lg" id="regMeno" name="username" required minlength="3" maxlength="64"
                   pattern="[A-Za-z0-9._\-]{3,64}" title="Písmená bez diakritiky, číslice, bodka, pomlčka alebo podčiarkovník" autocomplete="username" autocapitalize="none" aria-describedby="regMenoPopis"
                   value="<?= htmlspecialchars($hodnoty['username']) ?>">
            <div class="form-text" id="regMenoPopis">Písmená bez diakritiky, číslice, bodka, pomlčka alebo podčiarkovník. Uvidia ho členovia rodiny.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="regEmail">E-mail</label>
            <input type="email" class="form-control form-control-lg" id="regEmail" name="email" required maxlength="190"
                   autocomplete="email" aria-describedby="regEmailPopis" value="<?= htmlspecialchars($hodnoty['email']) ?>">
            <div class="form-text" id="regEmailPopis">Nikto iný ho neuvidí. Bude slúžiť na obnovu hesla.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="regHeslo">Heslo</label>
            <input type="password" class="form-control form-control-lg" id="regHeslo" name="password" required minlength="8"
                   autocomplete="new-password" aria-describedby="regHesloPopis">
            <div class="form-text" id="regHesloPopis">Aspoň 8 znakov.</div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="regHeslo2">Heslo ešte raz</label>
            <input type="password" class="form-control form-control-lg" id="regHeslo2" name="password2" required minlength="8" autocomplete="new-password">
        </div>
        <p><span>Appka uloží len tieto údaje.</span> <a href="sukromie.php">Ochrana súkromia</a></p>
        <button type="submit" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-person-plus me-2" aria-hidden="true"></i>Zaregistrovať sa
        </button>
    </form>
    <?php endif; ?>
<?php
stranka_koniec();
