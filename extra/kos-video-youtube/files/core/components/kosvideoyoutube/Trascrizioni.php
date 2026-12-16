<?php
/**
 * Trascrizioni.php — trascrizione dei video di kosgroup.com con Gemini su Vertex AI (lavoro extra kos-video-youtube,
 * Danilo 10/12; fonte dal video dall'11/12, decisione del progetto).
 *
 *  - fonte principale (11/12): Gemini riceve l'indirizzo del video YouTube pubblico (fileData.fileUri, uno per richiesta)
 *    e trascrive l'audio, con risoluzione bassa e un fotogramma ogni 10 secondi (costo minimo: serve il parlato). Nessun
 *    OAuth. Trascrizione letterale: solo punteggiatura, maiuscole e paragrafi; la rilettura si fa nella bozza / nell'elenco
 *    per la redazione. Account di servizio dedicato «video-trascrizioni» (ruolo Vertex AI User), etichetta uso=video;
 *  - in alternativa, se configurato l'OAuth del proprietario del canale, i sottotitoli: API YouTube come proprietario del canale (OAuth, scope youtube.force-ssl): captions.list (50 punti di
 *    quota) e captions.download (200 punti). Prima la traccia italiana caricata da KOS, poi quella automatica (ASR);
 *  - Gemini (Vertex AI, regione UE, account di servizio): punteggiatura e paragrafi senza cambiare le parole, più
 *    descrizione, description e introduzione quando il video su YouTube non ha descrizione. Nessun fatto aggiunto;
 *  - pagina: blocco richiudibile «Trascrizione del video» nella TV videoTrascrizione (area di testo senza editor
 *    visuale, che toglierebbe <details>), mostrata dal template video dopo il testo della pagina.
 *
 * Impostazioni (mai nel codice): kos.youtube_oauth_client_id, kos.youtube_oauth_client_secret,
 * kos.youtube_oauth_refresh (token del proprietario, da autorizza.mjs), kos.vertex_account (JSON della chiave
 * dell'account di servizio), kos.vertex_progetto, kos.vertex_regione, kos.vertex_modello.
 */
declare(strict_types=1);

namespace KosVideoYoutube;

use MODX\Revolution\modX;

class Trascrizioni
{
    public const TV = 'videoTrascrizione';
    private modX $modx;
    private array $token = [];

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
    }

    private function o(string $k, string $def = ''): string
    {
        return trim((string) $this->modx->getOption($k, null, $def));
    }

    /** pronta se ci sono le credenziali di Vertex (l'OAuth di YouTube è facoltativo dall'11/12) */
    public function mancanti(): array
    {
        $m = [];
        foreach (['kos.vertex_account', 'kos.vertex_progetto'] as $k) if ($this->o($k) === '') $m[] = $k;
        return $m;
    }

    /**
     * Trascrizione di un video del canale: dai sottotitoli se c'è l'OAuth del proprietario e la traccia italiana,
     * altrimenti dal video stesso. null se non disponibile (es. sottotitoli assenti e video non leggibile).
     */
    public function trascrivi(string $videoId, string $titolo, string $descrizioneYoutube): ?array
    {
        if ($this->oauthPronto()) {
            $grezzo = $this->sottotitoli($videoId);
            if ($grezzo) return $this->conConsenso($this->rielabora($grezzo, $titolo, $descrizioneYoutube), $videoId);
        }
        return $this->conConsenso($this->rielabora('', $titolo, $descrizioneYoutube, $videoId), $videoId);
    }

    /**
     * Testimonianze di pazienti (progetto, 11/12, nota al DPO): trascrizione e testi generati non si pubblicano se nel video
     * un paziente, un ospite o un familiare racconta la propria storia, salvo consenso confermato da KOS (id del video in
     * kos.youtube_trascrizione_consenso). In quel caso 'bloccata' => true e la pagina resta senza trascrizione.
     */
    private function conConsenso(array $j, string $videoId): array
    {
        $j['bloccata'] = !empty($j['testimonianza']) && !$this->consenso($videoId);
        // Testimonianza senza consenso (14/12, nota al DPO): l'analisi serve solo a riconoscerla. Qui, appena arrivata la
        // risposta di Gemini, si scarta tutto ciò che viene dal racconto: trascrizione, testi generati, nomi e termini «da
        // controllare». Restano solo il riconoscimento e la frase generica scritta dal titolo. La risposta non passa mai
        // da file, registri o TV: http() la tiene in memoria (cURL senza file temporanei) e rielabora() non la scrive.
        if ($j['bloccata']) $j = ['testimonianza' => true, 'bloccata' => true, 'trascrizione' => [], 'descrizione' => '', 'description' => '',
            'introduzione' => '', 'da_controllare' => [], 'neutra' => (string) ($j['neutra'] ?? ''), 'neutra_description' => (string) ($j['neutra_description'] ?? ''), 'token' => $j['token'] ?? 0];
        return $j;
    }

    public function consenso(string $videoId): bool
    {
        return in_array($videoId, preg_split('/[\s,;]+/', $this->o('kos.youtube_trascrizione_consenso'), -1, PREG_SPLIT_NO_EMPTY), true);
    }

    /**
     * Esiti che non cambiano da un giro all'altro (video senza parlato, testimonianze senza consenso): registrati in
     * ~/video-trascrizioni-esiti.json, così i giri successivi non richiamano Gemini e non ripetono le righe dell'elenco.
     * --rifai li ignora; una testimonianza si riprende da sola quando il suo id entra in kos.youtube_trascrizione_consenso.
     */
    private function fileEsiti(): string
    {
        return rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/video-trascrizioni-esiti.json';
    }

    public function esito(string $videoId): ?string
    {
        $e = json_decode((string) @file_get_contents($this->fileEsiti()), true);
        return is_array($e) ? ($e[$videoId] ?? null) : null;
    }

    public function segnaEsito(string $videoId, string $esito): void
    {
        $e = json_decode((string) @file_get_contents($this->fileEsiti()), true);
        $e = is_array($e) ? $e : [];
        $e[$videoId] = $esito;
        file_put_contents($this->fileEsiti(), json_encode($e, JSON_PRETTY_PRINT), LOCK_EX);
    }

    private function http(string $metodo, string $url, array $intestazioni = [], ?string $corpo = null, int $attesa = 120): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $attesa, CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $intestazioni, CURLOPT_USERAGENT => 'kosgroup.com trascrizioni video']);
        if ($corpo !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $corpo);
        $r = curl_exec($ch);
        $stato = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return [$stato, $r === false ? '' : (string) $r];
    }

    /* ------------------------------------------------------------------ token */

    /** accesso come proprietario del canale configurato (sottotitoli, playlist private) */
    public function oauthPronto(): bool
    {
        foreach (['kos.youtube_oauth_client_id', 'kos.youtube_oauth_client_secret', 'kos.youtube_oauth_refresh'] as $k) if ($this->o($k) === '') return false;
        return true;
    }

    public function tokenYoutube(): string
    {
        if (isset($this->token['yt'])) return $this->token['yt'];
        [$s, $c] = $this->http('POST', 'https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'], http_build_query([
            'client_id' => $this->o('kos.youtube_oauth_client_id'), 'client_secret' => $this->o('kos.youtube_oauth_client_secret'),
            'refresh_token' => $this->o('kos.youtube_oauth_refresh'), 'grant_type' => 'refresh_token']), 30);
        $d = json_decode($c, true);
        if ($s !== 200 || empty($d['access_token'])) throw new \RuntimeException('accesso a YouTube come proprietario non riuscito (HTTP ' . $s . ': ' . ($d['error_description'] ?? $d['error'] ?? '') . '): rifare l\'autorizzazione con autorizza.mjs');
        return $this->token['yt'] = $d['access_token'];
    }

    private function tokenVertex(): string
    {
        if (isset($this->token['vx'])) return $this->token['vx'];
        $sa = json_decode($this->o('kos.vertex_account'), true);
        if (!is_array($sa) || empty($sa['private_key']) || empty($sa['client_email'])) throw new \RuntimeException('kos.vertex_account non è il JSON di una chiave di account di servizio');
        $b64 = fn(string $x) => rtrim(strtr(base64_encode($x), '+/', '-_'), '=');
        $ora = time();
        $testa = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $dati = $b64(json_encode(['iss' => $sa['client_email'], 'scope' => 'https://www.googleapis.com/auth/cloud-platform',
            'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $ora, 'exp' => $ora + 3300]));
        if (!openssl_sign("$testa.$dati", $firma, $sa['private_key'], OPENSSL_ALGO_SHA256)) throw new \RuntimeException('firma del token di Vertex non riuscita');
        [$s, $c] = $this->http('POST', 'https://oauth2.googleapis.com/token', ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query(['grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => "$testa.$dati." . $b64($firma)]), 30);
        $d = json_decode($c, true);
        if ($s !== 200 || empty($d['access_token'])) throw new \RuntimeException("accesso a Vertex AI non riuscito (HTTP $s)");
        return $this->token['vx'] = $d['access_token'];
    }

    /* ------------------------------------------------------------------ sottotitoli */

    /** testo dei sottotitoli italiani del video ('' se non ce ne sono); null se il video non è del canale autorizzato */
    public function sottotitoli(string $videoId): ?string
    {
        $h = ['Authorization: Bearer ' . $this->tokenYoutube()];
        [$s, $c] = $this->http('GET', 'https://www.googleapis.com/youtube/v3/captions?' . http_build_query(['part' => 'snippet', 'videoId' => $videoId]), $h, null, 30);
        if ($s === 403) return null;   // video di un altro canale: i sottotitoli li legge solo il proprietario
        $d = json_decode($c, true);
        if ($s !== 200) throw new \RuntimeException("sottotitoli di $videoId: HTTP $s " . ($d['error']['message'] ?? ''));
        $scelta = null; $punti = -1;
        foreach ($d['items'] ?? [] as $t) {
            $lingua = strtolower((string) ($t['snippet']['language'] ?? ''));
            if (!str_starts_with($lingua, 'it')) continue;
            $p = ($t['snippet']['trackKind'] ?? '') === 'asr' ? 1 : 2;   // traccia caricata da KOS prima di quella automatica
            if ($p > $punti) { $scelta = $t['id']; $punti = $p; }
        }
        if (!$scelta) return '';
        [$s, $vtt] = $this->http('GET', 'https://www.googleapis.com/youtube/v3/captions/' . rawurlencode($scelta) . '?tfmt=vtt', $h, null, 60);
        if ($s !== 200) throw new \RuntimeException("download dei sottotitoli di $videoId: HTTP $s");
        return self::testoVtt($vtt);
    }

    /** VTT → testo continuo (via tempi, tag e le righe ripetute dei sottotitoli automatici) */
    public static function testoVtt(string $vtt): string
    {
        $out = []; $ultima = '';
        foreach (preg_split('/\R/u', $vtt) as $r) {
            $r = trim($r);
            if ($r === '' || $r === 'WEBVTT' || str_contains($r, '-->') || preg_match('/^(Kind|Language|NOTE|STYLE)\b|^\d+$/', $r)) continue;
            $r = trim(html_entity_decode(strip_tags(preg_replace('/<\d{2}:\d{2}:\d{2}\.\d{3}>/', '', $r)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($r === '' || $r === $ultima || preg_match('/^\[(musica|applausi|music|applause)\]$/iu', $r)) continue;
            // i sottotitoli automatici ripetono la riga precedente all'inizio della successiva
            if ($ultima !== '' && str_starts_with($r, $ultima)) { $out[count($out) - 1] = $r; $ultima = $r; continue; }
            $out[] = $r; $ultima = $r;
        }
        return trim(preg_replace('/\s+/u', ' ', implode(' ', $out)));
    }

    /* ------------------------------------------------------------------ Gemini */

    /**
     * Gemini su Vertex: ['trascrizione' => [paragrafi], 'descrizione' => testo, 'description' => ≤155, 'introduzione' => frase].
     * $contesto: titolo e descrizione YouTube (se c'è) per nomi e termini.
     */
    public function rielabora(string $grezzo, string $titolo, string $descrizioneYoutube, string $videoId = ''): array
    {
        $dalVideo = $videoId !== '';
        $prog = $this->o('kos.vertex_progetto'); $reg = $this->o('kos.vertex_regione', 'europe-west3'); $mod = $this->o('kos.vertex_modello', 'gemini-3.5-flash');
        $url = self::urlModello($prog, $reg, $mod);
        $istruzioni = <<<TXT
Sei un redattore del Gruppo KOS (sanità: riabilitazione, psichiatria, RSA, diagnostica). Ricevi un video pubblicato da KOS su YouTube, oppure la sua trascrizione automatica (sottotitoli, senza punteggiatura e con errori di riconoscimento).
Compiti:
1. "trascrizione": la trascrizione LETTERALE di tutto il parlato in italiano, nell'ordine, divisa in paragrafi brevi (3-5 frasi). Riporta le parole come sono dette: aggiungi solo punteggiatura e maiuscole; per nomi propri, strutture e termini medici usa la grafia di titolo e descrizione. Non riassumere, non parafrasare, non correggere la grammatica del parlato, non aggiungere e non togliere contenuti; puoi omettere solo le esitazioni ("ehm", "cioè" ripetuti). Musica, scritte a schermo e rumori non si trascrivono. Se un passaggio non si capisce, scrivi [incomprensibile]. Se nel video nessuno parla, restituisci un elenco vuoto.
2. "descrizione": 2-4 frasi che dicono di cosa parla il video, chi parla (nome e ruolo solo se detti nel video, nel titolo o nella descrizione) e dove. Solo fatti presenti nella trascrizione: niente promesse, niente consigli medici aggiunti, niente superlativi.
3. "description": una frase per Google, al massimo 150 caratteri, stessi vincoli.
4. "introduzione": una frase di apertura per la pagina (massimo 200 caratteri), stessi vincoli.
5. "testimonianza": true se nel video un paziente, un ospite di una struttura o un suo familiare racconta la propria malattia, cura, ricovero o esperienza personale (anche brevemente); false se parlano solo professionisti, dirigenti o attori.
6. "neutra": solo se "testimonianza" è true (altrimenti stringa vuota): 1-2 frasi generiche scritte SOLO a partire dal titolo del video, senza usare niente di ciò che si vede o si sente nel video (decisione del 13/12), adatte a una pagina pubblica anche senza il consenso al racconto: tema, struttura o servizio del Gruppo KOS se è nel titolo, tipo di contenuto (per esempio «Una testimonianza sul percorso di riabilitazione al Centro Cardinal Ferrari»). NON scrivere nomi di pazienti, ospiti o familiari, malattie, diagnosi, terapie personali, età, luoghi di vita o citazioni: niente che non sia già nel titolo del video. Se il titolo contiene un nome proprio di persona, non ripeterlo.
7. "neutra_description": la stessa cosa in una frase per Google, al massimo 150 caratteri (stringa vuota se "testimonianza" è false).
8. "da_controllare": nomi propri (persone, strutture, luoghi), termini medici, farmaci e numeri della trascrizione che hai corretto o di cui non sei sicuro, come compaiono nel testo finale (al massimo 15). Servono alla redazione per un controllo a campione.
Rispondi solo con il JSON richiesto.
TXT;
        $corpo = json_encode([
            'labels' => ['uso' => 'video'],   // costi distinti da quelli della ricerca nel progetto kos-ricerca (progetto, 10/12)
            'systemInstruction' => ['parts' => [['text' => $istruzioni]]],
            'contents' => [['role' => 'user', 'parts' => $dalVideo
                ? [
                    // il video YouTube pubblico come fonte; un fotogramma ogni 10 s: conta il parlato, non l'immagine (progetto, 11/12)
                    ['fileData' => ['fileUri' => 'https://www.youtube.com/watch?v=' . $videoId, 'mimeType' => 'video/*'], 'videoMetadata' => ['fps' => 0.1]],
                    ['text' => "Titolo: $titolo\nDescrizione su YouTube: " . ($descrizioneYoutube !== '' ? $descrizioneYoutube : '(nessuna)')],
                ]
                : [['text' => "Titolo: $titolo\nDescrizione su YouTube: " . ($descrizioneYoutube !== '' ? $descrizioneYoutube : '(nessuna)') . "\n\nTrascrizione automatica:\n$grezzo"]]]],
            'generationConfig' => [
                'temperature' => 0.1, 'maxOutputTokens' => 32768, 'mediaResolution' => 'MEDIA_RESOLUTION_LOW', 'responseMimeType' => 'application/json',
                'responseSchema' => ['type' => 'OBJECT', 'required' => ['trascrizione', 'descrizione', 'description', 'introduzione', 'da_controllare', 'testimonianza', 'neutra', 'neutra_description'], 'properties' => [
                    'testimonianza' => ['type' => 'BOOLEAN'], 'neutra' => ['type' => 'STRING'], 'neutra_description' => ['type' => 'STRING'],
                    'da_controllare' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                    'trascrizione' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']],
                    'descrizione' => ['type' => 'STRING'], 'description' => ['type' => 'STRING'], 'introduzione' => ['type' => 'STRING']]],
            ],
        ], JSON_UNESCAPED_UNICODE);
        // 429 (quota al minuto) e 5xx: fino a 4 tentativi, con attese crescenti
        for ($t = 0; ; $t++) {
            [$s, $c] = $this->http('POST', $url, ['Authorization: Bearer ' . $this->tokenVertex(), 'Content-Type: application/json'], $corpo, 300);
            if (($s === 429 || $s >= 500) && $t < 3) { sleep(20 * ($t + 1)); continue; }
            break;
        }
        $d = json_decode($c, true);
        if ($s !== 200) throw new \RuntimeException("Gemini: HTTP $s " . ($d['error']['message'] ?? ''));
        $testo = $d['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $j = json_decode($testo, true);
        if (!is_array($j) || !isset($j['trascrizione'])) throw new \RuntimeException('Gemini: risposta senza trascrizione (' . ($d['candidates'][0]['finishReason'] ?? '?') . ')');
        if (!$j['trascrizione']) throw new \RuntimeException('Gemini: nel video non c\'è parlato da trascrivere');
        $j['token'] = (int) ($d['usageMetadata']['totalTokenCount'] ?? 0);
        // controllo di fedeltà: la versione ripulita non deve perdere o inventare testo (± 25% di parole)
        $n0 = str_word_count($grezzo, 0, 'àèéìòùÀÈÉÌÒÙ’\''); $n1 = str_word_count(implode(' ', $j['trascrizione']), 0, 'àèéìòùÀÈÉÌÒÙ’\'');
        if (!$dalVideo && $n0 > 0 && ($n1 < $n0 * 0.75 || $n1 > $n0 * 1.25)) throw new \RuntimeException("Gemini: trascrizione di $n1 parole contro $n0 dei sottotitoli, scartata");
        $j['description'] = Sincronizza::frase((string) $j['description'], 155);
        return $j;
    }

    /**
     * Strutture del Gruppo KOS nominate nel testo di un video (16/12): Gemini su testo soltanto, senza il video. $trascrizione
     * vuota per le testimonianze senza consenso: il racconto non si manda. Restituisce i codici del catalogo.
     */
    public function struttureCitate(string $titolo, string $descrizioneYoutube, string $trascrizione, string $catalogo): array
    {
        $url = self::urlModello($this->o('kos.vertex_progetto'), $this->o('kos.vertex_regione', 'europe-west3'), $this->o('kos.vertex_modello', 'gemini-3.5-flash'));
        $istruzioni = <<<TXT
Ricevi titolo, descrizione ed eventuale trascrizione di un video del Gruppo KOS e il catalogo delle sue strutture (codice = nome, città).
Restituisci in "codici" i codici delle strutture del catalogo che il testo NOMINA esplicitamente (anche con una forma abbreviata o con la città: «Villa dei Pini di Civitanova», «il Cardinal Ferrari», «la residenza di Bagnolo» se il catalogo ha una sola residenza a Bagnolo).
Non aggiungere strutture solo perché il tema è affine, né il Gruppo KOS o Anni Azzurri in generale. Una «Residenza Anni Azzurri …» (codici A) solo se il testo parla di quella residenza (RSA, residenza, Anni Azzurri): un ospedale o centro con lo stesso nome (codici K, per esempio Villa Pineta) non è la residenza. Se un nome corrisponde a più strutture e il testo non dice quale, non metterne nessuna. Al massimo 6 codici, nell'ordine in cui compaiono.
TXT;
        $testo = "Titolo: $titolo\nDescrizione su YouTube: " . ($descrizioneYoutube !== '' ? $descrizioneYoutube : '(nessuna)')
            . ($trascrizione !== '' ? "\n\nTrascrizione:\n" . mb_substr($trascrizione, 0, 60000) : '') . "\n\nCatalogo:\n$catalogo";
        $corpo = json_encode([
            'labels' => ['uso' => 'video'],
            'systemInstruction' => ['parts' => [['text' => $istruzioni]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $testo]]]],
            'generationConfig' => ['temperature' => 0, 'maxOutputTokens' => 4096, 'responseMimeType' => 'application/json',
                'responseSchema' => ['type' => 'OBJECT', 'required' => ['codici'], 'properties' => ['codici' => ['type' => 'ARRAY', 'items' => ['type' => 'STRING']]]]],
        ], JSON_UNESCAPED_UNICODE);
        // 429 (quota al minuto) e 5xx: fino a 4 tentativi, con attese crescenti
        for ($t = 0; ; $t++) {
            [$s, $c] = $this->http('POST', $url, ['Authorization: Bearer ' . $this->tokenVertex(), 'Content-Type: application/json'], $corpo, 120);
            if (($s === 429 || $s >= 500) && $t < 3) { sleep(10 * ($t + 1)); continue; }
            break;
        }
        $d = json_decode($c, true);
        if ($s !== 200) throw new \RuntimeException("Gemini (strutture): HTTP $s " . ($d['error']['message'] ?? ''));
        $j = json_decode($d['candidates'][0]['content']['parts'][0]['text'] ?? '', true);
        if (!is_array($j) || !isset($j['codici']) || !is_array($j['codici'])) throw new \RuntimeException('Gemini (strutture): risposta senza codici (' . ($d['candidates'][0]['finishReason'] ?? '?') . ')');
        return array_map('strval', $j['codici']);
    }

    /** endpoint di generateContent: regione (es. europe-west8) o multiregione UE «eu» (aiplatform.eu.rep.googleapis.com) */
    public static function urlModello(string $prog, string $reg, string $mod): string
    {
        $host = $reg === 'eu' ? 'aiplatform.eu.rep.googleapis.com' : "$reg-aiplatform.googleapis.com";
        return "https://$host/v1/projects/" . rawurlencode($prog) . "/locations/$reg/publishers/google/models/" . rawurlencode($mod) . ':generateContent';
    }

    /**
     * Sonda (solo lettura, pochi token): quali modelli rispondono in quali regioni europee, e se la prima coppia che
     * risponde accetta l'indirizzo di un video YouTube. Per scegliere kos.vertex_regione e kos.vertex_modello.
     */
    public function sonda(array $modelli, array $regioni, string $videoId): array
    {
        $prog = $this->o('kos.vertex_progetto'); $h = ['Authorization: Bearer ' . $this->tokenVertex(), 'Content-Type: application/json'];
        $out = []; $prima = null;
        foreach ($regioni as $reg) foreach ($modelli as $mod) {
            $corpo = json_encode(['labels' => ['uso' => 'video'], 'contents' => [['role' => 'user', 'parts' => [['text' => 'Rispondi solo: ok']]]], 'generationConfig' => ['maxOutputTokens' => 16, 'temperature' => 0]]);
            [$st, $c] = $this->http('POST', self::urlModello($prog, $reg, $mod), $h, $corpo, 60);
            $d = json_decode($c, true);
            $out[] = sprintf('%-14s %-26s HTTP %d %s', $reg, $mod, $st, $st === 200 ? 'ok' : mb_substr((string) ($d['error']['message'] ?? ''), 0, 90));
            if ($st === 200 && !$prima) $prima = [$reg, $mod];
        }
        if ($prima && $videoId !== '') {
            [$reg, $mod] = $prima;
            $corpo = json_encode(['labels' => ['uso' => 'video'], 'contents' => [['role' => 'user', 'parts' => [
                ['fileData' => ['fileUri' => 'https://www.youtube.com/watch?v=' . $videoId, 'mimeType' => 'video/*'], 'videoMetadata' => ['fps' => 0.1]],
                ['text' => 'Trascrivi le prime due frasi pronunciate nel video, alla lettera.']]]],
                'generationConfig' => ['maxOutputTokens' => 200, 'temperature' => 0, 'mediaResolution' => 'MEDIA_RESOLUTION_LOW']]);
            [$st, $c] = $this->http('POST', self::urlModello($prog, $reg, $mod), $h, $corpo, 180);
            $d = json_decode($c, true);
            $out[] = "video YouTube $videoId con $reg / $mod: HTTP $st " . ($st === 200 ? '«' . trim((string) ($d['candidates'][0]['content']['parts'][0]['text'] ?? '')) . '» (token ' . ($d['usageMetadata']['totalTokenCount'] ?? '?') . ')' : (string) ($d['error']['message'] ?? ''));
        }
        return $out;
    }

    /* ------------------------------------------------------------------ elenco per la redazione */

    /**
     * Una riga nel CSV delle trascrizioni da rivedere (~/video-trascrizioni-da-rivedere.csv, «;», UTF-8 con BOM): a ogni
     * giro la redazione fa un controllo a campione di nomi e termini medici (Danilo, 10/12, su proposta del progetto).
     */
    public function segnala(int $id, string $titolo, string $uri, bool $pubblicata, array $gen, bool $testiGenerati, string $nota = ''): string
    {
        $file = rtrim((string) (getenv('HOME') ?: sys_get_temp_dir()), '/') . '/video-trascrizioni-da-rivedere.csv';
        $nuovo = !is_file($file);
        $f = fopen($file, 'a');
        if ($nuovo) { fwrite($f, "\xEF\xBB\xBF"); fputcsv($f, ['Data', 'Pagina', 'Titolo', 'Stato', 'Testi della pagina scritti da Gemini', 'Da controllare', 'Paragrafi', 'Indirizzo', 'Pannello', 'Controllata (sì/no)', 'Note'], ';'); }
        $sito = rtrim((string) $this->modx->getOption('site_url'), '/');
        fputcsv($f, [(new \DateTimeImmutable('now', new \DateTimeZone('Europe/Rome')))->format('d/m/Y H:i'), $id, $titolo, $pubblicata ? 'pubblicata' : 'bozza',
            $testiGenerati ? 'sì' : 'no', implode(', ', array_slice((array) ($gen['da_controllare'] ?? []), 0, 15)), count($gen['trascrizione']),
            "$sito/$uri", "$sito/manager/?a=resource/update&id=$id", '', $nota], ';');
        fclose($f);
        return $file;
    }

    /* ------------------------------------------------------------------ pagina */

    /** testo → HTML sicuro anche per MODX (niente tag [[...]] eseguiti dal parser) */
    /**
     * Testo salvabile nel database di MODX (utf8 a 3 byte: un carattere fuori dal piano base diventa «????», 13/12): le
     * lettere «stilizzate» Unicode (𝐭𝐞𝐫𝐚𝐩𝐢𝐚, 𝘤𝘶𝘳𝘢) tornano lettere normali, emoji e simboli fuori dal piano base si tolgono.
     */
    public static function bmp(string $t): string
    {
        $t = preg_replace_callback('/[\x{1D400}-\x{1D7FF}]+/u', fn($m) => \Normalizer::normalize($m[0], \Normalizer::FORM_KC), $t);
        $t = preg_replace('/[\x{10000}-\x{10FFFF}\x{FE0E}\x{FE0F}\x{200D}\x{20E3}]/u', '', $t);
        return preg_replace('/[ \t]{2,}/u', ' ', $t);
    }

    public static function html(string $t): string
    {
        $t = self::bmp($t);
        return str_replace(['[[', ']]', '{{', '}}'], ['&#91;&#91;', '&#93;&#93;', '&#123;&#123;', '&#125;&#125;'], htmlspecialchars(trim($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /** HTML del blocco richiudibile, salvato nella TV videoTrascrizione (il template video lo mostra dopo il testo) */
    public static function blocco(array $paragrafi): string
    {
        $p = implode("\n", array_map(fn($x) => '        <p>' . self::html((string) $x) . '</p>', array_filter($paragrafi, fn($x) => trim((string) $x) !== '')));
        return "<details class=\"trascrizione-video\">\n    <summary>Trascrizione del video</summary>\n    <div class=\"trascrizione-video-testo\">\n"
            . "        <p><em>Trascrizione automatica dall'audio del video.</em></p>\n$p\n    </div>\n</details>";
    }
}
