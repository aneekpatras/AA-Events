<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * "We serve all of Lahore" wording. Each text is replaced ONLY while it is still exactly the original
 * sample text, so anything you edited in the control panel is never touched.
 */
return new class extends Migration
{
    public function up(): void
    {
        $old = 'We serve Lahore only. Staying local means we can arrive on time, keep every drink fresh and give each booking proper attention.';
        $new = 'We serve all of Lahore. Staying in one city means we can arrive on time, keep every drink fresh and give each booking proper attention.';

        foreach (DB::table('pages')->where('slug', 'about')->get(['id', 'content', 'extras']) as $p) {
            $update = [];
            if (str_contains((string) $p->content, $old)) {
                $update['content'] = str_replace($old, $new, $p->content);
            }
            $extras = json_decode((string) $p->extras, true) ?: [];
            foreach ($extras['why'] ?? [] as $i => $card) {
                if (($card['title'] ?? '') === 'Lahore only, by choice' && ($card['text'] ?? '') === 'Staying local keeps us on time, keeps drinks fresh and keeps our service personal.') {
                    $extras['why'][$i] = ['title' => 'All of Lahore', 'text' => 'We serve every part of Lahore, so we stay on time, keep drinks fresh and keep our service personal.'];
                    $update['extras'] = json_encode($extras);
                }
            }
            if ($update) {
                DB::table('pages')->where('id', $p->id)->update($update);
            }
        }

        DB::table('faqs')->where('question', 'Do you serve outside Lahore?')
            ->where('answer', 'At the moment we serve events inside Lahore only. This lets us keep every drink fresh and every event on time.')
            ->update(['answer' => 'We serve all of Lahore, not only the popular areas listed on our website. Events outside Lahore are not available at the moment. This lets us keep every drink fresh and every event on time.']);
    }

    public function down(): void
    {
        // wording only: nothing to undo
    }
};
