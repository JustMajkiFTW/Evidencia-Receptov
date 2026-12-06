<?php
/**
 * Správa — Kuchárske weby (len admin, verzia 3.10).
 * Weby, na ktorých appka hľadá recepty (tip na dnešný obed, tip týždňa, Varečka), v poradí priority:
 * najprv sa hľadá na prvom webe, na ďalších až keď tam nie je dosť receptov. Web sa dá pridať, posunúť,
 * vypnúť alebo zmazať a recept z neho vyskúšať. Bez tabuľky z migrácie 3.10 stránka ukáže tri pôvodné weby.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/sprava.php';
require_once __DIR__ . '/../includes/letaky.php';
require_admin();

$message = null;
$error = null;
$skuska = null;
$skuskaAdresa = '';
$hladanieSkuska = null;   // 3.11: Vyskúšať hľadanie na webe
$hladanieWeb = '';
$hladanieSlovo = '';
$vDb = weby_v_db($pdo);
$csrfToken = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $webId = (int) ($_POST['web_id'] ?? 0);
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $error = 'Vypršala platnosť formulára, skús to znova.';
    } elseif ($action === 'web_tipy_znova') {
        // Hľadať tipy z webov znova pre všetky obchody s akciami (trvá aj minútu-dve, AI hľadá na každom webe)
        if (!weby_zapnute() || !letaky_available($pdo) || !letaky_akcie_zapnute()) {
            $error = 'Tipy z webov sa teraz hľadať nedajú (pozri upozornenie nižšie, alebo nie sú zapnuté letáky).';
        } else {
            session_write_close();
            ignore_user_abort(true);
            @set_time_limit(900);
            $akcie = letaky_aktualne_akcie($pdo);
            $pocet = 0;
            foreach (array_unique(array_column($akcie, 'obchod')) as $obchod) {
                $pocet += count(weby_uvod_priprav_obchod($akcie, $obchod));
            }
            $message = $akcie ? 'Hotovo, tipov z webov: ' . $pocet . '. Podrobnosti sú nižšie.' : 'Z letákov nie sú načítané žiadne akcie, tipy nie je podľa čoho hľadať.';
        }
    } elseif ($action === 'web_hladanie_skus') {
        $hladanieWeb = (string) ($_POST['web'] ?? '');
        $hladanieSlovo = trim((string) ($_POST['slovo'] ?? ''));
        if ($hladanieSlovo === '' || !isset(weby_zoznam()[$hladanieWeb])) {
            $error = 'Vyber zapnutý web a napíš, čo hľadať.';
        } else {
            @set_time_limit(180);
            $hladanieSkuska = weby_hladaj_priamo_podrobne($hladanieSlovo, $hladanieWeb, 4);
        }
    } elseif ($action === 'web_hladanie' && $vDb) {
        $vysledok = weby_nastav_hladanie($pdo, $webId, (string) ($_POST['hladanie'] ?? ''));
        if ($vysledok['success']) { $message = 'Adresa hľadania uložená.'; } else { $error = $vysledok['error']; }
    } elseif ($action === 'web_skus') {
        // Vyskúšať recept: appka ho otvorí znova (bez uloženej kópie) a ukáže, čo z neho prečíta
        $skuskaAdresa = trim((string) ($_POST['adresa'] ?? ''));
        $skuska = weby_nacitaj($skuskaAdresa, true);
    } elseif (!$vDb) {
        $error = 'Na úpravu webov treba najprv naimportovať sql/migracia-3.10.sql.';
    } elseif ($action === 'web_pridat') {
        $vysledok = weby_pridaj($pdo, (string) ($_POST['nazov'] ?? ''), (string) ($_POST['adresa'] ?? ''));
        if ($vysledok['success']) { $message = 'Web pridaný na koniec poradia.'; } else { $error = $vysledok['error']; }
    } elseif ($action === 'web_hore' || $action === 'web_dole') {
        weby_posun($pdo, $webId, $action === 'web_hore' ? -1 : 1);
    } elseif ($action === 'web_prepni') {
        weby_prepni($pdo, $webId);
    } elseif ($action === 'web_zmazat') {
        weby_zmaz($pdo, $webId);
        $message = 'Web zmazaný.';
    }
}

$weby = array_values(weby_vsetky(true));
$zapnute = count(weby_zoznam());
$maHladanie = $vDb && weby_ma_hladanie($pdo);
$stavTipov = letaky_available($pdo) && letaky_akcie_zapnute() ? weby_stav_tipov(letaky_aktualne_akcie($pdo)) : [];
$zaznam = weby_zaznam();
$preco = match (true) {
    ai_env('RECEPTY_WEBY') === '0' => 'Hľadanie na weboch je vypnuté (RECEPTY_WEBY=0 v includes/.env).',
    weby_ai_sluzby() === [] => 'Na hľadanie treba v includes/.env kľúč Claude (ANTHROPIC_API_KEY) alebo Gemini (GEMINI_API_KEY).',
    $zapnute === 0 => 'Žiadny web nie je zapnutý, appka teraz na weboch nehľadá.',
    default => null,
};

sprava_zaciatok($pdo, 'weby', 'Kuchárske weby');
?>
    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <?php if (!$vDb): ?>
        <div class="sprava-upozornenie">
            <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
            <div>Na pridávanie webov a zmenu poradia treba v phpMyAdmin naimportovať <code>sql/migracia-3.10.sql</code>.
                Dovtedy appka hľadá na troch weboch nižšie.</div>
        </div>
    <?php else: ?>
        <p class="sprava-popis">
            Na týchto weboch appka hľadá recepty pre <strong>Tip na dnešný obed</strong>, tip týždňa a pre Varečku („nájdi na internete…").
            Hľadá <strong>v tomto poradí</strong>: najprv na prvom webe, na ďalšom až vtedy, keď na predošlých nenájde dosť receptov.
            Vypnutý web sa nehľadá. Appka rešpektuje robots.txt webu, nič nesťahuje hromadne a pri recepte vždy ukáže zdroj s odkazom.
        </p>
        <form method="post" class="sprava-karta sprava-pridat" aria-label="Pridať web">
            <input type="hidden" name="action" value="web_pridat">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <label class="form-label" for="novyWebNazov">Názov webu</label>
            <input type="text" name="nazov" id="novyWebNazov" class="form-control mb-2" maxlength="60" placeholder="napr. Dobrú chuť" required>
            <label class="form-label" for="novyWebAdresa">Adresa webu</label>
            <div class="sprava-riadok-pola">
                <input type="text" name="adresa" id="novyWebAdresa" class="form-control" maxlength="300" inputmode="url"
                       placeholder="napr. https://dobruchut.aktuality.sk/" required>
                <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-plus-lg" aria-hidden="true"></i>Pridať</button>
            </div>
        </form>
    <?php endif; ?>

    <?php if ($preco): ?>
        <div class="sprava-upozornenie mt-3"><i class="bi bi-info-circle" aria-hidden="true"></i><div><?= htmlspecialchars($preco) ?></div></div>
    <?php endif; ?>

    <h2 class="sprava-nadpis">Poradie webov <span class="sprava-pocet"><?= count($weby) ?></span></h2>
    <?php if (!$weby): ?>
        <p class="sprava-popis">Zatiaľ tu nie je žiadny web. Pridaj ho vyššie.</p>
    <?php endif; ?>
    <ol class="sprava-zoznam kategorie-zoznam weby-zoznam">
        <?php foreach ($weby as $i => $w): ?>
            <li class="sprava-polozka kategoria-riadok<?= $w['zapnuty'] ? '' : ' web-vypnuty' ?>">
                <span class="kategoria-cislo" aria-hidden="true"><?= $i + 1 ?></span>
                <div class="web-info">
                    <span class="kategoria-nazov-text"><?= htmlspecialchars($w['nazov']) ?></span>
                    <a class="web-domena" href="https://<?= htmlspecialchars($w['domena']) ?>/" target="_blank" rel="noopener"><?= htmlspecialchars($w['domena']) ?></a>
                    <?php $zistena = weby_sablona_zistena($w['domena']); ?>
                    <span class="web-hladanie-info">Hľadanie: <?= !empty($w['hladanie']) ? htmlspecialchars((string) $w['hladanie']) . ' (zadané)'
                        : ($zistena === null ? 'zistí sa pri prvom hľadaní' : ($zistena === '-' ? '<strong>appka ho na webe nenašla</strong> — zadaj ho nižšie' : htmlspecialchars($zistena) . ' (zistené)')) ?></span>
                    <?php if ($maHladanie): ?>
                    <details class="web-hladanie">
                        <summary>Adresa hľadania</summary>
                        <form method="post" class="sprava-riadok-pola mt-1">
                            <input type="hidden" name="action" value="web_hladanie">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                            <input type="hidden" name="web_id" value="<?= (int) $w['id'] ?>">
                            <input type="text" name="hladanie" class="form-control" maxlength="300" inputmode="url" value="<?= htmlspecialchars((string) ($w['hladanie'] ?? '')) ?>"
                                   placeholder="https://<?= htmlspecialchars($w['domena']) ?>/…?q=test" aria-label="Adresa hľadania na <?= htmlspecialchars($w['nazov']) ?>">
                            <button type="submit" class="btn sprava-tlacidlo sprava-vedlajsie"><i class="bi bi-check-lg" aria-hidden="true"></i>Uložiť</button>
                        </form>
                        <div class="small text-secondary mt-1">Na webe vyhľadaj slovo <strong>test</strong> a vlož sem adresu stránky s výsledkami. Prázdne = appka si ho zistí sama.</div>
                    </details>
                    <?php endif; ?>
                </div>
                <div class="kategoria-spodok">
                    <span class="badge <?= $w['zapnuty'] ? 'text-bg-success' : 'text-bg-secondary' ?> web-stav"><?= $w['zapnuty'] ? 'Zapnutý' : 'Vypnutý' ?></span>
                    <?php if ($vDb): ?>
                        <div class="kategoria-akcie">
                            <?php foreach ([['web_hore', 'bi-arrow-up', 'Posunúť vyššie', $i === 0],
                                            ['web_dole', 'bi-arrow-down', 'Posunúť nižšie', $i === count($weby) - 1]] as [$akcia, $ikona, $popis, $vypnute]): ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="<?= $akcia ?>">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                    <input type="hidden" name="web_id" value="<?= (int) $w['id'] ?>">
                                    <button type="submit" class="btn sprava-tlacidlo sprava-vedlajsie sprava-ikona" title="<?= $popis ?>"
                                            aria-label="<?= $popis ?>: <?= htmlspecialchars($w['nazov']) ?>"<?= $vypnute ? ' disabled' : '' ?>>
                                        <i class="bi <?= $ikona ?>" aria-hidden="true"></i>
                                    </button>
                                </form>
                            <?php endforeach; ?>
                            <form method="post">
                                <input type="hidden" name="action" value="web_prepni">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="web_id" value="<?= (int) $w['id'] ?>">
                                <button type="submit" class="btn sprava-tlacidlo sprava-vedlajsie" aria-label="<?= $w['zapnuty'] ? 'Vypnúť' : 'Zapnúť' ?> <?= htmlspecialchars($w['nazov']) ?>">
                                    <i class="bi <?= $w['zapnuty'] ? 'bi-pause-circle' : 'bi-play-circle' ?>" aria-hidden="true"></i><?= $w['zapnuty'] ? 'Vypnúť' : 'Zapnúť' ?>
                                </button>
                            </form>
                            <form method="post" onsubmit="return confirm('Naozaj zmazať web <?= htmlspecialchars(addslashes($w['nazov']), ENT_QUOTES) ?>?');">
                                <input type="hidden" name="action" value="web_zmazat">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <input type="hidden" name="web_id" value="<?= (int) $w['id'] ?>">
                                <button type="submit" class="btn sprava-tlacidlo sprava-zmazat sprava-ikona" title="Zmazať web"
                                        aria-label="Zmazať web <?= htmlspecialchars($w['nazov']) ?>">
                                    <i class="bi bi-trash" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if ($stavTipov): ?>
    <h2 class="sprava-nadpis">Tipy na obed z webov</h2>
    <p class="sprava-popis">Pre každý obchod appka hľadá na weboch recepty, na ktoré sú v akcii aspoň <?= LETAKY_MIN_SUROVIN ?> suroviny.
        Hľadá sama na pozadí po novom letáku (a keď nič nenájde, znova o 12 hodín, pri chybe AI o hodinu).</p>
    <ul class="sprava-zoznam web-tipy-stav">
        <?php foreach ($stavTipov as $t): ?>
            <li class="sprava-polozka">
                <strong><?= htmlspecialchars($t['nazov']) ?></strong>
                <span class="text-secondary">— <?= $t['surovin'] ?> surovín v akcii<?php if ($t['cas']): ?>, hľadalo sa <?= htmlspecialchars(date('j. n. H:i', $t['cas'])) ?><?= $t['aktualne'] ? '' : ' (pre staršie akcie alebo iné weby)' ?><?php else: ?>, ešte sa nehľadalo<?php endif; ?></span>
                <?php if ($t['tipy']): ?>
                    <ul class="mb-0"><?php foreach ($t['tipy'] as $tip): ?>
                        <li><a href="<?= htmlspecialchars((string) $tip['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars((string) $tip['nazov']) ?></a>
                            (<?= htmlspecialchars((string) weby_nazov($tip['web'] ?? null)) ?>, <?= count($tip['suroviny'] ?? []) ?> v akcii)</li>
                    <?php endforeach; ?></ul>
                <?php elseif ($t['chyba']): ?>
                    <div class="text-danger small">AI zlyhala: <?= htmlspecialchars((string) $t['chyba']) ?></div>
                <?php elseif ($t['cas']): ?>
                    <div class="small">Nenašiel sa recept s aspoň <?= LETAKY_MIN_SUROVIN ?> surovinami v akcii — tip na obed je zatiaľ z kuchárok alebo z appky.</div>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="post" class="mt-2" onsubmit="this.querySelector('button').disabled = true; this.querySelector('button').textContent = 'Hľadám… (aj 1–2 minúty)';">
        <input type="hidden" name="action" value="web_tipy_znova">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-arrow-repeat" aria-hidden="true"></i>Hľadať tipy znova</button>
    </form>
    <?php endif; ?>

    <?php if ($zaznam): ?>
    <details class="sprava-karta mt-3 web-zaznam">
        <summary class="fw-bold">Čo appka na weboch robila (záznam, najnovšie hore)</summary>
        <pre class="mt-2 mb-0"><?= htmlspecialchars(implode("\n", $zaznam)) ?></pre>
    </details>
    <?php endif; ?>

    <h2 class="sprava-nadpis">Vyskúšať hľadanie</h2>
    <p class="sprava-popis">Appka vyhľadá na webe (jeho vlastným vyhľadávaním, bez AI) a ukáže, aké recepty našla a ktoré sa nehodia a prečo.</p>
    <form method="post" class="sprava-karta" aria-label="Vyskúšať hľadanie">
        <input type="hidden" name="action" value="web_hladanie_skus">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="sprava-riadok-pola">
            <select name="web" class="form-select" aria-label="Web">
                <?php foreach (weby_zoznam() as $kluc => $w): ?>
                    <option value="<?= htmlspecialchars($kluc) ?>"<?= $kluc === $hladanieWeb ? ' selected' : '' ?>><?= htmlspecialchars($w['nazov']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="slovo" class="form-control" maxlength="100" placeholder="napr. kuracie prsia" value="<?= htmlspecialchars($hladanieSlovo) ?>" aria-label="Čo hľadať" required>
            <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-search" aria-hidden="true"></i>Hľadať</button>
        </div>
    </form>
    <?php if ($hladanieSkuska !== null): ?>
        <div class="sprava-karta mt-3 web-skuska">
            <?php if ($hladanieSkuska['url']): ?><div class="small text-secondary">Hľadanie: <a href="<?= htmlspecialchars($hladanieSkuska['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($hladanieSkuska['url']) ?></a></div><?php endif; ?>
            <?php if ($hladanieSkuska['chyba']): ?><p class="text-danger fw-bold mb-1"><?= htmlspecialchars($hladanieSkuska['chyba']) ?></p><?php endif; ?>
            <?php if ($hladanieSkuska['recepty']): ?>
                <p class="text-success fw-bold mt-2 mb-1">Recepty, ktoré sa hodia (<?= count($hladanieSkuska['recepty']) ?>):</p>
                <ul><?php foreach ($hladanieSkuska['recepty'] as $r): ?>
                    <li><a href="<?= htmlspecialchars($r['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($r['nazov'] ?: $r['url']) ?></a> — <?= (int) $r['suroviny'] ?> surovín</li>
                <?php endforeach; ?></ul>
            <?php endif; ?>
            <?php if ($hladanieSkuska['zamietnute']): ?>
                <p class="fw-bold mt-2 mb-1">Nehodí sa:</p>
                <ul class="mb-0"><?php foreach ($hladanieSkuska['zamietnute'] as $u => $dovod): ?>
                    <li><a href="<?= htmlspecialchars($u) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($u) ?></a> — <?= htmlspecialchars($dovod) ?></li>
                <?php endforeach; ?></ul>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <h2 class="sprava-nadpis">Vyskúšať recept</h2>
    <p class="sprava-popis">Vlož odkaz na jeden recept z niektorého zapnutého webu a appka ukáže, čo z neho prečíta.
        Na tip na obed treba, aby našla zoznam surovín.</p>
    <form method="post" class="sprava-karta" aria-label="Vyskúšať recept">
        <input type="hidden" name="action" value="web_skus">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <div class="sprava-riadok-pola">
            <input type="url" name="adresa" class="form-control" maxlength="500" placeholder="https://…" value="<?= htmlspecialchars($skuskaAdresa) ?>"
                   aria-label="Odkaz na recept" required>
            <button type="submit" class="btn sprava-tlacidlo sprava-hlavne"><i class="bi bi-search" aria-hidden="true"></i>Vyskúšať</button>
        </div>
    </form>
    <?php if ($skuska !== null): ?>
        <?php if (isset($skuska['chyba'])): ?>
            <div class="alert alert-danger mt-3 web-skuska"><?= htmlspecialchars($skuska['chyba']) ?></div>
        <?php else: ?>
            <div class="sprava-karta mt-3 web-skuska">
                <div class="fw-bold fs-5"><?= htmlspecialchars($skuska['nazov'] ?: 'Bez názvu') ?></div>
                <div class="text-secondary"><?= htmlspecialchars($skuska['web_nazov']) ?><?= $skuska['autor'] ? ', autor: ' . htmlspecialchars($skuska['autor']) : '' ?>
                    <?= $skuska['porcie'] ? ' · ' . (int) $skuska['porcie'] . ' porcie' : '' ?><?= $skuska['cas'] ? ' · ' . (int) $skuska['cas'] . ' min' : '' ?></div>
                <?php if ($skuska['suroviny']): ?>
                    <p class="mt-2 mb-1 text-success fw-bold"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>
                        Údaje receptu sú v poriadku: <?= count($skuska['suroviny']) ?> surovín, <?= count($skuska['postup']) ?> krokov postupu. Hodí sa aj na tip na obed.</p>
                    <ul class="mb-0"><?php foreach (array_slice($skuska['suroviny'], 0, 8) as $riadok): ?><li><?= htmlspecialchars($riadok) ?></li><?php endforeach; ?>
                        <?php if (count($skuska['suroviny']) > 8): ?><li>…</li><?php endif; ?></ul>
                <?php else: ?>
                    <p class="mt-2 mb-0 text-warning-emphasis fw-bold"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>
                        Stránka nemá údaje receptu (schema.org). Varečka ju prečíta aj tak (z textu stránky), ale na tip na obed sa recepty z nej nedostanú.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
<?php sprava_koniec($pdo); ?>
</body>
</html>
