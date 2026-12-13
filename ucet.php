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

require_login();
enforce_session_idle_timeout();

$userId = (int) get_current_user_id($pdo);
$stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$stmt->execute([$userId]);
$ja = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcia'] ?? '') === 'zmazat') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif (empty($ja['password_hash']) || !password_verify((string) ($_POST['heslo'] ?? ''), (string) $ja['password_hash'])) {
        stranka_hlaska('Heslo nesedí. Účet ostal.', 'danger');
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

// 4.1: e-mail na obnovu hesla — účty spred registrácie ho nemajú. Mení sa len so správnym heslom.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akcia'] ?? '') === 'email') {
    $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')), 'UTF-8');
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif (empty($ja['password_hash']) || !password_verify((string) ($_POST['heslo'] ?? ''), (string) $ja['password_hash'])) {
        stranka_hlaska('Heslo nesedí. E-mail ostal.', 'danger');
    } elseif (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        stranka_hlaska('E-mail nie je platný.', 'danger');
    } else {
        try {
            $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, $userId]);
            try {
                $pdo->prepare('DELETE FROM heslo_obnova WHERE user_id = ?')->execute([$userId]); // odkazy na starý e-mail
            } catch (Throwable) {
                // bez sql/migracia-4.1.sql
            }
            stranka_hlaska('E-mail je uložený.');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
            stranka_hlaska('Tento e-mail už niekto používa.', 'danger');
        }
    }
    header('Location: ucet.php');
    exit;
}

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
