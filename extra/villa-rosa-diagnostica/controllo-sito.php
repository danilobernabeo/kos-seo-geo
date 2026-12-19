<?php
/**
 * Diagnostica Villa Rosa — fotografia del sito per il via libera all'aggiornamento MODX 2.8.9 → 3.2.5. SOLA LETTURA.
 * Funziona con MODX 2.x e 3.x: si lancia sulla produzione (2.8.9) e sullo stage aggiornato (3.2.5) e si confrontano
 * i due output. Non scrive nulla nel database né nei file del sito.
 *
 * Uso (in SSH sul cloud, dalla cartella estratta dall'archivio):
 *   php controllo-sito.php /www --base=https://villarosadiagnostica.it/ > ~/vrd-controllo-prod.txt
 *   php controllo-sito.php /www --base=https://lii5g1ya.modx.dev/      > ~/vrd-controllo-stage.txt
 * Con la Basic Auth sullo stage: VRD_AUTH=utente:password nell'ambiente (mai sulla riga di comando salvata).
 *
 * Sezioni:
 *   1. ambiente (PHP, MODX, database, impostazioni chiave; valori con pass/secret/key/token oscurati);
 *   2. pacchetti installati;
 *   3. elementi (template, chunk, snippet, plugin con eventi) con l'impronta md5 del codice;
 *   4. pagine pubblicate, lette via HTTP: risposta, title, description, H1, canonical, robots, JSON-LD,
 *      link relativi, impronta del testo visibile;
 *   5. indirizzi tecnici (robots.txt, sitemap.xml, index.php, pagina inesistente, varianti http e www);
 *   6. righe nuove nei log (registro errori MODX e /log) comparse durante la lettura delle pagine.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { fwrite(STDERR, "Solo da riga di comando.\n"); exit(1); }

$webroot = rtrim($argv[1] ?? '', '/');
$base = '';
foreach ($argv as $a) if (strpos($a, '--base=') === 0) $base = rtrim(substr($a, 7), '/') . '/';
if ($webroot === '' || !is_file("$webroot/config.core.php") || $base === '/') {
    fwrite(STDERR, "Uso: php controllo-sito.php /www --base=https://dominio/\n"); exit(1);
}

/* ---------- avvio di MODX 2 o 3 ---------- */
require "$webroot/config.core.php";
if (is_file(MODX_CORE_PATH . 'vendor/autoload.php') && is_file(MODX_CORE_PATH . 'src/Revolution/modX.php')) {
    require MODX_CORE_PATH . 'vendor/autoload.php';
    $modx = \MODX\Revolution\modX::getInstance();
} else {
    require MODX_CORE_PATH . 'model/modx/modx.class.php';
    $modx = new modX();
}
$modx->initialize('mgr');
$p = $modx->getOption('table_prefix', null, 'modx_');
$righe = function (string $sql) use ($modx): array {
    $st = $modx->query($sql);
    return $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
};
$tab = fn(array $campi): string => implode("\t", array_map(fn($v) => str_replace(["\t", "\r", "\n"], ' ', (string) $v), $campi));
$sez = function (string $t) { echo "\n## $t\n"; };
$oscura = fn(string $k, $v): string => preg_match('/pass|secret|key|token/i', $k) ? ($v === '' ? '' : '(oscurato)') : (string) $v;

/* ---------- 1. ambiente ---------- */
$v = $modx->getVersionData();
echo "# Controllo sito " . $base . " — " . date('Y-m-d H:i:s') . "\n";
$sez('1. Ambiente');
echo $tab(['php', PHP_VERSION]) . "\n";
echo $tab(['modx', $v['full_version'] ?? '?']) . "\n";
echo $tab(['database', $righe('SELECT VERSION() AS v')[0]['v'] ?? '?']) . "\n";
echo $tab(['estensioni php', implode(',', array_intersect(['curl', 'dom', 'gd', 'imagick', 'mbstring', 'zip', 'intl', 'opcache', 'Zend OPcache'], get_loaded_extensions()))]) . "\n";
$chiavi = ['site_name', 'site_url', 'site_start', 'error_page', 'unauthorized_page', 'friendly_urls', 'use_alias_path',
    'friendly_alias_realtime', 'link_tag_scheme', 'cache_resource', 'cache_disabled', 'compress_css', 'compress_js',
    'manager_language', 'cultureKey', 'emailsender', 'mail_use_smtp', 'which_editor', 'publish_default',
    'search_default', 'session_cookie_secure', 'allow_tags_in_post', 'automatic_alias', 'container_suffix'];
$imp = [];
foreach ($righe("SELECT `key`, `value` FROM {$p}system_settings") as $r) $imp[$r['key']] = $r['value'];
foreach ($chiavi as $k) echo $tab(['impostazione', $k, array_key_exists($k, $imp) ? $oscura($k, $imp[$k]) : '(assente)']) . "\n";
echo $tab(['impostazioni di sistema', count($imp)]) . "\n";
foreach ($righe("SELECT `key`, COUNT(*) AS n FROM {$p}context GROUP BY `key`") as $r) echo $tab(['contesto', $r['key']]) . "\n";
foreach ($righe("SELECT context_key, `key`, `value` FROM {$p}context_setting ORDER BY context_key, `key`") as $r)
    echo $tab(['impostazione di contesto', $r['context_key'], $r['key'], $oscura($r['key'], $r['value'])]) . "\n";

/* ---------- 2. pacchetti ---------- */
$sez('2. Pacchetti installati');
foreach ($righe("SELECT signature, installed FROM {$p}transport_packages ORDER BY signature") as $r)
    echo $tab([$r['signature'], $r['installed'] ?: 'NON installato']) . "\n";

/* ---------- 3. elementi ---------- */
$sez('3. Elementi (tipo, nome, categoria, statico, file, md5 del codice)');
$cat = [];
foreach ($righe("SELECT id, category FROM {$p}categories") as $r) $cat[$r['id']] = $r['category'];
$elementi = [
    'template' => ["{$p}site_templates", 'templatename', 'content'],
    'chunk'    => ["{$p}site_htmlsnippets", 'name', 'snippet'],
    'snippet'  => ["{$p}site_snippets", 'name', 'snippet'],
    'plugin'   => ["{$p}site_plugins", 'name', 'plugincode'],
];
foreach ($elementi as $tipo => [$t, $nome, $codice]) {
    foreach ($righe("SELECT id, `$nome` AS nome, category, `static`, static_file, `$codice` AS codice FROM $t ORDER BY `$nome`") as $r) {
        echo $tab([$tipo, $r['nome'], $cat[$r['category']] ?? '-', $r['static'] ? 'statico' : '', $r['static_file'],
            md5(str_replace("\r\n", "\n", (string) $r['codice']))]) . "\n";
    }
}
foreach ($righe("SELECT pl.name, pl.disabled, e.event FROM {$p}site_plugins pl
                 LEFT JOIN {$p}site_plugin_events e ON e.pluginid = pl.id ORDER BY pl.name, e.event") as $r)
    echo $tab(['evento plugin', $r['name'], $r['disabled'] ? 'DISATTIVATO' : 'attivo', $r['event'] ?? '-']) . "\n";
foreach ($righe("SELECT t.templatename, COUNT(c.id) AS n FROM {$p}site_templates t
                 LEFT JOIN {$p}site_content c ON c.template = t.id AND c.deleted = 0 GROUP BY t.id ORDER BY t.templatename") as $r)
    echo $tab(['risorse per template', $r['templatename'], $r['n']]) . "\n";

/* ---------- lettura HTTP ---------- */
$auth = getenv('VRD_AUTH') ?: '';
$leggi = function (string $url, bool $segui = false) use ($auth): array {
    $ch = curl_init($url);
    $opz = [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => $segui, CURLOPT_MAXREDIRS => 5, CURLOPT_TIMEOUT => 30,
        CURLOPT_USERAGENT => 'kos-seo-geo controllo-sito', CURLOPT_ENCODING => '', CURLOPT_HEADER => false];
    if ($auth !== '') $opz[CURLOPT_USERPWD] = $auth;
    curl_setopt_array($ch, $opz);
    $html = (string) curl_exec($ch);
    $r = ['code' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE), 'location' => (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL),
          'ms' => (int) round(curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME) * 1000), 'html' => $html, 'errore' => curl_error($ch)];
    curl_close($ch);
    return $r;
};
$pulisci = fn($s) => trim((string) preg_replace('/\s+/u', ' ', html_entity_decode((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
$analizza = function (string $html) use ($pulisci): array {
    $a = ['title' => '', 'desc' => '', 'h1' => [], 'canonical' => '', 'robots' => '', 'jsonld' => 0, 'relativi' => 0, 'interni' => 0, 'testo' => ''];
    if ($html === '') return $a;
    $dom = new DOMDocument(); libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html); libxml_clear_errors();
    $xp = new DOMXPath($dom);
    $n = $xp->query('//title'); $a['title'] = $n->length ? $pulisci($n->item(0)->textContent) : '';
    $n = $xp->query('//meta[translate(@name,"DESCRIPTION","description")="description"]/@content'); $a['desc'] = $n->length ? $pulisci($n->item(0)->nodeValue) : '';
    $n = $xp->query('//link[@rel="canonical"]/@href'); $a['canonical'] = $n->length ? trim($n->item(0)->nodeValue) : '';
    $n = $xp->query('//meta[translate(@name,"ROBOTS","robots")="robots"]/@content'); $a['robots'] = $n->length ? trim($n->item(0)->nodeValue) : '';
    foreach ($xp->query('//h1') as $e) $a['h1'][] = $pulisci($e->textContent);
    $a['jsonld'] = $xp->query('//script[@type="application/ld+json"]')->length;
    foreach ($xp->query('//a/@href') as $h) {
        $u = trim($h->nodeValue);
        if ($u === '' || preg_match('#^(https?:|//|\#|mailto:|tel:|javascript:|data:)#i', $u)) continue;
        $u[0] === '/' ? $a['interni']++ : $a['relativi']++;
    }
    foreach ($xp->query('//script|//style|//noscript') as $e) $e->parentNode->removeChild($e);
    $pezzi = [];
    foreach ($xp->query('//body//text()') as $t) $pezzi[] = $t->nodeValue;
    $a['testo'] = $pulisci(implode(' ', $pezzi));
    return $a;
};

/* misura dei log prima della lettura delle pagine */
$log = [MODX_CORE_PATH . 'cache/logs/error.log'];
foreach (glob('/log/*') ?: [] as $f) if (is_file($f)) $log[] = $f;
$dimensioni = [];
foreach ($log as $f) { clearstatcache(true, $f); $dimensioni[$f] = is_file($f) ? filesize($f) : 0; }

/* ---------- 4. pagine ---------- */
$sez('4. Pagine pubblicate (id, uri, template, classe, ricercabile, nascosta, http, location, ms, title, len, description, len, n H1, H1, canonical, robots, JSON-LD, link /, link relativi, parole, md5 testo)');
$pagine = $righe("SELECT c.id, c.uri, c.class_key, c.searchable, c.hidemenu, t.templatename FROM {$p}site_content c
                  LEFT JOIN {$p}site_templates t ON t.id = c.template
                  WHERE c.published = 1 AND c.deleted = 0 AND c.context_key = 'web' ORDER BY c.id");
$start = (int) ($imp['site_start'] ?? 1);
$tot = ['n' => 0, 'non200' => 0];
foreach ($pagine as $r) {
    $classe = preg_replace('#^.*\\\\#', '', $r['class_key']);
    if (in_array($classe, ['modWebLink', 'modSymLink'], true)) { echo $tab([$r['id'], $r['uri'], $r['templatename'], $classe, '', '', 'non letta']) . "\n"; continue; }
    $url = (int) $r['id'] === $start ? $base : $base . ltrim((string) $r['uri'], '/');
    $h = $leggi($url);
    $a = $h['code'] === 200 ? $analizza($h['html']) : $analizza('');
    $tot['n']++; if ($h['code'] !== 200) $tot['non200']++;
    echo $tab([$r['id'], $r['uri'], $r['templatename'], $classe, $r['searchable'], $r['hidemenu'], $h['code'] ?: $h['errore'], $h['location'],
        $h['ms'], $a['title'], mb_strlen($a['title']), $a['desc'], mb_strlen($a['desc']), count($a['h1']), implode(' | ', $a['h1']),
        $a['canonical'], $a['robots'], $a['jsonld'], $a['interni'], $a['relativi'],
        $a['testo'] === '' ? 0 : count(preg_split('/\s+/u', $a['testo'])), $a['testo'] === '' ? '' : md5($a['testo'])]) . "\n";
    usleep(300000);
}
echo $tab(['totale pagine lette', $tot['n'], 'diverse da 200', $tot['non200']]) . "\n";

/* ---------- 5. indirizzi tecnici ---------- */
$sez('5. Indirizzi tecnici (url, http, location, byte)');
$host = (string) parse_url($base, PHP_URL_HOST);
$tecnici = [$base . 'robots.txt', $base . 'sitemap.xml', $base . 'llms.txt', $base . 'index.php',
    $base . 'pagina-inesistente-controllo-' . date('Ymd'), 'http://' . $host . '/'];
if (strpos($host, 'www.') !== 0 && substr($host, -9) !== '.modx.dev') $tecnici[] = 'https://www.' . $host . '/';
foreach ($tecnici as $u) {
    $h = $leggi($u);
    echo $tab([$u, $h['code'] ?: $h['errore'], $h['location'], strlen($h['html'])]) . "\n";
}

/* ---------- 6. log ---------- */
$sez('6. Righe nuove nei log durante il controllo (al massimo 80 per file)');
foreach ($log as $f) {
    clearstatcache(true, $f);
    $ora = is_file($f) ? filesize($f) : 0;
    $prima = $dimensioni[$f];
    echo "### $f: " . ($ora > $prima ? ($ora - $prima) . ' byte nuovi' : 'nessuna riga nuova') . " (dimensione $ora)\n";
    if ($ora > $prima) {
        $fh = fopen($f, 'r'); fseek($fh, $prima);
        $nuovo = explode("\n", rtrim((string) stream_get_contents($fh, min($ora - $prima, 2000000))));
        fclose($fh);
        echo implode("\n", array_slice($nuovo, -80)) . "\n";
    }
}
echo "\nFine.\n";
