<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Observers\BookingObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ObservedBy(BookingObserver::class)]
class Booking extends Model
{
    protected $fillable = [
        'reference', 'idempotency_token', 'name', 'phone', 'email', 'event_date', 'event_type', 'event_type_other',
        'area', 'venue', 'guests', 'total_cups', 'discount_percent', 'estimated_total', 'has_estimate', 'advance_amount', 'advance_percent', 'advance_received', 'advance_received_at', 'advance_note',
        'status', 'customer_confirmed_at', 'customer_confirmed_ip', 'notes', 'internal_notes', 'ip_address',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'customer_confirmed_at' => 'datetime',
            'has_estimate' => 'boolean',
            'advance_received' => 'boolean',
            'advance_received_at' => 'date',
            'status' => BookingStatus::class,
        ];
    }

    /** Public URLs use the reference (AAE-2026-0001), not the numeric id. */
    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    public function advanceRemaining(): ?int
    {
        return ($this->has_estimate && $this->advance_amount !== null && $this->estimated_total !== null) ? max(0, $this->estimated_total - $this->advance_amount) : null;
    }

    /** Link in the "received" email: signed, no login, valid 14 days. Opens a page with a "Yes, confirm" button. */
    public function customerConfirmUrl(): string
    {
        return \Illuminate\Support\Facades\URL::temporarySignedRoute('booking.confirm', now()->addDays(14), ['reference' => $this->reference]);
    }

    /** Human-friendly event type, e.g. "Wedding" or the custom "Other" text. */
    public function eventTypeLabel(): string
    {
        $type = EventType::tryFrom($this->event_type);

        if ($type === EventType::Other && $this->event_type_other) {
            return $this->event_type_other;
        }

        return $type?->label() ?? ucfirst($this->event_type);
    }

    /** Phone in international format for wa.me links, e.g. 923018160621. */
    public function whatsappNumber(): string
    {
        $digits = preg_replace('/\D+/', '', $this->phone);

        return str_starts_with($digits, '0') ? '92'.substr($digits, 1) : $digits;
    }
}
