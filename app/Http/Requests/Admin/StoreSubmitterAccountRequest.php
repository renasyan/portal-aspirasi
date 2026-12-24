<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use App\Support\SubmitterIdentifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSubmitterAccountRequest extends FormRequest
{
    /**
     * Error bag so the "Tambah akun" modal reopens with its own errors.
     */
    protected $errorBag = 'createAccount';

    public function authorize(): bool
    {
        return $this->user()?->hasRole(Role::Pj->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::in(Role::submitterValues())],
            'identifier' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'class_name' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'role' => 'peran',
            'identifier' => 'NISN/NIP',
            'name' => 'nama',
            'email' => 'email',
            'class_name' => 'kelas',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => __('accounts.create_email_taken'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim((string) $this->input('email', ''))),
        ]);
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $role = Role::tryFrom((string) $this->input('role'));
                if ($role === null || $validator->errors()->has('identifier')) {
                    return;
                }

                // In the form, a NISN must be typed in full (no silent zero padding).
                $raw = (string) preg_replace('/\s+/', '', (string) $this->input('identifier'));
                if ($role->usesNisn() && preg_match('/^\d{10}$/', $raw) !== 1) {
                    $validator->errors()->add('identifier', __('auth.validation_nisn_length'));

                    return;
                }

                $identifier = SubmitterIdentifier::normalize($role, $raw);
                if ($identifier['error'] !== null) {
                    $validator->errors()->add('identifier', $identifier['error']);

                    return;
                }

                if (User::query()->where('username', $role->usernameFor($identifier['value']))->exists()) {
                    $validator->errors()->add('identifier', __('accounts.create_identity_taken', ['label' => $role->identifierLabel()]));
                }
            },
        ];
    }

    public function role(): Role
    {
        return Role::from((string) $this->validated('role'));
    }

    public function username(): string
    {
        $raw = (string) preg_replace('/\s+/', '', (string) $this->validated('identifier'));

        return $this->role()->usernameFor((string) SubmitterIdentifier::normalize($this->role(), $raw)['value']);
    }
}
