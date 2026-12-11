<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Contracts\SentimentClassifier;
use App\Models\Aspiration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ClassifySentiment implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly Aspiration $aspiration,
    ) {}

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return array_map(
            'intval',
            (array) config('aspirasi.sentiment.retry_backoff_seconds', [30, 120, 600])
        );
    }

    public function handle(SentimentClassifier $classifier): void
    {
        $aspiration = Aspiration::query()->find($this->aspiration->id);
        if ($aspiration === null) {
            return;
        }

        $result = $classifier->classify($aspiration->memo, $aspiration->ticket_code);

        $aspiration->forceFill([
            'sentiment' => $result->sentiment,
            'sentiment_confidence' => $result->confidence,
            'sentiment_model' => $result->model,
            'priority_suggested' => $result->prioritySuggested,
        ])->save();
    }

    public function failed(?Throwable $exception): void
    {
        Log::warning('Klasifikasi sentimen gagal setelah seluruh percobaan.', [
            'ticket_code' => $this->aspiration->ticket_code,
            'error' => $exception?->getMessage(),
        ]);

        Aspiration::query()
            ->whereKey($this->aspiration->id)
            ->update([
                'sentiment' => null,
                'sentiment_confidence' => null,
                'sentiment_model' => null,
                'priority_suggested' => null,
            ]);
    }
}
