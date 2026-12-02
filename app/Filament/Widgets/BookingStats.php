<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Models\Booking;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class BookingStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'At a glance';

    protected function getStats(): array
    {
        // "Active" = not cancelled. Counted by the day of the EVENT.
        $active = fn () => Booking::query()->where('status', '!=', BookingStatus::Cancelled->value);

        $today = $active()->whereDate('event_date', today())->count();
        $week = $active()->whereBetween('event_date', [now()->startOfWeek()->toDateString(), now()->endOfWeek()->toDateString()])->count();
        $month = $active()->whereBetween('event_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count();
        $pending = Booking::where('status', BookingStatus::Pending->value)->count();
        $upcoming = $active()->whereBetween('event_date', [today()->toDateString(), today()->addDays(30)->toDateString()])->count();
        $revenue = Booking::whereIn('status', [BookingStatus::Confirmed->value, BookingStatus::Completed->value])
            ->whereBetween('event_date', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('estimated_total');

        $enquiries = Booking::where('status', BookingStatus::Pending->value)->where('has_estimate', false)->count();

        $quick = \App\Models\QuickEnquiry::where('status', 'new')->count();

        return [
            Stat::make('New quick enquiries', $quick)
                ->description($quick ? 'People waiting for your call' : 'No new quick enquiries')
                ->descriptionIcon($quick ? Heroicon::OutlinedPhone : Heroicon::OutlinedCheckCircle)
                ->color($quick ? 'warning' : 'success')
                ->url(\App\Filament\Resources\QuickEnquiries\QuickEnquiryResource::getUrl('index', ['filters' => ['status' => ['value' => 'new']]])),
            Stat::make('Enquiries to call', $enquiries)
                ->description($enquiries ? 'No drinks chosen: call to plan the order' : 'No enquiries waiting')
                ->descriptionIcon($enquiries ? Heroicon::OutlinedPhone : Heroicon::OutlinedCheckCircle)
                ->color($enquiries ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'pending', 'filters' => ['has_estimate' => ['value' => '0']]])),
            Stat::make('Waiting for your answer', $pending)
                ->description($pending ? 'Tap here to review them' : 'All caught up, well done!')
                ->descriptionIcon($pending ? Heroicon::OutlinedClock : Heroicon::OutlinedCheckCircle)
                ->color($pending ? 'warning' : 'success')
                ->url(BookingResource::getUrl('index', ['tab' => 'pending']))
                ->extraAttributes(['class' => $pending ? 'ring-2 ring-warning-500' : '']),
            Stat::make('Events today', $today)->description('Events to set up today')->descriptionIcon(Heroicon::OutlinedSun)->color('primary'),
            Stat::make('Events this week', $week)->description('Monday to Sunday')->descriptionIcon(Heroicon::OutlinedCalendarDays),
            Stat::make('Events this month', $month)->description(now()->format('F Y'))->descriptionIcon(Heroicon::OutlinedCalendar),
            Stat::make('Coming up (next 30 days)', $upcoming)->description('Pending and confirmed events')->descriptionIcon(Heroicon::OutlinedArrowTrendingUp),
            Stat::make('Estimated income this month', 'Rs. '.number_format($revenue))
                ->description('From confirmed and finished bookings (estimates)')->descriptionIcon(Heroicon::OutlinedBanknotes)->color('success'),
        ];
    }
}
