<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\RejectionReason;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RejectAspirationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->primaryRole() === Role::Ks;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxKb = (int) config('aspirasi.upload.max_kb', 3072);

        return [
            'rejection_reason' => ['required', 'string', Rule::enum(RejectionReason::class)],
            'rejection_note' => ['required', 'string', 'min:10', 'max:2000'],
            'rejection_letter' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', "max:{$maxKb}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required' => 'Alasan penolakan wajib dipilih.',
            'rejection_note.required' => 'Catatan penolakan wajib diisi.',
            'rejection_note.min' => 'Catatan penolakan minimal 10 karakter.',
            'rejection_letter.max' => 'Ukuran berkas surat maksimal 3 MB.',
            'rejection_letter.mimes' => 'Format surat harus JPG, PNG, atau PDF.',
        ];
    }
}
