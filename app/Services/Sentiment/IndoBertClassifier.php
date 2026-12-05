<?php

declare(strict_types=1);

namespace App\Services\Sentiment;

use App\Contracts\SentimentClassifier;
use App\Enums\Priority;
use App\Enums\Sentiment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Calls the Python IndoBERT service owned by the EDM team (contract: docs/agents/sentiment-api.md, version "1").
 *
 * Error handling per the contract:
 * - 400 (invalid input) and 401 (wrong API key): return an empty result (label null), no retry.
 * - 5xx or timeout: throw, so the ClassifySentiment job retries (3×, backoff 30 s / 2 min / 10 min)
 *   and finally stores null via its failed() handler.
 */
class IndoBertClassifier implements SentimentClassifier
{
    public const CONTRACT_VERSION = '1';

    public function __construct(
        private readonly string $url,
        private readonly ?string $apiKey,
        private readonly int $timeoutSeconds = 5,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            url: (string) config('aspirasi.sentiment.indobert_url', 'http://127.0.0.1:8001/predict'),
            apiKey: config('aspirasi.sentiment.api_key'),
            timeoutSeconds: (int) config('aspirasi.sentiment.timeout_seconds', 5),
        );
    }

    /**
     * Base URL of the service, used for GET {base}/health (php artisan aspirasi:sentiment-check).
     */
    public function healthUrl(): string
    {
        $parts = parse_url($this->url);
        $base = ($parts['scheme'] ?? 'http').'://'.($parts['host'] ?? '127.0.0.1').(isset($parts['port']) ? ':'.$parts['port'] : '');

        return $base.'/health';
    }

    /**
     * @throws ConnectionException when the service cannot be reached or does not answer within the timeout
     * @throws RequestException when the service answers with a 5xx error
     */
    public function classify(string $text, ?string $ticketCode = null): SentimentResult
    {
        $response = Http::acceptJson()
            ->asJson()
            ->timeout($this->timeoutSeconds)
            ->withHeaders(['X-Api-Key' => (string) $this->apiKey])
            ->post($this->url, [
                'version' => self::CONTRACT_VERSION,
                'id' => $ticketCode ?? '',
                // Only the memo is sent: no name, NISN, or other personal data (contract).
                'text' => $text,
            ]);

        if ($response->status() === 400) {
            Log::warning('Layanan sentimen menolak input (400).', ['ticket_code' => $ticketCode, 'detail' => $response->json('detail')]);

            return SentimentResult::empty();
        }

        if ($response->status() === 401) {
            Log::error('API key layanan sentimen salah (401). Periksa SENTIMENT_API_KEY.', ['ticket_code' => $ticketCode]);

            return SentimentResult::empty();
        }

        // 5xx (and any other unexpected status) → exception → job retry.
        $response->throw();

        $scores = (array) $response->json('scores', []);

        return new SentimentResult(
            sentiment: Sentiment::tryFrom(strtolower((string) $response->json('label'))),
            confidence: $scores === [] ? null : round((float) max($scores), 4),
            prioritySuggested: Priority::tryFrom(strtolower((string) $response->json('urgency'))),
            model: $response->json('model') !== null ? (string) $response->json('model') : null,
        );
    }
}
