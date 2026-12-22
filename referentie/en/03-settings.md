# 03 The settings explained

There are two settings files. `maak.py` fills them in, except the password of your mailbox: you put that in `geheim.php` on the server yourself (step 5 of `02`); later you change them in your host's File Manager (right-click, "Edit") or let Claude make a new version. The setting names are Dutch (the code is), the values are yours.

## instellingen.php (no secrets)

| Setting | What it does |
|---|---|
| `taal` | `nl`, `en` or `es`: the language of the page, the emails and the admin screen. |
| `tijdzone` | Your time zone, for example `Europe/London`. Guests in another time zone see times in their own time. |
| `pagina_url` | The full address of the page, ending in `/`. It appears in every email. |
| `eigenaar` | Your name, your first name (under every email), your email address (sender) and your calendar address (every booking sends an invite there). |
| `afsluiting` | The sign-off above your name. Empty = "Warm regards," (Dutch "Warme groet,", Spanish "Un abrazo,"). |
| `foto` | Address (https) of a square photo. Shown round on the page and under every email. Empty = no photo. |
| `over_mij` | One line under your name on the page. |
| `kleuren` | **Only your accent colour**: `accent` for buttons and the selected day, `accent_tekst` for the text on those buttons (white on a dark colour, dark on a light one). The background stays a calm, cool light tone with white panels; you do not change that in the settings. Put your own brand colour here. |
| `vergaderlink`, `vergader_naam` | Your fixed video call link (Zoom, Google Meet, Teams) and what it is called on the page. |
| `geheim_pad` | Where `geheim.php` is on the server, for example `/home/user/geheim.php`. Empty = in the folder of the page, next to `lib.php`. It stays in place when you update the page. |
| `merken`, `standaard_merk` | Your business or businesses. Per business: name, sender name, contact address, website, privacy link, footer. With one business you see nothing of this. With two or more you choose the business per appointment type, and the list of a second business opens with `?m=<key>`. |
| `herinneringen_standaard` | Reminders for every appointment type: by default 24 and 2 hours before. |
| `max_afspraken_per_dag` | At most this many appointments a day, across all types. `null` = no maximum. |
| `standaard` | Your regular working hours (`rooster`), break before and after (`buffer_voor_min`, `buffer_na_min`), minimum notice (`min_aankondiging_uur`), how far ahead (`horizon_dagen`) and how often a start time (`stap_min`). Each appointment type can override this. |
| `soorten` | The starting set of appointment types. After the first change in the admin screen, the admin screen's versions apply (they are then stored in `soorten.json` in the data folder). |

### Extra, only if you need it (since 1.1)

These two are not in the file and do not have to be. Without them the defaults apply.

| Setting | What it does |
|---|---|
| `'logo' => 'https://...'` inside a business under `merken` | Your logo above every email, 150 pixels wide. Without a logo it shows the name of your business with a dot in your accent colour. |
| `'remmen' => [...]` | The limits against abuse: `per_email_per_dag` (3 per email address per day), `per_verbinding_per_dag` (8 per connection per day), `gasten_per_uur` (30 for all guests per hour) and `gasten_per_dag` (80 per day). Above those numbers a guest is asked to email you. Only raise them if you really expect that many bookings in a day. What you book in yourself in the admin screen does not count. If your site sits behind Cloudflare or another extra layer, every visitor may have the same address for the page, and `per_verbinding_per_dag` then applies to all guests together. The check page warns you about that. Ask your host to pass on the real visitor address, or set this number equal to `gasten_per_dag`. That second option only helps for bookings: the limit on wrong admin keys then also applies to everyone together, so a stranger can lock you out for fifteen minutes (see `05`, point 4). |

Breaks overlap: between two appointments there is the larger of the two breaks, not the sum. With 10 minutes before and 10 minutes after, there are 10 minutes between two appointments.

## geheim.php (share with nobody)

| Setting | What it does |
|---|---|
| `sleutel` | Your admin key: at least 24 random characters, a shorter one does not work. Opens the admin screen and the check page. |
| `ical` | The secret iCal address of your calendar (see `04`). Empty = the page does not look at your calendar. |
| `data` | The full path to your data folder outside the web folder. Empty = the protected folder `data` in the folder of the page. |
| `smtp` | Your mail server: `host`, `poort` (port, 465 or 587), `beveiliging` (`ssl` for 465, `tls` for 587), `gebruiker` (username, usually your full email address) and `wachtwoord` (password). Empty = the page uses your host's PHP mail(); that sometimes works, but emails then land in spam more often. |

Ideally `geheim.php` also lives outside your web folder. Then fill in the full path at `geheim_pad` in `instellingen.php`. `maak.py` does that for you when you put `geheim_pad` in the answers. Up to version 1.2.2 this path was at the top of `lib.php` (`AF_GEHEIM_PAD`); an update replaces `lib.php`, so copy your path over first.

## Changing texts

All texts of the page and the emails are in the code (Dutch) and in `teksten.php` (English and Spanish). To say something differently in English, change the translation on the right in `teksten.php`, never the Dutch sentence on the left.
