@extends('layouts.app')

@section('title', 'Contact AA Events | Book a Coffee & Drinks Stall in Lahore')
@section('description', 'Call, WhatsApp or message AA Events to book a live coffee, chai and mocktail stall for your wedding or event in Lahore. We serve all of Lahore.')

@php
    $phoneDigits = preg_replace('/[^\d+]/', '', $site->phone());
    $mapUrl = $site->mapEmbedUrl();
    $areas = ['DHA', 'Gulberg', 'Johar Town', 'Bahria Town', 'Model Town', 'Cantt', 'Wapda Town'];
    $field = 'mt-1 block min-h-12 w-full rounded-[14px] border border-coffee/30 bg-white px-4 py-3 text-coffee placeholder:text-coffee/40 focus:border-maroon';
@endphp

@section('content')
<x-page-hero eyebrow="Get in touch" title="Let's plan your event drinks"
    intro="Call, WhatsApp or send a note. We reply as soon as we can."/>

<section class="section">
    <div class="container-x grid gap-10 lg:grid-cols-5">
        {{-- Contact details --}}
        <div class="space-y-5 lg:col-span-2">
            <div data-reveal class="frame bg-white p-5">
                <h2 class="text-xl">Call or WhatsApp</h2>
                <p class="mt-2"><a class="font-serif text-2xl font-bold text-maroon hover:text-gold-dark" href="tel:{{ $phoneDigits }}">{{ $site->phone() }}</a></p>
                <a href="{{ $site->whatsappUrl('Hi AA Events! I would like to know about booking drinks for my event.') }}" target="_blank" rel="noopener"
                   class="btn mt-4 w-full bg-[#25D366] !text-coffee hover:bg-[#1da851]">
                    <svg viewBox="0 0 24 24" class="size-5" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.600 15L2 22l5.200-1.400A10 10 0 1 0 12 2zm5 13.800c-.2.600-1.200 1.100-1.700 1.200-.500.100-1.100.100-3.500-.900-3-1.300-4.900-4.400-5-4.600-.2-.2-1.200-1.600-1.200-3s.7-2.100 1-2.400c.2-.3.500-.3.700-.3h.5c.2 0 .4 0 .6.500l.8 2c.1.2.1.400 0 .5l-.4.600-.3.400c-.1.200-.3.300-.1.600.2.300.8 1.300 1.700 2.100 1.200 1 2.100 1.300 2.400 1.500.3.100.5.100.6-.1l.9-1.100c.2-.2.400-.2.600-.1l2 1c.3.100.5.200.5.300.1.200.1.700-.1 1.300z"/></svg>
                    Chat on WhatsApp
                </a>
            </div>

            @if ($site->email())
            <div data-reveal class="frame bg-white p-5">
                <h2 class="text-xl">Email</h2>
                <p class="mt-2 break-all"><a class="text-maroon underline" href="mailto:{{ $site->email() }}">{{ $site->email() }}</a></p>
            </div>
            @endif

            <div data-reveal class="frame bg-white p-5">
                <h2 class="text-xl">Follow us</h2>
                <ul class="mt-3 flex flex-wrap gap-3">
                    <li><a class="btn btn-outline-dark !px-5" href="{{ $site->get('instagram') }}" target="_blank" rel="noopener">Instagram</a></li>
                    <li><a class="btn btn-outline-dark !px-5" href="{{ $site->get('facebook') }}" target="_blank" rel="noopener">Facebook</a></li>
                </ul>
            </div>

            <div data-reveal class="border-t border-coffee/10 pt-6">
                <h2 class="text-xl">Where we serve</h2>
                <p class="mt-2 text-coffee-soft"><strong class="text-maroon">All of Lahore</strong>, including {{ implode(', ', $areas) }} and more.</p>
            </div>
        </div>

        {{-- Contact form --}}
        <div class="lg:col-span-3" id="contact-form">
            <div data-reveal class="frame bg-white p-5 sm:p-5">
                <h2 class="text-2xl sm:text-3xl">Send us a message</h2>
                <p class="mt-1 text-coffee-soft">Or <a class="text-maroon underline" href="{{ route('booking.create') }}">book your event online</a>.</p>

                @if (session('contact_sent'))
                    <div role="status" class="mt-6 border-l-4 border-green-700 bg-green-50 px-4 py-3 text-green-900">{{ session('contact_sent') }}</div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mt-6 border-l-4 border-red-700 bg-red-50 px-4 py-3 text-red-900">
                        <p class="font-semibold">Please check the form:</p>
                        <ul class="list-disc pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('contact.store') }}" class="mt-6 space-y-5" novalidate>
                    @csrf
                    {{-- Honeypot: hidden from people, tempting for bots --}}
                    <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true">
                        <label>Leave this field empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                    </div>

                    <div>
                        <label for="name" class="font-semibold">Your name <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="60" data-filter="name" autocomplete="name" class="{{ $field }}" @error('name') aria-invalid="true" @enderror>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="email" class="font-semibold">Email <span class="text-maroon" aria-hidden="true">*</span></label>
                            <input id="email" name="email" type="email" maxlength="100" data-check="email" value="{{ old('email') }}" required autocomplete="email" class="{{ $field }}" @error('email') aria-invalid="true" @enderror>
                        </div>
                        <div>
                            <label for="phone" class="font-semibold">Phone / WhatsApp <span class="font-normal text-coffee-soft">(optional)</span></label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" type="tel" inputmode="numeric" maxlength="13" data-filter="phone" data-check="phone" placeholder="03011234567" autocomplete="tel" class="{{ $field }}" @error('phone') aria-invalid="true" @enderror>
                        </div>
                    </div>
                    <div>
                        <label for="message" class="font-semibold">Your message <span class="text-maroon" aria-hidden="true">*</span></label>
                        <textarea id="message" name="message" rows="5" maxlength="1000" required class="{{ $field }}" placeholder="Tell us about your event: date, area in Lahore and roughly how many guests." @error('message') aria-invalid="true" @enderror>{{ old('message') }}</textarea>
                    </div>
                    @if (\App\Rules\Turnstile::enabled())<div class="cf-turnstile" data-sitekey="{{ config('aa.turnstile.site_key') }}"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
                    <button type="submit" class="btn btn-maroon w-full sm:w-auto">Send message</button>
                </form>
            </div>
        </div>
    </div>
</section>

@if ($mapUrl)
<section class="pb-16 sm:pb-24">
    <div class="container-x" data-reveal>
        <div class="frame overflow-hidden bg-white p-2">
            <iframe src="{{ $mapUrl }}" title="Map of Lahore" class="h-80 w-full border-0 sm:h-96" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        </div>
    </div>
</section>
@endif
@endsection
