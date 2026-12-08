<?php
/**
 * prehliadka.php — test sprievodcu appkou (verzia 3.15), bez databázy a bez prehliadača.
 *
 * Overí:
 *   - každé miesto, ktoré sprievodca zvýrazňuje alebo stláča (selektory v KROKY v script.js),
 *     v appke naozaj je — id, triedy a atribúty z index.php alebo zo script.js. Keď sa tlačidlo
 *     premenuje, krok by inak potichu zmizol a nikto by si to nevšimol,
 *   - časti sprievodcu (KAPITOLY v script.js) sú tie isté ako PREHLIADKA_KAPITOLY v includes/functions.php,
 *   - každý krok patrí do známej časti a každá časť má aspoň jeden krok,
 *   - názvy častí sú v slovníku češtiny (lang/cs.js),
 *   - (3.17) verzia obsahu PREHLIADKA_OBSAH sedí v JS aj PHP a s najnovším od v krokoch,
 *     rady pri prvom otvorení okna sú rovnaké v JS aj PHP a ich okná a stránky v appke sú.
 *
 * Použitie: php testy/prehliadka.php   (návratový kód 0 = všetko sedí)
 */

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

$koren = dirname(__DIR__);
$script = (string) file_get_contents($koren . '/script.js');
$index = (string) file_get_contents($koren . '/index.php');
$funkcie = (string) file_get_contents($koren . '/includes/functions.php');

echo "Sprievodca appkou (script.js)\n";
$od = strpos($script, 'const prehliadka = (function initPrehliadka()');
$do = $od === false ? false : strpos($script, 'return { spusti', $od);
over($od !== false && $do !== false, 'Sprievodca je v script.js (initPrehliadka)');
if ($od === false || $do === false) {
    exit(1);
}
$blok = substr($script, $od, $do - $od);
// kde inde v appke môžu byť miesta, na ktoré sprievodca ukazuje (bez samotného sprievodcu)
$appka = $index . "\n" . substr($script, 0, $od) . "\n" . substr($script, $do);

$k1 = strpos($blok, 'const KROKY = [');
$k2 = $k1 === false ? false : strpos($blok, "\n    ];", $k1);
over($k1 !== false && $k2 !== false, 'Zoznam krokov KROKY sa dá prečítať');
$kroky = $k1 !== false && $k2 !== false ? substr($blok, $k1, $k2 - $k1) : '';

/* ---------- Selektory ---------- */
preg_match_all("/'([#.][^']*)'/", $kroky, $m);
$selektory = array_values(array_unique($m[1]));
over(count($selektory) >= 20, 'Sprievodca má selektory na kontrolu (' . count($selektory) . ')');

// Triedy, ktoré pridáva Bootstrap alebo sám sprievodca — v zdrojákoch appky nemusia byť
$cudzie = ['show'];
$chyby = [];
foreach ($selektory as $sel) {
    preg_match_all('/#([\w-]+)/', $sel, $idcka);
    foreach ($idcka[1] as $id) {
        if (!preg_match('/\bid\s*=\s*\\\\?["\']' . preg_quote($id, '/') . '\\\\?["\']|\.id\s*=\s*["\']' . preg_quote($id, '/') . '["\']/', $appka)) {
            $chyby[] = "$sel (id „{$id}“)";
        }
    }
    $bezAtributov = preg_replace('/\[[^\]]*\]/', '', $sel);
    preg_match_all('/\.([\w-]+)/', $bezAtributov, $triedy);
    foreach ($triedy[1] as $trieda) {
        if (!in_array($trieda, $cudzie, true) && !preg_match('/(?<![\w-])' . preg_quote($trieda, '/') . '(?![\w-])/', $appka)) {
            $chyby[] = "$sel (trieda „{$trieda}“)";
        }
    }
    preg_match_all('/\[([\w-]+)(?:="([^"]*)")?\]/', $sel, $atributy, PREG_SET_ORDER);
    foreach ($atributy as $a) {
        $nazov = $a[1];
        $hodnota = $a[2] ?? '';
        if ($nazov === 'data-prehliadka') {
            continue; // značku dáva receptu sám sprievodca (vyberRecept)
        }
        $najdene = $hodnota === ''
            ? str_contains($appka, $nazov . '=') || str_contains($appka, 'dataset.' . lcfirst(str_replace(' ', '', ucwords(str_replace('-', ' ', substr($nazov, 5))))))
            : str_contains($appka, $nazov . '="' . $hodnota . '"') || str_contains($appka, $nazov . '=\"' . $hodnota . '\"')
                || str_contains($appka, $nazov . "='" . $hodnota . "'");
        if (!$najdene) {
            $chyby[] = "$sel (atribút {$nazov}" . ($hodnota !== '' ? "=\"{$hodnota}\"" : '') . ')';
        }
    }
}
over($chyby === [], 'Všetky miesta, ktoré sprievodca zvýrazňuje, v appke sú', implode('; ', $chyby));

/* ---------- Časti ---------- */
preg_match_all("/\{ id: '([a-z]+)', ikona:/", $blok, $m);
$kapitolyJs = $m[1];
preg_match("/const PREHLIADKA_KAPITOLY = \[([^\]]*)\]/", $funkcie, $m);
preg_match_all("/'([a-z]+)'/", $m[1] ?? '', $m2);
$kapitolyPhp = $m2[1];
over(count($kapitolyJs) >= 5 && $kapitolyJs === $kapitolyPhp, 'Časti v script.js a v includes/functions.php sú rovnaké',
    implode(',', $kapitolyJs) . ' ≠ ' . implode(',', $kapitolyPhp));

preg_match_all("/kapitola: '([a-z]+)'/", $kroky, $m);
$pouzite = array_values(array_unique($m[1]));
over(array_diff($pouzite, $kapitolyJs) === [], 'Kroky patria do známych častí', implode(',', array_diff($pouzite, $kapitolyJs)));
over(array_diff($kapitolyJs, $pouzite) === [], 'Každá časť má kroky', implode(',', array_diff($kapitolyJs, $pouzite)));
over(preg_match("/^\s*\{ (pozdrav: true|kapitola: '[a-z]+')/", substr($kroky, strpos($kroky, '[') + 1)) === 1,
    'Prvý krok je pozdrav alebo začína časť (inak by nepatril nikam)');

/* ---------- Novinky a rady (3.17) ---------- */
echo "\nNovinky a rady\n";
preg_match("/const PREHLIADKA_OBSAH = '([\d.]+)'/", $blok, $m);
$obsahJs = $m[1] ?? '';
preg_match("/const PREHLIADKA_OBSAH = '([\d.]+)'/", $funkcie, $m);
$obsahPhp = $m[1] ?? '';
preg_match_all("/\bod: '([\d.]+)'/", $kroky, $m);
$verzie = array_unique($m[1]);
usort($verzie, 'version_compare');
$najnovsia = end($verzie) ?: '';
over($obsahJs !== '' && $obsahJs === $obsahPhp && $obsahJs === $najnovsia,
    'PREHLIADKA_OBSAH v script.js a includes/functions.php = najnovšie od v krokoch', "$obsahJs / $obsahPhp / $najnovsia");

preg_match_all("/\{ id: '([a-z]+)', kapitola: '([a-z]+)', (okna: \[([^\]]*)\]|stranka: '([a-z]+)')/", $blok, $rady, PREG_SET_ORDER);
preg_match("/const PREHLIADKA_RADY = \[([^\]]*)\]/", $funkcie, $m);
preg_match_all("/'([a-z]+)'/", $m[1] ?? '', $m2);
over(count($rady) >= 3 && array_column($rady, 1) === $m2[1], 'Rady v script.js a v includes/functions.php sú rovnaké',
    implode(',', array_column($rady, 1)) . ' ≠ ' . implode(',', $m2[1]));
$zleRady = [];
foreach ($rady as $r) {
    if (!in_array($r[2], $kapitolyJs, true)) {
        $zleRady[] = "{$r[1]}: časť {$r[2]}";
    }
    preg_match_all("/'([\w-]+)'/", $r[4] ?? '', $okna);
    foreach ($okna[1] as $okno) {
        if (!str_contains($index, 'id="' . $okno . '"')) {
            $zleRady[] = "{$r[1]}: okno #$okno";
        }
    }
    if (($r[5] ?? '') !== '' && !str_contains($index, 'data-stranka="' . $r[5] . '"')) {
        $zleRady[] = "{$r[1]}: stránka {$r[5]}";
    }
}
over($zleRady === [], 'Rady patria k známym častiam a ich okná a stránky v appke sú', implode('; ', $zleRady));

echo "\nČeština\n";
$cs = (string) file_get_contents($koren . '/lang/cs.js');
$zac = strpos($cs, '{', (int) strpos($cs, 'window.APP_PREKLAD'));
$slovnik = json_decode(substr($cs, $zac, strrpos($cs, '}') - $zac + 1), true);
preg_match_all("/nazov: \(\) => '([^']+)'/", $blok, $m);
$chybaju = array_filter($m[1], fn ($nazov) => !isset($slovnik['presne'][$nazov]));
over(count($m[1]) >= 4 && $chybaju === [], 'Názvy častí sú v lang/cs.js', implode(', ', $chybaju));

echo $zlyhania === 0 ? "\nSprievodca: všetko v poriadku.\n" : "\nSprievodca: zlyhaní $zlyhania.\n";
exit($zlyhania === 0 ? 0 : 1);
