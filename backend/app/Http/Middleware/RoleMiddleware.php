<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Your account is inactive. Please contact an administrator.',
            ], 403);
        }

        $user->loadMissing('roles');

        if (! empty($roles) && ! $user->hasAnyRole($roles)) {
            return response()->json([
                'message' => 'Forbidden. You do not have the required role to perform this action.',
            ], 403);
        }

        return $next($request);
    }
}
