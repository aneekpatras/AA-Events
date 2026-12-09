<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AA Events serves Nescafe coffee (no baristas): swap the old wording in already-saved texts.
 * Only the word "barista" phrases are replaced, nothing else in a text is touched.
 */
return new class extends Migration
{
    private const MAP = [
        'Barista-made coffee, chai, iced teas and mocktails' => 'Nescafe coffee, chai, iced teas and mocktails',
        'Barista-made' => 'Nescafe',
        'Real baristas, live at your event' => 'Nescafe coffee, live at your event',
        'Real baristas, live' => 'Nescafe coffee, live',
        'trained baristas' => 'Nescafe coffee service',
        'a trained barista' => 'our Nescafe coffee setup',
        'Our baristas' => 'Our team',
        'our baristas' => 'our Nescafe coffee team',
        'live barista coffee' => 'live Nescafe coffee',
        'Barista coffee' => 'Nescafe coffee',
        'equipment and barista' => 'equipment and Nescafe coffee setup',
        'Barista' => 'Nescafe coffee',
        'baristas' => 'our team',
        'barista' => 'Nescafe coffee team',
    ];

    private const COLUMNS = [
        'settings' => ['value'],
        'pages' => ['intro', 'content', 'meta_description', 'extras', 'faqs'],
        'faqs' => ['question', 'answer'],
        'menu_categories' => ['description'],
        'menu_items' => ['description'],
        'gallery_images' => ['alt_text'],
        'gallery_videos' => ['alt_text'],
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }
                foreach (DB::table($table)->where($column, 'like', '%arista%')->get(['id', $column]) as $row) {
                    DB::table($table)->where('id', $row->id)->update([$column => strtr($row->$column, self::MAP)]); // strtr: longest phrase first
                }
            }
        }
    }

    public function down(): void
    {
        // wording only: nothing to undo
    }
};
