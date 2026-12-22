# 01 The intake: the questions, one at a time

Ask each question on its own and wait for the answer. After every three or four questions, sum up briefly what you have. Mention what is in brackets only if the user is unsure. You end with `antwoorden.json` (example: `../antwoorden-voorbeeld.json`; the keys stay Dutch, the values are in the user's language).

## About you and your practice

1. **What is your name, and which first name do you sign your emails with?** (`naam`, `voornaam`)
2. **What is your practice called, and what is your website address?** (`bedrijf.naam`, `bedrijf.site`)
3. **Where should the booking page live?** Suggest a subdomain of its own: `https://booking.<yoursite>/`. (`pagina_url`; always with https:// and a / at the end.) If the host really cannot do that, a folder inside the main site is the exception: `https://<yoursite>/afspraak/`. Then explain why that is second best: the page shares its address with the website, so a leak in the site (for example in a WordPress plugin) can reach the admin key and the bookings. Another folder name is fine, as long as the folder on the server has the same name.
4. **Which email address do you use for your practice?** Replies arrive there and emails are sent from it. (`email`) And **in which calendar do you want to see your appointments?** Usually the same address. (`agenda_email`: every booking sends an invite there.)
5. **One line about yourself under your name on the page?** For example "Counsellor in Leeds". (`over_mij`)
6. **Is there a photo of you on your website?** Ask for the image address (right-click, "Copy image address"). A square photo works best. No photo is fine too. (`foto`)
7. **Do you have a brand colour?** A colour code like #2F6F5E, or describe it and suggest a code. Only buttons and the selected day get this colour; the background stays calm and light. (`accent`; `maak.py` picks the text colour on the buttons.)
8. **Which language should the page speak?** English, Dutch or Spanish. (`taal`: `en`, `nl`, `es`) And **which time zone do you work in?** For example `Europe/London`. (`tijdzone`)
9. **How do you sign off your emails?** Default "Warm regards,". (`afsluiting`)

## Your appointments

10. **Which kinds of appointments do you want to offer?** For each: a name, how long, and a sentence or two about it. Start with one or two; more can be added later in the admin screen. (`soorten`)
11. **Where do they take place?** Video call, phone, or in person at your place (then the address). More than one is fine; the client chooses. (`plekken`: `online`, `telefoon`, `locatie`; `adres`)
12. **Do you use a fixed link for video calls?** Zoom (your personal meeting room), Google Meet or Teams. It goes into every confirmation. (`vergaderlink`, `vergader_naam`)
13. **Would you like to ask the client something when they book?** For example "What would you like to talk about?". The page always asks for name and email. Do not ask for medical or sensitive details. A consent checkbox is possible too (for example "I agree to the terms"). (`vragen`: `label`, `soort` = regel (short line), tekst (open text), telefoon (phone), vinkje (checkbox), `verplicht` (required))
14. **On which days and at which times can people book?** For example Tue and Thu, 9 to 5. (`rooster`: day 0 = Sunday, 1 = Monday ... 6 = Saturday)

Then mention the defaults and only ask whether they are fine:
- reminders **24 hours and 2 hours** before (they can be switched off, but then people more often do not show up),
- a 10-minute break before and after each appointment,
- booking at least 12 hours in advance, at most 30 days ahead,
- start times every half hour, at most 4 appointments a day.

15. **Would you like an automatic message after the appointment?** For example a thank-you with a link. If so: how many hours afterwards, subject and text. Write the text together, in the user's own voice. (`nabericht`)

## Calendar, email and hosting

16. **Which calendar do you use?** Google, Outlook or Apple. Help them find the secret iCal address with `04`. (`ical`) Without it the page cannot see their other appointments.
17. **Where is your website hosted?** For example Hostinger, SiteGround, IONOS, GoDaddy, Bluehost. That decides the steps in `02`.
18. **Where is your mailbox?** Find the mail server with `04` (`smtp_host`, `smtp_poort`). Do **not** ask for the mailbox password: it does not belong in the chat or in `antwoorden.json`. `maak.py` leaves the field empty and the user fills it in themselves in `geheim.php` (step 5 of `02`). Gmail and Google Workspace need an app password (see `04`).
19. **Do you want more than one business on the same calendar?** Only if the user brings it up or mentions two brands. Per business: name, website, contact address, privacy link, footer. (`bedrijven`)
20. **Do you have a privacy policy on your site?** If yes, its address. If no, help write a paragraph with `06`. (`bedrijf.privacy`)
