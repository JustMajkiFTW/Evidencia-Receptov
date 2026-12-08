<?php
/**
 * hladanie.php — test hľadania so skloňovaním a textu upozornenia na nákup (verzia 2.9).
 *
 * Bez databázy overí hladanie_zhoda() (includes/functions.php). S premennými
 * TEST_DB_HOST, TEST_DB_PORT, TEST_DB_USER, TEST_DB_PASS, TEST_DB_NAME overí aj
 * shopping_notify_text() na testovacej databáze — po sebe všetko uprace.
 *
 * Použitie: php testy/hladanie.php   (návratový kód 0 = všetko sedí)
 */

require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/ai.php';
require __DIR__ . '/../includes/letaky.php';
require __DIR__ . '/../includes/kucharky.php';
if (!function_exists('debug_log')) {
    function debug_log(string $message): void {} // je v includes/config.php, ktorý test nenačítava
}

$zlyhania = 0;
function over(bool $podmienka, string $popis, string $detail = ''): void
{
    global $zlyhania;
    if ($podmienka) {
        echo "  ✔ $popis\n";
    } else {
        $zlyhania++;
        echo "  ✘ $popis" . ($detail !== '' ? " — $detail" : '') . "\n";
    }
}

echo "Hľadanie so skloňovaním\n";
// [otázka, názov receptu, s preklepom?, má nájsť?]
$pripady = [
    ['kuraciu cigánsku', 'Kuracia cigánska', false, true],
    ['Kuraciu ciganskU', 'Kuracia cigánska', false, true],
    ['kuracej cigánskej', 'Kuracia cigánska', false, true],
    ['kurac', 'Kuracia cigánska', false, true],
    ['sviečkovú', 'Sviečková na smotane', false, true],
    ['halušky s bryndzou', 'Bryndzové halušky', false, true],
    ['gulášu', 'Hovädzí guláš', false, true],
    ['bábovku', 'Bábovka', false, true],
    ['pizzu', 'Pizza margherita', false, true],
    ['maku', 'Makový koláč', false, true],
    ['maku', 'Makaróny so syrom', false, false],
    ['sviečková', 'Kuracia cigánska', false, false],
    ['rezne', 'Vyprážaný rezeň', false, false],
    ['rezne', 'Vyprážaný rezeň', true, true],
    ['palaciniek', 'Palacinky', true, true],
    ['kuraciu ciganku', 'Kuracia cigánska', true, true],
    ['sviečková', 'Kuracia cigánska', true, false],
];
foreach ($pripady as [$otazka, $nazov, $podobne, $ocakavane]) {
    over(hladanie_zhoda($otazka, $nazov, $podobne) === $ocakavane,
        '„' . $otazka . '" ' . ($ocakavane ? 'nájde' : 'nenájde') . ' „' . $nazov . '"' . ($podobne ? ' (s preklepom)' : ''));
}

echo "\nUpozornenie na uvarený recept (3.4)\n";
$dnes = app_today();
$vcera = (new DateTime($dnes))->modify('-1 day')->format('Y-m-d');
$den = static fn(int $dni): string => (new DateTime($dnes))->modify("-$dni days")->format('Y-m-d');
$pripady = [
    [[$dnes, $den(35)], 'Mama uvaril(a) „Guláš" — naposledy pred mesiacom'],
    [[$dnes, $den(3)], 'Mama uvaril(a) „Guláš" — naposledy pred 3 dňami'],
    [[$dnes, $den(16)], 'Mama uvaril(a) „Guláš" — naposledy pred 2 týždňami'],
    [[$dnes, $den(200)], 'Mama uvaril(a) „Guláš" — naposledy pred 6 mesiacmi'],
    [[$dnes, $den(800)], 'Mama uvaril(a) „Guláš" — naposledy pred 2 rokmi'],
    [[$dnes, null], 'Mama uvaril(a) „Guláš" — prvýkrát'],
    [[$vcera, $den(8)], 'Mama včera uvaril(a) „Guláš" — naposledy pred týždňom'],
    [[$dnes, $dnes], null],          // v ten deň už zapísané
    [[$vcera, $dnes], null],         // zapísané neskoršie varenie
    [[$den(5), $den(40)], null],     // dopisovanie staršej histórie
];
foreach ($pripady as [[$datum, $predosle], $ocakavane]) {
    $text = made_notify_text('Mama', 'Guláš', $datum, $predosle);
    over($text === $ocakavane, ($ocakavane ?? 'bez upozornenia') . ' (' . $datum . ', predtým ' . ($predosle ?? 'nikdy') . ')', (string) $text);
}
over(made_notify_text('Ocko', 'Guláš', $dnes, null, 'AI asistenta') === 'Ocko uvaril(a) „Guláš" — prvýkrát (cez AI asistenta)',
    'Upozornenie povie, že varenie zapísal asistent');

echo "\nLetáky (3.6)\n";
$u = letaky_upozornenie_text(['obchod' => 'lidl', 'nazov' => 'Kuracia cigánska', 'suroviny' => [
    ['nazov' => 'Kuracie prsia'], ['nazov' => 'Paprika'], ['nazov' => 'Smotana na varenie']]]);
over($u['nadpis'] === 'Skús „Kuracia cigánska" 🛒' && $u['text'] === 'Kuracie prsia, paprika a smotana na varenie sú v akcii v Lidli. Ťukni a pridám ich do nákupu.',
    'Text upozornenia na recept z appky, na ktorý sú suroviny v akcii', $u['nadpis'] . ' / ' . $u['text']);
$u = letaky_upozornenie_text(['obchod' => 'billa', 'nazov' => 'Ratatouille', 'kucharka' => 'Babkina kuchárka', 'strana' => 45, 'suroviny' => [
    ['nazov' => 'Cuketa'], ['nazov' => 'Baklažán'], ['nazov' => 'Rajčiny'], ['nazov' => 'Cesnak'], ['nazov' => 'Cibuľa']]]);
over($u['text'] === 'Cuketa, baklažán, rajčiny, cesnak a ďalšie sú v akcii v Bille (Babkina kuchárka, str. 45). Ťukni a pridám ich do nákupu.',
    'Text upozornenia na recept z kuchárky (kniha a strana)', $u['text']);
// 3.14: alkohol v akciách — druh na začiatku názvu alebo surovina, celé slová („Ocot vínny" ani „Rumová aróma" nie sú alkohol)
over(letaky_je_alkohol('Pivo Zlatý Bažant 12 %') && letaky_je_alkohol('Frankovka modrá 0,75 l', 'Víno červené') && letaky_je_alkohol('Rum Božkov')
    && letaky_je_alkohol('Nealko pivo Birell') && letaky_je_alkohol('Likér vaječný Kalnas') && letaky_je_alkohol('Šampanské Hubert')
    && !letaky_je_alkohol('Ocot vínny', 'Ocot') && !letaky_je_alkohol('Rumová aróma Dr. Oetker') && !letaky_je_alkohol('Maslo 82 %', 'Maslo')
    && !letaky_je_alkohol('Pivný syr'), 'Akcia je alkohol (pivo, víno, liehoviny), ocot ani aróma nie');
over(letaky_dotaz_je_alkohol('alkohol') && letaky_dotaz_je_alkohol('Alkoholické nápoje') && letaky_dotaz_je_alkohol('liehoviny')
    && !letaky_dotaz_je_alkohol('pivo') && !letaky_dotaz_je_alkohol('maslo'), 'Dotaz „alkohol" znamená všetok alkohol, „pivo" len pivo');
over(letaky_kmen('kuracie') === 'kurac' && letaky_kmen('muka') === 'muk' && letaky_kmen('vajcia') === 'vajc',
    'Kmeň slova na hľadanie v kuchárkach', letaky_kmen('kuracie') . ' ' . letaky_kmen('muka'));
$strana = surovina_key('Ratatouille: 2 cukety, 1 baklažán, 500 g rajčín, 3 strúčiky cesnaku. Cuketu nakrájame…');
over(letaky_suroviny_na_strane($strana, ['Cuketa' => ['cuke'], 'Cesnak' => ['cesn'], 'Kuracie prsia' => ['kurac', 'prs'], 'Rajčiny' => ['rajci']])
    === ['Cuketa', 'Cesnak', 'Rajčiny'], 'Na strane kuchárky sa nájdu spomenuté suroviny (všetky slová suroviny)');
over(letaky_posledny_den(4, '2026-11-29') === '2026-11-26' && letaky_posledny_den(1, '2026-11-30') === '2026-11-30'
    && letaky_posledny_den(3, '2026-11-24') === '2026-11-18', 'Začiatok týždenného letáka (posledný štvrtok, pondelok, streda)');
over(letaky_je_overenie(403, '') && letaky_je_overenie(200, '<title>Just a moment...</title>') && !letaky_je_overenie(200, '<html>Leták</html>'),
    'Overenie „nie som robot" appka spozná (a neobchádza)');
$predajne = '<div class="m-flyer-tile " data-t-name="FlyerTile" data-subcategory="KDZ" data-offer-start-date="2026-11-26" '
    . 'data-download-url="https://assets.leaflets.schwarz/leaflets/pdfs/01a1/Kaufland-26-11-2026-02-12-2026-00.pdf" data-aa-detail="26.11.2026 - 02.12.2026_Kaufland"> '
    . '<a class="m-flyer-tile__link" href="https://leaflets.kaufland.com/sk-SK/SK_sk_KDZ_1020_SK48-LFT/ar/1020" data-aa-transfer></a></div>'
    . '<div class="m-flyer-tile " data-subcategory="Magazine1" data-offer-start-date="2026-10-05" data-download-url="https://assets.leaflets.schwarz/x/Kaufland-05-10-2026-31-12-2027-00.pdf">'
    . '<a class="m-flyer-tile__link" href="https://leaflets.kaufland.com/sk-SK/SK_sk_Magazine1_1020_SK40-OC15/ar/1020"></a></div>';
$kl = letaky_kaufland_dlazdice($predajne);
over(count($kl) === 1 && $kl[0]['kluc'] === 'SK_sk_KDZ_1020_SK48-LFT' && $kl[0]['adresa'] === 'https://leaflets.kaufland.com/sk-SK/SK_sk_KDZ_1020_SK48-LFT/ar/1020'
    && str_ends_with((string) $kl[0]['pdf'], 'Kaufland-26-11-2026-02-12-2026-00.pdf') && $kl[0]['platne_od'] === '2026-11-26' && $kl[0]['platne_do'] === '2026-12-02',
    'Kaufland z predajne.kaufland.sk: týždenný leták s PDF a prehliadačom (bez brožúr)', json_encode($kl, JSON_UNESCAPED_UNICODE));
$kauflandHtml = '<a href="/kaufland-vianoce-od-26-11-2026_27303/">V</a><a href="https://kaufland.akcneletaky.sk/kaufland-letak-od-26-11-2026-bratislava-trnava-nitra_27284/">BA</a>'
    . '<a href="/kaufland-letak-od-26-11-2026-kosice-presov-zilina_27282/">KE</a><a href="/kaufland-letak-od-26-11-2026-bratislava-trnava-nitra_27284/">BA</a>';
$kaufland = letaky_kaufland_z_html($kauflandHtml, 'bratislava');
over(count($kaufland) === 1 && $kaufland[0]['adresa'] === 'https://kaufland.akcneletaky.sk/kaufland-letak-od-26-11-2026-bratislava-trnava-nitra_27284/'
    && $kaufland[0]['platne_od'] === '2026-11-26' && $kaufland[0]['platne_do'] === '2026-12-02' && letaky_je_textova_stranka($kaufland[0]['adresa'])
    && count(letaky_kaufland_z_html($kauflandHtml, 'kosice')) === 1,
    'Kaufland z AkčnéLetáky.sk: len leták pre zvolený región (bez katalógu a vianočného)', json_encode($kaufland, JSON_UNESCAPED_UNICODE));
over(letaky_text_stranky('<style>x{}</style><div>Maslo 250 g</div><script>alert(1)</script><p>1,49&nbsp;€</p>') === "Maslo 250 g\n1,49 €",
    'Text stránky s letákom bez HTML pre AI', json_encode(letaky_text_stranky('<div>Maslo 250 g</div><p>1,49&nbsp;€</p>'), JSON_UNESCAPED_UNICODE));
over(letaky_tesco_pdf('<script>{"pdf":"https:\\/\\/digitalcontent.api.tesco.com\\/v2\\/media\\/x\\/2026_P39_SK_SM-CHM.pdf"}</script>'
        . '<a href="https://digitalcontent.api.tesco.com/v2/media/dotcom-hu/e07f/20261126060340251_2026_P39_SK_HM-CHM.pdf">Download</a>')
    === 'https://digitalcontent.api.tesco.com/v2/media/dotcom-hu/e07f/20261126060340251_2026_P39_SK_HM-CHM.pdf'
    && letaky_tesco_pdf('<p>bez pdf</p>') === null, 'PDF letáka Tesco zo stránky letáka (hypermarkety)');
$zoznam = '<a href="https://tesco.akcneletaky.sk/tesco-letak-od-25-11-2026_27272/">H</a><a href="/tesco-letak-od-25-11-2026-supermarkety_27273/">S</a>'
    . '<a href="/tesco-letak-od-18-11-2026_27200/">stary</a>';
$lidlZoznam = '<a href="/lidl-letak-od-30-11-2026_27302/">a</a><a href="/lidl-letak-od-23-11-2026_27264/">b</a><a href="/lidl-brozura-kralovstvo-hraciek-od-29-10-2026_27175/">c</a>';
over(letaky_akcneletaky_vyber('tesco', $zoznam, '2026-11-25') === 'https://tesco.akcneletaky.sk/tesco-letak-od-25-11-2026_27272/'
    && letaky_akcneletaky_vyber('lidl', $lidlZoznam, '2026-11-30') === 'https://lidl.akcneletaky.sk/lidl-letak-od-30-11-2026_27302/'
    && letaky_akcneletaky_vyber('lidl', $lidlZoznam, '2026-11-24') === 'https://lidl.akcneletaky.sk/lidl-letak-od-23-11-2026_27264/'
    && letaky_akcneletaky_vyber('lidl', $lidlZoznam, '2026-12-20') === null,
    'Leták na AkčnéLetáky.sk k dátumu letáka obchodu (Tesco hypermarkety, bez brožúr)');
$u = letaky_novy_text('lidl', [['platne_od' => '2026-11-30', 'platne_do' => '2026-12-06']]);
over($u['nadpis'] === 'Nový leták Lidl 🗞️' && $u['text'] === 'Leták od po 30. 11. do ne 6. 12. — ťukni a pozri si ho v appke.',
    'Upozornenie na nový leták', $u['nadpis'] . ' / ' . $u['text']);
over(letaky_akcie_zapnute() === (getenv('LETAKY_AKCIE') !== '0'), 'Čítanie akcií je zapnuté, LETAKY_AKCIE=0 ho vypne');
$useknute = '{"platne_od": "2026-11-26", "akcie": [{"produkt": "Maslo", "surovina": "Maslo", "cena": 1.49}, {"produkt": "Mlieko", "surovina": "Mlieko", "cena": 0.79}, {"produkt": "Vaj';
$ciastocne = letaky_json_ciastocny($useknute);
over(count($ciastocne['akcie'] ?? []) === 2 && ($ciastocne['akcie'][1]['produkt'] ?? '') === 'Mlieko' && letaky_json_ciastocny('bez json') === null,
    'Useknutá odpoveď AI (limit výstupu): ostanú celé akcie', json_encode($ciastocne, JSON_UNESCAPED_UNICODE));
over(letaky_datum('2026-12-06T00:00:00') === '2026-12-06' && letaky_datum('2026-02-31') === null && letaky_datum('') === null, 'Dátum z letáka');

if (getenv('TEST_DB_NAME')) {
    echo "\nUpozornenie na nákup\n";
    $port = getenv('TEST_DB_PORT') ?: '3306';
    $pdo = new PDO('mysql:host=' . (getenv('TEST_DB_HOST') ?: '127.0.0.1') . ';port=' . $port . ';dbname=' . getenv('TEST_DB_NAME') . ';charset=utf8mb4',
        getenv('TEST_DB_USER') ?: 'root', (string) getenv('TEST_DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $kto = 987654; // používateľ, ktorý v testovacej databáze nie je — riadky sa dajú bezpečne zmazať
    $pdo->prepare('INSERT INTO recipes (name, created_by) VALUES (?, ?)')->execute(['Kuracia cigánska (test nákupu)', $kto]);
    $receptId = (int) $pdo->lastInsertId();
    try {
        $u = shopping_notify_text($pdo, $kto, 'Majki', $receptId, null, 7);
        over(($u['text'] ?? '') === 'Majki pridal(a) do nákupu suroviny na „Kuracia cigánska (test nákupu)" (7)'
            && $u['tag'] === 'nakup-recept-' . $receptId, 'Recept v nákupe: názov receptu a počet surovín', json_encode($u, JSON_UNESCAPED_UNICODE));
        $u = shopping_notify_text($pdo, $kto, 'Majki', $receptId, null, 2, 'AI asistenta');
        over(str_ends_with($u['text'] ?? '', '(2) (cez AI asistenta)'), 'Cez asistenta je to v upozornení', json_encode($u, JSON_UNESCAPED_UNICODE));

        $u = shopping_notify_text($pdo, $kto, 'Majki', null, 'Zemiaky', 6, 'AI asistenta', 'Zemiakové placky');
        over(($u['text'] ?? '') === 'Majki pridal(a) do nákupu suroviny na „Zemiakové placky" (6) (cez AI asistenta)'
            && str_starts_with($u['tag'], 'nakup-jedlo-'), 'Suroviny z kuchárky: názov jedla, recept sa neukladá', json_encode($u, JSON_UNESCAPED_UNICODE));

        foreach (['Mlieko', 'Chlieb'] as $nazov) {
            shopping_add_item($pdo, $kto, null, $nazov, null, null, null);
        }
        $u = shopping_notify_text($pdo, $kto, 'Majki', null, 'Maslo');
        over(($u['text'] ?? '') === 'Majki pridal(a) do nákupu: Mlieko, Chlieb, Maslo' && $u['tag'] === 'nakup-polozky-' . $kto,
            'Viac položiek krátko po sebe je v jednom upozornení', json_encode($u, JSON_UNESCAPED_UNICODE));
        $u = shopping_notify_text($pdo, $kto, 'Majki', null, 'mlieko');
        over(($u['text'] ?? '') === 'Majki pridal(a) do nákupu: Mlieko, Chlieb', 'Rovnaká položka sa v upozornení nezopakuje', json_encode($u, JSON_UNESCAPED_UNICODE));
        $pdo->prepare('UPDATE nakupny_zoznam SET kupene = 1 WHERE pridal = ? AND kluc = ?')->execute([$kto, 'chlieb']);
        $pdo->prepare('UPDATE nakupny_zoznam SET created_at = NOW() - INTERVAL 1 HOUR WHERE pridal = ? AND kluc = ?')->execute([$kto, 'mlieko']);
        $u = shopping_notify_text($pdo, $kto, 'Majki', null, 'Maslo');
        over(($u['text'] ?? '') === 'Majki pridal(a) do nákupu: Maslo', 'Kúpené a staré položky v upozornení nie sú', json_encode($u, JSON_UNESCAPED_UNICODE));
        over(shopping_notify_text($pdo, $kto, 'Majki', null, '  ') === null && shopping_notify_text($pdo, $kto, 'Majki', 999999999, null) === null,
            'Bez položky alebo s neexistujúcim receptom sa nič nepošle');
    } finally {
        $pdo->prepare('DELETE FROM nakupny_zoznam WHERE pridal = ?')->execute([$kto]);
        $pdo->prepare('DELETE FROM recipes WHERE id = ?')->execute([$receptId]);
    }

    echo "\nNákup: množstvo (3.7)\n";
    $vzory = ['2 l mlieko' => ['mlieko', 2, 'l'], 'mlieko 2l' => ['mlieko', 2, 'l'], '500 g múky' => ['múky', 500, 'g'],
        'pol kila masla' => ['masla', 0.5, 'kg'], '3 citróny' => ['citróny', 3, null], '20 dkg šunky' => ['šunky', 200, 'g'],
        'vajcia 10 ks' => ['vajcia', 10, 'ks'], 'toaletný papier' => ['toaletný papier', null, null], '7up' => ['7up', null, null]];
    $zle = [];
    foreach ($vzory as $text => [$nazov, $mnozstvo, $jednotka]) {
        $r = shopping_rozpoznaj_mnozstvo($text);
        if ($r['nazov'] !== $nazov || $r['mnozstvo'] != $mnozstvo || $r['jednotka'] !== $jednotka) {
            $zle[$text] = $r;
        }
    }
    over(!$zle, 'Množstvo z textu položky („2 l mlieko", „mlieko 2l", „pol kila masla", „20 dkg šunky")', json_encode($zle, JSON_UNESCAPED_UNICODE));
    if (shopping_available($pdo)) {
        shopping_add_item($pdo, $kto, null, 'Test množstva', 2, 'ks', null);
        $id = (int) $pdo->query("SELECT id FROM nakupny_zoznam WHERE nazov = 'Test množstva' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $ok = shopping_nastav_mnozstvo($pdo, $id, 1.5, 'l');
        $riadok = $pdo->query('SELECT mnozstvo, jednotka FROM nakupny_zoznam WHERE id = ' . $id)->fetch(PDO::FETCH_ASSOC);
        $bez = shopping_nastav_mnozstvo($pdo, $id, null, null);
        $riadokBez = $pdo->query('SELECT mnozstvo, jednotka FROM nakupny_zoznam WHERE id = ' . $id)->fetch(PDO::FETCH_ASSOC);
        over($ok && (float) $riadok['mnozstvo'] === 1500.0 && $riadok['jednotka'] === 'ml' && $bez && $riadokBez['mnozstvo'] === null
            && !shopping_nastav_mnozstvo($pdo, $id, 2, 'vagón') && !shopping_nastav_mnozstvo($pdo, $id, -1, 'g'),
            'Úprava množstva v nákupe (1,5 l → 1500 ml, bez množstva; zlá jednotka alebo záporné číslo sa odmietne)', json_encode([$riadok, $riadokBez]));
        $pdo->prepare('DELETE FROM nakupny_zoznam WHERE id = ?')->execute([$id]);
    }

    echo "\nSprievodca appkou (3.7)\n";
    if (prehliadka_available($pdo)) {
        $pdo->prepare('INSERT INTO users (username, full_name) VALUES (?, ?)')->execute(['test-prehliadka-' . getmypid(), 'Test Prehliadka']);
        $novy = (int) $pdo->lastInsertId();
        try {
            $pred = prehliadka_ukazat($pdo, $novy);
            prehliadka_hotova($pdo, $novy);
            over($pred && !prehliadka_ukazat($pdo, $novy) && !prehliadka_ukazat($pdo, null),
                'Sprievodca sa ukáže novému používateľovi, kým ho neprejde, potom už nie');
            if (prehliadka_kapitoly_available($pdo)) {
                // 3.15: po častiach — odloženie, pokračovanie, najviac PREHLIADKA_PONUK_NAJVIAC ponúk
                $pdo->prepare('UPDATE users SET prehliadka_at = NULL WHERE id = ?')->execute([$novy]);
                $prvaPonuka = prehliadka_stav($pdo, $novy, 'ponuknuta', '');
                $poCasti = prehliadka_stav($pdo, $novy, 'priebeh', 'recept,xyz,hladanie,recept');
                $poZavreti = prehliadka_stav($pdo, $novy, 'zatvorena', 'hladanie,recept');
                over($prvaPonuka && $poCasti && $poZavreti && prehliadka_kapitoly($pdo, $novy) === ['hladanie', 'recept'],
                    'Sprievodca: Stačilo / Teraz nie ho len odloží a prejdené časti ostanú (neznáme a dvojité preč)',
                    json_encode(prehliadka_kapitoly($pdo, $novy)));
                $ponuky = [];
                for ($i = 2; $i <= PREHLIADKA_PONUK_NAJVIAC; $i++) {
                    $ponuky[] = prehliadka_stav($pdo, $novy, 'ponuknuta', 'hladanie,recept');
                }
                over(!end($ponuky) && !prehliadka_ukazat($pdo, $novy) && prehliadka_kapitoly($pdo, $novy) === ['hladanie', 'recept'],
                    'Sprievodca sa sám ponúkne najviac ' . PREHLIADKA_PONUK_NAJVIAC . '×, časti si pamätá aj potom', json_encode($ponuky));
                $pdo->prepare('UPDATE users SET prehliadka_at = NULL, prehliadka_ponuky = 0 WHERE id = ?')->execute([$novy]);
                over(!prehliadka_stav($pdo, $novy, 'hotova', implode(',', PREHLIADKA_KAPITOLY)) && !prehliadka_ukazat($pdo, $novy)
                    && prehliadka_kapitoly($pdo, $novy) === PREHLIADKA_KAPITOLY, 'Sprievodca: po všetkých častiach sa už sám neukáže');
                if (prehliadka_novinky_available($pdo)) {
                    // 3.17: po celom sprievodcovi videl aktuálny obsah, novinky ho zapíšu tiež; rady len známe a raz
                    $poCelom = prehliadka_novinky($pdo, $novy)['verzia'];
                    $pdo->prepare('UPDATE users SET prehliadka_verzia = NULL WHERE id = ?')->execute([$novy]);
                    prehliadka_stav($pdo, $novy, 'novinky', implode(',', PREHLIADKA_KAPITOLY));
                    prehliadka_rada($pdo, $novy, 'nakup');
                    prehliadka_rada($pdo, $novy, 'nakup');
                    prehliadka_rada($pdo, $novy, 'xyz');
                    prehliadka_rada($pdo, $novy, 'letaky');
                    $stav = prehliadka_novinky($pdo, $novy);
                    over($poCelom === PREHLIADKA_OBSAH && $stav['novinky'] && $stav['verzia'] === PREHLIADKA_OBSAH
                        && $stav['rady'] === ['nakup', 'letaky'], 'Sprievodca: videná verzia (novinky) a rady pri prvom otvorení okna', json_encode([$poCelom, $stav]));
                } else {
                    over(prehliadka_novinky($pdo, $novy)['novinky'] === false, 'Bez migrácie 3.17 sa novinky a rady neukazujú (appka beží ďalej)');
                }
            } else {
                over(prehliadka_kapitoly($pdo, $novy) === [], 'Bez migrácie 3.15 sprievodca nemá prejdené časti (appka beží ďalej)');
            }
        } finally {
            $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$novy]);
        }
    } else {
        over(!prehliadka_ukazat($pdo, $kto), 'Bez migrácie 3.7 sa sprievodca sám neukáže (appka beží ďalej)');
    }

    if (letaky_available($pdo) && kucharky_available($pdo)) {
        echo "\nTip „suroviny sú v akcii\" (letáky + kuchárky, 3.6)\n";
        putenv('LETAKY_AKCIE=1');
        putenv('RECEPTY_WEBY_PRIAMO=0'); // 3.12: tipy z webov len z falošnej AI, nie zo skutočných webov
        putenv('GEMINI_API_KEY'); // najprv bez AI: len recepty z appky
        $suroviny = [];
        $noveSuroviny = [];
        foreach (['Cuketa', 'Baklažán', 'Rajčiny', 'Cesnak'] as $nazov) {
            $najdi = $pdo->prepare('SELECT id FROM suroviny WHERE kluc = ?');
            $najdi->execute([surovina_key($nazov)]);
            $id = (int) $najdi->fetchColumn();
            if ($id === 0) {
                $pdo->prepare('INSERT INTO suroviny (nazov, kluc) VALUES (?, ?)')->execute([$nazov, surovina_key($nazov)]);
                $id = (int) $pdo->lastInsertId();
                $noveSuroviny[] = $id;
            }
            $suroviny[$nazov] = $id;
        }
        $pdo->prepare('INSERT INTO recipes (name, created_by, category) VALUES (?, ?, ?)')->execute(['Zeleninové rizoto (test tipu)', $kto, 'Hlavné jedlá']);
        $receptTip = (int) $pdo->lastInsertId();
        // 3.7: dezert s tými istými surovinami v akcii — do tipu na obed nesmie ísť
        $pdo->prepare('INSERT INTO recipes (name, created_by, category) VALUES (?, ?, ?)')->execute(['Cuketový koláč (test tipu)', $kto, 'Dezerty']);
        $receptDezert = (int) $pdo->lastInsertId();
        foreach (['Cuketa' => 1, 'Baklažán' => 1, 'Rajčiny' => 300] as $nazov => $mnozstvo) {
            $pdo->prepare('INSERT INTO recept_suroviny (recept_id, surovina_id, mnozstvo, jednotka) VALUES (?, ?, ?, ?)')
                ->execute([$receptTip, $suroviny[$nazov], $mnozstvo, $nazov === 'Rajčiny' ? 'g' : 'ks']);
        }
        foreach (['Cuketa' => 2, 'Baklažán' => 1, 'Rajčiny' => 100] as $nazov => $mnozstvo) {
            $pdo->prepare('INSERT INTO recept_suroviny (recept_id, surovina_id, mnozstvo, jednotka) VALUES (?, ?, ?, ?)')
                ->execute([$receptDezert, $suroviny[$nazov], $mnozstvo, $nazov === 'Rajčiny' ? 'g' : 'ks']);
        }
        $pdo->query("DELETE FROM letaky WHERE obchod = 'billa'");
        $pdo->query("DELETE FROM letaky_tipy WHERE obchod = 'billa'");
        $pdo->prepare('INSERT INTO letaky (obchod, kluc, nazov, adresa, platne_od, platne_do, stav) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute(['billa', 'test-tip', 'Leták Billa (test)', 'https://www.billa.sk/', app_today(), letaky_plus_dni(app_today(), 6), 'ok']);
        $letakId = (int) $pdo->lastInsertId();
        foreach (['Cuketa' => 0.99, 'Baklažán' => 1.29, 'Rajčiny' => 1.49, 'Cesnak' => 0.69] as $nazov => $cena) {
            $pdo->prepare('INSERT INTO letaky_akcie (letak_id, obchod, produkt, surovina_id, cena) VALUES (?, ?, ?, ?, ?)')
                ->execute([$letakId, 'billa', $nazov . ' (Billa)', $suroviny[$nazov], $cena]);
        }
        // 3.14: alkohol v akciách má príznak alkohol (hľadanie „alkohol"), ocot nie — potom preč, aby neovplyvnil tipy
        $vlozAkciu = $pdo->prepare('INSERT INTO letaky_akcie (letak_id, obchod, produkt, surovina_id, cena) VALUES (?, ?, ?, NULL, ?)');
        $vlozAkciu->execute([$letakId, 'billa', 'Pivo Zlatý Bažant 12 % (test)', 0.79]);
        $vlozAkciu->execute([$letakId, 'billa', 'Ocot vínny (test)', 0.59]);
        $priznak = array_column(array_filter(letaky_aktualne_akcie($pdo, 'billa'), static fn($a) => str_ends_with($a['produkt'], '(test)')), 'alkohol', 'produkt');
        over(($priznak['Pivo Zlatý Bažant 12 % (test)'] ?? null) === true && ($priznak['Ocot vínny (test)'] ?? null) === false,
            'Akcie z databázy majú príznak alkohol (pivo áno, ocot vínny nie)', json_encode($priznak, JSON_UNESCAPED_UNICODE));
        $pdo->prepare("DELETE FROM letaky_akcie WHERE letak_id = ? AND produkt LIKE '%(test)'")->execute([$letakId]);
        $pdo->prepare("INSERT INTO kucharky (subor, nazov, pocet_stran, stav) VALUES (?, ?, 1, 'ok')")
            ->execute(['test-tip-' . getmypid() . '.pdf', 'Testovacia zeleninová kuchárka']);
        $kucharkaId = (int) $pdo->lastInsertId();
        $textStrany = "Ratatouille\nPotrebujeme: 2 cukety, 1 baklažán, 500 g rajčín, 3 strúčiky cesnaku, olivový olej.\nZeleninu nakrájame a dusíme.";
        $pdo->prepare('INSERT INTO kucharky_strany (kucharka_id, strana, text, kluc) VALUES (?, 7, ?, ?)')
            ->execute([$kucharkaId, $textStrany, surovina_key($textStrany)]);
        $server = null;
        @unlink(letaky_uvod_subor('billa')); // tip na úvod z minulých behov
        try {
            $tipDnes = letaky_tip_na_dnes($pdo);
            over(($tipDnes['druh'] ?? '') === 'recept' && letaky_uvod_tip_kucharky(letaky_aktualne_akcie($pdo), 'billa') === null
                && letaky_uvod_chybaju_kucharky($pdo, letaky_aktualne_akcie($pdo)) === [],
                'Bez AI: tip na recept z appky, tipy z kuchárok sa nepripravujú', json_encode($tipDnes, JSON_UNESCAPED_UNICODE));
            $odoslane = letaky_upozorni($pdo, 'billa', false);
            $tipy = letaky_tipy_aktualne($pdo, $kto);
            $tip = array_values(array_filter($tipy, static fn($t) => $t['obchod'] === 'billa'))[0] ?? null;
            over(count($odoslane) === 1 && ($tip['recept_id'] ?? 0) === $receptTip && count($tip['suroviny'] ?? []) === 3
                && ($tip['suroviny'][2]['mnozstvo'] ?? 0) == 300 && ($tip['suroviny'][2]['cena'] ?? 0) == 1.49 && ($tip['pridane'] ?? true) === false,
                'Bez AI: tip na recept z appky s 3 surovinami v akcii (množstvo z receptu, cena z letáka)', json_encode($tip, JSON_UNESCAPED_UNICODE));
            over(letaky_upozorni($pdo, 'billa', false) === [], 'Druhý tip pre ten istý obchod v ten týždeň nepríde');
            $strany = letaky_kucharky_v_akcii($pdo, 'billa', letaky_aktualne_akcie($pdo));
            over(count($strany) >= 1 && (int) $strany[0]['kucharka_id'] === $kucharkaId && (int) $strany[0]['strana'] === 7 && count($strany[0]['najdene']) === 4,
                'V kuchárke sa nájde strana so 4 surovinami v akcii v Bille', json_encode(array_map(static fn($r) => [$r['nazov'], $r['strana'], $r['najdene']], $strany), JSON_UNESCAPED_UNICODE));

            $r = letaky_tip_do_nakupu($pdo, $kto, 'Majki', (int) $tip['id']);
            $vNakupe = $pdo->prepare('SELECT nazov, mnozstvo, jednotka, zdroj FROM nakupny_zoznam WHERE pridal = ? AND kupene = 0 ORDER BY id');
            $vNakupe->execute([$kto]);
            $polozky = $vNakupe->fetchAll(PDO::FETCH_ASSOC);
            over(($r['success'] ?? false) && ($r['pridane'] ?? 0) === 3 && count($polozky) === 3 && $polozky[0]['zdroj'] === 'Zeleninové rizoto (test tipu)'
                && str_starts_with((string) ($r['message'] ?? ''), 'Do nákupu (Billa): cuketa, baklažán a rajčiny'),
                'Ťuknutie na tip pridá suroviny v akcii do nákupu (aj s názvom receptu)', json_encode([$r, $polozky], JSON_UNESCAPED_UNICODE));
            $r = letaky_tip_do_nakupu($pdo, $kto, 'Majki', (int) $tip['id']);
            $vNakupe->execute([$kto]);
            over(($r['uz_bolo'] ?? false) === true && count($vNakupe->fetchAll()) === 3, 'Druhé ťuknutie suroviny nepridá znova', json_encode($r, JSON_UNESCAPED_UNICODE));
            over((array_column(letaky_tipy_aktualne($pdo, $kto), null, 'id')[$tip['id']]['pridane'] ?? false) === true, 'Tip vie, že ho už mám v nákupe');
            over((letaky_tip_do_nakupu($pdo, $kto, 'Majki', 999999999)['success'] ?? true) === false, 'Neexistujúci tip sa odmietne');
            $pdo->prepare('DELETE FROM nakupny_zoznam WHERE pridal = ?')->execute([$kto]);
            $r = letaky_recept_do_nakupu($pdo, $kto, 'Majki', $receptTip, 'billa');
            over(($r['success'] ?? false) && ($r['pridane'] ?? 0) === 3, 'Recept zo zoznamu „na ktoré je akcia": suroviny v akcii do nákupu', json_encode($r, JSON_UNESCAPED_UNICODE));
            over((letaky_recept_do_nakupu($pdo, $kto, 'Majki', $receptTip, 'lidl')['success'] ?? true) === false, 'V obchode bez akcie na recept sa nič nepridá');

            // S AI (falošná služba): recept z kuchárky má viac surovín v akcii (4) než recept z appky (3) → vyhrá kuchárka
            $port = 8790 + getmypid() % 100;
            $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/falosna-ai.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $rury);
            for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
                usleep(100000);
            }
            putenv('GEMINI_API_KEY=testovaci-kluc');
            putenv('AI_ADRESA_GEMINI=http://127.0.0.1:' . $port . '/gemini');
            putenv('AI_PORADIE=gemini');
            putenv('AI_MODEL_GEMINI=gemini-zaloha');
            $pdo->query("DELETE FROM letaky_tipy WHERE obchod = 'billa'");
            array_map('unlink', glob(letaky_cache_priecinok() . '/tip-billa-*') ?: []); // značky „AI nič nevybrala" z minulých behov
            $odoslane = letaky_upozorni($pdo, 'billa', false);
            $tip = array_values(array_filter(letaky_tipy_aktualne($pdo, $kto), static fn($t) => $t['obchod'] === 'billa'))[0] ?? null;
            $podlaNazvu = array_column($tip['suroviny'] ?? [], null, 'nazov');
            over(($tip['nazov'] ?? '') === 'Ratatouille' && array_key_exists('recept_id', $tip ?? []) && $tip['recept_id'] === null && ($tip['kucharka'] ?? '') === 'Testovacia zeleninová kuchárka'
                && ($tip['strana'] ?? 0) === 7 && count($podlaNazvu) === 4 && ($podlaNazvu['Cesnak']['jednotka'] ?? '') === 'strúčik'
                && ($podlaNazvu['Rajčiny']['mnozstvo'] ?? 0) == 500 && !isset($podlaNazvu['Olivový olej'])
                && str_contains($odoslane[0] ?? '', '(Testovacia zeleninová kuchárka, str. 7)'),
                'S AI: tip z kuchárky (názov, kniha, strana, suroviny v akcii s množstvom; olej v akcii nie je)', json_encode([$odoslane, $tip], JSON_UNESCAPED_UNICODE));
            $r = letaky_tip_do_nakupu($pdo, $kto, 'Majki', (int) ($tip['id'] ?? 0));
            $vNakupe->execute([$kto]);
            $polozky = array_column($vNakupe->fetchAll(PDO::FETCH_ASSOC), null, 'nazov');
            over(($r['pridane'] ?? 0) === 4 && isset($polozky['Cesnak']) && ($polozky['Cesnak']['zdroj'] ?? '') === 'Ratatouille',
                'Tip z kuchárky pridá do nákupu 4 suroviny (zdroj = názov jedla)', json_encode([$r, $polozky], JSON_UNESCAPED_UNICODE));

            // Tip na recept na úvode (3.7): zásoba z appky aj z kuchárok, pri každom otvorení iný
            $akcieBilla = letaky_aktualne_akcie($pdo);
            $zKucharky = letaky_uvod_tipy_kucharky($akcieBilla, 'billa');
            over(array_column($zKucharky, 'nazov') === ['Ratatouille'] && !in_array('billa', letaky_uvod_chybaju_kucharky($pdo, $akcieBilla), true),
                'Tipy z kuchárok z týždenného upozornenia sa uložia aj pre úvod (recept s 2 surovinami v akcii sa zahodí)', json_encode($zKucharky, JSON_UNESCAPED_UNICODE));
            $zasoba = array_column(letaky_uvod_zasoba($pdo, $akcieBilla), null, 'nazov');
            $kuch = $zasoba['Ratatouille'] ?? [];
            over(!isset($zasoba['Cuketový koláč (test tipu)']) && letaky_uvod_obedova_kategoria('Hlavné jedlá') && letaky_uvod_obedova_kategoria('Fit')
                && !letaky_uvod_obedova_kategoria('Raňajky') && !letaky_uvod_obedova_kategoria('Rýchlovky') && !letaky_uvod_obedova_kategoria(null),
                'Tip na obed z appky len z Hlavných jedál a Fit (dezert s tými istými akciami nie)', json_encode(array_keys($zasoba), JSON_UNESCAPED_UNICODE));
            over(($zasoba['Zeleninové rizoto (test tipu)']['druh'] ?? '') === 'recept' && ($kuch['druh'] ?? '') === 'kucharka'
                && ($kuch['kucharka'] ?? '') === 'Testovacia zeleninová kuchárka' && ($kuch['strana'] ?? 0) === 7 && count($kuch['suroviny'] ?? []) === 4
                && ($kuch['suroviny'][0]['cena'] ?? null) !== null,
                'Zásoba tipov: recept z appky aj z kuchárky (kniha, strana, suroviny s cenou)', json_encode($zasoba, JSON_UNESCAPED_UNICODE));
            // 3.10: poradie zdrojov — weby, potom kuchárky, až potom appka. Tu z webov nič nie je, je jeden tip z kuchárky:
            // ukáže sa vždy on (aj keď bol minule). Recepty z appky prídu na rad až bez kuchárok.
            $videne = [];
            $minule = null;
            for ($i = 0; $i < 10; $i++) {
                $t = letaky_tip_na_dnes($pdo, $akcieBilla, $minule);
                $videne[$t['druh'] ?? '-'] = true;
                $minule = $t['kluc'] ?? null;
            }
            over(array_keys($videne) === ['kucharka'], 'Tip na obed najprv z kuchárky, keď z webov nič nie je (recept z appky až potom)', json_encode(array_keys($videne)));
            $opakovane = 0;
            $videne = [];
            $minule = null;
            $bezKucharok = array_values(array_filter(letaky_uvod_zasoba($pdo, $akcieBilla), static fn($t) => $t['druh'] !== 'kucharka'));
            for ($i = 0; $i < 30; $i++) {
                $t = letaky_tip_zo_zasoby($bezKucharok, $minule);
                $opakovane += count($bezKucharok) > 1 && ($t['kluc'] ?? '') === $minule ? 1 : 0;
                $videne[$t['druh'] ?? '-'] = true;
                $minule = $t['kluc'] ?? null;
            }
            over($opakovane === 0 && array_keys($videne) === ['recept'],
                'Bez kuchárok tip z appky, pri každom otvorení iný (nikdy dvakrát ten istý za sebou)', json_encode([$opakovane, array_keys($videne)]));
            @unlink(letaky_uvod_subor('billa'));
            over(in_array('billa', letaky_uvod_chybaju_kucharky($pdo, $akcieBilla), true) && letaky_uvod_priprav($pdo) >= 1
                && (letaky_uvod_tip_kucharky($akcieBilla, 'billa')['nazov'] ?? '') === 'Ratatouille'
                && !in_array('billa', letaky_uvod_chybaju_kucharky($pdo, $akcieBilla), true),
                'Chýbajúce tipy z kuchárok sa pripravia na pozadí (AI) a druhýkrát sa už nepýta');
            over(letaky_uvod_tip_kucharky(array_slice($akcieBilla, 1), 'billa') === null,
                'Po zmene akcií (nový leták) staré tipy z kuchárok neplatia');
            $pdo->prepare('DELETE FROM nakupny_zoznam WHERE pridal = ?')->execute([$kto]);
            $r = letaky_kucharka_do_nakupu($pdo, $kto, 'Majki', 'billa', 'Ratatouille');
            $vNakupe->execute([$kto]);
            $polozky = array_column($vNakupe->fetchAll(PDO::FETCH_ASSOC), null, 'nazov');
            over(($r['success'] ?? false) && ($r['pridane'] ?? 0) === 4 && ($polozky['Rajčiny']['zdroj'] ?? '') === 'Ratatouille'
                && ($polozky['Rajčiny']['mnozstvo'] ?? 0) == 500 && (letaky_kucharka_do_nakupu($pdo, $kto, 'Majki', 'lidl')['success'] ?? true) === false,
                'Do nákupu pri tipe z kuchárky na úvode pridá 4 suroviny, obchod bez tipu odmietne', json_encode([$r, $polozky], JSON_UNESCAPED_UNICODE));
            $presna = kucharky_strana($pdo, 'zeleninova kucharka', 7);
            over(($presna['kniha'] ?? '') === 'Testovacia zeleninová kuchárka' && str_contains($presna['text'] ?? '', 'Ratatouille')
                && kucharky_strana($pdo, 'Testovacia zeleninová kuchárka', 8) === null && kucharky_strana($pdo, 'Neexistujúca kniha', 7) === null,
                'Strana kuchárky podľa názvu knihy (aj časť názvu bez diakritiky) a čísla strany', json_encode($presna, JSON_UNESCAPED_UNICODE));
        } finally {
            if ($server) {
                proc_terminate($server);
            }
            @unlink(letaky_uvod_subor('billa'));
            $pdo->prepare('DELETE FROM nakupny_zoznam WHERE pridal = ?')->execute([$kto]);
            $pdo->query("DELETE FROM letaky_tipy WHERE obchod = 'billa'");
            $pdo->prepare('DELETE FROM letaky WHERE id = ?')->execute([$letakId]);
            $pdo->prepare('DELETE FROM kucharky WHERE id = ?')->execute([$kucharkaId]);
            $pdo->prepare('DELETE FROM recipes WHERE id = ?')->execute([$receptTip]);
            $pdo->prepare('DELETE FROM recipes WHERE id = ?')->execute([$receptDezert]);
            foreach ($noveSuroviny as $id) {
                $pdo->prepare('DELETE FROM suroviny WHERE id = ?')->execute([$id]);
            }
        }
    }
}

exit($zlyhania > 0 ? 1 : 0);
