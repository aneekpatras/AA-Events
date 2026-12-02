<?php

namespace App\Filament\Resources\MenuItems;

use App\Filament\Resources\MenuItems\Pages\ManageMenuItems;
use App\Models\MenuItem;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class MenuItemResource extends Resource
{
    protected static ?string $model = MenuItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBeaker;

    protected static string|\UnitEnum|null $navigationGroup = 'Menu and prices';

    protected static ?string $navigationLabel = 'Drinks';

    protected static ?string $modelLabel = 'drink';

    protected static ?string $pluralModelLabel = 'drinks';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('menu_category_id')->label('Group')->relationship('category', 'name')->required()->native(false)->preload()
                ->helperText('Where this drink appears on the menu, for example "Coffee & Tea".'),
            TextInput::make('name')->label('Drink name')->required()->maxLength(80)->helperText('Example: Cappuccino'),
            TextInput::make('price')->label('Price per cup')->required()->numeric()->integer()->minValue(1)->maxValue(100000)->prefix('Rs.')
                ->helperText('The price for one cup, in rupees. Example: 300'),
            Textarea::make('description')->label('Short description')->rows(2)->maxLength(200)
                ->helperText('One short sentence that makes people want this drink.'),
            FileUpload::make('image')->label('Photo')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->disk('public')->directory('menu')->visibility('public')->maxSize(12288)
                ->imageResizeMode('cover')->imageResizeTargetWidth('800')->imageResizeTargetHeight('800')
                ->helperText('Optional. A square photo looks best. Until you add one, a picture placeholder is shown.'),
            Toggle::make('is_active')->label('Show on the website')->default(true)
                ->helperText('Switch off to hide this drink without deleting it (for example when it is out of stock).'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')->label('Photo')->disk('public')->square()->size(48)
                    ->defaultImageUrl(asset('images/placeholders/placeholder-drink.svg')),
                TextColumn::make('name')->label('Drink')->weight('bold')->searchable(),
                TextColumn::make('category.name')->label('Group')->badge()->color('gray'),
                TextInputColumn::make('price')->label('Price per cup (Rs.)')->type('number')->rules(['required', 'integer', 'min:1', 'max:100000'])
                    ->tooltip('Click the number to change the price. It saves by itself.')->width('160px'),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->filters([SelectFilter::make('menu_category_id')->label('Group')->relationship('category', 'name')])
            ->recordActions([EditAction::make()->label('Edit')->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateIcon(Heroicon::OutlinedBeaker)
            ->emptyStateHeading('No drinks yet')
            ->emptyStateDescription('Press "New drink" to add your first drink to the menu.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMenuItems::route('/')];
    }
}
