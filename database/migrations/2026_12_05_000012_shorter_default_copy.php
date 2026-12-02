<?php

use App\Support\AboutDefaults;
use App\Support\HomeDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Shorter default texts. Every value is replaced ONLY while it is still exactly the original sample text,
 * so anything you wrote or edited yourself in the control panel is never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->home();
        $this->about();

        // Settings: the old long estimate note
        DB::table('settings')->where('key', 'estimate_note')
            ->where('value', 'This is only an estimate. Guest numbers at events can be higher or lower than planned, so final quantity and price are agreed with you after we talk.')
            ->update(['value' => '']); // empty = use the new short default
    }

    private function home(): void
    {
        $raw = DB::table('settings')->where('key', 'home_content')->value('value');
        $saved = $raw ? json_decode($raw, true) : null;
        if (! is_array($saved)) {
            return; // nothing saved yet: the new defaults simply apply
        }

        $old = [
            'hero' => ['text' => 'Barista-made coffee, chai, iced teas and mocktails, served live at your wedding or event.'],
            'menu' => ['intro' => '<p>Prices are per cup. <strong>Minimum order {min_cups} cups.</strong> Bulk discounts available: contact us for custom pricing.</p>'],
            'why' => ['cards' => [
                ['number' => '01', 'title' => 'Real baristas, live at your event', 'text' => 'Our trained baristas make every cup fresh in front of your guests: no pre-made, no shortcuts.'],
                ['number' => '02', 'title' => 'Drinks that look as good as they taste', 'text' => 'A clean, elegant setup in maroon and gold that fits beautifully with wedding and event décor.'],
                ['number' => '03', 'title' => 'A menu for everyone', 'text' => 'Coffee, karak chai, iced teas, juices and mocktails: something for every guest, young or old.'],
                ['number' => '04', 'title' => 'We serve all of Lahore', 'text' => 'From DHA to Johar Town and everywhere in between, we arrive on time and every drink is served fresh.'],
            ]],
            'how' => ['steps' => [
                ['title' => 'Tell us about your event', 'text' => 'Send a request in one minute. Choosing drinks is optional: skip it and we will plan them together.'],
                ['title' => 'Send your booking', 'text' => 'Fill in the short form with your date, venue and guests. You get an instant reference number.'],
                ['title' => 'We confirm & serve', 'text' => 'We confirm the date and final price with you, then set up and serve happy sips at your event.'],
            ]],
            'cta' => ['text' => "<p>Tell us your date and venue and we'll take care of the drinks.</p>"],
        ];
        $new = HomeDefaults::all();

        $changed = false;
        foreach ($old as $section => $fields) {
            foreach ($fields as $field => $oldValue) {
                if (isset($saved[$section]) && array_key_exists($field, $saved[$section]) && $saved[$section][$field] == $oldValue) {
                    $saved[$section][$field] = $new[$section][$field];
                    $changed = true;
                }
            }
        }
        if ($changed) {
            DB::table('settings')->where('key', 'home_content')->update(['value' => json_encode($saved, JSON_UNESCAPED_UNICODE)]);
        }
    }

    private function about(): void
    {
        $oldStory = implode("\n", [
            '<p>AA Events is a Lahore-based drinks stall for weddings and events. We bring a live coffee bar, karak chai, iced teas, juices and mocktails to your venue, and we make every cup fresh while your guests watch.</p>',
            '<p>Our idea is simple: the drinks at an event deserve the same care as the food and the décor. So instead of pre-made drinks in a corner, we set up a stall that looks beautiful, smells wonderful and gives your guests something to enjoy and talk about.</p>',
            '<p class="edit-me">[EDIT ME: Add your own story here: how AA Events began, who is behind it, and what you love about serving at events. Change this text in the control panel under Pages &rarr; About.]</p>',
            '<p>We serve all of Lahore. Staying in one city means we can arrive on time, keep every drink fresh and give each booking proper attention.</p>',
        ]);
        $newStory = implode("\n", [
            '<p>AA Events is a Lahore drinks stall for weddings and events. We bring a live coffee bar, karak chai, iced teas, juices and mocktails to your venue, and make every cup fresh while your guests watch.</p>',
            '<p class="edit-me">[EDIT ME: Add your own story here: how AA Events began and who is behind it. Change this in the control panel under Pages &rarr; About.]</p>',
            '<p>We serve all of Lahore, so we arrive on time and keep every drink fresh.</p>',
        ]);

        $oldWhy = [
            ['title' => 'Made fresh, live', 'text' => 'Every cup is prepared in front of your guests by a trained barista.'],
            ['title' => 'A setup that fits your décor', 'text' => 'Clean, elegant and styled in maroon and gold to sit nicely beside wedding and event décor.'],
            ['title' => 'Something for everyone', 'text' => 'Coffee, karak chai, iced teas, juices and a mocktail: for every taste and age.'],
        ];
        $oldCard4 = [
            ['title' => 'Lahore only, by choice', 'text' => 'Staying local keeps us on time, keeps drinks fresh and keeps our service personal.'],
            ['title' => 'All of Lahore', 'text' => 'We serve every part of Lahore, so we stay on time, keep drinks fresh and keep our service personal.'],
        ];
        $oldSteps = [
            ['title' => 'Before the event', 'text' => 'We confirm your drinks, cup numbers and venue details with you on WhatsApp.'],
            ['title' => 'Setup', 'text' => 'We arrive in time to set up at your venue, so everything is ready before your guests are.'],
            ['title' => 'Live service', 'text' => 'Our baristas make and serve every drink fresh while your guests enjoy the event.'],
            ['title' => 'Wrap-up', 'text' => 'When the event ends we pack up and leave your space tidy.'],
        ];

        foreach (DB::table('pages')->where('slug', 'about')->get(['id', 'content', 'extras']) as $p) {
            $update = [];
            if (trim((string) $p->content) === $oldStory) {
                $update['content'] = $newStory;
            }
            $extras = json_decode((string) $p->extras, true) ?: [];
            $why = $extras['why'] ?? [];
            if (count($why) === 4 && array_slice($why, 0, 3) == $oldWhy && in_array($why[3], $oldCard4, true)) {
                $extras['why'] = AboutDefaults::why();
                $update['extras'] = json_encode($extras);
            }
            if (($extras['steps'] ?? null) == $oldSteps) {
                $extras['steps'] = AboutDefaults::steps();
                $update['extras'] = json_encode($extras);
            }
            if ($update) {
                DB::table('pages')->where('id', $p->id)->update($update);
            }
        }
    }

    public function down(): void
    {
        // wording only: nothing to undo
    }
};
