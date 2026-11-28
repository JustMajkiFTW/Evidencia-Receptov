<?php
/**
 * hlas.php — AI hlas pre asistenta (verzia 3.5).
 *
 * Hlas prehliadača (speechSynthesis) iPhone v tichom režime stlmí a znie roboticky.
 * Server preto vyrobí z odpovede zvuk AI hlasom a appka ho prehrá ako bežný zvuk
 * (prvok <audio>), ktorý iPhone prehrá aj v tichom režime.
 *
 * - Gemini TTS (GEMINI_API_KEY, ten istý kľúč ako asistent) vracia surové PCM → zabalí sa do WAV.
 * - Google Cloud Text-to-Speech (HLAS_GOOGLE_API_KEY, nepovinné) vracia rovno MP3.
 * - Poradie HLAS_PORADIE=gemini,google, HLAS_AI=0 AI hlas vypne (ostane hlas telefónu).
 * - Hotový zvuk sa uloží do includes/cache/hlas/ (rovnaký text sa druhýkrát nevyrába),
 *   staršie ako HLAS_CACHE_DNI sa zmažú. Keď služba vráti 429 (minutý limit), do konca
 *   dňa sa preskakuje a appka číta hlasom telefónu.
 */

const HLAS_MAX_ZNAKOV = 2000;   // dlhší text (celý recept) prečíta hlas telefónu
const HLAS_CACHE_DNI = 7;
const HLAS_PREDVOLENE_MODELY_GEMINI = ['gemini-3.1-flash-tts-preview', 'gemini-2.5-flash-preview-tts'];
const HLAS_PREDVOLENY_HLAS_GEMINI = 'Kore';
const HLAS_PREDVOLENY_HLAS_GOOGLE = 'sk-SK-Wavenet-A';
const HLAS_TIMEOUT = 30;

/** Služby AI hlasu v poradí — len tie s kľúčom. */
function hlas_poradie(): array
{
    if (ai_env('HLAS_AI') === '0' || !function_exists('curl_init')) {
        return [];
    }
    $kluce = ['gemini' => ai_env('GEMINI_API_KEY'), 'google' => ai_env('HLAS_GOOGLE_API_KEY')];
    $nastavene = strtolower(ai_env('HLAS_PORADIE'));
    $zoznam = $nastavene !== '' ? (preg_split('/[\s,;]+/', $nastavene, -1, PREG_SPLIT_NO_EMPTY) ?: []) : ['gemini', 'google'];
    return array_values(array_unique(array_filter($zoznam, static fn($s) => ($kluce[$s] ?? '') !== '')));
}

function hlas_dostupny(): bool
{
    return hlas_poradie() !== [];
}

function hlas_cache_priecinok(): string
{
    return __DIR__ . '/cache/hlas';
}

/** Surové PCM (16 bit, mono) → WAV, aby ho prehrávač vedel prehrať. */
function hlas_pcm_na_wav(string $pcm, int $frekvencia = 24000, int $kanaly = 1): string
{
    $bity = 16;
    $bajtovZaSekundu = $frekvencia * $kanaly * $bity / 8;
    return 'RIFF' . pack('V', 36 + strlen($pcm)) . 'WAVE'
        . 'fmt ' . pack('VvvVVvv', 16, 1, $kanaly, $frekvencia, $bajtovZaSekundu, $kanaly * $bity / 8, $bity)
        . 'data' . pack('V', strlen($pcm)) . $pcm;
}

/** Služba má dnes minutý limit? (zapamätané v cache, aby sa do nej zbytočne nebúchalo) */
function hlas_limit_minuty(string $sluzba, bool $zapisat = false): bool
{
    $subor = hlas_cache_priecinok() . '/limit-' . $sluzba . '-' . app_today();
    if ($zapisat) {
        @file_put_contents($subor, '1');
        return true;
    }
    return is_file($subor);
}

/** Gemini TTS → ['ok' => true, 'mime' => 'audio/wav', 'data' => bajty] alebo chyba. */
function hlas_gemini(string $text): array
{
    $modely = ai_env('HLAS_MODEL_GEMINI');
    $modely = $modely !== '' ? (preg_split('/[\s,;]+/', $modely, -1, PREG_SPLIT_NO_EMPTY) ?: []) : HLAS_PREDVOLENE_MODELY_GEMINI;
    $chyby = [];
    foreach ($modely as $model) {
        [$kod, $telo, $chybaCurl] = ai_http_post(
            ai_adresa('gemini') . '/models/' . rawurlencode($model) . ':generateContent',
            ['x-goog-api-key: ' . ai_env('GEMINI_API_KEY')],
            [
                'contents' => [['role' => 'user', 'parts' => [['text' => 'Prečítaj po slovensky, prirodzene a pokojne: ' . $text]]]],
                'generationConfig' => [
                    'responseModalities' => ['AUDIO'],
                    'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => [
                        'voiceName' => ai_env('HLAS_GEMINI') ?: HLAS_PREDVOLENY_HLAS_GEMINI,
                    ]]],
                ],
            ],
            HLAS_TIMEOUT
        );
        if ($kod === 200) {
            $data = json_decode($telo, true);
            foreach ($data['candidates'][0]['content']['parts'] ?? [] as $cast) {
                $zvuk = $cast['inlineData'] ?? $cast['inline_data'] ?? null;
                if (!is_array($zvuk) || empty($zvuk['data'])) {
                    continue;
                }
                $mime = (string) ($zvuk['mimeType'] ?? $zvuk['mime_type'] ?? '');
                $bajty = base64_decode((string) $zvuk['data'], true);
                if ($bajty === false || $bajty === '') {
                    continue;
                }
                if (str_contains($mime, 'wav') || str_starts_with($bajty, 'RIFF')) {
                    return ['ok' => true, 'mime' => 'audio/wav', 'data' => $bajty, 'sluzba' => 'gemini'];
                }
                $frekvencia = preg_match('/rate=(\d+)/', $mime, $m) ? (int) $m[1] : 24000;
                return ['ok' => true, 'mime' => 'audio/wav', 'data' => hlas_pcm_na_wav($bajty, $frekvencia), 'sluzba' => 'gemini'];
            }
            $chyby[] = $model . ': odpoveď bez zvuku';
            continue;
        }
        $chyby[] = $model . ': ' . ai_popis_chyby($kod, $telo, $chybaCurl);
        if ($kod === 401 || $kod === 403) {
            break; // zlý kľúč — iný model nepomôže
        }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby), 'limit' => $chyby && ai_limit_minuty($chyby)];
}

/** Google Cloud Text-to-Speech → MP3. */
function hlas_google(string $text): array
{
    [$kod, $telo, $chybaCurl] = ai_http_post(
        'https://texttospeech.googleapis.com/v1/text:synthesize',
        ['x-goog-api-key: ' . ai_env('HLAS_GOOGLE_API_KEY')],
        [
            'input' => ['text' => $text],
            'voice' => ['languageCode' => 'sk-SK', 'name' => ai_env('HLAS_GOOGLE') ?: HLAS_PREDVOLENY_HLAS_GOOGLE],
            'audioConfig' => ['audioEncoding' => 'MP3', 'speakingRate' => 0.95],
        ],
        HLAS_TIMEOUT
    );
    $data = $kod === 200 ? json_decode($telo, true) : null;
    $bajty = is_array($data) ? base64_decode((string) ($data['audioContent'] ?? ''), true) : false;
    if ($bajty !== false && $bajty !== '') {
        return ['ok' => true, 'mime' => 'audio/mpeg', 'data' => $bajty, 'sluzba' => 'google'];
    }
    $chyba = $kod === 200 ? 'odpoveď bez zvuku' : ai_popis_chyby($kod, $telo, $chybaCurl);
    return ['ok' => false, 'chyba' => $chyba, 'limit' => $kod === 429];
}

/**
 * Zvuk pre text odpovede. Návrat: ['ok' => true, 'mime' => …, 'data' => bajty]
 * alebo ['ok' => false, 'chyba' => …] — appka vtedy prečíta odpoveď hlasom telefónu.
 */
function hlas_vyrob(string $text): array
{
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    if ($text === '') {
        return ['ok' => false, 'chyba' => 'Prázdny text.'];
    }
    if (mb_strlen($text, 'UTF-8') > HLAS_MAX_ZNAKOV) {
        return ['ok' => false, 'chyba' => 'Text je na AI hlas príliš dlhý.'];
    }
    $poradie = hlas_poradie();
    if (!$poradie) {
        return ['ok' => false, 'chyba' => 'AI hlas nie je zapnutý.'];
    }
    $priecinok = hlas_cache_priecinok();
    if (!is_dir($priecinok)) {
        @mkdir($priecinok, 0775, true);
    }
    // Rovnaký text tým istým hlasom sa druhýkrát nevyrába.
    $kluc = sha1($text . '|' . implode(',', $poradie) . '|' . ai_env('HLAS_GEMINI') . '|' . ai_env('HLAS_GOOGLE'));
    foreach (['wav' => 'audio/wav', 'mp3' => 'audio/mpeg'] as $pripona => $mime) {
        $subor = $priecinok . '/' . $kluc . '.' . $pripona;
        if (is_file($subor)) {
            @touch($subor);
            return ['ok' => true, 'mime' => $mime, 'data' => (string) file_get_contents($subor), 'cache' => true];
        }
    }

    $chyby = [];
    foreach ($poradie as $sluzba) {
        if (hlas_limit_minuty($sluzba)) {
            $chyby[] = $sluzba . ': dnes minutý limit';
            continue;
        }
        $vysledok = $sluzba === 'google' ? hlas_google($text) : hlas_gemini($text);
        if ($vysledok['ok']) {
            @file_put_contents($priecinok . '/' . $kluc . '.' . ($vysledok['mime'] === 'audio/mpeg' ? 'mp3' : 'wav'), $vysledok['data']);
            hlas_uprac_cache();
            return $vysledok;
        }
        if (!empty($vysledok['limit'])) {
            hlas_limit_minuty($sluzba, true);
        }
        $chyby[] = $sluzba . ': ' . $vysledok['chyba'];
    }
    // Nie je to chyba appky — odpoveď prečíta hlas telefónu. (Slovo „zlyhal" by test bral ako chybu.)
    debug_log('AI HLAS nevyšiel, číta hlas telefónu: ' . implode('; ', $chyby));
    return ['ok' => false, 'chyba' => implode('; ', $chyby)];
}

/** Zmaže zvuky a značky limitu staršie ako HLAS_CACHE_DNI (najviac raz za hodinu). */
function hlas_uprac_cache(): void
{
    $priecinok = hlas_cache_priecinok();
    $znacka = $priecinok . '/.upratane';
    if (is_file($znacka) && filemtime($znacka) > time() - 3600) {
        return;
    }
    @touch($znacka);
    foreach (glob($priecinok . '/*') ?: [] as $subor) {
        if (is_file($subor) && filemtime($subor) < time() - HLAS_CACHE_DNI * 86400) {
            @unlink($subor);
        }
    }
}
