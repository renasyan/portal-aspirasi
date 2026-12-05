<?php

declare(strict_types=1);

use App\Actions\Aspiration\SubmitAspiration;
use App\Contracts\SentimentClassifier;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Jobs\ClassifySentiment;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\User;
use App\Services\Sentiment\FakeClassifier;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

it('memasukkan job ClassifySentiment ke antrean saat aspirasi dikirim', function (): void {
    Queue::fake();
    Notification::fake();

    $siswa = User::factory()->siswa()->create();
    $category = Category::factory()->create();

    $aspiration = app(SubmitAspiration::class)->handle($siswa, [
        'category_id' => $category->id,
        'memo' => 'AC ruang kelas XI RPL 1 mati sejak pagi bikin terganggu.',
    ]);

    Queue::assertPushed(ClassifySentiment::class, function (ClassifySentiment $job) use ($aspiration): bool {
        return $job->aspiration->is($aspiration)
            && $job->tries === 3
            && $job->backoff() === [30, 120, 600];
    });
});

it('mengisi sentiment, confidence, model, dan priority_suggested tanpa menimpa prioritas final PJ', function (): void {
    $aspiration = Aspiration::factory()->pending()->create([
        'memo' => 'Kabel jaringan di Lab RPL 2 rusak dan praktikum terganggu.',
        'sentiment' => null,
        'sentiment_confidence' => null,
        'sentiment_model' => null,
        'sentiment_corrected' => null,
        'priority_suggested' => null,
        'priority' => Priority::Sedang,
    ]);

    (new ClassifySentiment($aspiration))->handle(app(SentimentClassifier::class));

    $aspiration->refresh();

    expect($aspiration->sentiment)->toBe(Sentiment::Negatif)
        ->and($aspiration->priority_suggested)->toBe(Priority::Tinggi)
        ->and($aspiration->sentiment_confidence)->toBe(0.9)
        ->and($aspiration->sentiment_model)->toBe(FakeClassifier::MODEL_NAME)
        ->and($aspiration->priority)->toBe(Priority::Sedang)
        ->and($aspiration->sentiment_corrected)->toBeNull();
});

it('menetapkan sentimen dan saran prioritas menjadi null secara aman saat job gagal total', function (): void {
    $aspiration = Aspiration::factory()->pending()->create([
        'sentiment' => Sentiment::Negatif,
        'sentiment_confidence' => 0.85,
        'sentiment_model' => 'old',
        'priority_suggested' => Priority::Tinggi,
    ]);

    $job = new ClassifySentiment($aspiration);
    $job->failed(new RuntimeException('Layanan sentimen tidak merespons'));

    $aspiration->refresh();

    expect($aspiration->sentiment)->toBeNull()
        ->and($aspiration->sentiment_confidence)->toBeNull()
        ->and($aspiration->sentiment_model)->toBeNull()
        ->and($aspiration->priority_suggested)->toBeNull();
});
