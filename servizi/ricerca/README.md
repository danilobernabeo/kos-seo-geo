# Servizio intermedio della ricerca (linea C)

Programma per Cloud Run, regione `europe-west8` (Milano), progetto `kos-ricerca`. Riceve la ricerca dalle pagine dei
risultati di kosgroup.com e anniazzurri.it, toglie i dati personali riconoscibili (`pulizia.py`, regole fisse della
scheda del DPO), interroga Vertex AI Search nella regione `eu` con l'identità del servizio e restituisce i risultati.

- **POST `/cerca`**, corpo JSON `{"sito": "kosgroup"|"anniazzurri", "q": "...", "pagina": 1}`. Risposta:
  `q` (testo ripulito), `tolto` (vero se una regola ha tolto qualcosa), `crisi` (domanda di crisi: la pagina mostra il
  riquadro con il 112), `risultati` (titolo, url, estratto), `totale`, `correzione`.
- Il testo viaggia nel corpo della richiesta, quindi non compare nei log delle richieste di Cloud Run. Il servizio
  registra solo sito, numero di risultati, tempo e conteggi per regola (`regole: {"telefono": 1}`).
- CORS solo per le origini in `ORIGINI`; richieste da altre origini rifiutate (403).
- Limite: `LIMITE_GIORNO` ricerche al giorno per istanza, con al massimo 3 istanze.
- Nessuna chiave: l'account di servizio `ricerca-servizio` ha solo il ruolo «Discovery Engine Viewer».

Prove locali: `python3 -m unittest test_pulizia` (regole di pulizia e domande di crisi).

## Installazione (Cloud Shell, una volta)

Da Cloud Shell del progetto `kos-ricerca` (https://shell.cloud.google.com), con l'utente proprietario del progetto.

```sh
gcloud config set project kos-ricerca
gcloud services enable run.googleapis.com cloudbuild.googleapis.com artifactregistry.googleapis.com
gcloud iam service-accounts create ricerca-servizio --display-name="Servizio intermedio della ricerca"
gcloud projects add-iam-policy-binding kos-ricerca \
  --member=serviceAccount:ricerca-servizio@kos-ricerca.iam.gserviceaccount.com --role=roles/discoveryengine.viewer
```

## Rilascio

Sul PC: `git -C $R archive --format=zip -o $env:TEMP\ricerca-servizio.zip HEAD:servizi/ricerca`, poi in Cloud Shell
menu «Carica» e:

```sh
rm -rf ~/ricerca-servizio && mkdir ~/ricerca-servizio && cd ~/ricerca-servizio && unzip -q ~/ricerca-servizio.zip
gcloud run deploy ricerca --source . --region europe-west8 \
  --service-account ricerca-servizio@kos-ricerca.iam.gserviceaccount.com \
  --allow-unauthenticated --max-instances 3 --concurrency 20 --memory 256Mi --cpu 1 --timeout 30 \
  --set-env-vars "^;^PROGETTO=kos-ricerca;LOCALITA=eu;APP_KOSGROUP=ricerca-kosgroup-schede-aa;APP_ANNIAZZURRI=ricerca-anniazzurri-prod;ORIGINI=https://stage.kosgroup.com,https://stage.anniazzurri.it,https://kosgroup.com,https://anniazzurri.it;LIMITE_GIORNO=3000"
```

Dal 15/12 `ORIGINI` contiene anche i domini di produzione, per le pagine di prova nascoste usate dal referente KOS
(`docs/ricerca/regole-ricerca.md` §10): è ancora una prova, non la messa online. App con le statistiche di Google spente
(scheda del DPO, paragrafo 7): `ricerca-kosgroup-schede-aa` (ricreata il 16/11) e, dal 15/12, `ricerca-anniazzurri-prod`
(creata con `scripts/ricerca/crea-app-produzione.sh` copiando `ricerca-anniazzurri`, che aveva le statistiche attive).

Prova dopo il rilascio (dal PC, sostituendo l'indirizzo stampato da `gcloud run deploy`):

```powershell
curl.exe -s -X POST -H "Origin: https://stage.anniazzurri.it" -H "Content-Type: application/json" --data '{\"sito\":\"anniazzurri\",\"q\":\"rsa milano\"}' https://ricerca-XXXX.europe-west8.run.app/cerca
```

## Risposte generate (15-16/12)

`POST /risposta` (`{sito, q}`): risposta dell'AI per le domande pratiche, dall'elenco chiuso di pagine di
`risposte.py` (metodo `answer` di Vertex con filtro `siteSearch`). La pagina la chiede solo se `/cerca` ha restituito
`risposta: true`; il servizio ripete comunque tutti i controlli. Regole in `docs/ricerca/regole-ricerca.md` §8, prove
in `test_risposte.py`.
