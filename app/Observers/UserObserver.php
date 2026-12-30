<?php

namespace App\Observers;

use App\Models\User;

/**
 * Keeps the cached "can this user access the system" flag coherent.
 *
 * Before this observer, cache invalidation depended on callers remembering
 * to call $user->clearAccessCache() — and direct updates like
 * $user->update(['is_active' => false]) silently skipped it, leaving
 * stale access for up to 60s. Observing the model closes that gap.
 *
 * Only access-relevant fields trigger a bust; changing name/email/etc.
 * does not, so ordinary profile edits don't thrash the cache.
 */
class UserObserver
{
    /**
     * Fields whose change can alter canAccessSystem().
     */
    private const ACCESS_FIELDS = [
        'is_active',
        'approved_at',
        'is_weekend_override',
        'user_type',
    ];

    public function saved(User $user): void
    {
        if ($user->wasChanged(self::ACCESS_FIELDS)) {
            $user->clearAccessCache();
        }
    }

    public function deleted(User $user): void
    {
        $user->clearAccessCache();
    }
}
