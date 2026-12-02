<?php

namespace App\Filament\Resources\Bookings\Schemas;

use App\Models\Booking;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Booking')->columns(4)->schema([
                TextEntry::make('reference')->label('Booking no.')->weight('bold')->size('lg')->copyable(),
                TextEntry::make('status')->label('Status')->badge()->size('lg'),
                TextEntry::make('customer_confirmed_at')->label('Customer confirmed')->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Yes, '.\Illuminate\Support\Carbon::parse($state)->format('d M Y, h:i A') : 'Not yet')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->helperText('Set when the customer presses the button in their email. It does not confirm the booking.'),
                TextEntry::make('created_at')->label('Received')->dateTime('d M Y, h:i A'),
            ]),
            Section::make('Customer')->columns(3)->schema([
                TextEntry::make('name')->label('Name'),
                TextEntry::make('phone')->label('Phone / WhatsApp')
                    ->url(fn (Booking $r) => 'https://wa.me/'.$r->whatsappNumber(), shouldOpenInNewTab: true)->color('success')
                    ->helperText('Tap to open WhatsApp'),
                TextEntry::make('email')->label('Email')->placeholder('Not given')->url(fn (Booking $r) => filled($r->email) ? 'mailto:'.$r->email : null),
            ]),
            Section::make('Event')->columns(3)->schema([
                TextEntry::make('event_date')->label('Date')->date('l, d F Y'),
                TextEntry::make('event_type')->label('Event type')->formatStateUsing(fn ($state, Booking $r) => $r->eventTypeLabel()),
                TextEntry::make('guests')->label('Guests'),
                TextEntry::make('venue')->label('Venue')->columnSpan(2),
                TextEntry::make('area')->label('Area'),
            ]),
            Section::make('Drinks and price')->schema([
                RepeatableEntry::make('items')->label('')->columns(3)->schema([
                    TextEntry::make('item_name')->label('Drink'),
                    TextEntry::make('quantity')->label('Cups'),
                    TextEntry::make('unit_price')->label('Price per cup')->formatStateUsing(fn ($state) => 'Rs. '.number_format($state)),
                ]),
                TextEntry::make('enquiry_note')->label('')->columnSpanFull()->visible(fn (Booking $r) => ! $r->has_estimate)
                    ->state('ENQUIRY: no drinks were chosen. Call or WhatsApp the customer, then press "Add drinks / set price" at the top.')->color('warning')->weight('bold'),
                TextEntry::make('total_cups')->label('Total cups'),
                TextEntry::make('discount_percent')->label('Bulk discount')->formatStateUsing(fn ($state) => $state ? "{$state}% off" : 'None'),
                TextEntry::make('estimated_total')->label('Estimated total (final price is agreed on WhatsApp)')
                    ->placeholder('Not set yet')->formatStateUsing(fn ($state) => 'Rs. '.number_format($state))->weight('bold')->size('lg'),
            ]),
            Section::make('Advance payment')->columns(4)->visible(fn (Booking $r) => $r->has_estimate && $r->advance_amount !== null)->schema([
                TextEntry::make('advance_amount')->label('Advance requested')->formatStateUsing(fn ($state, Booking $r) => 'Rs. '.number_format($state).' ('.$r->advance_percent.'%)')->weight('bold'),
                TextEntry::make('advance_remaining')->label('Remaining after advance')->state(fn (Booking $r) => 'Rs. '.number_format((int) $r->advanceRemaining())),
                TextEntry::make('advance_received')->label('Advance received')->badge()
                    ->formatStateUsing(fn ($state, Booking $r) => $state ? 'Yes'.($r->advance_received_at ? ', '.$r->advance_received_at->format('d M Y') : '') : 'Not yet')
                    ->color(fn ($state) => $state ? 'success' : 'warning')
                    ->helperText('Change it with "Edit details". It never changes the booking status.'),
                TextEntry::make('advance_note')->label('Payment note')->placeholder('None'),
            ]),
            Section::make('Notes')->columns(2)->schema([
                TextEntry::make('notes')->label('Customer\'s notes')->placeholder('The customer did not write any notes.'),
                TextEntry::make('internal_notes')->label('Your private notes (customer cannot see these)')->placeholder('No private notes yet. Use "Edit details" to add some.'),
            ]),
        ]);
    }
}
