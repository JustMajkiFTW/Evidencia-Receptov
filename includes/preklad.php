<?php
/**
 * preklad.php — jazyk appky (verzia 3.8): slovenčina (pôvodná) a čeština.
 *
 * Každý si jazyk vyberie sám v Nastaveniach (Viac → Jazyk, na PC v bočnej ponuke).
 * Uloží sa k účtu (users.jazyk, sql/migracia-3.8.sql) aj do cookie recepty_jazyk,
 * aby po česky bola aj prihlasovacia stránka. Bez migrácie platí len cookie.
 *
 * Texty appky sa nepíšu dvakrát. Appka je napísaná po slovensky a slovník
 * lang/cs.js hovorí, ako sa ktorý slovenský text povie po česky:
 *   presne — celý text („Pridať recept" → „Přidat recept"),
 *   vzory  — text s číslom alebo menom („Pred {n} dňami" → „Před {n} dny").
 * Na stránke texty prekladá preklad.js (aj tie, ktoré script.js doplní neskôr),
 * na serveri funkcia preloz() — napr. upozornenia, ktoré sa posielajú na telefón.
 * Recepty, suroviny a mená sa neprekladajú (sú to údaje, nie texty appky).
 *
 * Nový text v appke: dopíš ho do lang/cs.js. Kým tam nie je, ukáže sa po slovensky.
 */

const JAZYKY = ['sk' => 'Slovenčina', 'cs' => 'Čeština'];
const JAZYK_COOKIE = 'recepty_jazyk';

/** Jazyk prihláseného používateľa (zo session, inak z cookie), predvolene 'sk'. */
function aktualny_jazyk(): string
{
    $jazyk = $_SESSION['jazyk'] ?? $_COOKIE[JAZYK_COOKIE] ?? 'sk';
    return is_string($jazyk) && isset(JAZYKY[$jazyk]) ? $jazyk : 'sk';
}

/** „sk-SK" / „cs-CZ" — pre hlas, rozpoznávanie reči a formát dátumu. */
function jazyk_kod(?string $jazyk = null): string
{
    return ($jazyk ?? aktualny_jazyk()) === 'cs' ? 'cs-CZ' : 'sk-SK';
}

/** Má tabuľka users stĺpec jazyk? (bez sql/migracia-3.8.sql nie) */
function users_maju_jazyk(PDO $pdo): bool
{
    static $vysledok = null;
    if ($vysledok === null) {
        try {
            $vysledok = (bool) $pdo->query("SHOW COLUMNS FROM users LIKE 'jazyk'")->fetch();
        } catch (Throwable $e) {
            $vysledok = false;
        }
    }
    return $vysledok;
}

/** Zapamätá jazyk v cookie na rok (prihlasovacia stránka, appka bez migrácie). */
function jazyk_cookie(string $jazyk): void
{
    if (headers_sent() || ($_COOKIE[JAZYK_COOKIE] ?? '') === $jazyk) {
        return;
    }
    setcookie(JAZYK_COOKIE, $jazyk, [
        'expires'  => time() + 365 * 86400,
        'path'     => '/',
        'secure'   => function_exists('remember_request_is_https') && remember_request_is_https(),
        'httponly' => false,
        'samesite' => 'Lax',
    ]);
    $_COOKIE[JAZYK_COOKIE] = $jazyk;
}

/** Zmena jazyka v Nastaveniach (akcia jazyk_nastav). */
function jazyk_nastav(PDO $pdo, int $userId, string $jazyk): array
{
    if (!isset(JAZYKY[$jazyk])) {
        return ['success' => false, 'error' => 'Neznámy jazyk.'];
    }
    if (users_maju_jazyk($pdo)) {
        $pdo->prepare('UPDATE users SET jazyk = ? WHERE id = ?')->execute([$jazyk, $userId]);
    }
    $_SESSION['jazyk'] = $jazyk;
    jazyk_cookie($jazyk);
    return ['success' => true, 'jazyk' => $jazyk];
}

/** Jazyk z riadku tabuľky users (pri prihlásení a pri každej požiadavke, auth_obnov_rolu). */
function jazyk_z_uctu(array $riadok): void
{
    $jazyk = (string) ($riadok['jazyk'] ?? '');
    if (isset(JAZYKY[$jazyk])) {
        $_SESSION['jazyk'] = $jazyk;
        jazyk_cookie($jazyk);
    }
}

/**
 * Slovník jazyka z lang/<jazyk>.js. Súbor je JavaScript pre stránku
 * (window.APP_PREKLAD = { … };), ale obsah medzi zátvorkami je čistý JSON.
 */
function preklad_slovnik(string $jazyk): ?array
{
    static $cache = [];
    if ($jazyk === 'sk') {
        return null;
    }
    if (!array_key_exists($jazyk, $cache)) {
        $cache[$jazyk] = null;
        $obsah = @file_get_contents(dirname(__DIR__) . '/lang/' . basename($jazyk) . '.js');
        $zaciatok = $obsah !== false ? strpos($obsah, 'window.APP_PREKLAD') : false;
        $od = $zaciatok !== false ? strpos($obsah, '{', $zaciatok) : false;
        $do = $obsah !== false ? strrpos($obsah, '}') : false;
        if ($od !== false && $do !== false) {
            $data = json_decode(substr($obsah, $od, $do - $od + 1), true);
            if (is_array($data)) {
                $vzory = [];
                foreach ($data['vzory'] ?? [] as [$sk, $preklad]) {
                    $vzory[] = [preklad_vzor_regex((string) $sk), (string) $preklad, preklad_vzor_typy((string) $sk)];
                }
                $cache[$jazyk] = ['presne' => $data['presne'] ?? [], 'vzory' => $vzory];
            }
        }
    }
    return $cache[$jazyk];
}

/** Vzor „Pred {n} dňami" → regulárny výraz. {n} = číslo, {x} = čokoľvek, {t} = čokoľvek, čo sa preloží. */
function preklad_vzor_regex(string $vzor): string
{
    $casti = preg_split('/(\{[nxt]\})/u', $vzor, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
    $regex = '';
    foreach ($casti as $cast) {
        $regex .= match ($cast) {
            '{n}' => '(\d+(?:[.,]\d+)?)',
            '{x}', '{t}' => '(.+?)',
            default => preg_quote($cast, '/'),
        };
    }
    return '/^' . $regex . '$/su';
}

function preklad_vzor_typy(string $vzor): array
{
    preg_match_all('/\{([nxt])\}/u', $vzor, $m);
    return $m[1];
}

/** Preloží text appky do jazyka (predvolene jazyk prihláseného). Čo slovník nepozná, ostane po slovensky. */
function preloz(string $text, ?string $jazyk = null): string
{
    $slovnik = preklad_slovnik($jazyk ?? aktualny_jazyk());
    if ($slovnik === null || trim($text) === '') {
        return $text;
    }
    $kluc = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if (isset($slovnik['presne'][$kluc])) {
        return $slovnik['presne'][$kluc];
    }
    foreach ($slovnik['vzory'] as [$regex, $preklad, $typy]) {
        if (!preg_match($regex, $kluc, $m)) {
            continue;
        }
        $i = 0;
        $jazykPrekladu = $jazyk ?? aktualny_jazyk();
        return preg_replace_callback('/\{[nxt]\}/u', static function () use (&$i, $m, $typy, $jazykPrekladu) {
            $hodnota = $m[$i + 1] ?? '';
            $typ = $typy[$i++] ?? 'x';
            return $typ === 't' ? preloz($hodnota, $jazykPrekladu) : $hodnota; // {t}: aj vzory („pred 3 mesiacmi")
        }, $preklad) ?? $text;
    }
    return $text;
}

/**
 * Atribúty a skripty prekladu do <head> stránky (index.php, login.php, Správa).
 * $koren = cesta ku koreňu appky ('' alebo '../').
 */
function preklad_hlavicka(string $koren = ''): string
{
    $jazyk = aktualny_jazyk();
    $html = '';
    if ($jazyk !== 'sk') {
        // Kým preklad.js stránku nepreloží, je skrytá — inak by na chvíľu bliklo slovensky.
        $html .= '<style>html.preklada body{visibility:hidden}</style>' . "\n    ";
        $subor = dirname(__DIR__) . '/lang/' . $jazyk . '.js';
        $html .= '<script src="' . $koren . 'lang/' . $jazyk . '.js?v=' . (@filemtime($subor) ?: 1) . '"></script>' . "\n    ";
    }
    return $html . '<script src="' . $koren . 'preklad.js?v=' . (@filemtime(dirname(__DIR__) . '/preklad.js') ?: 1) . '"></script>';
}

/** Atribúty pre <html>: lang, data-jazyk a trieda „preklada", kým sa stránka nepreloží. */
function preklad_html_atributy(): string
{
    $jazyk = aktualny_jazyk();
    return 'lang="' . $jazyk . '" data-jazyk="' . $jazyk . '"' . ($jazyk !== 'sk' ? ' class="preklada"' : '');
}

/** Výber jazyka v Nastaveniach: dve tlačidlá (script.js → akcia jazyk_nastav, potom sa stránka načíta znova). */
function jazyk_volba_html(): string
{
    $aktualny = aktualny_jazyk();
    $html = '<span class="jazyk-volba" role="group" aria-label="Jazyk" translate="no">';
    foreach (['sk' => 'SK', 'cs' => 'CZ'] as $jazyk => $skratka) {
        $html .= '<button type="button" class="jazyk-volba-tlacidlo' . ($jazyk === $aktualny ? ' is-active' : '') . '" data-jazyk="' . $jazyk . '"'
            . ' aria-pressed="' . ($jazyk === $aktualny ? 'true' : 'false') . '" title="' . JAZYKY[$jazyk] . '" data-vyzaduje-siet>'
            . '<span class="jazyk-volba-skratka">' . $skratka . '</span><span class="jazyk-volba-nazov">' . JAZYKY[$jazyk] . '</span></button>';
    }
    return $html . '</span>';
}
