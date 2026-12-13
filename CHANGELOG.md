# Changelog

## 1.2.2 (13 december 2026)

- Nieuw: `BOUWPAKKET.md` (nl, en, es) over wat de skill is, dat hij komt zoals hij is en wie waarvoor verantwoordelijk is, en `SECURITY.md`. Claude vat dat samen en vraagt je te bevestigen voordat hij bouwt.
- `LICENSE`: naam en logo vallen uitdrukkelijk niet onder de licenties.
- De afsprakenpagina zelf is niet gewijzigd.

## 1.2.1 (6 december 2026)

- Alleen `SKILL.md`: Claude stelt nu voor om het beheer van je hosting, je agenda en je mailbox in zijn eigen browser te openen, zodat hij het klikwerk doet terwijl jij meekijkt. Inloggen en wachtwoorden blijven van jou. De bestanden van de afsprakenpagina zelf zijn niet gewijzigd.

## 1.2.0 (6 december 2026)

- **De agenda in je eigen site.** Nieuw bestand `insluiten.js`: een regel code zet de agenda op een pagina van je eigen site (WordPress, eigen site) en het kader groeit mee met de inhoud. Voor Wix, Squarespace en Jimdo is er het adres met `?in=1` voor een kader met vaste hoogte. In beide gevallen vallen de eigen kop en achtergrond weg. Uitleg in drie talen: `referentie/<taal>/07`.
- Bestaande installaties: vervang `afspraak.js`, `afspraak.css` en `index.html` en zet `insluiten.js` erbij. Instellingen en boekingen blijven staan.
- `maak.py` verwees bij een ontbrekende privacylink naar referentie 07; dat is 06.

## 1.1.0 (25 november 2026)

Bijgewerkt met alles wat de eigen afsprakenpagina van Jens Kemna sinds 22 november heeft geleerd (twee onafhankelijke audits en drie dagen echt gebruik). Bestaande installaties kunnen de bestanden van `afspraak/` vervangen; `instellingen.php`, `geheim.php` en de datamap blijven zoals ze zijn. Heb je zelf teksten aangepast in `teksten.php`, zet die dan terug in het nieuwe bestand.

- **Remmen tegen misbruik.** Elke boeking stuurt mail vanaf jouw adres, dus niemand mag dat eindeloos uitlokken: 3 boekingen per e-mailadres per dag (afgezegde tellen mee, Gmail-varianten gelden als een adres), 10 per tien minuten en 8 per dag per verbinding (IPv6 per blok), en 30 per uur of 80 per dag voor alle gasten samen. Bij die laatste rem krijg je een mail (hooguit een per uur) en een melding in het beheerscherm. Aan te passen met `remmen` in `instellingen.php`.
- **Verzetten door een gast** kan 3 keer per dag en 6 keer in totaal per afspraak, en niet naar het moment dat er al staat.
- **De bewaarde agenda werkt nu echt.** In 1.0 paste de bewaarde stand nooit bij de volgende vraag, dus elke bezoeker haalde de agenda opnieuw op. Nu wordt de agenda ruim en op hele dagen bewaard: tijden tonen gaat veel sneller, en is je agenda even onbereikbaar, dan blijft boeken tot zes uur mogelijk op de laatste stand. Bij boeken en verzetten wordt de agenda eerst zelf gelezen (hooguit eens per 15 seconden).
- **Pauzes vallen over elkaar.** Tussen twee afspraken zit de grootste van de twee pauzes, niet de som.
- **Nieuw mailontwerp**: de naam van je bedrijf (of je logo) bovenaan, een kop, de afspraak als kaart met een datumtegel in je accentkleur, knoppen die ook in Outlook een knop blijven, een eigen knop om te verzetten of annuleren, je groet met ronde foto en naam, en onderaan je contactadres en privacylink. Geen letters of beelden van buitenaf. De mail aan jezelf is een overzichtelijke tabel.
- **De persoonlijke code verdwijnt uit de adresbalk** (`?b=` wordt `?mijn=1`), zodat hij niet in statistieken of als verwijzer uitlekt.
- **Veiliger**: strengere controle van het e-mailadres, een naam met aanhalingstekens breekt de uitnodiging niet meer, en een bestand wordt nooit leeg geschreven als het coderen mislukt.
- Tests: 205 in drie talen (was 137). Nieuw in de uitleg: `03` (logo, remmen, pauzes) en `05` punt 6 en 7.

## 1.0.0 (22 november 2026)

- Eerste versie, gebaseerd op de eigen afsprakenpagina van Jens Kemna (live sinds 12 november 2026), algemeen gemaakt voor elke praktijk.
- Boekingspagina, beheerscherm (afspraken, afspraaktypes maken en bewerken, mails gepland en verstuurd met voorbeeld, iemand inplannen, niet gekomen), controlepagina met groen, oranje en rood per punt.
- Herinneringen standaard 24 uur en 2 uur vooraf, uit te zetten per type met een waarschuwing; bericht na afloop; de planner (cronjob) schrijft een tijdstempel en de controlepagina en het beheerscherm waarschuwen als hij niet draait. Cron-link met eigen token voor hosts zonder cronjobs (cron-job.org).
- Drie talen (Nederlands, Engels, Spaans) voor de pagina, de mails, het beheerscherm en de controlepagina; data via IntlDateFormatter met een eigen terugval.
- Mail via de eigen mailserver (SMTP op 465 of 587), met PHP mail() als terugval en lokaal als bestand.
- Een of meer bedrijven op dezelfde agenda.
- Neutrale, koele lichte achtergrond met witte vlakken; alleen de accentkleur komt uit de instellingen.
- `scripts/maak.py` (antwoorden naar een kant-en-klare map, met controles, leesbare knopkleur en een nieuwe beheersleutel), `scripts/test.php` (137 tests in drie talen), `scripts/sleutels.py` (controle op ontbrekende vertalingen).
- Stappenplan per taal voor wie nog nooit hosting gebruikte: wat heb je nodig, negen stappen met tijden, twee routes (Claude zet het live of zelf uploaden), proefboeking, en "als het niet werkt".
