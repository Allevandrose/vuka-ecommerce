<?php

namespace App\Enums;

/**
 * The user_type column on users, as a backed enum.
 *
 * Why an enum instead of raw strings:
 *  - match() over an enum is exhaustive — PHPStan/IDE catches a missing
 *    role when a new one is added.
 *  - Role predicates (isStaff, requiresApproval, ...) live in one place
 *    instead of being duplicated across the User model and middleware.
 *  - The DB column is now a plain varchar (Batch 1), so adding a role is
 *    a one-line change here — no ALTER TABLE.
 *
 * Values are the exact strings already stored in the users table, so
 * existing rows hydrate without a data migration.
 */
enum UserType: string
{
    case Customer = 'customer';
    case Admin = 'admin';
    case Delivery = 'delivery';
    case Pickup = 'pickup';
    case Vendor = 'vendor';

    /**
     * "Staff" = internal employees. Vendors are external partners and
     * are deliberately excluded — see User::isStaff() history.
     */
    public function isStaff(): bool
    {
        return match ($this) {
            self::Admin, self::Delivery, self::Pickup => true,
            self::Customer, self::Vendor => false,
        };
    }

    /**
     * Roles that require admin approval (approved_at) before access.
     * Customers self-register and are immediately usable.
     */
    public function requiresApproval(): bool
    {
        return match ($this) {
            self::Admin, self::Delivery, self::Pickup, self::Vendor => true,
            self::Customer => false,
        };
    }

    /**
     * Subject to the weekend access restriction (unless overridden).
     * Staff only — vendors and customers are not restricted.
     */
    public function isWeekendRestricted(): bool
    {
        return $this->isStaff();
    }

    /**
     * Human label for UI (admin lists, emails, etc.).
     */
    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Admin => 'Admin',
            self::Delivery => 'Delivery',
            self::Pickup => 'Pickup',
            self::Vendor => 'Vendor',
        };
    }

    /**
     * The route name for this role's dashboard. Kept on the enum so the
     * User model's getDashboardRouteName() is a one-liner match.
     */
    public function dashboardRouteName(): string
    {
        return match ($this) {
            self::Admin => 'admin.dashboard',
            self::Customer => 'customer.dashboard',
            self::Delivery => 'delivery.dashboard',
            self::Pickup => 'pickup.dashboard',
            self::Vendor => 'vendor.dashboard',
        };
    }
}
