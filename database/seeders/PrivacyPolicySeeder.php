<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * A plain-English Privacy Policy DRAFT. It is generic and not legal advice: please have it reviewed.
 * Uses firstOrCreate, so it never overwrites the text once you have edited it in the control panel.
 */
class PrivacyPolicySeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(['slug' => 'privacy-policy'], [
            'type' => 'legal',
            'title' => 'Privacy Policy',
            'heading' => 'Privacy Policy',
            'intro' => 'How AA Events looks after the information you share with us.',
            'meta_title' => 'Privacy Policy | AA Events Lahore',
            'meta_description' => 'How AA Events collects, uses and protects the information you share when you book a drinks stall or contact us.',
            'is_active' => true,
            'content' => <<<'HTML'
<p class="edit-me">[DRAFT: This privacy policy is a general starting point written in plain language. It is not legal advice. Please have it reviewed, fill in anything marked [EDIT ME], then delete this box in the control panel under Page texts &amp; Google info.]</p>

<h2>Who we are</h2>
<p>AA Events provides live coffee, tea, juice and mocktail stalls for events in Lahore, Pakistan. This website lets you see our menu, send a booking request and contact us. [EDIT ME: add your registered business name and address if you have one.]</p>

<h2>What information we collect</h2>
<ul>
<li><strong>Booking requests:</strong> your name, phone number, email address, event date, event type, venue and area, number of guests, the drinks you choose and any notes you write.</li>
<li><strong>Contact messages:</strong> your name, email address, optional phone number and your message.</li>
<li><strong>Technical information:</strong> your IP address and basic browser details, which our website and hosting use for security, to prevent spam and to keep the site running.</li>
</ul>

<h2>How we use it</h2>
<ul>
<li>To reply to you, confirm your date and price, and deliver your drinks stall.</li>
<li>To send you emails about your booking, such as a confirmation or a cancellation.</li>
<li>To keep the website safe, for example by limiting repeated form submissions.</li>
<li>To understand how the website is used, only if website statistics (Google Analytics) are switched on.</li>
</ul>
<p>We do not sell your information and we do not send marketing messages unless you ask for them.</p>

<h2>Who can see it</h2>
<p>Only our team can see booking and contact information. We use trusted services to run the website, and they process some information for us:</p>
<ul>
<li>Our website hosting provider [EDIT ME: name of your host].</li>
<li>Our email service, which sends booking emails [EDIT ME: for example Gmail or Brevo].</li>
<li>WhatsApp, if you choose to message us there. WhatsApp has its own privacy policy.</li>
<li>Google, if website statistics are on, and YouTube, which plays the video at the top of our home page. These may set their own cookies when they load.</li>
</ul>

<h2>Cookies</h2>
<p>This website uses a small number of necessary cookies, for example to keep forms secure and to keep our team logged in to the control panel. If website statistics are switched on, Google Analytics may also set cookies. You can block or delete cookies in your browser settings, but some parts of the website may then not work properly.</p>

<h2>How long we keep it</h2>
<p>We keep booking records for as long as we need them to run our business and keep accounts. [EDIT ME: say how long, for example "up to 2 years after the event".] Contact messages are kept until we have answered them and for a reasonable time after.</p>

<h2>Your choices</h2>
<p>You can ask us to show you the information we hold about you, correct it or delete it. Please contact us using the details below and we will help.</p>

<h2>Keeping information safe</h2>
<p>We use sensible security measures, including secure (https) connections and password-protected, two-step-verified access for our team. No website can be completely risk-free, so please do not send us sensitive information such as card details through the website forms.</p>

<h2>Changes to this policy</h2>
<p>We may update this page from time to time. The latest version is always on this page. [EDIT ME: add the date this policy was last updated.]</p>
HTML,
        ]);
    }
}
