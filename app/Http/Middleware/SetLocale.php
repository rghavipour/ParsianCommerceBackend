<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Resolve application locale from the Accept-Language request header.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $header = strtolower(trim((string) $request->header('Accept-Language', (string) config('app.locale'))));
        $locale = $header === 'fa-ir' ? 'fa' : $header;
        $supported = config('app.supported_locales', ['en', 'fa']);

        if (is_array($supported) && in_array($locale, $supported, true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
