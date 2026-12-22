# 02 Het stappenplan: je afsprakenpagina live zetten

Voor iedereen te doen, ook als je nog nooit iets met hosting of bestanden uploaden hebt gedaan. Claude doet het voorbereidende werk en zegt bij elke stap precies waar je klikt. In het beheer van je hosting klik je zelf. Eén handeling per stap. Bij elke stap staat wat je ziet als het goed gaat, en wat je doet als het niet lukt.

**Totale tijd: 30 tot 60 minuten.** De meeste tijd zit in het opzoeken van je mailgegevens en het instellen van de planner.

## Wat heb je nodig

- [ ] **Hosting met PHP 8.** Dat is de plek waar je website staat. Bijna elke host heeft PHP 8. Weet je niet waar je site staat? Kijk in je mail naar facturen voor "hosting" of "webhosting".
- [ ] **Je inlog voor het beheer van je hosting** (bij Hostinger heet dat hPanel, bij andere hosts "control panel" of "mijn account").
- [ ] **Je agenda** (Google, Outlook of Apple), op een computer, niet op je telefoon.
- [ ] **Je mailgegevens**: het e-mailadres van je praktijk en het wachtwoord van die mailbox. Dat wachtwoord vul je straks zelf in een bestand op je server in (stap 5). Het gaat nooit door de chat.
- [ ] **30 tot 60 minuten**, het liefst op een computer.

Werkt je site met WordPress, Wix of Squarespace? Bij WordPress kan het, want daar heb je gewone hosting. Bij Wix en Squarespace niet: daar kun je geen eigen PHP-bestanden plaatsen. Dan heb je een goedkoop hostingpakket nodig waar het subdomein (bijvoorbeeld `afspraak.jouwsite.nl`) naartoe wijst; Claude helpt daarmee.

In dit stappenplan staat `afspraak.jouwsite.nl` voor het adres van jouw pagina. Lees daar je eigen adres.

## De stappen

| # | Stap | Tijd |
|---|---|---|
| 1 | Vragen beantwoorden | 10 min |
| 2 | Claude maakt je pagina | 2 min |
| 3 | Inloggen bij je hosting | 2 min |
| 4 | Een subdomein maken | 5 min |
| 5 | De bestanden uploaden | 5 min |
| 6 | De datamap veilig zetten | 5 min |
| 7 | Controlepagina, eerste keer | 3 min |
| 8 | De planner instellen (verplicht) | 5 min |
| 9 | Controlepagina, tweede keer (na een kwartier) | 2 min, plus 15 min wachten |
| 10 | Proefboeking | 5 min |
| 11 | De link op je site | 5 min |
| | **Totaal** | **ongeveer 50 minuten werk, plus een kwartier wachten** |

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
Log zelf in bij het beheer van je hosting. Claude klikt hier niet mee en vraagt niet om je inlog: jij klikt, Claude zegt waar. Zoek daarna het **bestandsbeheer** (File Manager) op, want dat heb je in stap 5 nodig.
- **Hostinger:** hPanel, kies je website bij "Websites", klik "Beheren" (Manage), links "Bestanden" en dan "Bestandsbeheer".
- **TransIP:** Control panel, "Webhosting", kies je domein, "Bestanden" of verbind met de bestandsbeheerder.
- **one.com:** Control panel, "Bestandsbeheer".
- **Strato:** Login, "Hosting", "Bestanden" of "Webspace Explorer".
- **IONOS:** "Hosting", "Webspace" (Webspace Explorer).
- **Een andere host:** zoek in het menu naar "Bestanden", "File Manager" of "Webspace".
- **Goed:** je ziet een lijst met mappen, waaronder een map `public_html` (soms `www`, `htdocs` of `httpdocs`). Dat is de **webmap** van je website: alles daarin is via internet te zien. Hier zet je straks niets in, want je afsprakenpagina krijgt een eigen map.
- **Lukt het niet:** maak een schermafbeelding en laat hem aan Claude zien.

### Stap 4. Een subdomein maken (5 min)
Je pagina krijgt een eigen adres, bijvoorbeeld `afspraak.jouwsite.nl`, met een eigen map naast je website. Zo blijft je website heel, en kan een lek in je website niet via hetzelfde adres bij je afspraken. Maak eerst een backup van je website, als je host dat niet al elke dag doet.
- **Hostinger:** "Websites", "Create site" (Site maken), kies "PHP/HTML website", vul als domein `afspraak.jouwsite.nl` in en kies "Start empty" (Leeg beginnen). Je subdomein staat dan als eigen website in de lijst, met een eigen map. Liever niet via "Add subdomain" (Subdomein toevoegen), want dan komt de map binnen die van je website. Kan "Create site" niet in jouw pakket, dan mag het wel zo.
- **TransIP:** je webhostingpakket, "Site", "Domeinen & SSL", "Website toevoegen", kies je domein, "Gebruik een subdomein" en laat de voorgestelde map staan (in `subsites`).
- **Een host met cPanel:** "Domains" (Domeinen), "Create a New Domain", vul `afspraak.jouwsite.nl` in en zet het vinkje bij "Share document root" uit. Laat de voorgestelde map staan.
- **one.com, Strato, IONOS of een andere host:** zoek in het menu naar "Subdomeinen" of "Domeinen", maak `afspraak` aan en geef het een eigen, nieuwe map.
- **DNS:** meestal regelt je host dit vanzelf. Staat je DNS bij een andere partij, dan voeg je daar zelf een record toe, alleen voor `afspraak`, met de waarde die je host geeft. Staat er al een record met die naam en een andere waarde, stop dan en vraag het eerst. Verander nooit iets aan de andere records, want daar hangt je mail aan.
- **Goed:** open `https://afspraak.jouwsite.nl/`. Je ziet een lege pagina of een welkomstpagina van je host, met een slotje in de adresbalk. Dat kan een paar minuten duren, soms een dag.
- **Lukt het niet:**
  - Geen slotje? Zoek in het beheer naar "SSL" en zet het aan voor het subdomein.
  - Komt de map van je subdomein toch binnen `public_html` te staan? Dat mag, het adres is dan nog steeds apart. Zet de datamap van stap 6 er dan wel buiten.
  - **Uitzondering:** kan je host helemaal geen subdomein maken, dan mag de pagina in een map binnen je website: `https://jouwsite.nl/afspraak/`. Dat is minder goed: ze deelt dan haar adres met je site, dus een lek in je site (bijvoorbeeld in een WordPress-plugin) kan bij je beheersleutel en je afspraken. Zeg het tegen Claude, dan maakt hij de bestanden opnieuw voor dat adres.

### Stap 5. De bestanden uploaden (5 min)
Open in het bestandsbeheer de webmap van je **subdomein**. Bij Hostinger kies je bij "Websites" de website `afspraak.jouwsite.nl` en open je daar `public_html`. Bij andere hosts is het de map die je in stap 4 koos. Kijk goed of je niet in de map van je gewone website staat: in de zip zit een `index.html`, en die zou je voorpagina vervangen. Staat er al een welkomstbestand van je host (zoals `default.php` of `index.php`), wis dat dan.

Klik "Uploaden" en kies `afspraak.zip`. Klik daarna met de rechtermuisknop op het zip-bestand en kies "Uitpakken" (Extract), in deze map zelf.

Doe daarna deze drie dingen, in deze volgorde:
1. **Wis `afspraak.zip`** (rechtsklik, "Verwijderen"). Alles in een webmap kan iedereen downloaden die de naam raadt.
2. Upload in dezelfde map het losse bestand `geheim.php`, naast `api.php`.
3. Vul zelf het wachtwoord van je mailbox in. Klik met de rechtermuisknop op `geheim.php` en kies "Bewerken". Zoek het woord `wachtwoord`, bijna onderaan. Daarachter staan twee aanhalingstekens met niets ertussen: `'wachtwoord' => ''`. Typ je wachtwoord ertussen en sla op. Plak het niet in de chat en maak geen schermafbeelding van dit bestand. Staat er een `'` of een `\` in je wachtwoord, zet daar dan een `\` voor. Gebruik je Gmail, dan heb je een app-wachtwoord nodig (zie `04`).

- **Goed:** in de map staan nu onder andere `index.html`, `api.php`, `geheim.php` en een map `beheer`, en `afspraak.zip` staat er niet meer. Open in je browser `https://afspraak.jouwsite.nl/`: je ziet je pagina (er kan nog een melding staan, dat lossen we op bij stap 7 en 9).
- **Lukt het niet:**
  - Staan de bestanden een map te diep? Verplaats ze naar de webmap van je subdomein.
  - Kun je niet uitpakken? Pak het zip-bestand uit op je computer en upload alle bestanden en mappen die erin zitten.
  - Zie je "404" of nog de welkomstpagina? Dan staan de bestanden in een andere map. Controleer stap 4.
  - Ben je je wachtwoord vergeten in te vullen? Dan staat "Mail" bij stap 7 op rood, met de uitleg erbij.
- **Koos je de uitzondering** (een map binnen je website)? Pak de zip dan uit in de webmap van je website. Er komt een map `afspraak` bij, en `geheim.php` gaat in die map. Lees in de volgende stappen `jouwsite.nl/afspraak/` waar `afspraak.jouwsite.nl/` staat.
- **Wil je liever dat Claude uploadt?** Dat kan, als jij daarvoor kiest. Het veiligst is een apart FTP- of SFTP-account dat alleen bij de map van deze pagina kan. Het wachtwoord daarvan vul je in het programma zelf in, niet in de chat. Een koppeling met je hosting (bijvoorbeeld die van Hostinger) kan ook bij je website en de rest van je hosting; Claude zegt dat eerst en wacht op je ja. Claude zet de bestanden dan een voor een neer en gebruikt nooit "hele website vervangen". Het subdomein, je DNS, je mailwachtwoord en de planner blijf je zelf doen.

### Stap 6. De datamap veilig zetten (5 min)
De boekingen (namen, e-mailadressen) komen in een **datamap**. Die hoort buiten je webmap, zodat niemand hem via internet kan openen.
- **Doe:** ga in het bestandsbeheer een niveau omhoog vanuit de webmap van je subdomein. Staat er in het pad bovenaan nog ergens `public_html`, ga dan nog verder omhoog tot dat woord weg is. Maak daar een nieuwe map `afspraak-data`. Claude vraagt je dan het volledige pad (je ziet het bovenaan het bestandsbeheer, bijvoorbeeld `/home/u123456789/domains/afspraak.jouwsite.nl/afspraak-data`) en zegt je welke regel je zelf in `geheim.php` op de server bij `data` neerzet (rechtsklik, "Bewerken").
- **Kan dat niet** (sommige hosts laten je niet buiten de webmap): sla deze stap over. De pagina maakt dan zelf een beschermde map `data`, naast `api.php`. De controlepagina test of die echt dicht zit.
- **Goed:** bij stap 7 staat "Datamap" op groen.

### Stap 7. Controlepagina, eerste keer (3 min)
Open `https://afspraak.jouwsite.nl/controle.php`, vul je beheersleutel in, zet het vinkje "Stuur ook een testmail naar mezelf" en klik "Controleer".
- **Goed:** de meeste punten staan op groen en je krijgt binnen een paar minuten een testmail. **"Planner (cronjob)" staat nog op rood: dat is normaal**, die stel je in de volgende stap in.
- **Doe nu:** kopieer bij "Planner" de regel die begint met `php /` (de **cron-regel**) en ook de link met `token=` (de **cron-link**). Die heb je nodig in stap 8. Claude kan ze ook voor je overnemen als je een schermafbeelding laat zien.
- **Lukt het niet:** staan er andere punten op rood, los die eerst op, van boven naar beneden. Bij elk punt staat wat je moet doen. Komt de testmail niet aan, kijk dan bij ongewenste mail en daarna in `05`.

### Stap 8. De planner instellen (5 min, VERPLICHT)
De **planner** (hosts noemen het een **cronjob**) is een wekker die elk kwartier `cron.php` start. Die stuurt de herinneringen en de berichten na afloop. **Zonder planner gaat er geen enkele herinnering uit.** Je zet hem zelf aan in het beheer van je hosting; Claude zegt waar je klikt.
- **Hostinger:** hPanel, de website van je subdomein, "Geavanceerd", "Cron Jobs". Kies "Aangepast" (Custom) en plak bij opdracht de cron-regel uit stap 7, met `/usr/bin/` ervoor: `/usr/bin/php /home/.../cron.php`. Bij tijd: elke 15 minuten (minuut `*/15`, de rest `*`). Opslaan.
- **TransIP, one.com, Strato, IONOS:** zoek in het beheer naar "Cronjobs" of "Geplande taken". Kun je daar een opdracht invullen, plak dan de cron-regel. Kun je alleen een webadres invullen, plak dan de cron-link.
- **Geen cronjobs bij je host:** maak een gratis account bij **cron-job.org**, maak een "cronjob" met de cron-link uit stap 7 en kies "elke 15 minuten".
- **Goed:** je host of cron-job.org toont de planner in de lijst, met "elke 15 minuten".
- **Lukt het niet:** maak een schermafbeelding van het scherm voor cronjobs en laat hem aan Claude zien.

### Stap 9. Controlepagina, tweede keer (2 min, na een kwartier)
Wacht een kwartier, open `controle.php` opnieuw en klik "Controleer".
- **Goed:** alles staat op groen, ook "Planner (cronjob)": "Draaide ... minuten geleden" (oranje mag, als je weet wat het betekent). Pas nu is de installatie af.
- **Lukt het niet:** staat de planner na 20 minuten nog op rood? Kijk bij je cronjob of er een foutmelding is (Hostinger: "Uitvoer bekijken") en laat die aan Claude zien. Controleer ook of je de cron-regel helemaal hebt overgenomen.

### Stap 10. Proefboeking (5 min)
Open `https://afspraak.jouwsite.nl/` en boek een afspraak met je eigen e-mailadres. Zet `TEST ` voor je naam (bijvoorbeeld "TEST Anouk"), dan gaat er geen bericht na afloop uit.
- **Goed, dit zie je:**
  1. Op de pagina: "Je afspraak staat".
  2. In je mailbox: een bevestiging met je afspraak, een knop voor het videogesprek (of het adres) en een bijlage met de uitnodiging.
  3. In je agenda: de afspraak, binnen een paar minuten (via de uitnodiging naar je agenda-adres).
  4. In het beheerscherm (`https://afspraak.jouwsite.nl/beheer/`): de afspraak, met bij "Mails" de bevestiging en de geplande herinneringen.
- Annuleer daarna via de link in de mail. **Goed:** je krijgt een annuleringsmail en de afspraak verdwijnt uit je agenda.
- **Lukt het niet:** zie `05`.

### Stap 11. De link op je site (5 min)
Zet een knop op je website naar `https://afspraak.jouwsite.nl/` (of naar een soort afspraak: `https://afspraak.jouwsite.nl/?s=kennismaking`). Claude schrijft een knoptekst en een zin voor je site, je mails en je bio.

**Klaar.** Nieuwe soorten afspraken, andere tijden en de herinneringen regel je voortaan in het beheerscherm.
