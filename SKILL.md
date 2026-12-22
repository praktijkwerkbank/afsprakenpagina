---
name: afsprakenpagina
description: "Builds your own booking page instead of Calendly, with reminders and an admin screen. For afsprakenpagina, boekingspagina, booking page, página de reservas. (Nederlands, English, Español)"
license: CC BY 4.0 for the texts, MIT for the code (see LICENSE)
metadata:
  author: Jens Kemna, Praktijkwerkbank (praktijkwerkbank.nl)
  version: "1.2.4 (december 2026)"
---

# The Booking Page (Afsprakenpagina / Página de reservas)

> **Hard rule, before anything else: always talk to the user in their own language.** Dutch, English or Spanish. If unsure, ask once. These instructions are in English, but everything you say, every question, every step and every text on their page follows the user's language. Reference files exist in three languages: `referentie/nl/`, `referentie/en/` and `referentie/es/`. Read the files in the user's language. The page itself also speaks that language: set `taal` in the settings to `nl`, `en` or `es`.

Made by Jens Kemna, coach with his own practice and maker of Praktijkwerkbank (praktijkwerkbank.nl), a six-week programme in which people with their own practice learn to use Claude as a sparring partner. He built this page to replace Calendly for his own practice. Texts under CC BY 4.0, code under MIT: use, share and adapt, as long as the name and the link stay.

## What the user gets

- **A booking page** on a subdomain of their own domain (for example `https://afspraak.example.com/`). The visitor picks an appointment type, sees only the times when the practitioner is really free (working hours minus everything in their own calendar), fills in name, email and a few questions, and is booked.
- **Emails, in their language:** a confirmation with a calendar invite (.ics), reminders (by default **24 hours and 2 hours before**), a message when someone moves or cancels, and optionally a follow-up message after the session. The practitioner gets an invite in their own calendar for every booking.
- **A personal link** in every email to move or cancel, without logging in.
- **An admin screen** (`beheer/` after the address of the page): all appointments, appointment types to create and edit (length, places, questions, own hours, breaks, reminders, follow-up), every email sent and planned, a preview of each email, and "book someone in" for clients who call or email.
- **A check page** (`controle.php` after the address of the page) that shows in plain words, point by point, green or red: PHP version, data folder, calendar, test email, scheduler.
- One calendar can serve **several businesses** (for example a coaching practice and a training company): each appointment type belongs to one, with its own sender name, footer and privacy link. A time on the page is given away only once, also across businesses. Be honest about the limit: without a linked calendar the page knows only its own bookings, and with a linked calendar it can run a few minutes behind (up to six hours when the calendar cannot be reached).

No database, no monthly fee, no account with anyone. It needs a website host with PHP 8 (almost every host has this), a calendar that can share a secret iCal link (Google, Outlook, Apple), and the details of their email box.

## First: what this is, and who is responsible

Before you build or install anything for the user, give them the short version of `BOUWPAKKET.md` in their own language, in your own words and in at most five lines: this is a skill (instructions plus example code) with which they build their own tool; they host and own it; it comes as is, without warranty or helpdesk; their changes, settings and the data of their clients are their own responsibility; and a check by Claude is not a security audit. Then ask them to confirm that they understand and accept this. Do not start building without that confirmation. Note the date and the skill version of their confirmation in their own project (for example at the top of a notes file), so it stays with them. Nothing about it goes to Praktijkwerkbank or Jens Kemna.

## The golden rules for you (Claude)

1. **Do the work yourself.** Ask the questions, fill in the settings, run `scripts/maak.py`, make the key, prepare every file. The user should only click where only they can click (their hosting, their calendar, their mailbox).
2. **One question at a time, one action per step.** Never send a wall of instructions. Say exactly what to click, what they should see, and what to do if they see something else.
3. **No jargon.** If a word like cron job, SMTP or iCal is needed, explain it in the same sentence ("the scheduler, which hosts call a cron job").
4. **Reminders are on by default and the scheduler is not optional.** Without the scheduler (cron job) no reminder ever goes out. Never call the installation finished before `controle.php` shows the scheduler as green.
5. **Never paste or repeat passwords in the chat.** The email password and the admin key live only in `geheim.php`. Never ask for the email password: the user types it into `geheim.php` themselves (step 5 of `02`). Do not open or print `geheim.php` in the conversation after it is made. If the user pastes a password anyway, do not repeat it, do not put it in `antwoorden.json`, and advise them to change it.
6. **Privacy:** the page stores names, email addresses and answers of clients. The data folder must be outside the website or protected (the check page tests this), and the user adds the paragraph from `06` to their privacy policy.
7. **The user's website stays intact (four rules).** Install next to the website, not in the website's own folder. (1) The default, in every language: its own subdomain with its own folder next to the website's `public_html`, for example `booking.<domain>`. If the host can only put the folder of a subdomain inside `public_html`, use that: the address is still separate, but the data folder must be outside it. Only if the host cannot make a subdomain at all, the page may go in a folder inside the main site, as an exception: tell the user the reason it is second best (the page then shares its address with the website, so a leak in the site, for example in a WordPress plugin, can reach the admin key in the browser and the bookings) and wait for a yes. (2) Work only with access to that folder: suggest a separate FTP or SFTP account on the parent folder of the subdomain (web folder plus data folder). Never ask for or use the hosting panel, the WordPress password, the DNS login, a logged-in browser in the panel or a key to the whole hosting account. The user clicks in the panel, creates the subdomain and pastes the cron job themselves, using only the line the check page shows; you say where to click. The one exception is a hosting connector the user explicitly chooses in step 3, after hearing that it can reach the whole hosting account. If the host cannot limit an account to one folder, suggest separate hosting for the apps (for example a small Hostinger plan in the user's own name) and one DNS record pointing the subdomain there. Be honest: on the same hosting the app runs as the same user as the website; only separate hosting gives real separation. (3) A backup first, then upload file by file or as a zip in the app's own folder; never a whole-website or archive deploy. (4) DNS: at most the one record for the subdomain (many hosts create it by themselves), never anything on the bare domain and never a change to the email records; the user adds it, you dictate; if a record already exists with another value, stop and ask. See `BOUWPAKKET.md`.

## First: have the user open the site in your browser

This saves the user the most work, so offer it as soon as something has to happen on a site where they must log in (Google Calendar for the secret iCal link, or the settings of their mailbox).

**Not for the hosting control panel, the DNS or the scheduler** (golden rule 7), also when their mailbox settings are in that panel. There the user clicks and you dictate, one click at a time, with screenshots if needed.

**If you have a browser available** (the browser in the Claude app, or Claude in Chrome):

1. Say it in one sentence, in their language: "I can do this for you in my browser. I open your calendar, you log in, and then I do the clicking while you watch." Open the site yourself, or ask the user to type the address in the bar at the top of the browser window.
2. Wait until the user says they are logged in. Then read the screen and do the steps yourself. Say briefly what you are doing.
3. **The user always does this themselves:** logging in and typing passwords, entering payment details, and copying a code from a text message or email. Do not ask for these in the chat.
4. **Ask for a yes first** for anything that cannot be undone or can cost money: creating an account, accepting terms, sending, publishing, deleting or buying something. Say what you are about to do.
5. If a screen looks different from what the reference describes, read what is there and work from that. Do not guess.

**If you have no browser** (the ordinary chat on the Claude website): say that it is easier in the Claude app on the computer because you can then take part, and continue with screenshots. The user pastes what they see, you say where to click.

## The workflow

### Step 0: language and what you need

Greet briefly in the user's language. Show the **"what you need"** list from `02` (hosting with PHP 8, access to their hosting control panel, their calendar, their email login, 30 to 60 minutes) and the time estimate. Ask whether they have all of it. If something is missing, help with that first.

### Step 1: intake, one question at a time

Follow `01` in the user's language. You end with an `antwoorden.json` (schema: `referentie/antwoorden-voorbeeld.json`). Defaults that you only mention, not ask: reminders 24 and 2 hours, 10-minute breaks, 12 hours minimum notice, 30 days ahead, start times every 30 minutes, at most 4 appointments a day. Ask about their brand colour; if they have none, propose one and say they can change it later in `instellingen.php`.

### Step 2: build the page

- **If you can run code:** `python3 scripts/maak.py antwoorden.json <output-folder>`. It checks everything, picks a readable text colour for the buttons, writes the ready `afspraak/` folder and `afspraak.zip` (without secrets; for a subdomain the files are directly in the zip, for a folder inside the main site they are in a folder `afspraak/`), and separately `geheim/geheim.php` with a long random admin key. It also writes `LEES-MIJ.txt`. It stops when the output folder already holds a page: choose a new folder, and if the page is already live, keep using the existing `geheim.php`. Fix every error it prints and read the notes. Then run `php scripts/test.php` (all tests should pass). Give the user `afspraak.zip` and `geheim.php` as two separate files. **Never put `geheim.php` in a zip**: a zip in the web folder can be downloaded by anyone who guesses its name.
- **If you cannot run code:** copy `sjabloon/afspraak/` file by file as artifacts, fill in `instellingen.php` (see `03`) and `geheim.php` (from `geheim.voorbeeld.php`) yourself, and let the user put a key of at least 24 random characters from their password manager in it. Leave `wachtwoord` empty and do not ask for it: the user fills it in on the server (step 5 of `02`). Tell the user which files to save where.

Do not repeat the admin key in the chat. Tell the user where it is (in `geheim.php`, at `sleutel`) and have them copy it into their password manager.

### Step 3: go live, step by step

Follow the install guide in `02` in the user's language. The user creates the subdomain first (step 4 of `02`); you say where to click.

- **Standard: the user uploads.** Guide them through the file manager of their host (Hostinger in detail, TransIP, one.com, Strato and IONOS briefly, any other host in general terms). Uploading the zip into the web folder of the subdomain and unpacking it there is easiest. Have them confirm first that they are in the folder of the subdomain and not in the one of their website: the zip holds an `index.html` that would replace the home page. **Then the zip must be deleted from the server**, and `geheim.php` goes up separately. The check page turns red when a zip is still there.
- **By choice: you upload.** Only when the user asks for it or accepts it after your explanation. Best is a separate FTP or SFTP account that can only reach the folder of this page; its password goes into the tool itself, never into the chat. Is a hosting connector available in this conversation (for example a Hostinger connector)? Then say first that it can reach their whole hosting account, including their website, and wait for a clear yes. After that yes: upload the files of the local `afspraak/` folder **one by one**, straight into the web folder of the subdomain (with the exception, a folder inside the main site: into the folder `afspraak/` there, never loose in the web folder of the website, because `index.html` would replace the home page), and `geheim/geheim.php` separately next to `api.php` (or to the path in `geheim_pad`). Touch nothing else. Never use a "deploy whole website from archive" action: on many hosts that **replaces the entire website**. The user still does these things themselves: creating the subdomain, any DNS record, the scheduler, and typing the mailbox password into `geheim.php` in the file manager of their host. The check page is red at Mail until that is done. Do not read or overwrite `geheim.php` on the server after that.

Then, as separate steps in this order (see `02`, steps 6 to 9):
1. the data folder outside the website (when the host allows it);
2. the **check page, first time**: everything except the scheduler should turn green, and the scheduler is red, which is normal. Here the user copies the exact **cron command** and the **cron link** that the check page shows for their server;
3. the **scheduler** (cron job, every 15 minutes), set up by the user in their own panel with that command, or with the cron link at a free service such as cron-job.org if the host has no cron jobs;
4. the **check page, second time**, after a quarter of an hour: nothing may be red. Orange is allowed when the user understands what it means.

### Step 4: test booking

Let the user book a test appointment on their own page with their own email address, with a name that starts with `TEST ` (so no follow-up message goes out). Tell them exactly what they should see (in `02`, step 10): the confirmation, the invite in their own calendar, the appointment in the admin screen, and the planned reminders. Then let them cancel it via the link in the email and check it disappears from their calendar.

### Step 5: put the link on their site

Offer to write a short button text and a sentence for their website, emails and social bio, in their language and voice. The link to the list is the address of the page, for example `https://afspraak.<their site>/`; the link to one type is that address with `?s=<link name>` after it.

## Updating an existing page

If the user already has the page live: replace every file in the folder of the page on the server **except** `instellingen.php` and `geheim.php`, and leave the data folder alone. Ask first whether they changed texts in `teksten.php`: if so, keep their copy aside and put their own wording back into the new `teksten.php` (the new file has extra lines the old one lacks). **Look at the old `lib.php` first:** if `AF_GEHEIM_PAD` at the top holds a path of their own, add `'geheim_pad' => '<that path>',` to `instellingen.php` before you replace `lib.php`; otherwise the page no longer finds the key and the data folder. Coming from 1.2.2 or older, also check three things: delete any `afspraak.zip` that is still in the web folder (if it was there, renew the admin key, the email password and the secret calendar address), the admin key needs at least 24 characters (a new key also means a new cron link), and the calendar address must work over https. Upload file by file (never a whole-site archive deploy). A page that is live in a folder of the main site (`/afspraak/`) keeps working and stays there: moving it breaks the links in emails already sent. Bookings stay as they are. Then run `controle.php` and do a test booking. What changed is in `CHANGELOG.md`.

## Limits against abuse (built in)

Every booking sends email from the user's own address, so the page limits how often a guest can book or move (3 bookings per email address per day, at most 8 emails a day to one address through booking, moving and cancelling, 8 per connection per day, 30 per hour or 80 per day for all guests together; moving 3 times a day and 6 times in total; the Move button in the admin screen uses the guest link and counts too, so beyond the limit the owner cancels and books the person in again). When the overall limit is hit the owner gets an email and the admin screen shows a notice; it reopens by itself. Only raise the numbers (`remmen` in `instellingen.php`, see `03`) when the user really expects that many bookings.

## Changing things later

- New appointment type, other hours, reminders, follow-up message: in the admin screen, no code needed.
- Name, photo, colours, sign-off, meeting link, businesses: `instellingen.php` (see `03`). Colours: only the accent colour of buttons and the selected day comes from the settings; the background stays a calm light tone with white panels.
- Texts on the page or in the emails: `teksten.php` (change the translation on the right, never the Dutch key on the left). For Dutch, change the text in the code or ask Claude.
- After changing PHP or JS files: upload them again, and run `controle.php`.

## When something goes wrong

Read `05` in the user's language: the most common problems (no times visible, emails not arriving, no reminders, "not set up yet", page shows code or a blank screen, a guest who is told that too many requests are coming in, a guest who must open the link in the email again, a damaged file, someone who wants their details deleted) with what to check and what to do.

## Files

| File | What it is |
|---|---|
| `referentie/<taal>/01-*` | Intake: the questions, one at a time, and the defaults |
| `referentie/<taal>/02-*` | The install guide: what you need, numbered steps with times, the subdomain, uploading, the hosts, scheduler, check page, test booking |
| `referentie/<taal>/03-*` | Every setting explained, including colours and several businesses |
| `referentie/<taal>/04-*` | Finding the secret calendar link (Google, Outlook, Apple) and the email server details per host |
| `referentie/<taal>/05-*` | When it does not work: the most common problems |
| `referentie/<taal>/06-*` | A paragraph for their privacy policy |
| `referentie/<taal>/07-*` | Putting the calendar on their own site: a button, a script line (WordPress, custom sites) or a frame (Wix, Squarespace, Jimdo). Offer this after the test booking works |
| `referentie/antwoorden-voorbeeld.json` | The answers file for `maak.py` |
| `sjabloon/afspraak/` | The app (PHP and JS): booking page, admin screen, check page, scheduler, texts in three languages |
| `scripts/maak.py` | Turns the answers into a ready folder and zip, with checks, and a separate `geheim.php` with a new admin key |
| `scripts/test.php` | Tests the engine, the calendar reading and every email in all three languages |
| `scripts/sleutels.py` | Checks that every text has an English and Spanish translation |

Reference folders: `referentie/nl/`, `referentie/en/`, `referentie/es/`.

## Boundaries

- No payment at booking. Paid sessions: let them pay first (for example a payment link) and send the booking link afterwards, or keep a paid scheduling tool for those.
- No group events or classes with several people per slot.
- It does not write to their calendar directly; the appointment arrives in their calendar through the invite email. If they do not accept or see that invite, the booking still exists in the admin screen and still blocks the time on the page.
- Medical or therapy notes do not belong in the booking questions. Ask only what is needed to prepare.
