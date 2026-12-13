# 05 When it does not work

Always open the check page first (`/afspraak/controle.php`). In most cases it already tells you what is wrong. These are the most common problems.

## 1. The page shows no times, or "No times available right now"
- In the admin screen, check the appointment type: are your hours right, and is "How far ahead" not too short?
- Is there a "Not after" date that has already passed?
- Is your calendar really full? Appointments marked "busy" count too. Set private appointments that should not block your time to "free" or "available".
- Does it say "My calendar can't be reached right now"? Then the iCal address is wrong. Copy it again (see `04`) and put it in `geheim.php`.

## 2. Emails do not arrive
- Check the spam folder, yours too.
- Send a test email from the check page. If it fails, the reason is in `mail-fouten.log` in your data folder. "Authentication failed" means the username or password is wrong (for Gmail: use an app password).
- Test email arrives, but clients find it in spam? Use your own mail server (SMTP) instead of PHP mail(), and ask your host whether SPF and DKIM are set up for your domain.

## 3. No reminders go out
- Almost always: the scheduler (cron job) is not running. The check page shows when it last ran. See steps 6 to 8 of the install guide.
- Was the appointment booked less than 24 hours ahead? Then only the 2-hour reminder goes; the confirmation was just sent.
- Are reminders switched on for this appointment type? Check the admin screen.

## 4. "The calendar isn't set up yet"
- `geheim.php` is not on the server, or the admin key is shorter than 16 characters.
- Is `geheim.php` outside the web folder? Then check the path at `AF_GEHEIM_PAD` at the top of `lib.php`.

## 5. You see code, a blank page or "Internal Server Error"
- The PHP version is too old. Set it to 8.1 or newer in your hosting control panel (Hostinger: "Advanced", "PHP Configuration"; cPanel: "Select PHP Version" or "MultiPHP Manager").
- A file was only half uploaded. Upload the folder again.
- Did you change `instellingen.php` yourself? A forgotten comma or quote breaks the page. Show the file to Claude.

## 6. A guest sees "A lot of requests are coming in right now" or "Please slow down"
- The page slows down when an unusual number of bookings comes in: 3 bookings per email address per day, 8 per connection per day, and 30 per hour or 80 per day for all guests together. When that last limit is hit you get an email, and the admin screen shows a notice.
- Check in the admin screen whether these are real people. If they are fake bookings, cancel them; the limit reopens by itself (after an hour, at most after a day).
- You can always book someone in yourself in the admin screen.
- If you really expect that many bookings in a day, raise the numbers with `remmen` in `instellingen.php` (see `03`).
- A guest can move an appointment 3 times a day and 6 times in total. After that the page asks them to email you. You then cancel the appointment in the admin screen and book the person in again there ("Book someone in"). The Move button in the admin screen uses the same link as the guest, so it counts too.

## 7. A guest sees "Open the link in your email again"
- The personal code is only in the link in the confirmation email. The page removes it from the address bar, so that it does not end up in statistics or with other people. Someone who then copies the address or saves it as a bookmark is missing the code. Clicking the link in the email again solves it.

Stuck? Take a screenshot of the check page and show it to Claude.
