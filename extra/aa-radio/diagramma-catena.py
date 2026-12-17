# Disegna il diagramma della catena di una web radio (extra/aa-radio/diagramma-catena.png).
# Uso: python3 extra/aa-radio/diagramma-catena.py  (richiede cairocffi)
import cairocffi as cairo, os

W, H = 1800, 1120
OUT = os.path.join(os.path.dirname(os.path.abspath(__file__)), 'diagramma-catena.png')
s = cairo.ImageSurface(cairo.FORMAT_RGB24, W, H)
c = cairo.Context(s)
c.set_source_rgb(1, 1, 1); c.paint()

def rgb(h): return tuple(int(h[i:i + 2], 16) / 255 for i in (0, 2, 4))
INK, TEAL, RED, GREY = rgb('20262B'), rgb('1F5C6E'), rgb('9C3B2E'), rgb('6B7278')
FILL = {'fornitore': rgb('DCEBEF'), 'sito': rgb('E3F1E0'), 'terzi': rgb('F1ECE3'), 'kos': rgb('F6E4E1')}
EDGE = {'fornitore': TEAL, 'sito': rgb('3E7B3A'), 'terzi': rgb('8A6D3B'), 'kos': RED}

def font(size, bold=False):
    c.select_font_face('DejaVu Sans', cairo.FONT_SLANT_NORMAL,
                       cairo.FONT_WEIGHT_BOLD if bold else cairo.FONT_WEIGHT_NORMAL)
    c.set_font_size(size)

def text(x, y, t, size=22, bold=False, col=INK, center=False):
    font(size, bold); c.set_source_rgb(*col)
    w = c.text_extents(t)[4]
    c.move_to(x - w / 2 if center else x, y); c.show_text(t)

def rrect(x, y, w, h, r=14):
    c.new_sub_path()
    c.arc(x + w - r, y + r, r, -1.5708, 0); c.arc(x + w - r, y + h - r, r, 0, 1.5708)
    c.arc(x + r, y + h - r, r, 1.5708, 3.1416); c.arc(x + r, y + r, r, 3.1416, 4.7124)
    c.close_path()

def box(x, y, w, h, title, lines, who):
    rrect(x, y, w, h); c.set_source_rgb(*FILL[who]); c.fill_preserve()
    c.set_source_rgb(*EDGE[who]); c.set_line_width(3); c.stroke()
    text(x + w / 2, y + 38, title, 24, True, INK, True)
    for k, l in enumerate(lines):
        text(x + w / 2, y + 72 + k * 28, l, 19, False, INK, True)

def arrow(x1, y1, x2, y2, dashed=False, col=INK, label=None, lx=None, ly=None):
    c.set_source_rgb(*col); c.set_line_width(3)
    c.set_dash([10, 8] if dashed else [])
    c.move_to(x1, y1); c.line_to(x2, y2); c.stroke(); c.set_dash([])
    import math
    a = math.atan2(y2 - y1, x2 - x1)
    c.move_to(x2, y2)
    c.line_to(x2 - 18 * math.cos(a - 0.4), y2 - 18 * math.sin(a - 0.4))
    c.line_to(x2 - 18 * math.cos(a + 0.4), y2 - 18 * math.sin(a + 0.4))
    c.close_path(); c.fill()
    if label:
        text(lx if lx is not None else (x1 + x2) / 2, ly if ly is not None else (y1 + y2) / 2 - 10,
             label, 18, False, col, True)

text(40, 52, 'Come funziona una web radio: la diretta e il riascolto', 32, True, TEAL)

# --- riga 1: la diretta ---
text(40, 112, '1. LA DIRETTA', 22, True, RED)
bw, bh, y1 = 360, 170, 190
xs = [40, 480, 920, 1360]
box(xs[0], y1, bw, bh, 'Regia', ['microfono e mixer', 'software di automazione', 'con il palinsesto'], 'fornitore')
box(xs[1], y1, bw, bh, 'Encoder', ['comprime l\'audio', '(MP3 o AAC) e lo invia', 'al server'], 'fornitore')
box(xs[2], y1, bw, bh, 'Server di streaming', ['Icecast, Shoutcast', 'o HLS: un indirizzo', 'per tutti gli ascoltatori'], 'fornitore')
box(xs[3], y1, bw + 40, bh, 'Player', ['pagina web, app,', 'smart speaker,', 'aggregatori (TuneIn…)'], 'sito')
for i in range(3):
    arrow(xs[i] + bw, y1 + bh / 2, xs[i + 1] - 6, y1 + bh / 2, label='audio', ly=y1 + bh / 2 - 14)
# metadati e palinsesto (tratteggio)
ym = y1 + bh + 70
c.set_source_rgb(*TEAL)
arrow(xs[0] + bw / 2, y1 + bh, xs[0] + bw / 2, ym, dashed=True, col=TEAL)
arrow(xs[0] + bw / 2, ym, xs[3] + 60, ym, dashed=True, col=TEAL,
      label='titolo «in onda adesso» (metadati del flusso o API della regia)', ly=ym - 12)
arrow(xs[3] + 60, ym, xs[3] + 60, y1 + bh + 6, dashed=True, col=TEAL)
yp = ym + 60
arrow(xs[0] + bw / 2 - 60, y1 + bh, xs[0] + bw / 2 - 60, yp, dashed=True, col=TEAL)
arrow(xs[0] + bw / 2 - 60, yp, xs[3] + 140, yp, dashed=True, col=TEAL,
      label='palinsesto esportato (file o API: giorni, orari, rubriche)', ly=yp - 12)
arrow(xs[3] + 140, yp, xs[3] + 140, y1 + bh + 6, dashed=True, col=TEAL)

# --- riga 2: il riascolto ---
y2 = 610
text(40, y2 - 28, '2. IL RIASCOLTO (DUE STRADE) E IL PODCAST', 22, True, RED)
bh2 = 150
box(40, y2, 360, bh2, 'Strada A: file originali', ['le rubriche', 'pre-registrate'], 'kos')
box(40, y2 + 210, 360, bh2, 'Strada B: registrazione', ['la diretta registrata dal', 'flusso o dalla regia (logger)'], 'fornitore')
box(480, y2 + 210, 360, bh2, 'Taglio automatico', ['sulle fasce orarie', 'del palinsesto'], 'fornitore')
box(920, y2 + 90, 360, bh2 + 20, 'Hosting podcast', ['Spreaker: archivio', 'delle puntate,', 'feed RSS e API'], 'terzi')
box(1360, y2, 400, bh2, 'App di podcast', ['Spotify, Apple Podcasts…', '(leggono il feed RSS)'], 'terzi')
box(1360, y2 + 210, 400, bh2, 'Sito anniazzurri.it', ['schede delle rubriche', 'con le puntate (API)'], 'sito')
arrow(400, y2 + bh2 / 2, 914, y2 + 140, label='caricamento', lx=640, ly=y2 + 80)
arrow(400, y2 + 285, 474, y2 + 285)
arrow(840, y2 + 285, 914, y2 + 220, label='caricamento', lx=905, ly=y2 + 312)
arrow(1280, y2 + 150, 1354, y2 + 80, label='RSS', lx=1296, ly=y2 + 66)
arrow(1280, y2 + 200, 1354, y2 + 270, label='API', lx=1296, ly=y2 + 300)
# collegamento logica: dalla diretta alla registrazione

# legenda
ly = H - 40
items = [('fornitore', 'fornitore (da confermare)'), ('sito', 'il nostro sito'), ('terzi', 'servizi terzi'), ('kos', 'redazione (chi, da chiarire)')]
x = 40
for k, l in items:
    rrect(x, ly - 24, 34, 28, 6); c.set_source_rgb(*FILL[k]); c.fill_preserve()
    c.set_source_rgb(*EDGE[k]); c.set_line_width(2); c.stroke()
    text(x + 46, ly - 3, l, 19); x += 340
c.set_dash([10, 8]); c.set_source_rgb(*TEAL); c.move_to(x, ly - 10); c.line_to(x + 50, ly - 10); c.stroke(); c.set_dash([])
text(x + 62, ly - 3, 'dati (non audio)', 19)
s.write_to_png(OUT)
print(OUT)
