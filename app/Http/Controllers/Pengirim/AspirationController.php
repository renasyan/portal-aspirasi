<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pengirim;

use App\Actions\Aspiration\SubmitAspiration;
use App\Enums\AspirationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pengirim\StoreAspirationRequest;
use App\Models\Aspiration;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class AspirationController extends Controller
{
    public function create(Request $request): View
    {
        $user = $request->user();
        $role = $user->primaryRole();
        abort_if($role === null || ! $role->isSubmitter(), 403);

        $categories = Category::query()
            ->active()
            ->forRole($role)
            ->orderBy('name')
            ->get(['id', 'name']);

        $activeAspirations = Aspiration::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [
                AspirationStatus::Pending->value,
                AspirationStatus::Approved->value,
                AspirationStatus::InProgress->value,
            ])
            ->latest('created_at')
            ->limit(5)
            ->get(['id', 'ticket_code', 'memo', 'status'])
            ->map(fn (Aspiration $item): array => [
                'ticket_code' => $item->ticket_code,
                'memo' => $item->memo,
                'status_label' => $item->status->submitterLabel(),
                'url' => Route::has('pengirim.history.show')
                    ? route('pengirim.history.show', $item)
                    : '#',
            ])
            ->values()
            ->all();

        return view('pengirim.form', [
            'categories' => $categories,
            'focusMemo' => $request->query('focus') === 'memo',
            'minChars' => (int) config('aspirasi.memo.min_chars', 20),
            'maxChars' => (int) config('aspirasi.memo.max_chars', 2000),
            'roleKey' => $role->value,
            'activeAspirations' => $activeAspirations,
        ]);
    }

    public function store(StoreAspirationRequest $request, SubmitAspiration $action): RedirectResponse
    {
        $aspiration = $action->handle(
            user: $request->user(),
            data: [
                'category_id' => $request->integer('category_id'),
                'memo' => $request->string('memo')->toString(),
                'location' => $request->input('location'),
            ],
            attachment: $request->file('attachment'),
        );

        $targetUrl = Route::has('pengirim.history.show')
            ? route('pengirim.history.show', $aspiration)
            : route('pengirim.home');

        return redirect($targetUrl)
            ->with('status', __('portal.aspiration_submitted_flash', [
                'ticket' => $aspiration->ticket_code,
            ]))
            ->with('aspiration_submitted_ticket', $aspiration->ticket_code);
    }
}
