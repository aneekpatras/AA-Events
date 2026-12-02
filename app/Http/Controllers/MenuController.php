<?php

namespace App\Http\Controllers;

use App\Models\DiscountTier;
use App\Models\MenuCategory;

class MenuController extends Controller
{
    public function __invoke()
    {
        return view('pages.menu', [
            'categories' => MenuCategory::active()
                ->with(['items' => fn ($q) => $q->active()])
                ->orderBy('sort_order')->get()
                ->filter(fn ($c) => $c->items->isNotEmpty()),
            'hasDiscounts' => DiscountTier::active()->exists(),
        ]);
    }
}
