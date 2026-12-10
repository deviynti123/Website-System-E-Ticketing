<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserAbility
{
    /**
     * Tolak (403) bila pengguna tidak memiliki kemampuan role yang diminta,
     * mis. `canManageInstitutions` atau `canSubmitTickets` pada model User.
     */
    public function handle(Request $request, Closure $next, string $ability): Response
    {
        $user = $request->user();

        abort_unless($user && method_exists($user, $ability) && $user->{$ability}(), 403, 'Menu ini tidak tersedia untuk role Anda.');

        return $next($request);
    }
}
