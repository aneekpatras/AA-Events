{{-- ================= FINAL CTA (parallax) ================= --}}
@php
    $ctaImg = $s['image'] ?? null;
    $ctaOverlay = min(90, max(0, (int) $s['overlay'])) / 100;
@endphp
<section class="grain relative overflow-hidden bg-maroon py-24 text-center text-cream sm:py-32">
    @if ($ctaImg)
        <img src="{{ asset('storage/'.$ctaImg) }}" alt="" aria-hidden="true" width="{{ $s['image_w'] ?? 1600 }}" height="{{ $s['image_h'] ?? 900 }}" loading="lazy" decoding="async" data-parallax="0.12"
             class="absolute inset-0 -top-[12%] h-[124%] w-full object-cover">
        <div class="absolute inset-0 bg-black" style="opacity: {{ $ctaOverlay }}" aria-hidden="true"></div>
    @else
        <img src="{{ asset('images/placeholders/placeholder-about.svg') }}" alt="" aria-hidden="true" width="900" height="1100" loading="lazy" decoding="async" data-parallax="0.12"
             class="absolute inset-0 -top-[12%] h-[124%] w-full object-cover opacity-20">
    @endif
    <div class="container-x relative" data-reveal>
        @if (filled($s['eyebrow']))<p class="eyebrow !text-gold">{{ $s['eyebrow'] }}</p>@endif
        <h2 class="h-display mt-3 !text-cream">{{ $s['heading'] }}</h2>
        @if ($text = $hc->rich($s['text']))<div class="mx-auto mt-4 max-w-xl text-lg text-cream/85">{!! $text !!}</div>@endif
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            @if (filled($s['button1_label']))<a href="{{ $hc->link($s['button1_link'], route('booking.create')) }}" class="btn btn-gold">{{ $s['button1_label'] }}</a>@endif
            @if (filled($s['button2_label']))
                @php $b2 = $hc->link($s['button2_link'], $site->whatsappUrl('Hi AA Events! I would like to book my event.')); $b2ext = str_starts_with($b2, 'http'); @endphp
                <a href="{{ $b2 }}" @if ($b2ext) target="_blank" rel="noopener" @endif class="btn btn-outline">{{ $s['button2_label'] }}</a>
            @endif
        </div>
    </div>
</section>
