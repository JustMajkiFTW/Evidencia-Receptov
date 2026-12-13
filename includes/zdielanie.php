<?php
/**
 * zdielanie.php — spriatelené rodiny (4.2): jedna rodina si po povolení pozerá recepty druhej.
 *
 * Správca rodiny B zadá kód na zdieľanie rodiny A (iný ako pozývací), správca rodiny A povolí
 * alebo odmietne. Prístup je jednosmerný a len na čítanie, správca A ho vie kedykoľvek zrušiť.
 * Cudzie recepty sa NIKDY nedostanú do index.php — ukazuje ich len spriatelene.php a každý
 * prístup ide cez zdielanie_povolene() / zdielanie_recept(). Bez sql/migracia-4.2.sql vypnuté.
 */
require_once __DIR__ . '/mail.php';

const ZDIELANIE_POKUSY_ZA_HODINU = 10;

function zdielanie_zapnute(PDO $pdo): bool
{
    static $zapnute = null;
    if ($zapnute === null) {
        $zapnute = false;
        if (rodiny_zapnute($pdo)) {
            try {
                $pdo->query('SELECT od_rodiny, pre_rodinu, stav FROM rodiny_zdielanie LIMIT 0');
                $pdo->query('SELECT kod_zdielania FROM rodiny LIMIT 0');
                $pdo->query('SELECT len_rodina FROM recipes LIMIT 0');
                $zapnute = true;
            } catch (Throwable) {
                // bez migrácie
            }
        }
    }
    return $zapnute;
}

/** Rodiny, ktorých recepty smie aktuálna rodina pozerať: [id => názov]. Číta sa vždy znova. */
function zdielanie_povolene(PDO $pdo): array
{
    if (!zdielanie_zapnute($pdo) || rodina_id() === null) {
        return [];
    }
    $stmt = $pdo->prepare("SELECT r.id, r.nazov FROM rodiny_zdielanie z JOIN rodiny r ON r.id = z.od_rodiny
        WHERE z.pre_rodinu = ? AND z.stav = 'povolene' AND r.aktivna = 1 ORDER BY r.nazov");
    $stmt->execute([rodina_id()]);
    return $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

/** Recepty jednej spriatelenej rodiny (bez skrytých). Nepovolená rodina = prázdne pole. */
function zdielanie_recepty(PDO $pdo, int $rodinaId): array
{
    if (!isset(zdielanie_povolene($pdo)[$rodinaId])) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT id, name, category, prep_time, image_path FROM recipes
        WHERE family_id = ? AND len_rodina = 0 ORDER BY name');
    $stmt->execute([$rodinaId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Cudzí recept, ak ho smieme vidieť, inak null. Autora, dátumy ani hodnotenia nevracia. */
function zdielanie_recept(PDO $pdo, int $receptId): ?array
{
    $povolene = zdielanie_povolene($pdo);
    if (!$povolene) {
        return null;
    }
    $servings = recipes_have_servings($pdo) ? 'servings' : 'NULL AS servings';
    $stmt = $pdo->prepare("SELECT id, family_id, name, ingredients, url, prep_time, category, image_path, $servings
        FROM recipes WHERE id = ? AND len_rodina = 0");
    $stmt->execute([$receptId]);
    $recept = $stmt->fetch(PDO::FETCH_ASSOC);
    return $recept && isset($povolene[(int) $recept['family_id']]) ? $recept : null;
}

/** Suroviny receptu z číselníka (spoločný pre všetky rodiny). */
function zdielanie_suroviny(PDO $pdo, int $receptId): array
{
    if (!suroviny_available($pdo)) {
        return [];
    }
    $stmt = $pdo->prepare('SELECT s.id, s.nazov, rs.mnozstvo, rs.jednotka, rs.poznamka
        FROM recept_suroviny rs JOIN suroviny s ON s.id = rs.surovina_id
        WHERE rs.recept_id = ? ORDER BY rs.poradie, rs.id');
    $stmt->execute([$receptId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Uloží kópiu cudzieho receptu do vlastnej rodiny. Fotka sa skopíruje pod novým menom. */
function zdielanie_uloz_kopiu(PDO $pdo, int $receptId, int $userId): array
{
    $recept = zdielanie_recept($pdo, $receptId);
    if (!$recept) {
        return ['success' => false, 'error' => 'Recept neexistuje.'];
    }
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM recipes WHERE name = ?' . rodina_sql());
    $stmt->execute([$recept['name']]);
    if ((int) $stmt->fetchColumn() > 0) {
        return ['success' => false, 'error' => 'Recept s týmto názvom už máte.'];
    }
    $fotka = null;
    $zdroj = (string) ($recept['image_path'] ?? '');
    if ($zdroj !== '' && is_file(dirname(__DIR__) . '/' . $zdroj)) {
        $nova = get_recipe_uploads_url() . 'recipe_' . bin2hex(random_bytes(12)) . '.jpg';
        if (@copy(dirname(__DIR__) . '/' . $zdroj, dirname(__DIR__) . '/' . $nova)) {
            $fotka = $nova;
        }
    }
    $suroviny = zdielanie_suroviny($pdo, $receptId);
    $vysledok = add_recipe(
        $pdo, $userId, (string) $recept['name'], $recept['ingredients'], $recept['url'],
        $recept['prep_time'] !== null ? (int) $recept['prep_time'] : null, $recept['category'], null, $fotka,
        $suroviny ?: null, $recept['servings'] !== null ? (int) $recept['servings'] : null
    );
    if (!$vysledok['success']) {
        delete_recipe_image($fotka); // napr. limit receptov — skopírovaná fotka by ostala na disku
    }
    return $vysledok;
}

/** „Len pre našu rodinu" — len pri recepte vlastnej rodiny. */
function zdielanie_skry(PDO $pdo, int $receptId, bool $skryt): void
{
    if (zdielanie_zapnute($pdo) && $receptId > 0) {
        $pdo->prepare('UPDATE recipes SET len_rodina = ? WHERE id = ?' . rodina_sql())
            ->execute([$skryt ? 1 : 0, $receptId]);
    }
}

/* ── Kód, žiadosti, povolenia (správca rodiny, rodina.php) ───────────── */

function zdielanie_kod(PDO $pdo, int $rodinaId): ?string
{
    $stmt = $pdo->prepare('SELECT kod_zdielania FROM rodiny WHERE id = ?');
    $stmt->execute([$rodinaId]);
    $kod = $stmt->fetchColumn();
    return is_string($kod) && $kod !== '' ? $kod : null;
}

/** Nový kód na zdieľanie. Už povolené prístupy ostávajú. */
function zdielanie_novy_kod(PDO $pdo, int $rodinaId): void
{
    $pdo->prepare('UPDATE rodiny SET kod_zdielania = ? WHERE id = ?')->execute([rodina_kod_novy(), $rodinaId]);
}

/** Rodina B (naša) žiada o recepty rodiny, ktorej patrí kód. */
function zdielanie_poziadaj(PDO $pdo, int $nasaRodina, int $userId, string $kod): array
{
    $identifikator = '#zdielanie|' . $nasaRodina; // # — žiadne prihlasovacie meno ho nemá
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE identifier = ? AND attempted_at > (NOW() - INTERVAL 1 HOUR)');
    $stmt->execute([$identifikator]);
    if ((int) $stmt->fetchColumn() >= ZDIELANIE_POKUSY_ZA_HODINU) {
        return ['success' => false, 'error' => 'Priveľa pokusov. Skús to o hodinu.'];
    }
    $pdo->prepare('INSERT INTO login_attempts (identifier) VALUES (?)')->execute([$identifikator]);

    $kod = rodina_kod_cisti($kod);
    $rodina = null;
    if ($kod !== '') {
        $stmt = $pdo->prepare('SELECT id, nazov FROM rodiny WHERE kod_zdielania = ? AND aktivna = 1');
        $stmt->execute([$kod]);
        $rodina = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    if (!$rodina) {
        return ['success' => false, 'error' => 'Kód na zdieľanie nepoznám. Skontroluj ho.'];
    }
    if ((int) $rodina['id'] === $nasaRodina) {
        return ['success' => false, 'error' => 'To je kód vašej rodiny.'];
    }
    try {
        $pdo->prepare('INSERT INTO rodiny_zdielanie (od_rodiny, pre_rodinu, ziadal) VALUES (?, ?, ?)')
            ->execute([(int) $rodina['id'], $nasaRodina, $userId]);
    } catch (PDOException $e) {
        if ($e->getCode() !== '23000') {
            throw $e;
        }
        return ['success' => false, 'error' => 'O tieto recepty ste už požiadali.'];
    }
    zdielanie_mail_o_ziadosti($pdo, (int) $rodina['id'], (string) (rodina_info($pdo, $nasaRodina)['nazov'] ?? ''));
    return ['success' => true, 'error' => null, 'nazov' => (string) $rodina['nazov']];
}

/** Mail správcom rodiny, ktorú niekto žiada o recepty — až po odpovedi. */
function zdielanie_mail_o_ziadosti(PDO $pdo, int $rodinaId, string $ziadatel): void
{
    if (!mail_zapnuty()) {
        return;
    }
    $stmt = $pdo->prepare("SELECT * FROM users WHERE family_id = ? AND rola_rodiny = 'family_admin' AND email IS NOT NULL");
    $stmt->execute([$rodinaId]);
    $spravcovia = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $odkaz = mail_adresa_appky() . 'rodina.php';
    po_odpovedi(static function () use ($spravcovia, $ziadatel, $odkaz): void {
        foreach ($spravcovia as $s) {
            $jazyk = isset(JAZYKY[(string) ($s['jazyk'] ?? '')]) ? (string) $s['jazyk'] : 'sk';
            mail_ziadost_o_recepty((string) $s['email'], (string) $s['username'], $ziadatel, $odkaz, $jazyk);
        }
    });
}

/** Správca rodiny A povolí alebo odmietne žiadosť. */
function zdielanie_odpovedz(PDO $pdo, int $nasaRodina, int $preRodinu, bool $povolit): void
{
    $sql = $povolit
        ? "UPDATE rodiny_zdielanie SET stav = 'povolene' WHERE od_rodiny = ? AND pre_rodinu = ?"
        : "DELETE FROM rodiny_zdielanie WHERE od_rodiny = ? AND pre_rodinu = ? AND stav = 'ziadost'";
    $pdo->prepare($sql)->execute([$nasaRodina, $preRodinu]);
}

/** Zrušenie prístupu — z ktorejkoľvek strany. */
function zdielanie_zrus(PDO $pdo, int $odRodiny, int $preRodinu): void
{
    $pdo->prepare('DELETE FROM rodiny_zdielanie WHERE od_rodiny = ? AND pre_rodinu = ?')->execute([$odRodiny, $preRodinu]);
}

/** Kto žiada a kto vidí naše recepty / koho recepty vidíme my. */
function zdielanie_prehlad(PDO $pdo, int $rodinaId): array
{
    $stmt = $pdo->prepare('SELECT z.od_rodiny, z.pre_rodinu, z.stav, o.nazov AS od_nazov, p.nazov AS pre_nazov
        FROM rodiny_zdielanie z JOIN rodiny o ON o.id = z.od_rodiny JOIN rodiny p ON p.id = z.pre_rodinu
        WHERE z.od_rodiny = ? OR z.pre_rodinu = ? ORDER BY z.created_at');
    $stmt->execute([$rodinaId, $rodinaId]);
    $prehlad = ['ziadosti' => [], 'vidia_nas' => [], 'vidime' => [], 'cakame' => []];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $z) {
        if ((int) $z['od_rodiny'] === $rodinaId) {
            $prehlad[$z['stav'] === 'povolene' ? 'vidia_nas' : 'ziadosti'][(int) $z['pre_rodinu']] = $z['pre_nazov'];
        } else {
            $prehlad[$z['stav'] === 'povolene' ? 'vidime' : 'cakame'][(int) $z['od_rodiny']] = $z['od_nazov'];
        }
    }
    return $prehlad;
}
