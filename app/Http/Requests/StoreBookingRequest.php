<?php

namespace App\Http\Requests;

use App\Enums\BookingStatus;
use App\Enums\EventType;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\MenuItem;
use App\Rules\PakistaniPhone;
use App\Rules\Turnstile;
use App\Services\SettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    /** Value of the first dropdown option, "Anywhere in Lahore / other area". */
    public const OTHER_AREA = '__other';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $earliest = now()->startOfDay()->addDays(app(SettingsService::class)->minLeadDays());

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25', new PakistaniPhone],
            'email' => ['required', 'email:rfc', 'max:150'],
            'event_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$earliest->toDateString()],
            'event_type' => ['required', Rule::enum(EventType::class)],
            'event_type_other' => ['nullable', 'required_if:event_type,other', 'string', 'max:80'],
            'area' => ['required', 'string', 'max:80'],
            'area_other' => ['nullable', 'required_if:area,'.self::OTHER_AREA, 'string', 'min:2', 'max:80'],
            'venue' => ['required', 'string', 'min:3', 'max:200'],
            'guests' => ['required', 'integer', 'min:1', 'max:5000'],
            'drinks' => ['nullable', 'array'], // drinks are optional: no drinks = an enquiry
            'drinks.*' => ['nullable', 'integer', 'min:0', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'idempotency_token' => ['required', 'string', 'max:64'],
            'website' => ['nullable'], // honeypot (handled silently in the controller)
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
        ];
    }

    public function messages(): array
    {
        $lead = app(SettingsService::class)->minLeadDays();

        return [
            'name.required' => 'Please enter your full name.',
            'phone.required' => 'Please enter your phone number.',
            'email.required' => 'Please enter your email so we can send your confirmation.',
            'email.email' => 'That email address does not look right.',
            'event_date.required' => 'Please choose your event date.',
            'event_date.after_or_equal' => $lead > 0
                ? "Please choose a date at least {$lead} days from today. For sooner events, message us on WhatsApp."
                : 'Please choose today or a future date.',
            'event_type.required' => 'Please choose the type of event.',
            'event_type_other.required_if' => 'Please tell us what kind of event it is.',
            'area.required' => 'Please choose the area of Lahore.',
            'area_other.required_if' => 'Please type the area of Lahore.',
            'venue.required' => 'Please enter the venue name or address.',
            'guests.required' => 'Please enter the number of guests.',
            'guests.min' => 'Please enter at least 1 guest.',
        ];
    }

    /** Cross-field rules: minimum cups, valid drinks, blocked dates, per-day limit. */
    public function after(): array
    {
        return [function (Validator $v) {
            $settings = app(SettingsService::class);
            $drinks = array_filter(array_map('intval', (array) $this->input('drinks', [])), fn ($q) => $q > 0);

            // Only active menu items may be ordered.
            $valid = MenuItem::active()->whereIn('id', array_keys($drinks))->pluck('id')->all();
            if (array_diff(array_keys($drinks), $valid)) {
                $v->errors()->add('drinks', 'One of the selected drinks is no longer available. Please refresh the page.');
            }

            // Drinks are optional. The minimum only applies once at least one drink is chosen.
            $cups = array_sum($drinks);
            $min = $settings->minCups();
            if ($cups > 0 && $cups < $min) {
                $v->errors()->add('drinks', "The minimum order is {$min} cups in total. You have chosen {$cups}. Add more cups, or remove the drinks and we will plan them together.");
            }

            $area = (string) $this->input('area');
            if ($area !== self::OTHER_AREA && $area !== '' && ! in_array($area, config('aa.areas'), true)) {
                $v->errors()->add('area', 'Please choose an area from the list, or "Other".');
            }

            $date = $this->input('event_date');
            if (! $date || $v->errors()->has('event_date')) {
                return;
            }

            if (BlockedDate::whereDate('date', $date)->exists()) {
                $v->errors()->add('event_date', 'Sorry, we are not available on this date. Please choose another date or message us on WhatsApp.');
            }

            $max = $settings->maxBookingsPerDay();
            if ($max !== null && Booking::whereDate('event_date', $date)->where('status', '!=', BookingStatus::Cancelled->value)->count() >= $max) {
                $v->errors()->add('event_date', 'Sorry, we are fully booked on this date. Please choose another date or message us on WhatsApp.');
            }
        }];
    }
}
