<?php

namespace App\Http\Requests;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding or editing a staff account.
 */
class StaffRequest extends FormRequest
{
    /** @return list<mixed> */
    public static function usernameRules(?User $ignore = null): array
    {
        return ['string', 'regex:/^[a-z0-9._]{3,20}$/', Rule::unique('users', 'username')->ignore($ignore)];
    }

    /** bcrypt only reads the first 72 bytes of a password. @return list<string> */
    public static function passwordRules(): array
    {
        return ['string', 'min:8', 'max:72'];
    }

    public function authorize(): bool
    {
        $target = $this->route('user');

        // People can edit their own details here, but see the role rule below.
        return $target === null || $this->user()->is($target) || $this->user()->canManage($target);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            // Store mobile numbers one way: 0300 1234567.
            'phone' => preg_replace('/^(03\d{2})(\d{7})$/', '$1 $2', trim((string) $this->input('phone'))) ?: null,
        ]);
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', ...self::usernameRules($target)],
            'phone' => ['nullable', 'regex:/^03\d{2} \d{7}$/'],
            'role' => ['required', 'string', $this->roleRule($target)],
            'password' => $target ? ['prohibited'] : ['required', ...self::passwordRules()],
        ];
    }

    private function roleRule(?User $target): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($target) {
            // Nobody changes their own role, the owner included.
            if ($target && $this->user()->is($target)) {
                if ($value !== $target->role->key) {
                    $fail('You can’t change your own role.');
                }

                return;
            }

            $role = Role::where('key', $value)->first();

            if (! $role || $role->is_locked || ! $this->user()->role->covers($role)) {
                $fail('Choose a role you are allowed to give.');
            }
        };
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'username.regex' => 'Use 3 to 20 letters, numbers, dots or underscores.',
            'username.unique' => 'This username is already taken.',
            'phone.regex' => 'Use a mobile number like 0300 1234567.',
        ];
    }

    /**
     * The validated details as User attributes.
     *
     * @return array<string, mixed>
     */
    public function attributesForUser(): array
    {
        return [
            ...$this->safe()->only(['name', 'username', 'phone']),
            'role_id' => Role::where('key', $this->validated('role'))->value('id'),
        ];
    }
}
