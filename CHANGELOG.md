# Changelog

## 1.2.7 (1 januari 2027)
- Een regel commentaar bovenaan `sjabloon/afspraak/lib.php` is weg. Aan de werking verandert niets.

## 1.2.6 (29 december 2026)

**Heb je de pagina al live?** Vervang `api.php` en `lib.php`; de volgorde maakt niet uit. `instellingen.php`, `geheim.php` en je datamap blijven staan. Kom je van 1.2.4 of ouder, lees dan ook wat er onder 1.2.5 staat.

- **Verzetten haalt alleen nog de eigen afspraak uit je agenda.** Stond er in je agenda een andere afspraak op precies hetzelfde moment als de afspraak die verzet werd, dan verdween die bij het verzetten ook uit beeld en kon de gast een tijd kiezen die ermee overlapt. Nu herkent de pagina de eigen afspraak aan de uitnodiging in je agenda. Staat die uitnodiging niet in je agenda, bijvoorbeeld omdat je de afspraak er met de hand in zette, dan kan de gast alleen verzetten naar een tijd die niet met het oude moment en de pauze eromheen overlapt. Dat geldt alleen als er op dat moment nog iets in je agenda staat. Na het bijwerken werkt de pagina nog even met de bewaarde stand van de oude versie, meestal een paar minuten en hooguit zes uur als je agenda niet bereikbaar is; zo lang kan een gast niet naar een overlappende tijd verzetten. Hoofdletters in de uitnodiging maken niet uit.
- **Een reeks met een vast aantal keren mist de laatste keer niet meer** als een van de keren in het uur valt dat bij de zomertijd wordt overgeslagen. Die keer blijft bezet en telt niet mee voor het aantal. Dat kan per overgeslagen uur een keer te veel bezet geven, nooit een te weinig.
- **Een einde van een reeks als datum telt tot die dag voorbij is**, ook op de dag van 25 uur.
- **Dezelfde maand twee keer in een herhaalregel telt als een keer.** Eerder kostte dat een keer van het aantal.
- **Een hele dag in een reeks die de pagina niet begrijpt** telt een volle dag mee voor de pagina die reeks als voorbij ziet.
- **Goed om te weten:** een einde van een reeks dat de pagina niet kan lezen, telt als geen einde. De reeks blijft dan bezet geven; dat is aan de veilige kant. Initialen als A.B. en verbindingstekens tussen letters in sommige schriften blijven in een naam staan.

## 1.2.5 (29 december 2026)

**Heb je de pagina al live?** Vervang `api.php`, `cron.php`, `lib.php`, `controle.php` en `teksten.php`, met `cron.php` als eerste of tussen twee rondes van de planner in. `instellingen.php`, `geheim.php` en je datamap blijven staan. Open daarna `controle.php` en kijk bij Agenda. Kom je van 1.2.2 of ouder, doe dan eerst de vier punten onder 1.2.3.

**Let op bij je agenda.** Staat er in je agenda een afspraak die elk uur of elke minuut herhaalt, of een afspraak met een tijd die niet klopt, dan werkt je pagina na deze update hooguit zes uur met de laatste goede stand en toont daarna geen tijden meer, tot je die afspraak weghaalt of in een aparte agenda zet. `controle.php` zegt het als dat zo is, met de datum waarop die afspraak begint als die te lezen is. Gewone herhalingen (elke dag, week, maand of jaar) blijven werken. Een herhaling per uur die al afgelopen is telt niet mee.

**Let op bij je datamap.** Open na de update `controle.php` en kijk bij Datamap: de test is strenger geworden, dus een punt dat groen was kan oranje worden. Staat je datamap in je website en blijkt hij via internet te lezen, dan krijg je daar vanaf nu een mail over. Aan het boeken verandert niets.

- **Staat de datamap open voor internet, dan krijg je een mail.** De pagina test dat nu zelf: de planner eens per dag, en `controle.php` elke keer dat je hem opent. Een map in de map van de pagina test de planner altijd. Staat je datamap ergens anders in je website, dan test een planner die via de opdrachtregel draait hem pas nadat je `controle.php` een keer hebt geopend. Eerder zag je het alleen als je `controle.php` opende. Is een bestand in de datamap van buitenaf te lezen, dan stuurt de pagina je een mail, ongeveer een per dag zolang het zo blijft, met de stappen om de map buiten je website te zetten: bestanden kopiëren, het nieuwe pad invullen, `controle.php` openen, en dan pas de oude map verwijderen. De pagina blijft boekingen aannemen: de mail sluit de map niet, dat doe jij. Wat er al stond, kan gelezen zijn. Kan de pagina zichzelf niet testen (dat kan bij sommige hosts niet), dan blijft het punt oranje en krijg je geen mail. De test kijkt alleen naar het adres van de pagina zelf: is de map via een ander domein van je te bereiken, dan ziet hij dat niet.
- **In de naam van een gast blijft alleen staan wat in een naam hoort.** Letters in elk schrift, cijfers, spatie, punt, komma, apostrof, haakjes en streepje. De naam komt in mails vanaf jouw adres, en met een onzichtbaar teken na een punt kon iemand er toch een webadres in zetten waar een mailprogramma een link van maakt. Onzichtbare tekens gaan er nu eerst uit, en een punt in een woord krijgt altijd een spatie. Staan er drie of meer cijfers in, dan gaan de cijfers eruit (eerder vanaf vijf). Een puntkomma, aanhalingsteken of schuine streep in een naam wordt een spatie. De voornaam in de aanhef is hooguit dertig tekens. Een gewone zin van zestig tekens als naam houdt dit niet tegen. Het doel is dat er geen webadres of telefoonnummer in de naam overblijft; wat een mailprogramma aanklikbaar maakt, is niet in elk programma getest.
- **De planner wist geen afspraak meer die hij niet kan lezen.** Miste een afspraak in `boekingen.json` een veld, bijvoorbeeld de eindtijd, dan zag de planner hem aan voor heel oud en haalde hem weg. Nu blijft zo'n afspraak in het bestand staan. Hij krijgt geen herinnering en staat niet in je beheerscherm, en `controle.php` meldt hoeveel er zo staan. Is het begin nog te lezen, dan blijft dat moment bezet. Een afspraak waarvan het einde niet na het begin ligt, telt ook als niet te lezen. De bewaartermijn ruimt een afspraak die niet heel is alleen op als begin en einde te lezen zijn, het einde niet voor het begin ligt en voorbij de termijn is. De boekingspagina en het beheerscherm blijven werken.
- **Wie afzegt of verzet terwijl de planner draait, krijgt vrijwel nooit meer een herinnering voor het oude moment.** De planner kijkt nu per mail, vlak voor het versturen, of de afspraak nog klopt. Alleen een herinnering die op dat moment al onderweg was, kan nog aankomen.
- **Breekt de planner halverwege af, dan krijgt de rest de herinnering bij de volgende ronde, als die dan nog aan de beurt is.** Eerder stond de hele ronde al als verstuurd genoteerd. Alleen de ene mail die op dat moment onderweg was kan nog wegvallen; die staat dan als gedaan genoteerd zonder dat hij in de lijst met mails van die afspraak staat. Dubbel sturen gebeurt niet.
- **Een agenda die de pagina niet helemaal begrijpt, telt als niet te lezen.** Een herhaling per uur telde eerder als een keer bezet, en een afspraak met een tijd die niet klopt telde niet mee. De pagina kon dan een tijd aanbieden waarop je bezet was. Nu werkt de pagina hooguit zes uur met de laatste goede stand en toont daarna geen tijden. Dat geldt ook voor een paar zeldzame vormen van herhalen die de pagina niet goed kan uitrekenen, zoals "elk jaar op dinsdag" zonder maand en voor een herhaalregel waarin de dubbele punt ontbreekt of een deel geen `=` heeft. Een uitzondering is een tijdzone die de pagina niet kent: die leest hij als je eigen tijdzone, zoals voorheen.
- **Een dagelijkse afspraak staat na de zomertijd weer op het goede uur.** Viel een dagelijkse afspraak in het uur dat bij het ingaan van de zomertijd wordt overgeslagen (in de tijdzone van die afspraak), dan stond hij daarna een uur te laat in de berekening en bood de pagina het echte moment aan. Dat geldt ook voor een reeks die zelf in dat uur begint. Een afspraak van een hele dag loopt nu tot middernacht (staat er een eindtijd bij, dan elke keer minstens tot die tijd), ook op de korte en de lange dag en ook in landen waar de klok om middernacht verspringt. Een herhaalde afspraak met een kloktijd die een dag of langer duurt, eindigt na een klokwissel niet meer een uur te vroeg. Noemt een herhaalregel een uur, minuut of seconde, dan moet die gelijk zijn aan de kloktijd in de agenda; anders is de agenda niet te lezen.
- **Een afspraak met een duur die niet kan, telt als niet te lezen.** Dat is een duur terug in de tijd of een einde voor het begin. Een losse afspraak met zo'n einde die na de opgehaalde periode begint of meer dan 31 dagen daarvoor, slaat de pagina over. Een hele dag zonder lengte telt als een dag, ook als het einde een tijd is die gelijk is aan het begin.
- **Een agenda die de namen van zijn velden in kleine letters schrijft, wordt gewoon gelezen.** Eerder vond de pagina daar geen afspraken in of noemde hij de agenda niet te lezen. De T en de Z in een tijd moeten nog wel hoofdletters zijn.
- **`controle.php` is bij Agenda ook niet groen als het verversen net mislukte**, ook niet als de bewaarde stand nog maar een halve minuut oud is.
- **De agenda wordt op een paar punten beter gelezen.** Het begin van een reeks telt altijd mee, een losse datum met een eigen lengte houdt die lengte, bij een einde van een reeks zonder tijdzone telt de ruimste lezing (de zone van het begin of je eigen tijdzone), en UTC in de vorm van Outlook wordt herkend.
- **`controle.php` is bij Agenda alleen nog groen als er niets misging.** Werkt de pagina met een bewaarde stand omdat de agenda niet bereikbaar of niet te lezen is, dan staat dat er in oranje bij, met hoe oud die stand is.

## 1.2.4 (22 december 2026)

**Heb je de pagina al live? Dan hoef je niets te doen.** Staat hij op `jouwsite.nl/afspraak/`, laat hem daar dan staan: bij verhuizen werken de links in mails die je al verstuurde niet meer. Kom je van 1.2.2 of ouder, doe dan wel eerst de vier punten onder 1.2.3.

- **Een eigen subdomein is nu overal de standaard**, bijvoorbeeld `afspraak.jouwsite.nl`, in het Nederlands, Engels en Spaans. Het stappenplan heeft een nieuwe stap 4 die uitlegt hoe je dat maakt. Een map binnen je website kan nog, als uitzondering, met de reden erbij.
- **In het beheer van je hosting klik je zelf.** Claude zegt waar. Je maakt zelf het subdomein en zet zelf de planner (cronjob) aan.
- **Claude laten uploaden is een keuze geworden.** Een koppeling met je hosting kan bij alles wat daar staat. Claude vertelt dat eerst en wacht op je ja.
- **De zip past bij je adres.** Voor een subdomein zitten de bestanden er los in, zodat ze meteen op de goede plek staan. Voor een map binnen je website zit de map `afspraak` erin. Vul je het adres van je website zelf in, dan stopt `maak.py`, want dan zou je voorpagina overschreven worden.
- **Je mailwachtwoord**: het stappenplan legt nu precies uit waar je het in `geheim.php` invult. Ook als Claude geen code kan uitvoeren, blijft het veld leeg en vraagt hij er niet om.
- **`maak.py` zegt waar je beheersleutel staat**, zonder hem te tonen, en de samenvatting in `LEES-MIJ.txt` volgt de nieuwe volgorde.

## 1.2.3 (22 december 2026)

**Heb je de pagina al live? Doe dan eerst dit:**
1. Kijk in het bestandsbeheer van je hosting of `afspraak.zip` nog in je webmap staat en wis hem. In die zip zat ook `geheim.php`, en de oude handleiding zei niet dat hij weg moest. Heeft hij er gestaan, maak dan een nieuwe beheersleutel, een nieuw mailwachtwoord en een nieuw geheim agenda-adres.
2. Staat jouw `geheim.php` buiten de webmap, neem dan het pad bovenaan je oude `lib.php` (`AF_GEHEIM_PAD`) over als `'geheim_pad' => '...',` in `instellingen.php`, voordat je `lib.php` vervangt.
3. De beheersleutel heeft nu minstens 24 tekens nodig en het agenda-adres gaat alleen nog over https. Met een nieuwe sleutel hoort ook een nieuwe cron-link.
4. Vervang daarna alle bestanden van `afspraak/`, behalve `instellingen.php` en `geheim.php`, en open `controle.php`.

Wat er hersteld is:

- **Geen geheimen meer in de zip.** `maak.py` maakt de zip zelf, zonder `geheim.php`. Dat bestand gaat los naar de server. Het stappenplan laat je de zip wissen en de controlepagina wordt rood als hij er nog staat.
- **Herinneringen gaan echt weg zonder mailserver.** De planner schreef ze op de opdrachtregel als bestand weg en meldde toch dat ze verstuurd waren.
- **Een mislukte herinnering wordt opnieuw geprobeerd**, hooguit vijf keer.
- **Een vreemde tijdzone houdt geen mails meer tegen.** Stuurde iemand bij het boeken `+01:00` mee in plaats van een plaatsnaam, dan kreeg niemand een bevestiging en stopte de planner halverwege, zodat andere gasten hun herinnering misten. Zo'n tijdzone wordt nu die van je praktijk, en een mail die niet lukt houdt de andere niet meer tegen.
- **De controlepagina toont de laatste keer van de planner in jouw tijdzone**, niet in die van de server.
- **Geen webadres of e-mailadres meer in de naam van een gast**, en hooguit 8 mails per dag naar een adres door boeken, verzetten en afzeggen.
- **De controlepagina geeft geen onterecht groen meer** bij een doorverwijzing of bij een datamap in de webmap van een ander domein, en geen onterecht oranje bij een map die er alleen op lijkt.
- **Een beschadigd boekingenbestand wordt niet meer overschreven.** Het boeken stopt, je krijgt een mail, en de planner bewaart elke dag een kopie (een week lang).
- **Gegevens van iemand wissen** kan nu onderaan het overzicht in het beheerscherm. Het logboek bewaart geen adressen meer en gaat na 30 dagen weg.
- **Het netwerkkenmerk van een gast** wordt na een dag gewist en komt niet in de dagelijkse reservekopie. De voorbeeldtekst voor je privacyverklaring noemt nu alles wat bewaard blijft en belooft niet meer dat je agenda vanzelf leegloopt.
- **Je agenda wordt beter gelezen**: wekelijkse reeksen met een zondag, verplaatste losse keren, "de laatste werkdag van de maand" en tijdzones uit Outlook. Is de agenda niet te lezen, dan telt hij als onbereikbaar en niet als leeg.
- **Een trage agenda legt je site niet meer stil**: er haalt er een tegelijk op en een mislukking wordt een minuut onthouden.
- **Verzetten rekent met de duur van de afspraak zelf**, ook als je het afspraaktype daarna korter maakte. Het kan ook als je het type hebt uitgezet.
- **Een tekst met `<`** (zoals een hartje `<3`) blijft heel.
- **Het beheerscherm** toont geen bericht na afloop meer als gepland als het nooit weggaat.
- **Een rem op het raden van de beheersleutel**: na tien foute pogingen een kwartier wachten. Bewaart je browser nog een oude sleutel, dan telt elke keer openen als een poging. Sluit een ander je zo buiten, dan staat in de melding en in `05` hoe je er meteen weer in komt.
- **De controlepagina wordt rood** als je een mailserver hebt ingevuld maar het wachtwoord nog leeg is.
- **Rare of te grote invoer** krijgt een gewone melding, zonder serverpad.
- **Voorbeeldgegevens** gebruiken nu example.com, en zolang die erin staan kan er niet geboekt worden.
- **Cloudflare en andere tussenlagen**: de controlepagina waarschuwt dat alle gasten dan voor een verbinding kunnen tellen, en dat een vreemde je dan een kwartier uit het beheer kan houden.
- **`maak.py`** controleert alles voordat er iets geschreven wordt, legt elke fout in een gewone zin uit, overschrijft nooit een bestaande map, drukt de beheersleutel niet af en vraagt niet meer om je mailwachtwoord.
- **`geheim_pad`** staat in `instellingen.php`, zodat het blijft staan als je de pagina bijwerkt.
- **`test.php`** werkt nu ook op een eigen gebouwde map, raakt je datamap niet aan en ruimt alles op. Er zijn nu 331 tests in drie talen, ook van `api.php` zelf.
- **Verzet jij een afspraak via het beheerscherm, dan houdt de gast zijn eigen tijdzone.** Eerst kreeg een gast in een ander land de mails daarna in jouw tijd, zonder dat het erbij stond. Verandert de tijdzone op een andere manier, dan staat in elke mail de plaats bij de tijd.
- **Een praktijknaam van alleen cijfers**, zoals 360, laat je afspraaktypes gewoon zien in het beheerscherm.
- **Het ingesloten kader** groeit ook mee als de gast na het boeken op verzetten of annuleren klikt.
- **Eigen begintijden**, bijvoorbeeld elke 90 minuten, blijven staan als je een afspraaktype bewaart.
- **Meer dan acht vragen of een te lange tekst** bij een afspraaktype krijgt meteen een melding in `maak.py`. Eerst viel het te veel stil weg zodra je het type bewaarde.
- **Een vreemde waarde in je agenda** legt het boeken niet meer stil: de laatst bewaarde stand blijft dan hooguit zes uur in gebruik.
- **`maak.py`** geeft ook een gewone zin als het bedrijf van een afspraaktype geen tekst is.
- **Teksten**: de uitleg zegt eerlijk wat de grenzen van de agendakoppeling zijn, en noemt nog maar een DNS-record: dat van het subdomein.
- `SKILL.md` en `BOUWPAKKET.md`: de vier regels om je site heel te houden (eigen subdomein, alleen toegang tot die map, eerst een backup, voorzichtig met DNS).
- **Een boeking ver in de toekomst legt de pagina niet meer stil.** Een vreemde kon een datum over honderden jaren meesturen, en dan werd eerst je hele agenda tot die datum uitgerekend. Zo'n aanvraag wordt nu meteen geweigerd.
- **De link uit de mail om te verzetten of annuleren** toont nu ook bovenaan je praktijknaam en onderaan je contactadres en privacyverklaring. Dat geldt ook als de link niet klopt.
- Kleinigheden: gelijke versienummers van het opmaakbestand, ruimte onder de kop na het boeken, en geen melding meer op PHP 8.5.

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
