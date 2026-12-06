# Widget store locator: documentazione RetailTune del 4/12/2026

Uso interno. Sintesi dei due documenti «Funzionamento del widget store locator» (kosgroup.com e anniazzurri.it,
4/12/2026, ricevuti il 6/12), che sostituiscono il «Modello di configurazione» del 12/11. Per l'inserimento di
script e contenitore restano validi i paragrafi 3.2 e 3.5 della Specifica tecnica di integrazione. I PDF non sono nel
repository (documenti del fornitore). Dati di confronto: Stores API del 4/12 (129 strutture).

## 1. Inserimento

```html
<script src="https://mappe.<dominio>/dist/storelocator.bundle.js"></script>
<div id="rt-store-locator"></div>
<script>
 const retailtune = { apiKey: "CHIAVE_DEL_SITO", lang: "it", anchorId: "rt-store-locator",
   assetHostname: "https://mappe.<dominio>", /* mode, filters, editable, allStoresUrl */ };
</script>
```

- `apiKey`: chiave RetailTune del sito (test: ambiente di test e locale; produzione: domini del sito). La chiave di
  anniazzurri.it mostra solo le strutture Anni Azzurri.
- `loadGoogleMaps` (predefinito `true`): Google Maps lo carica il widget con le chiavi del progetto `kos-mappe`,
  impostate da RetailTune; nella pagina nessuna chiave Google. Serve un ID mappa del progetto `kos-mappe` (stile e
  segnaposto avanzati); finché manca, stile standard.
- `mode`: `full` (predefinito) o `compact` (ricerca e «Vicino a me», senza menu delle tipologie né «Filtri», barra con
  link ad `allStoresUrl`, obbligatorio).
- `filters`: `region`, `province`, `city`, `types` (solo kosgroup.com), `attributes` (`{ "<groupId>": ["<id>"] }`),
  `storeids` (store.id della Stores API). «E» fra filtri, «oppure» dentro un filtro e fra servizi dello stesso gruppo.
- `editable`: `types` (menu delle tipologie), `attributes` (gruppi nel pannello «Filtri»). Regione, provincia, città e
  `storeids` sono sempre fissi. Senza `filters` né `editable`: tutto modificabile; `filters` senza `editable`: tutto
  fisso. In `compact` `editable` è ignorato.
- Parametri nell'indirizzo con gli stessi nomi (`types`, `region`, `province`, `city`, `attributes[<groupId>]`,
  `storeids`): sostituiscono il filtro corrispondente (per i servizi gruppo per gruppo) e sono fissi se la pagina non
  ha `editable`.

## 2. Gruppi e id dei servizi (Stores API del 4/12)

| groupId | Gruppo | Id e servizi (strutture) |
|---|---|---|
| 1 | Prenotazione | 1 Prenotabile online (19) |
| 2 | Tipo di struttura ambulatoriale | 2 Poliambulatori (9), 3 Punti prelievo (6), 4 Ospedali (1), 5 Cliniche dentali (3) |
| 3 | Visite specialistiche | 6-30 (25 specialità) |
| 4 | Esami e diagnostica | 31-41 (11 esami, 41 TC Cone Beam) |
| 5 | Tipo di struttura riabilitativa | 42 Centri di riabilitazione (15), 43 Ambulatori di riabilitazione (15) |
| 6 | Tipi di riabilitazione | 44-57 |
| 7 | Tipo di struttura psichiatrica | 58 Cliniche psichiatriche (9), 59 Comunità terapeutiche psichiatriche (8), 60 Comunità terapeutiche riabilitative per minori (2) |
| 8 | Disturbi trattati | 61-72 |
| 9 | Tipo di struttura per anziani | 73 Residenze per anziani (57), 74 Centri diurni (5), 75 Hospice (2), 76 Appartamenti per anziani (1) |
| 10 | Chi accogliamo | 77-81 |
| 11 | Nuclei specialistici | 82-86 |
| 12 | Servizi per anziani | 87-92 |

Tipologie (`types`, solo kosgroup.com): `Ambulatori_e_medicina_specialistica`, `Riabilitazione`, `Psichiatria`,
`Residenze_per_anziani`. Il documento di kosgroup.com non ha la tabella dei gruppi: ricavata dall'API.

## 3. Configurazione proposta per le pagine (dal primo invio, §4)

| Pagina | Configurazione |
|---|---|
| AA `/residenze` (mappa generale) | `filters: { attributes: { "9": ["73"] } }, editable: { types: true, attributes: ["10","11","12"] }` |
| AA `/centri-diurni` | `filters: { attributes: { "9": ["74"] } }` |
| AA `/hospice` | `filters: { attributes: { "9": ["75"] } }` |
| AA pagine regione (6) | `mode: "compact", filters: { attributes: { "9": ["73"] }, region: ["<Regione>"] }, allStoresUrl: "https://anniazzurri.it/residenze"` |
| AA pagine provincia (14, più le nuove) | come sopra con `province: ["<sigla>"]` |
| KOS `/it/strutture` (mappa generale) | nessun `filters` né `editable` |
| KOS `/it/strutture/centri-riabilitazione` | `filters: { types: ["Riabilitazione"], attributes: { "5": ["42"] } }` |
| KOS `/it/strutture/ambulatori-di-riabilitazione` | `types: ["Riabilitazione"]`, `"5": ["43"]` |
| KOS `/it/strutture/cliniche-psichiatriche` | `types: ["Psichiatria"]`, `"7": ["58"]` |
| KOS `/it/strutture/comunita-terapeutiche-psichiatriche` | `types: ["Psichiatria"]`, `"7": ["59"]` |
| KOS `/it/strutture/comunita-terapeutiche-riabilitative-per-minori` | `types: ["Psichiatria"]`, `"7": ["60"]` |
| KOS `/it/strutture/poliambulatori` | `types: ["Ambulatori_e_medicina_specialistica"]`, `"2": ["2"]` |
| KOS `/it/strutture/punti-prelievo` (e `/check-up-analisi`) | `types: ["Ambulatori_e_medicina_specialistica"]`, `"2": ["3"]` |
| KOS `/it/strutture/ospedali` | `types: ["Ambulatori_e_medicina_specialistica"]`, `"2": ["4"]` |
| KOS `/it/strutture/cliniche-dentali` | `types: ["Ambulatori_e_medicina_specialistica"]`, `"2": ["5"]` |
| KOS `/it/strutture/hospice` | `types: ["Residenze_per_anziani"]`, `"9": ["75"]` |
| KOS `/it/strutture/residenze-per-anziani` | `types: ["Residenze_per_anziani"]`, `"9": ["73"]` |

Nel primo invio le pagine di tipologia di kosgroup.com avevano l'area modificabile: ora regione e provincia sono
sempre fisse, resta la ricerca per indirizzo. Da verificare sullo stage che `types` più il servizio del gruppo 2, 5,
7 o 9 dia esattamente le strutture della pagina attuale.

## 4. Punti da chiarire con RetailTune

1. Chiave RetailTune per gli stage (`stage.kosgroup.com`, `stage.anniazzurri.it`): vale la chiave di test?
2. Mappa generale centrata su Milano all'apertura: per kosgroup.com (Marche, Toscana, Campania...) meglio adattarla a
   tutte le strutture, come avviene con i filtri.
3. «Solo il quadrante geografico è usato in forma anonima, a fini statistici»: quale precisione e dove viene inviato
   (serve per l'informativa privacy).
4. Foto: nessuna delle 129 strutture ha foto (`media` vuoto), quindi ovunque l'immagine predefinita. Come caricarle
   (possiamo indicare la prima foto della galleria di ogni scheda).
5. `appointment_link` presente su 18 strutture, servizio «Prenotabile online» su 19: da allineare.
6. Cookie e archiviazione: oltre a `sessionStorage`, il widget o Google Maps impostano cookie? (dichiarazione
   Cookiebot).
7. Negli esempi gli indirizzi sono con `www`: le forme canoniche sono senza (`https://kosgroup.com`,
   `https://anniazzurri.it`); `allStoresUrl` sarà senza `www`.

## 5. Da fare da parte nostra

- ID mappa nel progetto `kos-mappe` (strada a, dopo il file dello stile).
- Elemento comune per l'inserimento (script, contenitore, oggetto `retailtune` da una TV della pagina), in cache, con
  il contenitore a dimensioni fisse (nessun CLS) e lo script caricato senza bloccare il rendering; prima sugli stage.
- Verifica con Cookiebot (caricato da GTM) che il widget non venga bloccato e che non servano categorie di consenso.
- Informativa privacy: geolocalizzazione su richiesta, salvata per la sessione.
