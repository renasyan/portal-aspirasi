@php
    $initialRole = old('account_type', 'siswa');
    $initialIdentifier = (string) old('identifier', '');

    $roleConfig = [
        'siswa' => [
            'label' => __('auth.role_siswa'),
            'prefix' => '001',
            'placeholder' => __('auth.placeholder_nisn'),
            'inputmode' => 'numeric',
        ],
        'ortu' => [
            'label' => __('auth.role_ortu'),
            'prefix' => '002',
            'placeholder' => __('auth.placeholder_nisn'),
            'inputmode' => 'numeric',
        ],
        'guru' => [
            'label' => __('auth.role_guru'),
            'prefix' => '',
            'placeholder' => __('auth.placeholder_nip'),
            'inputmode' => 'numeric',
        ],
    ];

    if (! array_key_exists($initialRole, $roleConfig)) {
        $initialRole = 'siswa';
    }
@endphp

<x-auth-layout :title="__('register.header_title')">
    {{-- Header (Mobile Only; Desktop uses split-screen left panel) --}}
    <header class="grid w-full shrink-0 grid-cols-[44px_1fr_44px] items-center border-b border-slate-200/70 pb-[14px] lg:hidden">
        <div class="h-[44px] w-[44px]" aria-hidden="true"></div>

        <div class="flex flex-col items-center text-center">
            <span class="text-[14px] font-extrabold leading-[17.5px] tracking-[-0.35px] text-[#020617]">
                {{ __('register.header_title') }}
            </span>
            <span class="mt-[2px] text-[12px] font-medium leading-[16px] text-slate-500">
                {{ __('auth.school_name') }}
            </span>
        </div>

        <div class="flex h-[44px] w-[44px] items-center justify-center justify-self-end rounded-[12px] border border-[#fed7aa] bg-[#fff7ed]" aria-hidden="true">
            <img
                src="{{ asset('images/auth/header-school-badge.svg') }}"
                width="20"
                height="20"
                alt=""
                class="block shrink-0"
            />
        </div>
    </header>

    {{-- Responsive Split-Screen Container (Mobile: vertical stack, Desktop lg+: 12-col split) --}}
    <div class="flex w-full flex-1 flex-col lg:grid lg:flex-initial lg:grid-cols-12 lg:items-center lg:gap-12">
        {{-- Left Column (Desktop): Branding Panel + Hero --}}
        <section class="flex h-[380px] w-full shrink-0 flex-col items-center justify-center py-[40px] lg:col-span-6 lg:h-auto lg:items-start lg:justify-start lg:py-0">
            {{-- Desktop Brand Badge --}}
            <div class="mb-7 hidden items-center gap-3 lg:flex">
                <div class="flex size-[44px] items-center justify-center rounded-[12px] border border-[#fed7aa] bg-[#fff7ed]" aria-hidden="true">
                    <img
                        src="{{ asset('images/auth/header-school-badge.svg') }}"
                        width="22"
                        height="22"
                        alt=""
                        class="block shrink-0"
                    />
                </div>
                <div>
                    <p class="text-[15px] font-extrabold leading-[19px] tracking-[-0.35px] text-[#020617]">
                        Portal Aspirasi
                    </p>
                    <p class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                        {{ __('auth.school_name') }}
                    </p>
                </div>
            </div>

            <div class="relative mb-[24px] h-[72px] w-[172px] shrink-0" aria-hidden="true">
                {{-- Left avatar card --}}
                <div class="absolute left-0 top-[2px] flex h-[58px] w-[58px] -rotate-3 items-start justify-center overflow-hidden rounded-[20px] border-2 border-white bg-[#dbeafe] shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
                    <img
                        src="{{ asset('images/auth/avatar-left.svg') }}"
                        width="48"
                        height="48"
                        alt=""
                        class="block shrink-0"
                    />
                </div>

                {{-- Right avatar card --}}
                <div class="absolute right-0 top-[2px] flex h-[58px] w-[58px] rotate-3 items-start justify-center overflow-hidden rounded-[20px] border-2 border-white bg-[#ccfbf1] shadow-[0_1px_2px_rgba(0,0,0,0.05)]">
                    <img
                        src="{{ asset('images/auth/avatar-right.svg') }}"
                        width="48"
                        height="48"
                        alt=""
                        class="block shrink-0"
                    />
                </div>

                {{-- Center avatar card --}}
                <div class="absolute left-[50px] top-0 z-10 flex h-[72px] w-[72px] items-start justify-center overflow-hidden rounded-[24px] border-2 border-white bg-[#ffedd5] shadow-[0_4px_6px_-1px_rgba(0,0,0,0.1),0_2px_4px_-2px_rgba(0,0,0,0.1)]">
                    <img
                        src="{{ asset('images/auth/avatar-center.svg') }}"
                        width="56"
                        height="56"
                        alt=""
                        class="block shrink-0"
                    />
                </div>
            </div>

            <h1 class="text-center text-[26px] font-extrabold leading-[30.68px] tracking-[-0.65px] text-[#020617] lg:text-left lg:text-[36px] lg:leading-[42px]">
                {{ __('register.hero_prefix') }}
                <span class="ml-0.5 inline-block -rotate-2 align-baseline font-display text-[36px] font-bold leading-[42.48px] tracking-[-0.65px] text-[#c2410c] lg:text-[46px] lg:leading-[50px]">
                    {{ __('register.hero_accent') }}
                </span>
            </h1>

            <p class="mt-[8px] max-w-[295px] text-center text-[13.5px] font-medium leading-[21.938px] text-[#475569] lg:mt-3 lg:max-w-[420px] lg:text-left lg:text-[15px] lg:leading-[24px]">
                {{ __('register.hero_subtitle') }}
            </p>

            {{-- Desktop SLA & Transparency Points --}}
            <div class="mt-8 hidden w-full max-w-[420px] space-y-3 lg:block">
                <div class="flex items-start gap-3 rounded-[14px] border border-[#99f6e4] bg-[#f0fdfa] p-3.5">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-[10px] border border-[#99f6e4] bg-white text-[#0f766e]">
                        <x-heroicon-o-clock class="size-[17px]" />
                    </span>
                    <div>
                        <p class="text-[13px] font-bold text-[#115e59]">Target respon 3×24 jam kerja</p>
                        <p class="mt-0.5 text-[12px] font-medium leading-[18px] text-[#134e4a]">
                            Aspirasi ditinjau oleh Unit Penanggung Jawab dan divalidasi langsung oleh Kepala Sekolah.
                        </p>
                    </div>
                </div>

                <div class="flex items-start gap-3 rounded-[14px] border border-slate-200/80 bg-white/85 p-3.5">
                    <span class="mt-0.5 flex size-8 shrink-0 items-center justify-center rounded-[10px] border border-[#fed7aa] bg-[#fff7ed] text-[#c2410c]">
                        <x-heroicon-o-document-check class="size-[17px]" />
                    </span>
                    <div>
                        <p class="text-[13px] font-bold text-[#020617]">Transparan dengan bukti selesai</p>
                        <p class="mt-0.5 text-[12px] font-medium leading-[18px] text-[#475569]">
                            Setiap aspirasi mendapat kode tiket dan riwayat tindak lanjut yang bisa dipantau kapan saja.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        {{-- Right Column (Desktop): Form Card + Footer --}}
        <main class="flex w-full flex-1 flex-col justify-between lg:col-span-6 lg:mx-auto lg:w-full lg:max-w-[420px] lg:flex-initial">
            <div class="w-full rounded-[16px] border border-slate-200/80 bg-white p-[20px] shadow-[0_10px_15px_rgba(15,23,42,0.07),0_2px_4px_rgba(15,23,42,0.03)] lg:rounded-[20px] lg:p-7">
                <div class="mb-5 hidden lg:block">
                    <h2 class="text-[20px] font-extrabold leading-[26px] tracking-[-0.4px] text-[#020617]">
                        {{ __('register.card_title') }}
                    </h2>
                    <p class="mt-1 text-[13px] font-medium text-[#64748b]">
                        {{ __('register.card_subtitle') }}
                    </p>
                </div>

                <x-auth-session-status class="mb-4 text-[13px] font-medium text-emerald-700" :status="session('status')" />

            @php
                $validationMessages = [
                    'nisn_required' => __('auth.validation_nisn_required'),
                    'nisn_numeric' => __('auth.validation_nisn_numeric'),
                    'nisn_length' => __('auth.validation_nisn_length'),
                    'nip_required' => __('auth.validation_nip_required'),
                    'nip_numeric' => __('auth.validation_nip_numeric'),
                ];
            @endphp

            <form
                method="POST"
                action="{{ route('register') }}"
                novalidate
                x-data="{
                    roles: @js($roleConfig),
                    messages: @js($validationMessages),
                    accountType: @js($initialRole),
                    roleMenuOpen: false,
                    identifier: @js($initialIdentifier),
                    touched: { identifier: false },
                    clientErrors: { identifier: '' },
                    serverErrors: {
                        identifier: @js($errors->first('identifier') ?: ($errors->first('account_type') ?: '')),
                    },
                    get activeRole() {
                        return this.roles[this.accountType] ?? this.roles.siswa;
                    },
                    get identifierError() {
                        return this.clientErrors.identifier || this.serverErrors.identifier;
                    },
                    validateIdentifier() {
                        const val = this.identifier.trim();
                        const isNisn = this.accountType === 'siswa' || this.accountType === 'ortu';
                        if (!val) {
                            this.clientErrors.identifier = isNisn ? this.messages.nisn_required : this.messages.nip_required;
                        } else if (!/^\d+$/.test(val)) {
                            this.clientErrors.identifier = isNisn ? this.messages.nisn_numeric : this.messages.nip_numeric;
                        } else if (isNisn && val.length !== 10) {
                            this.clientErrors.identifier = this.messages.nisn_length;
                        } else {
                            this.clientErrors.identifier = '';
                        }
                    },
                    onIdentifierInput() {
                        this.serverErrors.identifier = '';
                        if (this.touched.identifier) {
                            this.validateIdentifier();
                        }
                    },
                    selectRole(key) {
                        this.accountType = key;
                        this.roleMenuOpen = false;
                        this.serverErrors.identifier = '';
                        if (this.touched.identifier) {
                            this.validateIdentifier();
                        }
                    },
                    handleSubmit(event) {
                        this.touched.identifier = true;
                        this.validateIdentifier();
                        if (this.clientErrors.identifier) {
                            event.preventDefault();
                            this.$refs.identifierInput?.focus();
                        }
                    }
                }"
                x-on:submit="handleSubmit($event)"
            >
                @csrf
                <input type="hidden" name="account_type" :value="accountType" />

                {{-- Identitas akun --}}
                <div class="pt-[4px]">
                    <label for="identifier" class="block text-[13px] font-bold leading-[19.5px] text-[#1e293b]">
                        {{ __('auth.username_label') }}
                    </label>

                    <div class="mt-[6px] grid grid-cols-[118px_1fr] gap-[8px]">
                        {{-- Role dropdown --}}
                        <div class="relative h-[50px]" x-on:click.outside="roleMenuOpen = false" x-on:keydown.escape.window="roleMenuOpen = false">
                            <button
                                id="account_type"
                                type="button"
                                x-on:click="roleMenuOpen = !roleMenuOpen"
                                aria-haspopup="listbox"
                                :aria-expanded="roleMenuOpen.toString()"
                                aria-label="{{ __('auth.account_type_aria') }}"
                                class="flex h-[50px] w-full items-center justify-between rounded-[12px] border border-slate-200/90 bg-slate-50/70 pl-[14px] pr-[10px] text-left text-[14px] font-semibold leading-[20px] text-[#0f172a] transition hover:bg-slate-100/70 focus:border-[#f97316] focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#f97316]/20"
                            >
                                <span x-text="activeRole.label" class="truncate"></span>
                                <img
                                    src="{{ asset('images/auth/chevron-down.svg') }}"
                                    width="16"
                                    height="16"
                                    alt=""
                                    aria-hidden="true"
                                    class="block shrink-0 transition-transform duration-150"
                                    :class="roleMenuOpen ? 'rotate-180' : ''"
                                />
                            </button>

                            <ul
                                x-show="roleMenuOpen"
                                x-cloak
                                x-transition.opacity.duration.120ms
                                role="listbox"
                                aria-label="{{ __('auth.account_type_aria') }}"
                                class="absolute left-0 top-[56px] z-20 w-[148px] overflow-hidden rounded-[12px] border border-slate-200/90 bg-white p-1 shadow-[0_10px_20px_rgba(15,23,42,0.12)]"
                            >
                                @foreach ($roleConfig as $roleKey => $roleMeta)
                                    <li role="option" :aria-selected="(accountType === '{{ $roleKey }}').toString()">
                                        <button
                                            type="button"
                                            x-on:click="selectRole('{{ $roleKey }}')"
                                            class="flex w-full items-center justify-between rounded-[8px] px-3 py-2 text-left text-[13.5px] font-semibold transition"
                                            :class="accountType === '{{ $roleKey }}' ? 'bg-[#fff7ed] text-[#c2410c]' : 'text-[#0f172a] hover:bg-slate-50'"
                                        >
                                            <span>{{ $roleMeta['label'] }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        {{-- Prefix + Identifier input --}}
                        <div
                            class="flex h-[50px] items-center overflow-hidden rounded-[12px] border transition"
                            :class="identifierError
                                ? 'border-[#dc2626] bg-[#fff1f2]/40 focus-within:border-[#dc2626] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#dc2626]/20'
                                : 'border-slate-200/90 bg-slate-50/70 focus-within:border-[#f97316] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                        >
                            <template x-if="activeRole.prefix !== ''">
                                <div class="flex shrink-0 items-center">
                                    <span
                                        x-text="activeRole.prefix"
                                        class="pl-[12px] pr-[10px] font-mono text-[13px] font-bold leading-[19.5px] text-[#475569]"
                                    ></span>
                                    <span class="h-[20px] w-px bg-slate-300/80" aria-hidden="true"></span>
                                </div>
                            </template>

                            <input
                                x-ref="identifierInput"
                                id="identifier"
                                name="identifier"
                                type="text"
                                x-model="identifier"
                                x-on:input="onIdentifierInput()"
                                x-on:blur="touched.identifier = true; validateIdentifier()"
                                :placeholder="activeRole.placeholder"
                                :inputmode="activeRole.inputmode"
                                :aria-invalid="identifierError ? 'true' : 'false'"
                                aria-describedby="identifier-error"
                                required
                                autocomplete="username"
                                class="h-full w-full min-w-0 border-0 bg-transparent px-[10px] text-[14px] font-semibold text-[#0f172a] placeholder:font-semibold placeholder:text-[#94a3b8] focus:outline-none focus:ring-0"
                            />
                        </div>
                    </div>

                    <p
                        id="identifier-error"
                        x-show="identifierError !== ''"
                        x-cloak
                        role="alert"
                        class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                    >
                        <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                        <span x-text="identifierError"></span>
                    </p>
                    <noscript>
                        <x-input-error :messages="$errors->get('identifier')" class="mt-[6px]" />
                    </noscript>
                </div>

                {{-- Action Row --}}
                <div class="flex items-center justify-between gap-[12px] pt-[24px]">
                    <p class="text-[13px] font-medium leading-[19.5px] text-[#64748b]">
                        {{ __('register.have_account') }}
                        <a
                            href="{{ route('login') }}"
                            class="inline-flex min-h-[44px] items-center rounded-[8px] px-[2px] font-bold text-[#c2410c] transition hover:text-[#9a3412] focus:outline-none focus:ring-2 focus:ring-[#f97316]/30"
                        >
                            {{ __('register.login_link') }}
                        </a>
                    </p>

                    <button
                        type="submit"
                        class="inline-flex h-[48px] shrink-0 items-center justify-center rounded-[12px] bg-[#f97316] px-[28px] text-[15px] font-extrabold leading-[22.5px] text-[#0f172a] shadow-[0_10px_20px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus:outline-none focus:ring-2 focus:ring-[#f97316] focus:ring-offset-2 active:bg-[#c2410c]"
                    >
                        {{ __('register.submit_button') }}
                    </button>
                </div>
            </form>
        </div>

        {{-- Footer --}}
        <footer class="pt-[20px] text-center">
            <p class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                {{ __('register.footer_text') }}
            </p>
        </footer>
    </main>
    </div>
</x-auth-layout>
