<?php

declare(strict_types=1);

use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Services\Sentiment\FakeClassifier;

it('mengklasifikasikan teks negatif+tinggi, positif+rendah, dan netral+sedang secara deterministik', function (): void {
    $classifier = new FakeClassifier;

    $negatif = $classifier->classify('Switch jaringan di Lab RPL 2 mati sehingga praktikum terganggu.', 'ASP-2026-00001');
    expect($negatif->sentiment)->toBe(Sentiment::Negatif)
        ->and($negatif->prioritySuggested)->toBe(Priority::Tinggi)
        ->and($negatif->confidence)->toBeGreaterThan(0.5)
        ->and($negatif->model)->toBe(FakeClassifier::MODEL_NAME);

    $positif = $classifier->classify('Terima kasih atas perbaikan proyektor kelas, hasilnya sangat bagus.', 'ASP-2026-00002');
    expect($positif->sentiment)->toBe(Sentiment::Positif)
        ->and($positif->prioritySuggested)->toBe(Priority::Rendah);

    $netral = $classifier->classify('Mohon informasi jadwal pembagian rapor semester ganjil kelas XI.', 'ASP-2026-00003');
    expect($netral->sentiment)->toBe(Sentiment::Netral)
        ->and($netral->prioritySuggested)->toBe(Priority::Sedang);
});
