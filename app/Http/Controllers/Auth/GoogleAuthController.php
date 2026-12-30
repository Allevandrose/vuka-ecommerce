<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    /**
     * Redirect the user to Google's OAuth page.
     */
    public function redirectToGoogle(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google after authentication.
     *
     * Hardening (Batch 7):
     *   - Only auto-link google_id to an existing local account when BOTH
     *     the local account AND Google report the email as verified. This
     *     closes an account-takeover vector: without it, an attacker with
     *     a Google account at an unverified email matching a local account
     *     could inherit that account.
     *   - Reject if the local account is linked to a DIFFERENT google_id.
     *   - For new users, use Str::random(64) as the throwaway password
     *     (was bcrypt(rand(100000, 999999))) and set auth_provider='google'.
     *   - Only create the account if Google reports email_verified=true.
     */
    public function handleGoogleCallback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $googleEmailVerified = (bool) ($googleUser->user['email_verified'] ?? false);

            Log::info('Google user data', [
                'email' => $googleUser->email,
                'name' => $googleUser->name,
                'google_id' => $googleUser->id,
                'email_verified' => $googleEmailVerified,
            ]);

            $user = User::where('email', $googleUser->email)->first();

            if ($user) {
                if (!empty($user->google_id) && $user->google_id !== $googleUser->id) {
                    Log::warning('OAuth rejected: google_id mismatch', [
                        'user_id' => $user->id,
                        'existing_google_id' => $user->google_id,
                        'incoming_google_id' => $googleUser->id,
                    ]);

                    return redirect()->route('login')
                        ->with('error', 'This email is linked to a different Google account.');
                }

                if (empty($user->google_id)) {
                    if (!$user->email_verified_at || !$googleEmailVerified) {
                        Log::warning('OAuth link refused: email not verified on both sides', [
                            'user_id' => $user->id,
                            'local_verified' => (bool) $user->email_verified_at,
                            'google_verified' => $googleEmailVerified,
                        ]);

                        return redirect()->route('login')
                            ->with('error', 'Please verify your email before linking Google.');
                    }

                    $user->update([
                        'google_id' => $googleUser->id,
                        'auth_provider' => $user->password ? 'both' : 'google',
                    ]);

                    Log::info('Google ID added to existing user', [
                        'email' => $user->email,
                        'user_id' => $user->id,
                    ]);
                }
            } else {
                if (!$googleEmailVerified) {
                    Log::warning('OAuth registration refused: Google email not verified', [
                        'email' => $googleUser->email,
                    ]);

                    return redirect()->route('login')
                        ->with('error', 'Your Google email is not verified. Please verify it and try again.');
                }

                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'auth_provider' => 'google',
                    'user_type' => 'customer',
                    'password' => Str::random(64),
                    'email_verified_at' => now(),
                ]);

                Log::info('New user registered via Google', [
                    'email' => $user->email,
                    'user_id' => $user->id,
                    'user_type' => $user->user_type->value,
                ]);
            }

            Auth::login($user);
            session()->regenerate();

            $redirectUrl = $user->getRedirectRoute();

            Log::info('Google login successful, redirecting to', [
                'user_type' => $user->user_type->value,
                'redirect_url' => $redirectUrl,
            ]);

            return redirect($redirectUrl)->with('success', 'Successfully logged in with Google!');
        } catch (Exception $e) {
            Log::error('Google login error: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('login')
                ->with('error', 'Unable to login with Google. Please try again or use email login.');
        }
    }

    /**
     * Handle Google login with custom redirect.
     */
    public function redirectToGoogleWithRedirect(string $redirectTo = 'dashboard'): RedirectResponse
    {
        session(['google_redirect' => $redirectTo]);

        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle callback with custom redirect.
     */
    public function handleGoogleCallbackWithRedirect(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();

            $googleEmailVerified = (bool) ($googleUser->user['email_verified'] ?? false);

            $user = User::where('email', $googleUser->email)->first();

            if ($user) {
                if (!empty($user->google_id) && $user->google_id !== $googleUser->id) {
                    return redirect()->route('login')
                        ->with('error', 'This email is linked to a different Google account.');
                }

                if (empty($user->google_id)) {
                    if (!$user->email_verified_at || !$googleEmailVerified) {
                        return redirect()->route('login')
                            ->with('error', 'Please verify your email before linking Google.');
                    }

                    $user->update([
                        'google_id' => $googleUser->id,
                        'auth_provider' => $user->password ? 'both' : 'google',
                    ]);
                }
            } else {
                if (!$googleEmailVerified) {
                    return redirect()->route('login')
                        ->with('error', 'Your Google email is not verified. Please verify it and try again.');
                }

                $user = User::create([
                    'name' => $googleUser->name,
                    'email' => $googleUser->email,
                    'google_id' => $googleUser->id,
                    'auth_provider' => 'google',
                    'user_type' => 'customer',
                    'password' => Str::random(64),
                    'email_verified_at' => now(),
                ]);
            }

            Auth::login($user);
            session()->regenerate();

            $redirectTo = session('google_redirect', 'dashboard');
            session()->forget('google_redirect');

            if ($redirectTo === 'dashboard') {
                return redirect()->route('dashboard')
                    ->with('success', 'Successfully logged in with Google!');
            }

            return redirect()->route($redirectTo)
                ->with('success', 'Successfully logged in with Google!');
        } catch (Exception $e) {
            Log::error('Google login error: ' . $e->getMessage());

            return redirect()->route('login')
                ->with('error', 'Unable to login with Google. Please try again.');
        }
    }

    /**
     * Disconnect Google account from user profile.
     */
    public function disconnectGoogle(Request $request): RedirectResponse
    {
        try {
            /** @var User|null $user */
            $user = Auth::user();

            if (!$user) {
                return redirect()->route('login')->with('error', 'Please login to continue.');
            }

            if (!$user->password) {
                return back()->with('error', 'You cannot disconnect Google — this is your only login method. Set a password first.');
            }

            $user->update([
                'google_id' => null,
                'auth_provider' => 'local',
            ]);

            Log::info('User disconnected Google account', [
                'email' => $user->email,
                'user_id' => $user->id,
            ]);

            return back()->with('success', 'Google account disconnected successfully.');
        } catch (Exception $e) {
            Log::error('Google disconnect error: ' . $e->getMessage());

            return back()->with('error', 'Failed to disconnect Google account.');
        }
    }

    /**
     * Check if a user has a Google account linked.
     */
    public function checkGoogleLinked(Request $request)
    {
        try {
            /** @var User|null $user */
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'linked' => false,
                    'message' => 'User not authenticated',
                ], 401);
            }

            return response()->json([
                'linked' => !empty($user->google_id),
                'email' => $user->email,
                'name' => $user->name,
            ]);
        } catch (Exception $e) {
            Log::error('Check Google link error: ' . $e->getMessage());

            return response()->json([
                'error' => 'Failed to check Google link status',
            ], 500);
        }
    }
}
