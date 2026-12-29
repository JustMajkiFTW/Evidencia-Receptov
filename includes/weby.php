<?php
/**
 * Recepty z kuchárskych webov (3.9): Varecha.sk, Recepty.sk a Dobrú chuť (dobruchut.aktuality.sk).
 * Od 3.10 si admin weby spravuje sám (Správa → Kuchárske weby, tabuľka kucharske_weby): pridá ďalší,
 * vypne ho alebo zmení poradie — appka hľadá najprv na prvom webe, potom na ďalších. Bez migrácie 3.10
 * platia tri weby z WEBY_PREDVOLENE.
 *
 *  - Tip na dnešný obed (3.24, predtým podľa akcií v letákoch): AI raz za týždeň nájde na týchto weboch
 *    zásobu receptov na hlavné jedlo; appka každý otvorí a nechá len tie s údajmi receptu (schema.org
 *    Recipe). Pri každom otvorení úvodu sa ukáže náhodne jeden z nich.
 *  - Varečka (a konektor pre Claude) vie hľadať na weboch (hladaj_na_webe) a prečítať recept (recept_z_webu).
 *  - Uložiť do appky: recept z webu sa prepíše do formulára receptu (AI ho prevedie na suroviny appky),
 *    s odkazom na pôvodný recept a „Zdroj: …" v postupe. Uloží sa až tlačidlom Uložiť recept.
 *
 * Pravidlá webov: appka rešpektuje robots.txt, nič nesťahuje hromadne (len recepty, ktoré našla AI,
 * do cache na týždeň), fotky z webov nesťahuje (náhľad pri tipe sa načíta priamo z webu, 3.13) a pri recepte vždy ukáže zdroj s odkazom
 * (Varecha.sk to vo svojich podmienkach pre AI vyžaduje). Vypnúť: RECEPTY_WEBY=0 v includes/.env.
 */

/** Weby bez migrácie 3.10 (a ako prvé tri v novej inštalácii), v poradí priority. */
const WEBY_PREDVOLENE = [
    'varecha'   => ['nazov' => 'Varecha.sk', 'domena' => 'varecha.pravda.sk'],
    'receptysk' => ['nazov' => 'Recepty.sk', 'domena' => 'recepty.aktuality.sk'], // 3.12: Recepty.sk sú na recepty.aktuality.sk
    'dobruchut' => ['nazov' => 'Dobrú chuť', 'domena' => 'dobruchut.aktuality.sk'],
];
const WEBY_CACHE_DNI = 7;         // načítaný recept sa drží týždeň (nie hromadné sťahovanie)
const WEBY_HLADANIE_HODIN = 24;   // rovnaké hľadanie (s výsledkom) sa do druhého dňa neopakuje
const WEBY_STRANKA_MAX = 3 * 1024 * 1024;
const WEBY_MAX_POCET = 20;        // najviac webov v Správe
const WEBY_AGENT = 'Mozilla/5.0 (compatible; EvidenciaReceptov/3.10; rodinna appka na recepty; +https://github.com/JustMajkiFTW/Evidencia-Receptov)';

/** Je hľadanie na kuchárskych weboch zapnuté? (cURL, kľúč Claude alebo Gemini, aspoň jeden zapnutý web, RECEPTY_WEBY nie je 0) */
function weby_zapnute(): bool
{
    return ai_env('RECEPTY_WEBY') !== '0' && function_exists('curl_init') && weby_ai_sluzby() !== [] && weby_zoznam() !== [];
}

/** Pripojenie k databáze appky (premenná $pdo z config.php), alebo null (testy bez databázy). */
function weby_pdo(): ?PDO
{
    $pdo = $GLOBALS['pdo'] ?? null;
    return $pdo instanceof PDO ? $pdo : null;
}

/** Je tabuľka kucharske_weby? (migrácia 3.10) */
function weby_v_db(PDO $pdo): bool
{
    static $je = [];
    $kluc = spl_object_id($pdo);
    if (!isset($je[$kluc])) {
        try {
            $pdo->query('SELECT 1 FROM kucharske_weby LIMIT 1');
            $je[$kluc] = true;
        } catch (Throwable $e) {
            $je[$kluc] = false;
        }
    }
    return $je[$kluc];
}

/**
 * Všetky weby aj vypnuté, v poradí priority: kľúč => ['id', 'nazov', 'domena', 'poradie', 'zapnuty'].
 * Z tabuľky kucharske_weby, bez nej WEBY_PREDVOLENE. $znova = načítať znova (po zmene v Správe).
 */
function weby_vsetky(bool $znova = false): array
{
    static $zoznam = null;
    if ($zoznam !== null && !$znova) {
        return $zoznam;
    }
    $pdo = weby_pdo();
    $zoznam = [];
    if ($pdo !== null && weby_v_db($pdo)) {
        $stlpce = 'id, kluc, nazov, domena, poradie, zapnuty' . (weby_ma_hladanie($pdo) ? ', hladanie' : '');
        foreach ($pdo->query('SELECT ' . $stlpce . ' FROM kucharske_weby ORDER BY poradie, id') as $r) {
            // 3.12: Recepty.sk sú na recepty.aktuality.sk — aj bez migrácie 3.12, ktorá adresu v databáze opraví
            $r['domena'] = ($r['kluc'] === 'receptysk' && $r['domena'] === 'recepty.sk') ? 'recepty.aktuality.sk' : $r['domena'];
            $zoznam[(string) $r['kluc']] = ['id' => (int) $r['id'], 'nazov' => (string) $r['nazov'], 'domena' => (string) $r['domena'],
                'poradie' => (int) $r['poradie'], 'zapnuty' => (bool) $r['zapnuty'], 'hladanie' => $r['hladanie'] ?? null];
        }
        return $zoznam;
    }
    $i = 0;
    foreach (WEBY_PREDVOLENE as $kluc => $w) {
        $zoznam[$kluc] = $w + ['id' => null, 'poradie' => ++$i, 'zapnuty' => true];
    }
    return $zoznam;
}

/** Má tabuľka kucharske_weby stĺpec hladanie? (adresa hľadania zadaná adminom, migrácia 3.11) */
function weby_ma_hladanie(PDO $pdo): bool
{
    static $je = [];
    $kluc = spl_object_id($pdo);
    if (!isset($je[$kluc])) {
        try {
            $je[$kluc] = (bool) $pdo->query("SHOW COLUMNS FROM kucharske_weby LIKE 'hladanie'")->fetch();
        } catch (Throwable $e) {
            $je[$kluc] = false;
        }
    }
    return $je[$kluc];
}

/**
 * Adresa hľadania na webe od admina (3.11): adresa so {q}, alebo adresa výsledkov hľadania slova „test" (test sa nahradí {q}).
 * Prázdne = appka si ju zistí sama. Návrat: ['success'] alebo chyba.
 */
function weby_nastav_hladanie(PDO $pdo, int $id, string $vstup): array
{
    $web = null;
    foreach (weby_vsetky(true) as $w) {
        if ($w['id'] === $id) {
            $web = $w;
        }
    }
    if ($web === null || !weby_ma_hladanie($pdo)) {
        return ['success' => false, 'error' => 'Web neexistuje alebo chýba migrácia 3.11.'];
    }
    $vstup = trim($vstup);
    $sablona = null;
    if ($vstup !== '') {
        if (!str_contains($vstup, '{q}')) {
            $nove = preg_replace('/test/i', '{q}', $vstup, 1);
            $vstup = $nove !== null && $nove !== $vstup ? $nove : $vstup;
        }
        $host = strtolower((string) parse_url(str_replace('{q}', 'x', $vstup), PHP_URL_HOST));
        $host = preg_replace('/^www\./', '', $host) ?? '';
        if (!str_contains($vstup, '{q}') || !preg_match('#^https?://#i', $vstup) || ($host !== $web['domena'] && !str_ends_with($host, '.' . $web['domena']))
                || mb_strlen($vstup) > 300) {
            return ['success' => false, 'error' => 'Na ' . $web['nazov'] . ' vyhľadaj slovo „test" a vlož sem celú adresu stránky s výsledkami (musí byť z ' . $web['domena'] . ').'];
        }
        $sablona = $vstup;
    }
    $pdo->prepare('UPDATE kucharske_weby SET hladanie = ? WHERE id = ?')->execute([$sablona, $id]);
    $zistena = weby_cache_priecinok() . '/sablona-' . md5($web['domena']) . '.txt';
    if (is_file($zistena)) {
        unlink($zistena);
    }
    weby_vsetky(true);
    return ['success' => true];
}

/** Zapnuté weby v poradí priority (najprv sa hľadá na prvom). */
function weby_zoznam(): array
{
    return array_filter(weby_vsetky(), static fn($w) => $w['zapnuty']);
}

/** Služby, ktoré vedia hľadať na webe (Claude — web_search, Gemini — Google Search), v poradí z AI_PORADIE. */
function weby_ai_sluzby(): array
{
    return array_values(array_filter(ai_poradie(), static fn($s) => in_array($s, ['claude', 'gemini'], true)));
}

/** Názov webu („Varecha.sk") podľa kľúča — aj vypnutého alebo zmazaného (staré tipy). */
function weby_nazov(?string $web): ?string
{
    return $web === null ? null : (weby_vsetky()[$web]['nazov'] ?? WEBY_PREDVOLENE[$web]['nazov'] ?? null);
}

/** Ktorý zo zapnutých webov je adresa (kľúč), alebo null — iné weby appka neotvára. Len https a http. */
function weby_web_z_adresy(string $url): ?string
{
    $casti = parse_url(trim($url));
    if (!is_array($casti) || !in_array(strtolower($casti['scheme'] ?? ''), ['https', 'http'], true) || empty($casti['host'])) {
        return null;
    }
    $host = strtolower($casti['host']);
    foreach (weby_zoznam() as $kluc => $w) {
        $d = $w['domena'];
        // varecha.pravda.sk: aj staršie adresy varecha.sk
        if ($host === $d || str_ends_with($host, '.' . $d) || ($d === 'varecha.pravda.sk' && ($host === 'varecha.sk' || $host === 'www.varecha.sk'))) {
            return $kluc;
        }
    }
    return null;
}

/** Domény zapnutých webov (pre odkazy v odpovediach Varečky). */
function weby_domeny(): array
{
    return array_values(array_unique(array_column(weby_zoznam(), 'domena')));
}

/**
 * Web podľa toho, ako ho povie človek alebo AI („Dobrej chuti", „varecha", „recepty.sk"): kľúč zapnutého webu, alebo null.
 * Stačí názov v inom páde alebo doména.
 */
function weby_najdi_web(string $text): ?string
{
    $bezMedzier = str_replace(' ', '', surovina_key($text));
    if ($bezMedzier === '') {
        return null;
    }
    $kmene = weby_kmene($text);
    foreach (weby_zoznam() as $kluc => $w) {
        $kmeneNazvu = weby_kmene($w['nazov']);
        if ($bezMedzier === $kluc || str_contains($w['domena'], $bezMedzier) || str_contains($bezMedzier, $w['domena'])
                || ($kmeneNazvu && !array_diff($kmeneNazvu, $kmene))) {
            return $kluc;
        }
    }
    return null;
}

/* ----------------------------------------------------------------------
   Správa → Kuchárske weby (3.10): pridať, poradie, zapnúť/vypnúť, zmazať
   ---------------------------------------------------------------------- */

/**
 * Doména z toho, čo admin napíše („https://www.dobruchut.aktuality.sk/recepty/", „recepty.sk"): bez www,
 * len verejné mená (nie IP adresa, localhost ani domáca sieť). Návrat: doména alebo null.
 */
function weby_domena_zo_vstupu(string $vstup): ?string
{
    $vstup = trim(mb_strtolower($vstup, 'UTF-8'));
    if ($vstup === '') {
        return null;
    }
    if (!preg_match('#^[a-z][a-z0-9+.-]*://#', $vstup)) {
        $vstup = 'https://' . $vstup;
    }
    $c = parse_url($vstup);
    if (!is_array($c) || !in_array($c['scheme'] ?? '', ['http', 'https'], true) || empty($c['host']) || isset($c['user']) || isset($c['port'])) {
        return null;
    }
    $host = preg_replace('/^www\./', '', rtrim($c['host'], '.')) ?? '';
    if (!preg_match('/^(?=.{4,190}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $host)
            || preg_match('/\.(local|localhost|home|lan|internal|intranet|test|example|invalid|arpa|corp)$/', $host)) {
        return null;
    }
    return $host;
}

/**
 * Kľúč nového webu z domény („dobruchut.aktuality.sk" → „dobruchut"), jedinečný, najviac 20 znakov. Pôvodné tri weby
 * dostanú späť svoj kľúč (staré tipy ho majú uložený), iný web kľúč pôvodného webu nedostane.
 */
function weby_novy_kluc(string $domena, array $obsadene): string
{
    foreach (WEBY_PREDVOLENE as $kluc => $w) {
        if ($w['domena'] === $domena && !in_array($kluc, $obsadene, true)) {
            return $kluc;
        }
    }
    $obsadeny = static fn(string $k): bool => in_array($k, $obsadene, true) || isset(WEBY_PREDVOLENE[$k]);
    $zaklad = substr(preg_replace('/[^a-z0-9]/', '', explode('.', $domena)[0]) ?: 'web', 0, 16);
    $kluc = $zaklad;
    for ($i = 2; $obsadeny($kluc); $i++) {
        $kluc = $zaklad . $i;
    }
    return $kluc;
}

/** Pridá web na koniec poradia. Návrat: ['success'] alebo ['success' => false, 'error']. */
function weby_pridaj(PDO $pdo, string $nazov, string $adresa): array
{
    $nazov = trim(preg_replace('/\s+/u', ' ', $nazov) ?? '');
    $domena = weby_domena_zo_vstupu($adresa);
    if ($nazov === '' || mb_strlen($nazov, 'UTF-8') > 60) {
        return ['success' => false, 'error' => 'Napíš názov webu (najviac 60 znakov), napr. „Dobrú chuť".'];
    }
    if ($domena === null) {
        return ['success' => false, 'error' => 'Adresa webu nie je správna. Napíš ju ako v prehliadači, napr. https://dobruchut.aktuality.sk/'];
    }
    $vsetky = weby_vsetky(true);
    foreach ($vsetky as $w) {
        if ($w['domena'] === $domena) {
            return ['success' => false, 'error' => 'Web ' . $domena . ' už v zozname je (' . $w['nazov'] . ').'];
        }
    }
    if (count($vsetky) >= WEBY_MAX_POCET) {
        return ['success' => false, 'error' => 'Webov môže byť najviac ' . WEBY_MAX_POCET . '. Niektorý zmaž.'];
    }
    $poradie = (int) $pdo->query('SELECT COALESCE(MAX(poradie), 0) FROM kucharske_weby')->fetchColumn() + 1;
    $pdo->prepare('INSERT INTO kucharske_weby (kluc, nazov, domena, poradie, zapnuty) VALUES (?, ?, ?, ?, 1)')
        ->execute([weby_novy_kluc($domena, array_keys($vsetky)), $nazov, $domena, $poradie]);
    weby_vsetky(true);
    return ['success' => true];
}

/** Posunie web v poradí o jedno miesto vyššie (-1) alebo nižšie (+1). */
function weby_posun(PDO $pdo, int $id, int $smer): void
{
    $idcka = array_values(array_filter(array_column(weby_vsetky(true), 'id')));
    $i = array_search($id, $idcka, true);
    $j = $i === false ? false : $i + ($smer < 0 ? -1 : 1);
    if ($i === false || $j < 0 || $j >= count($idcka)) {
        return;
    }
    [$idcka[$i], $idcka[$j]] = [$idcka[$j], $idcka[$i]];
    $stmt = $pdo->prepare('UPDATE kucharske_weby SET poradie = ? WHERE id = ?');
    foreach ($idcka as $poradie => $webId) {
        $stmt->execute([$poradie + 1, $webId]);
    }
    weby_vsetky(true);
}

/** Zapne alebo vypne web (vypnutý sa nehľadá a jeho recepty appka neotvorí). */
function weby_prepni(PDO $pdo, int $id): void
{
    $pdo->prepare('UPDATE kucharske_weby SET zapnuty = 1 - zapnuty WHERE id = ?')->execute([$id]);
    weby_vsetky(true);
}

/** Zmaže web zo zoznamu (staré tipy si názov nechajú). */
function weby_zmaz(PDO $pdo, int $id): void
{
    $pdo->prepare('DELETE FROM kucharske_weby WHERE id = ?')->execute([$id]);
    weby_vsetky(true);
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
/**
 * 3.23: web si vyhradil, že jeho obsah sa nesmie strojovo spracúvať (výhrada TDM podľa
 * smernice EÚ 2019/790 čl. 4 — W3C TDMRep), alebo zakazuje AI (noai). Hlavička
 * tdm-reservation: 1 / X-Robots-Tag: noai, alebo to isté v <meta> stránky.
 */
function weby_tdm_vyhradene(array $hlavicky, string $html): bool
{
    if (trim((string) ($hlavicky['tdm-reservation'] ?? '')) === '1') {
        return true;
    }
    if (preg_match('/\bno(ai|imageai)\b/i', (string) ($hlavicky['x-robots-tag'] ?? ''))) {
        return true;
    }
    $hlava = substr($html, 0, 200000); // stačí začiatok stránky
    if (!preg_match_all('#<meta\b[^>]*>#i', $hlava, $m)) {
        return false;
    }
    foreach ($m[0] as $tag) {
        if (!preg_match('#\bname\s*=\s*(["\']?)([a-z-]+)\1#i', $tag, $n)
                || !preg_match('#\bcontent\s*=\s*(["\'])(.*?)\1#is', $tag, $c)) {
            continue;
        }
        $meno = strtolower($n[2]);
        if (($meno === 'tdm-reservation' && trim($c[2]) === '1')
                || ($meno === 'robots' && preg_match('/\bnoai\b/i', $c[2]))) {
            return true;
        }
    }
    return false;
}

function weby_http_get(string $url, int $timeout = 15): array
{
    // 4.5: presmerovania sa sledujú po jednom a adresa sa overí PRED požiadavkou, nie až po nej
    $adresa = $url;
    $koniec = microtime(true) + $timeout;
    for ($skok = 0; $skok <= 4; $skok++) {
        if (weby_web_z_adresy($adresa) === null) {
            return [0, '', 'presmerované mimo webu (' . $adresa . ')'];
        }
        $zostava = (int) ceil($koniec - microtime(true));
        if ($zostava <= 0) {
            return [0, '', 'web odpovedal príliš pomaly'];
        }
        $hlavicky = [];
        $ch = curl_init($adresa);
        curl_setopt_array($ch, [
            // 3.23: hlavičky odpovede (výhrada TDM)
            CURLOPT_HEADERFUNCTION => static function ($ch, string $riadok) use (&$hlavicky): int {
                if (preg_match('#^HTTP/#i', $riadok)) {
                    $hlavicky = [];
                } elseif (strpos($riadok, ':') !== false) {
                    [$meno, $hodnota] = explode(':', $riadok, 2);
                    $hlavicky[strtolower(trim($meno))] = trim($hodnota);
                }
                return strlen($riadok);
            },
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_CONNECTTIMEOUT => min(8, $zostava),
            CURLOPT_TIMEOUT        => $zostava,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => WEBY_AGENT,
            CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: sk-SK,sk;q=0.9'],
            // väčšiu stránku nečítať celú
            CURLOPT_NOPROGRESS     => false,
            CURLOPT_XFERINFOFUNCTION => static fn($ch, $spolu, $stiahnute) => $stiahnute > WEBY_STRANKA_MAX ? 1 : 0,
        ]);
        $telo = curl_exec($ch);
        $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $dalsia = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $chyba = curl_error($ch);
        curl_close($ch);
        if ($kod >= 300 && $kod < 400 && $dalsia !== '') {
            $adresa = $dalsia;
            continue;
        }
        $telo = is_string($telo) ? $telo : '';
        // 3.23: výhrada TDM / noai — obsah sa nečíta (robots.txt sa číta vždy)
        if ($kod === 200 && !str_ends_with((string) parse_url($url, PHP_URL_PATH), '/robots.txt') && weby_tdm_vyhradene($hlavicky, $telo)) {
            return [451, '', 'web si vyhradil strojové čítanie (tdm-reservation / noai)'];
        }
        return [$kod, $telo, $chyba];
    }
    return [0, '', 'priveľa presmerovaní'];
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
/** Adresa náhľadového obrázka (https, rozumná dĺžka), alebo null. */
function weby_platny_obrazok($url): ?string
{
    if (is_array($url)) {
        $url = $url['url'] ?? $url['contentUrl'] ?? (array_is_list($url) ? ($url[0] ?? null) : null);
        if (is_array($url)) {
            return weby_platny_obrazok($url);
        }
    }
    $url = is_string($url) ? trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8')) : '';
    if (str_starts_with($url, '//')) {
        $url = 'https:' . $url;
    }
    return preg_match('#^https://[^\s"\'<>]{5,600}$#i', $url) ? $url : null;
}

/** Náhľadový obrázok stránky z og:image (alebo twitter:image), alebo null. */
function weby_og_obrazok(string $html): ?string
{
    foreach (['#<meta[^>]+(?:property|name)=["\']og:image(?::secure_url)?["\'][^>]*content=["\']([^"\']+)#i',
              '#<meta[^>]+content=["\']([^"\']+)["\'][^>]*(?:property|name)=["\']og:image["\']#i',
              '#<meta[^>]+name=["\']twitter:image["\'][^>]*content=["\']([^"\']+)#i'] as $vzor) {
        if (preg_match($vzor, $html, $m) && ($url = weby_platny_obrazok($m[1])) !== null) {
            return $url;
        }
    }
    return null;
}

function weby_recept_z_html(string $html): ?array
{
    // 3.11: najprv schema.org JSON-LD, potom microdata (itemprop), nakoniec zoznam pod nadpisom „Suroviny"
    return weby_recept_z_jsonld($html) ?? weby_recept_z_microdata($html) ?? weby_recept_z_textu($html);
}

/** Nadpis stránky: og:title alebo <h1> alebo <title>. */
function weby_nadpis_stranky(string $html): string
{
    foreach (['#<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)#i', '#<h1\b[^>]*>(.*?)</h1>#is', '#<title[^>]*>(.*?)</title>#is'] as $vzor) {
        if (preg_match($vzor, $html, $m) && ($t = weby_text($m[1])) !== '') {
            return mb_substr(trim(preg_replace('/\s*[|–-]\s*[^|–-]{2,40}$/u', '', $t) ?? $t), 0, 200, 'UTF-8');
        }
    }
    return '';
}

/** Texty prvkov <li> v kúsku HTML (bez značiek), 2–200 znakov. */
function weby_polozky_zoznamu(string $html, int $max = 80): array
{
    preg_match_all('#<li\b[^>]*>(.*?)</li>#is', $html, $m);
    $vysledok = [];
    foreach ($m[1] as $li) {
        $t = weby_text($li);
        if (mb_strlen($t, 'UTF-8') >= 2 && mb_strlen($t, 'UTF-8') <= 200) {
            $vysledok[] = $t;
        }
        if (count($vysledok) >= $max) {
            break;
        }
    }
    return $vysledok;
}

/** Recept zo schema.org microdata (itemprop="recipeIngredient" / "ingredients", "recipeInstructions"), alebo null. */
function weby_recept_z_microdata(string $html): ?array
{
    $suroviny = [];
    if (preg_match_all('#<meta\b[^>]*itemprop=["\'](?:recipeIngredient|ingredients)["\'][^>]*content=["\']([^"\']+)#i', $html, $m)) {
        $suroviny = array_map('weby_text', $m[1]);
    }
    if (preg_match_all('#<(\w+)\b[^>]*itemprop=["\'](?:recipeIngredient|ingredients)["\'][^>]*>(.*?)</\1>#is', $html, $m)) {
        $suroviny = array_merge($suroviny, array_map('weby_text', $m[2]));
    }
    $suroviny = array_values(array_filter($suroviny, 'strlen'));
    if (count($suroviny) < 2) {
        return null;
    }
    $postup = [];
    if (preg_match('#<(\w+)\b[^>]*itemprop=["\']recipeInstructions["\'][^>]*>(.*?)</\1>#is', $html, $m)) {
        $postup = weby_polozky_zoznamu($m[2], 60) ?: weby_kroky(str_ireplace(['</p>', '<br>', '<br/>', '<br />'], "\n", $m[2]));
    }
    return ['nazov' => weby_nadpis_stranky($html), 'autor' => null, 'suroviny' => array_slice($suroviny, 0, 80), 'postup' => array_slice($postup, 0, 60),
        'porcie' => null, 'cas' => null];
}

/**
 * Recept z obyčajného textu stránky: zoznam pod nadpisom „Suroviny" (Ingrediencie, Potrebujeme…) a kroky pod nadpisom
 * „Postup" (Príprava). Keď stránka nemá údaje receptu pre vyhľadávače. Návrat: recept alebo null (menej ako 2 suroviny).
 */
function weby_recept_z_textu(string $html): ?array
{
    $html = preg_replace('#<(script|style|noscript|svg|header|footer|nav|aside|form)\b[^>]*>.*?</\1>#is', ' ', $html) ?? '';
    $nadpis = '<(h[1-6]|strong|b|p|div|span)\b[^>]*>\s*';
    if (!preg_match('#' . $nadpis . '(?:Suroviny|Ingrediencie|Ingredience|Potrebujeme|Budete potrebovať|Na recept potrebujeme)\b[^<]{0,40}(?:</[^>]+>\s*)*#iu', $html, $m, PREG_OFFSET_CAPTURE)) {
        return null;
    }
    $zaciatok = $m[0][1] + strlen($m[0][0]);
    $zvysok = substr($html, $zaciatok, 60000);
    $postupNadpis = preg_match('#' . $nadpis . '(?:Postup(?: prípravy)?|Príprava|Ako na to|Pracovný postup)\b#iu', $zvysok, $p, PREG_OFFSET_CAPTURE) ? $p[0][1] : null;
    $suroviny = weby_polozky_zoznamu($postupNadpis !== null ? substr($zvysok, 0, $postupNadpis) : substr($zvysok, 0, 15000), 60);
    if (count($suroviny) < 2) {
        return null;
    }
    $postup = [];
    if ($postupNadpis !== null) {
        $cast = substr($zvysok, $postupNadpis, 30000);
        $cast = preg_split('#<h[1-3]\b#i', substr($cast, 10), 2)[0] ?? $cast; // po ďalší veľký nadpis
        $postup = weby_polozky_zoznamu($cast, 60);
        if (!$postup && preg_match_all('#<p\b[^>]*>(.*?)</p>#is', $cast, $odseky)) {
            $postup = array_values(array_filter(array_map('weby_text', $odseky[1]), static fn($t) => mb_strlen($t, 'UTF-8') >= 15));
        }
    }
    return ['nazov' => weby_nadpis_stranky($html), 'autor' => null, 'suroviny' => $suroviny, 'postup' => array_slice($postup, 0, 60),
        'porcie' => null, 'cas' => null];
}

/** Recept zo schema.org JSON-LD (typ Recipe, aj v @graph), alebo null. */
function weby_recept_z_jsonld(string $html): ?array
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
            'obrazok'  => weby_platny_obrazok($r['image'] ?? null), // 3.13: náhľad pri tipe na obed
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
function weby_nacitaj(string $url, bool $znova = false): array
{
    $web = weby_web_z_adresy($url);
    if ($web === null) {
        return ['chyba' => 'Recepty viem otvoriť len z webov ' . (implode(', ', array_column(weby_zoznam(), 'nazov')) ?: '(žiadny nie je zapnutý)') . '.'];
    }
    $url = weby_cista_adresa($url);
    $subor = weby_cache_priecinok() . '/recept3-' . md5($url) . '.json'; // 3: od 3.13 aj náhľadový obrázok (2: microdata a text)
    if (!$znova && is_file($subor) && filemtime($subor) > time() - WEBY_CACHE_DNI * 86400) {
        $ulozene = json_decode((string) file_get_contents($subor), true);
        if (is_array($ulozene)) {
            return $ulozene;
        }
    }
    if (!weby_robots_povolene($url)) {
        return ['chyba' => weby_nazov($web) . ' túto stránku robotom nedovoľuje otvoriť (robots.txt), otvor ju v prehliadači.'];
    }
    [$kod, $html, $chyba] = weby_http_get($url);
    if ($kod !== 200 || $html === '') {
        debug_log('WEBY: ' . $url . ' sa nedá otvoriť (' . $kod . ($chyba !== '' ? ', ' . $chyba : '') . ')');
        if ($kod === 451) { // 3.23: výhrada TDM
            return ['chyba' => weby_nazov($web) . ' nedovoľuje, aby recepty čítali programy, otvor ho v prehliadači.'];
        }
        return ['chyba' => 'Recept na ' . weby_nazov($web) . ' sa teraz nedá otvoriť' . ($kod === 404 ? ' (stránka už neexistuje)' : '') . '.'];
    }
    $recept = weby_recept_z_html($html);
    $vysledok = ['url' => $url, 'web' => $web, 'web_nazov' => weby_nazov($web)] + ($recept ?? [
        'nazov' => preg_match('#<title[^>]*>(.*?)</title>#is', $html, $t) ? mb_substr(weby_text($t[1]), 0, 200, 'UTF-8') : '',
        'autor' => null, 'suroviny' => [], 'postup' => [], 'porcie' => null, 'cas' => null,
    ]);
    if (!$recept) {
        $vysledok['text'] = mb_substr(weby_text_stranky($html), 0, 15000, 'UTF-8');
    }
    // 3.13: náhľad (obrázok sa nesťahuje, appka ho ukáže priamo z webu so zdrojom)
    $vysledok['obrazok'] = ($vysledok['obrazok'] ?? null) ?: weby_og_obrazok($html);
    @file_put_contents($subor, json_encode($vysledok, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $vysledok;
}

/* ----------------------------------------------------------------------
   Hľadanie receptov na weboch cez AI (Claude: web_search, Gemini: Google Search)
   ---------------------------------------------------------------------- */

/**
 * Hľadá na jednom webe ($kluc). $uloha = čo hľadať (slovenská veta). Návrat: [['url', 'web', 'nazov']] — len adresy
 * z toho webu, bez duplicít; prázdne, keď nič nenašla alebo AI zlyhala. Výsledok (nie prázdny) sa pamätá WEBY_HLADANIE_HODIN.
 */
function weby_hladaj_na_webe(string $uloha, string $kluc, int $max = 5): array
{
    $w = weby_zoznam()[$kluc] ?? null;
    if ($w === null || !weby_zapnute()) {
        return [];
    }
    $subor = weby_cache_priecinok() . '/hladanie-' . md5($w['domena'] . '|' . $uloha . '|' . $max) . '.json';
    if (is_file($subor) && filemtime($subor) > time() - WEBY_HLADANIE_HODIN * 3600) {
        $ulozene = json_decode((string) file_get_contents($subor), true);
        if (is_array($ulozene) && $ulozene) {
            return $ulozene;
        }
    }
    $pokyny = 'Si pomocník slovenskej rodinnej appky na recepty. Hľadáš recepty LEN na kuchárskom webe ' . $w['nazov'] . ' (' . $w['domena'] . '). '
        . 'Vyber konkrétne stránky receptov (nie kategórie, zoznamy, články ani diskusie), najviac ' . $max . '. '
        . 'Na konci vráť len JSON bez ďalšieho textu: {"recepty": [{"url": "celá adresa stránky receptu", "nazov": "názov receptu"}]}. '
        . 'Adresy ber len z výsledkov hľadania, nič si nevymýšľaj. Keď nič vhodné nenájdeš, vráť {"recepty": []}.';
    $najdene = null;
    $chyby = [];
    $sluzbaOk = '';
    foreach (weby_ai_sluzby() as $sluzba) {
        $r = $sluzba === 'claude' ? weby_hladaj_claude($pokyny, $uloha, $w['domena']) : weby_hladaj_gemini($pokyny, $uloha, $w['domena']);
        if ($r['ok']) {
            $najdene = $r['recepty'];
            $sluzbaOk = AI_NAZVY[$sluzba];
            break;
        }
        $chyby[] = AI_NAZVY[$sluzba] . ': ' . $r['chyba'];
    }
    if ($najdene === null) {
        debug_log('WEBY: hľadanie na ' . $w['nazov'] . ' zlyhalo — ' . implode('; ', $chyby));
        $GLOBALS['weby_chyba'] = $w['nazov'] . ': ' . mb_substr(implode('; ', $chyby), 0, 300, 'UTF-8'); // zásoba tipov sa skúsi znova skôr
        return [];
    }
    $vysledok = [];
    $ine = [];
    foreach ($najdene as $n) {
        $url = is_array($n) ? trim((string) ($n['url'] ?? '')) : '';
        if (weby_web_z_adresy($url) !== $kluc) {
            if ($url !== '') {
                $ine[] = $url;
            }
            continue;
        }
        $url = weby_cista_adresa($url);
        $vysledok[$url] ??= ['url' => $url, 'web' => $kluc, 'nazov' => mb_substr(weby_text($n['nazov'] ?? ''), 0, 200, 'UTF-8')];
    }
    $vysledok = array_slice(array_values($vysledok), 0, $max);
    debug_log('WEBY: hľadanie na ' . $w['nazov'] . ' (' . $sluzbaOk . '): ' . count($vysledok) . ' adries'
        . ($ine ? ', zahodené mimo webu: ' . implode(', ', array_slice($ine, 0, 3)) : '') . ' — ' . mb_substr($uloha, 0, 120, 'UTF-8'));
    if ($vysledok) {
        @file_put_contents($subor, json_encode($vysledok, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return $vysledok;
}

/**
 * Hľadá na weboch podľa priority (poradie v Správe → Kuchárske weby): najprv na prvom webe, potom na ďalších,
 * kým nemá $max receptov. $len = len tento web (kľúč). Každý nájdený recept appka otvorí (overí, že stránka existuje
 * a dá sa prečítať) a názov vezme zo stránky. Návrat: [['url', 'web', 'nazov']].
 */
function weby_hladaj(string $uloha, int $max = 5, ?string $len = null, ?string $dotaz = null): array
{
    if (!weby_zapnute()) {
        return [];
    }
    $vysledok = [];
    foreach (weby_zoznam() as $kluc => $w) {
        if ($len !== null && $kluc !== $len) {
            continue;
        }
        $najdene = weby_hladaj_na_webe($uloha, $kluc, $max);
        if (!$najdene && $dotaz !== null) {
            // 3.10.2: AI na tomto webe nič nenašla (alebo ju web nepustí) — vyhľadávanie priamo na webe
            $najdene = weby_hladaj_priamo($dotaz, $kluc, $max);
        }
        foreach ($najdene as $n) {
            $r = weby_nacitaj($n['url']);
            if (isset($r['chyba'])) {
                debug_log('WEBY: ' . $n['url'] . ' — ' . $r['chyba']);
                continue;
            }
            $vysledok[] = ['url' => $r['url'], 'web' => $kluc, 'nazov' => ($r['nazov'] ?? '') ?: $n['nazov'], 'obrazok' => $r['obrazok'] ?? null];
            if (count($vysledok) >= $max) {
                return $vysledok;
            }
        }
    }
    return $vysledok;
}

/* ----------------------------------------------------------------------
   Priame hľadanie na webe (3.10.2): keď AI na webe nič nenájde alebo ju web nepustí
   (Recepty.sk Claudovo hľadanie blokuje, Dobrú chuť v ňom nemá výsledky). Appka použije
   vyhľadávanie samotného webu — adresu zistí z úvodnej stránky (schema.org SearchAction
   alebo formulár hľadania), s ohľadom na robots.txt. AI sa pri tom nepoužije.
   ---------------------------------------------------------------------- */

/** Celá adresa z odkazu na stránke ($zaklad = adresa stránky), len http(s), alebo null. */
function weby_absolutna(string $href, string $zaklad): ?string
{
    $href = trim(html_entity_decode($href, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($href === '' || preg_match('#^(javascript|mailto|tel|data):#i', $href)) {
        return null;
    }
    $z = parse_url($zaklad);
    if (!is_array($z) || empty($z['host'])) {
        return null;
    }
    $schema = ($z['scheme'] ?? 'https') . ':';
    if (str_starts_with($href, '//')) {
        $href = $schema . $href;
    } elseif (str_starts_with($href, '/')) {
        $href = $schema . '//' . $z['host'] . $href;
    } elseif (!preg_match('#^https?://#i', $href)) {
        $cesta = $z['path'] ?? '/';
        $priecinok = str_ends_with($cesta, '/') ? $cesta : (dirname($cesta) === '/' || dirname($cesta) === '\\' ? '/' : dirname($cesta) . '/');
        $href = $schema . '//' . $z['host'] . $priecinok . ltrim($href, './');
    }
    return preg_match('#^https?://#i', $href) ? $href : null;
}

/** schema.org SearchAction (urlTemplate) z dát JSON-LD, alebo null. */
function weby_searchaction($data): ?string
{
    if (!is_array($data)) {
        return null;
    }
    $typ = $data['@type'] ?? null;
    if ($typ === 'SearchAction' || (is_array($typ) && in_array('SearchAction', $typ, true))) {
        $ciel = $data['target'] ?? null;
        $ciel = is_array($ciel) ? ($ciel['urlTemplate'] ?? (array_is_list($ciel) ? ($ciel[0]['urlTemplate'] ?? $ciel[0] ?? null) : null)) : $ciel;
        return is_string($ciel) && str_contains($ciel, '{') ? $ciel : null;
    }
    foreach ($data as $hodnota) {
        if (is_array($hodnota) && ($t = weby_searchaction($hodnota)) !== null) {
            return $t;
        }
    }
    return null;
}

/**
 * Šablóna adresy hľadania na webe z HTML úvodnej stránky: „https://web.sk/hladat?q={q}" — zo schema.org SearchAction,
 * inak z formulára hľadania (GET, pole typu search/text). Návrat: šablóna s {q} alebo null.
 */
function weby_sablona_z_html(string $html, string $zaklad): ?string
{
    if (preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
        foreach ($m[1] as $json) {
            $t = weby_searchaction(json_decode(trim($json), true));
            if ($t !== null && ($url = weby_absolutna($t, $zaklad)) !== null) {
                return preg_replace('/\{[a-z_ -]+\}/i', '{q}', $url, 1);
            }
        }
    }
    if (preg_match_all('#<form\b([^>]*)>(.*?)</form>#is', $html, $formulare, PREG_SET_ORDER)) {
        foreach ($formulare as [, $atributy, $vnutro]) {
            if (preg_match('/method\s*=\s*["\']?post/i', $atributy)
                    || !preg_match('/role\s*=\s*["\']search|search|hlad|vyhlad|hledat/i', $atributy . $vnutro)) {
                continue;
            }
            $pole = null;
            if (preg_match_all('#<input\b[^>]*>#i', $vnutro, $vstupy)) {
                foreach ($vstupy[0] as $vstup) {
                    $typ = preg_match('/type\s*=\s*["\']?([a-z]+)/i', $vstup, $tm) ? strtolower($tm[1]) : 'text';
                    if (in_array($typ, ['search', 'text'], true) && preg_match('/name\s*=\s*["\']([^"\']+)["\']/i', $vstup, $nm)) {
                        $pole = $nm[1];
                        if ($typ === 'search') {
                            break;
                        }
                    }
                }
            }
            if ($pole === null) {
                continue;
            }
            $akcia = preg_match('/action\s*=\s*["\']([^"\']*)["\']/i', $atributy, $am) && trim($am[1]) !== '' ? $am[1] : $zaklad;
            $url = weby_absolutna($akcia, $zaklad);
            if ($url !== null) {
                return $url . (str_contains($url, '?') ? '&' : '?') . rawurlencode($pole) . '={q}';
            }
        }
    }
    return null;
}

/** Šablóna hľadania na webe (z úvodnej stránky, pamätá sa týždeň), alebo null, keď ju web nemá alebo robots.txt nedovolí. */
function weby_hladanie_sablona(string $kluc): ?string
{
    $w = weby_zoznam()[$kluc] ?? null;
    if ($w === null) {
        return null;
    }
    if (!empty($w['hladanie'])) {
        return (string) $w['hladanie']; // 3.11: adresa hľadania zadaná v Správe
    }
    $subor = weby_cache_priecinok() . '/sablona-' . md5($w['domena']) . '.txt';
    if (is_file($subor) && filemtime($subor) > time() - WEBY_CACHE_DNI * 86400) {
        $t = trim((string) file_get_contents($subor));
        return $t === '-' ? null : $t;
    }
    $sablona = null;
    foreach (['https://' . $w['domena'] . '/', 'https://www.' . $w['domena'] . '/'] as $uvod) {
        if (!weby_robots_povolene($uvod)) {
            continue;
        }
        [$kod, $html, $chyba] = weby_http_get($uvod, 15);
        if ($kod === 200 && $html !== '') {
            $sablona = weby_sablona_z_html($html, $uvod);
            break;
        }
        debug_log('WEBY: úvod ' . $uvod . ' sa nedá otvoriť (' . $kod . ($chyba !== '' ? ', ' . $chyba : '') . ')');
    }
    if ($sablona !== null && weby_web_z_adresy(str_replace('{q}', 'test', $sablona)) !== $kluc) {
        $sablona = null; // hľadanie na inom webe (napr. Google) sa nepoužije
    }
    @file_put_contents($subor, $sablona ?? '-', LOCK_EX);
    debug_log('WEBY: vyhľadávanie na ' . $w['nazov'] . ': ' . ($sablona ?? 'nenašiel som ho na úvodnej stránke'));
    return $sablona;
}

/** Adresa hľadania, ktorú si appka sama zistila (z cache), pre Správu: šablóna, „-" (nenašla) alebo null (ešte nehľadala). */
function weby_sablona_zistena(string $domena): ?string
{
    $subor = weby_cache_priecinok() . '/sablona-' . md5($domena) . '.txt';
    return is_file($subor) ? trim((string) file_get_contents($subor)) : null;
}

/**
 * Odkazy na recepty zo stránky výsledkov hľadania: len ten istý web, adresa s „recept" (alebo „recipe"),
 * nie zoznamy a kategórie bez čísla receptu. Návrat: adresy v poradí na stránke.
 */
function weby_odkazy_receptov(string $html, string $zaklad, string $kluc, int $max): array
{
    // 3.12: ponuka, hlavička a päta stránky majú odkazy na kategórie (napr. /recepty/2/maso-a-hydina/) — tie preč
    $html = preg_replace('#<(header|nav|footer|aside|script|style|noscript)\b[^>]*>.*?</\1>#is', ' ', $html) ?? $html;
    $vlastna = parse_url($zaklad, PHP_URL_PATH) ?: '/';
    if (!preg_match_all('#<a\b[^>]*\bhref\s*=\s*["\']([^"\'\#]+)["\']#i', $html, $m)) {
        return [];
    }
    $iste = [];   // adresa s „recept" v jednotnom čísle alebo „…-recept.html" — skoro určite recept
    $mozne = [];
    foreach ($m[1] as $href) {
        $url = weby_absolutna($href, $zaklad);
        if ($url === null || weby_web_z_adresy($url) !== $kluc) {
            continue;
        }
        $cesta = (string) (parse_url($url, PHP_URL_PATH) ?: '/');
        $bezCisla = !preg_match('#\d#', $cesta);
        if ($cesta === $vlastna || !preg_match('#recept|recipe#i', $cesta)
                || ($bezCisla && (substr_count(trim($cesta, '/'), '/') < 1 || preg_match('#^/(recepty|recipes)(/|$)#i', $cesta)))
                || preg_match('#^/(recepty|recipes)/\d+/[^/]+/?$#i', $cesta) // kategória s číslom: /recepty/2/maso-a-hydina/
                || preg_match('#/(kategori|tag|tagy|autor|autori|hladat|hladaj|vyhladavanie|search|diskusi|magazin|tv|strana|page)(/|$)#i', $cesta)) {
            continue;
        }
        $adresa = weby_cista_adresa($url);
        if (preg_match('#/(recept|recipe)/|-recept\.html$#i', $cesta)) {
            $iste[$adresa] = true;
        } else {
            $mozne[$adresa] = true;
        }
    }
    return array_slice(array_keys($iste + $mozne), 0, $max);
}

/**
 * Hľadanie priamo na webe (vyhľadávanie webu, bez AI): $dotaz = pár slov („kuracie prsia"). Každý nájdený recept appka
 * otvorí; $lenSoSurovinami = nechať len stránky so zoznamom surovín. Návrat: [['url', 'web', 'nazov']].
 * Výsledok (nie prázdny) sa pamätá WEBY_HLADANIE_HODIN.
 */
function weby_hladaj_priamo(string $dotaz, string $kluc, int $max = 4, bool $lenSoSurovinami = true): array
{
    $w = weby_zoznam()[$kluc] ?? null;
    $dotaz = trim(preg_replace('/\s+/u', ' ', $dotaz) ?? '');
    if ($w === null || $dotaz === '') {
        return [];
    }
    $subor = weby_cache_priecinok() . '/priamo2-' . md5($w['domena'] . '|' . ($w['hladanie'] ?? '') . '|' . $dotaz . '|' . $max . '|' . (int) $lenSoSurovinami) . '.json';
    if (is_file($subor) && filemtime($subor) > time() - WEBY_HLADANIE_HODIN * 3600) {
        $ulozene = json_decode((string) file_get_contents($subor), true);
        if (is_array($ulozene) && $ulozene) {
            return $ulozene;
        }
    }
    $d = weby_hladaj_priamo_podrobne($dotaz, $kluc, $max, $lenSoSurovinami);
    $zamietnute = array_slice($d['zamietnute'], 0, 3, true);
    debug_log('WEBY: priame hľadanie na ' . $w['nazov'] . ' „' . $dotaz . '": '
        . ($d['chyba'] !== null ? $d['chyba'] : count($d['odkazy']) . ' odkazov, receptov ' . count($d['recepty'])
            . ($zamietnute ? ' — nehodí sa: ' . implode('; ', array_map(static fn($u, $p) => $u . ' (' . $p . ')', array_keys($zamietnute), $zamietnute)) : '')));
    if ($d['recepty']) {
        @file_put_contents($subor, json_encode($d['recepty'], JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    return $d['recepty'];
}

/**
 * Priame hľadanie s podrobnosťami (aj pre Správu → Vyskúšať hľadanie): ['sablona', 'url', 'odkazy' => [adresy],
 * 'recepty' => [['url', 'web', 'nazov', 'suroviny']], 'zamietnute' => [adresa => dôvod], 'chyba' => text alebo null].
 */
function weby_hladaj_priamo_podrobne(string $dotaz, string $kluc, int $max = 4, bool $lenSoSurovinami = true): array
{
    $d = ['sablona' => null, 'url' => null, 'odkazy' => [], 'recepty' => [], 'zamietnute' => [], 'chyba' => null];
    $w = weby_zoznam()[$kluc] ?? null;
    if ($w === null || !function_exists('curl_init')) {
        $d['chyba'] = 'web nie je zapnutý';
        return $d;
    }
    if (ai_env('RECEPTY_WEBY_PRIAMO') === '0') {
        $d['chyba'] = 'priame hľadanie na webe je vypnuté (RECEPTY_WEBY_PRIAMO=0)'; // testy nesmú chodiť na skutočné weby
        return $d;
    }
    $d['sablona'] = weby_hladanie_sablona($kluc);
    if ($d['sablona'] === null) {
        $d['chyba'] = 'vyhľadávanie na webe nepoznám — zadaj ho v Správe → Kuchárske weby (Adresa hľadania)';
        return $d;
    }
    $d['url'] = str_replace('{q}', rawurlencode($dotaz), $d['sablona']);
    if (!weby_robots_povolene($d['url'])) {
        $d['chyba'] = 'robots.txt webu hľadanie nedovoľuje';
        return $d;
    }
    [$kod, $html, $chyba] = weby_http_get($d['url'], 15);
    if ($kod !== 200 || $html === '') {
        $d['chyba'] = 'stránka hľadania sa nedá otvoriť (' . $kod . ($chyba !== '' ? ', ' . $chyba : '') . ')';
        return $d;
    }
    $d['odkazy'] = weby_odkazy_receptov($html, $d['url'], $kluc, $max * 2);
    if (!$d['odkazy']) {
        $d['chyba'] = 'na stránke hľadania nie sú odkazy na recepty (možno ich web načítava až v prehliadači)';
    }
    foreach ($d['odkazy'] as $adresa) {
        $r = weby_nacitaj($adresa);
        if (isset($r['chyba'])) {
            $d['zamietnute'][$adresa] = $r['chyba'];
            continue;
        }
        if ($lenSoSurovinami && !$r['suroviny']) {
            $d['zamietnute'][$adresa] = 'appka na stránke nenašla zoznam surovín';
            continue;
        }
        $d['recepty'][] = ['url' => $r['url'], 'web' => $kluc, 'nazov' => (string) ($r['nazov'] ?? ''), 'suroviny' => count($r['suroviny'])];
        if (count($d['recepty']) >= $max) {
            break;
        }
    }
    return $d;
}

/** Claude s nástrojom web_search obmedzeným na jeden web. Návrat: ['ok', 'recepty'] alebo ['ok' => false, 'chyba']. */
function weby_hladaj_claude(string $pokyny, string $uloha, string $domena): array
{
    $sprava = [['role' => 'user', 'content' => $uloha]];
    $chyby = [];
    foreach (ai_modely('claude') as $model) {
        $spravy = $sprava;
        for ($kolo = 0; $kolo < 3; $kolo++) { // pause_turn = server hľadá dlhšie, pokračuje sa
            [$kod, $telo, $chybaCurl] = ai_http_post(ai_adresa('claude') . '/messages',
                ['x-api-key: ' . ai_env('ANTHROPIC_API_KEY'), 'anthropic-version: 2023-06-01'], [
                    'model' => $model, 'max_tokens' => 4000, 'system' => $pokyny, 'messages' => $spravy,
                    'tools' => [['type' => 'web_search_20250305', 'name' => 'web_search', 'max_uses' => 3,
                        // bez user_location: krajinu SK web search nepodporuje (chyba 400 „Country code SK is not supported", 3.10.1)
                        'allowed_domains' => [$domena]]],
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
            // aj výsledky hľadania samotné (keď AI v JSON niečo vynechá alebo ho nenapíše)
            $zdroje = [];
            foreach ($data['content'] ?? [] as $blok) {
                if (($blok['type'] ?? '') === 'web_search_tool_result' && is_array($blok['content'] ?? null)) {
                    foreach ($blok['content'] as $v) {
                        if (is_string($v['url'] ?? null)) {
                            $zdroje[] = ['url' => $v['url'], 'nazov' => (string) ($v['title'] ?? '')];
                        }
                    }
                }
            }
            if (!is_array($json['recepty'] ?? null) && !$zdroje) {
                $chyby[] = $model . ' — nečitateľná odpoveď';
                break;
            }
            return ['ok' => true, 'recepty' => array_merge(is_array($json['recepty'] ?? null) ? $json['recepty'] : [], $zdroje)];
        }
        if ($chyby && str_contains(end($chyby), '(401)')) {
            break;
        }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby) ?: 'bez odpovede'];
}

/**
 * Gemini s Google Search. Adresy berie zo zdrojov hľadania (groundingMetadata — presmerovania Google sa rozbalia)
 * aj z JSON v odpovedi; text odpovede býva pri adresách nepresný, preto sa každá adresa potom overí otvorením.
 */
function weby_hladaj_gemini(string $pokyny, string $uloha, string $domena): array
{
    $chyby = [];
    foreach (ai_modely('gemini') as $model) {
        [$kod, $telo, $chybaCurl] = ai_http_post(ai_adresa('gemini') . '/models/' . rawurlencode($model) . ':generateContent',
            ['x-goog-api-key: ' . ai_env('GEMINI_API_KEY')], [
                'systemInstruction' => ['parts' => [['text' => $pokyny]]],
                'contents' => [['role' => 'user', 'parts' => [['text' => $uloha . "\nHľadaj len site:" . $domena]]]],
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
        $recepty = [];
        foreach (is_array($json['recepty'] ?? null) ? $json['recepty'] : [] as $r) {
            if (is_array($r) && is_string($r['url'] ?? null)) {
                $r['url'] = weby_rozbal_presmerovanie($r['url']);
                $recepty[] = $r;
            }
        }
        $zdroje = array_slice($data['candidates'][0]['groundingMetadata']['groundingChunks'] ?? [], 0, 8);
        foreach ($zdroje as $z) {
            if (is_string($z['web']['uri'] ?? null)) {
                $recepty[] = ['url' => weby_rozbal_presmerovanie($z['web']['uri']), 'nazov' => ''];
            }
        }
        if (!$recepty && !is_array($json['recepty'] ?? null)) {
            $chyby[] = $model . ' — nečitateľná odpoveď';
            continue;
        }
        return ['ok' => true, 'recepty' => $recepty];
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby) ?: 'bez odpovede'];
}

/** 4.5: je to naozaj presmerovanie od Googlu? Inak by appka otvorila hocijakú adresu s týmto textom. */
function weby_je_google_presmerovanie(string $url): bool
{
    $c = parse_url($url);
    return is_array($c) && strtolower($c['scheme'] ?? '') === 'https'
        && str_ends_with(strtolower($c['host'] ?? ''), '.google.com')
        && str_starts_with($c['path'] ?? '', '/grounding-api-redirect/');
}

/** Adresa presmerovania z výsledkov Google (vertexaisearch…/grounding-api-redirect/…) → skutočná adresa. */
function weby_rozbal_presmerovanie(string $url): string
{
    if (!weby_je_google_presmerovanie($url)) {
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
   Kmene slov (porovnanie názvov bez pádových koncoviek)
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

/* ----------------------------------------------------------------------
   Tip na dnešný obed (3.24): náhodné hlavné jedlo z kuchárskych webov
   ---------------------------------------------------------------------- */

const WEBY_TIP_ZASOBA = 60;   // 4.4: koľko receptov drží zásobník (súčet 'pocet' vo WEBY_TIP_DRUHY)
const WEBY_TIP_TYZDEN = 12;   // koľko z nich appka ukazuje jeden týždeň (súčet 'tyzden')
const WEBY_TIP_DAVKA = 6;     // najviac receptov z jedného hľadania
const WEBY_TIP_PAUZA = 900;   // medzi dávkami aspoň 15 minút
const WEBY_TIP_AI_DENNE = 3;  // najviac hľadaní cez AI za deň (len keď web vlastným vyhľadávaním nič nedá)
const WEBY_TIP_PAMAT = 300;   // koľko už ukázaných receptov sa nepridá znova
const WEBY_TIP_MIN = 4;       // nová týždenná ponuka vznikne, len keď je z čoho (aspoň toľko iných receptov)

/** Druhy jedál: štítok na úvode, koľko ich má byť v zásobníku a v týždni, a slová, ktorými sa hľadajú (striedajú sa). */
const WEBY_TIP_DRUHY = [
    'hydina' => ['nazov' => 'Hydina', 'pocet' => 12, 'tyzden' => 2, 'dotazy' => ['kuracie prsia', 'kuracie stehná', 'kurací perkelt',
        'morčacie prsia', 'pečené kurča', 'kuracie soté', 'kuracie rizoto', 'kurací rezeň']],
    'bravcove' => ['nazov' => 'Bravčové', 'pocet' => 8, 'tyzden' => 2, 'dotazy' => ['bravčové mäso', 'bravčový guláš', 'bravčová panenka',
        'bravčové karé', 'pečené rebierka', 'bravčový rezeň', 'segedínsky guláš']],
    'hovadzie' => ['nazov' => 'Hovädzie a mleté', 'pocet' => 8, 'tyzden' => 1, 'dotazy' => ['hovädzí guláš', 'sviečková', 'mleté mäso',
        'fašírky', 'hovädzie na víne', 'lasagne', 'plnená paprika']],
    'ryba' => ['nazov' => 'Ryba', 'pocet' => 6, 'tyzden' => 1, 'dotazy' => ['ryba na masle', 'losos', 'filé', 'pstruh', 'treska', 'zapekaná ryba']],
    'bezmasite' => ['nazov' => 'Bezmäsité', 'pocet' => 14, 'tyzden' => 3, 'dotazy' => ['cestoviny so zeleninou', 'šošovica', 'zapekané zemiaky',
        'rizoto so zeleninou', 'karfiol', 'špenát', 'halušky', 'hubové jedlo', 'cícer', 'lečo']],
    'polievka' => ['nazov' => 'Polievka', 'pocet' => 6, 'tyzden' => 1, 'dotazy' => ['zeleninová polievka', 'slepačí vývar', 'šošovicová polievka',
        'paradajková polievka', 'hubová polievka', 'kapustnica']],
    'dezert' => ['nazov' => 'Dezert', 'pocet' => 6, 'tyzden' => 2, 'dotazy' => ['jablkový koláč', 'tvarohový koláč', 'bábovka', 'palacinky',
        'buchty', 'perník', 'ovocný koláč']],
];

/** Súbor so zásobníkom tipov. */
function weby_tip_subor(): string
{
    return weby_cache_priecinok() . '/tip-obed.json';
}

/** Uložený súbor, alebo null. */
function weby_tip_data(): ?array
{
    $subor = weby_tip_subor();
    $data = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
    return is_array($data) ? $data : null;
}

/** Súbor v jednotnom tvare (aj starý tvar do 4.3, kde bola len dvanástka v 'tipy'). */
function weby_tip_stav_zasoby(?array $data): array
{
    $data ??= [];
    if (!isset($data['zasoba'])) {
        $stare = array_values($data['tipy'] ?? []);
        $data['zasoba'] = array_map(static fn($t) => $t + ['druh' => 'ine'], $stare);
        $data['vyber'] = array_column($stare, 'url');
        $data['cas'] = 0;
    }
    return $data + ['vyber' => [], 'tyzden' => '', 'videne' => [], 'cas' => 0, 'pridane' => 0, 'chyba' => null,
        'davka' => 0, 'dotaz' => [], 'ai_den' => '', 'ai_pocet' => 0];
}

/** Recepty zo zásobníka, ktorých web je ešte zapnutý (kľúčované adresou). */
function weby_tip_platne(array $zasoba): array
{
    $weby = weby_zoznam();
    return array_column(array_filter($zasoba, static fn($t) => isset($weby[$t['web'] ?? ''])), null, 'url');
}

/** Koľko receptov ktorého druhu je v zozname. */
function weby_tip_pocty(array $tipy): array
{
    $pocty = array_fill_keys(array_keys(WEBY_TIP_DRUHY), 0);
    foreach ($tipy as $t) {
        $druh = $t['druh'] ?? 'ine';
        $pocty[$druh] = ($pocty[$druh] ?? 0) + 1;
    }
    return $pocty;
}

/** Druh, ktorému v zásobníku chýba najväčší diel, alebo null (plný zásobník). */
function weby_tip_co_chyba(array $zasoba): ?string
{
    $pocty = weby_tip_pocty($zasoba);
    $najviac = 0.0;
    $vysledok = null;
    foreach (WEBY_TIP_DRUHY as $druh => $d) {
        $chyba = ($d['pocet'] - $pocty[$druh]) / $d['pocet'];
        if ($chyba > $najviac) {
            $najviac = $chyba;
            $vysledok = $druh;
        }
    }
    return $vysledok;
}

/**
 * Týždenná ponuka (adresy): doterajší výber ostáva a doplní sa do WEBY_TIP_TYZDEN — najprv podľa počtov druhov,
 * potom čímkoľvek. Berie sa od najstarších v zásobníku.
 */
function weby_tip_zostav(array $zasoba, array $vyber = []): array
{
    $platne = array_column($zasoba, null, 'url');
    $vyber = array_values(array_filter($vyber, static fn($u) => isset($platne[$u])));
    $pocty = weby_tip_pocty(array_map(static fn($u) => $platne[$u], $vyber));
    foreach ([true, false] as $podlaPoctov) {
        foreach ($platne as $url => $t) {
            if (count($vyber) >= WEBY_TIP_TYZDEN) {
                break 2;
            }
            $druh = $t['druh'] ?? 'ine';
            if (in_array($url, $vyber, true) || ($podlaPoctov && ($pocty[$druh] ?? 0) >= (WEBY_TIP_DRUHY[$druh]['tyzden'] ?? 0))) {
                continue;
            }
            $vyber[] = $url;
            $pocty[$druh] = ($pocty[$druh] ?? 0) + 1;
        }
    }
    return $vyber;
}

/**
 * Nový týždeň: ukázaná ponuka zo zásobníka vypadne (zapamätá sa) a zostaví sa ďalšia. Keď nie je z čoho
 * (hľadanie nejde), ostáva tá istá. V rovnakom týždni sa ponuka len doplní.
 */
function weby_tip_posun(array $stav, string $tyzden): array
{
    $platne = weby_tip_platne($stav['zasoba']);
    // Staré tipy spred 4.4 (bez druhu) sa vymenia hneď, keď je z čoho zostaviť pestrú ponuku
    $roztriedene = count(array_filter($platne, static fn($t) => ($t['druh'] ?? 'ine') !== 'ine'));
    $stareBezDruhu = $roztriedene >= WEBY_TIP_TYZDEN
        && array_filter($stav['vyber'], static fn($u) => ($platne[$u]['druh'] ?? '') === 'ine') !== [];
    if ($stareBezDruhu) {
        // Vypadnú len tie staré — nové recepty z tej istej ponuky ostávajú
        $ine = array_column(array_filter($stav['zasoba'], static fn($t) => ($t['druh'] ?? 'ine') === 'ine'), 'url');
        $stav['zasoba'] = array_values(array_filter($stav['zasoba'], static fn($t) => ($t['druh'] ?? 'ine') !== 'ine'));
        $stav['videne'] = array_slice(array_values(array_unique(array_merge($ine, $stav['videne']))), 0, WEBY_TIP_PAMAT);
        $stav['vyber'] = array_values(array_diff($stav['vyber'], $ine));
        $platne = weby_tip_platne($stav['zasoba']);
    }
    if ($stav['tyzden'] !== $tyzden) {
        $ukazane = array_flip($stav['vyber']);
        if ($stav['tyzden'] !== '' && count(array_diff_key($platne, $ukazane)) >= WEBY_TIP_MIN) {
            $stav['zasoba'] = array_values(array_filter($stav['zasoba'], static fn($t) => !isset($ukazane[$t['url']])));
            $stav['videne'] = array_slice(array_values(array_unique(array_merge($stav['vyber'], $stav['videne']))), 0, WEBY_TIP_PAMAT);
            $stav['vyber'] = [];
            $platne = weby_tip_platne($stav['zasoba']);
        }
        $stav['tyzden'] = $tyzden;
    }
    $stav['vyber'] = weby_tip_zostav(array_values($platne), $stav['vyber']);
    return $stav;
}

/** Recepty tohto týždňa (len číta, nič nehľadá). */
function weby_tip_zasoba(): array
{
    $stav = weby_tip_stav_zasoby(weby_tip_data());
    $platne = weby_tip_platne($stav['zasoba']);
    $vyber = [];
    foreach ($stav['vyber'] as $url) {
        if (isset($platne[$url])) {
            $vyber[] = $platne[$url];
        }
    }
    return $vyber;
}

/** Poradie pre tlačidlo Iný tip: prvý je vylosovaný, ďalej sa druhy jedál striedajú. */
function weby_tip_poradie(array $tipy, array $prvy): array
{
    $skupiny = [];
    foreach ($tipy as $t) {
        if ($t['url'] !== $prvy['url']) {
            $skupiny[$t['druh'] ?? 'ine'][] = $t;
        }
    }
    $druhPrveho = $prvy['druh'] ?? 'ine';
    uksort($skupiny, static fn($a, $b) => ($a === $druhPrveho) <=> ($b === $druhPrveho));
    $vysledok = [$prvy];
    while ($skupiny) {
        foreach (array_keys($skupiny) as $druh) {
            $vysledok[] = array_shift($skupiny[$druh]);
            if (!$skupiny[$druh]) {
                unset($skupiny[$druh]);
            }
        }
    }
    return $vysledok;
}

/** Treba na pozadí niečo spraviť? (nový týždeň, alebo zásobník nie je plný a od poslednej dávky prešla pauza) */
function weby_tip_treba_pripravit(): bool
{
    if (!weby_zapnute()) {
        return false;
    }
    $data = weby_tip_data();
    if ($data === null) {
        return true;
    }
    $stav = weby_tip_stav_zasoby($data);
    $platne = weby_tip_platne($stav['zasoba']);
    if ($platne && $stav['tyzden'] !== date('o-W')) {
        return true;
    }
    return weby_tip_co_chyba(array_values($platne)) !== null && weby_tip_pauza_presla($stav);
}

/** Po dávke 15 minút, po chybe AI hodina, keď dávka nič nepridala, 3 hodiny. */
function weby_tip_pauza_presla(array $stav): bool
{
    $pauza = $stav['chyba'] ? 3600 : ($stav['pridane'] > 0 ? WEBY_TIP_PAUZA : 3 * 3600);
    return (int) $stav['cas'] <= time() - $pauza;
}

/** Odkazy na recepty z vyhľadávania samotného webu (bez AI, zadarmo). */
function weby_tip_odkazy(string $dotaz, string $kluc): array
{
    if (ai_env('RECEPTY_WEBY_PRIAMO') === '0') {
        return []; // testy nesmú chodiť na skutočné weby
    }
    // Do záznamu vždy prečo web nič nedal — potom nastupuje AI a v Správe sa dá zadať Adresa hľadania
    $preco = static function (string $dovod) use ($kluc, $dotaz): array {
        debug_log('WEBY: tip — priame hľadanie na ' . weby_nazov($kluc) . ' „' . $dotaz . '": ' . $dovod);
        return [];
    };
    $sablona = weby_hladanie_sablona($kluc);
    if ($sablona === null) {
        return $preco('vyhľadávanie na webe nepoznám');
    }
    $url = str_replace('{q}', rawurlencode($dotaz), $sablona);
    if (!weby_robots_povolene($url)) {
        return $preco('robots.txt webu hľadanie nedovoľuje');
    }
    [$kod, $html] = weby_http_get($url, 15);
    if ($kod !== 200 || $html === '') {
        return $preco('stránka hľadania sa nedá otvoriť (' . $kod . ')');
    }
    return weby_odkazy_receptov($html, $url, $kluc, 40) ?: $preco('na stránke nie sú odkazy na recepty');
}

/** Adresy receptov od AI — záloha, keď vlastné vyhľadávanie webu nič nedá; najviac WEBY_TIP_AI_DENNE za deň. */
function weby_tip_odkazy_ai(string $dotaz, string $kluc, array &$stav): array
{
    if ($stav['ai_den'] !== date('Y-m-d')) {
        $stav['ai_den'] = date('Y-m-d');
        $stav['ai_pocet'] = 0;
    }
    if ($stav['ai_pocet'] >= WEBY_TIP_AI_DENNE) {
        return [];
    }
    $stav['ai_pocet']++;
    return array_column(weby_hladaj_na_webe('Nájdi rôzne recepty: ' . $dotaz . '. Bežné slovenské rodinné jedlá.', $kluc, 8), 'url');
}

/**
 * Jedna dávka do zásobníka: druh, ktorý chýba najviac (keď preň nič nie je, ďalší, najviac 3), najviac
 * WEBY_TIP_DAVKA receptov so zoznamom surovín. Tlačidlo v Správe ($hned) prejde všetky neúplné druhy.
 * Kým zásobník nemá ani týždennú ponuku, dávka prejde všetky druhy (po 2), nech je prvý týždeň pestrý.
 * $hned preskočí aj pauzu; $odkazy a $nacitaj nahrádza test. Vracia pridané recepty.
 */
function weby_tip_priprav(bool $hned = false, ?callable $odkazy = null, ?callable $nacitaj = null): array
{
    $odkazy ??= 'weby_tip_odkazy';
    $nacitaj ??= 'weby_nacitaj';
    // Úvod otvorí naraz viac ľudí — hľadá vždy len jeden, ostatní nečakajú
    $zamok = @fopen(weby_cache_priecinok() . '/tip-obed.lock', 'c');
    if (!$zamok || !flock($zamok, LOCK_EX | LOCK_NB)) {
        return [];
    }
    $GLOBALS['weby_chyba'] = null;
    $stav = weby_tip_posun(weby_tip_stav_zasoby(weby_tip_data()), date('o-W'));
    $platne = weby_tip_platne($stav['zasoba']);
    $nove = [];
    $weby = array_keys(weby_zoznam());
    if ($weby && weby_tip_co_chyba(array_values($platne)) !== null && ($hned || weby_tip_pauza_presla($stav))) {
        $prvaNapln = count(array_filter($platne, static fn($t) => ($t['druh'] ?? 'ine') !== 'ine')) < WEBY_TIP_TYZDEN;
        // Od druhu, ktorému chýba najväčší diel — jeden neúspešný nesmie zablokovať ostatné
        $pocty = weby_tip_pocty(array_values($platne));
        $druhy = array_keys(WEBY_TIP_DRUHY);
        if (!$prvaNapln) {
            $chyba = static fn($d) => (WEBY_TIP_DRUHY[$d]['pocet'] - $pocty[$d]) / WEBY_TIP_DRUHY[$d]['pocet'];
            $druhy = array_values(array_filter($druhy, static fn($d) => $chyba($d) > 0));
            usort($druhy, static fn($a, $b) => $chyba($b) <=> $chyba($a));
        }
        $videne = array_fill_keys(array_merge($stav['videne'], array_column($stav['zasoba'], 'url')), true);
        foreach ($druhy as $i => $druh) {
            if (!$prvaNapln && !$hned && ($nove || $i >= 3)) {
                break;
            }
            $kolko = $stav['dotaz'][$druh] ?? 0;
            $stav['dotaz'][$druh] = $kolko + 1;
            $dotazy = WEBY_TIP_DRUHY[$druh]['dotazy'];
            $dotaz = $dotazy[$kolko % count($dotazy)];
            // Weby sa striedajú; keď jeden nič nedá (napr. strojové čítanie zakazuje), skúsi sa ďalší a AI až nakoniec
            $prvyWeb = $stav['davka']++;
            $adresy = [];
            for ($w = 0; !$adresy && $w < count($weby); $w++) {
                $adresy = $odkazy($dotaz, $weby[($prvyWeb + $w) % count($weby)]);
            }
            $adresy = $adresy ?: weby_tip_odkazy_ai($dotaz, $weby[$prvyWeb % count($weby)], $stav);
            $naHladanie = $prvaNapln ? 2 : min(WEBY_TIP_DAVKA, WEBY_TIP_DRUHY[$druh]['pocet'] - $pocty[$druh]); // nad počet druhu sa neberie
            $pridane = 0;
            $otvorene = 0;
            foreach ($adresy as $adresa) {
                if ($pridane >= $naHladanie || $otvorene >= 2 * $naHladanie + 4) { // +4: hľadanie webu vracia hore aj rubriky
                    break;
                }
                if (isset($videne[$adresa])) {
                    continue;
                }
                $otvorene++;
                $r = $nacitaj($adresa);
                if (isset($r['chyba']) || empty($r['suroviny'])) {
                    debug_log('WEBY: ' . $adresa . ' sa na tip nehodí — ' . ($r['chyba'] ?? 'stránka nemá údaje receptu (schema.org)'));
                    continue;
                }
                if (isset($videne[$r['url']])) {
                    continue;
                }
                $videne[$r['url']] = true;
                $recept = ['web' => $r['web'], 'url' => $r['url'], 'nazov' => (string) ($r['nazov'] ?? ''), 'druh' => $druh,
                    'autor' => $r['autor'] ?? null, 'cas' => $r['cas'] ?? null, 'obrazok' => $r['obrazok'] ?? null];
                $stav['zasoba'][] = $recept;
                $nove[] = $recept;
                $pridane++;
            }
        }
        // Weby už nič nové nedávajú — zabudne sa staršia polovica ukázaných, nech sa zásobník nevyprázdni
        if (!$nove && !$GLOBALS['weby_chyba'] && count($stav['videne']) > 100) {
            $stav['videne'] = array_slice($stav['videne'], 0, intdiv(count($stav['videne']), 2));
        }
        $stav['cas'] = time();
        $stav['pridane'] = count($nove);
        $stav['chyba'] = $nove ? null : ($GLOBALS['weby_chyba'] ?? null);
        $stav = weby_tip_posun($stav, date('o-W'));
        debug_log('WEBY: zásobník tipov — ' . ($nove
            ? 'pridané ' . count($nove) . ': ' . implode(', ', array_map(static fn($t) => $t['nazov'] . ' (' . weby_nazov($t['web']) . ')', $nove))
            : 'nič nové') . ', spolu ' . count(weby_tip_platne($stav['zasoba'])));
    }
    unset($stav['tipy'], $stav['znacka']); // tvar súboru spred 4.4
    @file_put_contents(weby_tip_subor(), json_encode($stav, JSON_UNESCAPED_UNICODE), LOCK_EX);
    flock($zamok, LOCK_UN);
    fclose($zamok);
    return $nove;
}

/** Náhodný tip z týždennej ponuky — iný ako minule ($posledny = adresa), keď je z čoho vyberať. */
function weby_tip_nahodny(?string $posledny = null): ?array
{
    $tipy = weby_tip_zasoba();
    if (count($tipy) > 1 && $posledny !== null) {
        $tipy = array_values(array_filter($tipy, static fn($t) => ($t['url'] ?? '') !== $posledny));
    }
    return $tipy ? $tipy[array_rand($tipy)] : null;
}

/** Stav pre Správu: kedy sa hľadalo, ponuka týždňa, počty druhov v zásobníku a chyba AI. */
function weby_tip_stav(): array
{
    $stav = weby_tip_stav_zasoby(weby_tip_data());
    $platne = array_values(weby_tip_platne($stav['zasoba']));
    return ['cas' => (int) $stav['cas'], 'tipy' => weby_tip_zasoba(), 'spolu' => count($platne),
        'pocty' => weby_tip_pocty($platne), 'chyba' => $stav['chyba']];
}

/** Posledné riadky záznamu chýb o weboch (WEBY:) pre Správu, najnovšie prvé. */
function weby_zaznam(int $pocet = 40): array
{
    $subor = defined('DEBUG_LOG_FILE') ? DEBUG_LOG_FILE : '';
    if ($subor === '' || !is_file($subor)) {
        return [];
    }
    $fh = @fopen($subor, 'r');
    if (!$fh) {
        return [];
    }
    fseek($fh, max(0, filesize($subor) - 400000)); // stačí koniec súboru
    $riadky = [];
    while (($r = fgets($fh)) !== false) {
        if (str_contains($r, '] WEBY:')) {
            $riadky[] = rtrim($r);
        }
    }
    fclose($fh);
    return array_reverse(array_slice($riadky, -$pocet));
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

/**
 * Tlačidlo Do nákupu pri tipe na obed (3.24): všetky suroviny receptu z webu do nákupu,
 * množstvo z riadku („500 g kuracích pŕs"), ostatné ako text. Návrat: ['success', 'pridane', 'message'].
 */
function weby_do_nakupu(PDO $pdo, int $userId, string $kto, string $url): array
{
    if (!shopping_available($pdo)) {
        return ['success' => false, 'error' => 'Nákupný zoznam ešte nie je v databáze pripravený.'];
    }
    $r = weby_nacitaj($url);
    if (isset($r['chyba'])) {
        return ['success' => false, 'error' => $r['chyba']];
    }
    if (!$r['suroviny']) {
        return ['success' => false, 'error' => 'Recept na webe nemá zoznam surovín, otvor ho v prehliadači.'];
    }
    $jedlo = mb_substr((string) $r['nazov'], 0, 150, 'UTF-8');
    $pocet = 0;
    $pdo->beginTransaction();
    try {
        foreach (array_slice($r['suroviny'], 0, 40) as $riadok) {
            $m = shopping_rozpoznaj_mnozstvo((string) $riadok);
            $nazov = mb_substr(trim((string) $m['nazov']), 0, 150, 'UTF-8');
            if ($nazov === '') {
                continue;
            }
            $jednotka = $m['mnozstvo'] !== null && in_array($m['jednotka'], SUROVINA_JEDNOTKY, true) ? $m['jednotka'] : null;
            shopping_add_item($pdo, $userId, null, mb_strtoupper(mb_substr($nazov, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($nazov, 1, null, 'UTF-8'),
                $jednotka !== null ? (float) $m['mnozstvo'] : null, $jednotka, $jedlo);
            $pocet++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    po_odpovedi(static fn() => shopping_notify($pdo, $userId, $kto, null, null, $pocet, '', $jedlo));
    return ['success' => true, 'pridane' => $pocet, 'message' => 'Do nákupu som pridala suroviny na „' . $jedlo . '“ (' . $pocet . ').'];
}
