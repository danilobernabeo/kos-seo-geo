# Extra kos-gallery

Gallery fotografiche nelle news di kosgroup.com, con lo stesso codice delle gallery di testata delle schede struttura:
snippet `galleryStruttura` (griglia `.gallery-struttura`, prima foto grande e le altre quadrate, «Vedi tutte» e
PhotoSwipe; sul telefono la prima foto con il contatore), testo alternativo «<nome> – foto N di T», varianti WebP dal
filtro del sito. Come la gallery della news «A Villa Margherita torna L'Arte è Cura».

## Come si aggiunge una gallery

1. Danilo copia gli originali in `extra/kos-gallery/` (non vanno in git: `.gitignore`).
2. Le foto si lavorano in `files/assets/img/news/<nome gallery>/`: lato lungo 1600 px, JPEG progressivo sotto 200 KB,
   nomi con il numero d'ordine (la gallery le mostra in ordine alfabetico, la prima è quella grande).
3. Un file `<nome gallery>.json` con `uri` della news, `cartella`, `nome` (per il testo alternativo) e, se serve,
   `prima_di` (testo del contenuto davanti a cui mettere la gallery; senza, va in fondo).
4. `installa.php`: copia le foto, mette `[[galleryStruttura? …]]` fra i segni `<!-- inizio gallery-news -->` e
   `<!-- fine gallery-news -->`, svuota la cache della sola news. Prova, `--scrivi`, `--togli`, `--ripristina`.

    php extra/kos-gallery/installa.php /www extra/kos-gallery/<gallery>.json            prova
    php extra/kos-gallery/installa.php /www extra/kos-gallery/<gallery>.json --scrivi

Se la news si modifica con l'editor visuale e la chiamata dello snippet sparisce, si rilancia lo script.

## Gallery

| File | News | Foto |
|---|---|---|
| `best-italian-healthcare-awards-2026.json` | `/it/news-e-media/news/2026/best-italian-healthcare-awards-2026-quattro-premi-per-il-gruppo-kos` (solo in produzione) | 6 foto della premiazione del 2/12 a Milano (podio RSA anziani, podio centri di riabilitazione residenziale, Santa Maria in Chienti con Luciano Caccia ×2, Centro Cardinal Ferrari con Antonio De Tanti, premio Risk Management), da 4724×3150 (circa 3 MB) a 1600×1067, 121-179 KB; gallery prima del link «Scopri tutti i vincitori…» (Danilo, 04/12) |

## Rilasci

| Data | Ambiente | Gallery | Ripristino |
|---|---|---|---|
| 04/12/2026 | produzione KOS | Best Italian Healthcare Awards 2026 (news 1215): 6 foto, gallery prima del link «Scopri tutti i vincitori…»; prima scrittura persa per un salvataggio dal pannello con il contenuto vecchio (flag «Nascondi dal menu»), rilanciata; varianti WebP con `--varianti` (480-1600); controllo con Chrome: 6 foto, 6 `<source>` WebP, «Vedi tutte» 6 | `php extra/kos-gallery/installa.php /www --ripristina /paas/c0095/backup-kos-seo-geo/20261204-161412-gallery-best-italian-healthcare-awards-2026/ripristino.json --scrivi` (contenuto senza gallery; le foto restano) |
