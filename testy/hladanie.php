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
    ['surovina' => 'Kuracie prsia'], ['surovina' => 'Paprika'], ['surovina' => 'Smotana na varenie']]]);
over($u['nadpis'] === 'V akcii v Lidli 🛒' && $u['text'] === 'Kuracie prsia, paprika a smotana na varenie — čo tak uvariť „Kuracia cigánska"?',
    'Text upozornenia na recept, na ktorý sú suroviny v akcii', $u['nadpis'] . ' / ' . $u['text']);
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
}

exit($zlyhania > 0 ? 1 : 0);
