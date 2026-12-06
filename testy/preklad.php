<?php
/**
 * preklad.php — test češtiny a roly pozerateľa (verzia 3.8).
 *
 * Bez databázy overí:
 *   - slovník lang/cs.js sa dá prečítať (aj PHP — medzi { } musí byť čistý JSON),
 *   - každý vzor má v preklade rovnaké miesta ({n}, {x}, {t}) v rovnakom poradí,
 *   - preklad textov a upozornení (aj vzory v sebe: „naposledy pred 3 mesiacmi"),
 *   - slovenčina ostane nezmenená, neznámy text ostane po slovensky,
 *   - pozerateľ smie len akcie na čítanie (POZERATEL_AKCIE).
 *
 * Použitie: php testy/preklad.php   (návratový kód 0 = všetko sedí)
 */

define('APP_BEZ_SESSION', true);
require __DIR__ . '/../includes/auth.php';
require __DIR__ . '/../includes/preklad.php';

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

echo "Slovník lang/cs.js\n";
$obsah = (string) file_get_contents(__DIR__ . '/../lang/cs.js');
$od = strpos($obsah, '{', (int) strpos($obsah, 'window.APP_PREKLAD'));
$data = json_decode(substr($obsah, $od, strrpos($obsah, '}') - $od + 1), true);
over(is_array($data) && isset($data['presne'], $data['vzory']), 'Slovník je platný JSON (presne + vzory)', json_last_error_msg());
$slovnik = preklad_slovnik('cs');
over($slovnik !== null && count($slovnik['presne']) > 500, 'PHP načíta slovník (' . count($slovnik['presne'] ?? []) . ' textov, ' . count($slovnik['vzory'] ?? []) . ' vzorov)');

$zleVzory = [];
foreach ($data['vzory'] ?? [] as [$sk, $cs]) {
    preg_match_all('/\{[nxt]\}/', $sk, $a);
    preg_match_all('/\{[nxt]\}/', $cs, $b);
    if ($a[0] !== $b[0]) {
        $zleVzory[] = $sk;
    }
    if (@preg_match(preklad_vzor_regex($sk), '') === false) {
        $zleVzory[] = $sk . ' (regex)';
    }
}
over(!$zleVzory, 'Vzory majú v preklade rovnaké miesta {n}/{x}/{t}', implode(' | ', array_slice($zleVzory, 0, 3)));
$prazdne = array_keys(array_filter($data['presne'] ?? [], static fn($v) => !is_string($v) || trim($v) === ''));
over(!$prazdne, 'Žiadny preklad nie je prázdny', implode(', ', array_slice($prazdne, 0, 3)));

echo "Preklad\n";
over(preloz('Pridať recept', 'cs') === 'Přidat recept', 'Celý text: Pridať recept → Přidat recept');
over(preloz('Pridať recept', 'sk') === 'Pridať recept', 'Slovenčina ostane nezmenená');
over(preloz('Toto v slovníku nie je', 'cs') === 'Toto v slovníku nie je', 'Neznámy text ostane po slovensky');
over(preloz('  Uložiť ', 'cs') === 'Uložit', 'Medzery okolo nevadia');
over(preloz('Pred 12 dňami', 'cs') === 'Před 12 dny', 'Vzor s číslom: Pred 12 dňami → Před 12 dny');
$text = preloz('Eva uvaril(a) „Guláš" — naposledy pred 3 mesiacmi', 'cs');
over($text === 'Eva uvařil(a) „Guláš" — naposledy před 3 měsíci', 'Upozornenie Uvarené aj s vnoreným vzorom', $text);
$text = preloz('Mama pridal(a) do nákupu: Mlieko, Chlieb', 'cs');
over($text === 'Mama přidal(a) do nákupu: Mlieko, Chlieb', 'Upozornenie na nákup — názvy surovín ostanú', $text);
over(preloz('Nový recept 🍽️', 'cs') === 'Nový recept 🍽️' && preloz('Nové hodnotenie ⭐', 'cs') === 'Nové hodnocení ⭐', 'Nadpisy upozornení');
over(jazyk_kod('cs') === 'cs-CZ' && jazyk_kod('sk') === 'sk-SK', 'Kód jazyka pre hlas a rozpoznávanie reči');
$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'cs-CZ,cs;q=0.9,en;q=0.8';
$cesky = aktualny_jazyk();
$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'sk-SK,sk;q=0.9';
$slovensky = aktualny_jazyk();
$_COOKIE[JAZYK_COOKIE] = 'sk';
$_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'cs-CZ';
$vybrany = aktualny_jazyk();
unset($_COOKIE[JAZYK_COOKIE], $_SERVER['HTTP_ACCEPT_LANGUAGE']);
over($cesky === 'cs' && $slovensky === 'sk' && $vybrany === 'sk', 'Kto si jazyk nevybral, dostane jazyk telefónu; vybraný jazyk má prednosť');

echo "Preklad údajov\n";
over(preklad_kluc("  Mlieko \n") === sha1('Mlieko') && preklad_normalizuj("Vymiešame\n\ncesto") === 'Vymiešame cesto', 'Kľúč prekladu nezávisí od medzier a riadkov');
over(preklad_ma_zmysel('Kuracie soté') && !preklad_ma_zmysel('15 min') && !preklad_ma_zmysel('2 l') && !preklad_ma_zmysel(str_repeat('slovo ', 1000)),
    'Prekladajú sa len texty so slovami (nie „15 min"), nie príliš dlhé');
$sql = (string) file_get_contents(__DIR__ . '/../sql/migracia-3.8.sql');
over(str_contains($sql, "('cs', SHA1('Mlieko'), 'Mlieko', 'Mléko', 'zoznam')") && substr_count($sql, "'zoznam')") >= 400,
    'Migrácia má zoznam surovín po česky (' . substr_count($sql, "'zoznam')") . ')');

echo "Pozerateľ\n";
over(isset(ROLY['viewer'], ROLY['user'], ROLY['admin']) && rola_nazov('viewer') === 'Pozerateľ', 'Rola Pozerateľ existuje');
over(rola_nazov('neznama') === 'Používateľ' && rola_nazov(null) === 'Používateľ', 'Neznáma rola sa ukáže ako Používateľ');
$zapisy = ['add_recipe', 'update_recipe', 'delete_recipe', 'mark_made', 'rate_recipe', 'delete_photo', 'shopping_add_item', 'shopping_add_recipe',
    'shopping_toggle', 'shopping_delete', 'shopping_clear', 'shopping_set_qty', 'objednavka_ulozit', 'objednavka_zmazat', 'objednavka_hodnotit',
    'ai_rozpoznaj', 'ai_pripojenie_vytvor', 'letak_nahraj', 'letak_tip_do_nakupu', 'letak_recept_do_nakupu', 'letak_kucharka_do_nakupu'];
over(!array_intersect($zapisy, POZERATEL_AKCIE), 'Pozerateľ nesmie žiadnu akciu, ktorá niečo zapisuje', implode(', ', array_intersect($zapisy, POZERATEL_AKCIE)));
over(in_array('shopping_get', POZERATEL_AKCIE, true) && in_array('jazyk_nastav', POZERATEL_AKCIE, true), 'Pozerateľ smie čítať a zmeniť si jazyk');
over(in_array('asistent', POZERATEL_AKCIE, true), 'Pozerateľ smie používať AI asistentku');
$zapisoveNastroje = ['pridaj_recept', 'uprav_recept', 'zapis_varenie', 'ohodnot_recept', 'pridaj_do_nakupu', 'odfot_na_nakup'];
over(!array_diff($zapisoveNastroje, POZERATEL_BEZ_NASTROJOV), 'AI asistentka pozerateľovi nedá žiadny nástroj, ktorý zapisuje',
    implode(', ', array_diff($zapisoveNastroje, POZERATEL_BEZ_NASTROJOV)));
over(!in_array('najdi_recepty', POZERATEL_BEZ_NASTROJOV, true) && !in_array('zobraz_recept', POZERATEL_BEZ_NASTROJOV, true),
    'Hľadanie a zobrazenie receptu pozerateľovi ostane');

echo $zlyhania === 0 ? "\nVšetko sedí.\n" : "\nZlyhaní: $zlyhania\n";
exit($zlyhania === 0 ? 0 : 1);
