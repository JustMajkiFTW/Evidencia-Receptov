<?php
/**
 * mcp.php (includes) — pripojenie k AI asistentovi cez MCP (verzia 2.6).
 *
 * MCP (Model Context Protocol) je spoločný jazyk, cez ktorý AI asistent volá
 * funkcie inej aplikácie. Claude (a neskôr aj iní) sa pripojí na adresu
 * https://…/mcp.php?kluc=TAJNY_KLUC a potom na pokyn používateľa — aj hlasom —
 * hľadá recepty, pridáva ich, zapisuje varenie a pridáva suroviny do nákupu.
 *
 * - Každý používateľ si v appke (Viac / Nastavenia → Pripojiť k Claude) vytvorí
 *   vlastnú adresu. Všetko, čo asistent urobí, sa zapíše pod jeho menom.
 * - V databáze (tabuľka ai_pripojenia, migracia-2.6.sql) je len odtlačok
 *   kľúča (SHA-256), samotnú adresu appka ukáže iba raz.
 * - Nástroje používajú tie isté funkcie ako formulár appky (add_recipe,
 *   mark_recipe_made, shopping_add_recipe…), nič sa neobchádza.
 *
 * Tento súbor má len logiku (testovateľnú), HTTP rieši mcp.php v koreni appky.
 */

require_once __DIR__ . '/kucharky.php'; // kuchárky v PDF (2.8): nástroj hladaj_v_kucharkach
require_once __DIR__ . '/vyziva.php';   // výživové hodnoty (3.0): v zobraz_recept, odhad po uložení receptu
require_once __DIR__ . '/letaky.php';   // letáky (3.6): nástroj akcie_v_letakoch

/** Verzie protokolu MCP, ktoré server pozná (prvá = najnovšia). */
const MCP_VERZIE_PROTOKOLU = ['2025-11-25', '2025-06-18', '2025-03-26', '2024-11-05'];
/** Koľko adries (pripojení) môže mať jeden používateľ naraz. */
const MCP_MAX_PRIPOJENI = 5;
const MCP_MAX_VYSLEDKOV = 50;

/* ======================================================================
   Pripojenia (tabuľka ai_pripojenia)
   ====================================================================== */

/** Existuje tabuľka ai_pripojenia? Bez migrácie 2.6 appka beží ďalej, len bez AI asistenta. */
function ai_pripojenia_available(PDO $pdo): bool
{
    static $available = null;
    if ($available === null) {
        try {
            $pdo->query('SELECT 1 FROM ai_pripojenia LIMIT 1');
            $available = true;
        } catch (Throwable $e) {
            debug_log('AI ASISTENT: chýba tabuľka ai_pripojenia, spusti sql/migracia-2.6.sql (' . $e->getMessage() . ')');
            $available = false;
        }
    }
    return $available;
}

/** Pripojenia používateľa (bez kľúčov — tie sa neukladajú). */
function ai_pripojenia_zoznam(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT id, nazov, created_at, last_used_at FROM ai_pripojenia WHERE user_id = ? ORDER BY id');
    $stmt->execute([$userId]);
    return array_map(static fn(array $r): array => [
        'id'        => (int) $r['id'],
        'nazov'     => $r['nazov'],
        'vytvorene' => $r['created_at'],
        'pouzite'   => $r['last_used_at'],
    ], $stmt->fetchAll(PDO::FETCH_ASSOC));
}

/**
 * Nové pripojenie: vygeneruje tajný kľúč, uloží jeho odtlačok a vráti celú
 * adresu. Adresa sa ukáže len teraz — neskôr sa už zistiť nedá.
 */
function ai_pripojenie_vytvor(PDO $pdo, int $userId, string $nazov): array
{
    $nazov = trim(preg_replace('/\s+/u', ' ', $nazov) ?? '');
    $nazov = $nazov === '' ? 'Claude' : mb_substr($nazov, 0, 50, 'UTF-8');

    $pocet = $pdo->prepare('SELECT COUNT(*) FROM ai_pripojenia WHERE user_id = ?');
    $pocet->execute([$userId]);
    if ((int) $pocet->fetchColumn() >= MCP_MAX_PRIPOJENI) {
        return ['success' => false, 'error' => 'Môžeš mať najviac ' . MCP_MAX_PRIPOJENI . ' pripojení. Nepoužívané najprv zruš.'];
    }

    $kluc = bin2hex(random_bytes(24));
    $pdo->prepare('INSERT INTO ai_pripojenia (user_id, nazov, kluc_hash) VALUES (?, ?, ?)')
        ->execute([$userId, $nazov, hash('sha256', $kluc)]);

    return ['success' => true, 'adresa' => mcp_adresa($kluc), 'pripojenia' => ai_pripojenia_zoznam($pdo, $userId)];
}

/** Zruší pripojenie — asistent s touto adresou sa už nedostane k appke. Len vlastné. */
function ai_pripojenie_zrus(PDO $pdo, int $userId, int $id): array
{
    $pdo->prepare('DELETE FROM ai_pripojenia WHERE id = ? AND user_id = ?')->execute([$id, $userId]);
    return ['success' => true, 'pripojenia' => ai_pripojenia_zoznam($pdo, $userId)];
}

/** Celá adresa pre asistenta: https://doména/priečinok-appky/mcp.php?kluc=… */
function mcp_adresa(string $kluc): string
{
    $priecinok = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return 'https://' . APP_HOST . $priecinok . '/mcp.php?kluc=' . $kluc;
}

/**
 * Overí kľúč z adresy. Vráti pripojenie s používateľom, alebo null.
 * Neaktívny (zablokovaný) používateľ sa nepripojí.
 */
function ai_pripojenie_over(PDO $pdo, string $kluc): ?array
{
    if (!preg_match('/^[a-f0-9]{48}$/', $kluc)) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT p.id, p.nazov, p.user_id, u.username, u.full_name, u.role, u.active
         FROM ai_pripojenia p JOIN users u ON u.id = p.user_id
         WHERE p.kluc_hash = ?'
    );
    $stmt->execute([hash('sha256', $kluc)]);
    $riadok = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$riadok || !(int) $riadok['active']) {
        return null;
    }
    // „Naposledy použité" stačí s presnosťou na minútu — nezapisujeme pri každom volaní.
    $pdo->prepare(
        'UPDATE ai_pripojenia SET last_used_at = NOW()
         WHERE id = ? AND (last_used_at IS NULL OR last_used_at < NOW() - INTERVAL 1 MINUTE)'
    )->execute([(int) $riadok['id']]);

    return [
        'id'      => (int) $riadok['id'],
        'nazov'   => $riadok['nazov'],
        'user_id' => (int) $riadok['user_id'],
        'meno'    => trim((string) $riadok['full_name']) !== '' ? $riadok['full_name'] : $riadok['username'],
        'role'    => $riadok['role'],
    ];
}

/* ======================================================================
   JSON-RPC: spracovanie jednej správy od asistenta
   ====================================================================== */

/**
 * Spracuje jednu správu JSON-RPC. Vráti odpoveď, alebo null pri oznámení
 * (správa bez id, napr. notifications/initialized), na ktoré sa neodpovedá.
 */
function mcp_spracuj_spravu(PDO $pdo, array $pripojenie, $sprava): ?array
{
    if (!is_array($sprava) || ($sprava['jsonrpc'] ?? null) !== '2.0' || !is_string($sprava['method'] ?? null)) {
        return mcp_chyba($sprava['id'] ?? null, -32600, 'Neplatná požiadavka.');
    }
    $id = $sprava['id'] ?? null;
    $jeOznamenie = !array_key_exists('id', $sprava);
    $metoda = $sprava['method'];
    $parametre = is_array($sprava['params'] ?? null) ? $sprava['params'] : [];

    if ($jeOznamenie) {
        return null; // notifications/initialized, notifications/cancelled…
    }

    switch ($metoda) {
        case 'initialize':
            $ziadana = (string) ($parametre['protocolVersion'] ?? '');
            return mcp_vysledok($id, [
                'protocolVersion' => in_array($ziadana, MCP_VERZIE_PROTOKOLU, true) ? $ziadana : MCP_VERZIE_PROTOKOLU[0],
                'capabilities'    => ['tools' => ['listChanged' => false]],
                'serverInfo'      => ['name' => 'evidencia-receptov', 'title' => 'Evidencia receptov', 'version' => '2.6'],
                'instructions'    => mcp_pokyny($pripojenie),
            ]);
        case 'ping':
            return mcp_vysledok($id, new stdClass());
        case 'tools/list':
            return mcp_vysledok($id, ['tools' => mcp_nastroje($pdo)]);
        case 'tools/call':
            $nazov = (string) ($parametre['name'] ?? '');
            $argumenty = is_array($parametre['arguments'] ?? null) ? $parametre['arguments'] : [];
            if (!in_array($nazov, array_column(mcp_nastroje($pdo), 'name'), true)) {
                return mcp_chyba($id, -32602, 'Neznámy nástroj: ' . $nazov);
            }
            return mcp_vysledok($id, mcp_vykonaj($pdo, $pripojenie, $nazov, $argumenty));
        case 'resources/list':
            return mcp_vysledok($id, ['resources' => []]);
        case 'prompts/list':
            return mcp_vysledok($id, ['prompts' => []]);
        default:
            return mcp_chyba($id, -32601, 'Metóda nie je podporovaná: ' . $metoda);
    }
}

function mcp_vysledok($id, $vysledok): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $vysledok];
}

function mcp_chyba($id, int $kod, string $sprava): array
{
    return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $kod, 'message' => $sprava]];
}

/** Pokyny pre asistenta — dostane ich pri pripojení. */
function mcp_pokyny(array $pripojenie): string
{
    return 'Evidencia receptov je rodinná appka na recepty (Slovensko). Pripojený používateľ: ' . $pripojenie['meno'] . '. '
        . 'Všetko, čo cez nástroje urobíš, sa v appke zapíše pod jeho menom, ostatní členovia rodiny to uvidia. '
        . 'Rozprávaj po slovensky a stručne, appku používajú aj starší ľudia. '
        . 'Pred pridaním receptu skontroluj cez najdi_recepty, či už v appke nie je. '
        . 'Recept ukladaj až vtedy, keď o to používateľ požiada alebo to potvrdí. '
        . 'Suroviny rozpíš po jednej: slovenský názov v 1. páde, podstatné meno na začiatku ako v zozname appky '
        . '(„Múka hladká", „Vývar kurací", „Cibuľa", „Vajcia"), '
        . 'množstvo ako číslo a jednotku len z povoleného zoznamu. Postup napíš v krátkych očíslovaných krokoch. '
        . 'Po uložení povedz, čo sa uložilo a ktoré suroviny boli v appke nové. '
        . 'Recept po česky alebo v inom jazyku (z kuchárky, z webu) vždy prelož do slovenčiny — názov, suroviny aj postup. '
        . 'Keď chce len suroviny do nákupu, pridaj ich cez pridaj_do_nakupu a recept kvôli tomu neukladaj. '
        . 'Recept, ktorý už v appke je, uprav cez uprav_recept (nie pridaj_recept): najprv ukáž prehľad zmien, ulož až po súhlase.';
}

/* ======================================================================
   Nástroje — popis pre asistenta
   ====================================================================== */

function mcp_nastroje(PDO $pdo): array
{
    $kategorie = array_values(array_filter(get_recipe_categories($pdo), static fn($k) => !$k['mimo_zoznamu']));
    $kategorieText = implode(', ', array_map(static fn($k) => $k['nazov'], $kategorie));
    $datum = ['type' => 'string', 'pattern' => '^\d{4}-\d{2}-\d{2}$', 'description' => 'Dátum v tvare RRRR-MM-DD, nie v budúcnosti.'];
    $idReceptu = ['type' => 'integer', 'minimum' => 1, 'description' => 'Číslo receptu (id) z najdi_recepty.'];

    $nastroje = [
        [
            'name'        => 'najdi_recepty',
            'title'       => 'Nájdi recepty',
            'description' => 'Vyhľadá recepty v rodinnej appke podľa názvu, surovín alebo kategórie (diakritika ani veľké písmená nevadia). '
                . 'Bez dotazu vráti všetky recepty. Ku každému vráti číslo (id), kategóriu, kedy sa naposledy varil a hodnotenie. '
                . 'Použi aj na otázky typu „kedy sme naposledy robili…", „čo sme dlho nevarili" alebo „čo uvariť z kuracieho mäsa". '
                . 'Všetky varenia receptu, kto ho varil a ako ho kto ohodnotil vráti historia_receptu.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'dotaz'     => ['type' => 'string', 'description' => 'Hľadané slová, napr. „sviečková" alebo „kuracie ryža". Každé slovo musí sedieť, '
                        . 'pád nevadí (napíš ich tak, ako ich človek povedal — „kuraciu cigánsku" nájde „Kuracia cigánska"). Keď presný recept nie je, appka vráti podobné.'],
                    'kategoria' => ['type' => 'string', 'description' => 'Len recepty z tejto kategórie. Kategórie: ' . $kategorieText . '.'],
                    'zoradenie' => ['type' => 'string', 'enum' => ['naposledy_varene', 'najdlhsie_nevarene', 'hodnotenie', 'nazov'],
                        'description' => 'Poradie výsledkov (predvolene naposledy_varene).'],
                    'limit'     => ['type' => 'integer', 'minimum' => 1, 'maximum' => MCP_MAX_VYSLEDKOV, 'description' => 'Najviac koľko receptov vrátiť (predvolene 15).'],
                ],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Nájdi recepty', 'readOnlyHint' => true, 'openWorldHint' => false],
        ],
        [
            'name'        => 'zobraz_recept',
            'title'       => 'Zobraz recept',
            'description' => 'Celý recept z appky: suroviny s množstvami, postup, porcie, čas prípravy, kategória, kedy sa naposledy varil, odkaz do appky '
                . 'a výživové hodnoty na porciu (kcal, bielkoviny, sacharidy, tuky… — všeobecný odhad zo surovín, tak to aj povedz). '
                . 'Použi aj na otázky typu „koľko kalórií má…", „koľko bielkovín má…".',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => ['id' => $idReceptu],
                'required'   => ['id'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Zobraz recept', 'readOnlyHint' => true, 'openWorldHint' => false],
        ],
        [
            'name'        => 'pridaj_recept',
            'title'       => 'Pridaj recept',
            'description' => 'Uloží nový recept do rodinnej appky pod menom pripojeného používateľa a pošle ostatným upozornenie. '
                . 'Predtým over cez najdi_recepty, že taký recept ešte nie je. Suroviny daj po jednej: názov v 1. páde po slovensky '
                . 's podstatným menom na začiatku („Múka hladká", „Vývar kurací"), '
                . 'množstvo ako číslo a jednotku len z povoleného zoznamu (inak ju vynechaj a daj ju do poznámky). '
                . 'Suroviny, ktoré appka pozná (aj s preklepom), sa napárujú samé, nové sa pridajú do zoznamu surovín.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'nazov'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => 150, 'description' => 'Názov receptu, napr. „Bábovka s kakaom".'],
                    'suroviny' => [
                        'type'  => 'array',
                        'maxItems' => 60,
                        'description' => 'Suroviny receptu.',
                        'items' => [
                            'type'       => 'object',
                            'properties' => [
                                'nazov'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'description' => 'Názov suroviny, napr. „Múka hladká".'],
                                'mnozstvo' => ['type' => 'number', 'exclusiveMinimum' => 0, 'description' => 'Množstvo ako číslo, napr. 250 alebo 0.5.'],
                                'jednotka' => ['type' => 'string', 'enum' => SUROVINA_JEDNOTKY, 'description' => 'Jednotka (PL = polievková lyžica, ČL = čajová lyžička).'],
                                'poznamka' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Napr. „najemno nakrájaná", „podľa chuti".'],
                            ],
                            'required'   => ['nazov'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'postup'          => ['type' => 'string', 'maxLength' => 5000, 'description' => 'Postup v krátkych očíslovaných krokoch, prípadne poznámky.'],
                    'kategoria'       => ['type' => 'string', 'description' => 'Jedna z kategórií: ' . $kategorieText . '.'],
                    'porcie'          => ['type' => 'integer', 'minimum' => 1, 'maximum' => 99, 'description' => 'Pre koľko porcií sú množstvá.'],
                    'cas_pripravy'    => ['type' => 'integer', 'minimum' => 1, 'maximum' => 999, 'description' => 'Čas prípravy v minútach.'],
                    'odkaz'           => ['type' => 'string', 'description' => 'Odkaz na pôvodný recept na webe (https://…), ak nejaký je.'],
                    'naposledy_varene' => $datum + ['description' => 'Kedy sa naposledy varil (RRRR-MM-DD), len ak to používateľ povedal.'],
                ],
                'required'   => ['nazov'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Pridaj recept', 'readOnlyHint' => false, 'destructiveHint' => false,
                'idempotentHint' => false, 'openWorldHint' => false],
        ],
        [
            'name'        => 'uprav_recept',
            'title'       => 'Uprav recept',
            'description' => 'Upraví recept, ktorý už v appke je (3.4): názov, porcie, čas, kategóriu, postup a suroviny (pridať, zmeniť množstvo či názov, odobrať). '
                . 'Pošli len to, čo sa mení. Najprv zisti id cez najdi_recepty a aktuálne suroviny a postup cez zobraz_recept. '
                . 'Bez potvrdene vráti len prehľad zmien (pred → po) a NIČ neuloží — ukáž ho používateľovi a opýtaj sa, či uložiť. '
                . 'Po jasnom súhlase zavolaj znova s tými istými zmenami a potvrdene: true. '
                . 'Príklady: „v guláši daj tri cibule" → suroviny_zmenit [{nazov: „Cibuľa", mnozstvo: 3}]; „pridaj do bábovky kypriaci prášok" → suroviny_pridat; '
                . '„zmeň to na 6 porcií a prepočítaj" → porcie 6, prepocitat_mnozstva true; „pridaj na koniec krok…" → postup_doplnit.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'id'         => $idReceptu,
                    'potvrdene'  => ['type' => 'boolean', 'description' => 'true = používateľ zmeny odsúhlasil, ulož ich. Inak sa len ukáže prehľad.'],
                    'nazov'      => ['type' => 'string', 'minLength' => 1, 'maxLength' => 150, 'description' => 'Nový názov receptu.'],
                    'porcie'     => ['type' => 'integer', 'minimum' => 1, 'maximum' => 99, 'description' => 'Nový počet porcií.'],
                    'prepocitat_mnozstva' => ['type' => 'boolean', 'description' => 'S porcie: prepočítať množstvá všetkých surovín na nový počet porcií.'],
                    'cas_pripravy' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 999, 'description' => 'Nový čas prípravy v minútach.'],
                    'kategoria'  => ['type' => 'string', 'description' => 'Nová kategória: ' . $kategorieText . '.'],
                    'odkaz'      => ['type' => 'string', 'description' => 'Nový odkaz na pôvodný recept na webe (https://…).'],
                    'postup'     => ['type' => 'string', 'maxLength' => 5000, 'description' => 'CELÝ nový postup (nahradí doterajší). Pri malej zmene vezmi doterajší zo zobraz_recept a uprav ho.'],
                    'postup_doplnit' => ['type' => 'string', 'maxLength' => 2000, 'description' => 'Text, ktorý sa pridá na koniec doterajšieho postupu (napr. ďalší očíslovaný krok).'],
                    'suroviny_pridat' => [
                        'type' => 'array', 'maxItems' => 30, 'description' => 'Nové suroviny (ako v pridaj_recept).',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'nazov'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'description' => 'Názov suroviny v 1. páde, napr. „Prášok do pečiva".'],
                                'mnozstvo' => ['type' => 'number', 'exclusiveMinimum' => 0],
                                'jednotka' => ['type' => 'string', 'enum' => SUROVINA_JEDNOTKY],
                                'poznamka' => ['type' => 'string', 'maxLength' => 100],
                            ],
                            'required' => ['nazov'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'suroviny_zmenit' => [
                        'type' => 'array', 'maxItems' => 30, 'description' => 'Zmeny surovín, ktoré v recepte už sú. Uveď len to, čo sa mení.',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'nazov'      => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'description' => 'Surovina tak, ako je v recepte (napr. „Cibuľa").'],
                                'novy_nazov' => ['type' => 'string', 'maxLength' => 100, 'description' => 'Iná surovina namiesto nej (napr. „Smotana na varenie" → „Mlieko").'],
                                'mnozstvo'   => ['type' => 'number', 'exclusiveMinimum' => 0, 'description' => 'Nové množstvo.'],
                                'jednotka'   => ['type' => 'string', 'enum' => SUROVINA_JEDNOTKY, 'description' => 'Nová jednotka.'],
                                'poznamka'   => ['type' => 'string', 'maxLength' => 100, 'description' => 'Nová poznámka (prázdna ju zmaže).'],
                            ],
                            'required' => ['nazov'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'suroviny_odobrat' => [
                        'type' => 'array', 'maxItems' => 30, 'description' => 'Názvy surovín, ktoré z receptu vypadnú.',
                        'items' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100],
                    ],
                ],
                'required'   => ['id'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Uprav recept', 'readOnlyHint' => false, 'destructiveHint' => true,
                'idempotentHint' => false, 'openWorldHint' => false],
        ],
        [
            'name'        => 'historia_receptu',
            'title'       => 'História receptu',
            'description' => 'Kedy všetky sa recept varil (od najnovšieho) a kto ho varil, koľkokrát spolu, ako ho kto ohodnotil (hviezdičky 1–5), '
                . 'kto a kedy ho pridal a jeho hlavné suroviny. Použi na „kedy sme robili…", „ako často robíme…", „kto varil…", „ako nám chutilo…".',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => ['id' => $idReceptu],
                'required'   => ['id'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'História receptu', 'readOnlyHint' => true, 'openWorldHint' => false],
        ],
        [
            'name'        => 'co_sme_varili',
            'title'       => 'Čo sme varili',
            'description' => 'Čo sa v rodine varilo v zadanom období (deň po dni, kto varil). Použi na „čo sme varili minulý týždeň", '
                . '„čo sme mali v nedeľu", „čo sme robili v októbri". Dátumy vypočítaj z dnešného dňa. Bez dátumov = posledných 7 dní.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'od' => $datum + ['description' => 'Prvý deň obdobia (RRRR-MM-DD).'],
                    'do' => $datum + ['description' => 'Posledný deň obdobia (RRRR-MM-DD), predvolene dnes.'],
                ],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Čo sme varili', 'readOnlyHint' => true, 'openWorldHint' => false],
        ],
        [
            'name'        => 'ohodnot_recept',
            'title'       => 'Ohodnoť recept',
            'description' => 'Uloží hodnotenie receptu hviezdičkami (1–5) pod menom používateľa; jeho predošlé hodnotenie toho receptu sa nahradí. '
                . 'Použi, len keď používateľ jasne povie hodnotenie („daj tomu päť hviezdičiek", „chutilo nám na štyri").',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'id'          => $idReceptu,
                    'hodnotenie'  => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5, 'description' => 'Počet hviezdičiek 1 až 5.'],
                ],
                'required'   => ['id', 'hodnotenie'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Ohodnoť recept', 'readOnlyHint' => false, 'destructiveHint' => false,
                'idempotentHint' => true, 'openWorldHint' => false],
        ],
        [
            'name'        => 'zapis_varenie',
            'title'       => 'Zapíš varenie',
            'description' => 'Zapíše, že sa recept uvaril (ako tlačidlo Uvarené v appke). Bez dátumu = dnes.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => ['id' => $idReceptu, 'datum' => $datum + ['description' => 'Kedy sa varilo (RRRR-MM-DD), predvolene dnes.']],
                'required'   => ['id'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Zapíš varenie', 'readOnlyHint' => false, 'destructiveHint' => false,
                'idempotentHint' => false, 'openWorldHint' => false],
        ],
    ];

    if (kucharky_pocet_stran($pdo) > 0) {
        $knihy = implode(', ', array_column($pdo->query("SELECT nazov FROM kucharky WHERE stav = 'ok' ORDER BY nazov")->fetchAll(PDO::FETCH_ASSOC), 'nazov'));
        $nastroje[] = [
            'name'        => 'hladaj_v_kucharkach',
            'title'       => 'Hľadaj v kuchárkach',
            'description' => 'Hľadá v rodinných kuchárkach (PDF knihy: ' . $knihy . ') a vráti strany s najlepšou zhodou: názov knihy, číslo strany a text. '
                . 'Použi, keď sa používateľ pýta, čo uvariť, hľadá inšpiráciu alebo recept, ktorý v appke nie je. Hľadaj podľa jedla alebo surovín '
                . '(napr. „kuracie mäso ryža", „bábovka", „cuketa"). Odporuč konkrétny recept a povedz knihu a stranu. Keď ho chce uložiť do appky, '
                . 'použi pridaj_recept a do postupu na koniec pridaj „Zdroj: kniha, strana". Keď chce len nakúpiť suroviny, použi pridaj_do_nakupu so surovinami '
                . '(recept neukladaj). Niektoré kuchárky sú po česky — používateľovi všetko povedz a zapíš po slovensky (názov, suroviny aj postup prelož). '
                . 'Hľadaj slovensky aj česky (napr. „zemiaky brambory"). Keď poznáš knihu a stranu (napr. z tipu na dnešný obed), '
                . 'pošli aj kniha a strana — vráti presne tú stranu.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'dotaz' => ['type' => 'string', 'minLength' => 2, 'description' => 'Jedlo alebo suroviny, napr. „sviečková", „kuracie stehná zemiaky".'],
                    'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 8, 'description' => 'Koľko strán vrátiť (predvolene 4).'],
                    'kniha' => ['type' => 'string', 'description' => 'Názov kuchárky, keď ho poznáš (spolu so stranou).'],
                    'strana' => ['type' => 'integer', 'minimum' => 1, 'description' => 'Číslo strany v tej kuchárke.'],
                ],
                'required'   => ['dotaz'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Hľadaj v kuchárkach', 'readOnlyHint' => true, 'openWorldHint' => false],
        ];
    }

    if (weby_zapnute()) { // 3.9: recepty z kuchárskych webov
        $weby = implode(', ', array_column(weby_zoznam(), 'nazov'));
        $nastroje[] = [
            'name'        => 'hladaj_na_webe',
            'title'       => 'Hľadaj recepty na webe',
            'description' => 'Hľadá recepty na kuchárskych weboch v tomto poradí: ' . $weby . ' (najprv prvý, ďalší až keď tam nie je dosť receptov) '
                . 'a vráti nájdené recepty (názov, web, odkaz). Použi, keď chce recept z internetu („nájdi na internete recept na…"), alebo keď recept '
                . 'nie je v appke ani v rodinných kuchárkach. Keď spomenie konkrétny web („na Dobrej chuti", „na Varechu"), pošli ho v parametri web. '
                . 'Keď povie presný názov receptu, pošli ho do dotaz celý. Celý recept (suroviny a postup) potom prečítaj cez recept_z_webu. '
                . 'Pri recepte z webu vždy povedz, z ktorého webu je.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'dotaz' => ['type' => 'string', 'minLength' => 2, 'maxLength' => 200, 'description' => 'Názov receptu alebo čo hľadať, napr. „Kurací perkelt s haluškami", „rýchla večera s cuketou".'],
                    'web'   => ['type' => 'string', 'maxLength' => 100, 'description' => 'Len tento web, keď ho používateľ spomenul (názov alebo adresa): ' . $weby . '.'],
                    'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 5, 'description' => 'Koľko receptov vrátiť (predvolene 3).'],
                ],
                'required'   => ['dotaz'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Hľadaj recepty na webe', 'readOnlyHint' => true, 'openWorldHint' => true],
        ];
        $nastroje[] = [
            'name'        => 'recept_z_webu',
            'title'       => 'Recept z webu',
            'description' => 'Prečíta recept z kuchárskeho webu (' . $weby . ') podľa odkazu z hladaj_na_webe, akcie_v_letakoch alebo tipu: '
                . 'názov, autor, suroviny, postup, porcie a čas. Odpovedz po slovensky a vždy povedz zdroj (web, prípadne autora). '
                . 'Keď ho chce uložiť do appky, použi pridaj_recept: suroviny prepíš na názvy v 1. páde ako v zozname appky („500 g kuracích pŕs" → Kuracie prsia 500 g), '
                . 'do odkaz daj adresu receptu a na koniec postupu riadok „Zdroj: web, autor: …". Keď chce len nakúpiť, použi pridaj_do_nakupu (recept neukladaj).',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'url' => ['type' => 'string', 'minLength' => 10, 'maxLength' => 500, 'description' => 'Adresa receptu (https://…) na jednom z webov.'],
                ],
                'required'   => ['url'],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Recept z webu', 'readOnlyHint' => true, 'openWorldHint' => true],
        ];
    }

    if (letaky_available($pdo) && letaky_akcie_zapnute()) { // 3.6: len so zapnutým čítaním akcií (LETAKY_AKCIE=1)
        $nastroje[] = [
            'name'        => 'akcie_v_letakoch',
            'title'       => 'Akcie v letákoch',
            'description' => 'Čo je teraz v akcii v letákoch obchodov Kaufland, Tesco, Lidl a Billa (potraviny aj alkohol, ceny, do kedy platí). '
                . 'S dotazom („maslo", „kuracie mäso", „pivo", „alkohol" = všetko pivo, víno a liehoviny) vráti len zodpovedajúce akcie, najlacnejšie prvé. '
                . 'Drogériu, sladené nápoje a nepotraviny appka z letákov nesleduje. Bez dotazu vráti recepty z appky '
                . 'a strany rodinných kuchárok, na ktoré sú v jednom obchode v akcii aspoň tri suroviny. Použi na „čo je v akcii", „kde je lacné maslo", „čo uvariť z akcií". '
                . 'Ceny ber ako z letáka (môžu platiť len s kartou obchodu — to je v podmienke).',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'dotaz'  => ['type' => 'string', 'maxLength' => 100, 'description' => 'Potravina, surovina alebo alkohol, napr. „maslo", „pivo", „alkohol".'],
                    'obchod' => ['type' => 'string', 'enum' => array_keys(LETAKY_OBCHODY), 'description' => 'Len tento obchod.'],
                ],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Akcie v letákoch', 'readOnlyHint' => true, 'openWorldHint' => false],
        ];
    }

    if (shopping_available($pdo)) {
        $nastroje[] = [
            'name'        => 'pridaj_do_nakupu',
            'title'       => 'Pridaj suroviny do nákupu',
            'description' => 'Pridá suroviny do spoločného nákupného zoznamu v appke a ostatným príde upozornenie. Rovnaké položky sa zlúčia a množstvá sčítajú. '
                . 'Recept z appky: zadaj id (pri inom počte porcií sa množstvá prepočítajú). '
                . 'Recept, ktorý v appke nie je (z kuchárky, z webu, tvoj návrh), alebo jednotlivé veci („pridaj mlieko a chlieb"): zadaj suroviny '
                . '(slovenský názov v 1. páde ako v zozname appky, aj z českej kuchárky preložené: brambory → Zemiaky, hladká mouka → Múka hladká) '
                . 'a do jedlo názov jedla po slovensky. Kvôli nákupu recept neukladaj — pridaj_recept len keď používateľ výslovne chce recept uložiť.',
            'inputSchema' => [
                'type'       => 'object',
                'properties' => [
                    'id'       => $idReceptu,
                    'porcie'   => ['type' => 'integer', 'minimum' => 1, 'maximum' => 99, 'description' => 'Na koľko porcií nakúpiť (len s id).'],
                    'suroviny' => [
                        'type'     => 'array',
                        'maxItems' => 60,
                        'description' => 'Suroviny na nákup, keď recept nie je v appke (namiesto id).',
                        'items'    => [
                            'type'       => 'object',
                            'properties' => [
                                'nazov'    => ['type' => 'string', 'minLength' => 1, 'maxLength' => 100, 'description' => 'Slovenský názov suroviny, napr. „Múka hladká".'],
                                'mnozstvo' => ['type' => 'number', 'exclusiveMinimum' => 0, 'description' => 'Množstvo ako číslo, ak je známe.'],
                                'jednotka' => ['type' => 'string', 'enum' => SUROVINA_JEDNOTKY, 'description' => 'Jednotka (PL = polievková lyžica, ČL = čajová lyžička).'],
                            ],
                            'required'   => ['nazov'],
                            'additionalProperties' => false,
                        ],
                    ],
                    'jedlo'    => ['type' => 'string', 'maxLength' => 150, 'description' => 'Na aké jedlo sa nakupuje (po slovensky), napr. „Zemiakové placky". Pri jednotlivých veciach vynechaj.'],
                ],
                'additionalProperties' => false,
            ],
            'annotations' => ['title' => 'Pridaj suroviny do nákupu', 'readOnlyHint' => false, 'destructiveHint' => false,
                'idempotentHint' => false, 'openWorldHint' => false],
        ];
        $nastroje[] = [
            'name'        => 'zobraz_nakup',
            'title'       => 'Zobraz nákupný zoznam',
            'description' => 'Spoločný nákupný zoznam z appky: čo treba kúpiť (podľa kategórií obchodu) a čo je už kúpené.',
            'inputSchema' => ['type' => 'object', 'properties' => new stdClass(), 'additionalProperties' => false],
            'annotations' => ['title' => 'Zobraz nákupný zoznam', 'readOnlyHint' => true, 'openWorldHint' => false],
        ];
    }
    return $nastroje;
}

/* ======================================================================
   Nástroje — vykonanie
   ====================================================================== */

/** Spustí nástroj a vráti výsledok v tvare MCP (content + structuredContent, pri chybe isError). */
function mcp_vykonaj(PDO $pdo, array $pripojenie, string $nazov, array $argumenty): array
{
    // Pozerateľ (3.8) cez asistenta len hľadá a pozerá — nič nezapisuje.
    if (($pripojenie['role'] ?? '') === 'viewer' && in_array($nazov, POZERATEL_BEZ_NASTROJOV, true)) {
        return ['content' => [['type' => 'text', 'text' => 'Tento účet je pozerateľ — v appke môže len pozerať, nič nezapisuje.']], 'isError' => true];
    }
    try {
        $vystup = match ($nazov) {
            'najdi_recepty'    => mcp_najdi_recepty($pdo, $argumenty),
            'zobraz_recept'    => mcp_zobraz_recept($pdo, $argumenty),
            'pridaj_recept'    => mcp_pridaj_recept($pdo, $pripojenie, $argumenty),
            'uprav_recept'     => mcp_uprav_recept($pdo, $pripojenie, $argumenty),
            'zapis_varenie'    => mcp_zapis_varenie($pdo, $pripojenie, $argumenty),
            'historia_receptu' => mcp_historia_receptu($pdo, $argumenty),
            'co_sme_varili'    => mcp_co_sme_varili($pdo, $argumenty),
            'ohodnot_recept'   => mcp_ohodnot_recept($pdo, $pripojenie, $argumenty),
            'pridaj_do_nakupu' => mcp_pridaj_do_nakupu($pdo, $pripojenie, $argumenty),
            'zobraz_nakup'     => mcp_zobraz_nakup($pdo),
            'hladaj_v_kucharkach' => mcp_hladaj_v_kucharkach($pdo, $argumenty),
            'akcie_v_letakoch' => mcp_akcie_v_letakoch($pdo, $argumenty),
            'hladaj_na_webe'   => mcp_hladaj_na_webe($argumenty),
            'recept_z_webu'    => mcp_recept_z_webu($argumenty),
        };
    } catch (Throwable $e) {
        debug_log('AI ASISTENT: nástroj ' . $nazov . ' zlyhal: ' . $e->getMessage() . ' (' . $e->getFile() . ':' . $e->getLine() . ')');
        $vystup = ['chyba' => 'Pri vykonaní nastala chyba na serveri appky. Skús to znova.'];
    }

    if (isset($vystup['chyba'])) {
        return ['content' => [['type' => 'text', 'text' => $vystup['chyba']]], 'isError' => true];
    }
    return [
        'content'           => [['type' => 'text', 'text' => $vystup['text']]],
        'structuredContent' => $vystup['data'],
        'isError'           => false,
    ];
}

/** Celé číslo z argumentu: 12 aj „12" (niektorí klienti posielajú čísla ako text), inak null. */
function mcp_cele_cislo($hodnota): ?int
{
    if (is_int($hodnota)) {
        return $hodnota;
    }
    if (is_float($hodnota) && floor($hodnota) === $hodnota && abs($hodnota) < PHP_INT_MAX) {
        return (int) $hodnota;
    }
    return (is_string($hodnota) && preg_match('/^\s*-?\d{1,9}\s*$/', $hodnota)) ? (int) trim($hodnota) : null;
}

/** Odkaz, ktorý otvorí recept priamo v appke. */
function mcp_odkaz_receptu(int $id): string
{
    $priecinok = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    return 'https://' . APP_HOST . $priecinok . '/?recept=' . $id;
}

/** Slovenské skloňovanie podľa počtu: 1 recept, 2 recepty, 5 receptov. */
function mcp_sklonuj(int $n, string $jeden, string $dva, string $pat): string
{
    return $n . ' ' . ($n === 1 ? $jeden : ($n >= 2 && $n <= 4 ? $dva : $pat));
}

/** 0.5 → „0,5", 250.0 → „250". */
function mcp_cislo(float $cislo): string
{
    return str_replace('.', ',', rtrim(rtrim(number_format($cislo, 2, '.', ''), '0'), '.'));
}

/** „250 g Hladká múka (preosiata)" */
function mcp_davka(array $surovina): string
{
    $davka = trim(($surovina['mnozstvo'] !== null ? mcp_cislo((float) $surovina['mnozstvo']) : '') . ' ' . ($surovina['jednotka'] ?? ''));
    return trim($davka . ' ' . $surovina['nazov']) . (!empty($surovina['poznamka']) ? ' (' . $surovina['poznamka'] . ')' : '');
}

/** Kategória podľa kľúča alebo názvu (bez ohľadu na diakritiku) → kľúč, inak null. */
function mcp_kategoria(PDO $pdo, $hodnota): ?string
{
    if (!is_string($hodnota) || trim($hodnota) === '') {
        return null;
    }
    foreach (get_recipe_categories($pdo) as $k) {
        if (surovina_key($k['kluc']) === surovina_key($hodnota) || surovina_key($k['nazov']) === surovina_key($hodnota)) {
            return $k['kluc'];
        }
    }
    return null;
}

/** Kľúč bez ohľadu na poradie slov: „Hladká múka" aj „Múka hladká" → „hladka muka". */
function mcp_slova_kluc(string $nazov): string
{
    $slova = explode(' ', surovina_key($nazov));
    sort($slova);
    return implode(' ', $slova);
}

/** „pred 12 dňami", „dnes", „ešte nikdy" */
function mcp_kedy_varene(?string $datum): string
{
    $dni = days_since($datum);
    if ($dni === null) {
        return 'ešte sa nevaril';
    }
    $kedy = $dni === 0 ? 'dnes' : ($dni === 1 ? 'včera' : 'pred ' . $dni . ' dňami');
    return 'naposledy varené ' . format_sk_date($datum) . ' (' . $kedy . ')';
}

function mcp_najdi_recepty(PDO $pdo, array $a): array
{
    $kategorie = get_recipe_categories($pdo);
    $suroviny = get_all_recipe_suroviny($pdo);
    $hodnotenia = get_recipe_ratings_summary($pdo);
    $dotaz = is_string($a['dotaz'] ?? null) ? trim($a['dotaz']) : '';
    $slova = hladanie_slova($dotaz);
    $kategoria = null;
    if (is_string($a['kategoria'] ?? null) && trim($a['kategoria']) !== '') {
        $kategoria = mcp_kategoria($pdo, $a['kategoria']);
        if ($kategoria === null) {
            return ['chyba' => 'Kategóriu „' . $a['kategoria'] . '" appka nepozná. Kategórie: '
                . implode(', ', array_column($kategorie, 'nazov')) . '.'];
        }
    }
    $limit = mcp_cele_cislo($a['limit'] ?? null);
    $limit = ($limit !== null && $limit >= 1) ? min($limit, MCP_MAX_VYSLEDKOV) : 15;

    // 2.9: slová v hocijakom páde („kuraciu cigánsku"). Keď nič, druhé kolo pripustí preklep,
    // ale už len v názve, surovinách a kategórii (v dlhom postupe by „podobné" sedelo na všeličo).
    $sedi = static function (array $r, bool $podobne) use ($kategoria, $kategorie, $suroviny, $slova, $dotaz): bool {
        if ($kategoria !== null && surovina_key((string) $r['category']) !== surovina_key($kategoria)) {
            return false;
        }
        if (!$slova) {
            return true;
        }
        $text = $r['name'] . ' ' . implode(' ', array_column($suroviny[(int) $r['id']] ?? [], 'nazov')) . ' '
            . recipe_category_label($kategorie, $r['category']) . ($podobne ? '' : ' ' . ($r['ingredients'] ?? ''));
        return hladanie_zhoda($dotaz, $text, $podobne);
    };
    $recepty = get_all_recipes($pdo);
    $podobne = false;
    $vybrane = array_filter($recepty, static fn($r) => $sedi($r, false));
    if (!$vybrane && $slova) {
        $podobne = true;
        $vybrane = array_filter($recepty, static fn($r) => $sedi($r, true));
    }

    $najdene = [];
    foreach ($vybrane as $r) {
        $id = (int) $r['id'];
        $najdene[] = [
            'id'               => $id,
            'nazov'            => $r['name'],
            'kategoria'        => recipe_category_label($kategorie, $r['category']),
            'naposledy_varene' => $r['last_made_date'],
            'dni_od_varenia'   => days_since($r['last_made_date']),
            'hodnotenie'       => $hodnotenia[$id]['avg'] ?? null,
            'pocet_hodnoteni'  => $hodnotenia[$id]['count'] ?? 0,
            'suroviny'         => array_slice(array_column($suroviny[$id] ?? [], 'nazov'), 0, 15),
            'odkaz'            => mcp_odkaz_receptu($id),
        ];
    }

    // get_all_recipes() vracia od naposledy vareného, ostatné poradia tu.
    $zoradenie = $a['zoradenie'] ?? 'naposledy_varene';
    if ($zoradenie === 'najdlhsie_nevarene') {
        // nikdy nevarené najprv, potom od najstaršieho varenia
        usort($najdene, static fn($x, $y) => [$x['naposledy_varene'] !== null, $x['naposledy_varene']]
            <=> [$y['naposledy_varene'] !== null, $y['naposledy_varene']]);
    } elseif ($zoradenie === 'hodnotenie') {
        usort($najdene, static fn($x, $y) => [$y['hodnotenie'] ?? 0, $y['pocet_hodnoteni']] <=> [$x['hodnotenie'] ?? 0, $x['pocet_hodnoteni']]);
    } elseif ($zoradenie === 'nazov') {
        usort($najdene, static fn($x, $y) => strcmp(surovina_key($x['nazov']), surovina_key($y['nazov'])));
    }

    $spolu = count($najdene);
    $najdene = array_slice($najdene, 0, $limit);
    if (!$najdene) {
        return ['text' => 'Nenašiel som žiadny recept' . ($slova ? ' pre „' . $a['dotaz'] . '"' : '') . '.',
            'data' => ['pocet' => 0, 'recepty' => []]];
    }

    $riadky = array_map(static fn($r) => '#' . $r['id'] . ' ' . $r['nazov']
        . ($r['kategoria'] !== '' ? ' [' . $r['kategoria'] . ']' : '')
        . ' — ' . mcp_kedy_varene($r['naposledy_varene'])
        . ($r['hodnotenie'] !== null ? ', hodnotenie ' . mcp_cislo($r['hodnotenie']) . '/5' : ''), $najdene);
    $uvod = ($podobne ? 'Presne „' . $dotaz . '" v appke nie je, ale našiel som podobn' . ($spolu === 1 ? 'ý ' : 'é ') : 'Našiel som ')
        . mcp_sklonuj($spolu, 'recept', 'recepty', 'receptov')
        . ($spolu > count($najdene) ? ', tu je prvých ' . count($najdene) : '') . ':';

    return ['text' => $uvod . "\n" . implode("\n", $riadky), 'data' => ['pocet' => $spolu, 'podobne' => $podobne, 'recepty' => $najdene]];
}

function mcp_zobraz_recept(PDO $pdo, array $a): array
{
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $r = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$r) {
        return ['chyba' => 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty.'];
    }
    $kategorie = get_recipe_categories($pdo);
    $suroviny = get_all_recipe_suroviny($pdo)[$id] ?? [];
    $hodnotenie = get_recipe_ratings_summary($pdo)[$id] ?? null;
    $autor = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(full_name), ''), username) FROM users WHERE id = ?");
    $autor->execute([(int) $r['created_by']]);

    $data = [
        'id'               => $id,
        'nazov'            => $r['name'],
        'kategoria'        => recipe_category_label($kategorie, $r['category']),
        'porcie'           => isset($r['servings']) && $r['servings'] !== null ? (int) $r['servings'] : null,
        'cas_pripravy'     => $r['prep_time'] !== null ? (int) $r['prep_time'] : null,
        'suroviny'         => $suroviny,
        'postup'           => $r['ingredients'] ?? '',
        'odkaz_na_web'     => $r['url'] ?? '',
        'naposledy_varene' => $r['last_made_date'],
        'hodnotenie'       => $hodnotenie['avg'] ?? null,
        'pridal'           => $autor->fetchColumn() ?: null,
        'odkaz'            => mcp_odkaz_receptu($id),
        'vyziva'           => vyziva_receptu($suroviny, isset($r['servings']) && $r['servings'] !== null ? (int) $r['servings'] : null, vyziva_vsetky($pdo)),
    ];

    $text = [$r['name'] . ' (#' . $id . ')'];
    $info = array_filter([
        $data['kategoria'],
        $data['porcie'] ? mcp_sklonuj($data['porcie'], 'porcia', 'porcie', 'porcií') : '',
        $data['cas_pripravy'] ? $data['cas_pripravy'] . ' min' : '',
        mcp_kedy_varene($r['last_made_date']),
    ]);
    $text[] = implode(' · ', $info);
    if ($suroviny) {
        $text[] = "\nSuroviny:\n" . implode("\n", array_map(static fn($s) => '- ' . mcp_davka($s), $suroviny));
    }
    if (trim((string) $data['postup']) !== '') {
        $text[] = "\nPostup / poznámky:\n" . trim($data['postup']);
    }
    if ($data['vyziva']) {
        $v = $data['vyziva'];
        $nezaratane = array_merge($v['bez_mnozstva'], $v['bez_hodnot']);
        $text[] = "\nVýživové hodnoty " . ($v['na'] === 'porciu' ? 'na porciu' : 'na celý recept') . ' (všeobecný odhad'
            . ($nezaratane ? ', nezarátané: ' . implode(', ', $nezaratane) : '') . '): ' . vyziva_text($v) . '.';
    }
    if ($data['odkaz_na_web'] !== '') {
        $text[] = "\nPôvodný recept: " . $data['odkaz_na_web'];
    }
    $text[] = "\nV appke: " . $data['odkaz'];

    return ['text' => implode("\n", $text), 'data' => $data];
}

/**
 * Suroviny od asistenta napárované na číselník appky (presne, poradie slov, alebo preklep ako pri AI z fotky).
 * Návrat: [riadky (id|null, nazov, mnozstvo, jednotka, poznamka), nové názvy, opravené „x → y"].
 * Spoločné pre pridaj_recept a pridaj_do_nakupu (2.9.3).
 */
function mcp_naparuj_suroviny(PDO $pdo, array $suroviny): array
{
    $text = static fn($hodnota, int $max): string => is_scalar($hodnota)
        ? mb_substr(trim(preg_replace('/[ \t]+/u', ' ', (string) $hodnota) ?? ''), 0, $max, 'UTF-8') : '';
    $katalog = [];
    $podlaSlov = []; // „hladka muka" nájde „Múka hladká" — v appke je podstatné meno na začiatku
    foreach (get_all_suroviny($pdo) as $s) {
        $katalog[surovina_key($s['nazov'])] = ['id' => (int) $s['id'], 'nazov' => $s['nazov']];
        $podlaSlov[mcp_slova_kluc($s['nazov'])] ??= ['id' => (int) $s['id'], 'nazov' => $s['nazov']];
    }
    $jednotky = [];
    foreach (SUROVINA_JEDNOTKY as $j) {
        $jednotky[mb_strtolower($j, 'UTF-8')] = $j;
    }
    $riadky = [];
    $nove = [];
    $opravene = [];
    $videne = [];
    foreach (array_slice($suroviny, 0, 60) as $polozka) {
        if (!is_array($polozka)) {
            continue;
        }
        $nazovSuroviny = surovina_display_name($text($polozka['nazov'] ?? '', 100));
        $kluc = surovina_key($nazovSuroviny);
        if ($kluc === '') {
            continue;
        }
        $zhoda = $katalog[$kluc] ?? null;
        $podobna = null;
        if (!$zhoda && $katalog) {
            $zhoda = $podlaSlov[mcp_slova_kluc($nazovSuroviny)] ?? null;
            $navrh = $zhoda ? null : ai_podobna_surovina($kluc, $katalog);
            if ($navrh && $navrh['druh'] === 'preklep') {
                $zhoda = ['id' => $navrh['id'], 'nazov' => $navrh['nazov']];
            } elseif ($navrh) {
                $podobna = $navrh['nazov']; // „Vanilkový extrakt Bourbon" ~ „Vanilkový extrakt" — necháme novú, len povieme
            }
            if ($zhoda) {
                $opravene[] = $nazovSuroviny . ' → ' . $zhoda['nazov'];
            }
        }
        $kluc = $zhoda ? surovina_key($zhoda['nazov']) : $kluc;
        if (isset($videne[$kluc])) {
            continue;
        }
        $videne[$kluc] = true;
        if (!$zhoda) {
            $nove[] = $nazovSuroviny . ($podobna ? ' (podobná v appke: ' . $podobna . ')' : '');
        }

        $jednotka = $text($polozka['jednotka'] ?? '', 20);
        $poznamka = $text($polozka['poznamka'] ?? '', 100);
        $znama = $jednotky[mb_strtolower($jednotka, 'UTF-8')] ?? null;
        if ($jednotka !== '' && $znama === null) {
            $poznamka = trim($jednotka . ($poznamka !== '' ? ', ' . $poznamka : '')); // „hrnček" a pod. do poznámky
        }
        $riadky[] = [
            'id'       => $zhoda['id'] ?? null,
            'nazov'    => $zhoda['nazov'] ?? $nazovSuroviny,
            'mnozstvo' => parse_surovina_mnozstvo(is_scalar($polozka['mnozstvo'] ?? null) ? (string) $polozka['mnozstvo'] : null),
            'jednotka' => $znama,
            'poznamka' => $poznamka !== '' ? mb_substr($poznamka, 0, 100, 'UTF-8') : null,
        ];
    }
    return [$riadky, $nove, $opravene];
}

function mcp_pridaj_recept(PDO $pdo, array $pripojenie, array $a): array
{
    $text = static fn($hodnota, int $max): string => is_scalar($hodnota)
        ? mb_substr(trim(preg_replace('/[ \t]+/u', ' ', (string) $hodnota) ?? ''), 0, $max, 'UTF-8') : '';

    $nazov = $text($a['nazov'] ?? '', 150);
    if ($nazov === '') {
        return ['chyba' => 'Chýba názov receptu.'];
    }
    // Rovnaký názov (bez ohľadu na diakritiku) — asi ten istý recept, napr. zopakovaný hlasový pokyn.
    foreach ($pdo->query('SELECT id, name FROM recipes') as $r) {
        if (surovina_key($r['name']) === surovina_key($nazov)) {
            return ['chyba' => 'Recept „' . $r['name'] . '" už v appke je (#' . $r['id'] . '). Nič som neuložil. '
                . 'Ak ide o iný recept, ulož ho pod iným názvom (napr. s menom alebo prívlastkom).'];
        }
    }

    $kategoria = null;
    $upozornenia = [];
    if ($text($a['kategoria'] ?? '', 50) !== '') {
        $kategoria = mcp_kategoria($pdo, $a['kategoria']);
        if ($kategoria === null) {
            $upozornenia[] = 'Kategóriu „' . $text($a['kategoria'], 50) . '" appka nepozná, recept je bez kategórie.';
        }
    }
    $porcie = mcp_cele_cislo($a['porcie'] ?? null);
    $porcie = ($porcie !== null && $porcie >= 1 && $porcie <= 99) ? $porcie : null;
    $cas = mcp_cele_cislo($a['cas_pripravy'] ?? null);
    $cas = ($cas !== null && $cas >= 1 && $cas <= 999) ? $cas : null;
    $odkaz = $text($a['odkaz'] ?? '', 512);
    if ($odkaz !== '' && (!filter_var($odkaz, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $odkaz))) {
        $upozornenia[] = 'Odkaz „' . $odkaz . '" nie je platná webová adresa, neuložil som ho.';
        $odkaz = '';
    }
    $naposledy = null;
    if ($text($a['naposledy_varene'] ?? '', 10) !== '') {
        $naposledy = parse_app_date($a['naposledy_varene']);
        if ($naposledy === null) {
            return ['chyba' => 'Dátum „' . $text($a['naposledy_varene'], 20) . '" nie je platný (RRRR-MM-DD, nie v budúcnosti).'];
        }
    }
    $postup = is_string($a['postup'] ?? null) ? mb_substr(trim($a['postup']), 0, 5000, 'UTF-8') : '';

    // Suroviny: napárovať na číselník (presne, alebo preklep ako pri AI z fotky), nové sa založia pri uložení.
    [$riadky, $nove, $opravene] = mcp_naparuj_suroviny($pdo, is_array($a['suroviny'] ?? null) ? $a['suroviny'] : []);

    if (suroviny_available($pdo)) {
        $surovinyRows = $riadky;
    } else {
        // Stará databáza bez číselníka surovín: suroviny idú do textu pred postup (ako pri AI z fotky).
        $surovinyRows = null;
        $zoznam = implode("\n", array_map(static fn($s) => mcp_davka($s), $riadky));
        $postup = trim($zoznam . ($zoznam !== '' && $postup !== '' ? "\n\n" : '') . $postup);
        $nove = $opravene = [];
    }

    $vysledok = add_recipe($pdo, $pripojenie['user_id'], $nazov, $postup !== '' ? $postup : null, $odkaz !== '' ? $odkaz : null,
        $cas, $kategoria, $naposledy, null, $surovinyRows, $porcie, null);
    if (!$vysledok['success']) {
        return ['chyba' => $vysledok['error'] ?? 'Recept sa nepodarilo uložiť.'];
    }
    $id = (int) $vysledok['id'];
    vyziva_dopln_recept($pdo, $id); // výživové hodnoty nových surovín, AI až po odpovedi (3.0)
    preklad_receptu_po_odpovedi($pdo, $id); // česky pre tých, čo majú češtinu (3.8)

    // V histórii receptu bude vidno, že ho pridal asistent (pod menom používateľa).
    // 'poznamka' a 'cez' posiela AI asistent v appke (2.7), pri MCP sa skladajú z názvu pripojenia.
    $pdo->prepare("UPDATE recipe_logs SET note = ? WHERE recipe_id = ? AND action = 'created'")
        ->execute([$pripojenie['poznamka'] ?? 'Pridané cez AI asistenta (' . $pripojenie['nazov'] . ')', $id]);
    send_push_notification(
        $pdo,
        null,
        'Nový recept 🍽️',
        $pripojenie['meno'] . ' pridal(a) recept „' . $nazov . '" (cez ' . ($pripojenie['cez'] ?? $pripojenie['nazov']) . ')',
        './?recept=' . $id,
        $pripojenie['user_id']
    );

    $sprava = ['Recept „' . $nazov . '" je uložený v appke (#' . $id . ') s ' . mcp_sklonuj(count($riadky), 'surovinou', 'surovinami', 'surovinami') . '.'];
    if ($nove) {
        $sprava[] = 'Nové suroviny v zozname appky: ' . implode(', ', $nove) . '.';
    }
    if ($opravene) {
        $sprava[] = 'Napárované na suroviny z appky: ' . implode(', ', $opravene) . '.';
    }
    $sprava = array_merge($sprava, $upozornenia);
    $sprava[] = 'Odkaz: ' . mcp_odkaz_receptu($id);

    return ['text' => implode("\n", $sprava), 'data' => [
        'id' => $id, 'nazov' => $nazov, 'pocet_surovin' => count($riadky), 'nove_suroviny' => $nove,
        'naparovane_suroviny' => $opravene, 'upozornenia' => $upozornenia, 'odkaz' => mcp_odkaz_receptu($id),
    ]];
}

/**
 * Surovina v recepte podľa toho, ako ju človek povedal (3.4): presne, iné poradie slov, preklep
 * alebo časť názvu („cibuľa" → „Cibuľa červená", keď je v recepte len jedna taká).
 * Návrat: index v $suroviny, null = nie je, -1 = viac možností.
 */
function mcp_surovina_v_recepte(array $suroviny, string $nazov): ?int
{
    $kluc = surovina_key($nazov);
    if ($kluc === '') {
        return null;
    }
    $katalog = [];
    foreach ($suroviny as $i => $s) {
        if (surovina_key($s['nazov']) === $kluc || mcp_slova_kluc($s['nazov']) === mcp_slova_kluc($nazov)) {
            return $i;
        }
        $katalog[surovina_key($s['nazov'])] = ['index' => $i];
    }
    $navrh = ai_podobna_surovina($kluc, $katalog);
    if ($navrh && $navrh['druh'] === 'preklep') {
        return $navrh['index'];
    }
    // časť názvu: „vajce" → „Vajcia" nie, ale „cibuľa" → „Cibuľa červená" áno (celé slovo)
    $zhody = [];
    foreach ($suroviny as $i => $s) {
        $k = surovina_key($s['nazov']);
        if (str_contains(' ' . $k . ' ', ' ' . $kluc . ' ') || str_contains(' ' . $kluc . ' ', ' ' . $k . ' ')) {
            $zhody[] = $i;
        }
    }
    if (count($zhody) === 1) {
        return $zhody[0];
    }
    if ($navrh) {
        return $navrh['index'];
    }
    return $zhody ? -1 : null;
}

/**
 * Úprava receptu (3.4) — hlasom alebo cez Claude. Bez potvrdene=true len vráti prehľad zmien (pred → po)
 * a nič neuloží; asistent ho ukáže a po súhlase zavolá nástroj znova s potvrdene=true.
 */
function mcp_uprav_recept(PDO $pdo, array $pripojenie, array $a): array
{
    $text = static fn($hodnota, int $max): string => is_scalar($hodnota)
        ? mb_substr(trim(preg_replace('/[ \t]+/u', ' ', (string) $hodnota) ?? ''), 0, $max, 'UTF-8') : '';
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $r = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$r) {
        return ['chyba' => 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty.'];
    }
    $sSurovinami = suroviny_available($pdo);
    $suroviny = $sSurovinami ? array_values(get_all_recipe_suroviny($pdo)[$id] ?? []) : [];
    $povodne = $suroviny;
    $zmeny = [];
    $upozornenia = [];
    $nove = [];
    $opravene = [];

    // Názov
    $nazov = $r['name'];
    $novyNazov = $text($a['nazov'] ?? '', 150);
    if ($novyNazov !== '' && $novyNazov !== $nazov) {
        foreach ($pdo->query('SELECT id, name FROM recipes') as $iny) {
            if ((int) $iny['id'] !== $id && surovina_key($iny['name']) === surovina_key($novyNazov)) {
                return ['chyba' => 'Recept „' . $iny['name'] . '" už v appke je (#' . $iny['id'] . '). Vyber iný názov.'];
            }
        }
        $zmeny[] = 'Názov: „' . $nazov . '" → „' . $novyNazov . '"';
        $nazov = $novyNazov;
    }

    // Porcie (aj s prepočtom množstiev)
    $maPorcie = recipes_have_servings($pdo);
    $porcie = $maPorcie && isset($r['servings']) && $r['servings'] !== null ? (int) $r['servings'] : null;
    if (array_key_exists('porcie', $a)) {
        $novePorcie = mcp_cele_cislo($a['porcie']);
        if ($novePorcie === null || $novePorcie < 1 || $novePorcie > 99) {
            return ['chyba' => 'Počet porcií musí byť celé číslo od 1 do 99.'];
        }
        if (!$maPorcie) {
            $upozornenia[] = 'Táto databáza ešte nemá porcie, počet porcií som nezmenil.';
        } elseif ($novePorcie !== $porcie) {
            $prepocitat = !empty($a['prepocitat_mnozstva']);
            if ($prepocitat && $porcie === null) {
                $upozornenia[] = 'Recept nemal zadané porcie, množstvá som neprepočítal.';
            } elseif ($prepocitat) {
                $nasobok = $novePorcie / $porcie;
                foreach ($suroviny as &$s) {
                    if ($s['mnozstvo'] !== null) {
                        $s['mnozstvo'] = round($s['mnozstvo'] * $nasobok, 2);
                    }
                }
                unset($s);
            }
            $zmeny[] = 'Porcie: ' . ($porcie ?? 'nezadané') . ' → ' . $novePorcie . ($prepocitat && $porcie !== null ? ' (množstvá prepočítané)' : '');
            $porcie = $novePorcie;
        }
    }

    // Čas prípravy, kategória, odkaz
    $cas = $r['prep_time'] !== null ? (int) $r['prep_time'] : null;
    if (array_key_exists('cas_pripravy', $a)) {
        $novyCas = mcp_cele_cislo($a['cas_pripravy']);
        if ($novyCas === null || $novyCas < 1 || $novyCas > 999) {
            return ['chyba' => 'Čas prípravy musí byť v minútach od 1 do 999.'];
        }
        if ($novyCas !== $cas) {
            $zmeny[] = 'Čas prípravy: ' . ($cas !== null ? $cas . ' min' : 'nezadaný') . ' → ' . $novyCas . ' min';
            $cas = $novyCas;
        }
    }
    $kategoria = $r['category'];
    if ($text($a['kategoria'] ?? '', 50) !== '') {
        $novaKategoria = mcp_kategoria($pdo, $a['kategoria']);
        if ($novaKategoria === null) {
            return ['chyba' => 'Kategóriu „' . $text($a['kategoria'], 50) . '" appka nepozná.'];
        }
        if ($novaKategoria !== $kategoria) {
            $kategorie = get_recipe_categories($pdo);
            $zmeny[] = 'Kategória: ' . (recipe_category_label($kategorie, $kategoria) ?: 'žiadna') . ' → ' . recipe_category_label($kategorie, $novaKategoria);
            $kategoria = $novaKategoria;
        }
    }
    $odkaz = $r['url'] ?? null;
    $novyOdkaz = $text($a['odkaz'] ?? '', 512);
    if ($novyOdkaz !== '' && $novyOdkaz !== $odkaz) {
        if (!filter_var($novyOdkaz, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $novyOdkaz)) {
            return ['chyba' => 'Odkaz „' . $novyOdkaz . '" nie je platná webová adresa.'];
        }
        $zmeny[] = 'Odkaz na web: ' . $novyOdkaz;
        $odkaz = $novyOdkaz;
    }

    // Postup: celý nový text alebo doplnenie na koniec
    $postup = trim((string) ($r['ingredients'] ?? ''));
    $povodnyPostup = $postup;
    if (is_string($a['postup'] ?? null) && trim($a['postup']) !== '') {
        $postup = mb_substr(trim($a['postup']), 0, 5000, 'UTF-8');
    }
    if (is_string($a['postup_doplnit'] ?? null) && trim($a['postup_doplnit']) !== '') {
        $postup = mb_substr(trim($postup . ($postup !== '' ? "\n" : '') . trim($a['postup_doplnit'])), 0, 5000, 'UTF-8');
    }
    if ($postup !== $povodnyPostup) {
        $zmeny[] = "Postup (nový):\n" . $postup;
    }

    // Suroviny: odobrať, zmeniť, pridať
    $operacie = array_filter([$a['suroviny_odobrat'] ?? null, $a['suroviny_zmenit'] ?? null, $a['suroviny_pridat'] ?? null], 'is_array');
    if ($operacie && !$sSurovinami) {
        return ['chyba' => 'Táto databáza ešte nemá zoznam surovín, suroviny sa dajú upraviť len v texte postupu.'];
    }
    $zoznam = static fn(array $s): string => $s ? implode(', ', array_column($s, 'nazov')) : 'žiadne';
    $najdi = static function (string $nazov) use (&$suroviny, $zoznam): array {
        $i = mcp_surovina_v_recepte($suroviny, $nazov);
        if ($i === null) {
            return [null, 'V recepte nie je surovina „' . $nazov . '". Suroviny receptu: ' . $zoznam($suroviny) . '.'];
        }
        if ($i === -1) {
            return [null, 'Na „' . $nazov . '" sedí v recepte viac surovín: ' . $zoznam($suroviny) . '. Opýtaj sa, ktorú myslí.'];
        }
        return [$i, null];
    };
    foreach (array_slice(is_array($a['suroviny_odobrat'] ?? null) ? $a['suroviny_odobrat'] : [], 0, 60) as $meno) {
        $meno = $text(is_array($meno) ? ($meno['nazov'] ?? '') : $meno, 100);
        if ($meno === '') {
            continue;
        }
        [$i, $chyba] = $najdi($meno);
        if ($chyba) {
            return ['chyba' => $chyba];
        }
        $zmeny[] = 'Odobrať: ' . mcp_davka($suroviny[$i]);
        array_splice($suroviny, $i, 1);
    }
    foreach (array_slice(is_array($a['suroviny_zmenit'] ?? null) ? $a['suroviny_zmenit'] : [], 0, 60) as $zmena) {
        if (!is_array($zmena) || $text($zmena['nazov'] ?? '', 100) === '') {
            continue;
        }
        [$i, $chyba] = $najdi($text($zmena['nazov'], 100));
        if ($chyba) {
            return ['chyba' => $chyba];
        }
        $stara = $suroviny[$i];
        $nova = $stara;
        if ($text($zmena['novy_nazov'] ?? '', 100) !== '') {
            [$riadky, $n, $o] = mcp_naparuj_suroviny($pdo, [['nazov' => $zmena['novy_nazov']]]);
            if ($riadky) {
                $nova['id'] = $riadky[0]['id'];
                $nova['nazov'] = $riadky[0]['nazov'];
                $nove = array_merge($nove, $n);
                $opravene = array_merge($opravene, $o);
            }
        }
        if (array_key_exists('mnozstvo', $zmena)) {
            $nova['mnozstvo'] = parse_surovina_mnozstvo(is_scalar($zmena['mnozstvo']) ? (string) $zmena['mnozstvo'] : null);
        }
        if (array_key_exists('jednotka', $zmena)) {
            $j = $text($zmena['jednotka'], 20);
            $znama = null;
            foreach (SUROVINA_JEDNOTKY as $povolena) {
                if (mb_strtolower($povolena, 'UTF-8') === mb_strtolower($j, 'UTF-8')) {
                    $znama = $povolena;
                }
            }
            if ($j !== '' && $znama === null) {
                return ['chyba' => 'Jednotku „' . $j . '" appka nepozná. Povolené: ' . implode(', ', SUROVINA_JEDNOTKY) . '.'];
            }
            $nova['jednotka'] = $znama ?? '';
        }
        if (array_key_exists('poznamka', $zmena)) {
            $nova['poznamka'] = $text($zmena['poznamka'], 100);
        }
        if (mcp_davka($nova) !== mcp_davka($stara)) {
            $zmeny[] = 'Zmeniť: ' . mcp_davka($stara) . ' → ' . mcp_davka($nova);
            $suroviny[$i] = $nova;
        }
    }
    if (is_array($a['suroviny_pridat'] ?? null) && $a['suroviny_pridat']) {
        [$riadky, $n, $o] = mcp_naparuj_suroviny($pdo, $a['suroviny_pridat']);
        $nove = array_merge($nove, $n);
        $opravene = array_merge($opravene, $o);
        foreach ($riadky as $riadok) {
            $riadok['jednotka'] ??= '';
            $riadok['poznamka'] ??= '';
            $i = mcp_surovina_v_recepte($suroviny, $riadok['nazov']);
            if ($i !== null && $i >= 0 && surovina_key($suroviny[$i]['nazov']) === surovina_key($riadok['nazov'])) {
                // už v recepte je — berieme to ako zmenu množstva
                $zmeny[] = 'Zmeniť: ' . mcp_davka($suroviny[$i]) . ' → ' . mcp_davka($riadok);
                $suroviny[$i] = $riadok;
                continue;
            }
            $zmeny[] = 'Pridať: ' . mcp_davka($riadok);
            $suroviny[] = $riadok;
        }
    }

    if (!$zmeny) {
        return ['chyba' => $upozornenia
            ? implode(' ', $upozornenia)
            : 'Nič sa nemení — recept „' . $r['name'] . '" už tak je, alebo chýba, čo zmeniť (nazov, porcie, suroviny_pridat, suroviny_zmenit, suroviny_odobrat, postup…).'];
    }

    $prehlad = 'Úpravy receptu „' . $r['name'] . '" (#' . $id . "):\n- " . implode("\n- ", $zmeny);
    if ($nove) {
        $prehlad .= "\nNové suroviny v zozname appky: " . implode(', ', $nove) . '.';
    }
    if ($opravene) {
        $prehlad .= "\nNapárované na suroviny z appky: " . implode(', ', $opravene) . '.';
    }
    if ($upozornenia) {
        $prehlad .= "\n" . implode("\n", $upozornenia);
    }

    if (empty($a['potvrdene'])) {
        return ['text' => $prehlad . "\n\nNIČ SOM ZATIAĽ NEULOŽIL. Ukáž používateľovi tieto zmeny (pred → po) a opýtaj sa, či ich má uložiť. "
            . 'Po jasnom súhlase („áno", „ulož") zavolaj uprav_recept znova s rovnakými zmenami a potvrdene: true.',
            'data' => ['id' => $id, 'nazov' => $r['name'], 'zmeny' => $zmeny, 'ulozene' => false]];
    }

    $surovinyRows = null;
    if ($sSurovinami && $suroviny !== $povodne) {
        $surovinyRows = array_map(static fn(array $s): array => [
            'id'       => $s['id'] ?? null,
            'nazov'    => $s['nazov'],
            'mnozstvo' => $s['mnozstvo'],
            'jednotka' => ($s['jednotka'] ?? '') !== '' ? $s['jednotka'] : null,
            'poznamka' => ($s['poznamka'] ?? '') !== '' ? $s['poznamka'] : null,
        ], $suroviny);
    }
    $vysledok = update_recipe($pdo, $id, $pripojenie['user_id'], $nazov, $postup !== '' ? $postup : null, $odkaz,
        $cas, $kategoria, $r['last_made_date'], null, false, $surovinyRows, $porcie, null);
    if (!$vysledok['success']) {
        return ['chyba' => $vysledok['error'] ?? 'Recept sa nepodarilo upraviť.'];
    }
    vyziva_dopln_recept($pdo, $id); // výživové hodnoty nových surovín (3.0)
    preklad_receptu_po_odpovedi($pdo, $id); // česky pre tých, čo majú češtinu (3.8)

    // V histórii receptu bude vidno, čo sa zmenilo a že to bolo cez asistenta.
    $poznamka = 'Upravené cez ' . ($pripojenie['cez'] ?? 'AI asistenta (' . $pripojenie['nazov'] . ')') . ': '
        . implode('; ', array_map(static fn($z) => str_starts_with($z, 'Postup (nový)') ? 'nový postup' : $z, $zmeny));
    $pdo->prepare("UPDATE recipe_logs SET note = ? WHERE recipe_id = ? AND action = 'updated' ORDER BY id DESC LIMIT 1")
        ->execute([mb_substr($poznamka, 0, 2000, 'UTF-8'), $id]);

    return ['text' => 'Uložené. ' . $prehlad . "\nOdkaz: " . mcp_odkaz_receptu($id),
        'data' => ['id' => $id, 'nazov' => $nazov, 'zmeny' => $zmeny, 'ulozene' => true, 'nove_suroviny' => $nove,
            'odkaz' => mcp_odkaz_receptu($id)]];
}

/** Akcie v letákoch (3.6): podľa dotazu, inak recepty, na ktoré sú suroviny v akcii. */
function mcp_akcie_v_letakoch(PDO $pdo, array $a): array
{
    if (!letaky_available($pdo)) {
        return ['chyba' => 'Letáky v appke ešte nie sú zapnuté.'];
    }
    $obchod = is_string($a['obchod'] ?? null) && isset(LETAKY_OBCHODY[$a['obchod']]) ? $a['obchod'] : null;
    $akcie = letaky_aktualne_akcie($pdo, $obchod);
    if (!$akcie) {
        return ['text' => 'Z letákov teraz nemám načítané žiadne akcie' . ($obchod ? ' pre ' . LETAKY_OBCHODY[$obchod]['nazov'] : '') . '.',
            'data' => ['akcie' => [], 'recepty' => [], 'kucharky' => [], 'tipy' => []]];
    }
    $riadok = static fn(array $x): string => '- ' . LETAKY_OBCHODY[$x['obchod']]['nazov'] . ': ' . $x['produkt'] . ($x['mnozstvo'] ? ', ' . $x['mnozstvo'] : '')
        . ($x['cena'] !== null ? ' za ' . mcp_cislo($x['cena']) . ' €' : '') . ($x['povodna_cena'] ? ' (predtým ' . mcp_cislo($x['povodna_cena']) . ' €)' : '')
        . ($x['podmienka'] ? ', ' . $x['podmienka'] : '') . ($x['platne_do'] ? ', do ' . mcp_datum_s_dnom($x['platne_do']) : '');
    $dotaz = is_string($a['dotaz'] ?? null) ? surovina_key($a['dotaz']) : '';
    if ($dotaz !== '') {
        $slova = array_filter(explode(' ', $dotaz));
        $alkohol = letaky_dotaz_je_alkohol($dotaz); // 3.14: „alkohol", „liehoviny" = všetko pivo, víno, liehoviny
        $najdene = array_values(array_filter($akcie, static function (array $x) use ($slova, $alkohol): bool {
            if ($alkohol) {
                return $x['alkohol'];
            }
            $text = surovina_key($x['produkt'] . ' ' . ($x['surovina'] ?? ''));
            foreach ($slova as $slovo) {
                if (!hladanie_zhoda($slovo, $text, false) && !str_contains($text, $slovo)) {
                    return false;
                }
            }
            return true;
        }));
        usort($najdene, static fn($x, $y) => ($x['cena'] ?? 1e9) <=> ($y['cena'] ?? 1e9));
        $najdene = array_slice($najdene, 0, $alkohol ? 30 : 20);
        return ['text' => $najdene ? 'V akcii (' . count($najdene) . "):\n" . implode("\n", array_map($riadok, $najdene))
            : 'Na „' . trim((string) $a['dotaz']) . '" teraz v letákoch akciu nevidím.', 'data' => ['akcie' => $najdene]];
    }
    $recepty = array_slice(array_values(array_filter(letaky_recepty_v_akcii($pdo, LETAKY_MIN_SUROVIN, $akcie),
        static fn($r) => $obchod === null || $r['obchod'] === $obchod)), 0, 8);
    $text = $recepty
        ? "Recepty, na ktoré sú v jednom obchode v akcii aspoň " . LETAKY_MIN_SUROVIN . " suroviny:\n" . implode("\n", array_map(static fn($r) =>
            '- ' . $r['nazov'] . ' (#' . $r['recept_id'] . ') ' . LETAKY_OBCHODY[$r['obchod']]['v'] . ': '
            . implode(', ', array_map(static fn($s) => $s['surovina'] . ($s['cena'] !== null ? ' ' . mcp_cislo($s['cena']) . ' €' : ''), $r['suroviny'])), $recepty))
        : 'Na žiadny recept z appky teraz nie sú v akcii aspoň ' . LETAKY_MIN_SUROVIN . ' suroviny v jednom obchode.';
    // Rodinné kuchárky v PDF: strany, kde sa spomínajú aspoň 3 suroviny v akcii v jednom obchode (začiatok strany kvôli názvu receptu)
    $kucharky = [];
    foreach ($obchod !== null ? [$obchod] : array_unique(array_column($akcie, 'obchod')) as $o) {
        foreach (letaky_kucharky_v_akcii($pdo, $o, $akcie, $nic, 3) as $r) {
            $kucharky[] = ['obchod' => $o, 'kucharka' => $r['nazov'], 'strana' => (int) $r['strana'], 'suroviny' => $r['najdene'],
                'zaciatok' => mb_substr(preg_replace('/\s+/u', ' ', $r['text']), 0, 400, 'UTF-8')];
        }
    }
    if ($kucharky) {
        $text .= "\n\nV rodinných kuchárkach (strany, kde sa spomínajú suroviny v akcii — over recept cez hladaj_v_kucharkach):\n"
            . implode("\n", array_map(static fn($k) => '- ' . $k['kucharka'] . ', strana ' . $k['strana'] . ' ' . LETAKY_OBCHODY[$k['obchod']]['v'] . ': '
                . implode(', ', $k['suroviny']) . ' | začiatok strany: ' . $k['zaciatok'], $kucharky));
    }
    // 3.9: recepty z kuchárskych webov, ktoré appka už našla pre aktuálne akcie (nové hľadanie sa tu nespúšťa)
    $weby = [];
    foreach ($obchod !== null ? [$obchod] : array_unique(array_column($akcie, 'obchod')) as $o) {
        foreach (weby_uvod_tipy($akcie, $o) as $t) {
            if (weby_nazov($t['web'] ?? null) !== null) {
                $weby[] = ['obchod' => $o, 'nazov' => (string) $t['nazov'], 'web' => weby_nazov($t['web']), 'url' => (string) $t['url'],
                    'suroviny' => array_column($t['suroviny'] ?? [], 'nazov')];
            }
        }
    }
    if ($weby) {
        $text .= "\n\nRecepty z kuchárskych webov (celý recept cez recept_z_webu, vždy povedz zdroj):\n"
            . implode("\n", array_map(static fn($w) => '- ' . $w['nazov'] . ' (' . $w['web'] . ', ' . $w['url'] . ') ' . LETAKY_OBCHODY[$w['obchod']]['v'] . ': '
                . implode(', ', $w['suroviny']), $weby));
    }
    $tipy = letaky_tipy_aktualne($pdo);
    if ($tipy) {
        // 3.6.1: tip po riadkoch aj so surovinami a cenou (asistent ho vypíše na obrazovku)
        $text .= "\n\nTip týždňa (poslané upozornenie):\n" . implode("\n", array_map(static fn($t) => '- ' . $t['nazov']
            . ($t['kucharka'] ? ' (' . $t['kucharka'] . ', strana ' . $t['strana'] . ')' : '')
            . (!empty($t['web_url']) ? ' (recept z ' . ($t['web'] ?? 'webu') . ', ' . $t['web_url'] . ')' : '') . ' ' . LETAKY_OBCHODY[$t['obchod']]['v']
            . (!empty($t['suroviny']) ? ': ' . implode(', ', array_map(static fn($s) => ($s['nazov'] ?? '')
                . (isset($s['cena']) && $s['cena'] !== null ? ' ' . mcp_cislo((float) $s['cena']) . ' €' : ''), $t['suroviny'])) : ''), $tipy));
    }
    return ['text' => $text . "\nSpolu potravín v akcii: " . count($akcie) . '.',
        'data' => ['recepty' => $recepty, 'kucharky' => $kucharky, 'weby' => $weby, 'tipy' => $tipy, 'pocet_akcii' => count($akcie)]];
}

function mcp_zapis_varenie(PDO $pdo, array $pripojenie, array $a): array
{
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $recept = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$recept) {
        return ['chyba' => 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty.'];
    }
    $datum = null;
    if (is_string($a['datum'] ?? null) && trim($a['datum']) !== '') {
        $datum = parse_app_date($a['datum']);
        if ($datum === null) {
            return ['chyba' => 'Dátum „' . $a['datum'] . '" nie je platný (RRRR-MM-DD, nie v budúcnosti).'];
        }
    }
    $vysledok = mark_recipe_made($pdo, $id, $pripojenie['user_id'], $datum);
    if (!$vysledok['success']) {
        return ['chyba' => $vysledok['error'] ?? 'Varenie sa nepodarilo zapísať.'];
    }
    // Upozornenie ostatným (3.4), odošle sa až po odpovedi.
    po_odpovedi(static fn() => made_notify($pdo, $id, $recept['name'], $pripojenie['user_id'], $pripojenie['meno'],
        $vysledok['datum'], $vysledok['predosle'], $pripojenie['cez'] ?? $pripojenie['nazov']));
    $datum = $datum ?? app_today();
    return ['text' => 'Zapísané: „' . $recept['name'] . '" uvarené ' . format_sk_date($datum)
        . ($datum === app_today() ? ' (dnes)' : '') . '.', 'data' => ['id' => $id, 'datum' => $datum]];
}

/** „15. 11. 2026 (nedeľa)" */
function mcp_datum_s_dnom(string $datum): string
{
    $dni = ['nedeľa', 'pondelok', 'utorok', 'streda', 'štvrtok', 'piatok', 'sobota'];
    $d = DateTime::createFromFormat('!Y-m-d', $datum);
    return format_sk_date($datum) . ($d ? ' (' . $dni[(int) $d->format('w')] . ')' : '');
}

/** História receptu pre asistenta (3.3): všetky varenia, kto varil, hodnotenia, kto pridal. */
function mcp_historia_receptu(PDO $pdo, array $a): array
{
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $r = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$r) {
        return ['chyba' => 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty.'];
    }
    $varenia = recipe_cooking_history($pdo, $id);
    $hodnotenia = recipe_ratings_by_user($pdo, $id);
    $suroviny = array_column(get_all_recipe_suroviny($pdo)[$id] ?? [], 'nazov');
    $pridal = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(u.full_name), ''), u.username) AS kto, l.created_at
        FROM recipe_logs l LEFT JOIN users u ON u.id = l.user_id WHERE l.recipe_id = ? AND l.action = 'created' ORDER BY l.id LIMIT 1");
    $pridal->execute([$id]);
    $pridal = $pridal->fetch(PDO::FETCH_ASSOC) ?: null;

    $text = [$r['name'] . ' (#' . $id . ')'];
    if ($varenia) {
        $text[] = 'Varené ' . mcp_sklonuj(count($varenia), 'raz', 'krát', 'krát') . ' (od najnovšieho): '
            . implode('; ', array_map(static fn($v) => mcp_datum_s_dnom($v['datum']) . ($v['kto'] ? ' — ' . $v['kto'] : ''), array_slice($varenia, 0, 30)))
            . (count($varenia) > 30 ? '; a ďalšie staršie' : '') . '.';
        $dni = (int) days_since($varenia[0]['datum']);
        $text[] = 'Naposledy ' . ($dni === 0 ? 'dnes' : ($dni === 1 ? 'včera' : 'pred ' . $dni . ' dňami')) . '.';
    } else {
        $text[] = 'Ešte sa nevaril (žiadne varenie nie je zapísané).';
    }
    if ($hodnotenia) {
        $priemer = array_sum(array_column($hodnotenia, 'hodnotenie')) / count($hodnotenia);
        $text[] = 'Hodnotenie: priemer ' . mcp_cislo(round($priemer, 1)) . ' z 5 ('
            . implode(', ', array_map(static fn($h) => $h['kto'] . ' ' . $h['hodnotenie'], $hodnotenia)) . ').';
    } else {
        $text[] = 'Zatiaľ ho nikto neohodnotil.';
    }
    if ($pridal) {
        $text[] = 'Pridal(a): ' . ($pridal['kto'] ?? '?') . ' ' . format_sk_date(substr((string) $pridal['created_at'], 0, 10)) . '.';
    }
    if ($suroviny) {
        $text[] = 'Suroviny: ' . implode(', ', $suroviny) . '.';
    }
    return ['text' => implode("\n", $text), 'data' => [
        'id' => $id, 'nazov' => $r['name'], 'pocet_vareni' => count($varenia), 'varenia' => $varenia,
        'hodnotenia' => $hodnotenia, 'pridal' => $pridal['kto'] ?? null, 'suroviny' => $suroviny,
    ]];
}

/** Čo sa varilo v období (3.3): „čo sme varili minulý týždeň". */
function mcp_co_sme_varili(PDO $pdo, array $a): array
{
    $dnes = app_today();
    $datum = static function ($hodnota) {
        return is_string($hodnota) && trim($hodnota) !== '' ? parse_app_date($hodnota) : null;
    };
    $do = $datum($a['do'] ?? null) ?? $dnes;
    $od = $datum($a['od'] ?? null) ?? (new DateTime($do))->modify('-6 days')->format('Y-m-d');
    if ($od > $do) {
        [$od, $do] = [$do, $od];
    }
    $varenia = recipe_cooking_history($pdo, null, $od, $do);
    $obdobie = $od === $do ? mcp_datum_s_dnom($od) : 'od ' . mcp_datum_s_dnom($od) . ' do ' . mcp_datum_s_dnom($do);
    if (!$varenia) {
        return ['text' => 'V období ' . $obdobie . ' nie je zapísané žiadne varenie.', 'data' => ['od' => $od, 'do' => $do, 'varenia' => []]];
    }
    $riadky = array_map(static fn($v) => '- ' . mcp_datum_s_dnom($v['datum']) . ': ' . $v['nazov'] . ($v['kto'] ? ' (varil(a) ' . $v['kto'] . ')' : ''),
        array_slice($varenia, 0, 60));
    return ['text' => 'Varené v období ' . $obdobie . ' — ' . mcp_sklonuj(count($varenia), 'jedlo', 'jedlá', 'jedál') . ":\n" . implode("\n", $riadky),
        'data' => ['od' => $od, 'do' => $do, 'varenia' => $varenia]];
}

/** Hodnotenie receptu hlasom (3.3). */
function mcp_ohodnot_recept(PDO $pdo, array $pripojenie, array $a): array
{
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $recept = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$recept) {
        return ['chyba' => 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty.'];
    }
    $hviezdicky = mcp_cele_cislo($a['hodnotenie'] ?? null) ?? 0;
    if ($hviezdicky < 1 || $hviezdicky > 5) {
        return ['chyba' => 'Hodnotenie musí byť 1 až 5 hviezdičiek.'];
    }
    $vysledok = rate_recipe($pdo, $id, $pripojenie['user_id'], $hviezdicky);
    if (!$vysledok['success']) {
        return ['chyba' => $vysledok['error'] ?? 'Hodnotenie sa nepodarilo uložiť.'];
    }
    return ['text' => 'Zapísané: „' . $recept['name'] . '" — ' . mcp_sklonuj($hviezdicky, 'hviezdička', 'hviezdičky', 'hviezdičiek')
        . ' od ' . $pripojenie['meno'] . '. Priemer je teraz ' . mcp_cislo((float) $vysledok['average']) . ' z 5.',
        'data' => ['id' => $id, 'hodnotenie' => $hviezdicky, 'priemer' => $vysledok['average']]];
}

function mcp_pridaj_do_nakupu(PDO $pdo, array $pripojenie, array $a): array
{
    $cez = $pripojenie['cez'] ?? $pripojenie['nazov'];
    $id = mcp_cele_cislo($a['id'] ?? null) ?? 0;
    $suroviny = is_array($a['suroviny'] ?? null) ? $a['suroviny'] : [];

    // 2.9.3: suroviny bez receptu v appke (z kuchárky, návrh, „pridaj mlieko") — recept sa neukladá.
    if ($id <= 0 && $suroviny) {
        [$riadky] = mcp_naparuj_suroviny($pdo, $suroviny);
        if (!$riadky) {
            return ['chyba' => 'Chýbajú suroviny na pridanie.'];
        }
        $jedlo = is_string($a['jedlo'] ?? null) ? mb_substr(trim($a['jedlo']), 0, 150, 'UTF-8') : '';
        $pdo->beginTransaction();
        try {
            foreach ($riadky as $r) {
                shopping_add_item($pdo, $pripojenie['user_id'], $r['id'], $r['nazov'], $r['mnozstvo'], $r['jednotka'], $jedlo !== '' ? $jedlo : null);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            debug_log('NAKUP: pridanie surovín od asistenta zlyhalo: ' . $e->getMessage());
            return ['chyba' => 'Suroviny sa nepodarilo pridať do nákupu.'];
        }
        $pocet = count($riadky);
        $posledna = $riadky[$pocet - 1]['nazov'];
        po_odpovedi(static fn() => shopping_notify($pdo, $pripojenie['user_id'], $pripojenie['meno'], null, $posledna, $pocet, $cez,
            $jedlo !== '' ? $jedlo : null));
        return ['text' => 'Do nákupného zoznamu som pridal ' . mcp_sklonuj($pocet, 'položku', 'položky', 'položiek')
            . ($jedlo !== '' ? ' na „' . $jedlo . '"' : '') . ': ' . implode(', ', array_column($riadky, 'nazov')) . '. Recept som do appky neukladal.',
            'data' => ['pridane' => $pocet, 'polozky' => array_column($riadky, 'nazov')]];
    }

    $recept = $id > 0 ? get_recipe($pdo, $id) : null;
    if (!$recept) {
        return ['chyba' => $id > 0 ? 'Recept s číslom ' . $id . ' v appke nie je. Nájdi ho cez najdi_recepty, alebo zadaj suroviny.'
            : 'Zadaj id receptu z appky alebo suroviny na nákup.'];
    }
    $porcie = mcp_cele_cislo($a['porcie'] ?? null);
    $porcie = ($porcie !== null && $porcie >= 1 && $porcie <= 99) ? $porcie : null;
    $vysledok = shopping_add_recipe($pdo, $id, $pripojenie['user_id'], $porcie);
    if (!$vysledok['success']) {
        return ['chyba' => $vysledok['error'] ?? 'Suroviny sa nepodarilo pridať do nákupu.'];
    }
    $pocet = (int) $vysledok['added'];
    po_odpovedi(static fn() => shopping_notify($pdo, $pripojenie['user_id'], $pripojenie['meno'], $id, null, $pocet, $cez));
    $zaklad = !empty($recept['servings']) ? (int) $recept['servings'] : null;
    $naPorcie = ($porcie && $zaklad) ? ' (prepočítané na ' . mcp_sklonuj($porcie, 'porciu', 'porcie', 'porcií') . ')' : ($porcie && !$zaklad
        ? ' (recept nemá zadané porcie, množstvá sú ako v recepte)' : '');
    return ['text' => 'Do nákupného zoznamu som pridal ' . mcp_sklonuj($pocet, 'surovinu', 'suroviny', 'surovín') . ' z receptu „' . $recept['name'] . '"' . $naPorcie . '.',
        'data' => ['id' => $id, 'pridane' => $pocet]];
}

function mcp_hladaj_v_kucharkach(PDO $pdo, array $a): array
{
    $dotaz = is_string($a['dotaz'] ?? null) ? trim($a['dotaz']) : '';
    if (mb_strlen($dotaz, 'UTF-8') < 2) {
        return ['chyba' => 'Napíš, čo hľadať (jedlo alebo suroviny).'];
    }
    $limit = mcp_cele_cislo($a['limit'] ?? null);
    $vysledky = kucharky_hladaj($pdo, $dotaz, ($limit !== null && $limit >= 1) ? min($limit, 8) : 4);
    // Známa kniha a strana (tip na dnešný obed z kuchárky, 3.7): tá strana prvá
    $strana = mcp_cele_cislo($a['strana'] ?? null);
    $presna = is_string($a['kniha'] ?? null) && $strana !== null ? kucharky_strana($pdo, $a['kniha'], $strana) : null;
    if ($presna) {
        $vysledky = array_merge([$presna], array_values(array_filter($vysledky,
            static fn($v) => !($v['kniha'] === $presna['kniha'] && $v['strana'] === $presna['strana']))));
    }
    if (!$vysledky) {
        return ['text' => 'V kuchárkach som pre „' . $dotaz . '" nič nenašiel. Skús iné slová (napr. len hlavnú surovinu).',
            'data' => ['pocet' => 0, 'strany' => []]];
    }
    $casti = array_map(static fn($v) => '=== ' . $v['kniha'] . ', strana ' . $v['strana'] . " ===\n" . $v['text'], $vysledky);
    return ['text' => 'Našiel som ' . mcp_sklonuj(count($vysledky), 'stranu', 'strany', 'strán') . " v kuchárkach:\n\n" . implode("\n\n", $casti)
        . "\n\n(Ak je text po česky, používateľovi odpovedaj a všetko zapisuj po slovensky.)",
        'data' => ['pocet' => count($vysledky), 'strany' => $vysledky]];
}

/** 3.9: recepty na kuchárskych weboch — od 3.10 podľa priority webov zo Správy, aj len na jednom webe. */
function mcp_hladaj_na_webe(array $a): array
{
    $dotaz = is_string($a['dotaz'] ?? null) ? mb_substr(trim($a['dotaz']), 0, 200, 'UTF-8') : '';
    if (mb_strlen($dotaz, 'UTF-8') < 2) {
        return ['chyba' => 'Napíš, aký recept hľadať.'];
    }
    $weby = implode(', ', array_column(weby_zoznam(), 'nazov'));
    $len = null;
    if (is_string($a['web'] ?? null) && trim($a['web']) !== '') {
        $len = weby_najdi_web($a['web']);
        if ($len === null) {
            return ['chyba' => 'Web „' . trim($a['web']) . '" v appke nie je. Hľadať viem na: ' . $weby . '.'];
        }
    }
    $limit = mcp_cele_cislo($a['limit'] ?? null);
    $limit = $limit !== null && $limit >= 1 ? min($limit, 5) : 3;
    $uloha = 'Nájdi recept „' . $dotaz . '“. Ak je na webe recept s presne takým alebo veľmi podobným názvom, daj ho prvý, potom podobné recepty.';
    $najdene = weby_hladaj($uloha, $limit, $len, $dotaz); // 3.10.2: s dotazom aj priamo vo vyhľadávaní webu
    $kde = $len !== null ? weby_nazov($len) : $weby;
    if (!$najdene) {
        return ['text' => 'Na ' . $kde . ' som na „' . $dotaz . '" teraz nič nenašiel. Skús iné slová, iný web, alebo nech pošle odkaz na recept '
            . '(ten prečítaš cez recept_z_webu).', 'data' => ['recepty' => []]];
    }
    $recepty = array_map(static fn($n) => ['nazov' => $n['nazov'], 'web' => weby_nazov($n['web']), 'url' => $n['url']], $najdene);
    return ['text' => "Recepty na weboch:\n" . implode("\n", array_map(static fn($r) => '- ' . ($r['nazov'] ?: 'Recept') . ' (' . $r['web'] . '): ' . $r['url'], $recepty))
        . "\n(Celý recept prečítaš cez recept_z_webu. Pri recepte vždy povedz, z ktorého webu je.)",
        'data' => ['recepty' => $recepty]];
}

/** 3.9: celý recept z kuchárskeho webu (údaje receptu zo stránky, s ohľadom na robots.txt). */
function mcp_recept_z_webu(array $a): array
{
    $url = is_string($a['url'] ?? null) ? trim($a['url']) : '';
    $r = weby_nacitaj($url);
    if (isset($r['chyba'])) {
        return ['chyba' => $r['chyba']];
    }
    $text = 'Recept z ' . $r['web_nazov'] . ': ' . ($r['nazov'] ?: 'bez názvu') . ($r['autor'] ? ' (autor: ' . $r['autor'] . ')' : '') . "\nOdkaz: " . $r['url']
        . ($r['porcie'] ? "\nPorcie: " . $r['porcie'] : '') . ($r['cas'] ? "\nČas: " . $r['cas'] . ' min' : '');
    if ($r['suroviny']) {
        $text .= "\n\nSuroviny:\n- " . implode("\n- ", $r['suroviny']);
        $text .= $r['postup'] ? "\n\nPostup:\n" . implode("\n", array_map(static fn($k, $i) => ($i + 1) . '. ' . $k, $r['postup'], array_keys($r['postup']))) : '';
    } else {
        $text .= "\n\nStránka nemá údaje receptu, toto je jej text (recept nájdi v ňom):\n" . mb_substr((string) ($r['text'] ?? ''), 0, 8000, 'UTF-8');
    }
    return ['text' => $text . "\n\n(Pri odpovedi aj pri uložení uveď zdroj: " . $r['web_nazov'] . ($r['autor'] ? ', autor ' . $r['autor'] : '') . '.)',
        'data' => ['url' => $r['url'], 'web' => $r['web_nazov'], 'nazov' => $r['nazov'], 'autor' => $r['autor'], 'suroviny' => $r['suroviny'],
            'postup' => $r['postup'], 'porcie' => $r['porcie'], 'cas' => $r['cas']]];
}

function mcp_zobraz_nakup(PDO $pdo): array
{
    $polozky = get_shopping_list($pdo);
    $kupit = array_values(array_filter($polozky, static fn($p) => !$p['kupene']));
    $kupene = array_values(array_filter($polozky, static fn($p) => $p['kupene']));
    if (!$polozky) {
        return ['text' => 'Nákupný zoznam je prázdny.', 'data' => ['kupit' => [], 'kupene' => []]];
    }

    $riadky = [];
    $kategoria = null;
    foreach ($kupit as $p) {
        if ($p['kategoria'] !== $kategoria) {
            $kategoria = $p['kategoria'];
            $riadky[] = ($kategoria !== '' ? $kategoria : 'Ostatné') . ':';
        }
        $riadky[] = '- ' . mcp_davka($p + ['poznamka' => '']);
    }
    $text = $kupit ? 'Treba kúpiť (' . count($kupit) . "):\n" . implode("\n", $riadky) : 'Všetko je kúpené.';
    if ($kupene) {
        $text .= "\n\nUž kúpené: " . implode(', ', array_column($kupene, 'nazov')) . '.';
    }
    return ['text' => $text, 'data' => ['kupit' => $kupit, 'kupene' => $kupene]];
}
