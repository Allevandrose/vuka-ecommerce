<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WeekendRestrictionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_staff_are_restricted_on_saturday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->isWeekendDisabled());
    }

    public function test_staff_are_restricted_on_sunday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-27 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->assertTrue($admin->isWeekendDisabled());
    }

    public function test_staff_are_not_restricted_on_weekdays(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->assertFalse($admin->isWeekendDisabled());
    }

    public function test_weekend_override_bypasses_restriction(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $admin = User::factory()->admin()->weekendOverride()->create();

        $this->assertFalse($admin->isWeekendDisabled());
    }

    public function test_delivery_and_pickup_staff_are_also_restricted(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $delivery = User::factory()->delivery()->create();
        $pickup = User::factory()->pickup()->create();

        $this->assertTrue($delivery->isWeekendDisabled());
        $this->assertTrue($pickup->isWeekendDisabled());
    }

    public function test_vendors_are_not_restricted_on_weekends(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $vendor = User::factory()->vendor()->create();

        $this->assertFalse($vendor->isWeekendDisabled());
    }

    public function test_customers_are_not_restricted_on_weekends(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $customer = User::factory()->customer()->create();

        $this->assertFalse($customer->isWeekendDisabled());
    }

    public function test_is_weekend_disabled_at_uses_the_passed_time_not_now(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00'));

        $admin = User::factory()->admin()->create();

        $this->assertFalse($admin->isWeekendDisabledAt(Carbon::parse('2026-12-28 12:00:00')));
        $this->assertTrue($admin->isWeekendDisabledAt(Carbon::parse('2026-12-26 12:00:00')));
    }

    public function test_admin_middleware_blocks_staff_on_weekend(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/products');

        $response->assertRedirect(route('login'));
    }

    public function test_admin_middleware_allows_staff_on_weekday(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-28 12:00:00'));

        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/products');

        $response->assertStatus(200);
    }

    public function test_admin_with_weekend_override_can_access_on_weekend(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-26 12:00:00'));

        $admin = User::factory()->admin()->weekendOverride()->create();

        $response = $this->actingAs($admin)->get('/admin/products');

        $response->assertStatus(200);
    }
}
