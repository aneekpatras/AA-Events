<?php

namespace App\Rules;

/** One place for the field rules shared by the Book Now, Quick enquiry and Contact forms (and the admin forms). */
class Fields
{
    public const NAME_REGEX = "/^[\\p{L}\\s.'\\-]+$/u";

    public const MAX_GUESTS = 50000;

    public static function name(): array
    {
        return ['required', 'string', 'min:2', 'max:60', 'regex:'.self::NAME_REGEX];
    }

    public static function phone(bool $required = true): array
    {
        return [$required ? 'required' : 'nullable', 'string', 'max:25', new PakistaniPhone];
    }

    public static function email(bool $required = false): array
    {
        return [$required ? 'required' : 'nullable', 'email:rfc', 'max:100'];
    }

    public static function guests(): array
    {
        return ['required', 'integer', 'regex:/^\d{1,5}$/', 'min:1', 'max:'.self::MAX_GUESTS];
    }

    public static function messages(): array
    {
        return [
            'name.min' => 'Please enter your full name (at least 2 letters).',
            'name.max' => 'The name can be at most 60 characters.',
            'name.regex' => 'The name can only have letters, spaces, dots, apostrophes and hyphens.',
            'email.email' => 'That email address does not look right.',
            'email.max' => 'The email can be at most 100 characters.',
            'guests.integer' => 'Please enter the number of guests as a whole number.',
            'guests.regex' => 'Please enter the number of guests as a whole number.',
            'guests.min' => 'Please enter at least 1 guest.',
            'guests.max' => 'Guests can be at most 50,000. For a bigger event, message us on WhatsApp.',
            'event_type_other.max' => 'Please keep this to 60 characters or fewer.',
            'area_other.max' => 'Please keep this to 60 characters or fewer.',
            'venue.max' => 'The venue can be at most 200 characters.',
            'notes.max' => 'Notes can be at most 1000 characters.',
            'message.max' => 'The message can be at most 1000 characters.',
        ];
    }

    /**
     * For admin edit forms: apply a rule only when the value was actually changed, so old records
     * (old phone formats, long names) can still be opened and saved without being rejected.
     */
    public static function onlyIfChanged(?\Illuminate\Database\Eloquent\Model $record, string $attribute, \Illuminate\Contracts\Validation\ValidationRule $rule): \Closure
    {
        return function (string $attr, mixed $value, \Closure $fail) use ($record, $attribute, $rule) {
            if ($record && (string) $record->getOriginal($attribute) === (string) $value) {
                return;
            }
            $rule->validate($attr, $value, $fail);
        };
    }
}
