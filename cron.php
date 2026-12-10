<?php
/**
 * cron.php — pravidelná úloha appky: pripomienka „dlho ste nevarili", výživové hodnoty,
 * kuchárky v PDF a tip na dnešný obed z kuchárskych webov (3.24, letáky sú zrušené).
 *
 * Nastav v administrácii hostingu cron, ktorý raz denne (napr. o 17:00) zavolá:
 *   https://example.com/cron.php?key=TVOJ_KLUC
 * kde TVOJ_KLUC je hodnota CRON_KEY z includes/.env (ľubovoľný dlhý náhodný
 * reťazec, aspoň 16 znakov). Bez nastaveného CRON_KEY je tento súbor vypnutý.
 *
 * Aj bez cronu sa pripomienka pošle pri prvom otvorení appky v daný deň;
 * cron zaručí, že príde aj vtedy, keď appku nikto neotvoril.
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/plain; charset=utf-8');

$expected = getenv('CRON_KEY');
$given = (string) ($_GET['key'] ?? '');
if ($expected === false || strlen($expected) < 16 || !hash_equals($expected, $given)) {
    http_response_code(403);
    exit("Zakázané.\n");
}

// Čas si určuje cron, preto tu neplatí obmedzenie na 9:00–20:00. 4.0: pre každú rodinu zvlášť.
foreach (rodiny_idcka($pdo) as $rodinaId) {
    rodina_nastav($rodinaId);
    $sent = send_due_recipe_reminder($pdo, false);
    echo ($rodinaId !== null ? 'Rodina ' . $rodinaId . ': ' : '') . ($sent !== null ? "Pripomienka odoslaná: {$sent}\n" : "Dnes nie je čo pripomenúť.\n");
}
// Ďalšie úlohy (výživa surovín, kuchárky, preklady) idú nad dátami všetkých rodín naraz.
rodina_nastav(null);
rodina_vsetky();

// Výživové hodnoty (3.0): surovinám bez hodnôt ich odhadne AI (najviac 3 otázky, najprv suroviny z receptov).
require_once __DIR__ . '/includes/vyziva.php';
if (vyziva_available($pdo) && ai_dostupne()) {
    $vyziva = vyziva_dopln_ai($pdo, null, 3);
    echo 'Výživové hodnoty doplnené: ' . $vyziva['doplnene'] . ($vyziva['chyba'] ? ' (' . $vyziva['chyba'] . ')' : '') . "\n";
}

// Kuchárky v PDF (2.8): nové a zmenené PDF z priečinka kucharky/ sa spracujú samy (najviac 3 naraz).
require_once __DIR__ . '/includes/kucharky.php';
if (kucharky_available($pdo)) {
    foreach (kucharky_spracuj_nove($pdo, 3) as $subor => $vysledok) {
        echo 'Kuchárka ' . $subor . ': ' . ($vysledok['success'] ? 'strán: ' . $vysledok['strany'] : $vysledok['error']) . "\n";
    }
}

// Tip na dnešný obed (3.24, letáky sú zrušené): zásoba hlavných jedál z kuchárskych webov, raz za týždeň.
require_once __DIR__ . '/includes/ai.php';
require_once __DIR__ . '/includes/weby.php';
if (weby_tip_treba_pripravit()) {
    echo 'Tip na obed z webov: ' . count(weby_tip_priprav()) . " receptov\n";
}

// Čeština (3.8): čo ešte nemá preklad (recepty, suroviny, nákup, objednávky),
// preloží AI vopred — appka je potom po česky hneď. Len keď má niekto češtinu.
if (ai_dostupne() && preklady_available($pdo)) {
    echo 'Preklady doplnené: ' . preklad_cron($pdo, 5) . "\n";
}

// 3.23: uchovávanie údajov (GDPR) — neúspešné pokusy o prihlásenie (meno + IP) najviac 30 dní,
// log chýb najviac ~1 MB (starší diel ostane v debug-log.txt.1, ďalší sa prepíše).
try {
    $zmazane = $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 30 DAY)');
    if ($zmazane) {
        echo 'Staré pokusy o prihlásenie zmazané: ' . $zmazane . "\n";
    }
} catch (Throwable $e) {
    echo 'Pokusy o prihlásenie sa nepodarilo upratať.' . "\n";
}
if (is_file(DEBUG_LOG_FILE) && (int) @filesize(DEBUG_LOG_FILE) > 1024 * 1024) {
    echo (@rename(DEBUG_LOG_FILE, DEBUG_LOG_FILE . '.1') ? 'Log chýb otočený (debug-log.txt.1).' : 'Log chýb sa nepodarilo otočiť.') . "\n";
}
