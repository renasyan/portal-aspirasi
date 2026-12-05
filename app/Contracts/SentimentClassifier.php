<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Services\Sentiment\SentimentResult;

interface SentimentClassifier
{
    public function classify(string $text, ?string $ticketCode = null): SentimentResult;
}
