<?php

namespace App\Filament\Pages;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\BlockedDate;
use App\Models\Booking;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/** Monthly calendar: bookings colour-coded by status, plus "block this date" so customers cannot book it. */
class Calendar extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Calendar';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.calendar';

    /** Month being shown, as "2026-12". */
    public string $month = '';

    public function mount(): void
    {
        $this->month = now()->format('Y-m');
    }

    public function getTitle(): string
    {
        return 'Calendar';
    }

    public function getSubheading(): ?string
    {
        return 'See all your events by date. Click a booking to open it. Use "Block" on a day you are not available.';
    }

    public function previousMonth(): void
    {
        $this->month = $this->first()->subMonthNoOverflow()->format('Y-m');
    }

    public function nextMonth(): void
    {
        $this->month = $this->first()->addMonthNoOverflow()->format('Y-m');
    }

    public function today(): void
    {
        $this->month = now()->format('Y-m');
    }

    private function first(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->month.'-01')->startOfDay();
    }

    /** Everything the view needs: weeks of days, each with its bookings and any block. */
    public function getCalendarProperty(): array
    {
        $first = $this->first();
        $start = $first->copy()->startOfWeek(Carbon::MONDAY);
        $end = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $bookings = Booking::whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', BookingStatus::Cancelled->value)->orderBy('created_at')->get()
            ->groupBy(fn ($b) => $b->event_date->toDateString());
        $cancelled = Booking::whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', BookingStatus::Cancelled->value)->count();
        $blocked = BlockedDate::whereBetween('date', [$start->toDateString(), $end->toDateString()])->get()
            ->keyBy(fn ($b) => $b->date->toDateString());

        $weeks = [];
        for ($day = $start->copy(); $day <= $end; $day->addDay()) {
            $key = $day->toDateString();
            $weeks[(int) floor($day->diffInDays($start) / 7)][] = [
                'date' => $key,
                'day' => $day->day,
                'inMonth' => $day->month === $first->month,
                'isToday' => $day->isToday(),
                'isPast' => $day->lt(today()),
                'bookings' => $bookings->get($key, collect()),
                'blocked' => $blocked->get($key),
            ];
        }

        return ['weeks' => $weeks, 'cancelled' => $cancelled, 'label' => $first->format('F Y')];
    }

    public function viewUrl(Booking $booking): string
    {
        return BookingResource::getUrl('view', ['record' => $booking]);
    }

    /** Pop-up asking for an optional reason, then blocks the date. */
    public function blockDateAction(): Action
    {
        return Action::make('blockDate')
            ->modalHeading(fn (array $arguments) => 'Block '.Carbon::parse($arguments['date'])->format('l, d F Y').'?')
            ->modalDescription('Customers will not be able to book this date on your website. Bookings you already have are not affected.')
            ->modalSubmitActionLabel('Yes, block this date')
            ->schema([TextInput::make('reason')->label('Reason (only you can see this)')->maxLength(100)->placeholder('Example: Family event')])
            ->action(function (array $data, array $arguments) {
                $date = Carbon::parse($arguments['date'])->toDateString();
                BlockedDate::firstOrCreate(['date' => $date], ['reason' => $data['reason'] ?? null]);
                Notification::make()->success()->title('Date blocked')->send();
            });
    }

    /** Unblocking removes a record, so only the owner can do it (staff cannot delete anything). */
    public function unblockDateAction(): Action
    {
        return Action::make('unblockDate')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments) => 'Open '.Carbon::parse($arguments['date'])->format('l, d F Y').' for bookings again?')
            ->modalDescription('Customers will be able to book this date again.')
            ->modalSubmitActionLabel('Yes, open this date')
            ->authorize(fn (array $arguments) => auth()->user()?->can('delete', BlockedDate::firstWhere('date', Carbon::parse($arguments['date'])->toDateString()) ?? new BlockedDate) ?? false)
            ->action(function (array $arguments) {
                BlockedDate::whereDate('date', Carbon::parse($arguments['date'])->toDateString())->delete();
                Notification::make()->success()->title('Date is open again')->send();
            });
    }
}
