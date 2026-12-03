<?php
/**
 * zmeny.php — prehľad vydaní appky pre stránku Správa → Zmeny (od verzie 3.7.1).
 *
 * Vydania sa berú priamo z GitHub Releases, takže každý nový Release sa na stránke
 * ukáže sám (najneskôr do ZMENY_CACHE_SEKUND, hneď po ťuknutí na Obnoviť).
 *  - Odpoveď GitHubu sa uloží do includes/cache/zmeny/vydania.json. Pri ďalšom
 *    načítaní sa pýtame s ETag — odpoveď „nezmenené" (304) sa do limitu GitHubu
 *    (60 požiadaviek za hodinu bez tokenu) nepočíta.
 *  - Keď GitHub neodpovedá, ukáže sa posledný uložený zoznam.
 *  - Text releasu (Markdown) sa prevedie na sekcie a položky: nadpisy ### sú sekcie,
 *    odrážky položky, časť „Pri aktualizácii" / „Po nasadení" a vety o migrácii
 *    sú Technické poznámky. Vety „Databáza sa nemení, migrácia netreba" sa vynechajú,
 *    to ukazuje štítok Bez migrácie.
 *
 * Nepovinné v includes/.env:
 *   ZMENY_REPO          repozitár (predvolene JustMajkiFTW/Evidencia-Receptov)
 *   ZMENY_GITHUB_TOKEN  token len na čítanie, ak by nestačil limit bez tokenu
 *   ZMENY_ZDROJ         cesta k JSON súboru namiesto GitHubu (používajú testy)
 */

const ZMENY_REPO_PREDVOLENE = 'JustMajkiFTW/Evidencia-Receptov';
const ZMENY_CACHE_SEKUND = 600;      // ako často sa pozrieť na GitHub (10 minút)
const ZMENY_OBNOVIT_PO = 20;          // tlačidlo Obnoviť sa na GitHub pýta najviac raz za 20 s

/** Popis generácií pod nadpisom „Generácia X.x". Pri novej hlavnej verzii stačí doplniť riadok. */
const ZMENY_GENERACIE = [
    3 => 'AI asistentka Varečka, letáky, výživové hodnoty a nový dizajn',
    2 => 'Hlasový asistent, Objednané jedlo, kuchárky v PDF a PC rozloženie',
    1 => 'Prvé vydanie, galéria fotiek, offline režim a AI recept z fotky',
];

function zmeny_env(string $nazov): string
{
    $hodnota = getenv($nazov);
    return $hodnota === false ? '' : trim($hodnota);
}

function zmeny_repo(): string
{
    $repo = zmeny_env('ZMENY_REPO');
    return preg_match('~^[\w.-]+/[\w.-]+$~', $repo) ? $repo : ZMENY_REPO_PREDVOLENE;
}

function zmeny_cache_subor(): string
{
    $priecinok = __DIR__ . '/cache/zmeny';
    if (!is_dir($priecinok)) {
        @mkdir($priecinok, 0775, true);
    }
    return $priecinok . '/vydania.json';
}

/**
 * Zoznam vydaní (spracované, od najnovšieho).
 * Návrat: ['vydania' => [...], 'nacitane' => unix čas alebo 0, 'chyba' => ?string]
 */
function zmeny_vydania(bool $obnovit = false): array
{
    $zdroj = zmeny_env('ZMENY_ZDROJ');
    if ($zdroj !== '') {
        $surove = is_file($zdroj) ? json_decode((string) file_get_contents($zdroj), true) : null;
        return [
            'vydania'  => zmeny_spracuj_vsetky(is_array($surove) ? $surove : []),
            'nacitane' => is_file($zdroj) ? (int) filemtime($zdroj) : 0,
            'chyba'    => is_array($surove) ? null : 'Súbor s vydaniami sa nedá prečítať.',
        ];
    }

    $subor = zmeny_cache_subor();
    $cache = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
    if (!is_array($cache) || ($cache['repo'] ?? '') !== zmeny_repo()) {
        $cache = null;
    }
    $vek = $cache ? time() - (int) ($cache['skontrolovane'] ?? 0) : PHP_INT_MAX;
    $chyba = null;

    if ($vek >= ZMENY_CACHE_SEKUND || ($obnovit && $vek >= ZMENY_OBNOVIT_PO)) {
        $vysledok = zmeny_stiahni($cache['etag'] ?? '');
        if ($vysledok['stav'] === 'nove') {
            $cache = [
                'repo'          => zmeny_repo(),
                'etag'          => $vysledok['etag'],
                'skontrolovane' => time(),
                'zmenene'       => time(),
                'vydania'       => $vysledok['vydania'],
            ];
            @file_put_contents($subor, json_encode($cache, JSON_UNESCAPED_UNICODE), LOCK_EX);
        } elseif ($vysledok['stav'] === 'nezmenene' && $cache) {
            $cache['skontrolovane'] = time();
            @file_put_contents($subor, json_encode($cache, JSON_UNESCAPED_UNICODE), LOCK_EX);
        } else {
            $chyba = $vysledok['chyba'] ?? 'GitHub teraz neodpovedá.';
            debug_log('ZMENY: ' . $chyba);
        }
    }

    return [
        'vydania'  => zmeny_spracuj_vsetky($cache['vydania'] ?? []),
        'nacitane' => (int) ($cache['skontrolovane'] ?? 0),
        'chyba'    => $chyba,
    ];
}

/**
 * Stiahne releasy z GitHub API (najviac 5 strán po 100).
 * Návrat: ['stav' => 'nove'|'nezmenene'|'chyba', 'vydania' => [...], 'etag' => string, 'chyba' => ?string]
 */
function zmeny_stiahni(string $etag): array
{
    if (!function_exists('curl_init')) {
        return ['stav' => 'chyba', 'chyba' => 'Na serveri chýba rozšírenie PHP curl.'];
    }
    $vydania = [];
    $novyEtag = '';
    for ($strana = 1; $strana <= 5; $strana++) {
        $hlavicky = [
            'Accept: application/vnd.github+json',
            'X-GitHub-Api-Version: 2022-11-28',
        ];
        $token = zmeny_env('ZMENY_GITHUB_TOKEN');
        if ($token !== '') {
            $hlavicky[] = 'Authorization: Bearer ' . $token;
        }
        if ($strana === 1 && $etag !== '') {
            $hlavicky[] = 'If-None-Match: ' . $etag;
        }
        $ch = curl_init('https://api.github.com/repos/' . zmeny_repo() . '/releases?per_page=100&page=' . $strana);
        $etagOdpovede = '';
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_USERAGENT      => 'EvidenciaReceptov (rodinna appka na recepty)',
            CURLOPT_HTTPHEADER     => $hlavicky,
            CURLOPT_HEADERFUNCTION => function ($ch, string $riadok) use (&$etagOdpovede): int {
                if (stripos($riadok, 'etag:') === 0) {
                    $etagOdpovede = trim(substr($riadok, 5));
                }
                return strlen($riadok);
            },
        ]);
        $telo = curl_exec($ch);
        $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $chybaSpojenia = curl_error($ch);
        curl_close($ch);

        if ($strana === 1 && $kod === 304) {
            return ['stav' => 'nezmenene'];
        }
        if ($kod !== 200 || !is_string($telo)) {
            $dovod = $kod === 403 || $kod === 429 ? 'GitHub dočasne obmedzil počet požiadaviek.'
                : ($kod === 0 ? 'GitHub sa nedá dosiahnuť (' . $chybaSpojenia . ').' : 'GitHub vrátil kód ' . $kod . '.');
            return ['stav' => 'chyba', 'chyba' => $dovod];
        }
        $strankaVydani = json_decode($telo, true);
        if (!is_array($strankaVydani)) {
            return ['stav' => 'chyba', 'chyba' => 'GitHub vrátil neplatnú odpoveď.'];
        }
        if ($strana === 1) {
            $novyEtag = $etagOdpovede;
        }
        foreach ($strankaVydani as $r) {
            if (!is_array($r) || !empty($r['draft'])) {
                continue;
            }
            // ukladáme len to, čo stránka potrebuje
            $vydania[] = [
                'tag_name'     => (string) ($r['tag_name'] ?? ''),
                'name'         => (string) ($r['name'] ?? ''),
                'body'         => (string) ($r['body'] ?? ''),
                'published_at' => (string) ($r['published_at'] ?? ''),
                'prerelease'   => !empty($r['prerelease']),
                'html_url'     => (string) ($r['html_url'] ?? ''),
            ];
        }
        if (count($strankaVydani) < 100) {
            break;
        }
    }
    return ['stav' => 'nove', 'vydania' => $vydania, 'etag' => $novyEtag];
}

/** Číslo verzie z tagu: „V3.7.0" → „3.7.0", „v1.1" → „1.1". */
function zmeny_cislo(string $tag): string
{
    return preg_match('~(\d+(?:\.\d+)*)~', $tag, $m) ? $m[1] : $tag;
}

/** Spracuje všetky releasy a zoradí ich podľa čísla verzie od najnovšej. */
function zmeny_spracuj_vsetky(array $surove): array
{
    $vydania = [];
    foreach ($surove as $r) {
        if (is_array($r) && trim((string) ($r['tag_name'] ?? '')) !== '' && empty($r['draft'])) {
            $vydania[] = zmeny_spracuj($r);
        }
    }
    usort($vydania, fn(array $a, array $b): int => version_compare($b['cislo'], $a['cislo']));
    return $vydania;
}

/** Jeden release → údaje pre kartu. */
function zmeny_spracuj(array $r): array
{
    $tag = trim((string) $r['tag_name']);
    $cislo = zmeny_cislo($tag);
    $telo = str_replace("\r\n", "\n", (string) ($r['body'] ?? ''));

    // Názov bez čísla verzie na začiatku („V3.7.0 – …", „Verzia 2.2 — …", „v1.1 — …").
    $nazov = trim((string) ($r['name'] ?? ''));
    $bezCisla = trim((string) preg_replace('~^(?:verzia\s+|vydanie\s+)?v?\d+(?:\.\d+)*\s*[–—:-]?\s*~iu', '', $nazov));
    if ($bezCisla === '') {
        $nazov = preg_match('~^verzia~iu', $nazov) ? $nazov : 'Vydanie ' . $tag;
    } else {
        $nazov = $bezCisla;
    }

    $datum = '';
    if (!empty($r['published_at'])) {
        try {
            $datum = (new DateTimeImmutable((string) $r['published_at']))
                ->setTimezone(new DateTimeZone('Europe/Bratislava'))->format('j. n. Y');
        } catch (Exception $e) {
            $datum = '';
        }
    }

    [$sekcie, $technicke] = zmeny_md_bloky($telo);
    $url = (string) ($r['html_url'] ?? '');
    if (!str_starts_with($url, 'https://github.com/')) {
        $url = 'https://github.com/' . zmeny_repo() . '/releases/tag/' . rawurlencode($tag);
    }

    return [
        'tag'        => $tag,
        'cislo'      => $cislo,
        'major'      => (int) explode('.', $cislo)[0],
        'nazov'      => $nazov,
        'datum'      => $datum,
        'migracia'   => (bool) preg_match('~migraci[ae]-\d[\d.]*\.sql~iu', $telo),
        'predbezne'  => !empty($r['prerelease']),
        'sekcie'     => $sekcie,
        'technicke'  => $technicke,
        'url'        => $url,
        'hladanie'   => mb_strtolower($tag . ' ' . $nazov . ' ' . preg_replace('~[*`#>]+~u', '', $telo)),
    ];
}

/** Nadpis sekcie, ktorý patrí do Technických poznámok. */
function zmeny_je_technicky_nadpis(string $nadpis): bool
{
    return (bool) preg_match('~aktualiz|nasaden|inštal|instal|pre správcu|technick|migráci~iu', $nadpis);
}

/** Vynechá vety „Databáza sa nemení, migrácia netreba" (ukazuje to štítok). */
function zmeny_bez_viet_o_databaze(string $text): string
{
    $vety = preg_split('~(?<=[.!])\s+~u', trim($text)) ?: [];
    $vety = array_filter($vety, fn(string $v): bool => !preg_match('~migráci[ae] netreba|databáza sa nemen|databáza nie\b~iu', $v));
    return trim(implode(' ', $vety));
}

/** Rozdelí text na vety bežné a technické (migrácia, .env). Návrat: [zvyšok textu, [technické vety]]. */
function zmeny_oddel_technicke_vety(string $text): array
{
    $vzor = '~migraci[ae]-\d[\d.]*\.sql|includes/\.env|\bmigrácia\b|\bmigráciu\b~iu';
    if (!preg_match($vzor, $text)) {
        return [$text, []];
    }
    $bezne = [];
    $technicke = [];
    foreach (preg_split('~(?<=[.!])\s+(?=\S)~u', trim($text)) ?: [] as $veta) {
        if (preg_match($vzor, $veta)) {
            $technicke[] = $veta;
        } else {
            $bezne[] = $veta;
        }
    }
    return [trim(implode(' ', $bezne)), $technicke];
}

/**
 * Markdown releasu → [sekcie, technické poznámky].
 * Sekcia: ['nadpis' => ?string (HTML), 'polozky' => [['text' => HTML, 'pod' => [HTML, …]], …]]
 * Technické: [HTML, …]
 */
function zmeny_md_bloky(string $telo): array
{
    $sekcie = [];
    $technicke = [];
    $aktualna = ['nadpis' => null, 'polozky' => []];
    $technickaSekcia = false;
    $posledna = null;      // odkaz na poslednú položku (kvôli pokračovaniu riadku a podbodom)
    $poslednaTech = null;  // index poslednej technickej poznámky

    $uzavri = function () use (&$sekcie, &$aktualna): void {
        if ($aktualna['polozky']) {
            $sekcie[] = $aktualna;
        }
        $aktualna = ['nadpis' => null, 'polozky' => []];
    };

    foreach (explode("\n", $telo) as $riadok) {
        if (trim($riadok) === '') {
            $posledna = null;
            $poslednaTech = null;
            continue;
        }
        // nadpis
        if (preg_match('~^\s{0,3}(#{1,6})\s+(.+?)\s*#*\s*$~u', $riadok, $m)) {
            $text = trim($m[2]);
            $posledna = null;
            $poslednaTech = null;
            if (zmeny_je_technicky_nadpis($text)) {
                $uzavri();
                $technickaSekcia = true;
                continue;
            }
            $technickaSekcia = false;
            // všeobecné nadpisy („Čo je nové…", „Novinky", „Opravy") sekciu nezakladajú
            if (strlen($m[1]) <= 2 && preg_match('~^(čo je nové|novinky|zmeny)~iu', $text)) {
                $uzavri();
                continue;
            }
            $uzavri();
            $aktualna['nadpis'] = zmeny_md_inline($text);
            continue;
        }

        $odrazka = preg_match('~^(\s*)(?:[-*+]|\d+[.)])\s+(.*)$~u', $riadok, $m);   // odrážka alebo číslovaný bod
        $odsadenie = $odrazka ? strlen(str_replace("\t", '    ', $m[1])) : strlen($riadok) - strlen(ltrim($riadok));
        $text = $odrazka ? trim($m[2]) : trim($riadok);

        // pokračovanie predchádzajúceho riadku (zalomený text bez odrážky)
        if (!$odrazka && $odsadenie > 0) {
            if ($technickaSekcia && $poslednaTech !== null) {
                $technicke[$poslednaTech] .= ' ' . zmeny_md_inline($text);
                continue;
            }
            if ($posledna !== null) {
                $cast = &$aktualna['polozky'][$posledna];
                if ($cast['pod']) {
                    $cast['pod'][count($cast['pod']) - 1] .= ' ' . zmeny_md_inline($text);
                } else {
                    $cast['text'] .= ' ' . zmeny_md_inline($text);
                }
                unset($cast);
                continue;
            }
        }

        $text = zmeny_bez_viet_o_databaze($text);
        if ($text === '') {
            continue;
        }
        if ($technickaSekcia) {
            $technicke[] = zmeny_md_inline($text);
            $poslednaTech = count($technicke) - 1;
            $posledna = null;
            continue;
        }
        // vety o migrácii a .env idú do Technických poznámok, zvyšok ostáva ako položka
        [$text, $vetyTech] = zmeny_oddel_technicke_vety($text);
        foreach ($vetyTech as $veta) {
            $technicke[] = zmeny_md_inline($veta);
        }
        if ($text === '') {
            $poslednaTech = $vetyTech ? count($technicke) - 1 : $poslednaTech;
            $posledna = null;
            continue;
        }
        $html = zmeny_md_inline($text);

        if ($odrazka && $odsadenie >= 2 && $posledna !== null) {
            $aktualna['polozky'][$posledna]['pod'][] = $html;   // podbod
            continue;
        }
        $aktualna['polozky'][] = ['text' => $html, 'pod' => []];
        $posledna = count($aktualna['polozky']) - 1;
        $poslednaTech = null;
    }
    $uzavri();

    return [$sekcie, $technicke];
}

/** Riadkový Markdown → bezpečné HTML (tučné, kód, odkazy na GitHub). */
function zmeny_md_inline(string $text): string
{
    $kody = [];
    // `kód` si odložíme, nech sa v ňom nič ďalej nemení
    $text = preg_replace_callback('~`([^`]+)`~u', function (array $m) use (&$kody): string {
        $kody[] = $m[1];
        return "\x01" . (count($kody) - 1) . "\x01";
    }, $text);

    // odkazy: [text](adresa) — klikateľné len na GitHub, relatívne vedú do repozitára
    $odkazy = [];
    for ($i = 0; $i < 3; $i++) {   // aj vnorené [[text](a)](b)
        $text = preg_replace_callback('~\[([^\[\]]*)\]\(([^()\s]+)\)~u', function (array $m) use (&$odkazy): string {
            $adresa = $m[2];
            if (!preg_match('~^https?://~i', $adresa)) {
                $adresa = 'https://github.com/' . zmeny_repo() . '/blob/main/' . ltrim($adresa, './');
            }
            $odkazy[] = [$m[1], preg_match('~^https://github\.com/~i', $adresa) ? $adresa : ''];
            return "\x02" . (count($odkazy) - 1) . "\x02";
        }, $text) ?? $text;
    }

    $html = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $html = preg_replace('~\*\*(.+?)\*\*~u', '<strong class="font-semibold text-light-on-surface dark:text-dark-on-surface">$1</strong>', $html) ?? $html;
    $html = preg_replace('~(?<![\w*])\*([^*\s][^*]*?)\*(?![\w*])~u', '<em>$1</em>', $html) ?? $html;
    // úvodzovky „…" → „…“
    $html = preg_replace('~„([^„"<]*?)(?:"|&quot;)~u', '„$1“', $html) ?? $html;

    // odkazy späť (od posledného, lebo vnútri môžu byť staršie)
    for ($n = count($odkazy) - 1; $n >= 0; $n--) {
        [$popis, $adresa] = $odkazy[$n];
        $popisHtml = htmlspecialchars($popis, ENT_QUOTES, 'UTF-8');
        $nahrada = $adresa === '' ? $popisHtml
            : '<a href="' . htmlspecialchars($adresa, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer" class="text-light-primary dark:text-dark-primary underline">' . $popisHtml . '</a>';
        $html = str_replace("\x02" . $n . "\x02", $nahrada, $html);
    }
    // vnorené značky odkazov vo vnútri popisu
    $html = preg_replace_callback('~\x02(\d+)\x02~', fn(array $m): string => htmlspecialchars($odkazy[(int) $m[1]][0] ?? '', ENT_QUOTES, 'UTF-8'), $html) ?? $html;

    return preg_replace_callback('~\x01(\d+)\x01~', fn(array $m): string =>
        '<code class="font-mono text-mono-sm text-light-primary dark:text-dark-primary bg-light-surface-container-high dark:bg-dark-surface-container-high px-gutter-xs rounded-sm">'
        . htmlspecialchars($kody[(int) $m[1]] ?? '', ENT_QUOTES, 'UTF-8') . '</code>', $html) ?? $html;
}

/**
 * HTML položky → úseky textu pre obrázok na zdieľanie: [[text, tučné], …].
 * Obrázok kreslí prehliadač (includes/zmeny-zdielanie.js), HTML tam nejde.
 */
function zmeny_html_na_behy(string $html): array
{
    $behy = [];
    $tucne = false;
    foreach (preg_split('~(<strong\b[^>]*>|</strong>)~u', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [] as $cast) {
        if (preg_match('~^<strong\b~u', $cast)) {
            $tucne = true;
            continue;
        }
        if ($cast === '</strong>') {
            $tucne = false;
            continue;
        }
        $text = html_entity_decode(strip_tags($cast), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = (string) preg_replace('~\s+~u', ' ', $text);
        if ($text !== '') {
            $behy[] = [$text, $tucne];
        }
    }
    return $behy;
}

/** Údaje pre obrázky na zdieľanie (bez technických poznámok — tie rodinu nezaujímajú). */
function zmeny_pre_zdielanie(array $vydania): array
{
    $vystup = [];
    foreach ($vydania as $v) {
        $sekcie = [];
        foreach ($v['sekcie'] as $s) {
            $sekcie[] = [
                'n' => $s['nadpis'] === null ? null : html_entity_decode(strip_tags($s['nadpis']), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'p' => array_map(fn(array $p): array => [
                    'b' => zmeny_html_na_behy($p['text']),
                    'p' => array_map('zmeny_html_na_behy', $p['pod']),
                ], $s['polozky']),
            ];
        }
        $vystup[] = [
            'tag'      => $v['tag'],
            'nazov'    => $v['nazov'],
            'datum'    => $v['datum'],
            'migracia' => $v['migracia'],
            'sekcie'   => $sekcie,
        ];
    }
    return $vystup;
}

/** „1 vydanie", „3 vydania", „7 vydaní" */
function zmeny_pocet_vydani(int $pocet): string
{
    return $pocet . ' ' . ($pocet === 1 ? 'vydanie' : ($pocet >= 2 && $pocet <= 4 ? 'vydania' : 'vydaní'));
}
