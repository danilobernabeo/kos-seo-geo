<?php
/**
 * OssOfferte — import delle offerte OSS di Arca24 per le pagine regionali di anniazzurri.it
 * (lavoro extra aa-lavora-con-noi). Usata da importa-offerte.php (riga di comando, a mano) e da
 * /core/cron/aa-oss-offerte.php (cron del cloud di anniazzurri.it, ogni 4 ore, 30 minuti dopo quello di kosgroup.com).
 *
 * Feed: lo stesso di kosgroup.com (snippet arca24Import), token nell'impostazione di sistema aa.lcn_arca24_token.
 * Filtro (Danilo, 29/11): titolo con «Operatore Socio Sanitario» o «OSS» (parola intera, maiuscolo),
 * custom_sector = «Rsa», region tra le regioni delle pagine OSS.
 * Tabella <prefisso>aa_oss_offerte: si sostituisce per intero solo se il feed risponde con un elenco valido; con un
 * errore resta l'elenco precedente. Se l'elenco cambia si svuota la cache delle sole pagine OSS: un'offerta chiusa
 * sparisce dalla pagina al primo import successivo, senza lasciare link.
 */
declare(strict_types=1);

namespace AaLavoraConNoi;

use MODX\Revolution\{modX, modResource, modTemplate};

final class OssOfferte
{
    public const FEED = 'https://lavoraconnoi.kosgroup.com/custom_kos/ws/job';
    public const REGIONI = ['Piemonte', 'Lombardia', 'Liguria', 'Veneto', 'Emilia-Romagna', 'Toscana', 'Marche', 'Lazio'];
    public const SETTORE = 'Rsa';

    public function __construct(private modX $modx) {}

    public function tabella(): string
    {
        return $this->modx->getOption('table_prefix') . 'aa_oss_offerte';
    }

    public function creaTabella(): void
    {
        $this->modx->exec('CREATE TABLE IF NOT EXISTS `' . $this->tabella() . '` (
            `id` VARCHAR(40) NOT NULL,
            `titolo` VARCHAR(255) NOT NULL DEFAULT \'\',
            `citta` VARCHAR(120) NOT NULL DEFAULT \'\',
            `regione` VARCHAR(60) NOT NULL DEFAULT \'\',
            `settore` VARCHAR(60) NOT NULL DEFAULT \'\',
            `url` VARCHAR(500) NOT NULL DEFAULT \'\',
            `url_candidatura` VARCHAR(500) NOT NULL DEFAULT \'\',
            `data_pubblicazione` DATETIME NULL,
            `retribuzione` VARCHAR(120) NOT NULL DEFAULT \'\',
            `importata_il` DATETIME NOT NULL,
            PRIMARY KEY (`id`), KEY `regione` (`regione`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }

    public static function eOss(string $titolo): bool
    {
        return stripos($titolo, 'Operatore Socio Sanitario') !== false || stripos($titolo, 'Operatore Socio-Sanitario') !== false
            || preg_match('/(^|[^A-Za-z])OSS([^A-Za-z]|$)/', $titolo) === 1;
    }

    /** Token dal database (non dalla cache delle impostazioni: appena incollato nel pannello vale subito). */
    public function token(): string
    {
        $s = $this->modx->getObject(\MODX\Revolution\modSystemSetting::class, 'aa.lcn_arca24_token');
        return $s ? trim((string) $s->get('value')) : '';
    }

    /** Scarica il feed. [elenco, errore]: elenco null se la risposta non è un elenco JSON valido. */
    public function scarica(): array
    {
        $token = $this->token();
        if ($token === '') return [null, 'impostazione aa.lcn_arca24_token vuota'];
        $ch = curl_init(self::FEED);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $token, 'Cookie: lang=it_IT'],
        ]);
        $corpo = curl_exec($ch);
        $stato = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($corpo === false) return [null, "richiesta non riuscita: $err"];
        if ($stato !== 200) return [null, "risposta HTTP $stato"];
        $dati = json_decode((string) $corpo, true);
        if (!is_array($dati) || !array_is_list($dati)) return [null, 'risposta non è un elenco JSON'];
        return [$dati, null];
    }

    /** Offerte OSS delle regioni delle pagine, nella forma della tabella. */
    public function filtra(array $feed): array
    {
        $ora = date('Y-m-d H:i:s');
        $out = [];
        foreach ($feed as $j) {
            if (!is_array($j)) continue;
            $titolo = trim((string) ($j['title'] ?? ''));
            $regione = trim((string) ($j['region'] ?? ''));
            if (!self::eOss($titolo) || trim((string) ($j['custom_sector'] ?? '')) !== self::SETTORE || !in_array($regione, self::REGIONI, true)) continue;
            $url = trim((string) ($j['url'] ?? ''));
            if ($url === '' || !preg_match('#^https://#', $url)) continue;
            $id = trim((string) ($j['id'] ?? '')) ?: md5($url);
            $data = \DateTime::createFromFormat('d/m/Y H:i:s', trim((string) ($j['date'] ?? '')));
            $out[$id] = [
                'id' => mb_substr($id, 0, 40), 'titolo' => mb_substr($titolo, 0, 255), 'citta' => mb_substr(trim((string) ($j['city'] ?? '')), 0, 120),
                'regione' => $regione, 'settore' => self::SETTORE, 'url' => mb_substr($url, 0, 500),
                'url_candidatura' => mb_substr(trim((string) ($j['url_apply'] ?? '')), 0, 500),
                'data_pubblicazione' => $data ? $data->format('Y-m-d H:i:s') : null,
                'retribuzione' => mb_substr(trim((string) ($j['net_salary'] ?? '')), 0, 120), 'importata_il' => $ora,
            ];
        }
        ksort($out);
        return array_values($out);
    }

    public function attuali(): array
    {
        $st = $this->modx->query('SELECT id, titolo, citta, regione, url, retribuzione FROM `' . $this->tabella() . '` ORDER BY id');
        return $st ? $st->fetchAll(\PDO::FETCH_ASSOC) : [];
    }

    /** Impronta di ciò che la pagina mostra (elenco e retribuzione): cambia solo se cambia qualcosa di visibile. */
    public static function impronta(array $righe): string
    {
        $v = array_map(fn($r) => [$r['id'], $r['titolo'], $r['citta'], $r['regione'], $r['url'], $r['retribuzione'] ?? ''], $righe);
        usort($v, fn($a, $b) => strcmp($a[0], $b[0]));
        return md5(json_encode($v));
    }

    /** Sostituisce il contenuto della tabella in una transazione. */
    public function salva(array $righe): void
    {
        $this->modx->beginTransaction();
        try {
            $this->modx->exec('DELETE FROM `' . $this->tabella() . '`');
            $st = $this->modx->prepare('INSERT INTO `' . $this->tabella() . '` (id, titolo, citta, regione, settore, url, url_candidatura,
                data_pubblicazione, retribuzione, importata_il) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            foreach ($righe as $r) $st->execute(array_values($r));
            $this->modx->commit();
        } catch (\Throwable $e) {
            $this->modx->rollBack();
            throw $e;
        }
    }

    /** Pagine OSS (template oss-landing, alias oss-…) e /lavora-con-noi: la loro cache va svuotata quando l'elenco cambia. */
    public function pagineOss(): array
    {
        $tpl = $this->modx->getObject(modTemplate::class, ['templatename' => 'oss-landing']);
        if (!$tpl) return [];
        $ids = [];
        foreach ($this->modx->getIterator(modResource::class, ['template' => $tpl->get('id'), 'deleted' => 0]) as $r)
            if (str_starts_with((string) $r->get('alias'), 'oss-')) $ids[] = (int) $r->get('id');
        // /lavora-con-noi mostra il numero di offerte per regione
        if ($l = $this->modx->getObject(modResource::class, ['uri:IN' => ['lavora-con-noi', 'lavora-con-noi/'], 'deleted' => 0])) $ids[] = (int) $l->get('id');
        return $ids;
    }

    public function svuotaCache(array $ids): int
    {
        $n = 0;
        $chiave = $this->modx->getOption('cache_resource_key', null, 'resource');
        foreach ($ids as $id) {
            $r = $this->modx->getObject(modResource::class, $id);
            if (!$r) continue;
            $this->modx->cacheManager->delete($r->getCacheKey((string) $r->get('context_key')), [\xPDO\xPDO::OPT_CACHE_KEY => $chiave]); // contesto della risorsa: il cron gira in mgr
            $n++;
        }
        return $n;
    }

    /**
     * Import completo. $scrivi = false: scarica e confronta senza scrivere.
     * Ritorna ['esito' => ok|invariato|errore, 'offerte' => n, 'per_regione' => [...], 'messaggio' => ...]
     */
    public function importa(bool $scrivi = true, bool $accettaVuoto = false): array
    {
        [$feed, $err] = $this->scarica();
        if ($feed === null) return ['esito' => 'errore', 'messaggio' => $err . ': elenco precedente lasciato com\'è'];
        if (!$feed && !$accettaVuoto) return ['esito' => 'errore', 'messaggio' => 'feed vuoto: elenco precedente lasciato com\'è'];
        // un token sbagliato può dare una risposta 200 con un elenco che non contiene offerte (produzione 30/11: 1 elemento)
        $valide = count(array_filter($feed, fn($j) => is_array($j) && isset($j['title'], $j['region'], $j['url'])));
        if ($feed && $valide === 0) return ['esito' => 'errore', 'messaggio' => 'il feed non contiene offerte riconoscibili (token giusto?): '
            . mb_substr(json_encode($feed[0], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 0, 200) . ' — elenco precedente lasciato com\'è'];
        $nuove = $this->filtra($feed);
        $per = [];
        foreach ($nuove as $r) $per[$r['regione']] = ($per[$r['regione']] ?? 0) + 1;
        ksort($per);
        $cambia = self::impronta($nuove) !== self::impronta($this->attuali());
        $esito = ['esito' => $cambia ? 'ok' : 'invariato', 'feed' => count($feed), 'offerte' => count($nuove), 'per_regione' => $per];
        if (!$scrivi) return $esito + ['messaggio' => 'prova: niente scritto', 'elenco' => $nuove];
        if ($cambia) {
            $this->salva($nuove);
            $esito['cache_svuotata'] = $this->svuotaCache($this->pagineOss());
        }
        $this->modx->log(modX::LOG_LEVEL_INFO, '[aa-lavora-con-noi] import offerte OSS: ' . json_encode($esito));
        return $esito;
    }
}
