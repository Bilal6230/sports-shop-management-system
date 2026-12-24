<?php

namespace App\Models;

use App\Support\Permissions;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A staff role. The owner role is locked: it always has every permission.
 */
#[Fillable(['key', 'name', 'description', 'is_locked', 'permissions'])]
class Role extends Model
{
    public const OWNER = 'owner';

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_locked' => 'boolean',
            'permissions' => 'array',
        ];
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** @return list<string> */
    public function permissionKeys(): array
    {
        if ($this->is_locked) {
            return Permissions::keys();
        }

        return array_values(array_intersect(Permissions::keys(), $this->permissions ?? []));
    }

    public function allows(string $permission): bool
    {
        return in_array($permission, $this->permissionKeys(), true);
    }

    /** Whether this role can do everything the other role can. */
    public function covers(self $other): bool
    {
        return array_diff($other->permissionKeys(), $this->permissionKeys()) === [];
    }
}
