<x-auth-layout :title="__('auth.forgot_header_title')">
    <div class="flex flex-1 flex-col justify-between lg:mx-auto lg:w-full lg:max-w-[440px] lg:flex-initial">
        <div>
            {{-- Header --}}
            <header class="grid grid-cols-[44px_1fr_44px] items-center border-b border-slate-200/70 pb-[14px]">
                <a
                    href="{{ route('login') }}"
                    aria-label="{{ __('auth.reset_back_aria') }}"
                    class="flex size-[44px] items-center justify-center rounded-[12px] border border-slate-200/90 bg-white text-[#0f172a] transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                >
                    <x-heroicon-o-chevron-left class="size-[20px]" />
                </a>

                <div class="text-center">
                    <p class="text-[14px] font-extrabold leading-[17.5px] tracking-[-0.35px] text-[#020617]">
                        {{ __('auth.forgot_header_title') }}
                    </p>
                    <p class="pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                        {{ __('auth.school_name') }}
                    </p>
                </div>

                <div class="flex size-[44px] items-center justify-center justify-self-end rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[#ea580c]">
                    <x-heroicon-o-academic-cap class="size-[20px]" />
                </div>
            </header>

            {{-- Hero --}}
            <section class="flex flex-col items-center justify-center py-[36px]">
                <div class="relative mb-[24px] size-[76px]" aria-hidden="true">
                    <div class="absolute -left-[5px] top-[1px] size-[68px] -rotate-6 rounded-[24px] border-2 border-white bg-[#dbeafe]"></div>
                    <div class="absolute left-[7px] top-[1px] size-[68px] rotate-6 rounded-[24px] border-2 border-white bg-[#ccfbf1]"></div>
                    <div class="absolute left-[4px] top-[4px] flex size-[68px] items-center justify-center rounded-[24px] border-2 border-white bg-[#ffedd5] text-[#ea580c] shadow-[0_4px_6px_rgba(0,0,0,0.08)]">
                        <x-heroicon-o-envelope class="size-[28px]" />
                    </div>
                </div>

                <h1 class="flex items-baseline justify-center gap-[6px] text-center">
                    <span class="text-[26px] font-extrabold leading-[31px] tracking-[-0.65px] text-[#020617]">
                        {{ __('auth.forgot_hero_prefix') }}
                    </span>
                    <span class="-rotate-2 font-display text-[36px] font-bold leading-[42px] text-[#c2410c]">
                        {{ __('auth.forgot_hero_accent') }}
                    </span>
                </h1>

                <p class="mt-[8px] max-w-[300px] text-center text-[13.5px] font-medium leading-[22px] text-[#475569]">
                    {{ __('auth.forgot_hero_subtitle') }}
                </p>
            </section>

            {{-- Session Status --}}
            @if (session('status'))
                <div class="mb-[14px] rounded-[12px] border border-[#a7f3d0] bg-[#ecfdf5] px-[14px] py-[10px] text-[13px] font-semibold text-[#065f46]">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Form Card --}}
            @php
                $forgotValidationMessages = [
                    'email_required' => __('auth.validation_email_required'),
                    'email_invalid' => __('auth.validation_email_invalid'),
                ];
            @endphp

            <form
                method="POST"
                action="{{ route('password.email') }}"
                novalidate
                x-data="{
                    messages: @js($forgotValidationMessages),
                    email: @js((string) old('email', '')),
                    touched: false,
                    clientError: '',
                    serverError: @js($errors->first('email') ?? ''),
                    get emailError() {
                        return this.clientError || this.serverError;
                    },
                    validateEmail() {
                        const val = this.email.trim();
                        if (!val) {
                            this.clientError = this.messages.email_required;
                        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                            this.clientError = this.messages.email_invalid;
                        } else {
                            this.clientError = '';
                        }
                    },
                    onEmailInput() {
                        this.serverError = '';
                        if (this.touched) {
                            this.validateEmail();
                        }
                    },
                    handleSubmit(event) {
                        this.touched = true;
                        this.validateEmail();
                        if (this.clientError) {
                            event.preventDefault();
                            this.$refs.emailInput?.focus();
                        }
                    }
                }"
                x-on:submit="handleSubmit($event)"
                class="w-full rounded-[16px] border border-slate-200/80 bg-white p-[20px] shadow-[0_10px_15px_rgba(15,23,42,0.07),0_2px_4px_rgba(15,23,42,0.03)]"
            >
                @csrf

                <div>
                    <label for="email" class="block text-[13px] font-bold leading-[19.5px] text-[#1e293b]">
                        {{ __('auth.email_label') }}
                    </label>
                    <div
                        class="mt-[6px] flex items-center rounded-[12px] border transition"
                        :class="emailError
                            ? 'border-[#dc2626] bg-[#fff1f2]/40 focus-within:border-[#dc2626] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#dc2626]/20'
                            : 'border-slate-200/90 bg-[#f8fafc]/70 focus-within:border-[#f97316] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                    >
                        <span class="flex pl-[14px] text-[#94a3b8]">
                            <x-heroicon-o-envelope class="size-[20px]" />
                        </span>
                        <input
                            x-ref="emailInput"
                            id="email"
                            type="email"
                            name="email"
                            x-model="email"
                            x-on:input="onEmailInput()"
                            x-on:blur="touched = true; validateEmail()"
                            :aria-invalid="emailError ? 'true' : 'false'"
                            aria-describedby="forgot-email-error"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="{{ __('auth.placeholder_email') }}"
                            class="h-[50px] w-full border-0 bg-transparent pl-[12px] pr-[14px] text-[14px] font-semibold text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:ring-0"
                        />
                    </div>
                    <p
                        id="forgot-email-error"
                        x-show="emailError !== ''"
                        x-cloak
                        role="alert"
                        class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                    >
                        <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                        <span x-text="emailError"></span>
                    </p>
                    <noscript>
                        <x-input-error :messages="$errors->get('email')" class="mt-[6px]" />
                    </noscript>
                </div>

                <div class="mt-[24px] flex items-center justify-between">
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-[44px] items-center rounded-[8px] px-[4px] text-[13px] font-semibold leading-[19.5px] text-[#475569] transition hover:text-[#0f172a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                    >
                        {{ __('auth.relogin_link') }}
                    </a>

                    <button
                        type="submit"
                        class="inline-flex h-[48px] items-center justify-center rounded-[12px] bg-[#f97316] px-[24px] text-[15px] font-extrabold leading-[22.5px] text-[#0f172a] shadow-[0_10px_11px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 focus-visible:ring-offset-2"
                    >
                        {{ __('auth.send_reset_link_button') }}
                    </button>
                </div>
            </form>
        </div>

        <footer class="pt-[20px] text-center">
            <p class="text-[12px] font-medium leading-[16px] text-[#64748b]">
                {{ __('auth.activation_help_footer') }}
            </p>
        </footer>
    </div>
</x-auth-layout>
