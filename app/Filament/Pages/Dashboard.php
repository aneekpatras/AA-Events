<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;
use Filament\Support\Icons\Heroicon;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

    public function getTitle(): string
    {
        return 'Welcome back!';
    }

    public function getSubheading(): ?string
    {
        return 'Here is what is happening with your bookings.';
    }

    public function getColumns(): int|array
    {
        return 2;
    }
}
