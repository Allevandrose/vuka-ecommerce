<?php

namespace Tests\Feature\Auth;

use App\Enums\UserType;
use App\Models\User;
use App\Services\AccessChecker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_customer_with_active_account_can_access_system(): void
    {
        $customer = User::factory()->customer()->create();

        $this->assertTrue($customer->canAccessSystem());
    }

    public function test_inactive_customer_cannot_access_system(): void
    {
        $customer = User::factory()->customer()->inactive()->create();

        $this->assertFalse($customer->canAccessSystem());
    }

    public function test_approved_vendor_can_access_system(): void
    {
        $vendor = User::factory()->vendor()->create();

        $this->assertTrue($vendor->canAccessSystem());
    }

    public function test_unapproved_vendor_cannot_access_system(): void
    {
        $vendor = User::factory()->vendor()->unapproved()->create();

        $this->assertFalse($vendor->canAccessSystem());
    }

    public function test_unapproved_vendor_gets_vendor_pending_message(): void
    {
        $vendor = User::factory()->vendor()->unapproved()->create();

        $message = $vendor->getAccessErrorMessage();

        $this->assertStringContainsString('vendor account is pending approval', $message);
    }

    public function test_unapproved_staff_gets_generic_pending_message(): void
    {
        $staff = User::factory()->delivery()->unapproved()->create();

        $message = $staff->getAccessErrorMessage();

        $this->assertStringContainsString('account is pending approval', $message);
        $this->assertStringNotContainsString('vendor', $message);
    }

    public function test_inactive_user_gets_deactivated_message(): void
    {
        $user = User::factory()->admin()->inactive()->create();

        $message = $user->getAccessErrorMessage();

        $this->assertStringContainsString('deactivated', $message);
    }

    public function test_observer_clears_cache_when_is_active_changes(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertTrue($user->canAccessSystem());
        $this->assertTrue(Cache::has("user_access_{$user->id}"));

        $user->update(['is_active' => false]);

        $this->assertFalse(Cache::has("user_access_{$user->id}"));
        $this->assertFalse($user->canAccessSystem());
    }

    public function test_observer_clears_cache_when_approved_at_changes(): void
    {
        $vendor = User::factory()->vendor()->unapproved()->create();

        $this->assertFalse($vendor->canAccessSystem());

        $vendor->update(['approved_at' => now()]);

        $this->assertTrue($vendor->canAccessSystem());
    }

    public function test_observer_does_not_clear_cache_on_unrelated_field_change(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertTrue($user->canAccessSystem());
        $this->assertTrue(Cache::has("user_access_{$user->id}"));

        $user->update(['name' => 'Renamed User']);

        $this->assertTrue(Cache::has("user_access_{$user->id}"));
    }

    public function test_access_checker_service_resolves_and_matches_model(): void
    {
        $admin = User::factory()->admin()->create();
        $checker = app(AccessChecker::class);

        $this->assertTrue($checker->canAccess($admin));
        $this->assertSame($admin->canAccessSystem(), $checker->canAccess($admin));
    }

    public function test_dashboard_route_name_for_each_role(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->create();
        $delivery = User::factory()->delivery()->create();
        $pickup = User::factory()->pickup()->create();
        $vendor = User::factory()->vendor()->create();

        $this->assertSame('admin.dashboard', $admin->getDashboardRouteName());
        $this->assertSame('customer.dashboard', $customer->getDashboardRouteName());
        $this->assertSame('delivery.dashboard', $delivery->getDashboardRouteName());
        $this->assertSame('pickup.dashboard', $pickup->getDashboardRouteName());
        $this->assertSame('vendor.dashboard', $vendor->getDashboardRouteName());
    }

    public function test_inactive_user_dashboard_route_is_account_inactive(): void
    {
        $user = User::factory()->admin()->inactive()->create();

        $this->assertSame('account.inactive', $user->getDashboardRouteName());
    }

    public function test_user_type_is_cast_to_enum(): void
    {
        $admin = User::factory()->admin()->create();

        $this->assertInstanceOf(UserType::class, $admin->user_type);
        $this->assertSame(UserType::Admin, $admin->user_type);
        $this->assertTrue($admin->isAdmin());
        $this->assertTrue($admin->isStaff());
        $this->assertFalse($admin->isVendor());
    }
}
