#!/usr/bin/env node
/**
 * collaudo.mjs — pagine OSS regionali di anniazzurri.it (lavoro extra aa-lavora-con-noi), sul sito servito.
 * Nessuna dipendenza (Node 18+). Una richiesta ogni 0,3 s.
 *
 * Uso (PowerShell, dalla radice del repository):
 *   $env:AUTH = "kos:<password dello stage>"        # solo per lo stage
 *   node extra/aa-lavora-con-noi/collaudo.mjs --base=https://stage.anniazzurri.it --regioni=piemonte
 *   node extra/aa-lavora-con-noi/collaudo.mjs --base=https://anniazzurri.it --regioni=tutte
 *   node extra/aa-lavora-con-noi/collaudo.mjs --base=https://stage.anniazzurri.it --lavora-con-noi        solo la pagina principale
 *
 * Controlli: 200 e niente noindex; title ≤ 60 e description ≤ 155 come in regioni.json; un solo H1 uguale al testo;
 * H2 nell'ordine del brief; offerte (elenco con link https o messaggio con link al modulo); province e residenze con
 * link 200 e uguali all'ItemList del dato strutturato; FAQ visibili uguali alla FAQPage; un solo JSON-LD con WebPage,
 * BreadcrumbList, FAQPage, ItemList; ogni #localbusiness citato esiste nella scheda; link assoluti, nessun tag MODX
 * o segnaposto; immagini con alt, width, height, sotto 200.000 byte e con variante WebP; modulo di candidatura presente.
 * Esiti OK, KO, AVV.
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const DIR = path.dirname(fileURLToPath(import.meta.url));
const arg = Object.fromEntries(process.argv.slice(2).map(a => a.replace(/^--/, '').split(/=(.*)/s).slice(0, 2)));
if (!arg.base) { console.error('Uso: node collaudo.mjs --base=https://stage.anniazzurri.it --regioni=piemonte|tutte'); process.exit(1); }
const base = arg.base.replace(/\/$/, '');
const CONF = JSON.parse(fs.readFileSync(path.join(DIR, 'regioni.json'), 'utf8'));
const scelte = (arg.regioni || 'tutte').split(',');
const regioni = arg.regioni === undefined && 'lavora-con-noi' in arg ? [] : CONF.regioni.filter(r => scelte.includes('tutte') || scelte.includes(r.alias.replace(/^oss-/, '')));
const auth = process.env.AUTH ? 'Basic ' + Buffer.from(process.env.AUTH.includes(':') ? process.env.AUTH : 'kos:' + process.env.AUTH).toString('base64') : null;
const pausa = ms => new Promise(r => setTimeout(r, ms));
const TETTO = 200000;

async function scarica(url, corpo = true) {
  await pausa(300);
  try {
    const res = await fetch(url, { redirect: 'manual', headers: { ...(auth && new URL(url).host === new URL(base).host && { Authorization: auth }), 'User-Agent': 'kos-seo-geo collaudo-aa-lavora-con-noi' } });
    if (res.status === 401) { console.error('FERMO: 401, password dello stage in $env:AUTH?'); process.exit(1); }
    const buf = corpo ? Buffer.from(await res.arrayBuffer()) : Buffer.alloc(0);
    return { stato: res.status, html: buf.toString('utf8'), byte: buf.length, tipo: res.headers.get('content-type') || '' };
  } catch (e) { return { stato: 0, html: '', byte: 0, errore: e.message }; }
}
const conta = { OK: 0, KO: 0, AVV: 0 };
const esito = (s, c, d = '') => { conta[s]++; console.log(`  ${s.padEnd(3)} ${c}${d ? ' — ' + d : ''}`); };
const verifica = (ok, c, d = '') => esito(ok ? 'OK' : 'KO', c, d);
const testo = s => String(s).replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/&#0?39;|&apos;|&rsquo;/g, "'").replace(/&amp;/g, '&').replace(/&quot;/g, '"').replace(/\s+/g, ' ').trim();
const assoluto = u => new URL(u, base + '/').href;
const statiVisti = new Map();
const stato = async u => { if (!statiVisti.has(u)) statiVisti.set(u, await scarica(u, false)); return statiVisti.get(u); };

for (const r of regioni) {
  const url = `${base}/${r.alias}`;
  console.log(`\n== ${url}`);
  const p = await scarica(url);
  verifica(p.stato === 200, 'pagina 200', String(p.stato));
  if (p.stato !== 200) continue;
  const h = p.html;
  verifica(!/<meta name="robots" content="noindex/i.test(h), 'nessun noindex');
  const title = testo((h.match(/<title>([\s\S]*?)<\/title>/i) || [])[1] || '');
  verifica(title === r.longtitle && title.length <= 60, 'title', `${title.length}: ${title}`);
  const desc = (h.match(/<meta name="description" content="([^"]*)"/i) || [])[1] || '';
  verifica(testo(desc) === r.description && testo(desc).length <= 155, 'description', `${testo(desc).length}`);
  const h1 = [...h.matchAll(/<h1\b[^>]*>([\s\S]*?)<\/h1>/gi)].map(m => testo(m[1]));
  verifica(h1.length === 1 && h1[0] === r.h1, 'un solo H1 uguale al testo', h1.join(' | '));
  const h2 = [...h.matchAll(/<h2\b[^>]*>([\s\S]*?)<\/h2>/gi)].map(m => testo(m[1]));
  const attesi = [`Offerte di lavoro OSS ${r.prep} ${r.nome}`, 'La parola ai nostri operatori socio sanitari', r.h2_province,
    `Esplora le residenze Anni Azzurri ${r.prep} ${r.nome}`, 'Anni Azzurri in numeri', 'Il processo di selezione', `Domande frequenti sul lavoro OSS ${r.prep} ${r.nome}`];
  const ordine = attesi.map(a => h2.indexOf(a));
  verifica(ordine.every((x, i) => x >= 0 && (i === 0 || x > ordine[i - 1])), 'H2 nell\'ordine del brief', ordine.some(x => x < 0) ? 'mancano: ' + attesi.filter((a, i) => ordine[i] < 0).join(' | ') : '');
  const extraH2 = h2.filter(x => !attesi.includes(x));
  if (extraH2.length) esito('AVV', 'altri H2 nella pagina', extraH2.join(' | '));
  verifica(!h.includes('[[') && !h.includes('{{') && !/SEGNAPOSTO|segnaposto/.test(h), 'nessun tag MODX, {{…}} o segnaposto');
  verifica(/id="contatti"/.test(h) && /<form\b/i.test(h), 'modulo di candidatura #contatti');
  verifica(/class="aa-video-facciata[ "]/.test(h) && !/<iframe[^>]+youtube/i.test(h), 'video al clic, nessun iframe YouTube nell\'HTML iniziale');

  // offerte
  const io = h.indexOf('id="offerte"'), fo = h.indexOf('video-section', io);
  const so = h.slice(io, fo);
  const offerte = [...so.matchAll(/<ul class="aa-oss-offerte">[\s\S]*?<\/ul>/g)].join('');
  const lo = [...offerte.matchAll(/href="([^"]+)"/g)].map(m => m[1]);
  if (lo.length) {
    verifica(lo.every(u => u.startsWith('https://') ) && /target="_blank" rel="noopener"/.test(offerte), `offerte: ${lo.length}, link https in una nuova scheda`);
    for (const u of lo) { const s = await stato(u); esito(s.stato === 200 ? 'OK' : 'AVV', 'offerta raggiungibile', `${s.stato} ${u}`); }
  } else verifica(/aa-oss-offerte-vuoto/.test(so) && so.includes(`href="/${r.alias}#contatti"`), 'nessuna offerta: messaggio con link al modulo');
  const retr = testo((so.match(/<p class="small text-brown">([\s\S]*?)<\/p>/) || [, ''])[1]);
  verifica(/^La retribuzione lorda mensile prevista per la posizione di Operatore Socio Sanitario è indicativamente (di|compresa tra) € [\d.]+.*CCNL e all'esperienza maturata\.$/.test(retr),
    'frase di HR sulla retribuzione', retr.replace(/^.*indicativamente /, '').slice(0, 60));

  // province e residenze
  const ip = h.indexOf('id="province"'), fp = h.indexOf('id="mappa-residenze"');
  const sp = h.slice(ip, fp > ip ? fp : undefined);
  const h3 = [...sp.matchAll(/<h3\b[^>]*>([\s\S]*?)<\/h3>/gi)].map(m => testo(m[1]));
  verifica(r.province.every(x => h3.includes(x.nome)), 'H3 delle province', h3.join(', '));
  const res = [...sp.matchAll(/<ul class="aa-oss-residenze">([\s\S]*?)<\/ul>/g)].flatMap(m => [...m[1].matchAll(/href="([^"]+)"/g)].map(x => x[1]));
  verifica(res.length > 0 && res.every(u => /^\/[a-z0-9-]+$/.test(u)), `residenze: ${res.length}, link /percorso`);
  for (const u of res) { const s = await stato(assoluto(u)); if (s.stato !== 200) esito('KO', 'scheda residenza 200', `${s.stato} ${u}`); }
  verifica(/var MAPPA_OSS = \{/.test(h) && /id="map"/.test(h), 'mappa con i dati delle residenze');
  const mappa = JSON.parse((h.match(/var MAPPA_OSS = (\{[\s\S]*?\});<\/script>/) || [, '{}'])[1]);
  verifica(res.length > 0 && (mappa.markers || []).length === res.length, 'mappa e elenco con le stesse residenze', `${(mappa.markers || []).length} / ${res.length}`);

  // FAQ visibili
  const iq = h.indexOf('id="domande"');
  const faqVis = [...h.slice(iq).matchAll(/<h3\b[^>]*>([\s\S]*?)<\/h3>\s*<p>([\s\S]*?)<\/p>/gi)].map(m => [testo(m[1]), testo(m[2])]);
  verifica(faqVis.length === r.faq.length && r.faq.every((f, i) => faqVis[i] && faqVis[i][0] === f.domanda), 'FAQ visibili come in regioni.json', `${faqVis.length}`);

  // dato strutturato
  const ld = [...h.matchAll(/<script[^>]+application\/ld\+json[^>]*>([\s\S]*?)<\/script>/gi)].map(m => m[1]);
  verifica(ld.length === 1, 'un solo JSON-LD', String(ld.length));
  let g = [];
  try { g = JSON.parse(ld[0])['@graph'] || []; } catch { verifica(false, 'JSON-LD leggibile'); }
  const di = t => g.filter(n => [].concat(n['@type']).includes(t));
  const canon = `https://anniazzurri.it/${r.alias}`;
  for (const t of ['WebPage', 'BreadcrumbList', 'FAQPage', 'ItemList']) verifica(di(t).length === 1, `nodo ${t}`);
  const wp = di('WebPage')[0] || {};
  verifica(wp['@id'] === `${canon}#webpage`, 'WebPage @id', wp['@id']);
  const bc = (di('BreadcrumbList')[0] || {}).itemListElement || [];
  const bcNomi = bc.map(x => x.name);
  const bcUrl = bc.map(x => x.item);
  verifica(JSON.stringify(bcUrl) === JSON.stringify(['https://anniazzurri.it/', 'https://anniazzurri.it/lavora-con-noi', canon])
    && bcNomi[2] === r.pagetitle, 'briciole del dato strutturato: Anni Azzurri > Lavora con noi > pagina', bcNomi.join(' > '));
  // briciole visibili uguali al BreadcrumbList (regola del repository)
  const ol = (h.match(/<ol class="breadcrumb">([\s\S]*?)<\/ol>/) || [, ''])[1];
  const vis = [...ol.matchAll(/<li[^>]*>([\s\S]*?)<\/li>/g)].map(m => testo(m[1]));
  verifica(JSON.stringify(vis) === JSON.stringify(bcNomi), 'briciole visibili uguali al BreadcrumbList', vis.join(' > ') || 'nessuna briciola visibile');
  const fq = (di('FAQPage')[0] || {}).mainEntity || [];
  verifica(fq.length === faqVis.length && fq.every((q, i) => q.name === faqVis[i][0] && testo(q.acceptedAnswer?.text) === faqVis[i][1]), 'FAQPage uguale alle FAQ visibili');
  const il = ((di('ItemList')[0] || {}).itemListElement || []).map(x => x.item?.['@id']);
  const attesiIl = res.map(u => `https://anniazzurri.it${u}#localbusiness`);
  verifica(JSON.stringify(il) === JSON.stringify(attesiIl), 'ItemList uguale alle residenze visibili', `${il.length} / ${attesiIl.length}`);
  // il #localbusiness esiste davvero nella scheda (un campione: la prima residenza)
  if (res[0]) {
    const s = await scarica(assoluto(res[0]));
    verifica(s.html.includes(`"@id":"https://anniazzurri.it${res[0]}#localbusiness"`), 'nodo #localbusiness presente nella scheda', res[0]);
  }

  // link e immagini
  const corpo = h.slice(h.indexOf('<body'));
  const link = [...corpo.matchAll(/\b(?:href|src)="([^"]*)"/g)].map(m => m[1]).filter(u => !u.startsWith('#') && !/^(mailto|tel|javascript):/.test(u));
  const relativi = link.filter(u => !/^(\/|https?:\/\/)/.test(u) || u.startsWith('//'));
  esito(relativi.length ? 'AVV' : 'OK', 'link e immagini con percorso assoluto', relativi.slice(0, 8).join(' '));
  const ii = h.indexOf('aa-lavora-con-noi: contenuto generato');
  const ff = h.indexOf('<footer', ii);
  const cont = h.slice(ii, ff > ii ? ff : undefined);       // solo il contenuto: header e footer sono del template
  const imgs = [...cont.matchAll(/<img\b[^>]*>/gi)].map(m => m[0]);
  const fuori = [...h.slice(ff > ii ? ff : h.length).matchAll(/<img\b[^>]*>/gi)].map(m => m[0]).filter(i => !/\bwidth="\d+"/.test(i) || !/\bheight="\d+"/.test(i));
  if (fuori.length) esito('AVV', 'immagini del template senza width/height (fuori dal lavoro)', fuori.join(' '));
  const senza = imgs.filter(i => !/\balt="/.test(i) || !/\bwidth="\d+"/.test(i) || !/\bheight="\d+"/.test(i));
  verifica(!senza.length, `immagini del contenuto con alt, width, height (${imgs.length})`, senza.slice(0, 3).join(' '));
  const src = new Set([...cont.matchAll(/\b(?:src|srcset)="([^"]+)"/g)].flatMap(m => m[1].split(',').map(x => x.trim().split(/\s+/)[0]))
    .filter(u => /\.(jpe?g|png|webp|avif|gif)(\?|$)/i.test(u)));
  for (const u of src) {
    const s = await scarica(assoluto(u));
    if (s.stato !== 200 || s.byte >= TETTO) esito('KO', 'immagine 200 e sotto 200.000 byte', `${s.stato} ${s.byte} ${u}`);
  }
  const senzaWebp = imgs.filter(i => !/\.webp(\?|$)/i.test((i.match(/\bsrc="([^"]+)"/) || [])[1] || ''))
    .filter(i => { const k = cont.indexOf(i); const pic = cont.lastIndexOf('<picture', k); return pic < 0 || cont.slice(pic, k).includes('</picture>') || !/<source[^>]+type="image\/webp"/.test(cont.slice(pic, k)); });
  verifica(!senzaWebp.length, 'immagini con variante WebP (<picture> con <source type="image/webp">)', senzaWebp.slice(0, 3).join(' '));
  esito('OK', `immagini controllate: ${src.size}`);
}
if ('lavora-con-noi' in arg) {
  const L = CONF.lavora_con_noi;
  const url = `${base}/lavora-con-noi`;
  console.log(`\n== ${url}`);
  const p = await scarica(url);
  verifica(p.stato === 200, 'pagina 200', String(p.stato));
  const h = p.html;
  const title = testo((h.match(/<title>([\s\S]*?)<\/title>/i) || [])[1] || '');
  verifica(title === L.longtitle, 'title', `${title.length}: ${title}`);
  const desc = testo((h.match(/<meta name="description" content="([^"]*)"/i) || [])[1] || '');
  verifica(desc === L.description, 'description', String(desc.length));
  const corpo = h.slice(h.indexOf('<body'), h.indexOf('<footer'));
  const tit = [...corpo.matchAll(/<(h[1-4])\b[^>]*>([\s\S]*?)<\/\1>/gi)].map(m => `${m[1].toUpperCase()} ${testo(m[2])}`);
  const attesi = [`H1 ${L.h1}`, 'H2 Opportunità di stage e tirocini', 'H2 Il processo di selezione',
    'H3 OSSigeno puro: uno spazio dedicato agli operatori socio sanitari', 'H2 KOSplayers. Una squadra di professionisti',
    'H2 Lavorare in una casa di riposo: le figure professionali', 'H3 Scopri le opportunità di lavoro nel Gruppo KOS',
    'H3 Cerchi lavoro come OSS? Scopri le opportunità per regione'];
  const pos = attesi.map(a => tit.indexOf(a));
  verifica(pos.every((x, i) => x >= 0 && (i === 0 || x > pos[i - 1])), 'titoli nell\'ordine del brief', pos.some(x => x < 0) ? 'mancano: ' + attesi.filter((a, i) => pos[i] < 0).join(' | ') : '');
  const altri = tit.filter(t => !attesi.includes(t));
  if (altri.length) esito('AVV', 'altri titoli nel contenuto (menu e footer esclusi)', altri.join(' | '));
  const lista = (h.match(/<ul class="aa-lcn-regioni"[^>]*>([\s\S]*?)<\/ul>/) || [])[1] || '';
  const voci = [...lista.matchAll(/<li>([\s\S]*?)<\/li>/g)].map(m => m[1]);
  verifica(voci.length === CONF.regioni.length, `regioni OSS nell'elenco: ${voci.length}`);
  for (const r of CONF.regioni) {
    const v = voci.find(x => x.includes(`href="/${r.alias}"`)) || '';
    verifica(v !== '', `${r.nome}: link /${r.alias}, province ${testo((v.match(/aa-lcn-regione-province">([^<]*)/) || [, ''])[1])}`);
    const s = await stato(`${base}/${r.alias}`);
    verifica(s.stato === 200, `/${r.alias} 200`, String(s.stato));
  }
  const perc = (h.match(/<nav class="aa-lcn-percorsi"[^>]*>([\s\S]*?)<\/nav>/) || [])[1] || '';
  const hrefP = [...perc.matchAll(/href="([^"]+)"/g)].map(m => m[1]);
  verifica(hrefP.length === 3 && hrefP.includes('/lavora-con-noi#lavoro-oss') && hrefP.includes('/lavora-con-noi#stage') && /id="lavoro-oss"/.test(h) && /id="stage"/.test(h),
    'percorsi rapidi con le ancore presenti', hrefP.join(' '));
  verifica(/class="aa-video-facciata[ "]/.test(h) && !/<iframe[^>]+youtube/i.test(h), 'video KOSplayers al clic, nessun iframe YouTube nell\'HTML iniziale');
  const conteggi = voci.map(v => (v.match(/aa-lcn-regione-offerte">(\d+)/) || [, '0'])[1] + ' ' + testo((v.match(/>([^<]+)<\/a>/) || [])[1] || ''));
  esito('OK', 'offerte aperte per regione', conteggi.join(', '));
  const ld = [...h.matchAll(/application\/ld\+json/g)].length;
  verifica(ld === 1, 'un solo JSON-LD', String(ld));
  const src = new Set([...corpo.matchAll(/\b(?:src|srcset)="([^"]+)"/g)].flatMap(m => m[1].split(',').map(x => x.trim().split(/\s+/)[0])).filter(u => /\.(jpe?g|png|webp)(\?|$)/i.test(u)));
  for (const u of src) { const s = await scarica(assoluto(u)); if (s.stato !== 200 || s.byte >= TETTO) esito('KO', 'immagine 200 e sotto 200.000 byte', `${s.stato} ${s.byte} ${u}`); }
  const lcnImg = [...corpo.matchAll(/<img\b[^>]*>/gi)].map(m => m[0]).filter(i => !/\.(svg|gif)/i.test(i) && !/logo|icon/i.test(i));
  const lcnSenza = lcnImg.filter(i => { const k = corpo.indexOf(i); const pic = corpo.lastIndexOf('<picture', k); return pic < 0 || corpo.slice(pic, k).includes('</picture>') || !/<source[^>]+type="image\/webp"/.test(corpo.slice(pic, k)); });
  verifica(!lcnSenza.length, `immagini con variante WebP (${lcnImg.length})`, lcnSenza.slice(0, 3).join(' '));
  esito('OK', `immagini controllate: ${src.size}`);
}
console.log(`\n== ${conta.OK} OK, ${conta.KO} KO, ${conta.AVV} AVV`);
process.exit(conta.KO ? 2 : 0);
