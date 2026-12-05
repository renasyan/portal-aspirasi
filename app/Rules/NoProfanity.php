<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NoProfanity implements ValidationRule
{
    public function __construct(
        private readonly ?string $dictionaryPath = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        $terms = $this->loadTerms();
        if ($terms === []) {
            return;
        }

        $normalized = $this->normalize($value);

        foreach ($terms as $term) {
            $pattern = '/(?<!\p{L})'.preg_quote($term, '/').'(?!\p{L})/u';

            if (preg_match($pattern, $normalized) === 1) {
                $fail(__('portal.profanity_rejected'));

                return;
            }
        }
    }

    /**
     * @return list<string>
     */
    private function loadTerms(): array
    {
        $path = $this->dictionaryPath ?? (string) config('aspirasi.memo.profanity_list', resource_path('data/kata-terlarang.txt'));

        if ($path === '' || ! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (! is_array($lines)) {
            return [];
        }

        $terms = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }

            $normalized = $this->normalize($trimmed);
            if ($normalized !== '') {
                $terms[] = $normalized;
            }
        }

        return array_values(array_unique($terms));
    }

    private function normalize(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $deLeet = strtr($lower, [
            '4' => 'a',
            '1' => 'i',
            '0' => 'o',
            '3' => 'e',
        ]);

        return (string) preg_replace('/\s+/u', ' ', trim($deLeet));
    }
}
