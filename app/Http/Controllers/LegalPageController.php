<?php

namespace App\Http\Controllers;

use App\Models\Page;

/** Editable legal pages (Privacy Policy). The text lives in the control panel under "Page texts & Google info". */
class LegalPageController extends Controller
{
    public function privacy()
    {
        $page = Page::where('slug', 'privacy-policy')->active()->firstOrFail();

        return view('pages.legal', ['page' => $page]);
    }
}