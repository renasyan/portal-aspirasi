<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;

class RecordFollowUpRequest extends FormRequest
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
        return [
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Catatan tindak lanjut wajib diisi.',
            'note.min' => 'Catatan tindak lanjut minimal 5 karakter.',
        ];
    }
}
