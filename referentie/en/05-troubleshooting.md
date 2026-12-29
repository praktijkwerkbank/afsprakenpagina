# 05 When it does not work

Always open the check page first (`controle.php` after the address of your page). In most cases it already tells you what is wrong. These are the most common problems.

## 1. The page shows no times, or "No times available right now"
- In the admin screen, check the appointment type: are your hours right, and is "How far ahead" not too short?
- Is there a "Not after" date that has already passed?
- Is your calendar really full? Appointments marked "busy" count too. Set private appointments that should not block your time to "free" or "available".
- Does it say "My calendar can't be reached right now"? Then the iCal address is wrong. Copy it again (see `04`) and put it in `geheim.php`.
- Does `controle.php` say your calendar answers but can't be read? Usually it then contains an event that repeats every hour or every minute, an event that repeats in an unusual way, or an event with a time or duration that isn't valid. `controle.php` names the start date of that event if it can be read. Remove it from your calendar or move it to a separate calendar. The page keeps working for at most six hours with the last state it could read and shows no times after that.

## 2. Emails do not arrive
- Check the spam folder, yours too.
- Send a test email from the check page. If it fails, the reason is in `mail-fouten.log` in your data folder. "Authentication failed" means the username or password is wrong (for Gmail: use an app password).
- Test email arrives, but clients find it in spam? Use your own mail server (SMTP) instead of PHP mail(), and ask your host whether SPF and DKIM are set up for your domain.

## 3. No reminders go out
- Almost always: the scheduler (cron job) is not running. The check page shows when it last ran. See steps 7 to 9 of the install guide.
- Was the appointment booked less than 24 hours ahead? Then only the 2-hour reminder goes; the confirmation was just sent.
- Are reminders switched on for this appointment type? Check the admin screen.

## 4. "The calendar isn't set up yet"
- `geheim.php` is not on the server, or it has no admin key (or a very short one). The key needs at least 24 characters: with a shorter one you cannot open the admin screen and the cron link does not work.
- Is `geheim.php` outside the web folder? Then check the path at `geheim_pad` in `instellingen.php`. If this happens right after an update from 1.2.2 or older, your path was at the top of the old `lib.php`: copy it over.
- Does it say "instellingen.php still has example details"? Fill in your own details everywhere it says `example.com`.
- Does it say "Too many wrong keys"? After ten wrong attempts from the same connection, the right key does not work for fifteen minutes either. Waiting is enough.
- Does that message keep coming back while you are not entering anything wrong? Then your site is probably behind Cloudflare or another extra layer, so the page sees everyone as the same connection and someone else can lock you out. In the File Manager, delete the file `sleutel-pogingen.json` in your data folder (the folder at `data` in `geheim.php`; if that is empty, the folder `data` next to `api.php`). This is safe, it only holds counters, and you can log in again straight away. Then ask your host to pass on the real visitor address to PHP (`REMOTE_ADDR`), otherwise it can happen again.

## 5. You see code, a blank page or "Internal Server Error"
- The PHP version is too old. Set it to 8.1 or newer in your hosting control panel (Hostinger: "Advanced", "PHP Configuration"; cPanel: "Select PHP Version" or "MultiPHP Manager").
- A file was only half uploaded. Upload the folder again.
- Did you change `instellingen.php` yourself? A forgotten comma or quote breaks the page. Show the file to Claude.

## 6. A guest sees "A lot of requests are coming in right now" or "Please slow down"
- The page slows down when an unusual number of bookings comes in: 3 bookings per email address per day, 8 per connection per day, and 30 per hour or 80 per day for all guests together. When that last limit is hit you get an email, and the admin screen shows a notice.
- If your site sits behind Cloudflare or another extra layer, the page may see all guests as one and the same connection. Then 8 bookings a day is the maximum for everyone together. See `remmen` in `03`.
- Check in the admin screen whether these are real people. If they are fake bookings, cancel them; the limit reopens by itself (after an hour, at most after a day).
- You can always book someone in yourself in the admin screen.
- If you really expect that many bookings in a day, raise the numbers with `remmen` in `instellingen.php` (see `03`).
- A guest can move an appointment 3 times a day and 6 times in total. After that the page asks them to email you. You then cancel the appointment in the admin screen and book the person in again there ("Book someone in"). The Move button in the admin screen uses the same link as the guest, so it counts too.

## 7. A guest sees "Open the link in your email again"
- The personal code is only in the link in the confirmation email. The page removes it from the address bar, so that it does not end up in statistics or with other people. Someone who then copies the address or saves it as a bookmark is missing the code. Clicking the link in the email again solves it.

## 8. Nobody can book and you got an email about a damaged file
- Booking stops on purpose, so your appointments are not overwritten.
- Open your data folder in the File Manager. Rename the damaged file (for example `boekingen.json` to `boekingen-broken.json`). Then copy the newest file (`boekingen-` with a date) from the `kopie` folder to the data folder and name it `boekingen.json`. Do the same for `soorten.json`.
- Appointments made after that copy are still in your mailbox and your calendar. Book them in again in the admin screen. Delete the broken file once everything is right, because it contains names and addresses.

## 9. Someone asks you to delete their details
- Open the admin screen, Overview tab, and click "Find and delete a person" at the bottom. The appointments, the backup copies and the log lines of that email address are then removed. Also delete the appointment from your calendar and the emails from your mailbox: the page cannot reach those.

## 10. You got an email that your data folder can be read over the internet
Once a day the page tests whether a file in your data folder can be opened over the internet. If it can, you get an email. The page keeps accepting bookings, so fix it soon.
- Move the data folder outside your website, in this order: create a folder next to your web folder (not inside the folder of another website of yours), copy the files from the old data folder into it and enter the new path at `data` in `geheim.php` (step 6 of the step-by-step plan). Then open `controle.php` and check that Data folder is green. Only then delete the old folder. If you remove it earlier, the page creates a new empty folder inside your website.
- Or have your host protect the folder. Then open `controle.php` and check that Data folder is green.
- The test only looks at the address of the page itself. If the folder can also be reached through another domain of yours, the page does not see that.
- The names and email addresses that were already there may have been read. Consider whether you have to report that as a data breach.

Stuck? Take a screenshot of the check page and show it to Claude.
