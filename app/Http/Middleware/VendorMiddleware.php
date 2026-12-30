<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VendorMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Mirrors AdminMiddleware, gated on vendor user type. Vendors are NOT
     * subject to the weekend rule (that rule is staff-only, applied by
     * CheckStaffStatus and the staff role middleware).
     *
     * Order of checks (same reorder as AdminMiddleware):
     *   1. Authentication
     *   2. Account state (active + approved — vendors don't get a weekend
     *      check but DO get the approval check via canAccessSystem)
     *   3. Role (non-vendor → 403 "Vendor area only")
     *
     * Behavior change: the previous private getAccessErrorMessage said
     * "Your vendor account is deactivated" for inactive vendors. The
     * canonical User::getAccessErrorMessage() says "Your account is
     * deactivated" (uniform across roles — only the pending message is
     * vendor-prefixed). If any UI relies on the vendor-specific wording,
     * flag it and we'll adjust AccessChecker instead.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }

        if (!$user->canAccessSystem()) {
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

        if (!$user->isVendor()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Access denied. Vendor area only.',
                    'success' => false,
                ], 403);
            }

            abort(403, 'Access denied. Vendor area only.');
        }

        return $next($request);
    }
}
