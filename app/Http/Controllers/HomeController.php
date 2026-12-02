<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\MenuCategory;
use App\Models\Testimonial;
use App\Models\DiscountTier;

class HomeController extends Controller
{
    public function __invoke()
    {
        return view('home', [
            'categories' => MenuCategory::active()->with(['items' => fn ($q) => $q->active()])->orderBy('sort_order')->get(),
            'gallery' => GalleryImage::active()->orderBy('sort_order')->limit(12)->get(),
            'testimonials' => Testimonial::active()->orderBy('sort_order')->get(),
            'faqs' => Faq::active()->orderBy('sort_order')->get(),
            'hasDiscounts' => DiscountTier::active()->exists(),
        ]);
    }
}
