# 04 Connecting your calendar and your email

## The secret iCal address of your calendar

The page only reads your calendar, through a secret address your calendar creates itself. That is how it knows when you are busy. It looks at most once every few minutes; if your calendar cannot be reached for a while, it uses a copy of at most six hours old. So if you only just added something yourself, someone may very occasionally still book that time. The address must work over https. It cannot add or change anything in your calendar. Share this address with nobody else.

**Google Calendar** (on a computer)
1. Open calendar.google.com, click the gear icon top right and choose "Settings".
2. On the left, under "Settings for my calendars", click your calendar.
3. Scroll to "Integrate calendar" and copy the "Secret address in iCal format".
4. No such field, and you use Google Workspace (a business account)? Then sharing is switched off. The admin turns it on in admin.google.com, "Apps", "Google Workspace", "Calendar", "Sharing settings", external sharing set to "Share all information" or "Only free/busy". Your calendar does not become public.

**Outlook and Microsoft 365** (outlook.com or Outlook on the web)
1. Click the gear icon, "Calendar", "Shared calendars".
2. Under "Publish a calendar": choose your calendar and "Can view when I'm busy". That is enough and best for your privacy.
3. Click "Publish" and copy the **ICS** link (not the HTML link).

**Apple Calendar (iCloud)**
1. Open the Calendar app on your Mac. Right-click your calendar and choose "Share Calendar".
2. Switch on "Public Calendar" and copy the address (it starts with `webcal://`; that is fine).
3. Note: anyone with this address can read your appointments. Share it with nobody.

Several calendars (work and private)? Use the one with your work appointments. If private appointments should block your times too, use the calendar where everything comes together.

## Your mail server details

The page sends email through your own mailbox, so the email comes from your own address and arrives properly. You need: the **mail server** (host), the **port**, your **username** (almost always your full email address) and your **password**.

| Where your email is | Mail server | Port |
|---|---|---|
| Hostinger | `smtp.hostinger.com` | 465 |
| Gmail or Google Workspace | `smtp.gmail.com` | 465, with an **app password** |
| Microsoft 365 or Outlook.com | `smtp.office365.com` | 587 |
| IONOS | `smtp.ionos.com` (or `.co.uk`, `.es`, `.de`) | 465 |
| cPanel hosts (SiteGround, Bluehost, GoDaddy, Namecheap...) | usually `mail.yoursite.com`; in cPanel under "Email Accounts", "Connect Devices" | 465 |
| Zoho Mail | `smtp.zoho.eu` or `smtp.zoho.com` | 465 |

Always check your host's help page (search for "SMTP settings"): hosts change this now and then.

**Gmail and Google Workspace:** your normal password does not work. Switch on 2-Step Verification in your Google account, go to myaccount.google.com/apppasswords, create an app password ("booking page") and use those sixteen letters as the password.

**Microsoft 365:** sending through SMTP is sometimes switched off. The admin turns it on per mailbox in the Microsoft 365 admin center ("Authenticated SMTP"). If that is not possible, use your host's mailbox instead.

## The data folder

The data folder holds the bookings, the appointment types from the admin screen, the log of failed emails, the scheduler's timestamp and the folder `kopie`. Every day the scheduler puts a backup copy of your appointments and appointment types in `kopie`; it stays for a week. If a file gets damaged, booking stops, you get an email and you put back the newest copy (see `05`, point 8). Include the data folder in your host's backup too.

- **Best:** a folder next to your web folder, for example `/home/<user>/domains/booking.<site>/afspraak-data`. Nobody can open it over the internet. Fill in the path at `data` in `geheim.php`.
- **If that is not possible:** leave `data` empty. The page then creates a folder `data` next to `api.php` itself, with an `.htaccess` file that keeps visitors out. That works on hosts with Apache or LiteSpeed (most of them). On a host with only nginx, `.htaccess` does not work; the check page detects that and shows it in red. The scheduler also tests it once a day: if the folder can be read over the internet, you get an email. Then choose a folder outside the web folder after all, or ask your host how to protect a folder.
