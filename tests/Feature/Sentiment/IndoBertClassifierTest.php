<?php

declare(strict_types=1);

use App\Contracts\SentimentClassifier;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Jobs\ClassifySentiment;
use App\Models\Aspiration;
use App\Services\Sentiment\IndoBertClassifier;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

const INDOBERT_URL = 'http://sentimen.test:8001/predict';

beforeEach(function (): void {
    config([
        'aspirasi.sentiment.driver' => 'indobert',
        'aspirasi.sentiment.indobert_url' => INDOBERT_URL,
        'aspirasi.sentiment.api_key' => 'kunci-rahasia',
        'aspirasi.sentiment.timeout_seconds' => 5,
    ]);
    Http::preventStrayRequests();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function indobertOk(array $overrides = []): array
{
    return array_merge([
        'version' => '1',
        'id' => 'ASP-2026-00042',
        'label' => 'negatif',
        'scores' => ['positif' => 0.04, 'netral' => 0.11, 'negatif' => 0.85],
        'urgency' => 'tinggi',
        'model' => 'indobert-base-p2-finetuned-aspirasi-v1',
    ], $overrides);
}

it('memakai IndoBertClassifier saat SENTIMENT_DRIVER=indobert', function (): void {
    expect(app(SentimentClassifier::class))->toBeInstanceOf(IndoBertClassifier::class);
});

it('mengirim request sesuai kontrak: versi, id tiket, memo, dan header X-Api-Key', function (): void {
    Http::fake([INDOBERT_URL => Http::response(indobertOk())]);

    app(SentimentClassifier::class)->classify('Switch di Lab RPL 2 mati bikin praktik terganggu.', 'ASP-2026-00042');

    Http::assertSent(fn (Request $request): bool => $request->url() === INDOBERT_URL
        && $request->method() === 'POST'
        && $request->hasHeader('X-Api-Key', 'kunci-rahasia')
        && $request->data() === [
            'version' => '1',
            'id' => 'ASP-2026-00042',
            'text' => 'Switch di Lab RPL 2 mati bikin praktik terganggu.',
        ]);
});

it('memetakan jawaban 200 menjadi label, skor tertinggi, saran urgensi, dan nama model', function (): void {
    Http::fake([INDOBERT_URL => Http::response(indobertOk())]);

    $result = app(SentimentClassifier::class)->classify('Switch di Lab RPL 2 mati bikin praktik terganggu.', 'ASP-2026-00042');

    expect($result->sentiment)->toBe(Sentiment::Negatif)
        ->and($result->confidence)->toBe(0.85)
        ->and($result->prioritySuggested)->toBe(Priority::Tinggi)
        ->and($result->model)->toBe('indobert-base-p2-finetuned-aspirasi-v1');
});

it('menerima urgency null dari layanan yang belum bisa menentukan urgensi', function (): void {
    Http::fake([INDOBERT_URL => Http::response(indobertOk(['label' => 'positif', 'scores' => ['positif' => 0.97, 'netral' => 0.02, 'negatif' => 0.01], 'urgency' => null]))]);

    $result = app(SentimentClassifier::class)->classify('Terima kasih, lab RPL sekarang nyaman sekali dipakai.', 'ASP-2026-00043');

    expect($result->sentiment)->toBe(Sentiment::Positif)
        ->and($result->confidence)->toBe(0.97)
        ->and($result->prioritySuggested)->toBeNull();
});

it('mengembalikan hasil kosong tanpa retry saat input ditolak (400) atau API key salah (401)', function (int $status): void {
    Http::fake([INDOBERT_URL => Http::response(['detail' => 'ditolak'], $status)]);

    $result = app(SentimentClassifier::class)->classify('Memo yang cukup panjang untuk dikirim ke layanan.', 'ASP-2026-00044');

    expect($result->sentiment)->toBeNull()
        ->and($result->confidence)->toBeNull()
        ->and($result->prioritySuggested)->toBeNull();
})->with([400, 401]);

it('melempar exception saat layanan error 5xx agar job mengulang', function (): void {
    Http::fake([INDOBERT_URL => Http::response(['detail' => 'error'], 503)]);

    app(SentimentClassifier::class)->classify('Memo yang cukup panjang untuk dikirim ke layanan.', 'ASP-2026-00045');
})->throws(RequestException::class);

it('melempar exception saat layanan tidak bisa dihubungi atau timeout', function (): void {
    Http::fake([INDOBERT_URL => fn () => throw new ConnectionException('Operation timed out after 5000 milliseconds')]);

    app(SentimentClassifier::class)->classify('Memo yang cukup panjang untuk dikirim ke layanan.', 'ASP-2026-00046');
})->throws(ConnectionException::class);

it('job ClassifySentiment menyimpan label IndoBERT ke aspirasi tanpa menimpa prioritas final PJ', function (): void {
    Http::fake([INDOBERT_URL => Http::response(indobertOk(['label' => 'netral', 'scores' => ['positif' => 0.1, 'netral' => 0.8, 'negatif' => 0.1], 'urgency' => 'sedang']))]);

    $aspiration = Aspiration::factory()->pending()->create([
        'memo' => 'Mohon info jadwal remedial bahasa Inggris semester ini kapan dilaksanakan.',
        'priority' => Priority::Rendah,
        'sentiment_corrected' => null,
    ]);

    (new ClassifySentiment($aspiration))->handle(app(SentimentClassifier::class));
    $aspiration->refresh();

    expect($aspiration->sentiment)->toBe(Sentiment::Netral)
        ->and($aspiration->sentiment_confidence)->toBe(0.8)
        ->and($aspiration->sentiment_model)->toBe('indobert-base-p2-finetuned-aspirasi-v1')
        ->and($aspiration->priority_suggested)->toBe(Priority::Sedang)
        ->and($aspiration->priority)->toBe(Priority::Rendah)
        ->and($aspiration->sentiment_corrected)->toBeNull();

    Http::assertSent(fn (Request $request): bool => $request['id'] === $aspiration->ticket_code);
});

it('aspirasi:sentiment-check berhasil saat /health menjawab ok', function (): void {
    Http::fake(['http://sentimen.test:8001/health' => Http::response(['status' => 'ok', 'model' => 'indobert-base-p2-finetuned-aspirasi-v1'])]);

    $this->artisan('aspirasi:sentiment-check')
        ->expectsOutputToContain('Layanan sentimen aktif. Model: indobert-base-p2-finetuned-aspirasi-v1')
        ->assertSuccessful();
});

it('aspirasi:sentiment-check gagal saat layanan mati', function (): void {
    Http::fake(['http://sentimen.test:8001/health' => fn () => throw new ConnectionException('Connection refused')]);

    $this->artisan('aspirasi:sentiment-check')
        ->expectsOutputToContain('tidak bisa dihubungi')
        ->assertFailed();
});

it('aspirasi:sentiment-check mengingatkan bila driver masih fake', function (): void {
    config(['aspirasi.sentiment.driver' => 'fake']);
    Http::fake(['http://sentimen.test:8001/health' => Http::response(['status' => 'ok', 'model' => 'm'])]);

    $this->artisan('aspirasi:sentiment-check')
        ->expectsOutputToContain('SENTIMENT_DRIVER belum "indobert"')
        ->assertSuccessful();
});
