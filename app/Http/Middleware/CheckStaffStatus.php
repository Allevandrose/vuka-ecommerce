<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckStaffStatus
{
    /**
     * Handle an incoming request.
     *
     * The general staff-access gate. Any authenticated user passes through
     * the "customer" branch without approval/weekend checks (customers only
     * need is_active, which the login flow already enforced).
     *
     * Everything else must clear:
     *   1. Account state (active + approved) — via AccessChecker through
     *      User::canAccessSystem().
     *   2. The staff-only weekend rule — via isWeekendDisabledAt() with an
     *      explicit timezone.
     *
     * This middleware no longer owns a copy of the denial-message logic.
     * The canonical messages live in AccessChecker (via
     * User::getAccessErrorMessage()). Seven duplicated copies existed
     * before this batch — the vendor-pending wording in two of them had
     * already drifted.
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login')->with('error', 'Please login to continue.');
        }

        if ($user->isCustomer()) {
            return $next($request);
        }

        $denial = $this->denialReason($user);

        if ($denial !== null) {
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

        $user->update(['last_activity_at' => now()]);

        return $next($request);
    }

    /**
     * Returns the denial reason, or null if the user should be let through.
     *
     * Combines the account-state check (via canAccessSystem, cached) with
     * the weekend rule (via isWeekendDisabledAt with explicit timezone).
     * Uses $user->getAccessErrorMessage() so the wording stays consistent
     * with the login flow and every other gate.
     */
    private function denialReason(User $user): ?string
    {
        if (!$user->canAccessSystem()) {
            return $user->getAccessErrorMessage();
        }

        if ($user->isWeekendDisabledAt(now(config('app.timezone')))) {
            return 'Staff access is restricted on weekends. Please contact the administrator for override.';
        }

        return null;
    }
}
