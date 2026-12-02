<?php

namespace App\Filament\Resources\Bookings\Pages;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\BookingActions;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewBooking extends ViewRecord
{
    protected static string $resource = BookingResource::class;

    public function getTitle(): string
    {
        return 'Booking '.$this->record->reference;
    }

    protected function getHeaderActions(): array
    {
        return [
            BookingActions::setPrice()->size('lg'),
            BookingActions::confirm()->size('lg'),
            BookingActions::whatsapp()->size('lg'),
            BookingActions::emailPayment(),
            BookingActions::complete(),
            BookingActions::cancel(),
            EditAction::make()->label('Edit details / add private notes')->color('gray'),
        ];
    }
}
