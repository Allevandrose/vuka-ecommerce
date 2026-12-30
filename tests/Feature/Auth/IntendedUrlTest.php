<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for the intended-URL prefix allowlist (Batch 6).
 *
 * The old code used fnmatch() against the full URL — fragile to route
 * renames and easy to get wrong (/adminfoo matching /admin*). The new
 * code parses the path and does a strict prefix check with a "/"
 * boundary, per role.
 */
class IntendedUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_intended_for_admin_url_is_discarded(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->withSession(['url.intended' => url('/admin/products')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('customer.dashboard'));
    }

    public function test_customer_intended_for_customer_url_is_honored(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->withSession(['url.intended' => url('/customer/dashboard')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/customer/dashboard'));
    }

    public function test_admin_intended_for_admin_url_is_honored(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->withSession(['url.intended' => url('/admin/products')])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/admin/products'));
    }

    public function test_vendor_intended_for_vendor_url_is_honored(): void
    {
        $vendor = User::factory()->vendor()->create();

        $response = $this->withSession(['url.intended' => url('/vendor/products')])
            ->post('/login', [
                'email' => $vendor->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/vendor/products'));
    }

    public function test_vendor_intended_for_admin_url_is_discarded(): void
    {
        $vendor = User::factory()->vendor()->create();

        $response = $this->withSession(['url.intended' => url('/admin/products')])
            ->post('/login', [
                'email' => $vendor->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('vendor.dashboard'));
    }

    public function test_customer_intended_for_profile_is_honored(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->withSession(['url.intended' => url('/profile')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/profile'));
    }

    public function test_prefix_boundary_adminfoo_does_not_match_admin(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->withSession(['url.intended' => url('/adminfoo')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('customer.dashboard'));
    }

    public function test_cart_intended_url_is_honored_for_customer(): void
    {
        $customer = User::factory()->customer()->create();

        $response = $this->withSession(['url.intended' => url('/cart')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/cart'));
    }

    public function test_delivery_intended_for_delivery_url_is_honored(): void
    {
        $delivery = User::factory()->delivery()->create();

        $response = $this->withSession(['url.intended' => url('/delivery/dashboard')])
            ->post('/login', [
                'email' => $delivery->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(url('/delivery/dashboard'));
    }
}
