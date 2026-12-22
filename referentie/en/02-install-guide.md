# 02 The install guide: putting your booking page live

Anyone can do this, even if you have never touched hosting or uploaded files. Claude does most of the work and tells you exactly where to click at every step. One action per step. Each step says what you see when it works, and what to do if it does not.

**Total time: 30 to 60 minutes.** Most of it goes into finding your email details and setting up the scheduler.

## What you need

- [ ] **Hosting with PHP 8.** That is where your website lives. Almost every host has PHP 8. Not sure where your site is? Search your email for invoices mentioning "hosting" or "web hosting".
- [ ] **Your login for your hosting control panel** (at Hostinger it is called hPanel, elsewhere "control panel", "cPanel" or "my account").
- [ ] **Your calendar** (Google, Outlook or Apple), on a computer, not on your phone.
- [ ] **Your email details**: your practice email address and the password of that mailbox.
- [ ] **30 to 60 minutes**, ideally on a computer.

Is your site built with WordPress, Wix or Squarespace? WordPress works, because it runs on normal hosting. Wix and Squarespace do not let you add your own PHP files. Then you need a cheap hosting plan on a subdomain (for example `book.yoursite.com`); Claude helps with that.

## The steps

| # | Step | Time |
|---|---|---|
| 1 | Answer the questions | 10 min |
| 2 | Claude builds your page | 2 min |
| 3 | Log in to your hosting | 2 min |
| 4 | Upload the folder | 5 min |
| 5 | Put the data folder somewhere safe | 5 min |
| 6 | Check page, first time | 3 min |
| 7 | Set up the scheduler (required) | 5 min |
| 8 | Check page, second time (after 15 minutes) | 2 min, plus 15 min waiting |
| 9 | Test booking | 5 min |
| 10 | Add the link to your site | 5 min |
| | **Total** | **about 45 minutes of work, plus 15 minutes waiting** |

### Step 1. Answer the questions (10 min)
Claude asks the questions one by one (see `01`). Keep your calendar and mailbox nearby.
- **Works:** Claude sums up what your page will be and says it will build it now.
- **If not:** if you do not know something (for example your mail server), just say so. Claude works it out with you or leaves it empty for now.

### Step 2. Claude builds your page (2 min)
Claude fills in everything and gives you two things: the zip file `afspraak.zip` (the page, without secrets) and a separate file `geheim.php`. `geheim.php` holds your **admin key** and your secret calendar address.
- **Do now:** open `geheim.php` on your computer with Notepad (Windows) or TextEdit (Mac). Copy what is between the quotes after `'sleutel' =>` into your password manager. That key opens your admin screen. Share this file with nobody and never put it in a zip.
- **Works:** both files are on your computer and your key is saved.
- **If not:** if Claude cannot create files, you get them one by one as text. Claude tells you the name of each file.

### Step 3. Log in to your hosting (2 min)
Log in to your hosting control panel and open the **File Manager**.
- **Hostinger:** hPanel, choose your site under "Websites", click "Manage", then "Files" and "File Manager" on the left.
- **cPanel hosts** (SiteGround, Bluehost, GoDaddy, Namecheap and many others): in cPanel or Site Tools, click "File Manager".
- **IONOS:** "Hosting", "Webspace" (Webspace Explorer).
- **TransIP, one.com, Strato:** control panel, "Web hosting" or "Hosting", then "Files", "File Manager" or "Webspace Explorer".
- **Any other host:** look in the menu for "Files", "File Manager" or "Webspace".
- **Works:** you see a list of folders, including `public_html` (sometimes `www`, `htdocs` or `httpdocs`). That is your **web folder**: everything in it can be seen on the internet.
- **If not:** take a screenshot and show it to Claude.

### Step 4. Upload the folder (5 min)
Open your web folder (`public_html`). Click "Upload" and choose `afspraak.zip`. Then right-click the zip file and choose "Extract".

Then do these three things, in this order:
1. **Delete `afspraak.zip`** from `public_html` (right-click, "Delete"). Anyone who guesses the name can download anything in your web folder.
2. Open the `afspraak` folder and upload the separate file `geheim.php` there, next to `api.php`.
3. Right-click `geheim.php`, choose "Edit" and fill in your mailbox password yourself at `wachtwoord`, between the quotes. Do not paste it in the chat. If your password contains a `'` or a `\`, put a `\` in front of it. Save.

- **Works:** your web folder now has a folder `afspraak` with, among others, `index.html`, `api.php` and a folder `beheer`, and `afspraak.zip` is gone. Open `https://yoursite.com/afspraak/` in your browser: you see your page (there may still be a message; we fix that in steps 6 and 8).
- **If not:**
  - Files ended up in `afspraak/afspraak/`? Move the inner folder one level up.
  - Cannot extract? Unzip on your computer and upload the `afspraak` folder as a whole.
  - Seeing "404"? The folder is not in the web folder. Check step 3.
- **Route A, if Claude has a connection to your hosting:** Claude uploads the files itself, one by one. Claude never uses "replace whole website".

### Step 5. Put the data folder somewhere safe (5 min)
Bookings (names, email addresses) go into a **data folder**. It belongs outside your web folder, so nobody can open it over the internet.
- **Do:** in the File Manager, go one level up, to the folder that contains `public_html`. Make sure you are really out of `public_html`, also when your page is on a subdomain. Create a new folder `afspraak-data` there. Claude then asks for the full path (shown at the top of the File Manager, for example `/home/u123456789/domains/yoursite.com/afspraak-data`) and tells you which line to put at `data` in `geheim.php` on the server (right-click, "Edit").
- **Not possible** (some hosts do not let you outside the web folder): skip this step. The page then creates a protected folder `afspraak/data` itself. The check page tests that it is really closed.
- **Works:** in step 6, "Data folder" is green.

### Step 6. Check page, first time (3 min)
Open `https://yoursite.com/afspraak/controle.php`, enter your admin key, tick "Also send a test email to myself" and click "Check".
- **Works:** most points are green and a test email arrives within a few minutes. **"Scheduler (cron job)" is still red: that is normal**, you set it up in the next step.
- **Do now:** at "Scheduler", copy the line that starts with `php /` (the **cron command**) and also the link with `token=` (the **cron link**). You need them in step 7. Claude can also copy them for you from a screenshot.
- **If not:** other red points? Fix those first, from top to bottom. Each point says what to do. No test email? Check your spam folder, then `05`.

### Step 7. Set up the scheduler (5 min, REQUIRED)
The **scheduler** (hosts call it a **cron job**) is an alarm clock that starts `cron.php` every 15 minutes. That sends the reminders and follow-up messages. **Without the scheduler, not a single reminder goes out.**
- **Hostinger:** hPanel, your site, "Advanced", "Cron Jobs". Choose "Custom" and paste the cron command from step 6 as the command, with `/usr/bin/` in front: `/usr/bin/php /home/.../public_html/afspraak/cron.php`. Time: every 15 minutes (minute `*/15`, the rest `*`). Save.
- **cPanel hosts:** cPanel, "Cron Jobs", "Add New Cron Job", common setting "Every 15 minutes" (or minute `*/15`), paste the cron command.
- **TransIP, one.com, Strato, IONOS:** look for "Cron jobs" or "Scheduled tasks". If you can enter a command, paste the cron command. If you can only enter a web address, paste the cron link.
- **No cron jobs at your host:** create a free account at **cron-job.org**, make a "cronjob" with the cron link from step 6 and choose "every 15 minutes".
- **Works:** your host or cron-job.org lists the scheduler, set to every 15 minutes.
- **If not:** take a screenshot of the cron job screen and show it to Claude.

### Step 8. Check page, second time (2 min, after 15 minutes)
Wait 15 minutes, open `controle.php` again and click "Check".
- **Works:** everything is green, including "Scheduler (cron job)": "Ran ... minutes ago" (orange is fine if you know what it means). Only now is the installation finished.
- **If not:** scheduler still red after 20 minutes? Look for an error message at your cron job (Hostinger: "View output") and show it to Claude. Also check that you copied the whole cron command.

### Step 9. Test booking (5 min)
Open `https://yoursite.com/afspraak/` and book an appointment with your own email address. Put `TEST ` before your name (for example "TEST Emma"), so no follow-up message goes out.
- **Works, this is what you see:**
  1. On the page: "You're booked".
  2. In your mailbox: a confirmation with your appointment, a button for the video call (or the address) and an attached invite.
  3. In your calendar: the appointment, within a few minutes (through the invite to your calendar address).
  4. In the admin screen (`/afspraak/beheer/`): the appointment, with the confirmation and the planned reminders under "Emails".
- Then cancel it with the link in the email. **Works:** you get a cancellation email and the appointment disappears from your calendar.
- **If not:** see `05`.

### Step 10. Add the link to your site (5 min)
Add a button on your website to `https://yoursite.com/afspraak/` (or to one appointment type: `.../afspraak/?s=free-intro-call`). Claude writes a button text and a sentence for your site, your emails and your bio.

**Done.** New appointment types, other hours and reminders are all managed in the admin screen from now on.
