<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * An active cashier whose password is "password".
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => 'staff'.fake()->unique()->numberBetween(1, 99999),
            'phone' => null,
            'role_id' => fn () => Role::where('key', 'cashier')->value('id'),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function role(string $key): static
    {
        return $this->state(fn () => ['role_id' => Role::where('key', $key)->value('id')]);
    }
}
