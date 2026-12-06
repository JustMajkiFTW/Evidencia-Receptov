<?php
/**
 * letaky.php — letáky obchodov (verzia 3.6): Kaufland, Tesco, Lidl, Billa.
 *
 * - Raz denne (cron.php, alebo pri otvorení Letákov) appka zistí aktuálny leták
 *   každého obchodu z jeho verejnej stránky s letákmi. V appke sa potom otvorí
 *   leták priamo z webu obchodu (do vlastnej stránky ho obchody vložiť nedovolia).
 *   Ochranu webu proti robotom (napr. overenie Cloudflare) appka neobchádza —
 *   keď stránka nepustí, leták sa len otvára odkazom a akcie sa hľadajú inak.
 * - AI (Gemini, od 3.10.3 pri jej zlyhaní alebo minutom limite Claude) z letáka vytiahne potraviny v akcii
 *   (od 3.14 aj alkohol — pivo, víno, liehoviny): z PDF alebo fotky, ktorú nahrá admin,
 *   z textu stránky toho istého letáka na AkčnéLetáky.sk (produkty a ceny, krátka požiadavka,
 *   ich robots.txt ju nezakazuje), z PDF obchodu do 45 MB (Lidl má aj 100 MB, Gemini berie
 *   do 50 MB), až nakoniec vyhľadávaním Google. Leták sa neukladá, len zoznam akcií.
 *   Po minutom bezplatnom limite (429) sa do konca dňa nič neskúša.
 * - Keď sú v jednom obchode v akcii aspoň LETAKY_MIN_SUROVIN suroviny niektorého
 *   receptu, príde upozornenie „čo tak uvariť…" — najviac jedno na obchod za týždeň.
 * - Tip na recept na úvode (3.7): zásoba receptov z appky a z rodinných kuchárok (AI ich vyberie
 *   na pozadí raz pre aktuálne akcie obchodu a uloží do includes/cache/letaky), pri každom otvorení iný.
 * - LETAKY_AUTOMATICKY=0 vypne automatické zisťovanie letákov (ostane ručné nahratie).
 * - Kaufland: www.kaufland.sk chce overenie „nie som robot" (neobchádza sa), leták je na stránke predajní
 *   predajne.kaufland.sk (týždenný leták „KDZ" s prehliadačom a PDF, ako Lidl). Záložne vie appka čítať
 *   aj AkčnéLetáky.sk (LETAKY_STRANKA_KAUFLAND=https://kaufland.akcneletaky.sk/, región LETAKY_KAUFLAND_REGION).
 * - Recepty z kuchárskych webov (3.9, includes/weby.php): tip na obed aj tip týždňa môže byť aj recept
 *   z Varecha.sk, Recepty.sk alebo Dobrú chuť, na ktorý sú suroviny v akcii.
 */

require_once __DIR__ . '/weby.php'; // recepty z kuchárskych webov (3.9)

const LETAKY_OBCHODY = [
    'kaufland' => ['nazov' => 'Kaufland', 'v' => 'v Kauflande', 'farba' => '#e10915', 'text' => '#ffffff',
        // predajne.kaufland.sk (stránka predajní, bez overenia „nie som robot" ako na www.kaufland.sk):
        // dlaždice letákov s prehliadačom na leaflets.kaufland.com a PDF na stiahnutie
        'stranka' => 'https://predajne.kaufland.sk/aktualna-ponuka/letak.html', 'den' => 4],  // leták od štvrtka
    'tesco'    => ['nazov' => 'Tesco', 'v' => 'v Tescu', 'farba' => '#00539f', 'text' => '#ffffff',
        'stranka' => 'https://www.tesco.sk/akciove-ponuky/letaky-a-katalogy', 'den' => 3], // od stredy
    'lidl'     => ['nazov' => 'Lidl', 'v' => 'v Lidli', 'farba' => '#0050aa', 'text' => '#fff000',
        'stranka' => 'https://www.lidl.sk/c/online-letak/s10008489', 'den' => 1],  // od pondelka
    'billa'    => ['nazov' => 'Billa', 'v' => 'v Bille', 'farba' => '#ffd200', 'text' => '#1d1d1b',
        'stranka' => 'https://www.billa.sk/letaky-a-akcie/letaky', 'den' => 4],
];
const LETAKY_MIN_SUROVIN = 3;          // koľko surovín receptu musí byť v akcii v jednom obchode
const LETAKY_UPOZORNENIE_DNI = 6;      // najviac jedno upozornenie na obchod za týždeň
const LETAKY_KONTROLA_HODIN = 6;       // pri otvorení Letákov sa obchody kontrolujú najviac raz za 6 hodín
const LETAKY_MAX_POKUSOV = 3;          // koľkokrát skúsiť prečítať leták, kým sa to vzdá
const LETAKY_INLINE_MAX = 15 * 1024 * 1024;  // väčšie PDF ide do Gemini cez File API
const LETAKY_STIAHNUT_MAX = 45 * 1024 * 1024;   // Gemini prijme PDF do 50 MB (Lidl má aj 100 MB — vtedy text z AkčnéLetáky.sk)
const LETAKY_AI_TIMEOUT = 300;
/** Suroviny, ktoré sa do „aspoň 3 v akcii" nerátajú (sú vždy doma). */
const LETAKY_NERATAT = ['sol', 'voda', 'korenie', 'korenie cierne', 'cierne korenie', 'korenie mlete cierne'];
/**
 * Alkohol v akciách (3.14): AI ho z letáka vypíše tiež (pivo, víno, liehoviny — sú aj v receptoch)
 * a názov začne druhom („Pivo Zlatý Bažant 12 %"). Podľa týchto slov (celé slová, bez diakritiky)
 * ho appka spozná, keď sa niekto pýta na „alkohol". Celé slovo, aby „Ocot vínny" či „Rumová aróma" neboli alkohol.
 */
const LETAKY_ALKOHOL_SLOVA = ['pivo', 'piva', 'vino', 'vina', 'sekt', 'sampanske', 'prosecco', 'rum', 'vodka', 'gin', 'whisky', 'whiskey',
    'brandy', 'konak', 'borovicka', 'slivovica', 'hruskovica', 'marhulovica', 'palenka', 'destilat', 'liker', 'fernet', 'becherovka',
    'jagermeister', 'tequila', 'vermut', 'martini', 'aperol', 'medovina', 'cider', 'radler', 'absint', 'griotka', 'tatratea', 'demanovka',
    'metaxa', 'calvados'];
/** Verzia pokynov na čítanie letáka — po zvýšení sa aktuálne letáky prečítajú znova (2 = aj alkohol, 3.14). */
const LETAKY_POKYNY_VERZIA = 2;

function letaky_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM letaky LIMIT 1');
            $pdo->query('SELECT 1 FROM letaky_akcie LIMIT 1');
            $pdo->query('SELECT 1 FROM letaky_upozornenia LIMIT 1');
            $pdo->query('SELECT 1 FROM letaky_tipy LIMIT 1');
            $pdo->query('SELECT 1 FROM letaky_tipy_nakup LIMIT 1');
            $available = suroviny_available($pdo);
        } catch (Throwable $e) {
            $available = false; // bez sql/migracia-3.6.sql appka funguje ďalej, len bez letákov
        }
    }
    return $available;
}

/** Stránka s letákmi obchodu: LETAKY_STRANKA_KAUFLAND=… v .env, keď obchod zmení adresu. */
function letaky_stranka(string $obchod): string
{
    $nastavena = ai_env('LETAKY_STRANKA_' . strtoupper($obchod));
    return preg_match('~^https://~', $nastavena) ? $nastavena : LETAKY_OBCHODY[$obchod]['stranka'];
}

/**
 * Adresa, ktorá sa otvorí po ťuknutí na dlaždicu. Billa ukazuje prehliadač letáka až po súhlase
 * s cookies (inak len „Stiahnuť PDF"), preto sa otvorí rovno PDF letáka na prezeranie (bez sťahovania).
 */
function letaky_adresa_na_prezeranie(string $obchod, string $adresa, ?string $pdf): string
{
    if ($pdf !== null && str_starts_with($pdf, 'https://')) {
        // PDF letáka (29. 11.: dlaždica otvára PDF). Billa: bez response-content-disposition=attachment, inak sa len stiahne.
        return str_starts_with($pdf, 'https://view.publitas.com/') ? (string) strtok($pdf, '?') : $pdf;
    }
    return $adresa;
}

function letaky_automaticky(): bool
{
    return ai_env('LETAKY_AUTOMATICKY') !== '0' && function_exists('curl_init');
}

/** Vie appka čítať akcie z letákov? (potrebuje Gemini — vie PDF aj vyhľadávanie Google) */
/**
 * Čítanie akcií z letákov cez AI (recepty v akcii, značky v nákupe, nástroj pre asistenta).
 * Zapnuté; LETAKY_AKCIE=0 v .env ho vypne — ostane PDF letáka a upozornenie na nový leták.
 */
function letaky_akcie_zapnute(): bool
{
    return ai_env('LETAKY_AKCIE') !== '0';
}

/** Vie appka čítať akcie z letákov? (zapnuté LETAKY_AKCIE=1 a kľúč Gemini alebo od 3.10.3 Claude) */
function letaky_ai_dostupne(): bool
{
    return letaky_akcie_zapnute() && function_exists('curl_init') && (ai_env('GEMINI_API_KEY') !== '' || letaky_claude_dostupny());
}

/** Môže leták čítať Claude? (kľúč ANTHROPIC_API_KEY) — 3.10.3: keď Gemini zlyhá alebo má minutý limit. */
function letaky_claude_dostupny(): bool
{
    return ai_env('ANTHROPIC_API_KEY') !== '';
}

/** Gemini sa na letáky dá použiť? (kľúč a nie je minutý limit) */
function letaky_gemini_dostupny(): bool
{
    return ai_env('GEMINI_API_KEY') !== '' && !letaky_limit_minuty();
}

function letaky_cache_priecinok(): string
{
    $priecinok = __DIR__ . '/cache/letaky';
    if (!is_dir($priecinok)) {
        @mkdir($priecinok, 0775, true);
    }
    return $priecinok;
}

/* ----------------------------------------------------------------------
   Zistenie aktuálnych letákov z verejných stránok obchodov
   ---------------------------------------------------------------------- */

/** GET verejnej stránky obchodu. Návrat: [kód, telo, chyba]. */
function letaky_http_get(string $url, int $timeout = 20, array $hlavicky = []): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => $timeout,
        CURLOPT_ENCODING       => '',
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; EvidenciaReceptov/3.6; rodinna appka na recepty)',
        CURLOPT_HTTPHEADER     => array_merge(['Accept-Language: sk-SK,sk;q=0.9'], $hlavicky),
    ]);
    $telo = curl_exec($ch);
    $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $chyba = curl_error($ch);
    curl_close($ch);
    return [$kod, is_string($telo) ? $telo : '', $chyba];
}

/** Stránka je overenie „nie som robot" (Cloudflare a pod.) — appka ho neobchádza. */
function letaky_je_overenie(int $kod, string $telo): bool
{
    return in_array($kod, [403, 429, 503], true)
        || preg_match('/cf-chl|challenge-platform|Just a moment|Len chvíľu|Vyžaduje sa overenie|captcha/i', substr($telo, 0, 20000)) === 1;
}

/** Posledný deň v týždni $den (1 = pondelok … 7 = nedeľa) najneskôr dnes. */
function letaky_posledny_den(int $den, ?string $dnes = null): string
{
    $d = new DateTime($dnes ?? app_today());
    $posun = ((int) $d->format('N') - $den + 7) % 7;
    return $d->modify('-' . $posun . ' days')->format('Y-m-d');
}

function letaky_plus_dni(string $datum, int $dni): string
{
    return (new DateTime($datum))->modify(($dni >= 0 ? '+' : '') . $dni . ' days')->format('Y-m-d');
}

/** Platný dátum RRRR-MM-DD z textu, inak null. */
function letaky_datum($hodnota): ?string
{
    if (!is_string($hodnota) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})/', trim($hodnota), $m)) {
        return null;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]) : null;
}

/**
 * Letáky jedného obchodu, ako ich ukazuje jeho stránka. Návrat: zoznam
 * ['kluc', 'nazov', 'adresa', 'pdf', 'platne_od', 'platne_do'] (prázdny = nič sa nenašlo)
 * a do $poznamka čo sa stalo (pre záznam).
 */
function letaky_zisti_obchod(string $obchod, ?string &$poznamka = null): array
{
    $info = LETAKY_OBCHODY[$obchod];
    $info['stranka'] = letaky_stranka($obchod);
    [$kod, $telo, $chyba] = letaky_http_get($info['stranka']);
    if ($chyba !== '' || $kod !== 200 || letaky_je_overenie($kod, $telo)) {
        $poznamka = $chyba !== '' ? 'stránka sa nenačítala (' . $chyba . ')'
            : (letaky_je_overenie($kod, $telo) ? 'stránka chce overenie „nie som robot", neobchádzam ho' : 'stránka vrátila ' . $kod);
        return [];
    }
    $letaky = [];
    switch ($obchod) {
        case 'lidl':
            // Odkazy „…/l/sk/letak/online-letak-platny-od-30-11-2026/ar/0" (potraviny; spotrebný tovar vynecháme).
            preg_match_all('~/l/sk/letak/(online-letak-platny-od-(\d{2})-(\d{2})-(\d{4}))/ar/0~', $telo, $zhody, PREG_SET_ORDER);
            foreach ($zhody as $z) {
                $id = $z[1];
                if (isset($letaky[$id])) {
                    continue;
                }
                $od = sprintf('%s-%s-%s', $z[4], $z[3], $z[2]);
                $letak = ['kluc' => $id, 'nazov' => 'Leták od ' . (int) $z[2] . '. ' . (int) $z[3] . '.',
                    'adresa' => 'https://www.lidl.sk/l/sk/letak/' . $id . '/ar/0', 'pdf' => null,
                    'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
                // Údaje letáka (dátumy a PDF na stiahnutie), ktoré načítava aj prehliadač letákov Lidl.
                [$k, $j] = letaky_http_get('https://endpoints.leaflets.schwarz/v4/flyer?flyer_identifier=' . rawurlencode($id)
                    . '&region_id=0&region_code=0', 15, ['Accept: application/json']);
                $data = $k === 200 ? json_decode($j, true) : null;
                $f = is_array($data) ? ($data['flyer'] ?? null) : null;
                if (is_array($f)) {
                    $letak['pdf'] = is_string($f['pdfUrl'] ?? null) && str_starts_with($f['pdfUrl'], 'https://') ? $f['pdfUrl'] : null;
                    $letak['platne_od'] = letaky_datum($f['offerStartDate'] ?? null) ?? letaky_datum($f['startDate'] ?? null) ?? $letak['platne_od'];
                    $letak['platne_do'] = letaky_datum($f['offerEndDate'] ?? null) ?? letaky_datum($f['endDate'] ?? null) ?? $letak['platne_do'];
                    if (is_string($f['name'] ?? null) && trim($f['name']) !== '') {
                        $letak['nazov'] = mb_substr(trim($f['name']) . (is_string($f['title'] ?? null) ? ' — ' . trim($f['title']) : ''), 0, 150, 'UTF-8');
                    }
                }
                $letaky[$id] = $letak;
            }
            break;

        case 'tesco':
            // Odkazy „…/hypermarkety/tesco-letak-2026-11-25/1" — leták od stredy na týždeň.
            preg_match_all('~/akciove-ponuky/letaky-a-katalogy/hypermarkety/(tesco-letak-(\d{4}-\d{2}-\d{2}))/\d+~', $telo, $zhody, PREG_SET_ORDER);
            foreach ($zhody as $z) {
                $od = letaky_datum($z[2]);
                if ($od === null || isset($letaky[$z[1]])) {
                    continue;
                }
                $letaky[$z[1]] = ['kluc' => $z[1], 'nazov' => 'Leták hypermarkety od ' . format_sk_date($od),
                    'adresa' => 'https://www.tesco.sk' . $z[0], 'pdf' => null, 'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
            }
            // PDF (tlačidlo Download): odkaz je priamo v HTML stránky letáka (digitalcontent.api.tesco.com/…_HM-….pdf)
            foreach ($letaky as $kluc => $l) {
                if ($l['platne_do'] >= app_today()) {
                    [$k, $stranka] = letaky_http_get($l['adresa'], 20);
                    $letaky[$kluc]['pdf'] = $k === 200 ? letaky_tesco_pdf($stranka) : null;
                }
            }
            break;

        case 'billa':
            // Tlačidlo „Stiahnuť PDF" vedie na PDF letáka (view.publitas.com/…/BILLA_letak_W48_2026.pdf).
            preg_match_all('~https://view\.publitas\.com/[^"\'\s<>]+?\.pdf[^"\'\s<>]*~', html_entity_decode($telo, ENT_QUOTES), $zhody);
            foreach (array_unique($zhody[0]) as $pdf) {
                // „…_W48_2026.pdf" = 48. týždeň; platnosť (od štvrtka) potom spresní AI podľa letáka
                if (preg_match('/W(\d{1,2})_(\d{4})/', rawurldecode($pdf), $t)) {
                    $kluc = 'W' . $t[1] . '-' . $t[2];
                    $od = (new DateTime())->setISODate((int) $t[2], (int) $t[1], $info['den'])->format('Y-m-d');
                } else {
                    $kluc = substr(sha1((string) strtok($pdf, '?')), 0, 16);
                    $od = letaky_posledny_den($info['den']);
                }
                if (isset($letaky[$kluc])) {
                    continue;
                }
                $letaky[$kluc] = ['kluc' => $kluc, 'nazov' => 'Aktuálny leták', 'adresa' => $info['stranka'], 'pdf' => $pdf,
                    'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
            }
            break;

        case 'kaufland':
            // predajne.kaufland.sk: dlaždice <div class="m-flyer-tile" data-subcategory="KDZ" data-download-url="…pdf">
            // s odkazom na prehliadač leaflets.kaufland.com (aktuálny aj budúci týždenný leták).
            foreach (letaky_kaufland_dlazdice($telo) as $l) {
                $letaky[$l['kluc']] = $l;
            }
            if ($letaky) {
                break;
            }
            // AkčnéLetáky.sk (LETAKY_STRANKA_KAUFLAND): odkazy „/kaufland-letak-od-26-11-2026-bratislava-trnava-nitra_27284/" (regionálne verzie).
            foreach (letaky_kaufland_z_html($telo) as $l) {
                $letaky[$l['kluc']] = $l;
            }
            if ($letaky) {
                break;
            }
            // Oficiálna stránka (LETAKY_STRANKA_KAUFLAND): PDF letáka, ak ho ponúka; inak vyhľadávanie.
            if (preg_match_all('~https://[^"\'\s<>]+\.pdf~i', html_entity_decode($telo, ENT_QUOTES), $zhody)) {
                foreach (array_unique($zhody[0]) as $pdf) {
                    if (preg_match('/let[aá]k|leaflet|prospekt/i', rawurldecode($pdf))) {
                        $od = letaky_posledny_den($info['den']);
                        $letaky['pdf-' . substr(sha1($pdf), 0, 16)] = ['kluc' => 'pdf-' . substr(sha1($pdf), 0, 16), 'nazov' => 'Aktuálny leták',
                            'adresa' => $info['stranka'], 'pdf' => $pdf, 'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
                        break;
                    }
                }
            }
            break;
    }
    $poznamka = $letaky ? 'letákov: ' . count($letaky) : 'na stránke som leták nenašiel';
    return array_values($letaky);
}

/**
 * Týždenné letáky Kauflandu zo stránky predajne.kaufland.sk: dlaždica s data-subcategory="KDZ"
 * (akciový leták; brožúry a katalógy majú iné), PDF v data-download-url, prehliadač v odkaze.
 */
function letaky_kaufland_dlazdice(string $html): array
{
    preg_match_all('~<div class="m-flyer-tile\b[^"]*"([^>]*)>\s*<a\b[^>]*href="(https://leaflets\.kaufland\.com/[^"]+)"~', $html, $dlazdice, PREG_SET_ORDER);
    $letaky = [];
    foreach ($dlazdice as $d) {
        preg_match_all('/data-([a-z-]+)="([^"]*)"/', $d[1], $a);
        $atr = array_combine($a[1], array_map(static fn($v) => html_entity_decode($v, ENT_QUOTES), $a[2]));
        if (($atr['subcategory'] ?? '') !== 'KDZ') {
            continue;
        }
        $pdf = str_starts_with($atr['download-url'] ?? '', 'https://') ? $atr['download-url'] : null;
        // platnosť z názvu PDF „Kaufland-26-11-2026-02-12-2026-00.pdf", inak od začiatku ponuky na týždeň
        $od = letaky_datum($atr['offer-start-date'] ?? null);
        $do = null;
        if ($pdf && preg_match('/(\d{2})-(\d{2})-(\d{4})-(\d{2})-(\d{2})-(\d{4})-\d+\.pdf$/', $pdf, $m)) {
            $od = letaky_datum("$m[3]-$m[2]-$m[1]") ?? $od;
            $do = letaky_datum("$m[6]-$m[5]-$m[4]");
        }
        if ($od === null) {
            continue;
        }
        $kluc = (string) preg_replace('~^https://leaflets\.kaufland\.com/sk-SK/([^/]+)/.*$~', '$1', $d[2]);
        $letaky[$kluc] = ['kluc' => mb_substr($kluc, 0, 190), 'nazov' => 'Leták od ' . format_sk_date($od), 'adresa' => $d[2], 'pdf' => $pdf,
            'platne_od' => $od, 'platne_do' => $do ?? letaky_plus_dni($od, 6)];
    }
    return array_values($letaky);
}

/**
 * Letáky Kauflandu zo stránky kaufland.akcneletaky.sk — len verzia pre región LETAKY_KAUFLAND_REGION
 * (časť adresy, predvolene „bratislava"), bez katalógov a vianočných letákov.
 */
function letaky_kaufland_z_html(string $html, ?string $region = null): array
{
    $region = strtolower($region ?? (ai_env('LETAKY_KAUFLAND_REGION') ?: 'bratislava'));
    preg_match_all('~(?:https://kaufland\.akcneletaky\.sk)?/(kaufland-letak-od-(\d{2})-(\d{2})-(\d{4})-([a-z0-9-]+)_(\d+))/~', $html, $zhody, PREG_SET_ORDER);
    $letaky = [];
    foreach ($zhody as $z) {
        if (!str_contains($z[5], $region) || isset($letaky[$z[1]]) || !checkdate((int) $z[3], (int) $z[2], (int) $z[4])) {
            continue;
        }
        $od = sprintf('%s-%s-%s', $z[4], $z[3], $z[2]);
        $mesta = implode(', ', array_map(static fn($m) => mb_convert_case($m, MB_CASE_TITLE, 'UTF-8'), explode('-', $z[5])));
        $letaky[$z[1]] = ['kluc' => $z[1], 'nazov' => 'Leták od ' . (int) $z[2] . '. ' . (int) $z[3] . '. (' . $mesta . ')',
            'adresa' => 'https://kaufland.akcneletaky.sk/' . $z[1] . '/', 'pdf' => null, 'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
    }
    return array_values($letaky);
}

/**
 * Stránka letáka na AkčnéLetáky.sk ({obchod}.akcneletaky.sk) s produktmi a cenami ako text, ktorá patrí
 * k letáku obchodu: akciový leták (nie brožúra, katalóg, bonus), začiatok platnosti najbližšie k $platneOd
 * (najviac 3 dni rozdiel). Tesco: hypermarkety (bez „supermarkety"), Kaufland: región LETAKY_KAUFLAND_REGION.
 * Ich robots.txt tieto stránky nezakazuje. Návrat: adresa alebo null.
 */
function letaky_akcneletaky_adresa(string $obchod, ?string $platneOd): ?string
{
    static $zoznamy = [];
    if ($platneOd === null) {
        return null;
    }
    if (!isset($zoznamy[$obchod])) {
        [$kod, $html] = letaky_http_get('https://' . $obchod . '.akcneletaky.sk/', 20);
        $zoznamy[$obchod] = $kod === 200 && !letaky_je_overenie($kod, $html) ? $html : '';
    }
    return letaky_akcneletaky_vyber($obchod, $zoznamy[$obchod], $platneOd, strtolower(ai_env('LETAKY_KAUFLAND_REGION') ?: 'bratislava'));
}

/** Z HTML zoznamu letákov na AkčnéLetáky.sk vyberie leták k dátumu (pozri letaky_akcneletaky_adresa). */
function letaky_akcneletaky_vyber(string $obchod, string $html, string $platneOd, string $region = 'bratislava'): ?string
{
    preg_match_all('~(?:https://' . $obchod . '\.akcneletaky\.sk)?/(' . $obchod . '-letak-od-(\d{2})-(\d{2})-(\d{4})(-[a-z0-9-]+)?_(\d+))/~',
        $html, $zhody, PREG_SET_ORDER);
    $najlepsia = null;
    $najmensi = PHP_INT_MAX;
    foreach ($zhody as $z) {
        $pripona = $z[5] ?? '';
        if (($obchod === 'tesco' && str_contains($pripona, 'supermarket')) || ($obchod === 'kaufland' && !str_contains($pripona, $region))) {
            continue;
        }
        $od = letaky_datum("$z[4]-$z[3]-$z[2]");
        if ($od === null) {
            continue;
        }
        $rozdiel = abs((int) round((strtotime($od) - strtotime($platneOd)) / 86400));
        if ($rozdiel <= 3 && $rozdiel < $najmensi) {
            $najmensi = $rozdiel;
            $najlepsia = 'https://' . $obchod . '.akcneletaky.sk/' . $z[1] . '/';
        }
    }
    return $najlepsia;
}

/** Text stránky s letákom (produkty a ceny) bez HTML — pre AI. */
function letaky_text_stranky(string $html): string
{
    $html = preg_replace('~<(script|style|noscript|svg)\b[^>]*>.*?</\1>~si', ' ', $html) ?? $html;
    $html = preg_replace('~<(br|/p|/div|/li|/tr|/h\d)\b[^>]*>~i', "\n", $html) ?? $html;
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace(['/[ \t\x{00A0}]+/u', '/\s*\n\s*/u'], [' ', "\n"], $text) ?? $text;
    return mb_substr(trim($text), 0, 60000, 'UTF-8');
}

/** Leták, ktorého akcie sú ako text na stránke (AkčnéLetáky.sk) — AI prečíta text, nie PDF. */
function letaky_je_textova_stranka(string $adresa): bool
{
    return (bool) preg_match('~^https://[a-z0-9-]+\.akcneletaky\.sk/[^/]+_\d+/$~', $adresa);
}

/** PDF letáka Tesco zo stránky letáka (odkaz môže byť v JSON aj so „\/"), prednostne hypermarkety (_HM). */
function letaky_tesco_pdf(string $html): ?string
{
    preg_match_all('~https://digitalcontent\.api\.tesco\.com/[^"\'\s<>]+?\.pdf~', str_replace('\\/', '/', $html), $zhody);
    $pdf = array_values(array_unique($zhody[0]));
    foreach ($pdf as $adresa) {
        if (preg_match('/_HM\b|_HM-/', $adresa)) {
            return $adresa;
        }
    }
    return $pdf[0] ?? null;
}

/** Týždenný leták bez údajov z webu (stránka nepustila) — dlaždica otvorí stránku obchodu, akcie cez vyhľadávanie. */
function letaky_tyzdenny(string $obchod): array
{
    $od = letaky_posledny_den(LETAKY_OBCHODY[$obchod]['den']);
    return ['kluc' => 'tyzden-' . $od, 'nazov' => 'Aktuálny leták', 'adresa' => letaky_stranka($obchod),
        'pdf' => null, 'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)];
}

/** Upozornenie „vyšiel nový leták": [nadpis, text] (zvlášť kvôli testom). */
function letaky_novy_text(string $obchod, array $nove): array
{
    usort($nove, static fn($a, $b) => strcmp((string) $a['platne_od'], (string) $b['platne_od']));
    $dni = ['ne', 'po', 'ut', 'st', 'št', 'pi', 'so'];
    $den = static fn(?string $d): string => $d ? $dni[(int) date('w', strtotime($d))] . ' ' . date('j. n.', strtotime($d)) : '';
    $casti = array_map(static fn($l) => 'od ' . $den($l['platne_od']) . ($l['platne_do'] ? ' do ' . $den($l['platne_do']) : ''), $nove);
    return [
        'nadpis' => 'Nový leták ' . LETAKY_OBCHODY[$obchod]['nazov'] . ' 🗞️',
        'text' => (count($nove) > 1 ? 'Nové letáky: ' : 'Leták ') . implode(', ', $casti) . ' — ťukni a pozri si ho v appke.',
    ];
}

/** Uloží leták (nový), pri známom zmení len odkaz na PDF a platnosť. Návrat: id. */
function letaky_uloz(PDO $pdo, string $obchod, array $l, ?int $pridal = null): int
{
    $pdo->prepare('INSERT INTO letaky (obchod, kluc, nazov, adresa, pdf, platne_od, platne_do, pridal) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE pdf = COALESCE(VALUES(pdf), pdf), adresa = VALUES(adresa)')
        ->execute([$obchod, mb_substr($l['kluc'], 0, 190, 'UTF-8'), mb_substr($l['nazov'], 0, 150, 'UTF-8'), mb_substr($l['adresa'], 0, 500, 'UTF-8'),
            $l['pdf'] !== null ? mb_substr($l['pdf'], 0, 500, 'UTF-8') : null, $l['platne_od'], $l['platne_do'], $pridal]);
    $id = $pdo->prepare('SELECT id FROM letaky WHERE obchod = ? AND kluc = ?');
    $id->execute([$obchod, mb_substr($l['kluc'], 0, 190, 'UTF-8')]);
    return (int) $id->fetchColumn();
}

/**
 * Zistí aktuálne letáky všetkých obchodov a uloží nové. Keď stránka obchodu
 * nepustí, pridá týždenný leták s odkazom na stránku obchodu. Návrat: [obchod => poznámka].
 */
function letaky_zisti_nove(PDO $pdo): array
{
    $vysledok = [];
    $existuje = $pdo->prepare('SELECT COUNT(*) FROM letaky WHERE obchod = ? AND kluc = ?');
    $maLetaky = $pdo->prepare('SELECT COUNT(*) FROM letaky WHERE obchod = ?');
    foreach (array_keys(LETAKY_OBCHODY) as $obchod) {
        $poznamka = '';
        $maLetaky->execute([$obchod]);
        $prvaKontrola = (int) $maLetaky->fetchColumn() === 0; // pri prvej kontrole obchodu sa neupozorňuje (všetko by bolo „nové")
        $nove = [];
        try {
            $najdene = letaky_zisti_obchod($obchod, $poznamka);
        } catch (Throwable $e) {
            $najdene = [];
            $poznamka = 'chyba pri čítaní stránky: ' . $e->getMessage();
        }
        $dnes = app_today();
        $aktualny = array_filter($najdene, static fn($l) => $l['platne_do'] === null || $l['platne_do'] >= $dnes);
        if (!$aktualny) {
            $najdene[] = letaky_tyzdenny($obchod); // aspoň odkaz na stránku obchodu a akcie cez vyhľadávanie
        }
        foreach ($najdene as $l) {
            if ($l['platne_do'] === null || $l['platne_do'] >= $dnes) {
                $existuje->execute([$obchod, mb_substr($l['kluc'], 0, 190, 'UTF-8')]);
                if ($aktualny && (int) $existuje->fetchColumn() === 0) {
                    $nove[] = $l; // leták z webu obchodu, ktorý appka ešte nepoznala
                }
                letaky_uloz($pdo, $obchod, $l);
            }
        }
        if ($nove && !$prvaKontrola) {
            $u = letaky_novy_text($obchod, $nove);
            send_push_notification($pdo, null, $u['nadpis'], $u['text'], './#letaky', null, 'letak-' . $obchod, 'normal');
            $poznamka .= ', upozornenie: ' . $u['text'];
        }
        if ($aktualny) {
            // Web obchodu leták ukázal — staré náhradné záznamy (týždenný bez údajov, iný zdroj) preč,
            // aby sa akcie toho istého týždňa nezdvojili. Letáky nahraté adminom ostanú.
            $kluce = array_column($najdene, 'kluc');
            $pdo->prepare('DELETE FROM letaky WHERE obchod = ? AND pridal IS NULL AND kluc NOT IN ('
                . implode(',', array_fill(0, count($kluce), '?')) . ')')->execute(array_merge([$obchod], $kluce));
        }
        $vysledok[$obchod] = $poznamka;
        debug_log('LETÁKY ' . $obchod . ': ' . $poznamka);
    }
    // Staré letáky (aj s akciami) po mesiaci preč.
    $pdo->prepare('DELETE FROM letaky WHERE platne_do < ?')->execute([letaky_plus_dni(app_today(), -30)]);
    $pdo->prepare('DELETE FROM letaky_upozornenia WHERE odoslane_at < NOW() - INTERVAL 60 DAY')->execute();
    return $vysledok;
}

/* ----------------------------------------------------------------------
   Čítanie akcií cez AI (Gemini)
   ---------------------------------------------------------------------- */

function letaky_schema(): array
{
    $text = ['type' => 'string'];
    return [
        'type' => 'object',
        'properties' => [
            'platne_od' => $text,
            'platne_do' => $text,
            'akcie' => [
                'type' => 'array',
                'items' => [
                    'type' => 'object',
                    'properties' => [
                        'produkt' => $text, 'surovina' => $text, 'cena' => ['type' => 'number'], 'povodna_cena' => ['type' => 'number'],
                        'mnozstvo' => $text, 'podmienka' => $text, 'platne_od' => $text, 'platne_do' => $text,
                    ],
                    'required' => ['produkt', 'surovina', 'cena'],
                ],
            ],
        ],
        'required' => ['akcie'],
    ];
}

function letaky_pokyny(PDO $pdo, string $obchod): string
{
    $nazvy = array_map(static fn($s) => $s['nazov'], get_all_suroviny($pdo));
    return 'AKCIOVÝ LETÁK: Si pomocník rodinnej appky na recepty na Slovensku. Dostaneš akciový leták obchodu ' . LETAKY_OBCHODY[$obchod]['nazov'] . '. '
        . 'Vypíš všetky potraviny a suroviny na varenie a pečenie, ktoré sú v letáku v akcii: mäso, ryby, údeniny, mliečne výrobky, syry, vajcia, '
        . 'zelenina, ovocie, pečivo, múka, cukor, oleje, maslo, cestoviny, ryža, strukoviny, konzervy, koreniny, omáčky, sladkosti na pečenie, '
        . 'a aj všetok alkohol: pivo (aj nealko), víno, šumivé víno, liehoviny a likéry. Alkohol pomenuj najprv druhom, potom značkou '
        . '(„Pivo Zlatý Bažant 12 %", „Víno Frankovka modrá", „Rum Božkov", „Likér vaječný Kalnas"). '
        . 'Drogériu, kozmetiku, čistiace prostriedky, oblečenie, hračky, náradie, elektroniku, krmivo pre zvieratá a sladené nápoje vynechaj. '
        . 'Ku každej položke: produkt = názov ako v letáku, krátko aj so značkou („Kuracie prsné rezne Vodňanské"); cena = akciová cena v eurách ako číslo; '
        . 'povodna_cena = pôvodná cena, ak je uvedená, inak 0; mnozstvo = balenie („500 g", „1 kg", „1 ks"); podmienka = keď cena platí len s kartou '
        . 'alebo aplikáciou, či pri kúpe viac kusov („s Lidl Plus", „s Clubcard", „s Kaufland Card", „pri kúpe 2 ks"), inak prázdne; '
        . 'platne_od a platne_do pri položke len vtedy, keď platí inak než celý leták (RRRR-MM-DD), inak prázdne. '
        . 'surovina = názov zo ZOZNAMU SUROVÍN appky, ktorej produkt zodpovedá, presne ako je v zozname (napr. „Kuracie prsné rezne" → „Kuracie prsia", '
        . '„Rama" → „Margarín", „Mlieko polotučné 1,5 %" → „Mlieko"); keď žiadna nesedí, prázdne. Nič si nevymýšľaj, ber len to, čo v letáku naozaj je. '
        . 'Do platne_od a platne_do na najvyššej úrovni daj platnosť celého letáka (RRRR-MM-DD), keď ju vieš. Vráť len JSON. '
        . "\n\nZOZNAM SUROVÍN APPKY: " . implode('; ', $nazvy);
}

/** Volanie Gemini s ľubovoľnými časťami správy. Návrat: ['ok' => true, 'text' => …] alebo chyba. */
function letaky_gemini(string $pokyny, array $casti, bool $vyhladavanie): array
{
    $modely = ai_env('LETAKY_MODEL_GEMINI');
    $modely = $modely !== '' ? (preg_split('/[\s,;]+/', $modely, -1, PREG_SPLIT_NO_EMPTY) ?: []) : ai_modely('gemini');
    $chyby = [];
    $denny = false;
    foreach ($modely as $model) {
        // 2 = schéma + krátke premýšľanie, 1 = len schéma (JSON), 0 = nič navyše — keď model niečo z toho odmietne (400)
        foreach ([2, 1, 0] as $uroven) {
            $config = ['maxOutputTokens' => 65536];
            if ($uroven === 2) {
                $config['thinkingConfig'] = ['thinkingLevel' => 'low'];
            }
            $telo = [
                'systemInstruction' => ['parts' => [['text' => $pokyny]]],
                'contents' => [['role' => 'user', 'parts' => $casti]],
            ];
            if ($vyhladavanie) {
                $telo['tools'] = [['google_search' => new stdClass()]]; // s vyhľadávaním nejde JSON schéma, JSON sa vyberie z textu
            } elseif ($uroven >= 1) {
                $config['responseMimeType'] = 'application/json';
                if ($uroven === 2) {
                    $config['responseJsonSchema'] = letaky_schema();
                }
            }
            $telo['generationConfig'] = $config;
            [$kod, $odpoved, $chybaCurl] = ai_http_post(ai_adresa('gemini') . '/models/' . rawurlencode($model) . ':generateContent',
                ['x-goog-api-key: ' . ai_env('GEMINI_API_KEY')], $telo, LETAKY_AI_TIMEOUT);
            if ($kod === 400 && $uroven > 0) {
                continue; // skúsi sa s menej nastaveniami
            }
            break;
        }
        if ($kod === 200) {
            $data = json_decode($odpoved, true);
            $text = ai_text_odpovede('gemini', $data);
            if ($text !== null && trim($text) !== '') {
                return ['ok' => true, 'text' => $text, 'model' => $model, 'koniec' => (string) ($data['candidates'][0]['finishReason'] ?? '')];
            }
            $chyby[] = $model . ': prázdna odpoveď (' . ($data['candidates'][0]['finishReason'] ?? $data['promptFeedback']['blockReason'] ?? '?') . ')';
            continue;
        }
        $chyby[] = $model . ': ' . ai_popis_chyby($kod, $odpoved, $chybaCurl);
        if ($kod === 429 && str_contains($odpoved, 'PerDay')) {
            $denny = true; // denný limit (nie len za minútu)
        }
        if ($kod === 401 || $kod === 403) {
            break;
        }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby), 'denny_limit' => $denny];
}

/** Najväčší leták (PDF alebo fotka), ktorý sa pošle Claudovi priamo (požiadavka má limit 32 MB, base64 je o tretinu väčšie). */
const LETAKY_CLAUDE_MAX = 22 * 1024 * 1024;

/**
 * Leták cez Claude (3.10.3) — keď Gemini zlyhá alebo má minutý limit. $uloha: ['text' => úloha, 'subor' => cesta k PDF/fotke
 * alebo null, 'mime', 'vyhladavanie' => bool]. Pri vyhľadávaní Claude použije web search. Návrat ako letaky_gemini.
 */
function letaky_claude(string $pokyny, array $uloha): array
{
    $obsah = [];
    if (!empty($uloha['subor'])) {
        $velkost = (int) @filesize($uloha['subor']);
        if ($velkost <= 0 || $velkost > LETAKY_CLAUDE_MAX) {
            return ['ok' => false, 'chyba' => 'leták má ' . round($velkost / 1048576) . ' MB, Claude prijme najviac ' . (LETAKY_CLAUDE_MAX / 1048576) . ' MB'];
        }
        $mime = (string) ($uloha['mime'] ?? 'application/pdf');
        $data = base64_encode((string) file_get_contents($uloha['subor']));
        $obsah[] = $mime === 'application/pdf'
            ? ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => $data]]
            : ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $mime, 'data' => $data]];
    }
    $obsah[] = ['type' => 'text', 'text' => (string) $uloha['text'] . "\nVráť len JSON objekt bez ďalšieho textu."];
    $chyby = [];
    foreach (ai_modely('claude') as $model) {
        $telo = ['model' => $model, 'max_tokens' => 16000, 'system' => $pokyny, 'messages' => [['role' => 'user', 'content' => $obsah]]];
        if (!empty($uloha['vyhladavanie'])) {
            $telo['tools'] = [['type' => 'web_search_20250305', 'name' => 'web_search', 'max_uses' => 5]];
        }
        $spravy = $telo['messages'];
        for ($kolo = 0; $kolo < 3; $kolo++) { // pause_turn pri dlhšom hľadaní
            [$kod, $odpoved, $chybaCurl] = ai_http_post(ai_adresa('claude') . '/messages',
                ['x-api-key: ' . ai_env('ANTHROPIC_API_KEY'), 'anthropic-version: 2023-06-01'], ['messages' => $spravy] + $telo, LETAKY_AI_TIMEOUT);
            if ($kod !== 200) {
                $chyby[] = $model . ': ' . ai_popis_chyby($kod, $odpoved, $chybaCurl);
                break;
            }
            $data = json_decode($odpoved, true);
            if (($data['stop_reason'] ?? '') === 'pause_turn') {
                $spravy = array_merge($telo['messages'], [['role' => 'assistant', 'content' => $data['content'] ?? []]]);
                continue;
            }
            $text = ai_text_odpovede('claude', $data);
            if ($text !== null && trim($text) !== '') {
                return ['ok' => true, 'text' => $text, 'model' => $model, 'koniec' => (string) ($data['stop_reason'] ?? '')];
            }
            $chyby[] = $model . ': prázdna odpoveď (' . ($data['stop_reason'] ?? '?') . ')';
            break;
        }
        if ($chyby && preg_match('/\((401|403)\)/', (string) end($chyby))) {
            break;
        }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby) ?: 'bez odpovede'];
}

/**
 * Useknutý JSON (leták s veľa akciami presiahne limit výstupu modelu): ponechá celé položky
 * zoznamu „akcie" po poslednú úplnú a zoznam uzavrie. Návrat: dáta alebo null.
 */
function letaky_json_ciastocny(string $text): ?array
{
    $zaciatok = strpos($text, '{');
    $akcie = strpos($text, '"akcie"');
    if ($zaciatok === false || $akcie === false) {
        return null;
    }
    $koniec = strrpos($text, '}');
    while ($koniec !== false && $koniec > $akcie) {
        $data = json_decode(substr($text, $zaciatok, $koniec - $zaciatok + 1) . ']}', true);
        if (is_array($data) && is_array($data['akcie'] ?? null)) {
            return $data;
        }
        $koniec = strrpos(substr($text, 0, $koniec), '}');
    }
    return null;
}

/** Stiahne PDF letáka do dočasného súboru. Návrat: cesta alebo null. */
function letaky_stiahni(string $url): ?string
{
    $subor = tempnam(sys_get_temp_dir(), 'letak-');
    $f = fopen($subor, 'wb');
    $ch = curl_init($url);
    $velkost = 0;
    curl_setopt_array($ch, [
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 180,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (compatible; EvidenciaReceptov/3.6; rodinna appka na recepty)',
        CURLOPT_WRITEFUNCTION  => static function ($ch, string $data) use ($f, &$velkost): int {
            $velkost += strlen($data);
            return $velkost > LETAKY_STIAHNUT_MAX ? 0 : (int) fwrite($f, $data);
        },
    ]);
    curl_exec($ch);
    $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    fclose($f);
    if ($kod !== 200 || $velkost === 0 || $velkost > LETAKY_STIAHNUT_MAX) {
        @unlink($subor);
        return null;
    }
    return $subor;
}

/**
 * Súbor (PDF, fotka) ako časť správy pre Gemini: malý priamo, veľký cez File API.
 * Návrat: časť správy alebo ['chyba' => …].
 */
function letaky_cast_suboru(string $subor, string $mime): array
{
    $velkost = (int) filesize($subor);
    if ($velkost <= LETAKY_INLINE_MAX) {
        return ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode((string) file_get_contents($subor))]];
    }
    // File API: 1. požiadavka dá adresu na nahratie, 2. nahratie, 3. čakanie, kým Gemini súbor spracuje.
    $kluc = ai_env('GEMINI_API_KEY');
    $zaklad = preg_replace('~/v1beta$~', '', ai_adresa('gemini'));
    $adresaNahratia = '';
    $ch = curl_init($zaklad . '/upload/v1beta/files');
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
        CURLOPT_POSTFIELDS => json_encode(['file' => ['display_name' => 'letak']]),
        CURLOPT_HTTPHEADER => ['x-goog-api-key: ' . $kluc, 'Content-Type: application/json', 'X-Goog-Upload-Protocol: resumable',
            'X-Goog-Upload-Command: start', 'X-Goog-Upload-Header-Content-Length: ' . $velkost, 'X-Goog-Upload-Header-Content-Type: ' . $mime],
        CURLOPT_HEADERFUNCTION => static function ($ch, string $riadok) use (&$adresaNahratia): int {
            if (stripos($riadok, 'x-goog-upload-url:') === 0) {
                $adresaNahratia = trim(substr($riadok, 18));
            }
            return strlen($riadok);
        },
    ]);
    curl_exec($ch);
    curl_close($ch);
    if ($adresaNahratia === '') {
        return ['chyba' => 'Gemini nepustil nahratie veľkého letáka.'];
    }
    $ch = curl_init($adresaNahratia);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 300,
        CURLOPT_POSTFIELDS => (string) file_get_contents($subor),
        CURLOPT_HTTPHEADER => ['Content-Length: ' . $velkost, 'X-Goog-Upload-Offset: 0', 'X-Goog-Upload-Command: upload, finalize'],
    ]);
    $odpoved = json_decode((string) curl_exec($ch), true);
    curl_close($ch);
    $nazov = (string) ($odpoved['file']['name'] ?? '');
    $uri = (string) ($odpoved['file']['uri'] ?? '');
    if ($uri === '') {
        return ['chyba' => 'Veľký leták sa do Gemini nenahral.'];
    }
    for ($i = 0; $i < 30 && ($odpoved['file']['state'] ?? 'ACTIVE') === 'PROCESSING'; $i++) {
        sleep(4);
        $ch = curl_init($zaklad . '/v1beta/' . $nazov);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_HTTPHEADER => ['x-goog-api-key: ' . $kluc]]);
        $stav = json_decode((string) curl_exec($ch), true);
        curl_close($ch);
        $odpoved = ['file' => is_array($stav) ? $stav : ['state' => 'ACTIVE']];
    }
    return ['file_data' => ['mime_type' => $mime, 'file_uri' => $uri]];
}

/**
 * Prečíta akcie jedného letáka a uloží ich (staré akcie letáka nahradí).
 * $subor = nahraté PDF alebo fotka (admin), inak PDF z webu obchodu alebo vyhľadávanie.
 * Návrat: ['success' => bool, 'pocet' => int, 'error' => …].
 */
function letaky_precitaj(PDO $pdo, int $letakId, ?string $subor = null, ?string $mime = null): array
{
    $letak = $pdo->prepare('SELECT * FROM letaky WHERE id = ?');
    $letak->execute([$letakId]);
    $l = $letak->fetch(PDO::FETCH_ASSOC);
    if (!$l) {
        return ['success' => false, 'error' => 'Leták neexistuje.'];
    }
    if (!letaky_ai_dostupne()) {
        return ['success' => false, 'error' => 'Na čítanie akcií treba v nastaveniach kľúč Gemini (GEMINI_API_KEY) alebo Claude (ANTHROPIC_API_KEY).'];
    }
    @set_time_limit(LETAKY_AI_TIMEOUT * 4 + 120);
    $pdo->prepare('UPDATE letaky SET pokusy = pokusy + 1 WHERE id = ?')->execute([$letakId]);
    $obchod = $l['obchod'];
    $pokyny = letaky_pokyny($pdo, $obchod);
    $docasny = null;
    $vyhladavanie = false;
    try {
        // Poradie zdrojov: nahratý leták → text stránky letáka na AkčnéLetáky.sk (krátky, šetrí limit Gemini)
        // → PDF obchodu do 45 MB → vyhľadávanie Google (v bezplatnom pláne často bez limitu).
        $textStranky = null;
        $poznamky = [];
        $zdroj = '';
        if ($subor !== null) {
            $zdroj = 'nahrane';
        }
        if ($zdroj === '') {
            $textova = letaky_je_textova_stranka($l['adresa']) ? $l['adresa'] : letaky_akcneletaky_adresa($obchod, $l['platne_od']);
            if ($textova !== null) {
                [$kod, $html, $chyba] = letaky_http_get($textova, 30);
                $text = $kod === 200 && !letaky_je_overenie($kod, $html) ? letaky_text_stranky($html) : '';
                if (substr_count($text, '€') >= 10) {
                    $zdroj = 'stranka';
                    $textStranky = $text;
                } else {
                    $poznamky[] = 'text letáka z AkčnéLetáky.sk sa nenačítal (' . ($chyba ?: $kod) . ')';
                }
            } else {
                $poznamky[] = 'na AkčnéLetáky.sk som leták s rovnakým dátumom nenašiel';
            }
        }
        if ($zdroj === '' && $l['pdf']) {
            $docasny = letaky_stiahni($l['pdf']);
            if ($docasny !== null) {
                $zdroj = 'pdf';
                $subor = $docasny;
                $mime = 'application/pdf';
            } else {
                $poznamky[] = 'PDF letáka sa nestiahlo alebo je väčšie ako 45 MB';
            }
        }
        if ($zdroj === '') {
            $zdroj = 'vyhladavanie';
            $vyhladavanie = true;
        }
        if ($textStranky !== null) {
            $ulohaText = "Toto je text stránky s letákom (produkty a ceny). Vypíš z neho potraviny a alkohol v akcii podľa pokynov a vráť JSON.\n\n" . $textStranky;
        } elseif ($vyhladavanie) {
            $ulohaText = 'Vyhľadaj na internete aktuálny akciový leták ' . LETAKY_OBCHODY[$obchod]['nazov'] . ' Slovensko'
                . ($l['platne_od'] ? ' platný od ' . format_sk_date($l['platne_od']) . ($l['platne_do'] ? ' do ' . format_sk_date($l['platne_do']) : '') : '')
                . ' a vypíš potraviny a alkohol v akcii podľa pokynov. Odpovedz len JSON objektom {"platne_od": "", "platne_do": "", "akcie": [{"produkt": "", '
                . '"surovina": "", "cena": 0, "povodna_cena": 0, "mnozstvo": "", "podmienka": "", "platne_od": "", "platne_do": ""}]}.';
        } else {
            $ulohaText = 'Vypíš potraviny a alkohol v akcii z tohto letáka podľa pokynov a vráť JSON.';
        }
        // 3.10.3: najprv Gemini (zadarmo), keď zlyhá alebo má minutý limit, Claude
        $chyby = [];
        $odpoved = ['ok' => false];
        $sluzba = '';
        if (letaky_gemini_dostupny()) {
            $casti = [['text' => $ulohaText]];
            if ($textStranky === null && !$vyhladavanie) {
                $cast = letaky_cast_suboru($subor, $mime ?? 'application/pdf');
                $casti = isset($cast['chyba']) ? null : [$cast, ['text' => $ulohaText]];
                if ($casti === null) {
                    $chyby[] = 'Gemini: ' . $cast['chyba'];
                }
            }
            if ($casti !== null) {
                $odpoved = letaky_gemini($pokyny, $casti, $vyhladavanie);
                $sluzba = 'Gemini';
                if (!$odpoved['ok'] && str_contains($odpoved['chyba'], '(429)')) {
                    // Minutý bezplatný limit Gemini: denný → dnes sa Gemini už neskúša, za minútu → o 15 minút
                    letaky_limit_minuty(true, !empty($odpoved['denny_limit']));
                }
                if (!$odpoved['ok']) {
                    $chyby[] = 'Gemini: ' . $odpoved['chyba'];
                }
            }
        }
        if (!$odpoved['ok'] && letaky_claude_dostupny()) {
            $odpoved = letaky_claude($pokyny, ['text' => $ulohaText, 'subor' => $textStranky === null && !$vyhladavanie ? $subor : null,
                'mime' => $mime ?? 'application/pdf', 'vyhladavanie' => $vyhladavanie]);
            $sluzba = 'Claude';
            if (!$odpoved['ok']) {
                $chyby[] = 'Claude: ' . $odpoved['chyba'];
            }
        }
        if (!$odpoved['ok']) {
            if ($chyby && !array_filter($chyby, static fn($c) => !str_contains($c, '(429)'))) {
                // Len minuté limity: nepočíta sa ako pokus
                $pdo->prepare('UPDATE letaky SET pokusy = GREATEST(pokusy - 1, 0) WHERE id = ?')->execute([$letakId]);
                throw new RuntimeException('AI má teraz minutý limit (' . implode('; ', array_map(static fn($c) => strtok($c, ':'), $chyby))
                    . ') — ťukni Skúsiť znova neskôr.');
            }
            throw new RuntimeException(($chyby ? implode('; ', $chyby) : 'Gemini má minutý limit a Claude nemá kľúč — ťukni Skúsiť znova neskôr')
                . ($poznamky ? ' — ' . implode('; ', $poznamky) : ''));
        }
        $data = ai_json_z_textu($odpoved['text']) ?? letaky_json_ciastocny($odpoved['text']);
        if (!is_array($data) || !is_array($data['akcie'] ?? null)) {
            throw new RuntimeException($sluzba . ' nevrátil zoznam akcií (' . ($odpoved['koniec'] ?: 'neplatný JSON') . ').');
        }
        debug_log('LETÁKY: akcie ' . $obchod . ' (#' . $letakId . ') prečítal ' . $sluzba . ($chyby ? ' (predtým ' . implode('; ', $chyby) . ')' : ''));
        $pocet = letaky_uloz_akcie($pdo, $l, $data, $zdroj);
        return ['success' => true, 'pocet' => $pocet];
    } catch (Throwable $e) {
        $sprava = mb_substr($e->getMessage(), 0, 250, 'UTF-8');
        $pdo->prepare("UPDATE letaky SET stav = 'chyba', chyba = ? WHERE id = ?")->execute([$sprava, $letakId]);
        debug_log('LETÁKY: akcie ' . $obchod . ' (#' . $letakId . ') sa neprečítali: ' . $sprava);
        return ['success' => false, 'error' => $sprava];
    } finally {
        if ($docasny !== null) {
            @unlink($docasny);
        }
    }
}

/** Uloží akcie z odpovede AI (napárované na suroviny appky). Návrat: počet uložených. */
function letaky_uloz_akcie(PDO $pdo, array $l, array $data, string $zdroj): int
{
    $katalog = [];
    foreach (get_all_suroviny($pdo) as $s) {
        $katalog[surovina_key($s['nazov'])] = (int) $s['id'];
    }
    $text = static fn($h, int $max): string => is_scalar($h) ? mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $h) ?? ''), 0, $max, 'UTF-8') : '';
    $cena = static function ($h): ?float {
        $h = is_string($h) ? str_replace([',', '€', ' '], ['.', '', ''], $h) : $h;
        return is_numeric($h) && (float) $h > 0 && (float) $h < 10000 ? round((float) $h, 2) : null;
    };
    // Platnosť celého letáka od AI je presnejšia (Billa, Kaufland majú dátumy v letáku).
    $od = letaky_datum($data['platne_od'] ?? null) ?? $l['platne_od'];
    $do = letaky_datum($data['platne_do'] ?? null) ?? $l['platne_do'];
    if ($od !== null && $do !== null && $do < $od) {
        [$od, $do] = [$l['platne_od'], $l['platne_do']];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM letaky_akcie WHERE letak_id = ?')->execute([(int) $l['id']]);
        $vloz = $pdo->prepare('INSERT INTO letaky_akcie (letak_id, obchod, produkt, surovina_id, cena, povodna_cena, mnozstvo, podmienka, platne_od, platne_do)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $pocet = 0;
        foreach (array_slice($data['akcie'], 0, 1500) as $a) {
            if (!is_array($a) || ($produkt = $text($a['produkt'] ?? '', 200)) === '') {
                continue;
            }
            $kluc = surovina_key($text($a['surovina'] ?? '', 100));
            $povodna = $cena($a['povodna_cena'] ?? null);
            $akciova = $cena($a['cena'] ?? null);
            $vloz->execute([
                (int) $l['id'], $l['obchod'], $produkt, $kluc !== '' ? ($katalog[$kluc] ?? null) : null,
                $akciova, $povodna !== null && $akciova !== null && $povodna > $akciova ? $povodna : null,
                $text($a['mnozstvo'] ?? '', 50) ?: null, $text($a['podmienka'] ?? '', 100) ?: null,
                letaky_datum($a['platne_od'] ?? null), letaky_datum($a['platne_do'] ?? null),
            ]);
            $pocet++;
        }
        $pdo->prepare("UPDATE letaky SET stav = 'precitany', chyba = NULL, zdroj_akcii = ?, precitane_at = NOW(), platne_od = ?, platne_do = ? WHERE id = ?")
            ->execute([$zdroj, $od, $do, (int) $l['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    debug_log('LETÁKY: ' . $l['obchod'] . ' (#' . $l['id'] . ', ' . $zdroj . '): akcií ' . $pocet);
    return $pocet;
}

/**
 * Bezplatný limit Gemini je minutý (429)? Denný limit sa zapamätá do konca dňa, limit za minútu
 * (veľký leták spotrebuje veľa naraz) len na 15 minút — potom sa skúsi znova.
 */
function letaky_limit_minuty(bool $zapisat = false, bool $denny = true): bool
{
    $den = letaky_cache_priecinok() . '/limit-gemini-' . app_today();
    $minuta = letaky_cache_priecinok() . '/limit-gemini-minuta';
    if ($zapisat) {
        @file_put_contents($denny ? $den : $minuta, '1');
    }
    return is_file($den) || (is_file($minuta) && filemtime($minuta) > time() - 15 * 60);
}

/**
 * Po zmene pokynov (LETAKY_POKYNY_VERZIA, napr. 3.14 — aj alkohol) raz označí aktuálne prečítané letáky
 * z webu obchodov na nové prečítanie. Staré akcie ostanú, kým sa leták neprečíta znova (prepíšu sa až po úspechu).
 */
function letaky_pokyny_zmenene(PDO $pdo): void
{
    $znacka = letaky_cache_priecinok() . '/pokyny-' . LETAKY_POKYNY_VERZIA;
    if (is_file($znacka)) {
        return;
    }
    @touch($znacka);
    $stmt = $pdo->prepare("UPDATE letaky SET stav = 'novy', chyba = NULL, pokusy = 0
        WHERE stav = 'precitany' AND pridal IS NULL AND (platne_do IS NULL OR platne_do >= ?)");
    $stmt->execute([app_today()]);
    debug_log('LETÁKY: nové pokyny (verzia ' . LETAKY_POKYNY_VERZIA . '), letáky na nové prečítanie: ' . $stmt->rowCount());
}

/** Je akcia alkohol? Podľa druhu na začiatku názvu alebo suroviny (Pivo, Víno, Rum…). */
function letaky_je_alkohol(string $produkt, ?string $surovina = null): bool
{
    $slova = preg_split('/[^a-z0-9]+/', surovina_key($produkt . ' ' . (string) $surovina), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    return (bool) array_intersect($slova, LETAKY_ALKOHOL_SLOVA);
}

/** Pýta sa niekto na alkohol celkovo („alkohol", „alkoholické nápoje", „liehoviny")? */
function letaky_dotaz_je_alkohol(string $dotaz): bool
{
    foreach (preg_split('/[^a-z0-9]+/', surovina_key($dotaz), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $slovo) {
        if (preg_match('/^(alkohol|liehovin|chlast)/', $slovo)) {
            return true;
        }
    }
    return false;
}

/** Prečíta letáky, ktoré ešte nemajú akcie (aktuálne aj budúce), najviac $max naraz. Návrat: [id => výsledok]. */
function letaky_precitaj_nove(PDO $pdo, int $max = 4): array
{
    if (!letaky_ai_dostupne() || (letaky_limit_minuty() && !letaky_claude_dostupny())) {
        return [];
    }
    letaky_pokyny_zmenene($pdo);
    $stmt = $pdo->prepare("SELECT id FROM letaky WHERE stav IN ('novy', 'chyba') AND pokusy < ? AND (platne_do IS NULL OR platne_do >= ?)
        AND pridal IS NULL ORDER BY platne_od, id LIMIT " . max(1, $max));
    $stmt->execute([LETAKY_MAX_POKUSOV, app_today()]);
    $vysledky = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $id) {
        $vysledky[(int) $id] = letaky_precitaj($pdo, (int) $id);
        if (letaky_limit_minuty() && !letaky_claude_dostupny()) {
            break; // ďalšie by tiež dostali 429
        }
    }
    return $vysledky;
}

/**
 * Leták, ktorý nahral admin (PDF alebo fotka). Uloží ho ako leták obchodu na tento týždeň
 * a prečíta akcie až po odpovedi. Návrat ako ostatné akcie appky.
 */
function letaky_nahraj(PDO $pdo, int $userId, string $obchod, $file): array
{
    if (!isset(LETAKY_OBCHODY[$obchod])) {
        return ['success' => false, 'error' => 'Neznámy obchod.'];
    }
    if (!letaky_ai_dostupne()) {
        return ['success' => false, 'error' => 'Na čítanie letáka treba v nastaveniach kľúč Gemini (GEMINI_API_KEY).'];
    }
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
        return ['success' => false, 'error' => ($file['error'] ?? 0) === UPLOAD_ERR_INI_SIZE ? 'Súbor je väčší, než server dovolí nahrať.' : 'Súbor sa nenahral.'];
    }
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif'], true)) {
        return ['success' => false, 'error' => 'Nahraj leták v PDF alebo fotku (JPG, PNG).'];
    }
    $ciel = letaky_cache_priecinok() . '/nahraty-' . bin2hex(random_bytes(8)) . ($mime === 'application/pdf' ? '.pdf' : '.img');
    if (!move_uploaded_file($file['tmp_name'], $ciel)) {
        return ['success' => false, 'error' => 'Súbor sa nepodarilo uložiť.'];
    }
    $od = letaky_posledny_den(LETAKY_OBCHODY[$obchod]['den']);
    $id = letaky_uloz($pdo, $obchod, ['kluc' => 'nahrane-' . date('YmdHis') . '-' . substr(sha1($ciel), 0, 6), 'nazov' => 'Nahratý leták',
        'adresa' => letaky_stranka($obchod), 'pdf' => null, 'platne_od' => $od, 'platne_do' => letaky_plus_dni($od, 6)], $userId);
    // AI číta aj minútu — až po odpovedi, nahratý súbor sa potom zmaže.
    po_odpovedi(static function () use ($pdo, $id, $ciel, $mime, $obchod): void {
        try {
            $vysledok = letaky_precitaj($pdo, $id, $ciel, $mime);
            if ($vysledok['success']) {
                letaky_upozorni($pdo, $obchod);
            }
        } finally {
            @unlink($ciel);
        }
    });
    return ['success' => true, 'message' => 'Leták je nahratý. AI z neho číta akcie, o chvíľu sa ukážu.'];
}

/** Admin: prečítať akcie letáka znova hneď (po chybe), po odpovedi. */
function letaky_precitaj_znova(PDO $pdo, int $letakId): array
{
    $stmt = $pdo->prepare('SELECT id, obchod, pridal FROM letaky WHERE id = ?');
    $stmt->execute([$letakId]);
    $l = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$l) {
        return ['success' => false, 'error' => 'Leták neexistuje.'];
    }
    if ($l['pridal'] !== null) {
        return ['success' => false, 'error' => 'Nahratý leták sa neukladá — nahraj ho znova.'];
    }
    if (!letaky_ai_dostupne()) {
        return ['success' => false, 'error' => 'Na čítanie akcií treba v nastaveniach kľúč Gemini (GEMINI_API_KEY).'];
    }
    $pdo->prepare("UPDATE letaky SET stav = 'novy', chyba = NULL, pokusy = 0 WHERE id = ?")->execute([$letakId]);
    // Číta sa hneď v tejto požiadavke (trvá aj minútu) — appka na odpoveď čaká na pozadí.
    $vysledok = letaky_precitaj($pdo, $letakId);
    if ($vysledok['success']) {
        letaky_upozorni($pdo, $l['obchod']);
        return ['success' => true, 'message' => 'Akcie sú prečítané (' . $vysledok['pocet'] . ').'];
    }
    return ['success' => false, 'error' => $vysledok['error']];
}

/* ----------------------------------------------------------------------
   Akcie pre appku: recepty v akcii, suroviny v akcii, upozornenie
   ---------------------------------------------------------------------- */

/** Akcie, ktoré platia dnes (alebo od zajtra). */
function letaky_aktualne_akcie(PDO $pdo, ?string $obchod = null): array
{
    $dnes = app_today();
    $sql = 'SELECT a.id, a.obchod, a.produkt, a.surovina_id, s.nazov AS surovina, a.cena, a.povodna_cena, a.mnozstvo, a.podmienka,
            COALESCE(a.platne_od, l.platne_od) AS platne_od, COALESCE(a.platne_do, l.platne_do) AS platne_do
        FROM letaky_akcie a JOIN letaky l ON l.id = a.letak_id LEFT JOIN suroviny s ON s.id = a.surovina_id
        WHERE COALESCE(a.platne_do, l.platne_do, ?) >= ? AND COALESCE(a.platne_od, l.platne_od, ?) <= ?'
        . ($obchod !== null ? ' AND a.obchod = ?' : '') . ' ORDER BY a.obchod, s.nazov IS NULL, s.nazov, a.cena';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(array_merge([$dnes, $dnes, $dnes, letaky_plus_dni($dnes, 1)], $obchod !== null ? [$obchod] : []));
    return array_map(static fn(array $r): array => [
        'id' => (int) $r['id'], 'obchod' => $r['obchod'], 'produkt' => $r['produkt'],
        'surovina_id' => $r['surovina_id'] !== null ? (int) $r['surovina_id'] : null, 'surovina' => $r['surovina'],
        'cena' => $r['cena'] !== null ? (float) $r['cena'] : null, 'povodna_cena' => $r['povodna_cena'] !== null ? (float) $r['povodna_cena'] : null,
        'mnozstvo' => $r['mnozstvo'], 'podmienka' => $r['podmienka'], 'platne_od' => $r['platne_od'], 'platne_do' => $r['platne_do'],
        'alkohol' => letaky_je_alkohol((string) $r['produkt'], $r['surovina']), // 3.14: hľadanie „alkohol"
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Najlacnejšia akcia každej suroviny v každom obchode: [surovina_id][obchod] => akcia. */
function letaky_suroviny_v_akcii(array $akcie): array
{
    $mapa = [];
    foreach ($akcie as $a) {
        if ($a['surovina_id'] === null) {
            continue;
        }
        $stara = $mapa[$a['surovina_id']][$a['obchod']] ?? null;
        if ($stara === null || ($a['cena'] !== null && ($stara['cena'] === null || $a['cena'] < $stara['cena']))) {
            $mapa[$a['surovina_id']][$a['obchod']] = $a;
        }
    }
    return $mapa;
}

/**
 * Recepty, ktorých aspoň $min surovín je v akcii v jednom obchode (soľ, voda, korenie sa nerátajú).
 * Návrat: zoznam ['recept_id', 'nazov', 'obchod', 'suroviny' => [akcie], 'naposledy', 'hodnotenie'],
 * najprv najviac surovín v akcii, potom najdlhšie nevarené.
 */
function letaky_recepty_v_akcii(PDO $pdo, int $min = LETAKY_MIN_SUROVIN, ?array $akcie = null): array
{
    $mapa = letaky_suroviny_v_akcii($akcie ?? letaky_aktualne_akcie($pdo));
    if (!$mapa) {
        return [];
    }
    $hodnotenia = get_recipe_ratings_summary($pdo);
    $recepty = [];
    foreach ($pdo->query('SELECT id, name, last_made_date FROM recipes') as $r) {
        $recepty[(int) $r['id']] = $r;
    }
    $vysledok = [];
    foreach (get_all_recipe_suroviny($pdo) as $receptId => $suroviny) {
        if (!isset($recepty[$receptId])) {
            continue;
        }
        $poObchodoch = [];
        foreach ($suroviny as $s) {
            if (in_array(surovina_key($s['nazov']), LETAKY_NERATAT, true)) {
                continue;
            }
            foreach ($mapa[$s['id']] ?? [] as $obchod => $akcia) {
                $poObchodoch[$obchod][$s['id']] = $akcia + ['surovina' => $s['nazov']];
            }
        }
        foreach ($poObchodoch as $obchod => $vAkcii) {
            if (count($vAkcii) >= $min) {
                $vysledok[] = [
                    'recept_id' => $receptId, 'nazov' => $recepty[$receptId]['name'], 'obchod' => $obchod,
                    'suroviny' => array_values($vAkcii), 'naposledy' => $recepty[$receptId]['last_made_date'],
                    'hodnotenie' => $hodnotenia[$receptId]['avg'] ?? null,
                ];
            }
        }
    }
    usort($vysledok, static fn($a, $b) => [count($b['suroviny']), $a['naposledy'] ?? '0000-00-00'] <=> [count($a['suroviny']), $b['naposledy'] ?? '0000-00-00']);
    return $vysledok;
}

/** „kuracie prsia, paprika a smotana" */
function letaky_vymenuj(array $nazvy): string
{
    $nazvy = array_values(array_map(static fn($n) => mb_strtolower($n, 'UTF-8'), $nazvy));
    return count($nazvy) > 1 ? implode(', ', array_slice($nazvy, 0, -1)) . ' a ' . end($nazvy) : ($nazvy[0] ?? '');
}

/** Text upozornenia na tip „suroviny na recept sú v akcii" (zvlášť kvôli testom). $tip: obchod, nazov, suroviny, kucharka, strana. */
function letaky_upozornenie_text(array $tip): array
{
    $nazvy = array_map(static fn($s) => $s['nazov'] ?? $s['surovina'], array_slice($tip['suroviny'], 0, 4));
    $zoznam = count($tip['suroviny']) > 4 ? mb_strtolower(implode(', ', $nazvy), 'UTF-8') . ' a ďalšie' : letaky_vymenuj($nazvy);
    $odkial = !empty($tip['kucharka']) ? ' (' . $tip['kucharka'] . (!empty($tip['strana']) ? ', str. ' . $tip['strana'] : '') . ')'
        : (!empty($tip['web']) && weby_nazov($tip['web']) ? ' (recept z ' . weby_nazov($tip['web']) . ')' : '');
    return [
        'nadpis' => 'Skús „' . $tip['nazov'] . '" 🛒',
        'text' => mb_strtoupper(mb_substr($zoznam, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($zoznam, 1, null, 'UTF-8')
            . ' sú v akcii ' . LETAKY_OBCHODY[$tip['obchod']]['v'] . $odkial
            . '. Ťukni a pridám ich do nákupu.',
    ];
}

/**
 * Suroviny receptu z appky, ktoré sú teraz v akcii v obchode — aj s množstvom z receptu a akciou
 * (najlacnejšia v tom obchode). Soľ, voda, korenie sa nerátajú.
 */
function letaky_recept_suroviny_v_akcii(PDO $pdo, int $receptId, string $obchod, ?array $akcie = null): array
{
    $mapa = letaky_suroviny_v_akcii($akcie ?? letaky_aktualne_akcie($pdo, $obchod));
    $vysledok = [];
    foreach (get_all_recipe_suroviny($pdo)[$receptId] ?? [] as $s) {
        $a = $mapa[$s['id']][$obchod] ?? null;
        if ($a === null || in_array(surovina_key($s['nazov']), LETAKY_NERATAT, true)) {
            continue;
        }
        $vysledok[] = ['nazov' => $s['nazov'], 'surovina_id' => (int) $s['id'], 'mnozstvo' => $s['mnozstvo'], 'jednotka' => $s['jednotka'] ?: null,
            'produkt' => $a['produkt'], 'cena' => $a['cena'], 'podmienka' => $a['podmienka']];
    }
    return $vysledok;
}

/** Kmeň slova na hľadanie v kuchárkach („kuracie" → „kurac", „múka" → „muk"), rovnako ako kucharky_hladaj. */
function letaky_kmen(string $slovo): string
{
    $dlzka = strlen($slovo);
    return $dlzka >= 6 ? substr($slovo, 0, max(4, $dlzka - 2)) : ($dlzka >= 4 ? substr($slovo, 0, $dlzka - 1) : $slovo);
}

/** Ktoré suroviny (kľúč → kmene slov) sa na strane kuchárky spomínajú — všetky slová suroviny musia byť v texte. */
function letaky_suroviny_na_strane(string $klucStrany, array $kmene): array
{
    $najdene = [];
    foreach ($kmene as $nazov => $slova) {
        $vsetky = true;
        foreach ($slova as $k) {
            if (!preg_match('/\b' . preg_quote($k, '/') . '/', $klucStrany)) {
                $vsetky = false;
                break;
            }
        }
        if ($vsetky) {
            $najdene[] = $nazov;
        }
    }
    return $najdene;
}

/** Suroviny v akcii v obchode: názov suroviny → najlacnejšia akcia (soľ, voda, korenie sa nerátajú). */
function letaky_v_akcii_v_obchode(array $akcie, string $obchod): array
{
    $vAkcii = [];
    foreach ($akcie as $a) {
        if ($a['obchod'] !== $obchod || $a['surovina'] === null || in_array(surovina_key($a['surovina']), LETAKY_NERATAT, true)) {
            continue;
        }
        $stara = $vAkcii[$a['surovina']] ?? null;
        if ($stara === null || ($a['cena'] !== null && ($stara['cena'] === null || $a['cena'] < $stara['cena']))) {
            $vAkcii[$a['surovina']] = $a;
        }
    }
    return $vAkcii;
}

/**
 * Strany rodinných kuchárok, kde sa spomínajú aspoň LETAKY_MIN_SUROVIN suroviny v akcii v obchode (bez AI):
 * [['kucharka_id', 'strana', 'nazov' (kniha), 'text', 'najdene' => [suroviny]]], najviac surovín prvé.
 * $vAkcii (výstup): surovina → najlacnejšia akcia v obchode.
 */
function letaky_kucharky_v_akcii(PDO $pdo, string $obchod, array $akcie, ?array &$vAkcii = null, int $limit = 4): array
{
    $vAkcii = [];
    if (!function_exists('kucharky_available') || !kucharky_available($pdo) || kucharky_pocet_stran($pdo) === 0) {
        return [];
    }
    $vAkcii = letaky_v_akcii_v_obchode($akcie, $obchod);
    $kmene = [];
    foreach (array_keys($vAkcii) as $nazov) {
        $slova = array_values(array_filter(array_map('letaky_kmen', preg_split('/[^a-z0-9]+/', surovina_key($nazov), -1, PREG_SPLIT_NO_EMPTY) ?: []),
            static fn($k) => strlen($k) >= 3));
        if ($slova) {
            $kmene[$nazov] = $slova;
        }
    }
    if (count($kmene) < LETAKY_MIN_SUROVIN) {
        return [];
    }
    // FULLTEXT nájde strany s niektorou surovinou, potom sa spočíta, koľko ich na strane je
    $boolean = implode(' ', array_slice(array_unique(array_map(static fn($slova) => $slova[0] . '*', $kmene)), 0, 40));
    $stmt = $pdo->prepare("SELECT s.kucharka_id, s.strana, s.text, s.kluc, k.nazov FROM kucharky_strany s JOIN kucharky k ON k.id = s.kucharka_id
        WHERE k.stav = 'ok' AND MATCH(s.kluc) AGAINST(? IN BOOLEAN MODE) LIMIT 400");
    $stmt->execute([$boolean]);
    $strany = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $najdene = letaky_suroviny_na_strane($r['kluc'], $kmene);
        if (count($najdene) >= LETAKY_MIN_SUROVIN) {
            unset($r['kluc']);
            $strany[] = $r + ['najdene' => $najdene];
        }
    }
    usort($strany, static fn($a, $b) => count($b['najdene']) <=> count($a['najdene']));
    return array_slice($strany, 0, $limit);
}

/**
 * Tipy z rodinných kuchárok (3.6, od 3.7 viac naraz): strany, kde sa spomínajú aspoň 3 suroviny v akcii
 * v obchode, a AI z nich vyberie až $max receptov (názov, kniha, strana, suroviny v akcii s množstvom).
 * Jedna požiadavka na Gemini. Návrat: zoznam tipov (prvý = najlepší), najviac surovín v akcii prvé.
 */
function letaky_kucharka_tipy(PDO $pdo, string $obchod, array $akcie, int $max = 5): array
{
    if (!letaky_ai_dostupne() || letaky_sluzby_kuchariek() === []) {
        return [];
    }
    $strany = letaky_kucharky_v_akcii($pdo, $obchod, $akcie, $vAkcii, max(4, $max + 3));
    if (!$strany) {
        return [];
    }
    // Rovnaké akcie a strany už AI posudzovala a nič nevybrala — nepýtať sa jej znova pri každom behu cronu
    $znacka = letaky_cache_priecinok() . '/tip-' . $obchod . '-' . md5(json_encode([array_column($vAkcii, 'id'),
        array_map(static fn($r) => $r['kucharka_id'] . ':' . $r['strana'], $strany), $max, 'obed']));
    if (is_file($znacka) && filemtime($znacka) > time() - 7 * 86400) {
        return [];
    }

    $jednotky = SUROVINA_JEDNOTKY;
    $recept = ['type' => 'object', 'properties' => [
        'nazov' => ['type' => 'string'], 'kucharka' => ['type' => 'string'], 'strana' => ['type' => 'integer'],
        'suroviny' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
            'surovina' => ['type' => 'string'], 'mnozstvo' => ['type' => 'number'], 'jednotka' => ['type' => 'string'],
        ], 'required' => ['surovina']]],
    ], 'required' => ['nazov', 'suroviny']];
    $schema = ['type' => 'object', 'properties' => ['recepty' => ['type' => 'array', 'items' => $recept]], 'required' => ['recepty']];
    $pokyny = 'Si skúsený domáci kuchár rodinnej appky na recepty (Slovensko). Dostaneš strany z rodinných kuchárok a zoznam surovín, '
        . 'ktoré sú tento týždeň v akcii v obchode ' . LETAKY_OBCHODY[$obchod]['nazov'] . '. Vyber zo strán najviac ' . $max . ' rôznych receptov, '
        . 'ktoré použijú čo najviac surovín v akcii (každý aspoň ' . LETAKY_MIN_SUROVIN . ') a hodia sa na bežné rodinné varenie, najlepší prvý. '
        // 3.7: tip na obed — len hlavné jedlá (aj ľahké/fit), nie polievky, raňajky, dezerty, pečivo, rýchle večere a predjedlá
        . 'Vyberaj len hlavné jedlá vhodné na obed (aj ľahké alebo fit), nie polievky, raňajky, dezerty, koláče, pečivo, nátierky ani rýchle večere. '
        . 'Vráť JSON: recepty = zoznam, v každom nazov = názov receptu po slovensky (z češtiny prelož), kucharka = názov knihy, strana = číslo strany, '
        . 'suroviny = len suroviny receptu, ktoré sú v akcii: surovina = presne názov zo zoznamu v akcii, mnozstvo = množstvo z receptu ako číslo '
        . '(inak 0), jednotka = jedna z: ' . implode(', ', $jednotky) . ' (inak prázdne). '
        . 'Nič si nevymýšľaj. Keď žiadny recept nepoužíva aspoň ' . LETAKY_MIN_SUROVIN . ' suroviny v akcii, vráť prázdny zoznam.';
    $uloha = 'SUROVINY V AKCII: ' . implode('; ', array_keys($vAkcii)) . "\n\n" . implode("\n\n", array_map(static fn($r) =>
        '=== ' . $r['nazov'] . ', strana ' . $r['strana'] . " ===\n" . mb_substr($r['text'], 0, 3500, 'UTF-8'), $strany));
    $vysledok = null;
    // 3.10.3: Gemini (zadarmo), keď zlyhá alebo má minutý limit, ďalšie služby (Claude…)
    foreach (letaky_sluzby_kuchariek() as $sluzba) {
        foreach (ai_modely($sluzba) as $model) {
            $vysledok = ai_zavolaj($sluzba, $model, $pokyny, null, $schema, 120, $uloha);
            if ($vysledok['ok'] || str_contains((string) ($vysledok['chyba'] ?? ''), '429')) {
                break;
            }
        }
        if ($vysledok['ok']) {
            break;
        }
        if ($sluzba === 'gemini' && str_contains((string) ($vysledok['chyba'] ?? ''), '429')) {
            letaky_limit_minuty(true, str_contains((string) $vysledok['chyba'], 'PerDay') || str_contains((string) $vysledok['chyba'], 'quota'));
        }
    }
    if (!$vysledok || !$vysledok['ok']) {
        debug_log('LETÁKY: tipy z kuchárok (' . $obchod . ') sa nevybrali: ' . ($vysledok['chyba'] ?? '?'));
        return [];
    }
    $d = $vysledok['data'];
    $zoznam = isset($d['recepty']) && is_array($d['recepty']) ? $d['recepty'] : (isset($d['nazov']) ? [$d] : []);
    $tipy = [];
    $videne = [];
    foreach (array_slice($zoznam, 0, $max) as $r) {
        $tip = is_array($r) ? letaky_kucharka_tip_z_ai($r, $obchod, $vAkcii, $strany, $jednotky) : null;
        $kluc = $tip ? surovina_key($tip['nazov']) : '';
        if ($tip && !isset($videne[$kluc])) {
            $videne[$kluc] = true;
            $tipy[] = $tip;
        }
    }
    if (!$tipy) {
        @touch($znacka);
    }
    usort($tipy, static fn($a, $b) => count($b['suroviny']) <=> count($a['suroviny']));
    return $tipy;
}

/** Služby na výber receptov z kuchárok: Gemini prvé (ak nemá minutý limit), potom ostatné z AI_PORADIE (3.10.3). */
function letaky_sluzby_kuchariek(): array
{
    $sluzby = array_values(array_filter(ai_poradie(), static fn($s) => $s !== 'gemini'));
    return letaky_gemini_dostupny() && in_array('gemini', ai_poradie(), true) ? array_merge(['gemini'], $sluzby) : $sluzby;
}

/** Jeden recept z odpovede AI → tip (len suroviny naozaj v akcii, kniha a strana z poslaných strán), alebo null. */
function letaky_kucharka_tip_z_ai(array $d, string $obchod, array $vAkcii, array $strany, array $jednotky): ?array
{
    $nazov = mb_substr(trim((string) ($d['nazov'] ?? '')), 0, 200, 'UTF-8');
    if ($nazov === '') {
        return null;
    }
    $suroviny = [];
    foreach ((array) ($d['suroviny'] ?? []) as $s) {
        $kluc = is_array($s) ? (string) ($s['surovina'] ?? '') : '';
        $a = null;
        foreach ($vAkcii as $meno => $akcia) {
            if (surovina_key($meno) === surovina_key($kluc)) {
                $a = $akcia;
                break;
            }
        }
        if ($a === null || isset($suroviny[$a['surovina']])) {
            continue;
        }
        $jednotka = in_array($s['jednotka'] ?? '', $jednotky, true) ? $s['jednotka'] : null;
        $mnozstvo = is_numeric($s['mnozstvo'] ?? null) && (float) $s['mnozstvo'] > 0 ? (float) $s['mnozstvo'] : null;
        $suroviny[$a['surovina']] = ['nazov' => $a['surovina'], 'surovina_id' => $a['surovina_id'], 'mnozstvo' => $mnozstvo,
            'jednotka' => $mnozstvo !== null ? $jednotka : null, 'produkt' => $a['produkt'], 'cena' => $a['cena'],
            'povodna_cena' => $a['povodna_cena'] ?? null, 'podmienka' => $a['podmienka']];
    }
    if (count($suroviny) < LETAKY_MIN_SUROVIN) {
        return null;
    }
    // kniha a strana: podľa odpovede, inak strana s najviac surovinami
    $strana = $strany[0];
    foreach ($strany as $r) {
        if ((int) ($d['strana'] ?? 0) === (int) $r['strana'] && (($d['kucharka'] ?? '') === '' || surovina_key($r['nazov']) === surovina_key((string) $d['kucharka']))) {
            $strana = $r;
            break;
        }
    }
    return ['obchod' => $obchod, 'recept_id' => null, 'kucharka_id' => (int) $strana['kucharka_id'], 'kucharka' => $strana['nazov'],
        'strana' => (int) $strana['strana'], 'nazov' => $nazov, 'suroviny' => array_values($suroviny)];
}

/** Najlepší tip z kuchárok pre obchod (tip týždňa s upozornením), alebo null. */
function letaky_kucharka_tip(PDO $pdo, string $obchod, array $akcie): ?array
{
    return letaky_kucharka_tipy($pdo, $obchod, $akcie)[0] ?? null;
}

/**
 * Tip týždňa pre obchody s akciami a upozornenie naň — najviac jedno na obchod za LETAKY_UPOZORNENIE_DNI dní
 * a len cez deň (9:00–20:00), ak $lenCezDen. Recept z appky (nevarený aspoň 2 týždne) alebo z kuchárky — vyhrá
 * ten s viac surovinami v akcii, pri zhode sa striedajú po týždňoch. Ťuknutie na upozornenie (./?tip=ID) pridá
 * suroviny v akcii do nákupu. Návrat: zoznam odoslaných textov.
 */
function letaky_upozorni(PDO $pdo, ?string $lenObchod = null, bool $lenCezDen = true): array
{
    if (!letaky_available($pdo) || !letaky_akcie_zapnute()) {
        return [];
    }
    $hodina = (int) (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('G');
    if ($lenCezDen && ($hodina < 9 || $hodina >= 20)) {
        return [];
    }
    $akcie = letaky_aktualne_akcie($pdo);
    if (!$akcie) {
        return [];
    }
    $nedavno = letaky_plus_dni(app_today(), -14);
    $receptyApp = [];
    foreach (letaky_recepty_v_akcii($pdo, LETAKY_MIN_SUROVIN, $akcie) as $k) {
        if (!isset($receptyApp[$k['obchod']]) && ($k['naposledy'] === null || $k['naposledy'] <= $nedavno)) {
            $receptyApp[$k['obchod']] = $k; // najlepší recept z appky v obchode (zoradené: najviac surovín, najdlhšie nevarené)
        }
    }
    $obchody = array_unique(array_column($akcie, 'obchod'));
    $bolo = $pdo->prepare('SELECT COUNT(*) FROM letaky_tipy WHERE obchod = ? AND vytvorene_at >= NOW() - INTERVAL ' . LETAKY_UPOZORNENIE_DNI . ' DAY');
    $odoslane = [];
    foreach ($obchody as $obchod) {
        if ($lenObchod !== null && $obchod !== $lenObchod) {
            continue;
        }
        $bolo->execute([$obchod]);
        if ((int) $bolo->fetchColumn() > 0) {
            continue;
        }
        // Kandidáti: recept z appky, z rodinnej kuchárky a (3.9) z kuchárskeho webu
        $kandidati = [];
        if (isset($receptyApp[$obchod])) {
            $k = $receptyApp[$obchod];
            $kandidati[] = ['obchod' => $obchod, 'recept_id' => $k['recept_id'], 'kucharka_id' => null, 'kucharka' => null, 'strana' => null,
                'nazov' => $k['nazov'], 'suroviny' => letaky_recept_suroviny_v_akcii($pdo, $k['recept_id'], $obchod, $akcie)];
        }
        $tipyKucharky = letaky_kucharka_tipy($pdo, $obchod, $akcie);
        if ($tipyKucharky) {
            letaky_uvod_uloz($akcie, $obchod, $tipyKucharky); // zásoba aj pre tip na recept na úvode
            $kandidati[] = $tipyKucharky[0];
        }
        $zWebu = weby_tipy_v_db($pdo) ? weby_tip_tyzdna($akcie, $obchod) : null;
        if ($zWebu !== null) {
            $kandidati[] = ['obchod' => $obchod, 'recept_id' => null, 'kucharka_id' => null, 'kucharka' => null, 'strana' => null,
                'web' => $zWebu['web'], 'web_url' => $zWebu['url'], 'nazov' => $zWebu['nazov'], 'suroviny' => $zWebu['suroviny']];
        }
        $kandidati = array_values(array_filter($kandidati, static fn($t) => count($t['suroviny']) >= LETAKY_MIN_SUROVIN));
        if (!$kandidati) {
            continue;
        }
        // vyhrá ten s viac surovinami v akcii, pri zhode sa zdroje striedajú po týždňoch
        $najviac = max(array_map(static fn($t) => count($t['suroviny']), $kandidati));
        $najlepsie = array_values(array_filter($kandidati, static fn($t) => count($t['suroviny']) === $najviac));
        $tip = $najlepsie[(int) date('W') % count($najlepsie)];
        $platneDo = max(array_map(static fn($a) => (string) $a['platne_do'], array_filter($akcie, static fn($a) => $a['obchod'] === $obchod))) ?: null;
        if (weby_tipy_v_db($pdo)) {
            $pdo->prepare('INSERT INTO letaky_tipy (obchod, recept_id, kucharka_id, strana, web_zdroj, web_url, nazov, suroviny, platne_do) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$obchod, $tip['recept_id'], $tip['kucharka_id'], $tip['strana'], $tip['web'] ?? null, $tip['web_url'] ?? null, $tip['nazov'],
                    json_encode($tip['suroviny'], JSON_UNESCAPED_UNICODE), $platneDo]);
        } else {
            $pdo->prepare('INSERT INTO letaky_tipy (obchod, recept_id, kucharka_id, strana, nazov, suroviny, platne_do) VALUES (?, ?, ?, ?, ?, ?, ?)')
                ->execute([$obchod, $tip['recept_id'], $tip['kucharka_id'], $tip['strana'], $tip['nazov'],
                    json_encode($tip['suroviny'], JSON_UNESCAPED_UNICODE), $platneDo]);
        }
        $tipId = (int) $pdo->lastInsertId();
        $u = letaky_upozornenie_text($tip);
        send_push_notification($pdo, null, $u['nadpis'], $u['text'], './?tip=' . $tipId, null, 'akcia-' . $obchod, 'normal');
        debug_log('LETÁKY: tip ' . $obchod . ' (#' . $tipId . '): ' . $u['nadpis'] . ' — ' . $u['text']);
        $odoslane[] = $u['nadpis'] . ' ' . $u['text'];
    }
    return $odoslane;
}

/** Aktuálne tipy (posledný týždeň, akcie ešte platia) — pre stránku Letáky. $userId: či si ich už pridal do nákupu. */
function letaky_tipy_aktualne(PDO $pdo, ?int $userId = null): array
{
    $stmt = $pdo->prepare('SELECT t.*, k.nazov AS kucharka, (SELECT COUNT(*) FROM letaky_tipy_nakup n WHERE n.tip_id = t.id AND n.user_id = ?) AS pridane
        FROM letaky_tipy t LEFT JOIN kucharky k ON k.id = t.kucharka_id
        WHERE t.vytvorene_at >= NOW() - INTERVAL 8 DAY AND (t.platne_do IS NULL OR t.platne_do >= ?) ORDER BY t.vytvorene_at DESC');
    try {
        $stmt->execute([$userId ?? 0, app_today()]);
    } catch (Throwable $e) {
        // bez tabuľky kucharky (pred migráciou 2.8) — bez názvu knihy
        $stmt = $pdo->prepare('SELECT t.*, NULL AS kucharka, (SELECT COUNT(*) FROM letaky_tipy_nakup n WHERE n.tip_id = t.id AND n.user_id = ?) AS pridane
            FROM letaky_tipy t WHERE t.vytvorene_at >= NOW() - INTERVAL 8 DAY AND (t.platne_do IS NULL OR t.platne_do >= ?) ORDER BY t.vytvorene_at DESC');
        $stmt->execute([$userId ?? 0, app_today()]);
    }
    return array_map(static fn(array $t): array => [
        'id' => (int) $t['id'], 'obchod' => $t['obchod'], 'nazov' => $t['nazov'],
        'recept_id' => $t['recept_id'] !== null ? (int) $t['recept_id'] : null,
        'kucharka' => $t['kucharka'], 'strana' => $t['strana'] !== null ? (int) $t['strana'] : null,
        'web' => weby_nazov($t['web_zdroj'] ?? null), 'web_url' => $t['web_url'] ?? null, // 3.9: recept z kuchárskeho webu
        'suroviny' => json_decode((string) $t['suroviny'], true) ?: [], 'pridane' => (int) $t['pridane'] > 0,
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/** Pridá suroviny (z tipu alebo receptu) do nákupu, ostatným príde upozornenie. Návrat: počet pridaných. */
function letaky_do_nakupu(PDO $pdo, int $userId, string $kto, array $suroviny, string $jedlo, ?int $receptId): int
{
    if (!$suroviny || !shopping_available($pdo)) {
        return 0;
    }
    $pdo->beginTransaction();
    try {
        foreach ($suroviny as $s) {
            shopping_add_item($pdo, $userId, isset($s['surovina_id']) ? (int) $s['surovina_id'] : null, (string) $s['nazov'],
                isset($s['mnozstvo']) ? (float) $s['mnozstvo'] : null, $s['jednotka'] ?? null, $jedlo);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    $pocet = count($suroviny);
    po_odpovedi(static fn() => shopping_notify($pdo, $userId, $kto, $receptId, null, $pocet, '', $receptId === null ? $jedlo : null));
    return $pocet;
}

/** Ťuknutie na upozornenie tipu alebo tlačidlo na stránke Letáky: suroviny v akcii do nákupu (každý len raz). */
function letaky_tip_do_nakupu(PDO $pdo, int $userId, string $kto, int $tipId): array
{
    $stmt = $pdo->prepare('SELECT * FROM letaky_tipy WHERE id = ?');
    $stmt->execute([$tipId]);
    $t = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$t) {
        return ['success' => false, 'error' => 'Tento tip už neexistuje.'];
    }
    $tip = ['id' => (int) $t['id'], 'obchod' => $t['obchod'], 'nazov' => $t['nazov'], 'recept_id' => $t['recept_id'] !== null ? (int) $t['recept_id'] : null];
    $suroviny = json_decode((string) $t['suroviny'], true) ?: [];
    $uz = $pdo->prepare('SELECT COUNT(*) FROM letaky_tipy_nakup WHERE tip_id = ? AND user_id = ?');
    $uz->execute([$tipId, $userId]);
    if ((int) $uz->fetchColumn() > 0) {
        return ['success' => true, 'pridane' => 0, 'uz_bolo' => true, 'tip' => $tip,
            'message' => 'Suroviny na „' . $t['nazov'] . '" už máš v nákupe.'];
    }
    $pocet = letaky_do_nakupu($pdo, $userId, $kto, $suroviny, $t['nazov'], $tip['recept_id']);
    $pdo->prepare('INSERT IGNORE INTO letaky_tipy_nakup (tip_id, user_id) VALUES (?, ?)')->execute([$tipId, $userId]);
    return ['success' => true, 'pridane' => $pocet, 'tip' => $tip,
        'message' => 'Do nákupu (' . LETAKY_OBCHODY[$t['obchod']]['nazov'] . '): ' . letaky_vymenuj(array_column($suroviny, 'nazov')) . '.'];
}

/** „Recepty, na ktoré je teraz akcia": suroviny receptu v akcii v obchode do nákupu. */
function letaky_recept_do_nakupu(PDO $pdo, int $userId, string $kto, int $receptId, string $obchod): array
{
    $recept = get_recipe($pdo, $receptId);
    if (!$recept || !isset(LETAKY_OBCHODY[$obchod])) {
        return ['success' => false, 'error' => 'Recept alebo obchod neexistuje.'];
    }
    $suroviny = letaky_recept_suroviny_v_akcii($pdo, $receptId, $obchod);
    if (!$suroviny) {
        return ['success' => false, 'error' => 'Na tento recept teraz v ' . LETAKY_OBCHODY[$obchod]['nazov'] . ' nič v akcii nie je.'];
    }
    $pocet = letaky_do_nakupu($pdo, $userId, $kto, $suroviny, $recept['name'], $receptId);
    return ['success' => true, 'pridane' => $pocet,
        'message' => 'Do nákupu (' . LETAKY_OBCHODY[$obchod]['nazov'] . '): ' . letaky_vymenuj(array_column($suroviny, 'nazov')) . '.'];
}

/* ----------------------------------------------------------------------
   Tip na recept na úvode (3.7): zásoba receptov z appky aj z rodinných kuchárok,
   pri každom otvorení appky náhodne iný
   ---------------------------------------------------------------------- */

const LETAKY_UVOD_KUCHARKY_MAX = 5;   // koľko receptov z kuchárok vyberie AI pre jeden obchod (jedna požiadavka)
const LETAKY_UVOD_APPKA_MAX = 10;     // koľko receptov z appky v akcii ide do zásoby
const LETAKY_UVOD_VERZIA = 2;         // zmena výberu (2 = len jedlá na obed) — staré zásoby z kuchárok sa vyberú znova

/** Tip na obed (3.7): z receptov appky len kategórie Hlavné jedlá a Nízko kal. / Fit (nie raňajky, dezerty, večere…). */
function letaky_uvod_obedova_kategoria(?string $kategoria): bool
{
    $k = surovina_key((string) $kategoria);
    return $k !== '' && (str_contains($k, 'hlavn') || str_contains($k, 'fit') || str_contains($k, 'nizko kal'));
}

/** Súbor so zásobou tipov z kuchárok pre úvod — jeden na obchod (vybrané pre aktuálne akcie obchodu). */
function letaky_uvod_subor(string $obchod): string
{
    return letaky_cache_priecinok() . '/uvod-kucharka-' . preg_replace('/[^a-z]/', '', $obchod) . '.json';
}

/** Značka aktuálnych akcií obchodu — po novom letáku sa tipy z kuchárok vyberú znova. */
function letaky_uvod_znacka(array $akcie, string $obchod): string
{
    $id = array_column(array_filter($akcie, static fn($a) => $a['obchod'] === $obchod), 'id');
    sort($id);
    return md5(LETAKY_UVOD_VERZIA . '|' . implode(',', $id));
}

/** Uložená zásoba tipov z kuchárok pre obchod: ['znacka', 'cas', 'tipy' => [...]], alebo null. */
function letaky_uvod_nacitaj(string $obchod): ?array
{
    $subor = letaky_uvod_subor($obchod);
    $data = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
    if (!is_array($data)) {
        return null;
    }
    if (!isset($data['tipy'])) { // súbor z prvej verzie 3.7 mal jeden tip
        $data['tipy'] = is_array($data['tip'] ?? null) ? [$data['tip']] : [];
    }
    return $data;
}

/** Uloží zásobu tipov z kuchárok pre úvod (aj prázdnu — AI nič nevybrala alebo nebola dostupná). */
function letaky_uvod_uloz(array $akcie, string $obchod, array $tipy): void
{
    @file_put_contents(letaky_uvod_subor($obchod), json_encode(['znacka' => letaky_uvod_znacka($akcie, $obchod),
        'cas' => time(), 'tipy' => array_values($tipy)], JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** Tipy z kuchárok, ktoré platia pre aktuálne akcie obchodu. */
function letaky_uvod_tipy_kucharky(array $akcie, string $obchod): array
{
    $ulozene = letaky_uvod_nacitaj($obchod);
    return ($ulozene && ($ulozene['znacka'] ?? '') === letaky_uvod_znacka($akcie, $obchod)) ? $ulozene['tipy'] : [];
}

/** Tip z kuchárok s daným názvom (alebo prvý), ktorý platí pre aktuálne akcie obchodu, alebo null. */
function letaky_uvod_tip_kucharky(array $akcie, string $obchod, ?string $nazov = null): ?array
{
    foreach (letaky_uvod_tipy_kucharky($akcie, $obchod) as $t) {
        if ($nazov === null || surovina_key((string) $t['nazov']) === surovina_key($nazov)) {
            return $t;
        }
    }
    return null;
}

/**
 * Obchody s akciami, pre ktoré ešte nie sú vybrané tipy z kuchárok (alebo sa naposledy nepodarili
 * pred viac ako LETAKY_KONTROLA_HODIN). Bez AI (Gemini) alebo bez kuchárok nič.
 */
function letaky_uvod_chybaju_kucharky(PDO $pdo, array $akcie): array
{
    if (!$akcie || !letaky_ai_dostupne() || letaky_sluzby_kuchariek() === []
            || !function_exists('kucharky_available') || !kucharky_available($pdo) || kucharky_pocet_stran($pdo) === 0) {
        return [];
    }
    $chybaju = [];
    foreach (array_unique(array_column($akcie, 'obchod')) as $obchod) {
        $ulozene = letaky_uvod_nacitaj($obchod);
        if ($ulozene === null || ($ulozene['znacka'] ?? '') !== letaky_uvod_znacka($akcie, $obchod)
                || (!$ulozene['tipy'] && (int) ($ulozene['cas'] ?? 0) < time() - LETAKY_KONTROLA_HODIN * 3600)) {
            $chybaju[] = $obchod;
        }
    }
    return $chybaju;
}

/**
 * Vyberie (AI, jedna požiadavka na obchod) zásobu tipov z kuchárok pre obchody, ktorým chýba. Volá ju cron,
 * kontrola letákov a úvod na pozadí (letaky_uvod_priprav) — dve naraz nebežia. Návrat: počet nových tipov.
 */
function letaky_uvod_priprav(PDO $pdo, ?array $akcie = null): int
{
    if (!letaky_available($pdo) || !letaky_akcie_zapnute()) {
        return 0;
    }
    $zamok = @fopen(letaky_cache_priecinok() . '/uvod.lock', 'c');
    if (!$zamok || !flock($zamok, LOCK_EX | LOCK_NB)) {
        return 0; // už to robí iná požiadavka
    }
    $pocet = 0;
    try {
        $akcie ??= letaky_aktualne_akcie($pdo);
        foreach (letaky_uvod_chybaju_kucharky($pdo, $akcie) as $obchod) {
            $tipy = letaky_kucharka_tipy($pdo, $obchod, $akcie, LETAKY_UVOD_KUCHARKY_MAX);
            letaky_uvod_uloz($akcie, $obchod, $tipy);
            $pocet += count($tipy);
            if ($tipy) {
                debug_log('LETÁKY: tipy na úvod z kuchárok (' . $obchod . '): ' . implode(', ', array_column($tipy, 'nazov')));
            }
        }
        foreach (weby_uvod_chybaju($akcie) as $obchod) { // 3.9: recepty z kuchárskych webov
            $pocet += count(weby_uvod_priprav_obchod($akcie, $obchod));
        }
    } finally {
        flock($zamok, LOCK_UN);
        fclose($zamok);
    }
    return $pocet;
}

/**
 * Zásoba tipov na recept: recepty z appky (najviac LETAKY_UVOD_APPKA_MAX, aspoň 3 suroviny v akcii v jednom obchode)
 * a z kuchárok (zásoba každého obchodu). Recept z appky je v zásobe len raz (obchod s najviac surovinami v akcii).
 * a (3.9) z kuchárskych webov. Prvok: ['druh' => 'recept'|'kucharka'|'web', 'kluc', 'recept_id', 'nazov', 'obchod',
 * 'kucharka', 'strana', (web: 'web', 'url', 'autor', 'cas'), 'suroviny' => [['nazov', 'cena', 'povodna_cena']]].
 */
function letaky_uvod_zasoba(PDO $pdo, ?array $akcie = null): array
{
    $akcie ??= letaky_aktualne_akcie($pdo);
    if (!$akcie) {
        return [];
    }
    $suroviny = static fn(array $zoznam): array => array_map(static fn($s) => ['nazov' => (string) ($s['surovina'] ?? $s['nazov'] ?? ''),
        'cena' => $s['cena'] ?? null, 'povodna_cena' => $s['povodna_cena'] ?? null], $zoznam);
    $zasoba = [];
    $kategorie = [];
    foreach ($pdo->query('SELECT id, category FROM recipes') as $r) {
        $kategorie[(int) $r['id']] = $r['category'];
    }
    foreach (letaky_recepty_v_akcii($pdo, LETAKY_MIN_SUROVIN, $akcie) as $r) {
        $kluc = 'r' . $r['recept_id'];
        // na obed len hlavné jedlá a fit — raňajky, dezerty, polievky, rýchlovky/večere nie
        if (!letaky_uvod_obedova_kategoria($kategorie[(int) $r['recept_id']] ?? null)) {
            continue;
        }
        if (!isset($zasoba[$kluc]) && count($zasoba) < LETAKY_UVOD_APPKA_MAX) {
            $zasoba[$kluc] = ['druh' => 'recept', 'kluc' => $kluc, 'recept_id' => (int) $r['recept_id'], 'nazov' => $r['nazov'],
                'obchod' => $r['obchod'], 'kucharka' => null, 'strana' => null, 'suroviny' => $suroviny($r['suroviny'])];
        }
    }
    foreach (array_unique(array_column($akcie, 'obchod')) as $obchod) {
        foreach (letaky_uvod_tipy_kucharky($akcie, $obchod) as $t) {
            if (count($t['suroviny'] ?? []) < LETAKY_MIN_SUROVIN) {
                continue;
            }
            $kluc = 'k' . $obchod . ':' . substr(md5(surovina_key((string) $t['nazov'])), 0, 10);
            $zasoba[$kluc] ??= ['druh' => 'kucharka', 'kluc' => $kluc, 'recept_id' => null, 'nazov' => (string) $t['nazov'], 'obchod' => $obchod,
                'kucharka' => (string) ($t['kucharka'] ?? ''), 'strana' => isset($t['strana']) ? (int) $t['strana'] : null,
                'suroviny' => $suroviny($t['suroviny'])];
        }
        foreach (weby_uvod_tipy($akcie, $obchod) as $t) { // 3.9: recepty z kuchárskych webov
            if (count($t['suroviny'] ?? []) < LETAKY_MIN_SUROVIN || weby_nazov($t['web'] ?? null) === null) {
                continue;
            }
            $kluc = 'w' . $obchod . ':' . substr(md5((string) $t['url']), 0, 10);
            $zasoba[$kluc] ??= ['druh' => 'web', 'kluc' => $kluc, 'recept_id' => null, 'nazov' => (string) $t['nazov'], 'obchod' => $obchod,
                'kucharka' => null, 'strana' => null, 'web' => weby_nazov($t['web']), 'url' => (string) $t['url'], 'autor' => $t['autor'] ?? null,
                'cas' => $t['cas'] ?? null, 'obrazok' => weby_platny_obrazok($t['obrazok'] ?? null) ?? weby_obrazok_z_cache((string) $t['url']),
                'suroviny' => $suroviny($t['suroviny'])];
        }
    }
    return array_values($zasoba);
}

/** Poradie zdrojov tipu na dnešný obed (3.10): najprv kuchárske weby, potom rodinné kuchárky, až potom recepty z appky. */
const LETAKY_UVOD_PORADIE = ['web', 'kucharka', 'recept'];

/**
 * Tip na recept pri otvorení appky (3.10): z prvého zdroja podľa LETAKY_UVOD_PORADIE, ktorý v zásobe niečo má,
 * náhodne a nie ten istý ako minule ($minule = kľúč tipu), keď je z čoho vyberať. Návrat: prvok zásoby alebo null.
 */
function letaky_tip_na_dnes(PDO $pdo, ?array $akcie = null, ?string $minule = null): ?array
{
    return letaky_tip_zo_zasoby(letaky_uvod_zasoba($pdo, $akcie), $minule);
}

/** Výber tipu zo zásoby (zvlášť kvôli testom): zdroj podľa LETAKY_UVOD_PORADIE, v ňom náhodne, nie minulý. */
function letaky_tip_zo_zasoby(array $zasoba, ?string $minule = null): ?array
{
    foreach (LETAKY_UVOD_PORADIE as $druh) {
        $tipy = array_values(array_filter($zasoba, static fn($t) => ($t['druh'] ?? '') === $druh));
        if (!$tipy) {
            continue;
        }
        if (count($tipy) > 1 && $minule !== null) {
            $tipy = array_values(array_filter($tipy, static fn($t) => $t['kluc'] !== $minule));
        }
        return $tipy[random_int(0, count($tipy) - 1)];
    }
    return null;
}

/** Tlačidlo Do nákupu pri tipe z kuchárky na úvode: suroviny v akcii do nákupu (zdroj = názov jedla). */
function letaky_kucharka_do_nakupu(PDO $pdo, int $userId, string $kto, string $obchod, ?string $nazov = null): array
{
    $tip = isset(LETAKY_OBCHODY[$obchod]) ? letaky_uvod_tip_kucharky(letaky_aktualne_akcie($pdo), $obchod, $nazov) : null;
    if (!$tip || empty($tip['suroviny'])) {
        return ['success' => false, 'error' => 'Tento tip už neplatí — akcie sa medzitým zmenili. Obnov stránku.'];
    }
    $pocet = letaky_do_nakupu($pdo, $userId, $kto, $tip['suroviny'], (string) $tip['nazov'], null);
    return ['success' => true, 'pridane' => $pocet,
        'message' => 'Do nákupu (' . LETAKY_OBCHODY[$obchod]['nazov'] . '): ' . letaky_vymenuj(array_column($tip['suroviny'], 'nazov')) . '.'];
}

function letaky_znacka_kontroly(): string
{
    return letaky_cache_priecinok() . '/kontrola-8'; // -8 (3.14): po pridaní alkoholu prečítať letáky znova hneď pri otvorení Letákov
}

/** Treba skontrolovať obchody? (automatika zapnutá a od poslednej kontroly ubehlo LETAKY_KONTROLA_HODIN) */
function letaky_treba_kontrolu(): bool
{
    $znacka = letaky_znacka_kontroly();
    return letaky_automaticky() && !(is_file($znacka) && filemtime($znacka) > time() - LETAKY_KONTROLA_HODIN * 3600);
}

/**
 * Kontrola obchodov pri otvorení Letákov — najviac raz za LETAKY_KONTROLA_HODIN. Volá ju appka
 * samostatnou požiadavkou na pozadí (letaky_kontrola), aby zoznam letákov nečakal na AI.
 */
function letaky_skontroluj_ak_treba(PDO $pdo): void
{
    if (!letaky_treba_kontrolu()) {
        return;
    }
    if (!is_file(letaky_znacka_kontroly())) {
        // prvá kontrola po aktualizácii appky: letáky, ktoré sa predtým neprečítali (iný zdroj), skúsiť znova
        $pdo->exec("UPDATE letaky SET pokusy = 0 WHERE stav IN ('novy', 'chyba')");
    }
    @touch(letaky_znacka_kontroly());
    letaky_zisti_nove($pdo);
    letaky_precitaj_nove($pdo, 4); // z textu AkčnéLetáky.sk je to krátka požiadavka na leták
    letaky_upozorni($pdo);
    letaky_uvod_priprav($pdo); // tip na dnešný obed z kuchárok (3.7)
}

/** Všetko pre stránku Letáky: obchody s aktuálnym letákom, recepty v akcii, akcie. */
function letaky_prehlad(PDO $pdo, bool $admin = false, ?int $userId = null): array
{
    $dnes = app_today();
    $obchody = [];
    $stmt = $pdo->prepare('SELECT l.*, (SELECT COUNT(*) FROM letaky_akcie a WHERE a.letak_id = l.id) AS pocet_akcii
        FROM letaky l WHERE l.obchod = ? AND (l.platne_do IS NULL OR l.platne_do >= ?)
        ORDER BY (l.platne_od IS NULL OR l.platne_od <= ?) DESC, l.pridal IS NOT NULL DESC, l.platne_od DESC, l.id DESC');
    foreach (LETAKY_OBCHODY as $kluc => $info) {
        $stmt->execute([$kluc, $dnes, $dnes]);
        $letaky = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $mapuj = static fn(array $l): array => [
            'id' => (int) $l['id'], 'nazov' => $l['nazov'], 'adresa' => letaky_adresa_na_prezeranie($l['obchod'], $l['adresa'], $l['pdf']),
            'web' => $l['adresa'], 'pdf' => $l['pdf'] !== null,
            'platne_od' => $l['platne_od'], 'platne_do' => $l['platne_do'], 'stav' => $l['stav'],
            'zdroj' => $l['zdroj_akcii'], 'pocet_akcii' => (int) $l['pocet_akcii'], 'nahraty' => $l['pridal'] !== null,
        ] + ($admin ? ['chyba' => $l['chyba'], 'pokusy' => (int) $l['pokusy']] : []);
        $obchody[] = [
            'kluc' => $kluc, 'nazov' => $info['nazov'], 'farba' => $info['farba'], 'text' => $info['text'], 'stranka' => letaky_stranka($kluc),
            'letak' => $letaky ? $mapuj($letaky[0]) : null,
            'dalsie' => array_map($mapuj, array_slice($letaky, 1, 3)),
        ];
    }
    $akcie = letaky_akcie_zapnute() ? letaky_aktualne_akcie($pdo) : [];
    $recepty = array_map(static fn(array $r): array => [
        'id' => $r['recept_id'], 'nazov' => $r['nazov'], 'obchod' => $r['obchod'],
        'suroviny' => array_map(static fn($a) => ['nazov' => $a['surovina'], 'produkt' => $a['produkt'], 'cena' => $a['cena'],
            'povodna_cena' => $a['povodna_cena'], 'podmienka' => $a['podmienka']], $r['suroviny']),
    ], letaky_recepty_v_akcii($pdo, LETAKY_MIN_SUROVIN, $akcie));
    return ['success' => true, 'obchody' => $obchody, 'recepty' => array_slice($recepty, 0, 30), 'akcie' => $akcie,
        'ai' => letaky_ai_dostupne(), 'min_surovin' => LETAKY_MIN_SUROVIN, 'kontrola' => letaky_treba_kontrolu(),
        'tipy' => letaky_akcie_zapnute() ? letaky_tipy_aktualne($pdo, $userId) : []];
}
