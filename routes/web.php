<?php

use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\AttributeJsonController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StaffManagementController;
use App\Http\Controllers\Admin\StaffRegistrationController;
use App\Http\Controllers\Admin\VendorManagementController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\CategoryController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\SearchController;
use App\Http\Controllers\Shop\WishlistController;
use App\Http\Controllers\Vendor\ProductController as VendorProductController;
use App\Http\Controllers\VendorApplicationController;
use App\Http\Controllers\VendorRegistrationController;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// ============================================
// PUBLIC ROUTES
// ============================================
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/category/{category:slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/product/{slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/search', [SearchController::class, 'index'])->name('search');

// ============================================
// SHOP — CART
// ============================================
Route::middleware(['auth'])->prefix('cart')->name('cart.')->group(function () {
    Route::get('/', [CartController::class, 'index'])->name('index');
    Route::get('/count', [CartController::class, 'count'])->name('count');
    Route::post('/', [CartController::class, 'store'])->name('store');
    Route::patch('/{cartItem}', [CartController::class, 'update'])->name('update');
    Route::delete('/{cartItem}', [CartController::class, 'destroy'])->name('destroy');
});

// ============================================
// SHOP — WISHLIST
// ============================================
Route::middleware(['auth'])->prefix('wishlist')->name('wishlist.')->group(function () {
    Route::get('/', [WishlistController::class, 'index'])->name('index');
    Route::get('/count', [WishlistController::class, 'count'])->name('count');
    Route::post('/', [WishlistController::class, 'store'])->name('store');
    Route::post('/toggle', [WishlistController::class, 'toggle'])->name('toggle');
    Route::delete('/{wishlistItem}', [WishlistController::class, 'destroy'])->name('destroy');
    Route::post('/{wishlistItem}/move-to-cart', [WishlistController::class, 'moveToCart'])->name('moveToCart');
});

// ============================================
// GOOGLE AUTH ROUTES
// ============================================
Route::prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/', [GoogleAuthController::class, 'redirectToGoogle'])->name('redirect');
    Route::get('/callback', [GoogleAuthController::class, 'handleGoogleCallback'])
        ->middleware('throttle:10,1')
        ->name('callback');
    Route::get('/redirect/{redirectTo?}', [GoogleAuthController::class, 'redirectToGoogleWithRedirect'])->name('redirect.custom');
    Route::get('/callback/custom', [GoogleAuthController::class, 'handleGoogleCallbackWithRedirect'])
        ->middleware('throttle:10,1')
        ->name('callback.custom');
});

// ============================================
// PUBLIC VENDOR APPLICATION
// ============================================
Route::prefix('vendor')->name('vendor.')->group(function () {
    Route::get('/apply', [VendorApplicationController::class, 'create'])->name('apply');
    Route::post('/apply', [VendorApplicationController::class, 'store'])->name('apply.store');
    Route::get('/apply/pending', [VendorApplicationController::class, 'pending'])->name('apply.pending');

    Route::get('/register', [VendorRegistrationController::class, 'showRegistrationForm'])->name('register.form');
    Route::post('/register', [VendorRegistrationController::class, 'register'])->name('register');
});

// ============================================
// STAFF REGISTRATION (Private URL)
// ============================================
Route::get('/staff/register', [StaffRegistrationController::class, 'showRegistrationForm'])
    ->name('staff.register.form');
Route::post('/staff/register', [StaffRegistrationController::class, 'register'])
    ->name('staff.register');
Route::get('/staff/pending', [StaffRegistrationController::class, 'pending'])
    ->name('staff.registration.pending');
Route::get('/account/inactive', [StaffRegistrationController::class, 'inactive'])
    ->name('account.inactive');

// ============================================
// ADMIN — CATEGORIES
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/categories')->name('admin.categories.')->group(function () {
    Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
    Route::get('/create', [AdminCategoryController::class, 'create'])->name('create');
    Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
    Route::get('/{category}/edit', [AdminCategoryController::class, 'edit'])->name('edit');
    Route::put('/{category}', [AdminCategoryController::class, 'update'])->name('update');
    Route::delete('/{category}', [AdminCategoryController::class, 'destroy'])->name('destroy');
});

// ============================================
// ADMIN — BRANDS
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/brands')->name('admin.brands.')->group(function () {
    Route::get('/', [BrandController::class, 'index'])->name('index');
    Route::get('/create', [BrandController::class, 'create'])->name('create');
    Route::post('/', [BrandController::class, 'store'])->name('store');
    Route::get('/{brand}/edit', [BrandController::class, 'edit'])->name('edit');
    Route::put('/{brand}', [BrandController::class, 'update'])->name('update');
    Route::delete('/{brand}', [BrandController::class, 'destroy'])->name('destroy');
});

// ============================================
// ADMIN — ATTRIBUTES
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/attributes')->name('admin.attributes.')->group(function () {
    Route::get('/json', [AttributeJsonController::class, 'forCategory'])->name('json');

    Route::get('/', [AttributeController::class, 'index'])->name('index');
    Route::get('/create', [AttributeController::class, 'create'])->name('create');
    Route::post('/', [AttributeController::class, 'store'])->name('store');
    Route::get('/{attribute}/edit', [AttributeController::class, 'edit'])->name('edit');
    Route::put('/{attribute}', [AttributeController::class, 'update'])->name('update');
    Route::delete('/{attribute}', [AttributeController::class, 'destroy'])->name('destroy');
});

// ============================================
// ADMIN — PRODUCTS
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/products')->name('admin.products.')->group(function () {
    Route::get('/', [AdminProductController::class, 'index'])->name('index');
    Route::get('/pending', [AdminProductController::class, 'pending'])->name('pending');
    Route::post('/bulk-approve', [AdminProductController::class, 'bulkApprove'])->name('bulkApprove');
    Route::get('/create', [AdminProductController::class, 'create'])->name('create');
    Route::post('/', [AdminProductController::class, 'store'])->name('store');

    Route::post('/{product}/approve', [AdminProductController::class, 'approve'])->name('approve');
    Route::post('/{product}/reject', [AdminProductController::class, 'reject'])->name('reject');
    Route::post('/{product}/disable', [AdminProductController::class, 'disable'])->name('disable');
    Route::post('/{product}/enable', [AdminProductController::class, 'enable'])->name('enable');
    Route::post('/{product}/toggle-featured', [AdminProductController::class, 'toggleFeatured'])->name('toggleFeatured');
    Route::post('/{product}/archive', [AdminProductController::class, 'archive'])->name('archive');

    Route::get('/{product}', [AdminProductController::class, 'show'])->name('show');
    Route::get('/{product}/edit', [AdminProductController::class, 'edit'])->name('edit');
    Route::put('/{product}', [AdminProductController::class, 'update'])->name('update');
    Route::delete('/{product}', [AdminProductController::class, 'destroy'])->name('destroy');
});

// ============================================
// ADMIN STAFF MANAGEMENT
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/staff')->name('admin.staff.')->group(function () {
    Route::get('/', [StaffManagementController::class, 'index'])->name('index');
    Route::get('/create', [StaffManagementController::class, 'create'])->name('create');
    Route::post('/store', [StaffManagementController::class, 'store'])->name('store');
    Route::get('/{user}/edit', [StaffManagementController::class, 'edit'])->name('edit');
    Route::put('/{user}', [StaffManagementController::class, 'update'])->name('update');
    Route::delete('/{user}', [StaffManagementController::class, 'destroy'])->name('destroy');
    Route::post('/{user}/activate', [StaffManagementController::class, 'activate'])->name('activate');
    Route::post('/{user}/deactivate', [StaffManagementController::class, 'deactivate'])->name('deactivate');
    Route::post('/{user}/toggle-weekend-override', [StaffManagementController::class, 'toggleWeekendOverride'])->name('toggle-weekend-override');
});

// ============================================
// ADMIN VENDOR MANAGEMENT
// ============================================
Route::middleware(['auth', 'admin'])->prefix('admin/vendors')->name('admin.vendors.')->group(function () {
    Route::get('/', [VendorManagementController::class, 'index'])->name('index');
    Route::get('/{application}', [VendorManagementController::class, 'show'])->name('show');
    Route::post('/{application}/approve', [VendorManagementController::class, 'approve'])->name('approve');
    Route::post('/{application}/reject', [VendorManagementController::class, 'reject'])->name('reject');

    Route::post('/user/{user}/activate', [VendorManagementController::class, 'activate'])->name('user.activate');
    Route::post('/user/{user}/deactivate', [VendorManagementController::class, 'deactivate'])->name('user.deactivate');
    Route::delete('/user/{user}', [VendorManagementController::class, 'destroy'])->name('user.destroy');
});

// ============================================
// VENDOR — PRODUCTS
// ============================================
Route::middleware(['auth', 'vendor'])->prefix('vendor/products')->name('vendor.products.')->group(function () {
    Route::get('/', [VendorProductController::class, 'index'])->name('index');
    Route::get('/create', [VendorProductController::class, 'create'])->name('create');
    Route::post('/', [VendorProductController::class, 'store'])->name('store');
    Route::get('/{product}/edit', [VendorProductController::class, 'edit'])->name('edit');
    Route::put('/{product}', [VendorProductController::class, 'update'])->name('update');
    Route::delete('/{product}', [VendorProductController::class, 'destroy'])->name('destroy');
});

// ============================================
// AUTHENTICATED ROUTES
// ============================================
Route::middleware(['auth', 'staff.status'])->group(function () {
    Route::get('/dashboard', function () {
        /** @var User|null $user */
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!$user->canAccessSystem()) {
            Auth::logout();
            return redirect()->route('login')->with('error', $user->getAccessErrorMessage());
        }

        return redirect()->route($user->getDashboardRouteName());
    })->name('dashboard');

    Route::get('/admin/dashboard', function () {
        return view('dashboards.admin');
    })->middleware('admin')->name('admin.dashboard');

    Route::get('/customer/dashboard', function () {
        return view('dashboards.customer');
    })->middleware('customer')->name('customer.dashboard');

    Route::get('/delivery/dashboard', function () {
        return view('dashboards.delivery');
    })->middleware('delivery')->name('delivery.dashboard');

    Route::get('/pickup/dashboard', function () {
        return view('dashboards.pickup');
    })->middleware('pickup')->name('pickup.dashboard');

    Route::get('/vendor/dashboard', function () {
        return view('dashboards.vendor');
    })->middleware('vendor')->name('vendor.dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/auth/google/disconnect', [GoogleAuthController::class, 'disconnectGoogle'])->name('auth.google.disconnect');
    Route::get('/auth/google/check', [GoogleAuthController::class, 'checkGoogleLinked'])->name('auth.google.check');
});

// ============================================
// AUTH ROUTES (Laravel Breeze)
// ============================================
require __DIR__ . '/auth.php';
