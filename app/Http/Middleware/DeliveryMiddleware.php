<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class DeliveryMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Mirrors AdminMiddleware, gated on delivery staff. Delivery is staff,
     * so the weekend rule (via isWeekendDisabledAt with explicit timezone)
     * applies.
     *
     * Order of checks (same reorder as Batch 5):
     *   1. Authentication
     *   2. Account state (active + approved + weekend)
     *   3. Role (non-delivery → 403 "Delivery staff area only")
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }

        if (!$user->canAccessSystem() || $user->isWeekendDisabledAt(now(config('app.timezone')))) {
            $denial = $user->getAccessErrorMessage();

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $denial,
                    'success' => false,
                ], 403);
            }

            return redirect()->route('login')->with('error', $denial);
        }

        if (!$user->isDelivery()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Access denied. Delivery staff area only.',
                    'success' => false,
                ], 403);
            }

            abort(403, 'Access denied. Delivery staff area only.');
        }

        return $next($request);
    }
}
