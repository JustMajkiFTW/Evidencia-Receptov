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

echo "\nKľúč suroviny (3.25)\n";
over(surovina_key('  Crème   brûlée ') === 'creme brulee', 'surovina_key: francúzske písmená bez diakritiky', surovina_key('Crème brûlée'));
over(surovina_key('Piña colada, Smörgåsbord, Ÿ') === 'pina colada, smorgasbord, y', 'surovina_key: ñ å ÿ ako normKey() v suroviny.js');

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

if (getenv('TEST_DB_NAME')) {
    echo "\nUpozornenie na nákup\n";
    $port = getenv('TEST_DB_PORT') ?: '3306';
    $pdo = new PDO('mysql:host=' . (getenv('TEST_DB_HOST') ?: '127.0.0.1') . ';port=' . $port . ';dbname=' . getenv('TEST_DB_NAME') . ';charset=utf8mb4',
        getenv('TEST_DB_USER') ?: 'root', (string) getenv('TEST_DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    rodina_vsetky(); // 4.0: test beží bez prihlásenia (bez rodiny) — dáta všetkých rodín ako v crone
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
                    prehliadka_rada($pdo, $novy, 'objednane');
                    $stav = prehliadka_novinky($pdo, $novy);
                    over($poCelom === PREHLIADKA_OBSAH && $stav['novinky'] && $stav['verzia'] === PREHLIADKA_OBSAH
                        && $stav['rady'] === ['nakup', 'objednane'], 'Sprievodca: videná verzia (novinky) a rady pri prvom otvorení okna', json_encode([$poCelom, $stav]));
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

    if (kucharky_available($pdo)) {
        echo "\nKuchárky (strana podľa knihy)\n";
        $pdo->prepare("INSERT INTO kucharky (subor, nazov, pocet_stran, stav) VALUES (?, ?, 1, 'ok')")
            ->execute(['test-strana-' . getmypid() . '.pdf', 'Testovacia zeleninová kuchárka']);
        $kucharkaId = (int) $pdo->lastInsertId();
        $textStrany = "Ratatouille\nPotrebujeme: 2 cukety, 1 baklažán, 500 g rajčín, 3 strúčiky cesnaku, olivový olej.\nZeleninu nakrájame a dusíme.";
        $pdo->prepare('INSERT INTO kucharky_strany (kucharka_id, strana, text, kluc) VALUES (?, 7, ?, ?)')
            ->execute([$kucharkaId, $textStrany, surovina_key($textStrany)]);
        try {
            $presna = kucharky_strana($pdo, 'zeleninova kucharka', 7);
            over(($presna['kniha'] ?? '') === 'Testovacia zeleninová kuchárka' && str_contains($presna['text'] ?? '', 'Ratatouille')
                && kucharky_strana($pdo, 'Testovacia zeleninová kuchárka', 8) === null && kucharky_strana($pdo, 'Neexistujúca kniha', 7) === null,
                'Strana kuchárky podľa názvu knihy (aj časť názvu bez diakritiky) a čísla strany', json_encode($presna, JSON_UNESCAPED_UNICODE));
        } finally {
            $pdo->prepare('DELETE FROM kucharky WHERE id = ?')->execute([$kucharkaId]);
        }
    }
}

// 4.5: obrovská fotka sa odmietne skôr, než ju PHP otvorí (stačí hlavička PNG s rozmermi 20000×20000)
$subor = tempnam(sys_get_temp_dir(), 'fotka');
$ihdr = 'IHDR' . pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0);
file_put_contents($subor, "\x89PNG\r\n\x1a\n" . pack('N', 13) . $ihdr . pack('N', crc32($ihdr)));
$upload = ['error' => UPLOAD_ERR_OK, 'size' => filesize($subor), 'tmp_name' => $subor];
over((process_recipe_image_upload($upload)['error'] ?? '') === FOTKA_PRIVELKA, 'Obrovská fotka receptu sa odmietne');
over((ai_priprav_fotku($upload)['error'] ?? '') === FOTKA_PRIVELKA, 'Obrovská fotka pre AI sa odmietne');
unlink($subor);

exit($zlyhania > 0 ? 1 : 0);
