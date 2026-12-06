<?php
/**
 * falosna-ai.php — falošná AI služba pre test AI asistenta (verzia 2.7, prepis hlasu 2.8).
 *
 * Spúšťa ju testy/spusti-testy.sh ako router vstavaného servera PHP:
 *   php -S 127.0.0.1:8766 testy/falosna-ai.php
 * a appka ju dostane cez AI_ADRESA_GEMINI=http://127.0.0.1:8766/gemini atď.
 *
 * Odpovedá v tvare Gemini (generateContent), Claude (Messages), OpenAI
 * (Responses), Mistral a Groq (Chat Completions, 3.2) vrátane volania nástrojov. Podľa slov v otázke zavolá nástroj
 * appky, po výsledku nástroja odpovie „Hotovo. …". Zároveň kontroluje, či
 * appka posiela späť, čo musí (podpis pri Gemini, id volaní pri Claude
 * a OpenAI) — inak vráti 400 ako skutočná služba.
 *
 * Slová v otázke: „ahoj" (bez nástroja), „ulož recept NÁZOV", „kúpiť",
 * „nevarili", „nájdi SLOVO", „pamätáš" (zopakuje predošlú odpoveď z histórie),
 * „chyba503" (Gemini odpovie 503 — appka má skúsiť ďalšiu službu),
 * „poznámok" (priprav_na_ulozenie), „limit429" (každá služba vráti 429 — minutý limit, 3.2),
 * „historia ID" (historia_receptu), „ohodnot ID na N" (ohodnot_recept), „cely recept" (odpoveď s podrobnosťami
 * pod riadkom ===), „uroven" (Gemini povie, akú úroveň premýšľania dostal — 3.3).
 *
 * Prepis hlasu (2.8): Gemini so zvukom v inline_data, OpenAI, Mistral aj Groq
 * /audio/transcriptions vrátia text, ktorý je v nahrávke za značkou „TEXT:".
 */

header('Content-Type: application/json; charset=utf-8');
$cesta = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$surove = (string) file_get_contents('php://input');
$telo = json_decode($surove, true);
// 3.6.1: ako skutočné API — parametre nástroja musia prísť späť ako objekt {}, nie zoznam [].
if (preg_match('/"(args|input)":\[\]/', $surove, $mm)) {
    http_response_code(400);
    echo json_encode(['error' => ['code' => 400, 'message' => 'Invalid JSON payload received. Unknown name "' . $mm[1] . '": Proto field is not repeating, cannot start list.']]);
    exit;
}

/** Text za značkou TEXT: v testovacej nahrávke (skutočná AI by reč prepísala). */
function prepis_nahravky(string $data): string
{
    return preg_match('/TEXT:(.*)$/s', $data, $m) ? trim($m[1]) : '';
}

function odpovedz(int $kod, array $data): never
{
    http_response_code($kod);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function chyba(int $kod, string $sprava): never
{
    odpovedz($kod, ['error' => ['code' => $kod, 'message' => $sprava]]);
}

function bez_diakritiky(string $text): string
{
    return strtr(mb_strtolower($text, 'UTF-8'), ['á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'í' => 'i', 'ĺ' => 'l', 'ľ' => 'l',
        'ň' => 'n', 'ó' => 'o', 'ô' => 'o', 'ŕ' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ý' => 'y', 'ž' => 'z']);
}

/** Čo by „model" urobil s otázkou: ['nastroj' => …, 'argumenty' => …] alebo ['text' => …]. */
function rozhodni(string $otazka, string $predoslaOdpoved): array
{
    $o = bez_diakritiky($otazka);
    if (str_contains($o, 'pamatas')) {
        return ['text' => 'Predtým som povedal: ' . ($predoslaOdpoved !== '' ? $predoslaOdpoved : '(nič)')];
    }
    if (str_contains($o, 'uloz recept')) {
        $nazov = trim(preg_replace('/^.*?ulož recept\s*/iu', '', $otazka) ?? '');
        return ['nastroj' => 'pridaj_recept', 'argumenty' => [
            'nazov' => $nazov, 'kategoria' => 'Dezerty', 'porcie' => 8, 'cas_pripravy' => 60,
            'suroviny' => [
                ['nazov' => 'Múka hladká', 'mnozstvo' => 300, 'jednotka' => 'g'],
                ['nazov' => 'Vajcia', 'mnozstvo' => 4, 'jednotka' => 'ks'],
                ['nazov' => 'Kakao', 'mnozstvo' => 2, 'jednotka' => 'PL'],
            ],
            'postup' => "1. Vymiešaj cesto.\n2. Pečieme 50 minút.",
        ]];
    }
    // 2.9.2: „zapis uvarene 12 zlyhaj" — zapíše varenie a potom „zlyhá" (ako PROHIBITED_CONTENT v Gemini).
    if (preg_match('/historia (\d+)/u', $o, $m)) { // 3.3
        return ['nastroj' => 'historia_receptu', 'argumenty' => ['id' => (int) $m[1]]];
    }
    if (preg_match('/uprav (\d+) vajcia (\d+)( potvrd)?/u', $o, $m)) { // 3.4: úprava receptu, bez „potvrď" len prehľad
        return ['nastroj' => 'uprav_recept', 'argumenty' => ['id' => (int) $m[1], 'suroviny_zmenit' => [['nazov' => 'vajcia', 'mnozstvo' => (int) $m[2]]]]
            + (!empty($m[3]) ? ['potvrdene' => true] : [])];
    }
    if (preg_match('/ohodnot (\d+) na (\d)/u', $o, $m)) {
        return ['nastroj' => 'ohodnot_recept', 'argumenty' => ['id' => (int) $m[1], 'hodnotenie' => (int) $m[2]]];
    }
    if (str_contains($o, 'cely recept')) {
        return ['text' => "Tu je celý recept, podrobnosti máš na obrazovke.\n===\n**Palacinky**\n- 250 g Múka hladká\n- 2 Vajcia\n1. Vymiešaj cesto.\n2. Opeč na panvici."];
    }
    if (preg_match('/zapis uvarene (\d+)/u', $o, $m)) {
        return ['nastroj' => 'zapis_varenie', 'argumenty' => ['id' => (int) $m[1]]];
    }
    if (str_contains($o, 'tipy na obrazovke')) { // 3.6.1: po nástroji povie „na obrazovke" bez riadku ===
        return ['nastroj' => 'najdi_recepty', 'argumenty' => ['zoradenie' => 'najdlhsie_nevarene', 'limit' => 3]];
    }
    if (str_contains($o, 'z fotky')) { // 3.1: „z fotky mi pridaj do nákupu"
        return ['nastroj' => 'odfot_na_nakup', 'argumenty' => []];
    }
    if (str_contains($o, 'kupit') || str_contains($o, 'nakup')) {
        return ['nastroj' => 'zobraz_nakup', 'argumenty' => []];
    }
    if (str_contains($o, 'nevarili')) {
        return ['nastroj' => 'najdi_recepty', 'argumenty' => ['zoradenie' => 'najdlhsie_nevarene', 'limit' => 3]];
    }
    if (str_contains($o, 'poznamok')) {
        return ['nastroj' => 'priprav_na_ulozenie', 'argumenty' => ['nazov' => 'Nákup', 'text' => "Múka hladká 300 g\nVajcia 4 ks"]];
    }
    if (preg_match('/najdi\s+(\S+)/u', $o, $m)) {
        return ['nastroj' => 'najdi_recepty', 'argumenty' => ['dotaz' => $m[1]]];
    }
    return ['text' => 'Ahoj, ako ti môžem pomôcť?'];
}

/**
 * Odhad výživových hodnôt (3.0): pre každý riadok „id: názov" z úlohy rovnaké hodnoty na 100 g
 * (200 kcal, 10 g bielkovín…, 1 ks = 50 g), aby test vedel prepočet overiť. Inak null.
 */
function vyziva_odpoved(string $pokyny, string $uloha): ?string
{
    // Preklad údajov do češtiny (3.8): každý text „id: text" vráti s predponou [cs], aby test videl, že sa preložil.
    if (str_contains($pokyny, 'Si prekladateľ')) {
        preg_match_all('/^(\d+): (.*)$/mu', $uloha, $m, PREG_SET_ORDER);
        return json_encode(['preklady' => array_map(static fn($r) => ['id' => (int) $r[1], 'text' => '[cs] ' . $r[2]], $m)], JSON_UNESCAPED_UNICODE);
    }
    if (!str_contains($pokyny, 'Odhadni výživové hodnoty')) {
        return null;
    }
    preg_match_all('/^(\d+): /m', $uloha, $m);
    $riadky = array_map(static fn($id) => ['id' => (int) $id, 'kcal' => 200, 'bielkoviny' => 10, 'sacharidy' => 20, 'cukry' => 5,
        'tuky' => 8, 'nasytene' => 3, 'vlaknina' => 2, 'sol' => 0.5, 'hustota' => 1, 'gramy_kus' => 50, 'gramy_balenie' => 0], $m[1]);
    return json_encode(['suroviny' => $riadky], JSON_UNESCAPED_UNICODE);
}

/** Nákup z fotky (3.1): rozpoznaný recept „Zemiakové placky" — 4 suroviny, jedna česky preložená. Inak null. */
function fotka_nakup_odpoved(string $pokyny): ?string
{
    if (!str_contains($pokyny, 'NÁKUP Z FOTKY')) {
        return null;
    }
    return json_encode(['typ' => 'recept', 'jedlo' => 'Zemiakové placky', 'polozky' => [
        ['nazov' => 'Zemiaky', 'mnozstvo' => 1, 'jednotka' => 'kg'],
        ['nazov' => 'hladká múka', 'mnozstvo' => 200, 'jednotka' => 'g'],
        ['nazov' => 'Vajcia', 'mnozstvo' => 2, 'jednotka' => 'ks'],
        ['nazov' => 'Majoránka', 'mnozstvo' => null, 'jednotka' => ''],
    ]], JSON_UNESCAPED_UNICODE);
}

/**
 * Hľadanie receptov na kuchárskych weboch (3.9, od 3.10 po jednom webe podľa priority): pokyny musia menovať jeden web.
 * „Nájde" len recept z iného webu — appka ho musí zahodiť (a nič neotvára, test nejde na internet).
 * Návrat: [text odpovede, doména webu z pokynov] alebo null.
 */
function weby_odpoved(string $pokyny): ?array
{
    if (!preg_match('/Hľadáš recepty LEN na kuchárskom webe .+? \(([a-z0-9.-]+)\)/u', $pokyny, $m)) {
        return null;
    }
    return [json_encode(['recepty' => [['url' => 'https://zly-web.sk/recept/perkelt', 'nazov' => 'Perkelt z iného webu']]], JSON_UNESCAPED_UNICODE), $m[1]];
}

/** Prvý riadok výsledku nástroja do záverečnej odpovede. „tipy na obrazovke" (3.6.1): ako skutočná AI, ktorá zabudla na ===. */
function hotovo(string $vysledok, string $otazka = ''): string
{
    if (str_contains(bez_diakritiky($otazka), 'tipy na obrazovke')) {
        return 'Pozrel som, tipy máš na obrazovke.';
    }
    return 'Hotovo. ' . trim(strtok($vysledok, "\n") ?: $vysledok);
}

function over_nastroje(array $nazvy): void
{
    // pridaj_recept chýba len pozerateľovi (3.8) — ten dostane len nástroje na čítanie
    if (!in_array('najdi_recepty', $nazvy, true) || (in_array('zapis_varenie', $nazvy, true) && !in_array('pridaj_recept', $nazvy, true))) {
        chyba(400, 'Chýbajú nástroje appky: ' . implode(', ', $nazvy));
    }
}

/** „limit429" v otázke: služba odpovie 429 ako pri minutom bezplatnom limite (3.2). */
function limit429(string $otazka): void
{
    if (str_contains(bez_diakritiky($otazka), 'limit429')) {
        chyba(429, 'Resource has been exhausted (e.g. check quota).');
    }
}

/* OpenAI a Mistral (3.2) prepis zvuku (multipart, nie JSON) */
if (in_array($cesta, ['/openai/audio/transcriptions', '/mistral/audio/transcriptions', '/groq/audio/transcriptions'], true)) {
    if (!preg_match('/^Bearer \S+/', $_SERVER['HTTP_AUTHORIZATION'] ?? '') || ($_POST['model'] ?? '') === '') {
        chyba(401, 'Chýba kľúč alebo model.');
    }
    $subor = $_FILES['file']['tmp_name'] ?? '';
    if ($subor === '' || !is_file($subor)) {
        chyba(400, 'Chýba súbor.');
    }
    odpovedz(200, ['text' => prepis_nahravky((string) file_get_contents($subor))]);
}

if (!is_array($telo)) {
    chyba(400, 'Telo nie je JSON.');
}

/* ---------------------------------- Gemini ---------------------------------- */
if (preg_match('~^/gemini/models/([^/:]+):generateContent$~', $cesta, $m)) {
    if (($_SERVER['HTTP_X_GOOG_API_KEY'] ?? '') === '') {
        chyba(403, 'Chýba kľúč.');
    }
    // Model, ktorý „nepozná" krátke premýšľanie: appka to má skúsiť znova bez neho.
    // model nepozná najkratšie premýšľanie „minimal" (appka skúsi „low"); „medium" pri náročnej otázke pozná (3.3)
    if ($m[1] === 'gemini-bez-premyslania' && ($telo['generationConfig']['thinkingConfig']['thinkingLevel'] ?? '') === 'minimal') {
        chyba(400, 'thinkingLevel is not supported for this model.');
    }
    // AI hlas (3.5): odpoveď so zvukom ako Gemini TTS — surové PCM 24 kHz v inlineData. „HLAS429" = minutý limit.
    if (in_array('AUDIO', $telo['generationConfig']['responseModalities'] ?? [], true)) {
        if (str_contains((string) ($telo['contents'][0]['parts'][0]['text'] ?? ''), 'HLAS429')) {
            chyba(429, 'Resource has been exhausted (e.g. check quota).');
        }
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
            ['inlineData' => ['mimeType' => 'audio/L16;codec=pcm;rate=24000', 'data' => base64_encode(str_repeat("\x00\x01", 2400))]],
        ]], 'finishReason' => 'STOP']]]);
    }
    // Letáky (3.6): z nahratého PDF „prečíta" akcie — tri suroviny receptu z hlasu (Múka, Vajcia, Kakao) a jednu bez suroviny.
    if (str_starts_with((string) ($telo['systemInstruction']['parts'][0]['text'] ?? ''), 'AKCIOVÝ LETÁK')) {
        $subor = $telo['contents'][0]['parts'][0]['inline_data'] ?? null;
        if (($subor['mime_type'] ?? '') !== 'application/pdf' || !str_starts_with((string) base64_decode((string) ($subor['data'] ?? '')), '%PDF')) {
            chyba(400, 'Chýba PDF letáka.');
        }
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => json_encode(['platne_od' => '', 'platne_do' => '', 'akcie' => [
            ['produkt' => 'Múka hladká Kolárovo', 'surovina' => 'Múka hladká', 'cena' => 0.59, 'povodna_cena' => 0.89, 'mnozstvo' => '1 kg', 'podmienka' => ''],
            ['produkt' => 'Vajcia M', 'surovina' => 'Vajcia', 'cena' => 1.99, 'povodna_cena' => 0, 'mnozstvo' => '10 ks', 'podmienka' => ''],
            ['produkt' => 'Kakao Figa', 'surovina' => 'kakao', 'cena' => '1,29', 'povodna_cena' => 1.79, 'mnozstvo' => '100 g', 'podmienka' => 's Lidl Plus'],
            ['produkt' => 'Banány', 'surovina' => '', 'cena' => 1.09, 'povodna_cena' => 0, 'mnozstvo' => '1 kg', 'podmienka' => ''],
        ]], JSON_UNESCAPED_UNICODE)]]], 'finishReason' => 'STOP']]]);
    }
    // Tip z kuchárok (3.6): AI vyberie recept zo strán kuchárky — Ratatouille zo strany 7, jedna surovina mimo akcie sa zahodí.
    if (str_starts_with((string) ($telo['systemInstruction']['parts'][0]['text'] ?? ''), 'Si skúsený domáci kuchár rodinnej appky')) {
        $uloha = (string) ($telo['contents'][0]['parts'][0]['text'] ?? '');
        if (!str_contains($uloha, 'SUROVINY V AKCII:') || !str_contains($uloha, 'strana 7')) {
            chyba(400, 'Chýbajú suroviny v akcii alebo strana kuchárky.');
        }
        // od 3.7 viac receptov naraz: druhý má len 2 suroviny v akcii a appka ho zahodí
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => json_encode(['recepty' => [[
            'nazov' => 'Ratatouille', 'kucharka' => 'Testovacia zeleninová kuchárka', 'strana' => 7, 'suroviny' => [
                ['surovina' => 'Cuketa', 'mnozstvo' => 2, 'jednotka' => 'ks'], ['surovina' => 'Baklažán', 'mnozstvo' => 1, 'jednotka' => 'ks'],
                ['surovina' => 'rajčiny', 'mnozstvo' => 500, 'jednotka' => 'g'], ['surovina' => 'Cesnak', 'mnozstvo' => 3, 'jednotka' => 'strúčik'],
                ['surovina' => 'Olivový olej', 'mnozstvo' => 4, 'jednotka' => 'PL'],
            ]], [
            'nazov' => 'Cuketový šalát', 'kucharka' => 'Testovacia zeleninová kuchárka', 'strana' => 7, 'suroviny' => [
                ['surovina' => 'Cuketa', 'mnozstvo' => 1, 'jednotka' => 'ks'], ['surovina' => 'Cesnak', 'mnozstvo' => 1, 'jednotka' => 'strúčik'],
            ]]]], JSON_UNESCAPED_UNICODE)]]], 'finishReason' => 'STOP']]]);
    }
    // Recepty z webov (3.9): s nástrojom Google Search
    if (($weby = weby_odpoved((string) ($telo['systemInstruction']['parts'][0]['text'] ?? ''))) !== null) {
        if (!isset($telo['tools'][0]['google_search']) || !str_contains((string) ($telo['contents'][0]['parts'][0]['text'] ?? ''), 'site:' . $weby[1])) {
            chyba(400, 'Hľadanie na webe bez nástroja google_search alebo bez site:.');
        }
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $weby[0]]]], 'finishReason' => 'STOP']]]);
    }
    $casti = $telo['contents'][0]['parts'] ?? [];
    $vyziva = vyziva_odpoved((string) ($telo['systemInstruction']['parts'][0]['text'] ?? ''),
        (string) ($casti ? ($casti[count($casti) - 1]['text'] ?? '') : ''))
        ?? fotka_nakup_odpoved((string) ($telo['systemInstruction']['parts'][0]['text'] ?? ''));
    if ($vyziva !== null) {
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => $vyziva]]], 'finishReason' => 'STOP']]]);
    }
    // Prepis hlasu: zvuk v inline_data, bez nástrojov.
    $zvuk = $telo['contents'][0]['parts'][0]['inline_data'] ?? null;
    if ($zvuk !== null) {
        if (!str_starts_with((string) ($zvuk['mime_type'] ?? ''), 'audio/')) {
            chyba(400, 'Unsupported MIME type: ' . ($zvuk['mime_type'] ?? ''));
        }
        $prepis = prepis_nahravky((string) base64_decode((string) $zvuk['data']));
        // 2.9.1: „PREPIS503" — prvý model je preťažený, appka má skúsiť ďalší model z AI_MODEL_GEMINI.
        if (str_contains($prepis, 'PREPIS503') && $m[1] === 'gemini-bez-premyslania') {
            chyba(503, 'The model is overloaded. Please try again later.');
        }
        // „VRAT_POKYN" — vráti názvy receptov z pokynu (2.9.2: AI pri prepise pozná názvy receptov).
        if (str_contains($prepis, 'VRAT_POKYN')) {
            $pokynPrepisu = (string) ($telo['contents'][0]['parts'][1]['text'] ?? '');
            odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
                ['text' => preg_match('/napíš ho správne: (.*)\.$/su', $pokynPrepisu, $mm) ? 'Recepty ' . $mm[1] : 'Bez receptov'],
            ]], 'finishReason' => 'STOP']]]);
        }
        // „BEZTEXTU" — odpoveď 200 bez textu (napr. zablokovaná), admin má vidieť dôvod.
        if (str_contains($prepis, 'BEZTEXTU')) {
            odpovedz(200, ['candidates' => [['finishReason' => 'OTHER']]]);
        }
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
            ['text' => '„' . $prepis . '"'],
        ]], 'finishReason' => 'STOP']]]);
    }
    over_nastroje(array_column($telo['tools'][0]['functionDeclarations'] ?? [], 'name'));
    foreach ($telo['tools'][0]['functionDeclarations'] as $d) {
        if (isset($d['parameters']) && str_contains(json_encode($d['parameters']), 'additionalProperties')) {
            chyba(400, 'Invalid JSON payload: Unknown name "additionalProperties" in ' . $d['name']);
        }
    }
    $obsah = $telo['contents'] ?? [];
    $posledny = end($obsah) ?: [];
    $otazka = '';
    $predosla = '';
    foreach ($obsah as $c) {
        foreach ($c['parts'] ?? [] as $p) {
            if (isset($p['text'])) {
                if (($c['role'] ?? '') === 'user') {
                    $otazka = $p['text'];
                } else {
                    $predosla = $p['text'];
                }
            }
        }
    }
    if (str_contains(bez_diakritiky($otazka), 'chyba503')) {
        chyba(503, 'The model is overloaded. Please try again later.');
    }
    $vysledky = array_values(array_filter($posledny['parts'] ?? [], static fn($p) => isset($p['functionResponse'])));
    if ($vysledky) {
        // Gemini 3: odpoveď modelu s volaním musí prísť späť aj s podpisom.
        $model = $obsah[count($obsah) - 2] ?? [];
        if (($model['role'] ?? '') !== 'model' || ($model['parts'][0]['thoughtSignature'] ?? '') !== 'podpis-123') {
            chyba(400, 'Function call is missing a thought_signature.');
        }
        $r = $vysledky[0]['functionResponse']['response'];
        if (str_contains(bez_diakritiky($otazka), 'zlyhaj')) {
            odpovedz(200, ['candidates' => [['finishReason' => 'PROHIBITED_CONTENT']]]);
        }
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [['text' => hotovo((string) ($r['result'] ?? $r['error'] ?? ''), $otazka)]]], 'finishReason' => 'STOP']]]);
    }
    limit429($otazka);
    if (str_contains(bez_diakritiky($otazka), 'uroven')) { // 3.3: náročná otázka dostane dlhšie premýšľanie
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
            ['text' => 'Úroveň premýšľania: ' . ($telo['generationConfig']['thinkingConfig']['thinkingLevel'] ?? 'žiadna') . '.'],
        ]], 'finishReason' => 'STOP']]]);
    }
    $rozhodnutie = rozhodni($otazka, $predosla);
    if (isset($rozhodnutie['text'])) {
        odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
            ['text' => 'myslím…', 'thought' => true], ['text' => $rozhodnutie['text']],
        ]], 'finishReason' => 'STOP']]]);
    }
    odpovedz(200, ['candidates' => [['content' => ['role' => 'model', 'parts' => [
        ['functionCall' => ['name' => $rozhodnutie['nastroj'], 'args' => (object) $rozhodnutie['argumenty']], 'thoughtSignature' => 'podpis-123'],
    ]], 'finishReason' => 'STOP']]]);
}

/* ---------------------------------- Claude ---------------------------------- */
if ($cesta === '/claude/messages') {
    if (($_SERVER['HTTP_X_API_KEY'] ?? '') === '' || ($_SERVER['HTTP_ANTHROPIC_VERSION'] ?? '') === '') {
        chyba(401, 'Chýba kľúč alebo anthropic-version.');
    }
    // Letáky cez Claude (3.10.3): PDF ako dokument (base64) — akcie ako pri Gemini
    if (str_starts_with((string) ($telo['system'] ?? ''), 'AKCIOVÝ LETÁK')) {
        $dokument = null;
        foreach ($telo['messages'][0]['content'] ?? [] as $blok) {
            if (($blok['type'] ?? '') === 'document') {
                $dokument = $blok;
            }
        }
        if (($dokument['source']['media_type'] ?? '') !== 'application/pdf' || !str_starts_with((string) base64_decode((string) ($dokument['source']['data'] ?? '')), '%PDF')) {
            chyba(400, 'Chýba PDF letáka (document).');
        }
        odpovedz(200, ['id' => 'msg_l', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => json_encode(['platne_od' => '', 'platne_do' => '', 'akcie' => [
                ['produkt' => 'Maslo Tatranské', 'surovina' => 'Maslo', 'cena' => 1.79, 'povodna_cena' => 2.49, 'mnozstvo' => '250 g', 'podmienka' => ''],
            ]], JSON_UNESCAPED_UNICODE)]]]);
    }
    // Recepty z webov (3.9): nástroj web_search obmedzený na tri kuchárske weby
    if (($weby = weby_odpoved(is_string($telo['system'] ?? null) ? $telo['system'] : '')) !== null) {
        $hladanie = $telo['tools'][0] ?? [];
        // 3.10.1: ako skutočné API — krajinu SK v user_location web search nepodporuje
        if (($hladanie['user_location']['country'] ?? '') === 'SK') {
            chyba(400, 'tools.0.web_search_20250305: Country code SK is not supported.');
        }
        if (($hladanie['type'] ?? '') !== 'web_search_20250305' || ($hladanie['allowed_domains'] ?? []) !== [$weby[1]]) {
            chyba(400, 'Hľadanie na webe bez web_search obmedzeného na jeden kuchársky web.');
        }
        odpovedz(200, ['id' => 'msg_w', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => 'Našiel som: ' . $weby[0]]]]);
    }
    $casti = is_array($telo['messages'][0]['content'] ?? null) ? $telo['messages'][0]['content'] : [];
    $vyziva = vyziva_odpoved(is_string($telo['system'] ?? null) ? $telo['system'] : '',
        (string) ($casti ? ($casti[count($casti) - 1]['text'] ?? '') : ''))
        ?? fotka_nakup_odpoved(is_string($telo['system'] ?? null) ? $telo['system'] : '');
    if ($vyziva !== null) {
        odpovedz(200, ['id' => 'msg_v', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $vyziva]]]);
    }
    over_nastroje(array_column($telo['tools'] ?? [], 'name'));
    $spravy = $telo['messages'] ?? [];
    if (($spravy[0]['role'] ?? '') !== 'user') {
        chyba(400, 'messages: first message must use the "user" role');
    }
    $posledna = end($spravy) ?: [];
    $otazka = '';
    $predosla = '';
    foreach ($spravy as $s) {
        if (is_string($s['content'])) {
            if ($s['role'] === 'user') {
                $otazka = $s['content'];
            } else {
                $predosla = $s['content'];
            }
        }
    }
    if (is_array($posledna['content'] ?? null) && ($posledna['content'][0]['type'] ?? '') === 'tool_result') {
        if (($posledna['content'][0]['tool_use_id'] ?? '') !== 'toolu_1') {
            chyba(400, 'tool_result block(s) provided when previous message does not have tool_use blocks with matching ids');
        }
        odpovedz(200, ['id' => 'msg_2', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => hotovo((string) $posledna['content'][0]['content'], $otazka)]]]);
    }
    limit429($otazka);
    $rozhodnutie = rozhodni($otazka, $predosla);
    if (isset($rozhodnutie['text'])) {
        odpovedz(200, ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'end_turn',
            'content' => [['type' => 'text', 'text' => $rozhodnutie['text']]]]);
    }
    odpovedz(200, ['id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'stop_reason' => 'tool_use', 'content' => [
        ['type' => 'text', 'text' => 'Pozriem sa.'],
        ['type' => 'tool_use', 'id' => 'toolu_1', 'name' => $rozhodnutie['nastroj'], 'input' => (object) $rozhodnutie['argumenty']],
    ]]);
}

/* ---------------------------------- OpenAI ---------------------------------- */
if ($cesta === '/openai/responses') {
    if (!preg_match('/^Bearer \S+/', $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
        chyba(401, 'Chýba kľúč.');
    }
    $vyziva = vyziva_odpoved((string) ($telo['instructions'] ?? ''), (string) ($telo['input'][0]['content'][0]['text'] ?? ''))
        ?? fotka_nakup_odpoved((string) ($telo['instructions'] ?? ''));
    if ($vyziva !== null) {
        odpovedz(200, ['id' => 'resp_v', 'output' => [['type' => 'message', 'role' => 'assistant',
            'content' => [['type' => 'output_text', 'text' => $vyziva]]]]]);
    }
    over_nastroje(array_column($telo['tools'] ?? [], 'name'));
    $vstup = $telo['input'] ?? [];
    if (isset($telo['previous_response_id'])) {
        $vystup = $vstup[0] ?? [];
        if ($telo['previous_response_id'] !== 'resp_1' || ($vystup['type'] ?? '') !== 'function_call_output' || ($vystup['call_id'] ?? '') !== 'call_1') {
            chyba(400, 'No tool output found for function call call_1.');
        }
        $text = hotovo((string) $vystup['output']);
        odpovedz(200, ['id' => 'resp_2', 'output' => [['type' => 'message', 'role' => 'assistant',
            'content' => [['type' => 'output_text', 'text' => $text]]]]]);
    }
    $otazka = '';
    $predosla = '';
    foreach ($vstup as $s) {
        if (($s['role'] ?? '') === 'user') {
            $otazka = (string) $s['content'];
        } elseif (($s['role'] ?? '') === 'assistant') {
            $predosla = (string) $s['content'];
        }
    }
    limit429($otazka);
    $rozhodnutie = rozhodni($otazka, $predosla);
    if (isset($rozhodnutie['text'])) {
        odpovedz(200, ['id' => 'resp_1', 'output' => [['type' => 'message', 'role' => 'assistant',
            'content' => [['type' => 'output_text', 'text' => $rozhodnutie['text']]]]]]);
    }
    odpovedz(200, ['id' => 'resp_1', 'output' => [
        ['type' => 'reasoning', 'id' => 'rs_1', 'summary' => []],
        ['type' => 'function_call', 'id' => 'fc_1', 'call_id' => 'call_1', 'name' => $rozhodnutie['nastroj'],
            'arguments' => json_encode((object) $rozhodnutie['argumenty'], JSON_UNESCAPED_UNICODE)],
    ]]);
}

/* ------------------------- Mistral a Groq (3.2, Chat Completions) ------------------------- */
if ($cesta === '/mistral/chat/completions' || $cesta === '/groq/chat/completions') {
    // Groq fotky nevie — keby ich appka poslala, skutočný model by odmietol
    if ($cesta === '/groq/chat/completions' && str_contains(json_encode($telo['messages'] ?? []), 'image_url')) {
        chyba(400, 'This model does not support image input.');
    }
    if (!preg_match('/^Bearer \S+/', $_SERVER['HTTP_AUTHORIZATION'] ?? '')) {
        chyba(401, 'Chýba kľúč.');
    }
    $spravy = $telo['messages'] ?? [];
    $system = ($spravy[0]['role'] ?? '') === 'system' ? (string) $spravy[0]['content'] : '';
    $vystup = static fn(array $sprava, string $dovod) => odpovedz(200, ['id' => 'cmpl-1', 'object' => 'chat.completion',
        'choices' => [['index' => 0, 'message' => ['role' => 'assistant'] + $sprava, 'finish_reason' => $dovod]]]);
    // Recept z fotky, výživa, fotka do nákupu: obsah používateľa je text, alebo zoznam kúskov (text, obrázok)
    $obsah = $spravy[1]['content'] ?? '';
    $uloha = is_string($obsah) ? $obsah : (string) ($obsah[0]['text'] ?? '');
    $json = vyziva_odpoved($system, $uloha) ?? fotka_nakup_odpoved($system);
    if ($json !== null) {
        $vystup(['content' => $json], 'stop');
    }
    $tools = array_column(array_column($telo['tools'] ?? [], 'function'), 'name');
    over_nastroje($tools);
    $otazka = '';
    $predosla = '';
    foreach ($spravy as $sprava) {
        if (($sprava['role'] ?? '') === 'user' && is_string($sprava['content'] ?? null)) {
            $otazka = $sprava['content'];
        } elseif (($sprava['role'] ?? '') === 'assistant' && empty($sprava['tool_calls'])) {
            $predosla = (string) ($sprava['content'] ?? '');
        }
    }
    $posledna = end($spravy) ?: [];
    if (($posledna['role'] ?? '') === 'tool') {
        // výsledok nástroja musí nadväzovať na volanie z predošlej správy (ako skutočný Mistral)
        $volanie = $spravy[count($spravy) - 2] ?? [];
        if (($volanie['role'] ?? '') !== 'assistant' || ($volanie['tool_calls'][0]['id'] ?? '') !== ($posledna['tool_call_id'] ?? '')) {
            chyba(400, 'Tool call id was not found in the previous assistant message.');
        }
        $vystup(['content' => hotovo((string) ($posledna['content'] ?? ''))], 'stop');
    }
    limit429($otazka);
    $rozhodnutie = rozhodni($otazka, $predosla);
    if (isset($rozhodnutie['text'])) {
        $vystup(['content' => $rozhodnutie['text']], 'stop');
    }
    $vystup(['content' => '', 'tool_calls' => [['id' => 'callM1abc', 'type' => 'function', 'function' => [
        'name' => $rozhodnutie['nastroj'], 'arguments' => json_encode((object) $rozhodnutie['argumenty'], JSON_UNESCAPED_UNICODE),
    ]]]], 'tool_calls');
}

chyba(404, 'Neznáma cesta ' . $cesta);
