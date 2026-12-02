<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleBottomCenterText;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Customer reviews';

    protected static ?string $modelLabel = 'review';

    protected static ?string $pluralModelLabel = 'customer reviews';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Customer name')->required()->maxLength(80)->helperText('Example: Ayesha K. (first name and initial is fine)'),
            TextInput::make('event_type')->label('Event')->maxLength(60)->helperText('Example: Wedding. Optional.'),
            Textarea::make('quote')->label('What they said')->required()->rows(4)->maxLength(500)->helperText('Only use real reviews from real customers.'),
            Select::make('rating')->label('Stars')->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars'])->default(5)->required()->native(false),
            Toggle::make('is_verified')->label('This is a REAL review from a REAL customer')->default(false)
                ->helperText('Keep this OFF for sample or test reviews. Only real reviews are shared with Google as star reviews.'),
            Toggle::make('is_active')->label('Show on the website')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Customer')->weight('bold')->searchable()->description(fn (Testimonial $r) => $r->event_type),
                TextColumn::make('quote')->label('Review')->limit(70)->wrap(),
                TextColumn::make('rating')->label('Stars')->formatStateUsing(fn ($state) => str_repeat('★', (int) $state)),
                ToggleColumn::make('is_verified')->label('Real review')->tooltip('Switch on only for genuine customer reviews'),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->recordActions([EditAction::make()->button()->color('gray'), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])])
            ->reorderRecordsTriggerAction(fn ($action) => $action->label('Change the order (drag)')->button())
            ->emptyStateIcon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->emptyStateHeading('No reviews yet')
            ->emptyStateDescription('Press "New review" to add what a happy customer said. Reviews appear on the home page.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTestimonials::route('/')];
    }
}
