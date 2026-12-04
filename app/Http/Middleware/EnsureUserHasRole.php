<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage : ->middleware('role:supervisor') ou ->middleware('role:intern').
 * Un utilisateur connecté qui n'a pas le rôle demandé reçoit une erreur 403.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        abort_unless($user && in_array($user->role, $allowed, true), 403, "Vous n'avez pas les droits pour effectuer cette action.");

        return $next($request);
    }
}

