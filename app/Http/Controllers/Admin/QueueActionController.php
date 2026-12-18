<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Aspiration\AcknowledgeAppreciation;
use App\Actions\Aspiration\SetPriority;
use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Exports\QueueExport;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QueueActionController extends Controller
{
    public function bulk(
        Request $request,
        SetPriority $setPriority,
        AcknowledgeAppreciation $acknowledgeAppreciation,
    ): RedirectResponse {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:aspirations,id'],
            'action' => ['required', 'string', Rule::in(['priority', 'appreciate'])],
            'priority' => ['nullable', 'string', Rule::in(array_map(fn (Priority $p): string => $p->value, Priority::cases()))],
        ]);

        $aspirations = Aspiration::query()
            ->whereIn('id', $validated['ids'])
            ->get();

        $actor = $request->user();
        $processed = 0;

        if ($validated['action'] === 'priority' && ! empty($validated['priority']) && $actor->primaryRole() === Role::Pj) {
            $priority = Priority::from((string) $validated['priority']);

            foreach ($aspirations as $aspiration) {
                if ($aspiration->status === AspirationStatus::Pending) {
                    $setPriority->handle($actor, $aspiration, $priority);
                    $processed++;
                }
            }
        } elseif ($validated['action'] === 'appreciate' && $actor->primaryRole() === Role::Pj) {
            foreach ($aspirations as $aspiration) {
                if (
                    $aspiration->status === AspirationStatus::Pending
                    && ! $aspiration->isForwarded()
                    && $aspiration->effectiveSentiment() === Sentiment::Positif
                ) {
                    $acknowledgeAppreciation->handle(
                        $actor,
                        $aspiration,
                        __('admin.appreciation_note_default'),
                    );
                    $processed++;
                }
            }
        }

        return back()->with('status', "{$processed} aspirasi berhasil diperbarui.");
    }

    public function export(Request $request, QueueController $queueController): BinaryFileResponse
    {
        $evaluated = $queueController->buildEvaluatedCollection($request);
        $timestamp = now()
            ->timezone((string) config('aspirasi.timezone', 'Asia/Jakarta'))
            ->format('Ymd-Hi');

        return Excel::download(
            new QueueExport($evaluated),
            "antrean-aspirasi-{$timestamp}.csv",
            ExcelFormat::CSV,
        );
    }
}
