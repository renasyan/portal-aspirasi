<?php

declare(strict_types=1);

namespace App\Services\DataQuality;

use App\Enums\AspirationStatus;
use App\Enums\Role;
use App\Models\Category;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

/**
 * Checks an aspiration spreadsheet (xlsx/csv), such as sample data, before it is imported or used
 * to evaluate the sentiment model. Column names are matched loosely (Indonesian or English).
 */
final class SpreadsheetQualityChecker
{
    /** @var array<string, list<string>> */
    private const COLUMNS = [
        'code' => ['aspiration_id', 'kode', 'kode_tiket', 'ticket_code', 'id'],
        'role' => ['peran', 'role'],
        'category' => ['kategori', 'category'],
        'priority' => ['prioritas', 'priority'],
        'text' => ['isi', 'isi_aspirasi', 'memo', 'text', 'teks', 'aspirasi'],
        'submitted' => ['submitted_at', 'tanggal_kirim', 'created_at', 'dikirim'],
        'closed' => ['closed_at', 'tanggal_selesai', 'resolved_at'],
        'status' => ['status'],
        'evidence' => ['punya_bukti', 'lampiran_bukti', 'bukti', 'has_evidence'],
        'sentiment' => ['label_sentimen', 'sentimen', 'label', 'sentiment'],
    ];

    // Status is optional: raw submissions (before any processing) have no status yet.
    private const REQUIRED = ['role', 'category', 'text'];

    /**
     * Recognised role spellings (lowercased, trimmed), including common synonyms in raw data.
     *
     * @var array<string, Role>
     */
    private const ROLES = [
        'siswa' => Role::Siswa, 'siswi' => Role::Siswa, 'murid' => Role::Siswa,
        'orang tua' => Role::Ortu, 'orangtua' => Role::Ortu, 'ortu' => Role::Ortu, 'wali murid' => Role::Ortu, 'wali' => Role::Ortu,
        'guru' => Role::Guru, 'pengajar' => Role::Guru,
    ];

    /** Standard spellings; anything else that is still recognised is reported as non-standard (XL-14). */
    private const STANDARD_ROLES = ['Siswa', 'Orang tua', 'Guru'];

    /** @var array<string, AspirationStatus> */
    private const STATUSES = [
        // KPI terms from domain.md are accepted too: "Menunggu verifikasi" = Pending, "Sedang ditindaklanjuti" = in progress.
        'diterima' => AspirationStatus::Pending, 'menunggu' => AspirationStatus::Pending, 'pending' => AspirationStatus::Pending,
        'menunggu verifikasi' => AspirationStatus::Pending, 'sedang direview' => AspirationStatus::Pending,
        'sedang dieksekusi' => AspirationStatus::InProgress, 'sedang ditindaklanjuti' => AspirationStatus::InProgress,
        'disetujui' => AspirationStatus::Approved, 'approved' => AspirationStatus::Approved,
        'ditolak' => AspirationStatus::Rejected, 'rejected' => AspirationStatus::Rejected,
        'diproses' => AspirationStatus::InProgress, 'sedang diproses' => AspirationStatus::InProgress, 'in_progress' => AspirationStatus::InProgress,
        'selesai' => AspirationStatus::Resolved, 'selesai dieksekusi' => AspirationStatus::Resolved, 'resolved' => AspirationStatus::Resolved,
    ];

    /**
     * @return array{total: int, missing_columns: list<string>, results: list<array{code: string, severity: string, title: string, count: int, examples: list<string>}>}
     */
    public function check(string $path): array
    {
        $sheet = IOFactory::load($path)->getSheet(0);
        $rows = $sheet->toArray(null, true, false, false);
        $header = array_map(fn (mixed $h): string => mb_strtolower(trim((string) $h)), array_shift($rows) ?? []);
        $rows = array_values(array_filter($rows, fn (array $r): bool => implode('', array_map('strval', $r)) !== ''));

        $index = [];
        foreach (self::COLUMNS as $key => $aliases) {
            foreach ($aliases as $alias) {
                if (($pos = array_search($alias, $header, true)) !== false) {
                    $index[$key] = $pos;
                    break;
                }
            }
        }

        $missing = array_values(array_diff(self::REQUIRED, array_keys($index)));
        $get = fn (array $row, string $key): mixed => isset($index[$key]) ? ($row[$index[$key]] ?? null) : null;
        $label = fn (array $row, int $i): string => (string) ($get($row, 'code') ?? 'baris '.($i + 2));

        $categories = Category::query()->get()->keyBy(fn (Category $c): string => mb_strtolower($c->name));
        $min = (int) config('aspirasi.memo.min_chars', 20);
        $max = (int) config('aspirasi.memo.max_chars', 2000);

        $texts = array_map(fn (array $r): string => (string) preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $get($r, 'text')))), $rows);
        $textCounts = array_count_values(array_filter($texts));

        $statusOf = fn (array $row): ?AspirationStatus => self::STATUSES[mb_strtolower(trim((string) $get($row, 'status')))] ?? null;
        $roleOf = fn (array $row): ?Role => self::ROLES[mb_strtolower(trim((string) $get($row, 'role')))] ?? null;
        $categoryOf = fn (array $row): ?Category => $categories[mb_strtolower(trim((string) $get($row, 'category')))] ?? null;

        $rules = [
            ['XL-02', 'error', 'role', fn (array $r): bool => $roleOf($r) === null],
            ['XL-14', 'warning', 'role', fn (array $r): bool => $roleOf($r) !== null && ! in_array((string) $get($r, 'role'), self::STANDARD_ROLES, true)],
            ['XL-03', 'error', 'category', fn (array $r): bool => $categoryOf($r) === null],
            ['XL-04', 'error', 'category', fn (array $r): bool => $roleOf($r) !== null && $categoryOf($r) !== null && ! $categoryOf($r)->supportsRole($roleOf($r))],
            ['XL-05', 'error', 'status', fn (array $r): bool => $statusOf($r) === null],
            ['XL-06', 'error', 'evidence', fn (array $r): bool => $statusOf($r) === AspirationStatus::Resolved && ! $this->truthy($get($r, 'evidence'))],
            ['XL-07', 'error', 'text', fn (array $r): bool => ($len = mb_strlen(trim((string) $get($r, 'text')))) < $min || $len > $max],
            ['XL-08', 'warning', 'text', fn (array $r, int $i): bool => $texts[$i] !== '' && ($textCounts[$texts[$i]] ?? 0) > 1],
            ['XL-09', 'error', 'closed', fn (array $r): bool => ($from = $this->date($get($r, 'submitted'))) !== null
                && ($to = $this->date($get($r, 'closed'))) !== null && $to->lessThan($from)],
            ['XL-10', 'error', 'priority', fn (array $r): bool => filled($get($r, 'priority'))
                && ! in_array(mb_strtolower(trim((string) $get($r, 'priority'))), ['tinggi', 'sedang', 'rendah'], true)],
            ['XL-11', 'error', 'sentiment', fn (array $r): bool => filled($get($r, 'sentiment'))
                && ! in_array(mb_strtolower(trim((string) $get($r, 'sentiment'))), ['positif', 'netral', 'negatif'], true)],
        ];

        $results = [[
            'code' => 'XL-01', 'severity' => 'error', 'title' => __('quality.sheet_rules.XL-01'),
            'count' => count($missing), 'examples' => $missing,
        ]];

        foreach ($rules as [$code, $severity, $column, $violates]) {
            $failing = [];
            if (isset($index[$column])) {
                foreach ($rows as $i => $row) {
                    if ($violates($row, $i)) {
                        $failing[] = $label($row, $i);
                    }
                }
            }
            $results[] = [
                'code' => $code, 'severity' => $severity,
                'title' => __("quality.sheet_rules.{$code}", ['min' => $min, 'max' => $max]),
                'count' => count($failing), 'examples' => array_slice($failing, 0, AspirationQualityChecker::MAX_EXAMPLES),
            ];
        }

        // XL-15: the same text labelled differently makes the label set unreliable for training or evaluation.
        $conflicting = [];
        if (isset($index['sentiment'])) {
            $labelsByText = [];
            foreach ($rows as $i => $row) {
                if ($texts[$i] !== '' && filled($get($row, 'sentiment'))) {
                    $labelsByText[$texts[$i]][mb_strtolower(trim((string) $get($row, 'sentiment')))][] = $label($row, $i);
                }
            }
            foreach ($labelsByText as $byLabel) {
                if (count($byLabel) > 1) {
                    array_push($conflicting, ...array_merge(...array_values($byLabel)));
                }
            }
        }
        $results[] = [
            'code' => 'XL-15', 'severity' => 'error', 'title' => __('quality.sheet_rules.XL-15'),
            'count' => count($conflicting), 'examples' => array_slice($conflicting, 0, AspirationQualityChecker::MAX_EXAMPLES),
        ];

        $results[] = [
            'code' => 'XL-12', 'severity' => 'warning', 'title' => __('quality.sheet_rules.XL-12'),
            'count' => isset($index['sentiment']) ? 0 : 1, 'examples' => [],
        ];

        $present = array_unique(array_filter(array_map(fn (array $r): ?string => $statusOf($r)?->value, $rows)));
        $absent = array_values(array_filter(AspirationStatus::cases(), fn (AspirationStatus $s): bool => ! in_array($s->value, $present, true)));
        $results[] = [
            'code' => 'XL-13', 'severity' => 'warning', 'title' => __('quality.sheet_rules.XL-13'),
            'count' => isset($index['status']) ? count($absent) : 0,
            'examples' => isset($index['status']) ? array_map(fn (AspirationStatus $s): string => $s->label(), $absent) : [],
        ];

        return ['total' => count($rows), 'missing_columns' => $missing, 'results' => $results];
    }

    private function truthy(mixed $value): bool
    {
        return in_array(mb_strtolower(trim((string) $value)), ['1', 'ya', 'y', 'true', 'yes', 'ada'], true);
    }

    private function date(mixed $value): ?CarbonImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            return is_numeric($value)
                ? CarbonImmutable::instance(ExcelDate::excelToDateTimeObject((float) $value))
                : CarbonImmutable::parse((string) $value);
        } catch (Throwable) {
            return null;
        }
    }
}
