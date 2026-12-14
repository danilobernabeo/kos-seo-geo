# Bottoni di prenotazione dei professionisti (kosgroup.com)

**Scopo.** Il 14/12 KOS segnala che i bottoni «PRENOTA» di alcune schede dei professionisti portano a TuoTempo
(MyKOS) ma non permettono di prenotare. Censimento delle schede, verifica dei link, poi rimozione dei bottoni.

**Elementi toccati.** Solo valori di risorsa: TV `prenotaProfessionista` delle schede (template `medici`, che la
stampa in `<p>[[*prenotaProfessionista]]</p>` sotto l'H1). Template e snippet non cambiano.

## Analisi del 14/12

- Sito pubblico: 150 schede dei professionisti in sitemap, **9 con il bottone**, tutte di Villa Margherita
  Arcugnano (VI), `areaid=sc16799e00462df3@tt_kosgroup_villamargherita`, link `search_activity.php?resourceid=…`:
  nicola-bonetto, alessandra-cavuto, giuliana-ciampa, flavia-frighetto, giovanni-gottin, lisa-nalesso,
  francesco-perini, antonio-rizzetto, daniele-volpe.
- Verifica nel browser: **tutti e 9** aprono MyKOS con «Non è possibile selezionare la regione» e «Nessuna
  prestazione trovata per questa ricerca» (Cerca disattivato). Nessuno è prenotabile.
- La struttura invece è prenotabile per area (`index.php?…&areaid=sc16799e00462df3@…villamargherita`):
  Dietologia, Elettromiografia, Neurologia, Terapia fisica.
- Pagine dei servizi (campione, 40 pagine con link TuoTempo): `cardiologia` (`activityid=C12&areaid=Cardiologia`)
  dà «Nessun risultato»; i link delle pagine di psichiatria (`activityid=sc15e577fe3aeb44`, Villa Sant'Alessandro)
  aprono una prestazione di cardiologia (Holter); le televisite funzionano.

## Censimento nel database

`censimento.php /www`, sola lettura: risorse con la TV compilata (anche non pubblicate o nel cestino) e schede del
template `medici` con link TuoTempo nel contenuto.

## Rilasci

| Data | Ambiente | Cosa | Ripristino |
|---|---|---|---|

Esito in produzione (14/12, 11:40): TV compilata in **15 risorse**, tutte di Villa Margherita con bottone «PRENOTA»
e link `search_activity.php`: le 9 pubblicate, 5 non pubblicate (Giarrusso 835, Giust 836, Marchetto 838,
Pegoraro 844, Stojanovic 849) e 1 nel cestino (Foscaro 833). Nessun'altra delle 182 risorse del template `medici`
ha link TuoTempo nel contenuto. La rimozione le toglie tutte e 15, così una scheda ripubblicata non riporta il bottone.

## Rimozione (decisione di Danilo del 14/12: al posto del bottone non si mette nulla)

`rimuovi.php /www` (prova) e `--scrivi`: cancella il valore della TV `prenotaProfessionista` dove contiene un link
a TuoTempo, salva i valori in `~/backup-kos-seo-geo/<data>-prenota-professionisti/valori.json` e svuota solo la
cache delle schede toccate. Ripristino: `rimuovi.php /www --ripristina=<cartella> --scrivi`.
| 14/12 11:42 | produzione | TV svuotata in 15 schede (9 pubblicate, 5 non pubblicate, 1 nel cestino); cache svuotata solo per le 9 in cache. Verifica pubblica: 9 schede 200, nessun link TuoTempo, nessun «PRENOTA» | `php extra/kos-prenotazioni-professionisti/rimuovi.php /www --ripristina=/paas/c0095/backup-kos-seo-geo/20261214-114244-prenota-professionisti --scrivi` |

## Analisi dei link di prenotazione fuori dalle schede di struttura e da Prenota online (14/12)

Pagine in sitemap con link a TuoTempo, escluse `/it/centri/*` e `/it/prenota-online` (`/en/book-online`): 18 pagine,
85 link di prenotazione distinti più i due link di servizio (Contattaci → `#contactus`, Ritiro referti → `#dossier`).

| Pagine | Link | Esito |
|---|---|---|
| `/it/servizi-e-cure/ambulatori-e-medicina-specialistica/cardiologia` | 41 «PRENOTA» | rotti («Nessun risultato»), ma **non visibili**: la tabella era dentro un commento HTML `<!-- -->`, che MODX esegue comunque (snippet e chiamata all'API TuoTempo a ogni generazione della pagina). Il 14/12 Danilo ha svuotato la TV `istanza` della pagina: tabella e chiamata non ci sono più (0 link alle 12:20) |
| 12 pagine `/it/servizi-e-cure/psichiatria/*` (stessa tabella in tutte) | 40 «Prenota», Villa Sant'Alessandro | link corretti: la prestazione indicata si apre già selezionata; disponibilità vedi sotto |
| `/it/servizi-e-cure/televisite` | 2 | corretti: aprono Villa Sant'Alessandro con l'elenco delle prestazioni da scegliere |
| `/it/servizi-e-cure/homecare-academy` | 2 (Cinisello, Villalba) | corretti: aprono la struttura con i corsi HomeCare da scegliere |

**Causa dei 41 link di Cardiologia (non visibili, vedi sopra).** La tabella la genera lo snippet `prenotaSpecializzazione`: legge le prestazioni
dall'API di TuoTempo per branca (`typologyTitle` = TV `istanza`, qui «Cardiologia») e costruisce il link con
`&areaid=` + la stessa TV, cioè `areaid=Cardiologia`, che non è un identificativo di struttura. La tabella mescola
inoltre prestazioni di strutture diverse (codici `C12`, `CAR40012`, `DOP40472`, `sc…`) senza dire dove si fanno.

**Psichiatria.** La tabella riporta tutte le 40 prestazioni prenotabili di Villa Sant'Alessandro, comprese quelle di
cardiologia e dietologia (Holter, ECG, visita nutrizionale): i link sono giusti, la scelta dei contenuti è da
valutare. Prima che MyKOS limitasse le richieste (vedi sotto), 21 delle prime 27 prestazioni mostravano orari
disponibili; «Primo colloquio psicologico online gratuito» risultava senza disponibilità.

**Limite della verifica.** Dopo circa 30 ricerche ravvicinate MyKOS ha cominciato a rispondere «Servizio
temporaneamente non disponibile» anche alla Visita psichiatrica, che pochi minuti prima aveva 346 orari: gli esiti
«0 orari» e «Cerca disattivato» delle prestazioni psichiatriche dalla 27ª in poi (e le riprove) non sono affidabili
e vanno ripetuti a distanza di tempo, una ricerca ogni 15-20 secondi.
