<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sales representative access middleware
 */
class SalesMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated'
            ], 401);
        }

        $user = auth()->user();

        if (!$user->isSales() && !$user->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Sales access required'
            ], 403);
        }

        return $next($request);
    }
}