<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Brama panelu administracyjnego na poziomie routingu.
 *
 * Komponenty Livewire i tak sprawdzają uprawnienia w każdej akcji, ale trasa
 * musi odciąć nieuprawnionych zanim komponent w ogóle się zamontuje.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(Gate::allows('access-admin'), 403);

        return $next($request);
    }
}
