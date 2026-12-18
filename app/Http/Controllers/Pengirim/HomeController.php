<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengirim;

use App\Enums\AspirationStatus;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $group = $request->string('status')->toString();
        $statusValues = AspirationStatus::valuesForSubmitterGroup($group);
        $activeGroup = $statusValues !== null ? $group : 'semua';

        $countsByStatus = Aspiration::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $groupCounts = [
            'menunggu' => (int) ($countsByStatus[AspirationStatus::Pending->value] ?? 0),
            'diproses' => (int) ($countsByStatus[AspirationStatus::Approved->value] ?? 0)
                + (int) ($countsByStatus[AspirationStatus::InProgress->value] ?? 0),
            'selesai' => (int) ($countsByStatus[AspirationStatus::Resolved->value] ?? 0)
                + (int) ($countsByStatus[AspirationStatus::Rejected->value] ?? 0),
        ];

        $totalCount = array_sum($groupCounts);

        $latestSchoolUpdate = Aspiration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
                AspirationStatus::Resolved->value,
                AspirationStatus::Rejected->value,
            ])
            ->with(['category:id,name', 'logs'])
            ->latest('updated_at')
            ->latest('id')
            ->first();

        $aspirations = Aspiration::query()
            ->where('user_id', $user->id)
            ->with(['category:id,name', 'logs'])
            ->when(
                $statusValues !== null,
                fn ($query) => $query->whereIn('status', $statusValues)
            )
            ->latest('created_at')
            ->latest('id')
            ->limit(6)
            ->get();

        return view('pengirim.home', [
            'aspirations' => $aspirations,
            'totalCount' => $totalCount,
            'groupCounts' => $groupCounts,
            'activeGroup' => $activeGroup,
            'latestSchoolUpdate' => $latestSchoolUpdate,
            'roleKey' => $user->primaryRole()?->value ?? 'siswa',
        ]);
    }
}
