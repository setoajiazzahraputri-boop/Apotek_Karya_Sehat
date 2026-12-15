<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return redirect()->guest(route('login'));
        }

        $authorized = match ($role) {
            User::ROLE_ADMIN => $user->isAdmin(),
            User::ROLE_CUSTOMER => $user->isCustomer(),
            default => false,
        };

        abort_unless($authorized, 403);

        return $next($request);
    }
}
