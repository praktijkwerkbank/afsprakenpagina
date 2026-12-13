# 05 Als het niet werkt

Open eerst altijd de controlepagina (`/afspraak/controle.php`). Die zegt in de meeste gevallen al wat er mis is. Dit zijn de problemen die het vaakst voorkomen.

## 1. De pagina toont geen tijden, of "Er is nu geen plek"
- Kijk in het beheerscherm bij het afspraaktype: staan je werktijden goed, en is "Hoe ver vooruit" niet te kort?
- Staat er een "Niet na"-datum die al voorbij is?
- Zit je agenda echt vol? Ook afspraken die op "bezet" staan tellen mee. Zet privéafspraken die je tijd niet mogen blokkeren op "beschikbaar" of "vrij".
- Staat er "Mijn agenda is even niet bereikbaar"? Dan klopt het iCal-adres niet. Kopieer het opnieuw (zie `04`) en zet het in `geheim.php`.

## 2. Mails komen niet aan
- Kijk bij ongewenste mail, ook bij jezelf.
- Stuur een testmail via de controlepagina. Mislukt die, dan staat de reden in `mail-fouten.log` in je datamap. "Authentication failed" betekent: gebruikersnaam of wachtwoord klopt niet (bij Gmail: gebruik een app-wachtwoord).
- Komt de testmail wel, maar bij cliënten in de ongewenste mail? Gebruik je eigen mailserver (SMTP) in plaats van PHP mail(), en vraag je host of SPF en DKIM voor je domein aan staan.

## 3. Er gaan geen herinneringen uit
- Bijna altijd: de planner (cronjob) draait niet. De controlepagina zegt wanneer hij voor het laatst draaide. Zie stap 6 tot en met 8 van het stappenplan.
- Is de afspraak minder dan 24 uur van tevoren geboekt? Dan komt alleen de herinnering van 2 uur; de bevestiging was net verstuurd.
- Staan er herinneringen aan bij dit afspraaktype? Kijk in het beheerscherm.

## 4. "De agenda is nog niet ingesteld"
- `geheim.php` staat niet op de server, of de beheersleutel is korter dan 16 tekens.
- Staat `geheim.php` buiten de webmap? Controleer dan het pad bij `AF_GEHEIM_PAD` bovenaan `lib.php`.

## 5. Je ziet code, een witte pagina of "Internal Server Error"
- De PHP-versie is te oud. Zet hem in het beheer van je hosting op 8.1 of nieuwer (Hostinger: "Geavanceerd", "PHP-configuratie").
- Een bestand is maar half geüpload. Upload de map opnieuw.
- Heb je zelf iets in `instellingen.php` veranderd? Een vergeten komma of aanhalingsteken breekt de pagina. Laat het bestand aan Claude zien.

## 6. Een gast ziet "Er komen op dit moment erg veel aanvragen binnen" of "Even rustig aan"
- De pagina remt als er ongewoon veel geboekt wordt: 3 boekingen per e-mailadres per dag, 8 per verbinding per dag, en 30 per uur of 80 per dag voor alle gasten samen. Bij die laatste rem krijg je zelf een mail en staat er een melding in het beheerscherm.
- Kijk in het beheerscherm of het echte mensen zijn. Zijn het nepboekingen, zeg ze dan af; de rem gaat vanzelf weer open (na een uur, uiterlijk na een dag).
- Zelf iemand inplannen in het beheerscherm kan altijd.
- Verwacht je echt zoveel boekingen op een dag, dan zet je de aantallen hoger met `remmen` in `instellingen.php` (zie `03`).
- Een gast mag een afspraak 3 keer per dag en 6 keer in totaal verzetten. Daarna vraagt de pagina om je te mailen. Jij zegt de afspraak dan af in het beheerscherm en plant de persoon daar opnieuw in ("Iemand inplannen"). De knop Verzetten in het beheerscherm gebruikt dezelfde link als de gast en telt dus mee.

## 7. Een gast ziet "Open de link uit je mail opnieuw"
- De persoonlijke code staat alleen in de link uit de bevestigingsmail. De pagina haalt hem uit de adresbalk, zodat hij niet in statistieken of bij anderen terechtkomt. Wie het adres daarna kopieert of als bladwijzer bewaart, mist de code. Opnieuw op de link in de mail klikken lost het op.

Kom je er niet uit: maak een schermafbeelding van de controlepagina en laat die aan Claude zien.
