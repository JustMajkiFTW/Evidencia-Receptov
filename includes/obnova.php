<?php
/**
 * obnova.php — zabudnuté heslo (4.1): žiadosť o odkaz (zabudnute-heslo.php) a nastavenie
 * nového hesla (nove-heslo.php). V databáze je len SHA-256 odtlačok tokenu, odkaz platí
 * hodinu a dá sa použiť raz. Bez sql/migracia-4.1.sql alebo bez nastaveného mailu je vypnuté.
 */
require_once __DIR__ . '/mail.php';

const OBNOVA_MAX_ZA_HODINU_IP = 5;
const OBNOVA_MAX_ZA_HODINU_UCET = 3;

/** Dá sa heslo obnoviť e-mailom? */
function obnova_zapnuta(PDO $pdo): bool
{
    if (!mail_zapnuty() || !rodiny_zapnute($pdo)) { // users.email pribudol s rodinami (4.0)
        return false;
    }
    try {
        return (bool) $pdo->query("SHOW TABLES LIKE 'heslo_obnova'")->fetchColumn();
    } catch (Throwable) {
        return false;
    }
}

/**
 * Žiadosť o nové heslo pre prihlasovacie meno alebo e-mail. Volajúci sa nikdy nedozvie,
 * či účet existuje — vráti sa len false, keď z jednej adresy prišlo priveľa žiadostí.
 */
function obnova_poziadaj(PDO $pdo, string $kto): bool
{
    $kto = trim($kto);
    $ip = '#obnova|' . (string) ($_SERVER['REMOTE_ADDR'] ?? '?'); // # — žiadne prihlasovacie meno ho nemá
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
    $stmt->execute([$ip]);
    if ((int) $stmt->fetchColumn() >= OBNOVA_MAX_ZA_HODINU_IP) {
        return false;
    }
    $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([$ip]);
    if ($kto === '' || mb_strlen($kto, 'UTF-8') > 190) {
        return true;
    }

    $pdo->exec('DELETE FROM heslo_obnova WHERE expires_at < NOW()');
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$kto, mb_strtolower($kto, 'UTF-8')]);
    $ucet = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ucet || empty($ucet['email'])) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM heslo_obnova WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $stmt->execute([(int) $ucet['id']]);
    if ((int) $stmt->fetchColumn() >= OBNOVA_MAX_ZA_HODINU_UCET) {
        return true;
    }

    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO heslo_obnova (user_id, token_hash, expires_at) VALUES (?, ?, NOW() + INTERVAL 1 HOUR)')
        ->execute([(int) $ucet['id'], hash('sha256', $token)]);

    $odkaz = mail_adresa_appky() . 'nove-heslo.php?token=' . $token;
    $jazyk = isset(JAZYKY[(string) ($ucet['jazyk'] ?? '')]) ? (string) $ucet['jazyk'] : aktualny_jazyk();
    // Mail až po odpovedi: čas odpovede tak neprezradí, či účet existuje.
    po_odpovedi(static function () use ($ucet, $odkaz, $jazyk): void {
        mail_obnova_hesla((string) $ucet['email'], (string) $ucet['username'], $odkaz, $jazyk);
    });
    return true;
}

/** Účet, ktorému patrí platný token z odkazu, alebo null. Token sa tým neminie. */
function obnova_ucet(PDO $pdo, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT u.id, u.username FROM heslo_obnova o JOIN users u ON u.id = o.user_id
        WHERE o.token_hash = ? AND o.expires_at > NOW()');
    $stmt->execute([hash('sha256', $token)]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Nastaví nové heslo cez odkaz. Návrat: ['success', 'error']. */
function obnova_nastav(PDO $pdo, string $token, string $heslo, string $heslo2): array
{
    $ucet = obnova_ucet($pdo, $token);
    if (!$ucet) {
        return ['success' => false, 'error' => 'Odkaz už neplatí. Požiadaj o nový.'];
    }
    if (mb_strlen($heslo, 'UTF-8') < 8) {
        return ['success' => false, 'error' => 'Heslo musí mať aspoň 8 znakov.'];
    }
    if ($heslo !== $heslo2) {
        return ['success' => false, 'error' => 'Heslá sa nezhodujú.'];
    }
    // Najprv minúť token: dve odoslania naraz neprejdú obe.
    $stmt = $pdo->prepare('DELETE FROM heslo_obnova WHERE token_hash = ?');
    $stmt->execute([hash('sha256', $token)]);
    if ($stmt->rowCount() !== 1) {
        return ['success' => false, 'error' => 'Odkaz už neplatí. Požiadaj o nový.'];
    }
    $id = (int) $ucet['id'];
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
        ->execute([password_hash($heslo, PASSWORD_DEFAULT), $id]);
    $pdo->prepare('DELETE FROM heslo_obnova WHERE user_id = ?')->execute([$id]);
    remember_forget_user($pdo, $id); // „Zostať prihlásený" na všetkých zariadeniach končí
    // 4.3: aj odtlačky a kľúče Claude — inak by cudzí človek v účte ostal aj po novom hesle
    foreach (['DELETE FROM webauthn_credentials WHERE user_id = ?', 'DELETE FROM ai_pripojenia WHERE user_id = ?'] as $sql) {
        try {
            $pdo->prepare($sql)->execute([$id]);
        } catch (Throwable) {
            // tabuľka ešte nie je (databáza bez staršej migrácie)
        }
    }
    // Zabudnuté heslo býva po viacerých zlých pokusoch — nech sa dá hneď prihlásiť.
    $pdo->prepare("DELETE FROM login_attempts WHERE identifier LIKE CONCAT(?, '|%')")
        ->execute([addcslashes(mb_strtolower(trim((string) $ucet['username'])), '%_\\')]);
    return ['success' => true, 'error' => null];
}
