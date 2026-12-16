<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the user's preferred locale to the request.
 *
 * The locale is stored on the user record and in the session so it survives
 * across devices and page loads.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->session()->get('locale');

        if ($locale && in_array($locale, ['en', 'bn'], true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
