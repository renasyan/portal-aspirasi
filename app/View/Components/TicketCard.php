<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Illuminate\View\Component;
use Illuminate\View\View;

class TicketCard extends Component
{
    public function __construct(
        public Aspiration $aspiration,
        public ?string $href = null,
        public ?string $summary = null,
    ) {}

    public function isoDate(): string
    {
        return $this->createdAt()->toDateString();
    }

    public function formattedDate(): string
    {
        return $this->createdAt()
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function updatedAtFormatted(): string
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');
        $latestTimestamp = $this->aspiration->relationLoaded('logs')
            ? ($this->aspiration->logs->last()?->created_at ?? $this->aspiration->updated_at ?? $this->aspiration->created_at)
            : ($this->aspiration->updated_at ?? $this->aspiration->created_at);

        return CarbonImmutable::parse($latestTimestamp)
            ->setTimezone($timezone)
            ->locale('id')
            ->translatedFormat('d M Y');
    }

    public function progressStage(): int
    {
        return match ($this->aspiration->status) {
            AspirationStatus::Pending => 1,
            AspirationStatus::Approved, AspirationStatus::InProgress => 2,
            AspirationStatus::Resolved => 3,
            AspirationStatus::Rejected => -1,
        };
    }

    public function headline(): string
    {
        return Str::limit(trim($this->aspiration->memo), 100);
    }

    public function metaLine(): string
    {
        $parts = array_filter([
            $this->aspiration->category?->name,
            $this->aspiration->location,
        ], fn (?string $value): bool => filled($value));

        return implode(' · ', $parts);
    }

    public function footerSummary(): string
    {
        if (filled($this->summary)) {
            return (string) $this->summary;
        }

        if ($this->aspiration->status === AspirationStatus::Rejected && filled($this->aspiration->rejection_note)) {
            return Str::limit((string) $this->aspiration->rejection_note, 110);
        }

        if ($this->aspiration->relationLoaded('logs')) {
            $latestLog = $this->aspiration->logs->last();
            $latestNote = $latestLog?->note;

            $isGenericSubmissionLog = $this->aspiration->status === AspirationStatus::Pending
                && $latestLog?->from_status === null
                && $latestLog?->to_status === AspirationStatus::Pending;

            if (filled($latestNote) && ! $isGenericSubmissionLog) {
                return Str::limit((string) $latestNote, 110);
            }
        }

        return __("portal.ticket_summary.{$this->aspiration->status->value}");
    }

    public function render(): View
    {
        return view('components.ticket-card');
    }

    private function createdAt(): CarbonImmutable
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

        return CarbonImmutable::parse($this->aspiration->created_at)->setTimezone($timezone);
    }
}
