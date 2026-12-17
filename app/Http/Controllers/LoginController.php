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

        // Remember who signed in so the prototype can show what each role sees.
        $request->session()->put('demo_user', $request->string('username')->lower()->toString());

        return redirect()->route('pos')->with('toast', 'Welcome back! The register is ready.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->forget('demo_user');

        return redirect()->route('login');
    }
}
