<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Staff given a password by someone else must choose their own before they
 * can use anything.
 */
class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->must_change_password) {
            return $request->expectsJson()
                ? abort(403, 'Choose your own password first.')
                : redirect()->route('password.new');
        }

        return $next($request);
    }
}
