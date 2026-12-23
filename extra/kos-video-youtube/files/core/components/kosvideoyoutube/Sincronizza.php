<?php
/**
 * Sincronizza.php — sincronizzazione del canale YouTube di KOS con la sezione Video di kosgroup.com (lavoro extra
 * kos-video-youtube, 10/12).
 *
 * Regole (Danilo, 10/12; selezione cambiata il 13/12):
 *  - fonte: SOLO i video della playlist «Sito kosgroup.com» (kos.youtube_playlist_sito, «Non in elenco»), che la
 *    redazione gestisce da YouTube Studio: un video entra nel sito quando la redazione lo aggiunge alla playlist. La
 *    playlist si legge con la chiave API (niente OAuth); al posto delle vecchie esclusioni (playlist ed elenco per id);
 *  - niente Shorts (durata fino a 3 minuti e indirizzo youtube.com/shorts/<id> valido), niente dirette o video
 *    programmati, niente video non incorporabili;
 *  - un video nuovo diventa una pagina NON pubblicata (bozza) sotto Video/<anno>, con titolo, testo, miniatura, data e
 *    codice del video: la redazione la rivede e la pubblica dal pannello;
 *  - un video già sul sito non si tocca mai; se viene tolto dalla playlist del sito, o non è più pubblico, la
 *    sincronizzazione lo segnala soltanto (registro del cron e registro di MODX);
 *  - categorie dalle altre playlist del video (la playlist del sito non conta).
 *
 * Il dato strutturato VideoObject delle pagine video lo emette già la libreria comune (kosSchema, KOS-10) dalle TV
 * embedCode, videoData e infoImage che questa classe compila.
 */
declare(strict_types=1);

namespace KosVideoYoutube;

use MODX\Revolution\{modX, modResource, modTemplate, modTemplateVarResource, modTemplateVar};

require_once __DIR__ . '/Trascrizioni.php';
require_once __DIR__ . '/Strutture.php';

class Sincronizza
{
    public const API = 'https://www.googleapis.com/youtube/v3/';
    private modX $modx;
    private string $chiave;
    private array $opz;
    /** @var string[] registro della sincronizzazione (righe leggibili) */
    public array $righe = [];
    public Trascrizioni $tr;
    public Strutture $st;

    public function __construct(modX $modx, array $opz = [])
    {
        $this->modx = $modx;
        $this->chiave = trim((string) $modx->getOption('kos.youtube_api_key', null, ''));
        $this->opz = array_merge([
            'canale'          => trim((string) $modx->getOption('kos.youtube_canale', null, '@KOSGroupIT')),
            'playlist_sito'   => trim((string) $modx->getOption('kos.youtube_playlist_sito', null, '')),
            'radice_uri'      => 'it/news-e-media/video',
            'template'        => 'video',
            'shorts_secondi'  => 180,
            'soglia_nuovi'    => 10,
            'miniature'       => 'assets/img/video',
            'larghezza'       => 980,
            'altezza'         => 551,
            'tetto_byte'      => 200000,
            'fuso'            => 'Europe/Rome',
            'gruppo_tag'      => 1,   // gruppo Tagger delle categorie dei video (snippet prepareVideo)
        ], $opz);
        $this->tr = new Trascrizioni($modx);
        $this->st = new Strutture($modx);
    }

    /* ------------------------------------------------------------------------------------------- YouTube */

    private function http(string $url, bool $soloTesta = false, array $intestazioni = []): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOBODY => $soloTesta, CURLOPT_USERAGENT => 'Mozilla/5.0 (kosgroup.com sincronizzazione video)', CURLOPT_HTTPHEADER => $intestazioni]);
        $corpo = curl_exec($ch);
        $stato = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $dove = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $errore = curl_error($ch);
        curl_close($ch);
        return [$stato, $corpo === false ? '' : (string) $corpo, $errore, $dove];
    }

    private function api(string $risorsa, array $par, bool $proprietario = false): array
    {
        if ($proprietario) [$stato, $corpo, $err] = $this->http(self::API . $risorsa . '?' . http_build_query($par), false, ['Authorization: Bearer ' . $this->tr->tokenYoutube()]);
        else {
            if ($this->chiave === '') throw new \RuntimeException('impostazione kos.youtube_api_key vuota');
            [$stato, $corpo, $err] = $this->http(self::API . $risorsa . '?' . http_build_query($par + ['key' => $this->chiave]));
        }
        $d = json_decode($corpo, true);
        if ($stato !== 200 || !is_array($d)) {
            $msg = is_array($d) ? ($d['error']['message'] ?? '') : $err;
            throw new \RuntimeException("API YouTube $risorsa: HTTP $stato" . ($msg !== '' ? " — $msg" : ''));
        }
        return $d;
    }

    /** [id del canale, playlist dei caricamenti, nome] */
    public function canale(): array
    {
        $c = $this->opz['canale'];
        $par = ['part' => 'contentDetails,snippet'] + (str_starts_with($c, 'UC') ? ['id' => $c] : ['forHandle' => $c]);
        $d = $this->api('channels', $par);
        $x = $d['items'][0] ?? null;
        if (!$x) throw new \RuntimeException("canale «{$c}» non trovato");
        return [$x['id'], $x['contentDetails']['relatedPlaylists']['uploads'], $x['snippet']['title']];
    }

    /** id dei video di una playlist (tutte le pagine) */
    public function playlist(string $id, bool $proprietario = false): array
    {
        $ids = []; $pagina = null;
        do {
            $d = $this->api('playlistItems', ['part' => 'contentDetails', 'playlistId' => $id, 'maxResults' => 50] + ($pagina ? ['pageToken' => $pagina] : []), $proprietario);
            foreach ($d['items'] ?? [] as $it) if (!empty($it['contentDetails']['videoId'])) $ids[] = $it['contentDetails']['videoId'];
            $pagina = $d['nextPageToken'] ?? null;
        } while ($pagina);
        return array_values(array_unique($ids));
    }

    /** dettagli dei video (a blocchi di 50): id => [titolo, descrizione, pubblicato, durata, privacy, incorporabile, live, canale, miniatura] */
    public function dettagli(array $ids): array
    {
        $out = [];
        foreach (array_chunk(array_values(array_unique($ids)), 50) as $blocco) {
            $d = $this->api('videos', ['part' => 'snippet,contentDetails,status', 'id' => implode(',', $blocco), 'maxResults' => 50]);
            foreach ($d['items'] ?? [] as $v) {
                $mini = '';
                foreach (['maxres', 'standard', 'high', 'medium', 'default'] as $k) if (!empty($v['snippet']['thumbnails'][$k]['url'])) { $mini = $v['snippet']['thumbnails'][$k]['url']; break; }
                $out[$v['id']] = [
                    'id'            => $v['id'],
                    'titolo'        => trim((string) $v['snippet']['title']),
                    'descrizione'   => trim((string) ($v['snippet']['description'] ?? '')),
                    'pubblicato'    => (string) $v['snippet']['publishedAt'],
                    'secondi'       => self::secondi((string) ($v['contentDetails']['duration'] ?? '')),
                    'privacy'       => (string) ($v['status']['privacyStatus'] ?? ''),
                    'incorporabile' => (bool) ($v['status']['embeddable'] ?? false),
                    'live'          => (string) ($v['snippet']['liveBroadcastContent'] ?? 'none'),
                    'canale'        => (string) ($v['snippet']['channelId'] ?? ''),
                    'miniatura'     => $mini,
                ];
            }
        }
        return $out;
    }

    public static function secondi(string $iso): int
    {
        if (!preg_match('/^P(?:(\d+)D)?T?(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?$/', $iso, $m)) return 0;
        return ((int) ($m[1] ?? 0)) * 86400 + ((int) ($m[2] ?? 0)) * 3600 + ((int) ($m[3] ?? 0)) * 60 + (int) ($m[4] ?? 0);
    }

    /**
     * Short: durata entro la soglia e youtube.com/shorts/<id> risponde 200; un video normale rimanda a /watch.
     * Dall'UE YouTube rimanda prima alla pagina del consenso: si manda il cookie di consenso rifiutato (SOCS) e, se
     * rimanda ancora al consenso o non risponde, contano come Shorts solo i video fino a un minuto (10/12: al primo
     * giro sullo stage nessuno Short riconosciuto, per il rimando al consenso).
     */
    public function eShort(array $v): bool
    {
        if ($v['secondi'] === 0 || $v['secondi'] > $this->opz['shorts_secondi']) return false;
        [$stato, , , $dove] = $this->http('https://www.youtube.com/shorts/' . rawurlencode($v['id']), true, ['Cookie: SOCS=CAE; CONSENT=PENDING+987', 'Accept-Language: it-IT']);
        if ($stato === 200) return true;
        if ($stato >= 300 && $stato < 400 && str_contains($dove, '/watch')) return false;
        return $v['secondi'] <= 60;
    }

    /* ------------------------------------------------------------------------------------------- sito */

    public static function idYoutube(string $codice): string
    {
        $codice = trim($codice);
        if (preg_match('~(?:youtu\.be/|/embed/|/shorts/|[?&]v=)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~', $codice, $m)) return $m[1];
        return preg_match('~^([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~', $codice, $m) ? $m[1] : '';
    }

    /**
     * Mappa degli indirizzi del contesto web (cache del contesto) da rigenerare dopo aver creato o tolto pagine: finché è
     * vecchia, le bozze nuove rispondono 404 anche all'anteprima dal pannello (stage, 13/12). Non svuota le pagine.
     */
    public function aggiornaMappa(): void
    {
        $this->modx->cacheManager->refresh(['context_settings' => ['contexts' => ['web']]]);
    }

    public function radice(): modResource
    {
        $r = $this->modx->getObject(modResource::class, ['uri:IN' => [$this->opz['radice_uri'], $this->opz['radice_uri'] . '/'], 'deleted' => 0]);
        if (!$r) throw new \RuntimeException("cartella /{$this->opz['radice_uri']} non trovata");
        return $r;
    }

    public function idTemplate(): int
    {
        $t = $this->modx->getObject(modTemplate::class, ['templatename' => $this->opz['template']]);
        if (!$t) throw new \RuntimeException("template «{$this->opz['template']}» non trovato");
        return (int) $t->get('id');
    }

    private function tv(int $risorsa, string $nome): string
    {
        $tv = $this->modx->getObject(modTemplateVar::class, ['name' => $nome]);
        if (!$tv) return '';
        $v = $this->modx->getObject(modTemplateVarResource::class, ['contentid' => $risorsa, 'tmplvarid' => $tv->get('id')]);
        return $v ? (string) $v->get('value') : '';
    }

    /** pagine video del sito (anche non pubblicate e nel cestino): id YouTube => [[id, uri, pubblicata, cestino], ...] */
    public function videoSito(): array
    {
        // dal database e non da getChildIds: la mappa delle risorse in cache non contiene le bozze appena create, e la
        // sincronizzazione successiva le crederebbe assenti (doppioni) e non le trascriverebbe (stage, 11/12)
        $base = rtrim((string) $this->radice()->get('uri'), '/') . '/';
        $out = [];
        foreach ($this->modx->getIterator(modResource::class, ['template' => $this->idTemplate(), 'context_key' => 'web', 'uri:LIKE' => $base . '%']) as $r) {
            $yt = self::idYoutube($this->tv((int) $r->get('id'), 'embedCode'));
            if ($yt === '') continue;
            $out[$yt][] = ['id' => (int) $r->get('id'), 'uri' => (string) $r->get('uri'), 'pubblicata' => (int) $r->get('published'), 'cestino' => (int) $r->get('deleted')];
        }
        return $out;
    }

    /* ------------------------------------------------------------------------------------------- piano */

    /**
     * Confronta canale e sito. Restituisce ['canale' => [...], 'nuovi' => [video], 'scartati' => [[video, motivo]],
     * 'sul_sito' => n, 'segnalati' => [[id YouTube, pagine, motivo]]].
     */
    public function piano(): array
    {
        [$canaleId, , $nome] = $this->canale();
        $scelti = $this->videoPlaylistSito();
        $sito = $this->videoSito();
        $det = $this->dettagli($scelti);
        $nuovi = []; $scartati = []; $sulSito = 0;
        foreach ($scelti as $id) {
            $v = $det[$id] ?? null;
            if (!$v) { $scartati[] = [['id' => $id, 'titolo' => '?'], 'dettagli non disponibili (video eliminato o privato)']; continue; }
            if (isset($sito[$id])) { $sulSito++; continue; }
            if ($m = $this->motivoScarto($v)) { $scartati[] = [$v, $m]; continue; }
            $nuovi[] = $v;
        }
        usort($nuovi, fn($a, $b) => strcmp($a['pubblicato'], $b['pubblicato']));
        // pagine del sito il cui video è stato tolto dalla playlist del sito o non è più pubblico: solo segnalazione
        $segnalati = [];
        $fuori = array_values(array_diff(array_keys($sito), $scelti));
        $detFuori = $fuori ? $this->dettagli($fuori) : [];
        foreach ($sito as $id => $pagine) {
            $attive = array_filter($pagine, fn($p) => !$p['cestino']);
            if (!$attive) continue;
            $d = $det[$id] ?? $detFuori[$id] ?? null;
            if (!$d) $segnalati[] = [$id, $attive, 'video non più disponibile su YouTube'];
            elseif ($d['privacy'] !== 'public') $segnalati[] = [$id, $attive, "video reso {$d['privacy']} su YouTube"];
            elseif (!in_array($id, $scelti, true)) $segnalati[] = [$id, $attive, 'non è (più) nella playlist del sito: la pagina resta com\'è; se va tolta, si toglie a mano dal pannello'];
        }
        foreach ($sito as $id => $pagine) if (count(array_filter($pagine, fn($p) => !$p['cestino'])) > 1) $segnalati[] = [$id, $pagine, 'più pagine con lo stesso video'];
        return ['canale' => ['id' => $canaleId, 'nome' => $nome, 'scelti' => count($scelti)], 'dettagli' => $det, 'sito' => $sito,
            'nuovi' => $nuovi, 'scartati' => $scartati, 'sul_sito' => $sulSito, 'segnalati' => $segnalati];
    }

    /** id dei video della playlist del sito (chiave API; OAuth solo se configurato e la playlist è «Privata») */
    public function videoPlaylistSito(): array
    {
        $pl = $this->opz['playlist_sito'];
        if ($pl === '') throw new \RuntimeException('kos.youtube_playlist_sito non impostata: è la playlist «Sito kosgroup.com» con i video da pubblicare sul sito');
        try { return $this->playlist($pl); }
        catch (\Throwable $e) {
            if (!$this->tr->oauthPronto()) throw new \RuntimeException("playlist del sito $pl non leggibile con la chiave API: deve essere «Non in elenco», non «Privata» ({$e->getMessage()})");
            return $this->playlist($pl, true);
        }
    }

    /** motivo per cui un video della playlist non diventa una pagina, o '' */
    public function motivoScarto(array $v): string
    {
        if ($v['privacy'] !== 'public') return "non pubblico ({$v['privacy']})";
        if ($v['live'] !== 'none') return "diretta o programmato ({$v['live']})";
        if (!$v['incorporabile']) return 'incorporamento disattivato su YouTube';
        if ($this->eShort($v)) return 'Short';
        return '';
    }

    /* ------------------------------------------------------------------------------------------- categorie */

    private ?array $appartenenze = null;
    private ?array $tag = null;

    /** id video => titoli delle playlist pubbliche del canale in cui si trova */
    public function appartenenze(): array
    {
        if ($this->appartenenze !== null) return $this->appartenenze;
        [$canale] = $this->canale();
        $this->appartenenze = [];
        // la playlist del sito non è una categoria (13/12): si salta anche se fosse pubblica
        foreach ($this->playlistCanale($canale) as $idPl => $titolo) if ($idPl !== $this->opz['playlist_sito']) foreach ($this->playlist($idPl) as $v) $this->appartenenze[$v][] = $titolo;
        return $this->appartenenze;
    }

    private static function chiave(string $t): string
    {
        return strtolower(trim(preg_replace('/\p{Mn}/u', '', \Normalizer::normalize($t, \Normalizer::FORM_D))));
    }

    /**
     * Categorie (tag Tagger del gruppo dei video) di un video, dalle sue playlist (documento al gruppo di lavoro v1.4):
     * prima la tabella kos.youtube_playlist_categorie («Playlist = Categoria», una per riga; «-» = nessuna), poi la
     * categoria del sito con lo stesso nome della playlist. Solo categorie già esistenti: [id tag => nome].
     */
    public function categorie(string $videoId): array
    {
        if ($this->tag === null) {
            $this->tag = [];
            $t = $this->modx->getOption('table_prefix') . 'tagger_tags';
            $st = $this->modx->prepare("SELECT id, tag FROM `$t` WHERE `group` = ?");
            if ($st && $st->execute([(int) $this->opz['gruppo_tag']])) foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $r) $this->tag[self::chiave($r['tag'])] = [(int) $r['id'], (string) $r['tag']];
        }
        $mappa = [];
        foreach (preg_split('/\R|;/', (string) $this->modx->getOption('kos.youtube_playlist_categorie', null, '')) as $riga) {
            if (!str_contains($riga, '=')) continue;
            [$pl, $cat] = array_map('trim', explode('=', $riga, 2));
            $mappa[self::chiave($pl)][] = $cat;
        }
        $out = [];
        foreach ($this->appartenenze()[$videoId] ?? [] as $pl) {
            $k = self::chiave($pl);
            foreach ($mappa[$k] ?? [$pl] as $cat) {
                if ($cat === '-' || $cat === '') continue;
                if (isset($this->tag[self::chiave($cat)])) { [$id, $nome] = $this->tag[self::chiave($cat)]; $out[$id] = $nome; }
                elseif (isset($mappa[$k])) $this->righe[] = "  ! categoria «{$cat}» (playlist «{$pl}») non esiste sul sito: da creare in Tagger o da correggere in kos.youtube_playlist_categorie";
            }
        }
        return $out;
    }

    private function assegnaCategorie(int $risorsa, array $categorie): void
    {
        $t = $this->modx->getOption('table_prefix') . 'tagger_tag_resources';
        $colonne = array_column($this->modx->query("SHOW COLUMNS FROM `$t`")->fetchAll(\PDO::FETCH_ASSOC), 'Field');
        foreach (array_keys($categorie) as $tag) {
            $campi = ['tag' => $tag, 'resource' => $risorsa] + (in_array('group', $colonne, true) ? ['group' => (int) $this->opz['gruppo_tag']] : []);
            $st = $this->modx->prepare("INSERT IGNORE INTO `$t` (`" . implode('`, `', array_keys($campi)) . '`) VALUES (' . implode(', ', array_fill(0, count($campi), '?')) . ')');
            $st->execute(array_values($campi));
        }
    }

    /* ------------------------------------------------------------------------------------------- pagine */

    /** segnaposto di un link a una pagina di kosgroup.com dentro il testo (diventa <a> in contenuto()) */
    public const LINK = "\u{E000}";
    /** segnaposto di un link a una pagina di anniazzurri.it (sito del gruppo): diventa <a> con il testo «anniazzurri.it» (23/12) */
    public const LINK_AA = "\u{E002}";

    /**
     * testo della descrizione YouTube senza hashtag e righe di soli link/social. I link a pagine di kosgroup.com restano,
     * come segnaposto del percorso (link interno assoluto, regola del progetto); gli altri link si tolgono, e con loro un
     * invito rimasto senza destinazione («Scopri di più:», «Info:») a fine riga (13/12).
     */
    public static function testo(string $d, bool $pulisci = true, bool $esterniAA = true, bool $invitiNuovi = true): array
    {
        $paragrafi = [];
        if ($pulisci) $d = Trascrizioni::bmp($d);
        foreach (preg_split('/\R{2,}/u', str_replace("\r", '', $d)) as $p) {
            $righe = [];
            foreach (explode("\n", $p) as $r) {
                $tolto = false;
                $r = preg_replace_callback('~https?://\S+~u', function ($m) use (&$tolto, $esterniAA) {
                    $u = rtrim($m[0], '.,;:!?)»"\'');
                    $resto = substr($m[0], strlen($u));
                    if (preg_match('~^https?://(?:www\.)?kosgroup\.com(/[^?#\s]*)?~i', $u, $k)) {
                        $path = '/' . trim($k[1] ?? '', '/');
                        return self::LINK . $path . self::LINK . $resto;
                    }
                    // pagine di anniazzurri.it (sito del gruppo): link esterno, come nel paragrafo delle strutture (23/12)
                    if ($esterniAA && preg_match('~^https?://(?:www\.)?anniazzurri\.it(/[^?#\s]*)?$~i', $u, $k)) {
                        return self::LINK_AA . 'https://anniazzurri.it/' . ltrim(rtrim($k[1] ?? '', '/'), '/') . self::LINK_AA . $resto;
                    }
                    $tolto = true;
                    return $resto;
                }, $r);
                $r = trim($r);
                // invito rimasto senza link: «… Scopri di più:», «… Scopri di più su», «… clicca qui» → tolto (23/12: anche senza i due punti)
                if ($tolto) $r = trim($invitiNuovi
                    ? preg_replace('/(?:^|(?<=[.!?…])\s*)[^.!?…:' . self::LINK . self::LINK_AA . ']{1,40}(?::|\s(?:su|qui|al link|al sito|sul sito))\s*$/iu', '', $r)
                    : preg_replace('/(?:^|(?<=[.!?…])\s*)[^.!?…:' . self::LINK . ']{1,40}:\s*$/u', '', $r));   // regola fino al 22/12
                $r = trim(preg_replace('/(?:^|\s)#[\p{L}\p{N}_]+/u', '', $r));
                if ($r === '' || preg_match('/^[\p{P}\p{S}\s]*$/u', $r) || preg_match('/^(seguici|iscriviti|follow|instagram|facebook|linkedin|sito|web)\b/iu', $r)) continue;
                $righe[] = $r;
            }
            if ($righe) $paragrafi[] = implode(' ', $righe);
        }
        return $paragrafi;
    }

    /**
     * Bozze già create con la versione precedente (link tolti, «Scopri di più:» rimasto da solo): se il testo è ancora
     * quello generato allora (nessuna modifica della redazione) lo rifà con i link a kosgroup.com. Solo bozze. 13/12.
     */
    public function aggiornaTesti(bool $scrivi): array
    {
        $bozze = [];
        foreach ($this->videoSito() as $yt => $pagine) foreach ($pagine as $p) if (!$p['pubblicata'] && !$p['cestino']) $bozze[$yt] = $p;
        $fatte = [];
        foreach ($this->dettagli(array_keys($bozze)) as $yt => $v) {
            $p = $bozze[$yt]; $r = $this->modx->getObject(modResource::class, $p['id']);
            // come li ha salvati il database a 3 byte: ogni carattere fuori dal piano base è diventato «????»
            $db = fn(string $x) => preg_replace('/[\x{10000}-\x{10FFFF}]/u', '????', $x);
            $grezzo = fn(array $par) => implode("\n", array_map(fn($x) => '<p>' . htmlspecialchars(trim($x), ENT_QUOTES | ENT_HTML5, 'UTF-8') . '</p>', $par));
            $senzaAA = $this->contenuto(self::testo($v['descrizione'], true, false, false));   // regole dal 13/12 al 22/12 (link ad anniazzurri.it tolti)
            $prime = [$db($grezzo(self::testoVecchio($v['descrizione']))), $db($this->contenutoGrezzo(self::testo($v['descrizione'], false))), $senzaAA, $db($senzaAA)];
            $nuovo = $this->contenuto(self::testo($v['descrizione']));
            $originale = (string) $r->get('content');
            $c = Strutture::senzaBlocco($originale);
            $codBlk = $this->st->codiciDaBlocco($originale);
            $descNuova = self::frase(self::senzaLink(self::testo($v['descrizione'])[0] ?? (string) $r->get('pagetitle')), 155);
            $descDb = (string) $r->get('description');
            $descPrime = [$db(self::frase(self::testoVecchio($v['descrizione'])[0] ?? '', 155)), $db(self::frase(self::senzaLink(self::testo($v['descrizione'], false)[0] ?? ''), 155)), self::frase(self::senzaLink(self::testo($v['descrizione'], true, false, false)[0] ?? ''), 155)];
            $cambiaDesc = $descDb !== $descNuova && in_array($descDb, $descPrime, true) && $descNuova !== '';
            if ($nuovo === $c && !$cambiaDesc) continue;
            if ($nuovo !== $c && !in_array($c, $prime, true)) { $this->righe[] = "= {$p['id']} /{$p['uri']}: testo modificato dopo l'importazione, non lo tocco"; continue; }
            $this->righe[] = "~ {$p['id']} /{$p['uri']}: " . ($nuovo !== $c ? 'testo (link a kosgroup.com e anniazzurri.it, emoji e lettere stilizzate)' : '') . ($cambiaDesc ? ($nuovo !== $c ? ' e ' : '') . 'description' : '');
            if (!$scrivi) continue;
            $prima = ['content' => $originale, 'description' => $descDb, 'introtext' => (string) $r->get('introtext'), 'tv' => $this->tv($p['id'], Trascrizioni::TV)];
            // stesso paragrafo delle strutture, senza le strutture che il testo nuovo collega già
            if ($nuovo !== $c) $r->set('content', $this->st->applica($nuovo, $codBlk));
            if ($cambiaDesc) $r->set('description', $descNuova);
            $r->save();
            foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/{$p['id']}.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/{$p['id']}.cache.php") ?: [])) as $f) @unlink($f);
            $fatte[] = [$p['id'], $prima];
        }
        if (!$fatte && !$this->righe) $this->righe[] = 'nessuna bozza da aggiornare';
        return $fatte;
    }

    /** la pulizia della descrizione fino al 12/12 (tutti i link tolti): serve solo a riconoscere i testi non modificati */
    private static function testoVecchio(string $d): array
    {
        $paragrafi = [];
        foreach (preg_split('/\R{2,}/u', str_replace("\r", '', $d)) as $p) {
            $righe = [];
            foreach (explode("\n", $p) as $r) {
                $r = trim(preg_replace('~https?://\S+~u', '', $r));
                $r = trim(preg_replace('/(?:^|\s)#[\p{L}\p{N}_]+/u', '', $r));
                if ($r === '' || preg_match('/^[\p{P}\p{S}\s]*$/u', $r) || preg_match('/^(seguici|iscriviti|follow|instagram|facebook|linkedin|sito|web)\b/iu', $r)) continue;
                $righe[] = $r;
            }
            if ($righe) $paragrafi[] = implode(' ', $righe);
        }
        return $paragrafi;
    }

    /** testo semplice (description, controlli): il link a kosgroup.com non compare */
    public static function senzaLink(string $t): string
    {
        $t = preg_replace('/\s*[^.!?…:' . self::LINK_AA . ']{1,40}(?::|\s(?:su|qui))\s*' . self::LINK_AA . '[^' . self::LINK_AA . ']*' . self::LINK_AA . '|' . self::LINK_AA . '[^' . self::LINK_AA . ']*' . self::LINK_AA . '/iu', '', $t);
        return trim(preg_replace('/\s*[^.!?…:' . self::LINK . ']{1,40}:\s*' . self::LINK . '[^' . self::LINK . ']*' . self::LINK . '|' . self::LINK . '[^' . self::LINK . ']*' . self::LINK . '/u', '', $t));
    }

    /**
     * Paragrafi in HTML; i segnaposto diventano link [[~id]] con il titolo della pagina come testo. Un percorso
     * che non corrisponde a una pagina pubblicata si toglie, con l'invito che lo precede.
     */
    /** contenuto() come lo produceva la versione del 13/12 mattina (senza pulizia dei caratteri): solo per il confronto */
    private function contenutoGrezzo(array $par): string
    {
        $out = [];
        foreach ($par as $p) {
            $h = str_replace(['[[', ']]', '{{', '}}'], ['&#91;&#91;', '&#93;&#93;', '&#123;&#123;', '&#125;&#125;'], htmlspecialchars(trim($p), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $h = preg_replace_callback('/' . self::LINK . '([^' . self::LINK . ']*)' . self::LINK . '/u', function ($m) {
                $uri = trim($m[1], '/');
                $r = $uri === '' ? null : $this->modx->getObject(modResource::class, ['uri:IN' => [$uri, "$uri/"], 'published' => 1, 'deleted' => 0, 'context_key' => 'web']);
                if (!$r) return "\u{E001}";
                return '<a href="[[~' . (int) $r->get('id') . ']]">' . htmlspecialchars(trim((string) ($r->get('menutitle') ?: $r->get('pagetitle'))), ENT_QUOTES) . '</a>';
            }, $h);
            $h = trim(preg_replace('/\s*[^.!?…:<>]{1,40}:\s*\x{E001}|\x{E001}/u', '', $h));
            if ($h !== '') $out[] = "<p>$h</p>";
        }
        return implode("\n", $out);
    }

    public function contenuto(array $par): string
    {
        $out = [];
        foreach ($par as $p) {
            $h = Trascrizioni::html($p);
            $h = preg_replace_callback('/' . self::LINK . '([^' . self::LINK . ']*)' . self::LINK . '/u', function ($m) {
                $uri = trim($m[1], '/');
                $r = $uri === '' ? null : $this->modx->getObject(modResource::class, ['uri:IN' => [$uri, "$uri/"], 'published' => 1, 'deleted' => 0, 'context_key' => 'web']);
                if (!$r) return "\u{E001}";
                $t = trim((string) ($r->get('menutitle') ?: $r->get('pagetitle')));
                // [[~id]]: indipendente dall'alias; con link_tag_scheme = abs MODX lo scrive come /percorso (regola del progetto)
                return '<a href="[[~' . (int) $r->get('id') . ']]">' . htmlspecialchars($t, ENT_QUOTES) . '</a>';
            }, $h);
            $h = trim(preg_replace('/\s*[^.!?…:<>]{1,40}:\s*\x{E001}|\x{E001}/u', '', $h));
            $h = preg_replace_callback('/' . self::LINK_AA . '([^' . self::LINK_AA . ']*)' . self::LINK_AA . '/u',
                fn($m) => '<a href="' . htmlspecialchars($m[1], ENT_QUOTES) . '" target="_blank" rel="noopener">anniazzurri.it</a>', $h);
            if ($h !== '') $out[] = "<p>$h</p>";
        }
        return implode("\n", $out);
    }

    public static function frase(string $t, int $max): string
    {
        $t = trim(preg_replace('/\s+/u', ' ', $t));
        if (mb_strlen($t) <= $max) return $t;
        $taglio = mb_substr($t, 0, $max);
        // fine frase, ma non dopo un'abbreviazione (Dott., Dr., Prof., ecc.) o un'iniziale
        if (preg_match('/^(.{60,}?(?<!\bDott|\bDr|\bProf|\bSig|\bssa|\bS|\bp|\bes|\becc|\b[A-Z])[.!?])\s(?!.{0,}(?<!\bDott|\bDr|\bProf|\bSig|\bssa|\b[A-Z])[.!?]\s)/u', $taglio . ' ', $m)) return $m[1];
        return rtrim(mb_substr($taglio, 0, (int) mb_strrpos($taglio, ' ')), ' ,;:') . '…';
    }

    /** alias come quelli delle pagine video esistenti: minuscole ASCII, trattini, al massimo 80 caratteri a parola intera */
    public static function alias(string $titolo): string
    {
        $t = \Normalizer::normalize(str_replace(['’', "'", '´', '`'], ' ', $titolo), \Normalizer::FORM_D);
        $t = strtolower(preg_replace('/\p{Mn}/u', '', $t));
        $t = trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-');
        if (strlen($t) > 80) {
            $t = rtrim(substr($t, 0, (int) strrpos(substr($t, 0, 81), '-')), '-');
            // un indirizzo tagliato non finisce con un articolo, una preposizione o una congiunzione (…-per-la, …-e)
            $t = preg_replace('/(?:-(?:a|ad|al|alla|alle|allo|agli|ai|con|da|dal|dalla|dei|del|della|delle|di|e|ed|il|in|la|le|lo|gli|i|nel|nella|nei|per|su|sul|sulla|tra|fra|un|una|uno|o|dott|dott-ssa|ssa))+$/', '', $t);
        }
        return $t;
    }

    /** cartella dell'anno sotto Video (la crea, se manca, copiando le impostazioni dell'anno più recente) */
    private function cartellaAnno(string $anno, bool $scrivi, array &$creati): ?modResource
    {
        $radice = $this->radice();
        $c = $this->modx->getObject(modResource::class, ['parent' => $radice->get('id'), 'alias' => $anno, 'deleted' => 0]);
        if ($c || !$scrivi) return $c;
        $modello = $this->modx->getObject(modResource::class, $this->modx->newQuery(modResource::class, ['parent' => $radice->get('id'), 'isfolder' => 1, 'deleted' => 0])->sortby('alias', 'DESC'));
        if (!$modello) throw new \RuntimeException('nessuna cartella dell\'anno da copiare sotto Video');
        $c = $this->modx->newObject(modResource::class);
        $campi = $modello->toArray();
        foreach (['id', 'uri', 'createdon', 'editedon', 'editedby', 'publishedon', 'publishedby', 'content'] as $k) unset($campi[$k]);
        $c->fromArray($campi);
        $c->set('pagetitle', $anno); $c->set('longtitle', ''); $c->set('alias', $anno); $c->set('description', '');
        $c->set('menuindex', (int) $modello->get('menuindex') + 1); $c->set('createdon', time()); $c->set('createdby', 1);
        if ($c->get('published')) $c->set('publishedon', time());
        $c->save();
        $c->set('uri', $c->getAliasPath($anno)); $c->save();
        $creati['cartelle'][] = (int) $c->get('id');
        $this->righe[] = "cartella /{$c->get('uri')} creata (id {$c->get('id')}, come /{$modello->get('uri')})";
        return $c;
    }

    private function miniatura(array $v, string $alias, bool $scrivi, array &$creati): string
    {
        $rel = "{$this->opz['miniature']}/$alias.jpg";
        $file = MODX_BASE_PATH . $rel;
        if (is_file($file)) $rel = "{$this->opz['miniature']}/$alias-{$v['id']}.jpg";
        if (!$scrivi) return $rel;
        $file = MODX_BASE_PATH . $rel;
        if ($v['miniatura'] === '') { $this->righe[] = "  ! {$v['id']}: nessuna miniatura su YouTube"; return ''; }
        [$stato, $dati] = $this->http($v['miniatura']);
        $img = $stato === 200 ? @imagecreatefromstring($dati) : false;
        if (!$img) { $this->righe[] = "  ! {$v['id']}: miniatura non scaricata (HTTP $stato)"; return ''; }
        [$w, $h] = [$this->opz['larghezza'], $this->opz['altezza']];
        $sw = imagesx($img); $sh = imagesy($img);
        $scala = max($w / $sw, $h / $sh);
        $cw = (int) round($w / $scala); $chh = (int) round($h / $scala);
        $dst = imagecreatetruecolor($w, $h);
        imagecopyresampled($dst, $img, 0, 0, (int) (($sw - $cw) / 2), (int) (($sh - $chh) / 2), $w, $h, $cw, $chh);
        imageinterlace($dst, true);
        is_dir(dirname($file)) || mkdir(dirname($file), 0755, true);
        foreach ([82, 76, 70, 64] as $q) { imagejpeg($dst, $file, $q); clearstatcache(); if (filesize($file) <= $this->opz['tetto_byte']) break; }
        @chmod($file, 0644);
        $creati['file'][] = $rel;
        // varianti WebP (libreria comune del sito, come al caricamento dal pannello)
        $lib = MODX_CORE_PATH . 'components/kosseogeo/Immagini.php';
        if (is_file($lib)) {
            require_once $lib;
            try { (new \KosSeoGeo\Immagini(MODX_BASE_PATH, ['solo_webp' => (string) $this->modx->getOption('kosseogeo.img_solo_webp', null, '0') === '1']))->varianti($file, true); }
            catch (\Throwable $e) { $this->righe[] = "  ! varianti WebP di /$rel: {$e->getMessage()}"; }
        }
        return $rel;
    }

    /** crea la pagina (bozza) di un video; restituisce l'id, o 0 in prova */
    public function crea(array $v, bool $scrivi, array &$creati): int
    {
        $data = (new \DateTimeImmutable($v['pubblicato']))->setTimezone(new \DateTimeZone($this->opz['fuso']));
        $anno = $data->format('Y');
        $cartella = $this->cartellaAnno($anno, $scrivi, $creati);
        $titolo = trim(preg_replace('/\s+/u', ' ', Trascrizioni::bmp($v['titolo'])));
        $par = self::testo($v['descrizione']);
        $base = self::alias($titolo) ?: strtolower($v['id']);
        $alias = $base; $n = 2;
        while ($cartella && $this->modx->getCount(modResource::class, ['parent' => $cartella->get('id'), 'alias' => $alias])) $alias = $base . '-' . $n++;
        $lungo = $titolo . ' (video) | KOS';
        $desc = self::frase(self::senzaLink($par[0] ?? $titolo), 155);
        $pronta = !$this->tr->mancanti();
        $categorie = $this->categorie($v['id']);
        $this->righe[] = sprintf('+ %s  %s  «%s»  → /%s/%s/%s (bozza%s%s)', $v['id'], $data->format('d/m/Y'), $titolo, $this->opz['radice_uri'], $anno, $alias,
            $par ? '' : ', senza descrizione su YouTube', $pronta ? ', con trascrizione' : '') . ($categorie ? '; categorie: ' . implode(', ', $categorie) : '; nessuna categoria');
        if (!$scrivi) return 0;
        // trascrizione dai sottotitoli (e testi generati se su YouTube non c'è descrizione); se non riesce, la bozza nasce
        // senza e il giro delle trascrizioni la completa più tardi (i sottotitoli automatici arrivano dopo qualche ora)
        $blocco = ''; $gen = null; $bloccata = null;
        if ($pronta) {
            try {
                $gen = $this->tr->trascrivi($v['id'], $titolo, $v['descrizione']);
                if ($gen && $gen['bloccata']) { $this->righe[] = '  ! testimonianza di un paziente: trascrizione e testi NON scritti (serve il consenso: id in kos.youtube_trascrizione_consenso)'; $bloccata = $gen; $gen = null; }
                if ($gen) $blocco = Trascrizioni::blocco($gen['trascrizione']);
                else $this->righe[] = '  trascrizione non disponibile: al prossimo giro';
            } catch (\Throwable $e) { $this->righe[] = "  ! trascrizione: {$e->getMessage()}"; }
        }
        if (!$par && $gen) { $par = [trim((string) $gen['descrizione'])]; $desc = $gen['description']; }
        // testimonianza senza consenso e senza descrizione su YouTube: solo una descrizione generica, senza dati personali (13/12)
        if (!$par && $bloccata && trim((string) ($bloccata['neutra'] ?? '')) !== '') { $par = [Trascrizioni::bmp(trim((string) $bloccata['neutra']))]; $desc = self::frase(Trascrizioni::bmp((string) ($bloccata['neutra_description'] ?: $bloccata['neutra'])), 155); }
        $mini = $this->miniatura($v, $alias, true, $creati);
        // impostazioni copiate dall'ultima pagina video pubblicata (template, cache, ricerca, editor)
        $modello = $this->modx->getObject(modResource::class, $this->modx->newQuery(modResource::class, ['template' => $this->idTemplate(), 'published' => 1, 'deleted' => 0])->sortby('publishedon', 'DESC'));
        $r = $this->modx->newObject($modello ? $modello->get('class_key') : modResource::class);
        $campi = $modello ? array_intersect_key($modello->toArray(), array_flip(['class_key', 'template', 'context_key', 'content_type', 'cacheable', 'searchable', 'richtext', 'hidemenu'])) : ['template' => $this->idTemplate(), 'context_key' => 'web'];
        $r->fromArray($campi);
        $r->fromArray([
            'pagetitle'   => $titolo,
            'longtitle'   => mb_strlen($lungo) <= 65 ? $lungo : '',
            'description' => $desc,
            'introtext'   => $gen && !self::testo($v['descrizione']) ? (string) $gen['introduzione'] : '',
            'content'     => $this->st->applica($this->contenuto($par), $this->strutturePer($titolo, (string) $v['descrizione'], $gen ? implode("\n", $gen['trascrizione']) : '')),
            'alias'       => $alias,
            'parent'      => (int) $cartella->get('id'),
            'published'   => 0,
            'deleted'     => 0,
            'createdon'   => time(),
            'createdby'   => 1,
        ]);
        if (!$r->save()) throw new \RuntimeException("salvataggio della pagina di {$v['id']} non riuscito");
        $r->set('uri', $r->getAliasPath($alias)); $r->save();
        $r->setTVValue('embedCode', $v['id']);
        $r->setTVValue('videoData', $data->format('Y-m-d H:i:s'));
        if ($mini !== '') $r->setTVValue('infoImage', $mini);
        if ($blocco !== '') $r->setTVValue(Trascrizioni::TV, $blocco);
        if ($categorie) $this->assegnaCategorie((int) $r->get('id'), $categorie);
        $creati['risorse'][] = (int) $r->get('id');
        $this->righe[] = "  creata la bozza {$r->get('id')}" . ($mini !== '' ? ", miniatura /$mini" : '');
        if ($bloccata) $this->tr->segnala((int) $r->get('id'), $titolo, (string) $r->get('uri'), false, $bloccata, false, 'testimonianza di un paziente: NON pubblicata, serve il consenso');
        if ($gen) $this->righe[] = '  trascrizione nell\'elenco da rivedere: ' . basename($this->tr->segnala((int) $r->get('id'), $titolo, (string) $r->get('uri'), false, $gen, !self::testo($v['descrizione'])));
        return (int) $r->get('id');
    }

    /* ------------------------------------------------------------------------------------------- elenco per la redazione */

    /** playlist pubbliche del canale: id playlist => titolo */
    public function playlistCanale(string $canaleId): array
    {
        $out = []; $pagina = null;
        do {
            $d = $this->api('playlists', ['part' => 'snippet', 'channelId' => $canaleId, 'maxResults' => 50] + ($pagina ? ['pageToken' => $pagina] : []));
            foreach ($d['items'] ?? [] as $p) $out[$p['id']] = (string) $p['snippet']['title'];
            $pagina = $d['nextPageToken'] ?? null;
        } while ($pagina);
        return $out;
    }

    /**
     * CSV (separatore «;», UTF-8 con BOM: si apre in Excel) di tutti i video pubblici del canale, per la scelta della
     * redazione: stato rispetto al sito, playlist di appartenenza, colonna «Importare (sì/no)» vuota.
     */
    public function elencoCsv(string $file): int
    {
        [$canaleId, $caricamenti] = $this->canale();
        $tutti = $this->playlist($caricamenti);
        $scelti = $this->opz['playlist_sito'] !== '' ? $this->videoPlaylistSito() : [];
        $sito = $this->videoSito();
        $det = $this->dettagli(array_merge($tutti, $scelti));
        $pl = $this->playlistCanale($canaleId);
        $appartiene = $this->appartenenze();
        $f = fopen($file, 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['Nella playlist del sito (sì/no)', 'Stato', 'Data', 'Titolo', 'Durata', 'Playlist', 'Categorie sul sito', 'Descrizione su YouTube', 'Link', 'Id'], ';');
        uasort($det, fn($a, $b) => strcmp($b['pubblicato'], $a['pubblicato']));
        $n = 0;
        foreach ($det as $id => $v) {
            $nella = in_array($id, $scelti, true);
            $m = $this->motivoScarto($v);
            $st = isset($sito[$id]) ? 'sul sito: /' . $sito[$id][0]['uri'] . ($sito[$id][0]['pubblicata'] ? '' : ' (bozza)') . ($nella ? '' : ' — NON nella playlist')
                : ($m !== '' ? "non importabile: $m" : ($nella ? 'nella playlist: bozza al prossimo giro' : ''));
            $d = (new \DateTimeImmutable($v['pubblicato']))->setTimezone(new \DateTimeZone($this->opz['fuso']));
            fputcsv($f, [$nella ? 'sì' : 'no', $st, $d->format('d/m/Y'), $v['titolo'], sprintf('%d:%02d', intdiv($v['secondi'], 60), $v['secondi'] % 60),
                implode(' | ', $appartiene[$id] ?? []), implode(', ', $this->categorie($id)), self::testo($v['descrizione']) ? 'sì' : 'no', "https://www.youtube.com/watch?v=$id", $id], ';');
            $n++;
        }
        fclose($f);
        $this->righe[] = "elenco: $n video in $file (" . count($scelti) . ' nella playlist del sito); playlist pubbliche del canale: ' . (implode(', ', array_map(fn($k, $t) => "$t ($k)", array_keys($pl), $pl)) ?: 'nessuna');
        return $n;
    }

    /**
     * Elenco una tantum (13/12) per popolare la playlist del sito: id YouTube di tutte le pagine video del sito
     * (bozze e pubblicate, non nel cestino), uno per riga. Nessun dato personale.
     */
    public function elencoSito(string $file): array
    {
        $bozze = 0; $pubbl = 0; $ids = [];
        foreach ($this->videoSito() as $yt => $pagine) {
            $attive = array_filter($pagine, fn($p) => !$p['cestino']);
            if (!$attive) continue;
            $ids[] = $yt;
            if (array_filter($attive, fn($p) => $p['pubblicata'])) $pubbl++; else $bozze++;
        }
        file_put_contents($file, implode("\n", $ids) . "\n");
        return ['totale' => count($ids), 'bozze' => $bozze, 'pubblicate' => $pubbl];
    }

    /** confronto tra le pagine video del sito e la playlist del sito (chiave API): [mancanti nella playlist, nella playlist senza pagina] */
    public function verificaSito(): array
    {
        $scelti = $this->videoPlaylistSito();
        $sito = array_keys(array_filter($this->videoSito(), fn($pp) => (bool) array_filter($pp, fn($p) => !$p['cestino'])));
        return ['playlist' => count($scelti), 'sito' => count($sito), 'mancanti' => array_values(array_diff($sito, $scelti)), 'senza_pagina' => array_values(array_diff($scelti, $sito))];
    }

    /* ------------------------------------------------------------------------------------------- trascrizioni */

    /**
     * Compila la TV videoTrascrizione delle pagine video del sito che non l'hanno (pubblicate e bozze; solo video del
     * canale autorizzato). Se la pagina non ha testo, compila anche testo, description e introtext vuoti; i campi già
     * scritti non si toccano. $soloId: una pagina sola; $rifai: riscrive anche i blocchi esistenti.
     * Restituisce [[id, campi di prima], ...] per il ripristino.
     */
    public function trascriviPagine(bool $scrivi, int $max = 10, int $soloId = 0, bool $rifai = false, bool $neutre = false): array
    {
        if ($m = $this->tr->mancanti()) { $this->righe[] = 'trascrizioni: mancano le impostazioni ' . implode(', ', $m); return []; }
        $fatte = []; $n = 0; $idCanale = null;
        foreach ($this->videoSito() as $yt => $pagine) {
            foreach ($pagine as $p) {
                if ($p['cestino'] || ($soloId && $p['id'] !== $soloId)) continue;
                $r = $this->modx->getObject(modResource::class, $p['id']);
                $c = (string) $r->get('content');
                $cb = Strutture::senzaBlocco($c);   // il testo senza il paragrafo delle strutture citate
                $tvPrima = $this->tv($p['id'], Trascrizioni::TV);
                if (trim($tvPrima) !== '' && !$rifai) continue;
                $es = $rifai ? null : $this->tr->esito($yt);
                // --descrizioni-neutre: solo le testimonianze bloccate con la pagina senza testo
                if ($neutre) {
                    if ($this->tr->esito($yt) !== 'testimonianza' || $this->tr->consenso($yt)) continue;
                    // già con la descrizione generica ma con la description uguale al titolo (prima versione, 13/12): la description
                    // si ricava dal testo, senza richiamare Gemini
                    if (trim(strip_tags($cb)) !== '') {
                        if (trim((string) $r->get('description')) === trim((string) $r->get('pagetitle')) && $tvPrima === '') {
                            $d = self::frase(html_entity_decode(strip_tags($cb), ENT_QUOTES | ENT_HTML5, 'UTF-8'), 155);
                            $this->righe[] = "~ {$p['id']} /{$p['uri']}: description dal testo generico: «$d»";
                            if ($scrivi) {
                                $fatte[] = [$p['id'], ['content' => $c, 'description' => (string) $r->get('description'), 'introtext' => (string) $r->get('introtext'), 'tv' => $tvPrima]];
                                $r->set('description', $d); $r->save();
                                foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/{$p['id']}.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/{$p['id']}.cache.php") ?: [])) as $f) @unlink($f);
                            }
                        }
                        continue;
                    }
                }
                elseif ($es === 'senza-parlato' || ($es === 'testimonianza' && !$this->tr->consenso($yt))) continue;
                if ($n >= $max) { $this->righe[] = "trascrizioni: limite di $max pagine per giro raggiunto"; break 2; }
                $n++;
                if (!$scrivi) { $this->righe[] = "~ {$p['id']} /{$p['uri']}: trascrizione da aggiungere ($yt)"; continue; }
                try {
                    // solo i video del canale KOS: i video di altri canali incorporati nelle pagine non si trascrivono
                    $idCanale ??= $this->canale()[0];
                    $dv = $this->dettagli([$yt])[$yt] ?? [];
                    if (($dv['canale'] ?? '') !== $idCanale || ($dv['privacy'] ?? '') !== 'public') { $this->righe[] = "= {$p['id']} /{$p['uri']}: video non del canale KOS o non pubblico, niente trascrizione"; continue; }
                    $gen = $this->tr->trascrivi($yt, (string) $r->get('pagetitle'), trim(html_entity_decode(strip_tags((string) $r->get('introtext') . ' ' . $cb), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                    if (!$gen) { $this->righe[] = "= {$p['id']} /{$p['uri']}: trascrizione non disponibile"; continue; }
                    if ($gen['bloccata'] && trim(strip_tags($cb)) === '' && trim((string) ($gen['neutra'] ?? '')) !== '') {
                        // pagina senza testo: descrizione generica, senza dati personali; la trascrizione resta fuori
                        $this->tr->segnaEsito($yt, 'testimonianza');
                        $prima = ['content' => $c, 'description' => (string) $r->get('description'), 'introtext' => (string) $r->get('introtext'), 'tv' => $tvPrima];
                        $r->set('content', $this->st->applica('<p>' . Trascrizioni::html((string) $gen['neutra']) . '</p>', $p['pubblicata'] ? [] : $this->strutturePer((string) $r->get('pagetitle'), (string) ($dv['descrizione'] ?? ''), '', $c)));
                        if (in_array(trim((string) $r->get('description')), ['', trim((string) $r->get('pagetitle'))], true)) $r->set('description', self::frase(Trascrizioni::bmp((string) ($gen['neutra_description'] ?: $gen['neutra'])), 155));
                        $r->save();
                        foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/{$p['id']}.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/{$p['id']}.cache.php") ?: [])) as $f) @unlink($f);
                        $this->tr->segnala($p['id'], (string) $r->get('pagetitle'), $p['uri'], (bool) $p['pubblicata'], $gen, true, 'testimonianza: trascrizione NON pubblicata; scritta solo una descrizione generica senza dati personali (da rileggere)');
                        $fatte[] = [$p['id'], $prima];
                        $this->righe[] = "~ {$p['id']} /{$p['uri']}: testimonianza, solo descrizione generica: «" . mb_substr(trim((string) $gen['neutra']), 0, 120) . '»';
                        continue;
                    }
                    if ($gen['bloccata']) {
                        $this->tr->segnaEsito($yt, 'testimonianza');
                        $this->tr->segnala($p['id'], (string) $r->get('pagetitle'), $p['uri'], (bool) $p['pubblicata'], $gen, false, 'testimonianza di un paziente: NON pubblicata, serve il consenso');
                        $this->righe[] = "! {$p['id']} /{$p['uri']}: testimonianza di un paziente, trascrizione NON scritta (serve il consenso: id $yt in kos.youtube_trascrizione_consenso)"; continue;
                    }
                } catch (\Throwable $e) {
                    if (str_contains($e->getMessage(), 'non c\'è parlato')) $this->tr->segnaEsito($yt, 'senza-parlato');
                    $this->righe[] = "! {$p['id']} /{$p['uri']}: {$e->getMessage()}"; continue;
                }
                $prima = ['content' => $c, 'description' => (string) $r->get('description'), 'introtext' => (string) $r->get('introtext'), 'tv' => $tvPrima];
                $senzaTesto = trim(strip_tags($cb)) === '';
                $nuovoC = $senzaTesto ? '<p>' . Trascrizioni::html((string) $gen['descrizione']) . '</p>' : $c;
                // strutture citate, ora anche dalla trascrizione: solo sulle bozze (16/12)
                if (!$p['pubblicata']) $nuovoC = $this->st->applica($nuovoC, $this->strutturePer((string) $r->get('pagetitle'), (string) ($dv['descrizione'] ?? ''), implode("\n", $gen['trascrizione']), $c));
                elseif ($senzaTesto && Strutture::blocco($c) !== '') $nuovoC .= "\n" . ltrim(Strutture::blocco($c));
                if ($nuovoC !== $c) $r->set('content', $nuovoC);
                if (trim((string) $r->get('description')) === '') $r->set('description', $gen['description']);
                if (trim((string) $r->get('introtext')) === '') $r->set('introtext', $gen['introduzione']);
                $r->save();
                $r->setTVValue(Trascrizioni::TV, Trascrizioni::blocco($gen['trascrizione']));
                foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/{$p['id']}.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/{$p['id']}.cache.php") ?: [])) as $f) @unlink($f);
                $this->tr->segnala($p['id'], (string) $r->get('pagetitle'), $p['uri'], (bool) $p['pubblicata'], $gen, $senzaTesto || $prima['description'] === '' || $prima['introtext'] === '');
                $fatte[] = [$p['id'], $prima];
                $this->righe[] = "~ {$p['id']} /{$p['uri']}: trascrizione aggiunta (" . count($gen['trascrizione']) . ' paragrafi)' . ($senzaTesto ? ', con testo generato' : '');
            }
        }
        if (!$n) $this->righe[] = $soloId ? "trascrizioni: la pagina $soloId ha già la trascrizione, ha un esito registrato (senza parlato, testimonianza) o non è una pagina video" : 'trascrizioni: tutte le pagine video hanno già la trascrizione o un esito registrato';
        return $fatte;
    }

    /* ------------------------------------------------------------------------------------------- strutture citate */

    /**
     * Codici delle strutture citate: riconoscimento dal titolo e dalla descrizione YouTube più Gemini sul testo
     * (titolo, descrizione e trascrizione; trascrizione vuota per le testimonianze senza consenso).
     */
    public function strutturePer(string $titolo, string $descrizione, string $trascrizione, string $contenuto = ''): array
    {
        $cod = $this->st->dalTesto("$titolo\n$descrizione");
        if (!$this->tr->mancanti()) {
            try { $cod = array_merge($cod, $this->st->filtraResidenze($this->tr->struttureCitate($titolo, $descrizione, $trascrizione, $this->st->perGemini()), "$titolo\n$descrizione\n$trascrizione")); }
            catch (\Throwable $e) {
                // Gemini non ha risposto: si aggiunge solo, il paragrafo già scritto non perde strutture
                $cod = array_merge($this->st->codiciDaBlocco($contenuto), $cod);
                $this->righe[] = "  ! strutture citate: {$e->getMessage()} (solo il riconoscimento dal testo; il paragrafo esistente resta)";
            }
        }
        return $this->st->validi($this->st->preferisciNomeLungo($cod, "$titolo\n$descrizione"));
    }

    /** --strutture: paragrafo delle strutture citate sulle bozze (le pagine pubblicate non si toccano, 16/12) */
    public function aggiornaStrutture(bool $scrivi, int $soloId = 0): array
    {
        $bozze = [];
        foreach ($this->videoSito() as $yt => $pagine) foreach ($pagine as $p)
            if (!$p['pubblicata'] && !$p['cestino'] && (!$soloId || $p['id'] === $soloId)) $bozze[$yt] = $p;
        $fatte = [];
        foreach ($this->dettagli(array_keys($bozze)) as $yt => $v) {
            $p = $bozze[$yt]; $r = $this->modx->getObject(modResource::class, $p['id']);
            $c = (string) $r->get('content');
            $tv = $this->tv($p['id'], Trascrizioni::TV);
            $racconto = $this->tr->esito($yt) === 'testimonianza' && !$this->tr->consenso($yt);
            $trascr = $racconto ? '' : trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br'], ["\n", "\n<br"], $tv)), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $cod = $this->strutturePer((string) $r->get('pagetitle'), (string) $v['descrizione'], $trascr, $c);
            $nuovo = $this->st->applica($c, $cod);
            if ($nuovo === $c) continue;
            $this->righe[] = "~ {$p['id']} /{$p['uri']}: " . ($this->st->nomi($cod) ?: 'paragrafo tolto') . ($racconto ? ' (testimonianza: solo titolo e descrizione)' : '');
            if (!$scrivi) continue;
            $fatte[] = [$p['id'], ['content' => $c, 'description' => (string) $r->get('description'), 'introtext' => (string) $r->get('introtext'), 'tv' => $tv]];
            $r->set('content', $nuovo); $r->save();
            foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/{$p['id']}.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/{$p['id']}.cache.php") ?: [])) as $f) @unlink($f);
        }
        if (!$fatte && !$this->righe) $this->righe[] = 'nessuna bozza da aggiornare';
        return $fatte;
    }

    /* ------------------------------------------------------------------------------------------- giro completo */

    /**
     * Un giro: piano, poi (con $scrivi) le bozze dei video nuovi. Oltre soglia_nuovi video nuovi non scrive nulla,
     * salvo $forza (protegge da un'aggiunta in blocco alla playlist del sito o da una playlist sbagliata).
     * Restituisce ['piano' => ..., 'creati' => ['risorse' => [], 'cartelle' => [], 'file' => []], 'fermo' => motivo|null].
     */
    public function esegui(bool $scrivi, bool $forza = false): array
    {
        $p = $this->piano();
        $c = $p['canale'];
        $this->righe[] = "canale {$c['nome']} ({$c['id']}); playlist del sito {$this->opz['playlist_sito']}: {$c['scelti']} video";
        $this->righe[] = "sul sito: {$p['sul_sito']}; nuovi: " . count($p['nuovi']) . '; scartati: ' . count($p['scartati']) . '; da controllare: ' . count($p['segnalati']);
        foreach ($p['scartati'] as [$v, $motivo]) $this->righe[] = sprintf('- %s  «%s»: %s', $v['id'], $v['titolo'], $motivo);
        foreach ($p['segnalati'] as [$id, $pagine, $motivo]) $this->righe[] = sprintf('! %s  %s: %s', $id, implode(', ', array_map(fn($x) => "{$x['id']} /{$x['uri']}" . ($x['pubblicata'] ? '' : ' (non pubblicata)'), $pagine)), $motivo);
        $creati = ['risorse' => [], 'cartelle' => [], 'file' => []];
        $fermo = null;
        if (count($p['nuovi']) > $this->opz['soglia_nuovi'] && !$forza) {
            $fermo = count($p['nuovi']) . " video nuovi, oltre la soglia di {$this->opz['soglia_nuovi']}: niente creato (controllare la playlist del sito, poi --forza)";
        }
        foreach ($p['nuovi'] as $v) $this->crea($v, $scrivi && !$fermo, $creati);
        if ($fermo) $this->righe[] = "FERMO: $fermo";
        return ['piano' => $p, 'creati' => $creati, 'fermo' => $fermo];
    }
}
