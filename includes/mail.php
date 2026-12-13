<?php
/**
 * mail.php — posielanie e-mailov (4.1): uvítanie po registrácii a obnova hesla.
 * Vlastný malý SMTP klient (bez knižnice, ako webpush.php) a jedna šablóna vo vzhľade appky.
 *
 * Nastavenie v includes/.env: SMTP_HOST, SMTP_PORT, SMTP_SIFROVANIE (ssl | tls | ziadne),
 * SMTP_USER, SMTP_PASS, MAIL_OD. MAIL_PRIECINOK (testy, skúšanie) namiesto odoslania
 * uloží správu do priečinka. Bez nastavenia sa maily neposielajú a appka beží ako doteraz.
 */

function mail_env(string $kluc): string
{
    return trim((string) getenv($kluc));
}

/** Dá sa v tejto inštalácii poslať e-mail? */
function mail_zapnuty(): bool
{
    return mail_env('MAIL_PRIECINOK') !== ''
        || (mail_env('SMTP_HOST') !== '' && mail_od() !== '');
}

/** Adresa odosielateľa — musí to byť schránka, cez ktorú sa posiela (inak mail padne do spamu). */
function mail_od(): string
{
    $od = mail_env('MAIL_OD') ?: mail_env('SMTP_USER');
    return filter_var($od, FILTER_VALIDATE_EMAIL) ? $od : '';
}

/** Adresa appky s lomkou na konci, pre odkazy v mailoch. Nikdy nie z hlavičky Host (dala by sa podvrhnúť). */
function mail_adresa_appky(): string
{
    $url = mail_env('APP_URL');
    return $url !== '' ? rtrim($url, '/') . '/' : 'https://' . APP_HOST . app_base_path();
}

/** Pošle e-mail (text + HTML). Chybu zapíše do logu a vráti false, nikdy nevyhodí výnimku. */
function mail_posli(string $komu, string $predmet, string $html, string $text): bool
{
    if (!mail_zapnuty() || !filter_var($komu, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    try {
        $od = mail_od() ?: 'recepty@localhost';
        $sprava = mail_sprava($od, $komu, $predmet, $html, $text);
        $priecinok = mail_env('MAIL_PRIECINOK');
        if ($priecinok !== '') {
            $subor = $priecinok . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
            if (file_put_contents($subor . '.html', $html) === false
                || file_put_contents($subor . '.txt', "Komu: $komu\nPredmet: $predmet\n\n$text") === false) {
                throw new RuntimeException('do priečinka MAIL_PRIECINOK sa nedá zapisovať');
            }
            return true;
        }
        smtp_posli($od, $komu, $sprava);
        return true;
    } catch (Throwable $e) {
        debug_log('Odoslanie e-mailu zlyhalo: ' . $e->getMessage());
        return false;
    }
}

function mail_hlavicka_text(string $text): string
{
    $text = trim(preg_replace('/[\r\n]+/', ' ', $text) ?? '');
    return preg_match('/[^\x20-\x7E]/', $text) ? mb_encode_mimeheader($text, 'UTF-8', 'B', "\r\n") : $text;
}

/** Celá správa: hlavičky a dve časti (text, HTML) v base64 — netreba riešiť dĺžku riadkov ani bodky. */
function mail_sprava(string $od, string $komu, string $predmet, string $html, string $text): string
{
    mb_internal_encoding('UTF-8');
    $hranica = 'recepty-' . bin2hex(random_bytes(12));
    $domena = substr((string) strrchr($od, '@'), 1) ?: 'localhost';
    $cast = static fn(string $typ, string $obsah): string => "--$hranica\r\n"
        . "Content-Type: $typ; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($obsah), 76, "\r\n");

    return 'Date: ' . date('r') . "\r\n"
        . 'From: ' . mail_hlavicka_text('Evidencia receptov') . " <$od>\r\n"
        . "To: <$komu>\r\n"
        . 'Subject: ' . mail_hlavicka_text($predmet) . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(16)) . "@$domena>\r\n"
        . "Auto-Submitted: auto-generated\r\n"
        . "MIME-Version: 1.0\r\n"
        . "Content-Type: multipart/alternative; boundary=\"$hranica\"\r\n\r\n"
        . $cast('text/plain', $text)
        . $cast('text/html', $html)
        . "--$hranica--\r\n";
}

/** Odoslanie cez SMTP (port 465 = ssl, 587 = tls/STARTTLS). Pri chybe vyhodí výnimku. */
function smtp_posli(string $od, string $komu, string $sprava): void
{
    $host = mail_env('SMTP_HOST');
    $sifrovanie = strtolower(mail_env('SMTP_SIFROVANIE') ?: 'ssl');
    $port = (int) (mail_env('SMTP_PORT') ?: ($sifrovanie === 'ssl' ? 465 : 587));
    $s = @stream_socket_client(($sifrovanie === 'ssl' ? 'ssl://' : 'tcp://') . "$host:$port", $cislo, $chyba, 10);
    if (!$s) {
        throw new RuntimeException("SMTP $host:$port neodpovedá ($cislo $chyba)");
    }
    stream_set_timeout($s, 15);

    // Príkaz (null = len čítanie uvítania) a očakávaný začiatok odpovede. Príkaz sa do chyby
    // nepíše — riadky AUTH obsahujú meno a heslo.
    $prikaz = static function (?string $co, string $ocakavam, string $nazov) use ($s): string {
        if ($co !== null && fwrite($s, $co . "\r\n") === false) {
            throw new RuntimeException("SMTP $nazov: spojenie sa prerušilo");
        }
        $odpoved = '';
        do {
            $riadok = fgets($s, 1024);
            if ($riadok === false) {
                throw new RuntimeException("SMTP $nazov: server neodpovedal");
            }
            $odpoved .= $riadok;
        } while (isset($riadok[3]) && $riadok[3] === '-');
        if (!str_starts_with($odpoved, $ocakavam)) {
            throw new RuntimeException("SMTP $nazov: " . trim($odpoved));
        }
        return $odpoved;
    };

    try {
        $ja = 'EHLO ' . (preg_replace('/[^A-Za-z0-9.-]/', '', (string) APP_HOST) ?: 'localhost');
        $prikaz(null, '220', 'pripojenie');
        $prikaz($ja, '250', 'EHLO');
        if ($sifrovanie === 'tls') {
            $prikaz('STARTTLS', '220', 'STARTTLS');
            if (!stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('SMTP STARTTLS: šifrovanie zlyhalo');
            }
            $prikaz($ja, '250', 'EHLO');
        }
        if (mail_env('SMTP_USER') !== '') {
            $prikaz('AUTH LOGIN', '334', 'AUTH');
            $prikaz(base64_encode(mail_env('SMTP_USER')), '334', 'AUTH meno');
            $prikaz(base64_encode((string) getenv('SMTP_PASS')), '235', 'AUTH heslo');
        }
        $prikaz("MAIL FROM:<$od>", '250', 'MAIL FROM');
        $prikaz("RCPT TO:<$komu>", '25', 'RCPT TO');
        $prikaz('DATA', '354', 'DATA');
        $prikaz($sprava . '.', '250', 'obsah správy');
        @fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}

/* ======================================================================
   Šablóna vo vzhľade appky „Kuchynská tabuľa" (ovsené pozadie, paprika).
   Tabuľky a štýly priamo na prvkoch — poštové programy iné neberú.
   ====================================================================== */

/**
 * Poskladá HTML a textovú verziu. Texty sú už preložené a neošetrené (ošetrí ich šablóna).
 * $obsah = ['nadpis', 'odseky' => [], 'poznamka', 'jazyk'] a buď 'tlacidlo' + 'url', alebo 'kod'
 * @return array{0: string, 1: string} [html, text]
 */
function mail_sablona(array $obsah): array
{
    $e = static fn(string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    $jazyk = $obsah['jazyk'] ?? 'sk';
    $pismo = "'Atkinson Hyperlegible',Verdana,Segoe UI,Arial,sans-serif";
    $nadpisove = "Newsreader,Georgia,'Times New Roman',serif";
    $appka = preloz('Evidencia receptov', $jazyk);
    $nefunguje = preloz('Keď tlačidlo nefunguje, skopíruj tento odkaz do prehliadača:', $jazyk);

    $odseky = '';
    foreach ($obsah['odseky'] as $odsek) {
        $odseky .= '<p style="margin:0 0 18px;font-size:18px;line-height:1.55;color:#1C1917">' . $e($odsek) . '</p>';
    }

    if (isset($obsah['kod'])) {
        $akcia = '<p style="margin:6px 0 20px;padding:18px;text-align:center;background:#EDE6DA;border-radius:16px;font-family:Consolas,Menlo,monospace;font-size:36px;font-weight:bold;letter-spacing:8px;color:#1C1917">' . $e($obsah['kod']) . '</p>';
        $zaloha = '';
        $akciaText = $obsah['kod'];
    } else {
        $akcia = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:6px 0 20px"><tr>'
        . '<td align="center" bgcolor="#B93815" style="background:#B93815;border-radius:16px">'
        . '<a href="' . $e($obsah['url']) . '" style="display:block;padding:18px 24px;font-size:20px;font-weight:bold;color:#FFFFFF;text-decoration:none">' . $e($obsah['tlacidlo']) . '</a>'
        . '</td></tr></table>';
        $zaloha = '<p style="margin:0;font-size:14px;line-height:1.5;color:#57534E">' . $e($nefunguje) . '<br>'
        . '<a href="' . $e($obsah['url']) . '" style="color:#B93815;word-break:break-all">' . $e($obsah['url']) . '</a></p>';
        $akciaText = $obsah['tlacidlo'] . ":\n" . $obsah['url'];
    }

    $html = '<!DOCTYPE html><html lang="' . $e($jazyk) . '"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">'
        . '<meta name="color-scheme" content="light"><title>' . $e($obsah['nadpis']) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#F7F3EC">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" bgcolor="#F7F3EC" style="background:#F7F3EC">'
        . '<tr><td align="center" style="padding:24px 12px;font-family:' . $pismo . '">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px">'
        . '<tr><td align="center" style="padding:0 0 16px">'
        . '<img src="' . $e(mail_adresa_appky() . 'app-icons/icon-192.png') . '" width="64" height="64" alt="" style="display:block;border:0;border-radius:16px">'
        . '<div style="margin-top:8px;font-family:' . $nadpisove . ';font-size:20px;color:#57534E">' . $e($appka) . '</div></td></tr>'
        . '<tr><td bgcolor="#FFFFFF" style="background:#FFFFFF;border:2px solid #D6CEC2;border-radius:24px;padding:28px 24px">'
        . '<h1 style="margin:0 0 18px;font-family:' . $nadpisove . ';font-size:28px;line-height:1.25;color:#1C1917">' . $e($obsah['nadpis']) . '</h1>'
        . $odseky
        . $akcia
        . '<p style="margin:0 0 16px;font-size:16px;line-height:1.5;color:#57534E">' . $e($obsah['poznamka']) . '</p>'
        . $zaloha
        . '</td></tr></table></td></tr></table></body></html>';

    $text = $obsah['nadpis'] . "\n\n" . implode("\n\n", $obsah['odseky']) . "\n\n"
        . $akciaText . "\n\n" . $obsah['poznamka'] . "\n\n" . $appka . "\n";

    return [$html, $text];
}

/** Uvítací mail po registrácii. */
function mail_uvitanie(string $komu, string $meno, string $jazyk): bool
{
    [$html, $text] = mail_sablona([
        'jazyk'    => $jazyk,
        'nadpis'   => preloz("Vitaj, $meno!", $jazyk),
        'odseky'   => [
            preloz('Tvoj účet v Evidencii receptov je hotový.', $jazyk),
            preloz('Ukladaj si rodinné recepty, píš nákupný zoznam a zisti, čo dnes navariť.', $jazyk),
        ],
        'tlacidlo' => preloz('Otvoriť recepty', $jazyk),
        'url'      => mail_adresa_appky() . 'login.php',
        'poznamka' => preloz('Ak účet nie je tvoj, tento e-mail pokojne zmaž.', $jazyk),
    ]);
    return mail_posli($komu, preloz('Vitaj v Evidencii receptov', $jazyk), $html, $text);
}

/** Kód na dvojité overenie (prihlásenie aj zapnutie). */
function mail_kod(string $komu, string $meno, string $kod, string $jazyk): bool
{
    [$html, $text] = mail_sablona([
        'jazyk'    => $jazyk,
        'nadpis'   => preloz('Kód na prihlásenie', $jazyk),
        'odseky'   => [
            preloz("Ahoj, $meno.", $jazyk),
            preloz('Napíš tento kód v appke. Platí 10 minút.', $jazyk),
        ],
        'kod'      => $kod,
        'poznamka' => preloz('Ak sa teraz neprihlasuješ, zmeň si heslo.', $jazyk),
    ]);
    return mail_posli($komu, preloz('Kód na prihlásenie do Evidencie receptov', $jazyk), $html, $text);
}

/** Správcovi rodiny: iná rodina žiada o vaše recepty (4.2). */
function mail_ziadost_o_recepty(string $komu, string $meno, string $ziadatel, string $odkaz, string $jazyk): bool
{
    [$html, $text] = mail_sablona([
        'jazyk'    => $jazyk,
        'nadpis'   => preloz('Žiadosť o recepty', $jazyk),
        'odseky'   => [
            preloz("Ahoj, $meno.", $jazyk),
            preloz("Rodina „{$ziadatel}“ chce vidieť vaše recepty.", $jazyk),
        ],
        'tlacidlo' => preloz('Pozrieť žiadosť', $jazyk),
        'url'      => $odkaz,
        'poznamka' => preloz('Bez vášho povolenia neuvidia nič.', $jazyk),
    ]);
    return mail_posli($komu, preloz('Niekto chce vidieť vaše recepty', $jazyk), $html, $text);
}

/** Mail s odkazom na nové heslo. */
function mail_obnova_hesla(string $komu, string $meno, string $odkaz, string $jazyk): bool
{
    [$html, $text] = mail_sablona([
        'jazyk'    => $jazyk,
        'nadpis'   => preloz('Nové heslo', $jazyk),
        'odseky'   => [
            preloz("Ahoj, $meno.", $jazyk),
            preloz('Ťukni na tlačidlo a nastav si nové heslo. Odkaz platí jednu hodinu.', $jazyk),
        ],
        'tlacidlo' => preloz('Nastaviť nové heslo', $jazyk),
        'url'      => $odkaz,
        'poznamka' => preloz('Ak nové heslo nechceš, nič nerob. Staré heslo platí ďalej.', $jazyk),
    ]);
    return mail_posli($komu, preloz('Nové heslo do Evidencie receptov', $jazyk), $html, $text);
}
