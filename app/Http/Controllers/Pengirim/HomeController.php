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

        $totalCount = Aspiration::query()
            ->where('user_id', $user->id)
            ->count();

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
            'activeGroup' => $activeGroup,
        ]);
    }
}
