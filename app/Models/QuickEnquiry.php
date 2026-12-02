<?php

namespace App\Models;

use App\Enums\EventType;
use App\Rules\PakistaniPhone;
use Illuminate\Database\Eloquent\Model;

class QuickEnquiry extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'event_type', 'event_type_other', 'page_url', 'ip', 'user_agent', 'status', 'notes'];

    public function eventTypeLabel(): string
    {
        if (! $this->event_type) {
            return 'Not given';
        }
        if ($this->event_type === 'other') {
            return $this->event_type_other ?: 'Other';
        }

        return EventType::tryFrom($this->event_type)?->label() ?? $this->event_type;
    }

    /** International digits for wa.me links, e.g. 923018160621. */
    public function whatsappDigits(): string
    {
        $d = PakistaniPhone::digits($this->phone);

        return str_starts_with($d, '0') ? '92'.substr($d, 1) : $d;
    }
}
