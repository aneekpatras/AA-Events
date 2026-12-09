{{-- ================= GALLERY PREVIEW ================= --}}
@php
    $galleryItems = $gallery->count()
        ? $gallery->take(max(1, (int) $s['count']))->map(fn ($g) => ['src' => asset('storage/'.($g->thumb_path ?: $g->path)), 'full' => asset('storage/'.$g->path), 'tw' => min(800, (int) ($g->width ?: 800)), 'alt' => $g->alt_text ?: 'AA Events drinks stall at an event in Lahore', 'w' => $g->width ?: 800, 'h' => $g->height ?: 1000])->all()
        : collect(range(1, min(6, max(1, (int) $s['count']))))->map(fn ($i) => ['src' => asset('images/placeholders/placeholder-gallery-0'.$i.'.svg'), 'alt' => 'Placeholder photo of an AA Events drinks stall'])->all();
@endphp
<section class="section">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            @if (filled($s['eyebrow']))<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="h-section mt-2">{{ $s['heading'] }}</h2>
            <div class="ornament mt-5"><i></i></div>
            @if ($intro = $hc->rich($s['intro']))<div class="mt-4 text-coffee-soft">{!! $intro !!}</div>@endif
        </div>
        <div class="mt-12 grid grid-cols-2 gap-3 sm:gap-5 md:grid-cols-3">
            @foreach ($galleryItems as $img)
                <div data-reveal class="gallery-card relative aspect-[4/5] bg-coffee">
                    <img src="{{ $img['src'] }}" @if (! empty($img['full']) && $img['full'] !== $img['src']) srcset="{{ $img['src'] }} {{ $img['tw'] }}w, {{ $img['full'] }} {{ $img['w'] }}w" sizes="(min-width: 768px) 33vw, 50vw" @endif alt="{{ $img['alt'] }}" loading="lazy" decoding="async" width="{{ $img['w'] ?? 800 }}" height="{{ $img['h'] ?? 1000 }}"
                         data-parallax="0.08" class="absolute inset-0 h-[116%] w-full -top-[8%] object-cover">
                </div>
            @endforeach
        </div>
        <div class="mt-10 text-center" data-reveal><a href="{{ route('gallery') }}" class="btn btn-outline-dark">View full gallery</a>@if (\App\Models\GalleryVideo::active()->exists())<a href="{{ route('gallery', ['tab' => 'videos']) }}" class="ml-4 text-sm uppercase tracking-[0.12em] text-maroon underline underline-offset-4">See videos</a>@endif</div>
    </div>
</section>
