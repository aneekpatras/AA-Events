<?php

namespace App\Filament\Resources\QuickEnquiries;

use App\Filament\Resources\QuickEnquiries\Pages\ManageQuickEnquiries;
use App\Models\QuickEnquiry;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class QuickEnquiryResource extends Resource
{
    protected static ?string $model = QuickEnquiry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoneArrowUpRight;

    protected static ?string $navigationLabel = 'Quick enquiries';

    protected static ?string $modelLabel = 'quick enquiry';

    protected static ?string $pluralModelLabel = 'quick enquiries';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $new = QuickEnquiry::where('status', 'new')->count();

        return $new ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /** Staff can read and update enquiries; only the owner can delete them. */
    public static function canDelete($record): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function canDeleteAny(): bool
    {
        return (bool) auth()->user()?->isSuperAdmin();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (QuickEnquiry $r) => $r->status === 'new' ? 'font-bold' : null)
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->description(fn (QuickEnquiry $r) => $r->email),
                TextColumn::make('phone')->label('Phone')->searchable()->copyable(),
                TextColumn::make('event_type')->label('Event')->formatStateUsing(fn ($state, QuickEnquiry $r) => $r->eventTypeLabel())->visibleFrom('md'),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state === 'new' ? 'New' : 'Contacted')
                    ->color(fn ($state) => $state === 'new' ? 'warning' : 'success'),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->label('Show')->options(['new' => 'New only', 'contacted' => 'Contacted only'])])
            ->recordActions([
                Action::make('call')->label('Call')->icon(Heroicon::OutlinedPhone)->color('gray')->button()
                    ->url(fn (QuickEnquiry $r) => 'tel:'.$r->phone),
                Action::make('whatsapp')->label('WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')->button()
                    ->url(fn (QuickEnquiry $r) => 'https://wa.me/'.$r->whatsappDigits(), shouldOpenInNewTab: true),
                Action::make('contacted')->label('Mark as contacted')->icon(Heroicon::OutlinedCheck)->color('gray')
                    ->visible(fn (QuickEnquiry $r) => $r->status === 'new')
                    ->action(fn (QuickEnquiry $r) => $r->update(['status' => 'contacted'])),
                Action::make('reopen')->label('Mark as new')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (QuickEnquiry $r) => $r->status !== 'new')
                    ->action(fn (QuickEnquiry $r) => $r->update(['status' => 'new'])),
                Action::make('notes')->label('Notes')->icon(Heroicon::OutlinedPencilSquare)->color('gray')
                    ->fillForm(fn (QuickEnquiry $r) => ['notes' => $r->notes])
                    ->schema([Textarea::make('notes')->label('Your private notes')->rows(4)->maxLength(2000)->helperText('Only you and your team can see this.')])
                    ->action(fn (QuickEnquiry $r, array $data) => $r->update(['notes' => $data['notes'] ?? null])),
                DeleteAction::make()->visible(fn () => (bool) auth()->user()?->isSuperAdmin()),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('markContacted')->label('Mark as contacted')->icon(Heroicon::OutlinedCheck)
                    ->action(fn (Collection $records) => $records->each->update(['status' => 'contacted']))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make()->visible(fn () => (bool) auth()->user()?->isSuperAdmin()),
            ])])
            ->emptyStateIcon(Heroicon::OutlinedPhoneArrowUpRight)
            ->emptyStateHeading('No quick enquiries yet')
            ->emptyStateDescription('When someone leaves their number in the "Quick enquiry" box on your website, it will appear here.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageQuickEnquiries::route('/')];
    }
}
