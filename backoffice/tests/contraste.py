"""Contraste réel d'un texte posé sur une photo : capture sans le texte, puis pire pixel sous chaque ligne."""
import json, sys
from PIL import Image
im = Image.open(sys.argv[1]).convert('RGB'); lin = [x / 255 / 12.92 if x / 255 <= .03928 else ((x / 255 + .055) / 1.055) ** 2.4 for x in range(256)]
lum = lambda c: .2126 * lin[int(c[0])] + .7152 * lin[int(c[1])] + .0722 * lin[int(c[2])]
def ratio(a, b): a, b = max(a, b), min(a, b); return (a + .05) / (b + .05)
for z in json.load(sys.stdin):
    x, y, w, h = z['boite']; pire = 99
    for _, c in im.crop((int(x), int(y), int(x + w) + 1, int(y + h) + 1)).getcolors(1 << 24):
        a = z['couleur'][3] if len(z['couleur']) > 3 else 1; pire = min(pire, ratio(lum([z['couleur'][i] * a + c[i] * (1 - a) for i in range(3)]), lum(c)))
    print(f"{'OK' if pire >= z['min'] else 'KO'} {z['nom']} {pire:.2f}")
