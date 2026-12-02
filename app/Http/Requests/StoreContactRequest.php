<?php

namespace App\Http\Requests;

use App\Rules\PakistaniPhone;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;

class StoreContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:150'],
            'phone' => ['nullable', 'string', 'max:25', new PakistaniPhone],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
            'website' => ['nullable'], // honeypot: handled silently in the controller (bots see a fake success)
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please tell us your name.',
            'email.required' => 'Please enter your email so we can reply.',
            'email.email' => 'That email address does not look right.',
            'message.required' => 'Please write a short message.',
            'message.min' => 'Please write a little more (at least 10 characters).',
        ];
    }
}
