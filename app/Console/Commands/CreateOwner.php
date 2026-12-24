<?php

namespace App\Console\Commands;

use App\Http\Requests\StaffRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('shop:create-owner')]
#[Description('Create the shop owner’s account on a new installation')]
class CreateOwner extends Command
{
    public function handle(): int
    {
        $role = Role::where('key', Role::OWNER)->firstOrFail();

        if ($role->users()->exists()) {
            $this->error('This shop already has an owner account.');

            return self::FAILURE;
        }

        $check = fn (string $field, array $rules) => fn (string $value) => Validator::make([$field => $value], [$field => $rules])->errors()->first($field) ?: null;

        $name = text('Owner’s name', required: true, validate: $check('name', ['max:100']));
        $username = text('Username for signing in', default: 'owner', required: true, validate: $check('username', StaffRequest::usernameRules()));
        $password = password('Password (at least 8 characters)', required: true, validate: $check('password', StaffRequest::passwordRules()));

        User::create(['name' => $name, 'username' => $username, 'role_id' => $role->id, 'password' => $password]);

        $this->info("Done. Sign in as \"{$username}\".");

        return self::SUCCESS;
    }
}
