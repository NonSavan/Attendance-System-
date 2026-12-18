<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->active) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => 'UNAUTHORIZED',
                    'message' => 'Authentication required.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        if ($roles && ! in_array($user->role, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => 'FORBIDDEN',
                    'message' => 'You do not have permission to perform this action.',
                ], 403);
            }

            return redirect()->route($user->isStudent() ? 'my-attendance' : 'dashboard');
        }

        return $next($request);
    }
}
