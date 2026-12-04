<?php

use App\Support\AboutDefaults;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "Indoor & outdoor" wording. Every row is changed ONLY while it still holds the original sample text,
 * so anything you edited in the control panel is never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Hero badges: add the 4th badge only if the three badges are still the originals.
        $raw = DB::table('settings')->where('key', 'home_content')->value('value');
        $saved = $raw ? json_decode($raw, true) : null;
        if (is_array($saved) && ($saved['hero']['badges'] ?? null) === ['Anywhere in Lahore', 'Min. {min_cups} cups', 'Bulk discounts available']) {
            $saved['hero']['badges'][] = 'Indoor & outdoor';
            DB::table('settings')->where('key', 'home_content')->update(['value' => json_encode($saved, JSON_UNESCAPED_UNICODE)]);
        }

        // FAQ answer
        DB::table('faqs')->where('question', 'Can you serve at any type of event?')
            ->where('answer', 'Yes. Weddings, mehndi, barat, walima, engagements, birthdays, corporate events, university events and baby showers: we set up for them all.')
            ->update(['answer' => 'Yes. Weddings, mehndi, barat, walima, engagements, birthdays, corporate events, university events and baby showers. Indoors or outdoors, we set up for them all.']);

        // About page "Why us" card 4
        foreach (DB::table('pages')->where('slug', 'about')->get(['id', 'extras']) as $p) {
            $extras = json_decode((string) $p->extras, true) ?: [];
            $why = $extras['why'] ?? [];
            if (count($why) === 4 && $why[3] == ['title' => 'All of Lahore', 'text' => 'We arrive on time, with every drink fresh.']) {
                $extras['why'] = AboutDefaults::why();
                DB::table('pages')->where('id', $p->id)->update(['extras' => json_encode($extras)]);
            }
        }
    }

    public function down(): void
    {
        // wording only: nothing to undo
    }
};
