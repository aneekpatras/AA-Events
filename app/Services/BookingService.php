<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Mail\BookingAdminAlertMail;
use App\Mail\BookingReceivedMail;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Rules\PakistaniPhone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class BookingService
{
    public function __construct(private PricingService $pricing, private SettingsService $settings)
    {
    }

    /** Create a pending booking from VALIDATED form data. Prices are recalculated here, never taken from the browser. */
    public function create(array $data, ?string $ip = null): Booking
    {
        $quote = $this->pricing->quote($data['drinks'] ?? []);
        $hasEstimate = $quote['cups'] > 0; // no drinks chosen = an enquiry: no price, no advance
        $advance = $hasEstimate ? $this->settings->advanceFor($quote['total']) : null;

        $booking = DB::transaction(function () use ($data, $quote, $ip, $hasEstimate, $advance) {
            $booking = Booking::create([
                'reference' => $this->nextReference(),
                'idempotency_token' => $data['idempotency_token'],
                'name' => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $data['name'])),
                'phone' => PakistaniPhone::normalize($data['phone']),
                'email' => filled($data['email'] ?? null) ? trim($data['email']) : null,
                'event_date' => $data['event_date'],
                'event_type' => $data['event_type'],
                'event_type_other' => $data['event_type'] === 'other' ? trim((string) ($data['event_type_other'] ?? '')) : null,
                'area' => $data['area'] === StoreBookingRequest::OTHER_AREA ? trim((string) $data['area_other']) : $data['area'],
                'venue' => trim($data['venue']),
                'guests' => (int) $data['guests'],
                'total_cups' => $quote['cups'],
                'discount_percent' => $hasEstimate ? $quote['discount_percent'] : 0,
                'estimated_total' => $hasEstimate ? $quote['total'] : null,
                'has_estimate' => $hasEstimate,
                'advance_amount' => $advance['amount'] ?? null,
                'advance_percent' => $advance['percent'] ?? null,
                'status' => BookingStatus::Pending,
                'notes' => filled($data['notes'] ?? null) ? trim($data['notes']) : null,
                'ip_address' => $ip,
            ]);

            foreach ($quote['lines'] as $line) {
                $booking->items()->create([
                    'menu_item_id' => $line['menu_item_id'],
                    'item_name' => $line['name'],
                    'unit_price' => $line['unit_price'],
                    'quantity' => $line['quantity'],
                ]);
            }

            return $booking;
        });

        $this->sendNewBookingEmails($booking);

        return $booking;
    }

    /** Next reference like AAE-2026-0001. Row-locked counter: two simultaneous bookings can never get the same number. */
    public function nextReference(): string
    {
        return DB::transaction(function () {
            $year = (int) now()->year;
            $row = DB::table('booking_sequences')->where('year', $year)->lockForUpdate()->first();

            if (! $row) {
                try {
                    DB::table('booking_sequences')->insert(['year' => $year, 'last_number' => 0]);
                } catch (UniqueConstraintViolationException) {
                    // another request created the row first: fine, we lock it below
                }
                $row = DB::table('booking_sequences')->where('year', $year)->lockForUpdate()->first();
            }

            $next = $row->last_number + 1;
            DB::table('booking_sequences')->where('year', $year)->update(['last_number' => $next]);

            return sprintf('AAE-%d-%04d', $year, $next);
        });
    }

    /** Customer confirmation + admin alert, both queued (sent by the cron queue worker). */
    private function sendNewBookingEmails(Booking $booking): void
    {
        if (filled($booking->email)) { // email is optional: only send the customer copy when one was given
            Mail::to($booking->email)->queue(new BookingReceivedMail($booking));
        }

        if ($to = $this->settings->notificationEmail()) {
            Mail::to($to)->queue(new BookingAdminAlertMail($booking));
        }
    }

    /** Pre-filled WhatsApp message with every booking detail. */
    public function whatsappMessage(Booking $booking): string
    {
        $booking->loadMissing('items');

        $lines = [
            'Hi AA Events! I just sent a '.($booking->has_estimate ? 'booking' : 'booking enquiry').' on your website.',
            '',
            "Reference: {$booking->reference}",
            "Name: {$booking->name}",
            "Phone: {$booking->phone}",
            'Date: '.$booking->event_date->format('l, d F Y'),
        ];
        array_push($lines, 'Event: '.$booking->eventTypeLabel(), "Area: {$booking->area}, Lahore", "Venue: {$booking->venue}", "Guests: {$booking->guests}", '');

        if ($booking->has_estimate) {
            $lines[] = "Drinks ({$booking->total_cups} cups):";
            $lines[] = $booking->items->map(fn ($i) => "- {$i->item_name} x {$i->quantity}")->implode("\n");
            $lines[] = '';
            $lines[] = 'Estimated total: Rs. '.number_format($booking->estimated_total);
            if ($booking->advance_amount !== null) {
                $lines[] = 'Advance requested: Rs. '.number_format($booking->advance_amount);
            }
        } else {
            $lines[] = 'No drinks chosen yet, please contact me.';
        }

        if ($booking->notes) {
            $lines[] = '';
            $lines[] = "Notes: {$booking->notes}";
        }

        return implode("\n", $lines);
    }

    /** Message for sending the advance receipt. */
    public function receiptMessage(Booking $booking): string
    {
        return implode("\n", [
            'Hi AA Events! I have paid the advance for my booking.',
            "Reference: {$booking->reference}",
            "Name: {$booking->name}",
            'Event date: '.$booking->event_date->format('d M Y'),
            'Advance paid: Rs. '.number_format((int) $booking->advance_amount),
            'I have paid, receipt attached.',
        ]);
    }
}
