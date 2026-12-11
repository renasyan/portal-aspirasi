<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Enums\AspirationStatus;
use Illuminate\View\Component;
use Illuminate\View\View;

class StatusBadge extends Component
{
    public AspirationStatus $aspirationStatus;

    public function __construct(AspirationStatus|string $status)
    {
        $this->aspirationStatus = $status instanceof AspirationStatus
            ? $status
            : AspirationStatus::from($status);
    }

    /** Operational SOP 7.1 label shared across submitter and admin views (DECISIONS D-10). */
    public function label(): string
    {
        return $this->aspirationStatus->label();
    }

    /** Figma 344:2 color tokens mapped to the 5 ticket statuses. */
    public function badgeClasses(): string
    {
        return match ($this->aspirationStatus) {
            AspirationStatus::Pending => 'bg-[#f1f5f9] border-[#e2e8f0] text-[#334155]',
            AspirationStatus::Approved => 'bg-[#f0f9ff] border-[#bae6fd] text-[#075985]',
            AspirationStatus::InProgress => 'bg-[#fff7ed] border-[#fed7aa] text-[#9a3412]',
            AspirationStatus::Resolved => 'bg-[#ecfdf5] border-[#a7f3d0] text-[#065f46]',
            AspirationStatus::Rejected => 'bg-[#fff1f2] border-[#fecdd3] text-[#9f1239]',
        };
    }

    public function render(): View
    {
        return view('components.status-badge');
    }
}
