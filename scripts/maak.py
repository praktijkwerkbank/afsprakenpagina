#!/usr/bin/env python3
"""Maakt een kant-en-klare afsprakenpagina uit de antwoorden van de intake.

Gebruik:  python3 scripts/maak.py antwoorden.json <uitmap>
Schrijft  <uitmap>/afspraak/            (de pagina zelf; op de server staan deze bestanden in de webmap van een eigen subdomein)
          <uitmap>/afspraak.zip         (hetzelfde als zip om te uploaden; na het uitpakken op de server wissen)
          <uitmap>/geheim/geheim.php    (de beheersleutel en andere geheimen; gaat LOS naar de server, nooit in een zip)
          <uitmap>/LEES-MIJ.txt         (wat waar moet, zonder geheimen)
Standaard krijgt de pagina een eigen subdomein: pagina_url is dan https://afspraak.<jouwsite>/ en de bestanden staan los in de zip.
Is pagina_url een map binnen een site (https://<jouwsite>/afspraak/, de uitzondering), dan zit in de zip de map afspraak/.
Staat er in <uitmap> al een pagina, dan stopt het script: er wordt nooit iets gewist of overschreven.
De beheersleutel komt alleen in geheim.php te staan en niet in de uitvoer. Het mailwachtwoord vult de gebruiker daar zelf in.
Een voorbeeld van antwoorden.json staat in referentie/antwoorden-voorbeeld.json. Alleen standaard Python, geen pakketten.
Uit de skill "afsprakenpagina" van Jens Kemna (Praktijkwerkbank, praktijkwerkbank.nl). Code onder MIT.
"""
import datetime, json, os, re, secrets, shutil, sys, unicodedata, urllib.parse, zipfile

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

def email_ok(e): return isinstance(e, str) and bool(re.fullmatch(r'[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}', e))

HERINNERINGEN = [1, 2, 3, 6, 12, 24, 48, 72]

def tekst_veld(bron, k, waar='', verplicht=False, standaard=''):
    """Een tekst uit de antwoorden. Iets anders dan tekst is een fout."""
    v = bron.get(k)
    if v is None or v == '':
        if verplicht: fouten.append(f'{waar}{k} ontbreekt')
        return standaard
    if not isinstance(v, str): fouten.append(f'{waar}{k} moet tekst zijn, tussen aanhalingstekens'); return standaard
    return v.strip()

def getal(bron, k, standaard, laag, hoog, waar=''):
    v = bron.get(k)
    if v is None or v == '': return standaard
    if isinstance(v, str) and re.fullmatch(r'[0-9]{1,9}', v.strip()): v = int(v)
    if isinstance(v, float) and v.is_integer(): v = int(v)
    if isinstance(v, bool) or not isinstance(v, int) or not laag <= v <= hoog:
        fouten.append(f'{waar}{k} moet een heel getal zijn van {laag} tot en met {hoog}, nu staat er: {v}'); return standaard
    return v

def link(bron, k, waar='', alleen_https=False):
    v = tekst_veld(bron, k, waar)
    if v and not re.fullmatch(r'https://\S+' if alleen_https else r'https?://\S+', v): fouten.append(f'{waar}{k} moet een volledig adres zijn dat met https:// begint, nu staat er: {v}'); return ''
    return v

def lijst(bron, k, waar=''):
    v = bron.get(k)
    if v is None: return []
    if not isinstance(v, list): fouten.append(f'{waar}{k} moet een lijst zijn'); return []
    return v

def rooster_check(blokken, waar=''):
    uit = []
    for r in blokken:
        ok = isinstance(r, dict) and re.fullmatch(r'[0-6]', str(r.get('dag'))) and all(re.fullmatch(r'([01]\d|2[0-3]):[0-5]\d', str(r.get(k))) for k in ('van', 'tot')) and r['tot'] > r['van']
        if ok: uit.append({'dag': int(r['dag']), 'van': r['van'], 'tot': r['tot']})
        else: fouten.append(f'{waar}rooster klopt niet: {r}. Dag is 0 (zondag) tot en met 6 (zaterdag), tijden als 09:00 en 17:00, en de eindtijd ligt na de begintijd.')
    return uit

def herinnering_check(bron, k, waar=''):
    if bron.get(k) is None: return [24, 2]
    h = lijst(bron, k, waar)
    if len(h) > 3 or any(isinstance(x, bool) or x not in HERINNERINGEN for x in h): fouten.append(f'{waar}{k}: kies hooguit drie van deze uren vooraf: {", ".join(map(str, HERINNERINGEN))}'); return [24, 2]
    return sorted(set(h), reverse=True)

def tijdzone_check(tz):
    try:
        import zoneinfo
        bekend = zoneinfo.available_timezones()
    except ImportError: bekend = set()
    if bekend:
        if tz not in bekend: fouten.append(f'tijdzone "{tz}" bestaat niet. Gebruik bijvoorbeeld Europe/Amsterdam, Europe/Brussels, Europe/London of Europe/Madrid.')
    elif not re.fullmatch(r'(Europe|America|Africa|Asia|Atlantic|Australia|Indian|Pacific)/[A-Za-z_/-]+', tz): fouten.append(f'tijdzone "{tz}" klopt niet. Gebruik bijvoorbeeld Europe/Amsterdam.')
    else: let_op.append(f'De tijdzone {tz} kon op deze computer niet nagekeken worden. Controleer de spelling.')

def stop(regels):
    print('Niet gemaakt. Los eerst op:')
    for f in regels: print(' -', f)
    sys.exit(1)

def main():
    if len(sys.argv) != 3: print(__doc__); sys.exit(2)
    uit = sys.argv[2]
    try:
        with open(sys.argv[1], encoding='utf-8-sig') as f: a = json.load(f)
    except OSError: stop([f'het bestand {sys.argv[1]} is niet gevonden of niet te lezen'])
    except UnicodeDecodeError: stop([f'{sys.argv[1]} is geen gewoon tekstbestand (UTF-8)'])
    except json.JSONDecodeError as e: stop([f'{sys.argv[1]} is geen geldige JSON. Kijk rond regel {e.lineno}: vaak ontbreekt er een komma of een aanhalingsteken'])
    if not isinstance(a, dict): stop([f'{sys.argv[1]} moet beginnen met {{ en eindigen met }}, zoals in referentie/antwoorden-voorbeeld.json'])
    # Alles controleren voordat er iets geschreven wordt.
    al = [n for n in ('afspraak', 'afspraak.zip', 'geheim', 'LEES-MIJ.txt') if os.path.lexists(os.path.join(uit, n))]
    if al: stop([f'in {uit} staat al: {", ".join(al)}. Er wordt niets overschreven. Kies een andere, lege uitvoermap.',
                 'staat je pagina al live, houd dan je bestaande geheim.php op de server: daar staat je huidige beheersleutel in'])
    taal = a.get('taal', 'nl')
    if taal not in ('nl', 'en', 'es'): fouten.append('taal moet nl, en of es zijn'); taal = 'nl'
    tz = tekst_veld(a, 'tijdzone', standaard='Europe/Amsterdam'); tijdzone_check(tz)
    url = tekst_veld(a, 'pagina_url')
    if not re.fullmatch(r'https://[A-Za-z0-9.-]+\.[A-Za-z0-9-]+(:\d+)?(/[^\s?#]*)?', url): fouten.append('pagina_url moet met https:// beginnen, bijvoorbeeld https://afspraak.example.com/ met je eigen domein')
    if not url.endswith('/'): url += '/'
    naam, voornaam, email = (tekst_veld(a, k, verplicht=True) for k in ('naam', 'voornaam', 'email'))
    agenda_email = tekst_veld(a, 'agenda_email', standaard=email)
    if email and not email_ok(email): fouten.append('email is geen geldig e-mailadres')
    if agenda_email != email and not email_ok(agenda_email): fouten.append('agenda_email is geen geldig e-mailadres')
    accent = a.get('accent') or '#2F6F5E'; tekst = a.get('accent_tekst') or ''
    kleur = lambda k: isinstance(k, str) and re.fullmatch(r'#[0-9a-fA-F]{3}([0-9a-fA-F]{3})?', k)
    if not kleur(accent): fouten.append('accent moet een kleurcode zijn, bijvoorbeeld #2F6F5E'); accent = '#2F6F5E'
    if tekst and not kleur(tekst): fouten.append('accent_tekst moet een kleurcode zijn, bijvoorbeeld #FFFFFF'); tekst = ''
    if not tekst: tekst = '#FFFFFF' if contrast(accent, '#FFFFFF') >= contrast(accent, '#1D2826') else '#1D2826'
    if contrast(accent, tekst) < 4.5: let_op.append(f'De tekst op je knoppen is slecht leesbaar (contrast {contrast(accent, tekst):.1f}, minimaal 4,5). Kies een donkerder of lichtere accentkleur.')
    foto = link(a, 'foto', alleen_https=True); vergaderlink = link(a, 'vergaderlink')
    bedrijven = lijst(a, 'bedrijven') or [a.get('bedrijf') or {}]
    merken = {}
    for i, b in enumerate(bedrijven):
        w = f'bedrijf {i + 1}: '
        if not isinstance(b, dict): fouten.append(f'{w}klopt niet, zie referentie/antwoorden-voorbeeld.json'); b = {}
        bnaam = tekst_veld(b, 'naam', w, standaard=naam)
        sleutel = slug(tekst_veld(b, 'sleutel', w) or tekst_veld(b, 'naam', w)) or f'praktijk{i+1}'
        if sleutel in merken: fouten.append(f'{w}heeft dezelfde naam als een ander bedrijf. Geef het een eigen "sleutel".')
        contact = tekst_veld(b, 'contact', w, standaard=email)
        if contact != email and not email_ok(contact): fouten.append(f'{w}contact is geen geldig e-mailadres')
        merken[sleutel] = {'naam': bnaam, 'afzender_naam': tekst_veld(b, 'afzender_naam', w, standaard=naam),
            'contact': contact, 'site': link(b, 'site', w), 'privacy': link(b, 'privacy', w), 'voet': tekst_veld(b, 'voet', w, standaard=bnaam)}
        logo = link(b, 'logo', w, alleen_https=True)
        if logo: merken[sleutel]['logo'] = logo
        if not merken[sleutel]['privacy']: let_op.append(f'Bedrijf {bnaam}: er is geen link naar een privacyverklaring. Zet er een op je site (zie referentie 06) en vul hem in.')
    standaard_merk = next(iter(merken))
    # Een eigen subdomein is de standaard. Een losse zip op het adres van de website zelf zou de voorpagina overschrijven.
    kaal = lambda u: re.sub(r'^www\.', '', (re.match(r'https?://([^/:?#]+)', u) or [None, ''])[1].lower())
    host = kaal(url); eigen_adres = urllib.parse.urlsplit(url).path == '/' if host else True
    hoofdsite = bool(host) and (host in {kaal(m['site']) for m in merken.values()} or re.match(r'https://www\.', url, re.I) is not None)
    if hoofdsite and eigen_adres: fouten.append(f'pagina_url is het adres van de website zelf. Gebruik een eigen subdomein, bijvoorbeeld https://afspraak.{host}/')
    elif hoofdsite: let_op.append(f'De pagina komt in een map binnen je website. Dat is de uitzondering: ze deelt dan haar adres met de site, dus een lek in de site kan bij je afspraken. Kan het wel, kies dan een eigen subdomein, bijvoorbeeld https://afspraak.{host}/')
    elif eigen_adres and host.count('.') == 1: let_op.append(f'{host} is een heel domein en geen subdomein. Staat daar al een website, zet de pagina daar dan niet neer: de voorpagina wordt overschreven.')
    rooster = rooster_check(lijst(a, 'rooster')) or [{'dag': d, 'van': '09:00', 'tot': '17:00'} for d in (1, 2, 3, 4)]
    getallen = {'buffer_voor_min': (10, 0, 240), 'buffer_na_min': (10, 0, 240), 'min_aankondiging_uur': (12, 0, 720), 'horizon_dagen': (30, 1, 365), 'stap_min': (30, 5, 240)}
    standaard = {'rooster': rooster, **{k: getal(a, k, *v) for k, v in getallen.items()}}
    max_per_dag = None if 'max_per_dag' in a and a['max_per_dag'] is None else getal(a, 'max_per_dag', 4, 1, 100)
    ruwe_soorten = lijst(a, 'soorten'); soorten = []
    if not ruwe_soorten: fouten.append('er is nog geen afspraaktype (soorten)')
    gezien = set()
    for i, s in enumerate(ruwe_soorten):
        if not isinstance(s, dict): fouten.append(f'afspraaktype {i + 1} klopt niet, zie referentie/antwoorden-voorbeeld.json'); continue
        w = f'afspraaktype {s.get("naam") or i + 1}: '
        n = {'slug': slug(tekst_veld(s, 'slug', w) or tekst_veld(s, 'naam', w)), 'merk': tekst_veld(s, 'merk', w, standaard=standaard_merk), 'naam': tekst_veld(s, 'naam', w, verplicht=True)}
        if n['merk'] not in merken: fouten.append(f'{w}het bedrijf "{n["merk"]}" bestaat niet. Kies uit: {", ".join(merken)}')
        if len(n['slug']) < 2 or n['slug'] in gezien: fouten.append(f'{w}linknaam (slug) ontbreekt of is dubbel')
        gezien.add(n['slug'])
        if s.get('duur_min') in (None, ''): fouten.append(f'{w}duur_min ontbreekt (hoe lang duurt de afspraak, in minuten)')
        n['duur_min'] = getal(s, 'duur_min', 30, 5, 480, w)
        n['beschrijving'] = tekst_veld(s, 'beschrijving', w); n['tip'] = tekst_veld(s, 'tip', w)
        n['plekken'] = lijst(s, 'plekken', w) if s.get('plekken') is not None else ['online']
        if not n['plekken'] or any(p not in ('online', 'telefoon', 'locatie') for p in n['plekken']): fouten.append(f'{w}plekken moet een of meer zijn van online, telefoon en locatie'); n['plekken'] = ['online']
        n['adres'] = tekst_veld(s, 'adres', w)
        if 'locatie' in n['plekken'] and not n['adres']: fouten.append(f'{w}op locatie zonder adres')
        n['vragen'] = []; ids = set()
        for v in lijst(s, 'vragen', w):
            if not isinstance(v, dict) or not isinstance(v.get('label'), str) or not v['label'].strip(): fouten.append(f'{w}een vraag heeft geen label (de tekst van de vraag)'); continue
            soort = v.get('soort') or 'regel'
            if soort not in ('regel', 'tekst', 'telefoon', 'vinkje'): fouten.append(f'{w}de soort van vraag "{v["label"]}" moet regel, tekst, telefoon of vinkje zijn')
            vid = basis = slug(str(v.get('id') or '')) or slug(v['label']) or 'vraag'; nr = 2
            while vid in ids: vid = f'{basis}-{nr}'; nr += 1
            ids.add(vid); n['vragen'].append({'id': vid, 'label': v['label'].strip(), 'soort': soort, 'verplicht': v.get('verplicht') is True})
        # dezelfde grenzen als het beheerscherm, anders valt er bij de eerste keer bewaren iets weg
        if len(n['vragen']) > 8: fouten.append(f'{w}hooguit acht vragen, nu zijn het er {len(n["vragen"])}')
        for v in n['vragen']:
            if len(v['label']) > 240: fouten.append(f'{w}de vraag "{v["label"][:40]}..." is te lang (hooguit 240 tekens)')
        for k, hoog in (('naam', 80), ('beschrijving', 1500), ('tip', 600), ('adres', 160)):
            if len(n[k]) > hoog: fouten.append(f'{w}{k} is te lang: {len(n[k])} tekens, hooguit {hoog}')
        n['herinneringen'] = herinnering_check(s, 'herinneringen', w)
        if s.get('rooster') is not None: n['rooster'] = rooster_check(lijst(s, 'rooster', w), w)
        for k, v in getallen.items():
            if s.get(k) not in (None, ''): n[k] = getal(s, k, *v, w)
        for k in ('eerste_datum', 'laatste_datum'):
            if s.get(k):
                try: n[k] = datetime.datetime.strptime(str(s[k]), '%Y-%m-%d').strftime('%Y-%m-%d')
                except ValueError: fouten.append(f'{w}{k} klopt niet. Gebruik jjjj-mm-dd, bijvoorbeeld 2027-01-31')
        for k in ('verborgen', 'uit'): n[k] = s.get(k) is True
        nb = s.get('nabericht') or {}
        if not isinstance(nb, dict): fouten.append(f'{w}nabericht klopt niet, zie referentie/antwoorden-voorbeeld.json'); nb = {}
        if nb:
            n['nabericht'] = {'aan': nb.get('aan') is True, 'uren_na': getal(nb, 'uren_na', 2, 1, 72, w), 'onderwerp': tekst_veld(nb, 'onderwerp', w), 'tekst': tekst_veld(nb, 'tekst', w)}
            for k, hoog in (('onderwerp', 150), ('tekst', 3000)):
                if len(n['nabericht'][k]) > hoog: fouten.append(f'{w}{k} van het nabericht is te lang: {len(n["nabericht"][k])} tekens, hooguit {hoog}')
            if n['nabericht']['aan'] and not (n['nabericht']['onderwerp'] and n['nabericht']['tekst']): fouten.append(f'{w}het nabericht heeft een onderwerp en een tekst nodig')
        if 'online' in n['plekken'] and not vergaderlink: let_op.append(f'{n["naam"]}: online, maar er is geen vaste vergaderlink. Gasten krijgen dan geen link.')
        if not n['herinneringen']: let_op.append(f'{n["naam"]}: zonder herinnering komen mensen vaker niet opdagen.')
        soorten.append(n)
    if soorten and all(s['uit'] or s['verborgen'] for s in soorten): let_op.append('Geen enkel afspraaktype staat in de lijst (alles is verborgen of uit).')
    ical = tekst_veld(a, 'ical')
    if ical and not re.fullmatch(r'(https?|webcal)://\S+', ical): fouten.append('ical moet het geheime iCal-adres van je agenda zijn (https:// of webcal://)')
    smtp_host = tekst_veld(a, 'smtp_host'); poort = getal(a, 'smtp_poort', 465, 1, 65535)
    if smtp_host and not re.fullmatch(r'[A-Za-z0-9.-]+', smtp_host): fouten.append('smtp_host is alleen de naam van de mailserver, bijvoorbeeld smtp.example.com')
    if smtp_host and poort not in (465, 587): fouten.append('smtp_poort moet 465 of 587 zijn')
    if a.get('smtp_wachtwoord'): fouten.append('haal smtp_wachtwoord uit de antwoorden. Het mailwachtwoord hoort niet in de chat of in dit bestand: de gebruiker vult het zelf in geheim.php in.')
    data_pad = tekst_veld(a, 'data_pad'); geheim_pad = tekst_veld(a, 'geheim_pad')
    for k, v in (('data_pad', data_pad), ('geheim_pad', geheim_pad)):
        if v and not re.match(r'^(/|[A-Za-z]:[\\/])', v): fouten.append(f'{k} moet een volledig pad zijn dat met / begint')
    if geheim_pad and not geheim_pad.endswith('.php'): fouten.append('geheim_pad moet eindigen op geheim.php')
    instellingen = {
        'taal': taal, 'tijdzone': tz, 'pagina_url': url,
        'eigenaar': {'naam': naam, 'voornaam': voornaam, 'email': email, 'agenda_email': agenda_email},
        'afsluiting': tekst_veld(a, 'afsluiting'), 'foto': foto, 'over_mij': tekst_veld(a, 'over_mij'),
        'kleuren': {'accent': accent, 'accent_tekst': tekst},
        'vergaderlink': vergaderlink, 'vergader_naam': tekst_veld(a, 'vergader_naam', standaard='Zoom'),
        'geheim_pad': geheim_pad,
        'standaard_merk': standaard_merk, 'merken': merken,
        'herinneringen_standaard': herinnering_check(a, 'herinneringen_standaard'),
        'max_afspraken_per_dag': max_per_dag,
        'standaard': standaard,
        'soorten': soorten,
    }
    geheim = {'sleutel': secrets.token_urlsafe(30), 'ical': ical, 'data': data_pad,
              'smtp': {'host': smtp_host, 'poort': poort, 'beveiliging': 'tls' if poort == 587 else 'ssl',
                       'gebruiker': tekst_veld(a, 'smtp_gebruiker', standaard=email), 'wachtwoord': ''}}
    if fouten: stop(fouten)

    if any(re.search(r'(^|[@./])example\.(com|org|net)([/:]|$)', x) for x in [url, email, agenda_email] + [m['contact'] for m in merken.values()]):
        let_op.append('Er staat nog een voorbeeldadres (example.com) in. Zolang dat zo is, neemt de pagina geen boekingen aan.')
    if not ical: let_op.append('Er is geen agenda gekoppeld (ical). Dan kan iemand boeken op een moment waarop je al iets anders hebt.')
    if ical.startswith('http://'): let_op.append('Het agenda-adres begint met http://. De pagina haalt het via https op; controleer op de controlepagina of dat werkt.')
    if not smtp_host: let_op.append('Er is geen mailserver ingevuld. De pagina probeert dan PHP mail() van je hosting; mails komen dan vaker in de ongewenste mail.')
    else: let_op.append('Het mailwachtwoord is nog leeg. De gebruiker vult het zelf in geheim.php in, op de server, bij wachtwoord.')
    kop = ("<?php\n// Afsprakenpagina: INSTELLINGEN, gemaakt met scripts/maak.py uit de skill \"afsprakenpagina\" van Jens Kemna\n"
           "// (Praktijkwerkbank, praktijkwerkbank.nl). Uitleg per instelling: referentie/<taal>/03 in de skill. Geen wachtwoorden hier.\n"
           "// Afspraaktypes beheer je na de livegang in het beheerscherm (beheer/); 'soorten' hieronder is alleen de beginstand.\n"
           "if (!defined('AF_APP')) { http_response_code(404); exit; }\n\nreturn ")
    geheim_php = ("<?php\n// Afsprakenpagina: de geheime gegevens. Deel dit bestand met niemand en stop het nooit in een zip.\n"
                  "// sleutel = je beheersleutel. wachtwoord = het wachtwoord van je mailbox: vul dat zelf in tussen de aanhalingstekens.\n"
                  "// Staat er een ' of een \\ in je wachtwoord, zet daar dan een \\ voor.\n"
                  "if (!defined('AF_APP')) { http_response_code(404); exit; }\n\nreturn " + php(geheim) + ';\n')
    inst_php = kop + php(instellingen) + ';\n'

    doel = os.path.join(uit, 'afspraak'); os.makedirs(uit, exist_ok=True)
    shutil.copytree(SJABLOON, doel, ignore=shutil.ignore_patterns('data', 'geheim.php', '.DS_Store'))
    with open(os.path.join(doel, 'instellingen.php'), 'w', encoding='utf-8') as f: f.write(inst_php)
    apart = os.path.join(uit, 'geheim'); os.mkdir(apart, 0o700)
    with os.fdopen(os.open(os.path.join(apart, 'geheim.php'), os.O_WRONLY | os.O_CREAT | os.O_EXCL, 0o600), 'w', encoding='utf-8') as f: f.write(geheim_php)
    with zipfile.ZipFile(os.path.join(uit, 'afspraak.zip'), 'w', zipfile.ZIP_DEFLATED) as z:
        for map_, _, namen in sorted(os.walk(doel)):
            for n in sorted(namen): p = os.path.join(map_, n); z.write(p, os.path.relpath(p, doel if eigen_adres else uit))
    L = {
      'nl': ("Je afsprakenpagina", "Zet afspraak.zip in de webmap van {host}, pak hem daar uit en WIS DE ZIP daarna van de server. De pagina staat dan op {url}",
             "Upload geheim/geheim.php los, nooit in een zip, naar: {pad}", "de map van de pagina op de server, naast api.php",
             "Bewaar de beheersleutel uit geheim.php (achter 'sleutel') in je wachtwoordmanager en vul bij 'wachtwoord' zelf je mailwachtwoord in.",
             "Open {url}controle.php, vul de sleutel in en los op wat rood is. De planner is dan nog rood; daar staat de precieze cron-regel voor jouw server.",
             "Zet zelf in het beheer van je hosting de planner (cronjob) aan met die regel, elk kwartier. Open een kwartier later de controlepagina opnieuw.", "Beheer:", "LET OP (in het Nederlands, voor Claude):",
             "Maak zelf in het beheer van je hosting het subdomein {host}, met een eigen map naast die van je website."),
      'en': ("Your booking page", "Put afspraak.zip in the web folder of {host}, extract it there and then DELETE THE ZIP from the server. The page then opens at {url}",
             "Upload geheim/geheim.php separately, never in a zip, to: {pad}", "the folder of the page on the server, next to api.php",
             "Keep the admin key from geheim.php (after 'sleutel') in your password manager and fill in your email password yourself at 'wachtwoord'.",
             "Open {url}controle.php, enter the key and fix what is red. The scheduler is still red then; the exact cron command for your server is shown there.",
             "Set up the scheduler (cron job) yourself in your hosting control panel with that command, every 15 minutes. Open the check page again 15 minutes later.", "Admin:", "NOTES (in Dutch, for Claude):",
             "Create the subdomain {host} yourself in your hosting control panel, with its own folder next to the one of your website."),
      'es': ("Tu página de reservas", "Sube afspraak.zip a la carpeta web de {host}, extráelo ahí y después BORRA EL ZIP del servidor. La página se abre entonces en {url}",
             "Sube geheim/geheim.php aparte, nunca en un zip, a: {pad}", "la carpeta de la página en el servidor, junto a api.php",
             "Guarda la clave de administración de geheim.php (después de 'sleutel') en tu gestor de contraseñas y escribe tú la contraseña de tu correo en 'wachtwoord'.",
             "Abre {url}controle.php, introduce la clave y arregla lo que salga en rojo. El programador sigue entonces en rojo; ahí ves el comando de cron exacto para tu servidor.",
             "Configura tú el programador (cron job) en el panel de tu hosting con ese comando, cada 15 minutos. Vuelve a abrir la página de revisión un cuarto de hora después.", "Gestión:", "AVISOS (en neerlandés, para Claude):",
             "Crea tú el subdominio {host} en el panel de tu hosting, con una carpeta propia al lado de la de tu web."),
    }[taal]
    adres = urllib.parse.urlsplit(url).hostname
    stappen = ([L[9].format(host=adres)] if eigen_adres else []) + [L[1].format(url=url, host=adres), L[2].format(pad=geheim_pad or L[3]), L[4], L[5].format(url=url), L[6], f'{L[7]} {url}beheer/']
    leesmij = f"{L[0]}\n\n" + ''.join(f'{i}. {x}\n' for i, x in enumerate(stappen, 1))
    if let_op: leesmij += f"\n{L[8]}\n" + ''.join(f"- {x}\n" for x in let_op)
    with open(os.path.join(uit, 'LEES-MIJ.txt'), 'w', encoding='utf-8') as f: f.write(leesmij)
    print(leesmij)
    print(f"De beheersleutel wordt hier niet getoond. Hij staat achter 'sleutel' in {os.path.join(apart, 'geheim.php')}")

if __name__ == '__main__': main()
