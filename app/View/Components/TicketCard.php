<?php

declare(strict_types=1);

namespace App\View\Components;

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

    public function headline(): string
    {
        return Str::limit(trim($this->aspiration->memo), 96);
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

        if ($this->aspiration->relationLoaded('logs')) {
            $latestNote = $this->aspiration->logs->last()?->note;

            if (filled($latestNote)) {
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
