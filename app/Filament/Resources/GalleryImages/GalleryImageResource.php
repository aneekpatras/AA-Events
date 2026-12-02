<?php

namespace App\Filament\Resources\GalleryImages;

use App\Enums\EventType;
use App\Filament\Resources\GalleryImages\Pages\ManageGalleryImages;
use App\Models\GalleryImage;
use BackedEnum;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class GalleryImageResource extends Resource
{
    protected static ?string $model = GalleryImage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Photo gallery';

    protected static ?string $modelLabel = 'photo';

    protected static ?string $pluralModelLabel = 'photos';

    protected static ?int $navigationSort = 1;

    /** Form used when EDITING one photo (adding photos uses its own multi-upload form on the page). */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_type')->label('Type of event')->options(EventType::options())->native(false)
                ->helperText('Visitors can filter the gallery by this.'),
            TextInput::make('alt_text')->label('Short description of the photo')->maxLength(160)
                ->helperText('Example: "Coffee stall at a mehndi in DHA". Helps people using screen readers and helps Google find your photos.'),
            Toggle::make('is_active')->label('Show on the website')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('thumb_path')->label('Photo')->disk('public')->square()->size(64),
                TextColumn::make('event_type')->label('Event type')->badge()->color('gray')
                    ->formatStateUsing(fn (?string $state) => $state ? (EventType::tryFrom($state)?->label() ?? $state) : 'Not set'),
                TextColumn::make('alt_text')->label('Description')->limit(50)->placeholder('No description yet'),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->filters([SelectFilter::make('event_type')->label('Event type')->options(EventType::options())])
            ->recordActions([EditAction::make()->label('Edit')->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('setType')->label('Set event type')->icon(Heroicon::OutlinedTag)
                    ->schema([Select::make('event_type')->label('Event type')->options(EventType::options())->required()->native(false)])
                    ->action(function (Collection $records, array $data) {
                        $records->each->update(['event_type' => $data['event_type']]);
                        Notification::make()->success()->title('Event type updated')->send();
                    })->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('No photos yet')
            ->emptyStateDescription('Press "Add photos" and drop several pictures at once. They are made web-ready automatically.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageGalleryImages::route('/')];
    }
}
