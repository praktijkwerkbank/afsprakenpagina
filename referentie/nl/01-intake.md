# 01 De intake: de vragen, een voor een

Stel elke vraag apart en wacht op het antwoord. Vat na elke drie of vier vragen kort samen wat je hebt. Wat tussen haakjes staat, zeg je er alleen bij als de gebruiker twijfelt. Je eindigt met `antwoorden.json` (voorbeeld: `../antwoorden-voorbeeld.json`).

## Over jou en je praktijk

1. **Hoe heet je, en met welke voornaam onderteken je je mails?** (`naam`, `voornaam`)
2. **Hoe heet je praktijk, en wat is het adres van je website?** (`bedrijf.naam`, `bedrijf.site`)
3. **Op welk adres moet de afsprakenpagina komen?** Stel een eigen subdomein voor: `https://afspraak.<jouwsite>/`. (`pagina_url`; altijd met https:// en een / aan het eind.) Kan dat bij de host echt niet, dan is een map binnen de hoofdsite de uitzondering: `https://<jouwsite>/afspraak/`. Leg dan uit waarom dat minder goed is: de pagina deelt haar adres met de website, dus een lek in de site (bijvoorbeeld in een WordPress-plugin) kan bij de beheersleutel en de afspraken. Een andere mapnaam mag, maar dan heet de map op de server ook zo.
4. **Welk e-mailadres gebruik je voor je praktijk?** Daar komen antwoorden binnen en daar gaan de mails vandaan. (`email`) En **in welke agenda wil je de afspraken zien?** Meestal hetzelfde adres. (`agenda_email`: daar gaat bij elke boeking een uitnodiging heen.)
5. **Een zin over jezelf onder je naam op de pagina?** Bijvoorbeeld "Psycholoog in Utrecht". (`over_mij`)
6. **Heb je een foto van jezelf op je website?** Vraag om het adres van de foto (rechtsklik, "Afbeeldingsadres kopiëren"). Een vierkante foto werkt het best. Geen foto mag ook. (`foto`)
7. **Heb je een huiskleur?** Een kleurcode zoals #2F6F5E, of beschrijf hem en stel zelf een code voor. Alleen knoppen en de gekozen dag krijgen die kleur; de achtergrond blijft rustig licht. (`accent`; de tekstkleur op de knop kiest `maak.py` zelf.)
8. **In welke taal moet de pagina?** Nederlands, Engels of Spaans. (`taal`) En **in welke tijdzone werk je?** Meestal `Europe/Amsterdam`. (`tijdzone`)
9. **Hoe sluit je je mails af?** Standaard "Warme groet,". (`afsluiting`)

## Je afspraken

10. **Welke soorten afspraken wil je aanbieden?** Per soort: naam, hoe lang, en een of twee zinnen wat het is. Begin met een of twee; meer kan later in het beheerscherm. (`soorten`)
11. **Waar vinden ze plaats?** Videogesprek, telefonisch, of bij jou op locatie (dan het adres). Meer dan een mag, dan kiest de cliënt. (`plekken`: `online`, `telefoon`, `locatie`; `adres`)
12. **Gebruik je voor videogesprekken een vaste link?** Zoom (je persoonlijke vergaderruimte), Google Meet of Teams. Die link komt in elke bevestiging. (`vergaderlink`, `vergader_naam`)
13. **Wil je de cliënt iets vragen bij het boeken?** Bijvoorbeeld "Waar wil je het over hebben?". Naam en e-mail vraagt de pagina altijd. Geen medische of gevoelige gegevens vragen. Een vinkje voor akkoord kan ook (bijvoorbeeld "Ik ga akkoord met de voorwaarden"). (`vragen`: `label`, `soort` = regel, tekst, telefoon of vinkje, `verplicht`)
14. **Op welke dagen en tijden kunnen mensen boeken?** Bijvoorbeeld di en do 9 tot 17. (`rooster`: dag 0 = zondag, 1 = maandag ... 6 = zaterdag)

Noem daarna de standaarden en vraag alleen of ze goed zijn:
- herinnering **24 uur en 2 uur** vooraf (uitzetten kan, maar dan komen mensen vaker niet opdagen),
- 10 minuten pauze voor en na een afspraak,
- minstens 12 uur van tevoren boeken, hooguit 30 dagen vooruit,
- begintijden elk half uur, hooguit 4 afspraken per dag.

15. **Wil je na de afspraak automatisch een berichtje sturen?** Bijvoorbeeld een bedankje met een link. Zo ja: hoeveel uur erna, onderwerp en tekst. Schrijf de tekst samen, in de stem van de gebruiker. (`nabericht`)

## Agenda, mail en hosting

16. **Welke agenda gebruik je?** Google, Outlook of Apple. Help met het geheime iCal-adres volgens `04`. (`ical`) Zonder dit adres ziet de pagina je andere afspraken niet.
17. **Bij welke partij staat je website (je hosting)?** Bijvoorbeeld Hostinger, TransIP, one.com, Strato, IONOS. Dat bepaalt het stappenplan in `02`.
18. **Bij welke partij staat je mailbox?** Zoek met `04` de mailserver (`smtp_host`, `smtp_poort`). Vraag **niet** om het wachtwoord van de mailbox: dat hoort niet in de chat en niet in `antwoorden.json`. `maak.py` laat het veld leeg en de gebruiker vult het zelf in `geheim.php` in (stap 5 van `02`). Gmail en Google Workspace vragen een app-wachtwoord (zie `04`).
19. **Wil je meer dan een bedrijf op dezelfde agenda?** Alleen als de gebruiker er zelf over begint, of als je twee merken hoort. Per bedrijf: naam, website, contactadres, privacylink, voettekst. (`bedrijven`)
20. **Heb je een privacyverklaring op je site?** Zo ja, het adres. Zo nee: help er een alinea voor schrijven met `06`. (`bedrijf.privacy`)
