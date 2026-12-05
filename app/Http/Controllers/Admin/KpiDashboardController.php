<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\AspirationStatus;
use App\Enums\Priority;
use App\Enums\Sentiment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KpiFilterRequest;
use App\Models\Category;
use App\Queries\Kpi\KpiDashboard;
use Illuminate\View\View;

class KpiDashboardController extends Controller
{
    public function index(KpiFilterRequest $request, KpiDashboard $dashboard): View
    {
        return view('admin.kpi.index', [
            'kpi' => $dashboard->build($request->kpiFilter()),
            'query' => array_filter($request->validated(), fn (mixed $value): bool => $value !== null && $value !== ''),
            'activePeriod' => $request->activePeriod(),
            'periodLabel' => $request->periodLabel(),
            'monthOptions' => $request->monthOptions(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'sentiments' => Sentiment::cases(),
            'priorities' => Priority::cases(),
            'statuses' => AspirationStatus::cases(),
        ]);
    }
}
