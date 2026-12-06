<?php
/**
 * weby.php — test receptov z kuchárskych webov (verzia 3.9), bez siete a bez databázy.
 *
 * Overí: ktoré adresy appka otvorí (len Varecha.sk, Recepty.sk, Dobrú chuť), čistenie adries,
 * pravidlá robots.txt, čítanie receptu zo stránky (schema.org Recipe v JSON-LD), kmene slov
 * a párovanie surovín v akcii na riadky surovín receptu (aj v inom páde, s množstvom),
 * text upozornenia na tip z webu a že bez kľúča k AI sa na weboch nič nehľadá.
 *
 * Použitie: php testy/weby.php   (návratový kód 0 = všetko sedí)
 */

if (!defined('APP_HOST')) {
    define('APP_HOST', 'localhost');
}
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/ai.php';
require __DIR__ . '/../includes/mcp.php';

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

echo "Adresy\n";
over(weby_web_z_adresy('https://varecha.pravda.sk/recepty/kuraci-perkelt/12345-recept.html') === 'varecha'
    && weby_web_z_adresy('https://www.recepty.sk/recept/gulas') === 'receptysk'
    && weby_web_z_adresy('https://dobruchut.aktuality.sk/recept/123/rezne/') === 'dobruchut', 'Rozozná Varecha.sk, Recepty.sk a Dobrú chuť');
over(weby_web_z_adresy('https://varecha.pravda.sk.zly-web.sk/recept') === null && weby_web_z_adresy('https://zly-web.sk/varecha.pravda.sk/') === null
    && weby_web_z_adresy('javascript:alert(1)') === null && weby_web_z_adresy('ftp://varecha.pravda.sk/x') === null
    && weby_web_z_adresy('https://www.aktuality.sk/clanok/') === null, 'Iné weby a čudné adresy neotvorí');
over(weby_cista_adresa('http://Varecha.pravda.sk/recepty/x/?utm_source=fb&fbclid=1&strana=2#komentare') === 'https://varecha.pravda.sk/recepty/x/?strana=2',
    'Adresa bez sledovacích parametrov a kotvy, vždy https', weby_cista_adresa('http://Varecha.pravda.sk/recepty/x/?utm_source=fb&fbclid=1&strana=2#komentare'));

echo "robots.txt\n";
$robots = "# komentár\nUser-agent: GPTBot\nUser-agent: ClaudeBot\nDisallow: /\n\nUser-agent: *\nDisallow: /export/\nDisallow: /pages/\nDisallow: /*?print\nAllow: /pages/verejne/\n\nUser-agent: Bingbot\nCrawl-delay: 5\n";
$p = weby_robots_pravidla($robots);
over(weby_robots_dovoli($p, '/recepty/kuraci-perkelt/12345-recept.html'), 'Recept dovolený (skupina *, nie GPTBot)');
over(!weby_robots_dovoli($p, '/export/recepty.xml') && !weby_robots_dovoli($p, '/pages/x') && !weby_robots_dovoli($p, '/recept/1?print=1'),
    'Zakázané cesty (aj so *) appka neotvorí');
over(weby_robots_dovoli($p, '/pages/verejne/a'), 'Dlhší Allow má prednosť pred Disallow');
over(weby_robots_dovoli(weby_robots_pravidla(''), '/hocico') && !weby_robots_dovoli(weby_robots_pravidla("User-agent: *\nDisallow: /"), '/recept'),
    'Bez robots.txt je dovolené všetko, „Disallow: /" zakáže všetko');
over(!weby_robots_dovoli(weby_robots_pravidla("User-agent: *\nAllow: /\n\nUser-agent: EvidenciaReceptov\nDisallow: /recepty/"), '/recepty/a'),
    'Vlastná skupina pre appku (EvidenciaReceptov) má prednosť pred *');

echo "Recept zo stránky (JSON-LD)\n";
$html = <<<'HTML'
<html><head><title>Kurací perkelt | Varecha.sk</title>
<script type="application/ld+json">{"@context":"https://schema.org","@type":"BreadcrumbList","itemListElement":[]}</script>
<script type="application/ld+json">
{"@context":"https://schema.org","@graph":[{"@type":"WebPage","name":"x"},{"@type":["Recipe"],"name":"Kurací perkelt &amp; ryža",
 "author":[{"@type":"Person","name":"Janka123"}],"recipeYield":"4 porcie","totalTime":"PT1H15M",
 "recipeIngredient":["500 g kuracích pŕs","2 ks červenej papriky","1 cibuľa","200 ml smotany na varenie","200 g ryže","soľ"],
 "recipeInstructions":[{"@type":"HowToSection","name":"Mäso","itemListElement":[{"@type":"HowToStep","text":"Mäso nakrájame.<br>Osolíme."}]},
   {"@type":"HowToStep","text":"Dusíme 30 minút."},"Podávame s ryžou."]}]}
</script></head><body><p>text</p></body></html>
HTML;
$r = weby_recept_z_html($html);
over($r !== null && $r['nazov'] === 'Kurací perkelt & ryža' && $r['autor'] === 'Janka123', 'Názov a autor z @graph', json_encode($r, JSON_UNESCAPED_UNICODE));
over($r !== null && count($r['suroviny']) === 6 && $r['suroviny'][0] === '500 g kuracích pŕs', 'Suroviny (6 riadkov)');
over($r !== null && $r['postup'] === ["Mäso nakrájame.\nOsolíme.", 'Dusíme 30 minút.', 'Podávame s ryžou.'], 'Postup zo sekcií, krokov aj textu', json_encode($r['postup'] ?? null, JSON_UNESCAPED_UNICODE));
over($r !== null && $r['porcie'] === 4 && $r['cas'] === 75, 'Porcie a čas (PT1H15M = 75 min)');
over(weby_recept_z_html('<html><script type="application/ld+json">{"@type":"Article","name":"x"}</script></html>') === null
    && weby_recept_z_html('<html><body>Bez údajov</body></html>') === null, 'Stránka bez receptu v údajoch → null');
over(weby_kroky("1. Krok\n\n2. Krok") === ['1. Krok', '2. Krok'] && weby_minuty('PT45M') === 45 && weby_minuty('P1D') === 1440 && weby_minuty('asi hodinu') === null,
    'Postup ako text a trvanie ISO 8601');
over(!str_contains(weby_text_stranky('<header>Menu</header><script>var x=1;</script><p>Suroviny:</p><ul><li>mlieko</li></ul>'), 'Menu')
    && str_contains(weby_text_stranky('<p>Suroviny:</p><ul><li>mlieko</li></ul>'), "Suroviny:\nmlieko"), 'Text stránky bez skriptov a hlavičky');

echo "Suroviny v akcii\n";
over(weby_kmen('prsia') === 'prs' && weby_kmen('prs') === 'prs' && weby_kmen('kuracich') === 'kurac' && weby_kmen('kuracie') === 'kurac'
    && weby_kmen('papriky') === 'paprik' && weby_kmen('paprika') === 'paprik', 'Kmene slov bez pádovej koncovky');
over(weby_kmen('maslo') !== weby_kmen('maso') && weby_kmen('ryza') === 'ryz' && weby_kmen('syr') === 'syr', 'Maslo ≠ mäso, krátke slová ostanú');
$akcia = static fn(string $s, int $id, float $cena): array => ['surovina' => $s, 'surovina_id' => $id, 'produkt' => $s . ' v akcii', 'cena' => $cena,
    'povodna_cena' => $cena + 1, 'podmienka' => null];
$vAkcii = ['Kuracie prsia' => $akcia('Kuracie prsia', 1, 5.99), 'Paprika' => $akcia('Paprika', 2, 0.99), 'Smotana na varenie' => $akcia('Smotana na varenie', 3, 0.79),
    'Ryža' => $akcia('Ryža', 4, 1.29), 'Maslo' => $akcia('Maslo', 5, 1.99), 'Kuracie stehná' => $akcia('Kuracie stehná', 6, 3.49)];
$najdene = weby_suroviny_v_akcii($r['suroviny'] ?? [], $vAkcii);
$mena = array_column($najdene, 'nazov');
over($mena === ['Kuracie prsia', 'Paprika', 'Smotana na varenie', 'Ryža'], 'Nájde 4 suroviny v inom páde, maslo ani stehná nie', json_encode($mena, JSON_UNESCAPED_UNICODE));
over(($najdene[0]['mnozstvo'] ?? null) === 500.0 && ($najdene[0]['jednotka'] ?? null) === 'g' && ($najdene[2]['mnozstvo'] ?? null) === 200.0
    && ($najdene[2]['jednotka'] ?? null) === 'ml' && ($najdene[0]['cena'] ?? null) === 5.99 && ($najdene[0]['surovina_id'] ?? null) === 1,
    'Množstvo a jednotka z riadku, cena a surovina z akcie', json_encode($najdene[0] ?? null, JSON_UNESCAPED_UNICODE));
over(weby_suroviny_v_akcii(['200 g bravčového mäsa'], ['Maslo' => $akcia('Maslo', 5, 1.99)]) === [], 'Mäso sa nezamení s maslom');
$akcie = [['obchod' => 'lidl', 'surovina' => 'Maslo'] + $akcia('Maslo', 5, 1.99), ['obchod' => 'lidl', 'surovina' => 'Maslo'] + $akcia('Maslo', 5, 1.49),
    ['obchod' => 'tesco', 'surovina' => 'Ryža'] + $akcia('Ryža', 4, 1.29), ['obchod' => 'lidl', 'surovina' => 'Soľ'] + $akcia('Soľ', 9, 0.3)];
$lidl = letaky_v_akcii_v_obchode($akcie, 'lidl');
over(array_keys($lidl) === ['Maslo'] && $lidl['Maslo']['cena'] === 1.49, 'Suroviny v akcii v obchode: najlacnejšia akcia, soľ sa neráta');

echo "Upozornenie a vypnutie\n";
$u = letaky_upozornenie_text(['obchod' => 'lidl', 'nazov' => 'Kurací perkelt', 'web' => 'varecha', 'suroviny' => array_slice($najdene, 0, 3)]);
over(str_contains($u['text'], 'recept z Varecha.sk') && str_contains($u['nadpis'], 'Kurací perkelt'), 'Upozornenie na tip týždňa uvedie web', $u['text']);
putenv('ANTHROPIC_API_KEY=');
putenv('GEMINI_API_KEY=');
over(!weby_zapnute() && weby_hladaj('Nájdi recepty: guláš') === [] && weby_tipy_pre_obchod('lidl', []) === [], 'Bez kľúča Claude/Gemini sa na weboch nič nehľadá');
putenv('GEMINI_API_KEY=test');
putenv('RECEPTY_WEBY=0');
over(!weby_zapnute(), 'RECEPTY_WEBY=0 recepty z webov vypne');
putenv('RECEPTY_WEBY');
over(weby_zapnute() && weby_ai_sluzby() === ['gemini'], 'S kľúčom Gemini je hľadanie zapnuté');
over(isset(weby_nacitaj('https://zly-web.sk/recept')['chyba']), 'Recept z iného webu sa neotvorí');
putenv('GEMINI_API_KEY=');

echo $zlyhania ? "\n$zlyhania zlyhaní\n" : "\nVšetko sedí.\n";
exit($zlyhania ? 1 : 0);
