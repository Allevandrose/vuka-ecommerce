<?php

namespace Tests\Unit\Enums;

use App\Enums\UserType;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the UserType backed enum.
 *
 * Pure enum logic — no Laravel bootstrap needed, so this extends the
 * plain PHPUnit TestCase (not Tests\TestCase).
 */
class UserTypeTest extends TestCase
{
    public function test_all_expected_cases_exist(): void
    {
        $cases = UserType::cases();

        $this->assertCount(5, $cases);

        $values = array_map(fn(UserType $c) => $c->value, $cases);

        $this->assertContains('customer', $values);
        $this->assertContains('admin', $values);
        $this->assertContains('delivery', $values);
        $this->assertContains('pickup', $values);
        $this->assertContains('vendor', $values);
    }

    public function test_from_round_trip(): void
    {
        $this->assertSame(UserType::Admin, UserType::from('admin'));
        $this->assertSame(UserType::Customer, UserType::from('customer'));
        $this->assertSame(UserType::Vendor, UserType::from('vendor'));
    }

    public function test_try_from_returns_null_for_unknown(): void
    {
        $this->assertNull(UserType::tryFrom('nonexistent'));
    }

    public function test_is_staff(): void
    {
        $this->assertTrue(UserType::Admin->isStaff());
        $this->assertTrue(UserType::Delivery->isStaff());
        $this->assertTrue(UserType::Pickup->isStaff());
        $this->assertFalse(UserType::Customer->isStaff());
        $this->assertFalse(UserType::Vendor->isStaff());
    }

    public function test_requires_approval(): void
    {
        $this->assertFalse(UserType::Customer->requiresApproval());
        $this->assertTrue(UserType::Admin->requiresApproval());
        $this->assertTrue(UserType::Delivery->requiresApproval());
        $this->assertTrue(UserType::Pickup->requiresApproval());
        $this->assertTrue(UserType::Vendor->requiresApproval());
    }

    public function test_is_weekend_restricted_matches_is_staff(): void
    {
        foreach (UserType::cases() as $case) {
            $this->assertSame(
                $case->isStaff(),
                $case->isWeekendRestricted(),
                "isWeekendRestricted should match isStaff for {$case->value}"
            );
        }
    }

    public function test_labels(): void
    {
        $this->assertSame('Customer', UserType::Customer->label());
        $this->assertSame('Admin', UserType::Admin->label());
        $this->assertSame('Delivery', UserType::Delivery->label());
        $this->assertSame('Pickup', UserType::Pickup->label());
        $this->assertSame('Vendor', UserType::Vendor->label());
    }

    public function test_dashboard_route_names(): void
    {
        $this->assertSame('customer.dashboard', UserType::Customer->dashboardRouteName());
        $this->assertSame('admin.dashboard', UserType::Admin->dashboardRouteName());
        $this->assertSame('delivery.dashboard', UserType::Delivery->dashboardRouteName());
        $this->assertSame('pickup.dashboard', UserType::Pickup->dashboardRouteName());
        $this->assertSame('vendor.dashboard', UserType::Vendor->dashboardRouteName());
    }
}
