<?php
/**
 * preklad.php — jazyk appky (verzia 3.8): slovenčina (pôvodná) a čeština.
 *
 * Každý si jazyk vyberie sám v Nastaveniach (Viac → Jazyk, na PC v bočnej ponuke).
 * Uloží sa k účtu (users.jazyk, sql/migracia-3.8.sql) aj do cookie recepty_jazyk,
 * aby po česky bola aj prihlasovacia stránka. Bez migrácie platí len cookie.
 * Kto si ešte nevybral (users.jazyk = NULL, žiadna cookie), dostane jazyk telefónu
 * alebo prehliadača — český telefón otvorí appku rovno po česky.
 *
 * Texty appky sa nepíšu dvakrát. Appka je napísaná po slovensky a slovník
 * lang/cs.js hovorí, ako sa ktorý slovenský text povie po česky:
 *   presne — celý text („Pridať recept" → „Přidat recept"),
 *   vzory  — text s číslom alebo menom („Pred {n} dňami" → „Před {n} dny").
 * Na stránke texty prekladá preklad.js (aj tie, ktoré script.js doplní neskôr),
 * na serveri funkcia preloz() — napr. upozornenia, ktoré sa posielajú na telefón.
 * Údaje (recepty, suroviny, nákup…) sa prekladajú zvlášť — tabuľka preklady, pozri nižšie.
 *
 * Nový text v appke: dopíš ho do lang/cs.js. Kým tam nie je, ukáže sa po slovensky.
 */

const JAZYKY = ['sk' => 'Slovenčina', 'cs' => 'Čeština'];
const JAZYK_COOKIE = 'recepty_jazyk';

/** Jazyk prihláseného používateľa (zo session, inak z cookie), predvolene 'sk'. */
function aktualny_jazyk(): string
{
    $jazyk = $_SESSION['jazyk'] ?? $_COOKIE[JAZYK_COOKIE] ?? jazyk_prehliadaca();
    return is_string($jazyk) && isset(JAZYKY[$jazyk]) ? $jazyk : 'sk';
}

/** Kto si jazyk ešte nevybral (prvé otvorenie prihlásenia): čeština, keď má telefón alebo prehliadač po česky. */
function jazyk_prehliadaca(): string
{
    $hlavicka = strtolower((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
    return preg_match('/^\s*cs\b/', $hlavicka) ? 'cs' : 'sk';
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
            if ($typ !== 't') {
                return $hodnota;
            }
            // {t}: slovník aj vzory („pred 3 mesiacmi"), inak uložený preklad údaja (názov receptu v upozornení)
            $preklad = preloz($hodnota, $jazykPrekladu);
            return $preklad !== $hodnota ? $preklad : preloz_udaj($hodnota, $jazykPrekladu);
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
    // data-preklad-ai: prihlásený — preklad.js si môže vypýtať preklad údajov, ktoré ešte preložené nie sú
    $pdo = $GLOBALS['pdo'] ?? null;
    $ai = $jazyk !== 'sk' && function_exists('is_logged_in') && is_logged_in() && $pdo instanceof PDO && preklady_available($pdo);
    return 'lang="' . $jazyk . '" data-jazyk="' . $jazyk . '"' . ($ai ? ' data-preklad-ai="1"' : '') . ($jazyk !== 'sk' ? ' class="preklada"' : '');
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

/* ======================================================================
   Preklad údajov (3.8): recepty, suroviny, kategórie, nákup, objednávky.
   Píše sa po slovensky; kto má češtinu, vidí české preklady. Ukladajú sa
   bokom v tabuľke preklady (kľúč = SHA1 slovenského textu), takže zmena
   receptu má nový kľúč a preloží sa znova. Zoznam surovín je preložený
   vopred (migrácia), ostatné preloží AI raz a potom sa už len číta.
   ====================================================================== */
const PREKLAD_DENNY_LIMIT = 4000;  // najviac toľko nových prekladov cez AI za deň (poistka)
const PREKLAD_DENNY_LIMIT_POUZIVATEL = 100; // požiadaviek na preklad cez AI na používateľa za deň (3.25, od 4.0 100; rodina 2×)

/** Limit prekladov pre všetky rodiny. */
function preklad_denny_limit_predvoleny(): int
{
    return PREKLAD_DENNY_LIMIT_POUZIVATEL;
}

/** Limit prekladov prihláseného: 4.0 — rodina môže mať vlastný (Správa → Rodiny). 0 = bez limitu. */
function preklad_denny_limit(): int
{
    return rodina_limit('ai_preklad', preklad_denny_limit_predvoleny());
}
const PREKLAD_DAVKA = 40;          // textov v jednej otázke na AI
const PREKLAD_MAX_ZNAKOV = 4000;   // dlhší text (postup) sa neprekladá

function preklady_available(PDO $pdo): bool
{
    static $vysledok = null;
    if ($vysledok === null) {
        try {
            $vysledok = (bool) $pdo->query("SHOW TABLES LIKE 'preklady'")->fetch();
        } catch (Throwable $e) {
            $vysledok = false;
        }
    }
    return $vysledok;
}

/** Text tak, ako ho porovnáva aj preklad.js: medzery zjednotené, bez medzier na krajoch. */
function preklad_normalizuj(string $text): string
{
    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
}

function preklad_kluc(string $text): string
{
    return sha1(preklad_normalizuj($text));
}

/** Text, ktorý má zmysel prekladať: aspoň jedno slovo so 4 písmenami, nie príliš dlhý. */
function preklad_ma_zmysel(string $text): bool
{
    $text = preklad_normalizuj($text);
    return $text !== '' && mb_strlen($text, 'UTF-8') <= PREKLAD_MAX_ZNAKOV && preg_match('/\p{L}{4,}/u', $text) === 1;
}

/** Uložené preklady pre texty. Návrat: [normalizovaný slovenský text => preklad]. */
function preklady_nacitaj(PDO $pdo, array $texty, string $jazyk): array
{
    if ($jazyk === 'sk' || !preklady_available($pdo)) {
        return [];
    }
    $podlaKluca = [];
    foreach ($texty as $text) {
        if (is_string($text) && preklad_ma_zmysel($text)) {
            $podlaKluca[preklad_kluc($text)] = preklad_normalizuj($text);
        }
    }
    $mapa = [];
    foreach (array_chunk(array_keys($podlaKluca), 500) as $kluce) {
        $stmt = $pdo->prepare('SELECT kluc, preklad FROM preklady WHERE jazyk = ? AND kluc IN (' . implode(',', array_fill(0, count($kluce), '?')) . ')');
        $stmt->execute(array_merge([$jazyk], $kluce));
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $mapa[$podlaKluca[$r['kluc']]] = (string) $r['preklad'];
        }
    }
    return $mapa;
}

/** Preklad jedného údaja (napr. názvu receptu v upozornení), keď je uložený; inak text nezmenený. */
function preloz_udaj(string $text, string $jazyk): string
{
    $pdo = $GLOBALS['pdo'] ?? null;
    if ($jazyk === 'sk' || !$pdo instanceof PDO) {
        return $text;
    }
    return preklady_nacitaj($pdo, [$text], $jazyk)[preklad_normalizuj($text)] ?? $text;
}

function preklad_ai_schema(): array
{
    return [
        'type' => 'object',
        'additionalProperties' => false,
        'required' => ['preklady'],
        'properties' => ['preklady' => ['type' => 'array', 'items' => [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['id', 'text'],
            'properties' => ['id' => ['type' => 'integer'], 'text' => ['type' => 'string']],
        ]]],
    ];
}

function preklad_ai_pokyny(string $jazyk): string
{
    $nazov = $jazyk === 'cs' ? 'češtiny' : $jazyk;
    return <<<TXT
Si prekladateľ v rodinnej appke na recepty. Dostaneš očíslované texty v slovenčine a každý prelož do {$nazov} — prirodzene,
ako by to napísal Čech: názvy receptov a jedál, suroviny, kategórie, postupy, poznámky, položky nákupu, texty appky.
Pravidlá:
- Zachovaj význam, množstvá, čísla, jednotky, riadky, odrážky a číslovanie krokov presne tak, ako sú.
- Mená ľudí, názvy obchodov, reštaurácií a značiek nechaj tak (Pizzeria Roma, Kaufland, Wolt).
- Text, ktorý už je po česky alebo sa neprekladá (meno, značka, skratka), vráť bez zmeny.
- Názvy jedál prelož tak, ako sa v Česku hovoria (Bravčové výpečky → Vepřové výpečky, Palacinky → Palačinky).
- Nič nepridávaj ani nevysvetľuj. Vráť JSON: preklady = zoznam {id, text} pre každý vstup s rovnakým id.
TXT;
}

/** Preklad cez AI. $texty = [id => text]. Návrat: ['ok' => true, 'preklady' => [id => text]] alebo chyba. */
function preklad_ai(array $texty, string $jazyk): array
{
    if (!function_exists('ai_dostupne') || !ai_dostupne()) {
        return ['ok' => false, 'chyba' => 'V nastaveniach appky chýba kľúč k AI.'];
    }
    $uloha = "Texty na preklad (id: text):\n" . implode("\n", array_map(
        static fn($id, $text) => $id . ': ' . str_replace("\n", ' ⏎ ', $text), array_keys($texty), $texty));
    $chyby = [];
    $zlyKluc = [];
    foreach (ai_poradie() as $sluzba) {
        foreach (ai_modely($sluzba) as $model) {
            if (isset($zlyKluc[$sluzba])) {
                continue;
            }
            $vysledok = ai_zavolaj($sluzba, $model, preklad_ai_pokyny($jazyk) . "\n- Znak ⏎ je koniec riadku, zachovaj ho.", null,
                preklad_ai_schema(), AI_TIMEOUT_SEKUND, $uloha);
            if ($vysledok['ok'] && is_array($vysledok['data']['preklady'] ?? null)) {
                $preklady = [];
                foreach ($vysledok['data']['preklady'] as $p) {
                    $id = (int) ($p['id'] ?? -1);
                    $text = trim((string) ($p['text'] ?? ''));
                    if (isset($texty[$id]) && $text !== '') {
                        $preklady[$id] = str_replace([' ⏎ ', '⏎ ', ' ⏎', '⏎'], "\n", $text);
                    }
                }
                if ($preklady) {
                    return ['ok' => true, 'preklady' => $preklady];
                }
            }
            if (!empty($vysledok['zly_kluc'])) {
                $zlyKluc[$sluzba] = true;
            }
            $chyby[] = AI_NAZVY[$sluzba] . ': ' . ($vysledok['chyba'] ?? $model . ' — odpoveď bez prekladov');
        }
    }
    return ['ok' => false, 'chyba' => $chyby ? implode('; ', $chyby) : 'žiadna AI služba nie je nastavená'];
}

/**
 * Preklady pre texty — uložené hneď, chýbajúce cez AI (po dávkach, najviac $davok otázok).
 * Návrat: [normalizovaný slovenský text => preklad] pre všetko, čo sa podarilo.
 */
function preklady_doplnit(PDO $pdo, array $texty, string $jazyk, int $davok = 2): array
{
    if ($jazyk === 'sk' || !preklady_available($pdo)) {
        return [];
    }
    $texty = array_values(array_unique(array_filter(array_map(
        static fn($t) => is_string($t) ? preklad_normalizuj($t) : '', $texty), 'preklad_ma_zmysel')));
    $mapa = preklady_nacitaj($pdo, $texty, $jazyk);
    $chybajuce = array_values(array_filter($texty, static fn($t) => !isset($mapa[$t])));
    if (!$chybajuce) {
        return $mapa;
    }
    $dnes = (int) $pdo->query("SELECT COUNT(*) FROM preklady WHERE zdroj = 'ai' AND created_at >= CURDATE()")->fetchColumn();
    if ($dnes >= PREKLAD_DENNY_LIMIT) {
        return $mapa;
    }
    @set_time_limit(AI_TIMEOUT_SEKUND * 3 * $davok + 30);
    $vloz = $pdo->prepare("INSERT INTO preklady (jazyk, kluc, sk, preklad, zdroj) VALUES (?, ?, ?, ?, 'ai')
        ON DUPLICATE KEY UPDATE preklad = IF(zdroj = 'ai', VALUES(preklad), preklad)");
    foreach (array_slice(array_chunk($chybajuce, PREKLAD_DAVKA), 0, $davok) as $davka) {
        $vysledok = preklad_ai($davka, $jazyk);
        if (!$vysledok['ok']) {
            debug_log('PREKLAD: AI nepreložilo — ' . $vysledok['chyba']);
            break;
        }
        foreach ($vysledok['preklady'] as $id => $preklad) {
            $vloz->execute([$jazyk, preklad_kluc($davka[$id]), $davka[$id], $preklad]);
            $mapa[$davka[$id]] = $preklad;
        }
    }
    return $mapa;
}

/** Používa niekto appku v tomto jazyku? (inak sa vopred nič neprekladá) */
function preklad_jazyk_pouzivany(PDO $pdo, string $jazyk): bool
{
    if (!users_maju_jazyk($pdo) || !preklady_available($pdo)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM users WHERE jazyk = ? LIMIT 1');
    $stmt->execute([$jazyk]);
    return (bool) $stmt->fetchColumn();
}

/** Po uložení receptu (na pozadí): preloží jeho názov, poznámky a suroviny pre každý jazyk, ktorý niekto používa. */
function preklad_receptu_vopred(PDO $pdo, int $receptId): void
{
    foreach (array_keys(JAZYKY) as $jazyk) {
        if ($jazyk === 'sk' || !preklad_jazyk_pouzivany($pdo, $jazyk)) {
            continue;
        }
        $recept = get_recipe($pdo, $receptId);
        if (!$recept) {
            return;
        }
        $texty = [(string) $recept['name'], (string) ($recept['ingredients'] ?? '')];
        foreach (get_all_recipe_suroviny($pdo)[$receptId] ?? [] as $s) {
            $texty[] = (string) ($s['nazov'] ?? '');
            $texty[] = (string) ($s['poznamka'] ?? '');
        }
        preklady_doplnit($pdo, $texty, $jazyk, 2);
    }
}

/**
 * Všetky údaje appky, ktoré sa ukazujú na obrazovke: recepty (názov, postup, poznámky pri surovinách),
 * suroviny, kategórie, nákup a objednávky. Každá tabuľka len ak existuje (3.24: letáky zrušené).
 */
function preklad_vsetky_texty(PDO $pdo): array
{
    $dotazy = [
        // 4.0: dáta len vlastnej rodiny (cron prekladá všetky rodiny naraz, rodina_vsetky)
        'SELECT name, ingredients FROM recipes WHERE 1 = 1' . rodina_sql() . rodina_bez_ai_sql(),
        'SELECT nazov FROM suroviny',
        'SELECT rs.poznamka FROM recept_suroviny rs JOIN recipes r ON r.id = rs.recept_id WHERE rs.poznamka IS NOT NULL' . rodina_sql('r.family_id') . rodina_bez_ai_sql('r.family_id'),
        'SELECT nazov FROM kategorie_receptov',
        'SELECT nazov, zdroj FROM nakupny_zoznam WHERE 1 = 1' . rodina_sql() . rodina_bez_ai_sql(),
        'SELECT restauracia, jedlo FROM objednane_jedla WHERE 1 = 1' . rodina_sql() . rodina_bez_ai_sql(),
    ];
    $texty = [];
    foreach ($dotazy as $sql) {
        try {
            foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_NUM) as $riadok) {
                foreach ($riadok as $hodnota) {
                    if (is_string($hodnota) && $hodnota !== '') {
                        $texty[] = $hodnota;
                    }
                }
            }
        } catch (Throwable $e) {
            // tabuľka ešte nie je (staršia databáza) — preskočiť
        }
    }
    return $texty;
}

/** Preloží vopred všetko, čo ešte preložené nie je (najviac $davok otázok na AI). Návrat: koľko pribudlo. */
function preklad_vsetko_vopred(PDO $pdo, string $jazyk, int $davok = 3): int
{
    if ($jazyk === 'sk' || !preklady_available($pdo)) {
        return 0;
    }
    $texty = preklad_vsetky_texty($pdo);
    $pred = count(preklady_nacitaj($pdo, $texty, $jazyk));
    return count(preklady_doplnit($pdo, $texty, $jazyk, $davok)) - $pred;
}

/** Cron: preklad toho, čo ešte preložené nie je, pre každý jazyk, ktorý niekto používa. */
function preklad_cron(PDO $pdo, int $davok = 3): int
{
    $spolu = 0;
    foreach (array_keys(JAZYKY) as $jazyk) {
        if ($jazyk !== 'sk' && preklad_jazyk_pouzivany($pdo, $jazyk)) {
            $spolu += preklad_vsetko_vopred($pdo, $jazyk, $davok);
        }
    }
    return $spolu;
}

/** Po uložení receptu: preklad na pozadí, až po odpovedi (nezdrží uloženie). */
function preklad_receptu_po_odpovedi(PDO $pdo, int $receptId): void
{
    if ($receptId > 0 && function_exists('po_odpovedi') && function_exists('ai_dostupne') && ai_dostupne() && preklady_available($pdo)) {
        po_odpovedi(static fn() => preklad_receptu_vopred($pdo, $receptId));
    }
}
