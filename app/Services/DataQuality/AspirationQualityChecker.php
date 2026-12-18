<?php

declare(strict_types=1);

namespace App\Services\DataQuality;

use App\Enums\AspirationStatus;
use App\Models\Aspiration;
use Illuminate\Support\Collection;

/**
 * Checks the aspirations table against the domain rules in docs/agents/domain.md, so KPI numbers
 * and model evaluations are only computed from data that respects the process.
 *
 * Each result: code, severity (error = breaks a system rule, warning = needs a human look),
 * title, violation count, and a few example ticket codes.
 */
final class AspirationQualityChecker
{
    public const MAX_EXAMPLES = 5;

    /**
     * @return array{total: int, results: list<array{code: string, severity: string, title: string, count: int, examples: list<string>}>}
     */
    public function check(): array
    {
        $aspirations = Aspiration::query()
            ->with(['category:id,name,roles', 'user.roles'])
            ->withExists(['resolutionAttachments as has_resolution_evidence'])
            ->orderBy('id')
            ->get();

        $min = (int) config('aspirasi.memo.min_chars', 20);
        $max = (int) config('aspirasi.memo.max_chars', 2000);

        $duplicateIds = $aspirations
            ->groupBy(fn (Aspiration $a): string => $this->normalize($a->memo))
            ->filter(fn (Collection $group): bool => $group->count() > 1)
            ->flatten(1)
            ->pluck('id')
            ->flip();

        $rules = [
            ['DQ-01', 'error', fn (Aspiration $a): bool => ! $this->timelineInOrder($a)],
            ['DQ-02', 'error', fn (Aspiration $a): bool => ! $this->fieldsMatchStatus($a)],
            // Apresiasi (D-18) is acknowledged by PJ directly: no forwarding, no SLA, no evidence by design.
            ['DQ-03', 'error', fn (Aspiration $a): bool => ! $a->is_appreciation && $a->decided_at !== null && $a->forwarded_at === null],
            ['DQ-04', 'error', fn (Aspiration $a): bool => $a->status === AspirationStatus::Resolved && ! $a->is_appreciation && ! $a->has_resolution_evidence],
            ['DQ-05', 'error', fn (Aspiration $a): bool => ($role = $a->user?->primaryRole()) === null || ! $a->category?->supportsRole($role)],
            ['DQ-06', 'error', fn (Aspiration $a): bool => ($len = mb_strlen(trim((string) $a->memo))) < $min || $len > $max],
            ['DQ-07', 'warning', fn (Aspiration $a): bool => $duplicateIds->has($a->id)],
            ['DQ-08', 'error', fn (Aspiration $a): bool => $a->sentiment !== null && (
                $a->sentiment_model === null || $a->sentiment_confidence === null
                || $a->sentiment_confidence < 0 || $a->sentiment_confidence > 1
            )],
            ['DQ-09', 'error', fn (Aspiration $a): bool => $a->forwarded_at !== null && $a->priority === null],
            ['DQ-10', 'warning', fn (Aspiration $a): bool => $a->sentiment === null && $a->sentiment_corrected === null],
            ['DQ-11', 'error', fn (Aspiration $a): bool => $a->sla_due_at !== null && $a->decided_at !== null && $a->sla_due_at->lessThan($a->decided_at)],
        ];

        $results = array_map(function (array $rule) use ($aspirations, $min, $max): array {
            [$code, $severity, $violates] = $rule;
            $failing = $aspirations->filter($violates);

            return [
                'code' => $code,
                'severity' => $severity,
                'title' => __("quality.rules.{$code}", ['min' => $min, 'max' => $max]),
                'count' => $failing->count(),
                'examples' => $failing->take(self::MAX_EXAMPLES)->pluck('ticket_code')->values()->all(),
            ];
        }, $rules);

        return ['total' => $aspirations->count(), 'results' => $results];
    }

    private function timelineInOrder(Aspiration $a): bool
    {
        $moments = array_values(array_filter([$a->created_at, $a->forwarded_at, $a->decided_at, $a->resolved_at]));

        for ($i = 1; $i < count($moments); $i++) {
            if ($moments[$i]->lessThan($moments[$i - 1])) {
                return false;
            }
        }

        return true;
    }

    private function fieldsMatchStatus(Aspiration $a): bool
    {
        if ($a->is_appreciation && $a->status !== AspirationStatus::Resolved) {
            return false; // the flag is only valid on a resolved ticket
        }

        return match ($a->status) {
            AspirationStatus::Pending => $a->decided_at === null && $a->resolved_at === null && $a->rejection_reason === null,
            AspirationStatus::Approved, AspirationStatus::InProgress => $a->decided_at !== null && $a->sla_due_at !== null && $a->resolved_at === null,
            AspirationStatus::Resolved => $a->is_appreciation
                ? $a->decided_at !== null && $a->resolved_at !== null && $a->sla_due_at === null
                : $a->decided_at !== null && $a->sla_due_at !== null && $a->resolved_at !== null,
            AspirationStatus::Rejected => $a->decided_at !== null && $a->rejection_reason !== null && filled($a->rejection_note) && $a->resolved_at === null,
        };
    }

    private function normalize(?string $text): string
    {
        return (string) preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $text)));
    }
}
