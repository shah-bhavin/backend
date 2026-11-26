<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string$role): Response
    {
        $user =$request->user();

        if (!$user || !$user->is_active) {
            abort(403, 'Account is inactive or unauthorized.');
        }

        $expected = UserRole::tryFrom($role);
        if (! $expected || $user->role !==$expected) {
            abort(403, 'You do not have permission to access this area.');
        }

        return $next($request);
    }
}