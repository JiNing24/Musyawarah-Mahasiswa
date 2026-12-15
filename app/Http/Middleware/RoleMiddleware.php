<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Setara Spatie RoleMiddleware: `role:admin|sekre` lolos bila pengguna punya salah satu peran. */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string $role)
    {
        $user = $request->user();
        if (! $user || ! $user->hasRole($role)) {
            abort(403, 'User does not have the right roles.');
        }

        return $next($request);
    }
}
