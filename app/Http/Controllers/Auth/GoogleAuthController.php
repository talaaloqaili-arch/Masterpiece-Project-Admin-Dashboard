<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CreditService;
use App\Services\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Symfony\Component\HttpFoundation\Response;

class GoogleAuthController extends Controller
{
    public function __construct(
        private CreditService $credits,
        private PlatformSettings $settings,
    ) {}

    public function redirect(): Response
    {
        if (blank(config('services.google.client_id')) || blank(config('services.google.client_secret'))) {
            return $this->loginError('Google sign-in is not configured yet. Add the Google OAuth credentials to the application environment.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): Response
    {
        if ($request->filled('error')) {
            return $this->loginError('Google sign-in was cancelled.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->loginError('Your Google sign-in session expired. Please try again.');
        }

        if (! $googleUser instanceof SocialiteUser) {
            return $this->loginError('Google returned an invalid account response.');
        }

        $googleId = $googleUser->getId();
        $email = $googleUser->getEmail();
        $emailIsVerified = filter_var(data_get($googleUser->user, 'verified_email', false), FILTER_VALIDATE_BOOLEAN);

        if (blank($googleId) || blank($email) || ! $emailIsVerified) {
            return $this->loginError('Google did not provide a verified e-mail address.');
        }

        $googleId = (string) $googleId;
        $email = Str::lower((string) $email);
        $user = User::query()->where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();
        }

        if ($user && $user->google_id !== null && $user->google_id !== $googleId) {
            return $this->loginError('This e-mail address is already linked to another Google account.');
        }

        if ($user && ! $user->is_active) {
            return $this->loginError('Your account has been suspended. Please contact the SkillBridge team.');
        }

        if ($user && $user->isAdmin()) {
            return $this->loginError('Administrator accounts must sign in through the admin login page.');
        }

        if (! $user && ! $this->settings->get('allow_registration')) {
            return $this->loginError('Google sign-up is currently closed.');
        }

        $user = DB::transaction(function () use ($user, $googleUser, $googleId, $email): User {
            if ($user) {
                if ($user->google_id === null) {
                    $user->google_id = $googleId;
                }
                if ($user->email_verified_at === null) {
                    $user->email_verified_at = Carbon::now();
                }
                $user->save();

                return $user;
            }

            $name = trim((string) $googleUser->getName());
            if ($name === '') {
                $name = Str::before($email, '@');
            }

            $user = new User([
                'name' => Str::limit($name, 100, ''),
                'email' => $email,
                'password' => Str::random(48),
            ]);
            $user->google_id = $googleId;
            $user->role = User::ROLE_STUDENT;
            $user->is_active = true;
            $user->email_verified_at = Carbon::now();
            $user->save();
            $this->credits->grantSignupBonus($user);

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended($user->isAdmin() ? route('admin.dashboard') : route('dashboard'));
    }

    private function loginError(string $message): Response
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
