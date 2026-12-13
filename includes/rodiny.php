<?php
/**
 * rodiny.php — rodiny (verzia 4.0).
 *
 * Appku môže používať viac rodín naraz. Každá rodina vidí len svoje recepty
 * (a cez ne fotky, hodnotenia, históriu varenia a suroviny receptu), nákup,
 * objednané jedlo, kuchárky a upozornenia. Spoločné pre všetkých ostávajú:
 * číselník surovín, kategórie receptov, kuchárske weby a preklady.
 *
 * Roly:
 *  - správca appky (app_admin) = users.role 'admin': Správa (AI hlas, suroviny,
 *    weby, kategórie), zoznam rodín, blokovanie rodín, limity rodín (RODINA_LIMITY);
 *  - správca rodiny (family_admin) = users.rola_rodiny: členovia rodiny,
 *    pozývací kód, úprava a mazanie všetkých receptov a objednávok rodiny;
 *  - člen (member) a pozerateľ (viewer, len pozerá).
 *
 * Dopyty na dáta rodiny dopĺňajú podmienku cez rodina_sql(). Kým nie je
 * spustená sql/migracia-4.0.sql, rodiny_zapnute() je false a appka funguje
 * ako doteraz (jedna rodina, bez registrácie).
 */

const RODINA_ROLY = ['family_admin' => 'Správca rodiny', 'member' => 'Člen', 'viewer' => 'Pozerateľ'];
const RODINA_ROLY_POPIS = ['member' => 'Člen', 'viewer' => 'Pozerateľ (len pozerá)', 'family_admin' => 'Správca rodiny'];
/** Pozývací kód: bez znakov, ktoré sa dajú zameniť (0/O, 1/I/L). */
const RODINA_KOD_ZNAKY = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
const RODINA_KOD_DLZKA = 10;
/** Brzda registrácie: najviac toľko nových účtov z jednej IP adresy za hodinu. */
const REGISTRACIA_MAX_ZA_HODINU = 5;
/** 4.3: koľkokrát za hodinu sa z jednej adresy povie, že meno alebo e-mail je obsadený. */
const REGISTRACIA_MAX_OBSADENYCH = 10;
/** Tabuľky, ktoré majú stĺpec family_id (rodina_oznac). */
const RODINA_TABULKY = ['recipes', 'nakupny_zoznam', 'objednane_jedla', 'kucharky'];

/* ======================================================================
   Je databáza pripravená na rodiny? (sql/migracia-4.0.sql)
   ====================================================================== */

function rodiny_zapnute(?PDO $pdo = null): bool
{
    static $zapnute = null;
    if ($zapnute !== null) {
        return $zapnute;
    }
    $pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
    if (!$pdo instanceof PDO) {
        return false;
    }
    try {
        $pdo->query('SELECT id, kod, aktivna FROM rodiny LIMIT 0');
        $pdo->query('SELECT family_id, email, rola_rodiny FROM users LIMIT 0');
        foreach (RODINA_TABULKY as $tabulka) {
            $pdo->query('SELECT family_id FROM ' . $tabulka . ' LIMIT 0');
        }
        $zapnute = true;
    } catch (Throwable $e) {
        debug_log('RODINY: databáza ešte nemá rodiny, spusti sql/migracia-4.0.sql (' . $e->getMessage() . ')');
        $zapnute = false;
    }
    return $zapnute;
}

/* ======================================================================
   Aktuálna rodina — prihláseného používateľa, alebo nastavená (MCP, cron)
   ====================================================================== */

/** Nastaví rodinu pre zvyšok požiadavky (mcp.php podľa pripojenia, cron.php po rodinách). */
function rodina_nastav(?int $rodinaId): void
{
    $GLOBALS['rodina_aktualna'] = $rodinaId;
}

/** Cron: úlohy nad dátami všetkých rodín naraz (preklady, výživa, kuchárky) — rodina_sql() vtedy nič neobmedzí. */
function rodina_vsetky(bool $vsetky = true): void
{
    $GLOBALS['rodina_vsetky'] = $vsetky;
}

/** Všetky rodiny (na prechod v cron.php). Bez migrácie [null] — jedna „rodina" bez obmedzenia. */
function rodiny_idcka(PDO $pdo): array
{
    if (!rodiny_zapnute($pdo)) {
        return [null];
    }
    return array_map('intval', $pdo->query('SELECT id FROM rodiny WHERE aktivna = 1 ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));
}

/** Rodina, ktorej dáta sa práve čítajú a zapisujú. null = žiadna (alebo rodiny nie sú zapnuté). */
function rodina_id(): ?int
{
    if (array_key_exists('rodina_aktualna', $GLOBALS)) {
        return $GLOBALS['rodina_aktualna'];
    }
    $id = $_SESSION['auth_family_id'] ?? null;
    return $id !== null ? (int) $id : null;
}

/**
 * Podmienka do SQL: „ AND family_id = 5" (rodina je celé číslo, nie text od používateľa).
 * Bez migrácie prázdna. Bez rodiny „= 0" — nenájde nič, cudzie dáta sa neukážu.
 */
function rodina_sql(string $stlpec = 'family_id'): string
{
    if (!rodiny_zapnute() || !empty($GLOBALS['rodina_vsetky'])) {
        return '';
    }
    return ' AND ' . $stlpec . ' = ' . (int) (rodina_id() ?? 0);
}

/** Novému záznamu zapíše aktuálnu rodinu (po INSERT, aby dopyty fungovali aj bez migrácie). */
function rodina_oznac(PDO $pdo, string $tabulka, int $id): void
{
    if ($id <= 0 || !in_array($tabulka, RODINA_TABULKY, true) || !rodiny_zapnute($pdo) || rodina_id() === null) {
        return;
    }
    $pdo->prepare('UPDATE ' . $tabulka . ' SET family_id = ? WHERE id = ?')->execute([rodina_id(), $id]);
}

/* ======================================================================
   Roly
   ====================================================================== */

/** Správca celej appky (app_admin): Správa, AI hlas, suroviny, weby, rodiny. */
function je_spravca_appky(): bool
{
    return is_admin();
}

/**
 * Správca rodiny (family_admin): členovia, pozývací kód, úprava a mazanie receptov a objednávok
 * celej rodiny. Bez migrácie (jedna rodina) je ním admin ako doteraz.
 */
function je_spravca_rodiny(): bool
{
    if (!rodiny_zapnute()) {
        return is_admin();
    }
    return ($_SESSION['auth_rola_rodiny'] ?? null) === 'family_admin';
}

function rola_rodiny_nazov(?string $rola): string
{
    return RODINA_ROLY[$rola ?? 'member'] ?? RODINA_ROLY['member'];
}

/* ======================================================================
   Rodina — založenie, pripojenie, pozývací kód
   ====================================================================== */

function rodina_kod_novy(): string
{
    $kod = '';
    for ($i = 0; $i < RODINA_KOD_DLZKA; $i++) {
        $kod .= RODINA_KOD_ZNAKY[random_int(0, strlen(RODINA_KOD_ZNAKY) - 1)];
    }
    return $kod;
}

/** Kód z formulára alebo z odkazu: veľké písmená, bez medzier a pomlčiek. */
function rodina_kod_cisti(string $kod): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kod) ?? '');
}

function rodina_info(PDO $pdo, int $rodinaId): ?array
{
    if (!rodiny_zapnute($pdo)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, nazov, kod, zalozil, aktivna, created_at FROM rodiny WHERE id = ?');
    $stmt->execute([$rodinaId]);
    $rodina = $stmt->fetch(PDO::FETCH_ASSOC);
    return $rodina ?: null;
}

function rodina_podla_kodu(PDO $pdo, string $kod): ?array
{
    $kod = rodina_kod_cisti($kod);
    if (!rodiny_zapnute($pdo) || strlen($kod) !== RODINA_KOD_DLZKA) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, nazov, aktivna FROM rodiny WHERE kod = ?');
    $stmt->execute([$kod]);
    $rodina = $stmt->fetch(PDO::FETCH_ASSOC);
    return $rodina && (int) $rodina['aktivna'] === 1 ? $rodina : null;
}

/** Odkaz na pozvánku: registrácia s vyplneným kódom (prihlásený sa rovno pripojí). */
function rodina_odkaz(string $kod): string
{
    return 'https://' . APP_HOST . app_base_path() . 'registracia.php?pozvanka=' . rawurlencode($kod);
}

/** Cesta appky na serveri („/" alebo „/recepty/"), z ktorej sa skladajú odkazy. */
function app_base_path(): string
{
    $skript = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/'));
    $cesta = rtrim(dirname($skript), '/');
    if (preg_match('#/(admin|webauthn)$#', $cesta)) {
        $cesta = rtrim(dirname($cesta), '/');
    }
    return $cesta . '/';
}

/** Založí novú rodinu; zakladateľ je jej správca. */
function rodina_zaloz(PDO $pdo, int $userId, string $nazov): array
{
    if (!rodiny_zapnute($pdo)) {
        return ['success' => false, 'error' => 'Rodiny ešte nie sú v databáze pripravené (sql/migracia-4.0.sql).'];
    }
    $nazov = trim(preg_replace('/\s+/u', ' ', $nazov) ?? '');
    if (mb_strlen($nazov, 'UTF-8') < 2 || mb_strlen($nazov, 'UTF-8') > 80) {
        return ['success' => false, 'error' => 'Názov rodiny musí mať 2 až 80 znakov.'];
    }
    $stmt = $pdo->prepare('SELECT family_id FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn() !== null) {
        return ['success' => false, 'error' => 'Už si v rodine.'];
    }
    $pdo->beginTransaction();
    try {
        $rodinaId = 0;
        for ($pokus = 0; $pokus < 5 && $rodinaId === 0; $pokus++) {
            try {
                $pdo->prepare('INSERT INTO rodiny (nazov, kod, zalozil) VALUES (?, ?, ?)')->execute([$nazov, rodina_kod_novy(), $userId]);
                $rodinaId = (int) $pdo->lastInsertId();
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { // iný problém ako zhodný kód
                    throw $e;
                }
            }
        }
        $pdo->prepare("UPDATE users SET family_id = ?, rola_rodiny = 'family_admin' WHERE id = ? AND family_id IS NULL")
            ->execute([$rodinaId, $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    // 4.3: rodina, ktorú nezaložil správca appky, čaká na povolenie AI (NOVE_RODINY_AI=1 v .env to vypne)
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    if ($stmt->fetchColumn() !== 'admin' && getenv('NOVE_RODINY_AI') !== '1' && rodina_ai_stlpec($pdo)) {
        $pdo->prepare('UPDATE rodiny SET ai_povolene = 0 WHERE id = ?')->execute([$rodinaId]);
    }
    return ['success' => true, 'error' => null, 'id' => $rodinaId];
}

/** Pripojí používateľa bez rodiny do rodiny podľa pozývacieho kódu (ako člena). */
function rodina_pripoj(PDO $pdo, int $userId, string $kod): array
{
    $rodina = rodina_podla_kodu($pdo, $kod);
    if (!$rodina) {
        return ['success' => false, 'error' => 'Pozývací kód nepoznám. Skontroluj ho, alebo si vypýtaj nový.'];
    }
    if ($chyba = rodina_limit_prekroceny($pdo, 'max_clenov', (int) $rodina['id'])) { // 4.0: limit členov
        return ['success' => false, 'error' => $chyba];
    }
    $stmt = $pdo->prepare("UPDATE users SET family_id = ?, rola_rodiny = 'member' WHERE id = ? AND family_id IS NULL");
    $stmt->execute([(int) $rodina['id'], $userId]);
    if ($stmt->rowCount() !== 1) {
        return ['success' => false, 'error' => 'Už si v rodine.'];
    }
    return ['success' => true, 'error' => null, 'id' => (int) $rodina['id'], 'nazov' => (string) $rodina['nazov']];
}

/** Nový pozývací kód — starý (aj odkaz s ním) prestane platiť. */
function rodina_novy_kod(PDO $pdo, int $rodinaId): string
{
    for ($pokus = 0; $pokus < 5; $pokus++) {
        $kod = rodina_kod_novy();
        try {
            $pdo->prepare('UPDATE rodiny SET kod = ? WHERE id = ?')->execute([$kod, $rodinaId]);
            return $kod;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                throw $e;
            }
        }
    }
    throw new RuntimeException('Nový pozývací kód sa nepodarilo vytvoriť.');
}

/* ======================================================================
   Členovia rodiny
   ====================================================================== */

/** Členovia rodiny (bez e-mailov — tie nevidí nikto okrem samotného používateľa). */
function rodina_clenovia(PDO $pdo, int $rodinaId): array
{
    $stmt = $pdo->prepare("SELECT id, username, COALESCE(NULLIF(TRIM(full_name), ''), username) AS meno, rola_rodiny, created_at
        FROM users WHERE family_id = ? ORDER BY rola_rodiny = 'family_admin' DESC, username");
    $stmt->execute([$rodinaId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function rodina_pocet_spravcov(PDO $pdo, int $rodinaId): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE family_id = ? AND rola_rodiny = 'family_admin'");
    $stmt->execute([$rodinaId]);
    return (int) $stmt->fetchColumn();
}

/** Člen rodiny podľa id — len z danej rodiny (správca inej rodiny ho nenájde). */
function rodina_clen(PDO $pdo, int $rodinaId, int $userId): ?array
{
    $stmt = $pdo->prepare('SELECT id, username, role, rola_rodiny FROM users WHERE id = ? AND family_id = ?');
    $stmt->execute([$userId, $rodinaId]);
    $clen = $stmt->fetch(PDO::FETCH_ASSOC);
    return $clen ?: null;
}

/** Správca zmení rolu člena. V rodine musí ostať aspoň jeden správca. */
function rodina_zmen_rolu(PDO $pdo, int $rodinaId, int $clenId, string $rola): array
{
    if (!isset(RODINA_ROLY[$rola])) {
        return ['success' => false, 'error' => 'Neznáma rola.'];
    }
    $clen = rodina_clen($pdo, $rodinaId, $clenId);
    if (!$clen) {
        return ['success' => false, 'error' => 'Tento člen v rodine nie je.'];
    }
    if ($clen['rola_rodiny'] === 'family_admin' && $rola !== 'family_admin' && rodina_pocet_spravcov($pdo, $rodinaId) <= 1) {
        return ['success' => false, 'error' => 'V rodine musí ostať aspoň jeden správca. Najprv urob správcom niekoho iného.'];
    }
    $pdo->prepare('UPDATE users SET rola_rodiny = ? WHERE id = ? AND family_id = ?')->execute([$rola, $clenId, $rodinaId]);
    return ['success' => true, 'error' => null];
}

/**
 * Správca vyhodí člena z rodiny. Účet ostane (pri ďalšom otvorení appky si vyberie rodinu),
 * jeho recepty a zápisy ostanú rodine. Prihlásenia na jeho zariadeniach sa zrušia.
 */
function rodina_vyhod(PDO $pdo, int $rodinaId, int $spravcaId, int $clenId): array
{
    if ($clenId === $spravcaId) {
        return ['success' => false, 'error' => 'Seba vyhodiť nemôžeš.'];
    }
    $clen = rodina_clen($pdo, $rodinaId, $clenId);
    if (!$clen) {
        return ['success' => false, 'error' => 'Tento člen v rodine nie je.'];
    }
    if ($clen['rola_rodiny'] === 'family_admin') {
        return ['success' => false, 'error' => 'Správcu rodiny vyhodiť nejde. Najprv mu zmeň rolu.'];
    }
    if (($clen['role'] ?? '') === 'admin') {
        return ['success' => false, 'error' => 'Správcu appky z rodiny vyhodiť nejde.'];
    }
    $pdo->prepare('UPDATE users SET family_id = NULL, rola_rodiny = NULL WHERE id = ? AND family_id = ?')->execute([$clenId, $rodinaId]);
    foreach (['DELETE FROM auth_tokens WHERE user_id = ?', 'DELETE FROM push_subscriptions WHERE user_id = ?', 'DELETE FROM ai_pripojenia WHERE user_id = ?'] as $sql) {
        try {
            $pdo->prepare($sql)->execute([$clenId]);
        } catch (Throwable $e) {
            // tabuľka ešte nie je (databáza bez staršej migrácie)
        }
    }
    return ['success' => true, 'error' => null];
}

/* ======================================================================
   Kontrola čísel z požiadavky: recept, fotka, položka nákupu, objednávka
   ====================================================================== */

/**
 * Patrí záznam z požiadavky (recipe_id, photo_id, item_id, objednavka_id) inej rodine?
 * index.php vtedy akciu odmietne — dopyty v appke sú podľa čísla, toto je poistka pre všetky naraz.
 */
function rodina_cudzi_zaznam(PDO $pdo, array $vstup): bool
{
    if (!rodiny_zapnute($pdo)) {
        return false;
    }
    $rodina = (int) (rodina_id() ?? 0);
    $kontroly = [
        'recipe_id'     => 'SELECT family_id FROM recipes WHERE id = ?',
        'photo_id'      => 'SELECT r.family_id FROM recipe_photos p JOIN recipes r ON r.id = p.recipe_id WHERE p.id = ?',
        'item_id'       => 'SELECT family_id FROM nakupny_zoznam WHERE id = ?',
        'objednavka_id' => 'SELECT family_id FROM objednane_jedla WHERE id = ?',
    ];
    foreach ($kontroly as $pole => $sql) {
        $id = (int) ($vstup[$pole] ?? 0);
        if ($id <= 0) {
            continue;
        }
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $patri = $stmt->fetchColumn();
        } catch (Throwable $e) {
            continue; // tabuľka ešte nie je (fotky, nákup, objednávky bez migrácie)
        }
        if ($patri !== false && (int) $patri !== $rodina) {
            return true; // neexistujúci záznam (false) rieši samotná akcia
        }
    }
    return false;
}

/* ======================================================================
   Registrácia (4.0): meno, e-mail, heslo — nič viac (GDPR, minimalizácia údajov)
   ====================================================================== */

function registracia_ip(): string
{
    return '#registracia|' . (string) ($_SERVER['REMOTE_ADDR'] ?? '?'); // # — žiadne prihlasovacie meno ho nemá
}

function registracia_brzda(PDO $pdo): bool
{
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
        $stmt->execute([registracia_ip()]);
        return (int) $stmt->fetchColumn() >= REGISTRACIA_MAX_ZA_HODINU;
    } catch (Throwable $e) {
        return false;
    }
}

/** Overí údaje a založí účet (bez rodiny). Návrat: ['success', 'error', 'id']. */
function registruj_pouzivatela(PDO $pdo, string $username, string $email, string $heslo, string $heslo2): array
{
    if (!rodiny_zapnute($pdo)) {
        return ['success' => false, 'error' => 'Registrácia zatiaľ nie je zapnutá.'];
    }
    $username = trim($username);
    $email = mb_strtolower(trim($email), 'UTF-8');
    if (!preg_match('/^[A-Za-z0-9._-]{3,64}$/', $username)) {
        return ['success' => false, 'error' => 'Prihlasovacie meno môže mať 3 až 64 znakov: písmená bez diakritiky, číslice, bodka, pomlčka, podčiarkovník.'];
    }
    if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['success' => false, 'error' => 'E-mail nie je platný.'];
    }
    if (mb_strlen($heslo, 'UTF-8') < 8) {
        return ['success' => false, 'error' => 'Heslo musí mať aspoň 8 znakov.'];
    }
    if ($heslo !== $heslo2) {
        return ['success' => false, 'error' => 'Heslá sa nezhodujú.'];
    }
    if (registracia_brzda($pdo)) {
        return ['success' => false, 'error' => 'Z tohto pripojenia vzniklo veľa účtov naraz. Skús to o hodinu.'];
    }
    $stmt = $pdo->prepare('SELECT username = ? AS meno, email = ? AS mail FROM users WHERE username = ? OR email = ? LIMIT 1');
    $stmt->execute([$username, $email, $username, $email]);
    $zhoda = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($zhoda) {
        // 4.3: aj „už niekto používa" sa ráta — inak by sa dalo bez konca skúšať, kto má účet
        $obsadene = '#registracia-obsadene|' . (string) ($_SERVER['REMOTE_ADDR'] ?? '?');
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
        $stmt->execute([$obsadene]);
        if ((int) $stmt->fetchColumn() >= REGISTRACIA_MAX_OBSADENYCH) {
            return ['success' => false, 'error' => 'Priveľa pokusov. Skús to o hodinu.'];
        }
        $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([$obsadene]);
        try { // 4.0: aj neúspešný pokus — obsadené e-maily sa nedajú skúšať bez obmedzenia
            $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([registracia_ip()]);
        } catch (Throwable $e) {
            // bez tabuľky brzdy
        }
        return ['success' => false, 'error' => $zhoda['meno'] ? 'Toto prihlasovacie meno už niekto má. Vyber si iné.' : 'S týmto e-mailom už účet existuje. Prihlás sa.'];
    }
    try {
        $pdo->prepare("INSERT INTO users (username, password_hash, role, email) VALUES (?, ?, 'user', ?)")
            ->execute([$username, password_hash($heslo, PASSWORD_DEFAULT), $email]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') { // to isté meno alebo e-mail v tej istej chvíli
            return ['success' => false, 'error' => 'Toto meno alebo e-mail už niekto používa.'];
        }
        throw $e;
    }
    $id = (int) $pdo->lastInsertId();
    try {
        $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([registracia_ip()]);
    } catch (Throwable $e) {
        // bez brzdy — účet aj tak vznikol
    }
    return ['success' => true, 'error' => null, 'id' => $id];
}

/* ======================================================================
   Zmazanie vlastného účtu (GDPR čl. 17) a celej rodiny
   ====================================================================== */

/** Prečo sa účet teraz zmazať nedá, alebo null. */
function ucet_zmazanie_prekazka(PDO $pdo, int $userId): ?string
{
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$u) {
        return 'Účet sa nenašiel.';
    }
    if (($u['role'] ?? '') === 'admin') {
        $spravcovia = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $vsetci = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($spravcovia <= 1 && $vsetci > 1) {
            return 'Si jediný správca appky. Najprv v Správe urob správcom appky niekoho iného.';
        }
    }
    if (rodiny_zapnute($pdo) && !empty($u['family_id']) && ($u['rola_rodiny'] ?? '') === 'family_admin') {
        $rodinaId = (int) $u['family_id'];
        $clenov = count(rodina_clenovia($pdo, $rodinaId));
        if ($clenov > 1 && rodina_pocet_spravcov($pdo, $rodinaId) <= 1) {
            return 'Si jediný správca rodiny a sú v nej aj ďalší členovia. Najprv v časti Rodina urob správcom niekoho iného.';
        }
    }
    return null;
}

/**
 * Zmaže vlastný účet. Keď bol posledným členom rodiny, zmaže sa aj celá rodina s jej
 * receptami, fotkami, nákupom a objednávkami (nikto iný k nim už nemá prístup).
 */
function ucet_zmaz(PDO $pdo, int $userId): array
{
    $prekazka = ucet_zmazanie_prekazka($pdo, $userId);
    if ($prekazka !== null) {
        return ['success' => false, 'error' => $prekazka];
    }
    $rodinaId = null;
    if (rodiny_zapnute($pdo)) {
        $stmt = $pdo->prepare('SELECT family_id FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $rodinaId = $stmt->fetchColumn() ?: null;
    }
    zmaz_pouzivatela($pdo, $userId);
    if ($rodinaId !== null) {
        rodina_po_odchode($pdo, (int) $rodinaId);
    }
    return ['success' => true, 'error' => null];
}

/**
 * Po zmazaní člena: prázdna rodina sa zmaže aj s dátami; rodina bez správcu
 * (správca appky zmazal jej jediného správcu) dostane za správcu najstaršieho člena.
 */
function rodina_po_odchode(PDO $pdo, int $rodinaId): void
{
    if (!rodiny_zapnute($pdo)) {
        return;
    }
    $clenovia = rodina_clenovia($pdo, $rodinaId);
    if ($clenovia === []) {
        zmaz_rodinu($pdo, $rodinaId);
    } elseif (rodina_pocet_spravcov($pdo, $rodinaId) === 0) {
        $najstarsi = min(array_map(static fn(array $c): int => (int) $c['id'], $clenovia));
        $pdo->prepare("UPDATE users SET rola_rodiny = 'family_admin' WHERE id = ?")->execute([$najstarsi]);
    }
}

/** Zmaže rodinu so všetkými jej dátami a súbormi. Členovia (ak nejakí sú) ostanú bez rodiny. */
function zmaz_rodinu(PDO $pdo, int $rodinaId): void
{
    if (!rodiny_zapnute($pdo) || $rodinaId <= 0) {
        return;
    }
    $stmt = $pdo->prepare('SELECT id, image_path FROM recipes WHERE family_id = ?');
    $stmt->execute([$rodinaId]);
    $recepty = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $idcka = array_map(static fn(array $r): int => (int) $r['id'], $recepty);
    $subory = array_column($recepty, 'image_path');
    if ($idcka) {
        $zoznam = implode(',', $idcka); // celé čísla z databázy
        try {
            $subory = array_merge($subory, $pdo->query("SELECT image_path FROM recipe_photos WHERE recipe_id IN ($zoznam)")->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            // bez tabuľky fotiek
        }
        $stlpce = ['recipe_photos' => 'recipe_id', 'recipe_logs' => 'recipe_id', 'recipe_ratings' => 'recipe_id',
            'recept_suroviny' => 'recept_id', 'recept_suroviny_zaloha' => 'recept_id'];
        foreach ($stlpce as $tabulka => $stlpec) {
            try {
                $pdo->exec("DELETE FROM $tabulka WHERE $stlpec IN ($zoznam)");
            } catch (Throwable $e) {
                // tabuľka ešte nie je
            }
        }
        $pdo->exec("DELETE FROM recipes WHERE id IN ($zoznam)");
    }
    try {
        $stmt = $pdo->prepare('SELECT foto FROM objednane_jedla WHERE family_id = ?');
        $stmt->execute([$rodinaId]);
        $subory = array_merge($subory, $stmt->fetchAll(PDO::FETCH_COLUMN));
    } catch (Throwable $e) {
        // objednávky bez fotiek (pred 2.4)
    }
    foreach (['DELETE FROM objednane_jedla WHERE family_id = ?', 'DELETE FROM nakupny_zoznam WHERE family_id = ?'] as $sql) {
        $pdo->prepare($sql)->execute([$rodinaId]);
    }
    try {
        // 4.2: spriatelené rodiny — prístupy aj žiadosti v oboch smeroch
        $pdo->prepare('DELETE FROM rodiny_zdielanie WHERE od_rodiny = ? OR pre_rodinu = ?')->execute([$rodinaId, $rodinaId]);
    } catch (Throwable $e) {
        // bez migrácie 4.2
    }
    try {
        $stmt = $pdo->prepare('SELECT id, subor FROM kucharky WHERE family_id = ?');
        $stmt->execute([$rodinaId]);
        $priecinok = function_exists('kucharky_priecinok') ? kucharky_priecinok() : dirname(__DIR__) . '/kucharky';
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $k) {
            $pdo->prepare('DELETE FROM kucharky_strany WHERE kucharka_id = ?')->execute([(int) $k['id']]);
            // 4.0: aj PDF súbor (GDPR; inak by ho cron spracoval znova)
            $subor = basename((string) $k['subor']);
            if ($subor !== '' && $subor[0] !== '.' && is_file($priecinok . '/' . $subor)) {
                @unlink($priecinok . '/' . $subor);
            }
        }
        $pdo->prepare('DELETE FROM kucharky WHERE family_id = ?')->execute([$rodinaId]);
    } catch (Throwable $e) {
        // kuchárky bez tabuľky strán
    }
    $pdo->prepare('UPDATE users SET family_id = NULL, rola_rodiny = NULL WHERE family_id = ?')->execute([$rodinaId]);
    $pdo->prepare('DELETE FROM rodiny WHERE id = ?')->execute([$rodinaId]);
    foreach (array_unique(array_filter($subory)) as $subor) {
        delete_recipe_image((string) $subor);
    }
}

/* ======================================================================
   Správca appky: prehľad rodín, blokovanie
   ====================================================================== */

function rodiny_prehlad(PDO $pdo): array
{
    if (!rodiny_zapnute($pdo)) {
        return [];
    }
    // 4.0: r.* = aj limity; kuchárky a dnešné použitie AI (úspešné fotky a otázky Varečke) do prehľadu
    $kucharky = function_exists('kucharky_available') && kucharky_available($pdo)
        ? '(SELECT COUNT(*) FROM kucharky k WHERE k.family_id = r.id)' : '0';
    return $pdo->query("SELECT r.*,
            (SELECT COUNT(*) FROM users u WHERE u.family_id = r.id) AS clenov,
            (SELECT COUNT(*) FROM recipes x WHERE x.family_id = r.id) AS receptov,
            $kucharky AS kucharok,
            (SELECT COUNT(*) FROM ai_rozpoznania a JOIN users u ON u.id = a.user_id
              WHERE u.family_id = r.id AND a.uspech = 1 AND a.created_at >= CURDATE()) AS ai_dnes
        FROM rodiny r ORDER BY r.created_at DESC, r.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

/** 4.3: je v databáze stĺpec rodiny.ai_povolene? (sql/migracia-4.3.sql) */
function rodina_ai_stlpec(PDO $pdo): bool
{
    static $je = null;
    if ($je === null) {
        try {
            $pdo->query('SELECT ai_povolene FROM rodiny LIMIT 0');
            $je = true;
        } catch (Throwable $e) {
            $je = false;
        }
    }
    return $je;
}

/** 4.3: podmienka do SQL pre hromadné úlohy (cron): bez dát rodín, ktoré nemajú AI. */
function rodina_bez_ai_sql(string $stlpec = 'family_id'): string
{
    $pdo = $GLOBALS['pdo'] ?? null;
    if (empty($GLOBALS['rodina_vsetky']) || !$pdo instanceof PDO || !rodiny_zapnute($pdo) || !rodina_ai_stlpec($pdo)) {
        return '';
    }
    return ' AND (' . $stlpec . ' IS NULL OR ' . $stlpec . ' NOT IN (SELECT id FROM rodiny WHERE ai_povolene = 0))';
}

/** 4.3: smie aktuálna rodina používať AI? Cron a požiadavky bez rodiny sa neobmedzujú. */
function rodina_ai_povolena(?int $rodinaId = null): bool
{
    static $cache = [];
    $pdo = $GLOBALS['pdo'] ?? null;
    $rodinaId = $rodinaId ?? rodina_id();
    if (!empty($GLOBALS['rodina_vsetky']) || $rodinaId === null || !$pdo instanceof PDO
        || !rodiny_zapnute($pdo) || !rodina_ai_stlpec($pdo)) {
        return true;
    }
    if (!array_key_exists($rodinaId, $cache)) {
        $stmt = $pdo->prepare('SELECT ai_povolene FROM rodiny WHERE id = ?');
        $stmt->execute([$rodinaId]);
        $cache[$rodinaId] = (int) $stmt->fetchColumn() === 1;
    }
    return $cache[$rodinaId];
}

/** 4.3: správca appky povolí alebo vypne AI rodine (Správa → Rodiny). */
function rodina_povol_ai(PDO $pdo, int $rodinaId, bool $povolit): void
{
    if (rodina_ai_stlpec($pdo)) {
        $pdo->prepare('UPDATE rodiny SET ai_povolene = ? WHERE id = ?')->execute([$povolit ? 1 : 0, $rodinaId]);
    }
}

function rodina_zablokuj(PDO $pdo, int $rodinaId, bool $zablokovat): void
{
    $pdo->prepare('UPDATE rodiny SET aktivna = ? WHERE id = ?')->execute([$zablokovat ? 0 : 1, $rodinaId]);
}

/**
 * Prvý správca appky bez rodiny, keď ešte žiadna rodina nie je (nová inštalácia: install.php,
 * Docker, testy) — rodinu „Naša rodina" mu appka založí sama, nech nemusí nič vyberať.
 */
function rodina_pre_prveho_admina(PDO $pdo, array $riadok): void
{
    if (($riadok['role'] ?? '') !== 'admin' || !empty($riadok['family_id'])) {
        return;
    }
    if ((int) $pdo->query('SELECT COUNT(*) FROM rodiny')->fetchColumn() > 0) {
        return;
    }
    $v = rodina_zaloz($pdo, (int) $riadok['id'], 'Naša rodina');
    // Rodina správcu appky nemá limit na recepty, kuchárky ani členov
    if ($v['success'] && rodina_limity_zapnute($pdo)) {
        $pdo->prepare('UPDATE rodiny SET max_receptov = 0, max_kucharok = 0, max_clenov = 0 WHERE id = ?')->execute([(int) $v['id']]);
    }
}

/** Rodina správcu appky — kuchárky z priečinka kucharky/ (nahráva ich správca appky) patria jej. */
function rodina_hlavna(PDO $pdo): ?int
{
    if (!rodiny_zapnute($pdo)) {
        return null;
    }
    $id = $pdo->query("SELECT family_id FROM users WHERE role = 'admin' AND family_id IS NOT NULL ORDER BY id LIMIT 1")->fetchColumn();
    return $id !== false ? (int) $id : null;
}

/* ======================================================================
   Denný strop AI na celú rodinu (4.0): dvojnásobok limitu jedného človeka
   ====================================================================== */

/** Koľko úspešných použití AI (fotka / asistent) mala dnes celá rodina. $asistent = otázky Varečky. */
function rodina_ai_dnes(PDO $pdo, bool $asistent): int
{
    if (!rodiny_zapnute($pdo) || rodina_id() === null) {
        return 0;
    }
    $podmienka = $asistent ? "a.poskytovatel LIKE 'asistent:%'" : "(a.poskytovatel IS NULL OR a.poskytovatel NOT LIKE 'asistent:%')";
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM ai_rozpoznania a JOIN users u ON u.id = a.user_id
        WHERE u.family_id = ? AND a.uspech = 1 AND a.created_at >= CURDATE() AND $podmienka");
    $stmt->execute([rodina_id()]);
    return (int) $stmt->fetchColumn();
}

/* ======================================================================
   Limity rodiny (4.0): správca appky ich nastaví v Správe → Rodiny
   (napr. rodine, ktorá podporí projekt, zvýši limity). Stĺpce v tabuľke
   rodiny: NULL = predvolené pre všetky rodiny, 0 = bez limitu.
   ====================================================================== */

/** kľúč => [názov, jednotka, ikona]. ai_* = na človeka za deň (rodina spolu dvojnásobok), max_* = v celej rodine. */
const RODINA_LIMITY = [
    'ai_foto'      => ['Recept z fotky', 'fotiek na človeka za deň', 'bi-camera'],
    'ai_asistent'  => ['Varečka', 'otázok na človeka za deň', 'bi-stars'],
    'ai_hlas'      => ['AI hlas', 'nových zvukov na človeka za deň', 'bi-volume-up'],
    'ai_preklad'   => ['Preklad do češtiny', 'prekladov na človeka za deň', 'bi-translate'],
    'max_receptov' => ['Recepty', 'receptov v rodine', 'bi-journal-text'],
    'max_kucharok' => ['Kuchárky v PDF', 'kuchárok v rodine', 'bi-book'],
    'max_clenov'   => ['Členovia', 'členov v rodine', 'bi-people'],
];
/** Predvolené limity rodiny (prepíšu ich RODINA_MAX_RECEPTOV, RODINA_MAX_KUCHAROK, RODINA_MAX_CLENOV v .env). */
const RODINA_MAX_PREDVOLENE = ['max_receptov' => 200, 'max_kucharok' => 2, 'max_clenov' => 10];

/** Sú v tabuľke rodiny stĺpce s limitmi? (sql/migracia-4.0.sql, pridané neskôr v tej istej verzii) */
function rodina_limity_zapnute(?PDO $pdo = null): bool
{
    static $zapnute = null;
    if ($zapnute === null) {
        $pdo = $pdo ?? ($GLOBALS['pdo'] ?? null);
        $zapnute = false;
        if ($pdo instanceof PDO && rodiny_zapnute($pdo)) {
            try {
                $pdo->query('SELECT ' . implode(', ', array_keys(RODINA_LIMITY)) . ', poznamka FROM rodiny LIMIT 0');
                $zapnute = true;
            } catch (Throwable $e) {
                debug_log('RODINY: chýbajú stĺpce s limitmi rodín, spusti znova sql/migracia-4.0.sql');
            }
        }
    }
    return $zapnute;
}

/** Nastavené limity rodiny (len vyplnené; chýbajúci kľúč = predvolený). */
function rodina_limity(?int $rodinaId = null): array
{
    static $cache = [];
    $pdo = $GLOBALS['pdo'] ?? null;
    $rodinaId = $rodinaId ?? rodina_id();
    if (!$pdo instanceof PDO || $rodinaId === null || !rodina_limity_zapnute($pdo)) {
        return [];
    }
    if (!array_key_exists($rodinaId, $cache)) {
        $stmt = $pdo->prepare('SELECT ' . implode(', ', array_keys(RODINA_LIMITY)) . ' FROM rodiny WHERE id = ?');
        $stmt->execute([$rodinaId]);
        $cache[$rodinaId] = array_filter($stmt->fetch(PDO::FETCH_ASSOC) ?: [], static fn($v) => $v !== null);
    }
    return $cache[$rodinaId];
}

/** Limit rodiny: nastavený v Správe, inak $predvoleny. 0 = bez limitu. */
function rodina_limit(string $kluc, int $predvoleny, ?int $rodinaId = null): int
{
    $hodnota = rodina_limity($rodinaId)[$kluc] ?? null;
    return $hodnota === null ? $predvoleny : (int) $hodnota;
}

/** Predvolený limit pre všetky rodiny (z .env alebo z kódu). */
function rodina_limit_predvoleny(string $kluc): int
{
    switch ($kluc) {
        case 'ai_foto':     return function_exists('ai_denny_limit_predvoleny') ? ai_denny_limit_predvoleny() : 0;
        case 'ai_asistent': return function_exists('asistent_denny_limit_predvoleny') ? asistent_denny_limit_predvoleny() : 0;
        case 'ai_hlas':     return function_exists('hlas_denny_limit_predvoleny') ? hlas_denny_limit_predvoleny() : 0;
        case 'ai_preklad':  return function_exists('preklad_denny_limit_predvoleny') ? preklad_denny_limit_predvoleny() : 0;
    }
    $env = getenv('RODINA_' . strtoupper($kluc));
    return $env !== false && ctype_digit(trim($env)) ? (int) trim($env) : (RODINA_MAX_PREDVOLENE[$kluc] ?? 0);
}

/** Koľko toho rodina má: recepty, kuchárky, členovia. */
function rodina_pocty(PDO $pdo, int $rodinaId): array
{
    $pocet = static function (string $sql) use ($pdo, $rodinaId): int {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$rodinaId]);
        return (int) $stmt->fetchColumn();
    };
    $kucharky = 0;
    try {
        $kucharky = $pocet('SELECT COUNT(*) FROM kucharky WHERE family_id = ?');
    } catch (Throwable $e) {
        $kucharky = 0; // bez migrácie 2.8
    }
    return [
        'max_receptov' => $pocet('SELECT COUNT(*) FROM recipes WHERE family_id = ?'),
        'max_kucharok' => $kucharky,
        'max_clenov'   => $pocet('SELECT COUNT(*) FROM users WHERE family_id = ?'),
    ];
}

/** Chybová hláška, keď rodina už má najviac receptov / kuchárok / členov; inak null. */
function rodina_limit_prekroceny(PDO $pdo, string $kluc, ?int $rodinaId = null): ?string
{
    $rodinaId = $rodinaId ?? rodina_id();
    if ($rodinaId === null || !rodina_limity_zapnute($pdo) || !isset(RODINA_MAX_PREDVOLENE[$kluc])) {
        return null;
    }
    $max = rodina_limit($kluc, rodina_limit_predvoleny($kluc), $rodinaId);
    if ($max <= 0 || (rodina_pocty($pdo, $rodinaId)[$kluc] ?? 0) < $max) {
        return null;
    }
    return match ($kluc) {
        'max_receptov' => 'Rodina má najviac receptov, koľko môže mať (' . $max . '). Ozvi sa správcovi appky.',
        'max_kucharok' => 'Rodina má najviac kuchárok, koľko môže mať (' . $max . '). Ozvi sa správcovi appky.',
        default        => 'Rodina je plná, môže mať najviac ' . $max . ' členov. Ozvi sa správcovi appky.',
    };
}

/**
 * Uloží limity rodiny zo Správy. $hodnoty: kľúč => '' (predvolené) alebo číslo (0 = bez limitu).
 * Návrat ['success' => bool, 'error' => ?string].
 */
function rodina_uloz_limity(PDO $pdo, int $rodinaId, array $hodnoty, string $poznamka): array
{
    if (!rodina_limity_zapnute($pdo) || !rodina_info($pdo, $rodinaId)) {
        return ['success' => false, 'error' => 'Rodina sa nenašla.'];
    }
    $sety = [];
    $parametre = [];
    foreach (array_keys(RODINA_LIMITY) as $kluc) {
        $text = trim((string) ($hodnoty[$kluc] ?? ''));
        if ($text !== '' && (!ctype_digit($text) || (int) $text > ($kluc === 'max_receptov' ? 1000000 : 65000))) {
            return ['success' => false, 'error' => 'Limit „' . RODINA_LIMITY[$kluc][0] . '" musí byť celé číslo (0 = bez limitu).'];
        }
        $sety[] = $kluc . ' = ?';
        $parametre[] = $text === '' ? null : (int) $text;
    }
    $sety[] = 'poznamka = ?';
    $parametre[] = trim($poznamka) === '' ? null : mb_substr(trim($poznamka), 0, 255, 'UTF-8');
    $parametre[] = $rodinaId;
    $pdo->prepare('UPDATE rodiny SET ' . implode(', ', $sety) . ' WHERE id = ?')->execute($parametre);
    return ['success' => true, 'error' => null];
}
