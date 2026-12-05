<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ActivateAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('pj') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_ids' => ['required_without:scope', 'array'],
            'user_ids.*' => ['integer', 'exists:users,id'],
            'scope' => ['nullable', 'in:menunggu_aktivasi'],
        ];
    }
}
