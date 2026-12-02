<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class UpcomingEvents extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = '📅 Next events';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn () => Booking::query()->whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Pending->value])
                ->whereDate('event_date', '>=', today())->orderBy('event_date'))
            ->columns([
                TextColumn::make('event_date')->label('Date')->date('D, d M Y')->weight('bold'),
                TextColumn::make('name')->label('Customer')->description(fn (Booking $r) => $r->phone),
                TextColumn::make('event_type')->label('Event')->formatStateUsing(fn ($state, Booking $r) => $r->eventTypeLabel()),
                TextColumn::make('area')->label('Area'),
                TextColumn::make('total_cups')->label('Cups')->alignCenter()->formatStateUsing(fn ($state, Booking $r) => $r->has_estimate ? $state : 'Enquiry'),
                TextColumn::make('status')->label('Status')->badge(),
            ])
            ->recordActions([
                ViewAction::make()->label('Open')->button()->color('gray')->url(fn (Booking $r) => BookingResource::getUrl('view', ['record' => $r])),
            ])
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('No events coming up yet')
            ->emptyStateDescription('Confirmed and pending events will be listed here, soonest first.')
            ->modifyQueryUsing(fn ($query) => $query->limit(8));
    }
}
