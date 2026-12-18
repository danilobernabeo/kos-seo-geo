<?php
/**
 * Importa — importatore notturno delle strutture dalla Stores API di RetailTune nelle TV anagrafiche str.* delle schede
 * (linea C, kosgroup.com e anniazzurri.it). Usata da /core/cron/retailtune-import.php.
 *
 * Regole (docs/registro-decisioni.md, 4/12/2026; stesse di scripts/retailtune/rt-in-tv.py):
 *  - dalla messa online dello store locator dati e orari si cambiano prima in RetailTune e il sito li riceve di notte:
 *    con retailtune.import_attivo = 1 l'importatore sovrascrive le TV; con 0 (prima della messa online) segnala soltanto;
 *  - abbinamento codice → scheda dal campo link (URL canonico, host del sito in retailtune.sito); codice «Villalba»
 *    scartato (contenitore della scheda Google); solo status open;
 *  - campi: nome, via (abbreviazioni per esteso), CAP, comune, provincia, telefono (+39), email, coordinate, orari;
 *    fax non importato (numero verde nel campo fax, 4/12); un campo vuoto in RetailTune non svuota la TV;
 *  - schede con le TV anagrafiche vuote (nome e via: centri diurni, hospice, Senior Living senza nodo struttura) non si
 *    importano: il nodo si decide nel progetto, non lo crea l'import;
 *  - coordinate: si tengono quelle della scheda se RetailTune dista meno di 150 m (coincidono con i profili Google);
 *  - non si toccano tipo, specialità, marchio, sameAs, prenotazione, servizi, place_id (li decide il progetto);
 *  - campi tecnici (14/12): str.codice (id dello store, cioè il codice negozio) e str.aree (campo type: aree
 *    RetailTune separate da virgola, in ordine alfabetico). Non sono dati mostrati sulle pagine: si scrivono anche con
 *    import_attivo = 0 (servono alla ricerca nel sito e ai filtri della mappa) e anche sulle schede con le TV
 *    anagrafiche vuote; se le TV non esistono ancora sul sito si saltano senza errore;
 *  - prudenza: con meno di 100 strutture nella risposta, o una risposta non valida, non si scrive nulla;
 *  - a ogni scrittura di dati anagrafici: manifest di ripristino per scripts/deploy/imposta-tv.php e svuotamento della
 *    cache delle risorse; i campi tecnici vanno in un manifest a parte (ripristino-tecnici.json, solo per archivio: li
 *    riscrive l'import della notte dopo) e non svuotano la cache.
 * Credenziali solo nelle impostazioni di sistema (retailtune.stores_user, retailtune.stores_password), mai nel codice.
 */
declare(strict_types=1);

namespace KosRetailTune;

use MODX\Revolution\{modX, modResource, modTemplateVar, modTemplateVarTemplate, modSystemSetting};

final class Importa
{
    public const API = 'https://stores-kosgroup.retailtune.com/endpoint/pdp/list.json.php';
    public const SCARTA = ['Villalba' => 'contenitore della scheda Google di VPI00_VPM (RetailTune, 4/12)'];
    public const MINIMO = 100;
    public const CAMPI = ['str.nome', 'str.via', 'str.cap', 'str.citta', 'str.provincia', 'str.telefono', 'str.email',
        'str.lat', 'str.lng', 'str.orari'];
    public const TECNICI = ['str.codice', 'str.aree'];
    private const GIORNI = ['mon' => 'Mo', 'tue' => 'Tu', 'wed' => 'We', 'thu' => 'Th', 'fri' => 'Fr', 'sat' => 'Sa', 'sun' => 'Su'];
    private const ABBREV = [['/^V\.\s*le\s+/u', 'Viale '], ['/^V\.le\s+/u', 'Viale '], ['/^P\.?\s*zza\s+/u', 'Piazza '],
        ['/^P\.za\s+/u', 'Piazza '], ['/^C\.so\s+/u', 'Corso '], ['/^L\.go\s+/u', 'Largo '], ['/^Loc\.\s*/u', 'Località '],
        ['/^Fraz\.\s*/u', 'Frazione '], ['/^Str\.\s*/u', 'Strada '], ['/^V\.\s*/u', 'Via ']];

    /** @var string[] */
    public array $righe = [];

    public function __construct(private modX $modx) {}

    /** Impostazione letta dal database (non dalla cache: un valore appena salvato nel pannello vale subito). */
    public function impostazione(string $k, string $predefinito = ''): string
    {
        $s = $this->modx->getObject(modSystemSetting::class, $k);
        $v = $s ? trim((string) $s->get('value')) : '';
        return $v === '' ? $predefinito : $v;
    }

    public static function viaEstesa(string $v): string
    {
        $v = trim((string) preg_replace('/\s+/u', ' ', $v));
        foreach (self::ABBREV as [$re, $sost]) {
            $n = (string) preg_replace($re, $sost, $v);
            if ($n !== $v) return $n;
        }
        return $v;
    }

    public static function telefono(string $t): string
    {
        $t = (string) preg_replace('/\D/', '', $t);
        if (str_starts_with($t, '0039')) $t = substr($t, 4);
        elseif (str_starts_with($t, '39') && in_array($t[2] ?? '', ['0', '3'], true) && strlen($t) >= 11) $t = substr($t, 2);
        return $t === '' ? '' : '+39' . $t;
    }

    /** hours di RetailTune → righe «Mo-Fr 08:30-19:00» (giorni consecutivi uguali uniti). */
    public static function orari(array $h): string
    {
        $g = [];
        foreach (self::GIORNI as $k => $cod) {
            $x = is_array($h[$k] ?? null) ? $h[$k] : [];
            $f = [];
            if ($x && empty($x['close'])) {
                foreach ([['morningOpen', 'morningClose'], ['eveningOpen', 'eveningClose']] as [$a, $b]) {
                    if (!empty($x[$a]) && !empty($x[$b])) {
                        $c = substr((string) $x[$b], 0, 5);
                        $f[] = substr((string) $x[$a], 0, 5) . '-' . ($c === '00:00' ? '23:59' : $c);
                    }
                }
            }
            $g[] = [$cod, implode(',', $f)];
        }
        $out = [];
        for ($i = 0, $n = count($g); $i < $n; $i = $j + 1) {
            for ($j = $i; $j + 1 < $n && $g[$j + 1][1] === $g[$i][1]; $j++);
            if ($g[$i][1] !== '') $out[] = $g[$i][0] . ($j > $i ? '-' . $g[$j][0] : '') . ' ' . $g[$i][1];
        }
        return implode("\n", $out);
    }

    /** Campo type della Stores API (stringa con virgole o elenco) -> «Psichiatria,Riabilitazione». */
    public static function aree($t): string
    {
        $v = is_array($t) ? $t : explode(',', (string) $t);
        $v = array_values(array_unique(array_filter(array_map(fn($x) => trim((string) $x), $v), fn($x) => $x !== '')));
        sort($v);
        return implode(',', $v);
    }

    /** Coordinata con al più 7 decimali (l'API a volte restituisce 45.47582370000001). */
    public static function coord($v): string
    {
        $v = trim((string) $v);
        return is_numeric($v) ? rtrim(rtrim(number_format((float) $v, 7, '.', ''), '0'), '.') : '';
    }

    public static function distanza(float $la1, float $lo1, float $la2, float $lo2): float
    {
        return hypot(($la1 - $la2) * 111.0, ($lo1 - $lo2) * 111.0 * cos(deg2rad($la1)));
    }

    /** [elenco degli store, errore] */
    public function scarica(): array
    {
        $utente = $this->impostazione('retailtune.stores_user', 'kosgroup_endpoint_user');
        $pw = $this->impostazione('retailtune.stores_password');
        if ($pw === '') return [null, 'impostazione retailtune.stores_password vuota'];
        $ch = curl_init(self::API);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_USERPWD => "$utente:$pw", CURLOPT_POST => true, CURLOPT_POSTFIELDS => 'lang=it']);
        $corpo = curl_exec($ch);
        $stato = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($corpo === false) return [null, "richiesta non riuscita: $err"];
        if ($stato !== 200) return [null, "risposta HTTP $stato"];
        $d = json_decode((string) $corpo, true);
        if (!is_array($d) || !array_is_list($d)) return [null, 'risposta non è un elenco JSON'];
        $st = array_values(array_filter(array_map(fn($x) => is_array($x) ? ($x['store'] ?? null) : null, $d), 'is_array'));
        if (count($st) < self::MINIMO) return [null, 'solo ' . count($st) . ' strutture nella risposta (minimo ' . self::MINIMO . ')'];
        return [$st, null];
    }

    /** Valori delle TV per uno store, o null con il motivo per cui non si importa. */
    public function valori(array $s, string $sito): array
    {
        $cod = (string) ($s['id'] ?? '');
        if (isset(self::SCARTA[$cod])) return [null, 'scartato: ' . self::SCARTA[$cod]];
        if (($s['status'] ?? '') !== 'open') return [null, 'status «' . ($s['status'] ?? '') . '»'];
        if (!preg_match('#^https://' . preg_quote($sito, '#') . '/(.+?)/?$#', (string) ($s['link'] ?? ''), $m)) return [null, 'altro sito'];
        $email = strtolower(trim((string) ($s['email'] ?? '')));
        if (str_contains($email, ',')) $email = trim(explode(',', $email)[0]);
        $tv = ['str.nome' => trim((string) ($s['name'] ?? '')), 'str.via' => self::viaEstesa((string) ($s['address_1'] ?? '')),
            'str.cap' => trim((string) ($s['zipcode'] ?? '')), 'str.citta' => trim((string) ($s['city'] ?? '')),
            'str.provincia' => strtoupper(trim((string) ($s['province'] ?? ''))), 'str.telefono' => self::telefono((string) ($s['phone'] ?? '')),
            'str.email' => $email, 'str.lat' => self::coord($s['lat'] ?? ''), 'str.lng' => self::coord($s['lon'] ?? ''),
            'str.orari' => self::orari(is_array($s['hours'] ?? null) ? $s['hours'] : [])];
        $tecnici = ['str.codice' => $cod, 'str.aree' => self::aree($s['type'] ?? '')];
        return [['uri' => $m[1], 'tv' => array_filter($tv, fn($v) => $v !== ''),
            'tecnici' => array_filter($tecnici, fn($v) => $v !== '')], null];
    }

    private function risorsa(string $uri): ?modResource
    {
        return $this->modx->getObject(modResource::class, ['uri' => $uri, 'deleted' => 0])
            ?: $this->modx->getObject(modResource::class, ['uri' => $uri . '/', 'deleted' => 0]);
    }

    /**
     * Confronta (e con $scrivi applica). Ritorna ['cambi' => n, 'schede' => n, 'errore' => ?string, 'ripristino' => ?path].
     */
    public function esegui(bool $scrivi, bool $tecnici): array
    {
        $sito = $this->impostazione('retailtune.sito');
        if (!in_array($sito, ['kosgroup.com', 'anniazzurri.it'], true)) return $this->fine(0, 0, 'impostazione retailtune.sito non valida', null);
        [$st, $err] = $this->scarica();
        if ($err) return $this->fine(0, 0, $err, null);
        $tvObj = [];
        foreach (self::CAMPI as $n) {
            $tvObj[$n] = $this->modx->getObject(modTemplateVar::class, ['name' => $n]);
            if (!$tvObj[$n]) return $this->fine(0, 0, "TV $n inesistente", null);
        }
        $tvTec = [];
        foreach (self::TECNICI as $n) if ($o = $this->modx->getObject(modTemplateVar::class, ['name' => $n])) $tvTec[$n] = $o;
        $notaTec = count($tvTec) < count(self::TECNICI)
            ? '  (campi tecnici: TV ' . implode(', ', array_diff(self::TECNICI, array_keys($tvTec))) . ' non installate, saltate)' : '';
        $cambiTec = 0;
        $ripTec = ['nome' => 'ripristino campi tecnici retailtune-import ' . date('Y-m-d H:i'), 'risorse' => []];
        $this->righe[] = ($scrivi ? 'SCRITTURA' : 'SOLO CONFRONTO') . " — $sito, " . count($st) . ' strutture nell\'API';
        if ($notaTec) $this->righe[] = $notaTec;
        $rip = ['nome' => 'ripristino retailtune-import ' . date('Y-m-d H:i'), 'risorse' => []];
        $cambi = 0; $schede = 0; $perUri = [];
        foreach ($st as $s) {
            [$v, $motivo] = $this->valori($s, $sito);
            $chi = trim((string) ($s['name'] ?? '')) . ' (' . ($s['id'] ?? '') . ')';
            if (!$v) {
                if ($motivo !== 'altro sito') $this->righe[] = "  - $chi: $motivo";
                continue;
            }
            if (isset($perUri[$v['uri']])) { $this->righe[] = "  ! $chi: stessa scheda di {$perUri[$v['uri']]}, non importato"; continue; }
            $perUri[$v['uri']] = $chi;
            $r = $this->risorsa($v['uri']);
            if (!$r) { $this->righe[] = "  ! $chi: scheda /{$v['uri']} non trovata"; continue; }
            if (!$this->modx->getObject(modTemplateVarTemplate::class, ['tmplvarid' => $tvObj['str.nome']->get('id'), 'templateid' => $r->get('template')])) {
                $this->righe[] = "  - $chi: /{$v['uri']} senza TV anagrafiche";
                continue;
            }
            $schede++;
            $id = (int) $r->get('id');
            $att = [];
            foreach (self::CAMPI as $n) $att[$n] = str_replace("\r\n", "\n", (string) $tvObj[$n]->getValue($id));
            // campi tecnici: confrontati e (con $tecnici) scritti su tutte le schede abbinate, anche con anagrafica vuota
            $difTec = [];
            foreach ($tvTec as $n => $o) {
                if (!$this->modx->getObject(modTemplateVarTemplate::class, ['tmplvarid' => $o->get('id'), 'templateid' => $r->get('template')])) continue;
                $vecchio = (string) $o->getValue($id);
                $nuovo = (string) ($v['tecnici'][$n] ?? '');
                if ($nuovo !== '' && $vecchio !== $nuovo) $difTec[$n] = [$vecchio, $nuovo];
            }
            if ($difTec) {
                $this->righe[] = "  · $id {$r->get('pagetitle')} (" . ($s['id'] ?? '') . '): ' . implode('; ', array_map(
                    fn($n, $d) => "$n " . ($d[0] === '' ? '(vuota)' : $d[0]) . ' → ' . $d[1], array_keys($difTec), $difTec));
                if ($tecnici) {
                    $scritti = [];
                    foreach ($difTec as $n => $d) if ($r->setTVValue($n, $d[1])) $scritti[$n] = $d[0];
                    $cambiTec += count($scritti);
                    if ($scritti) $ripTec['risorse'][] = ['id' => $id, 'tv' => $scritti];
                } else {
                    $cambiTec += count($difTec);
                }
            }
            if ($att['str.nome'] === '' && $att['str.via'] === '') {
                $this->righe[] = "  - $chi: /{$v['uri']} con le TV anagrafiche vuote (scheda senza nodo struttura): non importata";
                $schede--;
                continue;
            }
            if (isset($v['tv']['str.lat'], $v['tv']['str.lng']) && is_numeric($att['str.lat']) && is_numeric($att['str.lng'])
                && self::distanza((float) $att['str.lat'], (float) $att['str.lng'], (float) $v['tv']['str.lat'], (float) $v['tv']['str.lng']) < 0.15) {
                unset($v['tv']['str.lat'], $v['tv']['str.lng']);
            }
            $diff = [];
            foreach ($v['tv'] as $n => $val) if ($att[$n] !== $val) $diff[$n] = $val;
            if (!$diff) continue;
            $this->righe[] = "  ~ $id {$r->get('pagetitle')} (/{$v['uri']}, {$s['id']})";
            foreach ($diff as $n => $val) {
                $this->righe[] = "      $n: " . ($att[$n] === '' ? '(vuota)' : str_replace("\n", ' ⏎ ', $att[$n])) . ' → ' . str_replace("\n", ' ⏎ ', $val);
            }
            $cambi += count($diff);
            if ($scrivi) $rip['risorse'][] = ['id' => $id, 'tv' => array_intersect_key($att, $diff)];
            if ($scrivi) foreach ($diff as $n => $val) $r->setTVValue($n, $val);
        }
        if ($cambiTec) $this->righe[] = "  campi tecnici: $cambiTec valori " . ($tecnici ? 'scritti' : 'da scrivere');
        $file = null;
        $dir = rtrim((string) (getenv('HOME') ?: '.'), '/') . '/backup-kos-seo-geo/' . date('Ymd-His') . '-retailtune';
        if ($ripTec['risorse']) {
            @mkdir($dir, 0775, true);
            file_put_contents("$dir/ripristino-tecnici.json", json_encode($ripTec, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        if ($scrivi && $rip['risorse']) {
            @mkdir($dir, 0775, true);
            $file = "$dir/ripristino.json";
            file_put_contents($file, json_encode($rip, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            // i campi tecnici non compaiono nelle pagine: cache svuotata solo se cambiano dati anagrafici (regola cache 14/12),
            // e solo per le pagine interessate (18/12): le schede cambiate e le pagine in cache che contengono un valore vecchio
            // (indirizzo, comune, telefono… negli elenchi delle strutture), non tutto il sito
            if ($scrivi && $cambi) $this->svuotaCache($rip['risorse']);
        }
        return $this->fine($cambi, $schede, null, $file);
    }

    /** Cache delle sole pagine toccate: file delle schede cambiate e file in cache che contengono un valore sostituito. */
    private function svuotaCache(array $risorse): void
    {
        $tutti = array_unique(array_merge(glob(MODX_CORE_PATH . 'cache/*/*/resources/*.cache.php') ?: [],
            glob(MODX_CORE_PATH . 'cache/*/resources/*.cache.php') ?: []));
        $ids = [];
        $vecchi = [];
        foreach ($risorse as $r) {
            $ids[(int) $r['id']] = true;
            foreach ($r['tv'] as $val) {
                $val = trim((string) $val);
                if (mb_strlen($val) >= 6) $vecchi[] = $val;
            }
        }
        $vecchi = array_values(array_unique($vecchi));
        $tolti = 0;
        foreach ($tutti as $f) {
            $id = (int) basename($f, '.cache.php');
            $via = isset($ids[$id]);
            if (!$via && $vecchi) {
                $testo = (string) @file_get_contents($f);
                foreach ($vecchi as $v) if (strpos($testo, $v) !== false || strpos($testo, htmlspecialchars($v)) !== false) { $via = true; break; }
            }
            if ($via && @unlink($f)) $tolti++;
        }
        $this->righe[] = "  cache: $tolti pagine svuotate (schede cambiate e pagine con i valori vecchi)";
    }

    private function fine(int $cambi, int $schede, ?string $errore, ?string $file): array
    {
        if ($errore) $this->righe[] = "ERRORE: $errore — nessuna scrittura";
        else $this->righe[] = "$schede schede confrontate, $cambi valori anagrafici diversi" . ($file ? ", scritti. Ripristino: php scripts/deploy/imposta-tv.php /www $file --scrivi --forza" : '');
        return ['cambi' => $cambi, 'schede' => $schede, 'errore' => $errore, 'ripristino' => $file];
    }

    /** Invia il resoconto a retailtune.report_email (se impostata). */
    public function invia(string $oggetto): bool
    {
        $a = $this->impostazione('retailtune.report_email');
        if ($a === '') return false;
        try {
            $mail = $this->modx->services->has('mail') ? $this->modx->services->get('mail')
                : (class_exists(\MODX\Revolution\Mail\modPHPMailer::class) ? new \MODX\Revolution\Mail\modPHPMailer($this->modx) : null);
            if (!$mail) return false;
            $mail->set(\MODX\Revolution\Mail\modMail::MAIL_BODY, implode("\n", $this->righe));
            $mail->set(\MODX\Revolution\Mail\modMail::MAIL_FROM, (string) $this->modx->getOption('emailsender'));
            $mail->set(\MODX\Revolution\Mail\modMail::MAIL_FROM_NAME, 'Import RetailTune');
            $mail->set(\MODX\Revolution\Mail\modMail::MAIL_SUBJECT, $oggetto);
            foreach (array_filter(array_map('trim', explode(',', $a))) as $x) $mail->address('to', $x);
            $mail->setHTML(false);
            $ok = (bool) $mail->send();
            $mail->reset();
            return $ok;
        } catch (\Throwable $e) {
            $this->modx->log(modX::LOG_LEVEL_ERROR, '[retailtune-import] email non inviata: ' . $e->getMessage());
            return false;
        }
    }
}
