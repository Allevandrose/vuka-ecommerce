<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization for User management operations.
 *
 * Covers both staff management (admin manages internal employees) and
 * vendor management (admin approves/rejects/deactivates vendor accounts).
 * The "subject" is the User model in both cases, so one policy is correct.
 *
 * This policy is the source of truth. Middleware (admin, vendor, staff.status)
 * remains as defense in depth and to short-circuit obviously wrong requests,
 * but controllers should call Gate::authorize() / $this->authorize() with
 * the abilities defined here.
 *
 * Naming conventions match Laravel's default policy conventions
 * (viewAny, view, create, update, delete). Role-specific abilities
 * (manageStaff, manageVendors, approveVendor, etc.) are extra methods
 * the controller calls directly.
 */
class UserPolicy
{
    /**
     * Can this actor view the user list (staff index, vendor index, etc.)?
     * Admins only — staff and vendors should not enumerate other accounts.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor view a specific user's details?
     * Admin can view anyone. A user can view themselves.
     */
    public function view(User $actor, User $target): bool
    {
        return $actor->isAdmin() || $actor->id === $target->id;
    }

    /**
     * Can this actor create a new user account?
     * Admins create staff/vendor accounts. Self-registration is handled by
     * the auth flow, not by this policy.
     */
    public function create(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor update a user's profile/attributes?
     * Admin can update anyone. A user can update themselves (profile edit).
     * But: a user cannot change their own user_type via this path — the
     * controller validates that separately.
     */
    public function update(User $actor, User $target): bool
    {
        if ($actor->isAdmin()) {
            return true;
        }

        return $actor->id === $target->id;
    }

    /**
     * Can this actor delete a user?
     * Admins only. (A user can delete their own account via the profile
     * flow — that's a separate route and handled by a dedicated check in
     * ProfileController, not by this policy, so we don't accidentally
     * authorize deletion of arbitrary accounts.)
     */
    public function delete(User $actor, User $target): bool
    {
        if (!$actor->isAdmin()) {
            return false;
        }

        // Never allow an admin to delete their own account through this
        // route — self-deletion goes through the profile flow instead.
        return $actor->id !== $target->id;
    }

    // ============================================
    // ROLE-SPECIFIC ABILITIES
    // ============================================

    /**
     * Can this actor manage staff accounts (internal employees)?
     * Admins only — staff do not manage each other.
     */
    public function manageStaff(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor manage vendor accounts (approve/reject/deactivate)?
     * Admins only.
     */
    public function manageVendors(User $actor): bool
    {
        return $actor->isAdmin();
    }

    /**
     * Can this actor approve or reactivate a staff account?
     */
    public function approveStaff(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $target->isStaff();
    }

    /**
     * Can this actor approve or reactivate a vendor account?
     * Application-level pending checks live in VendorApplicationPolicy.
     */
    public function approveVendor(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $target->isVendor();
    }

    /**
     * Can this actor toggle the weekend override for a staff member?
     */
    public function toggleWeekendOverride(User $actor, User $target): bool
    {
        return $actor->isAdmin() && $target->isStaff();
    }

    /**
     * Can this actor activate or deactivate another user?
     */
    public function setActive(User $actor, User $target): bool
    {
        if (!$actor->isAdmin()) {
            return false;
        }

        // Admin should not deactivate themselves through this path.
        return $actor->id !== $target->id;
    }
}
