<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\SentimentClassifier;
use App\Services\Sentiment\FakeClassifier;
use App\Services\Sentiment\IndoBertClassifier;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SentimentClassifier::class, function (): SentimentClassifier {
            $driver = (string) config('aspirasi.sentiment.driver', 'fake');

            return match ($driver) {
                'fake' => new FakeClassifier,
                'indobert' => IndoBertClassifier::fromConfig(),
                default => throw new InvalidArgumentException("Driver sentimen tidak didukung: {$driver}"),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
