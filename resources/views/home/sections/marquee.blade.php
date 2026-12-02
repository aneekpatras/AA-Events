{{-- ================= MARQUEE ================= --}}
@php $phrases = collect($s['phrases'])->map(fn ($p) => is_array($p) ? ($p['text'] ?? '') : $p)->filter(fn ($p) => filled($p))->values(); @endphp
@if ($phrases->isNotEmpty())
<div data-flat class="overflow-hidden border-y border-gold/30 bg-coffee py-4 text-gold" aria-hidden="true">
    <div class="marquee-track flex gap-10 whitespace-nowrap font-serif text-xl italic sm:text-2xl">
        @for ($i = 0; $i < 4; $i++)
            @foreach ($phrases as $tag)<span>{{ $tag }}</span><span class="text-gold/50">✦</span>@endforeach
        @endfor
    </div>
</div>
@endif
