<?php

declare(strict_types=1);

return [
    'timezone' => 'Asia/Jakarta',

    'sla' => [
        // Respons awal (hari kerja): PJ meneruskan, KS memutuskan. Total <= 3.
        'forward_days' => 1,
        'decision_days' => 2,
        // Penyelesaian per prioritas (hari kerja) sejak Approved. Seed awal untuk tabel sla_policies.
        'resolution_days' => [
            'tinggi' => 3,
            'sedang' => 7,
            'rendah' => 14,
        ],
        // "Mendekati SLA" bila sisa hari kerja <= nilai ini.
        'warning_days' => 1,
        'working_days' => [1, 2, 3, 4, 5], // Senin–Jumat (ISO-8601), dikurangi tabel holidays
    ],

    'upload' => [
        'disk' => 'private',
        'signed_url_minutes' => 10,
        'max_kb' => 3072,
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
        'compress_image_width' => 1600,
    ],

    'memo' => [
        'min_chars' => 20,
        'max_chars' => 2000,
        'profanity_list' => resource_path('data/kata-terlarang.txt'),
    ],

    // Format: ASP-2026-00042 (urut reset tiap tahun)
    'ticket' => [
        'prefix' => 'ASP',
        'pad' => 5,
    ],

    'sentiment' => [
        // indobert | fake
        'driver' => env('SENTIMENT_DRIVER', 'fake'),
        'indobert_url' => env('SENTIMENT_INDOBERT_URL', 'http://127.0.0.1:8001/predict'),
        'api_key' => env('SENTIMENT_API_KEY'),
        'timeout_seconds' => 5,
        'retry_backoff_seconds' => [30, 120, 600],
    ],
];
