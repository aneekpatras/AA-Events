# Launch checklist for AA Events

Tick each box in order. Items marked **MUST** block launch. You can run `php artisan aa:check` on the server at any time: it checks many of these for you.

## A. Before you upload

- [ ] **MUST** Pick your domain (for example `aaevents.pk`) and make sure it points to your hosting.
- [ ] **MUST** Build the release: `powershell -ExecutionPolicy Bypass -File deploy\build-release.ps1`
- [ ] Back up your own computer's database and photos if you want to keep your test data (you will start fresh online).

## B. On the server

- [ ] **MUST** PHP 8.2 or newer, extensions ticked, upload limit 16M or more (README section 3).
- [ ] **MUST** Database created, `.env` filled in. Required values:
  - `APP_ENV=production`
  - `APP_DEBUG=false`   (never `true` on the live site)
  - `APP_URL=https://www.yourdomain.pk` (your real address, with https)
  - `SESSION_SECURE_COOKIE=true`, `LOG_LEVEL=error`
  - the `DB_` details
  - `GALLERY_PLACEHOLDERS=false`
- [ ] **MUST** Strong admin password (12+ characters, not used anywhere else) in `ADMIN_PASSWORD`, then delete that line after the first set-up.
- [ ] **MUST** `ADMIN_PATH` changed to a secret word (not `admin`). Write the address in your password manager.
- [ ] **MUST** SSL certificate installed and the https redirect switched on in `public_html/.htaccess`.
- [ ] **MUST** Set-up commands run (`key:generate`, `migrate --force --seed`, `storage:link`, caches). README section 3.
- [ ] **MUST** Both cron jobs added (README section 4).

## C. Email

- [ ] **MUST** `MAIL_MAILER=smtp` with Gmail App Password or Brevo (README section 2).
- [ ] **MUST** `php artisan aa:mail-test your@email.com` shows "Done" and the email arrives (check spam).
- [ ] **MUST** `ADMIN_NOTIFICATION_EMAIL` is set to the inbox you check every day.
- [ ] Make a real test booking on the live site with your own email. Confirm that:
  - [ ] the customer email arrives,
  - [ ] the owner alert arrives,
  - [ ] the success page opens WhatsApp with the details,
  - [ ] "Confirm" in the control panel sends the confirmation email.
- [ ] Log in at your secret address: the 6-digit code arrives instantly.

## D. Content and text

- [ ] **MUST** Replace every **[EDIT ME]**: About page story, cancellation rule and advance payment rule (Settings). Run `aa:check` to count what is left.
- [ ] **MUST** Privacy Policy: read it, fill in the [EDIT ME] parts, ideally have a lawyer or knowledgeable friend review it, then delete the [DRAFT] box (Page texts & Google info).
- [ ] **MUST** Delete the 3 **sample customer reviews**. Add only real reviews, and switch on "This is a REAL review" for those only.
- [ ] Upload **real photos** to the Photo gallery and set an event type for each. Upload a real **poster picture** for the home video (Settings > Home page video).
- [ ] Menu: check every drink, price and photo. Check the bulk discounts.
- [ ] Settings: real **phone**, **WhatsApp** (format `923018160621`), **Instagram** and **Facebook** links, public email (optional), min cups, notice days, max bookings per day.
- [ ] Home page video: upload your own MP4/WebM (1080p, 5 to 8 second loop, under 8 MB, no sound) in Settings > Home page video, or keep the YouTube link, or switch it off. Make sure PHP upload limits are 32M.
- [ ] Check your colours (Settings > Website colours). Fix any "hard to read" warning.
- [ ] Optional: map on the Contact page.

## E. Remove test data

- [ ] Control panel > Bookings: delete test bookings (owner only).
- [ ] Control panel > Messages: delete test messages.
- [ ] Control panel > Calendar: open any dates you blocked only for testing.
- [ ] Make sure there are no test photos in the gallery.

## F. Check the live site

- [ ] Open the site on your phone (mobile data) and on a computer. Try every menu link.
- [ ] Try the booking form end to end, then the contact form.
- [ ] `php artisan aa:check` shows **no FAIL** lines.
- [ ] Open `yourdomain.pk/sitemap.xml` and `yourdomain.pk/robots.txt`: both show text.
- [ ] Open a page that does not exist: you see the friendly "We could not find that page".

## G. After launch (see SEO_CHECKLIST.md)

- [ ] Google Search Console: add the site, paste the code in Settings, submit `sitemap.xml`.
- [ ] Google Business Profile for AA Events (service area: Lahore).
- [ ] Google Analytics: paste the `G-` code in Settings.
- [ ] Ask your first customers for real reviews.
- [ ] Set a reminder every week to back up the database and the photos (README section 5).

## Keep safe

- Never share `.env`, your database password or the control panel address.
- Add staff with their own accounts instead of sharing yours.
- After any change, run `php artisan aa:check`.
