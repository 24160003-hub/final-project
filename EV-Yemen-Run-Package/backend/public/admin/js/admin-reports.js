(() => {
    const dataNode = document.getElementById('reportChartData');
    if (!dataNode) return;

    let report = {};
    try {
        report = JSON.parse(dataNode.textContent || '{}');
    } catch (error) {
        console.error('تعذر قراءة بيانات التقارير.', error);
        return;
    }

    const palette = ['#1B5F51', '#538477', '#7CA398', '#A8C1B9', '#CBDAD5', '#DCE7E3'];
    const formatNumber = value => Number(value || 0).toLocaleString('ar');
    const baseOptions = {
        responsive: true,
        maintainAspectRatio: false,
        animation: { duration: 240 },
        interaction: { intersect: false, mode: 'index' },
        plugins: {
            legend: { display: false },
            tooltip: {
                rtl: true,
                displayColors: true,
                titleFont: { family: 'Cairo' },
                bodyFont: { family: 'Cairo' },
                padding: 9,
                cornerRadius: 7,
            },
        },
    };
    const valueAxis = {
        beginAtZero: true,
        grid: { color: 'rgba(27,95,81,.08)', drawTicks: false },
        border: { display: false },
        ticks: { precision: 0, color: '#75837D', font: { family: 'Cairo', size: 9 } },
    };

    const showEmpty = id => {
        const canvas = document.getElementById(id);
        const empty = document.querySelector(`[data-empty-for="${id}"]`);
        if (canvas) canvas.closest('.report-chart')?.classList.add('is-empty');
        empty?.classList.add('is-visible');
    };
    const createChart = (id, config) => {
        const canvas = document.getElementById(id);
        if (!canvas) return;
        const hasValues = (config.data?.datasets || []).some(dataset =>
            (dataset.data || []).some(value => Number(value || 0) !== 0)
        );
        if (!window.Chart || !hasValues) {
            showEmpty(id);
            return;
        }
        try {
            new Chart(canvas, config);
        } catch (error) {
            console.error(`تعذر عرض الرسم ${id}.`, error);
            showEmpty(id);
        }
    };

    const centerTotal = {
        id: 'evYemenDonutCenter',
        afterDraw(chart) {
            const area = chart.chartArea;
            if (!area) return;
            const total = chart.data.datasets[0].data.reduce((sum, value) => sum + Number(value || 0), 0);
            const ctx = chart.ctx;
            const centerX = (area.left + area.right) / 2;
            const centerY = (area.top + area.bottom) / 2;
            ctx.save();
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#263A35';
            ctx.font = '700 18px Cairo';
            ctx.fillText(formatNumber(total), centerX, centerY - 6);
            ctx.fillStyle = '#75837D';
            ctx.font = '500 9px Cairo';
            ctx.fillText('الإجمالي', centerX, centerY + 12);
            ctx.restore();
        },
    };

    const renderDonut = (chartId, legendId, values) => {
        const labels = values?.labels || [];
        const numbers = (values?.values || []).map(Number);
        const total = numbers.reduce((sum, value) => sum + value, 0);
        if (!labels.length || total <= 0) {
            showEmpty(chartId);
            return;
        }

        const legend = document.getElementById(legendId);
        if (legend) {
            legend.replaceChildren(...labels.map((label, index) => {
                const item = document.createElement('div');
                item.className = 'report-legend-item';
                const dot = document.createElement('span');
                dot.className = 'report-legend-dot';
                dot.style.backgroundColor = palette[index % palette.length];
                const name = document.createElement('span');
                name.className = 'report-legend-name';
                name.textContent = label || 'غير محدد';
                const value = document.createElement('strong');
                value.className = 'report-legend-value';
                value.textContent = `${formatNumber(numbers[index])} · ${((numbers[index] * 100) / total).toFixed(1)}%`;
                item.append(dot, name, value);
                return item;
            }));
        }

        createChart(chartId, {
            type: 'doughnut',
            data: { labels, datasets: [{ data: numbers, backgroundColor: labels.map((_, i) => palette[i % palette.length]), borderColor: '#fff', borderWidth: 3, hoverOffset: 4 }] },
            plugins: [centerTotal],
            options: { ...baseOptions, cutout: '70%', layout: { padding: 3 }, plugins: { ...baseOptions.plugins, tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => ` ${item.label}: ${formatNumber(item.raw)} (${total ? ((Number(item.raw) * 100) / total).toFixed(1) : 0}%)` } } } },
        });
    };

    const renderHorizontalBars = (id, values, color = palette[0]) => {
        const labels = values?.labels || [];
        const numbers = (values?.values || []).map(Number);
        if (!labels.length || !numbers.some(value => value > 0)) {
            showEmpty(id);
            return;
        }
        createChart(id, {
            type: 'bar',
            data: { labels, datasets: [{ data: numbers, backgroundColor: color, hoverBackgroundColor: '#1B5F51', borderRadius: 4, barThickness: 10, maxBarThickness: 13 }] },
            options: {
                ...baseOptions,
                indexAxis: 'y',
                layout: { padding: { left: 1, right: 5, top: 0, bottom: 0 } },
                scales: {
                    x: { ...valueAxis, ticks: { ...valueAxis.ticks, maxTicksLimit: 5 } },
                    y: { grid: { display: false }, border: { display: false }, ticks: { color: '#43574E', font: { family: 'Cairo', size: 9 }, callback(value) { const label = this.getLabelForValue(value); return label.length > 24 ? `${label.slice(0, 23)}…` : label; } } },
                },
                plugins: { ...baseOptions.plugins, tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => ` ${formatNumber(item.raw)}` } } },
            },
        });
    };

    const points = report.trend || [];
    const activeTrend = points.some(point => Number(point.users) || Number(point.bookings));
    if (activeTrend) {
        const areaFill = (top, bottom) => context => {
            const { chart, ctx } = context;
            const area = chart.chartArea;
            if (!area) return top;
            const gradient = ctx.createLinearGradient(0, area.top, 0, area.bottom);
            gradient.addColorStop(0, top);
            gradient.addColorStop(1, bottom);
            return gradient;
        };
        createChart('activityChart', {
            type: 'line',
            data: {
                labels: points.map(point => point.label),
                datasets: [
                    { label: 'الحجوزات', data: points.map(point => Number(point.bookings)), borderColor: '#1B5F51', backgroundColor: areaFill('rgba(27,95,81,.24)', 'rgba(27,95,81,.015)'), borderWidth: 2.2, pointRadius: points.length > 45 ? 0 : 2.5, pointHoverRadius: 5, pointHitRadius: 8, pointBackgroundColor: '#1B5F51', pointBorderColor: '#fff', pointBorderWidth: 1.5, tension: .34, fill: true, spanGaps: false },
                    { label: 'المستخدمون الجدد', data: points.map(point => Number(point.users)), borderColor: '#7CA398', backgroundColor: areaFill('rgba(124,163,152,.22)', 'rgba(124,163,152,.012)'), borderWidth: 2, pointRadius: points.length > 45 ? 0 : 2.3, pointHoverRadius: 5, pointBackgroundColor: '#7CA398', pointBorderColor: '#fff', pointBorderWidth: 1.5, tension: .34, fill: true, spanGaps: false },
                ],
            },
            options: {
                ...baseOptions,
                interaction: { intersect: false, mode: 'index' },
                scales: {
                    x: { grid: { display: false }, border: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 10, maxRotation: 0, minRotation: 0, color: '#75837D', font: { family: 'Cairo', size: 9 } } },
                    y: { ...valueAxis, ticks: { ...valueAxis.ticks, maxTicksLimit: 5 } },
                },
                plugins: { ...baseOptions.plugins, legend: { display: true, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 7, boxHeight: 7, padding: 12, color: '#43574E', font: { family: 'Cairo', size: 10 } } }, tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => ` ${item.dataset.label}: ${formatNumber(item.raw)}` } } },
            },
        });
    } else showEmpty('activityChart');

    renderDonut('bookingStatusChart', 'bookingStatusLegend', report.bookingStatuses);
    renderDonut('paymentStatusChart', 'paymentStatusLegend', report.paymentStatuses);
    renderDonut('userRoleChart', 'userRoleLegend', report.roles);

    const revenue = report.revenue || { labels: [], values: [] };
    if (revenue.values.some(value => Number(value) > 0)) {
        createChart('revenueChart', {
            type: 'bar',
            data: { labels: revenue.labels, datasets: [{ label: 'الإيرادات', data: revenue.values.map(Number), backgroundColor: 'rgba(27,95,81,.78)', hoverBackgroundColor: '#1B5F51', borderRadius: 4, maxBarThickness: 16 }] },
            options: { ...baseOptions, scales: { x: { grid: { display: false }, border: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 10, maxRotation: 0, color: '#75837D', font: { family: 'Cairo', size: 9 } } }, y: { ...valueAxis, ticks: { ...valueAxis.ticks, callback: value => Number(value).toLocaleString('ar') } } }, plugins: { ...baseOptions.plugins, tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => ` ${Number(item.raw || 0).toLocaleString('ar', { maximumFractionDigits: 2 })}` } } } },
        });
    } else showEmpty('revenueChart');

    const commission = report.commission || { labels: [], values: [] };
    if (commission.values.some(value => Number(value) > 0)) {
        createChart('commissionChart', {
            type: 'line',
            data: { labels: commission.labels, datasets: [{ label: 'عمولة المنصة 1.5%', data: commission.values.map(Number), borderColor: '#14785b', backgroundColor: 'rgba(37,180,147,.18)', borderWidth: 2, pointRadius: commission.labels.length > 45 ? 0 : 2.5, tension: .3, fill: true }] },
            options: { ...baseOptions, scales: { x: { grid: { display: false }, border: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 10, maxRotation: 0, color: '#75837D', font: { family: 'Cairo', size: 9 } } }, y: { ...valueAxis, ticks: { ...valueAxis.ticks, callback: value => Number(value).toLocaleString('ar') } } }, plugins: { ...baseOptions.plugins, legend: { display: true, position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', font: { family: 'Cairo' } } }, tooltip: { ...baseOptions.plugins.tooltip, callbacks: { label: item => ` ${Number(item.raw || 0).toLocaleString('ar', { maximumFractionDigits: 2 })}` } } } },
        });
    } else showEmpty('commissionChart');

    renderHorizontalBars('topCarsChart', report.topCars, '#1B5F51');
    renderHorizontalBars('topModelsChart', report.topModels, '#538477');
    renderHorizontalBars('topFavoritesChart', report.topFavorites, '#7CA398');
    Object.entries(report.stations || {}).forEach(([event, values], index) => renderHorizontalBars(`chart-${event}`, values, palette[index % palette.length]));
    const regionColors = { station: '#1B5F51', service: '#538477', providers: '#7CA398', charging: '#A8C1B9' };
    const regionCharts = { station: 'stationRegionsChart', service: 'serviceRegionsChart', providers: 'providerRegionsChart', charging: 'chargingRegionsChart' };
    Object.entries(regionCharts).forEach(([key, id]) => renderHorizontalBars(id, report.regions?.[key], regionColors[key]));

    const captions = {
        activityChart: 'عدد الحجوزات والتسجيلات الجديدة في كل يوم من الفترة المحددة.',
        bookingStatusChart: 'توزيع الحجوزات حسب حالتها المسجلة في النظام.',
        revenueChart: 'مجموع المدفوعات الناجحة حسب يوم الدفع.',
        paymentStatusChart: 'عدد عمليات الدفع موزعًا حسب الحالة المسجلة.',
        topCarsChart: 'ترتيب السيارات حسب عدد الحجوزات خلال الفترة.',
        topModelsChart: 'عدد مرات فتح تفاصيل كل موديل؛ يعتمد على أحداث العرض المسجلة.',
        topFavoritesChart: 'عدد مرات إضافة السيارة إلى المفضلة خلال الفترة.',
        stationRegionsChart: 'عمليات البحث عن محطات بحسب المنطقة المسجلة.',
        serviceRegionsChart: 'عمليات البحث عن الخدمات بحسب المنطقة المسجلة.',
        providerRegionsChart: 'عمليات البحث عن مزودي الخدمات بحسب المنطقة.',
        chargingRegionsChart: 'عمليات البحث والتوصية بالمحطات بحسب المنطقة.',
        userRoleChart: 'توزيع التسجيلات الجديدة حسب دور الحساب.',
    };
    Object.entries(captions).forEach(([id, text]) => {
        const canvas = document.getElementById(id);
        const body = canvas?.closest('.ev-card-body');
        if (!body || body.querySelector('.report-caption')) return;
        const caption = document.createElement('p');
        caption.className = 'report-caption';
        caption.textContent = text;
        body.append(caption);
    });

    const form = document.getElementById('reportFilters');
    const period = document.getElementById('period');
    const from = document.getElementById('from');
    const to = document.getElementById('to');
    const apply = document.getElementById('applyFilters');
    const syncDates = () => {
        const custom = period?.value === 'custom';
        if (from) from.disabled = !custom;
        if (to) to.disabled = !custom;
        if (from && to) {
            to.min = from.value || '';
            from.max = to.value || '';
            from.setCustomValidity('');
            to.setCustomValidity('');
        }
    };
    period?.addEventListener('change', syncDates);
    from?.addEventListener('input', syncDates);
    to?.addEventListener('input', syncDates);
    from?.addEventListener('change', syncDates);
    to?.addEventListener('change', syncDates);
    syncDates();
    form?.addEventListener('submit', event => {
        if (period?.value === 'custom' && from?.value && to?.value && from.value > to.value) {
            event.preventDefault();
            to.setCustomValidity('تاريخ النهاية يجب ألا يسبق تاريخ البداية.');
            to.reportValidity();
            return;
        }
        to?.setCustomValidity('');
        if (apply) { apply.disabled = true; apply.innerHTML = '<span class="spinner-border spinner-border-sm"></span> جارٍ التطبيق'; }
    });
    document.getElementById('printReport')?.addEventListener('click', () => window.print());
})();
