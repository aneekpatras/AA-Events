<?php

namespace App\Filament\Resources\Faqs;

use App\Filament\Resources\Faqs\Pages\ManageFaqs;
use App\Models\Faq;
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

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Questions & answers';

    protected static ?string $modelLabel = 'question';

    protected static ?string $pluralModelLabel = 'questions & answers';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('question')->label('Question')->required()->maxLength(200)->helperText('Write it the way a customer would ask. Example: "Do you serve outside Lahore?"'),
            Textarea::make('answer')->label('Answer')->required()->rows(4)->maxLength(1000)->helperText('Keep it short and friendly.'),
            Toggle::make('is_active')->label('Show on the website')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('question')->label('Question')->weight('bold')->searchable()->wrap(),
                TextColumn::make('answer')->label('Answer')->limit(80)->wrap(),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateIcon(Heroicon::OutlinedQuestionMarkCircle)
            ->emptyStateHeading('No questions yet')
            ->emptyStateDescription('Press "New question" to add something customers often ask. It appears on the home page.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageFaqs::route('/')];
    }
}
