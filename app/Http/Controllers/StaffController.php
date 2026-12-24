<?php

namespace App\Http\Controllers;

use App\Http\Requests\StaffRequest;
use App\Models\Activity;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    private const TABS = ['accounts', 'roles', 'activity'];

    /** The activity tab shows this many days, up to this many entries. */
    private const ACTIVITY_DAYS = 14;

    private const ACTIVITY_LIMIT = 1000;

    public function index(Request $request): View
    {
        return view('pages.staff.index', [
            ...$this->data($request->user()),
            'permissions' => Permissions::GROUPS,
            'canEditRoles' => $request->user()->isOwner(),
            'tab' => in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'accounts',
        ]);
    }

    public function store(StaffRequest $request): JsonResponse
    {
        DB::transaction(function () use ($request) {
            $user = User::create([
                ...$request->attributesForUser(),
                'password' => $request->validated('password'),
                'must_change_password' => true,
            ]);
            Activity::record($request->user(), 'staff', 'Added a staff account', "{$user->name} ({$user->role->name})");
        });

        return $this->changed($request);
    }

    public function update(StaffRequest $request, User $user): JsonResponse
    {
        DB::transaction(function () use ($request, $user) {
            $user->fill($request->attributesForUser());
            $roleChanged = $user->isDirty('role_id');
            $user->save();
            $user->load('role');

            $roleChanged
                ? Activity::record($request->user(), 'staff', 'Changed a staff role', "{$user->name} is now {$user->role->name}")
                : Activity::record($request->user(), 'staff', 'Updated a staff account', $user->name);
        });

        return $this->changed($request);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $this->authorizeManaging($request, $user);
        $data = $request->validate(['password' => ['required', ...StaffRequest::passwordRules()]]);

        DB::transaction(function () use ($request, $user, $data) {
            // Changing the password also ends the sessions they have open.
            $user->forgetRememberedDevices();
            $user->update(['password' => $data['password'], 'must_change_password' => true]);
            Activity::record($request->user(), 'security', 'Reset a password', $user->name);
        });

        return $this->changed($request);
    }

    public function updateStatus(Request $request, User $user): JsonResponse
    {
        $this->authorizeManaging($request, $user);
        $data = $request->validate(['is_active' => ['required', 'boolean']]);

        DB::transaction(function () use ($request, $user, $data) {
            $user->forgetRememberedDevices();
            $user->update($data);
            Activity::record($request->user(), 'staff', $user->is_active ? 'Reactivated a staff account' : 'Deactivated a staff account', $user->name);
        });

        return $this->changed($request);
    }

    /** Only the owner decides what each role can do. */
    public function updateRoles(Request $request): JsonResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $editable = Role::where('is_locked', false)->get()->keyBy('key');
        $data = $request->validate([
            'roles' => ['required', 'array:'.$editable->keys()->implode(',')],
            'roles.*' => ['present', 'array'],
            'roles.*.*' => ['string', Rule::in(Permissions::keys())],
        ]);

        DB::transaction(function () use ($request, $editable, $data) {
            $changed = [];
            foreach ($data['roles'] as $key => $permissions) {
                $role = $editable[$key];
                $before = $role->permissionKeys();
                $role->permissions = $permissions;
                $after = $role->permissionKeys();

                if ($before !== $after) {
                    $role->permissions = $after;
                    $role->save();
                    $changed[] = $role->name;
                }
            }

            if ($changed) {
                Activity::record($request->user(), 'staff', 'Changed role permissions', implode(', ', $changed));
            }
        });

        return $this->changed($request);
    }

    /** Nobody resets or deactivates themselves here; that's what My account is for. */
    private function authorizeManaging(Request $request, User $user): void
    {
        abort_if($request->user()->is($user) || ! $request->user()->canManage($user), 403);
    }

    /** After a change the page swaps in the fresh lists. */
    private function changed(Request $request): JsonResponse
    {
        return response()->json($this->data($request->user()->fresh()));
    }

    /** @return array{staff: array<mixed>, roles: array<mixed>, activity: array<mixed>} */
    private function data(User $viewer): array
    {
        return [
            'staff' => User::with('role')->orderBy('id')->get()->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'phone' => $user->phone ?? '',
                'role' => $user->role->key,
                'is_active' => $user->is_active,
                'is_self' => $viewer->is($user),
                'can_edit' => $viewer->is($user) || $viewer->canManage($user),
                'can_manage' => ! $viewer->is($user) && $viewer->canManage($user),
                'last_active_at' => $user->last_active_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ])->all(),
            'roles' => Role::orderBy('id')->get()->map(fn (Role $role) => [
                'key' => $role->key,
                'name' => $role->name,
                'description' => $role->description,
                'locked' => $role->is_locked,
                'assignable' => ! $role->is_locked && $viewer->role->covers($role),
                'permissions' => $role->permissionKeys(),
            ])->all(),
            'activity' => Activity::where('created_at', '>=', now()->subDays(self::ACTIVITY_DAYS))
                ->latest('id')
                ->limit(self::ACTIVITY_LIMIT)
                ->get()
                ->map(fn (Activity $activity) => [
                    'id' => $activity->id,
                    'type' => $activity->type,
                    'user_id' => $activity->user_id,
                    'action' => $activity->action,
                    'details' => $activity->details,
                    'created_at' => $activity->created_at->toIso8601String(),
                ])->all(),
        ];
    }
}
