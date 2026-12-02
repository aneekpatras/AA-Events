<?php

namespace App\Filament\Resources\DiscountTiers;

use App\Filament\Resources\DiscountTiers\Pages\ManageDiscountTiers;
use App\Models\DiscountTier;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;

class DiscountTierResource extends Resource
{
    protected static ?string $model = DiscountTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'Menu and prices';

    protected static ?string $navigationLabel = 'Bulk discounts';

    protected static ?string $modelLabel = 'discount';

    protected static ?string $pluralModelLabel = 'bulk discounts';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('min_cups')->label('When the order has at least this many cups')->required()->numeric()->integer()->minValue(1)->maxValue(100000)
                ->unique(ignoreRecord: true)->suffix('cups')
                ->helperText('Example: 50. Each number can only be used once.'),
            TextInput::make('discount_percent')->label('Give this much discount')->required()->numeric()->integer()->minValue(1)->maxValue(90)->suffix('% off')
                ->helperText('Example: 5 means 5% off the total. A bigger order gets the biggest matching discount.'),
            Toggle::make('is_active')->label('Use this discount')->default(true)->helperText('Switch off to stop using it without deleting it.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('min_cups')
            ->columns([
                TextColumn::make('min_cups')->label('Discount rule')->weight('bold')
                    ->formatStateUsing(fn ($state, DiscountTier $r) => "{$state} cups or more  →  {$r->discount_percent}% off"),
                ToggleColumn::make('is_active')->label('In use'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->emptyStateIcon(Heroicon::OutlinedReceiptPercent)
            ->emptyStateHeading('No bulk discounts yet')
            ->emptyStateDescription('Press "New discount" to reward big orders, for example 5% off from 50 cups. Customers see the discount in their price estimate.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageDiscountTiers::route('/')];
    }
}
