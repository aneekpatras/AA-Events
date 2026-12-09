<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Setting;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/** FAQs, sample testimonials and default site settings. */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $faqs = [
            ['Do you serve outside Lahore?', 'At the moment we serve events inside Lahore only. This lets us keep every drink fresh and every event on time.'],
            ['What is the minimum order?', 'The minimum order is 10 cups in total. You can mix drinks however you like.'],
            ['How does pricing work?', 'Drinks are priced per cup (for example, Karak Chai is Rs. 200 and most other drinks are Rs. 300). Bulk discounts are available for bigger events: contact us for custom pricing.'],
            ['How far in advance should I book?', 'We recommend booking at least two weeks ahead, especially in wedding season. Last-minute requests are welcome too: send us a message on WhatsApp and we will do our best.'],
            ['Can you serve at any type of event?', 'Yes. Weddings, mehndi, barat, walima, engagements, birthdays, corporate events, university events and baby showers. Indoors or outdoors, we set up for them all.'],
            ['Do you bring your own equipment and Nescafe coffee setup?', 'Yes. We bring the equipment, ingredients and trained staff. You only need to give us a small space and access to power at the venue.'],
            ['How do I confirm my booking?', 'Send the booking form, then we will contact you on WhatsApp to confirm details and the final price.'],
        ];

        foreach ($faqs as $i => [$q, $a]) {
            Faq::updateOrCreate(['question' => $q], ['answer' => $a, 'sort_order' => $i + 1, 'is_active' => true]);
        }

        // SAMPLE testimonials: replace with real customer reviews before launch (Admin > Testimonials).
        $testimonials = [
            ['Sample Customer A', 'Wedding', 'The coffee stall was the talk of the mehndi night. Guests kept coming back for more!'],
            ['Sample Customer B', 'Corporate Event', 'Professional team, great coffee and everything was set up on time.'],
            ['Sample Customer C', 'Birthday', 'The mocktails were a huge hit with all the kids and adults alike.'],
        ];

        foreach ($testimonials as $i => [$name, $event, $quote]) {
            Testimonial::updateOrCreate(['name' => $name], ['event_type' => $event, 'quote' => $quote, 'rating' => 5, 'sort_order' => $i + 1, 'is_active' => true]);
        }

        // Default settings (editable in Admin > Settings).
        $settings = [
            'phone' => config('aa.phone'),
            'whatsapp' => config('aa.whatsapp'),
            'email' => '', // public contact email: leave empty to hide it on the Contact page
            'notification_email' => '', // empty = use ADMIN_NOTIFICATION_EMAIL from .env
            'map_embed_url' => '', // optional: Google Maps "Embed a map" link (src=...)
            'instagram' => config('aa.instagram'),
            'facebook' => config('aa.facebook'),
            'min_cups' => (string) config('aa.min_cups'),
            'max_bookings_per_day' => '', // empty = unlimited
            'min_lead_days' => '2', // earliest bookable date = today + this many days
            // PLACEHOLDERS: replace in Admin > Settings. Shown on the booking form, Terms page and emails.
            'cancellation_policy' => '[EDIT ME: write your cancellation policy here, e.g. how many days before the event a booking can be cancelled.]',
            'advance_payment_policy' => '[EDIT ME: write your advance payment policy here, e.g. the advance amount needed to confirm a booking.]',
            'hero_title' => 'Live Coffee & Drinks for Your Lahore Event',
            'hero_subtitle' => 'Fresh Drinks Happy Moments',
            'google_analytics_id' => '',
            'search_console_code' => '',
        ];

        foreach ($settings as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
