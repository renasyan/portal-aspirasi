@php
    use App\Enums\AspirationStatus;
    use Carbon\CarbonImmutable;
    use Illuminate\Support\Str;

    $formHref = \Illuminate\Support\Facades\Route::has('pengirim.aspirations.create')
        ? route('pengirim.aspirations.create', ['focus' => 'memo'])
        : '#';

    $historyHref = \Illuminate\Support\Facades\Route::has('pengirim.history.index')
        ? route('pengirim.history.index')
        : '#';

    $hasDetailRoute = \Illuminate\Support\Facades\Route::has('pengirim.history.show');
    $counts = $groupCounts ?? ['menunggu' => 0, 'diproses' => 0, 'selesai' => 0];
    $currentRole = $roleKey ?? 'siswa';
    $greetingText = __("portal.role_greeting.{$currentRole}");
    $timezone = (string) config('aspirasi.timezone', 'Asia/Jakarta');

    $statusFilterCards = [
        [
            'key' => 'menunggu',
            'label' => __('portal.status_card_waiting'),
            'count' => $counts['menunggu'],
            'activeClass' => 'border-[#f97316] bg-[#fff7ed] ring-2 ring-[#f97316]/20',
            'numberClass' => 'text-[#c2410c]',
        ],
        [
            'key' => 'diproses',
            'label' => __('portal.status_card_processing'),
            'count' => $counts['diproses'],
            'activeClass' => 'border-[#0284c7] bg-[#f0f9ff] ring-2 ring-[#0284c7]/20',
            'numberClass' => 'text-[#0369a1]',
        ],
        [
            'key' => 'selesai',
            'label' => __('portal.status_card_done'),
            'count' => $counts['selesai'],
            'activeClass' => 'border-[#059669] bg-[#ecfdf5] ring-2 ring-[#059669]/20',
            'numberClass' => 'text-[#047857]',
        ],
    ];

    $filterTabs = [
        ['key' => 'semua', 'label' => __('portal.filter_all'), 'count' => $totalCount],
        ['key' => 'menunggu', 'label' => __('portal.filter_waiting'), 'count' => $counts['menunggu']],
        ['key' => 'diproses', 'label' => __('portal.filter_processing'), 'count' => $counts['diproses']],
        ['key' => 'selesai', 'label' => __('portal.filter_done'), 'count' => $counts['selesai']],
    ];

    $latestReplyText = null;
    $latestReplyDate = null;
    if (isset($latestSchoolUpdate) && $latestSchoolUpdate !== null) {
        if ($latestSchoolUpdate->status === AspirationStatus::Rejected && filled($latestSchoolUpdate->rejection_note)) {
            $latestReplyText = Str::limit((string) $latestSchoolUpdate->rejection_note, 130);
        } else {
            $latestLogNote = $latestSchoolUpdate->logs->last()?->note;
            $latestReplyText = filled($latestLogNote)
                ? Str::limit((string) $latestLogNote, 130)
                : __("portal.ticket_summary.{$latestSchoolUpdate->status->value}");
        }

        $latestTimestamp = $latestSchoolUpdate->logs->last()?->created_at ?? $latestSchoolUpdate->updated_at;
        $latestReplyDate = CarbonImmutable::parse($latestTimestamp)
            ->setTimezone($timezone)
            ->locale('id')
            ->translatedFormat('d M Y, H.i');
    }
@endphp

<x-pengirim-layout :title="__('auth.submitter_home_title')" active-nav="home">
    @if (session('status'))
        <div
            role="status"
            class="mb-[14px] flex items-start gap-[10px] rounded-[14px] border border-[#a7f3d0] bg-[#ecfdf5] px-[14px] py-[12px] text-[12.5px] font-semibold text-[#065f46] lg:mb-6"
        >
            <x-heroicon-o-check-circle class="mt-[1px] size-[18px] shrink-0 text-[#059669]" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <div class="lg:grid lg:grid-cols-12 lg:items-start lg:gap-8">
        {{-- Kolom Kiri (Desktop): Sapaan + Sunny Yellow Memo + 3 Kartu Filter Status + Cara Kerja --}}
        <div class="lg:col-span-5 lg:sticky lg:top-24">
            <div class="hidden lg:mb-5 lg:block">
                <h1 class="flex items-baseline gap-2">
                    <span class="text-[28px] font-extrabold leading-[32px] tracking-[-0.7px] text-[#020617]">
                        {{ __('portal.submitter_heading_prefix') }}
                    </span>
                    <span class="-rotate-2 font-display text-[36px] font-bold leading-[36px] text-[#c2410c]">
                        {{ __('portal.submitter_heading_accent') }}
                    </span>
                </h1>
                @auth
                    <p class="mt-2 text-[13.5px] font-medium leading-[20px] text-[#475569]">
                        Halo, <span class="font-bold text-[#0f172a]">{{ auth()->user()->name }}</span>. {{ $greetingText }}
                    </p>
                @endauth
            </div>

            {{-- Section: Sunny Yellow Memo Aspirasi + 3D Push Pin --}}
            <section aria-label="{{ __('portal.memo_card_title') }}" class="pb-[16px] pt-[16px] lg:pb-0 lg:pt-2">
                <div class="relative">
                    {{-- Stacked pastel cards behind memo --}}
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 rotate-2 rounded-[16px] border border-[#99f6e4]/60 bg-[#ccfbf1]"
                    ></div>
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 -rotate-1 rounded-[16px] border border-[#fed7aa]/60 bg-[#ffedd5]"
                    ></div>

                    {{-- 3D Push Pin --}}
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute -top-[14px] left-1/2 z-20 flex -translate-x-1/2 flex-col items-center drop-shadow-[0_3px_5px_rgba(15,23,42,0.26)]"
                    >
                        <span class="flex size-[20px] items-center justify-center rounded-full border-2 border-[#334155] bg-[#0f172a] shadow">
                            <span class="size-[6px] rounded-full bg-[#94a3b8]"></span>
                        </span>
                        <span class="-mt-[2px] h-[10px] w-[2px] bg-[#334155]"></span>
                    </div>

                    {{-- Front Sunny Yellow Memo Card (entire card clickable) --}}
                    <a
                        href="{{ $formHref }}"
                        class="group relative z-10 block rounded-[16px] border border-[#fde047] bg-[#fef9c3] px-[20px] pb-[16px] pt-[28px] shadow-[0_10px_24px_rgba(180,83,9,0.14),0_3px_8px_rgba(15,23,42,0.04)] transition hover:-translate-y-[2px] hover:border-[#facc15] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] lg:px-6 lg:pb-5 lg:pt-8"
                    >
                        <div class="flex items-center justify-between gap-[8px]">
                            <span class="text-[12px] font-bold leading-[16px] text-[#451a03]/85">
                                {{ __('portal.memo_card_title') }}
                            </span>
                            <span class="whitespace-nowrap rounded-[8px] bg-[#fde68a]/90 px-[10px] py-[2px] text-[11px] font-semibold leading-[16.5px] text-[#451a03]">
                                {{ __('portal.memo_sla_badge') }}
                            </span>
                        </div>

                        <p class="mt-[10px] font-display text-[24px] font-bold leading-[31px] text-[#020617] lg:text-[26px] lg:leading-[34px]">
                            {{ __('portal.memo_template_prefix') }}
                            <span class="inline-block bg-gradient-to-b from-transparent from-[65%] to-[#f97316]/25 to-[65%] px-[2px] text-[#c2410c]">
                                ....................
                            </span>
                            {{ __('portal.memo_template_middle') }}
                            <span class="inline-block bg-gradient-to-b from-transparent from-[65%] to-[#f97316]/25 to-[65%] px-[2px] text-[#c2410c]">
                                ....................
                            </span>
                            {{ __('portal.memo_template_suffix') }}
                        </p>

                        <p class="mt-[8px] text-[12.5px] font-medium leading-[20px] text-[#451a03]/85 lg:text-[13px]">
                            {{ __('portal.memo_card_description') }}
                        </p>

                        <div class="mt-[12px] flex items-center justify-between border-t border-[#fcd34d]/60 pt-[12px]">
                            <span class="text-[12px] font-medium leading-[16px] text-[#451a03]/80">
                                {{ __('portal.memo_card_hint') }}
                            </span>
                            <span class="inline-flex items-center gap-[4px] text-[12.5px] font-bold leading-[16px] text-[#c2410c] transition group-hover:translate-x-0.5">
                                <span>{{ __('portal.memo_card_cta') }}</span>
                                <x-heroicon-o-arrow-right class="size-[14px]" />
                            </span>
                        </div>
                    </a>
                </div>
            </section>

            {{-- 3 Kartu Status Interaktif (sekaligus Filter D-10) --}}
            <div class="grid grid-cols-3 gap-[8px] pb-[16px] lg:mt-5 lg:gap-3 lg:pb-0">
                @foreach ($statusFilterCards as $card)
                    @php
                        $isCardActive = $activeGroup === $card['key'];
                        $cardUrl = $isCardActive
                            ? route('pengirim.home')
                            : route('pengirim.home', ['status' => $card['key']]);
                    @endphp
                    <a
                        href="{{ $cardUrl }}"
                        @if ($isCardActive) aria-current="page" @endif
                        class="flex min-h-[76px] flex-col justify-between rounded-[14px] border p-[12px] shadow-[0_2px_5px_rgba(15,23,42,0.03)] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:p-3.5 {{ $isCardActive ? $card['activeClass'] : 'border-slate-200/90 bg-white hover:border-slate-300' }}"
                    >
                        <span class="font-mono text-[22px] font-extrabold leading-[24px] {{ $card['numberClass'] }}">
                            {{ $card['count'] }}
                        </span>
                        <span class="mt-[6px] text-[11px] font-bold leading-[14px] text-[#334155] lg:text-[11.5px]">
                            {{ $card['label'] }}
                        </span>
                    </a>
                @endforeach
            </div>

            {{-- Cara Kerja Aspirasi (Desktop: mengisi ruang bawah kolom kiri) --}}
            <section
                aria-label="{{ __('portal.how_it_works_title') }}"
                class="hidden rounded-[16px] border border-slate-200/90 bg-white p-5 shadow-[0_2px_5px_rgba(15,23,42,0.03)] lg:mt-5 lg:block"
            >
                <h2 class="text-[13.5px] font-extrabold text-[#020617]">
                    {{ __('portal.how_it_works_title') }}
                </h2>
                <ol class="mt-3.5 space-y-3">
                    <li class="flex items-start gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-[9px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]">
                            <x-heroicon-o-pencil-square class="size-[15px]" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-bold leading-[17px] text-[#0f172a]">{{ __('portal.how_it_works_step_1_title') }}</p>
                            <p class="mt-0.5 text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_1_desc') }}</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-[9px] border border-[#bae6fd] bg-[#f0f9ff] text-[#0369a1]">
                            <x-heroicon-o-clock class="size-[15px]" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-bold leading-[17px] text-[#0f172a]">{{ __('portal.how_it_works_step_2_title') }}</p>
                            <p class="mt-0.5 text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_2_desc') }}</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-[9px] border border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]">
                            <x-heroicon-o-check-badge class="size-[15px]" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-[12.5px] font-bold leading-[17px] text-[#0f172a]">{{ __('portal.how_it_works_step_3_title') }}</p>
                            <p class="mt-0.5 text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_3_desc') }}</p>
                        </div>
                    </li>
                </ol>
            </section>
        </div>

        {{-- Kolom Kanan (Desktop): Kabar Terbaru dari Sekolah + Riwayat Aspirasi --}}
        <div class="space-y-[16px] lg:col-span-7 lg:space-y-6">
            {{-- Kabar Terbaru dari Sekolah (tampil di tampilan default Semua) --}}
            @if ($activeGroup === 'semua' && isset($latestSchoolUpdate) && $latestSchoolUpdate !== null)
                <section
                    aria-label="{{ __('portal.latest_reply_title') }}"
                    class="rounded-[16px] border border-[#99f6e4] bg-[#f0fdfa] p-[16px] shadow-[0_2px_6px_rgba(15,23,42,0.03)] lg:p-5"
                >
                    <div class="flex items-start justify-between gap-[10px]">
                        <div class="flex min-w-0 items-center gap-[8px]">
                            <span class="flex size-[32px] shrink-0 items-center justify-center rounded-[10px] border border-[#99f6e4] bg-white text-[#0f766e]">
                                <x-heroicon-o-chat-bubble-left-right class="size-[16px]" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[12px] font-extrabold text-[#115e59]">
                                    {{ __('portal.latest_reply_title') }}
                                </p>
                                <p class="text-[11px] font-medium text-[#134e4a]/80">
                                    <span class="whitespace-nowrap font-mono font-bold">#{{ $latestSchoolUpdate->ticket_code }}</span>
                                    <span aria-hidden="true"> · </span>
                                    <span>{{ $latestReplyDate }} WIB</span>
                                </p>
                            </div>
                        </div>
                        <x-status-badge :status="$latestSchoolUpdate->status" class="shrink-0" />
                    </div>

                    <p class="mt-[10px] text-[13.5px] font-bold leading-[19px] text-[#020617]">
                        {{ Str::limit(trim($latestSchoolUpdate->memo), 88) }}
                    </p>
                    <p class="mt-[4px] text-[12.5px] font-medium leading-[18px] text-[#134e4a]">
                        {{ $latestReplyText }}
                    </p>

                    @if ($hasDetailRoute)
                        <div class="mt-[10px]">
                            <a
                                href="{{ route('pengirim.history.show', $latestSchoolUpdate) }}"
                                class="inline-flex min-h-[36px] items-center gap-[4px] rounded-[8px] text-[12.5px] font-bold text-[#0f766e] transition hover:text-[#115e59] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#0f766e]/50"
                            >
                                <span>{{ __('portal.latest_reply_cta') }}</span>
                                <x-heroicon-o-arrow-right class="size-[14px]" />
                            </a>
                        </div>
                    @endif
                </section>
            @endif

            {{-- Section Riwayat Aspirasi + Filter 3 Grup (D-10) --}}
            <section aria-label="{{ __('portal.history_section_title') }}">
                <div class="lg:flex lg:flex-wrap lg:items-center lg:justify-between lg:gap-3">
                    <div class="flex items-center justify-between gap-[8px] lg:gap-3">
                        <h2 class="text-[15px] font-extrabold leading-[20px] tracking-[-0.35px] text-[#020617] lg:text-[18px] lg:leading-[24px]">
                            {{ __('portal.history_section_title') }}
                        </h2>
                        @if ($totalCount > 6)
                            <a
                                href="{{ $historyHref }}"
                                class="inline-flex min-h-[44px] items-center rounded-[8px] px-[4px] text-[12px] font-bold leading-[16px] text-[#c2410c] transition hover:text-[#9a3412] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:min-h-[36px] lg:px-2"
                            >
                                {{ __('portal.history_see_all', ['count' => $totalCount]) }}
                            </a>
                        @endif
                    </div>

                    <nav
                        aria-label="Saring status riwayat"
                        class="flex items-center gap-[6px] overflow-x-auto pb-[2px] pt-[8px] lg:overflow-visible lg:pb-0 lg:pt-0"
                    >
                        @foreach ($filterTabs as $tab)
                            @php
                                $isActive = $activeGroup === $tab['key'];
                                $tabUrl = $tab['key'] === 'semua'
                                    ? route('pengirim.home')
                                    : route('pengirim.home', ['status' => $tab['key']]);
                            @endphp
                            <a
                                href="{{ $tabUrl }}"
                                @if ($isActive) aria-current="page" @endif
                                class="inline-flex h-[44px] shrink-0 items-center justify-center gap-[5px] rounded-[12px] border px-[13px] text-[12px] leading-[16px] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 lg:h-[38px] lg:px-3.5 {{ $isActive ? 'border-[#f97316] bg-[#fff7ed] font-bold text-[#9a3412]' : 'border-slate-200/90 bg-white font-semibold text-[#334155] hover:bg-slate-50' }}"
                            >
                                <span>{{ $tab['label'] }}</span>
                                <span class="rounded-full px-[6px] py-[1px] font-mono text-[10.5px] {{ $isActive ? 'bg-[#fed7aa]/70 text-[#9a3412]' : 'bg-slate-100 text-[#475569]' }}">
                                    {{ $tab['count'] }}
                                </span>
                            </a>
                        @endforeach
                    </nav>
                </div>

                <div class="mt-[12px] space-y-[12px] lg:mt-4 lg:grid lg:grid-cols-1 lg:gap-4 lg:space-y-0 xl:grid-cols-2">
                    @forelse ($aspirations as $aspiration)
                        <x-ticket-card
                            :aspiration="$aspiration"
                            :href="$hasDetailRoute ? route('pengirim.history.show', $aspiration) : null"
                        />
                    @empty
                        <div class="rounded-[16px] border border-dashed border-slate-200 bg-white/80 px-[16px] py-[28px] text-center xl:col-span-2 lg:py-12">
                            <x-heroicon-o-chat-bubble-bottom-center-text class="mx-auto size-[26px] text-[#64748b]" />
                            <p class="mt-[8px] text-[13px] font-semibold text-[#475569]">
                                {{ $activeGroup === 'semua' ? __('portal.history_empty_title') : __('portal.history_empty_filtered') }}
                            </p>
                            @if ($activeGroup === 'semua')
                                <a
                                    href="{{ $formHref }}"
                                    class="mt-[12px] inline-flex h-[44px] items-center gap-[6px] rounded-[12px] bg-[#f97316] px-[16px] text-[13px] font-bold text-[#0f172a] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 focus-visible:ring-offset-2"
                                >
                                    <x-heroicon-o-plus class="size-[16px] stroke-[2.4]" />
                                    <span>{{ __('portal.history_empty_cta') }}</span>
                                </a>
                            @endif
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    {{-- Cara Kerja Aspirasi (Mobile Only: tombol ? melayang kanan bawah di atas bottom bar + pop-up) --}}
    <div
        x-data="{ open: false }"
        x-on:keydown.escape.window="open = false"
        class="fixed bottom-[88px] right-4 z-30 lg:hidden"
    >
        <button
            type="button"
            x-on:click="open = true"
            :aria-expanded="open.toString()"
            aria-haspopup="dialog"
            aria-label="{{ __('portal.how_it_works_title') }}"
            title="{{ __('portal.how_it_works_title') }}"
            class="flex size-10 items-center justify-center rounded-full border border-slate-200/90 bg-white text-[#475569] shadow-[0_6px_18px_rgba(15,23,42,0.12)] transition hover:border-[#fed7aa] hover:bg-[#fff7ed] hover:text-[#c2410c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
        >
            <x-heroicon-o-question-mark-circle class="size-[20px]" />
        </button>

        <template x-teleport="body">
            <div
                x-show="open"
                x-cloak
                x-transition.opacity.duration.150ms
                x-on:click.self="open = false"
                role="dialog"
                aria-modal="true"
                aria-labelledby="how-it-works-modal-title"
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-[2px] lg:hidden"
            >
                <div
                    x-show="open"
                    x-transition:enter="transition ease-out duration-150"
                    x-transition:enter-start="opacity-0 scale-95 translate-y-2"
                    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-100"
                    x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                    x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                    class="w-full max-w-[360px] rounded-[18px] border border-slate-200/90 bg-white p-5 shadow-[0_20px_40px_rgba(15,23,42,0.18)]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="how-it-works-modal-title" class="text-[14px] font-extrabold text-[#020617]">
                            {{ __('portal.how_it_works_title') }}
                        </h2>
                        <button
                            type="button"
                            x-on:click="open = false"
                            aria-label="Tutup"
                            class="inline-flex size-8 items-center justify-center rounded-[8px] text-[#64748b] transition hover:bg-slate-100 hover:text-[#0f172a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-x-mark class="size-[18px]" />
                        </button>
                    </div>

                    <ol class="mt-3.5 space-y-3">
                        <li class="flex items-start gap-[10px]">
                            <span class="flex size-[28px] shrink-0 items-center justify-center rounded-[8px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]">
                                <x-heroicon-o-pencil-square class="size-[15px]" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[12.5px] font-bold text-[#0f172a]">{{ __('portal.how_it_works_step_1_title') }}</p>
                                <p class="text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_1_desc') }}</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-[10px]">
                            <span class="flex size-[28px] shrink-0 items-center justify-center rounded-[8px] border border-[#bae6fd] bg-[#f0f9ff] text-[#0369a1]">
                                <x-heroicon-o-clock class="size-[15px]" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[12.5px] font-bold text-[#0f172a]">{{ __('portal.how_it_works_step_2_title') }}</p>
                                <p class="text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_2_desc') }}</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-[10px]">
                            <span class="flex size-[28px] shrink-0 items-center justify-center rounded-[8px] border border-[#a7f3d0] bg-[#ecfdf5] text-[#047857]">
                                <x-heroicon-o-check-badge class="size-[15px]" />
                            </span>
                            <div class="min-w-0">
                                <p class="text-[12.5px] font-bold text-[#0f172a]">{{ __('portal.how_it_works_step_3_title') }}</p>
                                <p class="text-[12px] font-medium leading-[17px] text-[#475569]">{{ __('portal.how_it_works_step_3_desc') }}</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </template>
    </div>
</x-pengirim-layout>
