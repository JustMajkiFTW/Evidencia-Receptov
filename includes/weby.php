<?php
/**
 * Recepty z kuchárskych webov (3.9): Varecha.sk, Recepty.sk a Dobrú chuť (dobruchut.aktuality.sk).
 *
 *  - Tip týždňa a tip na dnešný obed: AI na týchto weboch nájde recepty na hlavné jedlo, na ktoré sú
 *    suroviny v akcii v jednom obchode. Appka každý nájdený recept otvorí a z jeho údajov (schema.org
 *    Recipe, ktoré weby majú pre vyhľadávače) overí, že aspoň 3 suroviny v akcii v ňom naozaj sú.
 *  - Varečka (a konektor pre Claude) vie hľadať na weboch (hladaj_na_webe) a prečítať recept (recept_z_webu).
 *  - Uložiť do appky: recept z webu sa prepíše do formulára receptu (AI ho prevedie na suroviny appky),
 *    s odkazom na pôvodný recept a „Zdroj: …" v postupe. Uloží sa až tlačidlom Uložiť recept.
 *
 * Pravidlá webov: appka rešpektuje robots.txt, nič nesťahuje hromadne (len recepty, ktoré našla AI,
 * do cache na týždeň), fotky z webov neberie a pri recepte vždy ukáže zdroj s odkazom
 * (Varecha.sk to vo svojich podmienkach pre AI vyžaduje). Vypnúť: RECEPTY_WEBY=0 v includes/.env.
 */

const WEBY = [
    'varecha'   => ['nazov' => 'Varecha.sk', 'domeny' => ['varecha.pravda.sk', 'varecha.sk'], 'hladat' => 'varecha.pravda.sk'],
    'receptysk' => ['nazov' => 'Recepty.sk', 'domeny' => ['recepty.sk'], 'hladat' => 'recepty.sk'],
    'dobruchut' => ['nazov' => 'Dobrú chuť', 'domeny' => ['dobruchut.aktuality.sk'], 'hladat' => 'dobruchut.aktuality.sk'],
];
const WEBY_TIPY_MAX = 3;          // koľko receptov z webov na obchod (tip na obed aj tip týždňa)
const WEBY_CACHE_DNI = 7;         // načítaný recept sa drží týždeň (nie hromadné sťahovanie)
const WEBY_HLADANIE_HODIN = 24;   // rovnaké hľadanie sa do druhého dňa neopakuje
const WEBY_STRANKA_MAX = 3 * 1024 * 1024;
const WEBY_AGENT = 'Mozilla/5.0 (compatible; EvidenciaReceptov/3.9; rodinna appka na recepty; +https://github.com/JustMajkiFTW/Evidencia-Receptov)';

/** Je hľadanie na kuchárskych weboch zapnuté? (cURL, kľúč Claude alebo Gemini, RECEPTY_WEBY nie je 0) */
function weby_zapnute(): bool
{
    return ai_env('RECEPTY_WEBY') !== '0' && function_exists('curl_init') && weby_ai_sluzby() !== [];
}

/** Služby, ktoré vedia hľadať na webe (Claude — web_search, Gemini — Google Search), v poradí z AI_PORADIE. */
function weby_ai_sluzby(): array
{
    return array_values(array_filter(ai_poradie(), static fn($s) => in_array($s, ['claude', 'gemini'], true)));
}

/** Názov webu („Varecha.sk") podľa kľúča. */
function weby_nazov(?string $web): ?string
{
    return $web !== null && isset(WEBY[$web]) ? WEBY[$web]['nazov'] : null;
}

/** Ktorý z webov je adresa (kľúč z WEBY), alebo null — iné weby appka neotvára. Len https a http. */
function weby_web_z_adresy(string $url): ?string
{
    $casti = parse_url(trim($url));
    if (!is_array($casti) || !in_array(strtolower($casti['scheme'] ?? ''), ['https', 'http'], true) || empty($casti['host'])) {
        return null;
    }
    $host = strtolower($casti['host']);
    foreach (WEBY as $kluc => $w) {
        foreach ($w['domeny'] as $d) {
            if ($host === $d || str_ends_with($host, '.' . $d)) {
                return $kluc;
            }
        }
    }
    return null;
}

/** Adresa bez sledovacích parametrov a kotvy, vždy https (rovnaký recept = rovnaký kľúč v cache). */
function weby_cista_adresa(string $url): string
{
    $c = parse_url(trim($url));
    if (!is_array($c) || empty($c['host'])) {
        return trim($url);
    }
    $dotaz = '';
    if (!empty($c['query'])) {
        parse_str($c['query'], $p);
        $p = array_filter($p, static fn($k) => !preg_match('/^(utm_|fbclid|gclid|ref$)/i', (string) $k), ARRAY_FILTER_USE_KEY);
        $dotaz = $p ? '?' . http_build_query($p) : '';
    }
    return 'https://' . strtolower($c['host']) . ($c['path'] ?? '/') . $dotaz;
}

function weby_cache_priecinok(): string
{
    $priecinok = __DIR__ . '/cache/weby';
    if (!is_dir($priecinok)) {
        @mkdir($priecinok, 0775, true);
    }
    return $priecinok;
}

/** GET stránky webu. Návrat: [kód, telo, chyba]. */
function weby_http_get(string $url, int $timeout = 15): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 4,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => WEBY_AGENT,
        CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: sk-SK,sk;q=0.9'],
        // väčšiu stránku nečítať celú
        CURLOPT_NOPROGRESS     => false,
        CURLOPT_XFERINFOFUNCTION => static fn($ch, $spolu, $stiahnute) => $stiahnute > WEBY_STRANKA_MAX ? 1 : 0,
    ]);
    $telo = curl_exec($ch);
    $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $konecna = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $chyba = curl_error($ch);
    curl_close($ch);
    // presmerovanie mimo povolených webov sa nečíta
    if ($konecna !== '' && weby_web_z_adresy($konecna) === null) {
        return [0, '', 'presmerované mimo webu (' . $konecna . ')'];
    }
    return [$kod, is_string($telo) ? $telo : '', $chyba];
}

/* ----------------------------------------------------------------------
   robots.txt — appka číta len to, čo web robotom dovoľuje
   ---------------------------------------------------------------------- */

/**
 * Pravidlá z robots.txt pre appku: skupina „User-agent: *" (alebo evidenciareceptov, keď ju web má).
 * Návrat: ['allow' => [cesty], 'disallow' => [cesty]].
 */
function weby_robots_pravidla(string $robots): array
{
    $skupiny = [];
    $agenti = [];
    $pravidla = null;
    foreach (preg_split('/\r\n|\r|\n/', $robots) ?: [] as $riadok) {
        $riadok = trim(preg_replace('/#.*$/', '', $riadok) ?? '');
        if ($riadok === '' || !str_contains($riadok, ':')) {
            continue;
        }
        [$kluc, $hodnota] = array_map('trim', explode(':', $riadok, 2));
        $kluc = strtolower($kluc);
        if ($kluc === 'user-agent') {
            if ($pravidla !== null) { // nová skupina
                $agenti = [];
                $pravidla = null;
            }
            $agenti[] = strtolower($hodnota);
            continue;
        }
        if (!in_array($kluc, ['allow', 'disallow'], true) || !$agenti) {
            continue;
        }
        if ($pravidla === null) {
            $pravidla = ['allow' => [], 'disallow' => []];
            foreach ($agenti as $a) {
                $skupiny[$a] ??= ['allow' => [], 'disallow' => []];
            }
        }
        if ($hodnota !== '') {
            foreach ($agenti as $a) {
                $skupiny[$a][$kluc][] = $hodnota;
            }
        }
    }
    return $skupiny['evidenciareceptov'] ?? $skupiny['*'] ?? ['allow' => [], 'disallow' => []];
}

/** Sedí cesta na vzor z robots.txt? (* = čokoľvek, $ = koniec) Návrat: dĺžka vzoru alebo -1. */
function weby_robots_zhoda(string $vzor, string $cesta): int
{
    $regex = '#^' . str_replace(['\*', '\$'], ['.*', '$'], preg_quote($vzor, '#')) . '#';
    return preg_match($regex, $cesta) ? strlen($vzor) : -1;
}

/** Dovoľuje robots.txt appke túto cestu? Rozhoduje najdlhší sediaci vzor, pri zhode Allow. */
function weby_robots_dovoli(array $pravidla, string $cesta): bool
{
    $allow = max(array_merge([-1], array_map(static fn($v) => weby_robots_zhoda($v, $cesta), $pravidla['allow'])));
    $disallow = max(array_merge([-1], array_map(static fn($v) => weby_robots_zhoda($v, $cesta), $pravidla['disallow'])));
    return $disallow < 0 || $allow >= $disallow;
}

/** Môže appka otvoriť adresu? robots.txt sa pamätá deň; keď ho web nemá (404), dovolené je všetko. */
function weby_robots_povolene(string $url): bool
{
    $c = parse_url($url);
    $host = strtolower((string) ($c['host'] ?? ''));
    if ($host === '') {
        return false;
    }
    $subor = weby_cache_priecinok() . '/robots-' . preg_replace('/[^a-z0-9.-]/', '', $host) . '.txt';
    if (is_file($subor) && filemtime($subor) > time() - 86400) {
        $robots = (string) file_get_contents($subor);
    } else {
        [$kod, $telo] = weby_http_get('https://' . $host . '/robots.txt', 10);
        if ($kod === 200) {
            $robots = $telo;
        } elseif ($kod === 401 || $kod === 403) {
            $robots = "User-agent: *\nDisallow: /"; // web robotov nechce vôbec
        } elseif ($kod >= 400 && $kod < 500) {
            $robots = ''; // robots.txt nemá
        } else {
            return false; // web neodpovedá — skúsi sa inokedy
        }
        @file_put_contents($subor, $robots, LOCK_EX);
    }
    $cesta = ($c['path'] ?? '/') . (isset($c['query']) ? '?' . $c['query'] : '');
    return weby_robots_dovoli(weby_robots_pravidla($robots), $cesta);
}

/* ----------------------------------------------------------------------
   Recept zo stránky — údaje schema.org Recipe (JSON-LD)
   ---------------------------------------------------------------------- */

/** Minúty z ISO 8601 („PT1H30M" → 90), alebo null. */
function weby_minuty($trvanie): ?int
{
    if (!is_string($trvanie) || !preg_match('/^P(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:\d+S)?)?$/i', trim($trvanie), $m)) {
        return null;
    }
    $min = (int) ($m[1] ?? 0) * 1440 + (int) ($m[2] ?? 0) * 60 + (int) ($m[3] ?? 0);
    return $min > 0 && $min < 10000 ? $min : null;
}

/** Čistý text z hodnoty JSON-LD (HTML značky a entity preč). */
function weby_text($hodnota): string
{
    if (is_array($hodnota)) {
        $hodnota = $hodnota['name'] ?? $hodnota['text'] ?? (array_is_list($hodnota) ? implode(', ', array_map('weby_text', $hodnota)) : '');
    }
    if (!is_scalar($hodnota)) {
        return '';
    }
    $text = html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string) $hodnota)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '');
}

/** Kroky postupu z recipeInstructions (text, zoznam, HowToStep, HowToSection). */
function weby_kroky($postup): array
{
    if (is_string($postup)) {
        return array_values(array_filter(array_map('trim', preg_split('/\n+/', weby_text($postup)) ?: []), 'strlen'));
    }
    if (!is_array($postup)) {
        return [];
    }
    if (!array_is_list($postup)) {
        $postup = [$postup];
    }
    $kroky = [];
    foreach ($postup as $k) {
        if (is_array($k) && isset($k['itemListElement'])) {
            $kroky = array_merge($kroky, weby_kroky($k['itemListElement'])); // HowToSection
        } elseif (($t = weby_text(is_array($k) ? ($k['text'] ?? $k['name'] ?? '') : $k)) !== '') {
            $kroky[] = $t;
        }
    }
    return $kroky;
}

/** Nájde objekt typu Recipe v dátach JSON-LD (aj v @graph a zoznamoch). */
function weby_najdi_recept($data): ?array
{
    if (!is_array($data)) {
        return null;
    }
    $typ = $data['@type'] ?? null;
    if ($typ === 'Recipe' || (is_array($typ) && in_array('Recipe', $typ, true))) {
        return $data;
    }
    foreach (array_is_list($data) ? $data : ($data['@graph'] ?? []) as $polozka) {
        if (($r = weby_najdi_recept($polozka)) !== null) {
            return $r;
        }
    }
    return null;
}

/**
 * Recept z HTML stránky podľa schema.org (JSON-LD). Návrat: ['nazov', 'autor', 'suroviny' => [riadky],
 * 'postup' => [kroky], 'porcie', 'cas'], alebo null, keď stránka recept v údajoch nemá.
 */
function weby_recept_z_html(string $html): ?array
{
    if (!preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
        return null;
    }
    foreach ($m[1] as $json) {
        $data = json_decode(trim($json), true);
        if (!is_array($data)) {
            $data = json_decode(trim(preg_replace('/[\x00-\x1F]+/', ' ', $json) ?? ''), true); // zalomenia v texte
        }
        $r = weby_najdi_recept($data);
        if ($r === null) {
            continue;
        }
        $suroviny = array_values(array_filter(array_map('weby_text', (array) ($r['recipeIngredient'] ?? $r['ingredients'] ?? [])), 'strlen'));
        $porcie = null;
        foreach ((array) ($r['recipeYield'] ?? []) as $y) {
            if (preg_match('/\d+/', (string) (is_scalar($y) ? $y : ''), $c) && (int) $c[0] >= 1 && (int) $c[0] <= 99) {
                $porcie = (int) $c[0];
                break;
            }
        }
        $autor = $r['author'] ?? null;
        if (is_array($autor) && array_is_list($autor)) {
            $autor = $autor[0] ?? null;
        }
        return [
            'nazov'    => mb_substr(weby_text($r['name'] ?? ''), 0, 200, 'UTF-8'),
            'autor'    => mb_substr(weby_text($autor), 0, 100, 'UTF-8') ?: null,
            'suroviny' => array_slice($suroviny, 0, 80),
            'postup'   => array_slice(weby_kroky($r['recipeInstructions'] ?? null), 0, 60),
            'porcie'   => $porcie,
            'cas'      => weby_minuty($r['totalTime'] ?? null) ?? weby_minuty($r['cookTime'] ?? null),
        ];
    }
    return null;
}

/** Viditeľný text stránky (bez skriptov, štýlov, hlavičky a päty) — keď stránka nemá údaje receptu. */
function weby_text_stranky(string $html): string
{
    $html = preg_replace('#<(script|style|noscript|svg|header|footer|nav|aside|form)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
    $html = preg_replace('#<(br|/p|/li|/h\d|/div|/tr)\b[^>]*>#i', "\n", $html) ?? '';
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '';
    return trim(preg_replace('/\s*\n\s*/', "\n", $text) ?? '');
}

/**
 * Otvorí recept na jednom z webov (s ohľadom na robots.txt) a vráti jeho údaje: ['url', 'web', 'web_nazov',
 * 'nazov', 'autor', 'suroviny', 'postup', 'porcie', 'cas', 'text' (keď údaje receptu chýbajú)].
 * Pamätá sa WEBY_CACHE_DNI. Návrat: údaje alebo ['chyba' => text].
 */
function weby_nacitaj(string $url): array
{
    $web = weby_web_z_adresy($url);
    if ($web === null) {
        return ['chyba' => 'Recepty viem otvoriť len z webov ' . implode(', ', array_column(WEBY, 'nazov')) . '.'];
    }
    $url = weby_cista_adresa($url);
    $subor = weby_cache_priecinok() . '/recept-' . md5($url) . '.json';
    if (is_file($subor) && filemtime($subor) > time() - WEBY_CACHE_DNI * 86400) {
        $ulozene = json_decode((string) file_get_contents($subor), true);
        if (is_array($ulozene)) {
            return $ulozene;
        }
    }
    if (!weby_robots_povolene($url)) {
        return ['chyba' => WEBY[$web]['nazov'] . ' túto stránku robotom nedovoľuje otvoriť (robots.txt), otvor ju v prehliadači.'];
    }
    [$kod, $html, $chyba] = weby_http_get($url);
    if ($kod !== 200 || $html === '') {
        debug_log('WEBY: ' . $url . ' sa nedá otvoriť (' . $kod . ($chyba !== '' ? ', ' . $chyba : '') . ')');
        return ['chyba' => 'Recept na ' . WEBY[$web]['nazov'] . ' sa teraz nedá otvoriť' . ($kod === 404 ? ' (stránka už neexistuje)' : '') . '.'];
    }
    $recept = weby_recept_z_html($html);
    $vysledok = ['url' => $url, 'web' => $web, 'web_nazov' => WEBY[$web]['nazov']] + ($recept ?? [
        'nazov' => preg_match('#<title[^>]*>(.*?)</title>#is', $html, $t) ? mb_substr(weby_text($t[1]), 0, 200, 'UTF-8') : '',
        'autor' => null, 'suroviny' => [], 'postup' => [], 'porcie' => null, 'cas' => null,
    ]);
    if (!$recept) {
        $vysledok['text'] = mb_substr(weby_text_stranky($html), 0, 15000, 'UTF-8');
    }
    @file_put_contents($subor, json_encode($vysledok, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $vysledok;
}

/* ----------------------------------------------------------------------
   Hľadanie receptov na weboch cez AI (Claude: web_search, Gemini: Google Search)
   ---------------------------------------------------------------------- */

/**
 * Nájde recepty na weboch. $uloha = čo hľadať (slovenská veta). Návrat: [['url', 'web', 'nazov']]
 * (len adresy z povolených webov, bez duplicít), prázdne pri chybe. Rovnaké hľadanie sa pamätá WEBY_HLADANIE_HODIN.
 */
function weby_hladaj(string $uloha, int $max = 5): array
{
    if (!weby_zapnute()) {
        return [];
    }
    $subor = weby_cache_priecinok() . '/hladanie-' . md5($uloha . '|' . $max) . '.json';
    if (is_file($subor) && filemtime($subor) > time() - WEBY_HLADANIE_HODIN * 3600) {
        $ulozene = json_decode((string) file_get_contents($subor), true);
        if (is_array($ulozene)) {
            return $ulozene;
        }
    }
    $weby = implode(', ', array_map(static fn($w) => $w['nazov'] . ' (' . $w['hladat'] . ')', WEBY));
    $pokyny = 'Si pomocník slovenskej rodinnej appky na recepty. Hľadáš recepty LEN na týchto kuchárskych weboch: ' . $weby . '. '
        . 'Vyber konkrétne stránky receptov (nie kategórie, články ani diskusie), najviac ' . $max . ' rôznych jedál. '
        . 'Na konci vráť len JSON bez ďalšieho textu: {"recepty": [{"url": "celá adresa stránky receptu", "nazov": "názov receptu"}]}. '
        . 'Adresy ber len z výsledkov hľadania, nič si nevymýšľaj. Keď nič vhodné nenájdeš, vráť {"recepty": []}.';
    $najdene = [];
    $chyby = [];
    foreach (weby_ai_sluzby() as $sluzba) {
        $r = $sluzba === 'claude' ? weby_hladaj_claude($pokyny, $uloha) : weby_hladaj_gemini($pokyny, $uloha);
        if ($r['ok']) {
            $najdene = $r['recepty'];
            break;
        }
        $chyby[] = AI_NAZVY[$sluzba] . ': ' . $r['chyba'];
    }
    if ($chyby && !$najdene) {
        debug_log('WEBY: hľadanie zlyhalo — ' . implode('; ', $chyby));
        return [];
    }
    $vysledok = [];
    foreach ($najdene as $n) {
        $url = is_array($n) ? (string) ($n['url'] ?? '') : '';
        $web = weby_web_z_adresy($url);
        if ($web === null) {
            continue;
        }
        $url = weby_cista_adresa($url);
        $vysledok[$url] ??= ['url' => $url, 'web' => $web, 'nazov' => mb_substr(weby_text($n['nazov'] ?? ''), 0, 200, 'UTF-8')];
    }
    $vysledok = array_slice(array_values($vysledok), 0, $max);
    @file_put_contents($subor, json_encode($vysledok, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $vysledok;
}

/** Claude s nástrojom web_search obmedzeným na povolené weby. Návrat: ['ok', 'recepty'] alebo ['ok' => false, 'chyba']. */
function weby_hladaj_claude(string $pokyny, string $uloha): array
{
    $sprava = [['role' => 'user', 'content' => $uloha]];
    $chyby = [];
    foreach (ai_modely('claude') as $model) {
        $spravy = $sprava;
        for ($kolo = 0; $kolo < 3; $kolo++) { // pause_turn = server hľadá dlhšie, pokračuje sa
            [$kod, $telo, $chybaCurl] = ai_http_post(ai_adresa('claude') . '/messages',
                ['x-api-key: ' . ai_env('ANTHROPIC_API_KEY'), 'anthropic-version: 2023-06-01'], [
                    'model' => $model, 'max_tokens' => 4000, 'system' => $pokyny, 'messages' => $spravy,
                    'tools' => [['type' => 'web_search_20250305', 'name' => 'web_search', 'max_uses' => 4,
                        'allowed_domains' => array_values(array_column(WEBY, 'hladat')),
                        'user_location' => ['type' => 'approximate', 'country' => 'SK', 'timezone' => 'Europe/Bratislava']]],
                ], 120);
            if ($kod !== 200) {
                $chyby[] = $model . ' — ' . ai_popis_chyby($kod, $telo, $chybaCurl);
                break;
            }
            $data = json_decode($telo, true);
            if (($data['stop_reason'] ?? '') === 'pause_turn') {
                $spravy = array_merge($sprava, [['role' => 'assistant', 'content' => $data['content'] ?? []]]);
                continue;
            }
            $json = ai_json_z_textu((string) ai_text_odpovede('claude', $data));
            if (!is_array($json['recepty'] ?? null)) {
                $chyby[] = $model . ' — nečitateľná odpoveď';
                break;
            }
            return ['ok' => true, 'recepty' => $json['recepty']];
        }
        if ($chyby && str_contains(end($chyby), '(401)')) {
            break;
        }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby) ?: 'bez odpovede'];
}

/** Gemini s Google Search. Adresy z presmerovaní Google (grounding) sa rozbalia. */
function weby_hladaj_gemini(string $pokyny, string $uloha): array
{
    $chyby = [];
    foreach (ai_modely('gemini') as $model) {
        [$kod, $telo, $chybaCurl] = ai_http_post(ai_adresa('gemini') . '/models/' . rawurlencode($model) . ':generateContent',
            ['x-goog-api-key: ' . ai_env('GEMINI_API_KEY')], [
                'systemInstruction' => ['parts' => [['text' => $pokyny]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $uloha . "\nHľadaj napr. site:" . implode(' OR site:', array_column(WEBY, 'hladat'))]]]],
                'tools' => [['google_search' => new stdClass()]],
            ], 120);
        if ($kod !== 200) {
            $chyby[] = $model . ' — ' . ai_popis_chyby($kod, $telo, $chybaCurl);
            if ($kod === 401 || $kod === 403) {
                break;
            }
            continue;
        }
        $data = json_decode($telo, true);
        $json = ai_json_z_textu((string) ai_text_odpovede('gemini', $data));
        if (!is_array($json['recepty'] ?? null)) {
            $chyby[] = $model . ' — nečitateľná odpoveď';
            continue;
        }
        $recepty = [];
        foreach ($json['recepty'] as $r) {
            if (is_array($r) && is_string($r['url'] ?? null)) {
                $r['url'] = weby_rozbal_presmerovanie($r['url']);
                $recepty[] = $r;
            }
        }
        return ['ok' => true, 'recepty' => $recepty];
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby) ?: 'bez odpovede'];
}

/** Adresa presmerovania z výsledkov Google (vertexaisearch…/grounding-api-redirect/…) → skutočná adresa. */
function weby_rozbal_presmerovanie(string $url): string
{
    if (!str_contains($url, 'grounding-api-redirect')) {
        return $url;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 8, CURLOPT_USERAGENT => WEBY_AGENT]);
    curl_exec($ch);
    $ciel = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return $ciel !== '' ? $ciel : $url;
}

/* ----------------------------------------------------------------------
   Tipy z webov na suroviny v akcii (tip na dnešný obed, tip týždňa)
   ---------------------------------------------------------------------- */

/**
 * Kmeň slova bez pádovej koncovky (bez diakritiky): „prsia" aj „pŕs" → „prs", „papriky" → „paprik",
 * „kuracích" → „kurac", „maslo" → „masl" (≠ „mäso" → „mas"). Kmeň má aspoň 3 písmená.
 */
function weby_kmen(string $slovo): string
{
    foreach (['iach', 'eho', 'emu', 'ich', 'ych', 'ami', 'ach', 'och', 'ovi', 'ov', 'om', 'mi', 'ou', 'ej', 'ie', 'ia', 'ii', 'ym', 'im',
            'a', 'e', 'i', 'o', 'u', 'y'] as $koncovka) {
        if (str_ends_with($slovo, $koncovka) && strlen($slovo) - strlen($koncovka) >= 3) {
            return substr($slovo, 0, -strlen($koncovka));
        }
    }
    return $slovo;
}

/** Kmene slov textu (bez diakritiky, slová kratšie ako 3 písmená sa vynechajú — „na", „s"). */
function weby_kmene(string $text): array
{
    $slova = preg_split('/[^a-z0-9]+/', surovina_key($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return array_values(array_unique(array_map('weby_kmen', array_filter($slova, static fn($s) => strlen($s) >= 3 && !ctype_digit($s)))));
}

/**
 * Ktoré suroviny v akcii ($vAkcii: názov → akcia) recept naozaj má: všetky slová suroviny musia byť v jednom riadku
 * surovín receptu (porovnávajú sa kmene, pád nevadí); množstvo sa vezme z riadku („500 g kuracích pŕs"). Návrat: suroviny tipu.
 */
function weby_suroviny_v_akcii(array $riadky, array $vAkcii): array
{
    $vysledok = [];
    $kmeneRiadkov = array_map(static fn($r) => weby_kmene((string) $r), $riadky);
    foreach ($vAkcii as $nazov => $a) {
        $kmene = weby_kmene((string) $nazov);
        if (!$kmene) {
            continue;
        }
        foreach ($kmeneRiadkov as $i => $riadok) {
            if (array_diff($kmene, $riadok) !== []) {
                continue;
            }
            $m = shopping_rozpoznaj_mnozstvo((string) $riadky[$i]);
            $mnozstvo = $m['mnozstvo'] !== null && $m['mnozstvo'] > 0 ? (float) $m['mnozstvo'] : null;
            $jednotka = $mnozstvo !== null && in_array($m['jednotka'], SUROVINA_JEDNOTKY, true) ? $m['jednotka'] : null;
            $vysledok[] = ['nazov' => $a['surovina'], 'surovina_id' => $a['surovina_id'], 'mnozstvo' => $mnozstvo, 'jednotka' => $jednotka,
                'produkt' => $a['produkt'], 'cena' => $a['cena'], 'povodna_cena' => $a['povodna_cena'] ?? null, 'podmienka' => $a['podmienka']];
            break;
        }
    }
    return $vysledok;
}

/**
 * Recepty z webov na suroviny v akcii v obchode: AI nájde recepty na hlavné jedlo, appka každý otvorí a nechá len tie,
 * kde sú aspoň LETAKY_MIN_SUROVIN suroviny v akcii. Návrat: tipy ['obchod', 'web', 'url', 'nazov', 'autor', 'suroviny'],
 * najviac surovín v akcii prvé.
 */
function weby_tipy_pre_obchod(string $obchod, array $akcie, int $max = WEBY_TIPY_MAX): array
{
    $vAkcii = letaky_v_akcii_v_obchode($akcie, $obchod);
    if (count($vAkcii) < LETAKY_MIN_SUROVIN || !weby_zapnute()) {
        return [];
    }
    $nazvy = array_slice(array_keys($vAkcii), 0, 40);
    $uloha = 'Tento týždeň sú v obchode ' . LETAKY_OBCHODY[$obchod]['nazov'] . ' v akcii tieto suroviny: ' . implode('; ', $nazvy) . '. '
        . 'Nájdi na weboch ' . ($max + 3) . ' receptov na hlavné jedlo na obed (aj ľahké alebo fit, nie polievky, raňajky, dezerty, koláče, '
        . 'pečivo ani nátierky), z ktorých každý použije aspoň ' . LETAKY_MIN_SUROVIN . ' z týchto surovín — čím viac, tým lepšie. '
        . 'Bežné slovenské rodinné jedlá, rôzne druhy mäsa a príloh.';
    $tipy = [];
    foreach (weby_hladaj($uloha, $max + 3) as $n) {
        $r = weby_nacitaj($n['url']);
        if (isset($r['chyba']) || !$r['suroviny']) {
            // bez údajov receptu (zoznamu surovín) sa tip neodporučí
            debug_log('WEBY: ' . $n['url'] . ' sa na tip nehodí — ' . ($r['chyba'] ?? 'stránka nemá údaje receptu (schema.org)'));
            continue;
        }
        $suroviny = weby_suroviny_v_akcii($r['suroviny'], $vAkcii);
        if (count($suroviny) < LETAKY_MIN_SUROVIN) {
            debug_log('WEBY: ' . $r['nazov'] . ' (' . $r['url'] . ') má v akcii len ' . count($suroviny) . ' suroviny');
            continue;
        }
        $tipy[$r['url']] = ['obchod' => $obchod, 'web' => $r['web'], 'url' => $r['url'], 'nazov' => $r['nazov'] ?: $n['nazov'],
            'autor' => $r['autor'], 'cas' => $r['cas'], 'suroviny' => $suroviny];
    }
    $tipy = array_values($tipy);
    usort($tipy, static fn($a, $b) => count($b['suroviny']) <=> count($a['suroviny']));
    return array_slice($tipy, 0, $max);
}

/** Súbor so zásobou tipov z webov pre obchod (vybrané pre aktuálne akcie). */
function weby_uvod_subor(string $obchod): string
{
    return letaky_cache_priecinok() . '/uvod-web-' . preg_replace('/[^a-z]/', '', $obchod) . '.json';
}

/** Tipy z webov, ktoré platia pre aktuálne akcie obchodu (bez hľadania). */
function weby_uvod_tipy(array $akcie, string $obchod): array
{
    $subor = weby_uvod_subor($obchod);
    $data = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
    return is_array($data) && ($data['znacka'] ?? '') === letaky_uvod_znacka($akcie, $obchod) ? ($data['tipy'] ?? []) : [];
}

/** Obchody s akciami, pre ktoré ešte nie sú tipy z webov (alebo sa naposledy nenašli pred viac ako 12 hodinami). */
function weby_uvod_chybaju(array $akcie): array
{
    if (!$akcie || !weby_zapnute()) {
        return [];
    }
    $chybaju = [];
    foreach (array_unique(array_column($akcie, 'obchod')) as $obchod) {
        $subor = weby_uvod_subor($obchod);
        $data = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
        if (!is_array($data) || ($data['znacka'] ?? '') !== letaky_uvod_znacka($akcie, $obchod)
                || (!($data['tipy'] ?? []) && (int) ($data['cas'] ?? 0) < time() - 2 * LETAKY_KONTROLA_HODIN * 3600)) {
            $chybaju[] = $obchod;
        }
    }
    return $chybaju;
}

/** Vyhľadá a uloží tipy z webov pre obchod (aj prázdne — aby sa hneď nehľadalo znova). Návrat: tipy. */
function weby_uvod_priprav_obchod(array $akcie, string $obchod): array
{
    $tipy = weby_tipy_pre_obchod($obchod, $akcie);
    @file_put_contents(weby_uvod_subor($obchod), json_encode(['znacka' => letaky_uvod_znacka($akcie, $obchod), 'cas' => time(),
        'tipy' => $tipy], JSON_UNESCAPED_UNICODE), LOCK_EX);
    if ($tipy) {
        debug_log('WEBY: tipy pre ' . $obchod . ': ' . implode(', ', array_map(static fn($t) => $t['nazov'] . ' (' . WEBY[$t['web']]['nazov'] . ')', $tipy)));
    }
    return $tipy;
}

/** Najlepší tip z webov pre obchod (tip týždňa): zo zásoby, a keď ešte nie je, vyhľadá ho. */
function weby_tip_tyzdna(array $akcie, string $obchod): ?array
{
    $tipy = in_array($obchod, weby_uvod_chybaju($akcie), true) ? weby_uvod_priprav_obchod($akcie, $obchod) : weby_uvod_tipy($akcie, $obchod);
    return $tipy[0] ?? null;
}

/** Tip z webov s adresou, ktorý platí pre aktuálne akcie obchodu, alebo null. */
function weby_uvod_tip(array $akcie, string $obchod, string $url): ?array
{
    foreach (weby_uvod_tipy($akcie, $obchod) as $t) {
        if (($t['url'] ?? '') === weby_cista_adresa($url)) {
            return $t;
        }
    }
    return null;
}

/** Má tabuľka letaky_tipy stĺpce pre recept z webu? (migrácia 3.9) */
function weby_tipy_v_db(PDO $pdo): bool
{
    static $je = null;
    if ($je === null) {
        try {
            $je = (bool) $pdo->query("SHOW COLUMNS FROM letaky_tipy LIKE 'web_url'")->fetch();
        } catch (Throwable $e) {
            $je = false;
        }
    }
    return $je;
}

/* ----------------------------------------------------------------------
   Uložiť do appky — recept z webu do formulára receptu
   ---------------------------------------------------------------------- */

/** Riadok „Zdroj: Varecha.sk, autor: …" na koniec postupu (weby to pri prevzatí receptu vyžadujú). */
function weby_zdroj_text(array $r): string
{
    return 'Zdroj: ' . $r['web_nazov'] . (!empty($r['autor']) ? ', autor: ' . $r['autor'] : '') . ' (' . $r['url'] . ')';
}

/**
 * Recept z webu → návrh do formulára receptu (rovnaký tvar ako recept z fotky): AI prevedie suroviny na názvy
 * zo zoznamu appky, postup ostane s riadkom Zdroj. Návrat: ['success', 'vysledok', 'url', 'zdroj'] alebo chyba.
 */
function weby_recept_do_formulara(PDO $pdo, int $userId, string $url): array
{
    if (!weby_zapnute() || !ai_dostupne()) {
        return ['success' => false, 'error' => 'Recepty z webov nie sú zapnuté (v includes/.env chýba kľúč k AI).'];
    }
    if (ai_zostava($pdo, $userId) === 0) {
        return ['success' => false, 'error' => 'Dnešný počet použití AI je minutý. Zajtra to pôjde znova, dovtedy otvor recept na webe.'];
    }
    $r = weby_nacitaj($url);
    if (isset($r['chyba'])) {
        return ['success' => false, 'error' => $r['chyba']];
    }
    $suroviny = get_all_suroviny($pdo);
    $kategorie = array_values(array_filter(get_recipe_categories($pdo), static fn($k) => empty($k['mimo_zoznamu'])));
    $pokyny = 'Si pomocník v slovenskej rodinnej appke na recepty. Dostaneš recept z kuchárskeho webu a vrátiš ho ako JSON podľa schémy, '
        . 'typ = "recept". Prepíš ho verne, nič nevymýšľaj ani nevynechávaj. Všetko po slovensky (český text prelož). '
        . 'Názov suroviny ber prednostne zo zoznamu surovín appky presne tak, ako je napísaný, inak krátky názov v 1. páde s veľkým začiatočným písmenom '
        . '(„500 g kuracích pŕs" → Kuracie prsia, 500, g). Množstvo ako číslo (zlomky prepočítaj, dkg na g), jednotka len z povolených, '
        . 'kusy bez jednotky majú „ks"; spresnenie (nakrájaná, podľa chuti) do poznámky. Postup v krátkych očíslovaných krokoch. '
        . 'kategoria = jeden z kľúčov: ' . implode(', ', array_map(static fn($k) => (string) $k['kluc'], $kategorie)) . ' (alebo prázdne). '
        . "\n\nZoznam surovín v appke: " . implode(', ', array_column($suroviny, 'nazov'));
    $uloha = 'RECEPT Z WEBU ' . $r['web_nazov'] . ":\nNázov: " . $r['nazov']
        . ($r['porcie'] ? "\nPorcie: " . $r['porcie'] : '') . ($r['cas'] ? "\nČas: " . $r['cas'] . ' min' : '')
        . ($r['suroviny'] ? "\nSuroviny:\n- " . implode("\n- ", $r['suroviny']) : '')
        . ($r['postup'] ? "\nPostup:\n" . implode("\n", array_map(static fn($k, $i) => ($i + 1) . '. ' . $k, $r['postup'], array_keys($r['postup']))) : '')
        . (!$r['suroviny'] && !empty($r['text']) ? "\nText stránky (recept nájdi v ňom):\n" . mb_substr($r['text'], 0, 12000, 'UTF-8') : '');
    $schema = ai_schema($kategorie);
    $chyby = [];
    foreach (ai_poradie() as $sluzba) {
        foreach (ai_modely($sluzba) as $model) {
            $v = ai_zavolaj($sluzba, $model, $pokyny, null, $schema, 60, $uloha);
            if ($v['ok']) {
                ai_zapis_pouzitie($pdo, $userId, $sluzba, true, $chyby ? implode('; ', $chyby) : null);
                $navrh = ai_spracuj_vysledok($v['data'], $suroviny, $kategorie);
                $navrh['typ'] = 'recept';
                $navrh['nazov'] = $navrh['nazov'] ?: $r['nazov'];
                $navrh['porcie'] ??= $r['porcie'];
                $navrh['cas_pripravy'] ??= $r['cas'];
                $navrh['postup'] = trim($navrh['postup'] . "\n\n" . weby_zdroj_text($r));
                return ['success' => true, 'vysledok' => $navrh, 'url' => $r['url'], 'zdroj' => $r['web_nazov']];
            }
            $chyby[] = AI_NAZVY[$sluzba] . ': ' . $v['chyba'];
            if (!empty($v['zly_kluc'])) {
                break;
            }
        }
    }
    ai_zapis_pouzitie($pdo, $userId, null, false, implode('; ', $chyby));
    debug_log('WEBY: recept ' . $r['url'] . ' sa nepodarilo prepísať: ' . implode('; ', $chyby));
    return ['success' => false, 'error' => ai_limit_minuty($chyby) ? AI_HLASKA_LIMIT : 'Recept sa teraz nepodarilo prepísať. Skús to o chvíľu znova.'];
}

/** Tlačidlo Do nákupu pri tipe z webu na úvode: suroviny v akcii do nákupu. */
function weby_do_nakupu(PDO $pdo, int $userId, string $kto, string $obchod, string $url): array
{
    $tip = isset(LETAKY_OBCHODY[$obchod]) ? weby_uvod_tip(letaky_aktualne_akcie($pdo), $obchod, $url) : null;
    if (!$tip || empty($tip['suroviny'])) {
        return ['success' => false, 'error' => 'Tento tip už neplatí — akcie sa medzitým zmenili. Obnov stránku.'];
    }
    $pocet = letaky_do_nakupu($pdo, $userId, $kto, $tip['suroviny'], (string) $tip['nazov'], null);
    return ['success' => true, 'pridane' => $pocet,
        'message' => 'Do nákupu (' . LETAKY_OBCHODY[$obchod]['nazov'] . '): ' . letaky_vymenuj(array_column($tip['suroviny'], 'nazov')) . '.'];
}
