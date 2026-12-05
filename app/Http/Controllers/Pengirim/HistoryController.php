<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengirim;

use App\Enums\AspirationStatus;
use App\Http\Controllers\Controller;
use App\Models\Aspiration;
use App\Models\Attachment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class HistoryController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $group = $request->string('status')->toString();
        $statusValues = AspirationStatus::valuesForSubmitterGroup($group);
        $activeGroup = $statusValues !== null ? $group : 'semua';
        $search = trim($request->string('q')->toString());

        $aspirations = Aspiration::query()
            ->where('user_id', $user->id)
            ->with(['category:id,name', 'logs'])
            ->when(
                $statusValues !== null,
                fn (Builder $query) => $query->whereIn('status', $statusValues)
            )
            ->when($search !== '', function (Builder $query) use ($search): void {
                $cleanSearch = ltrim($search, '#');
                $query->where(function (Builder $sub) use ($cleanSearch, $search): void {
                    $sub->whereLike('ticket_code', "%{$cleanSearch}%", caseSensitive: false)
                        ->orWhereLike('memo', "%{$search}%", caseSensitive: false)
                        ->orWhereLike('location', "%{$search}%", caseSensitive: false)
                        ->orWhereHas('category', fn (Builder $cat) => $cat->whereLike('name', "%{$search}%", caseSensitive: false));
                });
            })
            ->latest('created_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pengirim.riwayat.index', [
            'aspirations' => $aspirations,
            'activeGroup' => $activeGroup,
            'search' => $search,
        ]);
    }

    public function show(Aspiration $aspiration): View
    {
        Gate::authorize('view', $aspiration);

        $aspiration->load([
            'category:id,name',
            'decider:id,name',
            'logs.actor:id,name',
            'logs.actor.roles',
            'attachments',
        ]);

        return view('pengirim.riwayat.show', [
            'aspiration' => $aspiration,
            'submitterAttachments' => $aspiration->attachments->where('type', Attachment::TYPE_EVIDENCE_SUBMITTER)->values(),
            'resolutionAttachments' => $aspiration->attachments->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION)->values(),
            'rejectionLetters' => $aspiration->attachments->where('type', Attachment::TYPE_REJECTION_LETTER)->values(),
        ]);
    }
}
