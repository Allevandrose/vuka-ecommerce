<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VendorApplication;

/**
 * Authorization for VendorApplication (the vendor onboarding workflow).
 *
 * Vendor applications are submitted by prospective vendors (public form)
 * and processed by admins (approve/reject). The VendorApplication model
 * is distinct from the User model — the application is the *request*,
 * and if approved it results in a User with user_type='vendor' + a
 * VendorApplication row marking the decision.
 *
 * This policy covers:
 *   - Admin viewing the applications queue.
 *   - Admin approving/rejecting an application.
 *   - The applicant viewing their own application status.
 */
class VendorApplicationPolicy
{
    /**
     * Can this actor view the applications queue (admin vendors index)?
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor view a specific application?
     * Admin: any. The applicant: only their own (status page).
     */
    public function view(User $actor, VendorApplication $application): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        // The application might be linked to a user by user_id or email.
        // Both are checked: the applicant may not have a User row yet
        // (in which case email is the only linkage).
        if ($actor->id && $application->user_id === $actor->id) {
            return true;
        }

        return $actor->email === $application->email;
    }

    /**
     * Can this actor submit a new vendor application?
     * Public — anyone can apply. The auth layer may not even be involved
     * (public /vendor/apply route). This policy method exists so the
     * controller can authorize uniformly.
     */
    public function create(?User $actor): bool
    {
        return true;
    }

    /**
     * Can this actor approve a vendor application?
     * Admin only, and the application must be in a pending state.
     */
    public function approve(User $actor, VendorApplication $application): bool
    {
        return $actor->isAdmin() && $application->status === 'pending';
    }

    /**
     * Can this actor reject a vendor application?
     * Admin only, pending state.
     */
    public function reject(User $actor, VendorApplication $application): bool
    {
        return $actor->isAdmin() && $application->status === 'pending';
    }

    /**
     * Can this actor update the application (edit status, notes)?
     * Admin only.
     */
    public function update(User $actor, VendorApplication $application): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor delete an application?
     * Admin only. Applications are usually retained for audit — the
     * controller's destroy action should probably only be used for
     * duplicate/spam entries.
     */
    public function delete(User $actor, VendorApplication $application): bool
    {
        return $actor->isAdmin();
    }
}
