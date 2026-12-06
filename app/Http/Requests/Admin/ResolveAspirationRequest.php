<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class ResolveAspirationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->primaryRole() === Role::Pj;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('aspirasi.upload.max_kb', 3072);

        return [
            'evidence' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', "max:{$maxKb}"],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'evidence.required' => __('admin.err_evidence_required'),
            'evidence.mimes' => 'Format bukti penyelesaian harus JPG, PNG, atau PDF.',
            'evidence.max' => 'Ukuran bukti penyelesaian maksimal 3 MB.',
        ];
    }
}
