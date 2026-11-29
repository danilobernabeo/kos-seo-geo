# Peso delle immagini usate dalle pagine (src, srcset, data-*, sfondi CSS), con distinzione dei ripieghi dentro <picture> con WebP.
# Uso: python3 pesi-immagini-pagine.py https://anniazzurri.it/ elenco-url.txt esito.json  (ritmo prudente: 1 pagina/s, 0,4 s tra le HEAD)
import re,subprocess,urllib.parse,time,sys,json,html as H
base=sys.argv[1]; urls=open(sys.argv[2]).read().split(); out=sys.argv[3]
seen={}; uso={}
def size(a):
    if a in seen: return seen[a]
    r=subprocess.run(['curl','-sI','--max-time','20',urllib.parse.quote(a,safe=':/?=&%')],capture_output=True,text=True).stdout
    m=re.findall(r'(?i)content-length:\s*(\d+)',r); seen[a]=int(m[-1]) if m else -1
    time.sleep(0.4); return seen[a]
IMG=re.compile(r'\.(jpe?g|png|webp|gif|avif)(\?|$)',re.I)
for n,p in enumerate(urls):
    h=subprocess.run(['curl','-s','--max-time','30',p],capture_output=True,text=True).stdout
    time.sleep(1)
    fallback=set()
    for pic in re.findall(r'<picture\b.*?</picture>',h,re.S|re.I):
        if re.search(r'<source[^>]+type=["\']image/(webp|avif)',pic,re.I):
            for m in re.finditer(r'<img[^>]+\ssrc=["\']([^"\']+)',pic,re.I): fallback.add(H.unescape(m.group(1)))
    cand=set()
    for m in re.finditer(r'\s(?:src|srcset|data-src|data-srcset|data-[a-z-]+|href|content|poster)\s*=\s*["\']([^"\']+)["\']',h,re.I):
        for part in H.unescape(m.group(1)).split(','):
            u=part.strip().split(' ')[0]
            if IMG.search(u): cand.add(u)
    for m in re.finditer(r'url\(([^)]+)\)',h):
        u=H.unescape(m.group(1)).strip('\'" ')
        if IMG.search(u): cand.add(u)
    for u in cand:
        a=urllib.parse.urljoin(base,u)
        if not a.startswith(base): continue
        s=size(a)
        if s>194000:
            k='fallback' if u in fallback else 'usata'
            uso.setdefault(a,{'size':s,'pagine':set(),'tipo':set()})
            uso[a]['pagine'].add(p); uso[a]['tipo'].add(k)
    if n%50==0: print(n,len(uso),flush=True)
res=sorted(([v['size'],a,sorted(v['tipo']),len(v['pagine']),sorted(v['pagine'])[:3]] for a,v in uso.items()),reverse=True)
json.dump(res,open(out,'w'),indent=1,ensure_ascii=False)
print('FINE',len(res))
