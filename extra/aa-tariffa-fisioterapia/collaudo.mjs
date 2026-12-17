#!/usr/bin/env node
/**
 * collaudo.mjs — tariffa fisioterapia su /cure-domiciliari-private-milano (extra aa-tariffa-fisioterapia).
 * Uso (PowerShell, radice del repository; $env:AUTH = "kos:<password>" solo per lo stage):
 *   node extra/aa-tariffa-fisioterapia/collaudo.mjs --base=https://stage.anniazzurri.it --atteso=visibile
 *   node extra/aa-tariffa-fisioterapia/collaudo.mjs --base=https://anniazzurri.it --atteso=nascosto
 *   … --atteso=visibile --riga=no     il 30/11 in produzione: box, FAQ e apertura sì, riga del modulo dal 1/12
 * Controlli: 200; box #tariffa-fisioterapia, riga del modulo e FAQ presenti (visibile) o assenti (nascosto);
 * #comuni presente; testo e prezzo «€ 50»; parole escluse dal cliente; nessun tag MODX; nessun JSON-LD aggiunto.
 */
const arg = Object.fromEntries(process.argv.slice(2).map(a => a.replace(/^--/, '').split(/=(.*)/s).slice(0, 2)));
if (!arg.base || !['visibile', 'nascosto'].includes(arg.atteso)) { console.error('Uso: --base=https://… --atteso=visibile|nascosto'); process.exit(1); }
const base = arg.base.replace(/\/$/, '');
const auth = process.env.AUTH ? 'Basic ' + Buffer.from(process.env.AUTH.includes(':') ? process.env.AUTH : 'kos:' + process.env.AUTH).toString('base64') : null;
const res = await fetch(`${base}/cure-domiciliari-private-milano?nocache=${Date.now()}`, { headers: { ...(auth && { Authorization: auth }), 'User-Agent': 'kos-seo-geo collaudo-tariffa' } });
if (res.status === 401) { console.error('FERMO: 401, password dello stage in $env:AUTH?'); process.exit(1); }
const h = await res.text();
const conta = { OK: 0, KO: 0 };
const v = (ok, c, d = '') => { conta[ok ? 'OK' : 'KO']++; console.log(`  ${ok ? 'OK' : 'KO'}  ${c}${d ? ' — ' + d : ''}`); };
const testo = s => s.replace(/<style[\s\S]*?<\/style>/g, '').replace(/<[^>]+>/g, ' ').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
console.log(`== ${base}/cure-domiciliari-private-milano (atteso: ${arg.atteso})`);
v(res.status === 200, 'pagina 200', String(res.status));
const vis = arg.atteso === 'visibile';
const box = (h.match(/<div class="tariffa-box" id="tariffa-fisioterapia">[\s\S]*?<\/div>/) || [''])[0];
const riga = (h.match(/<p class="tariffa-riga"[\s\S]*?<\/p>/) || [''])[0];
const faq = (h.match(/<div class="acc-item">\s*<button class="acc-trigger"[^>]*aria-controls="faq-tariffa">[\s\S]*?id="faq-tariffa"[\s\S]*?<\/div>/) || [''])[0];
v(!!box === vis, `box #tariffa-fisioterapia ${vis ? 'presente' : 'assente'}`);
const rigaAttesa = vis && (arg.riga !== 'no');
v(!!riga === rigaAttesa, `riga nel modulo ${rigaAttesa ? 'presente' : 'assente'}`);
v(!!faq === vis, `FAQ «Quanto costa la fisioterapia a domicilio?» ${vis ? 'presente' : 'assente'}`);
const hero = (h.match(/<div class="tariffa-hero-box">[\s\S]*?<\/div>\s*<\/div>/) || [''])[0];
v(!!hero === vis, `riquadro della tariffa nell'apertura ${vis ? 'presente' : 'assente'}`);
if (vis) v(h.indexOf('class="tariffa-hero-box"') < h.indexOf('class="hero-cta"'), 'riquadro prima dei pulsanti dell\'apertura');
v(/<h2 id="comuni"/.test(h), 'ancora #comuni sul titolo della copertura');
v(!/\[\[|\]\]/.test(h), 'nessun tag MODX in pagina');
v((h.match(/application\/ld\+json/g) || []).length === 0, 'nessun JSON-LD (come prima)');
if (vis) {
  const t = testo(box);
  v(t.includes('Fisioterapia a domicilio: tariffa dal 1° dicembre 2026 al 31 gennaio 2027'), 'titolo del box');
  v(t.includes('Per le sedute eseguite in questo periodo') && t.includes('€ 50 a seduta') && t.includes('fino a 45 minuti'), 'tariffa, clausola e durata');
  v(['muscoloscheletriche', 'posturali', 'intervento chirurgico', 'mobilizzazione, manuale e con ausili'].every(w => t.includes(w)), 'elenco completo delle prestazioni');
  v(box.includes('href="/cure-domiciliari-private-milano#comuni"'), 'link interno assoluto alla copertura');
  if (rigaAttesa) v(testo(riga) === 'Fisioterapia a domicilio: € 50 a seduta per le sedute eseguite fino al 31 gennaio 2027.', 'testo della riga del modulo');
  v(testo(faq).includes('€ 50 a seduta') && testo(faq).includes('45 minuti') && testo(faq).includes('31 gennaio 2027'), 'FAQ con tariffa, durata e periodo');
  v(hero.includes('href="/cure-domiciliari-private-milano#tariffa-fisioterapia"') && testo(hero).includes('€ 50 a seduta') && testo(hero).includes('31 gennaio 2027'), 'riquadro dell\'apertura: prezzo, periodo e link al box');
  const tutto = testo(box + riga + faq + hero).toLowerCase();
  const vietate = ['promo', 'scont', 'promozion', 'offerta', 'occasione', 'imperdibil', 'approfitta', 'solo per', 'gratis', '%', '50€', '50,00'];
  v(!vietate.some(w => tutto.includes(w)), 'nessuna parola esclusa dal cliente', vietate.filter(w => tutto.includes(w)).join(', '));
}
// pagina pubblica del servizio privato (17/12)
const res2 = await fetch(`${base}/assistenza-e-cure-domiciliari-in-regime-privato?nocache=${Date.now()}`, { headers: { ...(auth && { Authorization: auth }), 'User-Agent': 'kos-seo-geo collaudo-tariffa' } });
const h2 = await res2.text();
console.log(`== ${base}/assistenza-e-cure-domiciliari-in-regime-privato`);
v(res2.status === 200, 'pagina 200', String(res2.status));
const pub = (h2.match(/<div class="tariffa-pub" id="tariffa-fisioterapia">[\s\S]*?class="tp-nota"[\s\S]*?<\/div>/) || [''])[0];
v(!!pub === vis, `riquadro della tariffa ${vis ? 'presente' : 'assente'}`);
v(!/\[\[|\]\]/.test(h2), 'nessun tag MODX in pagina');
if (vis) {
  const t = testo(pub);
  v(t.includes('€ 50 a seduta') && t.includes('dal 1° dicembre 2026 al 31 gennaio 2027') && t.includes('45 minuti'), 'prezzo, periodo e durata');
  v(h2.indexOf('class="tariffa-pub"') < h2.indexOf('Anni Azzurri a Casa.'), 'prima del titolo «Anni Azzurri a Casa.»');
  v(/id="contatti"/.test(h2) && pub.includes('#contatti') && t.includes('Attiva la fisioterapia a domicilio') && t.includes('Ti richiamiamo per organizzare la prima seduta.'), 'pulsante «Attiva la fisioterapia a domicilio» verso il modulo, con la riga sotto');
  const vietate = ['promo', 'scont', 'promozion', 'offerta', 'occasione', 'imperdibil', 'approfitta', 'gratis', '%'];
  v(!vietate.some(w => t.toLowerCase().includes(w)), 'nessuna parola esclusa dal cliente', vietate.filter(w => t.toLowerCase().includes(w)).join(', '));
}
console.log(`== ${conta.OK} OK, ${conta.KO} KO`);
process.exit(conta.KO ? 2 : 0);
