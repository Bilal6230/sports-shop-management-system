<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The signed-in person's own account: name, password and devices.
 */
class AccountController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);

        $request->user()->update($data);

        return response()->json(['name' => $request->user()->name]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current' => ['required', 'current_password'],
            'next' => ['required', 'different:current', ...StaffRequest::passwordRules()],
        ], [
            'current.current_password' => 'This isn’t your current password.',
            'next.different' => 'Choose a password you haven’t used here.',
        ]);

        $this->changePassword($request->user(), $data['next']);

        return response()->json(['message' => 'Password changed. Other devices were signed out.']);
    }

    public function signOutOthers(Request $request): JsonResponse
    {
        $request->validate(
            ['password' => ['required', 'current_password']],
            ['password.current_password' => 'This isn’t your password.'],
        );

        Auth::logoutOtherDevices($request->input('password'));
        $this->deleteOtherSessions($request);

        return response()->json(['message' => 'Signed out of all other devices.']);
    }

    /** The screen staff see when someone else set their password. */
    public function newPassword(Request $request): View|RedirectResponse
    {
        return $request->user()->must_change_password
            ? view('auth.new-password')
            : redirect($request->user()->homeUrl());
    }

    public function storeNewPassword(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->must_change_password, 403);

        $data = $request->validate([
            'password' => ['required', 'confirmed', ...StaffRequest::passwordRules(), function ($attribute, $value, $fail) use ($user) {
                if (Auth::getProvider()->validateCredentials($user, ['password' => $value])) {
                    $fail('Choose a different password from the one you were given.');
                }
            }],
        ]);

        $this->changePassword($user, $data['password']);

        return redirect($user->homeUrl())->with('toast', 'Your new password is saved.');
    }

    private function changePassword(User $user, string $password): void
    {
        DB::transaction(function () use ($user, $password) {
            $user->forgetRememberedDevices();
            $user->update(['password' => $password, 'must_change_password' => false]);
            Activity::record($user, 'security', 'Changed their password');
        });

        // Keeps this device signed in; every other one notices the new password.
        Auth::logoutOtherDevices($password);
        $this->deleteOtherSessions(request());
    }

    /** Other sessions stop working anyway; this takes them off the devices list. */
    private function deleteOtherSessions(Request $request): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))
                ->where('user_id', $request->user()->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
    }
}
