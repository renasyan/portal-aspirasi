@php
    use App\Enums\AspirationStatus;
    use App\Enums\Priority;
    use App\Enums\RejectionReason;
    use App\Enums\Sentiment;
    use App\Models\Attachment;
    use Illuminate\Support\Facades\Route;

    $status = $aspiration->status;
    $effectiveSentiment = $aspiration->effectiveSentiment();
    $submitterAttachments = $aspiration->attachments->where('type', Attachment::TYPE_EVIDENCE_SUBMITTER);
    $resolutionAttachments = $aspiration->attachments->where('type', Attachment::TYPE_EVIDENCE_RESOLUTION);
    $rejectionLetters = $aspiration->attachments->where('type', Attachment::TYPE_REJECTION_LETTER);

    $roleLabels = [
        'siswa' => 'Siswa',
        'ortu' => 'Orang tua',
        'guru' => 'Guru',
        'pj' => 'Penanggung jawab',
        'ks' => 'Kepala sekolah',
    ];
    $submitterRole = $roleLabels[$aspiration->user?->primaryRole()?->value ?? ''] ?? '';

    $step1State = 'done';
    $step2State = ($status === AspirationStatus::Pending && ! $aspiration->isForwarded()) ? 'active' : 'done';
    $step3State = match (true) {
        $status === AspirationStatus::Pending && ! $aspiration->isForwarded() => 'pending',
        $status === AspirationStatus::Pending && $aspiration->isForwarded() => 'active',
        $status === AspirationStatus::Rejected => 'rejected',
        default => 'done',
    };
    $step4State = match ($status) {
        AspirationStatus::Approved, AspirationStatus::InProgress => 'active',
        AspirationStatus::Resolved => 'done',
        default => 'pending',
    };

    $canFollowUp = Route::has('admin.aspirations.follow-up') && Route::has('admin.aspirations.resolve');
@endphp

<x-admin-layout :title="__('admin.detail_title').' #'.$aspiration->ticket_code" active-nav="antrean">
    <section class="space-y-[18px]">
        {{-- Top Bar: Back + Timestamp --}}
        <div class="flex flex-wrap items-center justify-between gap-[10px]">
            <a
                href="{{ session('admin.queue.last_url', route('admin.queue.index')) }}"
                class="inline-flex h-[38px] items-center gap-[6px] rounded-[10px] border border-slate-200 bg-white px-[14px] text-[13px] font-bold text-[#1e293b] transition hover:border-slate-300 hover:bg-slate-50"
            >
                <x-heroicon-o-chevron-left class="size-[16px]" />
                <span>{{ __('admin.detail_back_queue') }}</span>
            </a>

            <p class="text-[12px] font-medium text-[#64748b]">
                Masuk {{ $aspiration->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
            </p>
        </div>

        {{-- Flash & Errors --}}
        @if (session('status'))
            <div class="rounded-[12px] border border-[#a7f3d0] bg-[#ecfdf5] px-[16px] py-[12px] text-[13px] font-semibold text-[#047857]">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="rounded-[12px] border border-[#fecdd3] bg-[#fff1f2] px-[16px] py-[12px] text-[13px] font-semibold text-[#be123c]">
                <ul class="list-disc space-y-[2px] pl-[18px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="space-y-[18px] xl:grid xl:grid-cols-12 xl:items-start xl:gap-[24px] xl:space-y-0">
            <div class="space-y-[18px] xl:col-span-8">

        {{-- Header & 4-Step Progress Card --}}
        <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
            <div class="flex flex-wrap items-center gap-[8px]">
                <span class="text-[13px] font-extrabold text-[#0f172a]">#{{ $aspiration->ticket_code }}</span>
                <x-status-badge :status="$status" />
                <x-sla-chip :aspiration="$aspiration" :sla="$sla" />
                @if ($aspiration->priority !== null)
                    <span class="text-[12px] font-semibold text-[#64748b]">
                        · Prioritas {{ __('admin.priority_'.$aspiration->priority->value) }}
                    </span>
                @endif
            </div>

            <h1 class="mt-[10px] text-[22px] font-extrabold leading-[30px] tracking-[-0.4px] text-[#020617]">
                {{ \Illuminate\Support\Str::limit($aspiration->memo, 120) }}
            </h1>

            {{-- 4-Step Progress Bar --}}
            <div class="mt-[18px] grid grid-cols-2 gap-[12px] border-t border-slate-200/70 pt-[16px] sm:grid-cols-4">
                @foreach ([
                    ['title' => __('admin.detail_step_received'), 'sub' => __('admin.detail_step_received_sub'), 'state' => $step1State],
                    ['title' => __('admin.detail_step_review'), 'sub' => $step2State === 'done' ? __('admin.detail_step_review_done') : __('admin.detail_step_review_doing'), 'state' => $step2State],
                    ['title' => __('admin.detail_step_validation'), 'sub' => match ($step3State) {
                        'done' => __('admin.detail_step_validation_approved'),
                        'rejected' => __('admin.detail_step_validation_rejected'),
                        'active' => __('admin.detail_step_validation_doing'),
                        default => __('admin.detail_step_validation_waiting'),
                    }, 'state' => $step3State],
                    ['title' => $status === AspirationStatus::InProgress ? __('admin.detail_step_followup') : __('admin.detail_step_done'), 'sub' => $status === AspirationStatus::InProgress ? __('admin.detail_step_followup_doing') : __('admin.detail_step_done_sub'), 'state' => $step4State],
                ] as $step)
                    <div class="space-y-[4px]">
                        <div class="flex items-center gap-[8px]">
                            <span @class([
                                'flex size-[18px] shrink-0 items-center justify-center rounded-full border-2',
                                'border-[#10b981] bg-[#10b981]' => $step['state'] === 'done',
                                'border-[#ea580c] bg-[#ea580c]' => $step['state'] === 'active',
                                'border-[#e11d48] bg-[#e11d48]' => $step['state'] === 'rejected',
                                'border-slate-300 bg-white' => $step['state'] === 'pending',
                            ])>
                                @if ($step['state'] !== 'pending')
                                    <span class="size-[6px] rounded-full bg-white"></span>
                                @endif
                            </span>
                            <span @class([
                                'h-[2px] flex-1 rounded-full',
                                'bg-[#10b981]' => $step['state'] === 'done',
                                'bg-[#fed7aa]' => $step['state'] === 'active',
                                'bg-[#fecdd3]' => $step['state'] === 'rejected',
                                'bg-slate-200' => $step['state'] === 'pending',
                            ])></span>
                        </div>
                        <p @class([
                            'text-[12px] font-bold leading-[16px]',
                            'text-[#c2410c]' => $step['state'] === 'active',
                            'text-[#be123c]' => $step['state'] === 'rejected',
                            'text-[#020617]' => $step['state'] === 'done',
                            'text-[#64748b]' => $step['state'] === 'pending',
                        ])>
                            {{ $step['title'] }}
                        </p>
                        <p class="text-[11px] font-medium text-[#64748b]">{{ $step['sub'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Isi Aspirasi dan Lampiran --}}
        <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
            <div class="flex flex-wrap items-center justify-between gap-[8px]">
                <h2 class="text-[15px] font-extrabold text-[#020617]">{{ __('admin.detail_content_title') }}</h2>
                <span class="text-[13px] font-semibold text-[#475569]">{{ $aspiration->category?->name }}</span>
            </div>

            <div class="mt-[14px] rounded-[14px] border border-[#fde047] bg-[#fef9c3]/80 p-[16px]">
                <span class="inline-flex rounded-[8px] bg-[#fde047]/70 px-[10px] py-[2px] text-[11px] font-bold text-[#854d0e]">
                    {{ __('admin.detail_memo_badge') }}
                </span>
                <p class="mt-[10px] whitespace-pre-line text-[14px] font-medium leading-[22px] text-[#0f172a]">
                    {{ $aspiration->memo }}
                </p>
            </div>

            <dl class="mt-[16px] divide-y divide-slate-200/70 text-[13px]">
                <div class="flex flex-wrap items-center justify-between gap-[8px] py-[10px]">
                    <dt class="font-medium text-[#64748b]">{{ __('admin.detail_submitter_label') }}</dt>
                    <dd class="font-bold text-[#0f172a]">
                        {{ $aspiration->user?->name }}
                        <span class="font-medium text-[#64748b]">
                            · {{ $submitterRole }}@if ($aspiration->user?->class_name) {{ $aspiration->user->class_name }}@endif · {{ $aspiration->user?->username }}
                        </span>
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-[8px] py-[10px]">
                    <dt class="font-medium text-[#64748b]">{{ __('admin.detail_location_label') }}</dt>
                    <dd class="font-bold text-[#0f172a]">{{ $aspiration->location ?: '—' }}</dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-[8px] py-[10px]">
                    <dt class="font-medium text-[#64748b]">{{ __('admin.detail_sentiment_label') }}</dt>
                    <dd @class([
                        'font-bold',
                        'text-[#be123c]' => $effectiveSentiment === Sentiment::Negatif,
                        'text-[#047857]' => $effectiveSentiment === Sentiment::Positif,
                        'text-[#334155]' => $effectiveSentiment === Sentiment::Netral || $effectiveSentiment === null,
                    ])>
                        @if ($effectiveSentiment !== null)
                            {{ __('admin.sentiment_'.$effectiveSentiment->value) }}
                            ({{ $aspiration->sentiment_corrected !== null ? __('admin.sentiment_corrected_suffix') : __('admin.sentiment_auto_suffix') }})
                        @else
                            {{ __('admin.sentiment_unclassified') }}
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-[8px] py-[10px]">
                    <dt class="font-medium text-[#64748b]">{{ __('admin.detail_priority_label') }}</dt>
                    <dd class="font-bold text-[#0f172a]">
                        @if ($aspiration->priority !== null)
                            {{ __('admin.priority_'.$aspiration->priority->value) }}
                            @if ($aspiration->sla_due_at !== null)
                                <span class="font-medium text-[#64748b]">
                                    (target {{ $aspiration->sla_due_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB)
                                </span>
                            @endif
                        @elseif ($aspiration->priority_suggested !== null)
                            <span class="text-[#854d0e]">
                                {{ __('admin.priority_unset') }} ({{ __('admin.priority_suggested_prefix') }}: {{ __('admin.priority_'.$aspiration->priority_suggested->value) }})
                            </span>
                        @else
                            <span class="text-[#854d0e]">{{ __('admin.priority_unset') }}</span>
                        @endif
                    </dd>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-[8px] py-[10px]">
                    <dt class="font-medium text-[#64748b]">{{ __('admin.detail_attachment_label') }}</dt>
                    <dd class="flex flex-wrap justify-end gap-[8px]">
                        @forelse ($submitterAttachments as $attachment)
                            <a
                                href="{{ $attachment->signedUrl() }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-[6px] font-bold text-[#c2410c] underline decoration-[#fed7aa] underline-offset-2 hover:text-[#9a3412]"
                            >
                                <span>{{ $attachment->original_name }} ({{ $attachment->formattedSize() }})</span>
                            </a>
                        @empty
                            <span class="font-medium text-[#94a3b8]">{{ __('admin.detail_no_attachment') }}</span>
                        @endforelse
                    </dd>
                </div>
            </dl>
        </div>

        {{-- STAGE 1: PJ Review (Pending & not forwarded) --}}
        @if ($status === AspirationStatus::Pending && ! $aspiration->isForwarded())
            @if ($isPj)
                @if ($effectiveSentiment === Sentiment::Positif)
                    {{-- Fast-track: Catat sebagai Apresiasi (D-18) --}}
                    <div class="rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                        <p class="text-[12px] font-bold text-[#0f766e]">{{ __('admin.appreciation_kicker') }}</p>
                        <h2 class="mt-[2px] text-[17px] font-extrabold text-[#115e59]">{{ __('admin.appreciation_title') }}</h2>
                        <p class="mt-[4px] text-[13px] font-medium leading-[20px] text-[#134e4a]">
                            {{ __('admin.appreciation_desc') }}
                        </p>

                        <form method="POST" action="{{ route('admin.aspirations.appreciate', $aspiration) }}" class="mt-[14px] space-y-[12px]">
                            @csrf
                            <div>
                                <label for="appreciation-note" class="block text-[12px] font-bold text-[#115e59]">
                                    {{ __('admin.appreciation_note_label') }}
                                </label>
                                <textarea
                                    id="appreciation-note"
                                    name="note"
                                    rows="2"
                                    required
                                    class="mt-[6px] w-full rounded-[12px] border border-[#99f6e4] bg-white px-[12px] py-[10px] text-[13px] font-medium text-[#0f172a] focus:border-[#0f766e] focus:outline-none focus:ring-2 focus:ring-[#0f766e]/20"
                                >{{ old('note', __('admin.appreciation_note_default')) }}</textarea>
                            </div>

                            <button
                                type="submit"
                                class="inline-flex h-[44px] w-full items-center justify-center gap-[8px] rounded-[12px] bg-[#0f766e] px-[18px] text-[14px] font-extrabold text-white shadow-[0_6px_14px_rgba(15,118,110,0.22)] transition hover:bg-[#115e59] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0f766e] focus-visible:ring-offset-2 sm:w-auto"
                            >
                                <x-heroicon-o-check-badge class="size-[18px]" />
                                <span>{{ __('admin.appreciation_button') }}</span>
                            </button>
                        </form>
                    </div>
                @endif

                <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
                    <p class="text-[12px] font-bold text-[#c2410c]">{{ __('admin.stage_1_kicker') }}</p>
                    <h2 class="mt-[2px] text-[17px] font-extrabold text-[#020617]">{{ __('admin.stage_1_title') }}</h2>
                    <p class="mt-[4px] text-[13px] font-medium text-[#64748b]">{{ __('admin.stage_1_desc') }}</p>

                    {{-- Quick individual correction forms --}}
                    <div class="mt-[16px] grid gap-[14px] md:grid-cols-2">
                        <form method="POST" action="{{ route('admin.aspirations.sentiment', $aspiration) }}" class="space-y-[8px] rounded-[12px] border border-slate-200/80 p-[14px]">
                            @csrf
                            @method('PATCH')
                            <div class="flex items-center justify-between">
                                <label for="sentiment-select" class="text-[12px] font-bold text-[#0f172a]">
                                    {{ __('admin.stage_1_sentiment_label') }}
                                </label>
                                @if ($aspiration->sentiment !== null)
                                    <span class="text-[11px] font-medium text-[#64748b]">
                                        {{ __('admin.stage_1_sentiment_initial', ['sentiment' => __('admin.sentiment_'.$aspiration->sentiment->value)]) }}
                                    </span>
                                @endif
                            </div>
                            <select
                                id="sentiment-select"
                                name="sentiment"
                                class="h-[40px] w-full rounded-[10px] border border-slate-200 px-[12px] text-[13px] font-semibold text-[#0f172a]"
                            >
                                @foreach (Sentiment::cases() as $sentimentCase)
                                    <option value="{{ $sentimentCase->value }}" @selected($effectiveSentiment === $sentimentCase)>
                                        {{ __('admin.sentiment_'.$sentimentCase->value) }}
                                    </option>
                                @endforeach
                            </select>
                            <button
                                type="submit"
                                class="inline-flex h-[36px] w-full items-center justify-center rounded-[10px] border border-slate-200 bg-white text-[12px] font-bold text-[#0f172a] hover:bg-slate-50"
                            >
                                {{ __('admin.stage_1_save_sentiment') }}
                            </button>
                        </form>

                        <form method="POST" action="{{ route('admin.aspirations.category', $aspiration) }}" class="space-y-[8px] rounded-[12px] border border-slate-200/80 p-[14px]">
                            @csrf
                            @method('PATCH')
                            <label for="category-select" class="block text-[12px] font-bold text-[#0f172a]">
                                {{ __('admin.stage_1_category_label') }}
                            </label>
                            <select
                                id="category-select"
                                name="category_id"
                                class="h-[40px] w-full rounded-[10px] border border-slate-200 px-[12px] text-[13px] font-semibold text-[#0f172a]"
                            >
                                @foreach ($allowedCategories as $cat)
                                    <option value="{{ $cat->id }}" @selected($aspiration->category_id === $cat->id)>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            <button
                                type="submit"
                                class="inline-flex h-[36px] w-full items-center justify-center rounded-[10px] border border-slate-200 bg-white text-[12px] font-bold text-[#0f172a] hover:bg-slate-50"
                            >
                                {{ __('admin.stage_1_save_category') }}
                            </button>
                        </form>
                    </div>

                    {{-- Set Priority & Forward to Principal --}}
                    <form method="POST" action="{{ route('admin.aspirations.forward', $aspiration) }}" class="mt-[16px] space-y-[12px] border-t border-slate-200/80 pt-[16px]">
                        @csrf
                        <div>
                            <p class="text-[13px] font-bold text-[#0f172a]">{{ __('admin.stage_1_priority_label') }}</p>
                            <p class="text-[12px] font-medium text-[#64748b]">{{ __('admin.stage_1_priority_required_hint') }}</p>
                        </div>

                        <div class="grid gap-[8px] sm:grid-cols-3">
                            {{-- Enum tidak boleh menjadi kunci array PHP, jadi pakai daftar pasangan [prioritas, keterangan]. --}}
                            @foreach ([
                                [Priority::Tinggi, 'Mengganggu KBM langsung ('.$slaDays['tinggi'].' hari kerja)'],
                                [Priority::Sedang, 'Perlu tindak lanjut terjadwal ('.$slaDays['sedang'].' hari kerja)'],
                                [Priority::Rendah, 'Usulan perbaikan berkala ('.$slaDays['rendah'].' hari kerja)'],
                            ] as [$priorityCase, $priorityDesc])
                                @php $checked = ($aspiration->priority ?? $aspiration->priority_suggested) === $priorityCase; @endphp
                                <label class="flex cursor-pointer flex-col rounded-[12px] border border-slate-200 p-[12px] transition has-[:checked]:border-[#fb923c] has-[:checked]:bg-[#fff7ed]">
                                    <span class="flex items-center gap-[8px]">
                                        <input
                                            type="radio"
                                            name="priority"
                                            value="{{ $priorityCase->value }}"
                                            @checked($checked)
                                            class="text-[#ea580c] focus:ring-[#f97316]"
                                        >
                                        <span class="text-[13px] font-bold text-[#020617]">{{ __('admin.priority_'.$priorityCase->value) }}</span>
                                    </span>
                                    <span class="mt-[4px] text-[11px] font-medium text-[#64748b]">{{ $priorityDesc }}</span>
                                </label>
                            @endforeach
                        </div>

                        <button
                            type="submit"
                            class="inline-flex h-[44px] w-full items-center justify-center rounded-[12px] bg-[#f97316] px-[18px] text-[14px] font-extrabold text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2"
                        >
                            {{ __('admin.stage_1_forward_button') }}
                        </button>
                    </form>
                </div>
            @else
                <div class="rounded-[16px] border border-slate-200/90 bg-slate-50 p-[18px] text-[13px] font-semibold text-[#475569]">
                    {{ __('admin.stage_1_waiting_pj_for_ks') }}
                </div>
            @endif
        @endif

        {{-- STAGE 2: KS Validation (Pending & forwarded) --}}
        @if ($status === AspirationStatus::Pending && $aspiration->isForwarded())
            @if ($isKs)
                <div x-data="{ showReject: {{ $errors->hasAny(['rejection_reason', 'rejection_note', 'rejection_letter']) ? 'true' : 'false' }} }" class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
                    <p class="text-[12px] font-bold text-[#c2410c]">{{ __('admin.stage_2_kicker') }}</p>
                    <h2 class="mt-[2px] text-[17px] font-extrabold text-[#020617]">{{ __('admin.stage_2_title') }}</h2>
                    <p class="mt-[4px] text-[13px] font-medium text-[#64748b]">{{ __('admin.stage_2_desc') }}</p>

                    <div class="mt-[14px] space-y-[8px] rounded-[12px] bg-slate-50 p-[14px] text-[13px]">
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-[#64748b]">{{ __('admin.stage_2_verified_sentiment') }}</span>
                            <span class="font-bold text-[#0f172a]">
                                {{ $effectiveSentiment !== null ? __('admin.sentiment_'.$effectiveSentiment->value) : '—' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="font-medium text-[#64748b]">{{ __('admin.stage_2_priority_final') }}</span>
                            <span class="font-bold text-[#0f172a]">
                                {{ $aspiration->priority !== null ? __('admin.priority_'.$aspiration->priority->value) : '—' }}
                            </span>
                        </div>
                    </div>

                    {{-- Approve Form --}}
                    <form method="POST" action="{{ route('admin.aspirations.approve', $aspiration) }}" class="mt-[16px] space-y-[10px]">
                        @csrf
                        <div>
                            <label for="approve-note" class="block text-[12px] font-bold text-[#0f172a]">
                                {{ __('admin.stage_2_approve_note_label') }}
                            </label>
                            <textarea
                                id="approve-note"
                                name="note"
                                rows="2"
                                placeholder="{{ __('admin.stage_2_approve_note_placeholder') }}"
                                class="mt-[6px] w-full rounded-[10px] border border-slate-200 px-[12px] py-[10px] text-[13px] font-medium text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                            >{{ old('note') }}</textarea>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex h-[44px] w-full items-center justify-center rounded-[12px] bg-[#f97316] px-[18px] text-[14px] font-extrabold text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2"
                        >
                            {{ __('admin.stage_2_approve_button') }}
                        </button>
                    </form>

                    {{-- Reject Toggle & Form --}}
                    <div class="mt-[10px]">
                        <button
                            type="button"
                            @click="showReject = !showReject"
                            class="inline-flex h-[42px] w-full items-center justify-center rounded-[12px] border border-[#fecdd3] bg-white px-[16px] text-[13px] font-bold text-[#be123c] transition hover:bg-[#fff1f2]"
                        >
                            {{ __('admin.stage_2_reject_toggle') }}
                        </button>

                        <form
                            x-show="showReject"
                            x-cloak
                            method="POST"
                            action="{{ route('admin.aspirations.reject', $aspiration) }}"
                            enctype="multipart/form-data"
                            class="mt-[12px] space-y-[12px] rounded-[12px] border border-[#fecdd3] bg-[#fff1f2]/50 p-[16px]"
                        >
                            @csrf
                            <div>
                                <label for="rejection-reason" class="block text-[12px] font-bold text-[#0f172a]">
                                    {{ __('admin.stage_2_reject_reason_label') }} <span class="text-[#e11d48]">*</span>
                                </label>
                                <select
                                    id="rejection-reason"
                                    name="rejection_reason"
                                    required
                                    class="mt-[6px] h-[42px] w-full rounded-[10px] border border-slate-200 bg-white px-[12px] text-[13px] font-semibold text-[#0f172a]"
                                >
                                    <option value="">{{ __('admin.stage_2_reject_reason_placeholder') }}</option>
                                    @foreach (RejectionReason::cases() as $reasonCase)
                                        <option value="{{ $reasonCase->value }}" @selected(old('rejection_reason') === $reasonCase->value)>
                                            {{ $reasonCase->label() }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="rejection-note" class="block text-[12px] font-bold text-[#0f172a]">
                                    {{ __('admin.stage_2_reject_note_label') }} <span class="text-[#e11d48]">*</span>
                                </label>
                                <textarea
                                    id="rejection-note"
                                    name="rejection_note"
                                    rows="3"
                                    required
                                    placeholder="{{ __('admin.stage_2_reject_note_placeholder') }}"
                                    class="mt-[6px] w-full rounded-[10px] border border-slate-200 bg-white px-[12px] py-[10px] text-[13px] font-medium text-[#0f172a]"
                                >{{ old('rejection_note') }}</textarea>
                            </div>

                            <div>
                                <label for="rejection-letter" class="block text-[12px] font-bold text-[#0f172a]">
                                    {{ __('admin.stage_2_reject_letter_label') }}
                                </label>
                                <input
                                    id="rejection-letter"
                                    type="file"
                                    name="rejection_letter"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    class="mt-[6px] block w-full text-[12px] text-[#475569] file:mr-[10px] file:rounded-[8px] file:border file:border-slate-200 file:bg-white file:px-[12px] file:py-[6px] file:text-[12px] file:font-bold file:text-[#0f172a]"
                                >
                            </div>

                            <button
                                type="submit"
                                class="inline-flex h-[42px] w-full items-center justify-center rounded-[12px] bg-[#be123c] px-[16px] text-[13px] font-bold text-white transition hover:bg-[#9f1239]"
                            >
                                {{ __('admin.stage_2_reject_submit') }}
                            </button>
                        </form>
                    </div>
                </div>
            @else
                <div class="rounded-[16px] border border-[#bae6fd] bg-[#f0f9ff] p-[18px] text-[13px] font-semibold text-[#0369a1]">
                    {{ __('admin.stage_1_waiting_ks', ['time' => $aspiration->forwarded_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i').' WIB']) }}
                </div>
            @endif
        @endif

        {{-- STAGE 3: PJ Follow-up & Resolve (Approved / InProgress) --}}
        @if (in_array($status, [AspirationStatus::Approved, AspirationStatus::InProgress], true))
            @if ($isPj && $canFollowUp)
                <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_12px_rgba(15,23,42,0.05)]">
                    <p class="text-[12px] font-bold text-[#c2410c]">{{ __('admin.stage_3_kicker') }}</p>
                    <h2 class="mt-[2px] text-[17px] font-extrabold text-[#020617]">{{ __('admin.stage_3_title') }}</h2>
                    <p class="mt-[4px] text-[13px] font-medium text-[#64748b]">{{ __('admin.stage_3_desc') }}</p>

                    {{-- Record Follow-up Progress Form --}}
                    <form method="POST" action="{{ route('admin.aspirations.follow-up', $aspiration) }}" class="mt-[16px] space-y-[10px]">
                        @csrf
                        <div>
                            <label for="followup-note" class="block text-[12px] font-bold text-[#0f172a]">
                                {{ __('admin.stage_3_followup_note_label') }} <span class="text-[#e11d48]">*</span>
                            </label>
                            <textarea
                                id="followup-note"
                                name="note"
                                rows="3"
                                required
                                placeholder="{{ __('admin.stage_3_followup_note_placeholder') }}"
                                class="mt-[6px] w-full rounded-[10px] border border-slate-200 px-[12px] py-[10px] text-[13px] font-medium text-[#0f172a]"
                            >{{ old('note') }}</textarea>
                        </div>

                        <button
                            type="submit"
                            class="inline-flex h-[42px] w-full items-center justify-center rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13px] font-bold text-[#0f172a] transition hover:bg-slate-50"
                        >
                            {{ __('admin.stage_3_followup_button') }}
                        </button>
                    </form>

                    {{-- Resolve With Evidence Form (only when InProgress) --}}
                    @if ($status === AspirationStatus::InProgress)
                        <form
                            method="POST"
                            action="{{ route('admin.aspirations.resolve', $aspiration) }}"
                            enctype="multipart/form-data"
                            class="mt-[16px] space-y-[12px] border-t border-slate-200/80 pt-[16px]"
                        >
                            @csrf
                            <div>
                                <label for="resolve-note" class="block text-[12px] font-bold text-[#0f172a]">
                                    {{ __('admin.stage_3_resolve_note_label') }}
                                </label>
                                <textarea
                                    id="resolve-note"
                                    name="note"
                                    rows="2"
                                    placeholder="{{ __('admin.stage_3_resolve_note_placeholder') }}"
                                    class="mt-[6px] w-full rounded-[10px] border border-slate-200 px-[12px] py-[10px] text-[13px] font-medium text-[#0f172a]"
                                >{{ old('resolve_note') }}</textarea>
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-[8px]">
                                    <label for="evidence-file" class="text-[12px] font-bold text-[#0f172a]">
                                        {{ __('admin.stage_3_evidence_label') }} <span class="text-[#e11d48]">*</span>
                                    </label>
                                    <span class="text-[11px] font-medium text-[#64748b]">{{ __('admin.stage_3_evidence_hint') }}</span>
                                </div>
                                <input
                                    id="evidence-file"
                                    type="file"
                                    name="evidence"
                                    accept=".jpg,.jpeg,.png,.pdf"
                                    required
                                    class="mt-[6px] block w-full rounded-[10px] border border-slate-200 bg-slate-50 p-[10px] text-[12px] text-[#475569] file:mr-[10px] file:rounded-[8px] file:border file:border-slate-200 file:bg-white file:px-[12px] file:py-[6px] file:text-[12px] file:font-bold file:text-[#0f172a]"
                                >
                            </div>

                            <button
                                type="submit"
                                class="inline-flex h-[44px] w-full items-center justify-center rounded-[12px] bg-[#f97316] px-[18px] text-[14px] font-extrabold text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2"
                            >
                                {{ __('admin.stage_3_resolve_button') }}
                            </button>
                        </form>
                    @endif
                </div>
            @elseif ($isKs)
                <div class="rounded-[16px] border border-slate-200/90 bg-slate-50 p-[18px] text-[13px] font-semibold text-[#475569]">
                    {{ __('admin.stage_3_ks_notice') }}
                </div>
            @endif
        @endif

        {{-- Resolved Evidence / Appreciation Card (Figma 354:2 / D-18) --}}
        @if ($status === AspirationStatus::Resolved)
            @if ($aspiration->is_appreciation)
                <div class="rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[20px]">
                    <p class="text-[12px] font-bold text-[#0f766e]">{{ __('admin.appreciation_done_kicker') }}</p>
                    <h2 class="mt-[2px] text-[16px] font-extrabold text-[#115e59]">{{ __('admin.appreciation_done_title') }}</h2>
                    @php
                        $appreciationReply = $aspiration->logs->reverse()->firstWhere('to_status', AspirationStatus::Resolved)?->note;
                    @endphp
                    @if (filled($appreciationReply))
                        <p class="mt-[8px] whitespace-pre-line text-[13px] font-medium leading-[20px] text-[#134e4a]">
                            {{ $appreciationReply }}
                        </p>
                    @endif
                </div>
            @else
                <div class="rounded-[16px] border border-[#a7f3d0] bg-[#ecfdf5]/70 p-[20px]">
                    <p class="text-[12px] font-bold text-[#047857]">Aspirasi selesai</p>
                    <h2 class="mt-[2px] text-[16px] font-extrabold text-[#020617]">{{ __('portal.detail_resolution_title') }}</h2>

                    <div class="mt-[12px] space-y-[8px]">
                        @foreach ($resolutionAttachments as $attachment)
                            <div class="flex flex-wrap items-center justify-between gap-[10px] rounded-[12px] border border-[#a7f3d0] bg-white px-[14px] py-[12px]">
                                <div>
                                    <p class="text-[13px] font-bold text-[#020617]">{{ $attachment->original_name }}</p>
                                    <p class="text-[11px] font-medium text-[#64748b]">
                                        {{ $attachment->formattedSize() }} · {{ $attachment->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                    </p>
                                </div>
                                <a
                                    href="{{ $attachment->signedUrl() }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex h-[34px] items-center rounded-[8px] border border-slate-200 bg-white px-[12px] text-[12px] font-bold text-[#0f172a] hover:bg-slate-50"
                                >
                                    Lihat bukti
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif

        {{-- Rejected Reason Card --}}
        @if ($status === AspirationStatus::Rejected)
            <div class="rounded-[16px] border border-[#fecdd3] bg-[#fff1f2]/70 p-[20px]">
                <p class="text-[12px] font-bold text-[#be123c]">Aspirasi ditolak</p>
                <h2 class="mt-[2px] text-[16px] font-extrabold text-[#020617]">
                    {{ $aspiration->rejection_reason?->label() }}
                </h2>
                <p class="mt-[6px] whitespace-pre-line text-[13px] font-medium leading-[20px] text-[#334155]">
                    {{ $aspiration->rejection_note }}
                </p>

                @foreach ($rejectionLetters as $letter)
                    <div class="mt-[12px]">
                        <a
                            href="{{ $letter->signedUrl() }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex h-[36px] items-center rounded-[8px] border border-[#fecdd3] bg-white px-[12px] text-[12px] font-bold text-[#be123c] hover:bg-[#fff1f2]"
                        >
                            {{ $letter->original_name }} ({{ $letter->formattedSize() }})
                        </a>
                    </div>
                @endforeach
            </div>
        @endif

            </div>

            <aside class="space-y-[18px] xl:col-span-4 xl:sticky xl:top-[96px]">
                {{-- Acuan batas layanan --}}
                <div class="rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[18px] shadow-[0_2px_8px_rgba(15,23,42,0.03)]">
                    <h2 class="text-[13px] font-extrabold text-[#115e59]">{{ __('admin.detail_sla_guide_title') }}</h2>
                    <p class="mt-[4px] text-[13px] font-medium leading-[20px] text-[#134e4a]">
                        {{ __('admin.detail_sla_guide_body', $slaDays) }}
                    </p>
                </div>

                {{-- Riwayat proses --}}
                <div class="rounded-[16px] border border-slate-200 bg-white p-[20px] shadow-[0_2px_10px_rgba(15,23,42,0.04)]">
                    <div class="flex items-center justify-between gap-[8px]">
                        <h2 class="text-[15px] font-extrabold text-[#020617]">{{ __('portal.detail_timeline_title') }}</h2>
                        <span class="text-[12px] font-medium text-[#64748b]">
                            {{ __('portal.detail_timeline_count', ['count' => $aspiration->logs->count()]) }}
                        </span>
                    </div>

                    <ol class="mt-[14px] space-y-[14px]">
                        @foreach ($aspiration->logs->sortByDesc('id') as $log)
                            @php
                                $actorRole = $roleLabels[$log->actor?->primaryRole()?->value ?? ''] ?? 'Sistem';
                            @endphp
                            <li class="flex items-start gap-[12px]">
                                <span class="mt-[4px] size-[10px] shrink-0 rounded-full {{ $loop->first ? 'bg-[#ea580c]' : 'bg-[#10b981]' }}"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-baseline justify-between gap-[6px]">
                                        <p class="text-[12px] font-bold text-[#c2410c]">
                                            {{ $log->actor?->name ?? 'Sistem' }} · {{ $actorRole }}
                                        </p>
                                        <p class="text-[11px] font-medium text-[#64748b]">
                                            {{ $log->created_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y, H.i') }} WIB
                                        </p>
                                    </div>
                                    <p class="mt-[2px] text-[13px] font-medium leading-[19px] text-[#334155]">
                                        {{ $log->note }}
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </aside>
        </div>
    </section>
</x-admin-layout>
