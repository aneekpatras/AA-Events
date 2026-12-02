<?php

namespace App\Http\Controllers;

use App\Enums\EventType;
use App\Models\GalleryImage;

class GalleryController extends Controller
{
    public function __invoke()
    {
        $photos = GalleryImage::active()->orderBy('sort_order')->orderByDesc('id')->limit(120)->get()
            ->map(fn (GalleryImage $g) => [
                'thumb' => asset('storage/'.($g->thumb_path ?: $g->path)),
                'full' => asset('storage/'.$g->path),
                'thumb_w' => min(600, (int) ($g->width ?: 600)),
                'alt' => $g->alt_text ?: 'AA Events drinks stall at '.$this->label($g->event_type),
                'type' => $g->event_type ?: 'other',
                'w' => $g->width ?: 800,
                'h' => $g->height ?: 1000,
                'placeholder' => false,
            ])->all();

        // Until real photos exist, show clearly-labelled placeholders (switch off with GALLERY_PLACEHOLDERS=false).
        $usingPlaceholders = false;
        if (! $photos && config('aa.gallery_placeholders')) {
            $usingPlaceholders = true;
            $sizes = [[800, 800], [800, 1000], [800, 640], [800, 800], [800, 1000], [800, 640]];
            foreach (['wedding', 'mehndi', 'corporate', 'birthday', 'barat', 'walima'] as $i => $type) {
                $src = asset('images/placeholders/placeholder-gallery-0'.($i + 1).'.svg');
                $photos[] = ['thumb' => $src, 'full' => $src, 'alt' => 'Placeholder photo for a '.$this->label($type).' drinks stall',
                    'type' => $type, 'w' => $sizes[$i][0], 'h' => $sizes[$i][1], 'placeholder' => true];
            }
        }

        // Only offer filters for event types that actually have photos.
        $types = collect($photos)->pluck('type')->unique()
            ->mapWithKeys(fn ($t) => [$t => $this->label($t)])->all();

        return view('pages.gallery', compact('photos', 'types', 'usingPlaceholders'));
    }

    private function label(?string $type): string
    {
        return EventType::tryFrom((string) $type)?->label() ?? 'event';
    }
}
