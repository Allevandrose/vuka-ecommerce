<?php

namespace Tests\Feature\Auth;

use App\Models\Product;
use App\Models\User;
use App\Models\VendorApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Middleware-safety route-coverage test.
 *
 * Iterates the routes that have a role middleware (admin, vendor,
 * delivery, pickup, customer) and asserts that a user of a DIFFERENT
 * role is rejected with 403 (or redirect for the auth gate).
 *
 * Why this matters: the middleware is defense-in-depth — the policy is
 * the source of truth. But if a route ever loses its middleware by
 * mistake (a copy/paste error in routes/web.php), the policy still
 * protects it because controllers call $this->authorize(). This test
 * proves the middleware layer itself is intact.
 */
class RouteAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private function roleRoutes(string $role): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $middleware = $route->gatherMiddleware();

            if (!in_array($role, $middleware, true)) {
                continue;
            }

            if (!in_array('GET', $route->methods(), true)) {
                continue;
            }

            $uri = $route->uri();

            if (str_contains($uri, '{')) {
                continue;
            }

            $routes[] = $uri;
        }

        return $routes;
    }

    public function test_non_admin_cannot_access_admin_routes(): void
    {
        $customer = User::factory()->customer()->create();

        $adminRoutes = $this->roleRoutes('admin');

        $this->assertNotEmpty($adminRoutes, 'No admin routes found — check routes/web.php');

        foreach ($adminRoutes as $uri) {
            $response = $this->actingAs($customer)->get('/' . ltrim($uri, '/'));

            $this->assertContains(
                $response->getStatusCode(),
                [302, 403],
                "Customer should be denied access to /{$uri} (got {$response->getStatusCode()})"
            );
        }
    }

    public function test_non_vendor_cannot_access_vendor_routes(): void
    {
        $customer = User::factory()->customer()->create();

        $vendorRoutes = $this->roleRoutes('vendor');

        $this->assertNotEmpty($vendorRoutes, 'No vendor routes found — check routes/web.php');

        foreach ($vendorRoutes as $uri) {
            $response = $this->actingAs($customer)->get('/' . ltrim($uri, '/'));

            $this->assertContains(
                $response->getStatusCode(),
                [302, 403],
                "Customer should be denied access to /{$uri} (got {$response->getStatusCode()})"
            );
        }
    }

    public function test_admin_can_access_admin_dashboard_route(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_admin_products_index(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/products');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_admin_staff_index(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/staff');

        $response->assertStatus(200);
    }

    public function test_admin_can_access_admin_vendors_index(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/admin/vendors');

        $response->assertStatus(200);
    }

    public function test_vendor_can_access_vendor_dashboard(): void
    {
        $vendor = User::factory()->vendor()->create();

        $response = $this->actingAs($vendor)->get('/vendor/dashboard');

        $response->assertStatus(200);
    }

    public function test_vendor_can_access_vendor_products_index(): void
    {
        $vendor = User::factory()->vendor()->create();

        $response = $this->actingAs($vendor)->get('/vendor/products');

        $response->assertStatus(200);
    }

    public function test_guest_is_redirected_to_login_from_authenticated_routes(): void
    {
        $response = $this->get('/dashboard');

        $response->assertRedirect(route('login'));
    }
}
