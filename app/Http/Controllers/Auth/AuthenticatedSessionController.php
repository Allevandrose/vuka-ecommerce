<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        try {
            $request->authenticate();

            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();

            if (! $user->canAccessSystem()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('error', $user->getAccessErrorMessage());
            }

            $user->update(['last_activity_at' => now()]);

            $redirectTo = $user->getRedirectRoute();

            Log::info('User logged in successfully', [
                'user_id' => $user->id,
                'email' => $user->email,
                'user_type' => $user->user_type->value,
                'redirect_to' => $redirectTo,
            ]);

            if ($request->session()->has('url.intended')) {
                $intended = $request->session()->get('url.intended');

                if ($this->isIntendedUrlAllowed($intended, $user)) {
                    return redirect()->intended($redirectTo)
                        ->with('success', "Welcome back, {$user->name}!");
                }

                $request->session()->forget('url.intended');
            }

            return redirect($redirectTo)
                ->with('success', "Welcome back, {$user->name}!");
        } catch (ValidationException $e) {
            Log::warning('Login validation failed', [
                'email' => $request->email,
                'errors' => $e->errors(),
                'ip' => $request->ip(),
            ]);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->withErrors($e->errors());
        } catch (\Exception $e) {
            Log::error('Login error: ' . $e->getMessage(), [
                'email' => $request->email,
                'ip' => $request->ip(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Login failed. Please try again.']);
        }
    }

    /**
     * Check if the intended URL is allowed for this user.
     *
     * Prefix allowlist per role. Uses a path-prefix check with a "/"
     * boundary — /adminfoo does NOT match /admin, only /admin itself
     * and /admin/... match.
     *
     * Replaces the previous fnmatch() approach, which matched full URLs
     * and was fragile to route renames.
     */
    private function isIntendedUrlAllowed(string $intended, User $user): bool
    {
        $path = parse_url($intended, PHP_URL_PATH) ?? '/';

        $allowedPrefixes = match ($user->user_type) {
            UserType::Admin => ['/admin', '/profile', '/dashboard'],
            UserType::Vendor => ['/vendor', '/profile', '/dashboard'],
            UserType::Delivery => ['/delivery', '/profile', '/dashboard'],
            UserType::Pickup => ['/pickup', '/profile', '/dashboard'],
            UserType::Customer => ['/customer', '/profile', '/dashboard', '/cart', '/wishlist'],
        };

        foreach ($allowedPrefixes as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
