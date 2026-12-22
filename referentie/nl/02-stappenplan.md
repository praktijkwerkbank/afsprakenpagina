# 02 Het stappenplan: je afsprakenpagina live zetten

Voor iedereen te doen, ook als je nog nooit iets met hosting of bestanden uploaden hebt gedaan. Claude doet het meeste werk en zegt bij elke stap precies waar je klikt. Eén handeling per stap. Bij elke stap staat wat je ziet als het goed gaat, en wat je doet als het niet lukt.

**Totale tijd: 30 tot 60 minuten.** De meeste tijd zit in het opzoeken van je mailgegevens en het instellen van de planner.

## Wat heb je nodig

- [ ] **Hosting met PHP 8.** Dat is de plek waar je website staat. Bijna elke host heeft PHP 8. Weet je niet waar je site staat? Kijk in je mail naar facturen voor "hosting" of "webhosting".
- [ ] **Je inlog voor het beheer van je hosting** (bij Hostinger heet dat hPanel, bij andere hosts "control panel" of "mijn account").
- [ ] **Je agenda** (Google, Outlook of Apple), op een computer, niet op je telefoon.
- [ ] **Je mailgegevens**: het e-mailadres van je praktijk en het wachtwoord van die mailbox.
- [ ] **30 tot 60 minuten**, het liefst op een computer.

Werkt je site met WordPress, Wix of Squarespace? Bij WordPress kan het, want daar heb je gewone hosting. Bij Wix en Squarespace niet: daar kun je geen eigen PHP-bestanden plaatsen. Dan heb je een goedkoop hostingpakket nodig op een subdomein (bijvoorbeeld `afspraak.jouwsite.nl`); Claude helpt daarmee.

## De stappen

| # | Stap | Tijd |
|---|---|---|
| 1 | Vragen beantwoorden | 10 min |
| 2 | Claude maakt je pagina | 2 min |
| 3 | Inloggen bij je hosting | 2 min |
| 4 | De map uploaden | 5 min |
| 5 | De datamap veilig zetten | 5 min |
| 6 | Controlepagina, eerste keer | 3 min |
| 7 | De planner instellen (verplicht) | 5 min |
| 8 | Controlepagina, tweede keer (na een kwartier) | 2 min, plus 15 min wachten |
| 9 | Proefboeking | 5 min |
| 10 | De link op je site | 5 min |
| | **Totaal** | **ongeveer 45 minuten werk, plus een kwartier wachten** |

### Stap 1. Vragen beantwoorden (10 min)
Claude stelt de vragen een voor een (zie `01`). Houd je agenda en je mailbox erbij.
- **Goed:** Claude vat samen wat je pagina wordt en zegt dat hij hem gaat maken.
- **Lukt het niet:** weet je iets niet (bijvoorbeeld je mailserver), zeg dat gewoon. Claude zoekt het met je uit of laat het voorlopig leeg.

### Stap 2. Claude maakt je pagina (2 min)
Claude vult alles in en geeft je twee dingen: het zip-bestand `afspraak.zip` (de pagina, zonder geheimen) en een los bestand `geheim.php`. In `geheim.php` staan je **beheersleutel** en je geheime agenda-adres.
- **Doe nu:** open `geheim.php` op je computer met Kladblok (Windows) of Teksteditor (Mac). Kopieer wat achter `'sleutel' =>` tussen de aanhalingstekens staat naar je wachtwoordmanager. Met die sleutel kom je in je beheerscherm. Deel dit bestand met niemand en stop het nooit in een zip.
- **Goed:** je hebt allebei de bestanden op je computer en je sleutel is bewaard.
- **Lukt het niet:** kan Claude geen bestanden maken, dan krijg je de bestanden een voor een als tekst. Claude zegt per bestand hoe het heet.

### Stap 3. Inloggen bij je hosting (2 min)
Log in bij het beheer van je hosting en open het **bestandsbeheer** (File Manager).
- **Hostinger:** hPanel, kies je website bij "Websites", klik "Beheren" (Manage), links "Bestanden" en dan "Bestandsbeheer".
- **TransIP:** Control panel, "Webhosting", kies je domein, "Bestanden" of verbind met de bestandsbeheerder.
- **one.com:** Control panel, "Bestandsbeheer".
- **Strato:** Login, "Hosting", "Bestanden" of "Webspace Explorer".
- **IONOS:** "Hosting", "Webspace" (Webspace Explorer).
- **Een andere host:** zoek in het menu naar "Bestanden", "File Manager" of "Webspace".
- **Goed:** je ziet een lijst met mappen, waaronder een map `public_html` (soms `www`, `htdocs` of `httpdocs`). Dat is je **webmap**: alles daarin is via internet te zien.
- **Lukt het niet:** maak een schermafbeelding en laat hem aan Claude zien.

### Stap 4. De map uploaden (5 min)
Open je webmap (`public_html`). Klik "Uploaden" en kies `afspraak.zip`. Klik daarna met de rechtermuisknop op het zip-bestand en kies "Uitpakken" (Extract).

Doe daarna deze drie dingen, in deze volgorde:
1. **Wis `afspraak.zip`** uit `public_html` (rechtsklik, "Verwijderen"). Alles in je webmap kan iedereen downloaden die de naam raadt.
2. Open de map `afspraak` en upload daar het losse bestand `geheim.php`, naast `api.php`.
3. Klik met de rechtermuisknop op `geheim.php`, kies "Bewerken" en vul zelf het wachtwoord van je mailbox in bij `wachtwoord`, tussen de aanhalingstekens. Plak het niet in de chat. Staat er een `'` of een `\` in je wachtwoord, zet daar dan een `\` voor. Sla op.

- **Goed:** in je webmap staat nu een map `afspraak` met daarin onder andere `index.html`, `api.php` en een map `beheer`, en `afspraak.zip` staat er niet meer. Open in je browser `https://jouwsite.nl/afspraak/`: je ziet je pagina (er kan nog een melding staan, dat lossen we op bij stap 6 en 8).
- **Lukt het niet:**
  - Staan de bestanden in `afspraak/afspraak/`? Verplaats de binnenste map een niveau omhoog.
  - Kun je niet uitpakken? Pak het zip-bestand uit op je computer en upload de map `afspraak` als geheel.
  - Zie je "404"? Dan staat de map niet in de webmap. Controleer stap 3.
- **Route A, als Claude een koppeling met je hosting heeft:** dan zet Claude de bestanden zelf neer, een voor een. Claude gebruikt dan nooit "hele website vervangen".

### Stap 5. De datamap veilig zetten (5 min)
De boekingen (namen, e-mailadressen) komen in een **datamap**. Die hoort buiten je webmap, zodat niemand hem via internet kan openen.
- **Doe:** ga in het bestandsbeheer een niveau omhoog, naar de map waar `public_html` in staat. Zorg dat je echt uit `public_html` bent, ook als je pagina op een subdomein staat. Maak daar een nieuwe map `afspraak-data`. Claude vraagt je dan het volledige pad (je ziet het bovenaan het bestandsbeheer, bijvoorbeeld `/home/u123456789/domains/jouwsite.nl/afspraak-data`) en zegt je welke regel je in `geheim.php` op de server bij `data` neerzet (rechtsklik, "Bewerken").
- **Kan dat niet** (sommige hosts laten je niet buiten de webmap): sla deze stap over. De pagina maakt dan zelf een beschermde map `afspraak/data`. De controlepagina test of die echt dicht zit.
- **Goed:** bij stap 6 staat "Datamap" op groen.

### Stap 6. Controlepagina, eerste keer (3 min)
Open `https://jouwsite.nl/afspraak/controle.php`, vul je beheersleutel in, zet het vinkje "Stuur ook een testmail naar mezelf" en klik "Controleer".
- **Goed:** de meeste punten staan op groen en je krijgt binnen een paar minuten een testmail. **"Planner (cronjob)" staat nog op rood: dat is normaal**, die stel je in de volgende stap in.
- **Doe nu:** kopieer bij "Planner" de regel die begint met `php /` (de **cron-regel**) en ook de link met `token=` (de **cron-link**). Die heb je nodig in stap 7. Claude kan ze ook voor je overnemen als je een schermafbeelding laat zien.
- **Lukt het niet:** staan er andere punten op rood, los die eerst op, van boven naar beneden. Bij elk punt staat wat je moet doen. Komt de testmail niet aan, kijk dan bij ongewenste mail en daarna in `05`.

### Stap 7. De planner instellen (5 min, VERPLICHT)
De **planner** (hosts noemen het een **cronjob**) is een wekker die elk kwartier `cron.php` start. Die stuurt de herinneringen en de berichten na afloop. **Zonder planner gaat er geen enkele herinnering uit.**
- **Hostinger:** hPanel, je website, "Geavanceerd", "Cron Jobs". Kies "Aangepast" (Custom) en plak bij opdracht de cron-regel uit stap 6, met `/usr/bin/` ervoor: `/usr/bin/php /home/.../public_html/afspraak/cron.php`. Bij tijd: elke 15 minuten (minuut `*/15`, de rest `*`). Opslaan.
- **TransIP, one.com, Strato, IONOS:** zoek in het beheer naar "Cronjobs" of "Geplande taken". Kun je daar een opdracht invullen, plak dan de cron-regel. Kun je alleen een webadres invullen, plak dan de cron-link.
- **Geen cronjobs bij je host:** maak een gratis account bij **cron-job.org**, maak een "cronjob" met de cron-link uit stap 6 en kies "elke 15 minuten".
- **Goed:** je host of cron-job.org toont de planner in de lijst, met "elke 15 minuten".
- **Lukt het niet:** maak een schermafbeelding van het scherm voor cronjobs en laat hem aan Claude zien.

### Stap 8. Controlepagina, tweede keer (2 min, na een kwartier)
Wacht een kwartier, open `controle.php` opnieuw en klik "Controleer".
- **Goed:** alles staat op groen, ook "Planner (cronjob)": "Draaide ... minuten geleden" (oranje mag, als je weet wat het betekent). Pas nu is de installatie af.
- **Lukt het niet:** staat de planner na 20 minuten nog op rood? Kijk bij je cronjob of er een foutmelding is (Hostinger: "Uitvoer bekijken") en laat die aan Claude zien. Controleer ook of je de cron-regel helemaal hebt overgenomen.

### Stap 9. Proefboeking (5 min)
Open `https://jouwsite.nl/afspraak/` en boek een afspraak met je eigen e-mailadres. Zet `TEST ` voor je naam (bijvoorbeeld "TEST Anouk"), dan gaat er geen bericht na afloop uit.
- **Goed, dit zie je:**
  1. Op de pagina: "Je afspraak staat".
  2. In je mailbox: een bevestiging met je afspraak, een knop voor het videogesprek (of het adres) en een bijlage met de uitnodiging.
  3. In je agenda: de afspraak, binnen een paar minuten (via de uitnodiging naar je agenda-adres).
  4. In het beheerscherm (`/afspraak/beheer/`): de afspraak, met bij "Mails" de bevestiging en de geplande herinneringen.
- Annuleer daarna via de link in de mail. **Goed:** je krijgt een annuleringsmail en de afspraak verdwijnt uit je agenda.
- **Lukt het niet:** zie `05`.

### Stap 10. De link op je site (5 min)
Zet een knop op je website naar `https://jouwsite.nl/afspraak/` (of naar een soort afspraak: `.../afspraak/?s=kennismaking`). Claude schrijft een knoptekst en een zin voor je site, je mails en je bio.

**Klaar.** Nieuwe soorten afspraken, andere tijden en de herinneringen regel je voortaan in het beheerscherm.
