{{-- ================= MENU PREVIEW ================= --}}
<section class="section bg-cream-deep/60">
    <div class="container-x">
        <div class="mx-auto max-w-2xl text-center" data-reveal>
            @if (filled($s['eyebrow']))<p class="eyebrow">{{ $s['eyebrow'] }}</p>@endif
            <h2 class="h-section mt-2">{{ $s['heading'] }}</h2>
            <div class="ornament mt-5"><i></i></div>
            @if ($intro = $hc->rich($s['intro']))<div class="mt-4 text-coffee-soft">{!! $intro !!}</div>@endif
        </div>

        @php $left = (int) $s['count'] > 0 ? (int) $s['count'] : PHP_INT_MAX; @endphp
        @foreach ($categories as $category)
            @php $shown = $category->items->take($left); $left -= $shown->count(); @endphp
            @continue($shown->isEmpty())
            <div class="mt-14">
                <h3 data-reveal class="mb-6 flex items-center gap-4 text-2xl sm:text-3xl">{{ $category->name }}<span class="h-px flex-1 bg-gold/60"></span></h3>
                <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($shown as $item)
                        <article data-reveal data-tilt class="frame flex gap-4 bg-white p-4">
                            @php $thumb = $item->thumbnail(); @endphp
                            <img src="{{ $thumb['src'] ?? ($item->image ? asset('storage/'.$item->image) : asset('images/placeholders/placeholder-drink.svg')) }}"
                                 @if ($thumb) srcset="{{ $thumb['srcset'] }}" sizes="96px" @endif
                                 alt="{{ $item->name }}" width="96" height="96" loading="lazy" decoding="async" class="size-24 shrink-0 object-cover">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-3">
                                    <h4 class="text-lg">{{ $item->name }}</h4>
                                    <p class="shrink-0 font-serif text-lg font-bold text-gold-dark">Rs. <span data-counter="{{ $item->price }}">{{ $item->price }}</span></p>
                                </div>
                                <p class="mt-1 text-sm text-coffee-soft">{{ $item->description }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="mt-12 text-center" data-reveal>
            <a href="{{ route('menu') }}" class="btn btn-outline-dark">See the full menu</a>
        </div>
    </div>
</section>

