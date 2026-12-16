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
 * Il paragrafo (<p class="strutture-citate">) sta fra <!-- inizio strutture --> e <!-- fine strutture -->: si aggiorna o si
 * toglie senza toccare il resto; se l'editor ha tolto i commenti, lo si riconosce dalla classe.
 * Le strutture già collegate nel testo (per esempio dai link della descrizione YouTube) non si ripetono.
 */

namespace KosVideoYoutube;

use MODX\Revolution\{modX, modResource};

class Strutture
{
    public const INIZIO = '<!-- inizio strutture -->';
    public const FINE = '<!-- fine strutture -->';
    /** nomi troppo generici per il riconoscimento dal testo: solo Gemini, che vede il contesto */
    private const GENERICI = ['centro medico riabilitativo', 'fidia', 'casa pero'];
    public const MAX = 6;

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
            $citta = trim((string) $r->getTVValue('str.citta'));
            $c['K' . $r->get('id')] = ['nome' => $nome, 'citta' => $citta, 'href' => '[[~' . (int) $r->get('id') . ']]', 'id' => (int) $r->get('id'), 'chiavi' => []];
        }
        $c = self::conChiavi($c);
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

    /** chiavi del riconoscimento per nome delle strutture kosgroup.com (codici K…) */
    public static function conChiavi(array $c): array
    {
        // chiavi del riconoscimento per nome, solo per i nomi non ambigui: un nome uguale a un altro o che è l'inizio di un
        // altro («Villa Rosa» / «Villa Rosa Diagnostica», «Villa dei Pini» / «… Civitanova») resta a Gemini
        $nomi = array_map(fn($x) => self::norm($x['nome']), array_filter($c, fn($k) => $k[0] === 'K', ARRAY_FILTER_USE_KEY));
        foreach ($c as $k => &$s) {
            if ($k[0] !== 'K') continue;
            $n = $nomi[$k];
            if (in_array($n, self::GENERICI, true)) continue;
            foreach ($nomi as $k2 => $n2) if ($k2 !== $k && ($n2 === $n || str_starts_with($n2, "$n "))) continue 2;
            $s['chiavi'][] = $n;
            // «Villa dei Pini Civitanova» detto «Villa dei Pini di Civitanova» o «… di Civitanova Marche»
            $p = explode(' ', $n);
            for ($i = 2; $i < count($p); $i++) foreach (['di', 'a', 'in'] as $prep) $s['chiavi'][] = implode(' ', array_slice($p, 0, $i)) . " $prep " . implode(' ', array_slice($p, $i));
            $ci = self::norm($s['citta']);
            if ($ci !== '' && !str_contains(" $n ", " $ci ")) foreach (['di', 'a', 'in'] as $prep) $s['chiavi'][] = "$n $prep $ci";
            if ($ci !== '') foreach ($p as $i => $w) if ($i >= 2 && str_starts_with($ci, implode(' ', array_slice($p, $i)) . ' ')) { $s['chiavi'][] = implode(' ', array_slice($p, 0, $i)) . " $ci"; foreach (['di', 'a', 'in'] as $prep) $s['chiavi'][] = implode(' ', array_slice($p, 0, $i)) . " $prep $ci"; }
        }
        unset($s);
        return $c;
    }

    public static function norm(string $t): string
    {
        $t = mb_strtolower(html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $t = strtr($t, ['à' => 'a', 'á' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'í' => 'i', 'ò' => 'o', 'ó' => 'o', 'ù' => 'u', 'ú' => 'u', '’' => ' ', "'" => ' ']);
        return trim(preg_replace('/[^a-z0-9]+/', ' ', $t));
    }

    /**
     * riconoscimento dal testo: un nome intero, senza attraversare la punteggiatura, con almeno una parola maiuscola
     * («a casa, però» non è Casa Pero); fra due corrispondenze sovrapposte vince la più lunga
     */
    public function dalTesto(string $testo): array
    {
        $testo = html_entity_decode(strip_tags($testo), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        preg_match_all("/[\\p{L}\\p{N}]+|[^\\p{L}\\p{N}\\s'’\\-–—]+/u", $testo, $m);
        $t = ' '; $inizio = [];   // posizione nel testo normalizzato => la parola originale inizia con la maiuscola
        foreach ($m[0] as $w) {
            if (!preg_match('/^[\\p{L}\\p{N}]/u', $w)) { $t .= '| '; continue; }   // punteggiatura: barriera
            $inizio[strlen($t)] = (bool) preg_match('/^\\p{Lu}/u', $w);
            $t .= self::norm($w) . ' ';
        }
        $trovati = [];
        foreach ($this->catalogo() as $cod => $s) foreach ($s['chiavi'] as $k) {
            $pos = 0;
            while (($i = strpos($t, " $k ", $pos)) !== false) {
                $fine = $i + strlen($k) + 1; $maiuscola = false;
                foreach ($inizio as $x => $u) if ($u && $x > $i && $x < $fine) { $maiuscola = true; break; }
                if ($maiuscola) $trovati[] = [$cod, $i, $fine];
                $pos = $i + 1;
            }
        }
        usort($trovati, fn($a, $b) => ($b[2] - $b[1]) <=> ($a[2] - $a[1]));
        $presi = []; $spazi = [];
        foreach ($trovati as [$cod, $da, $a]) {
            foreach ($spazi as [$x, $y]) if ($da < $y && $a > $x) continue 2;
            $spazi[] = [$da, $a]; $presi[$cod] = true;
        }
        return array_keys($presi);
    }

    /**
     * residenze Anni Azzurri proposte da Gemini: scartate solo quando una struttura kosgroup.com ha lo stesso nome
     * (Villa Pineta) e il testo non dice «Residenza/RSA/Anni Azzurri <nome>»
     */
    public function filtraResidenze(array $codici, string $testo): array
    {
        $c = $this->catalogo(); $t = ' ' . self::norm($testo) . ' ';
        $dalTesto = $this->dalTesto($testo);
        $nomiK = []; foreach ($c as $k => $s) if ($k[0] === 'K') $nomiK[self::norm($s['nome'])] = true;
        return array_values(array_filter($codici, function ($k) use ($c, $t, $dalTesto, $nomiK) {
            if (($k[0] ?? '') !== 'A' || in_array($k, $dalTesto, true) || !isset($c[$k])) return true;
            $nucleo = self::norm(preg_replace('/^Residenza Anni Azzurri\s+/iu', '', $c[$k]['nome']));
            // solo il caso omonimo (Villa Pineta ospedale / Residenza Villa Pineta) richiede che il testo nomini la residenza;
            // altrimenti vale Gemini, che riconosce anche sigle e città («PGR di Milano», «Centro diurno a Grosseto»)
            return !isset($nomiK[$nucleo]);
        }));
    }

    /**
     * nomi che sono l'inizio di un altro (Villa Rosa / Villa Rosa Diagnostica): se titolo o descrizione contengono le
     * parole in più del nome lungo («diagnostica»), vale la struttura dal nome lungo e quella dal nome corto si toglie
     * (Danilo, 16/12: i video sulla diagnostica di Villa Rosa sono di Villa Rosa Diagnostica)
     */
    public function preferisciNomeLungo(array $codici, string $titoloDescrizione): array
    {
        $c = $this->catalogo(); $t = ' ' . self::norm($titoloDescrizione) . ' ';
        $out = $codici;
        foreach ($codici as $k) {
            if (($k[0] ?? '') !== 'K' || !isset($c[$k])) continue;
            $n = self::norm($c[$k]['nome']);
            foreach ($c as $k2 => $s2) {
                if ($k2[0] !== 'K' || $k2 === $k) continue;
                $n2 = self::norm($s2['nome']);
                if (!str_starts_with($n2, "$n ")) continue;
                $resto = substr($n2, strlen($n) + 1);
                if (str_contains($t, " $resto ")) { $out = array_map(fn($x) => $x === $k ? $k2 : $x, $out); break; }
            }
        }
        return array_values(array_unique($out));
    }

    /** codici validi del catalogo, nell'ordine dato, senza doppioni */
    public function validi(array $codici): array
    {
        $c = $this->catalogo();
        return array_slice(array_values(array_unique(array_filter($codici, fn($k) => isset($c[$k])))), 0, self::MAX);
    }

    /** elenco per Gemini: una riga per struttura */
    public function perGemini(): string
    {
        $r = [];
        foreach ($this->catalogo() as $cod => $s) $r[] = "$cod = {$s['nome']}" . ($s['citta'] !== '' ? " ({$s['citta']})" : '');
        return implode("\n", $r);
    }

    private const RE = '#\R?(?:<!-- inizio strutture -->.*?<!-- fine strutture -->|<p class="strutture-citate">.*?</p>)#s';

    public static function senzaBlocco(string $c): string
    {
        return rtrim(preg_replace(self::RE, '', $c));
    }

    public static function blocco(string $c): string
    {
        return preg_match(self::RE, $c, $m) ? $m[0] : '';
    }

    /** codici delle strutture già nel paragrafo (per rifarlo uguale dopo un cambio del testo) */
    public function codiciDaBlocco(string $c): array
    {
        $b = self::blocco($c); $out = [];
        if ($b === '') return [];
        foreach ($this->catalogo() as $k => $s) if (str_contains($b, 'href="' . $s['href'] . '"')) $out[] = $k;
        return $out;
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
            if (!$s['id'] && str_contains($base, 'href="' . $s['href'] . '"')) continue;
            $link[] = '<a href="' . $s['href'] . '">' . htmlspecialchars($s['nome'], ENT_QUOTES) . '</a>';
        }
        if (!$link) return $base;
        $etichetta = count($link) === 1 ? 'Struttura citata nel video' : 'Strutture citate nel video';
        return ($base !== '' ? "$base\n" : '') . self::INIZIO . "\n<p class=\"strutture-citate\">$etichetta: " . implode(', ', $link) . ".</p>\n" . self::FINE;
    }

    /** nomi dei codici, per i messaggi */
    public function nomi(array $codici): string
    {
        $c = $this->catalogo();
        return implode(', ', array_map(fn($k) => $c[$k]['nome'], $this->validi($codici)));
    }
}
