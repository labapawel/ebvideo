<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Wypycha z aplikacji użytkownika zablokowanego po zalogowaniu.
 *
 * LoginRequest broni tylko drzwi wejściowych – bez tego middleware admin mógłby
 * zablokować konto, a aktywna sesja (lub ciasteczko "remember me") działałaby dalej
 * aż do wygaśnięcia.
 */
class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if ($user === null || ! $user->is_blocked) {
            return $next($request);
        }

        $reason = $user->blocked_reason ? ": {$user->blocked_reason}" : '.';
        $message = "Twoje konto zostało zablokowane przez administratora{$reason}";

        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Livewire i fetch/XHR nie podążą za 302 na widok logowania –
        // 403 kończy request jednoznacznie i wywala komponent z ekranu.
        if ($request->expectsJson() && ! $request->hasHeader('X-Livewire')) {
            abort(403, $message);
        }

        return redirect()
            ->guest(route('login'))
            ->withErrors(['email' => $message]);
    }
}
