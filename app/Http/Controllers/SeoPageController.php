<?php

namespace App\Http\Controllers;

use App\Models\MenuCategory;
use App\Models\Page;
use App\Support\StructuredData;

/** Serves the editable landing pages and Lahore area pages (server-rendered, one URL per page). */
class SeoPageController extends Controller
{
    public function show(string $slug, StructuredData $schema)
    {
        $page = Page::seoPublic()->where('slug', $slug)->firstOrFail();

        $others = Page::seoPublic()->where('id', '!=', $page->id)->orderBy('title')->get(['id', 'slug', 'type', 'title']);

        return view('pages.landing', [
            'page' => $page,
            'services' => $others->where('type', 'landing')->values(),
            'areas' => $others->where('type', 'area')->values(),
            'categories' => MenuCategory::active()->with(['items' => fn ($q) => $q->active()])->orderBy('sort_order')->get()
                ->filter(fn ($c) => $c->items->isNotEmpty()),
            'schema' => $schema,
        ]);
    }
}
