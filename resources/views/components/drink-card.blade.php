@props(['item', 'stepper' => false])
{{--
  One drink as a product card. Used on the Booking page (with the -/qty/+ stepper) and on the Menu page (read-only).
  Compact horizontal card on phones, vertical card from the "sm" breakpoint up.
--}}
@php
    $img = $item->image ? asset('storage/'.$item->image) : asset('images/placeholders/placeholder-drink-card.svg');
    $id = $item->id;
@endphp
<article {{ $attributes->class(['relative flex overflow-hidden border bg-white transition duration-300 sm:flex-col', 'border-gold/30' => ! $stepper]) }}
    @if ($stepper) :class="n({{ $id }}) > 0 ? 'border-maroon/40 bg-gold/10 shadow-[0_0_0_1px_var(--color-gold)]' : 'border-gold/30'" @endif>
    <div class="relative w-28 shrink-0 bg-cream-deep sm:w-full">
        <img src="{{ $img }}" alt="{{ $item->name }}" width="480" height="360" loading="lazy" decoding="async"
             class="h-full w-full object-cover sm:aspect-[4/3]">
        @if ($stepper)
            <span x-show="n({{ $id }}) > 0" x-cloak class="absolute left-2 top-2 rounded-full bg-maroon px-2.5 py-0.5 text-xs font-bold text-cream shadow" aria-hidden="true" x-text="'× ' + n({{ $id }})"></span>
        @endif
    </div>
    <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
        <div class="flex items-baseline justify-between gap-2">
            <h3 class="text-xl leading-tight sm:text-2xl">{{ $item->name }}</h3>
            <p class="shrink-0 font-sans text-sm font-bold text-gold-dark sm:text-base">Rs. @if ($stepper){{ number_format($item->price) }}@else<span data-counter="{{ $item->price }}">{{ $item->price }}</span>@endif</p>
        </div>
        @if ($item->description)<p class="mt-1 line-clamp-2 text-sm text-coffee-soft">{{ $item->description }}</p>@endif
        <p class="mt-1 text-[11px] font-semibold uppercase tracking-[0.16em] text-coffee-soft/70">per cup</p>

        @if ($stepper)
            <div class="mt-auto flex items-center pt-3" role="group" aria-label="Cups of {{ $item->name }}">
                <button type="button" @click="dec({{ $id }})" class="grid size-12 place-items-center border border-gold/40 text-2xl text-maroon active:bg-gold/30" aria-label="One less {{ $item->name }}">&minus;</button>
                <input type="number" inputmode="numeric" min="0" max="2000" name="drinks[{{ $id }}]" x-model.number="qty[{{ $id }}]" @blur="clean({{ $id }})"
                       placeholder="0" aria-label="Cups of {{ $item->name }}" class="h-12 w-16 border-y border-gold/40 bg-white text-center text-lg [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none">
                <button type="button" @click="inc({{ $id }})" class="grid size-12 place-items-center border border-gold/40 text-2xl text-maroon active:bg-gold/30" aria-label="One more {{ $item->name }}">+</button>
                <span class="sr-only" x-text="n({{ $id }}) + ' cups selected'" aria-live="polite"></span>
            </div>
        @endif
    </div>
</article>