# AA Events: website, booking system and control panel

A premium coffee, tea, juice and mocktail stall website for Lahore. Built with Laravel 12, Filament 5 (control panel), MySQL, Blade, Tailwind and Alpine. It runs on ordinary **shared hosting**: no Redis, no Supervisor, no VPS.

**What is inside:** home, menu, gallery, about, contact, a booking form with price estimate, 12 SEO pages (5 services + 7 Lahore areas), privacy and terms pages, a control panel (bookings, calendar, menu, photos, reviews, FAQs, page texts, messages, settings, colours, home video), emails, two-step login, sitemap and robots.

Other files you should know about:

| File | What it is for |
|---|---|
| `LAUNCH_CHECKLIST.md` | Your step-by-step list before and on launch day |
| `SEO_CHECKLIST.md` | Google steps after launch |
| `.env.example` | All settings, explained line by line |
| `deploy/build-release.ps1` | Makes a ready-to-upload zip |

---

## 1. Run it on your own computer

You need PHP 8.2+, Composer, Node.js and MySQL (XAMPP is fine).

```bash
composer install
copy .env.example .env          # Windows  (Mac/Linux: cp .env.example .env)
php artisan key:generate
# create an empty MySQL database called aa_events, then put the DB_ details in .env
php artisan migrate --seed
php artisan storage:link
npm install
npm run build                   # or: npm run dev while you work on the design
php artisan serve               # open http://127.0.0.1:8000
```

* Control panel: `/control-panel` (the address is `ADMIN_PATH` in `.env`).
* The first owner account comes from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`. Leave the password empty and a random one is shown once when you seed.
* Re-running `php artisan db:seed --class=AdminUserSeeder` updates that account. It never wipes data.
* Use `php artisan serve`, not `php -S`: the control panel needs Laravel's own router.
* Tests: `php artisan test`. They use an in-memory database and **never touch your real data**.
* While `MAIL_MAILER=log`, emails (including the login code) are written to `storage/logs/laravel.log`.

---

## 2. Email (very important for a booking website)

By default emails are **not sent**, only logged. To send real emails, edit `.env`:

**Gmail (free):** turn on 2-step verification on the Google account, create an *App password* (Google Account > Security > App passwords), then:
```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=yourname@gmail.com
MAIL_PASSWORD=your-16-letter-app-password
MAIL_FROM_ADDRESS=yourname@gmail.com
```
**Brevo (free plan):** brevo.com > SMTP & API > SMTP. Use `smtp-relay.brevo.com`, port `587`, your login email and the **SMTP key** (not your account password). Verify your sender address in Brevo.

Then run:
```bash
php artisan config:clear
php artisan aa:mail-test you@gmail.com
```
It prints your email settings (password hidden), sends a branded test email, and explains common errors in plain words. Also set `ADMIN_NOTIFICATION_EMAIL` (where "new booking" alerts go).

How emails are sent: the admin login code is sent instantly. Booking emails go into a queue and a **cron job** sends them within a minute (section 4).

---

## 3. Put it on shared hosting (cPanel style), exact steps

### The easy way: build a release zip on your computer
```powershell
powershell -ExecutionPolicy Bypass -File deploy\build-release.ps1
```
This builds the CSS/JS, installs only the live PHP packages and creates `release\aa-events-release-<date>.zip` with **no** `node_modules`, tests, `.env` or dev files. Inside the zip:

```
aa-events/     the program files
public_html/   the public files (index.php is already edited to point at ../aa-events)
```

### Upload layout (important: the program folder stays OUTSIDE the public folder)
```
/home/YOURUSER/
    aa-events/        <- everything from the zip's aa-events folder
    public_html/      <- everything from the zip's public_html folder
```
This keeps `.env`, your code and your database password away from the internet.

### Steps
1. **PHP version:** in cPanel choose *Select PHP Version* and pick **8.2 or newer**. Make sure these are ticked: `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `gd` (with WebP), `intl`, `zip`, `curl`, `exif`, `bcmath`.
2. **Upload limits (PHP options):** `upload_max_filesize = 32M`, `post_max_size = 40M`, `memory_limit = 256M`.
3. **Database:** cPanel > *MySQL Databases*: create a database and a user, add the user to the database with all privileges. Note the three names and the password.
4. **Upload** the two folders as shown above (use File Manager "Upload" of the zip, then *Extract*, or FTP).
5. **Settings file:** in `aa-events/` copy `.env.example` to `.env` and edit it (File Manager > Edit). At least set:
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://www.yourdomain.pk`, the `DB_` details, `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=error`, `GALLERY_PLACEHOLDERS=false`, a **strong** `ADMIN_PASSWORD`, `ADMIN_EMAIL`, `ADMIN_NOTIFICATION_EMAIL`, and the email settings from section 2.
6. **Set up the site** (cPanel > *Terminal*, or ask your host to run these):
   ```bash
   cd ~/aa-events
   php artisan key:generate
   php artisan migrate --force --seed
   php artisan storage:link
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Then **remove the `ADMIN_PASSWORD` line from `.env`** and run `php artisan config:cache` again.
   *No terminal?* Ask your host's support to run these commands, or tell me and we will add a one-time web installer.
7. **Folder permissions:** `storage/` and `bootstrap/cache/` (and everything inside) must be writable: set to `775`.
8. **HTTPS:** install the free SSL certificate (cPanel > *SSL/TLS Status* > *Run AutoSSL*). When https works, open `public_html/.htaccess` and remove the `#` from the lines under "Optional: send everyone to https", so http always redirects to https.
9. **Cron jobs:** see section 4.
10. **Check everything:** `php artisan aa:check`. It lists what is still wrong in plain words (FAIL = fix now, WARN = please review).

### Doing it by hand (without the zip)
On your computer run `npm run build` and `composer install --no-dev --optimize-autoloader`. Upload the project into `aa-events/` **except** `public/`, `node_modules/`, `tests/`, `.env` and `storage/logs`. Upload the *contents* of `public/` (including the `build` folder) into `public_html/`. Edit `public_html/index.php` and change the three paths:
```php
require __DIR__.'/../aa-events/vendor/autoload.php';
$app = require_once __DIR__.'/../aa-events/bootstrap/app.php';
// and the maintenance line: __DIR__.'/../aa-events/storage/framework/maintenance.php'
```

### Photos not showing?
`php artisan storage:link` makes `public_html/storage` point to your uploads. If your host blocks symbolic links, create the folder `public_html/storage` and copy `aa-events/storage/app/public/*` into it after each upload batch (or ask the host to allow symlinks).

### Domain in a subfolder or `www`
Point your domain's document root to `public_html`. If you use both `domain.pk` and `www.domain.pk`, choose one and redirect the other in cPanel (*Redirects*). Use that same address in `APP_URL`.

---

## 4. Cron jobs (the "robot" that sends emails and runs tasks)

cPanel > *Cron Jobs*. Add both, **every minute** (`* * * * *`). Replace `YOURUSER`, and use the PHP path your host shows (often `/usr/local/bin/php`, or `/opt/cpanel/ea-php82/root/usr/bin/php`):

```
* * * * * /usr/local/bin/php /home/YOURUSER/aa-events/artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
* * * * * /usr/local/bin/php /home/YOURUSER/aa-events/artisan schedule:run >> /dev/null 2>&1
```
The first sends booking and message emails. The second runs scheduled tasks. Without them, booking emails stay waiting in the queue.

---

## 5. Backups and restoring

Back up **two things**, at least weekly (and before every update):

1. **The database:** cPanel > *Backup* > *Download a MySQL Database Backup*, or phpMyAdmin > Export (SQL).
2. **The photos:** download the folder `aa-events/storage/app/public` (menu, gallery, hero and sharing images).
3. Also keep a copy of your `.env` file somewhere private (passwords in a password manager).

**Restore:** upload the program files as in section 3, put the `.env` back, import the SQL file in phpMyAdmin (*Import*) into an empty database, copy the photos back into `aa-events/storage/app/public`, then run `php artisan storage:link` and `php artisan config:cache`. Do **not** run `migrate --seed` over a restored database.

---

## 6. Updating the site later

1. On your computer make the change, run `php artisan test`, then build a new zip with `deploy\build-release.ps1`.
2. **Back up** the database and photos first (section 5).
3. Upload the new `aa-events/` files over the old ones **but keep** `.env` and `storage/` (the zip has no `.env` and an empty `storage`, so upload without deleting the existing ones). Upload the new `public_html/` files, keeping `.htaccess` edits (compare first).
4. On the server:
   ```bash
   cd ~/aa-events
   php artisan migrate --force
   php artisan optimize:clear
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
   Never run `--seed` on a live site (it is only for first set-up).
5. Run `php artisan aa:check`.

---

## 7. Controlling the site (for the owner)

Everything is in the control panel: bookings (confirm / cancel / WhatsApp), calendar (block dates), menu and prices, bulk discounts, photo gallery (multi-upload, made web-ready automatically), reviews, questions and answers, page texts and Google info, messages, and **Website settings** (contact details, booking rules, policies, home page video, **website colours**, Google codes).

* **Roles:** Owner can do everything. Staff can add and edit but cannot delete or open Settings. Add staff under *Staff & admins*.
* **Colours:** Settings > Website colours. Changes show immediately. A warning appears if text would be hard to read. "Reset to original colours" restores the maroon and gold design.
* **Home video (best: your own file):** Settings > Home page video > **Your own video file**. Upload an **MP4 or WebM, up to 25 MB**. It starts instantly and is sharper than YouTube. Tips: 1080p (1920 × 1080), a smooth **5 to 8 second loop**, **under 8 MB**, **no sound**. If you have no file, paste a YouTube link instead (used only when no file is uploaded). Switch the video off to show only the poster picture. Upload a landscape **poster picture** too: it shows first and for visitors on slow connections or with "reduce motion".
  To shrink a clip on your computer (free tool *ffmpeg*): `ffmpeg -i myclip.mov -t 8 -vf "scale=1920:-2,fps=30" -an -c:v libx264 -crf 26 -preset slow -movflags +faststart hero.mp4`
* Staff and owner both log in with email + password + a 6-digit code emailed to them.

---

## 8. Something is wrong

| Problem | Try this |
|---|---|
| White page / "Server error" | In `.env` set `APP_DEBUG=true` for a minute to see why (then set it back to `false`). Check `storage/logs/laravel.log` and folder permissions (`775`). |
| Changes in `.env` ignored | `php artisan config:clear` then `php artisan config:cache` |
| No emails arrive | `php artisan aa:mail-test you@gmail.com`; check the cron job runs; look in `storage/logs/laravel.log` |
| Login code never arrives | Same email test; the code email is sent immediately (no cron needed) |
| Booking emails delayed | The queue cron job is missing or the PHP path in it is wrong |
| Photos or video poster missing | `php artisan storage:link` (see "Photos not showing") |
| Image/video upload stuck on "Loading... Waiting for size" or never finishes | (1) Your host's PHP limits are too small: set upload_max_filesize = 32M and post_max_size = 40M. (2) storage/ must be writable (775) so uploads can be staged in storage/app/livewire-tmp. (3) Photos already saved must be reachable: run php artisan storage:link (or copy to public_html/storage). Then php artisan config:clear. |
| Styles look broken | `public_html/build` folder was not uploaded |
| "419 page expired" | The visitor waited too long; they can go back, refresh and send again |
| 404 on every page except home | `public_html/.htaccess` is missing (it is a hidden file: turn on "show hidden files") |

`php artisan aa:check` finds most of these for you.

---

## 9. Security built in

Two-step email login with lock-out, rate limits on login, code, booking and contact forms, honeypot and optional Cloudflare Turnstile, CSRF protection, escaped output and a sanitiser for admin-written page text, upload type checks (no SVG), safe file names, security headers, `noindex` for the control panel, no secrets in the code (all in `.env`), `.env` and hidden files blocked, PHP files blocked in `/storage`, and roles with permission rules. See `LAUNCH_CHECKLIST.md` for the live-site settings that matter most (`APP_DEBUG=false`, https, strong password).

---

## 10. Folder map

```
app/            PHP code (models, services, controllers, control panel)
config/         settings files (config/aa.php holds business defaults)
database/       tables (migrations) and starter content (seeders)
public/         what visitors can reach (index.php, built CSS/JS, images)
resources/      pages (views), CSS, JS, emails
routes/         web addresses
storage/        uploads, logs, cache (must be writable)
tests/          automatic tests
deploy/         release builder
```
