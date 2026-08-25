<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    /**
     * Zmiana języka aplikacji i przekierowanie z powrotem.
     */
    public function switch(Request $request, string $locale): RedirectResponse
    {
        $supportedLocales = array_keys(config('locales.supported', ['pl' => []]));

        if (in_array($locale, $supportedLocales, true)) {
            Session::put('locale', $locale);
            App::setLocale($locale);
            cookie()->queue(cookie()->forever('mytube_locale', $locale));
        }

        return redirect()->back();
    }
}
