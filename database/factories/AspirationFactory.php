<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Sentiment;
use App\Models\Aspiration;
use App\Models\Attachment;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Aspiration>
 */
class AspirationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = (int) now()->setTimezone((string) config('aspirasi.timezone', 'Asia/Jakarta'))->year;
        $prefix = (string) config('aspirasi.ticket.prefix', 'ASP');

        return [
            'ticket_code' => sprintf('%s-%d-%05d', $prefix, $year, fake()->unique()->numberBetween(1, 99999)),
            'user_id' => User::factory()->siswa(),
            'category_id' => Category::factory(),
            'memo' => 'Mau belajar dengan nyaman di kelas, tapi proyektor sering mati sendiri sehingga KBM terganggu.',
            'location' => 'Ruang XII RPL 1',
            'status' => AspirationStatus::Pending,
            'sentiment' => null,
            'sentiment_confidence' => null,
            'sentiment_model' => null,
            'sentiment_corrected' => null,
            'priority_suggested' => null,
            'priority' => null,
            'forwarded_at' => null,
            'decided_at' => null,
            'decided_by' => null,
            'rejection_reason' => null,
            'rejection_note' => null,
            'sla_due_at' => null,
            'resolved_at' => null,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AspirationStatus::Pending,
            'forwarded_at' => null,
            'decided_at' => null,
            'decided_by' => null,
            'rejection_reason' => null,
            'rejection_note' => null,
            'sla_due_at' => null,
            'resolved_at' => null,
        ]);
    }

    public function forwarded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AspirationStatus::Pending,
            'sentiment' => Sentiment::Negatif,
            'sentiment_confidence' => 0.8900,
            'sentiment_model' => 'fake',
            'priority_suggested' => Priority::Sedang,
            'priority' => Priority::Sedang,
            'forwarded_at' => now(),
            'decided_at' => null,
            'decided_by' => null,
            'sla_due_at' => null,
            'resolved_at' => null,
        ]);
    }

    public function approved(): static
    {
        return $this->forwarded()->state(fn (array $attributes): array => [
            'status' => AspirationStatus::Approved,
            'decided_at' => now(),
            'decided_by' => User::factory()->ks(),
            'sla_due_at' => now()->addWeekdays(Priority::Sedang->defaultSlaDays()),
            'resolved_at' => null,
        ]);
    }

    public function inProgress(): static
    {
        return $this->approved()->state(fn (array $attributes): array => [
            'status' => AspirationStatus::InProgress,
        ]);
    }

    public function resolved(): static
    {
        return $this->inProgress()->state(fn (array $attributes): array => [
            'status' => AspirationStatus::Resolved,
            'resolved_at' => now(),
        ]);
    }

    public function rejected(?RejectionReason $reason = null): static
    {
        return $this->forwarded()->state(fn (array $attributes): array => [
            'status' => AspirationStatus::Rejected,
            'decided_at' => now(),
            'decided_by' => User::factory()->ks(),
            'rejection_reason' => $reason ?? RejectionReason::TidakRelevan,
            'rejection_note' => 'Aspirasi berada di luar cakupan layanan sekolah.',
            'sla_due_at' => null,
            'resolved_at' => null,
        ]);
    }

    public function tinggi(): static
    {
        return $this->state(fn (array $attributes): array => [
            'priority' => Priority::Tinggi,
        ]);
    }

    public function sedang(): static
    {
        return $this->state(fn (array $attributes): array => [
            'priority' => Priority::Sedang,
        ]);
    }

    public function rendah(): static
    {
        return $this->state(fn (array $attributes): array => [
            'priority' => Priority::Rendah,
        ]);
    }

    public function positif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sentiment' => Sentiment::Positif,
            'sentiment_confidence' => 0.9100,
            'sentiment_model' => 'fake',
        ]);
    }

    public function netral(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sentiment' => Sentiment::Netral,
            'sentiment_confidence' => 0.8500,
            'sentiment_model' => 'fake',
        ]);
    }

    public function negatif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'sentiment' => Sentiment::Negatif,
            'sentiment_confidence' => 0.9200,
            'sentiment_model' => 'fake',
        ]);
    }

    public function withResolutionEvidence(): static
    {
        return $this->afterCreating(function (Aspiration $aspiration): void {
            Attachment::factory()
                ->resolutionEvidence()
                ->for($aspiration)
                ->create();
        });
    }
}
