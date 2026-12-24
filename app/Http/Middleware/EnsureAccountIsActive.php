<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out staff whose account was deactivated while they were signed in,
 * and keeps "last active" up to date for everyone else.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                throw new AuthenticationException;
            }

            return redirect()->route('login')->withErrors(['username' => 'This account is deactivated. Ask the shop owner.']);
        }

        // Once a minute is enough, and saves a write on every request.
        if ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinute())) {
            $user->newQuery()->whereKey($user->id)->toBase()->update(['last_active_at' => now()]);
        }

        return $next($request);
    }
}
