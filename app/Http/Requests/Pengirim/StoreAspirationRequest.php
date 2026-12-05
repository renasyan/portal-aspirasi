<?php

declare(strict_types=1);

namespace App\Http\Requests\Pengirim;

use App\Models\Category;
use App\Rules\NoProfanity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAspirationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->primaryRole()?->isSubmitter() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $minChars = (int) config('aspirasi.memo.min_chars', 20);
        $maxChars = (int) config('aspirasi.memo.max_chars', 2000);
        $maxKb = (int) config('aspirasi.upload.max_kb', 3072);
        $mimes = implode(',', (array) config('aspirasi.upload.mimes', ['jpg', 'jpeg', 'png', 'pdf']));

        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'memo' => ['required', 'string', "min:{$minChars}", "max:{$maxChars}", new NoProfanity],
            'location' => ['nullable', 'string', 'max:150'],
            'attachment' => ['nullable', 'file', "mimes:{$mimes}", "max:{$maxKb}"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $minChars = (int) config('aspirasi.memo.min_chars', 20);
        $maxChars = (int) config('aspirasi.memo.max_chars', 2000);

        return [
            'category_id.required' => 'Jenis kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak ditemukan.',
            'memo.required' => 'Catatan keluhan wajib diisi.',
            'memo.min' => "Catatan keluhan minimal {$minChars} karakter.",
            'memo.max' => "Catatan keluhan maksimal {$maxChars} karakter.",
            'attachment.mimes' => 'Lampiran harus berupa berkas JPG, PNG, atau PDF.',
            'attachment.max' => 'Ukuran lampiran melebihi batas maksimal 3 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $categoryId = $this->integer('category_id');
            $role = $this->user()?->primaryRole();

            if ($categoryId <= 0 || $role === null) {
                return;
            }

            $category = Category::query()->find($categoryId);
            if ($category === null || ! $category->is_active || ! $category->supportsRole($role)) {
                $validator->errors()->add('category_id', 'Kategori tidak tersedia untuk peran Anda.');
            }
        });
    }
}
