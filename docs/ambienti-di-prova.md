# Ambienti di prova (stage)

| Sito | Dominio dello stage (dal 2/11/2026) | Host MODX Cloud (dominio di prima) | Utente SSH | Alias SSH |
|---|---|---|---|---|
| anniazzurri.it | https://stage.anniazzurri.it | tcm7b0i8.modx.dev | c0025 | `aa-stage` |
| kosgroup.com | https://stage.kosgroup.com | b0k2gmat.modx.dev | c0044 | `kos-stage` |

Dal 2/11 i domini `stage.*` sono il dominio principale dei cloud di sviluppo (attivati da Danilo). Negli script di
collaudo si usano questi; i `.modx.dev` restano come host tecnici del pannello. In Google Tag Manager l'ID GA4 si sceglie
con una tabella di ricerca su Page Hostname e i tag di conversione hanno l'eccezione «Stage».

Accesso SSH con la chiave `~/.ssh/modxcloud-2026` (RSA 4096, nel profilo MODX Cloud dal 30/11/2026, quando MODX Cloud ha disattivato l'accesso SSH con password; alias nel file `config` di Danilo con `IdentityFile`). HeidiSQL e WinSCP usano la stessa chiave in `.ppk` tramite Pageant di PuTTY.

## Protezione (19 ottobre 2026)

Entrambi gli stage erano pubblici e indicizzabili (200, nessun `X-Robots-Tag`). Ora:

- **Basic Auth**, utente `kos`, password nel password manager di Danilo (stessa per i due stage).
  File `/www/core/.htpasswd` (hash SHA-512 crypt, generato con PHP: sul cloud non ci sono `openssl` né `htpasswd`).
  **Percorsi**: nginx vede il filesystem diversamente dalla shell SSH. La home (`/paas/cXXXX` → `/home`)
  non è visibile a nginx; la webroot `/www` per nginx è `/cXXXX/www`. Il file sta in `/www/core/`,
  cartella che MODX Cloud già nega via web (verificato: 403 anche con la password).
- **`X-Robots-Tag: noindex, nofollow`** su tutte le risposte.

Regole web in cima alle Web Rules di ciascun cloud di sviluppo:

```nginx
add_header X-Robots-Tag "noindex, nofollow" always;
auth_basic "Ambiente di prova Anni Azzurri";      # KOS: "Ambiente di prova KOS"
auth_basic_user_file /c0025/www/core/.htpasswd;   # KOS: /c0044/www/core/.htpasswd
```

Verifica (19/10, confermata): senza credenziali `401` con `WWW-Authenticate` e `X-Robots-Tag`; con `curl -u kos` `200`;
`/core/.htpasswd` `403`; produzione invariata.

Cambio password o revoca: rigenerare il file sul cloud con

```sh
printf 'Password per lo stage: '; stty -echo; read -r P; stty echo; echo; printf 'kos:%s\n' "$(php -r 'echo crypt($argv[1], "\$6\$".bin2hex(random_bytes(8))."\$");' "$P")" > /www/core/.htpasswd; unset P; chmod 644 /www/core/.htpasswd
```

(Una sola riga: incollata su più righe, `read` prende la riga successiva come password.)

## Accessi temporanei di terzi (9 dicembre 2026)

Per i fornitori che devono provare qualcosa sullo stage (primo caso: RetailTune, widget dello store locator con
Cookiebot) si aggiunge un utente della Basic Auth **separato** da `kos`, con una password generata sul cloud e
mostrata una volta sola, e lo si toglie a prove finite:

```sh
php scripts/stage/utente-stage.php /www --aggiungi=retailtune --scrivi   # stampa la password
php scripts/stage/utente-stage.php /www --togli=retailtune --scrivi
php scripts/stage/utente-stage.php /www --elenco
```

Lo script copia il file in `~/backup-kos-seo-geo/<data>-htpasswd/` prima di scriverlo e non tocca `kos`.
Username e password si mandano al fornitore per canali diversi (per esempio la password per SMS).

Prima di dare l'accesso allo stage di anniazzurri.it: i curriculum dei candidati in `/assets/doc/cv/` arrivano
sullo stage con i riallineamenti. Regola `anniazzurri/files/web-rules/aa-stage-cv-404.conf` in cima alle Web Rules
dello stage (404 per tutta la cartella).

Cookiebot sugli stage: `stage.anniazzurri.it` e `stage.kosgroup.com` vanno aggiunti come alias nei gruppi di
dominio di Anni Azzurri e KOS, altrimenti lo script si carica ma il banner non compare (verificato il 9/12 su
`stage.anniazzurri.it`: impostazioni scaricate, nessun banner). Sugli alias il banner mostra «TEST».

## Attenzione

- Le regole web di produzione **non** vanno copiate così come sono sugli stage: quelle di anniazzurri
  reindirizzano verso `anniazzurri.it` ogni host diverso, e lo stage rimanderebbe in produzione.
- `robots.txt` e `llms.txt` di produzione non vanno copiati sugli stage.
- Quando arrivano i domini `stage.*`, aggiornare `site_url`/contesti dello stage e verificare che la
  protezione valga anche sul nuovo host.

## Convivenza tra stage e produzione

- **Lo stage collauda codice, non contenuti.** Template, chunk, snippet, plugin, impostazioni e regole web
  si provano sullo stage; contenuti (news, approfondimenti, landing, pagine) si gestiscono solo in produzione.
- **Mai copiare il database dello stage in produzione.** In produzione arrivano solo gli elementi modificati,
  dal repository.
- **Riallineamento dello stage** (snapshot di produzione → cloud di sviluppo) quando un collaudo ha bisogno di
  dati recenti. Prima salvare `/www/core/.htpasswd` in `/home/htpasswd.bak` e rimetterlo dopo; le Web Rules
  non fanno parte dello snapshot.

### Lavoro in produzione durante il progetto

- **Contenuti**: si pubblica normalmente. Non serve riallineare lo stage.
- **Nuove landing e pagine**: usare i template esistenti (così ricevono `[[aaSchema]]` dal footer) e non
  scrivere a mano Organization, WebSite o BreadcrumbList. Dato strutturato specifico della pagina (FAQ,
  JobPosting) ammesso nei chunk `schema-*`, con l'ente richiamato per `@id` (`https://anniazzurri.it/#organization`).
- **Elementi sotto il progetto** (elenco in `docs/elementi-sotto-progetto.md`): nessuna modifica dal manager
  di produzione; si passa dal repository. Se una modifica urgente è inevitabile, riportarla subito nel repository.
- **Regole web e impostazioni di sistema**: ogni modifica fatta in produzione va riportata nel file del
  repository (`<sito>/files/web-rules/web-rules.conf`), che resta la fonte da cui si incolla.

### Controllo prima di ogni rilascio

Prima di sostituire in produzione un elemento, confrontare la versione di produzione con la baseline: se è
cambiata dopo il 19 ottobre, integrare la modifica nel repository prima del rilascio
(`scripts/export-elements.php` sul cloud di produzione e confronto con `<sito>/baseline/`).
