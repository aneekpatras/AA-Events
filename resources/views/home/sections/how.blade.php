{{-- ================= HOW IT WORKS ================= --}}
@php
    $steps = collect($s['steps'])->filter(fn ($x) => filled($x['title'] ?? null))->values()->take(\App\Support\HomeDefaults::MAX_STEPS);
    $stepCols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-2 lg:grid-cols-4', 5 => 'md:grid-cols-3 lg:grid-cols-5']; // full class names so Tailwind includes them
@endphp
<section class="dark-section grain section">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            @if (filled($s['eyebrow']))<p class="eyebrow !text-gold">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="h-section mt-2">{{ $s['heading'] }}</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        @if ($steps->isNotEmpty())
        <ol class="mt-12 grid gap-8 {{ $stepCols[$steps->count()] }}">
            @foreach ($steps as $n => $step)
                <li data-reveal class="relative border border-gold/40 p-8 text-center">
                    <span class="font-serif text-7xl font-semibold italic leading-none text-gold">{{ $n + 1 }}</span>
                    <h3 class="mt-2 text-2xl">{{ $step['title'] }}</h3>
                    <p class="mt-3 text-cream/75">{{ $step['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
        @endif
        <div class="mt-12 text-center" data-reveal><a href="{{ route('booking.create') }}" class="btn btn-gold">Start your booking</a></div>
    </div>
</section>
