#!/usr/bin/env python3
"""Maakt een kant-en-klare afsprakenpagina uit de antwoorden van de intake.

Gebruik:  python3 scripts/maak.py antwoorden.json <uitmap>
Schrijft  <uitmap>/afspraak/            (deze map gaat in de webmap van de site, bijvoorbeeld public_html/afspraak/)
          <uitmap>/buiten-webmap/       (alleen als 'geheim_pad' is ingevuld: geheim.php hoort dan BUITEN public_html)
          <uitmap>/LEES-MIJ.txt         (de beheersleutel en wat waar moet)
Een voorbeeld van antwoorden.json staat in referentie/antwoorden-voorbeeld.json. Alleen standaard Python, geen pakketten.
Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
"""
import json, os, re, secrets, shutil, sys, unicodedata

HIER = os.path.dirname(os.path.abspath(__file__))
SJABLOON = os.path.join(HIER, '..', 'sjabloon', 'afspraak')
fouten, let_op = [], []

def php(v, inspring=0):
    """Python-waarde naar een PHP-literal."""
    sp = '  ' * inspring
    if v is None: return 'null'
    if v is True: return 'true'
    if v is False: return 'false'
    if isinstance(v, (int, float)): return repr(v)
    if isinstance(v, str): return "'" + v.replace('\\', '\\\\').replace("'", "\\'") + "'"
    if isinstance(v, list):
        if not v: return '[]'
        if all(not isinstance(x, (dict, list)) for x in v): return '[' + ', '.join(php(x) for x in v) + ']'
        return '[\n' + ''.join(sp + '  ' + php(x, inspring + 1) + ',\n' for x in v) + sp + ']'
    if isinstance(v, dict):
        if not v: return '[]'
        if all(not isinstance(x, (dict, list)) for x in v.values()) and len(v) <= 4:
            return '[' + ', '.join(php(k) + ' => ' + php(x) for k, x in v.items()) + ']'
        return '[\n' + ''.join(sp + '  ' + php(k) + ' => ' + php(x, inspring + 1) + ',\n' for k, x in v.items()) + sp + ']'
    raise TypeError(type(v))

def lum(hexkleur):
    h = hexkleur.lstrip('#'); h = ''.join(c * 2 for c in h) if len(h) == 3 else h[:6]
    r, g, b = (int(h[i:i + 2], 16) / 255 for i in (0, 2, 4))
    f = lambda c: c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b)

def contrast(a, b):
    la, lb = sorted([lum(a), lum(b)], reverse=True); return (la + 0.05) / (lb + 0.05)

def slug(t):
    t = unicodedata.normalize('NFKD', t or '').encode('ascii', 'ignore').decode().lower()
    return re.sub(r'[^a-z0-9]+', '-', t).strip('-')[:40]

def email_ok(e): return bool(re.match(r'^[^@\s]+@[^@\s]+\.[^@\s]+$', e or ''))

def main():
    if len(sys.argv) != 3: print(__doc__); sys.exit(2)
    a = json.load(open(sys.argv[1], encoding='utf-8')); uit = sys.argv[2]
    taal = a.get('taal', 'nl')
    if taal not in ('nl', 'en', 'es'): fouten.append("taal moet nl, en of es zijn")
    url = a.get('pagina_url', '')
    if not re.match(r'^https://[^/]+/.*$', url): fouten.append('pagina_url moet met https:// beginnen, bijvoorbeeld https://jouwpraktijk.nl/afspraak/')
    if url and not url.endswith('/'): url += '/'
    for k in ('naam', 'voornaam', 'email'):
        if not a.get(k): fouten.append(f'{k} ontbreekt')
    if a.get('email') and not email_ok(a['email']): fouten.append('email is geen geldig e-mailadres')
    accent = a.get('accent', '#2F6F5E'); tekst = a.get('accent_tekst', '')
    if not re.match(r'^#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?$', accent): fouten.append('accent moet een kleurcode zijn, bijvoorbeeld #2F6F5E'); accent = '#2F6F5E'
    if not tekst: tekst = '#FFFFFF' if contrast(accent, '#FFFFFF') >= contrast(accent, '#1D2826') else '#1D2826'
    if contrast(accent, tekst) < 4.5: let_op.append(f'De tekst op je knoppen is slecht leesbaar (contrast {contrast(accent, tekst):.1f}, minimaal 4,5). Kies een donkerder of lichtere accentkleur.')
    bedrijven = a.get('bedrijven') or [a.get('bedrijf') or {}]
    merken = {}
    for i, b in enumerate(bedrijven):
        sleutel = slug(b.get('sleutel') or b.get('naam')) or f'praktijk{i+1}'
        merken[sleutel] = {'naam': b.get('naam') or a['naam'], 'afzender_naam': b.get('afzender_naam') or a['naam'],
            'contact': b.get('contact') or a.get('email', ''), 'site': b.get('site', ''), 'privacy': b.get('privacy', ''), 'voet': b.get('voet') or b.get('naam') or a['naam']}
        if re.match(r'^https://', b.get('logo') or ''): merken[sleutel]['logo'] = b['logo']
        if not merken[sleutel]['privacy']: let_op.append(f'Bedrijf {merken[sleutel]["naam"]}: er is geen link naar een privacyverklaring. Zet er een op je site (zie referentie 06) en vul hem in.')
    standaard_merk = next(iter(merken))
    rooster = a.get('rooster') or [{'dag': d, 'van': '09:00', 'tot': '17:00'} for d in (1, 2, 3, 4)]
    for r in rooster:
        if not (0 <= int(r['dag']) <= 6 and re.match(r'^\d\d:\d\d$', r['van']) and re.match(r'^\d\d:\d\d$', r['tot']) and r['tot'] > r['van']): fouten.append(f'rooster klopt niet: {r}')
    soorten = a.get('soorten') or []
    if not soorten: fouten.append('er is nog geen afspraaktype (soorten)')
    gezien = set()
    for s in soorten:
        s.setdefault('merk', standaard_merk)
        if s['merk'] not in merken: s['merk'] = standaard_merk
        s['slug'] = slug(s.get('slug') or s.get('naam', ''))
        ids = set()
        for v in s.get('vragen', []):
            v.setdefault('soort', 'regel'); v.setdefault('verplicht', False)
            v['id'] = v.get('id') or slug(v.get('label', '')) or 'vraag'
            while v['id'] in ids: v['id'] += '-2'
            ids.add(v['id'])
        if len(s['slug']) < 2 or s['slug'] in gezien: fouten.append(f'linknaam (slug) ontbreekt of is dubbel: {s.get("naam")}')
        gezien.add(s['slug'])
        s.setdefault('plekken', ['online']); s.setdefault('herinneringen', [24, 2]); s.setdefault('vragen', [])
        if 'locatie' in s['plekken'] and not s.get('adres'): fouten.append(f'{s.get("naam")}: op locatie zonder adres')
        if 'online' in s['plekken'] and not a.get('vergaderlink'): let_op.append(f'{s.get("naam")}: online, maar er is geen vaste vergaderlink. Gasten krijgen dan geen link.')
        if not s['herinneringen']: let_op.append(f'{s.get("naam")}: zonder herinnering komen mensen vaker niet opdagen.')
    if fouten:
        print('Niet gemaakt. Los eerst op:'); [print(' -', f) for f in fouten]; sys.exit(1)

    doel = os.path.join(uit, 'afspraak')
    if os.path.exists(doel): shutil.rmtree(doel)
    shutil.copytree(SJABLOON, doel, ignore=shutil.ignore_patterns('data', 'geheim.php', '.DS_Store'))
    instellingen = {
        'taal': taal, 'tijdzone': a.get('tijdzone', 'Europe/Amsterdam'), 'pagina_url': url,
        'eigenaar': {'naam': a['naam'], 'voornaam': a['voornaam'], 'email': a['email'], 'agenda_email': a.get('agenda_email') or a['email']},
        'afsluiting': a.get('afsluiting', ''), 'foto': a.get('foto', ''), 'over_mij': a.get('over_mij', ''),
        'kleuren': {'accent': accent, 'accent_tekst': tekst},
        'vergaderlink': a.get('vergaderlink', ''), 'vergader_naam': a.get('vergader_naam', 'Zoom'),
        'standaard_merk': standaard_merk, 'merken': merken,
        'herinneringen_standaard': a.get('herinneringen_standaard', [24, 2]),
        'max_afspraken_per_dag': a.get('max_per_dag', 4),
        'standaard': {'rooster': rooster, 'buffer_voor_min': a.get('buffer_voor_min', 10), 'buffer_na_min': a.get('buffer_na_min', 10),
                      'min_aankondiging_uur': a.get('min_aankondiging_uur', 12), 'horizon_dagen': a.get('horizon_dagen', 30), 'stap_min': a.get('stap_min', 30)},
        'soorten': soorten,
    }
    kop = ("<?php\n// Afsprakenpagina: INSTELLINGEN, gemaakt met scripts/maak.py uit de skill \"afsprakenpagina\" van Jens Kemna\n"
           "// (Praktijkwerkbank, praktijkwerkbank.nl). Uitleg per instelling: referentie/<taal>/03 in de skill. Geen wachtwoorden hier.\n"
           "// Afspraaktypes beheer je na de livegang in het beheerscherm (beheer/); 'soorten' hieronder is alleen de beginstand.\n"
           "if (!defined('AF_APP')) { http_response_code(404); exit; }\n\nreturn ")
    open(os.path.join(doel, 'instellingen.php'), 'w', encoding='utf-8').write(kop + php(instellingen) + ';\n')

    sleutel = secrets.token_urlsafe(30)
    geheim = {'sleutel': sleutel, 'ical': a.get('ical', ''), 'data': a.get('data_pad', ''),
              'smtp': {'host': a.get('smtp_host', ''), 'poort': int(a.get('smtp_poort', 465)), 'beveiliging': 'tls' if int(a.get('smtp_poort', 465)) == 587 else 'ssl',
                       'gebruiker': a.get('smtp_gebruiker', a.get('email', '')), 'wachtwoord': a.get('smtp_wachtwoord', '')}}
    geheim_php = ("<?php\n// Afsprakenpagina: de geheime gegevens. Deel dit bestand met niemand.\n"
                  "if (!defined('AF_APP')) { http_response_code(404); exit; }\n\nreturn " + php(geheim) + ';\n')
    if a.get('geheim_pad'):
        buiten = os.path.join(uit, 'buiten-webmap'); os.makedirs(buiten, exist_ok=True)
        open(os.path.join(buiten, 'geheim.php'), 'w', encoding='utf-8').write(geheim_php)
        lib = os.path.join(doel, 'lib.php'); s = open(lib, encoding='utf-8').read()
        s = s.replace("const AF_GEHEIM_PAD = __DIR__ . '/geheim.php';", "const AF_GEHEIM_PAD = " + php(a['geheim_pad']) + ";")
        open(lib, 'w', encoding='utf-8').write(s)
    else:
        open(os.path.join(doel, 'geheim.php'), 'w', encoding='utf-8').write(geheim_php)
    if not a.get('ical'): let_op.append('Er is geen agenda gekoppeld (ical). Dan kan iemand boeken op een moment waarop je al iets anders hebt.')
    if not a.get('smtp_host'): let_op.append('Er is geen mailserver ingevuld. De pagina probeert dan PHP mail() van je hosting; mails komen dan vaker in de ongewenste mail.')
    L = {
      'nl': ("Je afsprakenpagina", "BEHEERSLEUTEL (bewaar in je wachtwoordmanager, deel hem met niemand):", "Zet de map afspraak/ in je webmap, zodat hij te vinden is op {url}",
             "Stel de planner (cronjob) in, elk kwartier:", "Open {url}controle.php, vul de sleutel in en los alles op wat rood is.", "Beheer:", "LET OP (in het Nederlands, voor Claude):",
             "geheim.php staat in buiten-webmap/ en hoort op de server op: {pad}", "geheim.php staat in afspraak/ (het geeft zelf niets prijs; buiten de webmap is nog veiliger)"),
      'en': ("Your booking page", "ADMIN KEY (keep it in your password manager, share it with nobody):", "Put the afspraak/ folder in your web folder, so it opens at {url}",
             "Set up the scheduler (cron job), every 15 minutes:", "Open {url}controle.php, enter the key and fix everything that is red.", "Admin:", "NOTES (in Dutch, for Claude):",
             "geheim.php is in buiten-webmap/ and belongs on the server at: {pad}", "geheim.php is in afspraak/ (it reveals nothing by itself; outside the web folder is even safer)"),
      'es': ("Tu página de reservas", "CLAVE DE ADMINISTRACIÓN (guárdala en tu gestor de contraseñas y no la compartas):", "Sube la carpeta afspraak/ a tu carpeta web, para que se abra en {url}",
             "Configura el programador (cron job), cada 15 minutos:", "Abre {url}controle.php, introduce la clave y arregla todo lo que salga en rojo.", "Gestión:", "AVISOS (en neerlandés, para Claude):",
             "geheim.php está en buiten-webmap/ y en el servidor va en: {pad}", "geheim.php está en afspraak/ (por sí solo no revela nada; fuera de la carpeta web es aún más seguro)"),
    }[taal]
    waar = L[7].format(pad=a['geheim_pad']) if a.get('geheim_pad') else L[8]
    leesmij = (f"{L[0]}\n\n{L[1]}\n{sleutel}\n\n1. {L[2].format(url=url)}\n2. {waar}\n3. {L[3]}  php <.../public_html>/afspraak/cron.php\n4. {L[4].format(url=url)}\n5. {L[5]} {url}beheer/\n")
    if let_op: leesmij += f"\n{L[6]}\n" + ''.join(f"- {x}\n" for x in let_op)
    open(os.path.join(uit, 'LEES-MIJ.txt'), 'w', encoding='utf-8').write(leesmij)
    print(leesmij)

if __name__ == '__main__': main()
