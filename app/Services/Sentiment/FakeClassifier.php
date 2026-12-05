<?php

declare(strict_types=1);

namespace App\Services\Sentiment;

use App\Contracts\SentimentClassifier;
use App\Enums\Priority;
use App\Enums\Sentiment;

class FakeClassifier implements SentimentClassifier
{
    public const MODEL_NAME = 'fake-classifier-v1';

    /** @var list<string> */
    private const NEGATIVE_KEYWORDS = ['rusak', 'mati', 'terganggu'];

    /** @var list<string> */
    private const POSITIVE_KEYWORDS = ['terima kasih', 'bagus'];

    public function classify(string $text, ?string $ticketCode = null): SentimentResult
    {
        $normalized = mb_strtolower($text, 'UTF-8');

        foreach (self::NEGATIVE_KEYWORDS as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return new SentimentResult(
                    sentiment: Sentiment::Negatif,
                    confidence: 0.90,
                    prioritySuggested: Priority::Tinggi,
                    model: self::MODEL_NAME,
                );
            }
        }

        foreach (self::POSITIVE_KEYWORDS as $keyword) {
            if (str_contains($normalized, $keyword)) {
                return new SentimentResult(
                    sentiment: Sentiment::Positif,
                    confidence: 0.88,
                    prioritySuggested: Priority::Rendah,
                    model: self::MODEL_NAME,
                );
            }
        }

        return new SentimentResult(
            sentiment: Sentiment::Netral,
            confidence: 0.75,
            prioritySuggested: Priority::Sedang,
            model: self::MODEL_NAME,
        );
    }
}
