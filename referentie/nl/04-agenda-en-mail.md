# 04 Je agenda en je mail koppelen

## Het geheime iCal-adres van je agenda

De pagina leest je agenda alleen, via een geheim adres dat je agenda zelf maakt. Zo ziet hij wanneer je bezet bent. Hij kijkt hooguit elke paar minuten; is je agenda even onbereikbaar, dan gebruikt hij een stand van hooguit zes uur oud. Zet je zelf net iets in je agenda, dan kan iemand dat moment dus heel soms nog boeken. Het adres moet via https werken. Hij kan niets in je agenda zetten of wijzigen. Deel dit adres met niemand anders.

**Google Agenda** (op een computer)
1. Open calendar.google.com, klik rechtsboven op het tandwiel en kies "Instellingen".
2. Klik links onder "Instellingen voor mijn agenda's" op je agenda.
3. Scroll naar "Agenda integreren" en kopieer het "Geheime adres in iCal-indeling".
4. Zie je dat veld niet, en werk je met Google Workspace (een zakelijk account)? Dan staat delen uit. De beheerder zet het aan in admin.google.com, "Apps", "Google Workspace", "Agenda", "Instellingen voor delen", externe delen op "alle informatie" of "alleen vrij/bezet". Je agenda wordt daarmee niet openbaar.

**Outlook en Microsoft 365** (outlook.com of Outlook op het web)
1. Klik op het tandwiel, "Agenda", "Gedeelde agenda's".
2. Bij "Een agenda publiceren": kies je agenda en "Kan zien wanneer ik bezet ben". Dat is genoeg en het beste voor je privacy.
3. Klik "Publiceren" en kopieer de **ICS**-link (niet de HTML-link).

**Apple Agenda (iCloud)**
1. Open de Agenda-app op je Mac. Klik met de rechtermuisknop op je agenda en kies "Deel agenda".
2. Zet "Openbare agenda" aan en kopieer het adres (het begint met `webcal://`; dat mag zo).
3. Let op: iedereen met dit adres kan je afspraken lezen. Deel het met niemand.

Heb je meer agenda's (werk en privé)? Gebruik het adres van de agenda waar je werkafspraken in staan. Wil je dat ook privéafspraken je tijden blokkeren, gebruik dan de agenda waarin alles samenkomt.

## De gegevens van je mailserver

De pagina verstuurt mail via je eigen mailbox, zodat de mail van je eigen adres komt en goed aankomt. Je hebt nodig: de **mailserver** (host), de **poort**, je **gebruikersnaam** (bijna altijd je volledige e-mailadres) en je **wachtwoord**.

| Waar je mail staat | Mailserver | Poort |
|---|---|---|
| Hostinger | `smtp.hostinger.com` | 465 |
| TransIP | `smtp.transip.email` | 465 |
| one.com | `send.one.com` | 465 |
| Strato | `smtp.strato.com` | 465 |
| IONOS | `smtp.ionos.nl` (of `.de`, `.es`, `.com`) | 465 |
| Gmail of Google Workspace | `smtp.gmail.com` | 465, met een **app-wachtwoord** |
| Microsoft 365 of Outlook.com | `smtp.office365.com` | 587 |

Controleer het altijd in de hulppagina van je host (zoek op "SMTP-instellingen"): hosts veranderen dit soms.

**Gmail en Google Workspace:** je gewone wachtwoord werkt niet. Zet tweestapsverificatie aan in je Google-account, ga naar myaccount.google.com/apppasswords, maak een app-wachtwoord ("afsprakenpagina") en gebruik die zestien letters als wachtwoord.

**Microsoft 365:** versturen via SMTP staat soms uit. De beheerder zet het per mailbox aan in het Microsoft 365-beheercentrum ("Geverifieerde SMTP"). Lukt dat niet, gebruik dan het mailadres van je host.

## De datamap

In de datamap staan de boekingen, de afspraaktypes uit het beheerscherm, het logboek van mislukte mails, de tijdstempel van de planner en de map `kopie`. In `kopie` zet de planner elke dag een reservekopie van je afspraken en afspraaktypes; die blijft een week staan. Raakt een bestand beschadigd, dan stopt het boeken, krijg je een mail en zet je de nieuwste kopie terug (zie `05`, punt 8). Neem de datamap ook mee in de back-up van je host.

- **Het beste:** een map naast je webmap, bijvoorbeeld `/home/<gebruiker>/domains/afspraak.<site>/afspraak-data`. Niemand kan die via internet openen. Vul het pad in bij `data` in `geheim.php`.
- **Als dat niet kan:** laat `data` leeg. De pagina maakt dan zelf een map `data` naast `api.php`, met een bestand `.htaccess` dat bezoekers buiten houdt. Dat werkt op hosts met Apache of LiteSpeed (de meeste). Op een host met alleen nginx werkt `.htaccess` niet; de controlepagina ziet dat en zet het punt op rood. De planner test het ook eens per dag: is de map via internet te lezen, dan krijg je een mail. Kies dan toch een map buiten de webmap, of vraag je host hoe je een map afschermt.
