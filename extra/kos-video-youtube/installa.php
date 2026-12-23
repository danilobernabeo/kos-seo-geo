<?php
/**
 * installa.php — sincronizzazione YouTube → sezione Video di kosgroup.com (lavoro extra kos-video-youtube, 10/12).
 *
 *   php extra/kos-video-youtube/installa.php /www              prova
 *   php extra/kos-video-youtube/installa.php /www --scrivi
 *   php extra/kos-video-youtube/installa.php /www --ripristina <backup>/ripristino.json [--scrivi]
 *
 * Cosa fa (backup e ripristino a ogni --scrivi):
 *   1. copia la libreria (core/components/kosvideoyoutube/Sincronizza.php) e lo script del cron
 *      (core/cron/kos-video-youtube.php);
 *   2. crea le impostazioni di sistema che mancano, senza toccare quelle già compilate:
 *      kos.youtube_api_key (chiave della YouTube Data API), kos.youtube_canale (@KOSGroupIT),
 *      kos.youtube_playlist_sito (id della playlist «Sito kosgroup.com», «Non in elenco»: i video da pubblicare),
 *      kos.youtube_attiva (0: il cron non fa nulla finché non vale 1); toglie kos.youtube_playlist_esclusi e
 *      kos.youtube_video_esclusi, non più usate dal 13/12 (il ripristino le rimette com'erano);
 *   3. TV videoTrascrizione (area di testo, senza editor visuale) assegnata al template video, e nel template la riga
 *      [[*videoTrascrizione]] subito dopo [[*content]]: il blocco richiudibile «Trascrizione del video»;
 *   4. snippet syncYoutubeVideos (carosello «Parola ai nostri esperti» di Villa dei Pini): la chiave scritta nel codice
 *      passa in kos.youtube_api_key (se l'impostazione è vuota) e lo snippet la legge da lì. La chiave non si stampa.
 * La riga del crontab la aggiunge Danilo (vedi README).
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
$DIR = __DIR__;
$opt = []; $pos = [];
$args = array_slice($argv, 1);
for ($i = 0; $i < count($args); $i++) {
    if ($args[$i] === '--ripristina') { $opt['ripristina'] = $args[++$i] ?? ''; continue; }
    if (preg_match('/^--([a-z-]+)(?:=(.*))?$/s', $args[$i], $m)) $opt[$m[1]] = $m[2] ?? true; else $pos[] = $args[$i];
}
$scrivi = isset($opt['scrivi']);
$webroot = rtrim($pos[0] ?? '', '/');
if ($webroot === '' || !is_file("$webroot/config.core.php")) { fwrite(STDERR, "Uso: php installa.php /www [--scrivi]\n"); exit(1); }
require "$webroot/config.core.php";
require MODX_CORE_PATH . 'vendor/autoload.php';
use MODX\Revolution\{modX, modSnippet, modSystemSetting, modTemplate, modTemplateVar, modTemplateVarTemplate};
$modx = modX::getInstance();
$modx->initialize('mgr');
// cache (regola del 14/12): impostazioni ed elementi, più le sole pagine con il template video; niente svuotamento del sito
$svuotaVideo = function () use ($modx): int {
    $modx->cacheManager->refresh(['system_settings' => [], 'scripts' => []]);
    $t = $modx->getObject(modTemplate::class, ['templatename' => 'video']); $n = 0;
    // id letti con una query diretta: dopo refresh() l'iteratore di xPDO in produzione restava senza criteri (23/12)
    $ids = [];
    if ($t && ($st = $modx->query('SELECT id FROM ' . $modx->getTableName(MODX\Revolution\modResource::class) . ' WHERE template = ' . (int) $t->get('id')))) $ids = $st->fetchAll(PDO::FETCH_COLUMN);
    foreach ($ids as $id)
        foreach (array_unique(array_merge(glob(MODX_CORE_PATH . "cache/*/*/resources/$id.cache.php") ?: [], glob(MODX_CORE_PATH . "cache/*/resources/$id.cache.php") ?: [])) as $f) if (@unlink($f)) $n++;
    return $n;
};
$dest = fn(string $rel) => MODX_CORE_PATH . substr($rel, 5);   // files/core/... → cartella core di MODX

$FILE = ['core/components/kosvideoyoutube/Sincronizza.php', 'core/components/kosvideoyoutube/Trascrizioni.php', 'core/components/kosvideoyoutube/Strutture.php', 'core/components/kosvideoyoutube/strutture-aa.json', 'core/cron/kos-video-youtube.php'];
$TV = 'videoTrascrizione';
$RIGA_TPL = '[[*videoTrascrizione]]';
$IMP = [
    'kos.youtube_api_key'         => ['', 'text-password', 'Chiave della YouTube Data API (sola lettura dei dati pubblici). Usata dalla sincronizzazione dei video e dallo snippet syncYoutubeVideos. Mai nel codice.'],
    'kos.youtube_canale'          => ['@KOSGroupIT', 'textfield', 'Canale YouTube da sincronizzare con la sezione Video: handle (@...) o id (UC...).'],
    'kos.youtube_playlist_sito'   => ['', 'textfield', 'Id della playlist «Sito kosgroup.com» (Non in elenco) gestita dalla redazione da YouTube Studio: solo i suoi video diventano bozze nella sezione Video (13/12).'],
    'kos.youtube_playlist_categorie' => ['', 'textarea', 'Categorie (tag) dei video dalle playlist YouTube, una per riga «Playlist = Categoria» («-» = nessuna). Senza riga vale la categoria con lo stesso nome della playlist, se esiste.'],
    'kos.youtube_attiva'          => ['0', 'combo-boolean', 'Sincronizzazione pianificata accesa (1) o spenta (0). Il cron crea solo bozze da rivedere.'],
    'kos.youtube_oauth_client_id' => ['', 'textfield', 'Facoltativo (dall\'11/12 le trascrizioni usano il video): client OAuth per leggere i sottotitoli come proprietario del canale.'],
    'kos.youtube_oauth_client_secret' => ['', 'text-password', 'Segreto del client OAuth. Mai nel codice.'],
    'kos.youtube_oauth_refresh'   => ['', 'text-password', 'Token di aggiornamento del proprietario del canale (da extra/kos-video-youtube/autorizza.mjs). Mai nel codice.'],
    'kos.youtube_trascrizione_consenso' => ['', 'textarea', 'Id dei video con testimonianze di pazienti per cui KOS ha confermato il consenso: solo per questi la trascrizione si pubblica (progetto, 11/12).'],
    'kos.vertex_account'          => ['', 'text-password', 'JSON della chiave dell\'account di servizio video-trascrizioni (ruolo Vertex AI User) per le trascrizioni con Gemini. Mai nel codice.'],
    'kos.vertex_progetto'         => ['kos-ricerca', 'textfield', 'Progetto Google Cloud di Vertex AI.'],
    'kos.vertex_regione'          => ['europe-west3', 'textfield', 'Regione UE esplicita di Vertex AI (europe-west3 = Francoforte; a Milano nessun modello Flash per questo progetto, sonda dell\'11/12).'],
    'kos.vertex_modello'          => ['gemini-3.5-flash', 'textfield', 'Modello Gemini delle trascrizioni (risponde a Francoforte e accetta i video YouTube, sonda dell\'11/12).'],
];
$SEGRETI = ['kos.youtube_api_key', 'kos.youtube_oauth_client_secret', 'kos.youtube_oauth_refresh', 'kos.vertex_account'];
// impostazioni non più usate (selezione per playlist del sito, 13/12): si tolgono, con il valore salvato per il ripristino
$TOLTE = ['kos.youtube_playlist_esclusi', 'kos.youtube_video_esclusi'];

if (isset($opt['ripristina'])) {
    $R = json_decode((string) @file_get_contents((string) $opt['ripristina']), true);
    if (!is_array($R)) { fwrite(STDERR, "Manifest non leggibile\n"); exit(1); }
    echo ($scrivi ? '== RIPRISTINO' : '== PROVA DI RIPRISTINO (aggiungere --scrivi)') . "\n";
    foreach ($R['file'] as $x) {
        echo $x['backup'] ? "  ~ /{$x['file']}: versione di prima\n" : "  - /{$x['file']}\n";
        if ($scrivi) $x['backup'] ? copy($x['backup'], $dest($x['file'])) : @unlink($dest($x['file']));
    }
    foreach ($R['impostazioni'] as $k) {
        echo "  - impostazione $k\n";
        if ($scrivi && ($o = $modx->getObject(modSystemSetting::class, $k))) $o->remove();
    }
    foreach ($R['tolte'] ?? [] as $k => $campi) {
        echo "  + impostazione $k rimessa com'era\n";
        if ($scrivi && !$modx->getObject(modSystemSetting::class, $k)) { $o = $modx->newObject(modSystemSetting::class); $o->fromArray($campi, '', true, true); $o->save(); }
    }
    if (isset($R['template'])) {
        echo "  ~ template video: versione di prima (senza la trascrizione)\n";
        if ($scrivi && ($t = $modx->getObject(modTemplate::class, $R['template']['id']))) { $t->set('content', (string) file_get_contents($R['template']['file'])); $t->save(); }
    }
    if (isset($R['tv_assegnata'])) {
        echo "  - assegnazione della TV al template video\n";
        if ($scrivi && ($a = $modx->getObject(modTemplateVarTemplate::class, ['tmplvarid' => $R['tv_assegnata'][0], 'templateid' => $R['tv_assegnata'][1]]))) $a->remove();
    }
    if (isset($R['tv'])) {
        echo "  - TV videoTrascrizione (con i valori salvati nelle pagine)\n";
        if ($scrivi && ($t = $modx->getObject(modTemplateVar::class, $R['tv']))) $t->remove();
    }
    if (isset($R['snippet'])) {
        echo "  ~ snippet syncYoutubeVideos: versione di prima (con la chiave nel codice)\n";
        if ($scrivi && ($sn = $modx->getObject(modSnippet::class, ['name' => 'syncYoutubeVideos']))) { $sn->set('snippet', (string) file_get_contents($R['snippet'])); $sn->save(); }
    }
    if ($scrivi) echo '== Fatto. Cache: impostazioni, elementi e ' . $svuotaVideo() . " pagine video (niente scaldacache).\n";
    exit(0);
}

echo ($scrivi ? '== INSTALLAZIONE' : '== PROVA (nessuna scrittura; aggiungere --scrivi)') . ' — sincronizzazione video YouTube su ' . $modx->getOption('site_url') . "\n";
$lavori = ['file' => [], 'impostazioni' => [], 'snippet' => null, 'tolte' => []];

foreach ($FILE as $f) {
    $src = "$DIR/files/$f"; $dst = $dest($f);
    if (is_file($dst) && md5_file($dst) === md5_file($src)) { echo "  = /$f\n"; continue; }
    echo (is_file($dst) ? '  ~ ' : '  + ') . "/$f\n";
    $lavori['file'][] = $f;
}
foreach ($IMP as $k => [$v, $xtype]) {
    $o = $modx->getObject(modSystemSetting::class, $k);
    if ($o) { echo "  = impostazione $k " . (in_array($k, $SEGRETI, true) || $o->get('value') === '' ? ($o->get('value') === '' ? 'presente, VUOTA' : 'presente, compilata') : "= «{$o->get('value')}»") . "\n"; continue; }
    echo "  + impostazione $k" . ($v === '' ? ' (vuota: da compilare dal pannello)' : " = «{$v}»") . "\n";
    $lavori['impostazioni'][] = $k;
}
// id della playlist del sito: controllo sull'API (14/12), non sulla lunghezza: la playlist creata il 13/12 ha un id di 13
// caratteri (PLVKe4soLCpVk) letto correttamente dalla chiave API (126 video), mentre «PL + 32» vale per le playlist più vecchie
if (($pl = trim((string) $modx->getOption('kos.youtube_playlist_sito', null, ''))) !== '') {
    $errPl = '';
    if (!preg_match('/^PL[\w-]{8,}$/', $pl)) $errPl = 'formato non valido (deve iniziare con PL ed essere l\'id intero, come dopo list= nell\'indirizzo della playlist)';
    elseif (($key = trim((string) $modx->getOption('kos.youtube_api_key', null, ''))) !== '') {
        $ch = curl_init('https://www.googleapis.com/youtube/v3/playlists?' . http_build_query(['part' => 'snippet,status,contentDetails', 'id' => $pl, 'key' => $key]));
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30]);
        $j = json_decode((string) curl_exec($ch), true); curl_close($ch);
        $it = $j['items'][0] ?? null;
        if (!$it) $errPl = 'YouTube non la trova con la chiave API (id troncato o sbagliato, oppure playlist «Privata»)';
        else echo "  = playlist del sito $pl: «{$it['snippet']['title']}», {$it['status']['privacyStatus']}, {$it['contentDetails']['itemCount']} video\n";
    }
    if ($errPl !== '') { echo "  ! kos.youtube_playlist_sito = «{$pl}»: $errPl — FERMO\n"; exit(2); }
}
foreach ($TOLTE as $k) {
    $o = $modx->getObject(modSystemSetting::class, $k);
    if (!$o) continue;
    $n = count(preg_split('/[\s,;]+/', trim((string) $o->get('value')), -1, PREG_SPLIT_NO_EMPTY));
    echo "  - impostazione $k (non più usata: selezione per playlist del sito; $n valori, salvati per il ripristino)\n";
    $lavori['tolte'][] = $k;
}
// TV della trascrizione (area di testo, senza editor visuale) e riga nel template video, dopo il testo della pagina
$tplVideo = $modx->getObject(modTemplate::class, ['templatename' => 'video']);
if (!$tplVideo) { echo "  ! template video non trovato — FERMO\n"; exit(2); }
$tvObj = $modx->getObject(modTemplateVar::class, ['name' => $TV]);
echo $tvObj ? "  = TV $TV\n" : "  + TV $TV (area di testo, assegnata al template video)\n";
$lavori['tv'] = !$tvObj;
$tvAssegnata = $tvObj && $modx->getCount(modTemplateVarTemplate::class, ['tmplvarid' => $tvObj->get('id'), 'templateid' => $tplVideo->get('id')]);
if ($tvObj && !$tvAssegnata) echo "  + TV $TV assegnata al template video\n";
$codTpl = (string) $tplVideo->get('content');
$lavori['template'] = null;
if (str_contains($codTpl, $RIGA_TPL)) echo "  = template video: mostra già la trascrizione\n";
elseif (substr_count($codTpl, '[[*content]]') === 1) {
    $lavori['template'] = str_replace('[[*content]]', "[[*content]]\n                                $RIGA_TPL", $codTpl);
    echo "  ~ template video: $RIGA_TPL dopo [[*content]] (blocco richiudibile «Trascrizione del video»)\n";
} else { echo '  ! template video: [[*content]] trovato ' . substr_count($codTpl, '[[*content]]') . " volte — FERMO\n"; exit(2); }

// snippet syncYoutubeVideos: chiave nel codice → impostazione
$sn = $modx->getObject(modSnippet::class, ['name' => 'syncYoutubeVideos']);
$chiaveSnippet = '';
if (!$sn) echo "  i snippet syncYoutubeVideos assente: niente da spostare\n";
else {
    $codice = (string) $sn->get('snippet');
    if (preg_match('/^(\s*\$apiKey\s*=\s*)([\'"])([^\'"]*)\2\s*;[^\n]*$/m', $codice, $m)) {
        $chiaveSnippet = preg_match('/^AIza[\w-]{30,}$/', $m[3]) ? $m[3] : '';
        echo '  ~ snippet syncYoutubeVideos: la chiave esce dal codice (' . ($chiaveSnippet !== '' ? 'chiave di ' . strlen($chiaveSnippet) . ' caratteri, non mostrata' : 'valore non riconosciuto come chiave') . ")\n";
        $lavori['snippet'] = preg_replace('/^(\s*\$apiKey\s*=\s*)([\'"])([^\'"]*)\2\s*;[^\n]*$/m', '$1(string) $modx->getOption(\'kos.youtube_api_key\'); // impostazione di sistema (lavoro extra kos-video-youtube, 10/12)', $codice, 1);
    } elseif (str_contains($codice, "getOption('kos.youtube_api_key')")) echo "  = snippet syncYoutubeVideos: legge già la chiave dall'impostazione\n";
    else echo "  ! snippet syncYoutubeVideos: riga \$apiKey non trovata, lo lascio com'è\n";
}
$chiave = $modx->getObject(modSystemSetting::class, 'kos.youtube_api_key');
if ((!$chiave || $chiave->get('value') === '') && $chiaveSnippet !== '') echo "  ~ kos.youtube_api_key: compilata con la chiave dello snippet (da rigenerare con KOS: è stata nel codice)\n";
elseif (!$chiave || $chiave->get('value') === '') echo "  ! kos.youtube_api_key vuota: incollare la chiave dal pannello (Impostazioni di sistema) prima della prova di sincronizzazione\n";

if (!$lavori['file'] && !$lavori['impostazioni'] && !$lavori['tolte'] && $lavori['snippet'] === null && !$lavori['tv'] && $tvAssegnata && $lavori['template'] === null && !((!$chiave || $chiave->get('value') === '') && $chiaveSnippet !== '')) { echo "== Niente da fare.\n"; exit(0); }
if (!$scrivi) { echo "== Prova riuscita. Rilanciare con --scrivi.\n"; exit(0); }

$bk = rtrim((string) (getenv('HOME') ?: $DIR), '/') . '/backup-kos-seo-geo/' . (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Ymd-His') . '-video-youtube-installa';
mkdir($bk, 0700, true);
$R = ['file' => [], 'impostazioni' => [], 'tolte' => []];
$salva = fn() => file_put_contents("$bk/ripristino.json", json_encode($R, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
foreach ($lavori['file'] as $f) {
    $dst = $dest($f); $b = null;
    if (is_file($dst)) { $b = "$bk/" . str_replace('/', '__', $f); copy($dst, $b); }
    is_dir(dirname($dst)) || mkdir(dirname($dst), 0755, true);
    copy("$DIR/files/$f", $dst); @chmod($dst, 0644);
    $R['file'][] = ['file' => $f, 'backup' => $b]; $salva();
}
foreach ($lavori['impostazioni'] as $k) {
    $o = $modx->newObject(modSystemSetting::class);
    $o->fromArray(['key' => $k, 'value' => $IMP[$k][0], 'xtype' => $IMP[$k][1], 'namespace' => 'core', 'area' => 'kosvideoyoutube'], '', true, true);
    $o->save();
    $R['impostazioni'][] = $k; $salva();
}
foreach ($lavori['tolte'] as $k) {
    $o = $modx->getObject(modSystemSetting::class, $k);
    if (!$o) continue;
    $R['tolte'][$k] = $o->toArray(); $salva();
    $o->remove();
}
if ($lavori['tv']) {
    $tvObj = $modx->newObject(modTemplateVar::class);
    $tvObj->fromArray(['name' => $TV, 'caption' => 'Trascrizione del video', 'description' => 'Compilata dalla sincronizzazione YouTube (sottotitoli ripuliti da Gemini). HTML del blocco richiudibile: modificare solo il testo dei paragrafi.',
        'type' => 'textarea', 'default_text' => '', 'rank' => 0]);
    $tvObj->save();
    $R['tv'] = (int) $tvObj->get('id'); $salva();
}
if (!$tvAssegnata) {
    $a = $modx->newObject(modTemplateVarTemplate::class);
    $a->fromArray(['tmplvarid' => $tvObj->get('id'), 'templateid' => $tplVideo->get('id'), 'rank' => 0], '', true, true);
    $a->save();
    $R['tv_assegnata'] = [(int) $tvObj->get('id'), (int) $tplVideo->get('id')]; $salva();
}
if ($lavori['template'] !== null) {
    file_put_contents("$bk/template-video.html", $codTpl);
    $R['template'] = ['id' => (int) $tplVideo->get('id'), 'file' => "$bk/template-video.html"]; $salva();
    $tplVideo->set('content', $lavori['template']); $tplVideo->save();
}
$chiave = $modx->getObject(modSystemSetting::class, 'kos.youtube_api_key');
if ($chiave && $chiave->get('value') === '' && $chiaveSnippet !== '') { $chiave->set('value', $chiaveSnippet); $chiave->save(); }
if ($lavori['snippet'] !== null) {
    file_put_contents("$bk/syncYoutubeVideos.php", (string) $sn->get('snippet'));
    @chmod("$bk/syncYoutubeVideos.php", 0600);
    $R['snippet'] = "$bk/syncYoutubeVideos.php"; $salva();
    $sn->set('snippet', $lavori['snippet']); $sn->save();
}
// il template cambia l'HTML delle pagine video: cache di tutto il sito solo se è cambiato il template
if ($lavori['template'] !== null) echo '== Cache: impostazioni, elementi e ' . $svuotaVideo() . " pagine video (template video cambiato; niente scaldacache).\n";
else $modx->cacheManager->refresh(['system_settings' => [], 'scripts' => []]);
echo "== Installato. Ripristino: php extra/kos-video-youtube/installa.php $webroot --ripristina $bk/ripristino.json --scrivi\n";
echo "== Poi: prova di sincronizzazione con php extra/kos-video-youtube/sincronizza.php $webroot\n";
