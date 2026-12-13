<?php
/**
 * Recepty spriatelenej rodiny (4.2) — len na čítanie. Čo sa dá: pozrieť, dať suroviny do
 * vlastného nákupu a uložiť si kópiu. Autora, históriu varenia ani hodnotenia neukazuje.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/stranka.php';
require_once __DIR__ . '/includes/zdielanie.php';

require_login();
enforce_session_idle_timeout();

$userId = (int) get_current_user_id($pdo);
$povolene = zdielanie_povolene($pdo);
if (!$povolene) {
    header('Location: index.php');
    exit;
}
$pozeratel = je_pozeratel();
$receptId = (int) ($_REQUEST['recept'] ?? 0);
$recept = $receptId > 0 ? zdielanie_recept($pdo, $receptId) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        stranka_hlaska('Vypršala platnosť formulára. Skús to znova.', 'danger');
    } elseif ($pozeratel) {
        stranka_hlaska('Si pozerateľ — v appke si môžeš všetko pozrieť, ale nič nemeníš.', 'danger');
    } elseif (!$recept) {
        stranka_hlaska('Recept neexistuje.', 'danger');
    } elseif (($_POST['akcia'] ?? '') === 'kopia') {
        $v = zdielanie_uloz_kopiu($pdo, $receptId, $userId);
        stranka_hlaska($v['success'] ? 'Recept je uložený medzi vašimi.' : $v['error'], $v['success'] ? 'success' : 'danger');
    } elseif (($_POST['akcia'] ?? '') === 'nakup' && shopping_available($pdo)) {
        $v = shopping_add_recipe($pdo, $receptId, $userId, null, $recept);
        stranka_hlaska($v['success'] ? 'Suroviny sú v nákupe.' : $v['error'], $v['success'] ? 'success' : 'danger');
        if ($v['success']) { // upozornenie ostatným v našej rodine, ako pri vlastnom recepte
            $u = current_user();
            $kto = $u['full_name'] ?? $u['username'] ?? 'Niekto';
            $jedlo = (string) $recept['name'];
            $pocet = (int) $v['added'];
            po_odpovedi(static fn() => shopping_notify($pdo, $userId, $kto, null, null, $pocet, '', $jedlo));
        }
    }
    header('Location: spriatelene.php' . ($recept ? '?recept=' . $receptId : ''));
    exit;
}

$rodinaId = $recept ? (int) $recept['family_id'] : (int) ($_GET['rodina'] ?? array_key_first($povolene));
if (!isset($povolene[$rodinaId])) {
    $rodinaId = (int) array_key_first($povolene);
}
$hlaska = stranka_hlaska();
$kategorie = get_recipe_categories($pdo);

if ($recept) {
    stranka_zaciatok((string) $recept['name'], 'spriatelene.php?rodina=' . $rodinaId, 'Späť na zoznam', true);
} else {
    stranka_zaciatok('Recepty od priateľov', 'index.php');
}
stranka_vypis_hlasku($hlaska);

if ($recept):
    $suroviny = zdielanie_suroviny($pdo, $receptId);
    $meta = array_filter([
        $recept['category'] ? recipe_category_label($kategorie, $recept['category']) : null,
        $recept['prep_time'] ? (int) $recept['prep_time'] . ' min' : null,
        $recept['servings'] ? 'porcie: ' . (int) $recept['servings'] : null,
    ]);
?>
    <p class="sukromie-uvod"><span>Od rodiny:</span> <b translate="no"><?= htmlspecialchars($povolene[$rodinaId]) ?></b></p>
    <?php if ($recept['image_path']): ?>
    <img src="<?= htmlspecialchars((string) $recept['image_path']) ?>" alt="" class="img-fluid rounded-4 mb-3">
    <?php endif; ?>
    <?php if ($meta): ?><p class="text-secondary"><?php foreach ($meta as $m): ?><span class="me-3"><?= htmlspecialchars($m) ?></span><?php endforeach; ?></p><?php endif; ?>

    <?php if ($suroviny): ?>
    <h2>Suroviny</h2>
    <ul class="sukromie-zoznam">
        <?php foreach ($suroviny as $s): ?>
        <li><span><?= htmlspecialchars((string) $s['nazov']) ?></span>
            <?php if ($s['mnozstvo'] !== null): ?><b translate="no"><?= htmlspecialchars(rtrim(rtrim(number_format((float) $s['mnozstvo'], 2, ',', ''), '0'), ',')) ?></b><?php endif; ?>
            <?= htmlspecialchars((string) ($s['jednotka'] ?? '')) ?>
            <?php if (!empty($s['poznamka'])): ?><small translate="no">(<?= htmlspecialchars((string) $s['poznamka']) ?>)</small><?php endif; ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <?php if ($recept['ingredients'] !== null && trim((string) $recept['ingredients']) !== ''): ?>
    <h2>Postup</h2>
    <p translate="no" style="white-space:pre-line"><?= htmlspecialchars((string) $recept['ingredients']) ?></p>
    <?php endif; ?>
    <?php if ($recept['url'] && preg_match('~^https?://~i', (string) $recept['url'])): ?>
    <p><a href="<?= htmlspecialchars((string) $recept['url']) ?>" target="_blank" rel="noopener noreferrer">Odkaz na recept</a></p>
    <?php endif; ?>

    <?php if (!$pozeratel): ?>
    <form method="post" class="stranka-formular mt-4">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token()) ?>">
        <input type="hidden" name="recept" value="<?= $receptId ?>">
        <button type="submit" name="akcia" value="kopia" class="btn btn-primary btn-lg w-100 sukromie-tlacidlo mb-2">
            <i class="bi bi-bookmark-plus me-2" aria-hidden="true"></i>Uložiť k nám
        </button>
        <?php if ($suroviny && shopping_available($pdo)): ?>
        <button type="submit" name="akcia" value="nakup" class="btn btn-outline-primary btn-lg w-100 sukromie-tlacidlo">
            <i class="bi bi-cart-plus me-2" aria-hidden="true"></i>Do nákupu
        </button>
        <?php endif; ?>
    </form>
    <?php endif; ?>
<?php else: ?>
    <?php if (count($povolene) > 1): ?>
    <nav class="d-grid gap-2 mb-3" aria-label="Rodiny">
        <?php foreach ($povolene as $id => $nazov): ?>
        <a href="spriatelene.php?rodina=<?= (int) $id ?>" class="btn btn-lg <?= $id === $rodinaId ? 'btn-primary' : 'btn-outline-primary' ?>"<?= $id === $rodinaId ? ' aria-current="page"' : '' ?> translate="no"><?= htmlspecialchars($nazov) ?></a>
        <?php endforeach; ?>
    </nav>
    <?php else: ?>
    <p class="sukromie-uvod"><span>Od rodiny:</span> <b translate="no"><?= htmlspecialchars($povolene[$rodinaId]) ?></b></p>
    <?php endif; ?>
    <?php $recepty = zdielanie_recepty($pdo, $rodinaId); ?>
    <?php if (!$recepty): ?>
    <p>Táto rodina zatiaľ nemá recepty na pozeranie.</p>
    <?php else: ?>
    <label class="form-label" for="hladajCudzie">Hľadať</label>
    <input type="search" class="form-control form-control-lg mb-3" id="hladajCudzie" autocomplete="off">
    <div class="list-group" id="cudzieRecepty">
        <?php foreach ($recepty as $r): ?>
        <a href="spriatelene.php?recept=<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3 py-3 fs-5"
           data-hladaj="<?= htmlspecialchars(surovina_key((string) $r['name'])) ?>">
            <?php if ($r['image_path']): ?><img src="<?= htmlspecialchars((string) $r['image_path']) ?>" alt="" width="72" height="72" class="rounded-3 object-fit-cover flex-shrink-0" loading="lazy"><?php endif; ?>
            <span translate="no"><?= htmlspecialchars((string) $r['name']) ?></span>
        </a>
        <?php endforeach; ?>
    </div>
    <script>
    document.getElementById('hladajCudzie').addEventListener('input', (e) => {
        const co = e.target.value.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
        document.querySelectorAll('#cudzieRecepty a').forEach((a) => a.classList.toggle('d-none', !a.dataset.hladaj.includes(co)));
    });
    </script>
    <?php endif; ?>
<?php endif;
stranka_koniec();
