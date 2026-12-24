"""Riconoscimento dei luoghi nella ricerca e strutture vicine (linea C, offerta del 10/12).

Luoghi: comuni, province (unità territoriali sovracomunali) e regioni dall'elenco ISTAT (dati/comuni.json, generato da
scripts/ricerca/comuni-istat.py). Strutture: schede con coordinate dei due siti (dati/strutture.json, dalle TV str.*
aggiornate ogni notte dall'importazione RetailTune; scripts/ricerca/strutture-luoghi.php).

Regole:
- si cerca il nome più lungo (fino a 4 parole); i comuni che sono anche parole comuni (NON_LUOGHI) non contano, salvo
  dopo «a», «in», «di», «vicino», «provincia di»...;
- un nome che nella ricerca fa parte di un nome di struttura («santo stefano porto potenza» → non Potenza) non conta;
- comune: strutture della sua provincia, per distanza dal comune (16/12 sera); se non ce ne sono, le PIU_VICINE più vicine;
- provincia e regione: strutture della provincia o della regione; se non ce ne sono, le più vicine al loro centro;
- kosgroup.com mostra tutte le strutture (anche le residenze Anni Azzurri), anniazzurri.it solo le residenze;
- area (14/12): se la ricerca nomina un'area (RSA, riabilitazione, psichiatria, visite ed esami: AREE_PAROLE) si
  mostrano solo le strutture di quell'area (TV str.aree dall'import RetailTune; senza aree: le residenze di
  anniazzurri.it valgono come Residenze_per_anziani, le altre come strutture non residenziali);
- distanza massima (14/12): senza strutture in zona, se la più vicina è oltre LONTANO_KM non si propone niente
  («Non abbiamo residenze in Puglia»), solo la mappa.
Il nome del luogo non va nei log (si registra solo il tipo).
"""
import json
import math
import re
from pathlib import Path

from orari import oggi
from testo import normalizza

DATI = Path(__file__).parent / 'dati'
RAGGIO_KM = 30
MASSIMO = 60  # schede restituite, tutte quelle della mappa: le prime 3 si vedono, le altre con «Mostra le altre» (16/12; prima 6)
PIU_VICINE = 3
LONTANO_KM = 100
VICINA_FUORI_KM = 2  # differenza minima per segnalare la struttura vicina in un'altra provincia (17/12)

RESIDENZE = 'Residenze_per_anziani'
NON_RESIDENZIALI = {'Ambulatori_e_medicina_specialistica', 'Riabilitazione', 'Psichiatria'}
# radici (inizio di parola, testo normalizzato) che indicano l'area cercata
AREE_PAROLE = {
    RESIDENZE: ['rsa', 'rsd', 'residenz', 'anzian', 'casa di riposo', 'case di riposo', 'centro diurno', 'centri diurni',
                'alzheimer', 'demenz', 'senior', 'non autosufficient', 'hospice', 'cure palliative', 'senior living', 'appartament',
                'alloggi protett'],
    'Riabilitazione': ['riabilit', 'fisioterap', 'fisiatr', 'logoped', 'neuromotor', 'pavimento pelvico', 'idrokinesi'],
    'Psichiatria': ['psichiatr', 'salute mentale', 'depress', 'anoress', 'bulimi', 'disturbi alimentari',
                    'comportamento alimentare', 'dipendenz', 'comunita terapeutic', 'bipolar', 'schizofren', 'psicos'],
    'Ambulatori_e_medicina_specialistica': ['poliambulator', 'ambulator', 'visit', 'esam', 'analisi', 'prelievi',
                                            'prelievo', 'laboratori', 'radiolog', 'ecograf', 'risonanz', 'tac',
                                            'dentist', 'odontoiatr', 'dentale', 'specialist', 'diagnostic', 'cardiolog',
                                            'check up', 'medicina dello sport'],
}
_AREE_RE = {a: re.compile(r'\b(?:' + '|'.join(re.escape(p) for p in parole) + ')') for a, parole in AREE_PAROLE.items()}


# dentro le residenze per anziani: RSA, centri diurni e hospice si distinguono dal nome della scheda (14/12)
_UNITA = {'centro_diurno': re.compile(r'\bcentr[oi] diurn'), 'hospice': re.compile(r'\bhospice\b'),
          # appartamenti per anziani autosufficienti (Senior Living di Bergamo): unità socio-assistenziale, non RSA
          'appartamenti': re.compile(r'\b(?:senior living|appartament|alloggi protett|autosufficient)')}


def unita_cercata(q):
    t = normalizza(q)
    trovate = [u for u, r in _UNITA.items() if r.search(t)]
    if trovate:
        return trovate[0]
    return 'residenza' if re.search(r'\b(?:rsa|rsd|residenz|casa di riposo|case di riposo)', t) else ''


def _unita(s):
    n = normalizza(s['nome'] + ' ' + s['url'].rsplit('/', 1)[-1].replace('-', ' '))
    return next((u for u, r in _UNITA.items() if r.search(n)), 'residenza')


_SENZA_SEDE = re.compile(r'\b(?:domicil|a casa|rsa aperta)')


def aree_cercate(q):
    t = normalizza(q)
    return {a for a, r in _AREE_RE.items() if r.search(t)}


def _aree(s):
    if s.get('aree'):
        return set(s['aree'].split(','))
    return {RESIDENZE} if s['sito'] == 'anniazzurri' else set(NON_RESIDENZIALI)

# comuni che sono anche parole comuni nelle ricerche (dalla prova di novembre, scripts/ricerca/misura.py, più altri)
# «in campagna», «a norma», «al terzo piano» (24/12): comuni che non sono mai il luogo cercato
MAI_LUOGHI = {'scena', 'male', 'campagna', 'norma', 'ultimo', 'terzo', 'quarto', 'quinto', 'settimo', 'nomi', 'conta',
              'siano', 'anzi', 'liberi', 'meta', 'finale', 'inverno'}
# Comuni che sono anche parole di uso comune (24/12, call center: «dove trovo le rette» mostrava le strutture vicine a
# Trovo, in provincia di Pavia; «non è in grado di camminare» quelle vicine a Grado). Contano come luogo solo se la
# ricerca è il solo nome, se vengono dopo una parola di struttura («rsa grado», «rsa a trovo») o dopo «a», «vicino a»,
# «zona», «provincia di», «comune di». Elenco scelto a mano fra i comuni con frequenza alta nell'italiano (wordfreq).
PAROLE_COMUNI = set(
    'trovo grado rende bianco bianchi sacco canale zone onore nave grosso rossa segni romana chiusa fascia naso bomba '
    'torno colonna licenza tornata mossa amato cardinale mura parete capaci viola quindici troia greci musei fallo '
    'cambiano quadri donato cerchio ponti urbana panni lana canna calci carro lenta toro castelli matrice arena fortezza '
    'amaro campana martello maglie fossa rotonda scopa force penne mattinata patti altare lode altissimo borghi erbe '
    'laghi giove acuto archi liscia diamante candela contrada casella camino mantello rive pizzo apice volano nesso cene '
    'sigillo grotte novella taverna asso monta macello ceto pila cave covo maglione terrazzo barile perito sommo fosso '
    'portici mango levate greggio premia fornelli furore riposto fornace tramonti girasole pico soave dazio stilo serrata '
    'pigra tortora serre pergola mozzo ardore benestare soglio spinoso camini marta barbara vittoria bruno potenza massa '
    'quattro chiesa mercato guarda piazza termini palazzo battaglia guardia romano madonna campione montagna marina '
    'pietra taglio rivolta angolo fabbrica fabbriche tempio popoli boschi schiavi fontana cappella cappelle monastero '
    'giardini macchia limone cancello casale stagno pellegrino portico scaletta lastra inverso montano belvedere incisa '
    'villetta fossato altopiano'.split())
NON_LUOGHI = set('salve mese parenti posta carbone varsi sono cento fondi lavoro villa casa santa centro bella vita '
                 'monte piano valle porto calcio cane ponte pace sole nove mare colle cervo ospedaletto arco pero bra '
                 'campo campi fiume lago scala forno capo prato rocca torre pieve corte castello medicina dello minori '
                 'front monti opera piscina viale piatto venosa dolce bono stella alto quarto mele falcone paola '
                 'tortorella ginestra cura cure lettere rose mezzane vita albi fara tre ville sale nus lu '
                 'fisioterapia pace orta sostegno male scena fonte paese porte rosa'.split())
# servizi che si scrivono con «di» davanti a un nome comune che è anche un comune: «amministratore di sostegno» non è
# Sostegno (BI), «progetto di vita» non è Vita (TP). Per le parole di NON_LUOGHI «di» e «da» contano come indicatori
# solo dopo una parola di struttura o di luogo («rsa di prato», «residenze di vita»), 16/12.
_PRIMA_DI_LUOGO = {'rsa', 'rsd', 'residenza', 'residenze', 'struttura', 'strutture', 'centro', 'centri', 'casa', 'case',
                   'poliambulatorio', 'hospice', 'diurno', 'comune', 'provincia', 'zona', 'anziani', 'riposo', 'vicino'}
# parole che, subito prima, rendono un nome ambiguo comunque un luogo («rsa a prato», «residenze in provincia di cuneo»)
INDICATORI = {'a', 'ad', 'in', 'di', 'da', 'vicino', 'presso', 'zona', 'provincia', 'regione', 'comune'}


ALIAS = {'reggio emilia': "Reggio nell'Emilia", 'reggio calabria': 'Reggio di Calabria',
         'bolzano bozen': 'Bolzano', 'forli': 'Forlì', 'pesaro urbino': 'Pesaro',
         # grafie staccate e nomi inglesi delle città principali (revisione del 17/12: «rsa san remo», «near milan»)
         'san remo': 'Sanremo', 'milan': 'Milano', 'rome': 'Roma', 'turin': 'Torino', 'genoa': 'Genova',
         'venice': 'Venezia', 'florence': 'Firenze', 'naples': 'Napoli', 'padua': 'Padova', 'mantua': 'Mantova'}


# tipo di struttura ambulatoriale dalla ricerca (16/12): «punto prelievi pesaro» mostra solo i punti prelievo, non tutta
# l'area Ambulatori di RetailTune (che comprende poliambulatori, cliniche dentali e centri di riabilitazione ambulatoriale)
_TIPI_AMB = {}
_TIPI_AMB_RE = [('punti_prelievo', re.compile(r'\b(?:prelie|analisi del sangue|esami del sangue)')),
                ('cliniche_dentali', re.compile(r'\b(?:dentist|dental|odontoiatr|ortodon|implantolog)')),
                ('poliambulatori', re.compile(r'\bpoliambulator')),
                # ospedali (17/12, «ospedale provincia di fermo»): il gruppo RetailTune più le strutture «Ospedale …»
                ('ospedali', re.compile(r'\bospedal'))]


def tipo_ambulatoriale(q):
    t = normalizza(q)
    return next((k for k, r in _TIPI_AMB_RE if r.search(t)), '')


def _carica():
    comuni = json.loads((DATI / 'comuni.json').read_text(encoding='utf-8'))
    strutture = json.loads((DATI / 'strutture.json').read_text(encoding='utf-8'))
    # id dello store locator RetailTune per la mappa compatta dei risultati (filtro storeids, 16/12)
    # (file assente o illeggibile: niente mappa compatta, la ricerca continua)
    global _TIPI_AMB
    try:
        dati_rt = json.loads((DATI / 'retailtune-id.json').read_text(encoding='utf-8'))
        rt = dati_rt['id']
        _TIPI_AMB = {k: set(v) for k, v in (dati_rt.get('tipi_ambulatoriali') or {}).items() if not k.startswith('_')}
    except (OSError, ValueError, KeyError):
        rt = {}
    # rette dalle carte dei servizi delle residenze (23/12, scripts/ricerca/faq-rette.py): file assente, niente retta
    try:
        rette = json.loads((DATI / 'rette.json').read_text(encoding='utf-8'))
    except (OSError, ValueError):
        rette = {}
    for s in strutture:
        s['rt'] = rt.get(s['url'])
        s['retta'] = rette.get(s['url'])
    return comuni, strutture


_COMUNI, _STRUTTURE = _carica()
_REGIONE_DI_SIGLA = {c['sp']: c['r'] for c in _COMUNI}


def _indice():
    nomi = {}
    for c in _COMUNI:
        for n in {c['n'], c['alt']} - {''}:
            for parte in n.split('/'):
                nomi.setdefault(normalizza(parte), []).append(('comune', c))
    province, regioni = {}, {}
    for c in _COMUNI:
        # nomi bilingui («Bolzano/Bozen», «Trentino-Alto Adige/Südtirol»): ogni parte vale come nome
        for parte in c['p'].split('/'):
            province.setdefault(normalizza(parte), []).append(c)
        for parte in c['r'].split('/'):
            regioni.setdefault(normalizza(parte), []).append(c)
    for k, cc in province.items():
        nomi.setdefault(k, []).append(('provincia', cc))
    for k, cc in regioni.items():
        nomi.setdefault(k, []).append(('regione', cc))
    # forma breve dei comuni di più parole («civitanova» → Civitanova Marche), solo se la prima parola è lunga,
    # identifica un solo comune e non è già un nome
    brevi = {}
    for c in _COMUNI:
        w = normalizza(c['n']).split()
        if len(w) > 1 and len(w[0]) >= 6:
            brevi.setdefault(w[0], []).append(c)
    for k, cc in brevi.items():
        if k not in nomi and k not in NON_LUOGHI:
            nomi[k] = [('comune', c) for c in cc]
    # nomi d'uso diversi dalla denominazione ISTAT
    for alias, ufficiale in ALIAS.items():
        nomi[alias] = [('comune', c) for c in _COMUNI if c['n'] == ufficiale]
    # località delle strutture che non sono comuni ISTAT (frazioni e quartieri: «Favaro Veneto», «Torrette di Ancona»,
    # «Montecosaro Scalo»), con le coordinate della struttura: il nome più specifico vince sulla regione (quarta
    # revisione, 17/12 notte, «rsa favaro veneto» letto come regione Veneto)
    per_sigla = {c['sp']: c for c in _COMUNI}
    for st in _STRUTTURE:
        k = normalizza(st.get('citta') or '')
        rif = per_sigla.get(st.get('sp'))
        if k and rif and len(k.split()) >= 2 and not any(t == 'comune' for t, _ in nomi.get(k, [])) and \
                k not in NON_LUOGHI and st.get('lat'):
            nomi.setdefault(k, []).insert(0, ('comune', dict(rif, c='', n=st['citta'], alt='', cap=False,
                                                            lat=st['lat'], lon=st['lon'])))
    for k in list(nomi):
        if len(k) < 3:
            del nomi[k]
    return nomi


_NOMI = _indice()
# frasi dei nomi e degli indirizzi delle strutture: un luogo dentro una di queste, insieme alla parola vicina, non conta
_FRASI_STRUTTURE = {normalizza(s['nome']) for s in _STRUTTURE} | \
                   {normalizza(s['url'].rstrip('/').rsplit('/', 1)[-1].replace('-', ' ')) for s in _STRUTTURE}


def _km(a_lat, a_lon, b_lat, b_lon):
    r = math.radians
    d = math.sin(r(b_lat - a_lat) / 2) ** 2 + math.cos(r(a_lat)) * math.cos(r(b_lat)) * math.sin(r(b_lon - a_lon) / 2) ** 2
    return 6371 * 2 * math.asin(math.sqrt(d))


# parole generiche accanto a un luogo: «anziani bergamo» non è il nome di una struttura anche se un indirizzo di
# pagina lo contiene (appartamenti-anziani-bergamo, 15/12)
_ACCANTO_GENERICHE = {'anziani', 'anziano', 'rsa', 'rsd', 'residenza', 'residenze', 'centro', 'centri', 'casa', 'case',
                      'appartamenti', 'alloggi', 'riabilitazione', 'psichiatria', 'poliambulatorio', 'hospice', 'diurno',
                      'per', 'a', 'di', 'in'}


def _dentro_nome_struttura(parole, i, j):
    """Il luogo parole[i:j] fa parte, con la parola prima o dopo, del nome di una struttura nella ricerca."""
    for a, b in ((i - 1, j), (i, j + 1)):
        if a < 0 or b > len(parole):
            continue
        if parole[a if a < i else b - 1] in _ACCANTO_GENERICHE:
            continue
        frase = ' '.join(parole[a:b])
        if any(re.search(r'(^| )' + re.escape(frase) + r'( |$)', f) for f in _FRASI_STRUTTURE):
            return True
    return False


def trova_luogo(q):
    """(tipo, nome, voci) del luogo nominato nella ricerca, o None. voci: per un comune l'elenco degli omonimi."""
    parole = normalizza(q).split()
    for n in (4, 3, 2, 1):
        for i in range(len(parole) - n + 1):
            chiave = ' '.join(parole[i:i + n])
            voci = _NOMI.get(chiave)
            if not voci:
                continue
            prima = parole[i - 1] if i else ''
            indicato = prima in INDICATORI
            if n == 1 and chiave in NON_LUOGHI and prima in ('di', 'da') and \
                    (parole[i - 2] if i >= 2 else '') not in _PRIMA_DI_LUOGO:
                indicato = False
            # «in scena», «fare del male»: comuni che coincidono con parole comuni anche dopo un indicatore
            if n == 1 and chiave in MAI_LUOGHI:
                continue
            if n == 1 and (chiave in NON_LUOGHI or len(chiave) < 4) and not indicato:
                continue
            if n == 1 and chiave in PAROLE_COMUNI and len(parole) > 1:
                avanti = [w for w in parole[:i] if w not in ('di', 'da', 'in', 'del', 'della')]
                if not (prima in ('a', 'ad', 'vicino', 'presso', 'zona', 'provincia', 'comune') or
                        (avanti and avanti[-1] in _PRIMA_DI_LUOGO - {'anziani'})):
                    continue
            if _dentro_nome_struttura(parole, i, i + n):
                continue
            # «provincia di X» e «regione X» scelgono il livello; altrimenti il comune ha la precedenza
            preferito = 'provincia' if prima == 'provincia' or 'provincia' in parole[max(0, i - 3):i] else \
                'regione' if prima == 'regione' else 'comune'
            per_tipo = {}
            for tipo, v in voci:
                per_tipo.setdefault(tipo, []).append(v)
            for tipo in (preferito, 'comune', 'provincia', 'regione'):
                if tipo in per_tipo:
                    v = per_tipo[tipo]
                    if tipo == 'comune':
                        return 'comune', v[0]['n'], v
                    return tipo, v[0][0]['p'] if tipo == 'provincia' else v[0][0]['r'], v[0]
    return None


def _centro(comuni):
    capo = [c for c in comuni if c['cap']]
    if len(capo) == 1:
        return capo[0]['lat'], capo[0]['lon']
    return sum(c['lat'] for c in comuni) / len(comuni), sum(c['lon'] for c in comuni) / len(comuni)


def _scegli_comune(voci, q, elenco):
    """Tra gli omonimi: quello con la sigla di provincia nella ricerca, poi il capoluogo, poi il più vicino a una
    struttura del sito (o il primo, senza strutture)."""
    sigle = set(normalizza(q).split())
    return next((x for x in voci if x['sp'].lower() in sigle), None) or next((x for x in voci if x['cap']), None) or \
        (min(voci, key=lambda x: min(_km(x['lat'], x['lon'], s['lat'], s['lon']) for s in elenco)) if elenco else voci[0])


_VUOTE_ZONA = {'e', 'di', 'del', 'della', 'dell', 'dei', 'degli', 'delle'}


def _carica_pagine_zona():
    try:
        d = json.loads((DATI / 'pagine-zona.json').read_text(encoding='utf-8'))
        return {k: v for k, v in d.items() if not k.startswith('_')}
    except (OSError, ValueError):
        return {}


_PAGINE_ZONA = _carica_pagine_zona()


def zona_della_ricerca(sito, q):
    """Luogo nominato, per orientare i risultati (17/12): {'tipo', 'comune', 'provincia', 'sigla', 'regione',
    'aggiunta'} oppure None. «aggiunta»: parole da aggiungere alla ricerca inviata a Vertex perché le pagine sul sito
    parlano della provincia, non dei singoli comuni («rsa pinerolo» → «rsa pinerolo torino»); vuota se la ricerca
    contiene già il nome della provincia (capoluoghi, «provincia di …»)."""
    trovato = trova_luogo(q)
    if not trovato:
        return None
    tipo, nome, voci = trovato
    if tipo == 'comune':
        elenco = [s for s in _STRUTTURE if sito == 'kosgroup' or s['sito'] == sito]
        c = _scegli_comune(voci, q, elenco)
        zona = {'tipo': tipo, 'comune': c['n'].split('/')[0], 'provincia': c['p'].split('/')[0], 'sigla': c['sp'],
                'regione': c['r'].split('/')[0]}
    elif tipo == 'provincia':
        zona = {'tipo': tipo, 'comune': '', 'provincia': voci[0]['p'].split('/')[0], 'sigla': voci[0]['sp'],
                'regione': voci[0]['r'].split('/')[0]}
    else:
        zona = {'tipo': tipo, 'comune': '', 'provincia': '', 'sigla': '', 'regione': voci[0]['r'].split('/')[0]}
    parole = normalizza(q).split()
    # parole della provincia senza articoli e preposizioni («Monza e della Brianza» → «monza brianza»); niente per i
    # capoluoghi, dove il nome del comune è già quello della provincia
    agg = [w for w in normalizza(zona['provincia']).split() if w not in _VUOTE_ZONA] \
        if tipo == 'comune' and not c['cap'] else []
    zona['aggiunta'] = ' '.join(w for w in agg if w not in parole)
    # la ricerca è solo il luogo («pinerolo», «a torino»): le pagine di zona vanno in cima anche senza parole d'area
    nome_l = set(normalizza(nome.split('/')[0]).split())
    zona['solo_luogo'] = not [w for w in parole if w not in nome_l and w not in INDICATORI]
    return zona


def strutture_del_comune(sito, comune, q='', massimo=3):
    """{url: nome} delle strutture del sito che stanno nel comune nominato (17/12: vanno prima delle pagine di zona),
    con l'area e l'unità cercate («rsa milano»: le residenze, non l'hospice), al massimo «massimo»."""
    c = normalizza(comune or '')
    cercate, unita = aree_cercate(q), unita_cercata(q)
    trovate = {}
    for s in _STRUTTURE:
        if not c or (sito != 'kosgroup' and s['sito'] != sito) or normalizza(s.get('citta') or '') != c:
            continue
        if cercate and not (_aree(s) & cercate):
            continue
        if unita and RESIDENZE in _aree(s) and _unita(s) != unita:
            continue
        trovate[s['url'].rstrip('/')] = s['nome']
        if len(trovate) >= massimo:
            break
    return trovate


_GENERICO_NOME = re.compile(r'^(?:residenza anni azzurri|anni azzurri|residenza|rsa|centro diurno integrato|centro diurno|'
                            r'poliambulatorio|casa di cura|centro|istituto|ospedale|clinica|punto prelievi)\s+')


def nomi_nominati(sito, q):
    """Parti distintive dei nomi delle strutture del sito presenti nella ricerca («rsa villa clarice» → {'villa clarice'}),
    almeno 5 lettere; le più lunghe assorbono quelle contenute («villa reale monza» non dà anche «villa reale») (17/12)."""
    t0 = ' ' + normalizza(q) + ' '
    # «s. sisto», «s stefano»: l'iniziale vale San, Santo o Santa (revisione del 17/12 sera)
    testi = [t0] + ([t0.replace(' s ', f' {x} ') for x in ('san', 'santo', 'santa')] if ' s ' in t0 else [])
    nomi = set()
    for s in _STRUTTURE:
        if sito != 'kosgroup' and s['sito'] != sito:
            continue
        for f in (normalizza(s['nome']), normalizza(s['url'].rstrip('/').rsplit('/', 1)[-1].replace('-', ' '))):
            n = _GENERICO_NOME.sub('', f).strip()
            # senza le iniziali puntate del nome («B. Franchiolo» → «franchiolo»)
            for m in {n, re.sub(r'(?:^| )\w(?= )', '', n).strip()}:
                if len(m) >= 5 and m not in {'anni azzurri', 'gruppo kos', 'kos'} and any(f' {m} ' in t for t in testi):
                    nomi.add(m)
    nomi = {n for n in nomi if not any(n != m and f' {n} ' in f' {m} ' for m in nomi)}
    # unità diversa da quella nominata («hospice campi bisenzio»: la residenza di Campi Bisenzio non è l'hospice di
    # San Giorgio a Colonica, che sta a Campi Bisenzio): il nome conta solo se c'è una struttura di quell'unità
    # (quarta revisione, 17/12 notte); altrimenti decide il luogo
    u = unita_cercata(q)
    if u and u != 'residenza':
        def unita_del_nome(n):
            return {_unita(s) for s in _STRUTTURE if (sito == 'kosgroup' or s['sito'] == sito) and f' {n} ' in
                    f" {normalizza(s['nome'])} {normalizza(s['url'].rstrip('/').rsplit('/', 1)[-1].replace('-', ' '))} "}
        nomi = {n for n in nomi if u in unita_del_nome(n)}
    return nomi


def struttura_nominata(sito, q, massimo=4):
    """Riquadro per una struttura cercata per nome (17/12, «rsa villa clarice»): la sua scheda (o le schede, se il nome
    è di più strutture: «san giuseppe») e la mappa compatta su di lei. None se il nome non c'è o è troppo generico
    (più di «massimo» strutture: «santo stefano» su kosgroup.com)."""
    nomi = nomi_nominati(sito, q)
    if not nomi:
        return None
    # tutte le strutture il cui nome contiene il nome cercato («san giuseppe»: Villa San Giuseppe, la residenza e il
    # centro diurno), prima quelle del tipo nominato nella ricerca («poliambulatorio san martino»)
    trovate = []
    for s in _STRUTTURE:
        if sito != 'kosgroup' and s['sito'] != sito:
            continue
        frasi = ' '.join((normalizza(s['nome']), normalizza(s['url'].rstrip('/').rsplit('/', 1)[-1].replace('-', ' '))))
        if any(f' {n} ' in f' {frasi} ' for n in nomi):
            trovate.append(s)
    parole_q = set(normalizza(q).split())
    if parole_q & {'rsa', 'casa'}:
        parole_q.add('residenza')
    # a parità, le strutture del sito in cui si cerca (su kosgroup.com Villa San Giuseppe prima della residenza Anni Azzurri)
    trovate.sort(key=lambda s: (-len(parole_q & (set(normalizza(s['nome']).split()) - set(' '.join(nomi).split()))),
                                s['sito'] != sito))
    # nome condiviso da molte strutture, anche come parte di un nome più lungo («santo stefano»: 20 centri): niente
    # riquadro, restano i risultati
    contengono = sum(1 for s in _STRUTTURE if (sito == 'kosgroup' or s['sito'] == sito) and any(
        f' {n} ' in f" {normalizza(s['nome'])} {normalizza(s['url'].rstrip('/').rsplit('/', 1)[-1].replace('-', ' '))} "
        for n in nomi))
    if not trovate or len(trovate) > massimo or contengono > massimo:
        return None
    nome = ' '.join(w.capitalize() for w in sorted(nomi, key=len)[-1].split())
    return {'nome': nome, 'tipo': 'struttura', 'zona': True, 'totale_zona': len(trovate), 'sigla': '', 'regione': '',
            'provincia': '', 'totale_mappa': len(trovate), 'raggio_km': RAGGIO_KM, 'lontano': False, 'vicina_fuori': None,
            'aree': [], 'unita': '', 'strutture': [_scheda({**s, 'km': 0}) for s in trovate],
            'mappa_rt': [s['rt'] for s in trovate if s.get('rt')]}


def nomina(nomi, titolo, url):
    """True se il titolo o l'indirizzo del risultato contengono uno dei nomi."""
    from urllib.parse import unquote
    testo = ' ' + normalizza((titolo or '') + ' ' + unquote(url or '').replace('-', ' ').replace('/', ' ')) + ' '
    return any(f' {n} ' in testo for n in nomi)


_URL_STRUTTURE = {s['url'].rstrip('/') for s in _STRUTTURE}


_NOME_DA_URL = {s['url'].rstrip('/'): s['nome'] for s in _STRUTTURE if s['sito'] == 'anniazzurri'}


def nome_struttura(sito, url):
    """Nome della struttura per la sua pagina (17/12, solo anniazzurri.it): nei risultati al posto del <title> scritto
    per Google («Volpiano RSA Casa di Riposo a Volpiano (TO)» → «Residenza Anni Azzurri Volpiano»). None se l'indirizzo
    non è la pagina di una struttura."""
    return _NOME_DA_URL.get((url or '').rstrip('/')) if sito == 'anniazzurri' else None


def ordine_struttura(url):
    """Ordine dei risultati della struttura nominata (17/12): la sua scheda, poi i suoi documenti (carta dei servizi,
    pieghevole), poi il resto (news)."""
    u = (url or '').rstrip('/')
    return 0 if u in _URL_STRUTTURE else 1 if u.lower().endswith('.pdf') else 2


def pagine_di_zona(sito, zona):
    """(pagine della zona [(url, titolo)] in ordine provincia, regione; url di tutte le pagine di zona del sito)."""
    d = _PAGINE_ZONA.get(sito) or {}
    tutte = {v[0] for v in (d.get('province') or {}).values()} | {v[0] for v in (d.get('regioni') or {}).values()}
    if not zona:
        return [], tutte
    mie = []
    p = (d.get('province') or {}).get(zona.get('sigla') or '')
    if p and zona['tipo'] in ('comune', 'provincia'):
        mie.append(tuple(p))
    r = (d.get('regioni') or {}).get(zona.get('regione') or '')
    if r:
        mie.append(tuple(r))
    return mie, tutte


# «qual è la rsa più economica in Lombardia?» (24/12, call center): le residenze della zona dalla retta più bassa
_ECONOMICA = re.compile(r' (?:economic(?:a|o|he)|meno car[aeio]|(?:costa|costano) (?:di )?meno|(?:basso|minor) (?:costo|prezzo)|'
                        r'(?:costo|prezzo) (?:piu )?basso|rett[ae] (?:piu )?bass[ae]|low cost) ')


# domande sui costi in generale (Danilo, 24/12): con una regione o una provincia l'ordine per retta vale sempre; con un
# comune («quanto costa una rsa a torino») resta la distanza, salvo che si chieda la più economica
_COSTO = re.compile(r' (?:cost[oi]|costa(?:no)?|prezz[oi]|rett[ae]|tariff[ae]|quanto (?:si )?(?:paga|spende|viene)) ')


def cerca_costo(q):
    return bool(_COSTO.search(' ' + normalizza(q).strip() + ' '))


def cerca_economica(q):
    return bool(_ECONOMICA.search(' ' + normalizza(q).strip() + ' '))


def _retta_minima(s):
    """La cifra più bassa a carico dell'ospite nella carta dei servizi, in convenzione o in privato; None se manca."""
    r = s.get('retta') or {}
    return min((r[k][0] for k in ('privato', 'convenzione') if r.get(k)), default=None)


def strutture_vicine(sito, q):
    """{'nome', 'tipo', 'zona', 'strutture': [{nome, url, citta, km, via, cap, telefono, oggi, …}]} oppure None."""
    trovato = trova_luogo(q)
    if not trovato:
        return None
    tipo, nome, voci = trovato
    elenco = [s for s in _STRUTTURE if sito == 'kosgroup' or s['sito'] == sito]
    # servizi senza sede (assistenza domiciliare, RSA aperta): nessun riquadro di strutture (15/12)
    if _SENZA_SEDE.search(normalizza(q)):
        return None
    cercate = aree_cercate(q)
    unita = ''
    if cercate:
        elenco = [s for s in elenco if _aree(s) & cercate]
        unita = unita_cercata(q) if cercate == {RESIDENZE} else ''
        if unita:
            elenco = [s for s in elenco if RESIDENZE not in _aree(s) or _unita(s) == unita]
        if not elenco:
            return None
    tipo_amb = tipo_ambulatoriale(q) if sito == 'kosgroup' else ''
    if tipo_amb and (_TIPI_AMB.get(tipo_amb) or tipo_amb == 'ospedali'):
        elenco = [s for s in elenco if s.get('rt') in _TIPI_AMB.get(tipo_amb, set()) or
                  (tipo_amb == 'ospedali' and normalizza(s['nome']).startswith('ospedale'))]
        unita = tipo_amb
        if not elenco:
            return None
    if tipo == 'comune':
        # omonimi («Calliano», «Castelfranco», «Civitanova»): quello con la sigla di provincia nella ricerca, poi il
        # capoluogo, poi quello più vicino a una struttura del sito
        c = _scegli_comune(voci, q, elenco)
        lat, lon = c['lat'], c['lon']
        # nome di comune che è anche nel nome di una struttura lontana («villalba»: Villalba (CL), Poliambulatorio
        # Villalba a Macerata): la ricerca parla della struttura, non del comune (15/12)
        parola = normalizza(c['n'])
        omonime = [x for x in _STRUTTURE if re.search(r'\b' + re.escape(parola) + r'\b', normalizza(x['nome']))]
        if omonime and all(_km(lat, lon, x['lat'], x['lon']) > RAGGIO_KM for x in omonime):
            return None
        nome = f"{c['n']} ({c['sp']})" if len(voci) > 1 else c['n']
        dentro = None
        sigla, regione, provincia = c['sp'], c['r'], c['p']
    else:
        lat, lon = _centro(voci)
        sigle = {c['sp'] for c in voci}
        sigla, regione = (voci[0]['sp'] if tipo == 'provincia' else ''), voci[0]['r']
        provincia = voci[0]['p'] if tipo == 'provincia' else ''
        dentro = (lambda s: s['sp'] in sigle) if tipo == 'provincia' else \
            (lambda s: _REGIONE_DI_SIGLA.get(s['sp']) == nome)
    con_km = sorted(({**s, 'km': _km(lat, lon, s['lat'], s['lon'])} for s in elenco), key=lambda s: s['km'])
    # un solo insieme per titolo, mappa, schede e link (Danilo, 16/12 sera): per un comune le strutture della sua
    # provincia, in ordine di distanza dal comune, così il numero è quello delle pagine provincia del sito e della mappa
    # filtrata per provincia (prima: il comune o 30 km). La struttura più vicina in assoluto, se sta in un'altra
    # provincia ed è più vicina di quelle della provincia, si segnala a parte (vicina_fuori), fuori dal conteggio.
    vicina_fuori = None
    if tipo == 'comune':
        zona = [s for s in con_km if s['sp'] == sigla]
        # solo se è più vicina di almeno VICINA_FUORI_KM: a pari distanza arrotondata sembrerebbe un errore (17/12)
        if zona and con_km and con_km[0]['sp'] != sigla and con_km[0]['km'] < zona[0]['km'] - VICINA_FUORI_KM:
            vicina_fuori = _scheda(con_km[0])
    else:
        zona = [s for s in con_km if dentro(s)]
    # più economica: ordine per retta minima; le strutture senza retta giornaliera in fondo
    per_retta = sito == 'anniazzurri' and (cerca_economica(q) or (tipo != 'comune' and cerca_costo(q))) and \
        sum(_retta_minima(s) is not None for s in zona) > 1
    if per_retta:
        # a parità di retta minima (in Piemonte la quota in convenzione è quasi uguale ovunque) conta quella privata
        privato = lambda s: ((s.get('retta') or {}).get('privato') or [float('inf')] * 2)
        zona.sort(key=lambda s: (_retta_minima(s) is None, _retta_minima(s) or 0, privato(s)))
    lontano = not zona and bool(con_km) and con_km[0]['km'] > LONTANO_KM
    # «ecco le più vicine» solo entro LONTANO_KM (revisione del 17/12 sera: Arco di Trento a 381 km per Fermo)
    scelte = zona[:MASSIMO] if zona else ([] if lontano else [x for x in con_km[:PIU_VICINE] if x['km'] <= LONTANO_KM])
    # filtri dello store locator RetailTune nell'indirizzo della mappa (?province=MI, ?region=Lombardia)
    # (RetailTune usa il nome italiano delle regioni bilingui: «Trentino-Alto Adige», non «…/Südtirol»)
    # quante strutture mostra la mappa con il suo filtro (provincia o regione): per un comune la zona del riquadro
    # (30 km) e la provincia della mappa non coincidono, e i due testi devono dirlo (14/12)
    if not zona:
        in_mappa = len(elenco)
    elif sigla:
        in_mappa = sum(1 for s in elenco if s['sp'] == sigla)
    else:
        in_mappa = sum(1 for s in elenco if _REGIONE_DI_SIGLA.get(s['sp']) == regione)
    return {'nome': nome.split('/')[0], 'tipo': tipo, 'zona': bool(zona), 'totale_zona': len(zona), 'sigla': sigla,
            'regione': regione.split('/')[0], 'provincia': provincia.split('/')[0], 'totale_mappa': in_mappa,
            'raggio_km': RAGGIO_KM, 'lontano': lontano, 'vicina_fuori': vicina_fuori, 'aree': sorted(cercate), 'unita': unita,
            'per_retta': per_retta,
            'strutture': [_scheda(s) for s in scelte],
            # strutture della mappa compatta (id RetailTune, filtro storeids): tutta la zona del riquadro, con le stesse
            # aree e unità, o le più vicine se in zona non ce ne sono (16/12)
            'mappa_rt': [s['rt'] for s in (zona or scelte) if s.get('rt')]}


# prefissi a 3 cifre (02 e 06 a 2, i cellulari 3xx a 3, gli altri fissi a 4)
_PREFISSI_3 = set('010 011 015 019 030 031 035 039 040 041 045 049 050 051 055 059 070 071 075 079 080 081 085 089 '
                  '090 091 095 099'.split())


def telefono_leggibile(numero):
    """«+390721437501» -> «0721 437501»; numeri esteri o non riconosciuti come arrivano."""
    n = re.sub(r'[^\d+]', '', numero or '')
    if n.startswith('+39'):
        n = n[3:]
    elif n.startswith('+'):
        return numero
    if not n.isdigit():
        return numero
    if n.startswith('800') or n.startswith('803') or n.startswith('3'):
        lungo = 3
    elif n[:2] in ('02', '06'):
        lungo = 2
    elif n[:3] in _PREFISSI_3:
        lungo = 3
    else:
        lungo = 4
    return f'{n[:lungo]} {n[lungo:]}'


_MINUSCOLE_CITTA = re.compile(r"(?<=\S )(Del|Della|Dello|Dei|Degli|Delle|Di|Da|In|Sul|Sulla|Al|Alla|E|D'|Dell')(?=[ A-Z])")


def citta_leggibile(c):
    """Preposizioni minuscole nei nomi delle città che arrivano maiuscole dai dati («San Benedetto Del Tronto»,
    «Quarto D'Altino», revisione del 17/12)."""
    return _MINUSCOLE_CITTA.sub(lambda m: m.group(1).lower(), c or '')


def _scheda(s):
    """Nome, indirizzo, telefono e orari di oggi per la scheda del riquadro (14/12). Campi vuoti se mancano nei dati."""
    return {'nome': s['nome'], 'url': s['url'], 'citta': citta_leggibile(s['citta']), 'km': round(s['km']), 'codice': s.get('codice', ''),
            'via': s.get('via', ''), 'cap': s.get('cap', ''), 'sp': s.get('sp', ''), 'telefono': telefono_leggibile(s.get('telefono', '')),
            'tel': s.get('telefono', ''), 'oggi': oggi(s.get('orari', ''), s.get('orari_speciali', '')), 'place_id': s.get('place_id', ''),
            'lat': s['lat'], 'lon': s['lon'], 'rt': s.get('rt'), 'retta': s.get('retta')}
