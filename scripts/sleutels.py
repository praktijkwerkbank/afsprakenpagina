#!/usr/bin/env python3
"""Zoekt alle teksten die vertaald worden (t('...') in PHP, T('...') in JS) en controleert of teksten.php voor en en es
een vertaling heeft. Gebruik: python3 scripts/sleutels.py [pad/naar/afspraak]  (exit 1 als er iets ontbreekt)"""
import re, sys, os, subprocess, json
map_ = sys.argv[1] if len(sys.argv) > 1 else os.path.join(os.path.dirname(__file__), '..', 'sjabloon', 'afspraak')
# PHP: t('...') met enkele of dubbele aanhalingstekens; JS: T('...')
pat = re.compile(r"""(?<![A-Za-z_])[tT]\(\s*(?:'((?:[^'\\]|\\.)*)'|"((?:[^"\\]|\\.)*)")""")
sleutels = {}
for root, _, files in os.walk(map_):
    for f in files:
        if not f.endswith(('.php', '.js')) or f == 'teksten.php': continue
        p = os.path.join(root, f); s = open(p, encoding='utf-8').read()
        for m in pat.finditer(s):
            if m.group(1) is not None: k = m.group(1).replace("\\'", "'").replace('\\\\', '\\')
            else: k = m.group(2).encode().decode('unicode_escape').encode('latin1').decode('utf-8') if f.endswith('.php') else m.group(2)
            sleutels.setdefault(k, set()).add(f)
php = "define('AF_APP',1); echo json_encode(require $argv[1], JSON_UNESCAPED_UNICODE);"
tab = json.loads(subprocess.check_output(['php', '-r', php, os.path.join(map_, 'teksten.php')]) if os.path.exists(os.path.join(map_, 'teksten.php')) else '{"en":{},"es":{}}')
mis = 0
for taal in ('en', 'es'):
    for k in sorted(sleutels):
        if k not in tab.get(taal, {}): mis += 1; print(f'MIST {taal}: {k!r}  ({", ".join(sorted(sleutels[k]))})')
over = [k for k in tab.get('en', {}) if k not in sleutels]
for k in over: print('OVERBODIG:', repr(k))
print(f'{len(sleutels)} teksten gevonden, {mis} vertalingen ontbreken, {len(over)} overbodig')
sys.exit(1 if mis else 0)
