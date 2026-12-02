<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreContactRequest;
use App\Mail\ContactMessageMail;
use App\Models\ContactMessage;
use App\Rules\PakistaniPhone;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show()
    {
        return view('pages.contact');
    }

    public function store(StoreContactRequest $request, SettingsService $settings): RedirectResponse
    {
        $done = redirect()->to(route('contact').'#contact-form')
            ->with('contact_sent', 'Thank you! Your message has been sent. We will get back to you soon.');

        // Honeypot: real people never see or fill this field. Bots get a fake "success" and nothing is saved.
        if ($request->filled('website')) {
            return $done;
        }

        $message = ContactMessage::create([
            'name' => trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $request->string('name')->value())),
            'email' => $request->string('email')->trim()->value(),
            'phone' => $request->filled('phone') ? PakistaniPhone::normalize($request->string('phone')->value()) : null,
            'message' => $request->string('message')->trim()->value(),
            'ip_address' => $request->ip(),
        ]);

        if ($to = $settings->notificationEmail()) {
            Mail::to($to)->queue(new ContactMessageMail($message));
        }

        return $done;
    }
}
