<?php
/**
 * Správa — Rodiny (4.0, len správca appky): všetky rodiny v appke, ich členovia,
 * recepty, kuchárky a dnešné použitie AI. Pri každej rodine limity (AI na človeka
 * za deň, najviac receptov, kuchárok a členov), poznámka a zablokovanie.
 * Prázdny limit = predvolený pre všetky rodiny, 0 = bez limitu.
 * Do receptov a údajov rodín správca appky nevidí.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sprava.php';
require_once __DIR__ . '/../includes/ai.php';
require_once __DIR__ . '/../includes/asistent.php';
require_once __DIR__ . '/../includes/hlas.php';
require_once __DIR__ . '/../includes/kucharky.php';
require_once __DIR__ . '/../includes/rozhovor.php';
require_admin();

$message = null;
$error = null;
$rodinyZapnute = rodiny_zapnute($pdo);
$limityZapnute = rodina_limity_zapnute($pdo);

if ($rodinyZapnute && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rodinaId = (int) ($_POST['rodina_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Vypršala platnosť formulára, skús to znova.';
    } elseif (!rodina_info($pdo, $rodinaId)) {
        $error = 'Rodina sa nenašla.';
    } elseif ($action === 'rodina_blok') {
        // Zablokovaná rodina sa neprihlási (auth_obnov_rolu), jej dáta ostanú
        if ($rodinaId === (int) rodina_id()) {
            $error = 'Vlastnú rodinu zablokovať nemôžeš.';
        } else {
            $zablokovat = !empty($_POST['zablokovat']);
            rodina_zablokuj($pdo, $rodinaId, $zablokovat);
            $message = $zablokovat ? 'Rodina je zablokovaná.' : 'Rodina je odblokovaná.';
        }
    } elseif ($action === 'rodina_rozhovor') {
        $povolit = !empty($_POST['povolit']);
        rozhovor_povol($pdo, 'rodiny', $rodinaId, $povolit);
        $message = $povolit ? 'Rodina má povolený Rozhovor.' : 'Rozhovor je pre rodinu vypnutý.';
    } elseif ($action === 'rodina_ai') {
        $povolit = !empty($_POST['povolit']);
        rodina_povol_ai($pdo, $rodinaId, $povolit);
        $message = $povolit ? 'Rodina má povolenú umelú inteligenciu.' : 'Umelá inteligencia je pre rodinu vypnutá.';
    } elseif ($action === 'rodina_limity' && $limityZapnute) {
        $v = rodina_uloz_limity($pdo, $rodinaId, (array) ($_POST['limit'] ?? []), (string) ($_POST['poznamka'] ?? ''));
        if ($v['success']) {
            $message = 'Limity rodiny sú uložené. Platia hneď.';
        } else {
            $error = $v['error'];
        }
    }
}

$rodiny = rodiny_prehlad($pdo);
$predvolene = [];
foreach (array_keys(RODINA_LIMITY) as $kluc) {
    $predvolene[$kluc] = rodina_limit_predvoleny($kluc);
}
$otvorena = (int) ($_POST['rodina_id'] ?? 0);
$csrfToken = csrf_token();
$rozhovorZapnuty = ai_env('ROZHOVOR') === '1' && rozhovor_stlpce($pdo);
$limitText = static fn(int $n): string => $n > 0 ? (string) $n : 'bez limitu';

sprava_zaciatok($pdo, 'rodiny', 'Rodiny');
?>
    <?php if ($message): ?><div class="alert alert-success" role="status"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (!$rodinyZapnute): ?>
    <p class="sprava-popis">Rodiny ešte nie sú zapnuté — spusti <code>sql/migracia-4.0.sql</code>.</p>
    <?php else: ?>
    <p class="sprava-popis">Všetky rodiny v appke. Pri každej nastavíš limity: prázdne pole = predvolené pre všetky rodiny, 0 = bez limitu.
        Limity AI sú na jedného človeka za deň, celá rodina spolu môže najviac dvojnásobok. Zablokovaná rodina sa do appky neprihlási, jej recepty ostanú.</p>
    <?php if (!$limityZapnute): ?>
    <div class="alert alert-warning" role="status">Limity rodín ešte nie sú v databáze. Spusti znova <code>sql/migracia-4.0.sql</code>.</div>
    <?php endif; ?>

    <h2 class="sprava-nadpis">Rodiny <span class="sprava-pocet"><?= count($rodiny) ?></span></h2>
    <ul class="sprava-zoznam">
        <?php foreach ($rodiny as $r):
            $id = (int) $r['id'];
            $vlastna = $id === (int) rodina_id();
            $aktivna = (int) $r['aktivna'] === 1;
            $ai = !array_key_exists('ai_povolene', $r) || (int) $r['ai_povolene'] === 1;
            $max = static fn(string $kluc): int => ($r[$kluc] ?? null) === null ? $predvolene[$kluc] : (int) $r[$kluc]; ?>
        <li class="sprava-polozka sprava-rodina">
            <div class="sprava-rodina-hlava">
                <div>
                    <strong class="sprava-rodina-nazov" translate="no"><?= htmlspecialchars($r['nazov']) ?></strong>
                    <?php if (!$aktivna): ?><span class="sprava-odznak je-pozeratel">Zablokovaná</span><?php endif; ?>
                    <?php if ($vlastna): ?><span class="sprava-odznak je-ty">Tvoja</span><?php endif; ?>
                    <?php if (!$ai): ?><span class="sprava-odznak je-pozeratel">Bez AI</span><?php endif; ?>
                    <?php $smieRozhovor = $rozhovorZapnuty && (int) ($r['rozhovor_povoleny'] ?? 0) === 1; ?>
                    <?php if ($smieRozhovor): ?><span class="sprava-odznak je-ty">Rozhovor</span><?php endif; ?>
                    <div class="sprava-pouzivatel-detail">
                        Členovia <?= (int) $r['clenov'] ?> / <?= $limitText($max('max_clenov')) ?>
                        · recepty <?= (int) $r['receptov'] ?> / <?= $limitText($max('max_receptov')) ?>
                        · kuchárky <?= (int) $r['kucharok'] ?> / <?= $limitText($max('max_kucharok')) ?>
                        · AI dnes <?= (int) $r['ai_dnes'] ?>
                        · od <?= htmlspecialchars(date('j. n. Y', strtotime((string) $r['created_at']))) ?>
                    </div>
                    <?php if (!empty($r['poznamka'])): ?><div class="sprava-rodina-poznamka" translate="no"><i class="bi bi-sticky" aria-hidden="true"></i> <?= htmlspecialchars((string) $r['poznamka']) ?></div><?php endif; ?>
                </div>
            </div>
            <div class="sprava-akcie">
                <?php if ($limityZapnute): ?>
                <details class="sprava-rozbal"<?= $otvorena === $id ? ' open' : '' ?>>
                    <summary class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-sliders" aria-hidden="true"></i>Limity</summary>
                    <form method="post" class="sprava-rozbal-form sprava-limity">
                        <input type="hidden" name="action" value="rodina_limity">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="rodina_id" value="<?= $id ?>">
                        <?php foreach (RODINA_LIMITY as $kluc => [$nazov, $jednotka, $ikona]): ?>
                        <div class="sprava-limit">
                            <label class="form-label" for="limit-<?= $id ?>-<?= $kluc ?>"><i class="bi <?= $ikona ?>" aria-hidden="true"></i> <?= htmlspecialchars($nazov) ?></label>
                            <input type="number" min="0" step="1" inputmode="numeric" class="form-control" id="limit-<?= $id ?>-<?= $kluc ?>"
                                   name="limit[<?= $kluc ?>]" value="<?= ($r[$kluc] ?? null) === null ? '' : (int) $r[$kluc] ?>"
                                   placeholder="<?= htmlspecialchars('predvolené ' . $limitText($predvolene[$kluc])) ?>" aria-describedby="limit-<?= $id ?>-<?= $kluc ?>-popis">
                            <div class="sprava-pomoc" id="limit-<?= $id ?>-<?= $kluc ?>-popis"><span><?= htmlspecialchars($jednotka) ?></span> · <span><?= htmlspecialchars('predvolené ' . $limitText($predvolene[$kluc])) ?></span></div>
                        </div>
                        <?php endforeach; ?>
                        <div class="sprava-limit sprava-limit-siroky">
                            <label class="form-label" for="poznamka-<?= $id ?>">Poznámka <span class="sprava-nepovinne">(vidíš ju len ty)</span></label>
                            <input type="text" class="form-control" id="poznamka-<?= $id ?>" name="poznamka" maxlength="255"
                                   value="<?= htmlspecialchars((string) ($r['poznamka'] ?? '')) ?>" placeholder="napr. podporili projekt">
                        </div>
                        <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-check-lg" aria-hidden="true"></i>Uložiť limity</button>
                    </form>
                </details>
                <?php endif; ?>
                <?php if ($rozhovorZapnuty): ?>
                <form method="post">
                    <input type="hidden" name="action" value="rodina_rozhovor">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="rodina_id" value="<?= $id ?>">
                    <input type="hidden" name="povolit" value="<?= $smieRozhovor ? '' : '1' ?>">
                    <button type="submit" class="btn sprava-tlacidlo <?= $smieRozhovor ? 'sprava-vedlajsie' : 'sprava-hlavne' ?>">
                        <i class="bi bi-soundwave" aria-hidden="true"></i><?= $smieRozhovor ? 'Vypnúť Rozhovor' : 'Povoliť Rozhovor' ?>
                    </button>
                </form>
                <?php endif; ?>
                <?php if (!$vlastna && array_key_exists('ai_povolene', $r)): ?>
                <form method="post">
                    <input type="hidden" name="action" value="rodina_ai">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="rodina_id" value="<?= $id ?>">
                    <input type="hidden" name="povolit" value="<?= $ai ? '' : '1' ?>">
                    <button type="submit" class="btn sprava-tlacidlo <?= $ai ? 'sprava-vedlajsie' : 'sprava-hlavne' ?>">
                        <i class="bi bi-stars" aria-hidden="true"></i><?= $ai ? 'Vypnúť AI' : 'Povoliť AI' ?>
                    </button>
                </form>
                <?php endif; ?>
                <?php if (!$vlastna): ?>
                <form method="post"<?= $aktivna ? ' onsubmit="return confirm(\'Zablokovať túto rodinu? Jej členovia sa neprihlásia.\');"' : '' ?>>
                    <input type="hidden" name="action" value="rodina_blok">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="rodina_id" value="<?= $id ?>">
                    <input type="hidden" name="zablokovat" value="<?= $aktivna ? '1' : '' ?>">
                    <button type="submit" class="btn sprava-tlacidlo <?= $aktivna ? 'sprava-zmazat' : 'sprava-vedlajsie' ?>">
                        <i class="bi <?= $aktivna ? 'bi-slash-circle' : 'bi-check-circle' ?>" aria-hidden="true"></i><?= $aktivna ? 'Zablokovať' : 'Odblokovať' ?>
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
<?php sprava_koniec($pdo); ?>
</body>
</html>
