# 03 De instellingen uitgelegd

Er zijn twee bestanden met instellingen. `maak.py` vult ze in, behalve het wachtwoord van je mailbox: dat zet je zelf in `geheim.php` op de server (stap 5 van `02`); later pas je ze aan in het bestandsbeheer van je hosting (rechtsklik, "Bewerken") of laat je Claude een nieuwe versie maken.

## instellingen.php (geen geheimen)

| Instelling | Wat het doet |
|---|---|
| `taal` | `nl`, `en` of `es`: de taal van de pagina, de mails en het beheerscherm. |
| `tijdzone` | Jouw tijdzone, bijvoorbeeld `Europe/Amsterdam`. Gasten in een andere tijdzone zien de tijden in hun eigen tijd. |
| `pagina_url` | Het volledige adres van de pagina, met `/` aan het eind. Staat in elke mail. |
| `eigenaar` | Je naam, je voornaam (onder elke mail), je e-mailadres (afzender) en je agenda-adres (daar gaat bij elke boeking een uitnodiging heen). |
| `afsluiting` | De groet boven je naam. Leeg = "Warme groet," (Engels "Warm regards,", Spaans "Un abrazo,"). |
| `foto` | Adres (https) van een vierkante foto. Rond getoond op de pagina en onder elke mail. Leeg = geen foto. |
| `over_mij` | Een zin onder je naam op de pagina. |
| `kleuren` | **Alleen je accentkleur**: `accent` voor de knoppen en de gekozen dag, `accent_tekst` voor de tekst op die knoppen (wit bij een donkere kleur, donker bij een lichte). De achtergrond blijft een rustige, koele lichte tint met witte vlakken; die verander je niet in de instellingen. Zet hier je eigen huiskleur neer. |
| `vergaderlink`, `vergader_naam` | Je vaste link voor videogesprekken (Zoom, Google Meet, Teams) en hoe hij heet op de pagina. |
| `geheim_pad` | Waar `geheim.php` op de server staat, bijvoorbeeld `/home/gebruiker/geheim.php`. Leeg = in de map van de pagina, naast `lib.php`. Dit blijft staan als je de pagina bijwerkt. |
| `merken`, `standaard_merk` | Je bedrijf of bedrijven. Per bedrijf: naam, afzendernaam, contactadres, website, privacylink, voettekst. Heb je er een, dan zie je hier verder niets van. Met twee of meer kies je per afspraaktype het bedrijf, en de lijst van een tweede bedrijf open je met `?m=<sleutel>`. |
| `herinneringen_standaard` | Herinneringen voor elk afspraaktype: standaard 24 en 2 uur vooraf. |
| `max_afspraken_per_dag` | Hooguit zoveel afspraken per dag, over alle soorten samen. `null` = geen maximum. |
| `standaard` | Je vaste werktijden (`rooster`), pauze voor en na (`buffer_voor_min`, `buffer_na_min`), minimaal vooraf (`min_aankondiging_uur`), hoe ver vooruit (`horizon_dagen`) en hoe vaak een begintijd (`stap_min`). Elk afspraaktype kan dit overschrijven. |
| `soorten` | De beginstand van je afspraaktypes. Na de eerste wijziging in het beheerscherm gelden die van het beheerscherm (ze staan dan in `soorten.json` in de datamap). |

### Extra, alleen als je het nodig hebt (sinds 1.1)

Deze twee staan niet in het bestand en hoeven er ook niet in. Zet je ze er niet bij, dan gelden de standaardwaarden.

| Instelling | Wat het doet |
|---|---|
| `'logo' => 'https://...'` in een bedrijf onder `merken` | Je logo boven elke mail, 150 pixels breed. Zonder logo staat daar de naam van je bedrijf met een stip in je accentkleur. |
| `'remmen' => [...]` | De remmen tegen misbruik: `per_email_per_dag` (3), `per_verbinding_per_dag` (8), `gasten_per_uur` (30) en `gasten_per_dag` (80). Boven die aantallen krijgt een gast de vraag om je te mailen. Alleen ophogen als je echt zoveel boekingen op een dag verwacht. Wat je zelf inplant in het beheerscherm telt niet mee. Zit je site achter Cloudflare of een andere tussenlaag, dan kan elke bezoeker voor de pagina hetzelfde adres hebben en geldt `per_verbinding_per_dag` voor alle gasten samen. De controlepagina waarschuwt daarvoor. Vraag je host dan om het echte bezoekersadres door te geven, of zet dit getal gelijk aan `gasten_per_dag`. Dat tweede helpt alleen voor het boeken: de rem op foute beheersleutels geldt dan ook voor iedereen samen, dus een vreemde kan jou een kwartier buitensluiten (zie `05`, punt 4). |

Pauzes vallen over elkaar: tussen twee afspraken zit de grootste van de twee pauzes, niet de som. Met 10 minuten voor en 10 minuten na zit er dus 10 minuten tussen twee afspraken.

## geheim.php (deel dit met niemand)

| Instelling | Wat het doet |
|---|---|
| `sleutel` | Je beheersleutel: minstens 24 willekeurige tekens, korter werkt niet. Hiermee open je het beheerscherm en de controlepagina. |
| `ical` | Het geheime iCal-adres van je agenda (zie `04`). Leeg = de pagina kijkt niet in je agenda. |
| `data` | Het volledige pad naar je datamap buiten de webmap. Leeg = de beschermde map `data` in de map van de pagina. |
| `smtp` | Je mailserver: `host`, `poort` (465 of 587), `beveiliging` (`ssl` bij 465, `tls` bij 587), `gebruiker` (meestal je volledige e-mailadres) en `wachtwoord`. Leeg = de pagina gebruikt PHP mail() van je host; dat werkt soms, maar mails komen dan vaker in de ongewenste mail. |

Liefst zet je `geheim.php` ook buiten je webmap. Vul dan in `instellingen.php` bij `geheim_pad` het volledige pad in. `maak.py` doet dat voor je als je `geheim_pad` in de antwoorden zet. Tot en met versie 1.2.2 stond dit pad bovenaan `lib.php` (`AF_GEHEIM_PAD`); `lib.php` wordt bij een update vervangen, dus neem je pad eerst over.

## Teksten aanpassen

Alle teksten van de pagina en de mails staan in de code (Nederlands) en in `teksten.php` (Engels en Spaans). Wil je in het Engels of Spaans iets anders zeggen, verander dan de vertaling rechts in `teksten.php`, nooit de Nederlandse zin links. In het Nederlands: vraag Claude de zin in de code aan te passen.
