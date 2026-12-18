@php
    $prefilledEmail = old('email', $request->email);
    $showEmailInput = blank($prefilledEmail) || $errors->has('email');
    $isActivation = $isActivation ?? false;
    $pageTitle = $isActivation ? __('register.activate_header_title') : __('auth.reset_header_title');
@endphp

<x-auth-layout :title="$pageTitle">
    <div class="flex flex-1 flex-col justify-between lg:mx-auto lg:w-full lg:max-w-[440px] lg:flex-initial">
        <div>
            {{-- Header (Figma 340:5) --}}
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
                        {{ $pageTitle }}
                    </p>
                    <p class="pt-[2px] text-[12px] font-medium leading-[16px] text-[#64748b]">
                        {{ __('auth.school_name') }}
                    </p>
                </div>

                <div class="flex size-[44px] items-center justify-center justify-self-end rounded-[12px] border border-[#fed7aa] bg-[#fff7ed] text-[#ea580c]">
                    <x-heroicon-o-academic-cap class="size-[20px]" />
                </div>
            </header>

            {{-- Hero (Figma 340:21) --}}
            <section class="flex flex-col items-center justify-center py-[36px]">
                <div class="relative mb-[24px] size-[76px]" aria-hidden="true">
                    <div class="absolute -left-[5px] top-[1px] size-[68px] -rotate-6 rounded-[24px] border-2 border-white bg-[#dbeafe]"></div>
                    <div class="absolute left-[7px] top-[1px] size-[68px] rotate-6 rounded-[24px] border-2 border-white bg-[#ccfbf1]"></div>
                    <div class="absolute left-[4px] top-[4px] flex size-[68px] items-center justify-center rounded-[24px] border-2 border-white bg-[#ffedd5] text-[#ea580c] shadow-[0_4px_6px_rgba(0,0,0,0.08)]">
                        <x-heroicon-o-key class="size-[28px]" />
                    </div>
                </div>

                <h1 class="flex items-baseline justify-center gap-[6px] text-center">
                    <span class="text-[26px] font-extrabold leading-[31px] tracking-[-0.65px] text-[#020617]">
                        {{ $isActivation ? __('register.activate_hero_prefix') : __('auth.reset_hero_prefix') }}
                    </span>
                    <span class="-rotate-2 font-display text-[36px] font-bold leading-[42px] text-[#c2410c]">
                        {{ $isActivation ? __('register.activate_hero_accent') : __('auth.reset_hero_accent') }}
                    </span>
                </h1>

                <p class="mt-[8px] max-w-[290px] text-center text-[13.5px] font-medium leading-[22px] text-[#475569]">
                    {{ $isActivation ? __('register.activate_hero_subtitle') : __('auth.reset_hero_subtitle') }}
                </p>
            </section>

            {{-- Form Card (Figma 340:40) --}}
            @php
                $resetValidationMessages = [
                    'email_required' => __('auth.validation_email_required'),
                    'email_invalid' => __('auth.validation_email_invalid'),
                    'password_required' => __('auth.validation_password_required'),
                    'password_min' => __('auth.validation_password_min'),
                    'password_number' => __('auth.validation_password_number'),
                    'confirm_required' => __('auth.validation_password_confirm_required'),
                    'confirm_mismatch' => __('auth.validation_password_confirm_mismatch'),
                ];
            @endphp

            <form
                method="POST"
                action="{{ route('password.store') }}"
                novalidate
                x-data="{
                    messages: @js($resetValidationMessages),
                    showEmailInput: @js($showEmailInput),
                    email: @js((string) $prefilledEmail),
                    password: '',
                    passwordConfirmation: '',
                    showPassword: false,
                    showConfirm: false,
                    touched: { email: false, password: false, confirm: false },
                    clientErrors: { email: '', password: '', confirm: '' },
                    serverErrors: {
                        email: @js($errors->first('email') ?? ''),
                        password: @js($errors->first('password') ?? ''),
                        confirm: @js($errors->first('password_confirmation') ?? ''),
                    },
                    get hasMinLength() { return this.password.length >= 8; },
                    get hasNumber() { return /\d/.test(this.password); },
                    get emailError() { return this.clientErrors.email || this.serverErrors.email; },
                    get passwordError() { return this.clientErrors.password || this.serverErrors.password; },
                    get confirmError() { return this.clientErrors.confirm || this.serverErrors.confirm; },
                    validateEmail() {
                        if (!this.showEmailInput) {
                            this.clientErrors.email = '';
                            return;
                        }
                        const val = this.email.trim();
                        if (!val) {
                            this.clientErrors.email = this.messages.email_required;
                        } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val)) {
                            this.clientErrors.email = this.messages.email_invalid;
                        } else {
                            this.clientErrors.email = '';
                        }
                    },
                    validatePassword() {
                        if (!this.password) {
                            this.clientErrors.password = this.messages.password_required;
                        } else if (!this.hasMinLength) {
                            this.clientErrors.password = this.messages.password_min;
                        } else if (!this.hasNumber) {
                            this.clientErrors.password = this.messages.password_number;
                        } else {
                            this.clientErrors.password = '';
                        }
                    },
                    validateConfirm() {
                        if (!this.passwordConfirmation) {
                            this.clientErrors.confirm = this.messages.confirm_required;
                        } else if (this.passwordConfirmation !== this.password) {
                            this.clientErrors.confirm = this.messages.confirm_mismatch;
                        } else {
                            this.clientErrors.confirm = '';
                        }
                    },
                    handleSubmit(event) {
                        this.touched.email = true;
                        this.touched.password = true;
                        this.touched.confirm = true;
                        this.validateEmail();
                        this.validatePassword();
                        this.validateConfirm();
                        if (this.clientErrors.email || this.clientErrors.password || this.clientErrors.confirm) {
                            event.preventDefault();
                            if (this.clientErrors.email) {
                                this.$refs.emailInput?.focus();
                            } else if (this.clientErrors.password) {
                                this.$refs.passwordInput?.focus();
                            } else if (this.clientErrors.confirm) {
                                this.$refs.confirmInput?.focus();
                            }
                        }
                    }
                }"
                x-on:submit="handleSubmit($event)"
                class="w-full rounded-[16px] border border-slate-200/80 bg-white p-[20px] shadow-[0_10px_15px_rgba(15,23,42,0.07),0_2px_4px_rgba(15,23,42,0.03)]"
            >
                @csrf

                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                @if ($showEmailInput)
                    <div class="mb-[16px]">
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
                                x-on:input="serverErrors.email = ''; if (touched.email) validateEmail()"
                                x-on:blur="touched.email = true; validateEmail()"
                                :aria-invalid="emailError ? 'true' : 'false'"
                                aria-describedby="reset-email-error"
                                required
                                autocomplete="username"
                                placeholder="{{ __('auth.placeholder_email') }}"
                                class="h-[50px] w-full border-0 bg-transparent pl-[12px] pr-[14px] text-[14px] font-semibold text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:ring-0"
                            />
                        </div>
                        <p
                            id="reset-email-error"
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
                @else
                    <input type="hidden" name="email" value="{{ $prefilledEmail }}">
                @endif

                <x-input-error :messages="$errors->get('token')" class="mb-[12px]" />

                {{-- Kata sandi baru --}}
                <div>
                    <label for="password" class="block text-[13px] font-bold leading-[19.5px] text-[#1e293b]">
                        {{ __('auth.new_password_label') }}
                    </label>
                    <div
                        class="mt-[6px] flex items-center rounded-[12px] border transition"
                        :class="passwordError
                            ? 'border-[#dc2626] bg-[#fff1f2]/40 focus-within:border-[#dc2626] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#dc2626]/20'
                            : 'border-slate-200/90 bg-[#f8fafc]/70 focus-within:border-[#f97316] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                    >
                        <span class="flex pl-[14px] text-[#94a3b8]">
                            <x-heroicon-o-lock-closed class="size-[20px]" />
                        </span>
                        <input
                            x-ref="passwordInput"
                            id="password"
                            name="password"
                            x-model="password"
                            x-on:input="serverErrors.password = ''; if (touched.password) validatePassword(); if (touched.confirm) validateConfirm()"
                            x-on:blur="touched.password = true; validatePassword()"
                            :type="showPassword ? 'text' : 'password'"
                            :aria-invalid="passwordError ? 'true' : 'false'"
                            aria-describedby="reset-password-error"
                            required
                            autofocus
                            autocomplete="new-password"
                            placeholder="{{ __('auth.placeholder_new_password') }}"
                            class="h-[50px] w-full border-0 bg-transparent pl-[12px] pr-[8px] text-[14px] font-semibold text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:ring-0"
                        />
                        <button
                            type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? '{{ __('auth.toggle_password_hide') }}' : '{{ __('auth.toggle_new_password_aria') }}'"
                            class="mr-[4px] flex size-[44px] shrink-0 items-center justify-center rounded-[8px] text-[#64748b] transition hover:text-[#0f172a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-eye x-show="!showPassword" class="size-[20px]" />
                            <x-heroicon-o-eye-slash x-show="showPassword" x-cloak class="size-[20px]" />
                        </button>
                    </div>

                    <div class="mt-[8px] flex items-center gap-[14px] text-[12px] font-medium leading-[16px]">
                        <span :class="hasMinLength ? 'text-[#059669]' : 'text-[#64748b]'">
                            <span x-text="hasMinLength ? '●' : '○'">○</span>
                            {{ __('auth.password_hint_min') }}
                        </span>
                        <span :class="hasNumber ? 'text-[#059669]' : 'text-[#64748b]'">
                            <span x-text="hasNumber ? '●' : '○'">○</span>
                            {{ __('auth.password_hint_number') }}
                        </span>
                    </div>

                    <p
                        id="reset-password-error"
                        x-show="passwordError !== ''"
                        x-cloak
                        role="alert"
                        class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                    >
                        <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                        <span x-text="passwordError"></span>
                    </p>
                    <noscript>
                        <x-input-error :messages="$errors->get('password')" class="mt-[6px]" />
                    </noscript>
                </div>

                {{-- Ulangi kata sandi baru --}}
                <div class="mt-[16px]">
                    <label for="password_confirmation" class="block text-[13px] font-bold leading-[19.5px] text-[#1e293b]">
                        {{ __('auth.confirm_password_label') }}
                    </label>
                    <div
                        class="mt-[6px] flex items-center rounded-[12px] border transition"
                        :class="confirmError
                            ? 'border-[#dc2626] bg-[#fff1f2]/40 focus-within:border-[#dc2626] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#dc2626]/20'
                            : 'border-slate-200/90 bg-[#f8fafc]/70 focus-within:border-[#f97316] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#f97316]/20'"
                    >
                        <span class="flex pl-[14px] text-[#94a3b8]">
                            <x-heroicon-o-shield-check class="size-[20px]" />
                        </span>
                        <input
                            x-ref="confirmInput"
                            id="password_confirmation"
                            name="password_confirmation"
                            x-model="passwordConfirmation"
                            x-on:input="serverErrors.confirm = ''; if (touched.confirm) validateConfirm()"
                            x-on:blur="touched.confirm = true; validateConfirm()"
                            :type="showConfirm ? 'text' : 'password'"
                            :aria-invalid="confirmError ? 'true' : 'false'"
                            aria-describedby="reset-confirm-error"
                            required
                            autocomplete="new-password"
                            placeholder="{{ __('auth.placeholder_confirm_password') }}"
                            class="h-[50px] w-full border-0 bg-transparent pl-[12px] pr-[8px] text-[14px] font-semibold text-[#0f172a] placeholder:text-[#94a3b8] focus:outline-none focus:ring-0"
                        />
                        <button
                            type="button"
                            @click="showConfirm = !showConfirm"
                            :aria-label="showConfirm ? '{{ __('auth.toggle_password_hide') }}' : '{{ __('auth.toggle_confirm_password_aria') }}'"
                            class="mr-[4px] flex size-[44px] shrink-0 items-center justify-center rounded-[8px] text-[#64748b] transition hover:text-[#0f172a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                        >
                            <x-heroicon-o-eye x-show="!showConfirm" class="size-[20px]" />
                            <x-heroicon-o-eye-slash x-show="showConfirm" x-cloak class="size-[20px]" />
                        </button>
                    </div>

                    <p
                        id="reset-confirm-error"
                        x-show="confirmError !== ''"
                        x-cloak
                        role="alert"
                        class="mt-[6px] flex items-start gap-[6px] text-[12px] font-semibold leading-[16px] text-[#dc2626]"
                    >
                        <x-heroicon-o-exclamation-triangle class="mt-[1px] size-[14px] shrink-0 text-[#dc2626]" aria-hidden="true" />
                        <span x-text="confirmError"></span>
                    </p>
                    <noscript>
                        <x-input-error :messages="$errors->get('password_confirmation')" class="mt-[6px]" />
                    </noscript>
                </div>

                {{-- Action row --}}
                <div class="mt-[24px] flex items-center justify-between">
                    <a
                        href="{{ route('login') }}"
                        class="inline-flex min-h-[44px] items-center rounded-[8px] px-[4px] text-[13px] font-semibold leading-[19.5px] text-[#475569] transition hover:text-[#0f172a] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60"
                    >
                        {{ __('auth.relogin_link') }}
                    </a>

                    <button
                        type="submit"
                        class="inline-flex h-[48px] items-center justify-center rounded-[12px] bg-[#f97316] px-[28px] text-[15px] font-extrabold leading-[22.5px] text-[#0f172a] shadow-[0_10px_11px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60 focus-visible:ring-offset-2"
                    >
                        {{ $isActivation ? __('register.activate_button') : __('auth.save_password_button') }}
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
