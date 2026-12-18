<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\Role;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isNisn = in_array($this->input('account_type'), ['siswa', 'ortu'], true);

        return [
            'account_type' => ['required', 'in:'.implode(',', Role::submitterValues())],
            'identifier' => array_values(array_filter([
                'required',
                'string',
                'regex:/^\d+$/',
                $isNisn ? 'digits:10' : 'max:30',
            ])),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $isNisn = in_array($this->input('account_type'), ['siswa', 'ortu'], true);

        return [
            'identifier.required' => $isNisn ? __('auth.validation_nisn_required') : __('auth.validation_nip_required'),
            'identifier.regex' => $isNisn ? __('auth.validation_nisn_numeric') : __('auth.validation_nip_numeric'),
            'identifier.digits' => __('auth.validation_nisn_length'),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'identifier' => trim((string) $this->input('identifier', '')),
        ]);
    }

    public function role(): Role
    {
        return Role::from((string) $this->validated('account_type'));
    }

    public function username(): string
    {
        return $this->role()->usernameFor((string) $this->validated('identifier'));
    }
}
