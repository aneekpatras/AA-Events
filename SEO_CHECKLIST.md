# SEO checklist for AA Events (after launch)

Plain steps, in order. Tick them off as you go. Most take 10 to 20 minutes.

## Before you start (once)
- [ ] Your site is live on its real address with **https** (the padlock). 
- [ ] In the server settings (`.env`) `APP_URL` is your real address, for example `https://www.aaevents.pk`. Everything Google reads (canonical links, sitemap) uses this.
- [ ] `APP_ENV=production` and `APP_DEBUG=false`.
- [ ] In the control panel, **Settings**: phone, WhatsApp, Instagram and Facebook links are the real ones (placeholders are never shown to Google).
- [ ] Open `your-address/sitemap.xml` and `your-address/robots.txt` in a browser. Both should show text. The robots page should mention your sitemap.
- [ ] Replace anything that says **[EDIT ME]** (About page, cancellation and advance payment rules).
- [ ] In **Customer reviews**, delete the 3 sample reviews and add only real ones. Switch on "This is a REAL review" only for genuine reviews.
- [ ] Upload real photos to **Photo gallery**, then set `GALLERY_PLACEHOLDERS=false` in `.env`.

## 1. Google Search Console (free, most important)
Shows how Google sees your site and lets you ask it to visit.
1. Go to search.google.com/search-console and add your website ("URL prefix" is the easiest, use your full https address).
2. Choose the **HTML tag** way to verify. Copy only the code inside `content="…"`.
3. In the control panel go to **Settings → Google & sharing**, paste it into "Google Search Console code", press **Save**, then press Verify in Google.
4. In Search Console open **Sitemaps**, type `sitemap.xml` and press Submit.
5. Open **URL Inspection**, paste your home page address and press **Request indexing**. Do the same for the main service pages.
6. Check back after a week: **Pages** shows what Google has found, **Performance** shows searches.

## 2. Google Business Profile (free, big for "near me" searches)
1. Go to business.google.com and create a profile named exactly **AA Events**.
2. Choose a category such as "Caterer" or "Coffee stand". It is a business that **comes to the customer**, so choose **service area** and add **Lahore** (and the areas you like). Hide your home address if you work from home.
3. Add your phone number, your website address, your opening hours and a short honest description.
4. Add real photos of your stall (the same ones as the website gallery).
5. Complete Google's verification (usually a video or phone call).
6. Keep your name, phone number and address details **exactly the same** everywhere (website, Google, Instagram, Facebook).

## 3. Google Analytics 4 (free, see your visitors)
1. Go to analytics.google.com, create an account and a **Web** data stream for your address.
2. Copy the **Measurement ID** (starts with `G-`).
3. In the control panel go to **Settings → Google & sharing**, paste it into "Google Analytics ID" and **Save**.
4. After a day, visit your site and check **Reports → Realtime** shows you.
5. Tip: in Analytics mark the booking "thank you" page visit as a conversion so you can see how many visitors become bookings.

## 4. Listings and "citations" (so your details appear in many places)
A citation is simply your business name, phone and website listed somewhere. Add yourself to places that are real and relevant, using identical details each time:
- [ ] Facebook page and Instagram profile (link to the website in the bio).
- [ ] Pakistani business directories and wedding-planning directories that you trust (check each is free or worth the price).
- [ ] The websites of venues, wedding planners, photographers and decorators who already work with you (ask them to list you as a drinks supplier).
- [ ] WhatsApp Business profile with your website link.

## 5. Collecting real reviews (very powerful)
- [ ] After each event, message the customer on WhatsApp a few days later. Thank them and ask: "Would you share a short review on our Google page?" Send them your Google review link (in Business Profile: **Ask for reviews**).
- [ ] Reply to **every** review, kindly, including the not-so-good ones.
- [ ] Never write fake reviews, pay for reviews or offer rewards for 5 stars. Google can remove all your reviews if it notices.
- [ ] With the customer's permission, add their words to **Customer reviews** in the control panel and switch on "real review".

## 6. Backlinks (other websites linking to yours)
Quality matters more than quantity.
- [ ] Ask venues, planners, photographers and decorators you work with to add a link to your website.
- [ ] Offer to be featured: a short guest tip like "How much coffee do you need for 300 wedding guests?" on a wedding blog or a friend's website.
- [ ] Share your best event photos on Instagram and Facebook with the website link.
- [ ] Do not buy links or join "link exchange" schemes. They can get your site penalised.

## 7. Keep the website fresh
- [ ] Add 3 to 5 new photos to the gallery after each event (tag the event type).
- [ ] Once a quarter, read each service and area page in **Page texts & Google info** and update anything that changed. Keep it human, not stuffed with keywords.
- [ ] If you start serving a new type of event, tell the developer to add a page for it.
- [ ] Check Search Console monthly for problems (red items) and fix them.

## 8. Speed check (every few months)
- [ ] Open pagespeed.web.dev, paste your address and test **Mobile**. Aim for green scores. If it is slow, the usual causes are very large photos (the gallery uploader already shrinks them) or hosting without compression: ask your host to enable gzip/Brotli and browser caching (see the README).

## Things this site already does for you
Unique titles and descriptions on every page, canonical links, social sharing cards, structured data for Google (business, menu, FAQs, breadcrumbs), an automatic sitemap that never lists the control panel, a robots file that blocks the control panel, fast images and fonts, and mobile-first design. Review stars are only ever sent to Google for reviews you mark as real.
