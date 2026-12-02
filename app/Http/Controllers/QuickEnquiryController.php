<?php

namespace App\Http\Controllers;

use App\Http\Requests\QuickEnquiryRequest;
use App\Mail\QuickEnquiryAdminMail;
use App\Mail\QuickEnquiryThanksMail;
use App\Models\QuickEnquiry;
use App\Rules\PakistaniPhone;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class QuickEnquiryController extends Controller
{
    public function store(QuickEnquiryRequest $request, SettingsService $settings): JsonResponse
    {
        // Honeypot: bots get a fake success and nothing is saved.
        if ($request->filled('website')) {
            return response()->json(['ok' => true]);
        }

        $type = $request->input('event_type') ?: null;
        $enquiry = QuickEnquiry::create([
            'name' => $request->input('name'),
            'phone' => PakistaniPhone::normalize($request->string('phone')->value()),
            'email' => $request->filled('email') ? trim($request->string('email')->value()) : null,
            'event_type' => $type,
            'event_type_other' => $type === 'other' && $request->filled('event_type_other') ? trim($request->string('event_type_other')->value()) : null,
            'page_url' => $request->filled('page_url') ? Str::limit((string) $request->input('page_url'), 300, '') : null,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);

        if ($to = $settings->notificationEmail()) {
            Mail::to($to)->queue(new QuickEnquiryAdminMail($enquiry));
        }
        if ($enquiry->email) {
            Mail::to($enquiry->email)->queue(new QuickEnquiryThanksMail($enquiry));
        }

        return response()->json(['ok' => true]);
    }
}
