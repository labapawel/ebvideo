<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = array_keys(config('locales.supported', ['pl' => []]));
        $defaultLocale = config('app.locale', 'pl');

        $locale = null;

        // 1. Sprawdzenie parametru w żądaniu (np. ?lang=en)
        if ($request->has('lang') && in_array($request->query('lang'), $supportedLocales, true)) {
            $locale = $request->query('lang');
            Session::put('locale', $locale);
        }

        // 2. Sprawdzenie sesji
        if (! $locale && Session::has('locale')) {
            $sessionLocale = Session::get('locale');
            if (in_array($sessionLocale, $supportedLocales, true)) {
                $locale = $sessionLocale;
            }
        }

        // 3. Sprawdzenie ciasteczka (cookie)
        if (! $locale && $request->hasCookie('mytube_locale')) {
            $cookieLocale = $request->cookie('mytube_locale');
            if (in_array($cookieLocale, $supportedLocales, true)) {
                $locale = $cookieLocale;
                Session::put('locale', $locale);
            }
        }

        // 4. Fallback do domyślnego
        if (! $locale || ! in_array($locale, $supportedLocales, true)) {
            $locale = $defaultLocale;
        }

        App::setLocale($locale);
        if (class_exists(\Carbon\Carbon::class)) {
            \Carbon\Carbon::setLocale($locale);
        }
        if (class_exists(\Carbon\CarbonImmutable::class)) {
            \Carbon\CarbonImmutable::setLocale($locale);
        }

        $response = $next($request);

        // Zapisanie ciasteczka na rok, jeśli nie ma lub się różni
        if ($request->cookie('mytube_locale') !== $locale && method_exists($response, 'withCookie')) {
            $response->withCookie(cookie()->forever('mytube_locale', $locale));
        }

        return $response;
    }
}
