# JSON-LD #localbusiness delle schede elencate in kos.txt e aa.txt (dalle sitemap) in sito.json; 2/12/2026.
import json,re,sys,time,urllib.request
out=[]
for f in ['kos.txt','aa.txt']:
    for u in open(f).read().split():
        try:
            h=urllib.request.urlopen(urllib.request.Request(u,headers={'User-Agent':'Mozilla/5.0 kos-seo-geo'}),timeout=30).read().decode('utf-8','replace')
        except Exception as e:
            print('ERR',u,e,file=sys.stderr); continue
        for b in re.findall(r'<script type="application/ld\+json">(.*?)</script>',h,re.S):
            for n in json.loads(b).get('@graph',[]):
                if str(n.get('@id','')).endswith('#localbusiness'):
                    n['_pagina']=u; out.append(n)
        time.sleep(0.4)
json.dump(out,open('sito.json','w'),ensure_ascii=False,indent=1)
print(len(out))
