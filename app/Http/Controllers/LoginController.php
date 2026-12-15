<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Prototype login: validates the form shape only and signs anyone in.
 * Replaced by real authentication in Stage B (B1).
 */
class LoginController extends Controller
{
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

        return redirect()->route('pos')->with('toast', 'Welcome back! The register is ready.');
    }

    public function destroy(): RedirectResponse
    {
        return redirect()->route('login');
    }
}
