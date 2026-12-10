<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/objednavky.php';
require_once __DIR__ . '/includes/mcp.php'; // AI asistent cez MCP (verzia 2.6), vstup pre asistenta je mcp.php
require_once __DIR__ . '/includes/asistent.php'; // AI asistent priamo v appke (verzia 2.7)
require_once __DIR__ . '/includes/vyziva.php'; // výživové hodnoty (verzia 3.0)
require_once __DIR__ . '/includes/hlas.php'; // AI hlas asistenta (verzia 3.5)
// ?recept=ID (odkaz z upozornenia) otvorí náhľad daného receptu. Ak treba najprv
// prihlásenie, číslo receptu sa prenesie cez login.php a vráti späť sem.
$openRecipeId = (isset($_GET['recept']) && ctype_digit((string) $_GET['recept'])) ? (int) $_GET['recept'] : 0;
// ?objednavka=ID (upozornenie na objednané jedlo, verzia 2.5) otvorí náhľad objednávky — prenáša sa rovnako.
$openObjednavkaId = (isset($_GET['objednavka']) && ctype_digit((string) $_GET['objednavka'])) ? (int) $_GET['objednavka'] : 0;
// ?tip=ID (upozornenie „suroviny sú v akcii", verzia 3.6) pridá suroviny z tipu do nákupu — prenáša sa rovnako.
$openTipId = (isset($_GET['tip']) && ctype_digit((string) $_GET['tip'])) ? (int) $_GET['tip'] : 0;
$keepQuery = $openRecipeId > 0 ? 'recept=' . $openRecipeId : ($openObjednavkaId > 0 ? 'objednavka=' . $openObjednavkaId
    : ($openTipId > 0 ? 'tip=' . $openTipId : ''));
require_login($keepQuery); // presmeruje na prihlásenie, ak nie si prihlásený
enforce_session_idle_timeout($keepQuery);

// Ak PHP dostane POST request väčší než 'post_max_size' z php.ini, celé
// $_POST aj $_FILES sú tíchо prázdne (aj keď Content-Length > 0). Bez tejto
// kontroly by appka v takom prípade len vyrenderovala normálnu stránku
// (status 200, plný HTML) namiesto JSON-u, čo v JS vyzerá ako "chyba pripojenia".
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($_POST) && empty($_FILES)) {
    $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLength > 0) {
        debug_log('POST_MAX_SIZE PRESIAHNUTÝ: Content-Length=' . $contentLength . ' (php.ini post_max_size=' . ini_get('post_max_size') . ')');
        header('Content-Type: application/json; charset=utf-8');
        http_response_code(413);
        echo json_encode(['success' => false, 'error' => 'Fotka je príliš veľká pre limit servera. Skús menšiu fotku (appka ju teraz pred odoslaním sama zmenší, skús to prosím znova).']);
        exit;
    }
}

$action = $_POST['action'] ?? $_GET['action'] ?? null;

/* ------------------------------------------------------------------ */
/* AJAX akcie nad receptami — všetky vyžadujú platný CSRF token         */
/* ------------------------------------------------------------------ */
if (in_array($action, ['add_recipe', 'update_recipe', 'mark_made', 'delete_recipe', 'delete_photo', 'get_logs', 'rate_recipe', 'save_push_subscription',
        'shopping_get', 'shopping_add_recipe', 'shopping_add_item', 'shopping_toggle', 'shopping_delete', 'shopping_clear', 'shopping_set_qty', 'prehliadka_hotova', 'prehliadka_stav', 'prehliadka_rada',
        'ai_rozpoznaj', 'objednavky_get', 'objednavka_ulozit', 'objednavka_zmazat', 'objednavka_hodnotit',
        'ai_pripojenia_get', 'ai_pripojenie_vytvor', 'ai_pripojenie_zrus', 'asistent', 'asistent_hlas', 'hlas_priprav', 'letaky_get', 'letaky_kontrola', 'letak_nahraj', 'letak_precitaj',
        'letak_tip_do_nakupu', 'letak_recept_do_nakupu', 'letak_kucharka_do_nakupu', 'letak_web_do_nakupu', 'web_recept', 'letaky_uvod_priprav', 'jazyk_nastav', 'preklad_doplnit', 'preklad_vopred'], true)
        && $_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    try {

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Neplatný bezpečnostný token. Obnov stránku a skús znova.']);
        exit;
    }

    $user = current_user();
    $userId = get_current_user_id($pdo);

    if ($userId === null) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Tvoj účet sa nepodarilo nájsť v databáze.']);
        exit;
    }

    // Pozerateľ (3.8) appku len pozerá — zápis server odmietne, aj keby ho niekto poslal mimo tlačidiel appky.
    if (je_pozeratel() && !in_array($action, POZERATEL_AKCIE, true)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Si pozerateľ — v appke si môžeš všetko pozrieť, ale nič nemeníš.']);
        exit;
    }

    // Spoločné načítanie nových polí pre oba prípady
    $ingredients = !empty($_POST['ingredients']) ? $_POST['ingredients'] : null;
    // 3.21: odkaz len http/https (bez javascript:, data:) — pozri bezpecna_url()
    $url = bezpecna_url($_POST['url'] ?? '');
    if ($url === null && in_array($action, ['add_recipe', 'update_recipe'], true)) {
        echo json_encode(['success' => false, 'error' => 'Odkaz na recept nie je platná webová adresa.']);
        exit;
    }
    $url = ($url === '' || $url === null) ? null : $url;
    $prep_time = !empty($_POST['prep_time']) ? (int)$_POST['prep_time'] : null;
    $category = !empty($_POST['category']) ? $_POST['category'] : null;
    $last_made = !empty($_POST['last_made_date']) ? $_POST['last_made_date'] : null;
    // Suroviny vybrané z číselníka (JSON z formulára). null = formulár ich neposlal, nič sa nemení.
    $servings = parse_servings($_POST['servings'] ?? null);
    $surovinyRows = isset($_POST['suroviny_json']) ? parse_suroviny_rows($_POST['suroviny_json']) : null;
    // Dátum pod novou fotkou v galérii (null = predvolený, pozri add_recipe/update_recipe).
    $photoDate = parse_app_date($_POST['photo_date'] ?? null);

    // Spracovanie prípadnej nahranej fotky (pridanie a úprava receptu, „Uvarené")
    $newImagePath = null;
    if (in_array($action, ['add_recipe', 'update_recipe', 'mark_made'], true) && !empty($_FILES['recipe_image']['name'])) {
        $uploadResult = process_recipe_image_upload($_FILES['recipe_image']);
        if (isset($uploadResult['error'])) {
            echo json_encode(['success' => false, 'error' => $uploadResult['error']]);
            exit;
        }
        $newImagePath = $uploadResult['path'] ?? null;
    }
    $removeImage = !empty($_POST['remove_image']);

    switch ($action) {
        case 'add_recipe':
    $result = add_recipe($pdo, $userId, $_POST['name'] ?? '', $ingredients, $url, $prep_time, $category, $last_made, $newImagePath, $surovinyRows, $servings, $photoDate);

    if ($result['success']) {
        vyziva_dopln_recept($pdo, (int) ($result['id'] ?? 0)); // výživové hodnoty nových surovín — AI až po odpovedi (3.0)
        preklad_receptu_po_odpovedi($pdo, (int) ($result['id'] ?? 0)); // česky pre tých, čo majú češtinu (3.8)
        $addedByName = $user['full_name'] ?? $user['username'] ?? 'Niekto';
        $recipeName = trim($_POST['name'] ?? '');
        send_push_notification(
            $pdo,
            null,
            'Nový recept 🍽️',
            $addedByName . ' pridal(a) recept „' . $recipeName . '"',
            './?recept=' . (int) ($result['id'] ?? 0),
            $userId
        );
    }

    echo json_encode($result);
    exit;

        case 'update_recipe':
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            $result = update_recipe($pdo, $recipeId, $userId, $_POST['name'] ?? '', $ingredients, $url, $prep_time, $category, $last_made, $newImagePath, $removeImage, $surovinyRows, $servings, $photoDate);
            if ($result['success']) {
                vyziva_dopln_recept($pdo, $recipeId); // výživové hodnoty nových surovín (3.0)
                preklad_receptu_po_odpovedi($pdo, $recipeId); // česky pre tých, čo majú češtinu (3.8)
            }
            echo json_encode($result);
            exit;

        case 'get_logs':
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            // Vyberieme históriu a pripojíme meno používateľa
            $stmt = $pdo->prepare('
            SELECT l.*, COALESCE(NULLIF(TRIM(u.full_name), \'\'), u.username) AS username
            FROM recipe_logs l 
            LEFT JOIN users u ON l.user_id = u.id 
            WHERE l.recipe_id = ? 
            ORDER BY l.created_at DESC, l.id DESC
        ');
            $stmt->execute([$recipeId]);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'logs' => $logs]);
            exit;
			
		case 'save_push_subscription':
    $sub = json_decode($_POST['subscription'] ?? '', true);
    if (!$sub || empty($sub['endpoint']) || empty($sub['keys']['p256dh']) || empty($sub['keys']['auth'])) {
        echo json_encode(['success' => false, 'error' => 'Neplatné dáta subscription.']);
        exit;
    }
    if (!is_string($sub['endpoint']) || !webpush_endpoint_povoleny($sub['endpoint'])) { // 3.21: len známe push služby
        echo json_encode(['success' => false, 'error' => 'Tento prehliadač posiela upozornenia cez neznámu službu.']);
        exit;
    }

    $stmt = $pdo->prepare('
        INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE user_id = VALUES(user_id), p256dh = VALUES(p256dh), auth = VALUES(auth)
    ');
    $stmt->execute([$userId, $sub['endpoint'], $sub['keys']['p256dh'], $sub['keys']['auth']]);

    echo json_encode(['success' => true]);
    exit;

        // ... ostatné prípady ako mark_made, delete_recipe ...

        case 'mark_made':
            // made_date = deň varenia z okna „Uvarené" (prázdne alebo neplatné = dnes)
            $madeDate = parse_app_date($_POST['made_date'] ?? null);
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            $result = mark_recipe_made($pdo, $recipeId, $userId, $madeDate, $newImagePath);
            if ($result['success']) { // upozornenie ostatným (3.4), odošle sa až po odpovedi
                $madeRecipe = get_recipe($pdo, $recipeId);
                $kto = trim((string) ($user['full_name'] ?? '')) !== '' ? $user['full_name'] : ($user['username'] ?? 'Niekto');
                if ($madeRecipe) {
                    po_odpovedi(static fn() => made_notify($pdo, $recipeId, $madeRecipe['name'], $userId, $kto,
                        $result['datum'], $result['predosle']));
                }
            }
            unset($result['datum'], $result['predosle']);
            break;

        case 'delete_photo':
            $result = delete_recipe_photo($pdo, (int)($_POST['photo_id'] ?? 0), $userId, $user['role']);
            break;

        case 'rate_recipe':
            $recipeId = (int)($_POST['recipe_id'] ?? 0);
            $result = rate_recipe($pdo, $recipeId, $userId, (int)($_POST['rating'] ?? 0));

            if ($result['success']) {
                $ratedRecipe = get_recipe($pdo, $recipeId);
                // Autora receptu nezaťažujeme notifikáciou, ak si ohodnotil vlastný recept
                if ($ratedRecipe && (int) $ratedRecipe['created_by'] !== $userId) {
                    $raterName = $user['full_name'] ?? $user['username'] ?? 'Niekto';
                    send_push_notification(
                        $pdo,
                        (int) $ratedRecipe['created_by'],
                        'Nové hodnotenie ⭐',
                        $raterName . ' dal(a) tvojmu receptu „' . $ratedRecipe['name'] . '" ' . $result['yourRating'] . ' ★',
                        './?recept=' . $recipeId
                    );
                }
            }
            break;

        case 'delete_recipe':
            $result = delete_recipe($pdo, (int)($_POST['recipe_id'] ?? 0), $userId, $user['role']);
            break;

        /* ---------------- Recept z fotky cez AI (includes/ai.php) ---------------- */
        case 'ai_rozpoznaj':
            $result = ai_rozpoznaj($pdo, $userId, $_FILES['fotka'] ?? null, is_admin());
            break;

        /* ---------------- Letáky (includes/letaky.php, verzia 3.6) ---------------- */
        case 'letaky_get':
            if (!letaky_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky ešte nie sú v databáze pripravené (sql/migracia-3.6.sql).'];
                break;
            }
            session_write_close();
            $result = letaky_prehlad($pdo, is_admin(), $userId); // admin vidí aj dôvod, prečo sa akcie neprečítali
            break;

        case 'letaky_kontrola':
            // Nové letáky a ich akcie (AI) — samostatná požiadavka na pozadí, trvá aj minúty. Zoznam (letaky_get)
            // na ňu nečaká: na Apache s mod_php sa odpoveď pred úlohou „po odpovedi" neodošle.
            if (!letaky_available($pdo)) {
                $result = ['success' => false];
                break;
            }
            session_write_close();
            ignore_user_abort(true);
            letaky_skontroluj_ak_treba($pdo);
            $result = ['success' => true];
            break;

        case 'letaky_uvod_priprav':
            // Tip na dnešný obed z kuchárok (3.7): úvod ho pýta na pozadí, keď pre aktuálne akcie ešte nie je vybraný.
            // AI trvá desiatky sekúnd — úvod na odpoveď nečaká, tip sa ukáže pri ďalšom otvorení.
            if (!letaky_available($pdo)) {
                $result = ['success' => false];
                break;
            }
            session_write_close();
            ignore_user_abort(true);
            set_time_limit(600);
            $result = ['success' => true, 'nove' => letaky_uvod_priprav($pdo)];
            break;

        case 'letak_kucharka_do_nakupu':
            // Tlačidlo Do nákupu pri tipe z kuchárky na úvode (3.7)
            if (!letaky_available($pdo) || !shopping_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky alebo nákupný zoznam ešte nie sú v databáze pripravené.'];
                break;
            }
            $result = letaky_kucharka_do_nakupu($pdo, $userId, $user['full_name'] ?? $user['username'] ?? 'Niekto', (string) ($_POST['obchod'] ?? ''),
                isset($_POST['nazov']) && $_POST['nazov'] !== '' ? (string) $_POST['nazov'] : null);
            break;

        case 'letak_web_do_nakupu':
            // Tlačidlo Do nákupu pri tipe z kuchárskeho webu na úvode (3.9)
            if (!letaky_available($pdo) || !shopping_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky alebo nákupný zoznam ešte nie sú v databáze pripravené.'];
                break;
            }
            $result = weby_do_nakupu($pdo, $userId, $user['full_name'] ?? $user['username'] ?? 'Niekto', (string) ($_POST['obchod'] ?? ''),
                (string) ($_POST['url'] ?? ''));
            break;

        case 'web_recept':
            // Uložiť do appky (3.9): recept z kuchárskeho webu prepísaný do formulára receptu (uloží sa až tlačidlom Uložiť recept)
            session_write_close();
            $result = weby_recept_do_formulara($pdo, $userId, (string) ($_POST['url'] ?? ''));
            break;

        case 'letak_tip_do_nakupu':
        case 'letak_recept_do_nakupu':
            // Tip „suroviny sú v akcii" (upozornenie ./?tip=ID alebo tlačidlo na stránke Letáky): suroviny v akcii do nákupu
            if (!letaky_available($pdo) || !shopping_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky alebo nákupný zoznam ešte nie sú v databáze pripravené.'];
                break;
            }
            $kto = $user['full_name'] ?? $user['username'] ?? 'Niekto';
            $result = $action === 'letak_tip_do_nakupu'
                ? letaky_tip_do_nakupu($pdo, $userId, $kto, (int) ($_POST['tip_id'] ?? 0))
                : letaky_recept_do_nakupu($pdo, $userId, $kto, (int) ($_POST['recipe_id'] ?? 0), (string) ($_POST['obchod'] ?? ''));
            break;

        case 'letak_precitaj':
            if (!is_admin()) {
                http_response_code(403);
                $result = ['success' => false, 'error' => 'Leták môže znova prečítať len admin.'];
            } elseif (!letaky_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky ešte nie sú v databáze pripravené (sql/migracia-3.6.sql).'];
            } else {
                session_write_close();
                ignore_user_abort(true);
                $result = letaky_precitaj_znova($pdo, (int) ($_POST['letak_id'] ?? 0));
            }
            break;

        case 'letak_nahraj':
            if (!is_admin()) {
                http_response_code(403);
                $result = ['success' => false, 'error' => 'Leták môže nahrať len admin.'];
            } elseif (!letaky_available($pdo)) {
                $result = ['success' => false, 'error' => 'Letáky ešte nie sú v databáze pripravené (sql/migracia-3.6.sql).'];
            } else {
                $result = letaky_nahraj($pdo, $userId, (string) ($_POST['obchod'] ?? ''), $_FILES['letak'] ?? null);
            }
            break;

        /* ---------------- AI hlas (includes/hlas.php, verzia 3.5) ---------------- */
        case 'hlas_priprav':
            // 3.7: pevné vety (pozdrav Varečky, sprievodca appkou) vopred AI hlasom — appka ich pýta na pozadí
            // pri otvorení, kým ich ešte nikto nepočul. Natrvalo v includes/cache/hlas/trvale/.
            session_write_close();
            ignore_user_abort(true);
            set_time_limit(300);
            $texty = json_decode((string) ($_POST['texty'] ?? '[]'), true);
            $result = ['success' => true, 'pripravene' => hlas_priprav(is_array($texty) ? $texty : [])];
            break;

        case 'asistent_hlas':
            // Zvuk odpovede asistenta: WAV (Gemini) alebo MP3 (Google). Pri chybe JSON — appka prečíta hlasom telefónu.
            session_write_close();
            $zvuk = hlas_vyrob((string) ($_POST['text'] ?? ''));
            if (!$zvuk['ok']) {
                http_response_code(503);
                $result = ['success' => false, 'error' => 'AI hlas teraz nejde.'] + (is_admin() ? ['detail' => $zvuk['chyba']] : []);
                break;
            }
            header('Content-Type: ' . $zvuk['mime']);
            header('Content-Length: ' . strlen($zvuk['data']));
            header('Cache-Control: private, max-age=3600');
            echo $zvuk['data'];
            exit;

        /* ---------------- AI asistent v appke (includes/asistent.php, verzia 2.7) ---------------- */
        case 'asistent':
            // Odpoveď AI môže trvať aj desiatky sekúnd — session uvoľníme, aby appka medzitým nečakala.
            session_write_close();
            $menoAsistent = trim((string) ($user['full_name'] ?? '')) !== '' ? $user['full_name'] : ($user['username'] ?? 'Niekto');
            $historia = json_decode((string) ($_POST['historia'] ?? '[]'), true);
            $otazka = (string) ($_POST['text'] ?? '');
            $prepis = null;
            $asistentPripojenie = [
                'id' => 0, 'nazov' => 'AI asistent', 'user_id' => $userId, 'meno' => $menoAsistent, 'role' => $user['role'] ?? 'user',
                'poznamka' => 'Pridané cez AI asistenta', 'cez' => 'AI asistenta',
            ];
            // 3.1: fotka do nákupu (po nástroji odfot_na_nakup telefón pošle fotku namiesto otázky)
            if (!empty($_FILES['fotka']['name']) && ($_POST['ucel'] ?? '') === 'nakup') {
                if (je_pozeratel()) { // 3.8: pozerateľ do nákupu nepridáva
                    http_response_code(403);
                    $result = ['success' => false, 'error' => 'Si pozerateľ — v appke si môžeš všetko pozrieť, ale nič nemeníš.'];
                    break;
                }
                $result = asistent_fotka_do_nakupu($pdo, $asistentPripojenie, $_FILES['fotka'], is_admin());
                break;
            }
            // iPhone (2.8): namiesto textu príde nahrávka, prepíše ju AI na serveri.
            if (!empty($_FILES['zvuk']['name'])) {
                if (asistent_limit_minuty($pdo, $userId)) {
                    $result = ['success' => false, 'error' => 'Dnešný počet otázok pre asistenta je minutý. Zajtra to pôjde znova.'];
                    break;
                }
                $vysledokPrepisu = asistent_prepis($_FILES['zvuk'], $pdo);
                if (!$vysledokPrepisu['ok']) {
                    $result = ['success' => false, 'error' => $vysledokPrepisu['chyba']];
                    if (is_admin() && ($vysledokPrepisu['detail'] ?? '') !== '') {
                        $result['meta'] = 'Prepis zlyhal: ' . $vysledokPrepisu['detail']; // admin vidí prečo (2.9.1)
                    }
                    break;
                }
                if ($vysledokPrepisu['text'] === '') {
                    $result = ['success' => false, 'error' => 'Nič som nepočul. Ťukni na mikrofón a skús to znova.', 'prepis' => ''];
                    break;
                }
                $otazka = $prepis = $vysledokPrepisu['text'];
            }
            $result = asistent_odpovedz($pdo, $asistentPripojenie, $otazka, is_array($historia) ? $historia : [], is_admin());
            if ($prepis !== null) {
                $result['prepis'] = $prepis; // telefón ukáže, čo appka počula
            }
            break;

        /* ---------------- AI asistent cez MCP (includes/mcp.php, verzia 2.6) ---------------- */
        case 'ai_pripojenia_get':
        case 'ai_pripojenie_vytvor':
        case 'ai_pripojenie_zrus':
            if (!ai_pripojenia_available($pdo)) {
                $result = ['success' => false, 'error' => 'Pripojenie k AI asistentovi ešte nie je v databáze pripravené.'];
            } elseif ($action === 'ai_pripojenie_vytvor' && !is_admin()) {
                // 3.7: nové pripojenie k Claude vytvára len admin (appka má vlastnú AI asistentku)
                http_response_code(403);
                $result = ['success' => false, 'error' => 'Pripojenie k Claude môže vytvoriť len admin.'];
            } elseif ($action === 'ai_pripojenie_vytvor') {
                $result = ai_pripojenie_vytvor($pdo, $userId, (string) ($_POST['nazov'] ?? ''));
            } elseif ($action === 'ai_pripojenie_zrus') {
                $result = ai_pripojenie_zrus($pdo, $userId, (int) ($_POST['pripojenie_id'] ?? 0));
            } else {
                $result = ['success' => true, 'pripojenia' => ai_pripojenia_zoznam($pdo, $userId)];
            }
            break;

        /* ---------------- Jazyk appky (3.8, includes/preklad.php) ---------------- */
        case 'jazyk_nastav':
            $result = jazyk_nastav($pdo, (int) $userId, (string) ($_POST['jazyk'] ?? ''));
            break;

        case 'preklad_vopred':
            // Po prepnutí jazyka (3.8): celá appka sa preloží naraz, kým sa stránka načíta znova — potom je hneď po česky.
            session_write_close();
            ignore_user_abort(true);
            set_time_limit(600);
            $result = ['success' => true, 'nove' => preklad_vsetko_vopred($pdo, aktualny_jazyk(), 25)];
            break;

        case 'preklad_doplnit':
            // Texty na stránke, ktoré ešte nemajú preklad (recept, položka nákupu, akcia z letáka…): uložené hneď, ostatné cez AI.
            session_write_close();
            $texty = json_decode((string) ($_POST['texty'] ?? '[]'), true);
            $texty = is_array($texty) ? array_slice(array_filter($texty, 'is_string'), 0, 120) : [];
            $result = ['success' => true, 'preklady' => (object) preklady_doplnit($pdo, $texty, aktualny_jazyk(), 3)];
            break;

        /* ---------------- Sprievodca appkou (3.7) ---------------- */
        case 'prehliadka_hotova':
            prehliadka_hotova($pdo, (int) $userId);
            $result = ['success' => true];
            break;

        case 'prehliadka_stav': // 3.15: prejdené časti sprievodcu, odloženie, ponuka (includes/functions.php)
            $result = ['success' => true, 'ukazat' => prehliadka_stav($pdo, (int) $userId,
                (string) ($_POST['stav'] ?? ''), (string) ($_POST['kapitoly'] ?? ''))];
            break;

        case 'prehliadka_rada': // 3.17: rada pri prvom otvorení okna sa ukázala
            prehliadka_rada($pdo, (int) $userId, (string) ($_POST['rada'] ?? ''));
            $result = ['success' => true];
            break;

        /* ---------------- Nákupný zoznam ---------------- */
        case 'shopping_get':
        case 'shopping_add_recipe':
        case 'shopping_add_item':
        case 'shopping_toggle':
        case 'shopping_delete':
        case 'shopping_clear':
        case 'shopping_set_qty':
            if (!shopping_available($pdo)) {
                $result = ['success' => false, 'error' => 'Nákupný zoznam ešte nie je v databáze pripravený.'];
                break;
            }
            $result = ['success' => true];
            $itemId = (int) ($_POST['item_id'] ?? 0);

            if ($action === 'shopping_add_recipe') {
                $target = parse_servings($_POST['servings'] ?? null);
                $receptId = (int) ($_POST['recipe_id'] ?? 0);
                $result = shopping_add_recipe($pdo, $receptId, $userId, $target);
                if ($result['success']) { // upozornenie ostatným (2.9), odošle sa až po odpovedi
                    $kto = $user['full_name'] ?? $user['username'] ?? 'Niekto';
                    $pocet = (int) $result['added'];
                    po_odpovedi(static fn() => shopping_notify($pdo, $userId, $kto, $receptId, null, $pocet));
                }
            } elseif ($action === 'shopping_add_item') {
                $surovinaId = (int) ($_POST['surovina_id'] ?? 0);
                $nazov = surovina_display_name((string) ($_POST['nazov'] ?? ''));
                // Množstvo (3.7): z polí pri pridávaní, inak z textu („2 l mlieko", „mlieko 2l")
                $mnozstvo = is_numeric($_POST['mnozstvo'] ?? null) && (float) $_POST['mnozstvo'] > 0 ? min((float) $_POST['mnozstvo'], 100000.0) : null;
                $jednotka = in_array($_POST['jednotka'] ?? '', SUROVINA_JEDNOTKY, true) ? (string) $_POST['jednotka'] : null;
                if ($mnozstvo === null) {
                    $rozpoznane = shopping_rozpoznaj_mnozstvo((string) ($_POST['text'] ?? $_POST['nazov'] ?? ''));
                    if ($rozpoznane['mnozstvo'] !== null) {
                        [$mnozstvo, $jednotka] = [$rozpoznane['mnozstvo'], $rozpoznane['jednotka']];
                        if ($surovinaId <= 0) {
                            $nazov = surovina_display_name($rozpoznane['nazov']);
                        }
                    }
                }
                if ($surovinaId > 0) {
                    $find = $pdo->prepare('SELECT id, nazov FROM suroviny WHERE id = ?');
                    $find->execute([$surovinaId]);
                    $surovina = $find->fetch();
                } else {
                    // vlastná položka („toaletný papier") sa do číselníka surovín nepridáva,
                    // ale ak sa volá rovnako ako surovina, naviaže sa na ňu
                    $find = $pdo->prepare('SELECT id, nazov FROM suroviny WHERE kluc = ?');
                    $find->execute([surovina_key($nazov)]);
                    $surovina = $find->fetch();
                    if (!$surovina && $mnozstvo !== null && function_exists('ai_podobna_surovina')) {
                        // „500 g múky" → Múka (iný pád ako v číselníku)
                        $katalog = [];
                        foreach (get_all_suroviny($pdo) as $s) {
                            $katalog[surovina_key($s['nazov'])] = ['id' => (int) $s['id'], 'nazov' => $s['nazov']];
                        }
                        $navrh = ai_podobna_surovina(surovina_key($nazov), $katalog);
                        $surovina = $navrh && $navrh['druh'] === 'preklep' ? ['id' => $navrh['id'], 'nazov' => $navrh['nazov']] : false;
                    }
                }
                if ($surovina) {
                    shopping_add_item($pdo, $userId, (int) $surovina['id'], $surovina['nazov'], $mnozstvo, $jednotka, null);
                } elseif ($nazov !== '') {
                    shopping_add_item($pdo, $userId, null, $nazov, $mnozstvo, $jednotka, null);
                } else {
                    $result = ['success' => false, 'error' => 'Napíš, čo treba kúpiť.'];
                }
                if ($result['success']) { // upozornenie ostatným (2.9), odošle sa až po odpovedi
                    $kto = $user['full_name'] ?? $user['username'] ?? 'Niekto';
                    $polozka = $surovina ? $surovina['nazov'] : $nazov;
                    po_odpovedi(static fn() => shopping_notify($pdo, $userId, $kto, null, $polozka));
                }
            } elseif ($action === 'shopping_toggle') {
                $pdo->prepare('UPDATE nakupny_zoznam SET kupene = ? WHERE id = ?')
                    ->execute([!empty($_POST['kupene']) ? 1 : 0, $itemId]);
            } elseif ($action === 'shopping_set_qty') {
                // Úprava množstva ťuknutím v zozname (3.7); prázdne = bez množstva
                $mnozstvo = is_numeric($_POST['mnozstvo'] ?? null) && (float) $_POST['mnozstvo'] > 0 ? (float) $_POST['mnozstvo'] : null;
                $jednotka = (string) ($_POST['jednotka'] ?? '');
                if (!shopping_nastav_mnozstvo($pdo, $itemId, $mnozstvo, $jednotka !== '' ? $jednotka : null)) {
                    $result = ['success' => false, 'error' => 'Množstvo sa nepodarilo uložiť.'];
                }
            } elseif ($action === 'shopping_delete') {
                $pdo->prepare('DELETE FROM nakupny_zoznam WHERE id = ?')->execute([$itemId]);
            } elseif ($action === 'shopping_clear') {
                $pdo->exec(($_POST['mode'] ?? '') === 'all'
                    ? 'DELETE FROM nakupny_zoznam'
                    : 'DELETE FROM nakupny_zoznam WHERE kupene = 1');
            }

            // Každá akcia vráti aj čerstvý zoznam — klient ho len prekreslí.
            $result['items'] = get_shopping_list($pdo);
            break;

        /* ---------------- Objednané jedlo (includes/objednavky.php) ---------------- */
        case 'objednavky_get':
        case 'objednavka_ulozit':
        case 'objednavka_zmazat':
        case 'objednavka_hodnotit':
            if (!objednavky_available($pdo)) {
                $result = ['success' => false, 'error' => 'Objednané jedlo ešte nie je v databáze pripravené.'];
                break;
            }
            $result = ['success' => true];
            if ($action === 'objednavka_ulozit') {
                // Fotka (od 2.4) ide ako súbor 'foto', odstránenie doterajšej ako odstranit_foto=1.
                $result = save_objednavka($pdo, (int) ($_POST['objednavka_id'] ?? 0), $userId, $_POST,
                    $_FILES['foto'] ?? null, !empty($_POST['odstranit_foto']));
                // Nová objednávka → upozornenie všetkým ostatným (2.5), ako pri novom recepte.
                if ($result['success'] && !empty($result['nova'])) {
                    $kto = $user['full_name'] ?? $user['username'] ?? 'Niekto';
                    $odkial = $result['sluzba'] !== 'ine' ? ' (' . OBJEDNAVKY_SLUZBY[$result['sluzba']] . ')' : '';
                    send_push_notification(
                        $pdo,
                        null,
                        'Objednané jedlo 🛍️',
                        $kto . ' zapísal(a) objednávku „' . $result['nazov'] . '"' . $odkial,
                        './?objednavka=' . (int) $result['id'],
                        $userId
                    );
                }
                unset($result['nova'], $result['nazov'], $result['sluzba']);
            } elseif ($action === 'objednavka_zmazat') {
                $result = delete_objednavka($pdo, (int) ($_POST['objednavka_id'] ?? 0), $userId, is_admin());
            } elseif ($action === 'objednavka_hodnotit') {
                $objednavkaId = (int) ($_POST['objednavka_id'] ?? 0);
                $result = ohodnot_objednavku($pdo, $objednavkaId, $userId, (int) ($_POST['hodnotenie'] ?? 0));
                // Upozornenie tomu, kto objednávku zapísal — nie pri hodnotení vlastnej (ako pri receptoch).
                if ($result['success'] && $result['pridal'] !== null && $result['pridal'] !== $userId) {
                    $kto = $user['full_name'] ?? $user['username'] ?? 'Niekto';
                    send_push_notification(
                        $pdo,
                        $result['pridal'],
                        'Nové hodnotenie ⭐',
                        $kto . ' dal(a) objednávke „' . $result['nazov'] . '" ' . $result['hodnotenie'] . ' ★',
                        './?objednavka=' . $objednavkaId
                    );
                }
                unset($result['pridal'], $result['nazov']);
            }
            // Každá akcia vráti aj čerstvý zoznam — klient ho len prekreslí.
            $result['polozky'] = get_objednavky($pdo, $userId, is_admin());
            break;
    }

    echo json_encode($result);
    exit;

    } catch (Throwable $e) {
        debug_log('AJAX EXCEPTION (' . $action . '): ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Nastala neočakávaná chyba: ' . $e->getMessage()]);
        exit;
    }
}

/* ------------------------------------------------------------------ */
/* Bežné vykreslenie stránky                                            */
/* ------------------------------------------------------------------ */
$recipes = get_all_recipes($pdo);
$user = current_user();
$csrfToken = csrf_token();
$currentUserId = get_current_user_id($pdo);
$ratingsSummary = get_recipe_ratings_summary($pdo);
$userRatings = $currentUserId ? get_user_recipe_ratings($pdo, $currentUserId) : [];
$surovinyEnabled = suroviny_available($pdo);
$servingsEnabled = recipes_have_servings($pdo);
$shoppingEnabled = shopping_available($pdo);
$shoppingCount = shopping_open_count($pdo);
$allSuroviny = get_all_suroviny($pdo);
$recipeSuroviny = get_all_recipe_suroviny($pdo);
$recipeVyziva = vyziva_vsetky($pdo); // výživové hodnoty surovín (3.0), bez migrácie prázdne
$photosEnabled = recipes_have_photos($pdo);
$recipePhotos = get_recipe_photos($pdo);
$recipeCategories = get_recipe_categories($pdo); // z tabuľky kategorie_receptov, bez migrácie základný zoznam
// Objednané jedlo (verzia 2.2): bez sql/migracia-2.2.sql sa ponuka ani okno neukážu.
$objednavkyEnabled = objednavky_available($pdo);
$objednavky = $objednavkyEnabled ? get_objednavky($pdo, $currentUserId, is_admin()) : [];
$objednavkyFotky = objednavky_maju_fotky($pdo); // verzia 2.4, bez migracia-2.4.sql formulár fotku neponúkne
$objednavkyHodnotenia = objednavky_maju_hodnotenia($pdo); // verzia 2.5, bez migracia-2.5.sql bez hviezdičiek
// Recept z fotky: zapnuté, keď je v .env kľúč aspoň k jednej AI službe (includes/ai.php).
$aiEnabled = ai_dostupne() && $currentUserId !== null;
$aiZostava = $aiEnabled ? ai_zostava($pdo, $currentUserId) : null;
// AI asistent (Claude…) cez MCP, verzia 2.6: bez sql/migracia-2.6.sql sa v nastaveniach neukáže.
$aiAsistentEnabled = ai_pripojenia_available($pdo) && $currentUserId !== null && is_admin(); // 3.7: len admin (appka má vlastnú AI)
// AI asistent v appke (verzia 2.7): zapnutý s rovnakým kľúčom k AI ako recept z fotky, databázu netreba.
$asistentEnabled = $aiEnabled;
// Pozerateľ (3.8): appku len pozerá — tlačidlá Pridať, Uvarené, Do nákupu, hodnotenie a úpravy sa mu neukážu
// (style.css body.je-pozeratel). AI asistentku má, ale len na hľadanie a pozeranie (POZERATEL_BEZ_NASTROJOV).
$pozeratel = je_pozeratel();
$asistentVidno = $asistentEnabled;
// Letáky obchodov (verzia 3.6): bez sql/migracia-3.6.sql sa v ponuke neukážu.
$letakyEnabled = letaky_available($pdo);
// Oslovenie v mobilnej hlavičke: krstné meno (prvé slovo celého mena), inak prihlasovacie meno.
$menoOslovenie = trim((string) ($user['full_name'] ?? ''));
$menoOslovenie = $menoOslovenie !== '' ? explode(' ', $menoOslovenie)[0] : (string) ($user['username'] ?? '');
// Iniciály do okna Viac: „Marián Čambálik" → „MČ".
$menoInicialy = '';
foreach (preg_split('/\s+/u', trim((string) ($user['full_name'] ?: $user['username']))) as $slovo) {
    if ($slovo !== '' && mb_strlen($menoInicialy) < 2) {
        $menoInicialy .= mb_strtoupper(mb_substr($slovo, 0, 1));
    }
}

// Úvodná stránka (3.7, „Kuchynská tabuľa"): tip na dnešný obed z letákov (recept z appky alebo z kuchárky), dlaždice
// kategórií s počtom receptov, útrata za objednané jedlo a pripomienka najdlhšie
// nevareného receptu (viac ako 90 dní). Databázu netreba meniť; bez migrácií letákov
// alebo objednávok sa príslušná časť len neukáže.
$uvodMesiaceGen = ['', 'januára', 'februára', 'marca', 'apríla', 'mája', 'júna', 'júla', 'augusta', 'septembra', 'októbra', 'novembra', 'decembra'];
$uvodMesiac = ['', 'januári', 'februári', 'marci', 'apríli', 'máji', 'júni', 'júli', 'auguste', 'septembri', 'októbri', 'novembri', 'decembri'][(int) date('n')];
/** „1 recept", „3 recepty", „5 receptov" — slovenské tvary podľa počtu. */
function uvod_tvar(int $n, string $jeden, string $dva, string $pat): string
{
    return $n === 1 ? $jeden : ($n >= 2 && $n <= 4 ? $dva : $pat);
}
$receptyPodlaId = [];
foreach ($recipes as $r) {
    $receptyPodlaId[(int) $r['id']] = $r;
}

// Pripomienka 90+ dní a kto recept naposledy varil (z histórie receptu).
$uvodNevareny = null;
foreach ($recipes as $r) {
    $dni = days_since($r['last_made_date']);
    if ($dni !== null && $dni > 90 && ($uvodNevareny === null || $dni > $uvodNevareny['dni'])) {
        $uvodNevareny = ['id' => (int) $r['id'], 'nazov' => (string) $r['name'], 'dni' => $dni, 'datum' => (string) $r['last_made_date'], 'kto' => null];
    }
}
if ($uvodNevareny) {
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(NULLIF(TRIM(u.full_name), ''), u.username) FROM recipe_logs l
            JOIN users u ON u.id = l.user_id WHERE l.recipe_id = ? AND l.action = 'made' ORDER BY l.created_at DESC, l.id DESC LIMIT 1");
        $stmt->execute([$uvodNevareny['id']]);
        $kto = $stmt->fetchColumn();
        if ($kto !== false && $kto !== null) {
            $uvodNevareny['kto'] = explode(' ', trim((string) $kto))[0];
        }
    } catch (Throwable $e) {
        // Bez histórie sa meno len neukáže.
    }
    $d = DateTime::createFromFormat('Y-m-d', $uvodNevareny['datum']);
    $uvodNevareny['datumText'] = $d ? $d->format('j') . '. ' . $uvodMesiaceGen[(int) $d->format('n')] : '';
}

// Tip na dnešný obed: recept z appky alebo z rodinnej kuchárky, ktorého aspoň 3 suroviny sú v akcii
// v jednom obchode — pri každom otvorení iný zo zásoby. Tipy z kuchárok vyberá AI na pozadí (data-priprav-tip).
$uvodTip = null;
$uvodPripravTip = false;
if ($letakyEnabled && letaky_akcie_zapnute()) {
    try {
        $uvodAkcie = letaky_aktualne_akcie($pdo);
        $uvodPripravTip = letaky_uvod_chybaju_kucharky($pdo, $uvodAkcie) !== [] || weby_uvod_chybaju($uvodAkcie) !== [];
        // pri každom otvorení iný tip zo zásoby — nie ten istý ako minule
        $tip = letaky_tip_na_dnes($pdo, $uvodAkcie, $_SESSION['uvod_tip'] ?? null);
        $_SESSION['uvod_tip'] = $tip['kluc'] ?? null;
        $r = $tip && $tip['druh'] === 'recept' ? ($receptyPodlaId[$tip['recept_id']] ?? null) : null;
        if ($tip && ($tip['druh'] !== 'recept' || $r)) {
            $suroviny = [];
            foreach (array_slice($tip['suroviny'], 0, 4) as $a) {
                $zlava = ($a['cena'] !== null && !empty($a['povodna_cena']) && $a['povodna_cena'] > $a['cena'])
                    ? (int) round((1 - $a['cena'] / $a['povodna_cena']) * 100) : null;
                $suroviny[] = mb_strtolower((string) $a['nazov'], 'UTF-8') . ($zlava ? ' −' . $zlava . ' %' : '');
            }
            $fotky = $r ? ($recipePhotos[(int) $r['id']] ?? []) : [];
            $uvodTip = [
                'id' => $r ? (int) $r['id'] : 0, 'nazov' => $r ? (string) $r['name'] : $tip['nazov'], 'obchodKluc' => (string) $tip['obchod'],
                'obchod' => LETAKY_OBCHODY[$tip['obchod']]['nazov'] ?? ucfirst((string) $tip['obchod']),
                'pocet' => count($tip['suroviny']), 'suroviny' => $suroviny,
                'cas' => $r && !empty($r['prep_time']) ? (int) $r['prep_time'] : (!empty($tip['cas']) ? (int) $tip['cas'] : null),
                // 3.13: pri tipe z webu náhľad priamo z webu (nesťahuje sa, zdroj je pod názvom)
                'fotka' => $r ? ($fotky[0]['path'] ?? ($r['image_path'] ?? '')) : (string) ($tip['obrazok'] ?? ''),
                'kucharka' => $tip['druh'] === 'kucharka' ? $tip['kucharka'] : null, 'strana' => $tip['strana'],
                // 3.9: recept z kuchárskeho webu — zdroj s odkazom (aj autor), fotky z webu sa neberú
                'web' => $tip['druh'] === 'web' ? (string) $tip['web'] : null, 'url' => $tip['url'] ?? null, 'autor' => $tip['autor'] ?? null,
            ];
            if ($uvodTip['kucharka'] !== null) {
                // Ukázať recept: otázka pre AI asistenta — nájde stranu v kuchárke a recept povie po slovensky
                $uvodTip['otazka'] = 'Ukáž mi recept „' . $uvodTip['nazov'] . '“ z kuchárky ' . $uvodTip['kucharka']
                    . ($uvodTip['strana'] ? ', strana ' . $uvodTip['strana'] : '') . '. Napíš suroviny a postup.';
            }
        }
    } catch (Throwable $e) {
        $uvodTip = null; // Letáky nesmú zhodiť hlavnú stránku.
    }
}

// Dlaždice: tri kategórie s najviac receptami a Objednané jedlá s útratou za mesiac.
$uvodPocty = [];
foreach ($recipes as $r) {
    $k = (string) ($r['category'] ?? '');
    if ($k !== '') {
        $uvodPocty[$k] = ($uvodPocty[$k] ?? 0) + 1;
    }
}
$uvodKategorie = [];
foreach ($recipeCategories as $kategoria) {
    $n = $uvodPocty[$kategoria['kluc']] ?? 0;
    if ($n > 0) {
        $uvodKategorie[] = ['kluc' => $kategoria['kluc'], 'nazov' => $kategoria['nazov'], 'pocet' => $n];
    }
}
usort($uvodKategorie, static fn($a, $b) => $b['pocet'] <=> $a['pocet']);
// 3.7: dlaždice Letáky a Objednané (už nie sú v spodnej lište) — spolu so 4 dlaždicami vždy 2 × 2
$uvodKategorie = array_slice($uvodKategorie, 0, 4 - ($objednavkyEnabled ? 1 : 0) - ($letakyEnabled ? 1 : 0));
$uvodLetakyText = 'Kaufland, Tesco, Lidl, Billa';
if ($letakyEnabled && !empty($uvodAkcie)) {
    $uvodObchodyAkcie = count(array_unique(array_column($uvodAkcie, 'obchod')));
    $uvodLetakyText = count($uvodAkcie) . ' ' . uvod_tvar(count($uvodAkcie), 'akcia', 'akcie', 'akcií') . ' v '
        . $uvodObchodyAkcie . ' ' . uvod_tvar($uvodObchodyAkcie, 'obchode', 'obchodoch', 'obchodoch');
}
/** Ikona dlaždice podľa názvu kategórie. */
function uvod_ikona_kategorie(string $nazov): string
{
    $k = surovina_key($nazov);
    foreach (['polievk' => 'bi-cup-hot', 'dezert' => 'bi-cake2', 'sladk' => 'bi-cake2', 'pecen' => 'bi-cake2', 'ranajk' => 'bi-sunrise',
              'bezmas' => 'bi-flower1', 'fit' => 'bi-heart-pulse', 'rychl' => 'bi-lightning-charge', 'vecer' => 'bi-moon-stars',
              'hlavn' => 'bi-fire'] as $kus => $ikona) {
        if (str_contains($k, $kus)) {
            return $ikona;
        }
    }
    return 'bi-journal-text';
}
$uvodUtrata = 0.0;
$uvodObjednavok = 0;
foreach ($objednavky as $o) {
    if (strncmp((string) $o['datum'], date('Y-m'), 7) === 0) {
        $uvodUtrata += (float) ($o['cena'] ?? 0);
        $uvodObjednavok++;
    }
}

// Česky (3.8): uložené preklady údajov na stránke — názvy a postupy receptov, suroviny, kategórie,
// objednávky, tip na obed. Čo ešte preložené nie je, si preklad.js vypýta (akcia preklad_doplnit).
$prekladUdajov = [];
$prekladChyba = [];
if (aktualny_jazyk() !== 'sk' && preklady_available($pdo)) {
    $texty = [];
    foreach ($recipes as $r) {
        $texty[] = (string) $r['name'];
        $texty[] = (string) ($r['ingredients'] ?? '');
    }
    foreach ($recipeSuroviny as $riadky) {
        foreach ($riadky as $s) {
            $texty[] = (string) ($s['nazov'] ?? '');
            $texty[] = (string) ($s['poznamka'] ?? '');
        }
    }
    foreach ($allSuroviny as $s) {
        $texty[] = (string) ($s['nazov'] ?? '');
    }
    foreach ($recipeCategories as $k) {
        $texty[] = (string) ($k['nazov'] ?? '');
    }
    foreach ($objednavky as $o) {
        $texty[] = (string) ($o['restauracia'] ?? '');
        $texty[] = (string) ($o['jedlo'] ?? '');
    }
    $texty[] = (string) ($uvodTip['nazov'] ?? '');
    $prekladUdajov = preklady_nacitaj($pdo, $texty, aktualny_jazyk());
    // Ešte nepreložené (napr. recept, ktorý práve pridal niekto iný): preklad.js ich vypýta hneď pri načítaní
    // a stránku ukáže až potom (najviac pár sekúnd), aby sa neukázala najprv po slovensky.
    foreach (array_unique(array_map('preklad_normalizuj', $texty)) as $text) {
        if (count($prekladChyba) < 120 && preklad_ma_zmysel($text) && !isset($prekladUdajov[$text])) {
            $prekladChyba[] = $text;
        }
    }
}

// Značka pre sw.js: túto stránku si môže uložiť a ukázať ju bez internetu (len na čítanie).
header('X-Recepty-Offline: 1');
?>
<!DOCTYPE html>
<html <?= preklad_html_atributy() ?>>
<head>
    <meta charset="UTF-8">
    <script src="theme.js"></script>
    <?= preklad_hlavicka() ?>
    <script src="instalacia.js?v=1"></script>
    <script>
        // Offline režim: fotky, ktoré sa nenačítali skôr, než sa načíta script.js
        // (ten ich potom nahradí obrázkom „Fotka nie je uložená v zariadení").
        window.APP_CHYBNE_FOTKY = [];
        document.addEventListener('error', function (e) {
            if (e.target && e.target.tagName === 'IMG') window.APP_CHYBNE_FOTKY.push(e.target);
        }, true);
    </script>
    <!-- viewport-fit=cover: spodná lišta na telefóne si cez env(safe-area-inset-bottom) nechá miesto nad pásikom iPhonu -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Evidencia receptov</title>

    <!-- PWA -->
    <link rel="manifest" href="manifest.json?v=6">
    <meta name="theme-color" content="#B93815">
    <link rel="icon" type="image/png" sizes="192x192" href="app-icons/icon-192.png?v=5">
    <link rel="apple-touch-icon" sizes="180x180" href="app-icons/apple-touch-icon.png?v=5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Recepty">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Písmo (3.7): Atkinson Hyperlegible na text, Newsreader na nadpisy, IBM Plex Mono na gramáže a ceny. Z toho istého CDN ako Bootstrap, sw.js ho uloží aj na offline. -->
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/400.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/atkinson-hyperlegible@5.3.0/700.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource-variable/newsreader@5.3.0/index.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@fontsource/ibm-plex-mono@5.3.0/500.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=80">
</head>
<body class="ma-spodnu-listu<?= $pozeratel ? ' je-pozeratel' : '' ?>">

<!-- Toast kontajner pre notifikácie -->
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:1080;">
    <div id="appToast" class="toast align-items-center border-0" role="alert">
        <div class="d-flex">
            <div class="toast-body" id="appToastBody"></div>
            <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Zavrieť"></button>
        </div>
    </div>
</div>

<!-- Rozloženie (verzia 2.0): na PC a tablete bočná ponuka vľavo a obsah vpravo,
     na telefóne je ponuka skrytá (d-none d-md-flex) a akcie sú v spodnej lište a v okne Viac. -->
<div class="app-rozlozenie">
<nav class="app-bocna d-none d-md-flex" aria-label="Hlavná ponuka">
    <div class="app-bocna-logo">
        <span class="app-bocna-logo-ikona" aria-hidden="true"><img src="app-icons/icon-192.png?v=5" alt=""></span>
        <span class="app-bocna-logo-text">Evidencia<br>receptov</span>
    </div>
    <button type="button" class="btn app-bocna-pridat app-nav-add" onclick="openRecipeModal()" data-vyzaduje-siet>
        <i class="bi bi-plus-lg" aria-hidden="true"></i>Pridať recept
    </button>
    <?php if ($asistentVidno): ?>
    <button type="button" class="btn app-bocna-asistent" onclick="openAsistent()" data-vyzaduje-siet>
        <i class="bi bi-stars" aria-hidden="true"></i>AI <?= ASISTENT_MENO ?>
    </button>
    <?php endif; ?>
    <!-- Recepty a Objednané jedlo sú dve stránky v hlavnom obsahu, prepína ich script.js (data-stranka) -->
    <button type="button" class="app-bocna-polozka is-active" aria-current="page" data-stranka="recepty">
        <i class="bi bi-journal-text" aria-hidden="true"></i><span class="app-bocna-text">Recepty</span>
    </button>
    <?php if ($objednavkyEnabled): ?>
    <button type="button" class="app-bocna-polozka" data-stranka="objednane">
        <i class="bi bi-bag" aria-hidden="true"></i><span class="app-bocna-text">Objednané jedlo<small>Wolt, Bolt Food…</small></span>
    </button>
    <?php endif; ?>
    <?php if ($shoppingEnabled): ?>
    <button type="button" class="app-bocna-polozka" onclick="openShoppingModal()" data-vyzaduje-siet>
        <i class="bi bi-cart3" aria-hidden="true"></i><span class="app-bocna-text">Nákupný zoznam</span>
        <span class="app-bocna-pocet<?= $shoppingCount ? '' : ' d-none' ?>" id="shoppingCount"
              aria-label="Položiek na kúpenie: <?= $shoppingCount ?>"><?= $shoppingCount ?></span>
    </button>
    <?php endif; ?>
    <?php if ($letakyEnabled): ?>
    <button type="button" class="app-bocna-polozka" data-stranka="letaky" data-vyzaduje-siet>
        <i class="bi bi-newspaper" aria-hidden="true"></i><span class="app-bocna-text">Letáky<small>Kaufland, Tesco, Lidl, Billa</small></span>
    </button>
    <?php endif; ?>
    <?php if (is_admin()): ?>
    <a href="admin/index.php" class="app-bocna-polozka" data-vyzaduje-siet>
        <i class="bi bi-gear" aria-hidden="true"></i><span class="app-bocna-text">Správa<small>Používatelia, kategórie, suroviny</small></span>
    </a>
    <?php endif; ?>

    <div class="app-bocna-spodok">
        <div class="app-bocna-nadpis">Nastavenia</div>
        <!-- Prepínač motívu: theme.js (id themeToggle), stav prepínača ukazuje CSS podľa data-bs-theme -->
        <button type="button" id="themeToggle" class="app-bocna-polozka app-bocna-nastavenie" aria-pressed="true">
            <i class="bi bi-moon-stars" aria-hidden="true"></i><span class="app-bocna-text">Tmavý motív</span>
            <span class="app-bocna-prepinac" aria-hidden="true"></span>
        </button>
        <div class="app-bocna-polozka app-bocna-nastavenie app-bocna-jazyk">
            <i class="bi bi-translate" aria-hidden="true"></i><span class="app-bocna-text">Jazyk</span>
            <?= jazyk_volba_html() ?>
        </div>
        <!-- PC (3.8): len keď prehliadač vie appku nainštalovať (instalacia.js) -->
        <button type="button" class="app-bocna-polozka app-bocna-nastavenie" id="bocnaInstalovat" hidden>
            <i class="bi bi-download" aria-hidden="true"></i><span class="app-bocna-text">Nainštalovať appku</span>
        </button>
        <button type="button" class="app-bocna-polozka app-bocna-nastavenie" onclick="enablePushNotifications()" data-vyzaduje-siet>
            <i class="bi bi-bell" aria-hidden="true"></i><span class="app-bocna-text">Upozornenia</span>
        </button>
        <button type="button" class="app-bocna-polozka app-bocna-nastavenie" onclick="setupPasskeyFromApp()" data-vyzaduje-siet>
            <i class="bi bi-fingerprint" aria-hidden="true"></i><span class="app-bocna-text">Prihlásenie odtlačkom</span>
        </button>
        <button type="button" class="app-bocna-polozka app-bocna-nastavenie" onclick="spustiPrehliadku()">
            <i class="bi bi-signpost-split" aria-hidden="true"></i><span class="app-bocna-text">Prehliadka appky</span>
        </button>
        <a href="sukromie.php" class="app-bocna-polozka app-bocna-nastavenie" data-vyzaduje-siet>
            <i class="bi bi-shield-check" aria-hidden="true"></i><span class="app-bocna-text">Súkromie a moje údaje</span>
        </a>
        <?php if ($aiAsistentEnabled): ?>
        <button type="button" class="app-bocna-polozka app-bocna-nastavenie" onclick="openAiAsistent()" data-vyzaduje-siet>
            <i class="bi bi-plug" aria-hidden="true"></i><span class="app-bocna-text">Pripojiť k Claude</span>
        </button>
        <?php endif; ?>
        <div class="app-bocna-pouzivatel">
            <span class="app-bocna-inicialy" aria-hidden="true"><?= htmlspecialchars($menoInicialy) ?></span>
            <span class="app-bocna-meno">
                <span><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></span>
                <small><?= htmlspecialchars(rola_nazov($user['role'])) ?></small>
            </span>
            <a href="logout.php" class="app-bocna-odhlasit" aria-label="Odhlásiť" title="Odhlásiť" data-vyzaduje-siet>
                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
            </a>
        </div>
    </div>
</nav>

<main class="app-obsah">
<!-- Horná lišta na telefóne (3.7): logo, meno (otvorí Viac s nastaveniami), motív a Pridať. -->
<header class="horna-lista d-md-none">
    <span class="horna-lista-logo" aria-hidden="true"><img src="app-icons/icon-192.png?v=5" alt=""></span>
    <button type="button" class="horna-lista-ucet" data-otvor="viac" aria-label="Účet a nastavenia">
        <span class="horna-lista-nazov">Evidencia receptov</span>
        <span class="horna-lista-meno"><?= htmlspecialchars($menoOslovenie) ?> · nastavenia <i class="bi bi-chevron-down" aria-hidden="true"></i></span>
    </button>
    <button type="button" class="horna-lista-ikona" id="horna-lista-tema" aria-label="Prepnúť svetlý alebo tmavý režim">
        <i class="bi bi-moon-stars" aria-hidden="true"></i>
    </button>
    <button type="button" class="horna-lista-pridat" data-otvor="pridat" data-vyzaduje-siet>
        <i class="bi <?= $aiEnabled ? 'bi-camera' : 'bi-plus-lg' ?>" aria-hidden="true"></i><span>Pridať</span>
    </button>
</header>
<!-- Pásik offline režimu: zobrazí ho style.css/script.js, keď je <html data-offline="…">
     (uložená kópia stránky zo sw.js alebo stratené pripojenie počas používania). -->
<div id="offlinePasik" class="offline-pasik mx-3 mt-3 mx-md-0 mt-md-0 mb-md-3" role="status" aria-live="polite">
    <i class="bi bi-wifi-off offline-pasik-ikona" aria-hidden="true"></i>
    <div class="offline-pasik-text">
        <strong id="offlinePasikNadpis">Bez pripojenia</strong>
        <span id="offlinePasikPopis">Recepty si môžeš pozerať, ale meniť ich teraz nemôžeš.</span>
    </div>
    <button type="button" class="btn btn-warning fw-semibold offline-pasik-tlacidlo" id="offlinePasikTlacidlo">
        <i class="bi bi-arrow-clockwise me-1"></i><span id="offlinePasikTlacidloText">Skúsiť znova</span>
    </button>
</div>

<!-- Pásik „Upozornenia máš vypnuté" (3.3): zobrazí ho script.js, keď toto zariadenie nemá zapnuté upozornenia.
     Vypnuté upozornenia v telefóne appka obísť nevie, môže len poprosiť o zapnutie. -->
<div id="upozorneniaPasik" class="upozornenia-pasik mx-3 mt-3 mx-md-0 mt-md-0 mb-md-3 d-none" role="status">
    <i class="bi bi-bell-slash-fill upozornenia-pasik-ikona" aria-hidden="true"></i>
    <div class="upozornenia-pasik-text">
        <strong id="upozorneniaPasikNadpis">Upozornenia máš vypnuté</strong>
        <span id="upozorneniaPasikPopis">Nedozvieš sa, keď niekto pridá niečo do nákupu alebo nový recept.</span>
    </div>
    <button type="button" class="btn btn-warning fw-semibold upozornenia-pasik-tlacidlo" id="upozorneniaPasikZapnut" data-vyzaduje-siet>
        <i class="bi bi-bell-fill me-1" aria-hidden="true"></i><span id="upozorneniaPasikTlacidloText">Zapnúť</span>
    </button>
    <button type="button" class="btn-close upozornenia-pasik-zavriet" id="upozorneniaPasikZavriet" aria-label="Teraz nie"></button>
</div>

<!-- ================= STRÁNKA: Recepty ================= -->
<div class="stranka" data-stranka="recepty">
<!-- Hlavička na PC: pozdrav, nadpis a zoradenie -->
<div class="app-hlavicka d-none d-md-flex">
    <div class="min-w-0">
        <div class="app-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
        <h1 class="app-nadpis">Recepty</h1>
    </div>
    <label class="app-zoradenie" for="recipeSortSelect">Zoradiť
        <select id="recipeSortSelect" class="form-select">
            <option value="default">Naposledy varené — najnovšie</option>
            <option value="last_made_asc">Naposledy varené — najstaršie</option>
            <option value="added_desc">Najnovšie pridané prvé</option>
            <option value="prep_time_asc">Čas prípravy (najkratšie prvé)</option>
        </select>
    </label>
</div>

<!-- Hlavička na telefóne (verzia 1.7). Horná lišta s tlačidlami je len na PC a tablete,
     na telefóne sú tie isté akcie v spodnej lište a v okne Viac. -->
<div class="mobil-hlavicka d-md-none">
    <div class="min-w-0">
        <div class="mobil-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
        <h1 class="mobil-nadpis">Recepty</h1>
    </div>
    <select id="recipeSortMobil" class="form-select mobil-zoradenie" aria-label="Zoradiť recepty">
        <option value="default">Naposledy varené</option>
        <option value="last_made_asc">Najdlhšie nevarené</option>
        <option value="added_desc">Najnovšie pridané</option>
        <option value="prep_time_asc">Najrýchlejšie</option>
    </select>
</div>

<div class="container-fluid mt-3" style="max-width:1100px;">
    <div class="mx-3 mx-md-0 d-flex flex-wrap gap-2 align-items-center recepty-filtre">
        <div class="input-group shadow-sm recepty-hladanie" style="flex: 1 1 240px; max-width: 500px;">
            <span class="input-group-text bg-body-tertiary border-secondary-subtle rounded-start-pill ps-3">
                <i class="bi bi-search"></i>
            </span>
            <input type="text" id="recipeSearch" class="form-control border-secondary-subtle py-2 <?= $asistentVidno ? '' : 'rounded-end-pill ' ?>pe-3"
                   placeholder="Hľadaj podľa názvu alebo surovín..." aria-label="Hľadať recept" enterkeyhint="search">
            <?php if ($asistentVidno): ?>
            <!-- Mikrofón v hľadaní otvorí AI asistenta (verzia 2.7) -->
            <button type="button" class="btn recepty-mikrofon rounded-end-pill" onclick="openAsistent()"
                    aria-label="AI asistent" title="AI asistent" data-vyzaduje-siet>
                <i class="bi bi-mic-fill" aria-hidden="true"></i>
            </button>
            <?php endif; ?>
        </div>

        <!-- Kategória: výber je skrytý, nastavujú ho tlačidlá kategórií nižšie (script.js) -->
        <select id="recipeCategoryFilter" class="form-select form-select-sm d-none" aria-label="Kategória receptov">
            <option value="">Všetky kategórie</option>
            <?php foreach ($recipeCategories as $kategoria): ?>
                <option value="<?= htmlspecialchars($kategoria['kluc']) ?>"><?= htmlspecialchars($kategoria['nazov']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <!-- Úvod (3.7, „Kuchynská tabuľa"): tip na dnešný obed z letákov, dlaždice kategórií
         a pripomienka dlho nevareného receptu. Pri hľadaní alebo vybranej kategórii
         ho script.js skryje, aby boli výsledky hneď pod poľom hľadania. -->
    <section class="uvod" id="uvod" aria-label="Úvod"<?= $uvodPripravTip ? ' data-priprav-tip="1"' : '' ?>>
        <?php if ($uvodTip): ?>
        <article class="uvod-tip">
            <div class="uvod-tip-foto">
                <?php if ($uvodTip['fotka'] !== ''): ?>
                    <img src="<?= htmlspecialchars($uvodTip['fotka']) ?>" alt="" loading="lazy"<?= $uvodTip['web'] !== null ? ' referrerpolicy="no-referrer" data-web-obrazok' : '' ?>>
                <?php else: ?>
                    <i class="bi <?= $uvodTip['kucharka'] !== null ? 'bi-book' : ($uvodTip['web'] !== null ? 'bi-globe2' : 'bi-egg-fried') ?>" aria-hidden="true"></i>
                <?php endif; ?>
                <span class="uvod-tip-stitok"><?= $uvodTip['pocet'] ?> <?= uvod_tvar($uvodTip['pocet'], 'surovina', 'suroviny', 'surovín') ?> v akcii</span>
            </div>
            <div class="uvod-tip-telo">
                <span class="uvod-nadtitulok">Tip na dnešný obed<?= $uvodTip['kucharka'] !== null ? ' z kuchárky' : ($uvodTip['web'] !== null ? ' z webu' : '') ?></span>
                <h2 class="uvod-tip-nazov"><?= htmlspecialchars($uvodTip['nazov']) ?></h2>
                <?php if ($uvodTip['kucharka'] !== null): ?>
                <span class="uvod-tip-zdroj"><i class="bi bi-book" aria-hidden="true"></i>
                    <?= htmlspecialchars($uvodTip['kucharka']) ?><?php if ($uvodTip['strana']): ?>, strana <span class="cislo"><?= $uvodTip['strana'] ?></span><?php endif; ?></span>
                <?php elseif ($uvodTip['web'] !== null): ?>
                <span class="uvod-tip-zdroj"><i class="bi bi-globe2" aria-hidden="true"></i>
                    Zdroj: <a href="<?= htmlspecialchars((string) $uvodTip['url']) ?>" target="_blank" rel="noopener"><?= htmlspecialchars($uvodTip['web']) ?></a><?php if ($uvodTip['autor']): ?>, <?= htmlspecialchars($uvodTip['autor']) ?><?php endif; ?></span>
                <?php endif; ?>
                <span class="uvod-tip-info">
                    <?php if ($uvodTip['cas']): ?><span class="cislo"><?= $uvodTip['cas'] ?> min</span> · <?php endif; ?>
                    <?= htmlspecialchars($uvodTip['obchod']) ?>: <?= htmlspecialchars(implode(', ', $uvodTip['suroviny'])) ?>
                </span>
                <div class="uvod-tip-tlacidla">
                    <?php if ($uvodTip['kucharka'] !== null): ?>
                    <button type="button" class="btn btn-primary" data-uvod="kucharka-recept" data-otazka="<?= htmlspecialchars($uvodTip['otazka']) ?>"
                            <?= $asistentVidno ? '' : 'hidden' ?> data-vyzaduje-siet>Ukázať recept</button>
                    <button type="button" class="btn uvod-tlacidlo-druhe" data-uvod="kucharka-nakup" data-nazov="<?= htmlspecialchars($uvodTip['nazov']) ?>"
                            data-obchod="<?= htmlspecialchars($uvodTip['obchodKluc']) ?>" data-vyzaduje-siet>Do nákupu</button>
                    <?php elseif ($uvodTip['web'] !== null): ?>
                    <a class="btn btn-primary" href="<?= htmlspecialchars((string) $uvodTip['url']) ?>" target="_blank" rel="noopener" data-vyzaduje-siet>Otvoriť recept</a>
                    <button type="button" class="btn uvod-tlacidlo-druhe" data-uvod="web-nakup" data-url="<?= htmlspecialchars((string) $uvodTip['url']) ?>"
                            data-obchod="<?= htmlspecialchars($uvodTip['obchodKluc']) ?>" data-vyzaduje-siet>Do nákupu</button>
                    <?php if ($aiEnabled && !$pozeratel): ?>
                    <button type="button" class="btn uvod-tlacidlo-druhe uvod-tlacidlo-cele" data-uvod="web-ulozit" data-url="<?= htmlspecialchars((string) $uvodTip['url']) ?>"
                            data-vyzaduje-siet><i class="bi bi-download me-1" aria-hidden="true"></i>Uložiť do appky</button>
                    <?php endif; ?>
                    <?php else: ?>
                    <button type="button" class="btn btn-primary" data-uvod="recept" data-recept-id="<?= $uvodTip['id'] ?>">Otvoriť recept</button>
                    <button type="button" class="btn uvod-tlacidlo-druhe" data-uvod="tip-nakup" data-recept-id="<?= $uvodTip['id'] ?>"
                            data-obchod="<?= htmlspecialchars($uvodTip['obchodKluc']) ?>" data-vyzaduje-siet>Do nákupu</button>
                    <?php endif; ?>
                </div>
            </div>
        </article>
        <?php endif; ?>

        <?php if ($uvodKategorie || $objednavkyEnabled || $letakyEnabled): ?>
        <div class="uvod-dlazdice">
            <?php foreach ($uvodKategorie as $kategoria): ?>
            <button type="button" class="uvod-dlazdica" data-uvod="kategoria" data-kategoria="<?= htmlspecialchars($kategoria['kluc']) ?>">
                <i class="bi <?= uvod_ikona_kategorie($kategoria['nazov']) ?> uvod-dlazdica-ikona" aria-hidden="true"></i>
                <span class="uvod-dlazdica-text">
                    <strong><?= htmlspecialchars($kategoria['nazov']) ?></strong>
                    <span class="cislo"><?= $kategoria['pocet'] ?> <?= uvod_tvar($kategoria['pocet'], 'recept', 'recepty', 'receptov') ?></span>
                </span>
            </button>
            <?php endforeach; ?>
            <?php if ($letakyEnabled): ?>
            <button type="button" class="uvod-dlazdica" data-uvod="letaky" data-vyzaduje-siet>
                <i class="bi bi-newspaper uvod-dlazdica-ikona" aria-hidden="true"></i>
                <span class="uvod-dlazdica-text">
                    <strong>Letáky</strong>
                    <span class="cislo"><?= htmlspecialchars($uvodLetakyText) ?></span>
                </span>
            </button>
            <?php endif; ?>
            <?php if ($objednavkyEnabled): ?>
            <button type="button" class="uvod-dlazdica" data-uvod="objednane">
                <i class="bi bi-bag uvod-dlazdica-ikona" aria-hidden="true"></i>
                <span class="uvod-dlazdica-text">
                    <strong>Objednané jedlá</strong>
                    <span class="cislo"><?= $uvodObjednavok ? number_format($uvodUtrata, 2, ',', ' ') . ' € / ' . 'mes.' : 'V ' . $uvodMesiac . ' nič' ?></span>
                </span>
            </button>
            <?php endif; ?>
        </div>
        <?php endif; ?>

        <?php if ($uvodNevareny): ?>
        <button type="button" class="uvod-pripomienka" data-uvod="recept" data-recept-id="<?= $uvodNevareny['id'] ?>">
            <span class="uvod-pripomienka-text">
                <strong><?= htmlspecialchars($uvodNevareny['nazov']) ?></strong>
                (nevarili sme <span class="cislo"><?= $uvodNevareny['dni'] ?></span> dní)<?php if ($uvodNevareny['datumText'] !== ''): ?>
                — naposledy <?= $uvodNevareny['kto'] ? 'varil(a) ' . htmlspecialchars($uvodNevareny['kto']) . ' ' : '' ?><?= htmlspecialchars($uvodNevareny['datumText']) ?><?php endif; ?>
            </span>
            <i class="bi bi-arrow-right uvod-pripomienka-sipka" aria-hidden="true"></i>
        </button>
        <?php endif; ?>
    </section>

    <!-- Kategórie ako veľké tlačidlá — nastavujú ten istý filter ako skrytý výber kategórie vyššie. -->
    <div class="kategoria-cipy" role="group" aria-label="Kategória receptov">
        <button type="button" class="kategoria-cip is-active" data-kategoria="" aria-pressed="true">Všetko</button>
        <?php foreach ($recipeCategories as $kategoria): ?>
            <button type="button" class="kategoria-cip" data-kategoria="<?= htmlspecialchars($kategoria['kluc']) ?>" aria-pressed="false"><?= htmlspecialchars($kategoria['nazov']) ?></button>
        <?php endforeach; ?>
    </div>
    <!-- PC: počet receptov (po hľadaní a filtri ho prepíše script.js) -->
    <div class="recepty-pocet d-none d-md-block" id="receptyPocet" aria-live="polite">
        <?php $pocetReceptov = count($recipes); ?>
        <?= $pocetReceptov ?> <?= $pocetReceptov === 1 ? 'recept' : ($pocetReceptov >= 2 && $pocetReceptov <= 4 ? 'recepty' : 'receptov') ?> · klikni na recept pre postup, suroviny a fotky
    </div>
</div>

<div class="container-fluid recipes-container">
    <div class="app-card mt-4 mx-3 mx-md-0" id="recipesTable">
        <div class="recipes-grid" id="recipeTableBody">
            <?php if (empty($recipes)): ?>
                <div class="recipes-grid-empty text-center text-secondary py-5">
                    <i class="bi bi-clipboard-x fs-2 d-block mb-2"></i>
                    Zatiaľ tu nie sú žiadne recepty. Pridaj prvý pomocou tlačidla „Pridať recept“.
                </div>
            <?php endif; ?>

            <?php foreach ($recipes as $r):
                $days = days_since($r['last_made_date']);

                if ($days === null) {
                    $badgeClass = 'text-bg-success';
                    $badgeText = 'Ešte nikdy — skús to!';
                } elseif ($days > 90) {
                    $badgeClass = 'text-bg-danger';
                    $badgeText = "Pred $days dňami — čas na opakovanie!";
                } elseif ($days > 10) {
                    $badgeClass = 'text-bg-warning';
                    $badgeText = "Pred $days dňami";
                } else {
                    $badgeClass = 'text-bg-secondary';
                    $badgeText = "Pred $days dňami";
                }

                $suroviny = $recipeSuroviny[$r['id']] ?? [];
                // Galéria od najnovšej fotky; na karte je najnovšia (bez galérie titulná z receptu).
                $photos = $recipePhotos[$r['id']] ?? [];
                $coverPath = $photos[0]['path'] ?? ($r['image_path'] ?? '');
                // Text na hľadanie: názvy surovín + poznámky, bez diakritiky a veľkých písmen,
                // aby „muka" našlo „Múka" (JS si rovnako upraví hľadaný výraz).
                $searchIngredients = surovina_key(implode(' ', array_column($suroviny, 'nazov')) . ' ' . ($r['ingredients'] ?? ''));

                // Dáta pre JS na predvyplnenie modalu pri úprave (bezpečne
                // zakódované ako JSON, escapované pre vloženie do onclick='...').
                $editPayload = json_encode([
                        'id' => $r['id'],
                        'name' => $r['name'],
                        'lastMadeDate' => $r['last_made_date'],
                        'ingredients' => $r['ingredients'] ?? '',
                        'suroviny' => $suroviny,
                        'url' => $r['url'] ?? '',
                        'prep_time' => $r['prep_time'] ?? '',
                        'servings' => !empty($r['servings']) ? (int) $r['servings'] : null,
                        'category' => $r['category'] ?? '',
                        'categoryLabel' => recipe_category_label($recipeCategories, $r['category'] ?? null),
                        'imagePath' => $coverPath,
                        'photos' => $photos,
                        'badgeText' => $badgeText,
                        'badgeClass' => $badgeClass,
                        'createdBy' => $r['created_by_username'] ?? '',
                        // 3.0: výživa na porciu (odhad zo surovín), null = nedá sa spočítať
                        'vyziva' => vyziva_receptu($suroviny, !empty($r['servings']) ? (int) $r['servings'] : null, $recipeVyziva),
                ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP);

                $ratingInfo = $ratingsSummary[$r['id']] ?? ['avg' => 0, 'count' => 0];
                $myRating = $userRatings[$r['id']] ?? 0;
                ?>
                <div class="recipe-card recipe-row"
                     data-recipe-id="<?= $r['id'] ?>"
                     data-payload='<?= $editPayload ?>'
                     data-search-name="<?= htmlspecialchars(surovina_key($r['name'])) ?>"
                     data-search-ingredients="<?= htmlspecialchars($searchIngredients) ?>"
                     data-category="<?= htmlspecialchars($r['category'] ?? '') ?>"
                     data-prep-time="<?= htmlspecialchars($r['prep_time'] ?? '') ?>"
                     data-last-made="<?= htmlspecialchars($r['last_made_date'] ?? '') ?>">

                    <div class="recipe-card-media">
                        <?php if ($coverPath !== ''): ?>
                            <img src="<?= htmlspecialchars($coverPath) ?>" alt=""
                                 class="recipe-card-img" loading="lazy">
                            <?php if (count($photos) > 1): ?>
                                <span class="recipe-card-photo-count" title="Fotiek v galérii: <?= count($photos) ?>">
                                    <i class="bi bi-images"></i><?= count($photos) ?>
                                </span>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="recipe-card-img-placeholder"><i class="bi bi-egg-fried"></i></div>
                        <?php endif; ?>
                    </div>

                    <div class="recipe-card-body">
                        <div class="recipe-card-title-row">
                            <span class="recipe-card-title" title="Zobraziť náhľad receptu" role="button" tabindex="0"><?= htmlspecialchars($r['name']) ?></span>
                            <?php $odkazReceptu = bezpecna_url($r['url'] ?? ''); // 3.21: starý odkaz javascript: sa neukáže ?>
                            <?php if (!empty($odkazReceptu)): ?>
                                <a href="<?= htmlspecialchars($odkazReceptu) ?>" target="_blank" rel="noopener"
                                   class="btn btn-link btn-sm p-0 flex-shrink-0 text-primary"
                                   title="Otvoriť pôvodný web receptu" aria-label="Otvoriť pôvodný web receptu">
                                    <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <div class="mb-2">
                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($badgeText) ?></span>
                        </div>

                        <div class="d-flex flex-wrap gap-1 mb-2 recipe-card-meta">
                            <?php if (!empty($r['category'])): ?>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle small px-2 py-1">
                                    <?= htmlspecialchars(recipe_category_label($recipeCategories, $r['category'])) ?>
                                </span>
                            <?php endif; ?>

                            <?php if (!empty($r['prep_time'])): ?>
                                <span class="badge bg-body-secondary text-secondary-emphasis border small px-2 py-1">
                                    <i class="bi bi-clock me-1"></i><?= htmlspecialchars($r['prep_time']) ?> min
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="text-secondary small mb-2 recipe-card-autor">
                            <?= htmlspecialchars($r['created_by_username']) ?>
                        </div>

                        <div class="recipe-rating d-flex align-items-center flex-wrap gap-2 mb-1"
                             data-recipe-id="<?= $r['id'] ?>" data-user-rating="<?= $myRating ?>">
                            <span class="rating-stars" data-vyzaduje-siet role="group" aria-label="Tvoje hodnotenie">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi <?= $i <= $myRating ? 'bi-star-fill' : 'bi-star' ?> rating-star" data-value="<?= $i ?>"
                                       role="button" tabindex="0" aria-pressed="<?= $i <= $myRating ? 'true' : 'false' ?>"
                                       title="Hodnotiť: <?= $i ?>/5" aria-label="Hodnotiť: <?= $i ?> z 5"></i>
                                <?php endfor; ?>
                            </span>
                            <div class="small text-secondary rating-summary">
                                <?php if ($ratingInfo['count'] > 0): ?>
                                    <?= number_format($ratingInfo['avg'], 1, ',', '') ?> ★ (<?= $ratingInfo['count'] ?>)
                                <?php else: ?>
                                    Zatiaľ bez hodnotenia
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="recipe-card-actions">
                        <button class="btn btn-outline-success btn-sm btn-mark-made" data-id="<?= $r['id'] ?>" data-vyzaduje-siet
                                data-name="<?= htmlspecialchars($r['name'], ENT_QUOTES) ?>"
                                title="Uvarené — zapísať dátum a pridať fotku" aria-label="Uvarené">
                            <i class="bi bi-check2-circle"></i><span class="recipe-card-akcia-text">Uvarené</span>
                        </button>
                        <?php if ($shoppingEnabled && $suroviny): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-add-shopping" data-id="<?= $r['id'] ?>" data-vyzaduje-siet
                                title="Pridať suroviny do nákupu" aria-label="Pridať suroviny do nákupu">
                            <i class="bi bi-cart-plus"></i><span class="recipe-card-akcia-text">Do nákupu</span>
                        </button>
                        <?php endif; ?>
                        <!-- História, úprava a zmazanie sú od verzie 2.0 v náhľade receptu (na karte sú skryté) -->
                        <button type="button" class="btn btn-outline-info btn-sm btn-historia" data-vyzaduje-siet
                                onclick="openHistoryModal(<?= $r['id'] ?>, '<?= htmlspecialchars($r['name'], ENT_QUOTES) ?>')"
                                title="História receptu">
                            <i class="bi bi-clock-history"></i>
                        </button>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-upravit" data-vyzaduje-siet
                                onclick='openRecipeModal(<?= $editPayload ?>)' title="Upraviť recept">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php if (is_admin()): ?>
                            <button class="btn btn-outline-danger btn-sm btn-delete-recipe" data-vyzaduje-siet
                                    data-id="<?= $r['id'] ?>"
                                    data-name="<?= htmlspecialchars($r['name'], ENT_QUOTES) ?>" title="Zmazať recept">
                                <i class="bi bi-trash"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
</div><!-- /stránka Recepty -->

<?php if ($objednavkyEnabled): ?>
<!-- ================= STRÁNKA: Objednané jedlo (verzia 2.2, od 2.3 samostatná stránka) =================
     Jedlo z Wolt, Bolt Food… zvlášť od receptov, na celú obrazovku namiesto receptov.
     Otvára sa v bočnej ponuke (PC) a v spodnej lište (telefón), adresa index.php#objednane.
     Tlačidlo Späť v prehliadači či telefóne vráti z formulára na zoznam a zo zoznamu
     na recepty (script.js objednavky). Zoznam je v stránke, takže ho vidno aj bez internetu. -->
<div class="stranka" data-stranka="objednane" id="strankaObjednane" hidden>
    <section class="objednavky-cast" data-cast="zoznam">
        <div class="app-hlavicka d-none d-md-flex">
            <div class="min-w-0">
                <div class="app-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
                <h1 class="app-nadpis">Objednané jedlo</h1>
            </div>
            <button type="button" class="btn btn-primary objednavky-pridat" data-objednavka-pridat data-vyzaduje-siet>
                <i class="bi bi-plus-lg" aria-hidden="true"></i>Pridať objednávku
            </button>
        </div>
        <div class="mobil-hlavicka d-md-none">
            <div class="min-w-0">
                <div class="mobil-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
                <h1 class="mobil-nadpis">Objednané jedlo</h1>
            </div>
        </div>
        <div class="objednavky-obsah">
            <div class="objednavky-naposledy d-none" id="objednavkyNaposledy" aria-live="polite"></div>
            <button type="button" class="btn btn-primary objednavky-pridat d-md-none" data-objednavka-pridat data-vyzaduje-siet>
                <i class="bi bi-plus-lg" aria-hidden="true"></i>Pridať objednávku
            </button>
            <div class="objednavky-hladanie">
                <i class="bi bi-search" aria-hidden="true"></i>
                <input type="search" id="objednavkyHladaj" class="form-control" autocomplete="off" maxlength="100" enterkeyhint="search"
                       placeholder="Hľadaj jedlo alebo reštauráciu…" aria-label="Hľadať v objednanom jedle">
            </div>
            <div class="objednavky-cipy" role="group" aria-label="Odkiaľ bolo jedlo">
                <button type="button" class="objednavky-cip is-active" data-sluzba="" aria-pressed="true">Všetko</button>
                <?php foreach (OBJEDNAVKY_SLUZBY as $kluc => $nazov): ?>
                    <button type="button" class="objednavky-cip" data-sluzba="<?= htmlspecialchars($kluc) ?>" aria-pressed="false"><?= htmlspecialchars($nazov) ?></button>
                <?php endforeach; ?>
            </div>
            <div id="objednavkyZoznam" class="objednavky-zoznam"></div>
        </div>
    </section>

    <!-- Náhľad objednávky (verzia 2.5) — ako náhľad receptu: fotka, údaje, hodnotenie.
         Klik na objednávku v zozname otvorí najprv toto, upraviť sa dá tlačidlom hore.
         Adresa index.php#objednane-ID, vyplní ho script.js (objednavky). -->
    <section class="objednavky-cast" data-cast="nahlad" hidden>
        <div class="objednavka-nahlad-lista">
            <button type="button" class="btn objednavka-nahlad-tlacidlo" id="nahladSpat" aria-label="Späť na objednávky">
                <i class="bi bi-arrow-left" aria-hidden="true"></i><span class="d-none d-md-inline">Späť na objednávky</span>
            </button>
            <div class="objednavka-nahlad-akcie">
                <button type="button" class="btn objednavka-nahlad-tlacidlo" id="nahladUpravit" aria-label="Upraviť objednávku" data-vyzaduje-siet>
                    <i class="bi bi-pencil" aria-hidden="true"></i><span class="d-none d-md-inline">Upraviť</span>
                </button>
                <button type="button" class="btn objednavka-nahlad-tlacidlo je-zmazat d-none" id="nahladZmazat" aria-label="Zmazať objednávku" data-vyzaduje-siet>
                    <i class="bi bi-trash" aria-hidden="true"></i><span class="d-none d-md-inline">Zmazať</span>
                </button>
            </div>
        </div>
        <div class="objednavka-nahlad" id="objednavkaNahlad">
            <div class="objednavka-nahlad-foto d-none" id="nahladFoto">
                <img src="" alt="Fotka objednaného jedla" id="nahladFotoImg">
            </div>
            <div class="objednavka-nahlad-telo">
                <div class="objednavka-nahlad-sluzba" id="nahladSluzba"></div>
                <h1 class="objednavka-nahlad-nazov" id="nahladNazov" tabindex="-1"></h1>
                <div class="objednavka-nahlad-udaje" id="nahladUdaje"></div>
                <?php if ($objednavkyHodnotenia): ?>
                <!-- Hodnotenie ako pri receptoch: každý jedno 1 až 5, pod tým priemer a počet -->
                <div class="objednavka-hodnotenie" id="nahladHodnotenie">
                    <div class="objednavka-nahlad-nadpis">Ako chutilo?</div>
                    <span class="rating-stars" data-vyzaduje-siet role="group" aria-label="Tvoje hodnotenie objednávky">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star rating-star" data-value="<?= $i ?>" role="button" tabindex="0" aria-label="Hodnotiť: <?= $i ?> z 5"></i>
                        <?php endfor; ?>
                    </span>
                    <span class="rating-summary" id="nahladHodnotenieSuhrn"></span>
                </div>
                <?php endif; ?>
                <div class="objednavka-nahlad-blok d-none" id="nahladJedloBlok">
                    <div class="objednavka-nahlad-nadpis">Čo sme mali</div>
                    <div class="objednavka-nahlad-jedlo" id="nahladJedlo"></div>
                </div>
                <div class="objednavka-nahlad-autor" id="nahladAutor"></div>
            </div>
        </div>
    </section>

    <section class="objednavky-cast" data-cast="formular" hidden>
        <div class="objednavky-form-hlavicka">
            <button type="button" class="btn objednavky-spat" id="objednavkaSpat" aria-label="Späť na zoznam objednávok">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
            </button>
            <h1 class="objednavky-form-nadpis" id="objednavkaNadpis" tabindex="-1">Nová objednávka</h1>
        </div>
        <form id="objednavkaForm" class="objednavky-obsah objednavky-formular" novalidate>
            <input type="hidden" name="objednavka_id" value="">
            <!-- Chyba je hore, aby ju bolo vidno aj na telefóne s klávesnicou -->
            <div class="alert alert-danger py-2 d-none" id="objednavkaChyba" role="alert"></div>
            <fieldset class="mb-3">
                <legend class="form-label small text-secondary">Odkiaľ</legend>
                <div class="objednavky-sluzby">
                    <?php foreach (OBJEDNAVKY_SLUZBY as $kluc => $nazov): ?>
                        <input type="radio" class="btn-check" name="sluzba" id="objednavkaSluzba-<?= htmlspecialchars($kluc) ?>"
                               value="<?= htmlspecialchars($kluc) ?>" autocomplete="off"<?= $kluc === 'wolt' ? ' checked' : '' ?>>
                        <label class="objednavky-sluzba" for="objednavkaSluzba-<?= htmlspecialchars($kluc) ?>">
                            <span class="objednavka-znak" data-sluzba="<?= htmlspecialchars($kluc) ?>" aria-hidden="true"><?= isset(OBJEDNAVKY_ZNAKY[$kluc]) ? htmlspecialchars(OBJEDNAVKY_ZNAKY[$kluc]) : '<i class="bi bi-shop"></i>' ?></span><?= htmlspecialchars($nazov) ?>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>
            <div class="mb-3">
                <label class="form-label small text-secondary" for="objednavkaRestauracia">Reštaurácia</label>
                <input type="text" name="restauracia" id="objednavkaRestauracia" class="form-control" maxlength="<?= OBJEDNAVKA_RESTAURACIA_MAX ?>"
                       autocomplete="off" placeholder="napr. Pizzeria Mamma">
                <!-- Reštaurácie, z ktorých sa už objednávalo — ťuknutím sa vyplnia (script.js) -->
                <div class="objednavky-tipy d-none" id="objednavkaTipy" role="group" aria-label="Reštaurácie, z ktorých ste už objednávali"></div>
            </div>
            <div class="mb-3">
                <label class="form-label small text-secondary" for="objednavkaJedlo">Čo sme mali</label>
                <textarea name="jedlo" id="objednavkaJedlo" class="form-control" rows="3" maxlength="<?= OBJEDNAVKA_JEDLO_MAX ?>"
                          placeholder="napr. 2× pizza šunková, hranolky, kofola"></textarea>
            </div>
            <?php if ($objednavkyFotky): ?>
            <!-- Fotka (verzia 2.4): jedna na objednávku, ukladá sa do uploads/objfood/ ako fotky receptov.
                 Vybraný súbor si drží script.js a pred odoslaním ho zmenší (pole foto). -->
            <div class="mb-3" id="objednavkaFotoPole">
                <div class="form-label small text-secondary">Fotka <span class="opacity-50">(nepovinné)</span></div>
                <div class="objednavky-foto-nahlad d-none" id="objednavkaFotoNahlad">
                    <img id="objednavkaFotoImg" src="" alt="Fotka objednávky">
                    <button type="button" class="btn objednavky-foto-zrusit" id="objednavkaFotoZrusit" aria-label="Odstrániť fotku" title="Odstrániť fotku">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="objednavky-foto-tlacidla">
                    <label class="objednavky-foto-tlacidlo je-hlavne d-md-none" for="objednavkaFotoKamera" data-vyzaduje-siet>
                        <i class="bi bi-camera" aria-hidden="true"></i><span class="objednavky-foto-text">Odfotiť</span>
                    </label>
                    <label class="objednavky-foto-tlacidlo" for="objednavkaFotoGaleria" data-vyzaduje-siet>
                        <i class="bi bi-image" aria-hidden="true"></i><span class="objednavky-foto-text"><span class="d-md-none">Z galérie</span><span class="d-none d-md-inline">Vybrať fotku</span></span>
                    </label>
                </div>
                <input type="file" id="objednavkaFotoKamera" class="visually-hidden" accept="image/*" capture="environment">
                <input type="file" id="objednavkaFotoGaleria" class="visually-hidden" accept="image/jpeg,image/png,image/webp">
                <input type="hidden" name="odstranit_foto" value="">
                <div class="form-text">JPG, PNG alebo WEBP — appka ju sama zmenší.</div>
            </div>
            <?php endif; ?>
            <!-- Telefón: dátum a cena pod sebou (široké polia), PC vedľa seba -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-7">
                    <label class="form-label small text-secondary" for="objednavkaDatum">Kedy</label>
                    <input type="date" name="datum" id="objednavkaDatum" class="form-control" max="<?= app_today() ?>" required>
                </div>
                <div class="col-12 col-sm-5">
                    <label class="form-label small text-secondary" for="objednavkaCena">Cena <span class="opacity-50">(nepovinné)</span></label>
                    <div class="input-group">
                        <input type="text" name="cena" id="objednavkaCena" class="form-control" inputmode="decimal" maxlength="10" placeholder="24,90">
                        <span class="input-group-text">€</span>
                    </div>
                </div>
            </div>
            <div class="objednavky-tlacidla">
                <button type="button" class="btn btn-outline-danger d-none" id="objednavkaZmazat" data-vyzaduje-siet>
                    <i class="bi bi-trash me-1" aria-hidden="true"></i>Zmazať
                </button>
                <button type="button" class="btn btn-outline-secondary" id="objednavkaZrusit">Zrušiť</button>
                <button type="submit" class="btn btn-primary fw-semibold" id="objednavkaUlozit" data-vyzaduje-siet>
                    <i class="bi bi-check2 me-1" aria-hidden="true"></i>Uložiť
                </button>
            </div>
        </form>
    </section>
</div>
<?php endif; ?>
<?php if ($letakyEnabled): ?>
<!-- ================= STRÁNKA: Letáky (verzia 3.6) =================
     Samostatná stránka ako Recepty a Objednané jedlo, adresa index.php#letaky (na PC v bočnej
     ponuke, na telefóne vo Viac). Dlaždice obchodov s aktuálnym letákom (otvorí sa z webu obchodu
     v samostatnom okne), recepty, na ktoré sú suroviny v akcii, a zoznam akcií. Vyplní ju
     script.js (letaky) z akcie letaky_get. -->
<div class="stranka" data-stranka="letaky" id="strankaLetaky" hidden>
    <div class="app-hlavicka d-none d-md-flex">
        <div class="min-w-0">
            <div class="app-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
            <h1 class="app-nadpis">Letáky</h1>
        </div>
    </div>
    <div class="mobil-hlavicka d-md-none">
        <div class="min-w-0">
            <div class="mobil-pozdrav text-truncate">Ahoj, <?= htmlspecialchars($menoOslovenie) ?></div>
            <h1 class="mobil-nadpis">Letáky</h1>
        </div>
    </div>
    <div class="letaky-obsah">
        <!-- Karty obchodov (3.7): biela karta s farebným pásikom, Otvoriť leták a Akcie (script.js dlazdica) -->
        <div class="letaky-dlazdice" id="letakyDlazdice" aria-live="polite"></div>
        <p class="letaky-pozn">Keď vyjde nový leták, príde upozornenie.</p>
        <section class="letaky-sekcia" id="letakyTipy" hidden>
            <h6 class="letaky-nadpis"><i class="bi bi-lightbulb me-1" aria-hidden="true"></i>Tip na tento týždeň</h6>
            <p class="letaky-pozn">Recept z appky alebo z našich kuchárok, na ktorý sú suroviny v akcii v jednom obchode.</p>
            <div id="letakyTipyZoznam"></div>
        </section>
        <section class="letaky-sekcia" id="letakyRecepty" hidden>
            <h6 class="letaky-nadpis"><i class="bi bi-stars me-1" aria-hidden="true"></i>Recepty, na ktoré je teraz akcia</h6>
            <p class="letaky-pozn">Aspoň tri suroviny receptu sú v akcii v jednom obchode.</p>
            <div id="letakyReceptyZoznam"></div>
        </section>
        <section class="letaky-sekcia" id="letakyAkcie" hidden>
            <h6 class="letaky-nadpis"><i class="bi bi-tag me-1" aria-hidden="true"></i>Čo je v akcii</h6>
            <input type="search" class="form-control mb-2" id="letakyHladaj" placeholder="Hľadať, napr. maslo…" aria-label="Hľadať v akciách" autocomplete="off">
            <div id="letakyAkcieZoznam"></div>
        </section>
        <?php if (is_admin() && letaky_ai_dostupne()): ?>
        <details class="letaky-sekcia letaky-admin">
            <summary class="letaky-nadpis"><i class="bi bi-upload me-1" aria-hidden="true"></i>Nahrať leták <small>(admin)</small></summary>
            <p class="letaky-pozn">Keď appka akcie obchodu sama nenačíta, nahraj leták v PDF alebo fotku strany. AI z neho prečíta potraviny v akcii.</p>
            <form id="letakyNahratForm" class="letaky-nahrat">
                <select class="form-select" name="obchod" required aria-label="Obchod">
                    <?php foreach (LETAKY_OBCHODY as $kluc => $obchod): ?>
                    <option value="<?= htmlspecialchars($kluc) ?>"><?= htmlspecialchars($obchod['nazov']) ?></option>
                    <?php endforeach; ?>
                </select>
                <input type="file" class="form-control" name="letak" accept="application/pdf,image/*" required aria-label="Leták v PDF alebo fotka">
                <button type="submit" class="btn btn-primary fw-semibold"><i class="bi bi-upload me-1" aria-hidden="true"></i>Nahrať</button>
            </form>
        </details>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>
</main>
</div>

<!-- ================= MODAL: Pridať / upraviť recept =================
     Na PC je celý formulár na jednej obrazovke. Na telefóne (verzia 1.9) ho
     .formular-krok delia na sprievodcu v troch krokoch: Základ → Suroviny →
     Postup a fotka (script.js formularKroky, CSS v @media pre telefón).
     Prvky d-md-none patria len sprievodcovi na telefóne. -->
<div class="modal fade" id="recipeModal" tabindex="-1" aria-labelledby="recipeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-md-down">
        <div class="modal-content">
            <form id="recipeForm" novalidate enctype="multipart/form-data" data-krok="1">
                <div class="modal-header">
                    <h5 class="modal-title" id="recipeModalTitle"><i class="bi bi-journal-plus me-2"></i>Pridať recept
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                    <div class="formular-lista d-md-none">
                        <button type="button" class="btn formular-spat" id="recipeKrokSpat">
                            <i class="bi bi-x-lg" aria-hidden="true"></i><span id="recipeKrokSpatText">Zrušiť</span>
                        </button>
                        <span class="formular-krok-cislo" id="recipeKrokCislo">Krok 1 z 3</span>
                    </div>
                    <div class="formular-postup d-md-none" role="group" aria-label="Kroky formulára">
                        <button type="button" class="formular-postup-dielik je-hotovy" data-ciel="1" aria-label="Krok 1: Základ"></button>
                        <button type="button" class="formular-postup-dielik" data-ciel="2" aria-label="Krok 2: <?= $surovinyEnabled ? 'Suroviny' : 'Suroviny a postup' ?>"></button>
                        <button type="button" class="formular-postup-dielik" data-ciel="3" aria-label="Krok 3: <?= $surovinyEnabled ? 'Postup a fotka' : 'Fotka' ?>"></button>
                    </div>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="recipe_id" value="">

                    <div class="formular-hlavicka d-md-none">
                        <div class="formular-rezim" id="recipeKrokRezim">Nový recept</div>
                        <h2 class="formular-nadpis" id="recipeKrokNadpis" tabindex="-1">Základ</h2>
                        <p class="formular-popis" id="recipeKrokPopis"></p>
                    </div>

                    <!-- Krok 1: Základ -->
                    <div class="formular-krok" data-krok="1" data-nadpis="Základ"
                         data-popis="<?= $servingsEnabled ? 'Ako sa jedlo volá a pre koľkých je' : 'Ako sa jedlo volá a ako dlho trvá' ?>">
                    <?php if ($aiEnabled): ?>
                    <!-- Recept z fotky (verzia 1.8) — len pri novom recepte, skryje ho script.js pri úprave. -->
                    <div class="ai-vyplnit mb-3" id="aiVyplnitWrap">
                        <label class="btn btn-outline-primary fw-semibold ai-vyplnit-tlacidlo" for="aiFotkaFormular" data-vyzaduje-siet>
                            <i class="bi bi-camera me-2" aria-hidden="true"></i>Vyplniť z fotky
                        </label>
                        <input type="file" id="aiFotkaFormular" class="visually-hidden" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Fotka jedla alebo receptu z kuchárky — AI navrhne názov a suroviny. Nič sa neuloží, kým nestlačíš Uložiť.</div>
                    </div>
                    <div class="ai-stav mb-3 d-none" id="aiStavFormular" role="status" aria-live="polite">
                        <span class="spinner-border spinner-border-sm text-warning" aria-hidden="true"></span>
                        <span>Pozerám sa na fotku… zvyčajne to trvá 5 až 20 sekúnd.</span>
                    </div>
                    <?php endif; ?>
                    <!-- Vyplnené z fotky: náhľad a voľba, či fotku uložiť do galérie receptu -->
                    <div class="ai-banner mb-3 d-none" id="aiBanner">
                        <img id="aiBannerFoto" src="" alt="Fotka, z ktorej sa recept vyplnil">
                        <div class="min-w-0">
                            <div class="fw-semibold" id="aiBannerNadpis">Vyplnené z fotky</div>
                            <div class="small" id="aiBannerPopis"></div>
                            <div class="form-check mt-2 mb-0">
                                <input class="form-check-input" type="checkbox" id="aiBannerUlozitFotku">
                                <label class="form-check-label" for="aiBannerUlozitFotku">Pridať fotku k receptu</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="recipeName">Názov receptu *</label>
                        <input type="text" name="name" id="recipeName" class="form-control" maxlength="150" required aria-describedby="recipeNameChyba" autocomplete="off">
                        <div class="invalid-feedback" id="recipeNameChyba">Napíš názov receptu.</div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="<?= $servingsEnabled ? 'col-12' : 'col-md-6' ?>">
                            <label class="form-label small text-secondary" for="recipeCategory">Kategória</label>
                            <select name="category" id="recipeCategory" class="form-select">
                                <option value="">-- Nevybrané --</option>
                                <?php foreach ($recipeCategories as $kategoria): ?>
                                    <option value="<?= htmlspecialchars($kategoria['kluc']) ?>"><?= htmlspecialchars($kategoria['nazov']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <!-- Telefón: kategórie ako tlačidlá, nastavujú výber vyššie (opätovné ťuknutie zruší) -->
                            <div class="formular-cipy d-md-none" role="group" aria-label="Kategória">
                                <?php foreach ($recipeCategories as $kategoria): ?>
                                    <button type="button" class="formular-cip" data-kategoria="<?= htmlspecialchars($kategoria['kluc']) ?>" aria-pressed="false"><?= htmlspecialchars($kategoria['nazov']) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="<?= $servingsEnabled ? 'col-6' : 'col-md-6' ?>">
                            <label class="form-label small text-secondary" for="recipePrepTime">Čas prípravy (min)</label>
                            <div class="krokovac" data-krok-o="5" data-predvolene="30">
                                <button type="button" class="krokovac-tlacidlo d-md-none" data-smer="-1" aria-label="O 5 minút menej"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                                <input type="number" name="prep_time" id="recipePrepTime" class="form-control" min="1" max="999"
                                       inputmode="numeric" placeholder="napr. 45">
                                <button type="button" class="krokovac-tlacidlo d-md-none" data-smer="1" aria-label="O 5 minút viac"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <?php if ($servingsEnabled): ?>
                        <div class="col-6">
                            <label class="form-label small text-secondary" for="recipeServings">Počet porcií</label>
                            <div class="krokovac" data-krok-o="1" data-predvolene="4">
                                <button type="button" class="krokovac-tlacidlo d-md-none" data-smer="-1" aria-label="Menej porcií"><i class="bi bi-dash-lg" aria-hidden="true"></i></button>
                                <input type="number" name="servings" id="recipeServings" class="form-control" min="1" max="99"
                                       step="1" inputmode="numeric" placeholder="napr. 4">
                                <button type="button" class="krokovac-tlacidlo d-md-none" data-smer="1" aria-label="Viac porcií"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    </div>

                    <!-- Odkaz je na PC hneď pod základom, na telefóne v kroku 3 pod „Viac možností" -->
                    <div class="formular-krok formular-viac" data-krok="3" id="recipeUrlPole">
                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="recipeUrl">Odkaz na recept (URL)</label>
                        <input type="url" name="url" id="recipeUrl" class="form-control" placeholder="https://example.com/recept">
                    </div>
                    </div>

                    <!-- Krok 2: Suroviny -->
                    <?php if ($surovinyEnabled): ?>
                    <div class="formular-krok" data-krok="2" data-nadpis="Suroviny" data-dalej="Ďalej: suroviny" data-popis="pocet-surovin">
                    <?php if ($aiEnabled): ?>
                    <div class="ai-upozornenie d-none d-md-none" id="recipeOdhad">
                        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
                        <span>Odhad z fotky jedla. Skontroluj, či suroviny sedia, a uprav množstvá.</span>
                    </div>
                    <?php endif; ?>
                    <div class="mb-3" id="surovinyField">
                        <label class="form-label small text-secondary" for="surovinaSearch">Suroviny</label>
                        <div class="surovina-combo">
                            <i class="bi bi-search surovina-combo-ikona d-md-none" aria-hidden="true"></i>
                            <input type="text" id="surovinaSearch" class="form-control" autocomplete="off"
                                   placeholder="Začni písať, napr. múka…" maxlength="100">
                        </div>
                        <div class="form-text">Vyber zo zoznamu. Ak tam surovina chýba, dá sa pridať ako nová.</div>
                        <div id="surovinyList" class="suroviny-list"></div>
                        <input type="hidden" name="suroviny_json" value="[]">
                    </div>
                    </div>
                    <?php endif; ?>

                    <!-- Krok 3: Postup a fotka (bez číselníka surovín: krok 2 Suroviny a postup, krok 3 Fotka) -->
                    <?php if ($surovinyEnabled): ?>
                    <div class="formular-krok" data-krok="3" data-nadpis="Postup a fotka" data-dalej="Ďalej: postup a fotka" data-dalej-kratko="Ďalej: postup" data-popis="Ako sa varí a ako jedlo vyzerá">
                    <?php else: ?>
                    <div class="formular-krok" data-krok="2" data-nadpis="Suroviny a postup" data-dalej="Ďalej: suroviny" data-popis="Čo treba a ako sa to robí">
                    <?php endif; ?>
                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="recipeNotes"><?= $surovinyEnabled ? 'Poznámky / postup' : 'Suroviny / Poznámky' ?></label>
                        <textarea name="ingredients" id="recipeNotes" class="form-control" rows="3"
                                  placeholder="<?= $surovinyEnabled ? 'Stručný postup, pomôcky, kde čo kúpiť…' : 'Napíš sem suroviny alebo stručný postup...' ?>"></textarea>
                    </div>
                    <?php if (!$surovinyEnabled): ?>
                    </div>
                    <div class="formular-krok" data-krok="3" data-nadpis="Fotka" data-dalej="Ďalej: fotka" data-popis="Ako jedlo vyzerá">
                    <?php endif; ?>

                    <?php if ($photosEnabled): ?>
                    <div class="mb-3" id="recipePhotosField">
                        <label class="form-label small text-secondary" for="recipeImageInput">Fotky receptu</label>
                        <div id="recipePhotosList" class="photo-thumbs"></div>
                        <div class="photo-pick">
                            <div id="recipeImagePickWrap" class="photo-pick-preview d-none">
                                <img id="recipeImagePick" src="" alt="Náhľad novej fotky">
                                <button type="button" class="btn btn-sm photo-pick-clear" id="recipeImagePickClear"
                                        aria-label="Zrušiť výber fotky" title="Zrušiť výber"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <input type="file" name="recipe_image" id="recipeImageInput" class="form-control"
                                   accept="image/jpeg,image/png,image/webp" aria-describedby="recipeImageHelp">
                        </div>
                        <!-- Telefón: veľké dlaždice namiesto poľa na výber súboru. Fotka z fotoaparátu
                             sa presunie do recipeImageInput (script.js formularKroky). -->
                        <div class="foto-dlazdice d-md-none" id="recipeFotoDlazdice">
                            <label class="foto-dlazdica je-hlavna" for="recipeImageKamera" id="recipeKameraDlazdica">
                                <i class="bi bi-camera" aria-hidden="true"></i>Odfotiť
                            </label>
                            <label class="foto-dlazdica" for="recipeImageInput" id="recipeGaleriaDlazdica">
                                <i class="bi bi-image" aria-hidden="true"></i><span>Z galérie</span>
                            </label>
                        </div>
                        <input type="file" id="recipeImageKamera" class="visually-hidden" accept="image/*" capture="environment">
                        <div id="recipePhotoDateWrap" class="mt-2 d-none">
                            <label class="form-label small text-secondary" for="recipePhotoDate">Dátum novej fotky</label>
                            <input type="date" name="photo_date" id="recipePhotoDate" class="form-control">
                        </div>
                        <div class="form-text" id="recipeImageHelp">Nová fotka sa pridá do galérie, staršie ostanú. JPG, PNG alebo WEBP, max 8 MB.</div>
                    </div>
                    <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label small text-secondary">Fotka receptu</label>
                        <div id="recipeImagePreviewWrap" class="mb-2 d-none">
                            <img id="recipeImagePreview" src="" alt="Náhľad fotky" class="rounded d-block mb-1"
                                 style="max-width:160px;max-height:120px;object-fit:cover;">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remove_image"
                                       id="recipeImageRemove" value="1">
                                <label class="form-check-label small text-secondary" for="recipeImageRemove">Odstrániť
                                    fotku</label>
                            </div>
                        </div>
                        <input type="file" name="recipe_image" id="recipeImageInput" class="form-control"
                               accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">JPG, PNG alebo WEBP, max 8 MB — automaticky sa zmenší.</div>
                    </div>
                    <?php endif; ?>

                    <button type="button" class="formular-viac-prepinac d-md-none" id="recipeViacPrepinac"
                            aria-expanded="false" aria-controls="recipeUrlPole recipeNaposledyPole">
                        <span class="formular-viac-text">
                            <span class="formular-viac-nazov" id="recipeViacNazov">Viac možností</span>
                            <span class="formular-viac-popis">Odkaz na web, naposledy varené</span>
                        </span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    </div>

                    <div class="formular-krok formular-viac" data-krok="3" id="recipeNaposledyPole">
                    <div class="mb-1">
                        <label class="form-label small text-secondary" for="recipeLastMade">Naposledy varené <span class="opacity-50">(nepovinné)</span></label>
                        <input type="date" name="last_made_date" id="recipeLastMade" class="form-control" max="<?= app_today() ?>" aria-describedby="recipeLastMadeStav">
                        <!-- Dnes / Včera nastavia dátum naisto: Safari na iPhone ukazuje v prázdnom
                             poli dnešný dátum, hoci v ňom nič nie je (verzia 2.5.1). -->
                        <div class="datum-rychle" role="group" aria-label="Rýchly výber dátumu varenia">
                            <button type="button" class="btn datum-rychle-tlacidlo" data-datum="dnes">Dnes</button>
                            <button type="button" class="btn datum-rychle-tlacidlo" data-datum="vcera">Včera</button>
                            <button type="button" class="btn datum-rychle-tlacidlo" data-datum="">Vymazať</button>
                        </div>
                        <div class="datum-stav" id="recipeLastMadeStav" aria-live="polite"></div>
                    </div>
                    </div>

                    <div class="alert alert-danger py-2 small d-none" id="recipeFormError" role="alert"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Zrušiť
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm fw-semibold" id="recipeFormSubmit">
                        <i class="bi bi-check2 me-1"></i>Uložiť<span class="ulozit-slovo-recept"> recept</span>
                    </button>
                    <button type="button" class="btn btn-primary fw-bold formular-dalej d-md-none" id="recipeKrokDalej">
                        <span id="recipeKrokDalejText">Ďalej: suroviny</span><i class="bi bi-arrow-right ms-2" aria-hidden="true"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($aiEnabled): ?>
<!-- ================= MODAL: Nový recept z fotky (verzia 1.8) =================
     Na telefóne: výber fotky → rozpoznanie → formulár receptu v troch krokoch
     (ten istý ako pri ručnom pridaní, už predvyplnený). Otvára ho Pridať v spodnej lište. -->
<div class="modal fade" id="aiModal" tabindex="-1" aria-hidden="true" aria-labelledby="aiModalTitle">
    <div class="modal-dialog modal-fullscreen-md-down">
        <div class="modal-content">
            <section class="ai-krok" data-krok="vyber">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title ai-nadpis" id="aiModalTitle">Nový recept</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                </div>
                <div class="modal-body">
                    <p class="ai-podnadpis">Odfoť a suroviny ti navrhneme</p>
                    <label class="ai-odfotit" for="aiFotkaKamera">
                        <span class="ai-odfotit-ikona" aria-hidden="true"><i class="bi bi-camera"></i></span>
                        <span class="ai-odfotit-nadpis">Odfotiť</span>
                        <span class="ai-odfotit-popis">jedlo, stranu z kuchárky<br>alebo lístok s receptom</span>
                    </label>
                    <input type="file" id="aiFotkaKamera" class="visually-hidden" accept="image/*" capture="environment">
                    <label class="btn ai-galeria" for="aiFotkaGaleria">
                        <i class="bi bi-image me-2" aria-hidden="true"></i>Vybrať fotku z telefónu
                    </label>
                    <input type="file" id="aiFotkaGaleria" class="visually-hidden" accept="image/jpeg,image/png,image/webp">
                    <button type="button" class="btn ai-rucne" id="aiRucne">
                        <i class="bi bi-pencil me-2" aria-hidden="true"></i>Vyplniť ručne, bez AI
                    </button>
                    <div class="ai-info">
                        <i class="bi bi-info-circle" aria-hidden="true"></i>
                        <span>Fotka jedla sa pridá aj do galérie receptu. Nič sa nezapíše, kým to neskontroluješ.</span>
                    </div>
                    <div class="ai-zostava" id="aiZostava" data-zostava="<?= $aiZostava === null ? '' : (int) $aiZostava ?>"></div>
                </div>
            </section>

            <section class="ai-krok d-none" data-krok="rozpoznavam">
                <div class="modal-header border-0">
                    <button type="button" class="btn ai-spat" id="aiZrusit"><i class="bi bi-x-lg me-1" aria-hidden="true"></i>Zrušiť</button>
                </div>
                <div class="modal-body">
                    <img class="ai-nahlad" id="aiNahlad" src="" alt="Fotka na rozpoznanie">
                    <div class="ai-cakanie" role="status" aria-live="polite">
                        <span class="spinner-border ai-cakanie-kruh" aria-hidden="true"></span>
                        <div>
                            <div class="ai-cakanie-nadpis">Pozerám sa na fotku…</div>
                            <div class="ai-cakanie-popis">Zvyčajne to trvá 5 až 20 sekúnd</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="ai-krok d-none" data-krok="chyba">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title ai-nadpis">Nový recept</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                </div>
                <div class="modal-body">
                    <div class="ai-chyba" role="alert">
                        <i class="bi bi-emoji-frown" aria-hidden="true"></i>
                        <p class="ai-chyba-text" id="aiChybaText"></p>
                        <p class="ai-chyba-detail d-none" id="aiChybaDetail"></p>
                    </div>
                    <button type="button" class="btn btn-primary ai-chyba-tlacidlo" id="aiChybaZnova"><i class="bi bi-camera me-2" aria-hidden="true"></i>Skúsiť inú fotku</button>
                    <button type="button" class="btn btn-outline-secondary ai-chyba-tlacidlo" id="aiChybaRucne"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Vyplniť ručne</button>
                </div>
            </section>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ================= MODAL: Náhľad receptu =================
     Telefón (1.7): späť a ikony hore, názov pod fotkou, Uvarené dole.
     PC (2.0): hore Späť na recepty a akcie s popisom, fotky vľavo a recept vpravo. -->
<div class="modal fade" id="recipeViewModal" tabindex="-1" aria-hidden="true" aria-labelledby="viewRecipeNameMobil">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-md-down recipe-view-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <!-- PC: späť vľavo, menej časté akcie vpravo s popisom (verzia 2.0) -->
                <div class="view-pc-lista d-none d-md-flex">
                    <button type="button" class="btn view-pc-tlacidlo" data-bs-dismiss="modal">
                        <i class="bi bi-arrow-left" aria-hidden="true"></i>Späť na recepty
                    </button>
                    <div class="view-pc-akcie-hore">
                        <button type="button" class="btn view-pc-tlacidlo" id="viewPcUpravit" data-vyzaduje-siet>
                            <i class="bi bi-pencil" aria-hidden="true"></i>Upraviť
                        </button>
                        <button type="button" class="btn view-pc-tlacidlo" id="viewPcHistoria" data-vyzaduje-siet>
                            <i class="bi bi-clock-history" aria-hidden="true"></i>História
                        </button>
                        <button type="button" class="btn view-pc-tlacidlo" id="viewPcZdielat">
                            <i class="bi bi-share" aria-hidden="true"></i>Zdieľať
                        </button>
                        <?php if (is_admin()): ?>
                        <button type="button" class="btn view-pc-tlacidlo view-pc-zmazat" id="viewPcZmazat" data-vyzaduje-siet>
                            <i class="bi bi-trash" aria-hidden="true"></i>Zmazať
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- Telefón: späť vľavo, menej časté akcie vpravo ako ikony (verzia 1.7) -->
                <div class="view-mobil-lista d-md-none">
                    <button type="button" class="btn view-mobil-tlacidlo" data-bs-dismiss="modal" aria-label="Späť na recepty">
                        <i class="bi bi-arrow-left"></i>
                    </button>
                    <div class="view-mobil-akcie">
                        <button type="button" class="btn view-mobil-tlacidlo" id="viewMobilZdielat" aria-label="Zdieľať recept">
                            <i class="bi bi-share"></i>
                        </button>
                        <button type="button" class="btn view-mobil-tlacidlo" id="viewMobilUpravit" aria-label="Upraviť recept" data-vyzaduje-siet>
                            <i class="bi bi-pencil"></i>
                        </button>
                        <div class="dropdown">
                            <button type="button" class="btn view-mobil-tlacidlo" data-bs-toggle="dropdown" aria-expanded="false"
                                    aria-label="Ďalšie možnosti">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end view-mobil-menu">
                                <li><button type="button" class="dropdown-item" id="viewMobilHistoria" data-vyzaduje-siet>
                                    <i class="bi bi-clock-history me-2"></i>História receptu</button></li>
                                <?php if (is_admin()): ?>
                                <li><button type="button" class="dropdown-item text-danger" id="viewMobilZmazat" data-vyzaduje-siet>
                                    <i class="bi bi-trash me-2"></i>Zmazať recept</button></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-body">
                <div id="viewRecipeGallery" class="recipe-gallery mb-3 d-none">
                    <div id="viewRecipeCarousel" class="carousel slide recipe-gallery-carousel">
                        <div class="carousel-inner" id="viewRecipeSlides"></div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#viewRecipeCarousel"
                                data-bs-slide="prev" aria-label="Novšia fotka">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#viewRecipeCarousel"
                                data-bs-slide="next" aria-label="Staršia fotka">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        </button>
                    </div>
                    <div class="recipe-gallery-caption" id="viewRecipePhotoCaption" aria-live="polite"></div>
                    <div class="recipe-gallery-thumbs" id="viewRecipeThumbs" role="group" aria-label="Fotky receptu"></div>
                </div>

                <h2 class="view-mobil-nazov" id="viewRecipeNameMobil"></h2>

                <div class="d-flex flex-wrap gap-2 mb-3" id="viewRecipeUdaje">
                    <span id="viewRecipeCategory"
                          class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-none"></span>
                    <span id="viewRecipePrepTime"
                          class="badge bg-body-secondary text-secondary-emphasis border d-none"></span>
                    <span id="viewRecipeServings"
                          class="badge bg-body-secondary text-secondary-emphasis border d-none"></span>
                    <span id="viewRecipeLastMade" class="badge"></span>
                </div>

                <!-- Hodnotenie v náhľade (telefón aj PC), stav sa prenáša z karty receptu. -->
                <div class="recipe-rating view-mobil-hodnotenie d-none" id="viewRecipeRating" data-recipe-id="" data-user-rating="0">
                    <span class="rating-stars" data-vyzaduje-siet role="group" aria-label="Tvoje hodnotenie">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <i class="bi bi-star rating-star" data-value="<?= $i ?>" role="button" tabindex="0"
                               aria-label="Hodnotiť: <?= $i ?> z 5"></i>
                        <?php endfor; ?>
                    </span>
                    <span class="rating-summary"></span>
                </div>

                <!-- PC: hlavné akcie veľkými tlačidlami pod hodnotením (na telefóne sú v pätičke) -->
                <div class="view-pc-akcie d-none d-md-grid">
                    <button type="button" class="btn btn-primary" id="viewPcUvarene" data-vyzaduje-siet>
                        <i class="bi bi-check2-circle" aria-hidden="true"></i>Uvarené
                    </button>
                    <?php if ($shoppingEnabled): ?>
                    <button type="button" class="btn btn-outline-primary d-none" id="viewPcNakup" data-vyzaduje-siet>
                        <i class="bi bi-cart-plus" aria-hidden="true"></i>Do nákupu
                    </button>
                    <?php endif; ?>
                </div>

                <div class="mb-3 view-odkaz">
                    <a id="viewRecipeUrl" href="#" target="_blank" class="btn btn-outline-primary btn-sm d-none">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Otvoriť pôvodný recept
                    </a>
                </div>

                <div id="viewRecipeSurovinyWrap" class="mb-3 d-none">
                    <div class="suroviny-view-head">
                        <div class="form-label small text-secondary mb-0">Suroviny</div>
                        <div id="viewServings" class="servings-stepper d-none" role="group" aria-label="Prepočet porcií">
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="viewServingsMinus"
                                    aria-label="Menej porcií"><i class="bi bi-dash-lg"></i></button>
                            <output id="viewServingsValue" class="servings-value" aria-live="polite"></output>
                            <button type="button" class="btn btn-outline-secondary btn-sm" id="viewServingsPlus"
                                    aria-label="Viac porcií"><i class="bi bi-plus-lg"></i></button>
                        </div>
                    </div>
                    <div id="viewServingsNote" class="small text-secondary mb-1 d-none"></div>
                    <ul id="viewRecipeSuroviny" class="suroviny-view-list"></ul>
                </div>

                <!-- Suroviny v akcii v letákoch (verzia 3.6), vyplní letaky.receptAkcie() v script.js -->
                <section id="viewRecipeAkcie" class="recipe-akcie mb-3 d-none" aria-label="Suroviny v akcii"></section>

                <!-- Výživové hodnoty (verzia 3.0): odhad zo surovín, vyplní renderVyziva() v script.js -->
                <section id="viewRecipeVyziva" class="recipe-vyziva mb-3 d-none" aria-labelledby="viewRecipeVyzivaNadpis">
                    <div class="form-label small text-secondary mb-1" id="viewRecipeVyzivaNadpis">Výživové hodnoty na porciu</div>
                    <div class="vyziva-dlazdice" id="viewRecipeVyzivaHlavne"></div>
                    <div class="vyziva-dalsie small" id="viewRecipeVyzivaDalsie"></div>
                    <div class="vyziva-poznamka small" id="viewRecipeVyzivaPoznamka"></div>
                </section>

                <div id="viewRecipeIngredientsWrap" class="mb-2 d-none">
                    <label class="form-label small text-secondary d-block" id="viewRecipeIngredientsLabel">Suroviny / Poznámky</label>
                    <div id="viewRecipeIngredients" class="small" style="white-space: pre-wrap;"></div>
                </div>

                <div class="text-secondary small" id="viewRecipeCreatedBy"></div>
            </div>
            <!-- Pätička len na telefóne (na PC sú akcie v hlavičke a pod hodnotením) -->
            <div class="modal-footer view-paticka">
                <?php if ($shoppingEnabled): ?>
                <button type="button" class="btn btn-outline-primary btn-sm fw-semibold d-none" id="viewRecipeShoppingBtn" data-vyzaduje-siet>
                    <i class="bi bi-cart-plus me-1"></i>Do nákupu
                </button>
                <?php endif; ?>
                <!-- Telefón: hlavná akcia veľkým tlačidlom dole -->
                <button type="button" class="btn btn-success fw-bold d-md-none view-mobil-uvarene" id="viewMobilUvarene" data-vyzaduje-siet>
                    <i class="bi bi-check2-circle me-1"></i>Uvarené
                </button>
            </div>
        </div>
    </div>
</div>
<?php if ($shoppingEnabled): ?>
<!-- ================= MODAL: Nákupný zoznam ================= -->
<div class="modal fade modal-s-listou" id="shoppingModal" tabindex="-1" aria-labelledby="shoppingModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="shoppingModalTitle"><i class="bi bi-cart3 me-2"></i>Nákupný zoznam</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <div class="surovina-combo mb-2">
                    <input type="text" id="shoppingAddInput" class="form-control" autocomplete="off" maxlength="100"
                           placeholder="Pridať položku, napr. 2 l mlieko…" aria-label="Pridať položku do nákupu">
                </div>
                <!-- Množstvo pri pridávaní (3.7, nepovinné); appka ho rozpozná aj z textu („2 l mlieko") -->
                <div class="shopping-pridat-mnozstvo mb-3">
                    <span class="shopping-pridat-popis">Množstvo:</span>
                    <input type="text" id="shoppingAddMnozstvo" class="form-control" inputmode="decimal" maxlength="8"
                           placeholder="–" aria-label="Množstvo novej položky (nepovinné)">
                    <select id="shoppingAddJednotka" class="form-select" aria-label="Jednotka novej položky">
                        <?php foreach (['ks', 'g', 'kg', 'ml', 'dl', 'l', 'balenie', 'PL', 'ČL', 'plátok', 'strúčik'] as $j): ?>
                        <option value="<?= $j ?>"><?= $j ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div id="shoppingList" aria-live="polite"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <!-- dropup (3.2.1): tlačidlo je na spodku okna, menu smerom dole by skončilo pod spodnou lištou telefónu -->
                <div class="dropup">
                    <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Vymazať
                    </button>
                    <ul class="dropdown-menu">
                        <li><button class="dropdown-item" type="button" id="shoppingClearBought">Len kúpené</button></li>
                        <li><button class="dropdown-item text-danger" type="button" id="shoppingClearAll">Celý zoznam</button></li>
                    </ul>
                </div>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="shoppingShareBtn">
                    <i class="bi bi-share-fill me-1"></i>Odoslať (Keep…)
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- Šípka hore (verzia 2.5.2): ukáže sa po posunutí stránky nižšie, ťuknutie vráti na začiatok.
     Na telefóne je nad spodnou lištou, na PC v pravom dolnom rohu. -->
<button type="button" class="hore-tlacidlo" id="horeTlacidlo" aria-label="Späť hore" title="Späť hore">
    <i class="bi bi-arrow-up" aria-hidden="true"></i>
</button>
<!-- ================= Spodná lišta (len telefón, verzia 1.7) =================
     Od verzie 2.3: Recepty, Objednané, Pridať (v strede), Nákup, Viac.
     Recepty a Objednané prepínajú stránky, ostatné otvárajú okná.
     Tie isté akcie ako horná lišta na PC. Nákup a Viac sa otvárajú nad receptami
     a lišta ostáva viditeľná, ostatné okná (recept, formulár) ju zakryjú. -->
<!-- Spodná lišta (3.7): štyri rovnaké dlaždice Recepty, Nákup, AI, Viac. Letáky a Objednané sú v okne Viac
     a ako dlaždice na úvode. Bez AI je namiesto nej Objednané. Pridať je v hornej lište. -->
<nav class="spodna-lista d-md-none" id="spodnaLista" aria-label="Hlavné menu">
    <button type="button" class="spodna-lista-polozka is-active" data-lista="recepty" aria-current="page">
        <i class="bi bi-journal-text" aria-hidden="true"></i><span>Recepty</span>
    </button>
    <?php if ($shoppingEnabled): ?>
    <button type="button" class="spodna-lista-polozka" data-lista="nakup" data-vyzaduje-siet>
        <span class="spodna-lista-ikona" aria-hidden="true"><i class="bi bi-cart3"></i>
            <span class="spodna-lista-pocet<?= $shoppingCount ? '' : ' d-none' ?>" id="spodnaListaPocet"><?= $shoppingCount ?></span></span><span>Nákup</span>
    </button>
    <?php endif; ?>
    <?php if ($asistentVidno): ?>
    <button type="button" class="spodna-lista-polozka je-hlas" data-lista="hlas" data-vyzaduje-siet aria-label="AI asistentka <?= ASISTENT_MENO ?>">
        <i class="bi bi-stars" aria-hidden="true"></i><span>AI</span>
    </button>
    <?php elseif ($objednavkyEnabled): ?>
    <button type="button" class="spodna-lista-polozka" data-lista="objednane">
        <i class="bi bi-bag" aria-hidden="true"></i><span>Objednané</span>
    </button>
    <?php endif; ?>
    <button type="button" class="spodna-lista-polozka" data-lista="viac">
        <i class="bi bi-list" aria-hidden="true"></i><span>Viac</span>
    </button>
</nav>
<!-- ================= MODAL: Viac (len telefón) — motív, biometria, upozornenia, správa ================= -->
<div class="modal fade modal-s-listou" id="viacModal" tabindex="-1" aria-hidden="true" aria-labelledby="viacModalTitle">
    <div class="modal-dialog modal-fullscreen">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title viac-nadpis" id="viacModalTitle">Viac</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <div class="viac-pouzivatel">
                    <div class="viac-inicialy" aria-hidden="true"><?= htmlspecialchars($menoInicialy) ?></div>
                    <div class="min-w-0">
                        <div class="viac-meno text-truncate"><?= htmlspecialchars($user['full_name'] ?: $user['username']) ?></div>
                        <span class="badge <?= $user['role'] === 'admin' ? 'text-bg-warning' : 'text-bg-primary' ?>"><?= htmlspecialchars(rola_nazov($user['role'])) ?></span>
                    </div>
                </div>
                <div class="viac-zoznam">
                    <label class="viac-riadok" for="viacTemaPrepinac">
                        <i class="bi bi-moon-stars viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Tmavý motív</span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input viac-prepinac" type="checkbox" role="switch" id="viacTemaPrepinac">
                        </span>
                    </label>
                    <!-- Jazyk (3.8): každý si vyberie sám, platí pre jeho účet na všetkých zariadeniach -->
                    <div class="viac-riadok viac-jazyk">
                        <i class="bi bi-translate viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Jazyk</span>
                        <?= jazyk_volba_html() ?>
                    </div>
                    <!-- Inštalácia na plochu (3.8): len keď je appka otvorená v prehliadači (instalacia.js) -->
                    <button type="button" class="viac-riadok" id="viacInstalovat" hidden onclick="otvorInstalaciu()">
                        <i class="bi bi-download viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Nainštalovať appku<small>Ikona na ploche, upozornenia</small></span>
                    </button>
                    <button type="button" class="viac-riadok" onclick="setupPasskeyFromApp()" data-vyzaduje-siet>
                        <i class="bi bi-fingerprint viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Prihlásenie odtlačkom / Face ID</span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="viac-riadok" onclick="enablePushNotifications()" data-vyzaduje-siet>
                        <i class="bi bi-bell viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Upozornenia</span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <?php if ($objednavkyEnabled): ?>
                    <button type="button" class="viac-riadok" onclick="openObjednane()">
                        <i class="bi bi-bag viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Objednané jedlo<small>Wolt, Bolt Food, Bistro.sk</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($letakyEnabled): ?>
                    <button type="button" class="viac-riadok" onclick="openLetaky()" data-vyzaduje-siet>
                        <i class="bi bi-newspaper viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Letáky<small>Kaufland, Tesco, Lidl, Billa</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($asistentVidno): ?>
                    <button type="button" class="viac-riadok" onclick="openAsistent()" data-vyzaduje-siet>
                        <i class="bi bi-stars viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">AI asistentka <?= ASISTENT_MENO ?><small>Povedz, čo potrebuješ</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <?php endif; ?>
                    <?php if ($aiAsistentEnabled): ?>
                    <button type="button" class="viac-riadok" onclick="openAiAsistent()" data-vyzaduje-siet>
                        <i class="bi bi-plug viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Pripojiť k Claude<small>Recepty z appky Claude</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <?php endif; ?>
                    <button type="button" class="viac-riadok" onclick="spustiPrehliadku()">
                        <i class="bi bi-signpost-split viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Prehliadka appky<small><?= ASISTENT_MENO ?> ukáže, čo kde nájdeš</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </button>
                    <!-- 3.23: Ochrana súkromia a Stiahnuť moje údaje -->
                    <a href="sukromie.php" class="viac-riadok" data-vyzaduje-siet>
                        <i class="bi bi-shield-check viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Súkromie a moje údaje<small>Čo appka ukladá, stiahnuť údaje</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </a>
                    <?php if (is_admin()): ?>
                    <a href="admin/index.php" class="viac-riadok" data-vyzaduje-siet>
                        <i class="bi bi-gear viac-ikona" aria-hidden="true"></i>
                        <span class="viac-text">Správa<small>Používatelia, kategórie, suroviny</small></span>
                        <i class="bi bi-chevron-right viac-sipka" aria-hidden="true"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <a href="logout.php" class="btn viac-odhlasit" data-vyzaduje-siet>
                    <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Odhlásiť sa
                </a>
            </div>
        </div>
    </div>
</div>
<?php if ($asistentEnabled): ?>
<!-- ================= MODAL: AI asistent (verzia 2.7) =================
     Mikrofón → rozpoznanie reči v prehliadači (inak diktovanie z klávesnice) →
     akcia 'asistent' (includes/asistent.php) → odpoveď prečíta telefón po slovensky.
     Ovláda script.js (openAsistent). -->
<div class="modal fade" id="asistentModal" tabindex="-1" aria-hidden="true" aria-labelledby="asistentTitle"
     data-prepis="<?= asistent_prepis_dostupny() ? '1' : '0' ?>" data-hlas="<?= hlas_dostupny() ? '1' : '0' ?>">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content asistent">
            <div class="modal-header">
                <h5 class="modal-title" id="asistentTitle"><i class="bi bi-stars me-2 text-warning" aria-hidden="true"></i><?= ASISTENT_MENO ?>
                    <small class="asistent-podtitul">AI asistentka</small></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body asistent-rozhovor" id="asistentRozhovor" aria-live="polite">
                <!-- Pozdrav menom (3.7): pri otvorení ho Varečka aj povie nahlas (script.js, asistent.otvor) -->
                <div class="asistent-uvod" id="asistentUvod">
                    <div class="asistent-bublina je-asistent asistent-pozdrav" id="asistentPozdrav">Ahoj <?= htmlspecialchars($menoOslovenie) ?>, tu <?= ASISTENT_MENO ?>. Čo ideme dnes robiť?</div>
                    <div class="asistent-navrhy">
                        <button type="button" class="asistent-navrh" data-text="Čo uvariť na obed?">„Čo uvariť na obed?“</button>
                        <button type="button" class="asistent-navrh" data-text="Čo treba kúpiť?">„Čo treba kúpiť?“</button>
                        <button type="button" class="asistent-navrh" data-text="Čo sme dlho nevarili?">„Čo sme dlho nevarili?“</button>
                        <?php if ($pozeratel): ?>
                        <button type="button" class="asistent-navrh" data-text="Ukáž mi recept na palacinky.">„Ukáž mi recept na palacinky.“</button>
                        <?php else: ?>
                        <button type="button" class="asistent-navrh" data-text="Chcem pridať nový recept.">„Chcem pridať nový recept.“</button>
                        <?php endif; ?>
                    </div>
                    <?php if ($pozeratel): ?>
                    <p class="asistent-pozn"><?= ASISTENT_MENO ?> ti nájde recept, povie, čo v ňom je a kedy ste ho varili, a poradí, čo uvariť. Nič v appke nezmení. Odpovede povie aj nahlas.</p>
                    <?php else: ?>
                    <p class="asistent-pozn"><?= ASISTENT_MENO ?> vie recepty hľadať, uložiť nový recept, zapísať, že ste varili, a pridať suroviny do nákupu. Zapisuje sa to pod tvojím menom. Odpovede povie aj nahlas.</p>
                    <?php endif; ?>
                    <p class="asistent-pozn asistent-ai-pozn"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>Varečka je umelá inteligencia. Môže sa pomýliť, preto si recept vždy skontroluj.</p>
                </div>
            </div>
            <div class="asistent-pata">
                <div class="asistent-stav" id="asistentStav" aria-live="polite">Ťukni na mikrofón a hovor.</div>
                <button type="button" class="asistent-mikrofon" id="asistentMikrofon" aria-label="Hovoriť">
                    <i class="bi bi-mic-fill" aria-hidden="true"></i>
                </button>
                <!-- 3.22: kým Varečka hovorí — len stíšiť, bez zapnutia mikrofónu -->
                <button type="button" class="btn btn-outline-secondary asistent-zastavit" id="asistentZastavit">
                    <i class="bi bi-stop-fill" aria-hidden="true"></i> Zastaviť
                </button>
                <form class="asistent-pisanie" id="asistentFormular">
                    <input type="text" id="asistentText" class="form-control" placeholder="…alebo napíš otázku" maxlength="1000"
                           autocomplete="off" enterkeyhint="send" aria-label="Otázka pre asistenta">
                    <button type="submit" class="btn btn-primary" aria-label="Poslať"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
                </form>
                <!-- AI hlas (3.5): prirodzenejší a iPhone ho prečíta aj v tichom režime; inak hlas telefónu -->
                <div class="asistent-hlas d-none" id="asistentHlasWrap" role="group" aria-label="Hlas">
                    <span class="asistent-hlas-popis">Hlas:</span>
                    <input type="radio" class="btn-check" name="asistentHlas" id="asistentHlasAi" value="ai" autocomplete="off">
                    <label class="btn btn-outline-secondary btn-sm" for="asistentHlasAi">AI hlas</label>
                    <input type="radio" class="btn-check" name="asistentHlas" id="asistentHlasTelefon" value="telefon" autocomplete="off">
                    <label class="btn btn-outline-secondary btn-sm" for="asistentHlasTelefon">Hlas telefónu</label>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php if ($aiAsistentEnabled): ?>
<!-- ================= MODAL: AI asistent (verzia 2.6) =================
     Vlastná súkromná adresa pre Claude (MCP, mcp.php). Adresa sa ukáže len raz,
     v databáze je iba jej odtlačok. Ovláda script.js (openAiAsistent). -->
<div class="modal fade" id="aiAsistentModal" tabindex="-1" aria-hidden="true" aria-labelledby="aiAsistentTitle">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="aiAsistentTitle"><i class="bi bi-stars me-2 text-warning" aria-hidden="true"></i>Pripojenie k Claude</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body ai-asistent">
                <p class="ai-asistent-uvod">Pripoj appku k asistentovi <strong>Claude</strong>. Potom mu stačí napísať alebo povedať napríklad:</p>
                <ul class="ai-asistent-priklady">
                    <li>„Nájdi recept na bábovku a ulož ho do Evidencie receptov.“</li>
                    <li>„Kedy sme naposledy robili sviečkovú?“</li>
                    <li>„Daj suroviny na guláš do nákupu.“</li>
                    <li>„Zapíš, že sme dnes varili rizoto.“</li>
                </ul>
                <p class="ai-asistent-pozn">Všetko, čo asistent v appke urobí, sa zapíše pod tvojím menom.</p>

                <h6 class="ai-asistent-krok"><span>1</span>Vytvor si adresu</h6>
                <div id="aiAsistentNova">
                    <label class="form-label small text-secondary" for="aiAsistentNazov">Pomenovanie (napr. Claude, Claude v telefóne)</label>
                    <div class="ai-asistent-nova">
                        <input type="text" id="aiAsistentNazov" class="form-control" value="Claude" maxlength="50" autocomplete="off">
                        <button type="button" class="btn btn-primary fw-semibold" id="aiAsistentVytvor">Vytvoriť adresu</button>
                    </div>
                </div>
                <div id="aiAsistentAdresaWrap" class="d-none">
                    <div class="alert alert-warning small py-2 mb-2">
                        <strong>Skopíruj si ju teraz</strong>, appka ju už znova neukáže. Nikomu ju neposielaj:
                        kto ju má, môže v appke pridávať recepty pod tvojím menom.
                    </div>
                    <div class="ai-asistent-adresa">
                        <input type="text" id="aiAsistentAdresa" class="form-control" readonly aria-label="Adresa pre AI asistenta">
                        <button type="button" class="btn btn-primary fw-semibold" id="aiAsistentKopiruj">
                            <i class="bi bi-clipboard me-1" aria-hidden="true"></i>Kopírovať
                        </button>
                    </div>
                </div>

                <h6 class="ai-asistent-krok"><span>2</span>Vlož ju do Claude</h6>
                <ol class="ai-asistent-postup">
                    <li>Otvor v prehliadači <a href="https://claude.ai/settings/connectors" target="_blank" rel="noopener">claude.ai → Nastavenia → Konektory</a>.</li>
                    <li>Klikni na <strong>Pridať vlastný konektor</strong> (Add custom connector).</li>
                    <li>Názov: <strong>Recepty</strong>, URL: vlož skopírovanú adresu a potvrď.</li>
                    <li>V appke Claude v telefóne sa konektor objaví sám, potom už len povedz, čo chceš.</li>
                </ol>
                <p class="ai-asistent-pozn">Aj v bezplatnej verzii Claude sa dá pridať jeden vlastný konektor.
                    Funguje to aj s inými asistentmi, ktorí podporujú vlastné MCP konektory.</p>

                <h6 class="ai-asistent-krok ai-asistent-krok-bez-cisla">Tvoje pripojenia</h6>
                <div id="aiAsistentZoznam" class="ai-asistent-zoznam" aria-live="polite"></div>
                <div class="alert alert-danger py-2 small d-none mt-2" id="aiAsistentChyba"></div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<!-- ================= MODAL: Uvarené (dátum + voliteľná fotka) ================= -->
<div class="modal fade" id="madeModal" tabindex="-1" aria-hidden="true" aria-labelledby="madeModalTitle">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="madeForm" novalidate>
                <div class="modal-header">
                    <h5 class="modal-title" id="madeModalTitle"><i class="bi bi-check2-circle me-2 text-success"></i>Uvarené</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
                </div>
                <div class="modal-body">
                    <p class="fw-semibold mb-3" id="madeRecipeName"></p>
                    <input type="hidden" name="recipe_id" value="">
                    <div class="mb-3">
                        <label class="form-label small text-secondary" for="madeDate">Kedy sa varilo</label>
                        <input type="date" name="made_date" id="madeDate" class="form-control" required>
                    </div>
                    <?php if ($photosEnabled): ?>
                    <div class="mb-1">
                        <label class="form-label small text-secondary" for="madeImageInput">Fotka jedla <span class="opacity-50">(nepovinné)</span></label>
                        <div class="photo-pick">
                            <div id="madeImagePickWrap" class="photo-pick-preview d-none">
                                <img id="madeImagePick" src="" alt="Náhľad fotky">
                                <button type="button" class="btn btn-sm photo-pick-clear" id="madeImagePickClear"
                                        aria-label="Zrušiť výber fotky" title="Zrušiť výber"><i class="bi bi-x-lg"></i></button>
                            </div>
                            <input type="file" name="recipe_image" id="madeImageInput" class="form-control"
                                   accept="image/jpeg,image/png,image/webp" aria-describedby="madeImageHelp">
                        </div>
                        <div class="form-text" id="madeImageHelp">Pridá sa do galérie receptu s týmto dátumom, staršie fotky ostanú.</div>
                    </div>
                    <?php endif; ?>
                    <div class="alert alert-danger py-2 small d-none mt-3 mb-0" id="madeFormError"></div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Zrušiť</button>
                    <button type="submit" class="btn btn-success btn-sm fw-semibold" id="madeFormSubmit">
                        <i class="bi bi-check2 me-1"></i>Uložiť
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<div class="modal fade" id="historyModal" tabindex="-1" aria-labelledby="historyModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title" id="historyModalTitle"><i class="bi bi-clock-history me-2 text-info"></i>História: <span
                            id="historyRecipeName" class="text-body fw-bold"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body" id="historyModalBody">
                <div class="text-center text-secondary py-3">Načítavam históriu...</div>
            </div>
            <div class="modal-footer border-top-0 pt-0">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Zavrieť</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: Pomenovanie nového passkey ================= -->
<div class="modal fade" id="passkeyLabelModal" tabindex="-1" aria-labelledby="passkeyLabelModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="passkeyLabelModalTitle"><i class="bi bi-fingerprint me-2 text-primary"></i>Nastaviť biometriu</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small text-secondary" for="passkeyLabelInput">Ako chceš tento kľúč
                    pomenovať?</label>
                <input type="text" id="passkeyLabelInput" class="form-control" value="Telefón"
                       placeholder="napr. Telefón — Face ID">
                <div class="alert alert-danger py-2 small mt-2 d-none" id="passkeyLabelError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Zrušiť
                </button>
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="passkeyLabelConfirmBtn">
                    <i class="bi bi-fingerprint me-1"></i>Pokračovať
                </button>
            </div>
        </div>
    </div>
</div>
<!-- ================= MODAL: Pomoc s notifikáciami ================= -->
<!-- Inštalácia appky na plochu (3.8) — obsah podľa zariadenia vykreslí instalacia.js -->
<div class="modal fade" id="instalaciaModal" tabindex="-1" aria-labelledby="instalaciaModalNadpis" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="instalaciaModalNadpis"><i class="bi bi-download me-2 text-primary" aria-hidden="true"></i>Nainštaluj si appku</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body">
                <p class="instalacia-uvod">Na ploche budeš mať ikonu <b>Recepty</b>. Appka sa otvorí cez celú obrazovku a pôjdu v nej upozornenia.</p>
                <div id="instalaciaModalObsah"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="pushHelpModal" tabindex="-1" aria-labelledby="pushHelpModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="pushHelpModalTitle"><i class="bi bi-bell-fill me-2 text-primary"></i><span id="pushHelpTitle"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zavrieť"></button>
            </div>
            <div class="modal-body" id="pushHelpBody"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal">Rozumiem</button>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<style>
    /* Vynútené štýly priamo v HTML, aby sme obišli cache prehliadača */
    html[data-bs-theme="dark"] .form-select,
    html[data-bs-theme="dark"] .form-select option {
        background-color: #2b3035 !important;
        color: #ffffff !important;
    }

    .recipe-name-link {
        cursor: pointer;
    }

    .recipe-name-link:hover {
        text-decoration: underline;
    }

    .rating-stars .rating-star {
        cursor: pointer;
        font-size: 1.05rem;
        color: #78716C;
        margin-right: 1px;
        transition: color .1s ease;
    }

    .rating-stars .rating-star.bi-star-fill {
        color: #B45309;
    }

    #viewRecipeShareBtn:hover {
        background-color: #0b5ed7 !important;
        border-color: #0a58ca !important;
    }
</style>
<style>
    .recipe-row {
        cursor: pointer;
    }

    .recipe-row:hover {
        background-color: rgba(var(--bs-primary-rgb), 0.05);
    }
</style>
<script src="webauthn-client.js?v=21"></script>
<script>
function setupPasskeyFromApp() {
    // POZOR: WebAuthn (najmä na iPhone/Safari) vyžaduje, aby dokument mal
    // fokus PRESNE v momente volania navigator.credentials.create() a aby
    // išlo o priamu reakciu na klik. Natívny prompt()/alert() tesne pred tým
    // vie fokus "rozhodiť" a Safari potom hlási "The document is not focused" —
    // preto sa meno kľúča pýtame cez bežný Bootstrap modal, nie prompt().
    const input = document.getElementById('passkeyLabelInput');
    const errBox = document.getElementById('passkeyLabelError');
    errBox.classList.add('d-none');
    input.value = 'Telefón';
    const modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('passkeyLabelModal'));
    modal.show();
}

document.getElementById('passkeyLabelConfirmBtn').addEventListener('click', async () => {
    const errBox = document.getElementById('passkeyLabelError');
    const label = document.getElementById('passkeyLabelInput').value.trim() || 'Telefón';
    errBox.classList.add('d-none');
    try {
        // Volanie WebAuthn priamo v tomto click handleri = čerstvé
        // používateľské gesto, dokument je fokusovaný.
        await registerPasskey(label);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('passkeyLabelModal')).hide();
        showToast('Biometria bola úspešne pridaná. Nabudúce sa môžeš prihlásiť odtlačkom / Face ID priamo z prihlasovacej stránky.');
    } catch (e) {
        errBox.textContent = 'Nepodarilo sa nastaviť biometriu: ' + (e.message || e);
        errBox.classList.remove('d-none');
    }
});
</script>
<script>
    window.APP_VAPID_PUBLIC_KEY = <?= json_encode(VAPID_PUBLIC_KEY) ?>;
    window.APP_OPEN_RECIPE = <?= (int) $openRecipeId ?>;
    window.APP_OPEN_OBJEDNAVKA = <?= (int) $openObjednavkaId ?>; // ?objednavka=ID z upozornenia (2.5)
    window.APP_OPEN_TIP = <?= (int) $openTipId ?>; // ?tip=ID z upozornenia „suroviny sú v akcii" (3.6)
    window.APP_SUROVINY = <?= json_encode($allSuroviny, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    window.APP_JEDNOTKY = <?= json_encode(SUROVINA_JEDNOTKY, JSON_UNESCAPED_UNICODE) ?>;
    window.APP_IS_ADMIN = <?= is_admin() ? 'true' : 'false' ?>;
    // Sprievodca appkou (3.7): ukáže sa sám, kým ho používateľ neprejde alebo nepreskočí (users.prehliadka_at)
    window.APP_PREHLIADKA = <?= json_encode(['ukazat' => prehliadka_ukazat($pdo, $currentUserId), 'pouzivatel' => (int) $currentUserId,
        'kapitoly' => prehliadka_kapitoly($pdo, $currentUserId), // 3.15: prejdené časti
        'obsah' => PREHLIADKA_OBSAH, ...prehliadka_novinky($pdo, $currentUserId), // 3.17: novinky a rady
        'meno' => $menoOslovenie, 'asistentka' => ASISTENT_MENO, 'ai' => $asistentVidno, 'pozeratel' => $pozeratel], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    window.APP_POZERATEL = <?= $pozeratel ? 'true' : 'false' ?>; // 3.8: len pozerá — tlačidlá na úpravy sa neukážu
    window.APP_AI = <?= $aiEnabled ? 'true' : 'false' ?>; // recept z fotky (includes/ai.php)
    window.APP_WEBY_DOMENY = <?= json_encode(weby_domeny(), JSON_HEX_TAG | JSON_HEX_AMP) ?>; // 3.10: kuchárske weby zo Správy (odkazy vo Varečke)
    // Objednané jedlo (includes/objednavky.php): zoznam je priamo v stránke, takže ho vidno aj bez internetu.
    window.APP_OBJEDNAVKY = <?= json_encode($objednavky, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    <?php if ($prekladUdajov || $prekladChyba): // 3.8: české preklady receptov, surovín a ďalších údajov na tejto stránke (preklad.js) ?>
    window.prekladData && window.prekladData(<?= json_encode((object) $prekladUdajov, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        <?= json_encode($prekladChyba, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    <?php endif; ?>
    window.APP_OBJEDNAVKY_SLUZBY = <?= json_encode(OBJEDNAVKY_SLUZBY, JSON_UNESCAPED_UNICODE) ?>;
    window.APP_OBJEDNAVKY_ZNAKY = <?= json_encode(OBJEDNAVKY_ZNAKY, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="suroviny.js?v=32"></script>
<script src="script.js?v=90"></script>
</body>
</html>
<?php
// Pripomienka „dlho ste nevarili" — až po odoslaní stránky, aby návštevník nečakal
// na push službu. Väčšinu dní je to len jeden rýchly dotaz do databázy.
session_write_close();
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
}
send_due_recipe_reminder($pdo);
