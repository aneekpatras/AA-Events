@extends('layouts.app')

@section('title', 'Book Your Coffee & Drinks Stall in Lahore | AA Events')
@section('description', 'Book a live coffee, chai, juice or mocktail stall for your wedding or event in Lahore. Choose your drinks, see a live price estimate and send your booking in two minutes.')
@section('hide_wa', '1')
@section('hide_qe', '1')

@php
    $min = $site->minCups();
    $input = 'mt-1.5 block min-h-12 w-full rounded-[14px] border border-coffee/30 bg-white px-4 py-3 text-base text-coffee placeholder:text-coffee/40 focus:border-maroon aria-[invalid=true]:border-red-700 aria-[invalid=true]:bg-red-50';
    $label = 'block font-semibold';
    $oldDrinks = collect(old('drinks', []))->filter(fn ($q) => (int) $q > 0)->map(fn ($q) => (int) $q)->all();
    $openDrinks = count($oldDrinks) > 0 || $errors->has('drinks') || $errors->has('drinks.*'); // step 3 stays open when it matters
    $fieldLabels = ['name' => 'name', 'phone' => 'phone', 'email' => 'email', 'event_date' => 'event_date', 'event_type' => 'event_type', 'event_type_other' => 'event_type_other', 'area' => 'area', 'venue' => 'venue', 'guests' => 'guests', 'drinks' => 'drinks', 'drinks.*' => 'drinks'];
@endphp

@push('head')
    @if (\App\Rules\Turnstile::enabled())<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>@endif
@endpush

@section('content')
<x-page-hero eyebrow="Book Now" title="Book your event"
    intro="Send a request in one minute. We serve all of Lahore."/>

<section class="section !pt-10 sm:!pt-16"
    x-data="bookingForm({ menu: @js($menuData), tiers: @js($tiers), minCups: {{ $min }}, old: @js($oldDrinks), eventType: @js(old('event_type', '')), area: @js(old('area', '')), openDrinks: @js($openDrinks) })"
    @pageshow.window="submitting = false">
    <div class="container-x">
        <form method="POST" action="{{ route('booking.store') }}" novalidate @submit="submit($event)" class="grid gap-8 pb-28 lg:grid-cols-3 lg:pb-0">
            @csrf
            <input type="hidden" name="idempotency_token" value="{{ old('idempotency_token', $token) }}">
            {{-- Honeypot --}}
            <div class="absolute -left-[9999px] h-0 w-0 overflow-hidden" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            <div class="space-y-8 lg:col-span-2">
                {{-- Error summary --}}
                @if ($errors->any())
                    <div role="alert" tabindex="-1" x-init="$el.focus()" class="border-l-4 border-red-700 bg-red-50 px-4 py-4 text-red-900">
                        <p class="font-semibold">Please fix {{ $errors->count() === 1 ? 'this' : 'these' }} before sending:</p>
                        <ul class="mt-1 list-disc pl-5 text-sm">
                            @foreach ($errors->keys() as $key)
                                <li><a class="underline" href="#{{ explode('.', $key)[0] === 'drinks' ? 'drinks' : $key }}">{{ $errors->first($key) }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- 1. Your details --}}
                <fieldset class="frame space-y-5 bg-white p-5 sm:p-5">
                    <legend class="sr-only">Your details</legend>
                    <h2 class="text-2xl">1. Your details</h2>
                    <div>
                        <label for="name" class="{{ $label }}">Full name <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required maxlength="60" data-filter="name" autocomplete="name" class="{{ $input }}" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                        <x-field-error name="name"/>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="phone" class="{{ $label }}">Phone / WhatsApp <span class="text-maroon" aria-hidden="true">*</span></label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" required type="tel" inputmode="numeric" maxlength="13" data-filter="phone" data-check="phone" placeholder="03011234567" autocomplete="tel" class="{{ $input }}" @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror>
                            <x-field-error name="phone"/>
                        </div>
                        <div>
                            <label for="email" class="{{ $label }}">Email <span class="font-normal text-coffee-soft">(optional)</span></label>
                            <input id="email" name="email" type="email" inputmode="email" maxlength="100" data-check="email" value="{{ old('email') }}" autocomplete="email" class="{{ $input }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                            <x-field-error name="email"/>
                        </div>
                    </div>
                </fieldset>

                {{-- 2. Event --}}
                <fieldset class="frame space-y-5 bg-white p-5 sm:p-5">
                    <legend class="sr-only">Your event</legend>
                    <h2 class="text-2xl">2. Your event</h2>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="event_date" class="{{ $label }}">Event date <span class="text-maroon" aria-hidden="true">*</span></label>
                            <input id="event_date" name="event_date" type="date" min="{{ $earliest }}" value="{{ old('event_date') }}" required class="{{ $input }}" @error('event_date') aria-invalid="true" aria-describedby="event_date-error" @enderror>
                            <x-field-error name="event_date"/>
                            <p class="mt-1 text-xs text-coffee-soft">From {{ \Illuminate\Support\Carbon::parse($earliest)->format('d M') }}. Sooner? <a class="underline" href="{{ $site->whatsappUrl('Hi AA Events! I need drinks for an event at short notice.') }}" target="_blank" rel="noopener">WhatsApp us</a></p>
                        </div>
                        <div>
                            <label for="event_type" class="{{ $label }}">Event type <span class="text-maroon" aria-hidden="true">*</span></label>
                            <select id="event_type" name="event_type" x-model="eventType" required class="{{ $input }}" @error('event_type') aria-invalid="true" aria-describedby="event_type-error" @enderror>
                                <option value="">Choose…</option>
                                @foreach ($eventTypes as $value => $text)<option value="{{ $value }}" @selected(old('event_type') === $value)>{{ $text }}</option>@endforeach
                            </select>
                            <x-field-error name="event_type"/>
                        </div>
                    </div>
                    <div x-show="eventType === 'other'" x-cloak>
                        <label for="event_type_other" class="{{ $label }}">What kind of event? <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="event_type_other" name="event_type_other" type="text" value="{{ old('event_type_other') }}" maxlength="60" class="{{ $input }}" @error('event_type_other') aria-invalid="true" aria-describedby="event_type_other-error" @enderror>
                        <x-field-error name="event_type_other"/>
                    </div>
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="area" class="{{ $label }}">Area in Lahore <span class="text-maroon" aria-hidden="true">*</span></label>
                            <select id="area" name="area" x-model="area" required class="{{ $input }}" @error('area') aria-invalid="true" aria-describedby="area-error" @enderror>
                                <option value="">Choose area…</option>
                                @foreach ($areas as $a)<option @selected(old('area') === $a)>{{ $a }}</option>@endforeach
                                <option value="__other" @selected(old('area') === '__other')>Other</option>
                            </select>
                            <x-field-error name="area"/>
                            <div x-show="area === '__other'" x-cloak class="mt-3">
                                <label for="area_other" class="{{ $label }}">Which area? <span class="text-maroon" aria-hidden="true">*</span></label>
                                <input id="area_other" name="area_other" type="text" value="{{ old('area_other') }}" maxlength="60" class="{{ $input }}" @error('area_other') aria-invalid="true" aria-describedby="area_other-error" @enderror>
                                <x-field-error name="area_other"/>
                            </div>
                        </div>
                        <div>
                            <label for="guests" class="{{ $label }}">Number of guests <span class="text-maroon" aria-hidden="true">*</span></label>
                            <input id="guests" name="guests" type="number" inputmode="numeric" min="1" max="50000" step="1" data-filter="int" data-int-max="50000" value="{{ old('guests') }}" required class="{{ $input }}" @error('guests') aria-invalid="true" aria-describedby="guests-error" @enderror>
                            <x-field-error name="guests"/>
                        </div>
                    </div>
                    <div>
                        <label for="venue" class="{{ $label }}">Venue name / address <span class="text-maroon" aria-hidden="true">*</span></label>
                        <input id="venue" name="venue" type="text" maxlength="200" value="{{ old('venue') }}" required placeholder="e.g. Marquee name, street, phase" autocomplete="street-address" class="{{ $input }}" @error('venue') aria-invalid="true" aria-describedby="venue-error" @enderror>
                        <x-field-error name="venue"/>
                    </div>
                </fieldset>

                {{-- 3. Notes --}}
                <fieldset class="frame space-y-3 bg-white p-5 sm:p-5">
                    <legend class="sr-only">Special notes</legend>
                    <h2 class="text-2xl">3. Anything else? <span class="text-base font-normal text-coffee-soft">(optional)</span></h2>
                    <label for="notes" class="sr-only">Special notes</label>
                    <textarea id="notes" name="notes" rows="4" maxlength="1000" class="{{ $input }}" placeholder="Timing, theme, allergies…">{{ old('notes') }}</textarea>
                </fieldset>

                {{-- 4. Price estimate (optional): closed until the visitor opens it; open again if drinks were chosen or had an error --}}
                <fieldset id="drinks" tabindex="-1" class="frame space-y-6 bg-white p-5 sm:p-6">
                    <legend class="sr-only">Price estimate (optional)</legend>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="text-2xl">4. Price estimate (optional)</h2>
                        <button type="button" @click="drinksOpen = !drinksOpen" :aria-expanded="drinksOpen.toString()" aria-controls="drinks-panel" class="btn btn-outline-dark !min-h-11 !px-5">
                            <span x-text="drinksOpen ? 'Hide drinks' : 'Want a price estimate? Choose drinks'">Want a price estimate? Choose drinks</span>
                        </button>
                    </div>
                    <x-field-error name="drinks"/>
                    <div id="drinks-panel" x-show="drinksOpen" x-collapse x-cloak class="space-y-6">
                        @foreach ($categories as $category)
                            <div>
                                <h3 class="pb-1 text-lg">{{ $category->name }}</h3>
                                <div class="mt-3 grid gap-3 sm:grid-cols-2 sm:gap-4">
                                    @foreach ($category->items as $item)
                                        <x-drink-card :item="$item" :stepper="true"/>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>

                @if (\App\Rules\Turnstile::enabled())
                    <div><div class="cf-turnstile" data-sitekey="{{ config('aa.turnstile.site_key') }}"></div><x-field-error name="cf-turnstile-response"/></div>
                @endif
                @error('booking')<p role="alert" class="border-l-4 border-red-700 bg-red-50 px-4 py-3 text-red-900">{{ $message }}</p>@enderror
            </div>

            {{-- Right card: the button always; the estimate only once drinks are chosen --}}
            <aside class="lg:col-span-1" :class="cups === 0 && 'hidden lg:block'">
                <div class="frame bg-white p-5 lg:sticky lg:top-28" aria-live="polite">
                    <div x-show="cups > 0" x-cloak>
                        <h2 class="text-2xl">Your estimate</h2>
                        <ul class="mt-3 space-y-1 text-sm">
                            <template x-for="l in lines" :key="l.id">
                                <li class="flex justify-between gap-3"><span x-text="l.q + ' × ' + l.name"></span><span x-text="money(l.total)"></span></li>
                            </template>
                        </ul>
                        <dl class="mt-4 space-y-1 border-t border-coffee/10 pt-3">
                            <div class="flex justify-between"><dt>Total cups</dt><dd class="font-semibold" x-text="cups"></dd></div>
                            <div class="flex justify-between text-green-800" x-show="discountPercent > 0" x-cloak><dt x-text="'Bulk discount (' + discountPercent + '%)'"></dt><dd x-text="'− ' + money(discount)"></dd></div>
                            <div class="flex justify-between font-serif text-2xl font-bold text-maroon"><dt>Estimate</dt><dd x-text="money(total)"></dd></div>
                        </dl>
                        <p class="mt-3 text-sm font-semibold text-red-700" x-show="cupsLeft > 0" x-cloak
                           x-text="'Add ' + cupsLeft + ' more cup' + (cupsLeft === 1 ? '' : 's') + ' to reach the minimum of ' + minCups + '.'"></p>
                        @if ($site->estimateNote())<p class="mt-3 text-sm text-coffee-soft">{{ $site->estimateNote() }}</p>@endif
                    </div>
                    <button type="submit" :disabled="submitting" class="btn btn-maroon hidden w-full disabled:cursor-wait disabled:opacity-60 lg:inline-flex" :class="cups > 0 && 'mt-5'">
                        <span x-text="submitting ? 'Sending…' : 'Send booking request'"></span>
                    </button>
                    <p class="mt-4 hidden text-center text-xs text-coffee-soft lg:block"><a class="underline" href="{{ route('terms') }}">Read the full terms</a></p>
                </div>
            </aside>

            {{-- Mobile sticky bar: just the button (and the total once drinks are chosen) --}}
            <div class="fixed inset-x-0 bottom-0 z-40 bg-coffee px-4 py-3 text-cream shadow-[0_-8px_24px_-12px_rgb(0_0_0/.5)] lg:hidden">
                <div class="mx-auto flex max-w-xl items-center justify-between gap-3">
                    <p class="leading-tight" x-show="cups > 0" x-cloak><span class="block text-xs uppercase tracking-widest text-gold" x-text="cups + ' cup' + (cups === 1 ? '' : 's') + ' · estimate'"></span><span class="font-serif text-xl font-bold" x-text="money(total)"></span></p>
                    <button type="submit" :disabled="submitting" class="btn btn-gold !min-h-12 !px-6 disabled:cursor-wait disabled:opacity-60" :class="cups === 0 && 'w-full'"><span x-text="submitting ? 'Sending…' : 'Send request'"></span></button>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
