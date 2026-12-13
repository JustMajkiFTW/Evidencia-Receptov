<?php
/**
 * stranka.php — začiatok a koniec jednoduchých stránok mimo hlavnej appky (4.0):
 * registrácia, Rodina, Môj účet. Rovnaký vzhľad ako Ochrana súkromia (trieda .sukromie),
 * veľké tlačidlá a polia. CDN adresy sú tie isté ako v index.php (CDN_ASSETS v sw.js).
 */

function stranka_zaciatok(string $titul, ?string $spat = null, string $spatText = 'Späť do appky', bool $titulSuData = false): void
{
    ?>
<!DOCTYPE html>
<html <?= preklad_html_atributy() ?>>
<head>
    <meta charset="UTF-8">
    <script src="theme.js"></script>
    <?= preklad_hlavicka() ?>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($titul) ?> — Evidencia receptov</title>
    <meta name="theme-color" content="#B93815">
    <link rel="icon" type="image/png" sizes="192x192" href="app-icons/icon-192.png?v=5">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/400.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/700.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource-variable/newsreader@5.3.0/index.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=85">
</head>
<body>
<main class="sukromie">
    <?php if ($spat !== null): ?>
    <a href="<?= htmlspecialchars($spat) ?>" class="btn btn-outline-secondary sukromie-spat">
        <i class="bi bi-chevron-left" aria-hidden="true"></i> <?= htmlspecialchars($spatText) ?>
    </a>
    <?php endif; ?>
    <h1<?= $titulSuData ? ' translate="no"' : '' ?>><?= htmlspecialchars($titul) ?></h1>
    <?php
}

function stranka_koniec(): void
{
    // 4.0 (prístupnosť): chybová hláška dostane fokus, aby ju čítačka hneď prečítala
    echo "</main>\n<script>document.querySelector('[data-fokus]')?.focus();</script>\n</body>\n</html>\n";
}

/** Hláška po presmerovaní (PRG): uloží sa do session a ukáže raz. */
function stranka_hlaska(?string $text = null, string $druh = 'success'): ?array
{
    if ($text !== null) {
        $_SESSION['stranka_hlaska'] = ['text' => $text, 'druh' => $druh];
        return null;
    }
    $hlaska = $_SESSION['stranka_hlaska'] ?? null;
    unset($_SESSION['stranka_hlaska']);
    return is_array($hlaska) ? $hlaska : null;
}

function stranka_vypis_hlasku(?array $hlaska): void
{
    if (!$hlaska) {
        return;
    }
    $druh = $hlaska['druh'] === 'danger' ? 'danger' : ($hlaska['druh'] === 'warning' ? 'warning' : 'success');
    echo '<div class="alert alert-' . $druh . '" role="' . ($druh === 'danger' ? 'alert' : 'status') . '"'
        . ($druh === 'danger' ? ' tabindex="-1" data-fokus' : '') . '>'
        . htmlspecialchars((string) $hlaska['text']) . '</div>';
}
