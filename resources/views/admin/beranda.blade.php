<x-admin-layout :title="__('auth.admin_home_title')" active-nav="beranda">
    <section class="space-y-[16px]">
        <div>
            <h1 class="flex flex-wrap items-baseline gap-[8px]">
                <span class="text-[28px] font-extrabold leading-[35px] tracking-[-0.7px] text-[#020617]">
                    {{ __('portal.admin_heading_prefix') }}
                </span>
                <span class="-rotate-1 font-display text-[34px] font-bold leading-[42px] text-[#c2410c]">
                    {{ __('portal.admin_heading_accent') }}
                </span>
            </h1>
            <p class="mt-[4px] text-[14px] font-medium text-[#475569]">
                {{ auth()->user()->name }} ({{ auth()->user()->username }})
            </p>
        </div>

        <div class="rounded-[16px] border border-slate-200/90 bg-white p-[20px] shadow-[0_4px_8px_rgba(15,23,42,0.05)]">
            <p class="text-[14px] font-medium text-[#64748b]">
                {{ __('portal.admin_placeholder_notice') }}
            </p>
        </div>
    </section>
</x-admin-layout>
