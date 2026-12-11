<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminIsActive
{
    /**
     * Handle an incoming request.
     * Check if the authenticated admin is active. If not, revoke access immediately.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is logged in AND their status is inactive
        if (Auth::check() && Auth::user()->status === 'inactive') {

            // Optional: Revoke the current token so it cannot be used again.
            $request->user()->currentAccessToken()->delete();

            // Return 401 Unauthorized to force the frontend to logout.
            return response()->json([
                'message' => 'Your account has been deactivated.'
            ], 401);
        }

        return $next($request);
    }
}
