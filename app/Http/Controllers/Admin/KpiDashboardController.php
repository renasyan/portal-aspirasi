<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Exports\KpiDashboardExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KpiFilterRequest;
use App\Models\Category;
use App\Queries\Kpi\KpiDashboard;
use App\Queries\Kpi\KpiFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KpiDashboardController extends Controller
{
    public function index(KpiFilterRequest $request, KpiDashboard $dashboard): View
    {
        return view('admin.kpi.index', [
            'kpi' => $dashboard->build($request->kpiFilter()),
            'query' => $this->query($request),
            'activePeriod' => $request->activePeriod(),
            'periodLabel' => $request->periodLabel(),
            'monthOptions' => $request->monthOptions(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'sentiments' => Sentiment::cases(),
            'priorities' => Priority::cases(),
            'statuses' => AspirationStatus::cases(),
        ]);
    }

    public function exportPdf(KpiFilterRequest $request, KpiDashboard $dashboard): Response
    {
        $filter = $request->kpiFilter();

        return Pdf::loadView('admin.kpi.pdf', [
            'kpi' => $dashboard->build($filter),
            'period' => $request->periodRangeLabel($filter),
            'filters' => $request->activeFilterLabels(),
            'generatedAt' => $this->generatedAt(),
            'generatedBy' => $request->user()->primaryRole() === Role::Ks ? __('portal.role_ks') : __('portal.role_pj'),
        ])
            ->setPaper('a4')
            ->download($this->fileName($filter, 'pdf'));
    }

    public function exportCsv(KpiFilterRequest $request, KpiDashboard $dashboard): BinaryFileResponse
    {
        $filter = $request->kpiFilter();

        return Excel::download(
            new KpiDashboardExport(
                $dashboard->build($filter),
                $request->periodRangeLabel($filter),
                $request->activeFilterLabels(),
                $this->generatedAt(),
            ),
            $this->fileName($filter, 'csv'),
            ExcelWriter::CSV,
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    /**
     * Active query string without empty values, reused for links and the export buttons.
     *
     * @return array<string, mixed>
     */
    private function query(KpiFilterRequest $request): array
    {
        return array_filter($request->validated(), fn (mixed $value): bool => $value !== null && $value !== '');
    }

    private function fileName(KpiFilter $filter, string $extension): string
    {
        return sprintf('dashboard-kpi_%s_%s.%s', $filter->from->toDateString(), $filter->to->toDateString(), $extension);
    }

    private function generatedAt(): string
    {
        $now = now()->setTimezone((string) config('aspirasi.timezone', 'Asia/Jakarta'));

        return $now->day.' '.__('kpi.months_short')[$now->month].' '.$now->format('Y, H.i').' WIB';
    }
}
