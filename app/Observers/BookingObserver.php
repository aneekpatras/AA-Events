<?php

namespace App\Observers;

use App\Enums\BookingStatus;
use App\Mail\BookingStatusMail;
use App\Models\Booking;
use Illuminate\Support\Facades\Mail;

/** Emails the customer when an admin changes a booking to Confirmed or Cancelled (from any screen). */
class BookingObserver
{
    public function updated(Booking $booking): void
    {
        if (! $booking->wasChanged('status')) {
            return;
        }

        if (filled($booking->email) && in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::Cancelled], true)) {
            Mail::to($booking->email)->queue(new BookingStatusMail($booking, $booking->status));
        }
    }
}
