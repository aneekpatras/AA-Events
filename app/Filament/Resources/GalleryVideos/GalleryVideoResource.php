<?php

namespace App\Filament\Resources\GalleryVideos;

use App\Enums\EventType;
use App\Filament\Resources\GalleryVideos\Pages\ManageGalleryVideos;
use App\Models\GalleryVideo;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class GalleryVideoResource extends Resource
{
    protected static ?string $model = GalleryVideo::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Videos';

    protected static ?string $modelLabel = 'video';

    protected static ?string $pluralModelLabel = 'videos';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')->label('Video file')->required()
                ->acceptedFileTypes(['video/mp4', 'video/webm'])
                ->disk('public')->directory('gallery/videos')->visibility('public')
                ->maxSize(51200)
                ->helperText('MP4 or WebM, up to 50 MB. Short clips (under 1 minute) load fastest.'),
            FileUpload::make('poster_path')->label('Cover picture (optional)')->image()
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                ->disk('public')->directory(GalleryVideo::INCOMING)->visibility('public')->maxSize(8192)
                ->helperText('Shown before the video plays. It is resized and made web-ready for you. Without one, the first frame is shown.'),
            TextInput::make('alt_text')->label('Title / short description')->maxLength(160)
                ->helperText('Example: "Nescafe coffee being served at a wedding in DHA".'),
            Select::make('event_type')->label('Type of event')->options(EventType::options())->native(false)
                ->helperText('Visitors can filter the gallery by this.'),
            Toggle::make('is_active')->label('Show on the website')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('poster_path')->label('Cover')->disk('public')->square()->size(64),
                TextColumn::make('alt_text')->label('Title')->limit(50)->placeholder('No title yet'),
                TextColumn::make('event_type')->label('Event type')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state) => $state ? (EventType::tryFrom($state)?->label() ?? $state) : 'Not set'),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->filters([SelectFilter::make('event_type')->label('Event type')->options(EventType::options())])
            ->recordActions([EditAction::make()->label('Edit')->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([DeleteBulkAction::make()])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateIcon(Heroicon::OutlinedVideoCamera)
            ->emptyStateHeading('No videos yet')
            ->emptyStateDescription('Press "Add video" to upload an MP4 or WebM clip (up to 50 MB).');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGalleryVideos::route('/')];
    }
}
