<?php

declare(strict_types=1);

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Enums\Sentiment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CorrectSentimentRequest extends FormRequest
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
            'sentiment' => ['required', 'string', Rule::enum(Sentiment::class)],
        ];
    }
}
