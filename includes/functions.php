<?php
if (!defined('APP_BEZ_SESSION') && session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/webpush.php';
/**
 * functions.php — CSRF ochrana + CRUD logika nad receptami.
 *
 * Prihlásenie/odhlásenie/registrácia je teraz VLASTNÉ (pozri includes/auth.php).
 * Očakáva, že premenná $pdo (PDO inštancia z config.php) je už definovaná.
 */

// Meno AI asistentky (3.7) — v okne asistenta, v pozdrave, v sprievodcovi aj v pokynoch pre AI
const ASISTENT_MENO = 'Varečka';
// Ako ju ľudia môžu osloviť (aj keď to rozpoznávanie reči napíše inak)
const ASISTENT_OSLOVENIA = ['Varečka', 'Vareška', 'Varecha', 'Varička', 'Varečko', 'Vareško', 'Varenka', 'Barečka'];


require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/rodiny.php'; // 4.0: rodiny, pozvánky, oddelené dáta rodín
require_once __DIR__ . '/preklad.php'; // jazyk appky (3.8): slovenčina / čeština

/* ======================================================================
   CSRF ochrana
   ====================================================================== */

// Uistite sa, že session je spustená na začiatku každého skriptu
if (!defined('APP_BEZ_SESSION') && session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Vygeneruje alebo vráti existujúci CSRF token zo session
 */
function csrf_token(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Overí, či odoslaný token zodpovedá tokenu v session
 */
function csrf_verify(?string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $token);
}
/* ======================================================================
   current_user(), is_logged_in(), is_admin(), require_login(),
   get_current_user_id() a enforce_session_idle_timeout() sú teraz vo
   vlastnom includes/auth.php (appka má vlastné prihlasovanie).
   ====================================================================== */

/* ======================================================================
   Recepty — čítanie
   ====================================================================== */

/**
 * Vráti všetky recepty od naposledy vareného po najdávnejšie varený; recepty,
 * ktoré sa ešte nevarili, sú na konci (od najnovšie pridaného). Ostatné poradia
 * si používateľ vyberie v zozname „zoradenie".
 */
function get_all_recipes(PDO $pdo): array
{
    // LEFT JOIN: recept sa zobrazí aj vtedy, keď jeho autor v tabuľke users
    // neexistuje (napr. po presune DB sa zmenili ID používateľov, alebo bol
    // autor zmazaný). Obyčajný JOIN by taký recept potichu vynechal.
    // Zobrazuje sa celé meno autora; username len ak celé meno nie je vyplnené.
    $sql = "SELECT r.*, COALESCE(NULLIF(TRIM(u.full_name), ''), u.username, 'neznámy') AS created_by_username
            FROM recipes r
            LEFT JOIN users u ON u.id = r.created_by
            WHERE 1 = 1" . rodina_sql('r.family_id') . " -- 4.0: len recepty vlastnej rodiny
            ORDER BY (r.last_made_date IS NULL) ASC, r.last_made_date DESC, r.id DESC";
    return $pdo->query($sql)->fetchAll();
}

function get_recipe(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?' . rodina_sql()); // 4.0: recept inej rodiny „neexistuje"
    $stmt->execute([$id]);
    $recipe = $stmt->fetch();
    return $recipe ?: null;
}

/** Koľko dní ubehlo od poslednej prípravy (alebo null, ak sa ešte nikdy nerobil). */
function days_since(?string $date): ?int
{
    if ($date === null) {
        return null;
    }
    $diff = (new DateTime())->diff(new DateTime($date));
    return (int) $diff->days;
}

/* ======================================================================
   Spoločná validácia vstupov pre add/update
   ====================================================================== */

/**
 * Skontroluje a znormalizuje vstupy z formulára. Vracia buď
 * ['error' => '...'] alebo ['name'=>, 'ingredientsJson'=>, 'url'=>, 'lastMadeDate'=>].
 */
function validate_recipe_input(string $name, ?string $lastMadeDate): array
{
    $name = trim($name);
    if ($name === '') {
        return ['error' => 'Názov receptu je povinný.'];
    }
    if (mb_strlen($name) > 150) {
        return ['error' => 'Názov receptu je príliš dlhý (max 150 znakov).'];
    }

    $lastMadeDate = ($lastMadeDate !== null && trim($lastMadeDate) !== '') ? trim($lastMadeDate) : null;

    return [
        'name'            => $name,
        'lastMadeDate'    => $lastMadeDate,
    ];
}

/* ======================================================================
   Recepty — fotky (upload, zmenšenie, mazanie)
   ====================================================================== */

/** Priečinok na disku, kam sa ukladajú fotky (mimo /includes, v koreni appky). */
function get_recipe_uploads_dir(): string
{
    return dirname(__DIR__) . '/uploads/recipes/';
}

/** Relatívna URL cesta k priečinku s fotkami (tak, ako sa ukladá do DB a používa v <img src>). */
function get_recipe_uploads_url(): string
{
    return 'uploads/recipes/';
}

/** 4.5: najviac bodov fotky — väčšia by pri otvorení zabrala viac pamäte, než PHP má (48 MP z telefónu prejde). */
const FOTKA_MAX_BODOV = 50000000;
const FOTKA_PRIVELKA = 'Fotka má priveľké rozmery. Zmenši ju a skús to znova.';

/** @param array|false $info výsledok getimagesize() */
function fotka_privelka($info): bool
{
    return is_array($info) && (float) $info[0] * (float) $info[1] > FOTKA_MAX_BODOV;
}

/**
 * Spracuje nahraný súbor z $_FILES['recipe_image']: overí ho, zmenší
 * (max 1200x800, zachová pomer strán) a uloží ako JPEG do uploads/recipes/.
 * Od verzie 2.4 to isté robí aj pre fotky objednaného jedla: iný priečinok
 * ($priecinok, napr. 'uploads/objfood/') a začiatok názvu súboru ($predpona).
 *
 * Návratové hodnoty:
 *  - []                          → žiadny súbor nebol nahraný (nič sa nedeje)
 *  - ['error' => '...']          → nahrávanie zlyhalo, chyba na zobrazenie
 *  - ['path' => 'uploads/...']   → úspech, cesta na uloženie do DB
 */
function process_recipe_image_upload(array $file, ?string $priecinok = null, string $predpona = 'recipe_'): array
{
	ini_set('memory_limit', '256M');
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['error' => 'Neplatný upload súboru.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return []; // fotka je nepovinná — jednoducho žiadna nebola priložená
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['error' => 'Fotka je príliš veľká.'];
        default:
            return ['error' => 'Nahrávanie fotky zlyhalo, skús to znova.'];
    }

    $maxBytes = 8 * 1024 * 1024; // 8 MB pred zmenšením
    if ($file['size'] > $maxBytes) {
        return ['error' => 'Fotka je príliš veľká (max 8 MB).'];
    }

    // Overíme SKUTOČNÝ typ obsahu súboru (nespoliehame sa na príponu/MIME z requestu)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['error' => 'Súbor nie je platný obrázok.'];
    }
    if (fotka_privelka($imageInfo)) {
        return ['error' => FOTKA_PRIVELKA];
    }

    $mime = $imageInfo['mime'];
    $srcImage = null;
    switch ($mime) {
        case 'image/jpeg':
            $srcImage = @imagecreatefromjpeg($file['tmp_name']);
            break;
        case 'image/png':
            $srcImage = @imagecreatefrompng($file['tmp_name']);
            break;
        case 'image/webp':
            if (function_exists('imagecreatefromwebp')) {
                $srcImage = @imagecreatefromwebp($file['tmp_name']);
            }
            break;
    }

    if (!$srcImage) {
        return ['error' => 'Povolené sú len JPG, PNG alebo WEBP obrázky.'];
    }

    // Zmenšenie na max 1200x800 (nezväčšuje menšie obrázky, len zmenšuje)
    $maxW = 1200;
    $maxH = 800;
    $origW = imagesx($srcImage);
    $origH = imagesy($srcImage);
    $ratio = min($maxW / $origW, $maxH / $origH, 1);
    $newW = max(1, (int) round($origW * $ratio));
    $newH = max(1, (int) round($origH * $ratio));

    $dstImage = imagecreatetruecolor($newW, $newH);
    // Biele pozadie — dôležité pri konverzii priehľadných PNG na JPEG
    $white = imagecolorallocate($dstImage, 255, 255, 255);
    imagefill($dstImage, 0, 0, $white);
    imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

    // Relatívna cesta (do DB a <img src>) a priečinok na disku; predvolene fotky receptov.
    $url = $priecinok ?? get_recipe_uploads_url();
    $dir = $priecinok === null ? get_recipe_uploads_dir() : dirname(__DIR__) . '/' . $priecinok;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true); // napr. uploads/objfood/ sa na serveri vytvorí pri prvej fotke
    }
    if (!is_dir($dir) || !is_writable($dir)) {
        imagedestroy($srcImage);
        imagedestroy($dstImage);
        return ['error' => 'Priečinok na fotky neexistuje alebo doň appka nemôže zapisovať (' . $url . ').'];
    }

    $filename = uniqid($predpona, true) . '.jpg';
    $fullPath = $dir . $filename;

    $saved = imagejpeg($dstImage, $fullPath, 82);

    imagedestroy($srcImage);
    imagedestroy($dstImage);

    if (!$saved) {
        return ['error' => 'Nepodarilo sa uložiť fotku na server.'];
    }

    return ['path' => $url . $filename];
}

/** Zmaže súbor fotky z disku (ak existuje). Ticho ignoruje chýbajúci súbor. */
function delete_recipe_image(?string $imagePath): void
{
    if (!$imagePath) {
        return;
    }
    $full = dirname(__DIR__) . '/' . ltrim($imagePath, '/');
    if (is_file($full)) {
        @unlink($full);
    }
}

/* ======================================================================
   Recepty — galéria fotiek (tabuľka recipe_photos). Ku každému vareniu
   môže pribudnúť fotka a staršie ostávajú, každá so svojím dátumom.
   Titulná fotka na karte je najnovšia; jej cesta je skopírovaná aj
   v recipes.image_path, takže karta, zdieľanie a staršie časti appky
   galériu poznať nemusia.
   ====================================================================== */

/** Časové pásmo appky — podľa neho sa určuje „dnes" (dátum varenia, pripomienky). */
const APP_TIMEZONE = 'Europe/Bratislava';

/** Dnešný dátum v tvare Y-m-d. */
function app_today(): string
{
    return (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('Y-m-d');
}

/**
 * 3.25: denný limit na jedného používateľa bez databázy (AI hlas, preklad cez AI) — počítadlo v súbore
 * includes/cache/limity/druh-ID-dátum.txt. Návrat: true = ešte smie (a jedno použitie sa započíta),
 * false = dnes už nie. Keď sa do cache nedá zapisovať, appka nezlyhá (limit sa vtedy nepočíta a vráti sa $priChybe).
 */
function denny_limit_pouzi(string $druh, int $userId, int $max, bool $priChybe = true): bool
{
    if ($max <= 0) {
        return true;
    }
    $priecinok = __DIR__ . '/cache/limity';
    if (!is_dir($priecinok)) {
        @mkdir($priecinok, 0775, true);
    }
    $subor = denny_limit_subor($druh, $userId);
    if (!is_file($subor)) {
        // prvé použitie dňa: staré počítadlá preč
        foreach (glob($priecinok . '/*.txt') ?: [] as $stary) {
            if (filemtime($stary) < time() - 2 * 86400) {
                @unlink($stary);
            }
        }
    }
    $f = @fopen($subor, 'c+');
    if (!$f) {
        return $priChybe;
    }
    try {
        flock($f, LOCK_EX);
        $pocet = (int) stream_get_contents($f);
        if ($pocet >= $max) {
            return false;
        }
        ftruncate($f, 0);
        rewind($f);
        fwrite($f, (string) ($pocet + 1));
        return true;
    } finally {
        flock($f, LOCK_UN);
        fclose($f);
    }
}

/** Súbor s dnešným počítadlom denného limitu. */
function denny_limit_subor(string $druh, int $userId): string
{
    return __DIR__ . '/cache/limity/' . preg_replace('/[^a-z0-9_-]/', '', $druh) . '-' . $userId . '-' . app_today() . '.txt';
}

/** 4.5: vráti jedno započítané použitie, keď sa služba nakoniec nepoužila. */
function denny_limit_vrat(string $druh, int $userId): void
{
    $subor = denny_limit_subor($druh, $userId);
    if (!is_file($subor) || !($f = @fopen($subor, 'c+'))) {
        return;
    }
    flock($f, LOCK_EX);
    $pocet = (int) stream_get_contents($f);
    ftruncate($f, 0);
    rewind($f);
    fwrite($f, (string) max(0, $pocet - 1));
    flock($f, LOCK_UN);
    fclose($f);
}

/** Dátum z formulára (Y-m-d) → ten istý reťazec, ak je platný a nie je v budúcnosti; inak null. */
function parse_app_date($value): ?string
{
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', trim($value), $m)) {
        return null;
    }
    if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
        return null;
    }
    $date = trim($value);
    return ($date >= '2000-01-01' && $date <= app_today()) ? $date : null;
}

/**
 * 3.21: odkaz receptu (pôvodný web) — len webová adresa http/https. Odkaz
 * `javascript:` alebo `data:` by po kliknutí spustil skript v appke pod účtom
 * toho, kto klikol (aj admina). „www.recept.sk" bez https:// sa doplní.
 * Návrat: platná adresa, '' pre prázdny vstup, null pre neplatnú adresu.
 */
function bezpecna_url($value): ?string
{
    if (!is_string($value)) {
        return '';
    }
    $url = trim($value);
    if ($url === '') {
        return '';
    }
    // Bez schémy („www.recept.sk/...") → doplníme https://
    if (!preg_match('~^[a-z][a-z0-9+.\-]*:~i', $url)) {
        $url = 'https://' . ltrim($url, '/');
    }
    if (mb_strlen($url) > 512 || !preg_match('~^https?://~i', $url) || filter_var($url, FILTER_VALIDATE_URL) === false) {
        return null;
    }
    return $url;
}

/** 2026-10-05 → „5. 10. 2026" (do histórie receptu). */
function format_sk_date(string $date): string
{
    $d = DateTime::createFromFormat('!Y-m-d', $date);
    return $d ? $d->format('j. n. Y') : $date;
}

/**
 * Existuje už tabuľka recipe_photos? Ak niekto nahrá novú verziu skôr, než
 * spustí sql/migracia-1.1.sql, appka funguje ďalej po starom (jedna fotka).
 */
/* ======================================================================
   Kategórie receptov (od verzie 1.5 v tabuľke kategorie_receptov, spravuje
   ich admin v admin/index.php).

   Recept má v stĺpci recipes.category uložený KĽÚČ kategórie (napr. „Fit"),
   na obrazovke sa ukazuje NÁZOV („Nízko kal. / Fit"). Premenovanie mení len
   názov, recepty sa preto prepisovať nemusia. Nová kategória má kľúč rovnaký
   ako názov, pod ktorým vznikla.
   ====================================================================== */

/** Základné kategórie — naplní ich migrácia a použijú sa, kým migrácia nie je spustená. */
const RECEPT_KATEGORIE_ZAKLAD = [
    ['Polievky', 'Polievky'],
    ['Hlavné jedlá', 'Hlavné jedlá'],
    ['Bezmäsité', 'Bezmäsité jedlá'],
    ['Fit', 'Nízko kal. / Fit'],
    ['Dezerty', 'Dezerty a pečenie'],
    ['Rýchlovky', 'Rýchlovky / Večere'],
    ['Raňajky', 'Raňajky'],
];
const KATEGORIA_MAX_DLZKA = 50; // ako stĺpec recipes.category

/** Sprievodca appkou (3.7): je v tabuľke users stĺpec prehliadka_at (sql/migracia-3.7.sql)? */
function prehliadka_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT prehliadka_at FROM users LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('PREHLIADKA: chýba stĺpec users.prehliadka_at, spusti sql/migracia-3.7.sql');
            $available = false;
        }
    }
    return $available;
}

/** Má sa používateľovi pri otvorení appky ukázať sprievodca? (ešte ho neprešiel ani nepreskočil) */
function prehliadka_ukazat(PDO $pdo, ?int $userId): bool
{
    if ($userId === null || !prehliadka_available($pdo)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT prehliadka_at FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $riadok = $stmt->fetch(PDO::FETCH_ASSOC);
    return $riadok !== false && $riadok['prehliadka_at'] === null;
}

/** Sprievodcu prešiel alebo preskočil — viac sa sám neukáže. */
function prehliadka_hotova(PDO $pdo, int $userId): void
{
    if (prehliadka_available($pdo)) {
        $pdo->prepare('UPDATE users SET prehliadka_at = NOW() WHERE id = ?')->execute([$userId]);
    }
}

// 3.15: sprievodca po častiach. Rovnaké id má KAPITOLY v script.js (kontroluje testy/prehliadka.php).
const PREHLIADKA_KAPITOLY = ['hladanie', 'recept', 'pridat', 'nakup', 'varecka', 'ostatne', 'nastavenia']; // 3.16: nastavenia
// Koľkokrát sa sprievodca ponúkne sám („Teraz nie" alebo zavretie v polovici ho len odloží)
const PREHLIADKA_PONUK_NAJVIAC = 3;

/** Sú v tabuľke users stĺpce prehliadka_kapitoly a prehliadka_ponuky (sql/migracia-3.15.sql)? */
function prehliadka_kapitoly_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT prehliadka_kapitoly, prehliadka_ponuky FROM users LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('PREHLIADKA: chýbajú stĺpce users.prehliadka_kapitoly / prehliadka_ponuky, spusti sql/migracia-3.15.sql');
            $available = false;
        }
    }
    return $available;
}

/** Prejdené časti sprievodcu (len známe id, v poradí PREHLIADKA_KAPITOLY). */
function prehliadka_kapitoly(PDO $pdo, ?int $userId): array
{
    if ($userId === null || !prehliadka_kapitoly_available($pdo)) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT prehliadka_kapitoly FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    return prehliadka_kapitoly_cisti((string) $stmt->fetchColumn());
}

/** „recept,xyz,hladanie,recept" → ['hladanie', 'recept'] (neznáme a dvojité preč). */
function prehliadka_kapitoly_cisti(string $text): array
{
    $zadane = array_map('trim', explode(',', $text));
    return array_values(array_filter(PREHLIADKA_KAPITOLY, fn ($id) => in_array($id, $zadane, true)));
}

/**
 * Stav sprievodcu od appky (3.15, akcia prehliadka_stav). $kapitoly = prejdené časti (zapíšu sa vždy).
 *   ponuknuta — sprievodca sa práve sám ukázal; po PREHLIADKA_PONUK_NAJVIAC ponukách sa už sám neukáže,
 *   priebeh   — dokončená časť (ak appku zavrie, nabudúce pokračuje od ďalšej),
 *   zatvorena — Teraz nie / Ukončiť / Stačilo: len odložený (bez migrácie 3.15 ako predtým hotový),
 *   hotova    — prešiel všetky časti,
 *   nikdy     — 4.0: Nikdy pri ponuke, sám sa už neukáže (ostane vo Viac → Prehliadka appky).
 * Vráti, či sa má sprievodca pri ďalšom otvorení ešte sám ukázať.
 */
function prehliadka_stav(PDO $pdo, int $userId, string $stav, string $kapitoly): bool
{
    if (!prehliadka_available($pdo)) {
        return false;
    }
    if (!prehliadka_kapitoly_available($pdo)) {
        if ($stav === 'hotova' || $stav === 'zatvorena' || $stav === 'nikdy') {
            prehliadka_hotova($pdo, $userId);
        }
        return prehliadka_ukazat($pdo, $userId);
    }
    $pdo->prepare('UPDATE users SET prehliadka_kapitoly = ? WHERE id = ?')
        ->execute([implode(',', prehliadka_kapitoly_cisti($kapitoly)) ?: null, $userId]);
    if ($stav === 'ponuknuta') {
        $pdo->prepare('UPDATE users SET prehliadka_ponuky = LEAST(prehliadka_ponuky + 1, 255) WHERE id = ?')->execute([$userId]);
        $pdo->prepare('UPDATE users SET prehliadka_at = NOW() WHERE id = ? AND prehliadka_at IS NULL AND prehliadka_ponuky >= ?')
            ->execute([$userId, PREHLIADKA_PONUK_NAJVIAC]);
    } elseif ($stav === 'hotova' || $stav === 'nikdy') {
        prehliadka_hotova($pdo, $userId);
    }
    if ($stav === 'hotova' || $stav === 'novinky' || $stav === 'nikdy') { // 4.0: Nikdy = ani Novinky
        prehliadka_verzia_uloz($pdo, $userId); // 3.17: videl všetko až po PREHLIADKA_OBSAH
    }
    return prehliadka_ukazat($pdo, $userId);
}

// 3.17: verzia obsahu sprievodcu = najnovšie „od" pri krokoch v KROKY (script.js, rovnaké PREHLIADKA_OBSAH).
// Kto videl staršiu, tomu sa raz ukážu len novinky. Pri nových krokoch s od: 'X.Y' ju zvýš.
const PREHLIADKA_OBSAH = '3.16';
// Rady pri prvom otvorení okna (RADY v script.js)
const PREHLIADKA_RADY = ['nakup', 'pridat', 'varecka', 'objednane']; // 3.24: bez rady k letákom (zrušené)

/** Sú v tabuľke users stĺpce prehliadka_verzia a prehliadka_rady (sql/migracia-3.17.sql)? */
function prehliadka_novinky_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT prehliadka_verzia, prehliadka_rady FROM users LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('PREHLIADKA: chýbajú stĺpce users.prehliadka_verzia / prehliadka_rady, spusti sql/migracia-3.17.sql');
            $available = false;
        }
    }
    return $available;
}

/** Pre appku: ['novinky' => dajú sa uložiť, 'verzia' => videná verzia sprievodcu (null = pred 3.16), 'rady' => ukázané rady]. */
function prehliadka_novinky(PDO $pdo, ?int $userId): array
{
    if ($userId === null || !prehliadka_novinky_available($pdo)) {
        return ['novinky' => false, 'verzia' => null, 'rady' => []];
    }
    $stmt = $pdo->prepare('SELECT prehliadka_verzia, prehliadka_rady FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $riadok = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $rady = array_map('trim', explode(',', (string) ($riadok['prehliadka_rady'] ?? '')));
    return ['novinky' => true, 'verzia' => ($riadok['prehliadka_verzia'] ?? null) ?: null,
        'rady' => array_values(array_intersect(PREHLIADKA_RADY, $rady))];
}

/** Videl sprievodcu (celého alebo novinky) až po PREHLIADKA_OBSAH. */
function prehliadka_verzia_uloz(PDO $pdo, int $userId): void
{
    if (prehliadka_novinky_available($pdo)) {
        $pdo->prepare('UPDATE users SET prehliadka_verzia = ? WHERE id = ?')->execute([PREHLIADKA_OBSAH, $userId]);
    }
}

/** Rada pri prvom otvorení okna sa ukázala — viac sa neukáže (ani na inom zariadení). */
function prehliadka_rada(PDO $pdo, int $userId, string $rada): void
{
    if (!prehliadka_novinky_available($pdo) || !in_array($rada, PREHLIADKA_RADY, true)) {
        return;
    }
    $rady = prehliadka_novinky($pdo, $userId)['rady'];
    $rady[] = $rada;
    $pdo->prepare('UPDATE users SET prehliadka_rady = ? WHERE id = ?')
        ->execute([implode(',', array_values(array_intersect(PREHLIADKA_RADY, $rady))), $userId]);
}

function recipe_categories_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM kategorie_receptov LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('KATEGÓRIE: chýba tabuľka kategorie_receptov, spusti sql/migracia-1.5.sql (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/**
 * Kategórie v poradí na zobrazenie: [['id', 'kluc', 'nazov', 'pocet', 'mimo_zoznamu'], …].
 * 'pocet' = koľko receptov ju používa. Na konci sú aj kategórie, ktoré recepty
 * používajú, ale v zozname nie sú ('mimo_zoznamu' => true) — aby sa pri úprave
 * receptu nestratili a dali sa vyfiltrovať.
 */
function get_recipe_categories(PDO $pdo, bool $vsetkyRodiny = false): array // 4.0: Správa → Kategórie počíta všetky rodiny
{
    $pocty = [];
    foreach ($pdo->query("SELECT category, COUNT(*) AS c FROM recipes WHERE category IS NOT NULL AND category <> ''" . ($vsetkyRodiny ? '' : rodina_sql()) . ' GROUP BY category') as $r) {
        $pocty[$r['category']] = (int) $r['c'];
    }
    // recipes.category sa porovnáva bez ohľadu na veľké písmená a diakritiku (ako v databáze).
    $najdiPocet = static function (string $kluc) use (&$pocty): int {
        foreach ($pocty as $hodnota => $pocet) {
            if (surovina_key((string) $hodnota) === surovina_key($kluc)) {
                unset($pocty[$hodnota]);
                return $pocet;
            }
        }
        return 0;
    };

    $kategorie = [];
    if (recipe_categories_available($pdo)) {
        $rows = $pdo->query('SELECT id, kluc, nazov FROM kategorie_receptov ORDER BY poradie, id')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $kategorie[] = ['id' => (int) $r['id'], 'kluc' => $r['kluc'], 'nazov' => $r['nazov'],
                'pocet' => $najdiPocet($r['kluc']), 'mimo_zoznamu' => false];
        }
    } else {
        foreach (RECEPT_KATEGORIE_ZAKLAD as [$kluc, $nazov]) {
            $kategorie[] = ['id' => null, 'kluc' => $kluc, 'nazov' => $nazov,
                'pocet' => $najdiPocet($kluc), 'mimo_zoznamu' => false];
        }
    }
    foreach ($pocty as $hodnota => $pocet) {
        $kategorie[] = ['id' => null, 'kluc' => (string) $hodnota, 'nazov' => (string) $hodnota,
            'pocet' => $pocet, 'mimo_zoznamu' => true];
    }
    return $kategorie;
}

/** Názov kategórie na zobrazenie podľa kľúča uloženého pri recepte. */
function recipe_category_label(array $kategorie, ?string $kluc): string
{
    if ($kluc === null || $kluc === '') {
        return '';
    }
    foreach ($kategorie as $k) {
        if (surovina_key($k['kluc']) === surovina_key($kluc)) {
            return $k['nazov'];
        }
    }
    return $kluc;
}

/** Skontroluje názov kategórie. Vráti chybu, alebo null. $okremId = kategória, ktorá sa premenúva. */
function recipe_category_name_error(PDO $pdo, string $nazov, ?int $okremId = null): ?string
{
    if ($nazov === '') {
        return 'Názov kategórie je povinný.';
    }
    if (mb_strlen($nazov, 'UTF-8') > KATEGORIA_MAX_DLZKA) {
        return 'Názov kategórie môže mať najviac ' . KATEGORIA_MAX_DLZKA . ' znakov.';
    }
    $rows = $pdo->query('SELECT id, kluc, nazov FROM kategorie_receptov')->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        if ((int) $r['id'] === $okremId) {
            continue;
        }
        if (surovina_key($r['nazov']) === surovina_key($nazov) || surovina_key($r['kluc']) === surovina_key($nazov)) {
            return "Kategória „{$r['nazov']}“ už existuje.";
        }
    }
    return null;
}

/** Pridá kategóriu na koniec zoznamu. Vráti ['success' => bool, 'error' => ?string]. */
function add_recipe_category(PDO $pdo, string $nazov): array
{
    $nazov = trim(preg_replace('/\s+/u', ' ', $nazov));
    if ($chyba = recipe_category_name_error($pdo, $nazov)) {
        return ['success' => false, 'error' => $chyba];
    }
    $poradie = (int) $pdo->query('SELECT COALESCE(MAX(poradie), 0) + 1 FROM kategorie_receptov')->fetchColumn();
    $stmt = $pdo->prepare('INSERT INTO kategorie_receptov (kluc, nazov, poradie) VALUES (?, ?, ?)');
    $stmt->execute([$nazov, $nazov, $poradie]);
    return ['success' => true, 'error' => null];
}

/** Premenuje kategóriu — mení sa len názov, kľúč pri receptoch ostáva. */
function rename_recipe_category(PDO $pdo, int $id, string $nazov): array
{
    $nazov = trim(preg_replace('/\s+/u', ' ', $nazov));
    $existuje = $pdo->prepare('SELECT COUNT(*) FROM kategorie_receptov WHERE id = ?');
    $existuje->execute([$id]);
    if (!(int) $existuje->fetchColumn()) {
        return ['success' => false, 'error' => 'Kategória neexistuje.'];
    }
    if ($chyba = recipe_category_name_error($pdo, $nazov, $id)) {
        return ['success' => false, 'error' => $chyba];
    }
    $pdo->prepare('UPDATE kategorie_receptov SET nazov = ? WHERE id = ?')->execute([$nazov, $id]);
    return ['success' => true, 'error' => null];
}

/** Posunie kategóriu v zozname o jedno miesto vyššie ($smer = -1) alebo nižšie (+1). */
function move_recipe_category(PDO $pdo, int $id, int $smer): void
{
    $ids = array_map('intval', $pdo->query('SELECT id FROM kategorie_receptov ORDER BY poradie, id')->fetchAll(PDO::FETCH_COLUMN));
    $index = array_search($id, $ids, true);
    if ($index === false) {
        return;
    }
    $novy = $index + ($smer < 0 ? -1 : 1);
    if ($novy < 0 || $novy >= count($ids)) {
        return;
    }
    [$ids[$index], $ids[$novy]] = [$ids[$novy], $ids[$index]];
    // Prečíslujeme všetky (1, 2, 3…), aby v poradí nikdy neboli dve rovnaké čísla.
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE kategorie_receptov SET poradie = ? WHERE id = ?');
        foreach ($ids as $i => $kategoriaId) {
            $stmt->execute([$i + 1, $kategoriaId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Zmaže kategóriu, ak ju nepoužíva žiadny recept. */
function delete_recipe_category(PDO $pdo, int $id): array
{
    $stmt = $pdo->prepare('SELECT kluc, nazov FROM kategorie_receptov WHERE id = ?');
    $stmt->execute([$id]);
    $kategoria = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$kategoria) {
        return ['success' => false, 'error' => 'Kategória neexistuje.'];
    }
    $pouziva = $pdo->prepare('SELECT COUNT(*) FROM recipes WHERE category = ?');
    $pouziva->execute([$kategoria['kluc']]);
    $pocet = (int) $pouziva->fetchColumn();
    if ($pocet > 0) {
        return ['success' => false, 'error' => "Kategóriu „{$kategoria['nazov']}“ používa {$pocet} " .
            ($pocet === 1 ? 'recept' : ($pocet <= 4 ? 'recepty' : 'receptov')) . '. Najprv im zmeň kategóriu.'];
    }
    $pdo->prepare('DELETE FROM kategorie_receptov WHERE id = ?')->execute([$id]);
    return ['success' => true, 'error' => null];
}

function recipes_have_photos(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM recipe_photos LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('FOTKY: chýba tabuľka recipe_photos, spusti sql/migracia-1.1.sql (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/**
 * Kedy bola fotka nahratá, podľa jej názvu: uniqid() v process_recipe_image_upload()
 * dáva „recipe_" + 8 šestnástkových znakov sekúnd. Ak názov nesedí, vráti null.
 */
function photo_date_from_path(string $imagePath): ?string
{
    if (!preg_match('/recipe_([0-9a-f]{8})[0-9a-f]{5}/i', basename($imagePath), $m)) {
        return null;
    }
    $date = (new DateTime('@' . hexdec($m[1])))->setTimezone(new DateTimeZone(APP_TIMEZONE));
    return $date->format('Y-m-d');
}

/**
 * Fotky receptov, od najnovšej. Bez $recipeId pre všetky recepty naraz (jeden dotaz).
 * Návrat: [recipe_id => [['id'=>, 'path'=>, 'date'=>'Y-m-d', 'by'=>'meno alebo ""'], ...]]
 */
function get_recipe_photos(PDO $pdo, ?int $recipeId = null): array
{
    if (!recipes_have_photos($pdo)) {
        return [];
    }
    $sql = "SELECT p.id, p.recipe_id, p.image_path, p.photo_date,
                   COALESCE(NULLIF(TRIM(u.full_name), ''), u.username, '') AS uploaded_by_name
            FROM recipe_photos p
            JOIN recipes r ON r.id = p.recipe_id
            LEFT JOIN users u ON u.id = p.uploaded_by
            WHERE 1 = 1" . rodina_sql('r.family_id') // 4.0: fotky len receptov vlastnej rodiny
        . ($recipeId !== null ? ' AND p.recipe_id = ?' : '')
        . ' ORDER BY p.recipe_id, p.photo_date DESC, p.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($recipeId !== null ? [$recipeId] : []);

    $result = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[(int) $row['recipe_id']][] = [
            'id'   => (int) $row['id'],
            'path' => $row['image_path'],
            'date' => $row['photo_date'],
            'by'   => $row['uploaded_by_name'] ?? '',
        ];
    }
    return $result;
}

/** Pridá fotku do galérie receptu. Transakciu rieši volajúci. */
function add_recipe_photo(PDO $pdo, int $recipeId, string $imagePath, string $photoDate, int $userId): void
{
    $pdo->prepare('INSERT INTO recipe_photos (recipe_id, image_path, photo_date, uploaded_by) VALUES (?, ?, ?, ?)')
        ->execute([$recipeId, $imagePath, $photoDate, $userId]);
    log_recipe_action($pdo, $recipeId, $userId, 'photo', format_sk_date($photoDate));
}

/**
 * Poistka: titulná fotka receptu, ktorá v galérii chýba (napr. migrácia ešte
 * nepreniesla starú fotku), sa do galérie doplní, aby sa pridaním novej
 * nestratila. Transakciu rieši volajúci.
 */
function adopt_cover_photo(PDO $pdo, array $recipe): void
{
    $path = $recipe['image_path'] ?? '';
    if ($path === '' || $path === null) {
        return;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM recipe_photos WHERE recipe_id = ? AND image_path = ?');
    $stmt->execute([(int) $recipe['id'], $path]);
    if ($stmt->fetchColumn()) {
        return;
    }
    $date = photo_date_from_path($path) ?? ($recipe['last_made_date'] ?: app_today());
    $pdo->prepare('INSERT INTO recipe_photos (recipe_id, image_path, photo_date, uploaded_by) VALUES (?, ?, ?, NULL)')
        ->execute([(int) $recipe['id'], $path, $date]);
}

/** Titulná fotka receptu (recipes.image_path) = najnovšia fotka z galérie, alebo žiadna. */
function refresh_recipe_cover(PDO $pdo, int $recipeId): void
{
    $pdo->prepare(
        'UPDATE recipes SET image_path = (
             SELECT p.image_path FROM recipe_photos p
             WHERE p.recipe_id = ? ORDER BY p.photo_date DESC, p.id DESC LIMIT 1
         ) WHERE id = ?'
    )->execute([$recipeId, $recipeId]);
}

/**
 * Zmaže jednu fotku z galérie — len admin (kontrola je tu, nielen v rozhraní).
 * Vráti aj čerstvý zoznam fotiek receptu, nech ho formulár hneď prekreslí.
 */
function delete_recipe_photo(PDO $pdo, int $photoId, int $userId, string $role): array
{
    if ($role !== 'admin') {
        return ['success' => false, 'error' => 'Fotky môže mazať len správca rodiny.'];
    }
    if (!recipes_have_photos($pdo)) {
        return ['success' => false, 'error' => 'Galéria fotiek ešte nie je v databáze pripravená.'];
    }

    $stmt = $pdo->prepare('SELECT p.* FROM recipe_photos p JOIN recipes r ON r.id = p.recipe_id WHERE p.id = ?' . rodina_sql('r.family_id'));
    $stmt->execute([$photoId]);
    $photo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$photo) {
        return ['success' => false, 'error' => 'Fotka už neexistuje.'];
    }
    $recipeId = (int) $photo['recipe_id'];

    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM recipe_photos WHERE id = ?')->execute([$photoId]);
        refresh_recipe_cover($pdo, $recipeId);
        log_recipe_action($pdo, $recipeId, $userId, 'photo_deleted', format_sk_date($photo['photo_date']));
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        debug_log('FOTKY: mazanie fotky zlyhalo: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Fotku sa nepodarilo zmazať.'];
    }

    // Súbor zmažeme z disku, len ak ho už nič iné nepoužíva.
    $used = $pdo->prepare(
        'SELECT (SELECT COUNT(*) FROM recipe_photos WHERE image_path = ?) + (SELECT COUNT(*) FROM recipes WHERE image_path = ?)'
    );
    $used->execute([$photo['image_path'], $photo['image_path']]);
    if ((int) $used->fetchColumn() === 0) {
        delete_recipe_image($photo['image_path']);
    }

    return ['success' => true, 'photos' => get_recipe_photos($pdo, $recipeId)[$recipeId] ?? []];
}

/* ======================================================================
   Recepty — hviezdičkové hodnotenia
   ====================================================================== */

/**
 * Priemer a počet hodnotení pre VŠETKY recepty naraz (jeden dotaz),
 * vhodné pri vykresľovaní celej tabuľky.
 * Návrat: [recipe_id => ['avg' => float, 'count' => int]]
 */
function get_recipe_ratings_summary(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT rr.recipe_id, AVG(rr.rating) AS avg_rating, COUNT(*) AS rating_count
         FROM recipe_ratings rr JOIN recipes r ON r.id = rr.recipe_id
         WHERE 1 = 1' . rodina_sql('r.family_id') . ' -- 4.0: hodnotenia len receptov vlastnej rodiny
         GROUP BY rr.recipe_id'
    );

    $result = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[(int) $row['recipe_id']] = [
            'avg'   => round((float) $row['avg_rating'], 1),
            'count' => (int) $row['rating_count'],
        ];
    }
    return $result;
}

/**
 * Hodnotenia AKTUÁLNEHO používateľa pre všetky recepty (jeden dotaz).
 * Návrat: [recipe_id => rating (1-5)]
 */
function get_user_recipe_ratings(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT recipe_id, rating FROM recipe_ratings WHERE user_id = ?');
    $stmt->execute([$userId]);

    $result = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[(int) $row['recipe_id']] = (int) $row['rating'];
    }
    return $result;
}

/**
 * Uloží/aktualizuje hodnotenie jedného používateľa pre recept (1-5 hviezdičiek).
 * Ak už predtým hodnotil, hodnotenie sa prepíše (jeden človek = jeden hlas).
 */
function rate_recipe(PDO $pdo, int $recipeId, int $userId, int $rating): array
{
    if ($rating < 1 || $rating > 5) {
        return ['success' => false, 'error' => 'Neplatné hodnotenie.'];
    }

    $recipe = get_recipe($pdo, $recipeId);
    if (!$recipe) {
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO recipe_ratings (recipe_id, user_id, rating) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), updated_at = CURRENT_TIMESTAMP'
        );
        $stmt->execute([$recipeId, $userId, $rating]);

        log_recipe_action($pdo, $recipeId, $userId, 'rated', $rating . '/5');

        // Rovno vrátime čerstvý priemer a počet, nech to JS hneď vie zobraziť
        $summaryStmt = $pdo->prepare(
            'SELECT AVG(rating) AS avg_rating, COUNT(*) AS rating_count 
             FROM recipe_ratings WHERE recipe_id = ?'
        );
        $summaryStmt->execute([$recipeId]);
        $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

        return [
            'success'    => true,
            'average'    => round((float) $summary['avg_rating'], 1),
            'count'      => (int) $summary['rating_count'],
            'yourRating' => $rating,
        ];
    } catch (Throwable $e) {
        error_log('rate_recipe zlyhalo: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Hodnotenie sa nepodarilo uložiť.'];
    }
}

/* ======================================================================
   Suroviny — číselník (tabuľka suroviny) + riadky surovín pri receptoch
   (tabuľka recept_suroviny). Recept už suroviny nedrží ako voľný text,
   ale ako odkazy na číselník, takže „Múka hladká", „muka hladka" aj
   „MÚKA  hladká" sú vždy tá istá surovina.
   ====================================================================== */

/** Jednotky ponúkané vo formulári (stĺpec recept_suroviny.jednotka). */
const SUROVINA_JEDNOTKY = ['g', 'kg', 'ml', 'dl', 'l', 'ks', 'PL', 'ČL', 'šálka', 'štipka', 'balenie', 'plátok', 'strúčik'];

/**
 * Normalizovaný kľúč na porovnávanie: malé písmená, bez diakritiky, jedna
 * medzera medzi slovami. MUSÍ dávať rovnaký výsledok ako stĺpec suroviny.kluc
 * v migracia_suroviny.sql a ako normKey() v suroviny.js.
 */
function surovina_key(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');

    // Vlastná tabuľka namiesto rozšírenia intl — to na hostingu nemusí byť.
    static $map = [
        'á' => 'a', 'ä' => 'a', 'à' => 'a', 'â' => 'a', 'č' => 'c', 'ć' => 'c', 'ç' => 'c', 'ď' => 'd',
        'é' => 'e', 'ě' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ĺ' => 'l', 'ľ' => 'l', 'ň' => 'n', 'ń' => 'n', 'ñ' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ő' => 'o', 'ŕ' => 'r', 'ř' => 'r', 'š' => 's', 'ś' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u',
        'ü' => 'u', 'ű' => 'u', 'ý' => 'y', 'ž' => 'z', 'ź' => 'z', 'ż' => 'z',
        // 3.25: aj ďalšie písmená, ktoré normKey() v suroviny.js zbaví diakritiky („Crème brûlée")
        'ã' => 'a', 'å' => 'a', 'ā' => 'a', 'ą' => 'a', 'ē' => 'e', 'ę' => 'e', 'ė' => 'e', 'ì' => 'i', 'ī' => 'i',
        'ò' => 'o', 'õ' => 'o', 'ō' => 'o', 'ù' => 'u', 'û' => 'u', 'ū' => 'u', 'ÿ' => 'y', 'ğ' => 'g', 'ş' => 's', 'ș' => 's',
        'ţ' => 't', 'ț' => 't',
    ];
    $text = strtr($text, $map);

    return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
}

/* ======================================================================
   Hľadanie so skloňovaním (2.9): „kuraciu cigánsku" nájde „Kuracia cigánska".
   Slovo z otázky sa zbaví slovenskej koncovky (kuraci|u → kurac) a porovná
   sa so začiatkami slov v texte. Keď ani to nič nenájde, hľadanie_zhoda()
   s $podobne = true pripustí aj preklep či vypadnutú samohlásku
   (rezne ↔ rezeň, palaciniek ↔ palacinky). Rovnaké pravidlá má hľadanie
   receptov v script.js (HLADANIE_KONCOVKY tam musia sedieť s týmito).
   ====================================================================== */

/** Koncovky pádov a čísel bez diakritiky, od najdlhších. */
const HLADANIE_KONCOVKY = [
    'ieho', 'iemu', 'iach', 'ovia',
    'ami', 'ach', 'ych', 'ymi', 'ymu', 'eho', 'emu', 'ich', 'imi', 'iam', 'ovi', 'ove',
    'ov', 'om', 'ou', 'ej', 'ym', 'im', 'mi', 'ia', 'ie', 'iu', 'ii',
    'a', 'e', 'i', 'o', 'u', 'y',
];

/** Kmeň slova (už bez diakritiky, malými): koncovka preč, aspoň 3 písmená ostanú. */
function hladanie_kmen(string $slovo): string
{
    $dlzka = strlen($slovo);
    foreach (HLADANIE_KONCOVKY as $koncovka) {
        $k = strlen($koncovka);
        if ($dlzka - $k >= 3 && str_ends_with($slovo, $koncovka)) {
            return substr($slovo, 0, $dlzka - $k);
        }
    }
    return $slovo;
}

/** Slová textu bez diakritiky a interpunkcie. */
function hladanie_slova(string $text): array
{
    return array_values(array_filter(preg_split('/[^a-z0-9]+/', surovina_key($text)) ?: [], static fn($s) => $s !== ''));
}

/** Sedí slovo z otázky na niektoré slovo textu? */
function hladanie_slovo_sedi(string $slovo, array $slovaTextu, bool $podobne): bool
{
    $kmen = hladanie_kmen($slovo);
    $kratky = strlen($kmen) < 4; // „mak|u" nesmie nájsť „makaróny"
    foreach ($slovaTextu as $w) {
        if (str_starts_with($w, $slovo)) {
            return true; // ako doteraz: začiatok slova („kurac" → „kuracia")
        }
        if (str_starts_with($w, $kmen) && (!$kratky || strlen($w) <= strlen($kmen) + 3)) {
            return true;
        }
        if ($podobne && strlen($kmen) >= 4) {
            $povolene = strlen($kmen) >= 7 ? 2 : 1;
            $kmenW = hladanie_kmen($w);
            if (abs(strlen($kmenW) - strlen($kmen)) <= $povolene && levenshtein($kmen, $kmenW) <= $povolene) {
                return true;
            }
        }
    }
    return false;
}

/**
 * Sedia všetky slová otázky na text? Slovo kratšie ako 3 písmená (s, z, na…) stačí
 * nájsť kdekoľvek v texte, ako doteraz. $podobne = pripustiť aj preklep.
 */
function hladanie_zhoda(string $otazka, string $text, bool $podobne = false): bool
{
    $slova = hladanie_slova($otazka);
    if (!$slova) {
        return true;
    }
    $slovaTextu = hladanie_slova($text);
    $celyText = ' ' . implode(' ', $slovaTextu) . ' ';
    foreach ($slova as $slovo) {
        if (strlen($slovo) < 3) {
            if (!str_contains($celyText, $slovo)) {
                return false;
            }
            continue;
        }
        if (!str_contains($celyText, $slovo) && !hladanie_slovo_sedi($slovo, $slovaTextu, $podobne)) {
            return false;
        }
    }
    return true;
}

/** Názov suroviny tak, ako sa uloží a zobrazí: bez zbytočných medzier, s veľkým prvým písmenom. */
function surovina_display_name(string $text): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    if ($text === '') {
        return '';
    }
    $text = mb_substr($text, 0, 100, 'UTF-8');
    return mb_strtoupper(mb_substr($text, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($text, 1, null, 'UTF-8');
}

/**
 * Existujú už tabuľky pre suroviny? Ak niekto nahrá nové súbory skôr, než
 * spustí migracia_suroviny.sql, appka má ďalej fungovať po starom (len bez
 * výberu surovín), nie spadnúť.
 */
function suroviny_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM suroviny LIMIT 1');
            $pdo->query('SELECT 1 FROM recept_suroviny LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('SUROVINY: tabuľky chýbajú, spusti migracia_suroviny.sql (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/** Celý číselník surovín pre vyhľadávací výber vo formulári. */
function get_all_suroviny(PDO $pdo): array
{
    if (!suroviny_available($pdo)) {
        return [];
    }
    $rows = $pdo->query('SELECT id, nazov, kategoria FROM suroviny ORDER BY nazov')->fetchAll(PDO::FETCH_ASSOC);
    return array_map(static fn(array $r): array => [
        'id'        => (int) $r['id'],
        'nazov'     => $r['nazov'],
        'kategoria' => $r['kategoria'] ?? '',
    ], $rows);
}

/**
 * Suroviny VŠETKÝCH receptov naraz (jeden dotaz), v poradí, v akom boli zadané.
 * Návrat: [recipe_id => [['id'=>, 'nazov'=>, 'mnozstvo'=>, 'jednotka'=>, 'poznamka'=>], ...]]
 */
/* ======================================================================
   Správa surovín (admin/suroviny.php): zaradenie do kategórie, oprava
   názvu, zlúčenie dvoch surovín a zmazanie nepoužívanej. Bez migrácie —
   všetko je v existujúcich tabuľkách suroviny, recept_suroviny a nakupny_zoznam.
   ====================================================================== */

/** Kategórie surovín, ktoré sa už používajú (zoradené podľa abecedy). */
function get_surovina_categories(PDO $pdo): array
{
    $rows = $pdo->query("SELECT DISTINCT kategoria FROM suroviny WHERE kategoria IS NOT NULL AND kategoria <> ''")->fetchAll(PDO::FETCH_COLUMN);
    $collator = class_exists('Collator') ? new Collator('sk_SK') : null;
    usort($rows, fn($a, $b) => $collator ? $collator->compare($a, $b) : strcmp(surovina_key($a), surovina_key($b)));
    return $rows;
}

/**
 * Suroviny pre správu: [['id', 'nazov', 'kategoria', 'receptov', 'v_nakupe'], …].
 * $hladaj prázdne = len suroviny bez kategórie; inak hľadá vo všetkých
 * (bez diakritiky a veľkých písmen, ako výber v recepte), najviac $limit.
 */
function get_suroviny_for_admin(PDO $pdo, string $hladaj = '', int $limit = 100): array
{
    $sql = "SELECT s.id, s.nazov, s.kluc, s.kategoria,
                   (SELECT COUNT(DISTINCT rs.recept_id) FROM recept_suroviny rs WHERE rs.surovina_id = s.id) AS receptov,
                   (SELECT COUNT(*) FROM nakupny_zoznam n WHERE n.surovina_id = s.id AND n.kupene = 0) AS v_nakupe
            FROM suroviny s";
    $params = [];
    $kluc = surovina_key($hladaj);
    if ($kluc === '') {
        $sql .= " WHERE s.kategoria IS NULL OR s.kategoria = ''";
    } else {
        $podmienky = [];
        foreach (explode(' ', $kluc) as $slovo) {
            $podmienky[] = 's.kluc LIKE ?';
            $params[] = '%' . addcslashes($slovo, '%_\\') . '%';
        }
        $sql .= ' WHERE ' . implode(' AND ', $podmienky);
    }
    $sql .= ' ORDER BY s.kluc LIMIT ' . max(1, $limit);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return array_map(static fn(array $r): array => [
        'id'        => (int) $r['id'],
        'nazov'     => $r['nazov'],
        'kategoria' => $r['kategoria'] ?? '',
        'receptov'  => (int) $r['receptov'],
        'v_nakupe'  => (int) $r['v_nakupe'],
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function get_surovina(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare('SELECT id, nazov, kluc, kategoria FROM suroviny WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/** Recepty, ktoré surovinu používajú: [recept_id => názov]. $vsetkyRodiny (4.0) = pre Správu (mazanie, zlúčenie). */
function surovina_recipes(PDO $pdo, int $surovinaId, bool $vsetkyRodiny = false): array
{
    $stmt = $pdo->prepare(
        'SELECT DISTINCT r.id, r.name FROM recept_suroviny rs JOIN recipes r ON r.id = rs.recept_id
         WHERE rs.surovina_id = ?' . ($vsetkyRodiny ? '' : rodina_sql('r.family_id')) . ' ORDER BY r.name'
    );
    $stmt->execute([$surovinaId]);
    return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'name', 'id');
}

/**
 * Zmení názov a kategóriu suroviny. Ak nový názov už má iná surovina, nič sa
 * nezmení a vráti sa 'konflikt' = tá surovina (správa potom ponúkne zlúčenie).
 */
function update_surovina(PDO $pdo, int $id, string $nazov, string $kategoria, int $userId): array
{
    $surovina = get_surovina($pdo, $id);
    if (!$surovina) {
        return ['success' => false, 'error' => 'Surovina neexistuje.'];
    }
    $nazov = surovina_display_name($nazov);
    $kluc = surovina_key($nazov);
    if ($kluc === '') {
        return ['success' => false, 'error' => 'Názov suroviny je povinný.'];
    }
    $kategoria = trim($kategoria);
    if ($kategoria !== '' && !in_array($kategoria, get_surovina_categories($pdo), true)) {
        return ['success' => false, 'error' => 'Neznáma kategória suroviny.'];
    }

    $stmt = $pdo->prepare('SELECT id, nazov, kluc, kategoria FROM suroviny WHERE kluc = ? AND id <> ?');
    $stmt->execute([$kluc, $id]);
    if ($konflikt = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return ['success' => false, 'error' => "Surovina „{$konflikt['nazov']}“ už existuje.", 'konflikt' => $konflikt];
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE suroviny SET nazov = ?, kluc = ?, kategoria = ? WHERE id = ?')
            ->execute([$nazov, $kluc, $kategoria !== '' ? $kategoria : null, $id]);
        // Nekúpené položky nákupu majú názov aj kľúč skopírované — opravíme ich tiež.
        $pdo->prepare('UPDATE nakupny_zoznam SET nazov = ?, kluc = ? WHERE surovina_id = ?')->execute([$nazov, $kluc, $id]);
        if ($nazov !== $surovina['nazov']) {
            foreach (array_keys(surovina_recipes($pdo, $id, true)) as $receptId) {
                log_recipe_action($pdo, (int) $receptId, $userId, 'updated', "Surovina „{$surovina['nazov']}“ premenovaná na „{$nazov}“");
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['success' => true, 'error' => null, 'nazov' => $nazov];
}

/**
 * Zlúči surovinu $zId do $doId: recepty aj nákupný zoznam prejdú na $doId
 * a $zId sa zmaže. Všetko v jednej transakcii. Ak $doId nemá kategóriu,
 * prevezme ju od zlučovanej. Vráti počty a recepty, v ktorých boli obe.
 */
function merge_suroviny(PDO $pdo, int $zId, int $doId, int $userId): array
{
    if ($zId === $doId) {
        return ['success' => false, 'error' => 'Surovinu nejde zlúčiť samú so sebou.'];
    }
    $z = get_surovina($pdo, $zId);
    $do = get_surovina($pdo, $doId);
    if (!$z || !$do) {
        return ['success' => false, 'error' => 'Surovina neexistuje.'];
    }

    $recepty = surovina_recipes($pdo, $zId, true);
    $obe = array_intersect_key($recepty, surovina_recipes($pdo, $doId, true));

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE recept_suroviny SET surovina_id = ? WHERE surovina_id = ?')->execute([$doId, $zId]);
        $pdo->prepare('UPDATE nakupny_zoznam SET surovina_id = ?, nazov = ?, kluc = ? WHERE surovina_id = ?')
            ->execute([$doId, $do['nazov'], $do['kluc'], $zId]);
        if (($do['kategoria'] ?? '') === '' && ($z['kategoria'] ?? '') !== '') {
            $pdo->prepare('UPDATE suroviny SET kategoria = ? WHERE id = ?')->execute([$z['kategoria'], $doId]);
        }
        $pdo->prepare('DELETE FROM suroviny WHERE id = ?')->execute([$zId]);
        merge_shopping_duplicates($pdo, $doId);
        foreach (array_keys($recepty) as $receptId) {
            log_recipe_action($pdo, (int) $receptId, $userId, 'updated', "Surovina „{$z['nazov']}“ zlúčená do „{$do['nazov']}“");
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    return ['success' => true, 'error' => null, 'receptov' => count($recepty), 'obe' => array_values($obe),
        'z' => $z['nazov'], 'do' => $do['nazov']];
}

/**
 * Po zlúčení môžu byť na nákupnom zozname dve nekúpené položky tej istej
 * suroviny s rovnakou jednotkou — sčítame ich do jednej, ako pri pridávaní.
 */
function merge_shopping_duplicates(PDO $pdo, int $surovinaId): void
{
    $stmt = $pdo->prepare('SELECT * FROM nakupny_zoznam WHERE surovina_id = ? AND kupene = 0 ORDER BY id');
    $stmt->execute([$surovinaId]);
    $prve = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        // 4.0: každá rodina má vlastný nákup — zlučuje sa len v rámci rodiny
        $kluc = ($row['family_id'] ?? '') . '|' . ($row['mnozstvo'] === null ? 'bez' : 'j:' . (string) $row['jednotka']);
        if (!isset($prve[$kluc])) {
            $prve[$kluc] = $row;
            continue;
        }
        $ciel = &$prve[$kluc];
        $ciel['mnozstvo'] = $row['mnozstvo'] === null ? null : (float) $ciel['mnozstvo'] + (float) $row['mnozstvo'];
        $ciel['zdroj'] = shopping_merge_zdroj($ciel['zdroj'], $row['zdroj']);
        $pdo->prepare('UPDATE nakupny_zoznam SET mnozstvo = ?, zdroj = ? WHERE id = ?')
            ->execute([$ciel['mnozstvo'], $ciel['zdroj'], $ciel['id']]);
        $pdo->prepare('DELETE FROM nakupny_zoznam WHERE id = ?')->execute([$row['id']]);
        unset($ciel);
    }
}

/** Zmaže surovinu, ktorú nepoužíva žiadny recept (položky v nákupe ostanú ako vlastné). */
function delete_surovina(PDO $pdo, int $id): array
{
    $surovina = get_surovina($pdo, $id);
    if (!$surovina) {
        return ['success' => false, 'error' => 'Surovina neexistuje.'];
    }
    $pocet = count(surovina_recipes($pdo, $id, true));
    if ($pocet > 0) {
        return ['success' => false, 'error' => "Surovinu „{$surovina['nazov']}“ používa {$pocet} " .
            ($pocet === 1 ? 'recept' : ($pocet <= 4 ? 'recepty' : 'receptov')) . '. Zlúč ju s inou surovinou.'];
    }
    $pdo->prepare('DELETE FROM suroviny WHERE id = ?')->execute([$id]);
    return ['success' => true, 'error' => null, 'nazov' => $surovina['nazov']];
}

function get_all_recipe_suroviny(PDO $pdo): array
{
    if (!suroviny_available($pdo)) {
        return [];
    }
    $stmt = $pdo->query(
        'SELECT rs.recept_id, s.id, s.nazov, rs.mnozstvo, rs.jednotka, rs.poznamka
         FROM recept_suroviny rs
         JOIN suroviny s ON s.id = rs.surovina_id
         JOIN recipes r ON r.id = rs.recept_id
         WHERE 1 = 1' . rodina_sql('r.family_id') . '
         ORDER BY rs.recept_id, rs.poradie, rs.id'
    );

    $result = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $result[(int) $row['recept_id']][] = [
            'id'       => (int) $row['id'],
            'nazov'    => $row['nazov'],
            'mnozstvo' => $row['mnozstvo'] !== null ? (float) $row['mnozstvo'] : null,
            'jednotka' => $row['jednotka'] ?? '',
            'poznamka' => $row['poznamka'] ?? '',
        ];
    }
    return $result;
}

/** Množstvo z formulára („200", „0,5", „1/2") → kladné číslo, inak null. */
function parse_surovina_mnozstvo($value): ?float
{
    if ($value === null || is_array($value)) {
        return null;
    }
    $value = str_replace(',', '.', trim((string) $value));
    if ($value === '') {
        return null;
    }
    if (preg_match('~^(\d+)\s*/\s*(\d+)$~', $value, $m) && (int) $m[2] > 0) {
        $number = (int) $m[1] / (int) $m[2];
    } elseif (is_numeric($value)) {
        $number = (float) $value;
    } else {
        return null;
    }
    $number = round($number, 2);
    return ($number > 0 && $number < 1000000) ? $number : null;
}

/**
 * Vyčistí riadky surovín poslané z formulára (JSON v poli suroviny_json).
 * Návrat: zoznam ['id'=>?int, 'nazov'=>string, 'mnozstvo'=>?float, 'jednotka'=>?string, 'poznamka'=>?string]
 */
function parse_suroviny_rows(?string $json): array
{
    $data = json_decode($json ?? '', true);
    if (!is_array($data)) {
        return [];
    }

    $rows = [];
    foreach ($data as $item) {
        if (!is_array($item)) {
            continue;
        }
        $id = (isset($item['id']) && (int) $item['id'] > 0) ? (int) $item['id'] : null;
        $nazov = surovina_display_name((string) ($item['nazov'] ?? ''));
        if ($id === null && $nazov === '') {
            continue;
        }

        $jednotka = trim((string) ($item['jednotka'] ?? ''));
        $poznamka = trim(preg_replace('/\s+/u', ' ', (string) ($item['poznamka'] ?? '')) ?? '');

        $rows[] = [
            'id'       => $id,
            'nazov'    => $nazov,
            'mnozstvo' => parse_surovina_mnozstvo($item['mnozstvo'] ?? null),
            'jednotka' => in_array($jednotka, SUROVINA_JEDNOTKY, true) ? $jednotka : null,
            'poznamka' => $poznamka !== '' ? mb_substr($poznamka, 0, 100, 'UTF-8') : null,
        ];
        if (count($rows) >= 100) {
            break;
        }
    }
    return $rows;
}

/**
 * Nájde surovinu podľa normalizovaného kľúča, alebo ju založí. Vďaka tomu
 * „Bataty", „bataty" aj „Batáty" skončia ako jeden záznam.
 */
function find_or_create_surovina(PDO $pdo, string $nazov): ?int
{
    $nazov = surovina_display_name($nazov);
    $kluc = surovina_key($nazov);
    if ($kluc === '') {
        return null;
    }

    $find = $pdo->prepare('SELECT id FROM suroviny WHERE kluc = ?');
    $find->execute([$kluc]);
    $id = $find->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }

    try {
        $pdo->prepare('INSERT INTO suroviny (nazov, kluc) VALUES (?, ?)')->execute([$nazov, $kluc]);
        return (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        // Dvaja používatelia založili tú istú surovinu v rovnakej chvíli — použijeme tú, ktorá vyhrala.
        $find->execute([$kluc]);
        $id = $find->fetchColumn();
        if ($id !== false) {
            return (int) $id;
        }
        throw $e;
    }
}

/**
 * Nahradí suroviny receptu novým zoznamom (riadky z parse_suroviny_rows()).
 * Transakciu rieši volajúci, aby sa recept a jeho suroviny uložili naraz.
 */
function save_recipe_suroviny(PDO $pdo, int $recipeId, array $rows): void
{
    $pdo->prepare('DELETE FROM recept_suroviny WHERE recept_id = ?')->execute([$recipeId]);
    if (!$rows) {
        return;
    }

    $exists = $pdo->prepare('SELECT id FROM suroviny WHERE id = ?');
    $insert = $pdo->prepare(
        'INSERT INTO recept_suroviny (recept_id, surovina_id, mnozstvo, jednotka, poznamka, poradie)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $used = [];
    $poradie = 0;
    foreach ($rows as $row) {
        $surovinaId = null;
        if (!empty($row['id'])) {
            $exists->execute([(int) $row['id']]);
            $found = $exists->fetchColumn();
            $surovinaId = $found !== false ? (int) $found : null;
        }
        if ($surovinaId === null && ($row['nazov'] ?? '') !== '') {
            $surovinaId = find_or_create_surovina($pdo, $row['nazov']);
        }
        // Tá istá surovina dvakrát v jednom recepte nedáva zmysel — necháme prvý výskyt.
        if ($surovinaId === null || isset($used[$surovinaId])) {
            continue;
        }
        $used[$surovinaId] = true;

        $insert->execute([
            $recipeId,
            $surovinaId,
            $row['mnozstvo'] !== null ? number_format((float) $row['mnozstvo'], 2, '.', '') : null,
            $row['jednotka'] ?? null,
            $row['poznamka'] ?? null,
            $poradie++,
        ]);
    }
}

/* ======================================================================
   Nákupný zoznam (tabuľka nakupny_zoznam) — jeden spoločný zoznam pre
   všetkých používateľov. Suroviny z viacerých receptov sa zlučujú do
   jedného riadku a množstvá sa sčítavajú.
   ====================================================================== */

/** Existuje už tabuľka nakupny_zoznam? Bez nej appka funguje ďalej, len bez nákupného zoznamu. */
function shopping_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM nakupny_zoznam LIMIT 1');
            $available = suroviny_available($pdo);
        } catch (Throwable $e) {
            debug_log('NAKUP: chýba tabuľka nakupny_zoznam, spusti migracia_nakup.sql (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/**
 * Prevedie množstvo na základnú jednotku, aby sa dalo sčítať: kg → g,
 * dl a l → ml, „ks" je to isté ako množstvo bez jednotky.
 * Návrat: [?float množstvo, ?string jednotka]
 */
function shopping_base_unit(?float $mnozstvo, ?string $jednotka): array
{
    $jednotka = ($jednotka === null || $jednotka === '' || $jednotka === 'ks') ? null : $jednotka;
    if ($mnozstvo === null) {
        return [null, $jednotka];
    }
    switch ($jednotka) {
        case 'kg': return [$mnozstvo * 1000, 'g'];
        case 'dl': return [$mnozstvo * 100, 'ml'];
        case 'l':  return [$mnozstvo * 1000, 'ml'];
        default:   return [$mnozstvo, $jednotka];
    }
}

/**
 * Množstvo z textu položky (3.7): „2 l mlieko", „mlieko 2l", „500 g múky", „pol kila masla", „3 ks citróny".
 * Návrat: ['nazov' => zvyšok textu, 'mnozstvo' => číslo alebo null, 'jednotka' => jednotka zo SUROVINA_JEDNOTKY alebo null].
 * Bez čísla sa text nemení.
 */
function shopping_rozpoznaj_mnozstvo(string $text): array
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    $nic = ['nazov' => $text, 'mnozstvo' => null, 'jednotka' => null];
    $slova = ['pol' => 0.5, 'jeden' => 1, 'jedna' => 1, 'jedno' => 1, 'dva' => 2, 'dve' => 2, 'tri' => 3, 'štyri' => 4, 'styri' => 4, 'päť' => 5, 'pat' => 5];
    // jednotky a ich tvary (dkg sa prepočíta na g)
    $jednotky = [
        'kg' => 'kg|kilo|kila|kíl|kil|kilogram\w*', 'dkg' => 'dkg|deka|dekagram\w*', 'g' => 'g|gr|gram\w*',
        'ml' => 'ml|mililit\w*', 'dl' => 'dl|deci|decilit\w*', 'l' => 'l|lit\w*',
        'ks' => 'ks|kus|kusy|kusov', 'balenie' => 'bal|balenie|balenia|balení|balíky|balík|balíček|balíčky',
        'PL' => 'pl|lyžic\w*|lyžica', 'ČL' => 'čl|cl|lyžičk\w*', 'plátok' => 'plát\w*', 'strúčik' => 'strúč\w*',
    ];
    $j = implode('|', array_map(static fn($v) => '(?:' . $v . ')', $jednotky));
    $cislo = '(\d+(?:[.,]\d+)?|½|¼|' . implode('|', array_keys($slova)) . ')';
    $vzory = [
        '/^' . $cislo . '\s*(' . $j . ')?\.?\s+(.+)$/iu',     // „2 l mlieko", „pol kila masla", „3 citróny"
        '/^(.+?)\s+' . $cislo . '\s*(' . $j . ')?\.?$/iu',    // „mlieko 2l", „citróny 3"
    ];
    foreach ($vzory as $i => $vzor) {
        if (!preg_match($vzor, $text, $m)) {
            continue;
        }
        [$c, $jed, $nazov] = $i === 0 ? [$m[1], $m[2] ?? '', $m[3]] : [$m[2], $m[3] ?? '', $m[1]];
        $c = mb_strtolower($c, 'UTF-8');
        $mnozstvo = $slova[$c] ?? ($c === '½' ? 0.5 : ($c === '¼' ? 0.25 : (float) str_replace(',', '.', $c)));
        $jednotka = null;
        if ($jed !== '') {
            foreach ($jednotky as $kluc => $tvar) {
                if (preg_match('/^(?:' . $tvar . ')$/iu', $jed)) {
                    $jednotka = $kluc;
                    break;
                }
            }
        }
        if ($jednotka === 'dkg') {
            [$mnozstvo, $jednotka] = [$mnozstvo * 10, 'g'];
        }
        $nazov = trim($nazov);
        if ($nazov === '' || $mnozstvo <= 0 || $mnozstvo > 100000) {
            return $nic;
        }
        return ['nazov' => $nazov, 'mnozstvo' => $mnozstvo, 'jednotka' => $jednotka];
    }
    return $nic;
}

/** Úprava množstva položky v nákupe (3.7). $mnozstvo null = bez množstva. */
function shopping_nastav_mnozstvo(PDO $pdo, int $itemId, ?float $mnozstvo, ?string $jednotka): bool
{
    if ($mnozstvo !== null && ($mnozstvo <= 0 || $mnozstvo > 100000)) {
        return false;
    }
    if ($jednotka !== null && $jednotka !== '' && !in_array($jednotka, SUROVINA_JEDNOTKY, true)) {
        return false;
    }
    [$mnozstvo, $jednotka] = shopping_base_unit($mnozstvo, $jednotka);
    $stmt = $pdo->prepare('UPDATE nakupny_zoznam SET mnozstvo = ?, jednotka = ? WHERE id = ?' . rodina_sql());
    $stmt->execute([$mnozstvo, $mnozstvo !== null ? $jednotka : null, $itemId]);
    return $stmt->rowCount() > 0 || (bool) $pdo->query('SELECT 1 FROM nakupny_zoznam WHERE id = ' . $itemId . rodina_sql())->fetchColumn();
}

/** Pripíše názov receptu k zdrojom položky („Lievance, Pizza"), bez opakovania. */
function shopping_merge_zdroj(?string $existing, ?string $new): ?string
{
    $parts = array_values(array_filter(array_map('trim', explode(',', (string) $existing)), 'strlen'));
    $new = trim((string) $new);
    if ($new !== '' && !in_array($new, $parts, true)) {
        $parts[] = $new;
    }
    return $parts ? mb_substr(implode(', ', $parts), 0, 255, 'UTF-8') : null;
}

/**
 * Pridá položku do zoznamu, alebo ju zlúči s rovnakou ešte nekúpenou položkou.
 * - rovnaká surovina + rovnaká jednotka → množstvá sa sčítajú
 * - položka bez množstva sa pripojí k existujúcej (kupuje sa tak či tak)
 * - rôzne jednotky (g a PL) ostávajú ako dva riadky
 */
function shopping_add_item(PDO $pdo, int $userId, ?int $surovinaId, string $nazov, ?float $mnozstvo, ?string $jednotka, ?string $zdroj): void
{
    $nazov = surovina_display_name($nazov);
    $kluc = surovina_key($nazov);
    if ($kluc === '') {
        return;
    }
    [$mnozstvo, $jednotka] = shopping_base_unit($mnozstvo, $jednotka);

    if ($surovinaId !== null) {
        $stmt = $pdo->prepare('SELECT * FROM nakupny_zoznam WHERE kupene = 0 AND surovina_id = ?' . rodina_sql() . ' ORDER BY id');
        $stmt->execute([$surovinaId]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM nakupny_zoznam WHERE kupene = 0 AND surovina_id IS NULL AND kluc = ?' . rodina_sql() . ' ORDER BY id');
        $stmt->execute([$kluc]);
    }
    $existing = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $target = null;        // riadok, do ktorého sa nová položka zlúči
    $newMnozstvo = null;
    $newJednotka = null;

    if ($mnozstvo === null) {
        // bez množstva: stačí, že surovina už na zozname je
        $target = $existing[0] ?? null;
        if ($target) {
            $newMnozstvo = $target['mnozstvo'];
            $newJednotka = $target['jednotka'];
        }
    } else {
        foreach ($existing as $row) {
            if ($row['mnozstvo'] !== null && (string) $row['jednotka'] === (string) $jednotka) {
                $target = $row;
                $newMnozstvo = (float) $row['mnozstvo'] + $mnozstvo;
                $newJednotka = $jednotka;
                break;
            }
        }
        if (!$target) {
            foreach ($existing as $row) {
                if ($row['mnozstvo'] === null) {
                    $target = $row;
                    $newMnozstvo = $mnozstvo;
                    $newJednotka = $jednotka;
                    break;
                }
            }
        }
    }

    if ($target) {
        $pdo->prepare('UPDATE nakupny_zoznam SET mnozstvo = ?, jednotka = ?, zdroj = ? WHERE id = ?')->execute([
            $newMnozstvo !== null ? number_format((float) $newMnozstvo, 2, '.', '') : null,
            $newJednotka,
            shopping_merge_zdroj($target['zdroj'], $zdroj),
            $target['id'],
        ]);
        return;
    }

    $pdo->prepare(
        'INSERT INTO nakupny_zoznam (surovina_id, nazov, kluc, mnozstvo, jednotka, zdroj, pridal) VALUES (?, ?, ?, ?, ?, ?, ?)'
    )->execute([
        $surovinaId,
        $nazov,
        $kluc,
        $mnozstvo !== null ? number_format($mnozstvo, 2, '.', '') : null,
        $jednotka,
        shopping_merge_zdroj(null, $zdroj),
        $userId,
    ]);
    rodina_oznac($pdo, 'nakupny_zoznam', (int) $pdo->lastInsertId()); // 4.0
}

/**
 * Pridá všetky suroviny receptu do nákupného zoznamu. $targetServings = počet
 * porcií, pre ktorý sa má nakúpiť (null = toľko, koľko má recept zapísané).
 */
function shopping_add_recipe(PDO $pdo, int $recipeId, int $userId, ?int $targetServings, ?array $recept = null): array
{
    // 4.2: $recept = už overený recept spriatelenej rodiny (zdielanie_recept), get_recipe ho nenájde
    $recipe = $recept ?? get_recipe($pdo, $recipeId);
    if (!$recipe) {
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }

    $stmt = $pdo->prepare(
        'SELECT s.id, s.nazov, rs.mnozstvo, rs.jednotka
         FROM recept_suroviny rs JOIN suroviny s ON s.id = rs.surovina_id
         WHERE rs.recept_id = ? ORDER BY rs.poradie, rs.id'
    );
    $stmt->execute([$recipeId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        return ['success' => false, 'error' => 'Tento recept nemá suroviny vybrané zo zoznamu.'];
    }

    $base = !empty($recipe['servings']) ? (int) $recipe['servings'] : null;
    $factor = ($base && $targetServings && $targetServings >= 1 && $targetServings <= 99) ? $targetServings / $base : 1.0;

    $pdo->beginTransaction();
    try {
        foreach ($rows as $row) {
            // Zaokrúhli až databáza po prevode na základnú jednotku (g, ml) v shopping_add_item —
            // inak by sa 0,375 l zaokrúhlilo na 0,38 l a v nákupe by bolo 380 ml namiesto 375 ml.
            $mnozstvo = $row['mnozstvo'] !== null ? round((float) $row['mnozstvo'] * $factor, 6) : null;
            shopping_add_item($pdo, $userId, (int) $row['id'], $row['nazov'], $mnozstvo, $row['jednotka'], $recipe['name']);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        debug_log('NAKUP: pridanie receptu zlyhalo: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Suroviny sa nepodarilo pridať do nákupu.'];
    }

    return ['success' => true, 'added' => count($rows)];
}

/** Celý nákupný zoznam: najprv nekúpené podľa kategórie a názvu, potom kúpené. */
function get_shopping_list(PDO $pdo): array
{
    $rows = $pdo->query(
        "SELECT n.id, COALESCE(s.nazov, n.nazov) AS nazov, COALESCE(s.kategoria, '') AS kategoria,
                n.mnozstvo, n.jednotka, n.zdroj, n.kupene
         FROM nakupny_zoznam n
         LEFT JOIN suroviny s ON s.id = n.surovina_id
         WHERE 1 = 1" . rodina_sql('n.family_id') . "
         ORDER BY n.kupene, (COALESCE(s.kategoria, '') = ''), s.kategoria, nazov, n.id"
    )->fetchAll(PDO::FETCH_ASSOC);

    return array_map(static fn(array $r): array => [
        'id'        => (int) $r['id'],
        'nazov'     => $r['nazov'],
        'kategoria' => $r['kategoria'],
        'mnozstvo'  => $r['mnozstvo'] !== null ? (float) $r['mnozstvo'] : null,
        'jednotka'  => $r['jednotka'] ?? '',
        'zdroj'     => $r['zdroj'] ?? '',
        'kupene'    => (bool) $r['kupene'],
    ], $rows);
}

/** Počet položiek, ktoré ešte treba kúpiť (odznak pri tlačidle Nákup). */
function shopping_open_count(PDO $pdo): int
{
    return shopping_available($pdo)
        ? (int) $pdo->query('SELECT COUNT(*) FROM nakupny_zoznam WHERE kupene = 0' . rodina_sql())->fetchColumn()
        : 0;
}

/* ======================================================================
   Počet porcií (stĺpec recipes.servings) — základ pre prepočet množstiev
   surovín v náhľade receptu.
   ====================================================================== */

/**
 * Existuje už stĺpec recipes.servings? Ak niekto nahrá nové súbory skôr, než
 * spustí ALTER TABLE, appka funguje ďalej, len bez poľa „Porcie".
 */
function recipes_have_servings(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT servings FROM recipes LIMIT 0');
            $available = true;
        } catch (Throwable $e) {
            debug_log('PORCIE: chýba stĺpec recipes.servings (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/** Počet porcií z formulára → celé číslo 1–99, inak null (nevyplnené). */
function parse_servings($value): ?int
{
    if ($value === null || is_array($value) || !ctype_digit(trim((string) $value))) {
        return null;
    }
    $servings = (int) trim((string) $value);
    return ($servings >= 1 && $servings <= 99) ? $servings : null;
}

/* ======================================================================
   Recepty — zápis (add / update / mark made / delete)
   ====================================================================== */

/**
 * Pridanie nového receptu. $surovinyRows = riadky z parse_suroviny_rows(),
 * alebo null, ak sa suroviny nemajú ukladať vôbec. $photoDate = dátum pod
 * fotkou v galérii (null = deň posledného varenia, inak dnes).
 */
function add_recipe(PDO $pdo, int $userId, string $name, ?string $ingredients, ?string $url, ?int $prepTime, ?string $category, ?string $lastMadeDate = null, ?string $imagePath = null, ?array $surovinyRows = null, ?int $servings = null, ?string $photoDate = null): array
{
    if (empty(trim($name))) {
        return ['success' => false, 'error' => 'Názov receptu je povinný.'];
    }
    if ($chyba = rodina_limit_prekroceny($pdo, 'max_receptov')) { // 4.0: limit receptov rodiny (Správa → Rodiny)
        return ['success' => false, 'error' => $chyba];
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'INSERT INTO recipes (name, ingredients, url, prep_time, category, last_made_date, created_by, image_path) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            trim($name), 
            $ingredients ? trim($ingredients) : null, 
            $url ? trim($url) : null, 
            $prepTime, 
            $category ? trim($category) : null, 
            $lastMadeDate ?: null, 
            $userId,
            $imagePath
        ]);
        
        $recipeId = (int)$pdo->lastInsertId();
        rodina_oznac($pdo, 'recipes', $recipeId); // 4.0: recept patrí rodine autora
        if ($servings !== null && recipes_have_servings($pdo)) {
            $pdo->prepare('UPDATE recipes SET servings = ? WHERE id = ?')->execute([$servings, $recipeId]);
        }
        if ($surovinyRows !== null && suroviny_available($pdo)) {
            save_recipe_suroviny($pdo, $recipeId, $surovinyRows);
        }
        log_recipe_action($pdo, $recipeId, $userId, 'created');
        if ($imagePath !== null && recipes_have_photos($pdo)) {
            add_recipe_photo($pdo, $recipeId, $imagePath, $photoDate ?? parse_app_date($lastMadeDate) ?? app_today(), $userId);
        }
        $pdo->commit();

        return ['success' => true, 'id' => $recipeId];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        debug_log('add_recipe zlyhalo: ' . $e->getMessage());
        // Ak sa recept nepodarilo uložiť do DB, nenechávame na disku osirotenú fotku
        delete_recipe_image($imagePath);
        return ['success' => false, 'error' => 'Nepodarilo sa uložiť recept.'];
    }
}

/**
 * Upraví existujúci recept (názov, ingrediencie, odkaz, dátum poslednej
 * prípravy) — umožňuje spätne opraviť čokoľvek, čo bolo pri pridaní zle
 * alebo sa medzičasom zmenilo. Prístupné každému prihlásenému používateľovi
 * (rovnako ako pridávanie); mazanie ostáva vyhradené pre admina.
 */
/**
 * Úprava existujúceho receptu
 */
function update_recipe(PDO $pdo, int $recipeId, int $userId, string $name, ?string $ingredients, ?string $url, ?int $prepTime, ?string $category, ?string $lastMadeDate = null, ?string $newImagePath = null, bool $removeImage = false, ?array $surovinyRows = null, ?int $servings = null, ?string $photoDate = null): array
{
    if ($recipeId <= 0 || empty(trim($name))) {
        delete_recipe_image($newImagePath);
        return ['success' => false, 'error' => 'Neplatné vstupné údaje.'];
    }

    // Overíme existenciu
    $recipe = get_recipe($pdo, $recipeId);
    if (!$recipe) {
        delete_recipe_image($newImagePath);
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }

    // S galériou sa nová fotka PRIDÁ k starším a mažú sa len jednotlivo (admin).
    // Bez nej (nespustená migrácia) po starom: nová fotka > „odstrániť" > ponechať pôvodnú.
    $photosMode = recipes_have_photos($pdo);
    $oldImagePath = $recipe['image_path'] ?? null;
    $finalImagePath = $oldImagePath;
    if (!$photosMode) {
        if ($newImagePath !== null) {
            $finalImagePath = $newImagePath;
        } elseif ($removeImage) {
            $finalImagePath = null;
        }
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare(
            'UPDATE recipes
             SET name = ?, ingredients = ?, url = ?, prep_time = ?, category = ?, last_made_date = ?, image_path = ? 
             WHERE id = ?'
        );
        $stmt->execute([
            trim($name), 
            $ingredients ? trim($ingredients) : null, 
            $url ? trim($url) : null, 
            $prepTime, 
            $category ? trim($category) : null, 
            $lastMadeDate ?: null, 
            $finalImagePath,
            $recipeId
        ]);

        // null = pole ostalo prázdne → počet porcií sa zmaže
        if (recipes_have_servings($pdo)) {
            $pdo->prepare('UPDATE recipes SET servings = ? WHERE id = ?')->execute([$servings, $recipeId]);
        }

        if ($surovinyRows !== null && suroviny_available($pdo)) {
            save_recipe_suroviny($pdo, $recipeId, $surovinyRows);
        }

        log_recipe_action($pdo, $recipeId, $userId, 'updated');
        if ($photosMode && $newImagePath !== null) {
            adopt_cover_photo($pdo, $recipe);
            add_recipe_photo($pdo, $recipeId, $newImagePath, $photoDate ?? parse_app_date($lastMadeDate) ?? app_today(), $userId); // 4.4.2: dátum ako recept
            refresh_recipe_cover($pdo, $recipeId);
        }
        $pdo->commit();

        // Starú fotku zmažeme z disku až po úspešnom uložení, a len ak sa naozaj zmenila
        if (!$photosMode && $finalImagePath !== $oldImagePath) {
            delete_recipe_image($oldImagePath);
        }

        return ['success' => true];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        debug_log('update_recipe zlyhalo: ' . $e->getMessage());
        // DB update zlyhal — ak sme medzitým nahrali novú fotku, zmažeme ju, aby nezostala osirotená
        if ($newImagePath !== null) {
            delete_recipe_image($newImagePath);
        }
        return ['success' => false, 'error' => 'Úprava receptu zlyhala.'];
    }
}
/**
 * Recept sa uvaril: $madeDate (null = dnes) sa zapíše ako posledné varenie
 * a voliteľná fotka sa pridá do galérie s týmto dátumom. Staršie varenie
 * dopísané spätne nepresunie „naposledy varené" dozadu.
 */
function mark_recipe_made(PDO $pdo, int $recipeId, int $userId, ?string $madeDate = null, ?string $imagePath = null): array
{
    $recipe = get_recipe($pdo, $recipeId);
    if (!$recipe) {
        delete_recipe_image($imagePath);
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }

    $today = app_today();
    $date = $madeDate ?? $today;
    $photosMode = recipes_have_photos($pdo);
    if ($imagePath !== null && !$photosMode) {
        // Bez galérie (nespustená migrácia) fotku k vareniu uložiť nevieme.
        delete_recipe_image($imagePath);
        $imagePath = null;
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'UPDATE recipes SET last_made_date = CASE
                 WHEN last_made_date IS NULL OR last_made_date < ? THEN ? ELSE last_made_date END
             WHERE id = ?'
        )->execute([$date, $date, $recipeId]);

        $note = $recipe['name'] . ($date !== $today ? ' — varené ' . format_sk_date($date) : '');
        log_recipe_action($pdo, $recipeId, $userId, 'made', $note);

        if ($imagePath !== null) {
            adopt_cover_photo($pdo, $recipe);
            add_recipe_photo($pdo, $recipeId, $imagePath, $date, $userId);
            refresh_recipe_cover($pdo, $recipeId);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        debug_log('mark_recipe_made zlyhalo: ' . $e->getMessage());
        delete_recipe_image($imagePath);
        return ['success' => false, 'error' => 'Nepodarilo sa uložiť varenie.'];
    }

    // 'datum' a 'predosle' (posledné varenie pred týmto zápisom) potrebuje upozornenie ostatným (3.4).
    return ['success' => true, 'datum' => $date, 'predosle' => $recipe['last_made_date'] ?? null];
}

/* ======================================================================
   Upozornenie „niekto uvaril recept" (3.4) — príde všetkým okrem toho,
   kto varil, aj s tým, kedy sa recept varil predtým.
   ====================================================================== */

/** Počet dní → „pred dňom", „pred 3 dňami", „pred týždňom", „pred 2 mesiacmi", „pred rokom"… */
function sk_pred_casom(int $dni): string
{
    return match (true) {
        $dni <= 1   => 'pred dňom',
        $dni < 7    => 'pred ' . $dni . ' dňami',
        $dni < 14   => 'pred týždňom',
        $dni < 30   => 'pred ' . intdiv($dni, 7) . ' týždňami',
        $dni < 60   => 'pred mesiacom',
        $dni < 365  => 'pred ' . intdiv($dni, 30) . ' mesiacmi',
        $dni < 730  => 'pred rokom',
        default     => 'pred ' . intdiv($dni, 365) . ' rokmi',
    };
}

/**
 * Text upozornenia na uvarený recept (zvlášť kvôli testom), alebo null, keď sa nemá posielať:
 * varenie staršie než včera (dopisovanie histórie) alebo recept sa v ten deň či neskôr už zapísal.
 * $predosle = kedy sa recept varil pred týmto zápisom (null = ešte nikdy).
 */
function made_notify_text(string $kto, string $recept, string $datum, ?string $predosle, string $cez = ''): ?string
{
    $dnes = new DateTime(app_today());
    $den = DateTime::createFromFormat('!Y-m-d', $datum);
    if (!$den || $den > $dnes || (int) $den->diff($dnes)->days > 1) {
        return null;
    }
    if ($predosle !== null && $predosle >= $datum) {
        return null; // v ten deň už niekto zapísal (alebo je zapísané neskoršie varenie)
    }
    $text = $kto . ' ' . ($den < $dnes ? 'včera ' : '') . 'uvaril(a) „' . $recept . '"';
    $minule = $predosle !== null ? DateTime::createFromFormat('!Y-m-d', $predosle) : false;
    $text .= $minule ? ' — naposledy ' . sk_pred_casom((int) $minule->diff($den)->days) : ' — prvýkrát';
    return $text . ($cez !== '' ? ' (cez ' . $cez . ')' : '');
}

/** Pošle upozornenie na uvarený recept všetkým okrem toho, kto varil. Volá sa cez po_odpovedi(). */
function made_notify(PDO $pdo, int $recipeId, string $recept, int $userId, string $kto, string $datum, ?string $predosle, string $cez = ''): void
{
    $text = made_notify_text($kto, $recept, $datum, $predosle, $cez);
    if ($text !== null) {
        // rovnaká značka: keď ten istý recept zapíšu dvaja, telefón ukáže len posledné upozornenie
        send_push_notification($pdo, null, 'Uvarené 🍳', $text, './?recept=' . $recipeId, $userId, 'uvarene-' . $recipeId, 'normal');
    }
}

/**
 * Vymaže recept — výhradne pre rolu 'admin' (od 4.0 ju index.php dá správcovi rodiny). Kontrola
 * role sa robí TU (server-side), nielen skrytím tlačidla v UI. Recept inej rodiny get_recipe nenájde.
 */
function delete_recipe(PDO $pdo, int $recipeId, int $userId, string $role): array
{
    if ($role !== 'admin') {
        return ['success' => false, 'error' => 'Na túto akciu nemáš oprávnenie.'];
    }

    $recipe = get_recipe($pdo, $recipeId);
    if (!$recipe) {
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }

    // Všetky fotky receptu (titulná + galéria) — zmažú sa z disku po zmazaní receptu.
    $imagePaths = [$recipe['image_path'] ?? null];
    foreach (get_recipe_photos($pdo, $recipeId)[$recipeId] ?? [] as $photo) {
        $imagePaths[] = $photo['path'];
    }

    $pdo->beginTransaction();
    try {
        // Log zapisujeme PRED zmazaním; FK recipe_logs.recipe_id má ON DELETE
        // SET NULL, takže záznam v logu prežije aj zmazanie receptu.
        log_recipe_action($pdo, $recipeId, $userId, 'deleted', $recipe['name']);

        $stmt = $pdo->prepare('DELETE FROM recipes WHERE id = ?');
        $stmt->execute([$recipeId]);

        $pdo->commit();

        // Fotky mažeme z disku až PO úspešnom commite — ak by DB transakcia zlyhala, fotky ostávajú
        foreach (array_unique(array_filter($imagePaths)) as $imagePath) {
            delete_recipe_image($imagePath);
        }

        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('delete_recipe zlyhalo: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Mazanie zlyhalo, skúste to znova.'];
    }
}

/** Zápis do recipe_logs — kto, kedy a čo s receptom urobil. */
/**
 * Kedy sa recepty varili (3.3, AI asistent): záznamy „Uvarené" z histórie receptu
 * (dátum varenia je v poznámke „— varené 2. 10. 2026", inak deň zápisu) a k tomu posledné
 * varenie uložené pri recepte. Záznam s dátumom po poslednom varení receptu sa vynechá —
 * taký dátum niekto v recepte opravil (napr. omylom zapísané varenie).
 * Návrat: [['recept_id', 'nazov', 'datum' (RRRR-MM-DD), 'kto' (meno alebo null)], …] od najnovšieho.
 */
function recipe_cooking_history(PDO $pdo, ?int $recipeId = null, ?string $od = null, ?string $do = null): array
{
    $recepty = [];
    $sql = 'SELECT id, name, last_made_date FROM recipes WHERE 1 = 1' . rodina_sql() . ($recipeId !== null ? ' AND id = ?' : '');
    $stmt = $pdo->prepare($sql);
    $stmt->execute($recipeId !== null ? [$recipeId] : []);
    foreach ($stmt as $r) {
        $recepty[(int) $r['id']] = $r;
    }
    if (!$recepty) {
        return [];
    }

    $sql = "SELECT l.recipe_id, l.note, l.created_at, COALESCE(NULLIF(TRIM(u.full_name), ''), u.username) AS kto
            FROM recipe_logs l JOIN recipes r ON r.id = l.recipe_id LEFT JOIN users u ON u.id = l.user_id
            WHERE l.action = 'made'" . rodina_sql('r.family_id') . ($recipeId !== null ? ' AND l.recipe_id = ?' : '') . ' ORDER BY l.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($recipeId !== null ? [$recipeId] : []);

    $varenia = [];
    foreach ($stmt as $l) {
        $id = (int) $l['recipe_id'];
        $posledne = $recepty[$id]['last_made_date'] ?? null;
        if ($posledne === null) {
            continue; // recept zmazaný alebo dátum varenia niekto vymazal
        }
        $datum = substr((string) $l['created_at'], 0, 10);
        if (preg_match('/varené (\d{1,2})\. ?(\d{1,2})\. ?(\d{4})\s*$/u', (string) $l['note'], $m)) {
            $datum = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if ($datum > $posledne || isset($varenia[$id . '|' . $datum])) {
            continue;
        }
        $varenia[$id . '|' . $datum] = ['recept_id' => $id, 'nazov' => $recepty[$id]['name'], 'datum' => $datum, 'kto' => $l['kto']];
    }
    // Posledné varenie zadané pri pridaní alebo úprave receptu nemusí mať záznam „Uvarené".
    foreach ($recepty as $id => $r) {
        if ($r['last_made_date'] !== null && !isset($varenia[$id . '|' . $r['last_made_date']])) {
            $varenia[$id . '|' . $r['last_made_date']] = ['recept_id' => $id, 'nazov' => $r['name'], 'datum' => $r['last_made_date'], 'kto' => null];
        }
    }

    $varenia = array_values(array_filter($varenia, static fn($v) => ($od === null || $v['datum'] >= $od) && ($do === null || $v['datum'] <= $do)));
    usort($varenia, static fn($a, $b) => [$b['datum'], $a['nazov']] <=> [$a['datum'], $b['nazov']]);
    return $varenia;
}

/** Hodnotenia receptu po menách (3.3): [['kto' => meno, 'hodnotenie' => 1–5], …] */
function recipe_ratings_by_user(PDO $pdo, int $recipeId): array
{
    $stmt = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(u.full_name), ''), u.username) AS kto, r.rating AS hodnotenie
        FROM recipe_ratings r JOIN users u ON u.id = r.user_id JOIN recipes x ON x.id = r.recipe_id
        WHERE r.recipe_id = ?" . rodina_sql('x.family_id') . ' ORDER BY r.rating DESC, kto');
    $stmt->execute([$recipeId]);
    return array_map(static fn($r) => ['kto' => $r['kto'], 'hodnotenie' => (int) $r['hodnotenie']], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

function log_recipe_action(PDO $pdo, int $recipeId, int $userId, string $action, ?string $note = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO recipe_logs (recipe_id, user_id, action, note) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$recipeId, $userId, $action, $note]);
}

/**
 * Pošle push notifikáciu všetkým prihláseným zariadeniam daného používateľa
 * (alebo všetkým používateľom, ak sa $userId nezadá). $url je adresa, ktorá sa
 * otvorí po kliknutí na upozornenie (napr. './?recept=12' otvorí daný recept).
 *
 * Odosiela sa vlastným kódom v includes/webpush.php (openssl + curl) — appka
 * už nepotrebuje knižnicu minishlink/web-push vo vendor/.
 */
/**
 * $urgency (3.3): 'high' = push služba doručí hneď aj telefónu v úspornom režime (nákup, nový recept),
 * 'normal' pre pripomienky, ktoré počkať môžu. Vypnuté upozornenia v telefóne neobíde nič.
 */
function send_push_notification(PDO $pdo, ?int $userId, string $title, string $body, string $url = './', ?int $excludeUserId = null, ?string $tag = null, string $urgency = 'high'): void
{
    try {
        $sql = 'SELECT * FROM push_subscriptions';
        $conditions = [];
        $params = [];

        if ($userId !== null) {
            $conditions[] = 'user_id = ?';
            $params[] = $userId;
        }
        if ($excludeUserId !== null) {
            $conditions[] = 'user_id != ?';
            $params[] = $excludeUserId;
        }
        if (rodiny_zapnute($pdo)) { // 4.0: upozornenia len členom vlastnej rodiny
            $conditions[] = 'user_id IN (SELECT id FROM users WHERE family_id = ?)';
            $params[] = (int) (rodina_id() ?? 0);
        }
        if ($conditions) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $subs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!$subs) {
            return;
        }

        // 3.8: každému v jeho jazyku (users.jazyk) — kto má appku po česky, dostane upozornenie po česky
        $jazyky = [];
        if (users_maju_jazyk($pdo)) {
            $idcka = array_values(array_unique(array_map(static fn($s) => (int) $s['user_id'], $subs)));
            $stmtJazyk = $pdo->prepare('SELECT id, jazyk FROM users WHERE id IN (' . implode(',', array_fill(0, count($idcka), '?')) . ')');
            $stmtJazyk->execute($idcka);
            foreach ($stmtJazyk->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $jazyky[(int) $r['id']] = (string) $r['jazyk'];
            }
        }
        $payloady = [];

        foreach ($subs as $sub) {
            $jazyk = isset(JAZYKY[$jazyky[(int) $sub['user_id']] ?? '']) ? $jazyky[(int) $sub['user_id']] : 'sk';
            $payload = $payloady[$jazyk] ??= json_encode(array_filter([
                'title' => preloz($title, $jazyk),
                'body' => preloz($body, $jazyk),
                'url' => $url,
                'tag' => $tag, // rovnaká značka = nové upozornenie nahradí predošlé (nákup, 2.9)
            ], static fn($v) => $v !== null), JSON_UNESCAPED_UNICODE);
            $result = webpush_send(
                $sub['endpoint'],
                $sub['p256dh'],
                $sub['auth'],
                $payload,
                VAPID_SUBJECT,
                VAPID_PUBLIC_KEY,
                VAPID_PRIVATE_KEY,
                $urgency
            );

            if ($result['error'] === null) {
                continue;
            }
            // 404/410 = zariadenie odber zrušilo (odinštalovaná appka, vymazané dáta) → záznam zmažeme.
            if (in_array($result['status'], [404, 410], true)) {
                $pdo->prepare('DELETE FROM push_subscriptions WHERE endpoint = ?')->execute([$sub['endpoint']]);
            } else {
                debug_log('PUSH ZLYHAL (používateľ ' . $sub['user_id'] . '): ' . $result['error']);
            }
        }
    } catch (Throwable $e) {
        // Zlyhanie posielania push notifikácie (napr. výpadok siete) nesmie
        // zhodiť samotné pridanie/ohodnotenie receptu — len to zalogujeme.
        debug_log('PUSH ZLYHAL: ' . $e->getMessage());
    }
}

/**
 * Úloha, ktorá sa spustí až po odoslaní odpovede (2.9) — napr. upozornenia do telefónov,
 * aby pridanie do nákupu nečakalo, kým sa odošlú. Kde server odpoveď skôr ukončiť nevie
 * (vstavaný server PHP v testoch), úloha sa urobí na konci požiadavky ako doteraz.
 */
function po_odpovedi(?callable $uloha = null): void
{
    static $ulohy = [];
    if ($uloha !== null) {
        if (!$ulohy) {
            register_shutdown_function('po_odpovedi');
        }
        $ulohy[] = $uloha;
        return;
    }
    if (!$ulohy) {
        return;
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    ignore_user_abort(true);
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    }
    foreach ($ulohy as $u) {
        try {
            $u();
        } catch (Throwable $e) {
            debug_log('Úloha po odpovedi zlyhala: ' . $e->getMessage());
        }
    }
    $ulohy = [];
}

/**
 * Upozornenie ostatným, že niekto pridal niečo do nákupu (2.9). Ťuknutie otvorí nákupný zoznam.
 * - recept: „Majki pridal(a) do nákupu suroviny na „Guláš" (7)"
 * - položka: „Majki pridal(a) do nákupu: Mlieko, Chlieb" — všetky jeho položky za posledných
 *   15 minút, ktoré ešte nie sú kúpené. Upozornenia majú jednu značku na človeka, takže v telefóne
 *   ostane jedno so všetkým, nie desať za sebou.
 */
const NAKUP_UPOZORNENIE_MINUT = 15;

function shopping_notify(PDO $pdo, int $userId, string $kto, ?int $receptId, ?string $polozka, int $pocet = 0, string $cez = '', ?string $jedlo = null): void
{
    $upozornenie = shopping_notify_text($pdo, $userId, $kto, $receptId, $polozka, $pocet, $cez, $jedlo);
    if ($upozornenie !== null) {
        send_push_notification($pdo, null, 'Nákup 🛒', $upozornenie['text'], './?otvor=nakup', $userId, $upozornenie['tag']);
    }
}

/** Text a značka upozornenia na nákup (zvlášť kvôli testom). Návrat: ['text' => …, 'tag' => …] alebo null. */
function shopping_notify_text(PDO $pdo, int $userId, string $kto, ?int $receptId, ?string $polozka, int $pocet = 0, string $cez = '', ?string $jedlo = null): ?array
{
    $cez = $cez !== '' ? ' (cez ' . $cez . ')' : '';
    // Suroviny na jedlo, ktoré v appke nie je (asistent z kuchárky, 2.9.3)
    $jedlo = trim((string) $jedlo);
    if ($receptId === null && $jedlo !== '') {
        return [
            'text' => $kto . ' pridal(a) do nákupu suroviny na „' . $jedlo . '"' . ($pocet > 0 ? ' (' . $pocet . ')' : '') . $cez,
            'tag'  => 'nakup-jedlo-' . substr(md5(surovina_key($jedlo)), 0, 10),
        ];
    }
    if ($receptId !== null) {
        $recept = get_recipe($pdo, $receptId);
        return $recept ? [
            'text' => $kto . ' pridal(a) do nákupu suroviny na „' . $recept['name'] . '"' . ($pocet > 0 ? ' (' . $pocet . ')' : '') . $cez,
            'tag'  => 'nakup-recept-' . $receptId,
        ] : null;
    }
    $polozka = trim((string) $polozka);
    if ($polozka === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT nazov FROM nakupny_zoznam
        WHERE pridal = ? AND kupene = 0 AND zdroj IS NULL AND created_at >= NOW() - INTERVAL ' . NAKUP_UPOZORNENIE_MINUT . ' MINUTE'
        . rodina_sql() . ' ORDER BY id');
    $stmt->execute([$userId]);
    $nazvy = [];
    foreach (array_merge($stmt->fetchAll(PDO::FETCH_COLUMN), [$polozka]) as $nazov) {
        $nazvy[surovina_key((string) $nazov)] ??= (string) $nazov;
    }
    $nazvy = array_values($nazvy);
    return [
        'text' => $kto . ' pridal(a) do nákupu: ' . implode(', ', array_slice($nazvy, 0, 6))
            . (count($nazvy) > 6 ? ' a ďalšie (' . (count($nazvy) - 6) . ')' : '') . $cez,
        'tag'  => 'nakup-polozky-' . $userId,
    ];
}

/* ======================================================================
   Pripomienka „tento recept ste dlho nevarili" — po 90 dňoch od posledného
   varenia, najviac jedna denne a pri každom recepte len raz, kým sa znova
   neuvarí (stĺpec recipes.reminder_sent_at).
   ====================================================================== */

const RECIPE_REMINDER_DAYS = 90;

/** Existuje už stĺpec recipes.reminder_sent_at? Bez neho sa pripomienky neposielajú. */
function recipes_have_reminder(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT reminder_sent_at FROM recipes LIMIT 0');
            $available = true;
        } catch (Throwable $e) {
            $available = false;
        }
    }
    return $available;
}

/**
 * Ak je čas, pošle všetkým používateľom jednu pripomienku na recept, ktorý
 * sa najdlhšie nevaril. Od 4.0 pre aktuálnu rodinu (cron.php ju volá pre každú rodinu). Volá sa z cron.php aj pri bežnom otvorení appky —
 * je bezpečné volať ju hocikoľkokrát, viac než jedna denne sa nepošle.
 *
 * $onlyDaytime = true obmedzí odoslanie na 9:00–20:00 (aby upozornenie
 * neprišlo v noci len preto, že niekto appku otvoril o polnoci).
 * Návrat: názov receptu, na ktorý sa pripomienka poslala, alebo null.
 */
function send_due_recipe_reminder(PDO $pdo, bool $onlyDaytime = true): ?string
{
    if (!recipes_have_reminder($pdo)) {
        return null;
    }

    $now = new DateTime('now', new DateTimeZone(APP_TIMEZONE));
    $hour = (int) $now->format('G');
    if ($onlyDaytime && ($hour < 9 || $hour >= 20)) {
        return null;
    }
    $today = $now->format('Y-m-d');

    try {
        // Zámok, aby dve súčasné návštevy neposlali dve pripomienky naraz.
        if ((int) $pdo->query("SELECT GET_LOCK('recepty_pripomienka_" . (int) (rodina_id() ?? 0) . "', 0)")->fetchColumn() !== 1) {
            return null;
        }

        try {
            $sentToday = $pdo->prepare('SELECT COUNT(*) FROM recipes WHERE reminder_sent_at = ?' . rodina_sql());
            $sentToday->execute([$today]);
            if ((int) $sentToday->fetchColumn() > 0) {
                return null;
            }

            $stmt = $pdo->prepare(
                'SELECT id, name, last_made_date, DATEDIFF(?, last_made_date) AS days
                 FROM recipes
                 WHERE last_made_date IS NOT NULL
                   AND DATEDIFF(?, last_made_date) >= ?
                   AND (reminder_sent_at IS NULL OR reminder_sent_at < last_made_date)' . rodina_sql() . '
                 ORDER BY last_made_date ASC, id ASC
                 LIMIT 1'
            );
            $stmt->execute([$today, $today, RECIPE_REMINDER_DAYS]);
            $recipe = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$recipe) {
                return null;
            }

            // Najprv si poznačíme odoslanie — ak by push zlyhal, radšej žiadna než tá istá každý deň.
            $pdo->prepare('UPDATE recipes SET reminder_sent_at = ? WHERE id = ?')->execute([$today, $recipe['id']]);
        } finally {
            $pdo->query("SELECT RELEASE_LOCK('recepty_pripomienka_" . (int) (rodina_id() ?? 0) . "')");
        }

        send_push_notification(
            $pdo,
            null,
            'Dlho ste nevarili 🍽️',
            '„' . $recipe['name'] . '" ste naposledy varili pred ' . (int) $recipe['days'] . ' dňami. Čo tak si ho zopakovať?',
            './?recept=' . (int) $recipe['id'],
            null,
            null,
            'normal' // pripomienka počká, kým sa telefón zobudí
        );

        return $recipe['name'];
    } catch (Throwable $e) {
        debug_log('PRIPOMIENKA zlyhala: ' . $e->getMessage());
        return null;
    }
}
