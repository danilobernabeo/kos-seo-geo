#!/usr/bin/env node
/**
 * autorizza.mjs — una tantum: autorizzazione del proprietario del canale YouTube di KOS a leggere i sottotitoli
 * (scope youtube.force-ssl), per le trascrizioni della sezione Video (lavoro extra kos-video-youtube).
 * Nessuna dipendenza (Node 18+). Si lancia sul PC, non sul server:
 *
 *   $env:YT_CLIENT_ID = "<client id OAuth di tipo App desktop, progetto kos-ricerca>"
 *   $env:YT_CLIENT_SECRET = "<segreto del client>"
 *   node extra/kos-video-youtube/autorizza.mjs
 *
 * Apre (o stampa) l'indirizzo di Google: si entra con l'account che gestisce il canale e, se richiesto, si sceglie il
 * canale KOS (account Brand). Alla fine stampa il token di aggiornamento: va incollato SOLO nell'impostazione di
 * sistema kos.youtube_oauth_refresh dal pannello di MODX (stage e produzione), mai in un file.
 */
import http from 'node:http';
import { exec } from 'node:child_process';

const id = process.env.YT_CLIENT_ID, segreto = process.env.YT_CLIENT_SECRET;
if (!id || !segreto) { console.error('Impostare $env:YT_CLIENT_ID e $env:YT_CLIENT_SECRET'); process.exit(1); }
const porta = 8765, rientro = `http://127.0.0.1:${porta}`;
const stato = Math.random().toString(36).slice(2);
const url = 'https://accounts.google.com/o/oauth2/v2/auth?' + new URLSearchParams({
  client_id: id, redirect_uri: rientro, response_type: 'code', access_type: 'offline', prompt: 'consent',
  scope: 'https://www.googleapis.com/auth/youtube.force-ssl', state: stato,
});

const server = http.createServer(async (req, res) => {
  const q = new URL(req.url, rientro).searchParams;
  if (!q.get('code') && !q.get('error')) { res.end(); return; }
  if (q.get('state') !== stato || q.get('error')) {
    res.end('Autorizzazione non riuscita: ' + (q.get('error') || 'stato diverso')); console.error('Errore:', q.get('error') || 'stato diverso'); server.close(); return;
  }
  const r = await fetch('https://oauth2.googleapis.com/token', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams({ code: q.get('code'), client_id: id, client_secret: segreto, redirect_uri: rientro, grant_type: 'authorization_code' }) });
  const d = await r.json();
  if (!d.refresh_token) { res.end('Nessun token di aggiornamento: riprovare.'); console.error('Risposta senza refresh_token:', d.error || d); server.close(); return; }
  // prova: il canale autorizzato
  const c = await (await fetch('https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true', { headers: { Authorization: 'Bearer ' + d.access_token } })).json();
  const canale = c.items?.[0] ? `${c.items[0].snippet.title} (${c.items[0].id})` : 'nessun canale per questo account';
  res.end('Fatto. Torna nella finestra di PowerShell.');
  console.log(`\nCanale autorizzato: ${canale}`);
  console.log('Se non è il canale di KOS, rilanciare e scegliere il canale giusto.\n');
  console.log('Token da incollare nell\'impostazione kos.youtube_oauth_refresh (pannello MODX, stage e produzione):\n');
  console.log(d.refresh_token + '\n');
  server.close();
});
server.listen(porta, '127.0.0.1', () => {
  console.log('Apri questo indirizzo nel browser (si apre da solo su Windows):\n\n' + url + '\n');
  exec(`start "" "${url}"`, () => {});
});
