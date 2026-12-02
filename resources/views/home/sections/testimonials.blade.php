{{-- ================= TESTIMONIALS ================= --}}
@if ($testimonials->count())
<section class="section bg-cream-deep/60">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            @if (filled($s['eyebrow']))<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="h-section mt-2">{{ $s['heading'] }}</h2>
            <div class="ornament mt-5"><i></i></div>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach ($testimonials as $t)
                <figure data-reveal class="frame flex flex-col bg-white p-5">
                    <div class="text-gold" aria-label="{{ $t->rating }} out of 5 stars">{{ str_repeat('★', $t->rating) }}{{ str_repeat('☆', 5 - $t->rating) }}</div>
                    <blockquote class="mt-3 flex-1 font-serif text-lg italic text-coffee">“{{ $t->quote }}”</blockquote>
                    <figcaption class="mt-5 text-sm"><strong>{{ $t->name }}</strong>@if($t->event_type)<span class="text-coffee-soft"> · {{ $t->event_type }}</span>@endif</figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

