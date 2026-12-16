#!/usr/bin/env python3
"""Collaudo della paginazione di /news/ (lavoro extra aa-news-paginazione).
Uso: python3 collaudo.py https://anniazzurri.it   (sola lettura: richieste GET, una ogni mezzo secondo)"""
import re, sys, time, html, urllib.request, urllib.error

base = sys.argv[1].rstrip('/')
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k): return None
op = urllib.request.build_opener(NoRedirect)

def get(q=''):
    time.sleep(0.5)
    try:
        r = op.open(urllib.request.Request(base + '/news/' + q, headers={'User-Agent': 'collaudo-aa-news-paginazione'}))
        return r.status, r.headers, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, e.headers, e.read().decode('utf-8', 'replace')

def card(h):  # link delle card dell'elenco e della notizia in testa
    elenco = re.findall(r'card-news=""[\s\S]*?href="([^"]+)"', h)
    testa = re.findall(r'stripe-main-article=""[\s\S]*?href="([^"]+)" class="mt-lg-5', h)
    return testa, elenco

ok = True
def esito(c, msg):
    global ok
    ok &= c; print(('OK  ' if c else 'KO  ') + msg)

s1, _, h1 = get()
t1, e1 = card(h1)
esito(s1 == 200, f'/news/ 200 ({len(h1.encode())} byte)')
esito(len(t1) == 1 and len(e1) == 12, f'pagina 1: in testa {len(t1)}, elenco {len(e1)}')
nav = re.search(r'<nav aria-label="Paginazione"[\s\S]*?</nav>', h1)
esito(bool(nav), 'nav di paginazione nell\'HTML servito')
pagine = sorted({int(x) for x in re.findall(r'href="/news/\?page=(\d+)"', nav.group(0) if nav else '')})
ultima = max(pagine) if pagine else 1
esito(bool(nav) and 'aria-current="page"' in nav.group(0) and 'href="/news/?page=2"' in nav.group(0), 'link assoluti /news/?page=N e aria-current sulla pagina corrente')
def meta(h):
    return (re.findall(r'<link rel="canonical" href="([^"]+)"', h), re.findall(r'<meta property="og:url" content="([^"]+)"', h),
            html.unescape((re.findall(r'<title>([^<]*)', h) or [''])[0]))
c, o, t = meta(h1)
esito(c == [base + '/news/'] and o == c, f'pagina 1: canonical {c}, og:url {o}')
visti = set(t1 + e1); buchi = False
# pagina 2: con 404 per una pagina oltre l'ultima la sequenza intera si verifica scorrendo tutte le pagine
tutte = list(e1)
n = 2
while True:
    s, _, h = get(f'?page={n}')
    if s != 200: break
    tt, ee = card(h)
    c, o, t = meta(h)
    if n in (2, ultima) or n % 5 == 0:
        esito(not tt and c == [f'{base}/news/?page={n}'] and o == c and t.startswith(f'News - Pagina {n} |'),
              f'pagina {n}: {len(ee)} card, in testa {len(tt)}, canonical {c[:1]}, titolo «{t}»')
    dup = visti & set(ee)
    if dup: buchi = True; print(f'KO  pagina {n}: doppioni {list(dup)[:3]}')
    visti |= set(ee); tutte += ee; n += 1
ultima_vera = n - 1
esito(ultima_vera == ultima or ultima_vera >= ultima, f'ultima pagina servita {ultima_vera} (nav pagina 1 arriva a {ultima})')
esito(not buchi, f'nessun doppione: {len(visti)} notizie in {ultima_vera} pagine')
s, hd, _ = get('?page=1'); esito(s == 301 and (hd.get('Location') or '').rstrip('/').endswith('/news'), f'?page=1 → {s} {hd.get("Location")}')
for q in ('?page=0', '?page=abc', f'?page={ultima_vera + 1}', '?page=999', '?page=02', '?page='):
    s, _, _ = get(q); esito(s == 404, f'{q} → {s}')
s, _, sm = (lambda r: (r.status, None, r.read().decode()))(urllib.request.urlopen(base + '/sitemap.xml'))
esito('page=' not in sm, 'sitemap senza ?page=')
print('\nTUTTO OK' if ok else '\nCI SONO KO')
