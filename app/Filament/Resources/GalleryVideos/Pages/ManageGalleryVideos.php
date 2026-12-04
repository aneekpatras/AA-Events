<?php

namespace App\Filament\Resources\GalleryVideos\Pages;

use App\Filament\Resources\GalleryVideos\GalleryVideoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageGalleryVideos extends ManageRecords
{
    protected static string $resource = GalleryVideoResource::class;

    protected ?string $subheading = 'Short videos of your events. Drag the rows to change the order on the website.';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add video')->icon(Heroicon::OutlinedArrowUpTray)->createAnother(false)];
    }
}
