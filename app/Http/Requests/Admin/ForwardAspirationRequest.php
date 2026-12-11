<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\Sentiment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ForwardAspirationRequest extends FormRequest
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
            'priority' => ['nullable', 'string', Rule::enum(Priority::class)],
            'sentiment' => ['nullable', 'string', Rule::enum(Sentiment::class)],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ];
    }
}
