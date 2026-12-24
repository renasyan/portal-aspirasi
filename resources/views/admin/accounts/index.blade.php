@php
    use App\Enums\ActivationStatus;
    use App\Enums\Role;

    $tabs = [
        ['key' => 'all', 'label' => __('accounts.status_all'), 'count' => $tabCounts['all']],
        ['key' => ActivationStatus::BelumAktif->value, 'label' => __('accounts.status_belum_aktif'), 'count' => $tabCounts[ActivationStatus::BelumAktif->value]],
        ['key' => ActivationStatus::Aktif->value, 'label' => __('accounts.status_aktif'), 'count' => $tabCounts[ActivationStatus::Aktif->value]],
    ];
@endphp

<x-admin-layout :title="__('accounts.page_title')" active-nav="akun">
    <x-slot name="topbarSearch">
        <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-[8px]">
            <a
                href="{{ route('admin.beranda') }}"
                class="text-[14px] font-medium leading-[20px] text-[#64748b] transition hover:text-[#0f172a]"
            >
                {{ __('accounts.breadcrumb_home') }}
            </a>
            <x-heroicon-o-chevron-right class="size-[16px] shrink-0 text-[#94a3b8]" />
            <span class="truncate text-[14px] font-bold leading-[20px] text-[#0f172a]">
                {{ __('accounts.breadcrumb_current') }}
            </span>
        </nav>
    </x-slot>

    <x-slot name="topbarActions">
        <span class="hidden text-[12px] font-medium leading-[16px] text-[#64748b] sm:inline">
            {{ now()->timezone(config('aspirasi.timezone', 'Asia/Jakarta'))->translatedFormat('l, d M Y · H.i') }} WIB
        </span>
        <button
            type="button"
            aria-label="{{ __('portal.aria_admin_notifications') }}"
            class="relative inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#1e293b] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
        >
            <x-heroicon-o-bell class="size-[20px]" />
        </button>
    </x-slot>

    <div
        x-data="{
            importOpen: {{ $errors->has('file') ? 'true' : 'false' }},
            createOpen: {{ $errors->createAccount->any() ? 'true' : 'false' }},
            createRole: @js(old('role', 'siswa')),
            editOpen: false,
            editUserId: null,
            editUserName: '',
            editUserUsername: '',
            editUserEmail: '',
            editAction: '',
            openEditModal(id, name, username, email, action) {
                this.editUserId = id;
                this.editUserName = name;
                this.editUserUsername = username;
                this.editUserEmail = email;
                this.editAction = action;
                this.editOpen = true;
            }
        }"
        class="space-y-[20px]"
    >
        {{-- Page Header + Primary Actions --}}
        <section class="flex flex-col gap-[16px] md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="flex flex-wrap items-baseline gap-[8px]">
                    <span class="text-[28px] font-extrabold leading-[32px] tracking-[-0.7px] text-[#020617]">
                        {{ __('accounts.heading_prefix') }}
                    </span>
                    <span class="-rotate-1 font-display text-[34px] font-bold leading-[34px] tracking-[-0.7px] text-[#c2410c]">
                        {{ __('accounts.heading_accent') }}
                    </span>
                </h1>
                <p class="mt-[4px] text-[14px] font-medium leading-[20px] text-[#475569]">
                    {{ __('accounts.subtitle') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-[10px]">
                <button
                    type="button"
                    @click="importOpen = true"
                    class="inline-flex h-[44px] items-center gap-[8px] rounded-[12px] border border-slate-200/90 bg-white px-[16px] text-[12px] font-bold leading-[16px] text-[#1e293b] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-arrow-up-tray class="size-[16px] text-[#334155]" />
                    <span>{{ __('accounts.btn_import_csv') }}</span>
                </button>

                <button
                    type="button"
                    @click="createOpen = true"
                    class="inline-flex h-[44px] items-center gap-[8px] rounded-[12px] bg-[#f97316] px-[16px] text-[12px] font-extrabold leading-[16px] text-[#0f172a] shadow-[0_8px_16px_-6px_rgba(249,115,22,0.45)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-user-plus class="size-[16px]" />
                    <span>{{ __('accounts.btn_add_account') }}</span>
                </button>

            </div>
        </section>

        {{-- Flash messages --}}
        @if (session('status'))
            <div
                role="status"
                class="flex items-start gap-[10px] rounded-[14px] border border-[#a7f3d0] bg-[#ecfdf5] px-[16px] py-[12px] text-[13px] font-semibold text-[#065f46]"
            >
                <x-heroicon-o-check-circle class="mt-[1px] size-[18px] shrink-0 text-[#059669]" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if (session('import_errors') && count(session('import_errors')) > 0)
            <div
                role="alert"
                class="rounded-[14px] border border-[#fed7aa] bg-[#fff7ed] px-[16px] py-[12px] text-[12px] text-[#9a3412]"
            >
                <p class="font-bold">Catatan baris CSV yang dilewati:</p>
                <ul class="mt-[6px] list-disc space-y-[2px] pl-[18px]">
                    @foreach (array_slice(session('import_errors'), 0, 5) as $importError)
                        <li>{{ $importError }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($errors->any())
            <div
                role="alert"
                class="rounded-[14px] border border-[#fecaca] bg-[#fef2f2] px-[16px] py-[12px] text-[12px] font-semibold text-[#991b1b]"
            >
                <ul class="list-disc space-y-[2px] pl-[18px]">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Activation Rate Summary Card (SOP Target 75%) --}}
        <section
            aria-label="{{ __('accounts.summary_title') }}"
            class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_8px_rgba(15,23,42,0.05),0_1px_2px_rgba(15,23,42,0.03)]"
        >
            <div class="grid gap-[20px] lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-5">
                    <p class="text-[12px] font-semibold leading-[16px] text-[#64748b]">
                        {{ __('accounts.summary_title') }}
                    </p>
                    <div class="mt-[4px] flex flex-wrap items-baseline gap-[10px]">
                        <span class="text-[32px] font-extrabold leading-[32px] text-[#020617]">
                            {{ number_format($summary['rate'], 1, ',', '.') }}%
                        </span>
                        <span
                            class="text-[12px] font-bold leading-[16px] {{ $summary['meets_target'] ? 'text-[#047857]' : 'text-[#c2410c]' }}"
                        >
                            {{ $summary['meets_target']
                                ? __('accounts.target_met', ['target' => $targetPercent])
                                : __('accounts.target_unmet', ['target' => $targetPercent]) }}
                        </span>
                    </div>
                    <p class="mt-[6px] text-[12px] font-medium leading-[16px] text-[#475569]">
                        {{ __('accounts.summary_caption', ['active' => $summary['aktif'], 'total' => $summary['total']]) }}
                    </p>
                </div>

                <div class="lg:col-span-7">
                    <div
                        class="flex h-[12px] w-full gap-[4px] overflow-hidden rounded-full bg-[#f1f5f9]"
                        role="img"
                        aria-label="Proporsi status aktivasi: {{ $summary['aktif'] }} aktif, {{ $summary['belum_aktif'] }} belum aktif"
                    >
                        @if ($summary['aktif_pct'] > 0)
                            <div class="h-full rounded-l-full bg-[#10b981]" style="width: {{ $summary['aktif_pct'] }}%"></div>
                        @endif
                        @if ($summary['belum_pct'] > 0)
                            <div class="h-full rounded-r-full bg-[#cbd5e1]" style="width: {{ $summary['belum_pct'] }}%"></div>
                        @endif
                    </div>

                    <div class="mt-[14px] grid grid-cols-2 gap-[12px]">
                        <div>
                            <div class="flex items-center gap-[6px]">
                                <span class="size-[10px] shrink-0 rounded-full bg-[#10b981]"></span>
                                <span class="text-[12px] font-medium leading-[16px] text-[#475569]">
                                    {{ __('accounts.status_aktif') }}
                                </span>
                            </div>
                            <p class="mt-[2px] text-[18px] font-extrabold leading-[28px] text-[#020617]">
                                {{ $summary['aktif'] }}
                            </p>
                        </div>


                        <div>
                            <div class="flex items-center gap-[6px]">
                                <span class="size-[10px] shrink-0 rounded-full bg-[#cbd5e1]"></span>
                                <span class="text-[12px] font-medium leading-[16px] text-[#475569]">
                                    {{ __('accounts.status_belum_aktif') }}
                                </span>
                            </div>
                            <p class="mt-[2px] text-[18px] font-extrabold leading-[28px] text-[#020617]">
                                {{ $summary['belum_aktif'] }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Directory Card --}}
        <section class="overflow-hidden rounded-[16px] border border-slate-200/90 bg-white shadow-[0_4px_8px_rgba(15,23,42,0.05),0_1px_2px_rgba(15,23,42,0.03)]">
            {{-- Status Tabs --}}
            <div class="flex gap-[24px] overflow-x-auto border-b border-slate-200/80 px-[20px]">
                @foreach ($tabs as $tab)
                    @php
                        $isActiveTab = $statusFilter === $tab['key'];
                        $tabParams = array_filter([
                            'status' => $tab['key'] === 'all' ? null : $tab['key'],
                            'role' => $roleFilter === 'all' ? null : $roleFilter,
                            'q' => $search !== '' ? $search : null,
                        ], fn ($v) => $v !== null);
                    @endphp
                    <a
                        href="{{ route('admin.accounts.index', $tabParams) }}"
                        @if ($isActiveTab) aria-current="page" @endif
                        class="relative flex h-[48px] shrink-0 items-center gap-[8px] text-[13px] leading-[19.5px] transition {{ $isActiveTab ? 'font-bold text-[#020617]' : 'font-semibold text-[#64748b] hover:text-[#0f172a]' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span
                            class="rounded-[8px] px-[6px] py-[2px] text-[11px] font-bold leading-[16.5px] {{ $isActiveTab ? 'bg-[#fff7ed] text-[#9a3412]' : 'bg-[#f1f5f9] text-[#475569]' }}"
                        >
                            {{ $tab['count'] }}
                        </span>
                        @if ($isActiveTab)
                            <span class="absolute bottom-0 left-0 right-0 h-[2.5px] rounded-full bg-[#f97316]"></span>
                        @endif
                    </a>
                @endforeach
            </div>

            {{-- Search & Role Filter --}}
            <form
                method="GET"
                action="{{ route('admin.accounts.index') }}"
                class="flex flex-col gap-[12px] border-b border-[#f1f5f9] px-[20px] py-[14px] sm:flex-row sm:items-center"
            >
                @if ($statusFilter !== 'all')
                    <input type="hidden" name="status" value="{{ $statusFilter }}" />
                @endif

                <div class="relative flex-1">
                    <x-heroicon-o-magnifying-glass
                        class="pointer-events-none absolute left-[14px] top-1/2 size-[16px] -translate-y-1/2 text-[#64748b]"
                    />
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('accounts.search_placeholder') }}"
                        aria-label="{{ __('accounts.search_label') }}"
                        class="h-[44px] w-full rounded-[12px] border border-slate-200/90 bg-[#f8fafc]/70 pl-[40px] pr-[16px] text-[14px] font-medium text-[#0f172a] placeholder:text-[#64748b] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                    />
                </div>

                <div class="flex flex-wrap items-center gap-[8px]">
                    <label class="inline-flex h-[44px] items-center gap-[6px] rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px]">
                        <span class="font-medium text-[#64748b]">{{ __('accounts.filter_role_label') }}</span>
                        <select
                            name="role"
                            onchange="this.form.submit()"
                            class="border-0 bg-transparent p-0 pr-[20px] text-[12px] font-bold text-[#020617] focus:ring-0"
                        >
                            <option value="all" @selected($roleFilter === 'all')>{{ __('accounts.filter_role_all') }}</option>
                            @foreach ([Role::Siswa, Role::Ortu, Role::Guru] as $roleOption)
                                <option value="{{ $roleOption->value }}" @selected($roleFilter === $roleOption->value)>
                                    {{ $roleOption->label() }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <button
                        type="submit"
                        class="inline-flex h-[44px] items-center rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px] font-bold text-[#1e293b] transition hover:bg-slate-50"
                    >
                        {{ __('accounts.filter_submit') }}
                    </button>

                    @if ($search !== '' || $roleFilter !== 'all' || $statusFilter !== 'all')
                        <a
                            href="{{ route('admin.accounts.index') }}"
                            class="inline-flex h-[44px] items-center rounded-[12px] px-[10px] text-[12px] font-semibold text-[#64748b] hover:text-[#0f172a]"
                        >
                            {{ __('accounts.filter_reset') }}
                        </a>
                    @endif
                </div>
            </form>

            {{-- User Cards --}}
            <div class="grid grid-cols-1 gap-[14px] p-[16px] lg:grid-cols-2">
                @forelse ($users as $account)
                    @php
                        $status = $account->activation_status;
                        $roleLabel = $account->primaryRole()?->label() ?? '';
                        $subtitleParts = array_filter([$roleLabel, $account->class_name], fn (?string $v): bool => filled($v));
                        $badgeClasses = match ($status) {
                            ActivationStatus::Aktif => 'border-[#a7f3d0] bg-[#ecfdf5] text-[#065f46]',
                            default => 'border-[#e2e8f0] bg-[#f1f5f9] text-[#334155]',
                        };
                    @endphp
                    <article class="flex flex-col justify-between gap-[14px] rounded-[16px] border border-slate-200/90 bg-white p-[16px]">
                        <div>
                            <div class="flex items-start justify-between gap-[12px]">
                                <div class="flex min-w-0 items-start gap-[10px]">
                                    <div class="min-w-0">
                                        <h3 class="truncate text-[14px] font-bold leading-[20px] text-[#020617]">
                                            {{ $account->name }}
                                        </h3>
                                        <p class="mt-[2px] truncate text-[12px] font-medium leading-[16px] text-[#64748b]">
                                            {{ implode(' · ', $subtitleParts) }}
                                        </p>
                                    </div>
                                </div>

                                <span class="shrink-0 rounded-[8px] border px-[10px] py-[4px] text-[12px] font-bold leading-[16px] {{ $badgeClasses }}">
                                    {{ $status->label() }}
                                </span>
                            </div>

                            <dl class="mt-[10px] space-y-[6px] border-t border-[#f1f5f9] pt-[8px]">
                                <div class="flex items-center justify-between gap-[12px]">
                                    <dt class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                                        {{ __('accounts.field_username') }}
                                    </dt>
                                    <dd class="font-mono text-[12px] font-bold leading-[16px] text-[#0f172a]">
                                        {{ $account->username }}
                                    </dd>
                                </div>
                                <div class="flex items-center justify-between gap-[12px]">
                                    <dt class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                                        {{ __('accounts.field_email') }}
                                    </dt>
                                    <dd class="truncate text-[12px] leading-[16px] {{ filled($account->email) ? 'font-medium text-[#334155]' : 'font-semibold text-[#c2410c]' }}">
                                        {{ filled($account->email) ? $account->email : __('accounts.email_empty') }}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="flex flex-wrap items-center gap-[8px] border-t border-[#f1f5f9] pt-[10px]">
                            @if ($status === ActivationStatus::Aktif)
                                <span class="inline-flex items-center gap-[6px] px-[4px] text-[12px] font-semibold leading-[16px] text-[#64748b]">
                                    <x-heroicon-o-check-badge class="size-[16px] text-[#10b981]" />
                                    <span>{{ __('accounts.already_active') }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-[6px] px-[4px] text-[12px] font-semibold leading-[16px] text-[#64748b]">
                                    <x-heroicon-o-clock class="size-[16px] text-[#94a3b8]" />
                                    <span>{{ __('accounts.awaiting_registration') }}</span>
                                </span>
                            @endif

                            <button
                                type="button"
                                @click="openEditModal({{ $account->id }}, @js($account->name), @js($account->username), @js($account->email ?? ''), @js(route('admin.accounts.email', $account)))"
                                class="ml-auto inline-flex h-[44px] items-center gap-[6px] rounded-[12px] border px-[14px] text-[12px] font-bold leading-[16px] transition {{ filled($account->email) ? 'border-slate-200/90 bg-white text-[#475569] hover:bg-slate-50' : 'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412] hover:bg-[#ffedd5]' }}"
                            >
                                <x-heroicon-o-pencil-square class="size-[15px]" />
                                <span>{{ filled($account->email) ? __('accounts.btn_edit_email') : __('accounts.btn_complete_email') }}</span>
                            </button>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full rounded-[14px] border border-dashed border-slate-200 px-[20px] py-[36px] text-center">
                        <x-heroicon-o-users class="mx-auto size-[28px] text-[#94a3b8]" />
                        <p class="mt-[8px] text-[14px] font-semibold text-[#475569]">
                            {{ __('accounts.empty_list') }}
                        </p>
                    </div>
                @endforelse
            </div>

            {{-- Pagination Footer --}}
            <div class="flex flex-col items-center justify-between gap-[12px] border-t border-slate-200/80 bg-[#f8fafc]/40 px-[20px] py-[14px] sm:flex-row">
                <p class="text-[12px] font-medium leading-[16px] text-[#475569]">
                    {{ __('accounts.pagination_summary', [
                        'from' => $users->firstItem() ?? 0,
                        'to' => $users->lastItem() ?? 0,
                        'filtered' => $users->total(),
                        'total' => $summary['total'],
                    ]) }}
                </p>

                @if ($users->hasPages())
                    <div class="flex items-center gap-[6px]">
                        @if ($users->onFirstPage())
                            <span class="inline-flex h-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px] font-bold text-[#64748b] opacity-50">
                                {{ __('accounts.pagination_prev') }}
                            </span>
                        @else
                            <a
                                href="{{ $users->previousPageUrl() }}"
                                class="inline-flex h-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px] font-bold text-[#1e293b] hover:bg-slate-50"
                            >
                                {{ __('accounts.pagination_prev') }}
                            </a>
                        @endif

                        @foreach ($users->getUrlRange(max(1, $users->currentPage() - 2), min($users->lastPage(), $users->currentPage() + 2)) as $page => $url)
                            @if ($page === $users->currentPage())
                                <span class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-[#f97316] bg-[#fff7ed] text-[12px] font-bold text-[#9a3412]">
                                    {{ $page }}
                                </span>
                            @else
                                <a
                                    href="{{ $url }}"
                                    class="inline-flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[12px] font-bold text-[#334155] hover:bg-slate-50"
                                >
                                    {{ $page }}
                                </a>
                            @endif
                        @endforeach

                        @if ($users->hasMorePages())
                            <a
                                href="{{ $users->nextPageUrl() }}"
                                class="inline-flex h-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px] font-bold text-[#1e293b] hover:bg-slate-50"
                            >
                                {{ __('accounts.pagination_next') }}
                            </a>
                        @else
                            <span class="inline-flex h-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white px-[14px] text-[12px] font-bold text-[#64748b] opacity-50">
                                {{ __('accounts.pagination_next') }}
                            </span>
                        @endif
                    </div>
                @endif
            </div>
        </section>

        {{-- Import CSV Modal --}}
        <div
            x-show="importOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-[16px] backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="import-modal-title"
        >
            <div
                @click.outside="importOpen = false"
                class="max-h-[calc(100vh-32px)] w-full max-w-[520px] overflow-y-auto rounded-[16px] border border-slate-200 bg-white p-[24px] shadow-xl"
            >
                <div class="flex items-start justify-between gap-[12px]">
                    <div>
                        <h2 id="import-modal-title" class="text-[18px] font-extrabold text-[#020617]">
                            {{ __('accounts.import_modal_title') }}
                        </h2>
                        <p class="mt-[4px] text-[13px] font-medium text-[#475569]">
                            {{ __('accounts.import_modal_desc') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="importOpen = false"
                        aria-label="{{ __('accounts.cancel') }}"
                        class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 text-[#475569] hover:bg-slate-50"
                    >
                        <x-heroicon-o-x-mark class="size-[18px]" />
                    </button>
                </div>

                <div class="mt-[16px] flex items-start justify-between gap-[12px] rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] p-[14px]">
                    <div class="min-w-0">
                        <p class="text-[13px] font-bold text-[#9a3412]">{{ __('accounts.import_template_title') }}</p>
                        <p class="mt-[2px] text-[12px] font-medium leading-[17px] text-[#7c2d12]">{{ __('accounts.import_template_desc') }}</p>
                    </div>
                    <a
                        href="{{ route('admin.accounts.template') }}"
                        class="inline-flex h-[40px] shrink-0 items-center gap-[6px] rounded-[10px] border border-[#fdba74] bg-white px-[12px] text-[12px] font-bold text-[#9a3412] transition hover:bg-[#ffedd5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                    >
                        <x-heroicon-o-arrow-down-tray class="size-[15px]" />
                        <span>{{ __('accounts.import_template_button') }}</span>
                    </a>
                </div>

                <div class="mt-[12px] rounded-[12px] border border-slate-200 bg-[#f8fafc] p-[14px]">
                    <p class="text-[12px] font-bold text-[#0f172a]">{{ __('accounts.import_rules_title') }}</p>
                    <ul class="mt-[6px] list-disc space-y-[3px] pl-[18px] text-[12px] font-medium leading-[17px] text-[#475569]">
                        <li>{{ __('accounts.import_rule_role') }}</li>
                        <li>{{ __('accounts.import_rule_identifier') }}</li>
                        <li>{{ __('accounts.import_rule_nip') }}</li>
                        <li>{{ __('accounts.import_rule_email') }}</li>
                        <li>{{ __('accounts.import_rule_class') }}</li>
                    </ul>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.accounts.import') }}"
                    enctype="multipart/form-data"
                    class="mt-[18px] space-y-[14px]"
                >
                    @csrf
                    <div>
                        <label for="csv_file" class="block text-[13px] font-bold text-[#0f172a]">
                            {{ __('accounts.import_file_label') }}
                        </label>
                        <input
                            id="csv_file"
                            name="file"
                            type="file"
                            accept=".csv,.txt,text/csv"
                            required
                            class="mt-[6px] block w-full rounded-[12px] border border-slate-200 bg-[#f8fafc] px-[12px] py-[10px] text-[13px] text-[#334155] file:mr-[12px] file:rounded-[8px] file:border-0 file:bg-[#fff7ed] file:px-[10px] file:py-[6px] file:text-[12px] file:font-bold file:text-[#9a3412]"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-[8px] pt-[6px]">
                        <button
                            type="button"
                            @click="importOpen = false"
                            class="inline-flex h-[44px] items-center rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13px] font-bold text-[#334155] hover:bg-slate-50"
                        >
                            {{ __('accounts.cancel') }}
                        </button>
                        <button
                            type="submit"
                            class="inline-flex h-[44px] items-center gap-[8px] rounded-[12px] bg-[#f97316] px-[18px] text-[13px] font-extrabold text-[#0f172a] hover:bg-[#ea580c] hover:text-white"
                        >
                            <x-heroicon-o-arrow-up-tray class="size-[16px]" />
                            <span>{{ __('accounts.import_submit') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Create Account Modal --}}
        <div
            x-show="createOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-[16px] backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="create-modal-title"
        >
            <div
                @click.outside="createOpen = false"
                class="max-h-[calc(100vh-32px)] w-full max-w-[480px] overflow-y-auto rounded-[16px] border border-slate-200 bg-white p-[24px] shadow-xl"
            >
                <div class="flex items-start justify-between gap-[12px]">
                    <div>
                        <h2 id="create-modal-title" class="text-[18px] font-extrabold text-[#020617]">
                            {{ __('accounts.create_modal_title') }}
                        </h2>
                        <p class="mt-[4px] text-[13px] font-medium text-[#475569]">
                            {{ __('accounts.create_modal_desc') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="createOpen = false"
                        aria-label="{{ __('accounts.cancel') }}"
                        class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 text-[#475569] hover:bg-slate-50"
                    >
                        <x-heroicon-o-x-mark class="size-[18px]" />
                    </button>
                </div>

                @if ($errors->createAccount->any())
                    <div role="alert" class="mt-[14px] rounded-[12px] border border-[#fecaca] bg-[#fef2f2] px-[14px] py-[10px] text-[12px] font-semibold text-[#991b1b]">
                        <ul class="list-disc space-y-[2px] pl-[18px]">
                            @foreach ($errors->createAccount->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.accounts.store') }}" class="mt-[18px] space-y-[14px]">
                    @csrf

                    <fieldset>
                        <legend class="block text-[13px] font-bold text-[#0f172a]">{{ __('accounts.create_role_label') }}</legend>
                        <div class="mt-[6px] grid grid-cols-3 gap-[8px]">
                            @foreach ([Role::Siswa, Role::Ortu, Role::Guru] as $roleOption)
                                <label
                                    class="flex h-[44px] cursor-pointer items-center justify-center rounded-[12px] border text-[13px] font-bold transition"
                                    :class="createRole === '{{ $roleOption->value }}' ? 'border-[#f97316] bg-[#fff7ed] text-[#9a3412]' : 'border-slate-200 bg-white text-[#334155] hover:bg-slate-50'"
                                >
                                    <input type="radio" name="role" value="{{ $roleOption->value }}" x-model="createRole" class="sr-only" />
                                    <span>{{ $roleOption->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div>
                        <label for="create_identifier" class="block text-[13px] font-bold text-[#0f172a]">
                            <span x-show="createRole !== 'guru'">{{ __('accounts.create_identifier_label_nisn') }}</span>
                            <span x-show="createRole === 'guru'" x-cloak>{{ __('accounts.create_identifier_label_nip') }}</span>
                        </label>
                        <div class="mt-[6px] flex h-[46px] items-center overflow-hidden rounded-[12px] border border-slate-200 bg-[#f8fafc] focus-within:border-[#f97316] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#f97316]/20">
                            <span
                                x-show="createRole !== 'guru'"
                                x-text="createRole === 'ortu' ? '002' : '001'"
                                class="border-r border-slate-300/80 pl-[12px] pr-[10px] font-mono text-[13px] font-bold text-[#475569]"
                            ></span>
                            <input
                                id="create_identifier"
                                name="identifier"
                                type="text"
                                inputmode="numeric"
                                value="{{ old('identifier') }}"
                                required
                                :maxlength="createRole === 'guru' ? 30 : 10"
                                class="h-full w-full min-w-0 border-0 bg-transparent px-[12px] font-mono text-[14px] font-semibold text-[#0f172a] focus:outline-none focus:ring-0"
                            />
                        </div>
                        <p class="mt-[6px] text-[12px] font-medium text-[#64748b]">
                            <span x-show="createRole === 'siswa'">{{ __('accounts.create_identifier_hint_siswa') }}</span>
                            <span x-show="createRole === 'ortu'" x-cloak>{{ __('accounts.create_identifier_hint_ortu') }}</span>
                            <span x-show="createRole === 'guru'" x-cloak>{{ __('accounts.create_identifier_hint_guru') }}</span>
                        </p>
                    </div>

                    <div>
                        <label for="create_name" class="block text-[13px] font-bold text-[#0f172a]">{{ __('accounts.create_name_label') }}</label>
                        <input id="create_name" name="name" type="text" value="{{ old('name') }}" required maxlength="255" class="mt-[6px] block h-[46px] w-full rounded-[12px] border border-slate-200 bg-[#f8fafc] px-[12px] text-[14px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20" />
                    </div>

                    <div>
                        <label for="create_email" class="block text-[13px] font-bold text-[#0f172a]">{{ __('accounts.create_email_label') }}</label>
                        <input id="create_email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" placeholder="nama@gmail.com" class="mt-[6px] block h-[46px] w-full rounded-[12px] border border-slate-200 bg-[#f8fafc] px-[12px] text-[14px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20" />
                    </div>

                    <div x-show="createRole === 'siswa'">
                        <label for="create_class" class="block text-[13px] font-bold text-[#0f172a]">{{ __('accounts.create_class_label') }}</label>
                        <input id="create_class" name="class_name" type="text" value="{{ old('class_name') }}" maxlength="50" placeholder="cth. X RPL 1" :disabled="createRole !== 'siswa'" class="mt-[6px] block h-[46px] w-full rounded-[12px] border border-slate-200 bg-[#f8fafc] px-[12px] text-[14px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20" />
                    </div>

                    <div class="flex items-center justify-end gap-[8px] pt-[6px]">
                        <button
                            type="button"
                            @click="createOpen = false"
                            class="inline-flex h-[44px] items-center rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13px] font-bold text-[#334155] hover:bg-slate-50"
                        >
                            {{ __('accounts.cancel') }}
                        </button>
                        <button
                            type="submit"
                            class="inline-flex h-[44px] items-center gap-[8px] rounded-[12px] bg-[#f97316] px-[18px] text-[13px] font-extrabold text-[#0f172a] hover:bg-[#ea580c] hover:text-white"
                        >
                            <x-heroicon-o-user-plus class="size-[16px]" />
                            <span>{{ __('accounts.create_submit') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Edit Email Modal --}}
        <div
            x-show="editOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-[16px] backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-labelledby="edit-email-modal-title"
        >
            <div
                @click.outside="editOpen = false"
                class="w-full max-w-[440px] rounded-[16px] border border-slate-200 bg-white p-[24px] shadow-xl"
            >
                <div class="flex items-start justify-between gap-[12px]">
                    <div>
                        <h2 id="edit-email-modal-title" class="text-[18px] font-extrabold text-[#020617]">
                            {{ __('accounts.edit_email_modal_title') }}
                        </h2>
                        <p class="mt-[4px] text-[13px] font-medium text-[#475569]">
                            <span x-text="editUserName"></span> · <span class="font-mono" x-text="editUserUsername"></span>
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="editOpen = false"
                        aria-label="{{ __('accounts.cancel') }}"
                        class="inline-flex size-[36px] items-center justify-center rounded-[10px] border border-slate-200 text-[#475569] hover:bg-slate-50"
                    >
                        <x-heroicon-o-x-mark class="size-[18px]" />
                    </button>
                </div>

                <form method="POST" :action="editAction" class="mt-[18px] space-y-[14px]">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="edit_email_input" class="block text-[13px] font-bold text-[#0f172a]">
                            {{ __('accounts.field_email') }}
                        </label>
                        <input
                            id="edit_email_input"
                            name="email"
                            type="email"
                            x-model="editUserEmail"
                            required
                            class="mt-[6px] h-[44px] w-full rounded-[12px] border border-slate-200 bg-white px-[14px] text-[14px] font-medium text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                        />
                    </div>

                    <div class="flex items-center justify-end gap-[8px] pt-[6px]">
                        <button
                            type="button"
                            @click="editOpen = false"
                            class="inline-flex h-[44px] items-center rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13px] font-bold text-[#334155] hover:bg-slate-50"
                        >
                            {{ __('accounts.cancel') }}
                        </button>
                        <button
                            type="submit"
                            class="inline-flex h-[44px] items-center rounded-[12px] bg-[#f97316] px-[18px] text-[13px] font-extrabold text-[#0f172a] hover:bg-[#ea580c] hover:text-white"
                        >
                            {{ __('accounts.edit_email_submit') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin-layout>
