<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Sentiment\IndoBertClassifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Checks that the IndoBERT sentiment service is reachable: GET {base}/health (docs/agents/sentiment-api.md).
 */
#[Signature('aspirasi:sentiment-check')]
#[Description('Cek apakah layanan sentimen IndoBERT bisa dihubungi')]
class SentimentCheck extends Command
{
    public function handle(): int
    {
        $classifier = IndoBertClassifier::fromConfig();
        $url = $classifier->healthUrl();
        $driver = (string) config('aspirasi.sentiment.driver', 'fake');

        $this->line("Driver aktif   : {$driver}");
        $this->line("Endpoint health: {$url}");

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('aspirasi.sentiment.timeout_seconds', 5))
                ->get($url);
        } catch (ConnectionException $e) {
            $this->error('✖ Layanan sentimen tidak bisa dihubungi: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! $response->successful() || $response->json('status') !== 'ok') {
            $this->error("✖ Layanan sentimen menjawab tidak normal (HTTP {$response->status()}).");

            return self::FAILURE;
        }

        $this->info('✔ Layanan sentimen aktif. Model: '.$response->json('model', '-'));

        if ($driver !== 'indobert') {
            $this->warn('Catatan: SENTIMENT_DRIVER belum "indobert", jadi aspirasi baru belum dilabeli oleh layanan ini.');
        }

        if (blank(config('aspirasi.sentiment.api_key'))) {
            $this->warn('Catatan: SENTIMENT_API_KEY kosong. Isi dengan kunci yang sama seperti di layanan Python.');
        }

        return self::SUCCESS;
    }
}
