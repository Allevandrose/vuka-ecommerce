<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Order of checks (changed in Batch 5):
     *   1. Authentication (unauthenticated → login)
     *   2. Account state (deactivated / pending / weekend → logout + login
     *      with the real reason)
     *   3. Role (non-admin → 403 "Admin area only")
     *
     * Why the reorder: the previous code checked "is admin?" first, so a
     * deactivated admin got 403 "Access denied. Admin area only." — a
     * misleading message, since they ARE an admin. The real reason
     * (account deactivated) is now surfaced before the role check fires.
     *
     * The canonical denial wording comes from User::getAccessErrorMessage()
     * → AccessChecker::denialReason(). The duplicate private copy that
     * existed here before Batch 5 has been removed.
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

        if (!$user->isAdmin()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Access denied. Admin area only.',
                    'success' => false,
                ], 403);
            }

            abort(403, 'Access denied. Admin area only.');
        }

        return $next($request);
    }
}
