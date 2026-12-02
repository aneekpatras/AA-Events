{{-- Structured data every public page gets: the business (home, menu, about, contact) and breadcrumbs for simple pages. --}}
@php
    $sd = app(\App\Support\StructuredData::class);
    $crumbLabels = ['menu' => 'Menu', 'gallery' => 'Gallery', 'about' => 'About us', 'contact' => 'Contact', 'booking.create' => 'Book now', 'terms' => 'Terms & conditions'];
    $current = request()->route()?->getName();
@endphp
@if ($current === 'home')
    <x-json-ld :data="$sd->business(withMenu: true, withReviews: true)"/>
@elseif ($current === 'menu')
    <x-json-ld :data="$sd->business(withMenu: true)"/>
@elseif (in_array($current, ['about', 'contact'], true))
    <x-json-ld :data="$sd->business()"/>
@endif
@if (isset($crumbLabels[$current]))
    <x-json-ld :data="$sd->breadcrumbs([['Home', \App\Support\Seo::absolute()], [$crumbLabels[$current], \App\Support\Seo::current()]])"/>
@endif