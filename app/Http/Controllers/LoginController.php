<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use App\Support\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    public function show(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $username = $request->string('username')->trim()->lower()->toString();
        $throttleKey = "login:{$username}|{$request->ip()}";

        if (RateLimiter::tooManyAttempts($throttleKey, self::MAX_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages(['username' => "Too many wrong attempts. Try again in {$seconds} seconds."]);
        }

        $deactivated = null;
        $signedIn = Auth::attemptWhen(
            ['username' => $username, 'password' => $request->input('password')],
            function (User $user) use (&$deactivated) {
                $deactivated = $user->is_active ? null : $user;

                return $user->is_active;
            },
            $request->boolean('remember'),
        );

        // Only someone who knows the password learns that the account is off.
        if ($deactivated) {
            Activity::record($deactivated, 'security', 'Sign-in blocked', 'Account is deactivated');

            throw ValidationException::withMessages(['username' => 'This account is deactivated. Ask the shop owner.']);
        }

        if (! $signedIn) {
            RateLimiter::hit($throttleKey);

            if (RateLimiter::attempts($throttleKey) === self::MAX_ATTEMPTS && $user = User::firstWhere('username', $username)) {
                Activity::record($user, 'security', 'Sign-in blocked', 'Too many wrong passwords');
            }

            throw ValidationException::withMessages(['username' => 'Wrong username or password.']);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        $user = $request->user();
        Activity::record($user, 'login', 'Signed in', Device::describe($request->userAgent()));

        return redirect()->intended($user->homeUrl())->with('toast', "Welcome back, {$user->name}!");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
