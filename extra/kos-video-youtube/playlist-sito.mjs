#!/usr/bin/env node
/**
 * playlist-sito.mjs — una tantum (13/12): crea sul canale YouTube di KOS la playlist «Sito kosgroup.com» («Non in elenco»)
 * e la popola con i video che hanno già una pagina sul sito, così da quel momento la scelta dei video da pubblicare passa
 * alla redazione, da YouTube Studio (lavoro extra kos-video-youtube). Nessuna dipendenza (Node 18+). Si lancia sul PC:
 *
 *   $env:YT_CLIENT_ID = "<client id OAuth di tipo App desktop, progetto kos-ricerca>"
 *   $env:YT_CLIENT_SECRET = "<segreto del client>"
 *   $env:YT_API_KEY = "<chiave YouTube Data API>"        (facoltativa: controllo finale come lo fa il sito)
 *   node extra/kos-video-youtube/playlist-sito.mjs video-sito-AAAAMMGG.txt            prova: nessuna scrittura
 *   node extra/kos-video-youtube/playlist-sito.mjs video-sito-AAAAMMGG.txt --scrivi   crea e popola
 *
 * Il file viene da `sincronizza.php /www --elenco-sito` (un id YouTube per riga). L'accesso lo dà un account che gestisce
 * il canale KOS (proprietario o gestore dell'account Brand: si sceglie il canale nella schermata di Google). Permesso
 * https://www.googleapis.com/auth/youtube; il token resta in memoria, mai su file né in MODX.
 *
 * Quota della YouTube Data API: 10.000 unità al giorno; un inserimento costa 50, la creazione della playlist 50, le
 * letture 1 per pagina. Lo script si ferma prima del limite (--quota=9000 per giro, modificabile), dice quanti video
 * mancano e si può rilanciare il giorno dopo: salta quelli già presenti.
 */
import http from 'node:http';
import fs from 'node:fs';
import { exec } from 'node:child_process';

const TITOLO = 'Sito kosgroup.com';
const DESCRIZIONE = 'Video pubblicati nella sezione Video di kosgroup.com. Aggiungere qui un video per pubblicarlo sul sito (diventa una bozza da rivedere); toglierlo non cancella la pagina.';
const API = 'https://www.googleapis.com/youtube/v3/';
const args = process.argv.slice(2);
const scrivi = args.includes('--scrivi');
const quota = Number((args.find(a => a.startsWith('--quota=')) || '--quota=9000').split('=')[1]);
const file = args.find(a => !a.startsWith('--'));
const id = process.env.YT_CLIENT_ID, segreto = process.env.YT_CLIENT_SECRET, chiave = process.env.YT_API_KEY || '';
if (!file || !fs.existsSync(file)) { console.error('Uso: node playlist-sito.mjs video-sito-AAAAMMGG.txt [--scrivi] [--quota=9000]'); process.exit(1); }
if (!id || !segreto) { console.error('Impostare $env:YT_CLIENT_ID e $env:YT_CLIENT_SECRET'); process.exit(1); }

const elenco = [...new Set(fs.readFileSync(file, 'utf8').split(/\s+/).filter(x => /^[\w-]{11}$/.test(x)))];
let unita = 0;

async function api(metodo, risorsa, par, corpo, token, costo) {
  if (unita + costo > quota) throw Object.assign(new Error('quota del giro esaurita'), { quota: true });
  const q = new URLSearchParams(par);
  if (!token && chiave) q.set('key', chiave);
  const r = await fetch(API + risorsa + '?' + q, {
    method: metodo, headers: { ...(token ? { Authorization: 'Bearer ' + token } : {}), ...(corpo ? { 'Content-Type': 'application/json' } : {}) },
    body: corpo ? JSON.stringify(corpo) : undefined,
  });
  unita += costo;
  const d = await r.json().catch(() => ({}));
  if (!r.ok) {
    const motivo = d.error?.errors?.[0]?.reason || '';
    throw Object.assign(new Error(`${risorsa}: HTTP ${r.status} ${motivo} ${d.error?.message || ''}`.trim()), { quota: /quota/i.test(motivo), motivo });
  }
  return d;
}

async function tutte(risorsa, par, token) {
  const out = []; let pagina = '';
  do {
    const d = await api('GET', risorsa, { ...par, maxResults: 50, ...(pagina ? { pageToken: pagina } : {}) }, null, token, 1);
    out.push(...(d.items || []));
    pagina = d.nextPageToken || '';
  } while (pagina);
  return out;
}

async function lavora(token) {
  const c = await api('GET', 'channels', { part: 'snippet', mine: 'true' }, null, token, 1);
  const canale = c.items?.[0];
  if (!canale) { console.error('Nessun canale per questo account: rilanciare e scegliere il canale KOS.'); return; }
  console.log(`Canale: ${canale.snippet.title} (${canale.id})`);
  console.log(`Elenco: ${elenco.length} video (${file})`);

  const playlist = (await tutte('playlists', { part: 'snippet,status', mine: 'true' }, token)).filter(p => p.snippet.title === TITOLO);
  if (playlist.length > 1) { console.error(`Ci sono ${playlist.length} playlist «${TITOLO}»: tenerne una sola e rilanciare.`); return; }
  let pl = playlist[0];
  const presenti = new Set(pl ? (await tutte('playlistItems', { part: 'contentDetails', playlistId: pl.id }, token)).map(i => i.contentDetails.videoId) : []);
  const daAggiungere = elenco.filter(v => !presenti.has(v));
  console.log(pl ? `Playlist «${TITOLO}»: ${pl.id}, ${pl.status.privacyStatus}, ${presenti.size} video` : `Playlist «${TITOLO}»: non esiste, da creare («Non in elenco»)`);
  if (pl && pl.status.privacyStatus !== 'unlisted') console.log(`  ! la playlist è «${pl.status.privacyStatus}»: per il sito deve essere «Non in elenco» (unlisted)`);
  console.log(`Da aggiungere: ${daAggiungere.length} (quota stimata: ${(pl ? 0 : 50) + daAggiungere.length * 50} unità su 10.000 al giorno)`);
  if (!scrivi) { console.log('\nPROVA: niente scritto. Rilanciare con --scrivi.'); return; }

  if (!pl) {
    pl = await api('POST', 'playlists', { part: 'snippet,status' }, { snippet: { title: TITOLO, description: DESCRIZIONE, defaultLanguage: 'it' }, status: { privacyStatus: 'unlisted' } }, token, 50);
    console.log(`Creata la playlist ${pl.id} («Non in elenco»)`);
  }
  let fatti = 0;
  for (const v of daAggiungere) {
    try {
      await api('POST', 'playlistItems', { part: 'snippet' }, { snippet: { playlistId: pl.id, resourceId: { kind: 'youtube#video', videoId: v } } }, token, 50);
      fatti++;
      if (fatti % 10 === 0) console.log(`  … ${fatti}/${daAggiungere.length}`);
    } catch (e) {
      if (e.quota) { console.log(`\nQuota: fermo dopo ${fatti} video (${unita} unità usate). Ne restano ${daAggiungere.length - fatti}: rilanciare domani lo stesso comando.`); break; }
      console.log(`  ! ${v}: ${e.message}`);
    }
  }
  console.log(`Aggiunti: ${fatti}. Unità usate in questo giro: ${unita}.`);
  console.log(`\nId della playlist (impostazione kos.youtube_playlist_sito): ${pl.id}\n`);

  // controllo finale: come la legge il sito (chiave API, se presente), altrimenti con l'accesso appena dato
  try {
    const voci = (await tutte('playlistItems', { part: 'contentDetails', playlistId: pl.id }, chiave ? '' : token)).map(i => i.contentDetails.videoId);
    const insieme = new Set(voci);
    const mancano = elenco.filter(v => !insieme.has(v)), inPiu = voci.filter(v => !elenco.includes(v));
    console.log(`Controllo ${chiave ? 'con la chiave API' : 'con l\'accesso OAuth'}: playlist ${insieme.size} video, elenco ${elenco.length}.`);
    console.log(mancano.length ? `  mancano nella playlist (${mancano.length}): ${mancano.join(' ')}` : '  = tutti i video dell\'elenco sono nella playlist');
    if (inPiu.length) console.log(`  nella playlist ma non nell'elenco (${inPiu.length}): ${inPiu.join(' ')}`);
  } catch (e) { console.log(`  ! controllo finale non riuscito: ${e.message}`); }
}

const porta = 8765, rientro = `http://127.0.0.1:${porta}`;
const stato = Math.random().toString(36).slice(2);
const url = 'https://accounts.google.com/o/oauth2/v2/auth?' + new URLSearchParams({
  client_id: id, redirect_uri: rientro, response_type: 'code', prompt: 'select_account consent',
  scope: 'https://www.googleapis.com/auth/youtube', state: stato,
});
const server = http.createServer(async (req, res) => {
  const q = new URL(req.url, rientro).searchParams;
  if (!q.get('code') && !q.get('error')) { res.end(); return; }
  if (q.get('state') !== stato || q.get('error')) { res.end('Autorizzazione non riuscita.'); console.error('Errore:', q.get('error') || 'stato diverso'); server.close(); return; }
  res.end('Fatto. Torna nella finestra di PowerShell.');
  server.close();
  try {
    const r = await fetch('https://oauth2.googleapis.com/token', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ code: q.get('code'), client_id: id, client_secret: segreto, redirect_uri: rientro, grant_type: 'authorization_code' }) });
    const d = await r.json();
    if (!d.access_token) { console.error('Token non ottenuto:', d.error || d); process.exit(1); }
    await lavora(d.access_token);   // token solo in memoria
  } catch (e) { console.error('Errore:', e.message); process.exit(1); }
});
server.listen(porta, '127.0.0.1', () => {
  console.log((scrivi ? 'SCRITTURA' : 'PROVA') + ': apri questo indirizzo nel browser (si apre da solo su Windows) ed entra con un account che gestisce il canale KOS:\n\n' + url + '\n');
  exec(`start "" "${url}"`, () => {});
});
