<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?string $navigationLabel = 'Messages';

    protected static ?string $modelLabel = 'message';

    protected static ?string $pluralModelLabel = 'messages';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::where('is_read', false)->count();

        return $unread ? (string) $unread : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('From'),
            TextEntry::make('email')->label('Email')->url(fn (ContactMessage $r) => 'mailto:'.$r->email),
            TextEntry::make('phone')->label('Phone / WhatsApp')->placeholder('Not given')
                ->url(fn (ContactMessage $r) => $r->phone ? 'https://wa.me/92'.substr($r->phone, 1) : null, shouldOpenInNewTab: true),
            TextEntry::make('created_at')->label('Sent')->dateTime('l, d M Y, h:i A'),
            TextEntry::make('message')->label('Message')->columnSpanFull()->prose(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (ContactMessage $r) => $r->is_read ? null : 'font-bold')
            ->columns([
                IconColumn::make('is_read')->label('')->icon(fn ($state) => $state ? Heroicon::OutlinedEnvelopeOpen : Heroicon::Envelope)
                    ->color(fn ($state) => $state ? 'gray' : 'warning')->tooltip(fn (ContactMessage $r) => $r->is_read ? 'Read' : 'New: not read yet'),
                TextColumn::make('name')->label('From')->searchable()->description(fn (ContactMessage $r) => $r->email),
                TextColumn::make('message')->label('Message')->limit(70)->wrap()->searchable(),
                TextColumn::make('created_at')->label('Sent')->since()->sortable(),
            ])
            ->filters([TernaryFilter::make('is_read')->label('Show')->trueLabel('Read messages')->falseLabel('New messages only')->placeholder('All messages')])
            ->recordActions([
                ViewAction::make()->label('Read')->button()->icon(Heroicon::OutlinedEye)
                    ->mountUsing(fn (ContactMessage $record) => $record->update(['is_read' => true])),
                Action::make('reply')->label('Reply by email')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')->button()
                    ->url(fn (ContactMessage $r) => 'mailto:'.$r->email.'?subject='.rawurlencode('Re: your message to AA Events'), shouldOpenInNewTab: true),
                Action::make('toggle')->label(fn (ContactMessage $r) => $r->is_read ? 'Mark as new' : 'Mark as read')->icon(Heroicon::OutlinedCheck)->color('gray')
                    ->action(fn (ContactMessage $r) => $r->update(['is_read' => ! $r->is_read])),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('markRead')->label('Mark as read')->icon(Heroicon::OutlinedCheck)
                    ->action(fn (Collection $records) => $records->each->update(['is_read' => true]))->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])])
            ->emptyStateIcon(Heroicon::OutlinedEnvelope)
            ->emptyStateHeading('No messages yet')
            ->emptyStateDescription('When someone writes to you using the Contact page on your website, their message will appear here.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageContactMessages::route('/')];
    }
}
