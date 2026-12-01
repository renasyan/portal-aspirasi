<x-pengirim-layout :title="__('auth.submitter_home_title')" active-nav="home">
    <section class="rounded-[16px] border border-slate-200/90 bg-white p-[16px] shadow-[0_2px_5px_rgba(15,23,42,0.04)]">
        <p class="text-[14px] font-bold text-[#020617]">
            {{ auth()->user()->name }} ({{ auth()->user()->username }})
        </p>
        <p class="mt-[4px] text-[12px] font-medium text-[#64748b]">
            {{ __('portal.submitter_placeholder_notice') }}
        </p>
    </section>
</x-pengirim-layout>
