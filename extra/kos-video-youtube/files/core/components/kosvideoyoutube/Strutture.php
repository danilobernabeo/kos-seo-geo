<?php
/**
 * Strutture citate in un video (decisione di Danilo del 16/12): in fondo al testo della pagina video un paragrafo
 * «Strutture citate nel video: …» con i link alle schede, [[~id]] per le strutture di kosgroup.com (/it/centri/…),
 * link esterno per le residenze di anniazzurri.it (che non hanno una scheda su kosgroup.com).
 *
 * Fonti: titolo e descrizione YouTube (riconoscimento per nome, prudente) più, quando Vertex è configurato, Gemini su
 * testo soltanto (titolo, descrizione e trascrizione già fatta): sceglie dal catalogo le strutture nominate. Per le
 * testimonianze senza consenso Gemini riceve solo titolo e descrizione, mai il racconto.
 *
 * Il paragrafo sta fra <!-- inizio strutture --> e <!-- fine strutture -->: si aggiorna o si toglie senza toccare il resto.
 * Le strutture già collegate nel testo (per esempio dai link della descrizione YouTube) non si ripetono.
 */

namespace KosVideoYoutube;

use MODX\Revolution\{modX, modResource};

class Strutture
{
    public const INIZIO = '<!-- inizio strutture -->';
    public const FINE = '<!-- fine strutture -->';
    /** nomi troppo generici per il riconoscimento dal testo: solo Gemini, che vede il contesto */
    private const GENERICI = ['centro medico riabilitativo', 'fidia'];

    private ?array $catalogo = null;

    public function __construct(private modX $modx) {}

    /** codice => ['nome', 'citta', 'href', 'id' (solo kosgroup), 'chiavi' => nomi normalizzati per il riconoscimento] */
    public function catalogo(): array
    {
        if ($this->catalogo !== null) return $this->catalogo;
        $c = [];
        $q = $this->modx->newQuery(modResource::class, ['context_key' => 'web', 'published' => 1, 'deleted' => 0, 'uri:LIKE' => 'it/centri/%']);
        foreach ($this->modx->getIterator(modResource::class, $q) as $r) {
            $uri = trim((string) $r->get('uri'), '/');
            if (substr_count($uri, '/') !== 2) continue;              // solo le schede: it/centri/<alias>
            $nome = trim((string) $r->get('pagetitle'));
            $chiavi = [];
            $n = self::norm($nome);
            if (!in_array($n, self::GENERICI, true)) {
                $chiavi[] = $n;
                // «Villa dei Pini Civitanova» detto «Villa dei Pini di Civitanova»: preposizione fra nome e città
                $p = explode(' ', $n);
                for ($i = 2; $i < count($p); $i++) foreach (['di', 'a', 'in'] as $prep) $chiavi[] = implode(' ', array_slice($p, 0, $i)) . " $prep " . implode(' ', array_slice($p, $i));
            }
            $c['K' . $r->get('id')] = ['nome' => $nome, 'citta' => '', 'href' => '[[~' . (int) $r->get('id') . ']]', 'id' => (int) $r->get('id'), 'chiavi' => $chiavi];
        }
        $aa = json_decode((string) @file_get_contents(__DIR__ . '/strutture-aa.json'), true)['strutture'] ?? [];
        foreach ($aa as $i => $s) {
            $nucleo = self::norm(preg_replace('/^Residenza Anni Azzurri\s+/iu', '', $s['nome']));
            $chiavi = [];
            // il solo nome della residenza («Minerva», «Ducale») è ambiguo: serve «Residenza», «RSA» o «Anni Azzurri» davanti
            foreach (['residenza anni azzurri', 'rsa anni azzurri', 'anni azzurri', 'residenza', 'rsa'] as $pre) $chiavi[] = "$pre $nucleo";
            $c['A' . ($i + 1)] = ['nome' => $s['nome'], 'citta' => $s['citta'], 'href' => $s['url'], 'id' => 0, 'chiavi' => $chiavi];
        }
        return $this->catalogo = $c;
    }

    public static function norm(string $t): string
    {
        $t = mb_strtolower(html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $t = strtr($t, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', '’' => ' ', "'" => ' ']);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $t));
    }

    /** riconoscimento dal testo: corrispondenza di un nome intero; fra due corrispondenze sovrapposte vince la più lunga */
    public function dalTesto(string $testo): array
    {
        $t = ' ' . self::norm($testo) . ' ';
        $trovati = [];
        foreach ($this->catalogo() as $cod => $s) foreach ($s['chiavi'] as $k) {
            $pos = 0;
            while (($i = strpos($t, " $k ", $pos)) !== false) { $trovati[] = [$cod, $i, $i + strlen($k) + 1]; $pos = $i + 1; }
        }
        usort($trovati, fn($a, $b) => ($b[2] - $b[1]) <=> ($a[2] - $a[1]));
        $presi = []; $spazi = [];
        foreach ($trovati as [$cod, $da, $a]) {
            foreach ($spazi as [$x, $y]) if ($da < $y && $a > $x) continue 2;
            $spazi[] = [$da, $a]; $presi[$cod] = true;
        }
        return array_keys($presi);
    }

    /** codici validi del catalogo, nell'ordine dato, senza doppioni */
    public function validi(array $codici): array
    {
        $c = $this->catalogo();
        return array_values(array_unique(array_filter($codici, fn($k) => isset($c[$k]))));
    }

    /** elenco per Gemini: una riga per struttura */
    public function perGemini(): string
    {
        $r = [];
        foreach ($this->catalogo() as $cod => $s) $r[] = "$cod = {$s['nome']}" . ($s['citta'] !== '' ? " ({$s['citta']})" : '');
        return implode("\n", $r);
    }

    public static function senzaBlocco(string $c): string
    {
        return rtrim(preg_replace('#\R?' . preg_quote(self::INIZIO, '#') . '.*?' . preg_quote(self::FINE, '#') . '#s', '', $c));
    }

    /** contenuto con il paragrafo aggiornato (o tolto se non resta nessuna struttura da collegare) */
    public function applica(string $contenuto, array $codici): string
    {
        $base = self::senzaBlocco($contenuto);
        $c = $this->catalogo();
        preg_match_all('/\[\[~(\d+)\]\]/', $base, $m);
        $gia = array_map('intval', $m[1]);
        $link = [];
        foreach ($this->validi($codici) as $k) {
            $s = $c[$k];
            if ($s['id'] && in_array($s['id'], $gia, true)) continue;
            if (!$s['id'] && str_contains($base, $s['href'])) continue;
            $link[] = '<a href="' . $s['href'] . '">' . htmlspecialchars($s['nome'], ENT_QUOTES) . '</a>';
        }
        if (!$link) return $base;
        $etichetta = count($link) === 1 ? 'Struttura citata nel video' : 'Strutture citate nel video';
        return ($base !== '' ? "$base\n" : '') . self::INIZIO . "\n<p>$etichetta: " . implode(', ', $link) . ".</p>\n" . self::FINE;
    }

    /** nomi dei codici, per i messaggi */
    public function nomi(array $codici): string
    {
        $c = $this->catalogo();
        return implode(', ', array_map(fn($k) => $c[$k]['nome'], $this->validi($codici)));
    }
}
