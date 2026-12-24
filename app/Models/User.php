<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Str;

/**
 * A staff account. Staff sign in with a username, not an email.
 */
#[Fillable(['name', 'username', 'phone', 'role_id', 'password', 'is_active', 'must_change_password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    protected $attributes = [
        'is_active' => true,
        'must_change_password' => false,
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_active_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function isOwner(): bool
    {
        return $this->role->key === Role::OWNER;
    }

    public function hasPermission(string $permission): bool
    {
        return $this->role->allows($permission);
    }

    /**
     * Whether this user may edit, reset or deactivate the other account.
     * Nobody manages the owner, or anyone who can do more than they can;
     * otherwise a manager could take over a more powerful account.
     */
    public function canManage(self $other): bool
    {
        return $this->hasPermission('staff.manage')
            && ! $other->isOwner()
            && $this->role->covers($other->role);
    }

    /** End every remembered sign-in for this account. */
    public function forgetRememberedDevices(): void
    {
        $this->setRememberToken(Str::random(60));
    }

    /** The first screen this user is allowed to open. */
    public function homeUrl(): string
    {
        $item = collect(config('shop.navigation'))
            ->flatten(1)
            ->first(fn ($item) => $item['permission'] === null || $this->hasPermission($item['permission']));

        return route($item['route']);
    }

    public function initials(): string
    {
        return Str::of($this->name)->explode(' ')->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    }
}
