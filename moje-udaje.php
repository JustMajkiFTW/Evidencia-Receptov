<?php
/**
 * Stiahnuť moje údaje (3.23) — všetko, čo appka o prihlásenom človeku má,
 * v jednom súbore JSON (GDPR čl. 15 a 20: prístup a prenosnosť údajov).
 * Tajomstvá (odtlačok hesla, kľúče, tokeny) sa do súboru nedávajú.
 * Fotky sú v súbore ako odkazy (cesty v appke), nie samotné obrázky.
 */
const APP_BEZ_RODINY = true; // 4.0: údaje si stiahne aj človek bez rodiny
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

require_login();
enforce_session_idle_timeout();

$userId = get_current_user_id($pdo);
if ($userId === null) {
    http_response_code(403);
    exit('Tvoj účet sa nepodarilo nájsť.');
}

/** Riadky z tabuľky (ak existuje — appka musí fungovať aj bez novších migrácií). Bez tajných stĺpcov. */
function moje_udaje_riadky(PDO $pdo, string $sql, array $parametre): array
{
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($parametre);
        $riadky = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return []; // tabuľka ešte nie je (staršia databáza)
    }
    $tajne = '~(hash|secret|token|validator|selector|public_key|credential|tajomstvo|totp_krok|p256dh|^auth$|kluc|endpoint)~i';
    foreach ($riadky as &$riadok) {
        foreach (array_keys($riadok) as $stlpec) {
            if (preg_match($tajne, (string) $stlpec)) {
                unset($riadok[$stlpec]);
            }
        }
    }
    unset($riadok);
    return $riadky;
}

$ucet = moje_udaje_riadky($pdo, 'SELECT * FROM users WHERE id = ?', [$userId])[0] ?? [];

$udaje = [
    'appka'      => 'Evidencia receptov',
    'vytvorene'  => date('c'),
    'popis'      => 'Všetky údaje, ktoré appka o tebe má. Fotky sú uvedené ako cesty k súborom v appke.',
    'ucet'       => $ucet,
    'recepty_ktore_si_pridal' => moje_udaje_riadky($pdo,
        'SELECT * FROM recipes WHERE created_by = ? ORDER BY id', [$userId]),
    'historia_varenia'        => moje_udaje_riadky($pdo,
        'SELECT l.*, r.name AS recept FROM recipe_logs l LEFT JOIN recipes r ON r.id = l.recipe_id WHERE l.user_id = ? ORDER BY l.id', [$userId]),
    'hodnotenia_receptov'     => moje_udaje_riadky($pdo,
        'SELECT h.*, r.name AS recept FROM recipe_ratings h LEFT JOIN recipes r ON r.id = h.recipe_id WHERE h.user_id = ? ORDER BY h.recipe_id', [$userId]),
    'fotky_ktore_si_pridal'   => moje_udaje_riadky($pdo,
        'SELECT * FROM recipe_photos WHERE uploaded_by = ? ORDER BY id', [$userId]),
    'nakupny_zoznam'          => moje_udaje_riadky($pdo,
        'SELECT * FROM nakupny_zoznam WHERE pridal = ? ORDER BY id', [$userId]),
    'objednane_jedla'         => moje_udaje_riadky($pdo,
        'SELECT * FROM objednane_jedla WHERE pridal = ? ORDER BY id', [$userId]),
    'hodnotenia_objednavok'   => moje_udaje_riadky($pdo,
        'SELECT * FROM objednavky_hodnotenia WHERE user_id = ? ORDER BY objednavka_id', [$userId]),
    'pouzitie_ai'             => moje_udaje_riadky($pdo,
        'SELECT * FROM ai_rozpoznania WHERE user_id = ? ORDER BY id', [$userId]),
    'pripojenia_k_ai'         => moje_udaje_riadky($pdo,
        'SELECT * FROM ai_pripojenia WHERE user_id = ? ORDER BY id', [$userId]),
    'prihlasenie_odtlackom'   => moje_udaje_riadky($pdo,
        'SELECT * FROM webauthn_credentials WHERE user_id = ? ORDER BY id', [$userId]),
    'zapamatane_zariadenia'   => moje_udaje_riadky($pdo,
        'SELECT * FROM auth_tokens WHERE user_id = ? ORDER BY id', [$userId]),
    'odber_upozorneni'        => moje_udaje_riadky($pdo,
        'SELECT * FROM push_subscriptions WHERE user_id = ? ORDER BY id', [$userId]),
];

$subor = 'moje-udaje-' . preg_replace('~[^a-z0-9_-]+~i', '-', (string) ($ucet['username'] ?? 'ucet')) . '-' . date('Y-m-d') . '.json';
header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $subor . '"');
header('Cache-Control: no-store');
echo json_encode($udaje, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
