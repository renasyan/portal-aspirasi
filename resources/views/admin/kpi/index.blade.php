@php
    use App\Queries\Kpi\KpiDashboard;
    use Illuminate\Support\Arr;
    use Illuminate\Support\Facades\Route;

    $n = fn (int|float|null $value, int $decimals = 0): string => KpiDashboard::number($value, $decimals);
    $periodKeys = ['period', 'month', 'semester', 'from', 'to'];
    $url = fn (array $override = [], array $remove = []): string => route(
        'admin.kpi.index',
        array_filter(array_merge(Arr::except($query, $remove), $override), fn ($v) => $v !== null && $v !== ''),
    );
    $detailUrl = fn (int $id): ?string => Route::has('admin.aspirations.show') ? route('admin.aspirations.show', $id) : null;

    $k01 = $kpi['kpi01']; $k02 = $kpi['kpi02']; $k03 = $kpi['kpi03']; $k04 = $kpi['kpi04'];
    $k05 = $kpi['kpi05']; $k07 = $kpi['kpi07']; $k08 = $kpi['kpi08']; $k09 = $kpi['kpi09'];
    $k10 = $kpi['kpi10']; $k11 = $kpi['kpi11']; $k12 = $kpi['kpi12']; $k13 = $kpi['kpi13'];

    $negative = collect($k05['items'])->firstWhere('sentiment', \App\Enums\Sentiment::Negatif);
    $activeCategory = $categories->firstWhere('id', $kpi['filter']->categoryId);

    $nowLocal = now()->setTimezone(config('aspirasi.timezone'));
    $charts = $kpi['charts'];
    $charts['kpi03']['urls'] = array_map(fn (int $id): string => $url(['category' => $id]), $charts['kpi03']['ids']);

    // Heatmap: always show school hours 06–18, widened to any hour that has data.
    $usedHours = array_keys(array_filter($k04['by_hour']));
    $hourFrom = min([6, ...$usedHours]);
    $hourTo = max([18, ...$usedHours]);

    $selectClass = 'h-[36px] appearance-none rounded-[10px] border border-slate-200/90 bg-white bg-none py-0 pl-[12px] pr-[30px] text-[12.5px] font-semibold text-[#0f172a] focus:border-[#f97316] focus:outline-none focus:ring-2 focus:ring-[#f97316]/20';
    $selectActive = 'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412]';
@endphp

<x-admin-layout :title="__('kpi.page_title')" active-nav="kpi">
    <div class="flex flex-col gap-[20px]">
        {{-- Judul halaman --}}
        <div class="flex flex-wrap items-end justify-between gap-[16px]">
            <div class="flex min-w-0 flex-col gap-[6px]">
                <h1 class="text-[28px] font-extrabold leading-[32px] tracking-[-0.7px] text-[#020617]">{{ __('kpi.heading') }}</h1>
                <p class="text-[14px] font-medium leading-[20px] text-[#475569]">{{ __('kpi.subheading') }}</p>
                <div class="flex flex-wrap items-center gap-[8px] pt-[2px] text-[12px]">
                    <span class="rounded-[8px] border border-slate-200/90 bg-white px-[10px] py-[3px] font-semibold text-[#0f172a]">
                        {{ $periodLabel }} ({{ $kpi['filter']->from->day }} {{ __('kpi.months_short')[$kpi['filter']->from->month] }} {{ $kpi['filter']->from->year }} – {{ $kpi['filter']->to->day }} {{ __('kpi.months_short')[$kpi['filter']->to->month] }} {{ $kpi['filter']->to->year }})
                    </span>
                    <span class="font-medium text-[#64748b]">
                        {{ __('kpi.updated_at', ['time' => $nowLocal->day.' '.__('kpi.months_short')[$nowLocal->month].' '.$nowLocal->format('Y, H.i')]) }}
                    </span>
                </div>
            </div>

            {{-- Ekspor sesuai filter aktif (T-19) --}}
            <div class="flex shrink-0 items-center gap-[10px]">
                <a href="{{ route('admin.kpi.export.csv', $query) }}"
                    class="inline-flex h-[42px] items-center gap-[6px] rounded-[12px] border border-slate-200 bg-white px-[16px] text-[13.5px] font-bold text-[#1e293b] shadow-[0_1px_2px_rgba(15,23,42,0.04)] transition hover:border-slate-300 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316]/60">
                    <x-heroicon-o-table-cells class="size-[16px] text-[#64748b]" />
                    {{ __('kpi.export.csv') }}
                </a>
                <a href="{{ route('admin.kpi.export.pdf', $query) }}"
                    class="inline-flex h-[42px] items-center gap-[6px] rounded-[12px] bg-[#f97316] px-[18px] text-[13.5px] font-extrabold text-[#0f172a] shadow-[0_8px_16px_-4px_rgba(249,115,22,0.42)] transition hover:bg-[#ea580c] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#f97316] focus-visible:ring-offset-2">
                    <x-heroicon-o-arrow-down-tray class="size-[16px]" />
                    {{ __('kpi.export.pdf') }}
                </a>
            </div>
        </div>

        {{-- Filter --}}
        <form
            method="GET"
            action="{{ route('admin.kpi.index') }}"
            aria-label="{{ __('kpi.filter.aria') }}"
            x-data="{ rangeOpen: {{ $activePeriod === 'custom' ? 'true' : 'false' }} }"
            @submit="[...$el.elements].forEach((field) => { if (field.name && ! field.value) field.disabled = true })"
            class="flex flex-wrap items-center gap-x-[8px] gap-y-[10px] rounded-[14px] border border-slate-200/90 bg-white px-[16px] py-[12px]"
        >
            <input type="hidden" name="period" x-ref="period" value="{{ in_array($activePeriod, \App\Http\Requests\Admin\KpiFilterRequest::PRESETS, true) && isset($query['period']) ? $query['period'] : '' }}">

            <nav aria-label="{{ __('kpi.filter.quick') }}" class="flex gap-[2px] rounded-[10px] bg-slate-100 p-[3px]">
                @foreach (\App\Http\Requests\Admin\KpiFilterRequest::PRESETS as $preset)
                    @php $isActive = $activePeriod === $preset; @endphp
                    <a
                        href="{{ $url(['period' => $preset === 'academic_year' ? null : $preset], $periodKeys) }}"
                        @if ($isActive) aria-current="true" @endif
                        @class([
                            'rounded-[8px] px-[12px] py-[6px] text-[12px] transition',
                            'bg-[#f97316] font-extrabold text-[#0f172a]' => $isActive,
                            'font-semibold text-[#475569] hover:bg-white hover:text-[#020617]' => ! $isActive,
                        ])
                    >{{ __('kpi.period.'.$preset) }}</a>
                @endforeach
            </nav>

            <label class="relative">
                <span class="sr-only">{{ __('kpi.filter.month') }}</span>
                <select name="month" x-ref="month" class="{{ $selectClass }} {{ isset($query['month']) ? $selectActive : '' }}"
                    @change="$refs.period.value = ''; $refs.semester.value = ''; $refs.from.value = ''; $refs.to.value = ''; $el.form.requestSubmit()">
                    <option value="">{{ __('kpi.filter.month') }}</option>
                    @foreach ($monthOptions as $option)
                        <option value="{{ $option['value'] }}" @selected(($query['month'] ?? null) === $option['value'])>{{ $option['label'] }}</option>
                    @endforeach
                </select>
                <x-heroicon-o-chevron-down class="pointer-events-none absolute right-[10px] top-1/2 size-[14px] -translate-y-1/2 text-[#64748b]" />
            </label>

            <label class="relative">
                <span class="sr-only">{{ __('kpi.filter.semester') }}</span>
                <select name="semester" x-ref="semester" class="{{ $selectClass }} {{ isset($query['semester']) ? $selectActive : '' }}"
                    @change="$refs.period.value = ''; $refs.month.value = ''; $refs.from.value = ''; $refs.to.value = ''; $el.form.requestSubmit()">
                    <option value="">{{ __('kpi.filter.semester') }}</option>
                    <option value="ganjil" @selected(($query['semester'] ?? null) === 'ganjil')>{{ __('kpi.filter.semester_ganjil') }}</option>
                    <option value="genap" @selected(($query['semester'] ?? null) === 'genap')>{{ __('kpi.filter.semester_genap') }}</option>
                </select>
                <x-heroicon-o-chevron-down class="pointer-events-none absolute right-[10px] top-1/2 size-[14px] -translate-y-1/2 text-[#64748b]" />
            </label>

            <div class="relative">
                <button type="button" @click="rangeOpen = ! rangeOpen" :aria-expanded="rangeOpen"
                    class="flex h-[36px] items-center gap-[6px] rounded-[10px] border px-[12px] text-[12.5px] font-semibold text-[#0f172a] {{ $activePeriod === 'custom' ? 'border-[#fed7aa] bg-[#fff7ed] text-[#9a3412]' : 'border-slate-200/90 bg-white' }}">
                    {{ __('kpi.filter.range') }}
                    <x-heroicon-o-chevron-down class="size-[14px] text-[#64748b]" />
                </button>
                <div x-show="rangeOpen" x-cloak @click.outside="rangeOpen = false"
                    class="absolute left-0 top-[42px] z-10 flex w-[260px] flex-col gap-[8px] rounded-[14px] border border-slate-200 bg-white p-[14px] shadow-[0_8px_24px_rgba(15,23,42,0.12)]">
                    <label class="flex flex-col gap-[4px] text-[12px] font-semibold text-[#475569]">
                        {{ __('kpi.filter.from') }}
                        <input type="date" name="from" x-ref="from" value="{{ $query['from'] ?? '' }}" class="rounded-[10px] border-slate-200 text-[13px] text-[#0f172a]">
                    </label>
                    <label class="flex flex-col gap-[4px] text-[12px] font-semibold text-[#475569]">
                        {{ __('kpi.filter.to') }}
                        <input type="date" name="to" x-ref="to" value="{{ $query['to'] ?? '' }}" class="rounded-[10px] border-slate-200 text-[13px] text-[#0f172a]">
                    </label>
                    <button type="submit" @click="$refs.period.value = ''; $refs.month.value = ''; $refs.semester.value = ''"
                        class="mt-[4px] rounded-[10px] bg-[#f97316] px-[16px] py-[8px] text-[13px] font-extrabold text-[#0f172a] transition hover:bg-[#ea580c]">{{ __('kpi.filter.apply') }}</button>
                </div>
            </div>

            <span class="hidden h-[24px] w-px bg-slate-200 sm:block" aria-hidden="true"></span>

            @foreach ([
                ['name' => 'category', 'label' => __('kpi.filter.category'), 'options' => $categories->map(fn ($c) => ['value' => (string) $c->id, 'label' => $c->name])],
                ['name' => 'sentiment', 'label' => __('kpi.filter.sentiment'), 'options' => collect($sentiments)->map(fn ($s) => ['value' => $s->value, 'label' => __('kpi.sentiment.'.$s->value)])],
                ['name' => 'priority', 'label' => __('kpi.filter.priority'), 'options' => collect($priorities)->map(fn ($p) => ['value' => $p->value, 'label' => __('kpi.priority.'.$p->value)])],
                ['name' => 'status', 'label' => __('kpi.filter.status'), 'options' => collect($statuses)->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()])],
            ] as $select)
                <label class="relative">
                    <span class="sr-only">{{ $select['label'] }}</span>
                    <select name="{{ $select['name'] }}" class="{{ $selectClass }} {{ isset($query[$select['name']]) ? $selectActive : '' }}" @change="$el.form.requestSubmit()">
                        <option value="">{{ $select['label'] }}: {{ __('kpi.filter.all') }}</option>
                        @foreach ($select['options'] as $option)
                            <option value="{{ $option['value'] }}" @selected((string) ($query[$select['name']] ?? '') === $option['value'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                    <x-heroicon-o-chevron-down class="pointer-events-none absolute right-[10px] top-1/2 size-[14px] -translate-y-1/2 text-[#64748b]" />
                </label>
            @endforeach

            <a href="{{ route('admin.kpi.index') }}" class="px-[4px] text-[12.5px] font-bold text-[#c2410c] hover:text-[#9a3412] hover:underline">{{ __('kpi.filter.reset') }}</a>

            @if ($activeCategory)
                <a href="{{ $url([], ['category']) }}" class="ml-auto inline-flex items-center gap-[6px] rounded-[10px] border border-[#fed7aa] bg-[#fff7ed] px-[12px] py-[6px] text-[12px] font-bold text-[#9a3412]" title="{{ __('kpi.filter.clear_category') }}">
                    {{ __('kpi.filter.active_category', ['name' => $activeCategory->name]) }}
                    <x-heroicon-o-x-mark class="size-[14px]" />
                </a>
            @endif
        </form>

        {{-- Ringkasan kondisi (warm brand memo surface) --}}
        <div class="rounded-[14px] border border-[#fde047] bg-[#fef9c3] px-[22px] py-[18px]">
            <p class="text-[12px] font-bold text-[#854d0e]">{{ __('kpi.summary_label') }}</p>
            <p class="mt-[4px] text-[17px] font-extrabold leading-snug text-[#020617]">{{ $kpi['summary'] }}</p>
        </div>

        {{-- Kartu ringkasan (3 kolom lega di desktop) --}}
        <div class="grid grid-cols-1 gap-[14px] sm:grid-cols-2 lg:grid-cols-3">
            <x-kpi.card code="KPI-01" :title="__('kpi.card.kpi01_title')" :value="$n($k01['total'])" :unit="__('kpi.card.unit_aspirations')">
                <p class="text-[12px] font-medium text-[#64748b]">{{ __('kpi.card.kpi01_note', ['average' => $n($k01['average_per_month'], 1)]) }}</p>
            </x-kpi.card>

            <x-kpi.card code="KPI-05" :title="__('kpi.card.kpi05_title')" :value="$n($negative['percent'], 1)" unit="%">
                <div class="flex h-[7px] overflow-hidden rounded-full bg-slate-100">
                    @foreach ($k05['items'] as $item)
                        <span style="width: {{ $item['percent'] }}%" @class([
                            'bg-[#e11d48]' => $item['sentiment']->value === 'negatif',
                            'bg-[#94a3b8]' => $item['sentiment']->value === 'netral',
                            'bg-[#10b981]' => $item['sentiment']->value === 'positif',
                        ])></span>
                    @endforeach
                </div>
                <p class="text-[12px] font-medium text-[#64748b]">{{ __('kpi.card.kpi05_note', collect($k05['items'])->mapWithKeys(fn ($i) => [$i['sentiment']->value => $n($i['count'])])->all()) }}</p>
            </x-kpi.card>

            <x-kpi.card code="KPI-07" :title="__('kpi.card.kpi07_title')" :value="$n($k07['pending'])" :unit="__('kpi.card.unit_aspirations')">
                <div class="h-[7px] overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-[#f97316]" style="width: {{ $k01['total'] ? min(100, $k07['pending'] / $k01['total'] * 100) : 0 }}%"></div>
                </div>
                <p class="text-[12px] font-medium text-[#64748b]">
                    {{ $k07['average_first_response_days'] === null
                        ? __('kpi.card.kpi07_note_empty')
                        : __('kpi.card.kpi07_note', ['days' => $n($k07['average_first_response_days'], 2), 'target' => $n($k07['target'])]) }}
                </p>
            </x-kpi.card>

            <x-kpi.card code="KPI-09" :title="__('kpi.card.kpi09_title')" :value="$n($k09['total'])" :unit="__('kpi.card.unit_aspirations')">
                <div class="h-[7px] overflow-hidden rounded-full bg-slate-100">
                    <div class="h-full rounded-full bg-[#f97316]" style="width: {{ $k01['total'] ? min(100, $k09['total'] / $k01['total'] * 100) : 0 }}%"></div>
                </div>
                <p class="text-[12px] font-medium text-[#64748b]">{{ __('kpi.card.kpi09_note', ['overdue' => $n($k09['overdue'])]) }}</p>
            </x-kpi.card>

            @foreach ([['KPI-11', 'kpi11_title', $k11], ['KPI-13', 'kpi13_title', $k13]] as [$code, $titleKey, $data])
                <x-kpi.card :code="$code" :title="__('kpi.card.'.$titleKey)" :value="$n($data['rate'], 1)" unit="%"
                    :tone="$data['meets_target'] === false ? 'danger' : ($data['meets_target'] ? 'success' : 'default')">
                    <div class="relative h-[14px]">
                        <div class="absolute inset-x-0 top-[3px] h-[7px] rounded-full bg-slate-100"></div>
                        <div @class(['absolute left-0 top-[3px] h-[7px] rounded-full', 'bg-[#e11d48]' => $data['meets_target'] === false, 'bg-[#10b981]' => $data['meets_target'] !== false]) style="width: {{ $data['rate'] }}%"></div>
                        @if ($data['target'] !== null)
                            <div class="absolute top-0 h-[14px] w-[2.5px] rounded-[2px] bg-[#0f172a]" style="left: calc({{ $data['target'] }}% - 1.25px)" title="{{ __('kpi.target_line', ['target' => $n($data['target'])]) }}"></div>
                        @endif
                    </div>
                    <p @class(['text-[12px] font-semibold', 'text-[#be123c]' => $data['meets_target'] === false, 'text-[#047857]' => $data['meets_target'] === true, 'text-[#64748b]' => $data['meets_target'] === null])>
                        @if ($data['target'] === null)
                            {{ __('kpi.card.no_target') }}
                        @elseif ($data['meets_target'] === false)
                            {{ __('kpi.card.below_target', ['target' => $n($data['target'])]) }}
                        @elseif ($data['meets_target'] === true)
                            {{ __('kpi.card.meets_target', ['target' => $n($data['target'])]) }}
                        @endif
                    </p>
                </x-kpi.card>
            @endforeach
        </div>

        {{-- ================= A. Aspirasi masuk ================= --}}
        <h2 class="border-b border-slate-200/80 pb-[8px] pt-[8px] text-[15px] font-extrabold tracking-[-0.2px] text-[#020617]">{{ __('kpi.group.a') }}</h2>

        <x-kpi.panel code="KPI-02" :title="__('kpi.kpi02_title')"
            :subtitle="__('kpi.kpi02_subtitle', ['unit' => __('kpi.unit.'.$k02['granularity']->value)])"
            :insight="__('kpi.kpi02_average', ['average' => $n($k02['average'], 1), 'unit' => __('kpi.unit.'.$k02['granularity']->value)])">
            <div class="relative h-[260px]"><canvas id="chart-kpi02" role="img" aria-label="{{ __('kpi.kpi02_title') }}"></canvas></div>
        </x-kpi.panel>

        <div class="grid gap-[20px] lg:grid-cols-[minmax(0,450fr)_minmax(0,614fr)]">
            <x-kpi.panel code="KPI-03" :title="__('kpi.kpi03_title')" :subtitle="__('kpi.kpi03_subtitle')" :insight="$kpi['insights']['kpi03']">
                <div class="flex flex-col gap-[16px] sm:flex-row sm:items-center">
                    <div class="relative mx-auto size-[180px] shrink-0"><canvas id="chart-kpi03" role="img" aria-label="{{ __('kpi.kpi03_title') }}"></canvas></div>
                    <ol class="flex min-w-0 flex-1 flex-col gap-[6px]">
                        @foreach ($k03['items'] as $index => $item)
                            <li>
                                <a href="{{ $url(['category' => $item['category_id']]) }}" class="flex items-center gap-[8px] rounded-[8px] px-[6px] py-[4px] text-[12.5px] hover:bg-[#fff7ed]">
                                    <span class="size-[10px] shrink-0 rounded-[3px]" data-palette-index="{{ $index }}"></span>
                                    <span class="min-w-0 flex-1 font-medium leading-tight text-[#0f172a]">{{ $item['name'] }}</span>
                                    <span class="shrink-0 font-mono font-bold text-[#020617]">{{ $n($item['count']) }}</span>
                                    <span class="w-[44px] shrink-0 text-right text-[#64748b]">{{ $n($item['percent'], 1) }}%</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </x-kpi.panel>

            <x-kpi.panel code="KPI-04" :title="__('kpi.kpi04_title')" :subtitle="__('kpi.kpi04_subtitle')" :insight="$kpi['insights']['kpi04']">
                <div class="overflow-x-auto">
                    <table class="w-full border-separate border-spacing-[3px] text-[11px]">
                        <thead>
                            <tr>
                                <th class="w-[34px]"></th>
                                @for ($hour = $hourFrom; $hour <= $hourTo; $hour++)
                                    <th scope="col" class="font-semibold text-[#64748b]">{{ sprintf('%02d', $hour) }}</th>
                                @endfor
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($k04['cells'] as $day => $hours)
                                <tr>
                                    <th scope="row" class="pr-[4px] text-left font-semibold text-[#475569]">{{ __('kpi.days_short')[$day] }}</th>
                                    @for ($hour = $hourFrom; $hour <= $hourTo; $hour++)
                                        @php $value = $hours[$hour]; $alpha = $k04['max'] ? round(0.12 + 0.88 * $value / $k04['max'], 2) : 0; @endphp
                                        <td class="h-[26px] min-w-[22px] rounded-[5px] text-center font-bold {{ $value ? 'text-[#0f172a]' : 'text-transparent' }}"
                                            style="background-color: {{ $value ? "rgba(249, 115, 22, {$alpha})" : '#f1f5f9' }}"
                                            title="{{ __('kpi.days_long')[$day] }} {{ sprintf('%02d.00', $hour) }}: {{ $value }}">{{ $value ?: '' }}</td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-[10px] flex items-center justify-end gap-[6px] text-[11.5px] font-medium text-[#64748b]">
                    {{ __('kpi.kpi04_legend_low') }}
                    <span class="h-[8px] w-[80px] rounded-full" style="background: linear-gradient(90deg, rgba(249,115,22,0.12), rgba(249,115,22,1))"></span>
                    {{ __('kpi.kpi04_legend_high') }}
                </div>
            </x-kpi.panel>
        </div>

        {{-- ================= B. Sentimen ================= --}}
        <h2 class="border-b border-slate-200/80 pb-[8px] pt-[8px] text-[15px] font-extrabold tracking-[-0.2px] text-[#020617]">{{ __('kpi.group.b') }}</h2>

        <div class="grid gap-[20px] lg:grid-cols-[minmax(0,338fr)_minmax(0,726fr)]">
            <x-kpi.panel code="KPI-05" :title="__('kpi.kpi05_title')" :subtitle="__('kpi.kpi05_subtitle')"
                :insight="$k05['unclassified']['count'] ? __('kpi.kpi05_unclassified', ['count' => $n($k05['unclassified']['count'])]) : null">
                <div class="grid grid-cols-3 gap-[8px]">
                    @foreach ($k05['items'] as $item)
                        <div class="rounded-[10px] border border-slate-200/80 bg-slate-50/70 px-[10px] py-[8px]">
                            <p @class(['text-[11.5px] font-bold', 'text-[#be123c]' => $item['sentiment']->value === 'negatif', 'text-[#475569]' => $item['sentiment']->value === 'netral', 'text-[#047857]' => $item['sentiment']->value === 'positif'])>{{ __('kpi.sentiment.'.$item['sentiment']->value) }}</p>
                            <p class="font-mono text-[20px] font-extrabold text-[#020617]">{{ $n($item['count']) }}</p>
                            <p class="text-[11.5px] font-medium text-[#64748b]">{{ $n($item['percent'], 1) }}%</p>
                        </div>
                    @endforeach
                </div>
                <div class="relative mx-auto mt-[14px] size-[170px]"><canvas id="chart-kpi05" role="img" aria-label="{{ __('kpi.kpi05_title') }}"></canvas></div>
            </x-kpi.panel>

            <x-kpi.panel code="KPI-06" :title="__('kpi.kpi06_title')" :subtitle="__('kpi.kpi06_subtitle')"
                :insight="$kpi['insights']['kpi06']"
                :insight-tone="($kpi['kpi06']['change_percent'] ?? 0) > 0 ? 'red' : 'green'">
                <div class="relative h-[260px]"><canvas id="chart-kpi06" role="img" aria-label="{{ __('kpi.kpi06_title') }}"></canvas></div>
            </x-kpi.panel>
        </div>

        {{-- ================= C. Penanganan ================= --}}
        <h2 class="border-b border-slate-200/80 pb-[8px] pt-[8px] text-[15px] font-extrabold tracking-[-0.2px] text-[#020617]">{{ __('kpi.group.c') }}</h2>

        <div class="grid gap-[20px] lg:grid-cols-[minmax(0,338fr)_minmax(0,726fr)]">
            <x-kpi.panel code="KPI-08" :title="__('kpi.kpi08_title')" :subtitle="__('kpi.kpi08_subtitle')"
                :insight="$k08['unset'] ? __('kpi.kpi08_unset', ['count' => $n($k08['unset'])]) : null">
                <div class="relative mx-auto size-[170px]"><canvas id="chart-kpi08" role="img" aria-label="{{ __('kpi.kpi08_title') }}"></canvas></div>
                <ul class="mt-[14px] flex flex-col gap-[6px] text-[12.5px]">
                    @foreach ($k08['items'] as $item)
                        <li class="flex items-center gap-[8px]">
                            <span @class(['size-[10px] rounded-[3px]', 'bg-[#e11d48]' => $item['priority']->value === 'tinggi', 'bg-[#f59e0b]' => $item['priority']->value === 'sedang', 'bg-[#10b981]' => $item['priority']->value === 'rendah'])></span>
                            <span class="flex-1 font-medium text-[#0f172a]">{{ __('kpi.priority.'.$item['priority']->value) }}</span>
                            <span class="font-mono font-bold text-[#020617]">{{ $n($item['count']) }}</span>
                            <span class="w-[44px] text-right text-[#64748b]">{{ $n($item['percent'], 1) }}%</span>
                        </li>
                    @endforeach
                </ul>
            </x-kpi.panel>

            <x-kpi.panel code="KPI-09" :title="__('kpi.kpi09_title')" :subtitle="__('kpi.kpi09_subtitle')">
                @if ($k09['total'])
                    <div class="relative" style="height: {{ max(180, 44 * count($k09['by_category']) + 60) }}px"><canvas id="chart-kpi09" role="img" aria-label="{{ __('kpi.kpi09_title') }}"></canvas></div>
                @else
                    <p class="py-[40px] text-center text-[13px] text-[#64748b]">{{ __('kpi.kpi09_empty') }}</p>
                @endif
            </x-kpi.panel>
        </div>

        <x-kpi.panel code="KPI-09" :title="__('kpi.kpi09_oldest_title')" :subtitle="__('kpi.kpi09_oldest_subtitle')">
            @if ($k09['oldest'] === [])
                <p class="py-[24px] text-center text-[13px] text-[#64748b]">{{ __('kpi.kpi09_empty') }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-[12.5px]">
                        <thead class="text-[11.5px] font-bold text-[#64748b]">
                            <tr class="border-b border-slate-200/80">
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.ticket') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.category') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.status') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.priority') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.age') }}</th>
                                <th class="py-[8px]">{{ __('kpi.col.sla') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($k09['oldest'] as $item)
                                @php $href = $detailUrl($item['id']); @endphp
                                <tr class="border-b border-slate-200/70 last:border-0 {{ $href ? 'cursor-pointer hover:bg-slate-50/70' : '' }}" @if ($href) onclick="window.location='{{ $href }}'" @endif>
                                    <td class="py-[10px] pr-[12px] font-mono font-bold text-[#0f172a]">
                                        @if ($href)
                                            <a href="{{ $href }}" class="hover:text-[#c2410c]">{{ $item['ticket_code'] }}</a>
                                        @else
                                            {{ $item['ticket_code'] }}
                                        @endif
                                    </td>
                                    <td class="py-[10px] pr-[12px] text-[#334155]">{{ $item['category'] }}</td>
                                    <td class="py-[10px] pr-[12px]"><x-status-badge :status="$item['status']" /></td>
                                    <td class="py-[10px] pr-[12px] font-semibold text-[#0f172a]">{{ $item['priority'] ? __('kpi.priority.'.$item['priority']->value) : __('kpi.priority.none') }}</td>
                                    <td class="py-[10px] pr-[12px] text-[#475569]">{{ __('kpi.age_days', ['days' => $item['age_working_days']]) }}</td>
                                    <td class="py-[10px]">
                                        @if ($item['is_overdue'])
                                            <span class="inline-flex rounded-[8px] border border-[#fecdd3] bg-[#fff1f2] px-[8px] py-[2px] text-[11px] font-bold text-[#be123c]">{{ __('kpi.sla_overdue') }}</span>
                                        @elseif ($item['is_near_due'])
                                            <span class="inline-flex rounded-[8px] border border-[#fde68a] bg-[#fffbeb] px-[8px] py-[2px] text-[11px] font-bold text-[#9a3412]">{{ __('kpi.sla_near') }}</span>
                                        @elseif ($item['sla_remaining_working_days'] !== null)
                                            <span class="text-[12px] text-[#475569]">{{ __('kpi.sla_remaining', ['days' => $item['sla_remaining_working_days']]) }}</span>
                                        @else
                                            <span class="text-[12px] text-[#64748b]">{{ __('kpi.sla_none') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kpi.panel>

        {{-- ================= D. Hasil penanganan ================= --}}
        <h2 class="border-b border-slate-200/80 pb-[8px] pt-[8px] text-[15px] font-extrabold tracking-[-0.2px] text-[#020617]">{{ __('kpi.group.d') }}</h2>

        <div class="grid gap-[20px] lg:grid-cols-2">
            <x-kpi.panel code="KPI-10" :title="__('kpi.kpi10_title')" :subtitle="__('kpi.kpi10_subtitle')">
                <div class="flex items-baseline gap-[5px]">
                    <span class="tabular-nums text-[32px] font-extrabold text-[#020617]">{{ $n($k10['rate'], 1) }}</span>
                    <span class="text-[12px] font-semibold text-[#475569]">% {{ __('kpi.funnel.selesai') }}</span>
                </div>
                <ol class="mt-[12px] flex flex-col items-center gap-[6px]">
                    @foreach ($k10['funnel'] as $index => $stage)
                        <li class="flex w-full flex-col items-center">
                            <div class="flex h-[40px] items-center justify-between rounded-[10px] px-[14px] text-[12.5px] font-bold transition-all {{ $index === 3 ? 'text-white' : 'text-[#0f172a]' }}"
                                style="width: {{ max(34, $stage['percent']) }}%; background-color: {{ ['#f97316', '#fb923c', '#fdba74', '#047857'][$index] }}">
                                <span>{{ __('kpi.funnel.'.$stage['stage']) }}</span>
                                <span class="font-mono">{{ $n($stage['count']) }} ({{ $n($stage['percent'], 1) }}%)</span>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-kpi.panel>

            <x-kpi.panel code="KPI-11" :title="__('kpi.kpi11_title')" :subtitle="__('kpi.kpi11_subtitle')">
                <div class="relative mx-auto h-[150px] w-[260px]">
                    <canvas id="chart-kpi11-gauge" role="img" aria-label="{{ __('kpi.kpi11_title') }}"></canvas>
                    <div class="pointer-events-none absolute inset-x-0 bottom-[4px] text-center">
                        <p @class(['tabular-nums text-[30px] font-extrabold leading-none', 'text-[#be123c]' => $k11['meets_target'] === false, 'text-[#047857]' => $k11['meets_target'] === true, 'text-[#020617]' => $k11['meets_target'] === null])>{{ $n($k11['rate'], 1) }}%</p>
                        <p class="mt-[4px] text-[11.5px] font-medium text-[#64748b]">{{ __('kpi.kpi11_on_time_of', ['on_time' => $n($k11['on_time']), 'resolved' => $n($k11['resolved'])]) }}</p>
                    </div>
                </div>
                @if ($k11['by_category'] !== [])
                    <p class="mt-[12px] text-[12px] font-semibold text-[#475569]">{{ __('kpi.kpi11_by_category', ['target' => $n($k11['target'])]) }}</p>
                    <div class="relative mt-[6px]" style="height: {{ max(140, 36 * count($k11['by_category']) + 40) }}px"><canvas id="chart-kpi11-category" role="img" aria-label="{{ __('kpi.kpi11_by_category', ['target' => $n($k11['target'])]) }}"></canvas></div>
                @endif
            </x-kpi.panel>
        </div>

        <x-kpi.panel code="KPI-11" :title="__('kpi.kpi11_table_title')" :subtitle="__('kpi.kpi11_table_subtitle')">
            @if ($k11['items'] === [])
                <p class="py-[24px] text-center text-[13px] text-[#64748b]">{{ __('kpi.kpi11_empty') }}</p>
            @else
                <div class="max-h-[360px] overflow-auto">
                    <table class="w-full text-left text-[12.5px]">
                        <thead class="sticky top-0 bg-white text-[11.5px] font-bold text-[#64748b]">
                            <tr class="border-b border-slate-200/80">
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.ticket') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.category') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.priority') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.due') }}</th>
                                <th class="py-[8px] pr-[12px]">{{ __('kpi.col.resolved') }}</th>
                                <th class="py-[8px]">{{ __('kpi.col.result') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($k11['items'] as $item)
                                @php $href = $detailUrl($item['id']); @endphp
                                <tr class="border-b border-slate-200/70 last:border-0">
                                    <td class="py-[9px] pr-[12px] font-mono font-bold text-[#0f172a]">
                                        @if ($href)<a href="{{ $href }}" class="hover:text-[#c2410c]">{{ $item['ticket_code'] }}</a>@else{{ $item['ticket_code'] }}@endif
                                    </td>
                                    <td class="py-[9px] pr-[12px] text-[#334155]">{{ $item['category'] }}</td>
                                    <td class="py-[9px] pr-[12px] font-semibold text-[#0f172a]">{{ $item['priority'] ? __('kpi.priority.'.$item['priority']->value) : __('kpi.priority.none') }}</td>
                                    <td class="py-[9px] pr-[12px] text-[#475569]">{{ $item['sla_due_at']?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="py-[9px] pr-[12px] text-[#475569]">{{ $item['resolved_at']->format('d/m/Y') }}</td>
                                    <td class="py-[9px]">
                                        @if ($item['on_time'])
                                            <span class="inline-flex rounded-[8px] border border-[#a7f3d0] bg-[#ecfdf5] px-[8px] py-[2px] text-[11px] font-bold text-[#065f46]">{{ __('kpi.sla_on_time') }}</span>
                                        @elseif ($item['sla_due_at'] === null)
                                            <span class="inline-flex rounded-[8px] border border-[#e2e8f0] bg-[#f1f5f9] px-[8px] py-[2px] text-[11px] font-bold text-[#334155]">{{ __('kpi.sla_late_no_due') }}</span>
                                        @else
                                            <span class="inline-flex rounded-[8px] border border-[#fecdd3] bg-[#fff1f2] px-[8px] py-[2px] text-[11px] font-bold text-[#be123c]">{{ __('kpi.sla_late', ['days' => $item['late_working_days']]) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-kpi.panel>

        <div class="grid gap-[20px] lg:grid-cols-[minmax(0,614fr)_minmax(0,450fr)]">
            <x-kpi.panel code="KPI-12" :title="__('kpi.kpi12_title')" :subtitle="__('kpi.kpi12_subtitle')" :insight="$kpi['insights']['kpi12']">
                <div class="flex flex-col gap-[16px] sm:flex-row sm:items-end">
                    <div class="shrink-0 sm:w-[150px]">
                        <p class="flex items-baseline gap-[5px]">
                            <span class="tabular-nums text-[44px] font-extrabold leading-none text-[#020617]">{{ $n($k12['rate'], 1) }}</span>
                            <span class="text-[15px] font-medium text-[#475569]">%</span>
                        </p>
                        <p class="mt-[4px] text-[12px] font-medium text-[#475569]">{{ __('kpi.kpi12_of', ['rejected' => $n($k12['rejected']), 'total' => $n($k12['total'])]) }}</p>
                    </div>
                    <div class="relative h-[230px] min-w-0 flex-1"><canvas id="chart-kpi12" role="img" aria-label="{{ __('kpi.kpi12_title') }}"></canvas></div>
                </div>
            </x-kpi.panel>

            <x-kpi.panel code="KPI-13" :title="__('kpi.kpi13_title')" :subtitle="__('kpi.kpi13_subtitle')">
                <div class="relative mx-auto size-[180px]">
                    <canvas id="chart-kpi13" role="img" aria-label="{{ __('kpi.kpi13_title') }}"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                        <p @class(['tabular-nums text-[28px] font-extrabold leading-none', 'text-[#be123c]' => $k13['meets_target'] === false, 'text-[#047857]' => $k13['meets_target'] === true, 'text-[#020617]' => $k13['meets_target'] === null])>{{ $n($k13['rate'], 1) }}%</p>
                        @if ($k13['target'] !== null)
                            <p class="mt-[4px] text-[11.5px] font-medium text-[#64748b]">{{ __('kpi.target_line', ['target' => $n($k13['target'])]) }}</p>
                        @endif
                    </div>
                </div>
                <p class="mt-[12px] text-center text-[12px] font-medium text-[#475569]">{{ __('kpi.kpi13_of', ['with' => $n($k13['with_evidence']), 'resolved' => $n($k13['resolved'])]) }}</p>
            </x-kpi.panel>
        </div>
    </div>

    <script type="application/json" id="kpi-chart-data">@json($charts)</script>
    @vite('resources/js/kpi-dashboard.js')
</x-admin-layout>
