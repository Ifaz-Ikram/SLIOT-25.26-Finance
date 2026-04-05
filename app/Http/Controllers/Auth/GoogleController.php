<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    /**
     * Redirect the user to Google's OAuth page.
     */
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Handle the callback from Google.
     */
    public function callback(): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Exception $e) {
            return redirect()->route('login')->with('error', 'Google authentication failed. Please try again.');
        }

        // Find or create user by email
        $user = User::where('email', $googleUser->getEmail())->first();

        Log::info('Google Login Attempt', [
            'email' => $googleUser->getEmail(),
            'google_avatar' => $googleUser->getAvatar(),
            'user_exists' => (bool) $user,
        ]);

        if (! $user) {
            // Create a new user record (the role check happens in middleware)
            $user = User::create([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'password' => null, // Google-only user
                'email_verified_at' => now(),
            ]);
        } else {
            // Update existing user with Google info
            $updated = $user->update([
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'name' => $googleUser->getName(), // Keep name synced with Google
            ]);
            Log::info('User Updated', ['success' => $updated, 'new_avatar' => $user->fresh()->avatar]);
        }

        // Log the user in
        Auth::login($user, remember: true);

        // Regenerate session for security
        request()->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }
}
