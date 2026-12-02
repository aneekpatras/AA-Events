<?php

namespace App\Http\Requests;

use App\Enums\EventType;
use App\Rules\PakistaniPhone;
use App\Rules\Turnstile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class QuickEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', '', (string) $this->input('name')))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25', new PakistaniPhone],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'event_type' => ['nullable', Rule::enum(EventType::class)],
            'event_type_other' => ['nullable', 'string', 'max:80'],
            'page_url' => ['nullable', 'string', 'max:300'],
            'website' => ['nullable'], // honeypot
            'cf-turnstile-response' => [Turnstile::enabled() ? 'required' : 'nullable', new Turnstile],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Please enter your name.',
            'name.min' => 'Please enter your name.',
            'phone.required' => 'Please enter your phone number.',
            'email.email' => 'That email does not look right.',
        ];
    }
}
