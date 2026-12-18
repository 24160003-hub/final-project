import Chart from 'chart.js/auto';

const palette = ['#1b5f51', '#53a58e', '#174e45', '#86bfae', '#aed7ca', '#cbdad5'];
const charts = new Map();
const number = value => new Intl.NumberFormat('ar', { maximumFractionDigits: 2 }).format(Number(value || 0));
const currency = value => `$${number(value, 2)}`;

Chart.defaults.font.family = 'Cairo, Tahoma, Arial, sans-serif';
Chart.defaults.color = '#748a84';
Chart.defaults.locale = 'ar';

function canvasFor(id) {
    return document.getElementById(id);
}

function hostFor(id) {
    return canvasFor(id)?.closest('.report-plot');
}

function hasValues(...groups) {
    return groups.flat().some(value => Number(value) > 0);
}

function gradient(context, color, alpha = 0.24) {
    const area = context.chart.chartArea;
    if (!area) return color;
    const fill = context.chart.ctx.createLinearGradient(0, area.top, 0, area.bottom);
    fill.addColorStop(0, color.replace(')', `, ${alpha})`).replace('rgb(', 'rgba('));
    fill.addColorStop(1, color.replace(')', ', 0)').replace('rgb(', 'rgba('));
    return fill;
}

const axisBase = {
    grid: { color: 'rgba(27,95,81,.08)', drawTicks: false },
    border: { display: false },
    ticks: { color: '#748a84', font: { family: 'Cairo, Tahoma, Arial, sans-serif', size: 9 }, textDirection: 'rtl' },
};

function commonOptions() {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 180 },
        interaction: { intersect: false, mode: 'index' },
        layout: { padding: { top: 4, right: 3, bottom: 1, left: 3 } },
        plugins: {
            legend: { display: false },
            tooltip: {
                rtl: true,
                textDirection: 'rtl',
                displayColors: true,
                titleFont: { family: 'Cairo, Tahoma, Arial, sans-serif' },
                bodyFont: { family: 'Cairo, Tahoma, Arial, sans-serif' },
                padding: 9,
                cornerRadius: 7,
            },
        },
    };
}

function axes(maxTicks = 6) {
    return {
        x: { ...axisBase, ticks: { ...axisBase.ticks, maxTicksLimit: maxTicks, maxRotation: 0, autoSkip: true } },
        y: { ...axisBase, beginAtZero: true, ticks: { ...axisBase.ticks, precision: 0, maxTicksLimit: 5 } },
    };
}

function dataset(label, values, color, options = {}) {
    return {
        label,
        data: (values || []).map(Number),
        borderColor: color,
        backgroundColor: color,
        borderWidth: 2,
        pointRadius: 2.5,
        pointHoverRadius: 4,
        pointBackgroundColor: '#fff',
        pointBorderWidth: 2,
        tension: 0.34,
        ...options,
    };
}

function barConfig(id, series, horizontal = false, color = palette[0]) {
    const values = series?.values || [];
    return {
        type: 'bar',
        data: { labels: series?.labels || [], datasets: [dataset('العدد', values, color, { backgroundColor: values.map((_, i) => palette[i % 2]), borderRadius: 5, borderSkipped: false, maxBarThickness: horizontal ? 17 : 30 })] },
        options: {
            ...commonOptions(),
            indexAxis: horizontal ? 'y' : 'x',
            scales: horizontal ? {
                x: { ...axisBase, beginAtZero: true, ticks: { ...axisBase.ticks, precision: 0, maxTicksLimit: 5 } },
                y: { ...axisBase, position: 'right', grid: { display: false }, ticks: { ...axisBase.ticks, autoSkip: false } },
            } : axes(6),
        },
        hasData: hasValues(values),
    };
}

function areaConfig(series, label) {
    const labels = series?.labels || [];
    const current = series?.values || [];
    const previous = series?.previous || [];
    return {
        type: 'line',
        data: {
            labels,
            datasets: [
                dataset('الفترة الحالية', current, palette[0], { fill: true, backgroundColor: context => gradient(context, 'rgb(27,95,81)', 0.23) }),
                dataset('الفترة السابقة', previous, palette[1], { fill: true, borderDash: [5, 4], backgroundColor: context => gradient(context, 'rgb(83,165,142)', 0.12) }),
            ],
        },
        options: { ...commonOptions(), scales: axes(7), plugins: { ...commonOptions().plugins, legend: { display: false }, tooltip: { ...commonOptions().plugins.tooltip, callbacks: { title: items => items[0]?.label || '', label: item => `${item.dataset.label}: ${number(item.raw)}` } } } },
        hasData: hasValues(current, previous),
        label,
    };
}

function doughnutConfig(series) {
    const values = series?.values || [];
    return {
        type: 'doughnut',
        data: { labels: series?.labels || [], datasets: [{ data: values.map(Number), backgroundColor: values.map((_, i) => palette[i % palette.length]), borderColor: '#fff', borderWidth: 2, hoverOffset: 4 }] },
        options: {
            ...commonOptions(),
            cutout: '70%',
            layout: { padding: 5 },
            plugins: {
                ...commonOptions().plugins,
                tooltip: { ...commonOptions().plugins.tooltip, callbacks: { label: item => { const total = item.dataset.data.reduce((sum, value) => sum + Number(value || 0), 0); const value = Number(item.raw || 0); const ratio = total ? Math.round(value * 100 / total) : 0; return `${item.label}: ${number(value)} (${number(ratio)}٪)`; } } },
            },
        },
        hasData: hasValues(values),
    };
}

function financeConfig(series) {
    const labels = series?.labels || [];
    const deposits = (series?.deposits || []).map(Number);
    const commissions = (series?.commission || []).map(Number);
    return {
        type: 'bar',
        data: { labels, datasets: [
            dataset('العربون', deposits, palette[0], { backgroundColor: palette[0], borderRadius: 4, borderSkipped: false, maxBarThickness: 18 }),
            dataset('عمولة 1.5%', commissions, palette[1], { backgroundColor: palette[1], borderRadius: 4, borderSkipped: false, maxBarThickness: 18, yAxisID: 'yCommission' }),
        ] },
        options: {
            ...commonOptions(),
            scales: {
                x: { ...axisBase, ticks: { ...axisBase.ticks, maxTicksLimit: 7, maxRotation: 0, autoSkip: true } },
                y: { ...axisBase, beginAtZero: true, ticks: { ...axisBase.ticks, precision: 0, maxTicksLimit: 4 } },
                yCommission: { ...axisBase, beginAtZero: true, position: 'left', display: false, grid: { display: false } },
            },
            plugins: { ...commonOptions().plugins, tooltip: { ...commonOptions().plugins.tooltip, callbacks: { label: item => `${item.dataset.label}: ${currency(item.raw)}` } } },
        },
        hasData: hasValues(deposits),
    };
}

function searchConfig(series) {
    const labels = series?.labels || [];
    const values = [series?.stations || [], series?.services || [], series?.providers || []];
    return {
        type: 'line',
        data: { labels, datasets: [
            dataset('المحطات', values[0], palette[0], { fill: true, backgroundColor: context => gradient(context, 'rgb(27,95,81)', 0.17) }),
            dataset('الخدمات', values[1], palette[1], { fill: true, backgroundColor: context => gradient(context, 'rgb(83,165,142)', 0.11) }),
            dataset('مزودو الخدمات', values[2], palette[2], { fill: false, borderDash: [4, 3] }),
        ] },
        options: { ...commonOptions(), scales: axes(7) },
        hasData: hasValues(...values),
    };
}

const definitions = {
    stationSearchChart: data => barConfig('stationSearchChart', data.stations, true),
    stationViewsChart: data => barConfig('stationViewsChart', data.stationViews, true, palette[1]),
    regionsChart: data => barConfig('regionsChart', data.regions, true),
    bookedCarsChart: data => barConfig('bookedCarsChart', data.cars),
    bookingTrendChart: data => areaConfig(data.bookings, 'الحجوزات'),
    bookingBranchesChart: data => barConfig('bookingBranchesChart', data.branches),
    bookingStatusChart: data => doughnutConfig(data.bookingStatuses),
    userGrowthChart: data => areaConfig(data.users, 'المستخدمون'),
    userRolesChart: data => doughnutConfig(data.roles),
    financeChart: data => financeConfig(data.finance),
    searchActivityChart: data => searchConfig(data.search),
};

const legendTargets = { bookingStatusChart: 'bookingStatusLegend', userRolesChart: 'userRolesLegend', searchActivityChart: 'searchActivityLegend' };

function setEmptyState(id, isEmpty) {
    hostFor(id)?.classList.toggle('is-empty', isEmpty);
}

function syncLegend(id, config) {
    const targetId = legendTargets[id];
    const legend = targetId && document.getElementById(targetId);
    if (!legend) return;
    const labels = config.data.labels || [];
    if (id === 'searchActivityChart') {
        const datasets = config.data.datasets || [];
        legend.replaceChildren(...datasets.map(item => {
            const row = document.createElement('span');
            row.className = 'report-legend-item';
            const swatch = document.createElement('i');
            swatch.className = 'report-legend-swatch';
            swatch.style.backgroundColor = item.borderColor;
            const name = document.createElement('span');
            name.textContent = item.label;
            row.append(swatch, name);
            return row;
        }));
        return;
    }
    const values = config.data.datasets[0]?.data || [];
    const total = values.reduce((sum, value) => sum + Number(value || 0), 0);
    legend.replaceChildren(...labels.map((label, index) => {
        const row = document.createElement('div');
        row.className = 'report-legend-item';
        const swatch = document.createElement('i');
        swatch.className = 'report-legend-swatch';
        swatch.style.backgroundColor = palette[index % palette.length];
        const name = document.createElement('span');
        name.textContent = label || 'غير محدد';
        const value = document.createElement('b');
        const amount = Number(values[index] || 0);
        value.textContent = `${number(amount)} · ${total ? number(Math.round(amount * 100 / total)) : '0'}٪`;
        row.append(swatch, name, value);
        return row;
    }));
}

function updateCharts(data) {
    Object.entries(definitions).forEach(([id, makeConfig]) => {
        const canvas = canvasFor(id);
        if (!canvas) return;
        const config = makeConfig(data || {});
        const current = charts.get(id) || Chart.getChart(canvas);
        if (current && current.config.type === config.type) {
            current.data = config.data;
            current.options = config.options;
            current.update();
            charts.set(id, current);
        } else {
            current?.destroy();
            const instance = new Chart(canvas, { type: config.type, data: config.data, options: config.options });
            charts.set(id, instance);
        }
        setEmptyState(id, !config.hasData);
        syncLegend(id, config);
    });
}

function updateValue(node, value) {
    const small = node.querySelector('small');
    node.textContent = number(value);
    if (small) node.append(' ', small);
}

function updateSummary(summary) {
    document.querySelectorAll('[data-report-kpi]').forEach(node => {
        const key = node.dataset.reportKpi;
        updateValue(node, key === 'depositTotal' ? summary.depositTotal : summary.paymentTotal);
    });
    document.querySelectorAll('[data-report-finance]').forEach(node => updateValue(node, summary[node.dataset.reportFinance]));
    document.querySelectorAll('[data-report-total]').forEach(node => updateValue(node, summary[node.dataset.reportTotal]));
    const period = document.getElementById('reportPeriodLabel');
    if (period) period.textContent = summary.label;
}

function syncExportLinks(form) {
    const params = new URLSearchParams(new FormData(form));
    document.querySelectorAll('.report-export').forEach(link => {
        const target = new URL(link.href, window.location.origin);
        target.search = params.toString();
        link.href = target.toString();
    });
}

async function loadFilteredData(form, { updateUrl = true } = {}) {
    const submit = document.getElementById('applyFilters');
    const params = new URLSearchParams(new FormData(form));
    const endpoint = new URL(form.dataset.chartsUrl, window.location.origin);
    endpoint.search = params.toString();
    if (submit) submit.disabled = true;
    form.classList.add('is-loading');
    try {
        const response = await fetch(endpoint, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const payload = await response.json();
        updateCharts(payload.charts);
        updateSummary(payload.summary);
        syncExportLinks(form);
        if (updateUrl) history.replaceState({}, '', `${form.action}?${params.toString()}`);
        document.getElementById('reportFilterError')?.remove();
    } catch (error) {
        console.error('تعذر تحديث تقارير الفترة المحددة.', error);
        let message = document.getElementById('reportFilterError');
        if (!message) {
            message = document.createElement('div');
            message.id = 'reportFilterError';
            message.className = 'alert alert-danger report-alert';
            message.setAttribute('role', 'alert');
            form.before(message);
        }
        message.textContent = 'تعذر تحديث التقارير. تحققي من الاتصال ثم حاولي مجددًا.';
    } finally {
        if (submit) submit.disabled = false;
        form.classList.remove('is-loading');
    }
}

function initReportFilters() {
    const form = document.getElementById('reportFilters');
    if (!form) return;
    const period = document.getElementById('period');
    const from = document.getElementById('from');
    const to = document.getElementById('to');
    const presets = document.querySelectorAll('.report-preset');
    const sync = () => {
        const isCustom = period?.value === 'custom';
        if (from) from.disabled = !isCustom;
        if (to) to.disabled = !isCustom;
        if (from && to) { to.min = from.value || ''; from.max = to.value || ''; }
        presets.forEach(button => button.classList.toggle('is-active', button.dataset.period === period?.value));
    };
    presets.forEach(button => button.addEventListener('click', () => {
        if (!period) return;
        period.value = button.dataset.period;
        if (button.dataset.period === 'custom') { sync(); from?.focus(); return; }
        sync(); loadFilteredData(form);
    }));
    from?.addEventListener('input', sync);
    to?.addEventListener('input', sync);
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (period?.value === 'custom' && (!from?.value || !to?.value || from.value > to.value)) {
            to?.setCustomValidity(!from?.value || !to?.value ? 'اختاري تاريخ البداية والنهاية.' : 'تاريخ النهاية يجب ألا يسبق تاريخ البداية.');
            to?.reportValidity();
            return;
        }
        to?.setCustomValidity('');
        sync();
        loadFilteredData(form);
    });
    document.getElementById('resetReportFilters')?.addEventListener('click', event => {
        event.preventDefault();
        period.value = 'month';
        if (from) from.value = '';
        if (to) to.value = '';
        form.querySelector('[name="role"]').value = '';
        form.querySelector('[name="dealer_id"]').value = '';
        sync();
        loadFilteredData(form);
    });
    sync();
}

export function initAdminReports() {
    const node = document.getElementById('reportChartData');
    if (!node) return;
    let data;
    try { data = JSON.parse(node.textContent || '{}'); } catch (error) { console.error('تعذر قراءة بيانات التقارير.', error); return; }
    updateCharts(data);
    initReportFilters();
}
