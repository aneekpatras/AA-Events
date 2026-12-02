<?php

namespace App\Filament\Support;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Mail\BookingPaymentDetailsMail;
use App\Models\MenuItem;
use App\Services\PricingService;
use App\Services\SettingsService;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * The one-click buttons for a booking, shared by the bookings list, the booking page and the dashboard.
 * Changing the status to Confirmed or Cancelled also emails the customer (see BookingObserver).
 */
class BookingActions
{
    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Confirm')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Pending)
            ->requiresConfirmation()
            ->modalHeading('Confirm this booking?')
            ->modalDescription('The customer will get an email saying their booking is confirmed.')
            ->modalSubmitActionLabel('Yes, confirm it')
            ->action(fn (Booking $record) => self::change($record, BookingStatus::Confirmed, 'Booking confirmed. The customer has been emailed.'));
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label('Cancel booking')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (Booking $record) => in_array($record->status, [BookingStatus::Pending, BookingStatus::Confirmed], true))
            ->requiresConfirmation()
            ->modalHeading('Cancel this booking?')
            ->modalDescription('The customer will get an email saying their booking was cancelled. You cannot undo the email.')
            ->modalSubmitActionLabel('Yes, cancel it')
            ->action(fn (Booking $record) => self::change($record, BookingStatus::Cancelled, 'Booking cancelled. The customer has been emailed.'));
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('Mark as done')
            ->icon(Heroicon::OutlinedFlag)
            ->color('gray')
            ->visible(fn (Booking $record) => $record->status === BookingStatus::Confirmed)
            ->requiresConfirmation()
            ->modalHeading('Mark this event as done?')
            ->modalDescription('Use this after the event has finished. No email is sent.')
            ->action(fn (Booking $record) => self::change($record, BookingStatus::Completed, 'Marked as done.'));
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Booking $record) => self::whatsappUrl($record), shouldOpenInNewTab: true);
    }

    /** Message to the customer; includes the estimate and advance once a price is set. */
    public static function whatsappUrl(Booking $record): string
    {
        $text = "Hi {$record->name}, this is AA Events about your booking {$record->reference} on ".$record->event_date->format('d M Y').'.';
        if ($record->has_estimate && $record->advance_amount !== null) {
            $text .= ' Estimated total: Rs. '.number_format($record->estimated_total).'. Advance to reserve your date: Rs. '.number_format($record->advance_amount)
                .' (remaining Rs. '.number_format((int) $record->advanceRemaining()).'). We will share the payment details here.';
        }

        return 'https://wa.me/'.$record->whatsappNumber().'?text='.rawurlencode($text);
    }

    /** For enquiries: enter the drinks (or just a total price). Works out the estimate and the advance. */
    public static function setPrice(): Action
    {
        return Action::make('setPrice')
            ->label('Add drinks / set price')
            ->icon(Heroicon::OutlinedCurrencyDollar)
            ->color('warning')
            ->visible(fn (Booking $record) => ! $record->has_estimate && in_array($record->status, [BookingStatus::Pending, BookingStatus::Confirmed], true))
            ->modalHeading('Add drinks and set the price')
            ->modalDescription('Use this after you have talked to the customer. Add the drinks and cups, or just type a total price. The advance is worked out for you.')
            ->modalSubmitActionLabel('Save price')
            ->schema([
                Repeater::make('drinks')->label('Drinks')->addActionLabel('Add a drink')->defaultItems(0)->columns(2)
                    ->schema([
                        Select::make('menu_item_id')->label('Drink')->required()->native(false)->searchable()
                            ->options(fn () => MenuItem::active()->orderBy('name')->get()->mapWithKeys(fn ($i) => [$i->id => $i->name.' (Rs. '.number_format($i->price).')'])->all()),
                        TextInput::make('quantity')->label('Cups')->numeric()->integer()->minValue(1)->maxValue(5000)->required(),
                    ]),
                TextInput::make('custom_total')->label('Or type a total price (optional)')->numeric()->integer()->minValue(1)->prefix('Rs.')
                    ->helperText('If you fill this in, it is used instead of the drinks total. Leave empty to use the drinks you added.'),
            ])
            ->action(function (Booking $record, array $data) {
                $quantities = [];
                foreach ($data['drinks'] ?? [] as $row) {
                    $quantities[$row['menu_item_id']] = ($quantities[$row['menu_item_id']] ?? 0) + (int) $row['quantity'];
                }
                $custom = filled($data['custom_total'] ?? null) ? (int) $data['custom_total'] : null;

                if (! $quantities && ! $custom) {
                    Notification::make()->danger()->title('Nothing to save')->body('Add at least one drink, or type a total price.')->send();

                    return;
                }

                $quote = app(PricingService::class)->quote($quantities);
                $total = $custom ?? $quote['total'];
                $advance = app(SettingsService::class)->advanceFor($total);

                DB::transaction(function () use ($record, $quote, $total, $advance) {
                    $record->items()->delete();
                    foreach ($quote['lines'] as $line) {
                        $record->items()->create(['menu_item_id' => $line['menu_item_id'], 'item_name' => $line['name'], 'unit_price' => $line['unit_price'], 'quantity' => $line['quantity']]);
                    }
                    $record->update([
                        'total_cups' => $quote['cups'], 'discount_percent' => $quote['discount_percent'], 'estimated_total' => $total,
                        'has_estimate' => true, 'advance_amount' => $advance['amount'], 'advance_percent' => $advance['percent'],
                    ]);
                });

                Notification::make()->success()->title('Price saved')
                    ->body('Estimated total Rs. '.number_format($total).', advance Rs. '.number_format($advance['amount']).'. Now send the payment details to the customer.')
                    ->actions([
                        Action::make('wa')->label('Open WhatsApp')->url(self::whatsappUrl($record->refresh()), shouldOpenInNewTab: true),
                    ])->persistent()->send();
            });
    }

    /** Branded email with the price, the advance and the payment accounts. */
    public static function emailPayment(): Action
    {
        return Action::make('emailPayment')
            ->label('Email payment details to customer')
            ->icon(Heroicon::OutlinedEnvelope)
            ->color('info')
            ->visible(fn (Booking $record) => filled($record->email) && $record->has_estimate && $record->advance_amount !== null && in_array($record->status, [BookingStatus::Pending, BookingStatus::Confirmed], true))
            ->requiresConfirmation()
            ->modalHeading('Email the payment details?')
            ->modalDescription('The customer gets an email with the estimate, the advance and where to send it.')
            ->modalSubmitActionLabel('Yes, send the email')
            ->action(function (Booking $record) {
                Mail::to($record->email)->queue(new BookingPaymentDetailsMail($record));
                Notification::make()->success()->title('Email on its way to '.$record->email)->send();
            });
    }

    private static function change(Booking $record, BookingStatus $status, string $message): void
    {
        $record->update(['status' => $status]); // the observer queues the customer email when needed

        Notification::make()->title($message)->success()->send();
    }
}
