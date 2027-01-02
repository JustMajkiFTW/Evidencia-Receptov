<?php
/**
 * smoke.php — prejde appku tak, ako by ju používal človek: prihlási sa, pridá
 * recept s fotkou, upraví ho, zapíše varenie, ohodnotí, použije nákupný zoznam,
 * zapíše objednané jedlo, zmaže recept a odhlási sa. Každý krok overí podľa odpovede servera.
 *
 * Spúšťa ho testy/spusti-testy.sh nad bežiacou appkou (vstavaný server PHP):
 *   php testy/smoke.php ADRESA MENO HESLO REZIM CRON_KEY
 *
 * REZIM:
 *   plny          databáza je aktuálna (nová inštalácia alebo po migrácii), overí sa všetko
 *   bez-migracie  databáza je z predchádzajúcej verzie; základné veci (recepty, varenie,
 *                 hodnotenie, história) musia fungovať, nové funkcie len nesmú spadnúť
 *   asistent      appka beží s kľúčmi k falošnej AI (testy/falosna-ai.php); po prihlásení
 *                 sa overí len AI asistent (verzia 2.7). Premenná TEST_ASISTENT_SLUZBA
 *                 = ktorá služba má odpovedať (Gemini, Claude, OpenAI, Mistral, Groq), TEST_ASISTENT_ZALOHA=1
 *                 overí prepnutie na ďalšiu službu, keď prvá zlyhá.
 *
 * Návratový kód: 0 = všetko v poriadku, 1 = aspoň jedna kontrola zlyhala.
 */

if ($argc < 6) {
    fwrite(STDERR, "Použitie: php testy/smoke.php ADRESA MENO HESLO plny|bez-migracie CRON_KEY\n");
    exit(2);
}
[, $adresa, $meno, $heslo, $rezim, $cronKey] = $argv;
$plny = $rezim === 'plny';

/* ---------------------------------------------------------------------- */
/* Pomôcky                                                                 */
/* ---------------------------------------------------------------------- */

$chyby = 0;

// Varovanie PHP priamo v teste je tiež chyba (inak by test mohol „prejsť" omylom).
set_error_handler(function (int $cislo, string $sprava, string $subor, int $riadok): bool {
    global $chyby;
    $chyby++;
    echo "  ✘ Chyba v samotnom teste: $sprava ($subor:$riadok)\n";
    return true;
});

function over(bool $podmienka, string $popis, string $detail = ''): bool
{
    global $chyby;
    if ($podmienka) {
        echo "  ✔ $popis\n";
    } else {
        $chyby++;
        echo "  ✘ $popis" . ($detail !== '' ? "\n      " . str_replace("\n", "\n      ", mb_substr($detail, 0, 1500)) : '') . "\n";
        if (getenv('GITHUB_ACTIONS') === 'true') {
            echo "::error::Test zlyhal: $popis\n";
        }
    }
    return $podmienka;
}

function info(string $text): void
{
    echo "  · $text\n";
}

final class Odpoved
{
    public function __construct(
        public int $kod,
        public array $hlavicky,
        public string $telo,
    ) {}

    public function json(): ?array
    {
        $data = json_decode($this->telo, true);
        return is_array($data) ? $data : null;
    }

    public function presmerovanie(): string
    {
        return $this->hlavicky['location'] ?? '';
    }

    /** Krátky popis pre výpis pri chybe. */
    public function popis(): string
    {
        return "HTTP {$this->kod}: " . trim(preg_replace('/\s+/', ' ', strip_tags($this->telo)));
    }
}

/** Jednoduchý prehliadač: pamätá si cookies, presmerovania nesleduje (aby sa dali overiť). */
final class Prehliadac
{
    public array $cookies = [];

    public function __construct(private string $adresa) {}

    public function get(string $cesta): Odpoved
    {
        return $this->poziadavka('GET', $cesta);
    }

    public function post(string $cesta, array $polia): Odpoved
    {
        return $this->poziadavka('POST', $cesta, $polia);
    }

    public function postJson(string $cesta, array $data): Odpoved
    {
        return $this->poziadavka('POST', $cesta, json_encode($data), ['Content-Type: application/json']);
    }

    private function poziadavka(string $metoda, string $cesta, array|string|null $telo = null, array $hlavicky = []): Odpoved
    {
        $ch = curl_init(rtrim($this->adresa, '/') . '/' . ltrim($cesta, '/'));
        $prijateHlavicky = [];
        $cookieHlavicka = [];
        foreach ($this->cookies as $nazov => $hodnota) {
            $cookieHlavicka[] = $nazov . '=' . $hodnota;
        }
        if ($cookieHlavicka) {
            $hlavicky[] = 'Cookie: ' . implode('; ', $cookieHlavicka);
        }
        $hlavicky[] = 'Accept: text/html,application/json';
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $metoda,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 60,
            CURLOPT_HTTPHEADER     => $hlavicky,
            CURLOPT_HEADERFUNCTION => function ($ch, string $riadok) use (&$prijateHlavicky) {
                if (str_contains($riadok, ':')) {
                    [$nazov, $hodnota] = explode(':', $riadok, 2);
                    $nazov = strtolower(trim($nazov));
                    $hodnota = trim($hodnota);
                    if ($nazov === 'set-cookie') {
                        $this->ulozCookie($hodnota);
                    }
                    $prijateHlavicky[$nazov] = $hodnota;
                }
                return strlen($riadok);
            },
        ]);
        if ($telo !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $telo);
        }
        $vystup = curl_exec($ch);
        if ($vystup === false) {
            $chyba = curl_error($ch);
            return new Odpoved(0, [], "Spojenie zlyhalo: $chyba");
        }
        return new Odpoved((int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), $prijateHlavicky, (string) $vystup);
    }

    private function ulozCookie(string $hlavicka): void
    {
        $prva = explode(';', $hlavicka, 2)[0];
        if (!str_contains($prva, '=')) {
            return;
        }
        [$nazov, $hodnota] = explode('=', $prva, 2);
        $nazov = trim($nazov);
        $hodnota = trim($hodnota);
        // Zmazanie cookie: prázdna hodnota alebo dátum v minulosti.
        if ($hodnota === '' || $hodnota === 'deleted' || preg_match('/expires=[^;]*1970/i', $hlavicka)
            || preg_match('/max-age=0\b/i', $hlavicka)) {
            unset($this->cookies[$nazov]);
            return;
        }
        $this->cookies[$nazov] = $hodnota;
    }
}

/** Stránka nesmie obsahovať chybovú obrazovku appky ani výpis chyby PHP. */
function bez_chyby(Odpoved $o): bool
{
    return !str_contains($o->telo, 'Nastala chyba na serveri')
        && !preg_match('/(Fatal error|Parse error|Warning|Notice|Deprecated)<\/b>:/', $o->telo)
        && !preg_match('/^(PHP )?(Fatal error|Parse error|Warning|Notice):/m', $o->telo);
}

function csrf_zo_stranky(string $html): ?string
{
    return preg_match('/name="csrf_token" value="([^"]+)"/', $html, $m) ? html_entity_decode($m[1]) : null;
}

/** Údaje receptov z hlavnej stránky (atribút data-payload na každej karte). */
function recepty_zo_stranky(string $html): array
{
    $recepty = [];
    preg_match_all('/data-recipe-id="(\d+)"\s+data-payload=\'([^\']*)\'/', $html, $zhody, PREG_SET_ORDER);
    foreach ($zhody as $z) {
        $data = json_decode(html_entity_decode($z[2], ENT_QUOTES), true);
        if (is_array($data)) {
            $recepty[(int) $z[1]] = $data;
        }
    }
    return $recepty;
}

/** Malá skutočná fotka JPEG, akú by poslal telefón (appka ju prevedie a zmenší). */
function testovacia_fotka(string $farba): CURLFile
{
    $obrazok = imagecreatetruecolor(800, 600);
    [$r, $g, $b] = sscanf($farba, '#%02x%02x%02x');
    imagefill($obrazok, 0, 0, imagecolorallocate($obrazok, $r, $g, $b));
    imagestring($obrazok, 5, 20, 20, 'Test ' . $farba, imagecolorallocate($obrazok, 255, 255, 255));
    $subor = tempnam(sys_get_temp_dir(), 'recepty-foto-') . '.jpg';
    imagejpeg($obrazok, $subor, 85);
    imagedestroy($obrazok);
    return new CURLFile($subor, 'image/jpeg', 'fotka.jpg');
}

/** Kategórie zo správy (admin/kategorie.php): [id => názov] v poradí na stránke. */
function kategorie_zo_spravy(string $html): array
{
    preg_match_all('/name="kategoria_id" value="(\d+)">\s*<input type="text" name="nazov"[^>]*value="([^"]*)"/', $html, $zhody, PREG_SET_ORDER);
    $kategorie = [];
    foreach ($zhody as $z) {
        $kategorie[(int) $z[1]] = html_entity_decode($z[2], ENT_QUOTES);
    }
    return $kategorie;
}

/** Hláška správy (zelená alebo červená) zo stránok v admin/. */
function hlaska_spravy(string $html): string
{
    return preg_match('/class="alert alert-(?:success|danger)">([^<]*)</', $html, $m) ? html_entity_decode($m[1], ENT_QUOTES) : '';
}

/** Suroviny na stránke správy surovín: [id => názov]. */
function suroviny_zo_spravy(string $html): array
{
    preg_match_all('/name="surovina_id" value="(\d+)">\s*<input type="text" name="nazov"[^>]*value="([^"]*)"/', $html, $zhody, PREG_SET_ORDER);
    $suroviny = [];
    foreach ($zhody as $z) {
        $suroviny[(int) $z[1]] = html_entity_decode($z[2], ENT_QUOTES);
    }
    return $suroviny;
}

function akcia(Prehliadac $p, string $csrf, string $akcia, array $polia = []): Odpoved
{
    return $p->post('index.php', ['action' => $akcia, 'csrf_token' => $csrf] + $polia);
}

/** Akcia vrátila HTTP 200 a JSON so success = true. */
function uspech(Odpoved $o): bool
{
    $data = $o->json();
    return $o->kod === 200 && $data !== null && ($data['success'] ?? false) === true;
}

/** Akcia nespadla: HTTP 200 a platný JSON (success môže byť false, napr. funkcia bez migrácie). */
function nespadla(Odpoved $o): bool
{
    return $o->kod === 200 && $o->json() !== null;
}

$tz = new DateTimeZone('Europe/Bratislava');
$dnes = (new DateTime('now', $tz))->format('Y-m-d');
$vcera = (new DateTime('-1 day', $tz))->format('Y-m-d');
$znacka = substr(bin2hex(random_bytes(3)), 0, 6);

echo "Režim: " . ($plny ? 'aktuálna databáza (overí sa všetko)' : 'databáza z predchádzajúcej verzie bez migrácie') . "\n";

/* ---------------------------------------------------------------------- */
/* 1. Prihlásenie                                                          */
/* ---------------------------------------------------------------------- */
echo "\nPrihlásenie\n";

$p = new Prehliadac($adresa);

$o = $p->get('index.php');
over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'login.php'),
    'Hlavná stránka bez prihlásenia presmeruje na prihlásenie', $o->popis());
over(!isset($o->hlavicky['x-recepty-offline']), 'Presmerovanie na prihlásenie si zariadenie neuloží na offline');

$o = $p->get('login.php');
$csrf = csrf_zo_stranky($o->telo);
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Evidencia receptov'),
    'Prihlasovacia stránka sa načíta', $o->popis());
over($csrf !== null, 'Prihlasovacia stránka obsahuje bezpečnostný token (CSRF)');
over(str_contains($o->telo, 'instalacia.js') && str_contains($o->telo, 'id="instalaciaObsah"')
    && str_contains($o->telo, 'id="instalaciaPreskocit"') && str_contains($o->telo, 'rel="manifest"'),
    'Prihlasovacia stránka ponúka inštaláciu appky na plochu (3.8)');
$o = $p->get('instalacia.js');
over($o->kod === 200 && str_contains($o->telo, 'beforeinstallprompt'), 'Skript na inštaláciu appky sa načíta', $o->popis());

$o = $p->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) $csrf, 'username' => $meno, 'password' => 'zle-heslo']);
over($o->kod === 200 && str_contains($o->telo, 'Nesprávne používateľské meno alebo heslo'),
    'Nesprávne heslo sa odmietne', $o->popis());

$o = $p->get('login.php');
$csrf = csrf_zo_stranky($o->telo);
$o = $p->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) $csrf,
    'username' => $meno, 'password' => $heslo, 'remember' => '1']);
over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'index.php'),
    'Správne heslo prihlási a presmeruje do appky', $o->popis());

$o = $p->get('index.php');
over($o->kod === 200 && bez_chyby($o), 'Hlavná stránka sa po prihlásení načíta', $o->popis());
over(($o->hlavicky['x-recepty-offline'] ?? '') === '1',
    'Hlavnú stránku si zariadenie môže uložiť na čítanie bez internetu (hlavička X-Recepty-Offline)');
over(str_contains($o->telo, 'id="offlinePasik"') && substr_count($o->telo, 'data-vyzaduje-siet') >= 5,
    'Stránka má pásik offline režimu a označené tlačidlá, ktoré potrebujú server');
$csrf = csrf_zo_stranky($o->telo);
over($csrf !== null, 'Hlavná stránka obsahuje bezpečnostný token (CSRF)');
$csrf = (string) $csrf;

/* ---------------------------------------------------------------------- */
/* 1a. AI asistent (verzia 2.7) — len v režime „asistent", s falošnou   */
/*     AI službou. Overí celý rozhovor aj s nástrojmi appky a končí.        */
/* ---------------------------------------------------------------------- */
if ($rezim === 'asistent') {
    $sluzba = getenv('TEST_ASISTENT_SLUZBA') ?: 'Gemini';
    echo "\nAI asistent ($sluzba)\n";
    $stranka = $p->get('index.php')->telo;
    over(str_contains($stranka, 'id="asistentModal"') && substr_count($stranka, 'onclick="openAsistent()"') >= 2,
        'S kľúčom k AI je asistent v appke (okno, bočná ponuka, hlavička, Viac)');
    $zostavaFotiek = preg_match('/id="aiZostava" data-zostava="(\d*)"/', $stranka, $m) ? $m[1] : null;

    $historia = [];
    $spytaj = static function (string $text) use ($p, $csrf, &$historia): Odpoved {
        $o = akcia($p, $csrf, 'asistent', ['text' => $text, 'historia' => json_encode($historia, JSON_UNESCAPED_UNICODE)]);
        if (($o->json()['success'] ?? false) === true) {
            $historia[] = ['rola' => 'pouzivatel', 'text' => $text];
            // ako telefón (3.3): do rozhovoru ide aj to, čo bolo len na obrazovke
            $historia[] = ['rola' => 'asistent', 'text' => $o->json()['odpoved'] . (($o->json()['podrobnosti'] ?? null) ? "\n===\n" . $o->json()['podrobnosti'] : '')];
        }
        return $o;
    };

    $o = $spytaj('Ahoj');
    over(uspech($o) && str_contains((string) ($o->json()['odpoved'] ?? ''), 'Ahoj') && ($o->json()['zmeny'] ?? null) === false,
        'Asistent odpovie bez nástroja', $o->popis());
    over(($o->json()['poskytovatel'] ?? '') === $sluzba, "Odpovedala služba $sluzba", $o->popis());
    over(str_contains((string) ($o->json()['meta'] ?? ''), 'volania AI') && is_numeric($o->json()['trvanie'] ?? null),
        'Admin vidí rozpis času odpovede (služba, volania AI, nástroje)', $o->popis());

    $nazov = "Bábovka od hlasu $znacka";
    $o = $spytaj("Ulož recept $nazov");
    $data = $o->json() ?? [];
    over(uspech($o) && ($data['zmeny'] ?? false) === true && ($data['akcie'][0]['nastroj'] ?? '') === 'pridaj_recept'
        && ($data['akcie'][0]['ok'] ?? false) === true, 'Asistent uloží recept (nástroj pridaj_recept)', $o->popis());
    over(str_starts_with((string) ($data['odpoved'] ?? ''), 'Hotovo. Recept'), 'Odpoveď po nástroji obsahuje jeho výsledok', $o->popis());
    $receptId = (int) ($data['akcie'][0]['recept_id'] ?? 0);
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$receptId] ?? null;
    over(($recept['name'] ?? '') === $nazov && count($recept['suroviny'] ?? []) === 3, 'Recept od asistenta je v appke aj so surovinami',
        json_encode($recept, JSON_UNESCAPED_UNICODE));
    $o = akcia($p, $csrf, 'get_logs', ['recipe_id' => $receptId]);
    over(in_array('Pridané cez AI asistenta', array_column($o->json()['logs'] ?? [], 'note'), true),
        'V histórii je, že recept pridal AI asistent', $o->popis());
    // 3.0: po uložení receptu AI odhadne výživové hodnoty jeho surovín (falošná AI: 200 kcal / 100 g, 1 ks = 50 g).
    // Múka 300 g + Vajcia 4 ks (200 g) + Kakao 2 PL (30 g) = 530 g → 1060 kcal / 8 porcií = 133 kcal
    $vyziva = recepty_zo_stranky($p->get('index.php')->telo)[$receptId]['vyziva'] ?? null;
    over(($vyziva['hodnoty']['kcal'] ?? 0) === 133 && ($vyziva['zaratane'] ?? 0) === 3,
        'Po uložení receptu AI doplní výživové hodnoty surovín', json_encode($vyziva, JSON_UNESCAPED_UNICODE));

    // 3.3: história receptu, hodnotenie hlasom, odpoveď s podrobnosťami na obrazovku.
    $o = $spytaj("historia $receptId");
    over(uspech($o) && ($o->json()['akcie'][0]['nastroj'] ?? '') === 'historia_receptu' && ($o->json()['akcie'][0]['ok'] ?? false) === true
        && ($o->json()['zmeny'] ?? null) === false, 'Asistent pozrie históriu receptu (kedy sa varil, kto, hodnotenia)', $o->popis());
    $o = $spytaj("ohodnoť $receptId na 5");
    over(uspech($o) && ($o->json()['zmeny'] ?? null) === true && str_contains((string) ($o->json()['odpoved'] ?? ''), '5 hviezdičiek'),
        'Asistent ohodnotí recept hlasom', $o->popis());
    // 3.4: úprava receptu hlasom — prehľad nič nezapíše, po potvrdení sa uloží
    $vajcia = static fn(): float => (float) (array_column(recepty_zo_stranky($p->get('index.php')->telo)[$receptId]['suroviny'] ?? [], null, 'nazov')['Vajcia']['mnozstvo'] ?? 0);
    $o = $spytaj("uprav $receptId vajcia 5");
    over(uspech($o) && ($o->json()['akcie'][0]['nastroj'] ?? '') === 'uprav_recept' && ($o->json()['akcie'][0]['ok'] ?? false) === true
        && ($o->json()['zmeny'] ?? null) === false && $vajcia() === 4.0, 'Úprava receptu hlasom najprv len ukáže zmeny (nič nezapíše)', $o->popis());
    $o = $spytaj("uprav $receptId vajcia 5 potvrď");
    over(uspech($o) && ($o->json()['zmeny'] ?? null) === true && $vajcia() === 5.0, 'Po potvrdení asistent úpravu receptu uloží', $o->popis());
    // 3.5: AI hlas — Gemini TTS vráti PCM, appka z neho spraví WAV; bez kľúča Gemini AI hlas nie je
    $stranka = $p->get('index.php')->telo;
    if ($sluzba === 'Gemini') {
        over(str_contains($stranka, 'data-hlas="1"') && str_contains($stranka, 'id="asistentHlasAi"'), 'S kľúčom Gemini je v asistentovi AI hlas');
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => "Ahoj, tu je tvoj recept $znacka."]);
        over($o->kod === 200 && str_starts_with($o->hlavicky['content-type'] ?? '', 'audio/wav') && str_starts_with($o->telo, 'RIFF')
            && strlen($o->telo) === 44 + 4800, 'AI hlas vráti zvuk WAV', 'HTTP ' . $o->kod . ' ' . ($o->hlavicky['content-type'] ?? '') . ' ' . strlen($o->telo) . ' B');
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => "Ahoj, tu je tvoj recept $znacka."]);
        over($o->kod === 200 && str_starts_with($o->telo, 'RIFF'), 'Rovnaký text druhýkrát z uloženého zvuku', $o->popis());
        // 3.7: pozdrav a vety sprievodcu vopred AI hlasom (natrvalo, aby ich nečítal hlas telefónu)
        $o = akcia($p, $csrf, 'hlas_priprav', ['texty' => json_encode(["Pozdrav $znacka.", "Krok sprievodcu $znacka.", "Pozdrav $znacka."], JSON_UNESCAPED_UNICODE)]);
        over(uspech($o) && ($o->json()['pripravene'] ?? 0) === 2, 'Pozdrav a vety sprievodcu sa pripravia vopred AI hlasom (3.7)', $o->popis());
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => "Krok sprievodcu $znacka."]);
        over($o->kod === 200 && str_starts_with($o->telo, 'RIFF'), 'Pripravená veta sa prehrá z uloženého zvuku', $o->popis());
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => "HLAS429 $znacka"]);
        over($o->kod === 503 && ($o->json()['success'] ?? null) === false, 'Pri minutom limite AI hlas odpovie chybou (appka prečíta hlasom telefónu)', $o->popis());
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => "Ďalší text $znacka"]);
        over($o->kod === 503, 'Po minutom limite sa AI hlas do konca dňa neskúša', $o->popis());
        $o = akcia($p, $csrf, 'asistent_hlas', ['text' => '']);
        over($o->kod === 503, 'Prázdny text AI hlas nevyrobí', $o->popis());
    }
    $o = $spytaj('Povedz mi celý recept');
    over(uspech($o) && ($o->json()['odpoved'] ?? '') === 'Tu je celý recept, podrobnosti máš na obrazovke.'
        && ($o->json()['podrobnosti'] ?? '') === "Palacinky\n- 250 g Múka hladká\n- 2 Vajcia\n1. Vymiešaj cesto.\n2. Opeč na panvici.",
        'Odpoveď má krátku časť na čítanie a podrobnosti na obrazovku (bez **)', $o->popis());
    $o = $spytaj('Pamätáš si, čo si povedal?');
    over(str_contains((string) ($o->json()['odpoved'] ?? '') . ($o->json()['podrobnosti'] ?? ''), '2. Opeč na panvici'), 'Podrobnosti z obrazovky asistent v rozhovore pozná', $o->popis());
    // 3.6.1: AI povie „na obrazovke", ale pod === nič nenapíše → na obrazovku idú výsledky nástroja (bez #čísel receptov)
    if (in_array($sluzba, ['Gemini', 'Claude'], true)) {
        $o = $spytaj('Daj mi tipy na obrazovke');
        $pod = (string) ($o->json()['podrobnosti'] ?? '');
        over(uspech($o) && str_contains($pod, 'recept') && !preg_match('/#\d/', $pod),
            'Keď AI povie „na obrazovke" a nič nevypíše, ukáže sa, čo našiel nástroj', $o->popis());
    }
    if ($sluzba === 'Gemini') {
        $o = $spytaj('Poraď mi, aká je úroveň');
        over(str_contains((string) ($o->json()['odpoved'] ?? ''), 'medium'), 'Pri rade (náročná otázka) model dlhšie premýšľa', $o->popis());
        $o = $spytaj('Aká je úroveň');
        over(!str_contains((string) ($o->json()['odpoved'] ?? ''), 'medium'), 'Krátka otázka ide rýchlo (bez dlhého premýšľania)', $o->popis());
    }

    // 3.1: „z fotky mi pridaj do nákupu" → tlačidlá Odfotiť / Z galérie → fotka → suroviny do nákupu (bez receptu).
    akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);
    $pocetReceptov = count(recepty_zo_stranky($p->get('index.php')->telo));
    $o = $spytaj('Z fotky mi pridaj do nákupu');
    over(uspech($o) && ($o->json()['fotka'] ?? null) === 'nakup' && ($o->json()['zmeny'] ?? null) === false,
        'Na „z fotky do nákupu" asistent ukáže tlačidlá Odfotiť / Z galérie', $o->popis());
    $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'ucel' => 'nakup', 'fotka' => testovacia_fotka('#c08040')]);
    $nakup = array_column(akcia($p, $csrf, 'shopping_get')->json()['items'] ?? [], 'nazov');
    over(uspech($o) && ($o->json()['zmeny'] ?? null) === true && str_starts_with((string) ($o->json()['odpoved'] ?? ''), 'Pridal som do nákupu 4 položky na Zemiakové placky')
        && in_array('Múka hladká', $nakup, true) && in_array('Zemiaky', $nakup, true) && count(recepty_zo_stranky($p->get('index.php')->telo)) === $pocetReceptov,
        'Suroviny z fotky sú v nákupe a recept sa neuložil', $o->popis() . ' ' . json_encode($nakup, JSON_UNESCAPED_UNICODE));
    akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);
    if ($zostavaFotiek !== null && $zostavaFotiek !== '') {
        $zostavaFotiek = (string) ((int) $zostavaFotiek - 1); // fotka do nákupu sa ráta do limitu fotiek (ako recept z fotky)
    }

    $o = $spytaj('Čo treba kúpiť?');
    over(uspech($o) && str_starts_with((string) ($o->json()['odpoved'] ?? ''), 'Hotovo.') && ($o->json()['zmeny'] ?? null) === false,
        'Asistent pozrie nákup (čítanie nič nemení)', $o->popis());
    $o = $spytaj("Nájdi $znacka");
    over(str_contains((string) ($o->json()['odpoved'] ?? ''), 'Našiel som 1 recept'), 'Asistent nájde recept', $o->popis());
    $o = $spytaj('Pamätáš si, čo si povedal?');
    over(str_contains((string) ($o->json()['odpoved'] ?? ''), 'Našiel som 1 recept'), 'Asistent dostane históriu rozhovoru', $o->popis());

    // Export do poznámok (2.8): nástroj len v appke, odpoveď nesie text na uloženie.
    $o = $spytaj('Ulož mi to do poznámok');
    over(uspech($o) && ($o->json()['export']['nazov'] ?? '') === 'Nákup' && str_contains((string) ($o->json()['export']['text'] ?? ''), 'Vajcia')
        && ($o->json()['zmeny'] ?? null) === false, 'Asistent pripraví text do Poznámok / Keep (export)', $o->popis());

    // Hlas z iPhonu (2.8): nahrávka sa prepíše na serveri (Gemini alebo OpenAI; Claude zvuk nevie).
    $nahravka = static function (string $text): CURLFile {
        $data = 'TEXT:' . $text;
        $dlzka = strlen($data);
        $subor = tempnam(sys_get_temp_dir(), 'zvuk') . '.wav';
        file_put_contents($subor, 'RIFF' . pack('V', 36 + $dlzka) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 16000, 32000, 2, 16)
            . 'data' . pack('V', $dlzka) . $data);
        return new CURLFile($subor, 'audio/wav', 'nahravka.wav');
    };
    $vieZvuk = str_contains($stranka, 'data-prepis="1"');
    over($vieZvuk === ($sluzba !== 'Claude'), 'Appka vie, či služba prepíše hlas (' . ($vieZvuk ? 'áno' : 'nie') . ')');
    $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka("Nájdi $znacka")]);
    if ($vieZvuk) {
        over(uspech($o) && ($o->json()['prepis'] ?? '') === "Nájdi $znacka" && str_contains((string) ($o->json()['odpoved'] ?? ''), 'Našiel som 1 recept'),
            'Nahrávka z iPhonu sa prepíše a asistent odpovie', $o->popis());
        $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka('')]);
        over(($o->json()['success'] ?? null) === false && ($o->json()['prepis'] ?? null) === '', 'Nahrávka bez reči sa slušne odmietne', $o->popis());
        if ($sluzba === 'Gemini') {
            // 2.9.1: preťažený prvý model → prepíše ďalší; odpoveď bez textu → admin vidí prečo.
            $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka("PREPIS503 nájdi $znacka")]);
            over(($o->json()['prepis'] ?? '') === "PREPIS503 nájdi $znacka", 'Keď je prvý model preťažený, nahrávku prepíše ďalší', $o->popis());
            $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka('BEZTEXTU')]);
            over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['meta'] ?? ''), 'OTHER')
                && str_contains((string) ($o->json()['meta'] ?? ''), 'gemini-zaloha'), 'Admin vidí, prečo prepis zlyhal (každý model)', $o->popis());
            // 2.9.2: AI pri prepise dostane názvy receptov z appky, aby ich napísala správne.
            $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka('VRAT_POKYN')]);
            over(str_contains((string) ($o->json()['prepis'] ?? ''), $nazov), 'Pri prepise AI pozná názvy receptov z appky', $o->popis());
            // Keď asistent zapíše a potom zlyhá, povie presne, čo zapísal.
            $o = $spytaj("zapíš uvarené $receptId zlyhaj");
            over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'Zapísané: „' . $nazov)
                && str_contains((string) ($o->json()['error'] ?? ''), 'Ak to nemalo byť'), 'Pri chybe po zápise asistent povie, čo zapísal', $o->popis());
        }
        // 2.9: z tichej nahrávky (stlmený mikrofón na iPhone) vráti AI len „..." — to nie je otázka.
        foreach (['...', '…', '[ticho]'] as $bodky) {
            $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => $nahravka($bodky)]);
            over(($o->json()['success'] ?? null) === false && ($o->json()['prepis'] ?? null) === '', "Prepis „{$bodky}\" sa berie ako ticho", $o->popis());
        }
    } else {
        over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'Groq, Gemini, Mistral alebo OpenAI'),
            'Bez Groq, Gemini, Mistral či OpenAI appka povie, že prepis hlasu nejde', $o->popis());
    }
    $zly = tempnam(sys_get_temp_dir(), 'zvuk');
    file_put_contents($zly, '<?php echo 1;');
    $o = $p->post('index.php', ['action' => 'asistent', 'csrf_token' => $csrf, 'historia' => '[]', 'zvuk' => new CURLFile($zly, 'audio/mp4', 'x.m4a')]);
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Súbor, ktorý nie je zvuk, sa odmietne', $o->popis());

    if (getenv('TEST_ASISTENT_ZALOHA') === '1') {
        $o = $spytaj('chyba503 a nájdi ' . $znacka);
        over(uspech($o) && ($o->json()['poskytovatel'] ?? '') !== 'Gemini',
            'Keď Gemini zlyhá (503), odpovie ďalšia služba v poradí', $o->popis());
    }

    // 3.2: všetky služby majú minutý bezplatný limit (429) → zrozumiteľná hláška, nie „skús o chvíľu".
    $o = $spytaj('limit429 nájdi ' . $znacka);
    over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'Bezplatný limit AI je na dnes minutý'),
        'Pri minutom limite všetkých služieb asistent povie, že limit je minutý', $o->popis());
    $o = $spytaj('   ');
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Prázdna otázka sa odmietne', $o->popis());
    $o = akcia($p, 'zly-token', 'asistent', ['text' => 'Ahoj']);
    over($o->kod === 403, 'Asistent s neplatným tokenom odmietne', $o->popis());
    if ($zostavaFotiek !== null && $zostavaFotiek !== '') {
        over(preg_match('/id="aiZostava" data-zostava="' . $zostavaFotiek . '"/', $p->get('index.php')->telo) === 1,
            'Otázky asistenta sa nerátajú do limitu fotiek');
    }

    // Denný limit (AI_ASISTENT_DENNY_LIMIT v teste je malý): skôr či neskôr asistent odmietne.
    $odmietol = false;
    for ($i = 0; $i < 12 && !$odmietol; $i++) {
        $o = akcia($p, $csrf, 'asistent', ['text' => 'Ahoj', 'historia' => '[]']);
        $odmietol = ($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'minutý');
    }
    over($odmietol, 'Po minutí denného limitu asistent odmietne', $o->popis());

    // 4.5: skúšobný Rozhovor (Gemini Live) — zapnutý len v behu s Gemini, inde sa nesmie ukázať ani odpovedať.
    if ($sluzba === 'Gemini') {
        echo "\nRozhovor (Gemini Live)\n";
        over(str_contains($stranka, 'id="rozhovorPrepinac"') && str_contains($stranka, 'rozhovor.js'), 'So zapnutým ROZHOVOR má okno Varečky ikonu Rozhovor');
        over(akcia($p, 'zly-token', 'rozhovor_token')->kod === 403, 'Token pre Rozhovor bez CSRF tokenu appka nevydá');
        $vypadok = sys_get_temp_dir() . '/recepty-test-token-zlyha';
        touch($vypadok);
        for ($i = 0; $i < 3; $i++) { // viac než denný limit (2)
            $o = akcia($p, $csrf, 'rozhovor_token');
        }
        unlink($vypadok);
        over(($o->json()['success'] ?? null) === false && !str_contains((string) ($o->json()['error'] ?? ''), 'minutý'),
            'Keď token zlyhá, pokus sa do denného limitu neráta', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_token');
        over(uspech($o) && ($o->json()['sekundy'] ?? 0) === 300 && str_starts_with((string) ($o->json()['ws'] ?? ''), 'ws://')
            && str_ends_with((string) ($o->json()['ws'] ?? ''), 'BidiGenerateContentConstrained?access_token=auth_tokens%2Ftestovaci')
            && !str_contains($o->telo, 'testovaci-kluc'), 'Appka vydá jednorazový token bez kľúča k API, rozhovor najviac 5 minút', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'zobraz_recept', 'argumenty' => json_encode(['id' => $receptId])]);
        over(uspech($o) && str_contains((string) ($o->json()['vysledok'] ?? ''), 'Suroviny:'), 'Rozhovor prečíta recept', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'najdi_recepty', 'argumenty' => json_encode(['dotaz' => $znacka])]);
        over(uspech($o) && str_contains((string) ($o->json()['vysledok'] ?? ''), "#$receptId "), 'Rozhovor nájde recept', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'pridaj_do_nakupu', 'argumenty' => '{}']);
        over(($o->json()['chyba'] ?? null) === true && ($o->json()['zmeny'] ?? false) === false, 'Zápis bez údajov Rozhovor neurobí', $o->popis());
        $polozka = ['suroviny' => [['nazov' => 'Mlieko', 'mnozstvo' => 1, 'jednotka' => 'l']]];
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'pridaj_do_nakupu', 'argumenty' => json_encode($polozka), 'po_webe' => '1']);
        over(str_starts_with((string) ($o->json()['vysledok'] ?? ''), 'Nezapísané') && ($o->json()['zmeny'] ?? false) === false,
            'Po čítaní z webu Rozhovor v tom istom ťahu nezapíše', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'pridaj_do_nakupu', 'argumenty' => json_encode($polozka)]);
        over(uspech($o) && ($o->json()['zmeny'] ?? null) === true, 'Rozhovor pridá do nákupu ako Varečka', $o->popis());
        $o = akcia($p, $csrf, 'rozhovor_hladaj', ['nazov' => 'recept_z_webu', 'argumenty' => json_encode(['url' => 'https://example.com/recept'])]);
        over(uspech($o) && !str_contains((string) ($o->json()['vysledok'] ?? ''), 'Suroviny:'), 'Rozhovor nečíta web, ktorý v appke nie je', $o->popis());
        // 4.5: Rozhovor smie len ten, komu (alebo ktorej rodine) ho povolí správca appky
        $menoBez = 'hovor' . bin2hex(random_bytes(3));
        $sprava = static fn(string $stranka, array $polia): Odpoved => $p->post($stranka,
            ['csrf_token' => (string) csrf_zo_stranky($p->get($stranka)->telo)] + $polia);
        $o = $sprava('admin/index.php', ['action' => 'create_user', 'username' => $menoBez, 'password' => 'heslo-rozhovor-1', 'role' => 'user', 'full_name' => '']);
        $idBez = preg_match('~<strong>' . $menoBez . '</strong>.*?name="user_id" value="(\d+)"~s', $o->telo, $m) ? $m[1] : '';
        $idRodiny = preg_match('~je-ty">Tvoja</span>.*?name="rodina_id" value="(\d+)"~s', $p->get('admin/rodiny.php')->telo, $m) ? $m[1] : '';
        over($idBez !== '' && $idRodiny !== '', 'Nový člen a vlastná rodina sú v Správe', $o->popis());
        $b = new Prehliadac($adresa);
        $o = $b->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) csrf_zo_stranky($b->get('login.php')->telo),
            'username' => $menoBez, 'password' => 'heslo-rozhovor-1']);
        $o = $b->get('index.php');
        $csrfBez = (string) csrf_zo_stranky($o->telo);
        over(str_contains($o->telo, 'id="rozhovorPrepinac" data-pristup="0"'), 'Bez povolenia je ikona Rozhovoru označená bez prístupu', $o->popis());
        $zobraz = ['nazov' => 'zobraz_recept', 'argumenty' => json_encode(['id' => $receptId])];
        $odmietnuty = static fn(Odpoved $o): bool => ($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'Nemáš prístup');
        $o = akcia($b, $csrfBez, 'rozhovor_token');
        over($odmietnuty($o), 'Bez povolenia appka token nevydá', $o->popis());
        $o = akcia($b, $csrfBez, 'rozhovor_hladaj', $zobraz);
        over($odmietnuty($o), 'Bez povolenia nejdú ani nástroje Rozhovoru', $o->popis());
        $o = $b->post('admin/index.php', ['action' => 'uzivatel_rozhovor', 'csrf_token' => $csrfBez, 'user_id' => $idBez, 'povolit' => '1']);
        over($o->kod === 403, 'Sám si Rozhovor povoliť nemôže', $o->popis());
        $sprava('admin/rodiny.php', ['action' => 'rodina_rozhovor', 'rodina_id' => $idRodiny, 'povolit' => '1']);
        $o = akcia($b, $csrfBez, 'rozhovor_hladaj', $zobraz);
        over(uspech($o), 'Povolenie pre rodinu Rozhovor sprístupní', $o->popis());
        $sprava('admin/rodiny.php', ['action' => 'rodina_rozhovor', 'rodina_id' => $idRodiny, 'povolit' => '']);
        $o = akcia($b, $csrfBez, 'rozhovor_hladaj', $zobraz);
        over($odmietnuty($o), 'Po vypnutí pre rodinu appka znova odmietne', $o->popis());
        $sprava('admin/index.php', ['action' => 'uzivatel_rozhovor', 'user_id' => $idBez, 'povolit' => '1']);
        $o = akcia($b, $csrfBez, 'rozhovor_token');
        over(uspech($o), 'Povolenie pre používateľa Rozhovor sprístupní', $o->popis());
        $sprava('admin/index.php', ['action' => 'uzivatel_rozhovor', 'user_id' => $idBez, 'povolit' => '']);
        $o = akcia($b, $csrfBez, 'rozhovor_token');
        over($odmietnuty($o), 'Po vypnutí pre používateľa appka znova odmietne', $o->popis());

        akcia($p, $csrf, 'rozhovor_token'); // druhý z dvoch povolených
        $o = akcia($p, $csrf, 'rozhovor_token');
        over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'minutý'),
            'Po minutí denného limitu appka ďalší token nevydá', $o->popis());
    } else {
        over(!str_contains($stranka, 'id="rozhovorPrepinac"') && (akcia($p, $csrf, 'rozhovor_token')->json()['success'] ?? null) === false,
            'Bez ROZHOVOR=1 Rozhovor v appke nie je a token sa nevydá');
    }

    akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $receptId]);
    echo "\n" . ($chyby === 0 ? "Všetky kontroly prešli.\n" : "Počet zlyhaných kontrol: $chyby\n");
    exit($chyby === 0 ? 0 : 1);
}

/* ---------------------------------------------------------------------- */
/* 2. Statické súbory                                                      */
/* ---------------------------------------------------------------------- */
echo "\nStatické súbory\n";
foreach (['style.css', 'script.js', 'suroviny.js', 'theme.js', 'webauthn-client.js', 'sw.js', 'offline.html', 'manifest.json'] as $subor) {
    $o = $p->get($subor);
    over($o->kod === 200 && strlen($o->telo) > 0, "$subor sa dá stiahnuť", $o->popis());
}
over(json_decode($p->get('manifest.json')->telo, true) !== null, 'manifest.json je platný JSON');

/* ---------------------------------------------------------------------- */
/* 3. Recepty                                                              */
/* ---------------------------------------------------------------------- */
echo "\nRecepty\n";

$o = akcia($p, 'zly-token', 'get_logs', ['recipe_id' => 1]);
over($o->kod === 403 && ($o->json()['success'] ?? null) === false, 'Akcia s neplatným tokenom sa odmietne', $o->popis());
over(!isset($o->hlavicky['x-recepty-offline']), 'Odpoveď akcie (JSON) nemá značku pre offline');

$nazov = "Kurací vývar test $znacka";
$suroviny = json_encode([
    ['nazov' => 'Múka hladká', 'mnozstvo' => '250', 'jednotka' => 'g', 'poznamka' => ''],
    ['nazov' => "Testovacia surovina $znacka", 'mnozstvo' => '2', 'jednotka' => 'ks', 'poznamka' => 'čerstvá'],
], JSON_UNESCAPED_UNICODE);

$o = akcia($p, $csrf, 'add_recipe', [
    'name' => $nazov, 'category' => 'Polievky', 'prep_time' => '45', 'servings' => '4',
    'ingredients' => "Postup: všetko uvariť.\nŠpeciálne znaky: <b>&\"'", 'url' => 'https://example.com/recept',
    'suroviny_json' => $suroviny, 'photo_date' => $vcera, 'recipe_image' => testovacia_fotka('#c0392b'),
]);
over(uspech($o), 'Pridanie receptu s fotkou a surovinami', $o->popis());
$receptId = (int) ($o->json()['id'] ?? 0);
over($receptId > 0, 'Nový recept dostal číslo', $o->popis());

$o = $p->get('index.php');
$recepty = recepty_zo_stranky($o->telo);
$recept = $recepty[$receptId] ?? null;
over($recept !== null && ($recept['name'] ?? '') === $nazov, 'Recept je v zozname s presným názvom (aj s diakritikou)');
over(!str_contains($o->telo, "<b>&\"'"), 'Špeciálne znaky z poznámok sa na stránke nevypíšu ako HTML');
over(!empty($recept['imagePath']), 'Recept má titulnú fotku', json_encode($recept, JSON_UNESCAPED_UNICODE));
if (!empty($recept['imagePath'])) {
    $foto = $p->get((string) $recept['imagePath']);
    over($foto->kod === 200 && str_starts_with($foto->telo, "\xFF\xD8"), 'Fotka sa uložila na disk a dá sa zobraziť ako JPEG', $foto->popis());
}
if ($plny) {
    over(count($recept['suroviny'] ?? []) === 2, 'Recept má 2 suroviny z číselníka', json_encode($recept['suroviny'] ?? null, JSON_UNESCAPED_UNICODE));
    over((int) ($recept['servings'] ?? 0) === 4, 'Recept má uložený počet porcií');
    over(count($recept['photos'] ?? []) === 1 && ($recept['photos'][0]['date'] ?? '') === $vcera,
        'Fotka je v galérii so zvoleným dátumom', json_encode($recept['photos'] ?? null));
}

$o = akcia($p, $csrf, 'update_recipe', [
    'recipe_id' => $receptId, 'name' => "$nazov upravený", 'category' => 'Polievky', 'prep_time' => '50', 'servings' => '6',
    'ingredients' => 'Upravený postup.', 'suroviny_json' => $suroviny, 'recipe_image' => testovacia_fotka('#27ae60'),
]);
over(uspech($o), 'Úprava receptu s novou fotkou', $o->popis());

$o = akcia($p, $csrf, 'mark_made', ['recipe_id' => $receptId, 'made_date' => $dnes, 'recipe_image' => testovacia_fotka('#2980b9')]);
over(uspech($o), 'Zápis varenia (Uvarené) s fotkou', $o->popis());

$o = akcia($p, $csrf, 'mark_made', ['recipe_id' => $receptId, 'made_date' => '2099-01-01']);
over(uspech($o), 'Zápis varenia s dátumom v budúcnosti sa nezrúti (použije sa dnešok)', $o->popis());

$o = akcia($p, $csrf, 'rate_recipe', ['recipe_id' => $receptId, 'rating' => 5]);
over(uspech($o), 'Hodnotenie receptu 5 hviezdičkami', $o->popis());

$o = akcia($p, $csrf, 'rate_recipe', ['recipe_id' => $receptId, 'rating' => 9]);
over($o->kod === 200 && ($o->json()['success'] ?? null) === false, 'Neplatné hodnotenie sa odmietne', $o->popis());

$o = $p->get('index.php');
$recept = recepty_zo_stranky($o->telo)[$receptId] ?? null;
over(($recept['name'] ?? '') === "$nazov upravený", 'Úprava sa prejavila v zozname');
over(($recept['lastMadeDate'] ?? '') === $dnes, 'Dátum posledného varenia je dnes', json_encode($recept['lastMadeDate'] ?? null));
if ($plny) {
    $fotky = $recept['photos'] ?? [];
    over(count($fotky) === 3, 'Galéria má 3 fotky (pridanie, úprava, varenie)', json_encode($fotky));
    over(($recept['imagePath'] ?? '') === ($fotky[0]['path'] ?? '-'), 'Titulná fotka je najnovšia z galérie');
    over((int) ($recept['servings'] ?? 0) === 6, 'Úprava zmenila počet porcií');
}

$o = akcia($p, $csrf, 'get_logs', ['recipe_id' => $receptId]);
$zaznamy = array_column($o->json()['logs'] ?? [], 'action');
over(uspech($o), 'História receptu sa načíta', $o->popis());
foreach (['created', 'updated', 'made', 'rated'] as $druh) {
    over(in_array($druh, $zaznamy, true), "História obsahuje záznam „{$druh}“", implode(', ', $zaznamy));
}

/* ---------------------------------------------------------------------- */
/* 4. Fotky v galérii                                                      */
/* ---------------------------------------------------------------------- */
echo "\nGaléria fotiek\n";
$fotky = $recept['photos'] ?? [];
if ($plny && count($fotky) >= 2) {
    $najstarsia = end($fotky);
    $o = akcia($p, $csrf, 'delete_photo', ['photo_id' => $najstarsia['id']]);
    over(uspech($o) && count($o->json()['photos'] ?? []) === count($fotky) - 1, 'Admin zmaže jednu fotku z galérie', $o->popis());
    $foto = $p->get((string) $najstarsia['path']);
    over($foto->kod === 404, 'Zmazaná fotka zmizla aj z disku', $foto->popis());
} else {
    $o = akcia($p, $csrf, 'delete_photo', ['photo_id' => 999999]);
    over(nespadla($o), 'Mazanie fotky bez galérie v databáze nespadne', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 5. Nákupný zoznam                                                       */
/* ---------------------------------------------------------------------- */
echo "\nNákupný zoznam\n";
$o = akcia($p, $csrf, 'shopping_get');
if ($plny) {
    over(uspech($o), 'Nákupný zoznam sa načíta', $o->popis());
    $o = akcia($p, $csrf, 'shopping_add_recipe', ['recipe_id' => $receptId, 'servings' => '8']);
    over(uspech($o) && count($o->json()['items'] ?? []) >= 2, 'Suroviny receptu sa pridajú do nákupu', $o->popis());
    $o = akcia($p, $csrf, 'shopping_add_item', ['nazov' => "Toaletný papier $znacka"]);
    $polozky = $o->json()['items'] ?? [];
    over(uspech($o), 'Vlastná položka sa pridá do nákupu', $o->popis());
    $polozka = null;
    foreach ($polozky as $kandidat) {
        if (str_contains((string) ($kandidat['nazov'] ?? ''), $znacka) && str_contains((string) ($kandidat['nazov'] ?? ''), 'Toaletný')) {
            $polozka = $kandidat;
        }
    }
    over($polozka !== null, 'Vlastná položka je v zozname', json_encode($polozky, JSON_UNESCAPED_UNICODE));
    if ($polozka) {
        $o = akcia($p, $csrf, 'shopping_toggle', ['item_id' => $polozka['id'], 'kupene' => '1']);
        over(uspech($o), 'Položka sa dá odškrtnúť', $o->popis());
        $o = akcia($p, $csrf, 'shopping_delete', ['item_id' => $polozka['id']]);
        over(uspech($o), 'Položka sa dá zmazať', $o->popis());
    }
    $o = akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);
    over(uspech($o) && count($o->json()['items'] ?? [1]) === 0, 'Celý zoznam sa dá vymazať', $o->popis());
} else {
    over(nespadla($o), 'Nákupný zoznam nespadne', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 5a. Objednané jedlo (verzia 2.2, tabuľka z migracia-2.2.sql)            */
/* ---------------------------------------------------------------------- */
echo "\nObjednané jedlo\n";
/** Objednávky z odpovede akcie alebo zo stránky (window.APP_OBJEDNAVKY). */
$objednavka = function (array $polozky, int $id): ?array {
    foreach ($polozky as $polozka) {
        if ((int) ($polozka['id'] ?? 0) === $id) {
            return $polozka;
        }
    }
    return null;
};
$stranka = $p->get('index.php')->telo;
$o = akcia($p, $csrf, 'objednavky_get');
// Databáza predchádzajúcej verzie môže tabuľku objednane_jedla už mať (od 2.2) — vtedy sa overí celé.
$objednavkyVDb = $plny || str_contains($stranka, 'id="strankaObjednane"');
if ($objednavkyVDb) {
    over(str_contains($stranka, 'id="strankaObjednane"') && str_contains($stranka, 'id="objednavkaForm"')
        && str_contains($stranka, 'data-stranka="objednane"'),
        'Objednané jedlo je samostatná stránka s formulárom a je v bočnej ponuke');
    // 3.7: štyri dlaždice Recepty, Nákup, Letáky (inak Objednané), Hlas (bez AI Viac); Pridať a Viac sú v hornej lište.
    over((bool) preg_match('~<nav class="spodna-lista[^>]*>.*?data-lista="recepty".*?data-lista="nakup".*?data-lista="(letaky|objednane)".*?data-lista="(hlas|viac)".*?</nav>~s', $stranka),
        'Spodná lišta: Recepty, Nákup, Letáky/Objednané, Hlas/Viac');
    over(str_contains($stranka, 'class="horna-lista') && str_contains($stranka, 'data-otvor="pridat"') && str_contains($stranka, 'data-otvor="viac"'),
        'Horná lišta na telefóne: Pridať a účet (Viac)');
    over(str_contains($stranka, 'onclick="openObjednane()"'), 'Objednané jedlo je dostupné aj z okna Viac');
    over(uspech($o) && is_array($o->json()['polozky'] ?? null), 'Objednávky sa načítajú', $o->popis());

    $o = akcia($p, $csrf, 'objednavka_ulozit', ['sluzba' => 'wolt', 'restauracia' => "  KFC $znacka  ", 'jedlo' => "Bucket\nhranolky",
        'datum' => $vcera, 'cena' => '24,90 €']);
    $kfcId = (int) ($o->json()['id'] ?? 0);
    $kfc = $objednavka($o->json()['polozky'] ?? [], $kfcId);
    over(uspech($o) && $kfc !== null, 'Objednávka sa zapíše', $o->popis());
    over(($kfc['restauracia'] ?? '') === "KFC $znacka" && ($kfc['cena'] ?? null) === 24.9 && ($kfc['datum'] ?? '') === $vcera
        && ($kfc['sluzba'] ?? '') === 'wolt' && ($kfc['jedlo'] ?? '') === "Bucket\nhranolky" && ($kfc['mozeZmazat'] ?? false) === true
        && ($kfc['pridal'] ?? '') === 'Testovací Admin',
        'Uloží sa reštaurácia (orezaná), jedlo, dátum, cena „24,90 €" aj kto ju zapísal', json_encode($kfc, JSON_UNESCAPED_UNICODE));

    $o = akcia($p, $csrf, 'objednavka_ulozit', ['sluzba' => 'neznama', 'jedlo' => "Pizza $znacka", 'datum' => '']);
    $pizzaId = (int) ($o->json()['id'] ?? 0);
    $polozky = $o->json()['polozky'] ?? [];
    $pizza = $objednavka($polozky, $pizzaId);
    over(uspech($o) && ($pizza['datum'] ?? '') === $dnes && ($pizza['sluzba'] ?? '') === 'ine'
        && array_key_exists('cena', $pizza ?? []) && $pizza['cena'] === null,
        'Bez reštaurácie a dátumu sa uloží na dnes, neznáma služba ako Iné', json_encode($pizza, JSON_UNESCAPED_UNICODE));
    over((int) ($polozky[0]['id'] ?? 0) === $pizzaId, 'Najnovšia objednávka je v zozname prvá');

    $o = akcia($p, $csrf, 'objednavka_ulozit', ['sluzba' => 'bolt', 'restauracia' => ' ', 'jedlo' => '']);
    over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'reštauráciu'), 'Prázdna objednávka sa odmietne', $o->popis());
    $zajtra = (new DateTime('+1 day', $tz))->format('Y-m-d');
    $o = akcia($p, $csrf, 'objednavka_ulozit', ['restauracia' => 'Budúcnosť', 'datum' => $zajtra]);
    over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'Dátum'), 'Dátum v budúcnosti sa odmietne', $o->popis());
    $o = akcia($p, $csrf, 'objednavka_ulozit', ['restauracia' => 'Drahá', 'cena' => 'veľa']);
    over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'Cena'), 'Cena, ktorá nie je číslo, sa odmietne', $o->popis());

    $o = akcia($p, $csrf, 'objednavka_ulozit', ['objednavka_id' => $kfcId, 'sluzba' => 'bistro', 'restauracia' => "KFC $znacka",
        'jedlo' => 'Bucket', 'datum' => $vcera, 'cena' => '']);
    $kfc = $objednavka($o->json()['polozky'] ?? [], $kfcId);
    over(uspech($o) && ($kfc['sluzba'] ?? '') === 'bistro' && ($kfc['jedlo'] ?? '') === 'Bucket' && array_key_exists('cena', $kfc ?? [])
        && $kfc['cena'] === null, 'Objednávka sa dá upraviť (aj zmazať cenu)', json_encode($kfc, JSON_UNESCAPED_UNICODE));
    $o = akcia($p, $csrf, 'objednavka_ulozit', ['objednavka_id' => 999999, 'restauracia' => 'Nikde']);
    over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'neexistuje'), 'Úprava neexistujúcej objednávky sa odmietne', $o->popis());

    // Fotka (verzia 2.4, stĺpec foto z migracia-2.4.sql): spracuje sa ako fotka receptu, uloží do uploads/objfood/.
    $fotkyVDb = $plny || str_contains($stranka, 'id="objednavkaFotoPole"');
    $upravKfc = fn(array $polia) => akcia($p, $csrf, 'objednavka_ulozit', $polia + ['objednavka_id' => $kfcId, 'sluzba' => 'bistro',
        'restauracia' => "KFC $znacka", 'jedlo' => 'Bucket', 'datum' => $vcera]);
    $fotkaKfc = fn(Odpoved $o) => (string) ($objednavka($o->json()['polozky'] ?? [], $kfcId)['foto'] ?? '');
    $o = $upravKfc(['foto' => testovacia_fotka('#d04020')]);
    $prvaFotka = $fotkaKfc($o);
    $poslednaFotka = '';
    if ($fotkyVDb) {
        over(str_contains($stranka, 'id="objednavkaFotoPole"') && str_contains($stranka, 'id="objednavkaFotoKamera"'),
            'Formulár objednávky ponúka fotku (odfotiť aj z galérie)');
        over(uspech($o) && str_starts_with($prvaFotka, 'uploads/objfood/objfood_') && str_ends_with($prvaFotka, '.jpg'),
            'Fotka objednávky sa uloží do uploads/objfood/ (priečinok si appka vytvorí sama)', $o->popis() . ' foto=' . $prvaFotka);
        $f = $p->get($prvaFotka);
        over($f->kod === 200 && str_starts_with($f->telo, "\xFF\xD8"), 'Fotka objednávky sa dá otvoriť a je to JPEG', "HTTP {$f->kod}");

        $o = $upravKfc(['foto' => testovacia_fotka('#2040d0')]);
        $druhaFotka = $fotkaKfc($o);
        over(uspech($o) && str_starts_with($druhaFotka, 'uploads/objfood/') && $druhaFotka !== $prvaFotka && $p->get($prvaFotka)->kod === 404,
            'Nová fotka nahradí starú a stará sa zmaže z disku', $o->popis());
        $o = $upravKfc(['cena' => '9,90']);
        over(uspech($o) && $fotkaKfc($o) === $druhaFotka, 'Úprava bez novej fotky fotku ponechá', $o->popis());
        $o = $upravKfc(['odstranit_foto' => '1']);
        over(uspech($o) && $fotkaKfc($o) === '' && $p->get($druhaFotka)->kod === 404, 'Fotka sa dá odstrániť (zmaže sa aj z disku)', $o->popis());

        $text = tempnam(sys_get_temp_dir(), 'recepty-text-');
        file_put_contents($text, 'toto nie je obrázok');
        $o = $upravKfc(['foto' => new CURLFile($text, 'image/jpeg', 'fotka.jpg')]);
        over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'obrázok'), 'Súbor, ktorý nie je obrázok, sa odmietne', $o->popis());

        $o = $upravKfc(['foto' => testovacia_fotka('#20a040')]);
        $poslednaFotka = $fotkaKfc($o);
    } else {
        over(uspech($o) && $prvaFotka === '', 'Bez migrácie 2.4 sa objednávka uloží, fotka sa len nezapíše', $o->popis());
        over(!str_contains($stranka, 'id="objednavkaFotoPole"'), 'Bez migrácie 2.4 formulár fotku neponúka');
    }

    // Náhľad a hodnotenie (verzia 2.5, tabuľka objednavky_hodnotenia z migracia-2.5.sql).
    over(str_contains($stranka, 'data-cast="nahlad"') && str_contains($stranka, 'id="nahladUpravit"') && str_contains($stranka, 'id="nahladZmazat"'),
        'Objednávka má náhľad ako recept (s tlačidlami Upraviť a Zmazať)');
    $hodnoteniaVDb = $plny || str_contains($stranka, 'id="nahladHodnotenie"');
    $o = akcia($p, $csrf, 'objednavka_hodnotit', ['objednavka_id' => $kfcId, 'hodnotenie' => '4']);
    if ($hodnoteniaVDb) {
        $kfc = $objednavka($o->json()['polozky'] ?? [], $kfcId);
        over(uspech($o) && ($kfc['mojeHodnotenie'] ?? 0) === 4 && ($kfc['hodnotenie']['pocet'] ?? 0) === 1
            && ($kfc['hodnotenie']['priemer'] ?? 0) == 4, 'Objednávka sa dá ohodnotiť hviezdičkami', $o->popis());
        $o = akcia($p, $csrf, 'objednavka_hodnotit', ['objednavka_id' => $kfcId, 'hodnotenie' => '5']);
        $kfc = $objednavka($o->json()['polozky'] ?? [], $kfcId);
        over(uspech($o) && ($kfc['mojeHodnotenie'] ?? 0) === 5 && ($kfc['hodnotenie']['pocet'] ?? 0) === 1,
            'Nové hodnotenie toho istého človeka prepíše staré (jeden hlas)', json_encode($kfc['hodnotenie'] ?? null));
        $o = akcia($p, $csrf, 'objednavka_hodnotit', ['objednavka_id' => $kfcId, 'hodnotenie' => '9']);
        over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'Neplatné'), 'Hodnotenie mimo 1 až 5 sa odmietne', $o->popis());
        $o = akcia($p, $csrf, 'objednavka_hodnotit', ['objednavka_id' => 999999, 'hodnotenie' => '3']);
        over(nespadla($o) && str_contains((string) ($o->json()['error'] ?? ''), 'neexistuje'), 'Hodnotenie neexistujúcej objednávky sa odmietne', $o->popis());
        over(str_contains($stranka, 'id="nahladHodnotenie"'), 'Náhľad objednávky má hviezdičky');
    } else {
        over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Bez migrácie 2.5 sa hodnotenie odmietne, appka nespadne', $o->popis());
        over(!str_contains($stranka, 'id="nahladHodnotenie"'), 'Bez migrácie 2.5 náhľad hviezdičky neukazuje');
    }

    $stranka = $p->get('index.php')->telo;
    $zoStranky = preg_match('/window\.APP_OBJEDNAVKY = (.*?);\n/', $stranka, $m) ? json_decode($m[1], true) : null;
    over(is_array($zoStranky) && $objednavka($zoStranky, $kfcId) !== null, 'Objednávky sú priamo v stránke (pre pozretie bez internetu)');

    $o = akcia($p, $csrf, 'objednavka_zmazat', ['objednavka_id' => $kfcId]);
    over(uspech($o) && $objednavka($o->json()['polozky'] ?? [], $kfcId) === null, 'Objednávka sa dá zmazať', $o->popis());
    if ($fotkyVDb) {
        over($poslednaFotka !== '' && $p->get($poslednaFotka)->kod === 404, 'So zmazanou objednávkou sa zmaže aj jej fotka', $poslednaFotka);
    }
    akcia($p, $csrf, 'objednavka_zmazat', ['objednavka_id' => $pizzaId]);
    $o = akcia($p, $csrf, 'objednavka_zmazat', ['objednavka_id' => $kfcId]);
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Druhé zmazanie tej istej objednávky sa odmietne a nespadne', $o->popis());
    $o = $p->post('index.php', ['action' => 'objednavka_ulozit', 'csrf_token' => 'zly', 'restauracia' => 'Bez tokenu']);
    over($o->kod === 403, 'Zápis objednávky s neplatným tokenom sa odmietne', $o->popis());
} else {
    over(!str_contains($stranka, 'id="strankaObjednane"') && !str_contains($stranka, 'data-lista="objednane"')
        && !str_contains($stranka, 'data-stranka="objednane"'),
        'Bez migrácie sa Objednané jedlo v ponuke ani v lište neukáže');
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Bez migrácie načítanie objednávok nespadne', $o->popis());
    $o = akcia($p, $csrf, 'objednavka_ulozit', ['restauracia' => "KFC $znacka"]);
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Bez migrácie sa objednávka nezapíše, appka nespadne', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 5a2. Tip na dnešný obed z kuchárskych webov (3.24, letáky sú zrušené)   */
/* ---------------------------------------------------------------------- */
echo "\nTip na obed z webov\n";
$stranka = $p->get('index.php')->telo;
over(!str_contains($stranka, 'id="strankaLetaky"') && !str_contains($stranka, 'openLetaky()') && !str_contains($stranka, 'data-stranka="letaky"'),
    'Letáky nie sú v ponuke ani ako stránka (3.24)');
$o = akcia($p, $csrf, 'web_tip_priprav');
over(uspech($o) && ($o->json()['nove'] ?? null) === 0, 'Príprava tipov na obed bez kľúča k AI nič nehľadá a nespadne', $o->popis());
$o = akcia($p, $csrf, 'web_do_nakupu', ['url' => 'https://zly-web.sk/recept']);
over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Do nákupu: recept z iného webu sa neotvorí', $o->popis());
$o = akcia($p, $csrf, 'web_recept', ['url' => 'https://zly-web.sk/recept']);
over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Uložiť do appky: recept z iného webu sa neotvorí (3.9)', $o->popis());
$o = $p->get('index.php?tip=5');
over($o->kod === 200 && bez_chyby($o) && !str_contains($o->telo, 'APP_OPEN_TIP'), 'Starý odkaz z upozornenia na tip (index.php?tip=ID) otvorí len appku', $o->popis());

/* ---------------------------------------------------------------------- */
/* 5b. Recept z fotky (AI, verzia 1.8) — test nemá kľúč k AI, funkcia musí  */
/*     byť vypnutá, nič neukázať a pri pokuse nespadnúť.                     */
/* ---------------------------------------------------------------------- */
echo "\nRecept z fotky (AI)\n";
$stranka = $p->get('index.php')->telo;
over(!str_contains($stranka, 'id="aiModal"') && !str_contains($stranka, 'id="aiVyplnitWrap"'),
    'Bez kľúča k AI nie je sprievodca ani tlačidlo Vyplniť z fotky');
over(str_contains($stranka, 'window.APP_AI = false'), 'Stránka vie, že AI je vypnutá');
$o = akcia($p, $csrf, 'ai_rozpoznaj', ['fotka' => testovacia_fotka('#c08040')]);
over(nespadla($o) && ($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'kľúč'),
    'Rozpoznanie bez kľúča sa odmietne a nespadne', $o->popis());

/* ---------------------------------------------------------------------- */
/* 5c. Formulár receptu (verzia 1.9) — na telefóne sprievodca v troch       */
/*     krokoch, ale stále jeden formulár so všetkými poliami (PC ho má celý). */
/* ---------------------------------------------------------------------- */
echo "\nFormulár receptu\n";
$formular = '';
if (preg_match('~<form id="recipeForm".*?</form>~s', $stranka, $m)) {
    $formular = $m[0];
}
over($formular !== '', 'Stránka obsahuje formulár receptu');
$chybajuce = [];
foreach (['name="name"', 'name="category"', 'name="prep_time"', 'name="url"', 'name="ingredients"', 'name="recipe_image"', 'name="last_made_date"', 'id="recipeFormSubmit"'] as $pole) {
    if (!str_contains($formular, $pole)) {
        $chybajuce[] = $pole;
    }
}
if ($plny) {
    foreach (['name="suroviny_json"', 'name="servings"', 'id="recipeImageKamera"'] as $pole) {
        if (!str_contains($formular, $pole)) {
            $chybajuce[] = $pole;
        }
    }
}
over(!$chybajuce, 'Formulár má všetky polia', implode(', ', $chybajuce));
preg_match_all('~class="formular-krok" data-krok="(\d)" data-nadpis="([^"]+)"~', $formular, $kroky);
over($kroky[1] === ['1', '2', '3'], 'Sprievodca má tri kroky: ' . implode(' → ', $kroky[2]), implode(',', $kroky[1]));
over(str_contains($formular, 'id="recipeKrokDalej"') && str_contains($formular, 'class="formular-cip"'),
    'Sprievodca má tlačidlo Ďalej a kategórie ako tlačidlá');

/* 5d. Rozloženie na PC (verzia 2.0): bočná ponuka so všetkými akciami, náhľad receptu s akciami. */
echo "\nRozloženie na PC\n";
$ponuka = '';
if (preg_match('~<nav class="app-bocna.*?</nav>~s', $stranka, $m)) {
    $ponuka = $m[0];
}
$chybajuce = [];
foreach (['openRecipeModal()', 'id="themeToggle"', 'enablePushNotifications()', 'setupPasskeyFromApp()', 'href="logout.php"', 'href="admin/index.php"'] as $akcia) {
    if (!str_contains($ponuka, $akcia)) {
        $chybajuce[] = $akcia;
    }
}
if ($plny && !str_contains($ponuka, 'openShoppingModal()')) {
    $chybajuce[] = 'openShoppingModal()';
}
over($ponuka !== '' && !$chybajuce, 'Bočná ponuka má všetky akcie (pridať, nákup, motív, upozornenia, odtlačok, správa, odhlásiť)', implode(', ', $chybajuce));
$chybajuce = [];
foreach (['id="viewPcUpravit"', 'id="viewPcHistoria"', 'id="viewPcZdielat"', 'id="viewPcZmazat"', 'id="viewPcUvarene"', 'id="recipeSortSelect"', 'id="receptyPocet"'] as $prvok) {
    if (!str_contains($stranka, $prvok)) {
        $chybajuce[] = $prvok;
    }
}
over(!$chybajuce, 'Náhľad receptu má akcie s popisom, zoradenie a počet receptov', implode(', ', $chybajuce));

/* ---------------------------------------------------------------------- */
/* 5d. AI asistent cez MCP (verzia 2.6, tabuľka z migracia-2.6.sql) —       */
/*     adresa z appky, asistent sa pripojí, hľadá, pridá recept, zapíše     */
/*     varenie; zrušená adresa už nefunguje. Bez migrácie nič nespadne.    */
/* ---------------------------------------------------------------------- */
echo "\nAI asistent (MCP)\n";
$asistent = new Prehliadac($adresa); // ako Claude: bez cookies appky, len s adresou
/** Jedna správa JSON-RPC na mcp.php. */
$mcp = static function (string $kluc, string $metoda, array $parametre = [], ?int $id = 1) use ($asistent): Odpoved {
    $sprava = ['jsonrpc' => '2.0', 'method' => $metoda] + ($parametre ? ['params' => $parametre] : []);
    if ($id !== null) {
        $sprava['id'] = $id;
    }
    return $asistent->postJson('mcp.php?kluc=' . $kluc, $sprava);
};
$stranka = $p->get('index.php')->telo;
$o = $asistent->get('mcp.php');
over($o->kod === 405 && isset($o->json()['error']), 'mcp.php otvorený v prehliadači (GET) odpovie 405 a JSON', $o->popis());

// Tabuľka ai_pripojenia je od 2.6. Databáza „predchádzajúcej verzie" ju môže už mať (keď je vydaná 2.6
// a testuje sa novšia verzia) — vtedy sa overí celé pripojenie, inak len to, že bez nej nič nespadne.
$mcpVDatabaze = str_contains($stranka, 'id="aiAsistentModal"');
if ($plny) {
    over($mcpVDatabaze && str_contains($stranka, 'onclick="openAiAsistent()"'), 'Nastavenia ponúkajú pripojenie k Claude (okno aj tlačidlo)');
}
if ($mcpVDatabaze) {
    $o = akcia($p, $csrf, 'ai_pripojenie_vytvor', ['nazov' => "Claude test $znacka"]);
    $adresaMcp = (string) ($o->json()['adresa'] ?? '');
    over(uspech($o) && preg_match('~/mcp\.php\?kluc=([a-f0-9]{48})$~', $adresaMcp, $m) === 1, 'Vytvorenie adresy pre asistenta', $o->popis());
    $kluc = $m[1] ?? '';
    $pripojenia = $o->json()['pripojenia'] ?? [];
    over(in_array("Claude test $znacka", array_column($pripojenia, 'nazov'), true) && !str_contains(json_encode($pripojenia), $kluc),
        'Pripojenie je v zozname a kľúč sa v zozname neukazuje');
    $o = akcia($p, 'zly-token', 'ai_pripojenie_vytvor', ['nazov' => 'Bez tokenu']);
    over($o->kod === 403, 'Vytvorenie adresy s neplatným tokenom sa odmietne', $o->popis());

    $o = $mcp($kluc, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => new stdClass(),
        'clientInfo' => ['name' => 'smoke-test', 'version' => '1']]);
    $init = $o->json()['result'] ?? [];
    over($o->kod === 200 && ($init['protocolVersion'] ?? '') === '2025-06-18' && isset($init['capabilities']['tools']),
        'Asistent sa pripojí (initialize, verzia protokolu podľa klienta)', $o->popis());
    over(str_contains((string) ($init['instructions'] ?? ''), 'Testovací') || str_contains((string) ($init['instructions'] ?? ''), $meno),
        'Pokyny pre asistenta obsahujú meno používateľa');
    $o = $mcp($kluc, 'notifications/initialized', [], null);
    over($o->kod === 202 && trim($o->telo) === '', 'Oznámenie (bez id) dostane 202 bez odpovede', $o->popis());
    $o = $mcp($kluc, 'tools/list');
    $nastroje = array_column($o->json()['result']['tools'] ?? [], 'name');
    over(!array_diff(['najdi_recepty', 'zobraz_recept', 'pridaj_recept', 'zapis_varenie', 'pridaj_do_nakupu', 'zobraz_nakup'], $nastroje),
        'Asistent vidí všetky nástroje', implode(', ', $nastroje));

    $volaj = static fn(string $nastroj, array $argumenty) => $mcp($kluc, 'tools/call', ['name' => $nastroj, 'arguments' => $argumenty]);
    over(!in_array('akcie_v_letakoch', $nastroje, true), 'Nástroj akcie_v_letakoch je preč (3.24: letáky zrušené)');
    if (in_array('recept_z_webu', $nastroje, true)) { // 3.9: recepty z kuchárskych webov
        over(in_array('hladaj_na_webe', $nastroje, true), 'Asistent má nástroje na recepty z kuchárskych webov');
        $o = $volaj('recept_z_webu', ['url' => 'https://zly-web.sk/recept/gulas']);
        over(($o->json()['result']['isError'] ?? false) === true && str_contains((string) ($o->json()['result']['content'][0]['text'] ?? ''), 'Varecha.sk'),
            'Recept z iného webu asistent neotvorí', $o->popis());
    }
    $vysledok = static fn(Odpoved $o): array => $o->json()['result'] ?? [];

    $nazovMcp = "Bábovka od asistenta $znacka";
    $o = $volaj('pridaj_recept', [
        'nazov' => $nazovMcp, 'kategoria' => 'dezerty a pecenie', 'porcie' => 8, 'cas_pripravy' => 60,
        'postup' => "1. Vymiešaj.\n2. Upeč.",
        'suroviny' => [
            ['nazov' => 'hladká múka', 'mnozstvo' => 300, 'jednotka' => 'g'],   // poradie slov → Múka hladká
            ['nazov' => 'Kakao', 'mnozstvo' => 2, 'jednotka' => 'pl'],         // malé písmená v jednotke → PL
            ['nazov' => 'Mlieko', 'mnozstvo' => 1, 'jednotka' => 'hrnček'],    // neznáma jednotka → poznámka
            ['nazov' => "Asistentova surovina $znacka", 'mnozstvo' => 1, 'jednotka' => 'ks'],
        ],
    ]);
    $r = $vysledok($o);
    $mcpId = (int) ($r['structuredContent']['id'] ?? 0);
    over($o->kod === 200 && ($r['isError'] ?? true) === false && $mcpId > 0, 'Asistent pridá recept', $o->popis());
    over(in_array('Hladká múka → Múka hladká', $r['structuredContent']['naparovane_suroviny'] ?? [], true),
        'Surovina s iným poradím slov sa napáruje na číselník', json_encode($r['structuredContent'] ?? null, JSON_UNESCAPED_UNICODE));
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$mcpId] ?? null;
    over(($recept['name'] ?? '') === $nazovMcp && ($recept['category'] ?? '') === 'Dezerty' && (int) ($recept['servings'] ?? 0) === 8,
        'Recept od asistenta je v appke s kategóriou a porciami', json_encode($recept, JSON_UNESCAPED_UNICODE));
    $surovinyMcp = array_column($recept['suroviny'] ?? [], null, 'nazov');
    over(($surovinyMcp['Kakao']['jednotka'] ?? '') === 'PL' && ($surovinyMcp['Mlieko']['poznamka'] ?? '') === 'hrnček' && isset($surovinyMcp['Múka hladká']),
        'Jednotky sa opravia (pl → PL, hrnček do poznámky)', json_encode($recept['suroviny'] ?? null, JSON_UNESCAPED_UNICODE));
    $o = akcia($p, $csrf, 'get_logs', ['recipe_id' => $mcpId]);
    over(str_contains($o->telo, "Claude test $znacka"), 'V histórii receptu je, že ho pridal asistent', $o->popis());

    $o = $volaj('pridaj_recept', ['nazov' => mb_strtoupper($nazovMcp)]);
    over(($vysledok($o)['isError'] ?? false) === true && !isset(recepty_zo_stranky($p->get('index.php')->telo)[$mcpId + 1]),
        'Rovnaký recept druhýkrát sa neuloží (ochrana pred zdvojením)', $o->popis());
    $o = $volaj('najdi_recepty', ['dotaz' => "babovka asistenta $znacka"]);
    over(($vysledok($o)['structuredContent']['recepty'][0]['id'] ?? 0) === $mcpId, 'Asistent nájde recept bez diakritiky', $o->popis());
    // 2.9: v inom páde („bábovku") aj s preklepom („babofku" — vtedy appka povie, že je to podobný recept).
    $o = $volaj('najdi_recepty', ['dotaz' => "bábovku od asistenta $znacka"]);
    over(($vysledok($o)['structuredContent']['recepty'][0]['id'] ?? 0) === $mcpId && ($vysledok($o)['structuredContent']['podobne'] ?? null) === false,
        'Asistent nájde recept aj v inom páde („bábovku")', $o->popis());
    $o = $volaj('najdi_recepty', ['dotaz' => "babofku od asistenta $znacka"]);
    over(($vysledok($o)['structuredContent']['recepty'][0]['id'] ?? 0) === $mcpId && ($vysledok($o)['structuredContent']['podobne'] ?? null) === true
        && str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), 'podobný'),
        'S preklepom asistent ponúkne podobný recept', $o->popis());
    $o = $volaj('zobraz_recept', ['id' => $mcpId]);
    over(str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), '300 g Múka hladká'), 'Asistent zobrazí recept so surovinami', $o->popis());

    // 3.4: úprava receptu — najprv len prehľad, uloží sa až s potvrdene
    $nazovUprava = "Guláš na úpravu $znacka";
    $o = $volaj('pridaj_recept', ['nazov' => $nazovUprava, 'porcie' => 4, 'postup' => "1. Opeč cibuľu.\n2. Duste.", 'suroviny' => [
        ['nazov' => 'Cibuľa', 'mnozstvo' => 2, 'jednotka' => 'ks'],
        ['nazov' => 'Paprika mletá sladká', 'mnozstvo' => 2, 'jednotka' => 'PL'],
        ['nazov' => "Hovädzie $znacka", 'mnozstvo' => 800, 'jednotka' => 'g'],
    ]]);
    $upravaId = (int) ($vysledok($o)['structuredContent']['id'] ?? 0);
    over($upravaId > 0, 'Recept na úpravu sa pridá', $o->popis());
    $zmeny = ['id' => $upravaId, 'suroviny_zmenit' => [['nazov' => 'cibula', 'mnozstvo' => 3]],
        'suroviny_pridat' => [['nazov' => 'Rasca', 'mnozstvo' => 1, 'jednotka' => 'ČL']], 'suroviny_odobrat' => ['paprika mleta'],
        'postup_doplnit' => '3. Podávaj s chlebom.'];
    $o = $volaj('uprav_recept', $zmeny);
    $text = (string) ($vysledok($o)['content'][0]['text'] ?? '');
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$upravaId] ?? [];
    over(($vysledok($o)['isError'] ?? true) === false && ($vysledok($o)['structuredContent']['ulozene'] ?? null) === false
        && str_contains($text, '2 ks Cibuľa → 3 ks Cibuľa') && str_contains($text, 'Pridať: 1 ČL Rasca') && str_contains($text, 'Odobrať: 2 PL Paprika mletá sladká')
        && count($recept['suroviny'] ?? []) === 3,
        'Úprava receptu bez potvrdenia ukáže zmeny (pred → po) a nič neuloží', $o->popis());
    $o = $volaj('uprav_recept', $zmeny + ['potvrdene' => true]);
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$upravaId] ?? [];
    $sur = array_column($recept['suroviny'] ?? [], null, 'nazov');
    over(($vysledok($o)['structuredContent']['ulozene'] ?? null) === true && (float) ($sur['Cibuľa']['mnozstvo'] ?? 0) === 3.0
        && isset($sur['Rasca']) && !isset($sur['Paprika mletá sladká']) && str_contains((string) ($recept['ingredients'] ?? ''), '3. Podávaj s chlebom.'),
        'Po potvrdení sa úprava uloží (zmena množstva, pridanie, odobratie, krok postupu)', json_encode($recept, JSON_UNESCAPED_UNICODE));
    $o = akcia($p, $csrf, 'get_logs', ['recipe_id' => $upravaId]);
    over(str_contains($o->telo, 'Upraven') && str_contains($o->telo, '3 ks Cibu'), 'V histórii receptu je úprava cez asistenta aj so zmenami', $o->popis());
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'porcie' => 8, 'prepocitat_mnozstva' => true, 'nazov' => "Guláš veľký $znacka", 'potvrdene' => true]);
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$upravaId] ?? [];
    $sur = array_column($recept['suroviny'] ?? [], null, 'nazov');
    over((int) ($recept['servings'] ?? 0) === 8 && (float) ($sur['Cibuľa']['mnozstvo'] ?? 0) === 6.0 && ($recept['name'] ?? '') === "Guláš veľký $znacka",
        'Zmena porcií s prepočtom množstiev a premenovanie', json_encode($recept, JSON_UNESCAPED_UNICODE));
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'suroviny_odobrat' => ['Banány'], 'potvrdene' => true]);
    over(($vysledok($o)['isError'] ?? false) === true && str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), 'Suroviny receptu:'),
        'Surovina, ktorá v recepte nie je, sa neodoberie (asistent dostane zoznam surovín)', $o->popis());
    // 4.5: dlhý postup sa neoreže
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'postup' => str_repeat('a', 6000) . ' KONIEC1', 'potvrdene' => true]);
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'postup_doplnit' => 'KONIEC2', 'potvrdene' => true]);
    $postup = (string) (recepty_zo_stranky($p->get('index.php')->telo)[$upravaId]['ingredients'] ?? '');
    over(str_contains($postup, "KONIEC1\nKONIEC2"), 'Pri doplnení dlhého postupu ostane jeho koniec', $o->popis());
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'postup_doplnit' => str_repeat('b', 15000), 'potvrdene' => true]);
    over(($vysledok($o)['isError'] ?? false) === true
        && (string) (recepty_zo_stranky($p->get('index.php')->telo)[$upravaId]['ingredients'] ?? '') === $postup,
        'Príliš dlhý postup sa odmietne a recept ostane', $o->popis());
    $o = $volaj('uprav_recept', ['id' => $upravaId, 'nazov' => $nazovMcp]);
    over(($vysledok($o)['isError'] ?? false) === true, 'Premenovanie na názov iného receptu sa odmietne', $o->popis());
    $o = $volaj('uprav_recept', ['id' => $upravaId]);
    over(($vysledok($o)['isError'] ?? false) === true, 'Úprava bez zmien sa odmietne', $o->popis());
    $o = $volaj('zapis_varenie', ['id' => $mcpId, 'datum' => $vcera]);
    over(($vysledok($o)['isError'] ?? true) === false
        && (recepty_zo_stranky($p->get('index.php')->telo)[$mcpId]['lastMadeDate'] ?? '') === $vcera, 'Asistent zapíše varenie', $o->popis());
    $o = $volaj('zapis_varenie', ['id' => $mcpId, 'datum' => '2099-01-01']);
    over(($vysledok($o)['isError'] ?? false) === true, 'Varenie v budúcnosti asistent nezapíše', $o->popis());
    // 3.3: história varení, čo sme varili v období, hodnotenie
    $predvcerom = date('Y-m-d', strtotime('-2 days'));
    $volaj('zapis_varenie', ['id' => $mcpId, 'datum' => $predvcerom]);
    $o = $volaj('historia_receptu', ['id' => $mcpId]);
    $h = $vysledok($o)['structuredContent'] ?? [];
    over(($h['pocet_vareni'] ?? 0) === 2 && array_column($h['varenia'] ?? [], 'datum') === [$vcera, $predvcerom]
        && str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), 'Varené 2 krát'),
        'História receptu: všetky varenia od najnovšieho aj s menom', $o->popis());
    $o = $volaj('co_sme_varili', ['od' => $predvcerom, 'do' => $vcera]);
    over(in_array($mcpId, array_column($vysledok($o)['structuredContent']['varenia'] ?? [], 'recept_id'), true)
        && str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), $nazovMcp), 'Čo sme varili v období', $o->popis());
    $o = $volaj('co_sme_varili', ['od' => '2001-01-01', 'do' => '2001-01-07']);
    over(($vysledok($o)['structuredContent']['varenia'] ?? null) === [] && str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), 'žiadne varenie'),
        'Obdobie bez varenia asistent povie', $o->popis());
    $o = $volaj('ohodnot_recept', ['id' => $mcpId, 'hodnotenie' => 4]);
    over(($vysledok($o)['isError'] ?? true) === false && (float) ($vysledok($o)['structuredContent']['priemer'] ?? 0) === 4.0,
        'Asistent ohodnotí recept', $o->popis());
    $o = $volaj('ohodnot_recept', ['id' => $mcpId, 'hodnotenie' => 7]);
    over(($vysledok($o)['isError'] ?? false) === true, 'Hodnotenie mimo 1–5 sa odmietne', $o->popis());
    $o = $volaj('historia_receptu', ['id' => $mcpId]);
    over(str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), 'priemer 4 z 5'), 'História receptu obsahuje hodnotenie po menách', $o->popis());
    // Varenie zapísané omylom a v recepte opravené na skorší dátum sa v histórii neukáže.
    $o = akcia($p, $csrf, 'update_recipe', ['recipe_id' => $mcpId, 'name' => $nazovMcp, 'category' => 'Dezerty', 'prep_time' => '60',
        'servings' => '8', 'ingredients' => "1. Vymiešaj.\n2. Upeč.", 'last_made_date' => $predvcerom]);
    $o = $volaj('historia_receptu', ['id' => $mcpId]);
    over(uspech(akcia($p, $csrf, 'get_logs', ['recipe_id' => $mcpId]))
        && array_column($vysledok($o)['structuredContent']['varenia'] ?? [], 'datum') === [$predvcerom],
        'Varenie opravené v recepte na skorší dátum sa v histórii neukáže', $o->popis());
    // 3.25: budúci alebo neplatný dátum posledného varenia sa odmietne (predtým chyba databázy)
    foreach ([(new DateTime('tomorrow', new DateTimeZone('Europe/Bratislava')))->format('Y-m-d'), '2025-02-30'] as $zlyDatum) {
        $o = akcia($p, $csrf, 'update_recipe', ['recipe_id' => $mcpId, 'name' => $nazovMcp, 'category' => 'Dezerty', 'prep_time' => '60',
            'servings' => '8', 'ingredients' => "1. Vymiešaj.\n2. Upeč.", 'last_made_date' => $zlyDatum]);
        over(nespadla($o) && ($o->json()['success'] ?? null) === false, "Dátum posledného varenia $zlyDatum sa odmietne", $o->popis());
    }

    $o = $volaj('pridaj_do_nakupu', ['id' => $mcpId, 'porcie' => 4]);
    over(($vysledok($o)['structuredContent']['pridane'] ?? 0) === 4, 'Asistent pridá suroviny do nákupu', $o->popis());
    $o = $volaj('zobraz_nakup', []);
    over(str_contains((string) ($vysledok($o)['content'][0]['text'] ?? ''), '150 g Múka hladká'), 'Asistent vidí nákup s prepočítaným množstvom', $o->popis());
    // 2.9.3: suroviny z kuchárky do nákupu bez uloženia receptu.
    $pocetReceptov = count(recepty_zo_stranky($p->get('index.php')->telo));
    $o = $volaj('pridaj_do_nakupu', ['jedlo' => "Zemiakové placky $znacka", 'suroviny' => [
        ['nazov' => 'hladká múka', 'mnozstvo' => 200, 'jednotka' => 'g'], ['nazov' => "Zemiaky $znacka", 'mnozstvo' => 1, 'jednotka' => 'kg'],
    ]]);
    over(($vysledok($o)['structuredContent']['pridane'] ?? 0) === 2 && in_array('Múka hladká', $vysledok($o)['structuredContent']['polozky'] ?? [], true)
        && count(recepty_zo_stranky($p->get('index.php')->telo)) === $pocetReceptov,
        'Asistent pridá suroviny z kuchárky do nákupu bez uloženia receptu', $o->popis());
    $nakupText = (string) ($vysledok($volaj('zobraz_nakup', []))['content'][0]['text'] ?? '');
    over(str_contains($nakupText, '350 g Múka hladká') && str_contains($nakupText, "Zemiaky $znacka"),
        'Suroviny bez receptu sú v nákupe a zlúčia sa s rovnakými', $nakupText);
    $o = $volaj('pridaj_do_nakupu', []);
    over(($vysledok($o)['isError'] ?? false) === true, 'Bez receptu aj bez surovín asistent nič nepridá', $o->popis());
    $o = $mcp($kluc, 'tools/call', ['name' => 'zmaz_vsetko', 'arguments' => []]);
    over(($o->json()['error']['code'] ?? 0) === -32602, 'Neznámy nástroj sa odmietne', $o->popis());
    akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);

    $o = $mcp(str_repeat('0', 48), 'tools/list');
    over($o->kod === 403 && isset($o->json()['error']), 'Neplatná adresa sa odmietne (403)', $o->popis());
    $idPripojenia = 0;
    foreach (akcia($p, $csrf, 'ai_pripojenia_get')->json()['pripojenia'] ?? [] as $pr) {
        if ($pr['nazov'] === "Claude test $znacka") {
            $idPripojenia = (int) $pr['id'];
            over(!empty($pr['pouzite']), 'Pri pripojení sa ukazuje, kedy bolo naposledy použité');
        }
    }
    $o = akcia($p, $csrf, 'ai_pripojenie_zrus', ['pripojenie_id' => $idPripojenia]);
    over(uspech($o) && !in_array($idPripojenia, array_column($o->json()['pripojenia'] ?? [], 'id'), true), 'Zrušenie pripojenia', $o->popis());
    $o = $mcp($kluc, 'tools/list');
    over($o->kod === 403, 'Zrušená adresa už nefunguje', $o->popis());
    foreach (akcia($p, $csrf, 'ai_pripojenia_get')->json()['pripojenia'] ?? [] as $pr) {
        akcia($p, $csrf, 'ai_pripojenie_zrus', ['pripojenie_id' => $pr['id']]);
    }
    akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $mcpId]);
} else {
    info('Databáza nemá tabuľku ai_pripojenia (migrácia 2.6), overí sa, že bez nej nič nespadne');
    over(!str_contains($stranka, 'onclick="openAiAsistent()"'), 'Bez migrácie 2.6 sa pripojenie k Claude v nastaveniach neukáže');
    $o = akcia($p, $csrf, 'ai_pripojenie_vytvor', ['nazov' => 'Claude']);
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Vytvorenie adresy bez migrácie sa odmietne a nespadne', $o->popis());
    $o = $mcp(str_repeat('0', 48), 'tools/list');
    over($o->kod === 503 && isset($o->json()['error']), 'mcp.php bez migrácie odpovie 503 a JSON', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 5d2. Zmeny (verzia 3.7.1) — prehľad vydaní v Správe, len pre admina.     */
/* ---------------------------------------------------------------------- */
echo "\nZmeny\n";
$o = $p->get('admin/zmeny.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Prehľad všetkých vydaní'), 'Stránka Zmeny sa otvorí', $o->popis());
over(str_contains($o->telo, 'href="index.php"') && str_contains($o->telo, '../theme.js'), 'Zmeny majú cestu späť do Správy a spoločný motív');
// Vydania sú z testy/zmeny-vydania.json (ZMENY_ZDROJ), nie z GitHubu.
// Text na hľadanie (data-search) obsahuje celý release, preto ho pri kontrole zobrazenia vynecháme.
// Vynecháme aj skripty (komentáre /** … */ a údaje na obrázky).
$zmenyBezHladania = (string) preg_replace(['~ data-search="[^"]*"~', '~<script\b.*?</script>~s'], '', $o->telo);
over(str_contains($o->telo, 'Generácia 3.x') && str_contains($o->telo, 'Generácia 1.x') && str_contains($o->telo, 'data-tab="v3"'), 'Zmeny delia vydania podľa generácií');
over(str_contains($o->telo, '>V3.7.0<') && str_contains($o->telo, 'Najnovšie') && str_contains($o->telo, 'Technické poznámky'), 'Najnovšie vydanie je zvýraznené aj s technickými poznámkami');
over(str_contains($o->telo, 'sql/migracia-3.6.sql') && str_contains($o->telo, 'Migrácia SQL') && str_contains($o->telo, 'Bez migrácie'), 'Zmeny ukazujú migrácie zo zápisu releasu');
over(!str_contains($zmenyBezHladania, '**') && !str_contains($zmenyBezHladania, 'migrácia netreba') && str_contains($o->telo, 'v recepte je sekcia Suroviny v akcii'), 'Markdown releasu je prevedený (tučné, podbody, bez viet o databáze)');
over(!str_contains($o->telo, '<script>alert') && str_contains($zmenyBezHladania, '&lt;script&gt;') && !str_contains($o->telo, 'javascript:alert')
    && !str_contains($zmenyBezHladania, 'example.com/zle') && !str_contains($o->telo, 'V9.9.9'), 'Text releasu je escapovaný, cudzie odkazy a koncepty sa nezobrazia');
over(str_contains($p->get('admin/index.php')->telo, 'href="zmeny.php"'), 'Zo Správy vedie odkaz na Zmeny');
// Zdieľanie ako obrázok (3.7.2): údaje pre obrázky v <script type="application/json">, bez neescapovaného HTML.
$zdielanieJson = preg_match('~<script type="application/json" id="zmeny-data">(.*?)</script>~s', $o->telo, $m) ? json_decode($m[1], true) : null;
over(is_array($zdielanieJson) && count($zdielanieJson['vydania'] ?? []) === 7 && ($zdielanieJson['vydania'][0]['tag'] ?? '') === 'V3.7.0'
    && isset($zdielanieJson['vydania'][0]['sekcie'][0]['p'][0]['b']), 'Zmeny majú údaje na obrázok pre každé vydanie');
over(str_contains($o->telo, 'data-zdielaj="prehlad"') && str_contains($o->telo, 'data-zdielaj="0"') && str_contains($o->telo, 'id="zdielanie-stiahnut"')
    && !str_contains($m[1] ?? '', '<script'), 'Zmeny majú tlačidlá Zdieľať a údaje na obrázok sú escapované');
$o = (new Prehliadac($adresa))->get('admin/zmeny.php');
over(in_array($o->kod, [301, 302, 303], true), 'Zmeny bez prihlásenia presmerujú na prihlásenie', $o->popis());

/* ---------------------------------------------------------------------- */
/* 5e. Kuchárky v PDF (verzia 2.8, tabuľky z migracia-2.8.sql) — nahratie   */
/*     v Správe, spracovanie, hľadanie v Správe aj cez MCP, zmazanie.       */
/* ---------------------------------------------------------------------- */
echo "\nKuchárky v PDF\n";
$o = $p->get('admin/kucharky.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Kuchárky v PDF'), 'Správa kuchárok sa otvorí', $o->popis());
$kucharkyVDb = !str_contains($o->telo, 'migracia-2.8.sql');
if ($plny) {
    over($kucharkyVDb, 'Plná databáza má tabuľky kuchárok');
}
$kucharkyCsrf = (string) csrf_zo_stranky($o->telo);
over(str_contains($p->get('admin/index.php')->telo, 'href="kucharky.php"'), 'Zo Správy vedie odkaz na Kuchárky');
$o = (new Prehliadac($adresa))->get('admin/kucharky.php');
over(in_array($o->kod, [301, 302, 303], true), 'Kuchárky bez prihlásenia presmerujú na prihlásenie', $o->popis());
if ($kucharkyVDb) {
    $pdf = __DIR__ . '/kucharka-test.pdf';
    $o = $p->post('admin/kucharky.php', ['action' => 'kucharky_nahraj', 'csrf_token' => $kucharkyCsrf,
        'pdf[0]' => new CURLFile($pdf, 'application/pdf', "Test kuchárka $znacka.pdf")]);
    over(str_starts_with(hlaska_spravy($o->telo), 'Nahrané:'), 'Nahratie PDF kuchárky', hlaska_spravy($o->telo) ?: $o->popis());
    $subor = preg_match('/data-subory="([^"]*)"/', $o->telo, $m) ? (json_decode(html_entity_decode($m[1], ENT_QUOTES), true)[0] ?? '') : '';
    over($subor !== '' && str_contains($o->telo, 'data-hned="1"'), 'Nová kuchárka čaká na spracovanie (hneď po nahratí)', $subor);
    $o = $p->post('admin/kucharky.php', ['action' => 'kucharka_spracuj', 'csrf_token' => $kucharkyCsrf, 'subor' => $subor]);
    over(($o->json()['success'] ?? false) === true && ($o->json()['strany'] ?? 0) === 4, 'Kuchárka sa spracuje (4 strany s textom)', $o->popis());
    $o = $p->get('admin/kucharky.php');
    over(str_contains($o->telo, 'Rodinná kuchárka') && str_contains($o->telo, 'Spracovaná') && !str_contains($o->telo, 'id="kucharkySpracuj"'),
        'V zozname je kniha s názvom z PDF a je spracovaná', $o->popis());
    $o = $p->get('admin/kucharky.php?hladaj=' . urlencode('bábovka kakao'));
    over(str_contains($o->telo, 'strana 2') && str_contains($o->telo, 'Bábovka s kakaom'), 'Skúšobné hľadanie nájde recept aj so stranou', $o->popis());
    $o = $p->post('admin/kucharky.php', ['action' => 'kucharky_nahraj', 'csrf_token' => $kucharkyCsrf,
        'pdf[0]' => new CURLFile(__FILE__, 'application/pdf', 'nie-pdf.pdf')]);
    over(str_contains(hlaska_spravy($o->telo), 'PDF'), 'Súbor, ktorý nie je PDF, sa nenahrá', hlaska_spravy($o->telo));
    $o = $p->post('admin/kucharky.php', ['action' => 'kucharka_spracuj', 'csrf_token' => 'zly', 'subor' => $subor]);
    over(($o->json()['success'] ?? null) === false, 'Spracovanie s neplatným tokenom sa odmietne', $o->popis());

    if ($mcpVDatabaze) {
        $o = akcia($p, $csrf, 'ai_pripojenie_vytvor', ['nazov' => "Kuchárky test $znacka"]);
        $klucK = preg_match('~kluc=([a-f0-9]{48})$~', (string) ($o->json()['adresa'] ?? ''), $m) ? $m[1] : '';
        $o = $mcp($klucK, 'tools/list');
        $nastroj = array_values(array_filter($o->json()['result']['tools'] ?? [], static fn($t) => $t['name'] === 'hladaj_v_kucharkach'))[0] ?? null;
        over($nastroj !== null && str_contains($nastroj['description'], 'Rodinná kuchárka'), 'Claude dostane nástroj hladaj_v_kucharkach s názvami kníh', $o->popis());
        $o = $mcp($klucK, 'tools/call', ['name' => 'hladaj_v_kucharkach', 'arguments' => ['dotaz' => 'čo uvariť zo smotany a hovädzieho']]);
        $text = (string) ($o->json()['result']['content'][0]['text'] ?? '');
        over(str_contains($text, 'Rodinná kuchárka, strana 4') && str_contains($text, 'Sviečková'), 'Hľadanie v kuchárkach cez MCP nájde Sviečkovú (strana 4)', $text ?: $o->popis());
        foreach (akcia($p, $csrf, 'ai_pripojenia_get')->json()['pripojenia'] ?? [] as $pr) {
            akcia($p, $csrf, 'ai_pripojenie_zrus', ['pripojenie_id' => $pr['id']]);
        }
    }

    $o = $p->post('admin/kucharky.php', ['action' => 'kucharka_zmaz', 'csrf_token' => $kucharkyCsrf, 'subor' => $subor]);
    over(hlaska_spravy($o->telo) === 'Kuchárka je zmazaná.' && !str_contains($o->telo, 'Rodinná kuchárka'), 'Zmazanie kuchárky', hlaska_spravy($o->telo));
} else {
    info('Databáza nemá tabuľky kuchárok (migrácia 2.8), overí sa, že bez nich nič nespadne');
    $o = $p->post('admin/kucharky.php', ['action' => 'kucharka_spracuj', 'csrf_token' => $kucharkyCsrf, 'subor' => 'x.pdf']);
    over(nespadla($o) && ($o->json()['success'] ?? null) === false, 'Spracovanie bez migrácie sa odmietne a nespadne', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 6. Mazanie receptu                                                      */
/* ---------------------------------------------------------------------- */
echo "\nMazanie\n";
$o = akcia($p, $csrf, 'add_recipe', ['name' => "Recept na zmazanie $znacka", 'category' => 'Dezerty']);
$zmazatId = (int) ($o->json()['id'] ?? 0);
over(uspech($o) && $zmazatId > 0, 'Pridanie receptu bez fotky', $o->popis());
$o = akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $zmazatId]);
over(uspech($o), 'Admin zmaže recept', $o->popis());
$o = $p->get('index.php');
over(!isset(recepty_zo_stranky($o->telo)[$zmazatId]), 'Zmazaný recept už nie je v zozname');

/* ---------------------------------------------------------------------- */
/* 7. Kategórie receptov                                                   */
/* ---------------------------------------------------------------------- */
echo "\nKategórie receptov\n";
$o = $p->get('index.php');
over(str_contains($o->telo, '<option value="Fit">Nízko kal. / Fit</option>'), 'Filter aj formulár ponúkajú kategórie s názvom (Fit → Nízko kal. / Fit)');
$fitId = 0;
$o = akcia($p, $csrf, 'add_recipe', ['name' => "Fit recept $znacka", 'category' => 'Fit']);
$fitId = (int) ($o->json()['id'] ?? 0);
$o = $p->get('index.php');
$fit = recepty_zo_stranky($o->telo)[$fitId] ?? null;
over(($fit['category'] ?? '') === 'Fit' && ($fit['categoryLabel'] ?? '') === 'Nízko kal. / Fit',
    'Recept má uložený kľúč kategórie a ukazuje jej názov', json_encode($fit, JSON_UNESCAPED_UNICODE));

// Kuchárske weby (3.10): zoznam webov s poradím v Správe. Bez migrácie 3.10 len tri pôvodné weby na čítanie.
$o = $p->get('admin/weby.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Kuchárske weby') && str_contains($o->telo, 'dobruchut.aktuality.sk')
    && str_contains($o->telo, 'href="weby.php"'), 'Správa kuchárskych webov sa otvorí (aj s Dobrú chuť)', $o->popis());
$webyCsrf = (string) csrf_zo_stranky($o->telo);
$webyPost = fn(array $polia) => $p->post('admin/weby.php', $polia + ['csrf_token' => $webyCsrf]);
$poradieWebov = static fn(string $html): array => preg_match_all('~<a class="web-domena" href="https://([^/"]+)/~', $html, $m) ? $m[1] : [];
if ($plny || str_contains($o->telo, 'value="web_pridat"')) {
    over($poradieWebov($o->telo) === ['varecha.pravda.sk', 'recepty.aktuality.sk', 'dobruchut.aktuality.sk'], 'Tri pôvodné weby v poradí priority', implode(', ', $poradieWebov($o->telo)));
    $o = $webyPost(['action' => 'web_pridat', 'nazov' => 'Domáca sieť', 'adresa' => 'http://192.168.1.5/']);
    over(str_contains($o->telo, 'alert-danger') && !str_contains($o->telo, '192.168.1.5</a>'), 'Adresa z domácej siete sa nepridá', $o->popis());
    $o = $webyPost(['action' => 'web_pridat', 'nazov' => 'Test recepty ' . $znacka, 'adresa' => 'https://www.test-recepty-' . strtolower($znacka) . '.sk/recepty/']);
    $domena = 'test-recepty-' . strtolower($znacka) . '.sk';
    over((array_slice($poradieWebov($o->telo), -1)[0] ?? '') === $domena, 'Nový web sa pridá na koniec poradia (bez www)', implode(', ', $poradieWebov($o->telo)));
    $o = $webyPost(['action' => 'web_pridat', 'nazov' => 'Znova', 'adresa' => $domena]);
    over(str_contains($o->telo, 'už v zozname je'), 'Ten istý web sa druhýkrát nepridá');
    preg_match_all('~name="web_id" value="(\d+)"~', $o->telo, $idcka);
    $novyId = (int) end($idcka[1]);
    $o = $webyPost(['action' => 'web_hore', 'web_id' => $novyId]);
    $poradie = $poradieWebov($o->telo);
    over(($poradie[count($poradie) - 2] ?? '') === $domena, 'Web sa dá posunúť vyššie', implode(', ', $poradie));
    $o = $webyPost(['action' => 'web_prepni', 'web_id' => $novyId]);
    over(str_contains($o->telo, 'web-vypnuty'), 'Web sa dá vypnúť');
    $o = $webyPost(['action' => 'web_zmazat', 'web_id' => $novyId]);
    over(!in_array($domena, $poradieWebov($o->telo), true) && count($poradieWebov($o->telo)) === 3, 'Web sa dá zmazať');
    // 3.24: tipy na obed sa ukážu, len keď appka na weboch hľadá (kľúč k AI) — inak Správa povie prečo
    over((str_contains($o->telo, 'Tipy na obed z webov') && str_contains($o->telo, 'value="web_tipy_znova"'))
        || str_contains($o->telo, 'Na hľadanie treba v includes/.env kľúč'), 'Správa ukáže stav tipov z webov (alebo prečo sa nehľadá)');
    if (str_contains($o->telo, 'value="web_hladanie"')) { // 3.11: adresa hľadania na webe
        preg_match('~name="web_id" value="(\d+)"~', $o->telo, $prvy);
        $o = $webyPost(['action' => 'web_hladanie', 'web_id' => (int) ($prvy[1] ?? 0), 'hladanie' => 'https://iny-web.sk/hladaj?q=test']);
        over(str_contains($o->telo, 'alert-danger'), 'Adresa hľadania z iného webu sa neuloží');
        $o = $webyPost(['action' => 'web_hladanie', 'web_id' => (int) ($prvy[1] ?? 0), 'hladanie' => 'https://varecha.pravda.sk/vyhladavanie/?q=test&typ=recept']);
        over(str_contains($o->telo, 'https://varecha.pravda.sk/vyhladavanie/?q={q}&amp;typ=recept (zadané)'), 'Adresa hľadania so slovom test sa uloží s {q}', $o->popis());
        $o = $webyPost(['action' => 'web_hladanie', 'web_id' => (int) ($prvy[1] ?? 0), 'hladanie' => '']);
        over(!str_contains($o->telo, '(zadané)'), 'Prázdna adresa hľadania = appka si ho zistí sama');
    }
    $o = $webyPost(['action' => 'web_hladanie_skus', 'web' => 'varecha', 'slovo' => '']);
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'alert-danger'), 'Vyskúšať hľadanie bez slova povie, čo chýba');
    $o = $webyPost(['action' => 'web_tipy_znova']);
    over($o->kod === 200 && bez_chyby($o) && (str_contains($o->telo, 'alert-danger') || str_contains($o->telo, 'Hotovo') || str_contains($o->telo, 'Nenašiel sa')),
        'Doplniť zásobník nespadne (bez kľúča k AI povie prečo)', $o->popis());
    $o = $webyPost(['action' => 'web_skus', 'adresa' => 'https://zly-web.sk/recept']);
    over(str_contains($o->telo, 'web-skuska') && str_contains($o->telo, 'alert-danger'), 'Vyskúšať recept: iný web appka neotvorí');
} else {
    over($poradieWebov($o->telo) === ['varecha.pravda.sk', 'recepty.aktuality.sk', 'dobruchut.aktuality.sk'] && str_contains($o->telo, 'migracia-3.10.sql'),
        'Bez migrácie 3.10 Správa ukáže tri pôvodné weby a čo treba urobiť');
}
over((new Prehliadac($adresa))->get('admin/weby.php')->kod !== 200 || !str_contains((new Prehliadac($adresa))->get('admin/weby.php')->telo, 'web_pridat'),
    'Neprihlásený sa do správy webov nedostane');

// Od verzie 2.1 majú kategórie vlastnú stránku Správy (predtým boli v admin/index.php).
$o = $p->get('admin/index.php');
over(str_contains($o->telo, 'href="kategorie.php"'), 'Zo Správy vedie odkaz na Kategórie receptov');
$o = $p->get('admin/kategorie.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Kategórie receptov'), 'Správa kategórií receptov sa otvorí', $o->popis());
$adminCsrf = (string) csrf_zo_stranky($o->telo);
$sprava = fn(array $polia) => $p->post('admin/kategorie.php', $polia + ['csrf_token' => $adminCsrf]);

// Tabuľka kategórií je od verzie 1.5 — staršia databáza bez migrácie ju nemá.
if ($plny || str_contains($o->telo, 'value="kategoria_pridat"')) {
    $kategorie = kategorie_zo_spravy($o->telo);
    over(count($kategorie) >= 7 && in_array('Nízko kal. / Fit', $kategorie, true), 'Správa ukazuje kategórie z databázy', json_encode($kategorie, JSON_UNESCAPED_UNICODE));

    $nova = "Šaláty $znacka";
    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => "  $nova "]);
    $kategorie = kategorie_zo_spravy($o->telo);
    $novaId = (int) array_search($nova, $kategorie, true);
    over($novaId > 0 && array_key_last($kategorie) === $novaId, 'Nová kategória sa pridá na koniec zoznamu', hlaska_spravy($o->telo));

    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => mb_strtoupper($nova)]);
    over(str_contains(hlaska_spravy($o->telo), 'už existuje'), 'Rovnaká kategória sa druhýkrát nepridá (ani veľkými písmenami)', hlaska_spravy($o->telo));
    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => 'nizko kal. / fit']);
    over(str_contains(hlaska_spravy($o->telo), 'už existuje'), 'Kategória s názvom existujúcej (bez diakritiky) sa nepridá', hlaska_spravy($o->telo));

    $o = $sprava(['action' => 'kategoria_hore', 'kategoria_id' => $novaId]);
    $poradie = array_keys(kategorie_zo_spravy($o->telo));
    over(array_search($novaId, $poradie, true) === count($poradie) - 2, 'Posun vyššie zmení poradie', json_encode($poradie));

    $o = akcia($p, $csrf, 'add_recipe', ['name' => "Šalát $znacka", 'category' => $nova]);
    $salatId = (int) ($o->json()['id'] ?? 0);
    $o = $sprava(['action' => 'kategoria_premenovat', 'kategoria_id' => $novaId, 'nazov' => "Šaláty a prílohy $znacka"]);
    over((kategorie_zo_spravy($o->telo)[$novaId] ?? '') === "Šaláty a prílohy $znacka", 'Kategória sa dá premenovať', hlaska_spravy($o->telo));
    $o = $p->get('index.php');
    $salat = recepty_zo_stranky($o->telo)[$salatId] ?? null;
    over(($salat['category'] ?? '') === $nova && ($salat['categoryLabel'] ?? '') === "Šaláty a prílohy $znacka",
        'Recept po premenovaní ukazuje nový názov, kľúč ostal', json_encode($salat, JSON_UNESCAPED_UNICODE));
    over(str_contains($o->telo, '<option value="' . htmlspecialchars($nova) . '">Šaláty a prílohy'), 'Filter ukazuje nový názov');

    $o = $sprava(['action' => 'kategoria_zmazat', 'kategoria_id' => $novaId]);
    over(str_contains(hlaska_spravy($o->telo), 'používa 1 recept') && isset(kategorie_zo_spravy($o->telo)[$novaId]),
        'Používaná kategória sa zmazať nedá', hlaska_spravy($o->telo));
    akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $salatId]);
    $o = $sprava(['action' => 'kategoria_zmazat', 'kategoria_id' => $novaId]);
    over(!isset(kategorie_zo_spravy($o->telo)[$novaId]), 'Nepoužívaná kategória sa zmaže', hlaska_spravy($o->telo));

    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => '   ']);
    over(str_contains(hlaska_spravy($o->telo), 'povinný'), 'Prázdny názov sa odmietne', hlaska_spravy($o->telo));
    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => 'Nová', 'csrf_token' => 'zly-token']);
    over(str_contains(hlaska_spravy($o->telo), 'Vypršala platnosť formulára'), 'Úprava kategórií s neplatným tokenom sa odmietne', hlaska_spravy($o->telo));
} else {
    over(str_contains($o->telo, 'sql/migracia-1.5.sql'), 'Bez migrácie správa vysvetlí, že treba naimportovať migráciu');
    $o = $sprava(['action' => 'kategoria_pridat', 'nazov' => "Šaláty $znacka"]);
    over($o->kod === 200 && bez_chyby($o) && str_contains(hlaska_spravy($o->telo), 'migracia-1.5.sql'),
        'Bez migrácie sa kategória nepridá, appka nespadne', hlaska_spravy($o->telo));
}
akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $fitId]);

/* ---------------------------------------------------------------------- */
/* 8. Suroviny (správa, nepotrebuje migráciu)                              */
/* ---------------------------------------------------------------------- */
echo "\nSuroviny\n";
// Recept s preklepom v novej surovine a s ďalšou novou surovinou, ktorú potom nič nepoužíva.
$preklep = "Paradjky $znacka";
$o = akcia($p, $csrf, 'add_recipe', ['name' => "Šalát s preklepom $znacka", 'servings' => '2', 'suroviny_json' => json_encode([
    ['nazov' => $preklep, 'mnozstvo' => '300', 'jednotka' => 'g', 'poznamka' => ''],
    ['nazov' => 'Paradajky', 'mnozstvo' => '1', 'jednotka' => 'ks', 'poznamka' => ''],
], JSON_UNESCAPED_UNICODE)]);
$preklepRecept = (int) ($o->json()['id'] ?? 0);
over(uspech($o) && $preklepRecept > 0, 'Recept s novou surovinou (preklep) sa uloží', $o->popis());
$o = akcia($p, $csrf, 'add_recipe', ['name' => "Na zmazanie $znacka", 'suroviny_json' => json_encode([
    ['nazov' => "Nepoužitá $znacka", 'mnozstvo' => '', 'jednotka' => '', 'poznamka' => ''],
], JSON_UNESCAPED_UNICODE)]);
akcia($p, $csrf, 'delete_recipe', ['recipe_id' => (int) ($o->json()['id'] ?? 0)]);
akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);
akcia($p, $csrf, 'shopping_add_recipe', ['recipe_id' => $preklepRecept]);

$o = $p->get('admin/suroviny.php');
$sCsrf = (string) csrf_zo_stranky($o->telo);
$bez = suroviny_zo_spravy($o->telo);
$preklepId = (int) array_search($preklep, $bez, true);
$nepouzitaId = (int) array_search("Nepoužitá $znacka", $bez, true);
over($o->kod === 200 && bez_chyby($o) && $preklepId > 0 && $nepouzitaId > 0, 'Správa surovín ukáže nové suroviny bez kategórie', $o->popis());
$o = $p->get('admin/index.php');
over(str_contains($o->telo, 'href="suroviny.php"'), 'Zo Správy vedie odkaz na Suroviny');
$suroviny = fn(array $polia) => $p->post('admin/suroviny.php', $polia + ['csrf_token' => $sCsrf, 'hladaj' => '']);

$o = $p->get('admin/suroviny.php?hladaj=' . rawurlencode('paradajky cherry'));
over(in_array('Paradajky cherry', suroviny_zo_spravy($o->telo), true), 'Hľadanie nájde surovinu aj bez diakritiky');

$o = $suroviny(['action' => 'surovina_ulozit', 'surovina_id' => $nepouzitaId, 'nazov' => "Nepoužitá $znacka", 'kategoria' => 'Zelenina']);
over(!isset(suroviny_zo_spravy($o->telo)[$nepouzitaId]), 'Zaradená surovina zmizne zo zoznamu bez kategórie', hlaska_spravy($o->telo));
$o = $suroviny(['action' => 'surovina_ulozit', 'surovina_id' => $nepouzitaId, 'nazov' => 'X', 'kategoria' => 'Neexistujúca']);
over(str_contains(hlaska_spravy($o->telo), 'Neznáma kategória'), 'Neznáma kategória sa odmietne', hlaska_spravy($o->telo));

$o = $suroviny(['action' => 'surovina_ulozit', 'surovina_id' => $preklepId, 'nazov' => "Paradajky opravené $znacka", 'kategoria' => '']);
over(isset(suroviny_zo_spravy($o->telo)[$preklepId]) && suroviny_zo_spravy($o->telo)[$preklepId] === "Paradajky opravené $znacka", 'Premenovanie suroviny', hlaska_spravy($o->telo));
$o = $p->get('index.php');
$nazvy = array_column(recepty_zo_stranky($o->telo)[$preklepRecept]['suroviny'] ?? [], 'nazov');
over(in_array("Paradajky opravené $znacka", $nazvy, true), 'Recept ukazuje nový názov suroviny', json_encode($nazvy, JSON_UNESCAPED_UNICODE));

$o = $suroviny(['action' => 'surovina_ulozit', 'surovina_id' => $preklepId, 'nazov' => 'paradajky', 'kategoria' => '']);
over(str_contains($o->telo, 'už existuje') && str_contains($o->telo, 'name="action" value="surovina_zlucit"'),
    'Premenovanie na existujúci názov ponúkne zlúčenie');
preg_match('/name="z_id" value="' . $preklepId . '">\s*<input type="hidden" name="do_id" value="(\d+)"/', $o->telo, $m);
$paradajkyId = (int) ($m[1] ?? 0);
over($paradajkyId > 0, 'Ponuka zlúčenia mieri na existujúcu surovinu Paradajky');

$o = $suroviny(['action' => 'surovina_zmazat', 'surovina_id' => $preklepId]);
over(str_contains(hlaska_spravy($o->telo), 'používa 1 recept'), 'Používanú surovinu zmazať nejde', hlaska_spravy($o->telo));

$o = $suroviny(['action' => 'surovina_zlucit', 'z_id' => $preklepId, 'do_id' => $paradajkyId]);
$hlaska = hlaska_spravy($o->telo);
over(str_contains($hlaska, 'zlúčená do „Paradajky“') && str_contains($hlaska, 'je dvakrát'),
    'Zlúčenie do Paradajky upozorní na recept, ktorý mal obe suroviny', $hlaska);
$o = $p->get('index.php');
$nazvy = array_column(recepty_zo_stranky($o->telo)[$preklepRecept]['suroviny'] ?? [], 'nazov');
over($nazvy === ['Paradajky', 'Paradajky'], 'Recept má po zlúčení len Paradajky', json_encode($nazvy, JSON_UNESCAPED_UNICODE));
$o = $p->get('admin/suroviny.php?hladaj=' . rawurlencode("opravené $znacka"));
over(suroviny_zo_spravy($o->telo) === [], 'Zlúčená surovina zmizla z číselníka');
$o = akcia($p, $csrf, 'shopping_get');
$polozky = array_values(array_filter($o->json()['items'] ?? [], fn($i) => str_starts_with((string) $i['nazov'], 'Paradajky')));
if ($plny) {
    over(count($polozky) === 2 && $polozky[0]['kategoria'] === 'Zelenina',
        'V nákupe sú obe položky pod Paradajkami v kategórii Zelenina (g a ks ostávajú zvlášť)', json_encode($polozky, JSON_UNESCAPED_UNICODE));
}
$o = akcia($p, $csrf, 'get_logs', ['recipe_id' => $preklepRecept]);
$poznamky = array_column($o->json()['logs'] ?? [], 'note');
over((bool) array_filter($poznamky, fn($n) => str_contains((string) $n, 'zlúčená do „Paradajky“')), 'Zlúčenie je v histórii receptu');

$o = $suroviny(['action' => 'surovina_zmazat', 'surovina_id' => $nepouzitaId]);
over(str_contains(hlaska_spravy($o->telo), 'zmazaná'), 'Nepoužívaná surovina sa zmaže', hlaska_spravy($o->telo));
$o = $suroviny(['action' => 'surovina_zlucit', 'z_id' => $paradajkyId, 'do_id' => $paradajkyId]);
over(str_contains(hlaska_spravy($o->telo), 'samú so sebou'), 'Surovinu nejde zlúčiť samú so sebou', hlaska_spravy($o->telo));
$o = $p->post('admin/suroviny.php', ['action' => 'surovina_zmazat', 'surovina_id' => $paradajkyId, 'csrf_token' => 'zly']);
over(str_contains(hlaska_spravy($o->telo), 'Vypršala platnosť formulára'), 'Úprava surovín s neplatným tokenom sa odmietne');
// Výživové hodnoty (3.0): ručné zadanie v Správe a výpočet receptu na porciu.
$hodnotyParadajok = ['kcal' => '20', 'bielkoviny' => '1', 'sacharidy' => '3', 'cukry' => '2,6', 'tuky' => '0,2', 'nasytene' => '0',
    'vlaknina' => '1,2', 'sol' => '0,01', 'hustota' => '', 'gramy_kus' => '100', 'gramy_balenie' => ''];
// Tabuľka suroviny_vyziva je od 3.0. Databáza „predchádzajúcej verzie" ju môže už mať (po vydaní 3.0) —
// vtedy sa overí celá výživa, inak len to, že bez nej nič nespadne (ako pri ai_pripojenia v 2.7.1).
$o = $p->get('admin/suroviny.php?hladaj=paradajky');
$vyzivaVDatabaze = str_contains($o->telo, 'value="vyziva_ulozit"');
if ($plny) {
    over($vyzivaVDatabaze && str_contains($o->telo, 'Výživové hodnoty'), 'Správa surovín ukáže výživové hodnoty', $o->popis());
}
if ($vyzivaVDatabaze) {
    $o = $suroviny(['action' => 'vyziva_ulozit', 'surovina_id' => $paradajkyId, 'cukry' => '5'] + $hodnotyParadajok);
    over(str_contains(hlaska_spravy($o->telo), 'Cukry nemôžu'), 'Cukry viac ako sacharidy sa odmietnu', hlaska_spravy($o->telo));
    $o = $suroviny(['action' => 'vyziva_ulozit', 'surovina_id' => $paradajkyId] + $hodnotyParadajok);
    over(str_contains(hlaska_spravy($o->telo), 'uložené'), 'Výživové hodnoty suroviny sa uložia ručne', hlaska_spravy($o->telo));
    // Šalát: Paradajky 300 g + 1 ks (100 g), 2 porcie → 400 g × 20 kcal / 100 g / 2 = 40 kcal, bielkoviny 2 g
    $vyziva = recepty_zo_stranky($p->get('index.php')->telo)[$preklepRecept]['vyziva'] ?? null;
    over(($vyziva['hodnoty']['kcal'] ?? 0) === 40 && abs(($vyziva['hodnoty']['bielkoviny'] ?? 0) - 2) < 0.001 && ($vyziva['na'] ?? '') === 'porciu'
        && ($vyziva['zaratane'] ?? 0) === 2, 'Náhľad receptu má výživu na porciu (gramy aj kusy)', json_encode($vyziva, JSON_UNESCAPED_UNICODE));
    over(str_contains($p->get('index.php')->telo, 'id="viewRecipeVyziva"'), 'V náhľade receptu je miesto na výživové hodnoty');
} else {
    $o = $p->get('admin/suroviny.php');
    over(str_contains($o->telo, 'migracia-3.0.sql') && !str_contains($o->telo, 'value="vyziva_ulozit"'),
        'Bez migrácie 3.0 Správa surovín povie, že výživa potrebuje migráciu', $o->popis());
    $o = $suroviny(['action' => 'vyziva_ulozit', 'surovina_id' => $paradajkyId] + $hodnotyParadajok);
    over($o->kod === 200 && bez_chyby($o), 'Bez migrácie uloženie výživy nič nerozbije', $o->popis());
    $recept = recepty_zo_stranky($p->get('index.php')->telo)[$preklepRecept] ?? [];
    over(array_key_exists('vyziva', $recept) && $recept['vyziva'] === null, 'Bez migrácie recept výživu nemá', json_encode($recept['vyziva'] ?? 'chýba'));
}
akcia($p, $csrf, 'shopping_clear', ['mode' => 'all']);
akcia($p, $csrf, 'delete_recipe', ['recipe_id' => $preklepRecept]);
$o = (new Prehliadac($adresa))->get('admin/suroviny.php');
over(in_array($o->kod, [301, 302, 303], true), 'Správa surovín bez prihlásenia presmeruje na prihlásenie', $o->popis());

/* ---------------------------------------------------------------------- */
/* 9. Ďalšie stránky                                                       */
/* ---------------------------------------------------------------------- */
echo "\nĎalšie stránky\n";
$o = $p->get("index.php?recept=$receptId");
over($o->kod === 200 && bez_chyby($o), 'Odkaz z upozornenia (index.php?recept=…) sa otvorí', $o->popis());
// Upozornenie na objednané jedlo (2.5): ?objednavka=ID sa prenesie aj cez prihlásenie.
$o = $p->get('index.php?objednavka=7');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'window.APP_OPEN_OBJEDNAVKA = 7;'),
    'Odkaz z upozornenia na objednávku (index.php?objednavka=…) sa otvorí', $o->popis());
$o = (new Prehliadac($adresa))->get('index.php?objednavka=7');
over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'login.php?objednavka=7'),
    'Bez prihlásenia sa číslo objednávky prenesie na prihlásenie', $o->presmerovanie());
$o = (new Prehliadac($adresa))->get('login.php?objednavka=7');
over(str_contains($o->telo, 'name="objednavka" value="7"'), 'Prihlásenie si číslo objednávky zapamätá do formulára');

$o = $p->get('admin/index.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Používatelia'), 'Správa používateľov sa otvorí', $o->popis());
over(str_contains($o->telo, 'index.php?otvor=objednavky') === $objednavkyVDb, $objednavkyVDb
    ? 'Bočná ponuka Správy vedie aj na Objednané jedlo' : 'Bez migrácie Správa Objednané jedlo neponúka');
$o = $p->get('admin/prevod-surovin.php');
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Prevod surovín'), 'Prevod surovín sa otvorí', $o->popis());
$o = (new Prehliadac($adresa))->get('admin/kategorie.php');
over(in_array($o->kod, [301, 302, 303], true), 'Správa kategórií bez prihlásenia presmeruje na prihlásenie', $o->popis());

$o = $p->postJson('webauthn/register_options.php', ['password' => 'zle-heslo']);
over($o->kod === 403, 'Biometria: bez správneho hesla sa odtlačok nepridá (4.3)', $o->popis());
$o = $p->postJson('webauthn/register_options.php', ['password' => $heslo]);
over($o->kod === 200 && $o->json() !== null && !isset($o->json()['error']), 'Biometria: príprava registrácie (knižnice vo vendor/ fungujú)', $o->popis());

$o = (new Prehliadac($adresa))->postJson('webauthn/login_options.php', []);
over($o->kod === 200 && isset($o->json()['challenge']), 'Biometria: príprava prihlásenia', $o->popis());
for ($i = 0; $i < 22; $i++) {
    $o = (new Prehliadac($adresa))->postJson('webauthn/login_options.php', ['username' => "nikto$i-$znacka"]);
}
over($o->kod === 429, 'Biometria: mená sa nedajú skúšať donekonečna (4.5)', $o->popis());
$o = (new Prehliadac($adresa))->postJson('webauthn/login_options.php', ['username' => $meno]);
over($o->kod === 429, 'Biometria: po limite sa neodpovie ani na existujúce meno', $o->popis());
$o = (new Prehliadac($adresa))->postJson('webauthn/login_options.php', []);
over($o->kod === 200 && isset($o->json()['challenge']), 'Biometria: prihlásenie bez mena funguje aj po limite', $o->popis());

$o = $p->get('cron.php?key=zly-kluc');
over($o->kod === 403, 'cron.php s nesprávnym kľúčom odmietne', $o->popis());
$o = $p->get('cron.php?key=' . urlencode($cronKey));
over($o->kod === 200 && bez_chyby($o), 'cron.php so správnym kľúčom prebehne', $o->popis());

/* ---------------------------------------------------------------------- */
/* 9a. Pozerateľ a čeština (3.8)                                           */
/* ---------------------------------------------------------------------- */
echo "\nPozerateľ a čeština\n";
// 4.1: databáza z predchádzajúcej verzie už môže mať rodiny (od V4.0.0) — rozhoduje, čo appka naozaj ponúka
$rodiny = !str_contains((new Prehliadac($adresa))->get('registracia.php')->telo, 'Registrácia zatiaľ nie je zapnutá');
over(!$plny || $rodiny, 'S aktuálnou databázou sú rodiny zapnuté');
$menoPozeratela = 'pozerac' . $znacka;
$o = $p->get('admin/index.php');
$csrfSprava = (string) csrf_zo_stranky($o->telo);
// 4.0: s rodinami je pozerateľ rola v rodine (rodina.php), Správa ponúka len Používateľ / Správca appky
over($o->kod === 200 && ($rodiny ? str_contains($o->telo, 'id="rodinyNadpis"') && !str_contains($o->telo, 'value="viewer"') : str_contains($o->telo, 'value="viewer"')),
    $rodiny ? 'Správa ukazuje rodiny a pozerateľa nechá na správcu rodiny' : 'Správa ponúka rolu Pozerateľ', $o->popis());
$o = $p->post('admin/index.php', ['action' => 'create_user', 'csrf_token' => $csrfSprava, 'username' => $menoPozeratela,
    'full_name' => 'Babka Test', 'role' => $rodiny ? 'user' : 'viewer', 'password' => 'pozeram-' . $znacka]);
over($o->kod === 200 && str_contains($o->telo, $menoPozeratela), 'Admin vytvorí účet pozerateľa', $o->popis());
$idPozeratela = preg_match('/name="user_id" value="(\d+)">\s*<label class="form-label" for="rola-\d+">Rola pre Babka Test/u', $o->telo, $m) ? (int) $m[1] : 0;
if ($rodiny && $idPozeratela > 0) {
    $o = $p->get('rodina.php');
    $csrfRodina = (string) csrf_zo_stranky($o->telo);
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Babka Test'),
        'Nový účet zo Správy je v rodine admina (rodina.php)', $o->popis());
    $o = $p->post('rodina.php', ['akcia' => 'rola', 'csrf_token' => $csrfRodina, 'clen' => (string) $idPozeratela, 'rola' => 'viewer']);
    over(in_array($o->kod, [301, 302, 303], true) && str_contains($p->get('rodina.php')->telo, 'Rola je zmenená.'),
        'Správca rodiny urobí z člena pozerateľa', $o->popis());
}

$babka = new Prehliadac($adresa);
$csrfLogin = (string) csrf_zo_stranky($babka->get('login.php')->telo);
$babka->post('login.php', ['action' => 'password_login', 'csrf_token' => $csrfLogin, 'username' => $menoPozeratela, 'password' => 'pozeram-' . $znacka]);
$o = $babka->get('index.php');
$csrfBabka = (string) csrf_zo_stranky($o->telo);
over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'je-pozeratel') && str_contains($o->telo, 'window.APP_POZERATEL = true'),
    'Pozerateľ sa prihlási a appka ho pozná (len pozerá)', $o->popis());
over(str_contains($o->telo, 'id="asistentModal"') === str_contains($p->get('index.php')->telo, 'id="asistentModal"'),
    'Pozerateľ má AI asistentku tam, kde ju má každý (len na pozeranie)');
$o = akcia($babka, $csrfBabka, 'rate_recipe', ['recipe_id' => (string) $receptId, 'rating' => '5']);
over($o->kod === 403 && ($o->json()['success'] ?? null) === false, 'Pozerateľ nemôže hodnotiť (server odmietne)', $o->popis());
$o = akcia($babka, $csrfBabka, 'add_recipe', ['name' => 'Od pozerateľa ' . $znacka]);
over($o->kod === 403, 'Pozerateľ nemôže pridať recept', $o->popis());
$o = akcia($babka, $csrfBabka, 'shopping_add_item', ['nazov' => 'Chlieb']);
over($o->kod === 403, 'Pozerateľ nemôže meniť nákupný zoznam', $o->popis());
$o = akcia($babka, $csrfBabka, 'mark_made', ['recipe_id' => (string) $receptId]);
over($o->kod === 403, 'Pozerateľ nemôže zapísať Uvarené', $o->popis());
$o = akcia($babka, $csrfBabka, 'get_logs', ['recipe_id' => (string) $receptId]);
over(uspech($o), 'Pozerateľ si môže pozrieť históriu receptu', $o->popis());

// Čeština: jazyk z Nastavení, potom stránka po česky (slovník + preklad.js), upozornenia podľa účtu
$o = akcia($babka, $csrfBabka, 'jazyk_nastav', ['jazyk' => 'cs']);
over(uspech($o), 'Jazyk sa dá prepnúť na češtinu', $o->popis());
$o = $babka->get('index.php');
over(str_contains($o->telo, 'data-jazyk="cs"') && str_contains($o->telo, 'lang/cs.js?v=') && str_contains($o->telo, 'preklad.js?v='),
    'Stránka sa načíta po česky (slovník a prekladač)', $o->popis());
$o = $babka->get('lang/cs.js');
over($o->kod === 200 && str_contains($o->telo, '"Přidat recept"'), 'Slovník lang/cs.js sa dá stiahnuť', $o->popis());
$o = $babka->get('preklad.js');
over($o->kod === 200 && str_contains($o->telo, 'MutationObserver'), 'Prekladač preklad.js sa dá stiahnuť', $o->popis());
over(($babka->cookies['recepty_jazyk'] ?? '') === 'cs', 'Jazyk si zapamätá aj prihlasovacia stránka (cookie)');
$o = akcia($babka, $csrfBabka, 'preklad_doplnit', ['texty' => json_encode(['Mlieko', 'Múka hladká', '15 min'])]);
over(nespadla($o) && (!$plny || (($o->json()['preklady']['Mlieko'] ?? '') === 'Mléko' && ($o->json()['preklady']['Múka hladká'] ?? '') === 'Mouka hladká')),
    $plny ? 'Suroviny majú český preklad vopred (Mlieko → Mléko)' : 'Preklad údajov bez migrácie nespadne', $o->popis());
$o = akcia($babka, $csrfBabka, 'jazyk_nastav', ['jazyk' => 'xx']);
over(($o->json()['success'] ?? null) === false, 'Neznámy jazyk sa odmietne', $o->popis());

// Zmena roly v Správe platí hneď (bez odhlásenia)
if ($idPozeratela > 0) {
    if ($rodiny) {
        $o = $p->post('rodina.php', ['akcia' => 'rola', 'csrf_token' => $csrfRodina, 'clen' => (string) $idPozeratela, 'rola' => 'member']);
        over(in_array($o->kod, [301, 302, 303], true), 'Správca rodiny zmení pozerateľa na člena', $o->popis());
    } else {
        $o = $p->post('admin/index.php', ['action' => 'zmen_rolu', 'csrf_token' => $csrfSprava, 'user_id' => (string) $idPozeratela, 'role' => 'user']);
        over($o->kod === 200 && str_contains($o->telo, 'Rola zmenená'), 'Admin zmení rolu pozerateľa na Používateľa', $o->popis());
    }
    $o = akcia($babka, $csrfBabka, 'rate_recipe', ['recipe_id' => (string) $receptId, 'rating' => '4']);
    over(uspech($o), 'Nová rola platí hneď — teraz už môže hodnotiť', $o->popis());
    $o = $p->post('admin/index.php', ['action' => 'delete_user', 'csrf_token' => $csrfSprava, 'user_id' => (string) $idPozeratela]);
    over($o->kod === 200 && str_contains($o->telo, 'Používateľ zmazaný'), 'Testovací účet sa zmaže', $o->popis());
} else {
    over(false, 'Účet pozerateľa sa našiel v Správe');
}

/* ---------------------------------------------------------------------- */
/* 9b. Rodiny (4.0): registrácia, oddelené dáta, pozvánka, zmazanie účtu   */
/* ---------------------------------------------------------------------- */
echo "\nRodiny\n";
if (!$rodiny) {
    $o = (new Prehliadac($adresa))->get('registracia.php');
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Registrácia zatiaľ nie je zapnutá'), 'Bez migrácie je registrácia vypnutá', $o->popis());
} else {
    $o = (new Prehliadac($adresa))->get('login.php');
    // Obnova hesla potrebuje sql/migracia-4.1.sql — predošlá verzia ju už môže mať (od V4.1.0)
    $obnova = str_contains($o->telo, 'zabudnute-heslo.php');
    over(!$plny || $obnova, 'S aktuálnou databázou je obnova hesla zapnutá');
    over(str_contains($o->telo, 'registracia.php') && str_contains($o->telo, $obnova ? 'zabudnute-heslo.php' : 'recepty@cambalik.eu'),
        'Prihlásenie ponúka registráciu a pomoc so zabudnutým heslom', $o->popis());

    // Nová rodina: registrácia → bez rodiny → založenie
    $cudzi = new Prehliadac($adresa);
    $menoCudzi = 'cudzi' . $znacka;
    $hesloCudzi = 'cudzie-heslo-' . $znacka;
    $o = $cudzi->get('registracia.php');
    $csrf = (string) csrf_zo_stranky($o->telo);
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'name="email"') && !str_contains($o->telo, 'full_name'),
        'Registrácia pýta len meno, e-mail a heslo', $o->popis());
    $o = $cudzi->post('registracia.php', ['csrf_token' => $csrf, 'username' => $menoCudzi, 'email' => $menoCudzi . '@example.com',
        'password' => $hesloCudzi, 'password2' => 'ine-heslo-123']);
    over($o->kod === 200 && str_contains($o->telo, 'Heslá sa nezhodujú'), 'Registrácia odmietne rozdielne heslá', $o->popis());
    $o = $cudzi->post('registracia.php', ['csrf_token' => $csrf, 'username' => $menoCudzi, 'email' => $menoCudzi . '@example.com',
        'password' => $hesloCudzi, 'password2' => $hesloCudzi]);
    over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'rodina.php'), 'Registrácia prihlási a pošle vybrať rodinu', $o->popis());
    $o = $cudzi->get('index.php');
    over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'rodina.php'), 'Bez rodiny appka pošle na výber rodiny', $o->popis());
    $o = $cudzi->get('rodina.php');
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Založiť novú rodinu'), 'Stránka Rodina ponúkne založenie a pripojenie', $o->popis());
    $o = $cudzi->post('rodina.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'zalozit', 'nazov' => 'Cudzia rodina ' . $znacka]);
    $o = $cudzi->get('rodina.php');
    $kod = preg_match('/pozvanka=([A-Z0-9]+)/', $o->telo, $m) ? $m[1] : '';
    over($o->kod === 200 && str_contains($o->telo, 'Pozvať do rodiny') && $kod !== '', 'Zakladateľ je správca rodiny a má pozývací odkaz', $o->popis());

    // Oddelené dáta: recept prvej rodiny druhá nevidí ani nezmení
    $o = $cudzi->get('index.php');
    $csrfCudzi = (string) csrf_zo_stranky($o->telo);
    over($o->kod === 200 && bez_chyby($o) && !isset(recepty_zo_stranky($o->telo)[$receptId]), 'Iná rodina nevidí recepty prvej rodiny', $o->popis());
    $o = akcia($cudzi, $csrfCudzi, 'get_logs', ['recipe_id' => (string) $receptId]);
    over($o->kod === 404, 'Iná rodina nedostane históriu cudzieho receptu', $o->popis());
    $o = akcia($cudzi, $csrfCudzi, 'rate_recipe', ['recipe_id' => (string) $receptId, 'rating' => '1']);
    over($o->kod === 404, 'Iná rodina nemôže hodnotiť cudzí recept', $o->popis());
    $o = akcia($cudzi, $csrfCudzi, 'delete_recipe', ['recipe_id' => (string) $receptId]);
    over($o->kod === 404 && isset(recepty_zo_stranky($p->get('index.php')->telo)[$receptId]), 'Iná rodina nemôže zmazať cudzí recept', $o->popis());
    $o = $cudzi->get('admin/index.php');
    over($o->kod === 403, 'Správca rodiny nemá Správu appky', $o->popis());
    $o = $p->get('admin/index.php');
    over(str_contains($o->telo, 'Cudzia rodina ' . $znacka), 'Správca appky vidí novú rodinu v Správe', $o->popis());

    // 4.3: nová rodina nemá AI, kým ju správca appky nepovolí
    $o = $p->get('admin/rodiny.php');
    $prepinac = str_contains($o->telo, 'value="rodina_ai"');
    over(!$plny || $prepinac, 'Správa → Rodiny ponúka povolenie AI (4.3)', $o->popis());
    if ($prepinac) {
        $idNovej = preg_match('/Cudzia rodina ' . $znacka . '<\/strong>.*?name="rodina_id" value="(\d+)"/s', $o->telo, $m) ? $m[1] : '';
        over(str_contains($cudzi->get('rodina.php')->telo, 'zatiaľ nie je povolená'), 'Nová rodina nemá umelú inteligenciu', $o->popis());
        $o = $p->post('admin/rodiny.php', ['action' => 'rodina_ai', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'rodina_id' => $idNovej, 'povolit' => '1']);
        over(str_contains($o->telo, 'má povolenú umelú inteligenciu')
            && !str_contains($cudzi->get('rodina.php')->telo, 'zatiaľ nie je povolená'), 'Správca appky povolí rodine umelú inteligenciu', $o->popis());
    }

    // Limity rodiny (Správa → Rodiny): najviac 1 recept
    $o = $p->get('admin/rodiny.php');
    $idCudzej = preg_match('/Cudzia rodina ' . $znacka . '<\/strong>.*?name="rodina_id" value="(\d+)"/s', $o->telo, $m) ? $m[1] : '';
    over($o->kod === 200 && bez_chyby($o) && $idCudzej !== '' && str_contains($o->telo, 'name="limit[max_receptov]"'),
        'Správa → Rodiny ukáže rodinu aj s limitmi', $o->popis());
    $o = $p->post('admin/rodiny.php', ['action' => 'rodina_limity', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'rodina_id' => $idCudzej,
        // curl (CURLOPT_POSTFIELDS) vnorené pole nepošle — kľúče limit[...] treba vypísať
        'limit[max_receptov]' => '1', 'limit[ai_foto]' => '', 'limit[ai_asistent]' => '3', 'poznamka' => 'podporili projekt ' . $znacka]);
    over($o->kod === 200 && str_contains($o->telo, 'Limity rodiny sú uložené') && str_contains($o->telo, 'value="podporili projekt ' . $znacka . '"')
        && str_contains($o->telo, 'name="limit[max_receptov]" value="1"'),
        'Správca appky uloží limity a poznámku rodiny', $o->popis());
    $o = akcia($cudzi, $csrfCudzi, 'add_recipe', ['name' => 'Prvý recept ' . $znacka, 'category' => 'Polievky']);
    over(uspech($o), 'Rodina pridá recept do limitu', $o->popis());
    $o = akcia($cudzi, $csrfCudzi, 'add_recipe', ['name' => 'Druhý recept ' . $znacka, 'category' => 'Polievky']);
    over(($o->json()['success'] ?? null) === false && str_contains((string) ($o->json()['error'] ?? ''), 'najviac receptov'),
        'Nad limit receptov rodina recept nepridá', $o->popis());
    $o = $cudzi->get('rodina.php');
    over(str_contains($o->telo, 'Limity rodiny') && preg_match('~\b1 / 1\b~', $o->telo) === 1, 'Správca rodiny vidí limity rodiny', $o->popis());
    $o = $cudzi->get('admin/rodiny.php');
    over($o->kod === 403, 'Správca rodiny nemá Správu → Rodiny', $o->popis());

    // Pozvánka: registrácia cez odkaz → rovno v rodine
    $clen = new Prehliadac($adresa);
    $menoClen = 'clen' . $znacka;
    $o = $clen->get('registracia.php?pozvanka=' . $kod);
    over(str_contains($o->telo, 'Cudzia rodina ' . $znacka), 'Odkaz s pozvánkou ukáže názov rodiny', $o->popis());
    $o = $clen->post('registracia.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'pozvanka' => $kod, 'username' => $menoClen,
        'email' => $menoClen . '@example.com', 'password' => 'clenske-heslo', 'password2' => 'clenske-heslo']);
    over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'index.php'), 'Registrácia s pozvánkou rovno pripojí k rodine', $o->popis());
    $o = $cudzi->get('rodina.php');
    over(str_contains($o->telo, $menoClen) && !str_contains($o->telo, '@example.com'), 'Správca rodiny vidí nového člena (bez e-mailu)', $o->popis());

    // 4.1: maily — uvítanie po registrácii a zabudnuté heslo (MAIL_PRIECINOK namiesto SMTP)
    $maily = (string) getenv('MAIL_PRIECINOK');
    $mailPre = static function (string $komu, string $hladane) use ($maily): string {
        foreach (glob($maily . '/*.txt') ?: [] as $subor) {
            $obsah = (string) file_get_contents($subor);
            if (str_contains($obsah, "Komu: $komu\n") && str_contains($obsah, $hladane)) {
                return $obsah;
            }
        }
        return '';
    };
    over($mailPre($menoClen . '@example.com', "Vitaj, $menoClen!") !== '', 'Po registrácii príde uvítací mail');
    $hesloClen = 'clenske-heslo';
    // 4.5: heslo v Môj účet sa nedá skúšať donekonečna (zvláštny účet, aby sa nezablokoval člen)
    $brzda = new Prehliadac($adresa);
    $o = $brzda->get('registracia.php?kod=' . $kod);
    $o = $brzda->post('registracia.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'pozvanka' => $kod, 'username' => "brzda$znacka",
        'email' => "brzda$znacka@example.com", 'password' => 'clenske-heslo', 'password2' => 'clenske-heslo']);
    $skus = static function (string $heslo) use ($brzda): string {
        $o = $brzda->get('ucet.php');
        $brzda->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'zmazat', 'heslo' => $heslo, 'potvrdenie' => '1']);
        return $brzda->get('ucet.php')->telo;
    };
    for ($i = 0; $i < 5; $i++) {
        $telo = $skus('zle-heslo');
    }
    over(str_contains($telo, 'Heslo nesedí'), 'Zlé heslo v Môj účet sa odmietne', hlaska_spravy($telo));
    $telo = $skus('clenske-heslo');
    over(str_contains($telo, 'Priveľa pokusov'), 'Po piatich zlých heslách Môj účet ďalšie neskúša (4.5)', hlaska_spravy($telo));
    // zvláštny účet z rodiny preč, ďalšie kontroly rátajú jej členov
    $o = $cudzi->get('rodina.php');
    if (preg_match('~name="clen" value="(\d+)">\s*<label[^>]*><span>Rola pre:</span> <span translate="no">brzda' . $znacka . '<~', $o->telo, $m)) {
        $cudzi->post('rodina.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'vyhodit', 'clen' => $m[1]]);
    }
    over(!str_contains($cudzi->get('rodina.php')->telo, "brzda$znacka"), 'Správca rodiny člena odoberie', $o->popis());
    $host = new Prehliadac($adresa);
    $o = $host->get('zabudnute-heslo.php');
    if (!$obnova) {
        over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Obnova hesla e-mailom nie je zapnutá'), 'Bez migrácie je obnova hesla vypnutá', $o->popis());
    } else {
        $o = $host->post('zabudnute-heslo.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'kto' => 'nikto@example.com']);
        over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Ak taký účet existuje') && $mailPre('nikto@example.com', 'token=') === '',
            'Neznámy e-mail dostane rovnakú odpoveď a žiadny mail', $o->popis());
        $o = $host->get('zabudnute-heslo.php');
        $o = $host->post('zabudnute-heslo.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'kto' => $menoClen]);
        $token = preg_match('/nove-heslo\.php\?token=([a-f0-9]{64})/', $mailPre($menoClen . '@example.com', 'token='), $m) ? $m[1] : '';
        over(str_contains($o->telo, 'Ak taký účet existuje') && $token !== '', 'Odkaz na nové heslo príde mailom', $o->popis());
        $o = $host->get('nove-heslo.php?token=' . $token);
        $o = $host->get('nove-heslo.php?token=' . $token); // otvorenie odkazu token neminie
        over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'name="password2"'), 'Odkaz ukáže formulár aj po druhom otvorení', $o->popis());
        $o = $host->post('nove-heslo.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'token' => $token, 'password' => 'nove-heslo-123', 'password2' => 'nove-heslo-123']);
        over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'nove-heslo=1'), 'Nové heslo sa uloží', $o->popis());
        $o = $host->get('nove-heslo.php?token=' . $token);
        over(str_contains($o->telo, 'Odkaz už neplatí'), 'Použitý odkaz už neplatí', $o->popis());
        $clen = new Prehliadac($adresa);
        $o = $clen->get('login.php');
        $o = $clen->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'username' => $menoClen, 'password' => 'nove-heslo-123']);
        over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'index.php'), 'S novým heslom sa dá prihlásiť', $o->popis());
        $hesloClen = 'nove-heslo-123';
    }
    $clen = new Prehliadac($adresa);
    $o = $clen->get('login.php');
    $o = $clen->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'username' => $menoClen, 'password' => $hesloClen]);
    $o = $clen->get('ucet.php');
    $o = $clen->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'email', 'email' => 'iny-' . $menoClen . '@example.com', 'heslo' => $hesloClen]);
    over(str_contains($clen->get('ucet.php')->telo, 'iny-' . $menoClen . '@example.com'), 'V Môj účet sa dá zmeniť e-mail', $o->popis());

    // 4.1: dvojité overenie — kód e-mailom aj z overovacej appky (vlastný výpočet TOTP, nie z appky)
    if ($plny) {
        $totp = static function (string $base32, int $krok): string {
            $bity = '';
            foreach (str_split($base32) as $z) {
                $bity .= str_pad(decbin((int) strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $z)), 5, '0', STR_PAD_LEFT);
            }
            $kluc = implode('', array_map(static fn(string $b): string => chr((int) bindec($b)), array_filter(str_split($bity, 8), static fn(string $b): bool => strlen($b) === 8)));
            $h = hash_hmac('sha1', pack('J', $krok), $kluc, true);
            $od = ord($h[19]) & 0x0F;
            return str_pad((string) ((unpack('N', substr($h, $od, 4))[1] & 0x7FFFFFFF) % 1000000), 6, '0', STR_PAD_LEFT);
        };
        $kodZMailu = static function (string $komu) use ($maily): string {
            $subory = glob($maily . '/*.txt') ?: [];
            foreach ($subory as $subor) {
                $obsah = (string) file_get_contents($subor);
                if (str_contains($obsah, "Komu: $komu\n") && preg_match('/^(\d{6})$/m', $obsah, $m)) {
                    unlink($subor); // ďalší kód sa nesmie zameniť so starým
                    return $m[1];
                }
            }
            return '';
        };
        $prihlas = static function () use ($adresa, $menoClen, $hesloClen): array {
            $x = new Prehliadac($adresa);
            $o = $x->get('login.php');
            $o = $x->post('login.php', ['action' => 'password_login', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'username' => $menoClen, 'password' => $hesloClen, 'remember' => '1']);
            return [$x, $o];
        };
        $email = 'iny-' . $menoClen . '@example.com';
        $o = $clen->get('ucet.php');
        $o = $clen->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_email', 'heslo' => $hesloClen]);
        $o = $clen->get('ucet.php');
        $o = $clen->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_potvrd', 'kod' => $kodZMailu($email)]);
        over(str_contains($clen->get('ucet.php')->telo, 'Zapnuté: kód e-mailom'), 'Dvojité overenie e-mailom sa zapne po správnom kóde', $o->popis());

        [$dva, $o] = $prihlas();
        over(str_contains($o->presmerovanie(), 'overenie.php') && !isset($dva->cookies['recepty_remember']), 'Po hesle sa pýta kód a zariadenie sa ešte nezapamätá', $o->popis());
        over(in_array($dva->get('index.php')->kod, [301, 302, 303], true), 'Bez kódu sa do appky nedá dostať');
        $kod = $kodZMailu($email);
        $o = $dva->get('overenie.php');
        $o = $dva->post('overenie.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'kod' => $kod === '000000' ? '111111' : '000000']);
        over($o->kod === 200 && str_contains($o->telo, 'Kód nesedí'), 'Zlý kód sa odmietne', $o->popis());
        $o = $dva->post('overenie.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'kod' => $kod]);
        over(str_contains($o->presmerovanie(), 'index.php') && isset($dva->cookies['recepty_remember']), 'Správny kód z e-mailu prihlási', $o->popis());

        // Zmena e-mailu platí až po kóde z novej adresy (preklep by účet zamkol)
        $novyEmail = 'novy-' . $menoClen . '@example.com';
        $o = $dva->get('ucet.php');
        $o = $dva->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'email', 'email' => $novyEmail, 'heslo' => $hesloClen]);
        $o = $dva->get('ucet.php');
        over(str_contains($o->telo, 'value="' . $email . '"'), 'E-mail sa bez kódu nezmení', $o->popis());
        $o = $dva->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_potvrd', 'kod' => $kodZMailu($novyEmail)]);
        $o = $dva->get('ucet.php');
        over(str_contains($o->telo, 'value="' . $novyEmail . '"'), 'Po kóde z novej adresy sa e-mail zmení', $o->popis());

        $o = $dva->get('ucet.php');
        $o = $dva->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_appka', 'heslo' => $hesloClen]);
        $o = $dva->get('ucet.php');
        $kluc = preg_match('/id="dfKluc">([A-Z2-7 ]+)</', $o->telo, $m) ? str_replace(' ', '', $m[1]) : '';
        $krok = intdiv(time(), 30);
        over(str_contains($o->telo, 'data-odkaz="otpauth://totp/') && str_contains($o->telo, 'qrcode.js') && $dva->get('qrcode.js')->kod === 200, 'Pri overovacej appke je QR kód');
        $o = $dva->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_potvrd', 'kod' => $totp($kluc, $krok)]);
        over(strlen($kluc) === 32 && str_contains($dva->get('ucet.php')->telo, 'Zapnuté: overovacia appka'), 'Overovacia appka sa pridá po správnom kóde', $o->popis());
        [$tri, $o] = $prihlas();
        $o = $tri->get('overenie.php');
        $o = $tri->post('overenie.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'kod' => $totp($kluc, $krok + 1)]); // kód z potvrdenia sa druhýkrát použiť nedá
        over(str_contains($o->presmerovanie(), 'index.php'), 'Kód z overovacej appky prihlási', $o->popis());

        $o = $tri->get('ucet.php');
        $o = $tri->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'df_vypni', 'heslo' => $hesloClen]);
        [$clen, $o] = $prihlas();
        over(str_contains($o->presmerovanie(), 'index.php'), 'Po vypnutí sa prihlási len heslom', $o->popis());
    }

    // 4.2: spriatelené rodiny (bez sql/migracia-4.2.sql sa časť na stránke Rodina neukáže)
    $o = $cudzi->get('rodina.php');
    $zdielanie = str_contains($o->telo, 'id="spriatelene"');
    over(!$plny || $zdielanie, 'S aktuálnou databázou sú spriatelené rodiny zapnuté');
    if ($zdielanie) {
        $naRodinu = static function (Prehliadac $kto, array $polia): string {
            $csrfR = (string) csrf_zo_stranky($kto->get('rodina.php')->telo);
            $kto->post('rodina.php', ['csrf_token' => $csrfR] + $polia);
            return $kto->get('rodina.php')->telo;
        };
        $doma = $naRodinu($p, ['akcia' => 'zd_kod']);
        $kodZd = preg_match('/id="zdielanieKod">([A-Z0-9 ]+)</', $doma, $m) ? str_replace(' ', '', $m[1]) : '';
        over($kodZd !== '' && !str_contains($doma, 'pozvanka=' . $kodZd), 'Správca rodiny vytvorí kód na zdieľanie (iný ako pozývací)');
        $csrfP = (string) csrf_zo_stranky($p->get('index.php')->telo); // $csrf vyššie prepísala registrácia druhej rodiny
        $o = akcia($p, $csrfP, 'add_recipe', ['name' => "Tajný recept $znacka", 'category' => 'Polievky', 'len_rodina_je' => '1', 'len_rodina' => '1']);
        $idTajny = (int) ($o->json()['id'] ?? 0);
        over(uspech($o) && (recepty_zo_stranky($p->get('index.php')->telo)[$idTajny]['lenRodina'] ?? false) === true,
            'Recept sa dá nechať len pre vlastnú rodinu', $o->popis());

        over(str_contains($naRodinu($cudzi, ['akcia' => 'zd_poziadat', 'kod' => 'NEPLATNYKOD']), 'Kód na zdieľanie nepoznám'),
            'Neplatný kód na zdieľanie nič neprezradí');
        over(str_contains($naRodinu($cudzi, ['akcia' => 'zd_poziadat', 'kod' => $kodZd]), 'Žiadosť je odoslaná'), 'Iná rodina požiada o recepty');
        $o = $cudzi->get("spriatelene.php?recept=$receptId");
        over(in_array($o->kod, [301, 302, 303], true), 'Bez povolenia cudzí recept neuvidí', $o->popis());

        $doma = $p->get('rodina.php')->telo;
        $idB = preg_match('/name="rodina" value="(\d+)"/', $doma, $m) ? $m[1] : '';
        over($idB !== '' && str_contains($doma, 'Cudzia rodina ' . $znacka) && str_contains($doma, 'value="zd_povolit"'),
            'Správca vidí žiadosť s tlačidlom Povoliť');
        $naRodinu($p, ['akcia' => 'zd_povolit', 'rodina' => $idB]);

        $o = $cudzi->get('spriatelene.php');
        over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, "recept=$receptId\"") && !str_contains($o->telo, "Tajný recept $znacka"),
            'Po povolení vidí recepty, skrytý nie', $o->popis());
        over(str_contains($cudzi->get('index.php')->telo, 'href="spriatelene.php"') && !isset(recepty_zo_stranky($cudzi->get('index.php')->telo)[$receptId]),
            'Appka ponúkne prepínač, cudzie recepty sa medzi vlastné nenačítajú');
        $o = $cudzi->get("spriatelene.php?recept=$receptId");
        over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Múka hladká') && !str_contains($o->telo, "<b>&\"'"),
            'Cudzí recept ukáže suroviny a bezpečne vypísaný postup', $o->popis());
        $o = $cudzi->get("spriatelene.php?recept=$idTajny");
        over(!str_contains($o->telo, "Tajný recept $znacka"), 'Skrytý recept sa nedá otvoriť ani priamo', $o->popis());
        over(akcia($cudzi, $csrfCudzi, 'delete_recipe', ['recipe_id' => (string) $receptId])->kod === 404, 'Ani po povolení sa cudzí recept nedá zmazať');

        $kopia = static function (Prehliadac $kto, string $akcia) use ($receptId): string {
            $csrfK = (string) csrf_zo_stranky($kto->get('index.php')->telo);
            $kto->post('spriatelene.php', ['csrf_token' => $csrfK, 'recept' => (string) $receptId, 'akcia' => $akcia]);
            return $kto->get("spriatelene.php?recept=$receptId")->telo;
        };
        over(str_contains($kopia($cudzi, 'kopia'), 'najviac receptov'), 'Kópia rešpektuje limit receptov rodiny');
        $o = $p->get('admin/rodiny.php');
        $p->post('admin/rodiny.php', ['action' => 'rodina_limity', 'csrf_token' => (string) csrf_zo_stranky($o->telo), 'rodina_id' => $idCudzej,
            'limit[max_receptov]' => '0']);
        over(str_contains($kopia($cudzi, 'kopia'), 'Recept je uložený medzi vašimi'), 'Uložiť k nám vytvorí kópiu');
        $original = recepty_zo_stranky($p->get('index.php')->telo)[$receptId] ?? [];
        $nasa = null;
        foreach (recepty_zo_stranky($cudzi->get('index.php')->telo) as $r) {
            if (($r['name'] ?? '') === ($original['name'] ?? '?')) {
                $nasa = $r;
            }
        }
        over($nasa !== null && !empty($nasa['imagePath']) && $nasa['imagePath'] !== ($original['imagePath'] ?? '') && $cudzi->get($nasa['imagePath'])->kod === 200 && !empty($nasa['suroviny']),
            'Kópia má vlastný súbor fotky aj suroviny', json_encode($nasa, JSON_UNESCAPED_UNICODE));

        akcia($cudzi, $csrfCudzi, 'shopping_clear', ['mode' => 'all']);
        over(str_contains($kopia($cudzi, 'nakup'), 'Suroviny sú v nákupe')
            && in_array('Múka hladká', array_column(akcia($cudzi, $csrfCudzi, 'shopping_get')->json()['items'] ?? [], 'nazov'), true),
            'Do nákupu pridá suroviny do vlastného zoznamu');

        $idClena = preg_match('/name="clen" value="(\d+)"/', $cudzi->get('rodina.php')->telo, $m) ? $m[1] : '';
        $naRodinu($cudzi, ['akcia' => 'rola', 'clen' => $idClena, 'rola' => 'viewer']);
        $o = $clen->get("spriatelene.php?recept=$receptId");
        over($o->kod === 200 && !str_contains($o->telo, 'value="kopia"'), 'Pozerateľ cudzí recept vidí, ale neukladá', $o->popis());
        over(str_contains($kopia($clen, 'kopia'), 'Si pozerateľ'), 'Kópiu od pozerateľa server odmietne');
        $naRodinu($cudzi, ['akcia' => 'rola', 'clen' => $idClena, 'rola' => 'member']);

        $naRodinu($p, ['akcia' => 'zd_zrusit', 'rodina' => $idB]);
        $o = $cudzi->get("spriatelene.php?recept=$receptId");
        over(in_array($o->kod, [301, 302, 303], true), 'Po zrušení prístupu cudzie recepty hneď nevidí', $o->popis());
        akcia($p, $csrfP, 'delete_recipe', ['recipe_id' => (string) $idTajny]);
    }

    // Zmazanie účtu: jediný správca s členmi nie, člen áno, potom posledný aj s rodinou
    $o = $cudzi->get('ucet.php');
    over($o->kod === 200 && bez_chyby($o) && str_contains($o->telo, 'Si jediný správca rodiny'), 'Jediný správca rodiny s členmi sa nezmaže', $o->popis());
    $o = $clen->get('ucet.php');
    $o = $clen->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'zmazat', 'heslo' => 'zle-heslo', 'potvrdenie' => '1']);
    over(str_contains($clen->get('ucet.php')->telo, 'Heslo nesedí'), 'Zmazanie účtu so zlým heslom sa odmietne', $o->popis());
    $o = $clen->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($clen->get('ucet.php')->telo), 'akcia' => 'zmazat', 'heslo' => $hesloClen, 'potvrdenie' => '1']);
    over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'zmazany=1'), 'Člen si zmaže vlastný účet', $o->popis());
    $o = $cudzi->get('ucet.php');
    over(str_contains($o->telo, 'Si posledný člen rodiny'), 'Posledný člen vie, že sa zmaže aj rodina', $o->popis());
    $o = $cudzi->post('ucet.php', ['csrf_token' => (string) csrf_zo_stranky($o->telo), 'akcia' => 'zmazat', 'heslo' => $hesloCudzi, 'potvrdenie' => '1']);
    over(in_array($o->kod, [301, 302, 303], true) && !str_contains($p->get('admin/index.php')->telo, 'Cudzia rodina ' . $znacka),
        'Posledný člen sa zmaže aj s rodinou', $o->popis());
    $o = (new Prehliadac($adresa))->post('login.php', ['action' => 'password_login', 'username' => $menoCudzi, 'password' => $hesloCudzi]);
    over(!in_array($o->kod, [301, 302, 303], true) || !str_contains($o->presmerovanie(), 'index.php'), 'Zmazaný účet sa už neprihlási', $o->popis());
}

/* ---------------------------------------------------------------------- */
/* 10. Zostať prihlásený a odhlásenie                                      */
/* ---------------------------------------------------------------------- */
echo "\nZostať prihlásený a odhlásenie\n";
$zapamatane = new Prehliadac($adresa);
$zapamatane->cookies = array_intersect_key($p->cookies, ['recepty_remember' => true]);
over(isset($zapamatane->cookies['recepty_remember']), 'Prihlásenie so „Zostať prihlásený" uložilo cookie zariadenia');
$o = $zapamatane->get('index.php');
over($o->kod === 200 && bez_chyby($o), 'Zapamätané zariadenie sa dostane do appky bez hesla', $o->popis());

$o = $p->get('logout.php');
over(in_array($o->kod, [301, 302, 303], true) && str_contains($o->presmerovanie(), 'login.php'), 'Odhlásenie presmeruje na prihlásenie', $o->popis());
$o = $p->get('index.php');
over(in_array($o->kod, [301, 302, 303], true), 'Po odhlásení sa do appky nedá dostať', $o->popis());

echo "\n" . ($chyby === 0 ? "Všetky kontroly prešli.\n" : "Počet zlyhaných kontrol: $chyby\n");
exit($chyby === 0 ? 0 : 1);
