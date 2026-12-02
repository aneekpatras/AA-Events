<?php

namespace App\Filament\Resources\MenuCategories;

use App\Filament\Resources\MenuCategories\Pages\ManageMenuCategories;
use App\Models\MenuCategory;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class MenuCategoryResource extends Resource
{
    protected static ?string $model = MenuCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static string|\UnitEnum|null $navigationGroup = 'Menu and prices';

    protected static ?string $navigationLabel = 'Menu groups';

    protected static ?string $modelLabel = 'menu group';

    protected static ?string $pluralModelLabel = 'menu groups';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Group name')->required()->maxLength(60)->helperText('Example: Coffee & Tea, Juices, Mocktails'),
            Textarea::make('description')->label('Short description')->rows(2)->maxLength(200)->helperText('Shown under the group name on the menu page. Optional.'),
            Toggle::make('is_active')->label('Show on the website')->default(true)->helperText('Switch off to hide the whole group and its drinks.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Group')->weight('bold')->searchable(),
                TextColumn::make('items_count')->label('Drinks')->counts('items')->alignCenter(),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()
                ->before(function (DeleteAction $action, MenuCategory $record) {
                    if ($record->items()->exists()) {
                        \Filament\Notifications\Notification::make()->danger()->title('This group still has drinks')
                            ->body('Move or delete its drinks first, or switch the group off to hide it.')->send();
                        $action->cancel();
                    }
                })])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateHeading('No menu groups yet')
            ->emptyStateDescription('Groups organise your drinks on the menu, for example "Coffee & Tea". Press "New group" to add one.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageMenuCategories::route('/')];
    }
}
