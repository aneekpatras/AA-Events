<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    protected ?string $subheading = 'Everyone who booked an event on your website. Tap "Confirm" to accept a booking.';

    /** Quick tabs: pending first, because those need an answer. */
    public function getTabs(): array
    {
        $pending = Booking::where('status', BookingStatus::Pending->value)->count();

        return [
            'all' => Tab::make('All bookings'),
            'pending' => Tab::make('Waiting for you')->icon(Heroicon::OutlinedClock)->badge($pending ?: null)->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('status', BookingStatus::Pending->value)),
            'coming' => Tab::make('Coming up')->icon(Heroicon::OutlinedCalendarDays)
                ->modifyQueryUsing(fn (Builder $q) => $q->whereIn('status', [BookingStatus::Pending->value, BookingStatus::Confirmed->value])->whereDate('event_date', '>=', today())->orderBy('event_date')),
            'done' => Tab::make('Finished')->icon(Heroicon::OutlinedFlag)
                ->modifyQueryUsing(fn (Builder $q) => $q->whereIn('status', [BookingStatus::Completed->value, BookingStatus::Cancelled->value])),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('download')
                ->label('Download Excel file')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->tooltip('Downloads the bookings you are looking at (including filters). Opens in Excel.')
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    /** Simple CSV (opens in Excel). Streams directly: no queue or extra setup needed. */
    public function downloadCsv(): StreamedResponse
    {
        $query = $this->getFilteredSortedTableQuery()->with('items');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read the file correctly
            fputcsv($out, ['Booking no.', 'Status', 'Event date', 'Event type', 'Name', 'Phone', 'Email', 'Area', 'Venue', 'Guests', 'Cups', 'Discount %', 'Estimated total (Rs.)', 'Drinks', 'Customer notes', 'Private notes', 'Received on', 'Type', 'Advance requested (Rs.)', 'Advance received']);

            $query->chunkById(200, function ($bookings) use ($out) {
                foreach ($bookings as $b) {
                    fputcsv($out, array_map([self::class, 'safeCell'], [
                        $b->reference, $b->status->getLabel(), $b->event_date->format('Y-m-d'), $b->eventTypeLabel(), $b->name, $b->phone, $b->email,
                        $b->area, $b->venue, $b->guests, $b->has_estimate ? $b->total_cups : '', $b->has_estimate ? $b->discount_percent : '', $b->estimated_total ?? '',
                        $b->items->map(fn ($i) => "{$i->item_name} x {$i->quantity}")->implode('; '),
                        $b->notes, $b->internal_notes, $b->created_at->format('Y-m-d H:i'),
                        $b->has_estimate ? 'With estimate' : 'Enquiry', $b->advance_amount ?? '', $b->advance_amount === null ? '' : ($b->advance_received ? 'Yes' : 'No'),
                    ]));
                }
            });

            fclose($out);
        }, 'aa-events-bookings-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops spreadsheet "formula injection": text starting with = + - @ is made harmless. */
    public static function safeCell(mixed $value): mixed
    {
        return (is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)) ? "'".$value : $value;
    }
}
