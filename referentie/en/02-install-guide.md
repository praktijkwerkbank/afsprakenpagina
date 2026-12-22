# 02 The install guide: putting your booking page live

Anyone can do this, even if you have never touched hosting or uploaded files. Claude does the preparation and tells you exactly where to click at every step. In your hosting control panel you do the clicking yourself. One action per step. Each step says what you see when it works, and what to do if it does not.

**Total time: 30 to 60 minutes.** Most of it goes into finding your email details and setting up the scheduler.

## What you need

- [ ] **Hosting with PHP 8.** That is where your website lives. Almost every host has PHP 8. Not sure where your site is? Search your email for invoices mentioning "hosting" or "web hosting".
- [ ] **Your login for your hosting control panel** (at Hostinger it is called hPanel, elsewhere "control panel", "cPanel" or "my account").
- [ ] **Your calendar** (Google, Outlook or Apple), on a computer, not on your phone.
- [ ] **Your email details**: your practice email address and the password of that mailbox. You will type that password into a file on your server yourself (step 5). It never goes through the chat.
- [ ] **30 to 60 minutes**, ideally on a computer.

Is your site built with WordPress, Wix or Squarespace? WordPress works, because it runs on normal hosting. Wix and Squarespace do not let you add your own PHP files. Then you need a cheap hosting plan that the subdomain (for example `booking.yoursite.com`) points to; Claude helps with that.

In this guide `booking.yoursite.com` stands for the address of your page. Read your own address there.

## The steps

| # | Step | Time |
|---|---|---|
| 1 | Answer the questions | 10 min |
| 2 | Claude builds your page | 2 min |
| 3 | Log in to your hosting | 2 min |
| 4 | Create a subdomain | 5 min |
| 5 | Upload the files | 5 min |
| 6 | Put the data folder somewhere safe | 5 min |
| 7 | Check page, first time | 3 min |
| 8 | Set up the scheduler (required) | 5 min |
| 9 | Check page, second time (after 15 minutes) | 2 min, plus 15 min waiting |
| 10 | Test booking | 5 min |
| 11 | Add the link to your site | 5 min |
| | **Total** | **about 50 minutes of work, plus 15 minutes waiting** |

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
Log in to your hosting control panel yourself. Claude does not click here and does not ask for your login: you click, Claude says where. Then find the **File Manager**, because you need it in step 5.
- **Hostinger:** hPanel, choose your site under "Websites", click "Manage", then "Files" and "File Manager" on the left.
- **cPanel hosts** (SiteGround, Bluehost, GoDaddy, Namecheap and many others): in cPanel or Site Tools, click "File Manager".
- **IONOS:** "Hosting", "Webspace" (Webspace Explorer).
- **TransIP, one.com, Strato:** control panel, "Web hosting" or "Hosting", then "Files", "File Manager" or "Webspace Explorer".
- **Any other host:** look in the menu for "Files", "File Manager" or "Webspace".
- **Works:** you see a list of folders, including `public_html` (sometimes `www`, `htdocs` or `httpdocs`). That is the **web folder** of your website: everything in it can be seen on the internet. You will not put anything in it, because your booking page gets its own folder.
- **If not:** take a screenshot and show it to Claude.

### Step 4. Create a subdomain (5 min)
Your page gets its own address, for example `booking.yoursite.com`, with its own folder next to your website. That keeps your website intact, and a leak in your website cannot reach your bookings through the same address. Make a backup of your website first, unless your host already does that every day.
- **Hostinger:** "Websites", "Create site", choose "PHP/HTML website", enter `booking.yoursite.com` as the domain and choose "Start empty". Your subdomain is then in the list as a website of its own, with its own folder. Preferably not through "Add subdomain", because that puts the folder inside the one of your website. If "Create site" is not possible in your plan, you may do it that way.
- **cPanel hosts:** "Domains", "Create a New Domain", enter `booking.yoursite.com` and untick "Share document root". Keep the suggested folder.
- **TransIP:** your web hosting package, "Site", "Domains & SSL", "Add website", choose your domain, "Use a subdomain" and keep the suggested folder (in `subsites`).
- **IONOS, one.com, Strato or any other host:** look in the menu for "Subdomains" or "Domains", create `booking` and give it a new folder of its own.
- **DNS:** your host usually takes care of this. If your DNS is with another company, you add one record there yourself, only for `booking`, with the value your host gives you. If there is already a record with that name and a different value, stop and ask first. Never change the other records, because your email depends on them.
- **Works:** open `https://booking.yoursite.com/`. You see an empty page or a welcome page from your host, with a padlock in the address bar. This can take a few minutes, sometimes a day.
- **If not:**
  - No padlock? Look for "SSL" in the control panel and switch it on for the subdomain.
  - Does the folder of your subdomain end up inside `public_html` after all? That is fine, the address is still separate. But do put the data folder of step 6 outside it.
  - **Exception:** if your host cannot create a subdomain at all, the page may go in a folder inside your website: `https://yoursite.com/afspraak/`. That is second best: it then shares its address with your site, so a leak in your site (for example in a WordPress plugin) can reach your admin key and your bookings. Tell Claude, and it makes the files again for that address.

### Step 5. Upload the files (5 min)
In the File Manager, open the web folder of your **subdomain**. At Hostinger, choose the website `booking.yoursite.com` under "Websites" and open `public_html` there. At other hosts it is the folder you chose in step 4. Check carefully that you are not in the folder of your normal website: the zip holds an `index.html`, and that would replace your home page. If there is already a welcome file from your host (such as `default.php` or `index.php`), delete it.

Click "Upload" and choose `afspraak.zip`. Then right-click the zip file and choose "Extract", into this same folder.

Then do these three things, in this order:
1. **Delete `afspraak.zip`** (right-click, "Delete"). Anyone who guesses the name can download anything in a web folder.
2. Upload the separate file `geheim.php` into the same folder, next to `api.php`.
3. Fill in the password of your mailbox yourself. Right-click `geheim.php` and choose "Edit". Look for the word `wachtwoord` (Dutch for password), near the bottom. After it are two quotes with nothing between them: `'wachtwoord' => ''`. Type your password between them and save. Do not paste it in the chat and do not take a screenshot of this file. If your password contains a `'` or a `\`, put a `\` in front of it. If you use Gmail, you need an app password (see `04`).

- **Works:** the folder now has, among others, `index.html`, `api.php`, `geheim.php` and a folder `beheer`, and `afspraak.zip` is gone. Open `https://booking.yoursite.com/` in your browser: you see your page (there may still be a message; we fix that in steps 7 and 9).
- **If not:**
  - Files ended up one folder too deep? Move them to the web folder of your subdomain.
  - Cannot extract? Unzip on your computer and upload all the files and folders inside.
  - Seeing "404" or still the welcome page? The files are in another folder. Check step 4.
  - Forgot to fill in your password? Then "Mail" is red in step 7, with the explanation next to it.
- **Did you choose the exception** (a folder inside your website)? Then extract the zip in the web folder of your website. A folder `afspraak` appears, and `geheim.php` goes into that folder. In the next steps, read `yoursite.com/afspraak/` where it says `booking.yoursite.com/`.
- **Would you rather have Claude upload?** That is possible, if you choose it. Safest is a separate FTP or SFTP account that can only reach the folder of this page. You enter its password in the program itself, not in the chat. A connection with your hosting (for example the Hostinger one) can also reach your website and the rest of your hosting; Claude says so first and waits for your yes. Claude then uploads the files one by one and never uses "replace whole website". The subdomain, your DNS, your email password and the scheduler remain yours to do.

### Step 6. Put the data folder somewhere safe (5 min)
Bookings (names, email addresses) go into a **data folder**. It belongs outside your web folder, so nobody can open it over the internet.
- **Do:** in the File Manager, go one level up from the web folder of your subdomain. If the path at the top still contains `public_html` anywhere, go further up until that word is gone. Create a new folder `afspraak-data` there. Claude then asks for the full path (shown at the top of the File Manager, for example `/home/u123456789/domains/booking.yoursite.com/afspraak-data`) and tells you which line to put yourself at `data` in `geheim.php` on the server (right-click, "Edit").
- **Not possible** (some hosts do not let you outside the web folder): skip this step. The page then creates a protected folder `data` itself, next to `api.php`. The check page tests that it is really closed.
- **Works:** in step 7, "Data folder" is green.

### Step 7. Check page, first time (3 min)
Open `https://booking.yoursite.com/controle.php`, enter your admin key, tick "Also send a test email to myself" and click "Check".
- **Works:** most points are green and a test email arrives within a few minutes. **"Scheduler (cron job)" is still red: that is normal**, you set it up in the next step.
- **Do now:** at "Scheduler", copy the line that starts with `php /` (the **cron command**) and also the link with `token=` (the **cron link**). You need them in step 8. Claude can also copy them for you from a screenshot.
- **If not:** other red points? Fix those first, from top to bottom. Each point says what to do. No test email? Check your spam folder, then `05`.

### Step 8. Set up the scheduler (5 min, REQUIRED)
The **scheduler** (hosts call it a **cron job**) is an alarm clock that starts `cron.php` every 15 minutes. That sends the reminders and follow-up messages. **Without the scheduler, not a single reminder goes out.** You switch it on yourself in your hosting control panel; Claude says where to click.
- **Hostinger:** hPanel, the website of your subdomain, "Advanced", "Cron Jobs". Choose "Custom" and paste the cron command from step 7 as the command, with `/usr/bin/` in front: `/usr/bin/php /home/.../cron.php`. Time: every 15 minutes (minute `*/15`, the rest `*`). Save.
- **cPanel hosts:** cPanel, "Cron Jobs", "Add New Cron Job", common setting "Every 15 minutes" (or minute `*/15`), paste the cron command.
- **TransIP, one.com, Strato, IONOS:** look for "Cron jobs" or "Scheduled tasks". If you can enter a command, paste the cron command. If you can only enter a web address, paste the cron link.
- **No cron jobs at your host:** create a free account at **cron-job.org**, make a "cronjob" with the cron link from step 7 and choose "every 15 minutes".
- **Works:** your host or cron-job.org lists the scheduler, set to every 15 minutes.
- **If not:** take a screenshot of the cron job screen and show it to Claude.

### Step 9. Check page, second time (2 min, after 15 minutes)
Wait 15 minutes, open `controle.php` again and click "Check".
- **Works:** everything is green, including "Scheduler (cron job)": "Ran ... minutes ago" (orange is fine if you know what it means). Only now is the installation finished.
- **If not:** scheduler still red after 20 minutes? Look for an error message at your cron job (Hostinger: "View output") and show it to Claude. Also check that you copied the whole cron command.

### Step 10. Test booking (5 min)
Open `https://booking.yoursite.com/` and book an appointment with your own email address. Put `TEST ` before your name (for example "TEST Emma"), so no follow-up message goes out.
- **Works, this is what you see:**
  1. On the page: "You're booked".
  2. In your mailbox: a confirmation with your appointment, a button for the video call (or the address) and an attached invite.
  3. In your calendar: the appointment, within a few minutes (through the invite to your calendar address).
  4. In the admin screen (`https://booking.yoursite.com/beheer/`): the appointment, with the confirmation and the planned reminders under "Emails".
- Then cancel it with the link in the email. **Works:** you get a cancellation email and the appointment disappears from your calendar.
- **If not:** see `05`.

### Step 11. Add the link to your site (5 min)
Add a button on your website to `https://booking.yoursite.com/` (or to one appointment type: `https://booking.yoursite.com/?s=free-intro-call`). Claude writes a button text and a sentence for your site, your emails and your bio.

**Done.** New appointment types, other hours and reminders are all managed in the admin screen from now on.
