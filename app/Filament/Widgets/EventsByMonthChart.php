<?php

namespace App\Filament\Widgets;

use App\Enums\BookingStatus;
use App\Models\Booking;
use Filament\Widgets\ChartWidget;

class EventsByMonthChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Events per month';

    protected ?string $description = '3 months back and 3 months ahead (cancelled bookings are not counted).';

    protected ?string $maxHeight = '260px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $labels = [];
        $counts = [];

        for ($i = -3; $i <= 3; $i++) {
            $month = now()->startOfMonth()->addMonths($i);
            $labels[] = $month->format('M Y');
            $counts[] = Booking::where('status', '!=', BookingStatus::Cancelled->value)
                ->whereBetween('event_date', [$month->toDateString(), $month->copy()->endOfMonth()->toDateString()])->count();
        }

        return [
            'datasets' => [['label' => 'Events', 'data' => $counts, 'backgroundColor' => app(\App\Services\SettingsService::class)->color('primary'), 'borderRadius' => 6]],
            'labels' => $labels,
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['display' => false]], 'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]]];
    }
}
