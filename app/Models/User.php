<?php

namespace App\Models;

use App\Enums\UserType;
use App\Services\AccessChecker;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'user_type',
        'google_id',
        'auth_provider',
        'is_active',
        'approved_at',
        'last_activity_at',
        'is_weekend_override',
        // Vendor fields
        'shop_name',
        'shop_address',
        'shop_latitude',
        'shop_longitude',
        'vendor_notes',
        // Product/vendor limit
        'product_limit',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'is_active' => 'boolean',
            'approved_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'is_weekend_override' => 'boolean',
            'shop_latitude' => 'decimal:7',
            'shop_longitude' => 'decimal:7',
            'product_limit' => 'integer',
        ];
    }

    // ============================================
    // TYPE CHECK METHODS
    // ============================================

    public function isAdmin(): bool
    {
        return $this->user_type === UserType::Admin;
    }

    public function isCustomer(): bool
    {
        return $this->user_type === UserType::Customer;
    }

    public function isDelivery(): bool
    {
        return $this->user_type === UserType::Delivery;
    }

    public function isPickup(): bool
    {
        return $this->user_type === UserType::Pickup;
    }

    public function isVendor(): bool
    {
        return $this->user_type === UserType::Vendor;
    }

    /**
     * "Staff" = internal employees (admin, delivery, pickup).
     * Vendors are external partners and deliberately excluded.
     */
    public function isStaff(): bool
    {
        return $this->user_type->isStaff();
    }

    // ============================================
    // ACCESS CONTROL
    // ============================================

    /**
     * Account-state check only (active + approved). Does NOT include the
     * weekend rule — that's applied per-request by the middleware using
     * isWeekendDisabledAt(now()).
     *
     * Cached for 60s. Cache is invalidated automatically by UserObserver
     * on access-field changes, and explicitly by the state-transition
     * methods below.
     */
    public function canAccessSystem(): bool
    {
        $cacheKey = "user_access_{$this->id}";

        return Cache::remember($cacheKey, 60, function () {
            return app(AccessChecker::class)->canAccess($this);
        });
    }

    public function clearAccessCache(): void
    {
        Cache::forget("user_access_{$this->id}");
    }

    /**
     * Kept for backward compat. New code should call isWeekendDisabledAt($at)
     * with an explicit time.
     */
    public function isWeekendDisabled(): bool
    {
        return $this->isWeekendDisabledAt(now());
    }

    /**
     * Explicit-time version. Caller controls the timezone by choosing what
     * to pass (now(), now(config('app.timezone')), a Carbon::setTestNow()
     * value in tests, etc.).
     */
    public function isWeekendDisabledAt(CarbonInterface $at): bool
    {
        return app(AccessChecker::class)->isWeekendDisabled($this, $at);
    }

    // ============================================
    // REDIRECT ROUTES
    // ============================================

    /**
     * Full URL version. Kept because existing callers
     * (AuthenticatedSessionController, GoogleAuthController) expect a URL.
     */
    public function getRedirectRoute(): string
    {
        return route($this->getDashboardRouteName());
    }

    public function getDashboardRoute(): string
    {
        return $this->getRedirectRoute();
    }

    /**
     * Canonical method. Route name (without full URL).
     */
    public function getDashboardRouteName(): string
    {
        if (!$this->canAccessSystem()) {
            return 'account.inactive';
        }

        return $this->user_type->dashboardRouteName();
    }

    /**
     * Human-readable reason for denial. Delegates to AccessChecker, then
     * appends the weekend reason if the account is otherwise fine but
     * weekend-restricted. Preserves the original message ordering.
     */
    public function getAccessErrorMessage(): string
    {
        $reason = app(AccessChecker::class)->denialReason($this);
        if ($reason !== null) {
            return $reason;
        }

        if ($this->isWeekendDisabled()) {
            return 'Staff access is restricted on weekends. Please contact the administrator for override.';
        }

        return 'Access denied. Please contact the administrator.';
    }

    // ============================================
    // STATE TRANSITIONS
    // ============================================
    // Signatures unchanged. Cache clearing is now handled by UserObserver on
    // save; the explicit clearAccessCache() calls below are kept as a safety
    // net (no-ops in practice once the observer is wired).

    public function activate(): void
    {
        $this->is_active = true;
        $this->approved_at = now();
        $this->save();
        $this->clearAccessCache();
    }

    public function deactivate(): void
    {
        $this->is_active = false;
        $this->save();
        $this->clearAccessCache();
    }

    public function toggleWeekendOverride(): void
    {
        $this->is_weekend_override = !$this->is_weekend_override;
        $this->save();
        $this->clearAccessCache();
    }

    // ============================================
    // PRODUCTS
    // ============================================

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'source_id');
    }

    public function productLimit(): int
    {
        if ($this->product_limit !== null) {
            return $this->product_limit;
        }

        return (int) Setting::get('vendor_product_cap', 100);
    }

    public function productCount(): int
    {
        return $this->products()->count();
    }

    public function canCreateProduct(): bool
    {
        if (!$this->isVendor()) {
            return true;
        }

        return $this->productCount() < $this->productLimit();
    }

    // ============================================
    // CART
    // ============================================

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function cartCount(): int
    {
        return (int) $this->cartItems()->sum('quantity');
    }

    // ============================================
    // WISHLIST
    // ============================================

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function wishlistCount(): int
    {
        return (int) $this->wishlistItems()->count();
    }

    public function isWishlisted(int $productId): bool
    {
        return $this->wishlistItems()
            ->where('product_id', $productId)
            ->exists();
    }
}
