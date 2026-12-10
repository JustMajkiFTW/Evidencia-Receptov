<?php
/**
 * Správa — Zmeny (od verzie 3.7.1): prehľad všetkých vydaní appky podľa generácií.
 * Len pre admina. Vydania sa berú z GitHub Releases (includes/zmeny.php), takže nový
 * Release sa tu ukáže sám — netreba nič dopisovať.
 *
 * Stránka má vlastný vzhľad zo Stitch návrhu: CSS je v includes/zmeny.css (zostavuje ho
 * nastroje/zmeny-css/zostav.sh), skripty v includes/zmeny.js a includes/zmeny-zdielanie.js
 * (od 3.7.2 zdieľanie vydania alebo prehľadu ako obrázok), všetko sa vkladá priamo sem.
 * Písma a ikony sú z Google Fonts. Motív zdieľa s appkou cez theme.js (kľúč nas-theme).
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/zmeny.php';
require_admin();

$udaje = zmeny_vydania(isset($_GET['obnovit']));
$vydania = $udaje['vydania'];
$repo = zmeny_repo();
$h = fn(string $text): string => htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

// generácie podľa hlavného čísla verzie, od najnovšej
$generacie = [];
foreach ($vydania as $v) {
    $generacie[$v['major']][] = $v;
}
krsort($generacie);
$najnovsie = $vydania[0] ?? null;
$pocetMigracii = count(array_filter($vydania, fn(array $v): bool => $v['migracia']));
$najstarsie = $vydania ? $vydania[count($vydania) - 1] : null;
$poradie = array_flip(array_column($vydania, 'tag'));   // tag → poradie v údajoch na zdieľanie

$nacitane = '';
if ($udaje['nacitane'] > 0) {
    $cas = (new DateTimeImmutable('@' . $udaje['nacitane']))->setTimezone(new DateTimeZone('Europe/Bratislava'));
    $nacitane = $cas->format('j. n. Y') === (new DateTimeImmutable('now', new DateTimeZone('Europe/Bratislava')))->format('j. n. Y')
        ? 'dnes o ' . $cas->format('H:i') : $cas->format('j. n. Y \o H:i');
}

// opakované triedy
$tPopis = 'font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant text-pretty';
$tIkonaOk = 'material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary shrink-0 mt-0.5';
$tPodbody = 'mt-gutter-xs flex flex-col gap-gutter-xs list-disc pl-gutter-lg font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant';
$tOdznak = 'inline-flex items-center px-gutter-sm py-gutter-xs rounded-full';

/** Štítky verzie (číslo, migrácia, predbežné). */
$stitky = function (array $v, bool $najnovsia) use ($h, $tOdznak): string {
    $html = '<span class="' . $tOdznak . ' bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary">'
        . '<span class="font-mono text-mono-sm">' . $h($v['tag']) . '</span></span>';
    $html .= $v['migracia']
        ? '<span class="' . $tOdznak . ' bg-light-secondary dark:bg-dark-secondary text-light-on-secondary dark:text-dark-on-secondary"><span class="font-label text-label-sm whitespace-nowrap">Migrácia SQL</span></span>'
        : '<span class="' . $tOdznak . ' bg-light-tertiary dark:bg-dark-tertiary text-light-on-tertiary dark:text-dark-on-tertiary"><span class="font-label text-label-sm whitespace-nowrap">Bez migrácie</span></span>';
    if ($v['predbezne']) {
        $html .= '<span class="' . $tOdznak . ' bg-light-surface-container-high dark:bg-dark-surface-container-high text-light-on-surface-variant dark:text-dark-on-surface-variant"><span class="font-label text-label-sm">Predbežné</span></span>';
    }
    if ($najnovsia) {
        $html .= '<span class="' . $tOdznak . ' bg-light-surface-variant dark:bg-dark-surface-variant text-light-on-surface-variant dark:text-dark-on-surface-variant"><span class="font-label text-label-sm">Najnovšie</span></span>';
    }
    return $html;
};

/** Položka s ikonou (a podbodmi). */
$polozka = function (array $p) use ($tPopis, $tIkonaOk, $tPodbody): string {
    $pod = '';
    if ($p['pod']) {
        $pod = '<ul class="' . $tPodbody . '"><li>' . implode('</li><li>', $p['pod']) . '</li></ul>';
    }
    return '<li class="flex items-start gap-gutter-sm"><span class="' . $tIkonaOk . '" aria-hidden="true">check_circle</span>'
        . '<div class="min-w-0"><span class="' . $tPopis . '">' . $p['text'] . '</span>' . $pod . '</div></li>';
};

/** Dole na karte: Zdieľať ako obrázok a odkaz na release. */
$pataKarty = function (array $v) use ($h, $poradie): string {
    return '<button type="button" data-zdielaj="' . (int) ($poradie[$v['tag']] ?? 0) . '" class="inline-flex items-center gap-gutter-xs min-h-10 px-gutter-md py-gutter-xs rounded-full border border-light-outline-variant dark:border-dark-outline-variant text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-high transition-colors duration-state-change">'
        . '<span class="material-symbols-outlined text-title-md text-light-primary dark:text-dark-primary" aria-hidden="true">share</span><span class="font-label text-label-lg">Zdieľať</span></button>'
        . '<a href="' . $h($v['url']) . '" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline shrink-0">'
        . '<span class="font-label text-label-sm">GitHub release</span><span class="material-symbols-outlined text-body-md" aria-hidden="true">open_in_new</span></a>';
};
?>
<!DOCTYPE html>
<html lang="<?= function_exists('aktualny_jazyk') ? htmlspecialchars(aktualny_jazyk()) : 'sk' ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zmeny — Správa — Evidencia receptov</title>
  <meta name="robots" content="noindex">
  <link rel="icon" type="image/png" sizes="192x192" href="../app-icons/icon-192.png?v=5">
  <link rel="apple-touch-icon" sizes="180x180" href="../app-icons/apple-touch-icon.png?v=5">
  <meta name="theme-color" content="#FCF9F4" media="(prefers-color-scheme: light)">
  <meta name="theme-color" content="#131411" media="(prefers-color-scheme: dark)">
  <script src="../theme.js"></script>
  <script>if (document.documentElement.getAttribute('data-bs-theme') === 'dark') document.documentElement.classList.add('dark');</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bitter:wght@600;700&amp;family=Fira+Code:wght@500&amp;family=Work+Sans:wght@400;500;600&amp;display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&amp;icon_names=arrow_back,check_circle,close,dark_mode,database,download,expand_more,light_mode,open_in_new,refresh,search,share,terminal&amp;display=block" rel="stylesheet">
  <style><?php readfile(__DIR__ . '/../includes/zmeny.css'); ?>
.material-symbols-outlined { display: inline-block; width: 1em; height: 1em; line-height: 1 !important; box-sizing: content-box; overflow: hidden; white-space: nowrap; direction: ltr; vertical-align: middle; }
  </style>
</head>
<body class="bg-light-surface dark:bg-dark-surface text-light-on-surface dark:text-dark-on-surface font-body min-h-screen">
  <div class="w-full max-w-6xl mx-auto px-gutter-md py-gutter-lg md:px-page-margin md:py-gutter-xl flex flex-col gap-gutter-lg">
    <header class="flex flex-col gap-gutter-md">
      <div class="flex items-center justify-between gap-gutter-sm md:gap-gutter-md">
        <div class="flex items-center gap-gutter-sm min-w-0">
          <img src="../app-icons/icon-192.png?v=5" alt="" class="w-10 h-10 rounded-md shrink-0">
          <div class="flex flex-col min-w-0">
            <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">Evidencia Receptov</span>
            <span class="font-mono text-mono-sm text-light-on-surface-variant dark:text-dark-on-surface-variant truncate"><?= $h($repo) ?></span>
          </div>
        </div>
        <div class="flex items-center gap-gutter-sm shrink-0">
          <a href="index.php" aria-label="Späť do Správy" class="inline-flex items-center justify-center gap-gutter-xs h-10 px-gutter-sm sm:pr-gutter-md rounded-full bg-light-surface-container-lowest dark:bg-dark-surface-container-lowest text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">arrow_back</span>
            <span class="font-label text-label-lg hidden sm:inline">Správa</span>
          </a>
          <button id="theme-toggle" type="button" aria-label="Prepnúť tmavý režim" class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-light-surface-container-lowest dark:bg-dark-surface-container-lowest text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change ease-state-change">
            <span id="theme-icon" class="material-symbols-outlined text-title-lg" aria-hidden="true">dark_mode</span>
          </button>
          <a href="https://github.com/<?= $h($repo) ?>/releases" target="_blank" rel="noopener noreferrer" aria-label="GitHub vydania" class="inline-flex items-center justify-center gap-gutter-sm h-10 px-gutter-sm sm:px-gutter-md rounded-md bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary hover:bg-light-primary-container dark:hover:bg-dark-primary-container dark:hover:text-dark-on-primary-container transition-colors duration-state-change ease-state-change">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">open_in_new</span>
            <span class="font-label text-label-lg hidden sm:inline">GitHub</span>
          </a>
        </div>
      </div>

      <div class="flex flex-col gap-gutter-xs">
        <h1 class="font-display text-display-lg-mobile md:text-display-lg text-light-on-surface dark:text-dark-on-surface text-balance">Prehľad všetkých vydaní</h1>
        <?php if ($vydania): ?>
        <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant max-w-prose text-pretty">
          <?= $h(count($vydania) === 1 ? 'Zatiaľ jedno vydanie' : 'Všetkých ' . count($vydania) . ' verzií od ' . $najstarsie['tag'] . ' po ' . $najnovsie['tag']) ?> prehľadne podľa generácií. Ťuknutím na staršie vydanie rozbalíš detaily aj SQL poznámky.
        </p>
        <?php endif; ?>
        <p class="flex flex-wrap items-center gap-x-gutter-sm gap-y-gutter-xs font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant">
          <?php if ($nacitane !== ''): ?><span>Z GitHub Releases, skontrolované <?= $h($nacitane) ?>.</span><?php endif; ?>
          <a href="zmeny.php?obnovit=1" class="inline-flex items-center gap-gutter-xs text-light-primary dark:text-dark-primary hover:underline">
            <span class="material-symbols-outlined text-body-md" aria-hidden="true">refresh</span><span class="font-label text-label-sm">Obnoviť</span>
          </a>
        </p>
        <?php if ($vydania): ?>
        <div class="pt-gutter-xs">
          <button type="button" data-zdielaj="prehlad" class="inline-flex items-center gap-gutter-sm min-h-10 px-gutter-md py-gutter-sm rounded-full bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary hover:bg-light-primary-container dark:hover:bg-dark-primary-container dark:hover:text-dark-on-primary-container transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-lg" aria-hidden="true">share</span>
            <span class="font-label text-label-lg">Zdieľať prehľad ako obrázok</span>
          </button>
        </div>
        <?php endif; ?>
        <?php if ($udaje['chyba'] !== null): ?>
        <p role="alert" class="rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-error-container dark:bg-dark-error-container text-light-on-error-container dark:text-dark-on-error-container px-gutter-md py-gutter-sm font-body text-body-md">
          <?= $vydania ? 'Nové vydania sa teraz nedajú zistiť, zobrazuje sa posledný uložený zoznam.' : 'Zoznam vydaní sa teraz nedá načítať.' ?>
          <?= $h($udaje['chyba']) ?> Skús to o chvíľu cez Obnoviť.
        </p>
        <?php endif; ?>
      </div>

      <?php if ($vydania): ?>
      <div class="grid grid-cols-3 gap-gutter-sm md:gap-gutter-md items-stretch">
        <?php foreach ([['Vydania', (string) count($vydania), 'text-light-primary dark:text-dark-primary'],
                        ['Aktuálna', $najnovsie['tag'], 'text-light-on-surface dark:text-dark-on-surface'],
                        ['Migrácie', (string) $pocetMigracii, 'text-light-secondary dark:text-dark-secondary']] as [$popis, $hodnota, $farba]): ?>
        <div class="bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-sm sm:p-gutter-md flex flex-col gap-gutter-xs h-full min-w-0">
          <span class="font-label text-label-sm text-light-on-surface-variant dark:text-dark-on-surface-variant"><?= $popis ?></span>
          <span class="font-headline text-title-lg sm:text-headline-md md:text-headline-lg <?= $farba ?> tabular-nums truncate"><?= $h($hodnota) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </header>

    <?php if ($vydania): ?>
    <nav aria-label="Filtrovanie vydaní" class="sticky top-0 z-20 -mx-gutter-md px-gutter-md md:mx-0 md:px-0 bg-light-surface/95 dark:bg-dark-surface/95 backdrop-blur py-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-sm">
      <div class="flex flex-col gap-gutter-sm lg:flex-row lg:items-center lg:justify-between lg:gap-gutter-md">
        <div class="min-w-0">
          <div role="tablist" aria-label="Hlavné verzie" class="no-scrollbar flex w-full sm:inline-flex sm:w-auto max-w-full overflow-x-auto items-center gap-gutter-xs p-gutter-xs rounded-full bg-light-surface-container-high dark:bg-dark-surface-container-high border border-light-outline-variant dark:border-dark-outline-variant">
            <?php foreach ($generacie as $major => $zoznam): ?>
            <button type="button" role="tab" data-tab="v<?= $major ?>" aria-selected="false" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">v<?= $major ?>.x (<?= count($zoznam) ?>)</span>
            </button>
            <?php endforeach; ?>
            <button type="button" role="tab" data-tab="all" aria-selected="false" class="tab-btn shrink-0 px-3 sm:px-gutter-md py-gutter-sm rounded-full text-light-on-surface-variant dark:text-dark-on-surface-variant hover:bg-light-surface-container-lowest dark:hover:bg-dark-surface-container-lowest transition-colors duration-state-change">
              <span class="font-label text-label-lg whitespace-nowrap">Všetky (<?= count($vydania) ?>)</span>
            </button>
          </div>
        </div>
        <div class="flex items-center gap-gutter-sm">
          <div class="relative flex-1 min-w-0 lg:w-72">
            <span class="material-symbols-outlined text-title-md text-light-on-surface-variant dark:text-dark-on-surface-variant absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" aria-hidden="true">search</span>
            <input id="release-search" type="search" autocomplete="off" placeholder="Hľadať funkciu alebo SQL..." aria-label="Hľadať vo vydaniach" class="appearance-none w-full pl-9 pr-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant text-body-md text-light-on-surface dark:text-dark-on-surface placeholder:text-light-outline dark:placeholder:text-dark-outline focus:border-light-primary dark:focus:border-dark-primary focus:outline-none">
          </div>
          <button id="migration-filter" type="button" aria-pressed="false" class="inline-flex items-center gap-gutter-xs px-gutter-md py-gutter-sm rounded-md bg-light-surface-container-lowest dark:bg-dark-surface-container-low text-light-on-surface dark:text-dark-on-surface border border-light-outline-variant dark:border-dark-outline-variant hover:bg-light-surface-container-low dark:hover:bg-dark-surface-container-low transition-colors duration-state-change">
            <span class="material-symbols-outlined text-title-md text-light-secondary dark:text-dark-secondary" aria-hidden="true">database</span>
            <span class="font-label text-label-lg whitespace-nowrap">Len migrácie</span>
          </button>
        </div>
      </div>
    </nav>
    <?php endif; ?>

    <main class="flex flex-col gap-gutter-xl">
      <?php foreach ($generacie as $major => $zoznam): ?>
      <section id="group-v<?= $major ?>" data-group="v<?= $major ?>" class="major-group flex flex-col gap-gutter-md">
        <div class="flex flex-wrap items-center justify-between gap-gutter-sm pb-gutter-sm border-b border-light-outline-variant dark:border-dark-outline-variant">
          <div class="flex flex-col gap-gutter-xs">
            <h2 class="font-headline text-headline-md md:text-headline-lg text-light-on-surface dark:text-dark-on-surface">Generácia <?= $major ?>.x</h2>
            <?php if (isset(ZMENY_GENERACIE[$major])): ?>
            <p class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant"><?= $h(ZMENY_GENERACIE[$major]) ?></p>
            <?php endif; ?>
          </div>
          <span class="font-mono text-mono-sm text-light-primary dark:text-dark-primary tabular-nums"><?= zmeny_pocet_vydani(count($zoznam)) ?></span>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-gutter-sm md:gap-gutter-md items-start">
          <?php foreach ($zoznam as $v):
              $jeNajnovsie = $najnovsie !== null && $v['tag'] === $najnovsie['tag'];
              $atributy = 'data-major="v' . $major . '" data-migration="' . ($v['migracia'] ? 'true' : 'false') . '" data-search="' . $h($v['hladanie']) . '"';
          ?>
          <?php if ($jeNajnovsie): ?>
          <article <?= $atributy ?> class="release-card col-span-full w-full border border-light-primary dark:border-dark-primary bg-light-surface-container-lowest dark:bg-dark-surface-container-low rounded-xl p-gutter-md md:p-gutter-lg flex flex-col gap-gutter-md">
            <header class="flex flex-wrap items-center justify-between gap-gutter-sm">
              <div class="flex flex-wrap items-center gap-gutter-sm"><?= $stitky($v, true) ?></div>
              <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums"><?= $h($v['datum']) ?></time>
            </header>
            <h3 class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface text-balance"><?= $h($v['nazov']) ?></h3>
            <?php if ($v['sekcie']): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-gutter-sm md:gap-gutter-md items-start">
              <?php foreach ($v['sekcie'] as $s): ?>
              <div class="bg-light-surface-container-low dark:bg-dark-surface-container rounded-md p-gutter-md flex flex-col gap-gutter-sm">
                <?php if ($s['nadpis'] !== null): ?>
                <h4 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance"><?= $s['nadpis'] ?></h4>
                <?php endif; ?>
                <ul class="flex flex-col gap-gutter-sm"><?php foreach ($s['polozky'] as $p) echo $polozka($p); ?></ul>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <?php if ($v['technicke']): ?>
            <details class="group rounded-md bg-light-surface-container-low dark:bg-dark-surface-container border border-light-outline-variant dark:border-dark-outline-variant p-gutter-md">
              <summary class="flex items-center justify-between gap-gutter-sm cursor-pointer list-none">
                <span class="flex items-center gap-gutter-sm">
                  <span class="material-symbols-outlined text-title-md text-light-secondary dark:text-dark-secondary" aria-hidden="true">terminal</span>
                  <span class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface">Technické poznámky</span>
                </span>
                <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
              </summary>
              <ul class="pt-gutter-sm mt-gutter-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-xs list-disc pl-gutter-md">
                <?php foreach ($v['technicke'] as $t): ?><li class="<?= $tPopis ?>"><?= $t ?></li><?php endforeach; ?>
              </ul>
            </details>
            <?php endif; ?>
            <footer class="pt-gutter-sm border-t border-light-outline-variant dark:border-dark-outline-variant flex items-center justify-between gap-gutter-sm"><?= $pataKarty($v) ?></footer>
          </article>
          <?php else: ?>
          <details <?= $atributy ?> class="release-card group w-full bg-light-surface-container-lowest dark:bg-dark-surface-container-low border border-light-outline-variant dark:border-dark-outline-variant rounded-xl p-gutter-md">
            <summary class="flex flex-col gap-gutter-sm cursor-pointer list-none">
              <div class="flex items-center justify-between gap-gutter-sm">
                <div class="flex flex-wrap items-center gap-gutter-xs"><?= $stitky($v, false) ?></div>
                <div class="flex items-center gap-gutter-xs shrink-0">
                  <time class="font-body text-body-sm text-light-on-surface-variant dark:text-dark-on-surface-variant tabular-nums"><?= $h($v['datum']) ?></time>
                  <span class="material-symbols-outlined text-title-lg text-light-on-surface-variant dark:text-dark-on-surface-variant group-open:rotate-180 transition-transform duration-state-change" aria-hidden="true">expand_more</span>
                </div>
              </div>
              <h3 class="font-title text-title-md text-light-on-surface dark:text-dark-on-surface text-balance"><?= $h($v['nazov']) ?></h3>
            </summary>
            <div class="pt-gutter-md mt-gutter-md border-t border-light-outline-variant dark:border-dark-outline-variant flex flex-col gap-gutter-md">
              <?php foreach ($v['sekcie'] as $s): ?>
              <div class="flex flex-col gap-gutter-sm">
                <?php if ($s['nadpis'] !== null): ?>
                <h4 class="font-label text-label-lg text-light-on-surface dark:text-dark-on-surface"><?= $s['nadpis'] ?></h4>
                <?php endif; ?>
                <ul class="flex flex-col gap-gutter-sm"><?php foreach ($s['polozky'] as $p) echo $polozka($p); ?></ul>
              </div>
              <?php endforeach; ?>
              <?php if ($v['technicke']): ?>
              <div class="rounded-md bg-light-surface-container-low dark:bg-dark-surface-container p-gutter-md flex flex-col gap-gutter-xs">
                <span class="inline-flex items-center gap-gutter-xs font-label text-label-sm text-light-secondary dark:text-dark-secondary">
                  <span class="material-symbols-outlined text-body-md" aria-hidden="true">database</span>Aktualizácia a SQL
                </span>
                <ul class="flex flex-col gap-gutter-xs list-disc pl-gutter-md">
                  <?php foreach ($v['technicke'] as $t): ?><li class="<?= $tPopis ?>"><?= $t ?></li><?php endforeach; ?>
                </ul>
              </div>
              <?php endif; ?>
              <div class="flex items-center justify-between gap-gutter-sm pt-gutter-xs"><?= $pataKarty($v) ?></div>
            </div>
          </details>
          <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endforeach; ?>

      <p id="empty-state" class="<?= $vydania ? 'hidden ' : '' ?>text-center py-gutter-xl text-body-lg text-light-on-surface-variant dark:text-dark-on-surface-variant">
        <?= $vydania ? 'Nenašli sa žiadne vydania zodpovedajúce zadanému filtru.' : 'Zatiaľ tu nie sú žiadne vydania.' ?>
      </p>
    </main>
  </div>

  <!-- Okno so zdieľaním (obrázok kreslí includes/zmeny-zdielanie.js) -->
  <div id="zdielanie" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-gutter-lg" role="dialog" aria-modal="true" aria-labelledby="zdielanie-nadpis">
    <div class="w-full sm:max-w-lg max-h-[92vh] flex flex-col gap-gutter-md bg-light-surface dark:bg-dark-surface-container-low rounded-t-xl sm:rounded-xl p-gutter-md md:p-gutter-lg border border-light-outline-variant dark:border-dark-outline-variant">
      <div class="flex items-center justify-between gap-gutter-sm">
        <h2 id="zdielanie-nadpis" class="font-headline text-headline-md text-light-on-surface dark:text-dark-on-surface">Zdieľať</h2>
        <button type="button" id="zdielanie-zavriet" aria-label="Zavrieť" class="inline-flex items-center justify-center w-12 h-12 rounded-full text-light-on-surface dark:text-dark-on-surface hover:bg-light-surface-container-high dark:hover:bg-dark-surface-container-high">
          <span class="material-symbols-outlined text-headline-md" aria-hidden="true">close</span>
        </button>
      </div>
      <div class="min-h-0 flex-1 overflow-y-auto rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-low dark:bg-dark-surface-container">
        <img id="zdielanie-nahlad" alt="Náhľad obrázka na zdieľanie" class="hidden w-full h-auto">
      </div>
      <p id="zdielanie-hlaska" role="status" class="font-body text-body-md text-light-on-surface-variant dark:text-dark-on-surface-variant">Pripravujem obrázok…</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-gutter-sm">
        <button type="button" id="zdielanie-zdielat" class="inline-flex items-center justify-center gap-gutter-sm min-h-14 px-gutter-md rounded-md bg-light-primary dark:bg-dark-primary text-light-on-primary dark:text-dark-on-primary disabled:opacity-50">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">share</span><span class="font-label text-title-md">Zdieľať</span>
        </button>
        <button type="button" id="zdielanie-stiahnut" class="inline-flex items-center justify-center gap-gutter-sm min-h-14 px-gutter-md rounded-md border border-light-outline-variant dark:border-dark-outline-variant bg-light-surface-container-lowest dark:bg-dark-surface-container-high text-light-on-surface dark:text-dark-on-surface disabled:opacity-50">
          <span class="material-symbols-outlined text-title-lg" aria-hidden="true">download</span><span class="font-label text-title-md">Stiahnuť</span>
        </button>
      </div>
    </div>
  </div>

  <script type="application/json" id="zmeny-data"><?= json_encode(['vydania' => zmeny_pre_zdielanie($vydania), 'migracie' => $pocetMigracii],
      JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
  <script>
<?php readfile(__DIR__ . '/../includes/zmeny.js'); ?>
<?php readfile(__DIR__ . '/../includes/zmeny-zdielanie.js'); ?>
  </script>
</body>
</html>
