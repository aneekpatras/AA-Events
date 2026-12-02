<?php

namespace App\Filament\Resources\GalleryImages\Pages;

use App\Enums\EventType;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Models\GalleryImage;
use App\Services\ImageService;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageGalleryImages extends ManageRecords
{
    protected static string $resource = GalleryImageResource::class;

    protected ?string $subheading = 'Photos of your events. Drag the rows to change the order they appear in on the website.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Add photos')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->modalHeading('Add photos')
                ->modalSubmitActionLabel('Upload photos')
                ->createAnother(false)
                ->schema([
                    FileUpload::make('photos')->label('Photos')->multiple()->image()->required()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disk('public')->directory('gallery/incoming')->visibility('public')
                        ->maxFiles(30)->maxSize(12288)->panelLayout('grid')->appendFiles()
                        ->helperText('Drag and drop up to 30 photos at once (JPG, PNG or WebP, up to 12 MB each). They are resized and made web-ready for you.'),
                    Select::make('event_type')->label('Type of event (for all these photos)')->options(EventType::options())->native(false)
                        ->helperText('Optional. Visitors can filter the gallery by event type. You can change it for each photo later.'),
                ])
                ->using(function (array $data) {
                    $images = app(ImageService::class);
                    $type = $data['event_type'] ?? null;
                    $label = $type ? (EventType::tryFrom($type)?->label() ?? 'event') : 'event';
                    $first = null;

                    foreach ((array) $data['photos'] as $stored) {
                        $file = $images->convert($stored);
                        $record = GalleryImage::create($file + [
                            'event_type' => $type,
                            'alt_text' => "AA Events drinks stall at a {$label} in Lahore",
                            'is_active' => true,
                        ]);
                        $first ??= $record;
                    }

                    Notification::make()->success()->title(count((array) $data['photos']).' photo(s) added')
                        ->body('They are now on your website gallery.')->send();

                    return $first;
                })
                ->successNotification(null),
        ];
    }
}
