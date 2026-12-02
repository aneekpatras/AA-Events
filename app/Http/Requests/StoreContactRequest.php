<?php

namespace App\Http\Requests;

use App\Rules\Fields;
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
            'name' => Fields::name(),
            'email' => Fields::email(true),
            'phone' => Fields::phone(false),
            'message' => ['required', 'string', 'min:10', 'max:1000'],
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
            'website' => ['nullable'], // honeypot: handled silently in the controller (bots see a fake success)
        ];
    }

    public function messages(): array
    {
        return Fields::messages() + [
            'name.required' => 'Please tell us your name.',
            'email.required' => 'Please enter your email so we can reply.',
            'message.required' => 'Please write a short message.',
            'message.min' => 'Please write a little more (at least 10 characters).',
        ];
    }
}
