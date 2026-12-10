<?php
/**
 * weby.php — test receptov z kuchárskych webov (verzia 3.9, správa webov a poradie 3.10), bez siete a bez databázy.
 *
 * Overí: ktoré adresy appka otvorí (len Varecha.sk, Recepty.sk, Dobrú chuť), čistenie adries,
 * pravidlá robots.txt, čítanie receptu zo stránky (schema.org Recipe v JSON-LD), kmene slov,
 * tip na obed (3.24: náhodne zo zásoby hlavných jedál, nie ten istý ako minule) a že bez kľúča k AI sa na weboch
 * nič nehľadá; (3.10) adresa webu zo Správy, kľúč nového webu, web podľa názvu v inom páde a hľadanie
 * podľa priority webov s falošnou AI (FALOSNA_AI=adresa, voliteľné).
 *
 * Použitie: php testy/weby.php   (návratový kód 0 = všetko sedí)
 */

if (!defined('APP_HOST')) {
    define('APP_HOST', 'localhost');
}
require __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../includes/ai.php';
require __DIR__ . '/../includes/mcp.php';
if (!function_exists('debug_log')) { // záznam chýb je v config.php, test beží bez neho
    function debug_log(string $sprava): void
    {
        $GLOBALS['zaznam'][] = $sprava;
    }
}

putenv('RECEPTY_WEBY_PRIAMO=0'); // 3.12: test nesmie hľadať na skutočných weboch (na GitHube je internet)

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
    && weby_web_z_adresy('https://recepty.aktuality.sk/recept/gulas') === 'receptysk'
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

echo "Náhľadový obrázok (3.13)\n";
over(weby_platny_obrazok('https://img.web.sk/a.jpg') === 'https://img.web.sk/a.jpg' && weby_platny_obrazok('//img.web.sk/b.jpg') === 'https://img.web.sk/b.jpg'
    && weby_platny_obrazok(['@type' => 'ImageObject', 'url' => 'https://img.web.sk/c.jpg']) === 'https://img.web.sk/c.jpg'
    && weby_platny_obrazok([['url' => 'https://img.web.sk/d.jpg']]) === 'https://img.web.sk/d.jpg' && weby_platny_obrazok(['https://img.web.sk/e.jpg']) === 'https://img.web.sk/e.jpg',
    'Obrázok z JSON-LD (text, zoznam, ImageObject)');
over(weby_platny_obrazok('http://img.web.sk/a.jpg') === null && weby_platny_obrazok('javascript:alert(1)') === null
    && weby_platny_obrazok('https://web.sk/a.jpg" onerror="x') === null, 'Len https a bez úvodzoviek');
over(weby_og_obrazok('<meta property="og:image" content="https://img.aktuality.sk/recept.jpg">') === 'https://img.aktuality.sk/recept.jpg'
    && weby_og_obrazok('<meta content="https://img.web.sk/x.jpg" property="og:image">') === 'https://img.web.sk/x.jpg'
    && weby_og_obrazok('<html></html>') === null, 'Obrázok z og:image (aj s opačným poradím atribútov)');
$rObr = weby_recept_z_html('<script type="application/ld+json">{"@type":"Recipe","name":"X","image":["https://img.web.sk/r.jpg"],"recipeIngredient":["1 vajce","2 PL múky"]}</script>');
over(($rObr['obrazok'] ?? null) === 'https://img.web.sk/r.jpg', 'Recept z JSON-LD má náhľad');

echo "Recept bez JSON-LD (3.11)\n";
$micro = '<html><head><meta property="og:title" content="Bravčová krkovička na pive | Dobrú chuť"></head><body><div itemscope itemtype="https://schema.org/Recipe">'
    . '<h1 itemprop="name">Bravčová krkovička na pive</h1><ul><li itemprop="recipeIngredient">800 g bravčovej krkovičky</li><li itemprop="recipeIngredient">2 cibule</li>'
    . '<li itemprop="recipeIngredient">300 ml svetlého piva</li></ul><div itemprop="recipeInstructions"><ol><li>Mäso osolíme.</li><li>Pečieme 2 hodiny.</li></ol></div></div></body></html>';
$r2 = weby_recept_z_html($micro);
over($r2 !== null && $r2['nazov'] === 'Bravčová krkovička na pive' && count($r2['suroviny']) === 3 && $r2['postup'] === ['Mäso osolíme.', 'Pečieme 2 hodiny.'],
    'Recept z microdata (itemprop recipeIngredient, recipeInstructions)', json_encode($r2, JSON_UNESCAPED_UNICODE));
$textHtml = '<html><head><title>Kurací perkelt - Dobrú chuť</title></head><body><header><ul><li>Menu</li><li>Recepty</li></ul></header>'
    . '<h1>Kurací perkelt s haluškami</h1><p>Úvodný text.</p><h2>Suroviny</h2><ul><li>500 g kuracích pŕs</li><li>1 cibuľa</li><li>2 PL sladkej papriky</li></ul>'
    . '<h2>Postup</h2><ol><li>Cibuľu speníme.</li><li>Pridáme mäso a dusíme.</li></ol><h2>Podobné recepty</h2><ul><li>Guláš</li></ul></body></html>';
$r3 = weby_recept_z_html($textHtml);
over($r3 !== null && $r3['nazov'] === 'Kurací perkelt s haluškami' && $r3['suroviny'] === ['500 g kuracích pŕs', '1 cibuľa', '2 PL sladkej papriky']
    && $r3['postup'] === ['Cibuľu speníme.', 'Pridáme mäso a dusíme.'], 'Recept z textu (zoznam pod nadpisom Suroviny a Postup, bez menu a podobných receptov)',
    json_encode($r3, JSON_UNESCAPED_UNICODE));
over(weby_recept_z_html('<html><body><h2>Suroviny</h2><p>Len text bez zoznamu.</p></body></html>') === null, 'Bez zoznamu surovín nie je recept');

echo "Kmene slov\n";
over(weby_kmen('prsia') === 'prs' && weby_kmen('prs') === 'prs' && weby_kmen('kuracich') === 'kurac' && weby_kmen('kuracie') === 'kurac'
    && weby_kmen('papriky') === 'paprik' && weby_kmen('paprika') === 'paprik', 'Kmene slov bez pádovej koncovky');
over(weby_kmen('maslo') !== weby_kmen('maso') && weby_kmen('ryza') === 'ryz' && weby_kmen('syr') === 'syr', 'Maslo ≠ mäso, krátke slová ostanú');

echo "Vypnutie a tip na obed\n";
putenv('ANTHROPIC_API_KEY=');
putenv('GEMINI_API_KEY=');
over(!weby_zapnute() && weby_hladaj('Nájdi recepty: guláš') === [] && !weby_tip_treba_pripravit(), 'Bez kľúča Claude/Gemini sa na weboch nič nehľadá');
putenv('GEMINI_API_KEY=test');
putenv('RECEPTY_WEBY=0');
over(!weby_zapnute(), 'RECEPTY_WEBY=0 recepty z webov vypne');
putenv('RECEPTY_WEBY');
over(weby_zapnute() && weby_ai_sluzby() === ['gemini'], 'S kľúčom Gemini je hľadanie zapnuté');
over(isset(weby_nacitaj('https://zly-web.sk/recept')['chyba']), 'Recept z iného webu sa neotvorí');
// 3.24: tip na obed — náhodne zo zásoby hlavných jedál, nie ten istý ako minule; zásoba platí týždeň a pre tie isté weby
$tipSubor = weby_tip_subor();
$tipZaloha = is_file($tipSubor) ? file_get_contents($tipSubor) : null;
try {
    $tipy = [['web' => 'varecha', 'url' => 'https://varecha.pravda.sk/recepty/a/1-recept.html', 'nazov' => 'Perkelt'],
        ['web' => 'dobruchut', 'url' => 'https://dobruchut.aktuality.sk/recept/2/b/', 'nazov' => 'Rizoto']];
    $ulozTipy = static fn(array $data) => file_put_contents($tipSubor, json_encode($data, JSON_UNESCAPED_UNICODE));
    @unlink($tipSubor);
    over(weby_tip_treba_pripravit() && weby_tip_nahodny() === null, 'Bez zásoby sa tip hľadá a na úvode žiadny nie je');
    $ulozTipy(['znacka' => weby_tip_znacka(), 'cas' => time(), 'tipy' => $tipy, 'chyba' => null]);
    $vybrane = [];
    $ok = true;
    $minule = null;
    for ($i = 0; $i < 12; $i++) {
        $t = weby_tip_nahodny($minule);
        $ok = $ok && $t !== null && $t['url'] !== $minule;
        $minule = $t['url'] ?? null;
        $vybrane[$minule] = true;
    }
    over(!weby_tip_treba_pripravit() && $ok && count($vybrane) === 2, 'Tip zo zásoby: pri každom otvorení iný ako minule');
    over(weby_tip_nahodny(null) !== null && (weby_tip_nahodny($tipy[0]['url'])['url'] ?? '') === $tipy[1]['url'], 'Nie ten istý ako minule');
    $ulozTipy(['znacka' => weby_tip_znacka(), 'cas' => time() - 8 * 86400, 'tipy' => $tipy, 'chyba' => null]);
    over(weby_tip_treba_pripravit() && weby_tip_nahodny() !== null, 'Zásoba staršia ako týždeň sa hľadá znova (dovtedy platí stará)');
    $ulozTipy(['znacka' => 'ine-weby', 'cas' => time(), 'tipy' => $tipy, 'chyba' => null]);
    over(weby_tip_treba_pripravit() && weby_tip_nahodny() === null, 'Po zmene webov v Správe stará zásoba neplatí');
    $ulozTipy(['znacka' => weby_tip_znacka(), 'cas' => time() - 2 * 3600, 'tipy' => [], 'chyba' => 'Gemini: 429']);
    $poChybe = weby_tip_treba_pripravit();
    $ulozTipy(['znacka' => weby_tip_znacka(), 'cas' => time() - 2 * 3600, 'tipy' => [], 'chyba' => null]);
    over($poChybe && !weby_tip_treba_pripravit(), 'Prázdna zásoba: po chybe AI znova o hodinu, inak až o 12 hodín');
} finally {
    if ($tipZaloha !== null) {
        file_put_contents($tipSubor, $tipZaloha);
    } else {
        @unlink($tipSubor);
    }
}
putenv('GEMINI_API_KEY=');

echo "Správa webov a poradie (3.10)\n";
over(array_keys(weby_zoznam()) === ['varecha', 'receptysk', 'dobruchut'] && weby_domeny() === ['varecha.pravda.sk', 'recepty.aktuality.sk', 'dobruchut.aktuality.sk'],
    'Bez databázy platia tri pôvodné weby v poradí Varecha, Recepty.sk, Dobrú chuť');
over(weby_domena_zo_vstupu('https://www.DobruChut.aktuality.sk/recepty/?x=1') === 'dobruchut.aktuality.sk' && weby_domena_zo_vstupu('recepty.sk') === 'recepty.sk',
    'Adresa webu zo Správy → doména bez www');
$zle = ['localhost', 'http://127.0.0.1/', 'https://192.168.1.10', 'recepty.home', 'nas.local', 'https://user:heslo@web.sk', 'https://web.sk:8080/', 'sk', 'ftp://web.sk', 'javascript:alert(1)', ''];
over(array_filter($zle, static fn($v) => weby_domena_zo_vstupu($v) !== null) === [], 'IP adresa, domáca sieť, port, heslo v adrese ani iný protokol neprejdú',
    implode(', ', array_filter($zle, static fn($v) => weby_domena_zo_vstupu($v) !== null)));
over(weby_novy_kluc('dobruchut.aktuality.sk', []) === 'dobruchut' && weby_novy_kluc('mojareceptar.sk', []) === 'mojareceptar'
    && weby_novy_kluc('mojareceptar.cz', ['mojareceptar']) === 'mojareceptar2' && weby_novy_kluc('varecha.cz', []) === 'varecha2'
    && strlen(weby_novy_kluc('velmidlhynazovkucharskehowebu.sk', [])) <= 20, 'Kľúč nového webu: pôvodný späť, inak z domény, jedinečný, krátky');
over(weby_najdi_web('Dobrej chuti') === 'dobruchut' && weby_najdi_web('na Varechu') === 'varecha' && weby_najdi_web('recepty.sk') === 'receptysk'
    && weby_najdi_web('dobruchut.aktuality.sk') === 'dobruchut' && weby_najdi_web('Toprecepty') === null, 'Web podľa názvu v inom páde alebo adresy');

echo "Priame hľadanie na webe (3.10.2)\n";
$uvodHtml = '<html><head><script type="application/ld+json">{"@context":"https://schema.org","@type":"WebSite","url":"https://dobruchut.aktuality.sk/",'
    . '"potentialAction":{"@type":"SearchAction","target":{"@type":"EntryPoint","urlTemplate":"https://dobruchut.aktuality.sk/hladat/?q={search_term_string}"},'
    . '"query-input":"required name=search_term_string"}}</script></head><body></body></html>';
over(weby_sablona_z_html($uvodHtml, 'https://dobruchut.aktuality.sk/') === 'https://dobruchut.aktuality.sk/hladat/?q={q}', 'Vyhľadávanie webu zo schema.org SearchAction',
    (string) weby_sablona_z_html($uvodHtml, 'https://dobruchut.aktuality.sk/'));
$formHtml = '<form method="post" action="/prihlasenie"><input type="text" name="meno"></form>'
    . '<form class="search-form" action="/vyhladavanie/"><input type="hidden" name="typ" value="recept"><input type="search" name="hladaj" placeholder="Hľadať recept"></form>';
over(weby_sablona_z_html($formHtml, 'https://www.recepty.sk/') === 'https://www.recepty.sk/vyhladavanie/?hladaj={q}', 'Vyhľadávanie webu z formulára (GET, pole search)',
    (string) weby_sablona_z_html($formHtml, 'https://www.recepty.sk/'));
over(weby_sablona_z_html('<form action="/x"><input name="a" type="email"></form>', 'https://web.sk/') === null, 'Bez vyhľadávania na stránke → null');
over(weby_absolutna('/recept/1', 'https://web.sk/hladat/?q=a') === 'https://web.sk/recept/1' && weby_absolutna('//cdn.web.sk/x', 'https://web.sk/') === 'https://cdn.web.sk/x'
    && weby_absolutna('recept/2', 'https://web.sk/hladat/') === 'https://web.sk/hladat/recept/2' && weby_absolutna('javascript:void(0)', 'https://web.sk/') === null,
    'Odkazy na stránke → celé adresy');
$vysledkyHtml = '<a href="/recepty/chody/polievky/">Polievky</a><a href="/recept/12345/kuracie-prsia-na-smotane/">Kuracie prsia</a>'
    . '<a href="https://dobruchut.aktuality.sk/recept/12345/kuracie-prsia-na-smotane/#komentare">znova</a><a href="https://iny-web.sk/recept/1">iný web</a>'
    . '<a href="/clanok/555/ako-varit/">článok</a><a href="/recept/678/gulas/">Guláš</a><a href="/autor/recept-majster/">autor</a>';
over(weby_odkazy_receptov($vysledkyHtml, 'https://dobruchut.aktuality.sk/hladat/?q=kuracie', 'dobruchut', 5)
    === ['https://dobruchut.aktuality.sk/recept/12345/kuracie-prsia-na-smotane/', 'https://dobruchut.aktuality.sk/recept/678/gulas/'],
    'Z výsledkov hľadania len recepty z toho istého webu, bez kategórií, článkov a duplicít',
    json_encode(weby_odkazy_receptov($vysledkyHtml, 'https://dobruchut.aktuality.sk/hladat/?q=kuracie', 'dobruchut', 5)));
// 3.12: Dobrú chuť — v ponuke stránky sú kategórie /recepty/2/maso-a-hydina/, výsledky hľadania sú až v obsahu
$dcHtml = '<header><nav><a href="/recepty/1/polievky/">Polievky</a><a href="/recepty/2/maso-a-hydina/">Mäso</a></nav></header>'
    . '<main><a href="/recepty/2/maso-a-hydina/">Mäso a hydina</a><div class="vysledky"><a href="/recept/5512/kuracie-prsia-na-smotane/">Kuracie prsia na smotane</a>'
    . '<a href="/clanok/1/tipy/">Tipy</a><a href="/recepty/kuracie-prsia-s-ryzou/77-recept.html">Ryža</a></div></main><footer><a href="/recepty/7/predjedla/">Predjedlá</a></footer>';
over(weby_odkazy_receptov($dcHtml, 'https://dobruchut.aktuality.sk/vyhladavanie/?q=kuracie', 'dobruchut', 8)
    === ['https://dobruchut.aktuality.sk/recept/5512/kuracie-prsia-na-smotane/', 'https://dobruchut.aktuality.sk/recepty/kuracie-prsia-s-ryzou/77-recept.html'],
    'Kategórie z ponuky (/recepty/2/maso-a-hydina/) nie sú recepty, výsledky hľadania áno',
    json_encode(weby_odkazy_receptov($dcHtml, 'https://dobruchut.aktuality.sk/vyhladavanie/?q=kuracie', 'dobruchut', 8)));
over(weby_web_z_adresy('https://recepty.aktuality.sk/recept/123/gulas/') === 'receptysk' && weby_web_z_adresy('https://www.recepty.sk/x') === null,
    'Recepty.sk sú na recepty.aktuality.sk');

// Hľadanie podľa priority s falošnou AI: na každý web sa pýta zvlášť, appka nechá len adresy z toho webu
$falosna = getenv('FALOSNA_AI') ?: '';
if ($falosna !== '') {
    putenv('GEMINI_API_KEY=test');
    putenv('AI_ADRESA_GEMINI=' . $falosna . '/gemini');
    putenv('AI_PORADIE=gemini');
    over(weby_hladaj_na_webe('Nájdi recept „Perkelt test ' . getmypid() . '“.', 'dobruchut', 3) === [], 'Falošná AI: adresa z iného webu sa zahodí');
    over(str_contains(mcp_hladaj_na_webe(['dotaz' => 'perkelt', 'web' => 'Toprecepty'])['chyba'] ?? '', 'Varecha.sk'), 'Varečka: neznámy web povie, na ktorých weboch vie hľadať');
    $o = mcp_hladaj_na_webe(['dotaz' => 'perkelt ' . getmypid(), 'web' => 'Dobrej chuti']);
    over(str_contains($o['text'] ?? '', 'Na Dobrú chuť') && ($o['data']['recepty'] ?? null) === [], 'Varečka: hľadanie len na Dobrej chuti', $o['text'] ?? '');
    // Claude (3.10.1): web search bez polohy SK (skutočné API ju odmietne chybou 400)
    putenv('ANTHROPIC_API_KEY=test');
    putenv('AI_ADRESA_CLAUDE=' . $falosna . '/claude');
    putenv('AI_PORADIE=claude');
    $GLOBALS['weby_chyba'] = null;
    over(weby_hladaj_na_webe('Nájdi recept „Guláš test ' . getmypid() . '“.', 'varecha', 3) === [] && ($GLOBALS['weby_chyba'] ?? null) === null,
        'Claude hľadá na webe bez chyby (bez polohy SK, len na jednom webe)', (string) ($GLOBALS['weby_chyba'] ?? ''));
    putenv('ANTHROPIC_API_KEY=');
    putenv('AI_PORADIE');
}

echo $zlyhania ? "\n$zlyhania zlyhaní\n" : "\nVšetko sedí.\n";
exit($zlyhania ? 1 : 0);
