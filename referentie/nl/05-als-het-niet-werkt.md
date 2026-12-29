# 05 Als het niet werkt

Open eerst altijd de controlepagina (`controle.php` achter het adres van je pagina). Die zegt in de meeste gevallen al wat er mis is. Dit zijn de problemen die het vaakst voorkomen.

## 1. De pagina toont geen tijden, of "Er is nu geen plek"
- Kijk in het beheerscherm bij het afspraaktype: staan je werktijden goed, en is "Hoe ver vooruit" niet te kort?
- Staat er een "Niet na"-datum die al voorbij is?
- Zit je agenda echt vol? Ook afspraken die op "bezet" staan tellen mee. Zet privéafspraken die je tijd niet mogen blokkeren op "beschikbaar" of "vrij".
- Staat er "Mijn agenda is even niet bereikbaar"? Dan klopt het iCal-adres niet. Kopieer het opnieuw (zie `04`) en zet het in `geheim.php`.
- Zegt `controle.php` dat je agenda wel antwoord geeft maar niet te lezen is? Meestal staat er dan een afspraak in die elk uur of elke minuut herhaalt, een afspraak die op een ongewone manier herhaalt, of een afspraak met een tijd of duur die niet klopt. `controle.php` noemt de begindatum van die afspraak als die te lezen is. Haal hem uit je agenda of zet hem in een aparte agenda. De pagina werkt nog hooguit zes uur met de laatste stand die wel te lezen was en toont daarna geen tijden.

## 2. Mails komen niet aan
- Kijk bij ongewenste mail, ook bij jezelf.
- Stuur een testmail via de controlepagina. Mislukt die, dan staat de reden in `mail-fouten.log` in je datamap. "Authentication failed" betekent: gebruikersnaam of wachtwoord klopt niet (bij Gmail: gebruik een app-wachtwoord).
- Komt de testmail wel, maar bij cliënten in de ongewenste mail? Gebruik je eigen mailserver (SMTP) in plaats van PHP mail(), en vraag je host of SPF en DKIM voor je domein aan staan.

## 3. Er gaan geen herinneringen uit
- Bijna altijd: de planner (cronjob) draait niet. De controlepagina zegt wanneer hij voor het laatst draaide. Zie stap 7 tot en met 9 van het stappenplan.
- Is de afspraak minder dan 24 uur van tevoren geboekt? Dan komt alleen de herinnering van 2 uur; de bevestiging was net verstuurd.
- Staan er herinneringen aan bij dit afspraaktype? Kijk in het beheerscherm.

## 4. "De agenda is nog niet ingesteld"
- `geheim.php` staat niet op de server, of er staat geen (of een heel korte) beheersleutel in. De sleutel heeft minstens 24 tekens nodig: met een kortere kom je het beheerscherm niet in en werkt de cron-link niet.
- Staat `geheim.php` buiten de webmap? Controleer dan het pad bij `geheim_pad` in `instellingen.php`. Gebeurt dit net na een update vanaf 1.2.2 of ouder, dan stond je pad bovenaan het oude `lib.php`: zet het over.
- Staat er "in instellingen.php staan nog voorbeeldgegevens"? Vul dan overal waar `example.com` staat je eigen gegevens in.
- Staat er "Te vaak een verkeerde sleutel"? Na tien foute pogingen vanaf dezelfde verbinding werkt ook de goede sleutel een kwartier niet. Wachten is genoeg.
- Komt die melding steeds terug terwijl je zelf niets verkeerd intikt? Dan zit je site waarschijnlijk achter Cloudflare of een andere tussenlaag, waardoor de pagina iedereen voor dezelfde verbinding aanziet en een ander jou kan buitensluiten. Wis in het bestandsbeheer het bestand `sleutel-pogingen.json` in je datamap (de map die bij `data` in `geheim.php` staat; is dat leeg, dan de map `data` naast `api.php`). Dat kan geen kwaad, er staan alleen tellers in, en je kunt meteen weer inloggen. Vraag daarna je host om het echte bezoekersadres door te geven aan PHP (`REMOTE_ADDR`), anders kan het opnieuw gebeuren.

## 5. Je ziet code, een witte pagina of "Internal Server Error"
- De PHP-versie is te oud. Zet hem in het beheer van je hosting op 8.1 of nieuwer (Hostinger: "Geavanceerd", "PHP-configuratie").
- Een bestand is maar half geüpload. Upload de map opnieuw.
- Heb je zelf iets in `instellingen.php` veranderd? Een vergeten komma of aanhalingsteken breekt de pagina. Laat het bestand aan Claude zien.

## 6. Een gast ziet "Er komen op dit moment erg veel aanvragen binnen" of "Even rustig aan"
- De pagina remt als er ongewoon veel geboekt wordt: 3 boekingen per e-mailadres per dag, 8 per verbinding per dag, en 30 per uur of 80 per dag voor alle gasten samen. Bij die laatste rem krijg je zelf een mail en staat er een melding in het beheerscherm.
- Zit je site achter Cloudflare of een andere tussenlaag, dan kan de pagina alle gasten voor een en dezelfde verbinding aanzien. Dan zijn 8 boekingen per dag voor iedereen samen het maximum. Zie `remmen` in `03`.
- Kijk in het beheerscherm of het echte mensen zijn. Zijn het nepboekingen, zeg ze dan af; de rem gaat vanzelf weer open (na een uur, uiterlijk na een dag).
- Zelf iemand inplannen in het beheerscherm kan altijd.
- Verwacht je echt zoveel boekingen op een dag, dan zet je de aantallen hoger met `remmen` in `instellingen.php` (zie `03`).
- Een gast mag een afspraak 3 keer per dag en 6 keer in totaal verzetten. Daarna vraagt de pagina om je te mailen. Jij zegt de afspraak dan af in het beheerscherm en plant de persoon daar opnieuw in ("Iemand inplannen"). De knop Verzetten in het beheerscherm gebruikt dezelfde link als de gast en telt dus mee.

## 7. Een gast ziet "Open de link uit je mail opnieuw"
- De persoonlijke code staat alleen in de link uit de bevestigingsmail. De pagina haalt hem uit de adresbalk, zodat hij niet in statistieken of bij anderen terechtkomt. Wie het adres daarna kopieert of als bladwijzer bewaart, mist de code. Opnieuw op de link in de mail klikken lost het op.

## 8. Er kan niet geboekt worden en je kreeg een mail over een beschadigd bestand
- Het boeken stopt expres, zodat je afspraken niet overschreven worden.
- Open in het bestandsbeheer je datamap. Hernoem het beschadigde bestand (bijvoorbeeld `boekingen.json` naar `boekingen-kapot.json`). Kopieer daarna uit de map `kopie` het nieuwste bestand (`boekingen-` met een datum) naar de datamap en noem het `boekingen.json`. Doe hetzelfde bij `soorten.json`.
- Afspraken van na die kopie staan nog in je mailbox en je agenda. Plan ze opnieuw in via het beheerscherm. Wis het kapotte bestand als alles klopt, want er staan namen en adressen in.

## 9. Iemand vraagt je zijn gegevens te wissen
- Open het beheerscherm, tabblad Overzicht, en klik onderaan op "Zoek en wis een persoon". De afspraken, de reservekopieën en de regels in het logboek van dat e-mailadres verdwijnen dan. Haal de afspraak ook uit je agenda en de mails uit je mailbox: daar kan de pagina niet bij.

## 10. Je kreeg een mail dat je datamap via internet te lezen is
De pagina test eens per dag of een bestand in je datamap via internet te openen is. Lukt dat, dan krijg je een mail. De pagina blijft boekingen aannemen, dus los het snel op.
- Zet de datamap buiten je website, in deze volgorde: maak een map naast je webmap (niet in de map van een andere website van je), kopieer de bestanden uit de oude datamap erheen en vul het nieuwe pad in bij `data` in `geheim.php` (stap 6 van het stappenplan). Open dan `controle.php` en kijk of Datamap op groen staat. Verwijder daarna pas de oude map. Haal je hem eerder weg, dan maakt de pagina zelf een nieuwe lege map in je website.
- Of laat je host de map afschermen. Open daarna `controle.php` en kijk of Datamap op groen staat.
- De test kijkt alleen naar het adres van de pagina zelf. Is de map ook via een ander domein van je te bereiken, dan ziet de pagina dat niet.
- De namen en e-mailadressen die er al stonden, kunnen gelezen zijn. Bedenk of je dat moet melden als datalek.

Kom je er niet uit: maak een schermafbeelding van de controlepagina en laat die aan Claude zien.
