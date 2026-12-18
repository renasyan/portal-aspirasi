<?php

declare(strict_types=1);

namespace App\Exports;

use App\Models\Aspiration;
use App\Support\SlaStatus;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * CSV export of the filtered Admin Queue for Principal / PJ reporting.
 * Never includes submitter name or username (WV-14 privacy rule).
 */
final class QueueExport implements FromArray, WithCustomCsvSettings, WithHeadings
{
    /**
     * @param  Collection<int, array{aspiration: Aspiration, sla: SlaStatus}>  $items
     */
    public function __construct(
        private readonly Collection $items,
    ) {}

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Kode Tiket',
            'Tanggal Masuk',
            'Jenis',
            'Kategori',
            'Status',
            'Prioritas',
            'Tenggat SLA',
            'Ringkasan Aspirasi',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return ['delimiter' => ';', 'use_bom' => true];
    }

    /**
     * @return list<list<string>>
     */
    public function array(): array
    {
        $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

        return $this->items->map(function (array $row) use ($timezone): array {
            /** @var Aspiration $a */
            $a = $row['aspiration'];
            /** @var SlaStatus $sla */
            $sla = $row['sla'];

            $priority = $a->effectivePriority();
            $priorityLabel = $priority !== null ? __('admin.priority_'.$priority->value) : __('admin.priority_unset');
            $typeLabel = ($a->is_appreciation || $a->effectiveSentiment()?->value === 'positif')
                ? 'Apresiasi'
                : 'Keluhan & Saran';

            return [
                '#'.$a->ticket_code,
                $a->created_at?->timezone($timezone)->format('d/m/Y H:i') ?? '—',
                $typeLabel,
                $a->category?->name ?? '—',
                $a->status->label(),
                $priorityLabel,
                str_replace(' · ', ', ', $sla->label),
                Str::limit(preg_replace('/\s+/', ' ', (string) $a->memo) ?? '', 200),
            ];
        })->values()->all();
    }
}
