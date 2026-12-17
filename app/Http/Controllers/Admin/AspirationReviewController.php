<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\Aspiration\AcknowledgeAppreciation;
use App\Actions\Aspiration\ApproveAspiration;
use App\Actions\Aspiration\CorrectCategory;
use App\Actions\Aspiration\CorrectSentiment;
use App\Actions\Aspiration\ForwardToPrincipal;
use App\Actions\Aspiration\RecordFollowUp;
use App\Actions\Aspiration\RejectAspiration;
use App\Actions\Aspiration\ResolveWithEvidence;
use App\Actions\Aspiration\SetPriority;
use App\Enums\Priority;
use App\Enums\RejectionReason;
use App\Enums\Role;
use App\Enums\Sentiment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AcknowledgeAppreciationRequest;
use App\Http\Requests\Admin\ApproveAspirationRequest;
use App\Http\Requests\Admin\CorrectCategoryRequest;
use App\Http\Requests\Admin\CorrectSentimentRequest;
use App\Http\Requests\Admin\ForwardAspirationRequest;
use App\Http\Requests\Admin\RecordFollowUpRequest;
use App\Http\Requests\Admin\RejectAspirationRequest;
use App\Http\Requests\Admin\ResolveAspirationRequest;
use App\Http\Requests\Admin\SetPriorityRequest;
use App\Models\Aspiration;
use App\Models\Category;
use App\Models\SlaPolicy;
use App\Support\SlaStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AspirationReviewController extends Controller
{
    public function show(Request $request, Aspiration $aspiration): View
    {
        Gate::authorize('view', $aspiration);

        $aspiration->load([
            'user.roles',
            'category',
            'decider',
            'attachments',
            'logs.actor.roles',
        ]);

        $submitterRole = $aspiration->user?->primaryRole();
        $allowedCategories = Category::query()
            ->active()
            ->when($submitterRole !== null, fn ($q) => $q->forRole($submitterRole))
            ->orderBy('name')
            ->get();

        return view('admin.antrean.show', [
            'aspiration' => $aspiration,
            'sla' => SlaStatus::for($aspiration),
            'isPj' => $request->user()?->primaryRole() === Role::Pj,
            'isKs' => $request->user()?->primaryRole() === Role::Ks,
            'allowedCategories' => $allowedCategories,
            'slaDays' => [
                'tinggi' => SlaPolicy::daysFor(Priority::Tinggi),
                'sedang' => SlaPolicy::daysFor(Priority::Sedang),
                'rendah' => SlaPolicy::daysFor(Priority::Rendah),
            ],
        ]);
    }

    public function correctSentiment(
        CorrectSentimentRequest $request,
        Aspiration $aspiration,
        CorrectSentiment $action,
    ): RedirectResponse {
        Gate::authorize('reviewByPj', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            Sentiment::from((string) $request->validated('sentiment')),
        );

        return back()->with('status', __('admin.flash_sentiment_corrected'));
    }

    public function correctCategory(
        CorrectCategoryRequest $request,
        Aspiration $aspiration,
        CorrectCategory $action,
    ): RedirectResponse {
        Gate::authorize('reviewByPj', $aspiration);

        $category = Category::query()->findOrFail((int) $request->validated('category_id'));
        $action->handle($request->user(), $aspiration, $category);

        return back()->with('status', __('admin.flash_category_corrected'));
    }

    public function setPriority(
        SetPriorityRequest $request,
        Aspiration $aspiration,
        SetPriority $action,
    ): RedirectResponse {
        Gate::authorize('reviewByPj', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            Priority::from((string) $request->validated('priority')),
        );

        return back()->with('status', __('admin.flash_priority_set'));
    }

    public function forward(
        ForwardAspirationRequest $request,
        Aspiration $aspiration,
        ForwardToPrincipal $action,
    ): RedirectResponse {
        Gate::authorize('reviewByPj', $aspiration);

        $validated = $request->validated();
        $priority = isset($validated['priority']) ? Priority::from((string) $validated['priority']) : null;
        $sentiment = isset($validated['sentiment']) ? Sentiment::from((string) $validated['sentiment']) : null;
        $category = isset($validated['category_id'])
            ? Category::query()->find((int) $validated['category_id'])
            : null;

        $action->handle($request->user(), $aspiration, $priority, $sentiment, $category);

        return back()->with('status', __('admin.flash_forwarded'));
    }

    public function approve(
        ApproveAspirationRequest $request,
        Aspiration $aspiration,
        ApproveAspiration $action,
    ): RedirectResponse {
        Gate::authorize('decideByKs', $aspiration);

        $updated = $action->handle(
            $request->user(),
            $aspiration,
            $request->validated('note'),
        );

        $dueFormatted = $updated->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i').' WIB';

        return back()->with('status', __('admin.flash_approved', ['due' => $dueFormatted]));
    }

    public function reject(
        RejectAspirationRequest $request,
        Aspiration $aspiration,
        RejectAspiration $action,
    ): RedirectResponse {
        Gate::authorize('decideByKs', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            RejectionReason::from((string) $request->validated('rejection_reason')),
            (string) $request->validated('rejection_note'),
            $request->file('rejection_letter'),
        );

        return back()->with('status', __('admin.flash_rejected'));
    }

    public function followUp(
        RecordFollowUpRequest $request,
        Aspiration $aspiration,
        RecordFollowUp $action,
    ): RedirectResponse {
        Gate::authorize('followUpByPj', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            (string) $request->validated('note'),
        );

        return back()->with('status', __('admin.flash_followup_recorded'));
    }

    public function resolve(
        ResolveAspirationRequest $request,
        Aspiration $aspiration,
        ResolveWithEvidence $action,
    ): RedirectResponse {
        Gate::authorize('followUpByPj', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            $request->file('evidence'),
            $request->validated('note'),
        );

        return back()->with('status', __('admin.flash_resolved'));
    }

    public function acknowledgeAppreciation(
        AcknowledgeAppreciationRequest $request,
        Aspiration $aspiration,
        AcknowledgeAppreciation $action,
    ): RedirectResponse {
        Gate::authorize('reviewByPj', $aspiration);

        $action->handle(
            $request->user(),
            $aspiration,
            (string) $request->validated('note'),
        );

        return back()->with('status', __('admin.flash_appreciated'));
    }
}
