<?php

namespace App\Http\Controllers;

/**
 * The storefront is French-only. The old /lang/{locale} links still
 * resolve, but they only send the visitor back where they came from.
 */
class LanguageController extends Controller
{
    public function switch()
    {
        return redirect()->back();
    }
}
