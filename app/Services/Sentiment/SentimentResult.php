<?php

declare(strict_types=1);

namespace App\Services\Sentiment;

use App\Enums\Priority;
use App\Enums\Sentiment;

final readonly class SentimentResult
{
    public function __construct(
        public ?Sentiment $sentiment,
        public ?float $confidence,
        public ?Priority $prioritySuggested,
        public ?string $model,
    ) {}

    public static function empty(?string $model = null): self
    {
        return new self(
            sentiment: null,
            confidence: null,
            prioritySuggested: null,
            model: $model,
        );
    }
}
