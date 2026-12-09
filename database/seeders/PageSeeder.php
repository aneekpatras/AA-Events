<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Editable page copy. Uses firstOrCreate, so re-running the seeder NEVER overwrites
 * anything the owner has already edited in the admin panel.
 */
class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(['slug' => 'about'], [
            'type' => 'core',
            'extras' => \App\Support\AboutDefaults::extras(),
            'title' => 'About AA Events',
            'heading' => 'Drinks that make every event feel special',
            'intro' => 'A Lahore drinks stall for weddings, mehndis, corporate events and parties.',
            'meta_title' => 'About AA Events | Live Coffee & Drinks Stall in Lahore',
            'meta_description' => 'Meet AA Events, a Lahore-based live coffee, chai, juice and mocktail stall for weddings and events. Nescafe coffee service, fresh drinks and a beautiful setup, for indoor and outdoor events.',
            'content' => <<<'HTML'
<p>AA Events is a Lahore drinks stall for weddings and events. We bring a live coffee bar, karak chai, iced teas, juices and mocktails to your venue, and make every cup fresh while your guests watch.</p>
<p class="edit-me">[EDIT ME: Add your own story here: how AA Events began and who is behind it. Change this in the control panel under Pages &rarr; About.]</p>
<p>We serve all of Lahore, so we arrive on time and keep every drink fresh.</p>
HTML,
        ]);
    }
}
