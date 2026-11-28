<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Aspiration;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $uuid = Str::uuid()->toString();

        return [
            'aspiration_id' => Aspiration::factory(),
            'type' => Attachment::TYPE_EVIDENCE_SUBMITTER,
            'disk' => (string) config('aspirasi.upload.disk', 'private'),
            'path' => "aspirasi/2026/ASP-2026-00001/{$uuid}.jpg",
            'original_name' => 'bukti.jpg',
            'mime' => 'image/jpeg',
            'size' => 120_000,
        ];
    }

    public function submitterEvidence(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => Attachment::TYPE_EVIDENCE_SUBMITTER,
            'original_name' => 'bukti-pengirim.jpg',
        ]);
    }

    public function resolutionEvidence(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => Attachment::TYPE_EVIDENCE_RESOLUTION,
            'original_name' => 'bukti-penyelesaian.jpg',
        ]);
    }

    public function rejectionLetter(): static
    {
        $uuid = Str::uuid()->toString();

        return $this->state(fn (array $attributes): array => [
            'type' => Attachment::TYPE_REJECTION_LETTER,
            'path' => "aspirasi/2026/ASP-2026-00001/{$uuid}.pdf",
            'original_name' => 'surat-penolakan.pdf',
            'mime' => 'application/pdf',
        ]);
    }
}
