#!/bin/bash
# crea-app-produzione.sh — app di ricerca Vertex di produzione con le statistiche di Google spente (linea C, 15/12).
#
# Impegno con il DPO (scheda, paragrafo 7): alla messa online le app non conservano le ricerche nelle statistiche
# di Google. Su un'app esistente le statistiche non si spengono, quindi si crea un'app nuova copiando la
# configurazione di quella attuale (archivi collegati, edizione, funzioni LLM) con disableAnalytics = true.
# Le ricerche, i pesi delle sezioni e la correzione ortografica sono nella richiesta del servizio, non nell'app.
#
# Da Cloud Shell, progetto kos-ricerca:
#   bash crea-app-produzione.sh ricerca-anniazzurri ricerca-anniazzurri-prod            prova: mostra cosa crea
#   bash crea-app-produzione.sh ricerca-anniazzurri ricerca-anniazzurri-prod --scrivi   crea e verifica
# Non cancella l'app vecchia (si decide dopo la prova della nuova).
set -euo pipefail
VECCHIA=${1:?app esistente}; NUOVA=${2:?nome della nuova app}; SCRIVI=${3:-}
[[ "$NUOVA" =~ ^[a-z0-9-]+$ ]] || { echo "FERMO: nome non valido"; exit 1; }
BASE=https://eu-discoveryengine.googleapis.com/v1/projects/kos-ricerca/locations/eu/collections/default_collection
TOKEN=$(gcloud auth print-access-token)
api() { curl -sS -H "Authorization: Bearer $TOKEN" -H "X-Goog-User-Project: kos-ricerca" -H "Content-Type: application/json" "$@"; }

echo "== app esistente: $VECCHIA"
V=$(api "$BASE/engines/$VECCHIA")
echo "$V" | jq -e '.name' >/dev/null || { echo "FERMO: $V"; exit 1; }
echo "$V" | jq '{displayName, dataStoreIds, solutionType, industryVertical, searchEngineConfig, disableAnalytics, features}'
CONTROLLI=$(api "$BASE/engines/$VECCHIA/controls" | jq '.controls // [] | length')
echo "controlli dell'app (sinonimi, boost salvati): $CONTROLLI"
[ "$CONTROLLI" = "0" ] || { echo "FERMO: l'app ha controlli da ricreare a mano, mandami l'output"; exit 1; }

if api "$BASE/engines/$NUOVA" | jq -e '.name' >/dev/null; then echo "FERMO: $NUOVA esiste già"; exit 1; fi

CORPO=$(echo "$V" | jq --arg n "$NUOVA" '
  with_entries(select(.key | IN("dataStoreIds","solutionType","industryVertical","searchEngineConfig","commonConfig","features")))
  + {displayName: $n, disableAnalytics: true}')
echo "== nuova app: $NUOVA"
echo "$CORPO" | jq .
if [ "$SCRIVI" != "--scrivi" ]; then echo "PROVA: rilanciare con --scrivi"; exit 0; fi

OP=$(api -X POST "$BASE/engines?engineId=$NUOVA" -d "$CORPO")
echo "$OP" | jq -e '.name' >/dev/null || { echo "FERMO: $OP"; exit 1; }
for i in $(seq 1 30); do
  sleep 5
  N=$(api "$BASE/engines/$NUOVA")
  echo "$N" | jq -e '.name' >/dev/null && break
done
echo "== creata:"
echo "$N" | jq '{name, dataStoreIds, searchEngineConfig, disableAnalytics}'
[ "$(echo "$N" | jq '.disableAnalytics')" = "true" ] && echo "OK: statistiche spente" || { echo "ATTENZIONE: disableAnalytics non è true"; exit 1; }
echo "== ricerca di prova (rsa torino):"
api -X POST "$BASE/engines/$NUOVA/servingConfigs/default_search:search" \
  -d '{"query":"rsa torino","pageSize":3,"languageCode":"it"}' | jq '[.results[]?.document.derivedStructData.link] , .totalSize'
