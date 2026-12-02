<?php

namespace App\Http\Controllers;

use App\Models\Page;

class AboutController extends Controller
{
    public function __invoke()
    {
        // The brand story is editable in the admin panel (Pages > About).
        return view('pages.about', ['page' => Page::where('slug', 'about')->first()]);
    }
}
