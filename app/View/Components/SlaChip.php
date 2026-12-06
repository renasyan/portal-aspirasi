<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Models\Aspiration;
use App\Support\SlaStatus;
use Illuminate\View\Component;
use Illuminate\View\View;

class SlaChip extends Component
{
    public SlaStatus $sla;

    public function __construct(
        public Aspiration $aspiration,
        ?SlaStatus $sla = null,
    ) {
        $this->sla = $sla ?? SlaStatus::for($aspiration);
    }

    public function chipClasses(): string
    {
        return match ($this->sla->state) {
            'overdue', 'late' => 'border-[#fecdd3] bg-[#fff1f2] text-[#be123c]',
            'warning' => 'border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]',
            'ok', 'on_time' => 'border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]',
            default => 'border-slate-200 bg-slate-50 text-[#64748b]',
        };
    }

    public function render(): View
    {
        return view('components.sla-chip');
    }
}
