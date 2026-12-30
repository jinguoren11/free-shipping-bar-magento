#!/usr/bin/env python3
"""web/1021: Spanish text for customers must address the reader as "usted", never "tú".
Scans every *.es.md and i18n/es_ES.csv for unambiguous tú forms (tu/tus possessives, tú, te/ti pronouns, -s verb forms such as tienes/puedes,
-aste/-iste preterites, and tú imperatives that are never a noun: pulsa, haz, vuelve, recarga, comprueba, asegúrate).
Whitelist (what is NOT flagged on purpose):
  - words that are also nouns or 3rd-person verbs ("descarga", "abre", "usa", "borra", "ejecuta", "espera", "sigue", "indica", "copia" ...) are not in the list, so they never cause a false hit;
  - "té" (tea) and "tú" used as a word being talked about: put the marker <!-- es-tu-ok --> on that line (or the CSV line text 'es-tu-ok' is not needed: no CSV line needs it today).
Run: python3 -I Test/shell/es-usted.test.py   (exit 1 = found)"""
import glob, os, re, subprocess, sys
ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), "..", ".."))
TU = (r"tu|tus|tú|te|ti|contigo|tienes|puedes|quieres|necesitas|eres|estás|sabes|verás|ves|actualizas|instalas|usas|haces|eliges|pegas|ejecutas|"
      r"pulsaste|instalaste|elegiste|abriste|descargaste|"
      r"pulsa|haz|pon|vuelve|recarga|comprueba|asegúrate|"
      r"¡añade|dale|déjalo|mantén|actualízalo|apagues|permitas")
RX = re.compile(r"(?<![\w`/_.-])(?:%s)(?![\w`/_.-])" % TU, re.I)
files = [f for f in subprocess.check_output(["git", "-C", ROOT, "ls-files"], text=True).split("\n") if f.endswith(".es.md") or f == "i18n/es_ES.csv"]
bad = []
for rel in files:
    for n, line in enumerate(open(os.path.join(ROOT, rel), encoding="utf-8"), 1):
        if "es-tu-ok" in line: continue
        if rel.endswith(".csv"):
            parts = line.rstrip("\n").split('","')
            line = parts[-1] if len(parts) > 1 else ""   # only the Spanish column
        line = re.sub(r"`[^`]*`", "", line)
        for m in RX.finditer(line):
            bad.append("%s:%d: %r" % (rel, n, line[max(0, m.start() - 25):m.end() + 20].strip()))
print("scanned %d files" % len(files))
if bad:
    print("tú forms found (Spanish must use usted):\n" + "\n".join(bad)); sys.exit(1)
print("OK: no tú forms")
