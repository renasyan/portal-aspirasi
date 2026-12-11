// Dashboard KPI evaluasi (T-18): renders the Chart.js charts from #kpi-chart-data.
// Chart types follow SOP Tabel 7.4 (DECISIONS D-07); colors follow Figma 404:582.
import Chart from 'chart.js/auto';

const COLOR = {
    orange: '#f47c20',
    orangeLight: '#f9c9a0',
    orangeSoft: 'rgba(244, 124, 32, 0.14)',
    red: '#e03a3a',
    redSoft: 'rgba(224, 58, 58, 0.14)',
    grey: '#a3a7ae',
    green: '#2fa356',
    amber: '#f2a93b',
    text: '#1f1f1f',
    muted: '#8a8a8a',
    grid: '#f3eee8',
    track: '#efe9e1',
};

// Category palette, also used for the KPI-03 legend swatches.
const PALETTE = ['#f47c20', '#f9a25b', '#b45309', '#f9c9a0', '#6f6f6f', '#a3a7ae', '#fde2c4', '#7c3d0b'];

Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
Chart.defaults.font.size = 11;
Chart.defaults.color = COLOR.muted;
Chart.defaults.plugins.legend.display = false;
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.layout.padding = { left: 8, right: 4 };

const number = (value) => new Intl.NumberFormat('id-ID').format(value);

// Split long axis labels into lines (Chart.js draws an array as a multi-line label).
const wrap = (label, max = 20) =>
    String(label)
        .split(' ')
        .reduce((lines, word) => {
            const last = lines[lines.length - 1];
            if (last && `${last} ${word}`.length <= max) {
                lines[lines.length - 1] = `${last} ${word}`;
            } else {
                lines.push(word);
            }
            return lines;
        }, []);

// Left-aligned from the chart edge so long labels are never clipped.
const wrappedTicks = { color: '#1f1f1f', crossAlign: 'far', callback(value) { return wrap(this.getLabelForValue(value), 17); } };

const axes = (extra = {}) => ({
    x: { grid: { display: false }, border: { display: false }, ...extra.x },
    y: {
        beginAtZero: true,
        grid: { color: COLOR.grid },
        border: { display: false },
        ticks: { precision: 0 },
        ...extra.y,
    },
});

const doughnut = (canvas, labels, data, colors, extra = {}) =>
    new Chart(canvas, {
        type: 'doughnut',
        data: { labels, datasets: [{ data, backgroundColor: colors, borderWidth: 2, borderColor: '#fff' }] },
        options: {
            cutout: '62%',
            plugins: {
                tooltip: { callbacks: { label: (ctx) => ` ${ctx.label}: ${number(ctx.parsed)}` } },
            },
            ...extra,
        },
    });

function render(data) {
    const el = (id) => document.getElementById(id);

    // KPI-02 Tren aspirasi masuk: bars + moving-average line.
    if (el('chart-kpi02')) {
        new Chart(el('chart-kpi02'), {
            data: {
                labels: data.kpi02.labels,
                datasets: [
                    {
                        type: 'line',
                        label: data.kpi02.averageLabel,
                        data: data.kpi02.movingAverage,
                        borderColor: COLOR.text,
                        borderDash: [5, 4],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        tension: 0.3,
                    },
                    {
                        type: 'bar',
                        label: data.kpi02.countLabel,
                        data: data.kpi02.counts,
                        backgroundColor: COLOR.orange,
                        borderRadius: 6,
                        maxBarThickness: 44,
                    },
                ],
            },
            options: {
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
                scales: axes(),
            },
        });
    }

    // KPI-03 Aspirasi per kategori: donut, click a slice to filter the whole dashboard.
    if (el('chart-kpi03')) {
        const colors = data.kpi03.ids.map((_, i) => PALETTE[i % PALETTE.length]);
        document.querySelectorAll('[data-palette-index]').forEach((swatch) => {
            swatch.style.backgroundColor = PALETTE[Number(swatch.dataset.paletteIndex) % PALETTE.length];
        });
        doughnut(el('chart-kpi03'), data.kpi03.labels, data.kpi03.counts, colors, {
            onClick: (_, elements) => {
                if (elements.length) window.location.href = data.kpi03.urls[elements[0].index];
            },
            onHover: (event, elements) => {
                event.native.target.style.cursor = elements.length ? 'pointer' : 'default';
            },
        });
    }

    // KPI-05 Jumlah sentimen: donut (Negatif · Netral · Positif).
    if (el('chart-kpi05')) {
        doughnut(el('chart-kpi05'), data.kpi05.labels, data.kpi05.counts, [COLOR.red, COLOR.grey, COLOR.green]);
    }

    // KPI-06 Tren sentimen negatif: area.
    if (el('chart-kpi06')) {
        new Chart(el('chart-kpi06'), {
            type: 'line',
            data: {
                labels: data.kpi06.labels,
                datasets: [
                    {
                        label: data.kpi06.label,
                        data: data.kpi06.counts,
                        borderColor: COLOR.red,
                        backgroundColor: COLOR.redSoft,
                        fill: true,
                        tension: 0.3,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: COLOR.red,
                        pointBorderWidth: 2,
                        pointRadius: 4,
                    },
                ],
            },
            options: { scales: axes() },
        });
    }

    // KPI-08 Sebaran prioritas: donut (Tinggi · Sedang · Rendah).
    if (el('chart-kpi08')) {
        doughnut(el('chart-kpi08'), data.kpi08.labels, data.kpi08.counts, [COLOR.red, COLOR.amber, COLOR.green]);
    }

    // KPI-09 Backlog per kategori: horizontal stacked bars by status.
    if (el('chart-kpi09')) {
        const statusColor = { pending: COLOR.grey, approved: COLOR.orangeLight, in_progress: COLOR.orange };
        new Chart(el('chart-kpi09'), {
            type: 'bar',
            data: {
                labels: data.kpi09.labels,
                datasets: data.kpi09.datasets.map((set) => ({
                    label: set.label,
                    data: set.data,
                    backgroundColor: statusColor[set.key] ?? COLOR.grey,
                    borderRadius: 4,
                    maxBarThickness: 26,
                })),
            },
            options: {
                indexAxis: 'y',
                plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
                scales: {
                    x: { stacked: true, beginAtZero: true, grid: { color: COLOR.grid }, border: { display: false }, ticks: { precision: 0 } },
                    y: { stacked: true, grid: { display: false }, border: { display: false }, ticks: wrappedTicks },
                },
            },
        });
    }

    // KPI-11 Ketercapaian SLA: half-donut gauge + bars per category with the target line.
    const target = data.kpi11.target;
    const meets = (rate) => target === null || rate >= target;
    if (el('chart-kpi11-gauge')) {
        const rate = data.kpi11.rate;
        new Chart(el('chart-kpi11-gauge'), {
            type: 'doughnut',
            data: {
                datasets: [
                    {
                        data: [rate, Math.max(0, 100 - rate)],
                        backgroundColor: [meets(rate) ? COLOR.green : COLOR.red, COLOR.track],
                        borderWidth: 0,
                    },
                ],
            },
            options: { rotation: -90, circumference: 180, cutout: '72%', plugins: { tooltip: { enabled: false } } },
        });
    }
    if (el('chart-kpi11-category')) {
        new Chart(el('chart-kpi11-category'), {
            data: {
                labels: data.kpi11.labels,
                datasets: [
                    {
                        type: 'bar',
                        label: '%',
                        data: data.kpi11.rates,
                        backgroundColor: data.kpi11.rates.map((r) => (meets(r) ? COLOR.green : COLOR.red)),
                        borderRadius: 4,
                        maxBarThickness: 22,
                    },
                    ...(target === null
                        ? []
                        : [
                              {
                                  type: 'line',
                                  label: `Target ${target}%`,
                                  data: data.kpi11.labels.map(() => target),
                                  borderColor: COLOR.text,
                                  borderDash: [5, 4],
                                  borderWidth: 1.5,
                                  pointRadius: 0,
                              },
                          ]),
                ],
            },
            options: {
                indexAxis: 'y',
                scales: {
                    x: { min: 0, max: 100, grid: { color: COLOR.grid }, border: { display: false }, ticks: { callback: (v) => `${v}%` } },
                    y: { grid: { display: false }, border: { display: false }, ticks: wrappedTicks },
                },
            },
        });
    }

    // KPI-12 Rasio penolakan: bars per official rejection reason.
    if (el('chart-kpi12')) {
        new Chart(el('chart-kpi12'), {
            type: 'bar',
            data: {
                labels: data.kpi12.labels,
                datasets: [
                    {
                        data: data.kpi12.counts,
                        backgroundColor: data.kpi12.counts.map((_, i) => (i === 0 ? '#6f6f6f' : COLOR.grey)),
                        borderRadius: 4,
                        maxBarThickness: 22,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, grid: { color: COLOR.grid }, border: { display: false }, ticks: { precision: 0 } },
                    y: { grid: { display: false }, border: { display: false }, ticks: wrappedTicks },
                },
            },
        });
    }

    // KPI-13 Selesai berbukti: donut against the 95% target.
    if (el('chart-kpi13')) {
        doughnut(el('chart-kpi13'), data.kpi13.labels, data.kpi13.counts, [COLOR.green, COLOR.red], { cutout: '72%' });
    }
}

const source = document.getElementById('kpi-chart-data');
if (source) {
    render(JSON.parse(source.textContent));
}
