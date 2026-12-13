<?php
/**
 * dvojfaktor.php — dvojité overenie (4.1): po hesle ešte kód z e-mailu alebo z overovacej
 * appky (TOTP, RFC 6238). Zapína si ho každý sám v Môj účet. Odtlačok / Face ID a „Zostať
 * prihlásený" kód nepýtajú. Bez sql/migracia-4.1.sql je vypnuté.
 *
 * users.dvojfaktor: NULL = vypnuté, 'email', 'appka' (pri appke sa dá kód poslať aj e-mailom).
 */
require_once __DIR__ . '/mail.php';

const DF_PLATNOST_S = 10 * 60;   // čakanie na kód aj platnosť kódu z e-mailu
const DF_POKUSY = 5;             // zlé kódy na jedno prihlásenie
const DF_POKUSY_ZA_HODINU = 10;  // zlé kódy na účet, aby nepomohlo prihlasovať sa dokola
const DF_MAILY_ZA_HODINU = 5;
const DF_MAIL_PAUZA_S = 60;

function dvojfaktor_dostupny(PDO $pdo): bool
{
    try {
        return (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'dvojfaktor'")->fetch();
    } catch (Throwable) {
        return false;
    }
}

function dvojfaktor_ucet(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

/** Dá sa tomuto účtu poslať kód e-mailom? */
function dvojfaktor_mail_ide(array $ucet): bool
{
    return mail_zapnuty() && !empty($ucet['email']);
}

/** Ktorý spôsob sa má pri prihlásení pýtať, alebo null. */
function dvojfaktor_sposob(array $ucet): ?string
{
    $sposob = $ucet['dvojfaktor'] ?? null;
    if ($sposob === 'appka' && !empty($ucet['totp_tajomstvo'])) {
        return 'appka';
    }
    if ($sposob === 'email') {
        if (dvojfaktor_mail_ide($ucet)) {
            return 'email';
        }
        // Maily vypne len ten, kto spravuje server — nech sa vtedy nikto nezamkne.
        debug_log('Dvojité overenie e-mailom sa preskočilo: maily nie sú nastavené (účet ' . (int) $ucet['id'] . ').');
    }
    return null;
}

/* ── TOTP (RFC 6238: HMAC-SHA1, 6 číslic, 30 sekúnd) ─────────────────── */

const DF_BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_tajomstvo_nove(): string
{
    $text = '';
    foreach (str_split(random_bytes(32)) as $bajt) {
        $text .= DF_BASE32[ord($bajt) & 31];
    }
    return $text;
}

function totp_dekoduj(string $base32): string
{
    $bity = '';
    foreach (str_split(strtoupper($base32)) as $znak) {
        $i = strpos(DF_BASE32, $znak);
        if ($i !== false) {
            $bity .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT);
        }
    }
    $von = '';
    foreach (str_split($bity, 8) as $osem) {
        if (strlen($osem) === 8) {
            $von .= chr((int) bindec($osem));
        }
    }
    return $von;
}

function totp_kod(string $tajomstvo, int $krok): string
{
    $h = hash_hmac('sha1', pack('J', $krok), totp_dekoduj($tajomstvo), true);
    $od = ord($h[19]) & 0x0F;
    $cislo = unpack('N', substr($h, $od, 4))[1] & 0x7FFFFFFF;
    return str_pad((string) ($cislo % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Vráti časový krok, ktorému kód patrí (±30 s na nepresné hodiny), alebo null. */
function totp_over(string $tajomstvo, string $kod, int $poslednyKrok = 0): ?int
{
    $teraz = intdiv(time(), 30);
    for ($krok = $teraz - 1; $krok <= $teraz + 1; $krok++) {
        if ($krok > $poslednyKrok && hash_equals(totp_kod($tajomstvo, $krok), $kod)) {
            return $krok;
        }
    }
    return null;
}

function totp_odkaz(string $tajomstvo, string $meno): string
{
    return 'otpauth://totp/' . rawurlencode('Evidencia receptov:' . $meno)
        . '?secret=' . $tajomstvo . '&issuer=' . rawurlencode('Evidencia receptov');
}

/* ── Pokusy a kódy z e-mailu ─────────────────────────────────────────── */

function dvojfaktor_pocet(PDO $pdo, string $identifikator): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
    $stmt->execute([$identifikator]);
    return (int) $stmt->fetchColumn();
}

function dvojfaktor_zapis_pokus(PDO $pdo, string $identifikator): void
{
    $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([$identifikator]);
}

/**
 * Pošle nový kód a zapíše jeho odtlačok do $stav (pole v session).
 * Vráti chybu, alebo null pri úspechu.
 */
function dvojfaktor_posli_kod(PDO $pdo, array $ucet, array &$stav): ?string
{
    if (!dvojfaktor_mail_ide($ucet)) {
        return 'Kód sa nedá poslať e-mailom.';
    }
    if (time() - (int) ($stav['poslany'] ?? 0) < DF_MAIL_PAUZA_S) {
        return 'Kód sme práve poslali. O minútu môžeš požiadať o ďalší.';
    }
    $identifikator = '#2fa-mail|' . (int) $ucet['id']; // # — žiadne prihlasovacie meno ho nemá
    if (dvojfaktor_pocet($pdo, $identifikator) >= DF_MAILY_ZA_HODINU) {
        return 'Poslali sme priveľa kódov. Skús to o hodinu.';
    }
    dvojfaktor_zapis_pokus($pdo, $identifikator);
    $kod = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $jazyk = isset(JAZYKY[(string) ($ucet['jazyk'] ?? '')]) ? (string) $ucet['jazyk'] : aktualny_jazyk();
    if (!mail_kod((string) $ucet['email'], (string) $ucet['username'], $kod, $jazyk)) {
        return 'Kód sa nepodarilo poslať. Skús to znova alebo napíš správcovi appky.';
    }
    $stav['kod'] = hash('sha256', $kod);
    $stav['poslany'] = time();
    return null;
}

/** Sedí kód z e-mailu? */
function dvojfaktor_mail_kod_sedi(array $stav, string $kod): bool
{
    return !empty($stav['kod']) && time() - (int) ($stav['poslany'] ?? 0) <= DF_PLATNOST_S
        && hash_equals((string) $stav['kod'], hash('sha256', $kod));
}

/**
 * Overí kód pri prihlásení (z e-mailu alebo z appky). Kód z appky sa dá použiť len raz.
 * Vráti chybu, alebo null pri úspechu.
 */
function dvojfaktor_over(PDO $pdo, array $ucet, array $stav, string $kod): ?string
{
    $identifikator = '#2fa-kod|' . (int) $ucet['id'];
    if (dvojfaktor_pocet($pdo, $identifikator) >= DF_POKUSY_ZA_HODINU) {
        return 'Veľa zlých kódov. Skús to o hodinu.';
    }
    $kod = preg_replace('/\s+/', '', $kod) ?? '';
    if (preg_match('/^\d{6}$/', $kod)) {
        if (dvojfaktor_mail_kod_sedi($stav, $kod)) {
            return null;
        }
        if (($ucet['dvojfaktor'] ?? '') === 'appka') {
            $krok = totp_over((string) $ucet['totp_tajomstvo'], $kod, (int) ($ucet['totp_krok'] ?? 0));
            if ($krok !== null) {
                $stmt = $pdo->prepare('UPDATE users SET totp_krok = ? WHERE id = ? AND (totp_krok IS NULL OR totp_krok < ?)');
                $stmt->execute([$krok, (int) $ucet['id'], $krok]);
                if ($stmt->rowCount() === 1) {
                    return null;
                }
            }
        }
    }
    dvojfaktor_zapis_pokus($pdo, $identifikator);
    return 'Kód nesedí.';
}

function dvojfaktor_zapni(PDO $pdo, int $userId, string $sposob, ?string $tajomstvo = null, ?int $krok = null): void
{
    $pdo->prepare('UPDATE users SET dvojfaktor = ?, totp_tajomstvo = ?, totp_krok = ? WHERE id = ?')
        ->execute([$sposob, $tajomstvo, $krok, $userId]);
    remember_forget_user($pdo, $userId); // zapamätané zariadenia sa musia prihlásiť znova, už s kódom
}

function dvojfaktor_vypni(PDO $pdo, int $userId): void
{
    $pdo->prepare('UPDATE users SET dvojfaktor = NULL, totp_tajomstvo = NULL, totp_krok = NULL WHERE id = ?')
        ->execute([$userId]);
}
