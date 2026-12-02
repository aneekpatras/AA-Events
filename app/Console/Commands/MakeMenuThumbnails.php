<?php

namespace App\Console\Commands;

use App\Models\MenuItem;
use App\Services\MenuThumbnails;
use Illuminate\Console\Command;

class MakeMenuThumbnails extends Command
{
    protected $signature = 'aa:menu-thumbnails {--force : Rebuild thumbnails that already exist}';

    protected $description = 'Create small WebP thumbnails (192px and 384px) for all drink photos. Originals are never changed.';

    public function handle(MenuThumbnails $thumbs): int
    {
        $made = $skipped = $failed = 0;
        foreach (MenuItem::whereNotNull('image')->where('image', '!=', '')->get() as $item) {
            if (! $this->option('force') && $thumbs->urls($item->image)) {
                $skipped++;

                continue;
            }
            if ($thumbs->generate($item->image)) {
                $made++;
                $this->line("  made: {$item->name}");
            } else {
                $failed++;
                $this->warn("  could not read the photo for: {$item->name} ({$item->image})");
            }
        }
        $this->info("Done. Created: {$made}, already there: {$skipped}, failed: {$failed}.");

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
