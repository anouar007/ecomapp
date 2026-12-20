<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The storefront is French-only: every request runs in French,
 * whatever the session, query string or settings say.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->has('locale')) {
            $request->session()->forget('locale');
        }

        app()->setLocale('fr');
        \Carbon\Carbon::setLocale('fr');

        return $next($request);
    }
}
