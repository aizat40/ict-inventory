<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveManagedUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('view-super-admin-dashboard') === true;
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        if (is_string($email) && config('fortify.lowercase_usernames')) {
            $this->merge(['email' => mb_strtolower(trim($email))]);
        }
    }

    public function rules(): array
    {
        $target = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', function (string $attribute, string $email, Closure $fail) use ($target): void {
                $query = User::query();
                if (config('fortify.lowercase_usernames')) {
                    $query->whereRaw('LOWER(email) = ?', [$email]);
                } else {
                    $query->where('email', $email);
                }
                if ($target) {
                    $query->whereKeyNot($target->id);
                }
                if ($query->exists()) {
                    $fail('The email address is already in use.');
                }
            }],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'contractor_id' => ['exclude_unless:role,contractor_admin', 'required', 'integer'],
            'status' => ['required', Rule::in(['active', 'disabled'])],
            'confirm_super_admin' => [Rule::requiredIf($this->input('role') === 'super_admin' && $target?->role !== 'super_admin'), 'sometimes', 'accepted'],
            'password' => $target ? ['exclude'] : self::passwordRules(),
        ];
    }

    public static function passwordRules(): array
    {
        return ['bail', 'required', 'string', 'confirmed', function (string $attribute, string $value, Closure $fail): void {
            if (strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('The password must be at most 72 bytes and contain no null characters.');
            }
        }, Password::min(12)->mixedCase()->numbers()->symbols()];
    }
}
