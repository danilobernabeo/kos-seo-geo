# «Lavora con noi» e pagine OSS regionali di anniazzurri.it (fuori dal progetto SEO/GEO)

Lavoro extra: sezione «Lavora con noi» orientata al recruiting OSS (SEO/GEO). Pagine: `/lavora-con-noi`, le sei pagine
regionali esistenti (`/oss-piemonte`, `/oss-lombardia`, `/oss-toscana`, `/oss-veneto`, `/oss-emilia-romagna`,
`/oss-liguria`) e due nuove (`/oss-marche`, `/oss-lazio`), con le posizioni aperte da Arca24.

Stato: **proposta** (29/11): brief e testi dell'agenzia ricevuti, in attesa delle risposte di Danilo alle domande aperte.

## Materiali (`materiali/`)

Esempi grafici dell'agenzia, indicativi (si mantengono funzionalità, collegamenti alle candidature e moduli del sito):

| Cartella | Cosa |
|---|---|
| `Anni_Azzurri_Lavora_con_Noi_Esempio_Grafico/` | `index.html` di `/lavora-con-noi`, `immagini-regioni/` (8 WebP, una per regione) |
| `OSS_Lombardia_Pagina_Esempio_Grafico/` | `index.html` della pagina regionale tipo, immagini delle sezioni (JPG e WebP), `kos-seo-geo.css`, `LEGGIMI.txt` |

Non copiati: `app.css`, `bootstrap-icons.css`, `www-player.css` (copie dei CSS del sito e di YouTube), loghi e icone già
presenti sul sito.

Testi: `testi ricerca personale.docx` (originale) e `testi-ricerca-personale.md` (conversione con pandoc, per i diff).
Brief dell'agenzia (29/11): `materiali/brief-agenzia.md`.

### Riscontro su brief e testi (29/11)

- Meta: tutti entro i limiti. `/lavora-con-noi` title 58, description 141; pagine regionali title 46-54
  (Emilia-Romagna 54), description 137-145 («nelle Marche», «nel Lazio»).
- Residenze nominate nel docx: le 57 schede residenza della sitemap, nessuna in più o in meno, più il Centro Diurno
  Maremma (Toscana). Il brief per la Lombardia elenca 4 province, il docx 5 (c'è anche Como): vale il database.
- Il docx contiene: per `/lavora-con-noi` figure professionali e testo OSS per regione; per ogni regione intro, province
  con residenze, 3 FAQ. Non contiene: «Cosa offriamo», «Requisiti», «Come candidarsi», testimonianze, numeri, processo
  di selezione (si riprendono dalle pagine attuali), testo per l'H3 «Scopri le opportunità di lavoro nel Gruppo KOS».
- Le province nel docx sono prosa con i nomi delle residenze scritti a mano: elenco e link vengono dal database, la prosa
  dell'agenzia resta come testo della provincia, con un controllo che segnala nomi non più presenti o residenze nuove.
- Le FAQ citano la mappa: serve su tutte le pagine (oggi `/oss-toscana` non ce l'ha).

## Cosa tocca

Da definire con la proposta (vedi la chat del 29/11). Elementi attuali rilevati: template `contatti` (`/lavora-con-noi`),
template `oss-landing` con `head-oss-landing`, `menu-navbar-oss-landing`; chunk `campagna-oss-<regione>`,
`mappa_landing_oss_<regione>`, `video-testimonianze-oss`, `contactLanding_form_oss`, `contactOss_email`. Il chunk
`campagna-oss-lombardia` è nel pacchetto `aa-ttfb` del progetto (`docs/elementi-sotto-progetto.md`).

## Rilasci

| Data | Ambiente | Esito | Ripristino |
|---|---|---|---|
