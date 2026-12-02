@extends('layouts.app')

@section('title', $page->meta_title ?: $page->title.' | AA Events')
@section('description', $page->meta_description ?: 'How AA Events collects, uses and protects your information.')

@section('content')
<x-page-hero :title="$page->heading ?: $page->title" :intro="$page->intro"/>

<section class="section">
    <div class="container-x max-w-3xl">
        <article class="prose-aa text-lg text-coffee-soft">
            {!! \App\Support\Html::clean($page->content) !!}
        </article>
        <p class="mt-10 text-sm text-coffee-soft">Questions about your information? Call or WhatsApp us on <a class="text-maroon underline" href="tel:{{ preg_replace('/[^\d+]/', '', $site->phone()) }}">{{ $site->phone() }}</a>@if ($site->email()) or email <a class="text-maroon underline" href="mailto:{{ $site->email() }}">{{ $site->email() }}</a>@endif.</p>
    </div>
</section>
@endsection