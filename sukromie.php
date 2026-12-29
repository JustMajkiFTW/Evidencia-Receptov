<?php
/**
 * Ochrana súkromia (3.23) — čo appka o človeku ukladá, kto to vidí a komu to posiela
 * (GDPR čl. 13). Stránka je verejná: odkaz je aj na prihlásení, pred prvým prihlásením.
 * Krátke vety pre starších ľudí; každý odsek je celý text bez vnorených značiek,
 * aby sa dal preložiť cez lang/cs.js (presne).
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/hlas.php';
require_once __DIR__ . '/includes/rozhovor.php';

$prihlaseny = is_logged_in();

// Správca = administrátori appky (ich mená, nie prihlasovacie mená)
$spravcovia = [];
try {
    $stmt = $pdo->query("SELECT COALESCE(NULLIF(full_name, ''), username) FROM users WHERE role = 'admin' ORDER BY id");
    $spravcovia = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
} catch (Throwable $e) {
    $spravcovia = [];
}

// AI služby, ktoré má appka zapnuté (podľa kľúčov v .env)
$aiSluzby = [];
foreach (ai_poradie() as $sluzba) {
    $aiSluzby[] = AI_NAZVY[$sluzba] ?? $sluzba;
}
if (ai_env('HLAS_GOOGLE_API_KEY') !== '' && ai_env('HLAS_AI') !== '0') {
    $aiSluzby[] = 'Google Cloud Text-to-Speech';
}
$aiSluzby = array_values(array_unique($aiSluzby));
?>
<!DOCTYPE html>
<html <?= preklad_html_atributy() ?>>
<head>
    <meta charset="UTF-8">
    <script src="theme.js"></script>
    <?= preklad_hlavicka() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ochrana súkromia — Evidencia receptov</title>
    <meta name="theme-color" content="#B93815">
    <link rel="icon" type="image/png" sizes="192x192" href="app-icons/icon-192.png?v=5">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/400.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/700.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource-variable/newsreader@5.3.0/index.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=90">
</head>
<body>
<main class="sukromie">
    <a href="<?= $prihlaseny ? 'index.php' : 'login.php' ?>" class="btn btn-outline-secondary sukromie-spat">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> Späť do appky
    </a>
    <h1>Ochrana súkromia</h1>
    <p class="sukromie-uvod">Evidencia receptov je rodinná appka. Tu je napísané, aké údaje o tebe ukladá, kto ich vidí a komu ich posiela.</p>

    <h2>Kto appku spravuje</h2>
    <p>Appku spravuje správca appky. S otázkami o tvojich údajoch sa obráť naňho alebo napíš na recepty@cambalik.eu:</p>
    <?php if ($spravcovia): ?>
    <ul class="sukromie-zoznam" translate="no">
        <?php foreach ($spravcovia as $meno): ?>
        <li><?= htmlspecialchars((string) $meno) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>

    <h2>Čo appka ukladá</h2>
    <ul class="sukromie-zoznam">
        <li>Prihlasovacie meno a e-mail. Celé meno appka nepýta. Heslo len ako nečitateľný odtlačok, nie samotné heslo.</li>
        <li>E-mail appka použije len na uvítanie po registrácii, kód pri prihlásení a na obnovu zabudnutého hesla.</li>
        <li>Ak si zapneš dvojité overenie, jeho spôsob a pri overovacej appke aj tajný kľúč.</li>
        <li>Rodinu, v ktorej si, a tvoju rolu v nej.</li>
        <li>Recepty, fotky, hodnotenia, nákupný zoznam a kedy ste čo varili. Pri každom je meno toho, kto ho pridal.</li>
        <li>Objednané jedlo, ak ho do appky zapisuješ.</li>
        <li>Zariadenia, na ktorých si zostal prihlásený, a odber upozornení.</li>
        <li>Pri prihlásení odtlačkom prsta alebo Face ID len verejný kľúč zariadenia. Odtlačok prsta ani tvár appka nikdy nedostane.</li>
        <li>Neúspešné pokusy o prihlásenie (meno, IP adresa a čas), aby nikto nemohol hádať heslo. Mažú sa po 30 dňoch.</li>
    </ul>
    <p>Recepty, nákup a objednané jedlo vidia len členovia tvojej rodiny. Iné rodiny ich nevidia, iba ak správca tvojej rodiny povolí spriatelenej rodine pozerať recepty (názov, fotku, suroviny a postup). Tvoj e-mail nevidí nikto z rodiny.</p>

    <h2>Prečo údaje ukladáme</h2>
    <p>Aby appka mohla fungovať, keď si si založil účet. Pokusy o prihlásenie ukladáme kvôli bezpečnosti.</p>

    <h2>Ako dlho</h2>
    <ul class="sukromie-zoznam">
        <li>Údaje účtu ostanú, kým účet nezmažeš.</li>
        <li>Pokusy o prihlásenie, registráciu a obnovu hesla sa aj s IP adresou mažú po 30 dňoch.</li>
        <li>Odkaz na nové heslo platí jednu hodinu.</li>
    </ul>

    <h2>Čo appka ukladá v telefóne</h2>
    <p>Len to, čo potrebuje na fungovanie: prihlásenie, jazyk, tmavý motív, nastavenie hlasu a sprievodcu. Appka nemá reklamy ani sledovanie, preto nemá ani lištu so súhlasom s cookies.</p>

    <?php if ($aiSluzby): ?>
    <h2>Umelá inteligencia</h2>
    <p>Keď použiješ Varečku, recept z fotky, preklad do češtiny alebo AI hlas, appka pošle tvoju otázku, fotku alebo text jednej z týchto služieb:</p>
    <ul class="sukromie-zoznam" translate="no">
        <?php foreach ($aiSluzby as $nazov): ?>
        <li><?= htmlspecialchars($nazov) ?></li>
        <?php endforeach; ?>
    </ul>
    <p>Väčšina týchto služieb je v USA, Mistral je v Európskej únii. V otázke môžu byť aj mená členov rodiny a história varenia. Fotky sa pred odoslaním zmenšia a odstráni sa z nich poloha.</p>
    <p>Do USA sa údaje posielajú podľa dohody EÚ a USA o ochrane údajov alebo štandardných zmluvných doložiek.</p>
    <p>Varečka je umelá inteligencia. Môže sa pomýliť, preto si recept vždy skontroluj.</p>
    <?php endif; ?>

    <?php if (ai_env('ROZHOVOR') === '1' && rozhovor_kluc() !== ''): // 4.5 ?>
    <h2>Rozhovor naživo (skúšobné)</h2>
    <p>Keď začneš Rozhovor, tvoj hlas ide z telefónu priamo do služby Google Gemini. Google dostane aj tvoje krstné meno a to, čo si v rozhovore vypýtaš alebo zapíšeš: recepty, nákupný zoznam, históriu varenia (aj s menami, kto varil) a kuchárky. Appka si zvuk ani prepis neukladá.</p>
    <?php endif; ?>

    <h2>Ďalšie služby</h2>
    <ul class="sukromie-zoznam">
        <li>E-maily posiela poštový server správcu appky. Ten vidí tvoj e-mail a obsah správy.</li>
        <li>Vzhľad, písma a ikony sa načítajú zo služby jsDelivr. Tá vidí adresu tvojho pripojenia (IP adresu).</li>
        <li>Upozornenia doručuje služba výrobcu tvojho prehliadača (Google, Apple, Mozilla alebo Microsoft).</li>
        <li>Recepty z kuchárskych webov appka číta len z verejných stránok a vždy uvedie odkaz na pôvodný recept.</li>
    </ul>

    <h2>Tvoje práva</h2>
    <ul class="sukromie-zoznam">
        <li>Môžeš si stiahnuť všetky svoje údaje z appky.</li>
        <li>Môžeš žiadať opravu alebo zmazanie údajov, obmedziť ich používanie alebo proti nemu namietať. Napíš na recepty@cambalik.eu.</li>
        <li>Sťažovať sa môžeš na Úrade na ochranu osobných údajov Slovenskej republiky (dataprotection.gov.sk).</li>
        <li>Účet si môžeš sám zmazať v časti Môj účet.</li>
        <li>Po zmazaní účtu appka zmaže tvoje prihlásenia, odtlačky, odber upozornení a záznamy o použití AI. Recepty a história varenia ostanú rodine, už bez tvojho mena.</li>
        <li>Keď si posledný člen rodiny, zmaže sa aj celá rodina so všetkými receptami a fotkami.</li>
    </ul>
    <?php if ($prihlaseny): ?>
    <a href="moje-udaje.php" class="btn btn-primary sukromie-tlacidlo" download>
        <i class="bi bi-download me-2" aria-hidden="true"></i>Stiahnuť moje údaje
    </a>
    <a href="ucet.php" class="btn btn-outline-secondary sukromie-tlacidlo">
        <i class="bi bi-person-gear me-2" aria-hidden="true"></i>Môj účet
    </a>
    <?php endif; ?>

    <h2>Zdrojový kód</h2>
    <p>Appka je otvorený softvér s licenciou AGPL. Zdrojový kód je na GitHube:</p>
    <p><a href="https://github.com/JustMajkiFTW/Evidencia-Receptov" target="_blank" rel="noopener" translate="no">github.com/JustMajkiFTW/Evidencia-Receptov</a></p>
</main>
</body>
</html>
