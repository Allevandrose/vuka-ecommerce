<?php

namespace App\Providers;

use App\Models\Product;
use App\Models\User;
use App\Models\VendorApplication;
use App\Observers\UserObserver;
use App\Policies\ProductPolicy;
use App\Policies\UserPolicy;
use App\Policies\VendorApplicationPolicy;
use App\Services\AccessChecker;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // AccessChecker is stateless; singleton avoids repeated construction
        // when resolved via app() inside User::canAccessSystem().
        $this->app->singleton(AccessChecker::class);
    }

    public function boot(): void
    {
        // Automatic cache invalidation for the per-user access cache.
        User::observe(UserObserver::class);

        // Explicit policy mappings for visibility and predictable authorization.
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(VendorApplication::class, VendorApplicationPolicy::class);
    }
}
