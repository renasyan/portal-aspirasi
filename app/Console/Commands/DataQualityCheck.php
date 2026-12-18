<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\DataQuality\AspirationQualityChecker;
use App\Services\DataQuality\SpreadsheetQualityChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Data quality report for the aspirations table, or for a spreadsheet given with --file.
 * Exits with failure when any error-level rule is violated, so it can guard imports or CI.
 */
#[Signature('aspirasi:data-quality {--file= : Periksa file spreadsheet (xlsx/csv) alih-alih database}')]
#[Description('Periksa kualitas data aspirasi terhadap aturan SOP/PRD')]
class DataQualityCheck extends Command
{
    public function handle(AspirationQualityChecker $database, SpreadsheetQualityChecker $sheet): int
    {
        $file = $this->option('file');

        if ($file !== null) {
            if (! is_file($file)) {
                $this->error(__('quality.command.file_missing', ['file' => $file]));

                return self::FAILURE;
            }
            $report = $sheet->check($file);
            $this->info(__('quality.command.title_sheet', ['file' => basename($file), 'count' => $report['total']]));
        } else {
            $report = $database->check();
            $this->info(__('quality.command.title_db', ['count' => $report['total']]));
        }

        $this->table(
            [__('quality.command.col_code'), __('quality.command.col_severity'), __('quality.command.col_rule'), __('quality.command.col_count'), __('quality.command.col_examples')],
            array_map(fn (array $r): array => [
                $r['code'],
                $r['count'] > 0 ? __('quality.severity.'.$r['severity']) : 'OK',
                $r['title'],
                $r['count'],
                implode(', ', $r['examples']),
            ], $report['results']),
        );

        $errors = count(array_filter($report['results'], fn (array $r): bool => $r['severity'] === 'error' && $r['count'] > 0));
        $warnings = count(array_filter($report['results'], fn (array $r): bool => $r['severity'] === 'warning' && $r['count'] > 0));

        $this->line(__('quality.command.summary', ['errors' => $errors, 'warnings' => $warnings, 'rules' => count($report['results'])]));

        if ($errors > 0) {
            $this->error(__('quality.command.fail'));

            return self::FAILURE;
        }

        $this->info(__('quality.command.ok'));

        return self::SUCCESS;
    }
}
