<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Priority;
use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetPriorityRequest extends FormRequest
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
            'priority' => ['required', 'string', Rule::enum(Priority::class)],
        ];
    }
}
