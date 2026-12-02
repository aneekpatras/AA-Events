<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingActions;
use App\Models\Booking;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** The most important box on the dashboard: bookings that still need an answer. */
class PendingBookings extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = '⏳ Waiting for your answer';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Booking::query()->where('status', BookingStatus::Pending->value)->oldest())
            ->columns([
                TextColumn::make('reference')->label('Booking no.')->weight('bold'),
                TextColumn::make('name')->label('Customer')->description(fn (Booking $r) => $r->phone),
                TextColumn::make('event_date')->label('Event date')->date('D, d M Y'),
                TextColumn::make('total_cups')->label('Cups')->alignCenter()->formatStateUsing(fn ($state, Booking $r) => $r->has_estimate ? $state : '-'),
                TextColumn::make('estimated_total')->label('Estimate')->formatStateUsing(fn ($state, Booking $r) => $r->has_estimate ? 'Rs. '.number_format($state) : 'Enquiry'),
                TextColumn::make('created_at')->label('Received')->since(),
            ])
            ->recordActions([
                BookingActions::confirm()->button(),
                BookingActions::whatsapp()->button(),
                ViewAction::make()->label('Open')->button()->color('gray')->url(fn (Booking $r) => BookingResource::getUrl('view', ['record' => $r])),
            ])
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->emptyStateIcon(Heroicon::OutlinedCheckCircle)
            ->emptyStateHeading('Nothing is waiting. All caught up!')
            ->emptyStateDescription('New booking requests from your website will show up here.');
    }
}
