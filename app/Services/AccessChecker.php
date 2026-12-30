<?php

namespace App\Services;

use App\Models\User;
use Carbon\CarbonInterface;

/**
 * Single source of truth for "can this user access the system, and if
 * not, why?".
 *
 * Before this service the rules lived in three places: User::canAccessSystem(),
 * User::isAccountActive(), and AuthenticatedSessionController::getAccessErrorMessage()
 * — and the last one had already drifted (its copy was missing the vendor
 * pending-approval branch). Everything now routes through here.
 *
 * Rules, in check order:
 *   1. is_active must be true.
 *   2. Staff + vendor require approved_at (admin approval).
 *   3. Staff-only weekend restriction (Sat/Sun), unless is_weekend_override.
 *
 * Customers pass on is_active alone.
 *
 * The weekend rule is deliberately NOT part of canAccess(). It depends on
 * "now", so caching it for 60s would go stale across midnight into Saturday.
 * The middleware applies it per-request via isWeekendDisabled($user, $at).
 */
class AccessChecker
{
    /**
     * Core account-state check. Cached by the caller (User::canAccessSystem).
     * Does NOT include the weekend rule.
     */
    public function canAccess(User $user): bool
    {
        if (!$user->is_active) {
            return false;
        }

        if ($this->requiresApproval($user) && $user->approved_at === null) {
            return false;
        }

        return true;
    }

    public function requiresApproval(User $user): bool
    {
        return $user->user_type->requiresApproval();
    }

    /**
     * User-facing denial reason, or null if access is allowed. Mirrors the
     * strings the original User::getAccessErrorMessage() emitted so existing
     * UI expectations are preserved.
     */
    public function denialReason(User $user): ?string
    {
        if (!$user->is_active) {
            return 'Your account is deactivated. Please contact the administrator.';
        }

        if ($this->requiresApproval($user) && $user->approved_at === null) {
            return $user->isVendor()
                ? 'Your vendor account is pending approval. Please wait for admin confirmation.'
                : 'Your account is pending approval. Please wait for admin confirmation.';
        }

        return null;
    }

    /**
     * Weekend restriction check. Staff only; vendors and customers always
     * return false. Caller passes an explicit CarbonInterface so the
     * timezone is the caller's choice, not the server default.
     */
    public function isWeekendDisabled(User $user, CarbonInterface $at): bool
    {
        if (!$user->user_type->isWeekendRestricted()) {
            return false;
        }

        if ($user->is_weekend_override) {
            return false;
        }

        return in_array($at->dayOfWeek, [
            CarbonInterface::SATURDAY,
            CarbonInterface::SUNDAY,
        ], true);
    }
}
