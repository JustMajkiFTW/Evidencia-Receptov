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
const HLAS_TRVALE_DNI = 90;         // 3.25: pevná veta, ktorú 90 dní nikto nepočul (zmenený text sprievodcu), sa zmaže
const HLAS_DENNY_LIMIT_PREDVOLENY = 50; // nových zvukov na používateľa za deň (3.25, od 4.0 50; HLAS_DENNY_LIMIT v .env, 0 = bez limitu)
const HLAS_PREDVOLENE_MODELY_GEMINI = ['gemini-3.1-flash-tts-preview', 'gemini-2.5-flash-preview-tts'];
const HLAS_PREDVOLENY_HLAS_GEMINI = 'Kore';
// 3.7: Chirp 3 HD (od 12/2025 aj po slovensky) — ten istý ženský hlas Kore ako Gemini TTS, ale odpovie za zlomok sekundy
const HLAS_PREDVOLENY_HLAS_GOOGLE = 'sk-SK-Chirp3-HD-Kore';
const HLAS_TIMEOUT = 30;
const HLAS_PRIPRAV_MAX = 32; // 3.7: pozdrav + vety sprievodcu (telefón aj PC)
// Ženské hlasy Google Chirp 3 HD na výber v Správe (3.7) — krátky názov => popis
const HLAS_GOOGLE_ZENSKE = [
    'Kore' => 'pevný a istý (doterajší)', 'Sulafat' => 'teplý', 'Achernar' => 'jemný', 'Vindemiatrix' => 'láskavý',
    'Aoede' => 'svieži a ľahký', 'Leda' => 'mladistvý', 'Despina' => 'hladký a pokojný', 'Gacrux' => 'zrelý',
];
const HLAS_UKAZKA = 'Ahoj, tu Varečka. Čo dnes uvaríme? Pozriem do receptov aj na kuchárske weby.';    // koľko pevných viet (pozdrav, sprievodca) sa dá naraz pripraviť vopred (3.7)

/** Služby AI hlasu v poradí — len tie s kľúčom. */
function hlas_poradie(): array
{
    if (ai_env('HLAS_AI') === '0' || !function_exists('curl_init')) {
        return [];
    }
    // 4.3: rodina, ktorej správca appky AI nepovolil, nemá žiadnu službu
    if (function_exists('rodina_ai_povolena') && !rodina_ai_povolena()) {
        return [];
    }
    $kluce = ['gemini' => ai_env('GEMINI_API_KEY'), 'google' => ai_env('HLAS_GOOGLE_API_KEY')];
    $nastavene = strtolower(ai_env('HLAS_PORADIE'));
    // 3.7: Google prvý (rýchly, veľký bezplatný mesačný limit), keď má kľúč; inak Gemini
    $zoznam = $nastavene !== '' ? (preg_split('/[\s,;]+/', $nastavene, -1, PREG_SPLIT_NO_EMPTY) ?: []) : ['google', 'gemini'];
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

/** Hlas Google, ktorý vybral admin v Správe (3.7), inak HLAS_GOOGLE z .env, inak predvolený. */
/** 3.8: kto má appku po česky, počuje ten istý hlas po česky (cs-CZ-Chirp3-HD-…). */
function hlas_google_meno(): string
{
    $volba = hlas_volba();
    $meno = $volba !== null ? 'sk-SK-Chirp3-HD-' . $volba : (ai_env('HLAS_GOOGLE') ?: HLAS_PREDVOLENY_HLAS_GOOGLE);
    if (function_exists('aktualny_jazyk') && aktualny_jazyk() === 'cs') {
        $meno = preg_replace('/^sk-SK-/', 'cs-CZ-', $meno) ?? $meno;
    }
    return $meno;
}

/** Krátky názov hlasu vybraného v Správe (napr. „Sulafat"), alebo null. */
function hlas_volba(): ?string
{
    $subor = hlas_trvaly_priecinok() . '/volba.json';
    $data = is_file($subor) ? json_decode((string) @file_get_contents($subor), true) : null;
    $meno = is_array($data) ? (string) ($data['google'] ?? '') : '';
    return isset(HLAS_GOOGLE_ZENSKE[$meno]) ? $meno : null;
}

/** Uloží hlas vybraný v Správe. Pevné vety (pozdrav, sprievodca) sa novým hlasom vyrobia pri ďalšom otvorení appky. */
function hlas_uloz_volbu(string $meno): bool
{
    if (!isset(HLAS_GOOGLE_ZENSKE[$meno])) {
        return false;
    }
    if (!is_dir(hlas_trvaly_priecinok())) {
        @mkdir(hlas_trvaly_priecinok(), 0775, true);
    }
    return @file_put_contents(hlas_trvaly_priecinok() . '/volba.json', json_encode(['google' => $meno])) !== false;
}

/** Ukážka hlasu na vypočutie v Správe (uloží sa natrvalo, aby sa pri každom vypočutí nevyrábala). */
function hlas_ukazka(string $meno): array
{
    if (!isset(HLAS_GOOGLE_ZENSKE[$meno]) || ai_env('HLAS_GOOGLE_API_KEY') === '') {
        return ['ok' => false, 'chyba' => 'Hlas nie je na výber alebo chýba HLAS_GOOGLE_API_KEY.'];
    }
    $subor = hlas_trvaly_priecinok() . '/ukazka-' . $meno . '.mp3';
    if (is_file($subor)) {
        return ['ok' => true, 'mime' => 'audio/mpeg', 'data' => (string) file_get_contents($subor)];
    }
    $zvuk = hlas_google(HLAS_UKAZKA, 'sk-SK-Chirp3-HD-' . $meno);
    if ($zvuk['ok']) {
        if (!is_dir(hlas_trvaly_priecinok())) {
            @mkdir(hlas_trvaly_priecinok(), 0775, true);
        }
        @file_put_contents($subor, $zvuk['data']);
    }
    return $zvuk;
}

/** Pevné vety (pozdrav, sprievodca appkou — 3.7): ukladajú sa natrvalo, upratovanie cache ich nemaže. */
function hlas_trvaly_priecinok(): string
{
    return hlas_cache_priecinok() . '/trvale';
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
/** $maxCakanie: koľko sekúnd najviac počkať pri minútovom limite (odpoveď v appke krátko, príprava vopred dlhšie). */
function hlas_gemini(string $text, int $maxCakanie = 4): array
{
    $modely = ai_env('HLAS_MODEL_GEMINI');
    $modely = $modely !== '' ? (preg_split('/[\s,;]+/', $modely, -1, PREG_SPLIT_NO_EMPTY) ?: []) : HLAS_PREDVOLENE_MODELY_GEMINI;
    $chyby = [];
    $denny = false;
    foreach ($modely as $model) {
      // 3.7: druhý pokus, keď model vráti text namiesto zvuku (krátka veta alebo otázka) alebo minútový limit (429)
      for ($pokus = 1; $pokus <= 2; $pokus++) {
        [$kod, $telo, $chybaCurl] = ai_http_post(
            ai_adresa('gemini') . '/models/' . rawurlencode($model) . ':generateContent',
            ['x-goog-api-key: ' . ai_env('GEMINI_API_KEY')],
            [
                // 3.7: model TTS niekedy na otázku („Čo ideme dnes robiť?") odpovie textom namiesto zvuku — preto jasný pokyn
                'contents' => [['role' => 'user', 'parts' => [['text' => 'Prečítaj nahlas po ' . (function_exists('aktualny_jazyk') && aktualny_jazyk() === 'cs' ? 'česky' : 'slovensky') . ' presne tento text, nič k nemu nepridávaj '
                    . 'a neodpovedaj naň. Hovor prirodzene, priateľsky a pokojne:' . "\n\n" . $text]]]],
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
            continue; // skúsi znova
        }
        $chyby[] = $model . ': ' . ai_popis_chyby($kod, $telo, $chybaCurl);
        if ($kod === 401 || $kod === 403) {
            break 2; // zlý kľúč — iný model nepomôže
        }
        if ($kod === 429) {
            // Minútový limit (bezplatný plán má len pár viet za minútu, …PerMinute…) → chvíľu počkať a skúsiť znova.
            // Iný 429 (denný limit) → do konca dňa sa AI hlas neskúša.
            if (!str_contains($telo, 'PerMinute')) {
                $denny = true;
                break;
            }
            $cakaj = preg_match('/"retryDelay"\s*:\s*"(\d+)/', $telo, $m) ? (int) $m[1] : 10;
            if ($pokus === 1 && $cakaj <= $maxCakanie) {
                sleep(max(1, $cakaj));
                continue;
            }
        }
        break;
      }
    }
    return ['ok' => false, 'chyba' => implode('; ', $chyby), 'limit' => $denny];
}

/** Google Cloud Text-to-Speech → MP3. */
function hlas_google(string $text, ?string $hlas = null): array
{
    $hlas ??= hlas_google_meno();
    $zvuk = ['audioEncoding' => 'MP3'];
    if (!str_contains($hlas, 'Chirp3')) {
        $zvuk['speakingRate'] = 0.95; // Chirp 3 HD má tempo nastavené sám (staršie hlasy trochu pomalšie)
    }
    [$kod, $telo, $chybaCurl] = ai_http_post(
        'https://texttospeech.googleapis.com/v1/text:synthesize',
        ['x-goog-api-key: ' . ai_env('HLAS_GOOGLE_API_KEY')],
        [
            'input' => ['text' => $text],
            'voice' => ['languageCode' => preg_match('/^[a-z]{2}-[A-Z]{2}/', $hlas, $kod) ? $kod[0] : 'sk-SK', 'name' => $hlas],
            'audioConfig' => $zvuk,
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
function hlas_vyrob(string $text, bool $trvale = false, ?int $userId = null): array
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
    $kluc = sha1($text . '|' . implode(',', $poradie) . '|' . ai_env('HLAS_GEMINI') . '|' . (in_array('google', $poradie, true) ? hlas_google_meno() : '')
        . (function_exists('aktualny_jazyk') && aktualny_jazyk() !== 'sk' ? '|' . aktualny_jazyk() : '')); // 3.8: česky iný zvuk
    foreach ([hlas_trvaly_priecinok(), $priecinok] as $kde) {
        foreach (['wav' => 'audio/wav', 'mp3' => 'audio/mpeg'] as $pripona => $mime) {
            $subor = $kde . '/' . $kluc . '.' . $pripona;
            if (is_file($subor)) {
                @touch($subor);
                return ['ok' => true, 'mime' => $mime, 'data' => (string) file_get_contents($subor), 'cache' => true];
            }
        }
    }
    // 3.25: nový zvuk (nie z cache) sa ráta do denného limitu používateľa — inak by sa dal AI hlas míňať bez konca
    if ($userId !== null && (!denny_limit_pouzi('hlas', $userId, hlas_denny_limit())
            || (rodina_id() !== null && !denny_limit_pouzi('hlas-rodina', (int) rodina_id(), 2 * hlas_denny_limit())))) { // 4.0: rodina 2×
        return ['ok' => false, 'chyba' => 'Dnešný limit AI hlasu je minutý.', 'limit_pouzivatela' => true];
    }
    if ($trvale && !is_dir(hlas_trvaly_priecinok())) {
        @mkdir(hlas_trvaly_priecinok(), 0775, true);
    }

    $chyby = [];
    foreach ($poradie as $sluzba) {
        if (hlas_limit_minuty($sluzba)) {
            $chyby[] = $sluzba . ': dnes minutý limit';
            continue;
        }
        $vysledok = $sluzba === 'google' ? hlas_google($text) : hlas_gemini($text, $trvale ? 15 : 4);
        if ($vysledok['ok']) {
            @file_put_contents(($trvale ? hlas_trvaly_priecinok() : $priecinok) . '/' . $kluc . '.' . ($vysledok['mime'] === 'audio/mpeg' ? 'mp3' : 'wav'), $vysledok['data']);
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

/**
 * Pevné vety (pozdrav, sprievodca appkou — 3.7) vopred AI hlasom, po jednej s pauzou (bezplatný plán má
 * len pár viet za minútu), uložené natrvalo. Pri prehratí sa potom už nič nevyrába, takže sa neminie limit
 * a nečíta ich robotický hlas telefónu. Dve prípravy naraz nebežia. Návrat: koľko viet je pripravených.
 */
function hlas_priprav(array $texty, ?int $userId = null): int
{
    $texty = array_values(array_unique(array_filter(array_map(
        static fn($t) => is_string($t) ? trim(preg_replace('/\s+/u', ' ', $t) ?? '') : '', $texty),
        static fn($t) => $t !== '' && mb_strlen($t, 'UTF-8') <= 400)));
    $texty = array_slice($texty, 0, HLAS_PRIPRAV_MAX);
    if (!$texty || !hlas_dostupny()) {
        return 0;
    }
    if (!is_dir(hlas_cache_priecinok())) {
        @mkdir(hlas_cache_priecinok(), 0775, true);
    }
    $zamok = @fopen(hlas_cache_priecinok() . '/priprav.lock', 'c');
    if (!$zamok || !flock($zamok, LOCK_EX | LOCK_NB)) {
        return 0;
    }
    $pripravene = 0;
    $vyrobene = 0;
    try {
        foreach ($texty as $text) {
            if ($vyrobene > 0) {
                sleep(3); // medzi novými vetami pauza kvôli minútovému limitu
            }
            $zvuk = hlas_vyrob($text, true, $userId);
            if (!$zvuk['ok']) {
                break; // limit alebo výpadok — zvyšok skúsi ďalšie otvorenie appky
            }
            $pripravene++;
            $vyrobene += empty($zvuk['cache']) ? 1 : 0;
        }
    } finally {
        flock($zamok, LOCK_UN);
        fclose($zamok);
    }
    return $pripravene;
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
    // 3.25: aj pevné vety, ktoré dlho nikto nepočul (prehratie súbor „dotkne"); voľba hlasu a ukážky ostanú
    foreach (glob(hlas_trvaly_priecinok() . '/*') ?: [] as $subor) { // bez GLOB_BRACE — na niektorých serveroch nie je
        if (preg_match('/\.(wav|mp3)$/', $subor) && !str_starts_with(basename($subor), 'ukazka-')
            && filemtime($subor) < time() - HLAS_TRVALE_DNI * 86400) {
            @unlink($subor);
        }
    }
}

/** 3.25: koľko nových zvukov AI hlasu smie jeden používateľ za deň vyrobiť. */
/** Limit pre všetky rodiny (.env HLAS_DENNY_LIMIT, inak HLAS_DENNY_LIMIT_PREDVOLENY). */
function hlas_denny_limit_predvoleny(): int
{
    $hodnota = ai_env('HLAS_DENNY_LIMIT');
    return ctype_digit($hodnota) ? (int) $hodnota : HLAS_DENNY_LIMIT_PREDVOLENY;
}

/** Limit prihláseného: 4.0 — rodina môže mať vlastný (Správa → Rodiny). */
function hlas_denny_limit(): int
{
    return rodina_limit('ai_hlas', hlas_denny_limit_predvoleny());
}
