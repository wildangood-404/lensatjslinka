import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;
const homeCharts = new WeakMap();
const rupiahNumberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const compactNumberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
const compactIntegerFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
const homeChartResizeObservers = new WeakMap();
const compactRupiah = (value, formatter = compactNumberFormatter) => {
    const amount = Number(value) || 0;
    const absolute = Math.abs(amount);
    const units = [
        { threshold: 1_000_000_000, suffix: 'M' },
        { threshold: 1_000_000, suffix: 'jt' },
        { threshold: 1_000, suffix: 'rb' },
    ];
    const unit = units.find(({ threshold }) => absolute >= threshold);
    if (!unit) return rupiahNumberFormatter.format(amount);

    return `${amount < 0 ? '-' : ''}${formatter.format(absolute / unit.threshold)} ${unit.suffix}`;
};
const currencyEndpointScale = (minimum, maximum, formatter) => ({
    beginAtZero: true,
    min: minimum,
    max: maximum,
    afterBuildTicks(axis) {
        axis.ticks = minimum === maximum
            ? [{ value: minimum }]
            : [{ value: minimum }, { value: maximum }];
    },
    ticks: {
        autoSkip: false,
        color: '#475569',
        callback: formatter,
        font: { family: 'Poppins' },
    },
});
const doughnutLegendLabelsWithValues = (chart, formatValue) => (
    Chart.overrides.doughnut.plugins.legend.labels.generateLabels(chart)
        .map((item) => ({
            ...item,
            text: `${item.text} (${formatValue(chart.data.datasets[0].data[item.index])})`,
        }))
);
const homeValueLabels = {
    id: 'homeValueLabels',
    afterDatasetsDraw(chart, _args, options) {
        if (typeof options?.formatter !== 'function') return;

        const { ctx } = chart;
        const datasets = chart.data?.datasets;
        if (!Array.isArray(datasets)) return;
        const doughnutData = chart.config.type === 'doughnut' ? datasets[0]?.data : null;
        const valueScale = options.stackedTotal ? chart.scales?.y : null;
        if (chart.config.type === 'doughnut' && !Array.isArray(doughnutData)) return;
        if (options.stackedTotal && !valueScale) return;
        const fontSize = options.fontSize || 10;
        ctx.save();
        ctx.font = `600 ${fontSize}px Poppins, sans-serif`;
        ctx.textBaseline = 'middle';

        if (chart.config.type === 'doughnut') {
            const meta = chart.getDatasetMeta(0);
            meta.data.forEach((arc, index) => {
                const value = Number(doughnutData[index]) || 0;
                if (value <= 0) return;

                const label = String(options.formatter(value));
                const { x, y, startAngle, endAngle, innerRadius, outerRadius } = arc.getProps(
                    ['x', 'y', 'startAngle', 'endAngle', 'innerRadius', 'outerRadius'],
                    true,
                );
                const angle = (startAngle + endAngle) / 2;
                const radius = (innerRadius + outerRadius) / 2;
                const fitsInside = ctx.measureText(label).width + 8
                    <= 2 * radius * Math.sin(Math.min(Math.PI, endAngle - startAngle) / 2);
                const labelRadius = fitsInside ? radius : outerRadius + fontSize;
                const labelX = x + Math.cos(angle) * labelRadius;
                const labelY = y + Math.sin(angle) * labelRadius;

                ctx.textAlign = 'center';
                ctx.fillStyle = fitsInside ? '#ffffff' : '#0f172a';
                ctx.fillText(label, labelX, labelY);
            });
        } else if (options.stackedTotal) {
            const visibleDatasets = datasets
                .map((dataset, datasetIndex) => ({ dataset, datasetIndex }))
                .filter(({ dataset, datasetIndex }) => (
                    Array.isArray(dataset?.data) && chart.isDatasetVisible(datasetIndex)
                ));
            const firstDatasetIndex = visibleDatasets[0]?.datasetIndex;
            if (firstDatasetIndex !== undefined) {
                const meta = chart.getDatasetMeta(firstDatasetIndex);
                meta.data.forEach((element, index) => {
                    const total = visibleDatasets.reduce(
                        (sum, { dataset }) => sum + (Number(dataset.data?.[index]) || 0),
                        0,
                    );
                    const label = String(options.formatter(total));
                    ctx.textAlign = 'center';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(label, element.x, Math.max(fontSize / 2, valueScale.getPixelForValue(total) - fontSize));
                });
            }
        } else {
            datasets.forEach((dataset, datasetIndex) => {
                if (!Array.isArray(dataset?.data)) return;
                if (!chart.isDatasetVisible(datasetIndex)) return;
                if (options.onlyDatasetLabel && dataset.label !== options.onlyDatasetLabel) return;
                const meta = chart.getDatasetMeta(datasetIndex);
                if (options.insideOnly && meta.type !== 'bar') return;
                meta.data.forEach((bar, index) => {
                    const value = Number(dataset.data[index]) || 0;
                    if (value === 0 && !options.showZero) return;

                    const label = String(options.formatter(value));
                    const { x, y, base } = bar.getProps(['x', 'y', 'base'], true);
                    const width = Math.abs(x - base);
                    const labelY = options.separateDatasetLabels
                        ? y + (datasetIndex - (chart.data.datasets.length - 1) / 2) * (fontSize + 3)
                        : y;
                    if (options.insideOnly) {
                        const horizontalPadding = 6;
                        const { width: barWidth, height: barHeight } = bar.getProps(['width', 'height'], true);
                        const horizontal = chart.options.indexAxis === 'y';
                        const availableWidth = (horizontal ? width : barWidth) - horizontalPadding;
                        const availableHeight = horizontal ? barHeight : Math.abs(y - base);
                        if (availableWidth <= 0 || availableHeight < fontSize + 2) return;

                        let insideLabel = label;
                        if (ctx.measureText(label).width > availableWidth && options.compactWhenNeeded) {
                            insideLabel = [
                                `Rp ${compactRupiah(value)}`,
                                `Rp ${compactRupiah(value, compactIntegerFormatter)}`,
                            ].find((candidate) => ctx.measureText(candidate).width <= availableWidth);
                        }
                        if (!insideLabel || ctx.measureText(insideLabel).width > availableWidth) return;

                        const labelX = horizontal ? (x + base) / 2 : x;
                        const labelInsideY = horizontal ? y : (y + base) / 2;
                        ctx.textAlign = 'center';
                        if (options.textStrokeColor && options.textStrokeWidth) {
                            ctx.lineJoin = 'round';
                            ctx.strokeStyle = options.textStrokeColor;
                            ctx.lineWidth = options.textStrokeWidth;
                            ctx.strokeText(insideLabel, labelX, labelInsideY);
                        }
                        ctx.fillStyle = options.insideTextColor || '#ffffff';
                        ctx.fillText(insideLabel, labelX, labelInsideY);
                        return;
                    }

                    if (!options.forceOutside && width >= ctx.measureText(label).width + 8) {
                        ctx.textAlign = 'center';
                        ctx.fillStyle = '#ffffff';
                        ctx.fillText(label, (x + base) / 2, labelY);
                        return;
                    }

                    const positive = x >= base;
                    ctx.textAlign = positive ? 'left' : 'right';
                    ctx.fillStyle = '#0f172a';
                    ctx.fillText(label, x + (positive ? 5 : -5), labelY);
                });
            });
        }

        ctx.restore();
    },
};

const rupiahDigits = (value) => {
    const text = String(value ?? '').trim();
    if (text === '-') return '-';
    const digits = text.replace(/\D/g, '').replace(/^0+(?=\d)/, '');
    return digits === '' ? '' : `${text.startsWith('-') ? '-' : ''}${digits}`;
};

window.parseRupiahAmount = (value) => Number(rupiahDigits(value)) || 0;
window.formatRupiahAmount = (value) => `Rp ${rupiahNumberFormatter.format(Number(value) || 0)}`;
window.formatRupiahInput = (input) => {
    const rawValue = input.value;
    const value = rupiahDigits(rawValue);
    const formatted = value === '-' ? '-' : value === '' ? '' : rupiahNumberFormatter.format(Number(value));
    if (formatted === rawValue) return;

    const digitsBeforeCursor = input === document.activeElement
        ? rawValue.slice(0, input.selectionStart ?? rawValue.length).replace(/\D/g, '').length
        : null;
    input.value = formatted;
    if (digitsBeforeCursor !== null) {
        let cursor = 0;
        let digits = 0;
        while (cursor < formatted.length && digits < digitsBeforeCursor) {
            if (/\d/.test(formatted[cursor])) digits += 1;
            cursor += 1;
        }
        input.setSelectionRange(cursor, cursor);
    }
};

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-rupiah-input]').forEach(window.formatRupiahInput);
});
document.addEventListener('input', (event) => {
    const input = event.target.closest?.('[data-rupiah-input]');
    if (input) window.formatRupiahInput(input);
});
document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    event.target.querySelectorAll('[data-rupiah-input]').forEach((input) => {
        input.value = rupiahDigits(input.value);
    });
});

Alpine.data('homeShowcase', (root) => ({
    root,
    data: JSON.parse(root.querySelector('[data-home-showcase-data]')?.textContent || '{}'),
    mode: root.dataset.initialMode || 'news',
    newsIndex: 0,
    chartIndex: 0,
    pauseNews: false,
    selectedNews: null,
    selectedAnnualDetail: null,
    newsTimer: null,
    get news() {
        return this.data.news || [];
    },
    get currentNews() {
        return this.news[this.newsIndex] || {};
    },
    get programs() {
        return this.data.programs || { total: 0, pillars: [], statuses: [] };
    },
    get dashboardFilters() {
        return this.data.dashboardFilters || {};
    },
    get printTitle() {
        const chartTitles = ['Program TJSL', 'UMKM Binaan', 'UMKM Binaan Via BRI'];
        const year = this.dashboardFilters.tahun || new Date().getFullYear();
        return `Capaian & Grafik ${chartTitles[this.chartIndex]} — Tahun ${year}`;
    },
    get printFilterSummary() {
        const year = this.dashboardFilters.tahun || new Date().getFullYear();
        const month = this.dashboardFilters.bulan;
        const monthLabel = month ? this.data.programMonths?.[month] || `Bulan ${month}` : 'Semua bulan';
        const selectedId = this.dashboardFilters.tpb_dashboard_id;
        const selectedTpb = (this.data.tpbOptions || []).find((tpb) => String(tpb.id) === String(selectedId));
        const tpbNumber = String(selectedTpb?.nomor_tpb || `TPB ${selectedId || ''}`).trim();
        const tpbName = String(selectedTpb?.nama_tpb || '').trim();
        const tpbLabel = selectedTpb ? `${tpbNumber}${tpbName ? ` — ${tpbName}` : ''}` : selectedId ? tpbNumber : 'Semua TPB';
        const priority = String(this.dashboardFilters.is_program_prioritas) === '1'
            ? 'Prioritas'
            : String(this.dashboardFilters.is_program_prioritas) === '0' ? 'Non-Prioritas' : 'Semua';
        return `Tahun: ${year} · Bulan: ${monthLabel} · TPB: ${tpbLabel} · Status Prioritas: ${priority}`;
    },
    periodLabel() {
        const year = this.dashboardFilters.tahun || new Date().getFullYear();
        const month = this.dashboardFilters.bulan;
        const monthLabel = month ? this.data.programMonths?.[month] || `Bulan ${month}` : 'Semua bulan';
        return `${monthLabel} ${year}`;
    },
    get regular() {
        return this.data.regular || { total_mitra: 0, total_penyaluran: 0, regions: [], sectors: [], quality: [] };
    },
    get bri() {
        return this.data.bri || { total_mitra: 0, total_rka: 0, total_realization: 0, periods: [], regions: [], sectors: [], quality: [] };
    },
    fallbackImage: '/images/news/tjsl-placeholder.svg',
    init() {
        this.beforePrintHandler = () => {
            (homeCharts.get(this.root) || []).forEach((chart) => {
                chart.options.maintainAspectRatio = true;
                chart.resize();
            });
        };
        this.afterPrintHandler = () => {
            (homeCharts.get(this.root) || []).forEach((chart) => {
                chart.options.maintainAspectRatio = false;
                chart.resize();
            });
        };
        window.addEventListener('beforeprint', this.beforePrintHandler);
        window.addEventListener('afterprint', this.afterPrintHandler);
        if (this.mode === 'charts') {
            this.$nextTick(() => {
                this.renderCharts();
                this.resizeCharts();
            });
        } else {
            this.newsTimer = window.setInterval(() => {
                if (!this.pauseNews && this.news.length > 1) this.nextNews();
            }, 5000);
        }
    },
    destroy() {
        window.clearInterval(this.newsTimer);
        window.removeEventListener('beforeprint', this.beforePrintHandler);
        window.removeEventListener('afterprint', this.afterPrintHandler);
        this.destroyCharts();
    },
    setMode(mode) {
        if (this.mode === mode) return;
        this.mode = mode;
        if (mode === 'charts') {
            this.$nextTick(() => {
                this.renderCharts();
                this.resizeCharts();
            });
        } else {
            this.destroyCharts();
        }
    },
    goToNews(index) {
        if (!this.news.length) return;
        this.newsIndex = (index + this.news.length) % this.news.length;
    },
    nextNews() {
        this.goToNews(this.newsIndex + 1);
    },
    previousNews() {
        this.goToNews(this.newsIndex - 1);
    },
    goToChart(index) {
        this.chartIndex = (index + 3) % 3;
        this.destroyCharts();
        this.$nextTick(() => {
            this.renderCharts();
            this.resizeCharts();
        });
    },
    nextChart() {
        this.goToChart(this.chartIndex + 1);
    },
    previousChart() {
        this.goToChart(this.chartIndex - 1);
    },
    openPillar(pillar) {
        if (!pillar?.id || !this.data.reportUrl) return;
        const url = new URL(this.data.reportUrl, window.location.origin);
        url.searchParams.set('pillar_id', pillar.id);
        Object.entries(this.dashboardFilters).forEach(([key, value]) => {
            if (value !== '' && value !== null && value !== undefined) url.searchParams.set(key, value);
        });
        window.location.assign(url.toString());
    },
    openAnnualDetail(type, point) {
        if (!point) return;
        this.selectedNews = null;
        this.selectedAnnualDetail = { type, point };
    },
    closeAnnualDetail() {
        this.selectedAnnualDetail = null;
    },
    annualDetailTitle() {
        if (!this.selectedAnnualDetail) return '';
        const titles = {
            program: 'Program TJSL',
            regular: 'UMKM Binaan',
            bri: 'UMKM Binaan Via BRI',
        };

        return `${titles[this.selectedAnnualDetail.type] || 'Rincian Tahunan'} — ${this.selectedAnnualDetail.point.year}`;
    },
    annualOutstandingUrl() {
        if (!this.selectedAnnualDetail) return '';
        const { type, point } = this.selectedAnnualDetail;
        const reportUrl = type === 'regular'
            ? this.data.regularReportUrl
            : type === 'bri'
                ? this.data.briReportUrl
                : null;
        if (!reportUrl) return '';

        const url = new URL(reportUrl, window.location.origin);
        if (type === 'bri') url.searchParams.set('tahun', String(point.year));

        return url.toString();
    },
    openNews(news) {
        this.closeAnnualDetail();
        this.selectedNews = news;
    },
    closeNews() {
        this.selectedNews = null;
    },
    number(value) {
        return new Intl.NumberFormat('id-ID').format(Number(value) || 0);
    },
    rupiah(value) {
        return window.formatRupiahAmount(value);
    },
    percentage(value) {
        return `${new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }).format(Number(value) || 0)}%`;
    },
    destroyCharts() {
        homeChartResizeObservers.get(this.root)?.disconnect();
        homeChartResizeObservers.delete(this.root);
        (homeCharts.get(this.root) || []).forEach((chart) => {
            chart.stop();
            chart.destroy();
        });
        homeCharts.delete(this.root);
    },
    resizeCharts() {
        window.requestAnimationFrame(() => {
            (homeCharts.get(this.root) || []).forEach((chart) => chart.resize());
        });
    },
    renderCharts() {
        if (this.mode !== 'charts') return;
        this.destroyCharts();

        const colors = (items) => items.map((item) => item.color);
        const labels = (items) => items.map((item) => item.label);
        const totals = (items) => items.map((item) => item.total);
        const make = (name, type, chartLabels, datasets, options = {}) => {
            const canvas = this.root.querySelector(`[data-home-chart="${name}"]`);
            if (!canvas) return;
            const { valueLabels, tpbRowHeight, ...chartOptions } = options;
            if (name === 'program-tpb-budget' && canvas.parentElement) {
                const rowHeight = tpbRowHeight || 48;
                const chartHeight = Math.max(300, chartLabels.length * rowHeight + 72);
                canvas.parentElement.style.height = `${chartHeight}px`;
                canvas.parentElement.style.minHeight = `${chartHeight}px`;
            }
            const chart = new Chart(canvas, {
                type,
                data: { labels: chartLabels, datasets },
                plugins: [homeValueLabels],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    ...chartOptions,
                    plugins: {
                        legend: { position: type === 'doughnut' ? 'bottom' : 'top' },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label ? `${context.dataset.label}: ` : ''}${this.number(context.raw)}`,
                            },
                        },
                        ...chartOptions.plugins,
                        homeValueLabels: valueLabels || false,
                    },
                },
            });
            homeCharts.set(this.root, [...(homeCharts.get(this.root) || []), chart]);
        };
        const barOptions = {
            scales: {
                x: { beginAtZero: true, ticks: { precision: 0 } },
                y: { beginAtZero: true, ticks: { precision: 0 } },
            },
        };

        if (this.chartIndex === 0) {
            make('program-pillars', 'doughnut', labels(this.programs.pillars), [{
                data: totals(this.programs.pillars),
                backgroundColor: colors(this.programs.pillars),
                borderColor: '#ffffff',
                borderWidth: 3,
            }], {
                layout: { padding: 24 },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 12 },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            generateLabels: (chart) => doughnutLegendLabelsWithValues(chart, (value) => this.number(value)),
                        },
                    },
                },
                onClick: (_event, elements) => {
                    if (elements.length) this.openPillar(this.programs.pillars[elements[0].index]);
                },
            });
            make('program-pillar-budget', 'bar', labels(this.programs.pillars), [{
                label: 'Realisasi (Dana TJSL)',
                data: this.programs.pillars.map((pillar) => pillar.cash_real),
                backgroundColor: '#2563eb',
                borderRadius: 4,
            }, {
                label: 'Realisasi (Valuasi)',
                data: this.programs.pillars.map((pillar) => pillar.valuation_total),
                backgroundColor: '#10b981',
                borderRadius: 4,
            }], {
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, stacked: true, ticks: { callback: (value) => this.rupiah(value) } },
                    y: { stacked: true },
                },
                layout: { padding: { top: 8, right: 72, bottom: 8 } },
                valueLabels: { formatter: compactRupiah, fontSize: 9, separateDatasetLabels: true, showZero: true },
                onClick: (_event, elements) => {
                    if (elements.length) this.openPillar(this.programs.pillars[elements[0].index]);
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}` } },
                },
            });
            const monthly = this.programs.monthly_realization || [];
            make('program-monthly-realization', 'bar', monthly.map((month) => month.label), [
                { label: 'Realisasi (Dana TJSL)', data: monthly.map((month) => month.cash_real), backgroundColor: '#2563eb' },
                { label: 'Realisasi (Valuasi)', data: monthly.map((month) => month.valuation), backgroundColor: '#10b981' },
                { label: 'Realisasi Alokasi Lainnya', data: monthly.map((month) => month.other_realization), backgroundColor: '#64748b' },
            ], {
                scales: {
                    x: { stacked: true },
                    y: { beginAtZero: true, stacked: true, ticks: { callback: (value) => this.rupiah(value) } },
                },
                layout: { padding: { top: 22, right: 12, bottom: 8 } },
                valueLabels: { formatter: compactRupiah, fontSize: 9, stackedTotal: true },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}` } },
                },
            });
            const annual = this.programs.annual_series || [];
            make('program-yearly-progress', 'bar', annual.map((item) => String(item.year)), [
                {
                    label: 'RKA',
                    data: annual.map((item) => item.rka),
                    backgroundColor: '#64748b',
                    borderRadius: 5,
                    yAxisID: 'y',
                },
                {
                    label: 'Realisasi (Dana TJSL + Valuasi)',
                    data: annual.map((item) => item.realization),
                    backgroundColor: '#2563eb',
                    borderRadius: 5,
                    yAxisID: 'y',
                },
                {
                    type: 'line',
                    label: 'Persentase',
                    data: annual.map((item) => item.percentage),
                    borderColor: '#10b981',
                    backgroundColor: '#10b981',
                    pointBackgroundColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.25,
                    yAxisID: 'y1',
                },
            ], {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true } },
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: { callback: (value) => this.rupiah(value) },
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        suggestedMax: 100,
                        grid: { drawOnChartArea: false },
                        ticks: { callback: (value) => this.percentage(value) },
                    },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.yAxisID === 'y1'
                                ? `${context.dataset.label}: ${this.percentage(context.raw)}`
                                : `${context.dataset.label}: ${this.rupiah(context.raw)}`,
                            afterBody: (context) => {
                                const point = annual[context[0]?.dataIndex];

                                return point
                                    ? [`Jumlah Program Kerja RKA: ${this.number(point.program_kerja_count)}`]
                                    : [];
                            },
                        },
                    },
                },
                onHover: (_event, activeElements, chart) => {
                    chart.canvas.style.cursor = activeElements.length ? 'pointer' : '';
                },
                onClick: (_event, activeElements) => {
                    const point = annual[activeElements[0]?.index];
                    if (point) this.openAnnualDetail('program', point);
                },
            });
            const tpbBudgets = this.programs.tpb_realization || [];
            const wrapLabel = (text, maxLength) => {
                const words = String(text).split(/\s+/).flatMap((word) => {
                    const chunks = [];
                    for (let index = 0; index < word.length; index += maxLength) {
                        chunks.push(word.slice(index, index + maxLength));
                    }
                    return chunks;
                });
                const lines = [];
                let line = '';
                words.forEach((word) => {
                    if (line && line.length + word.length + 1 > maxLength) {
                        lines.push(line);
                        line = word;
                    } else {
                        line = line ? `${line} ${word}` : word;
                    }
                });
                if (line) lines.push(line);
                return lines;
            };
            const tpbLabelLineLength = 42;
            const tpbRowHeight = tpbBudgets.reduce((height, tpb) => (
                Math.max(height, 22 + wrapLabel(tpb.name || '', tpbLabelLineLength).length * 12)
            ), 42);
            make('program-tpb-budget', 'bar', tpbBudgets.map((tpb) => {
                const label = String(tpb.label || `TPB ${tpb.id}`).trim();
                const name = String(tpb.name || '').trim();
                return name ? `${label} — ${name}` : label;
            }), [
                { label: 'Rencana', data: tpbBudgets.map((tpb) => tpb.planned_budget), backgroundColor: '#64748b', borderRadius: 4, maxBarThickness: 12 },
                { label: 'Realisasi', data: tpbBudgets.map((tpb) => tpb.realized_budget), backgroundColor: '#2563eb', borderRadius: 4, maxBarThickness: 12 },
            ], {
                indexAxis: 'y',
                tpbRowHeight,
                scales: {
                    x: {
                        beginAtZero: true,
                        grace: '20%',
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 4,
                            maxRotation: 0,
                            minRotation: 0,
                            callback: (value) => this.rupiah(value),
                        },
                    },
                    y: {
                        beginAtZero: true,
                        ticks: {
                            autoSkip: false,
                            padding: 8,
                            font: { size: 9 },
                            callback(value) {
                                const label = String(this.getLabelForValue(value));
                                const separator = label.indexOf(' — ');
                                if (separator === -1) return label;

                                return [
                                    label.slice(0, separator),
                                    ...wrapLabel(label.slice(separator + 3), tpbLabelLineLength),
                                ];
                            },
                        },
                    },
                },
                layout: { padding: { top: 8, right: 76, bottom: 12 } },
                valueLabels: { formatter: compactRupiah, fontSize: 9, showZero: true },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}` } },
                },
            });
            make('program-status', 'bar', labels(this.programs.statuses), [{
                label: 'Jumlah program',
                data: totals(this.programs.statuses),
                backgroundColor: '#3569d4',
                borderRadius: 6,
            }], { ...barOptions, indexAxis: 'y', plugins: { legend: { position: 'bottom' } } });
        } else if (this.chartIndex === 1) {
            const annual = this.regular.annual_series || [];
            make('regular-yearly-progress', 'bar', annual.map((item) => String(item.year)), [
                {
                    label: 'Outstanding',
                    data: annual.map((item) => item.outstanding),
                    backgroundColor: '#0f9f78',
                    borderRadius: 5,
                    yAxisID: 'y',
                },
                {
                    type: 'line',
                    label: 'Jumlah Mitra',
                    data: annual.map((item) => item.mitra_count),
                    borderColor: '#4f46e5',
                    backgroundColor: '#4f46e5',
                    pointBackgroundColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointHitRadius: 12,
                    tension: 0.25,
                    yAxisID: 'y1',
                },
            ], {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true } },
                    y: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: { callback: (value) => this.rupiah(value) },
                    },
                    y1: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        ticks: { precision: 0, callback: (value) => this.number(value) },
                        grid: { drawOnChartArea: false },
                    },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => context.dataset.yAxisID === 'y1'
                                ? `${context.dataset.label}: ${this.number(context.raw)}`
                                : `${context.dataset.label}: ${this.rupiah(context.raw)}`,
                        },
                    },
                },
                onHover: (_event, activeElements, chart) => {
                    chart.canvas.style.cursor = activeElements.length ? 'pointer' : '';
                },
                onClick: (_event, activeElements) => {
                    const point = annual[activeElements[0]?.index];
                    if (point) this.openAnnualDetail('regular', point);
                },
            });
            make('regular-regions', 'bar', labels(this.regular.regions), [{
                label: 'Mitra',
                data: totals(this.regular.regions),
                backgroundColor: '#0f9f78',
                borderRadius: 6,
                clip: false,
                maxBarThickness: 24,
            }], {
                ...barOptions,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, grace: '18%' }, y: { beginAtZero: true } },
                layout: { padding: { top: 8, right: 48, bottom: 8 } },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11, forceOutside: true, showZero: true },
            });
            make('regular-sectors', 'bar', labels(this.regular.sectors), [{
                label: 'Mitra',
                data: totals(this.regular.sectors),
                backgroundColor: '#4f46e5',
                borderRadius: 6,
                clip: false,
                maxBarThickness: 24,
            }], {
                ...barOptions,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, grace: '18%' }, y: { beginAtZero: true } },
                layout: { padding: { top: 8, right: 48, bottom: 8 } },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11, forceOutside: true, showZero: true },
            });
            make('regular-quality', 'doughnut', labels(this.regular.quality), [{
                data: totals(this.regular.quality),
                backgroundColor: colors(this.regular.quality),
                borderColor: '#ffffff',
                borderWidth: 3,
            }], {
                layout: { padding: 24 },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11 },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            generateLabels: (chart) => doughnutLegendLabelsWithValues(chart, (value) => this.number(value)),
                        },
                    },
                },
            });
        } else {
            const annualFund = this.bri.annual_series || [];
            make('bri-annual-fund-progress', 'bar', annualFund.map((item) => String(item.year)), [
                {
                    label: 'Total Dana Ditransfer',
                    data: annualFund.map((item) => item.total_dana_ditransfer),
                    backgroundColor: '#f59e0b',
                    borderRadius: 5,
                },
                {
                    label: 'Penyaluran',
                    data: annualFund.map((item) => item.penyaluran),
                    backgroundColor: '#2563eb',
                    borderRadius: 5,
                },
                {
                    label: 'Sisa Dana Akhir Tahun',
                    data: annualFund.map((item) => item.sisa_dana_akhir),
                    backgroundColor: '#10b981',
                    borderRadius: 5,
                },
            ], {
                interaction: { mode: 'index', intersect: false },
                scales: {
                    x: { ticks: { maxRotation: 0, autoSkip: true } },
                    y: { beginAtZero: true, ticks: { callback: (value) => this.rupiah(value) } },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}`,
                        },
                    },
                },
                onHover: (_event, activeElements, chart) => {
                    chart.canvas.style.cursor = activeElements.length ? 'pointer' : '';
                },
                onClick: (_event, activeElements) => {
                    const point = annualFund[activeElements[0]?.index];
                    if (point) this.openAnnualDetail('bri', point);
                },
            });
            const periods = this.bri.periods || [];
            make('bri-periods', 'bar', periods.map((period) => period.year), [
                { label: 'RKA Penyaluran Dana PUMK ke BRI', data: periods.map((period) => period.rka), backgroundColor: '#f59e0b', borderRadius: 5 },
                { label: 'Total Realisasi Penyaluran Dana ke BRI', data: periods.map((period) => period.realization), backgroundColor: '#2563eb', borderRadius: 5 },
            ], {
                scales: {
                    x: { beginAtZero: true },
                    y: { beginAtZero: true, ticks: { callback: (value) => this.rupiah(value) } },
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}`,
                        },
                    },
                },
            });
            make('bri-quality', 'doughnut', labels(this.bri.quality), [{
                data: totals(this.bri.quality),
                backgroundColor: colors(this.bri.quality),
                borderColor: '#ffffff',
                borderWidth: 3,
            }], {
                layout: { padding: 24 },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11 },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            generateLabels: (chart) => doughnutLegendLabelsWithValues(chart, (value) => this.number(value)),
                        },
                    },
                },
            });
            make('bri-regions', 'bar', labels(this.bri.regions || []), [{
                label: 'Mitra',
                data: totals(this.bri.regions || []),
                backgroundColor: '#0f9f78',
                borderRadius: 6,
                clip: false,
                maxBarThickness: 24,
            }], {
                ...barOptions,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, grace: '18%' }, y: { beginAtZero: true } },
                layout: { padding: { top: 8, right: 48, bottom: 8 } },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11, forceOutside: true, showZero: true },
            });
            make('bri-sectors', 'bar', labels(this.bri.sectors || []), [{
                label: 'Mitra',
                data: totals(this.bri.sectors || []),
                backgroundColor: '#4f46e5',
                borderRadius: 6,
                clip: false,
                maxBarThickness: 24,
            }], {
                ...barOptions,
                indexAxis: 'y',
                scales: { x: { beginAtZero: true, grace: '18%' }, y: { beginAtZero: true } },
                layout: { padding: { top: 8, right: 48, bottom: 8 } },
                valueLabels: { formatter: (value) => this.number(value), fontSize: 11, forceOutside: true, showZero: true },
            });
        }
        this.observeHomeChartResize();
    },
    observeHomeChartResize() {
        if (typeof ResizeObserver === 'undefined') return;
        const containers = this.root.querySelectorAll('.home-program-charts .home-program-chart, .home-dashboard-chart');
        if (!containers.length) return;

        const observer = new ResizeObserver(() => {
            this.resizeCharts();
        });
        containers.forEach((container) => observer.observe(container));
        homeChartResizeObservers.set(this.root, observer);
    },
}));

const reportRealizationFilterState = { cash: 'semua', valuation: 'semua' };

function getReportFilterAmounts(row) {
    const readAmount = (value) => {
        if (value === undefined || value.trim() === '') return null;
        const amount = Number(value);
        return Number.isFinite(amount) ? amount : null;
    };

    const recordedCash = readAmount(row.dataset.reportFilterCash);
    const recordedValuation = readAmount(row.dataset.reportFilterValuation);
    const recordedRealized = readAmount(row.dataset.reportFilterRealized);
    let cash = recordedCash;
    let valuation = recordedValuation;

    if (cash === null && valuation !== null && recordedRealized !== null) {
        cash = Math.max(0, recordedRealized - valuation);
    }
    if (valuation === null && cash !== null && recordedRealized !== null) {
        valuation = Math.max(0, recordedRealized - cash);
    }

    cash = cash ?? 0;
    valuation = valuation ?? 0;

    return {
        cash,
        valuation,
        realized: recordedRealized ?? cash + valuation,
    };
}

function getReportSourceRealized(source) {
    if (source.filter_realized !== undefined) {
        const realized = Number(source.filter_realized);
        if (Number.isFinite(realized)) return realized;
    }

    return (Number(source.filter_cash ?? source.cash) || 0)
        + (Number(source.filter_valuation ?? source.valuation) || 0);
}

function matchesReportRealizationFilters(cash, valuation, filters = reportRealizationFilterState) {
    const matchesCash = filters.cash === 'semua'
        || (filters.cash === 'terealisasi' && cash > 0)
        || (filters.cash === 'belum_terealisasi' && cash === 0);
    const matchesValuation = filters.valuation === 'semua'
        || (filters.valuation === 'valuasi' && valuation > 0)
        || (filters.valuation === 'belum_tervaluasi' && valuation === 0);

    return matchesCash && matchesValuation;
}

function initializeProgramReportChart() {
    const panel = document.querySelector('.program-report-dynamic-chart');
    const dataElement = document.querySelector('[data-report-chart-data]');
    const definitionsElement = document.querySelector('[data-report-chart-definitions]');
    const canvas = panel?.querySelector('[data-report-chart-canvas]');
    const canvasWrap = panel?.querySelector('[data-report-chart-canvas-wrap]');
    const emptyState = panel?.querySelector('[data-report-chart-empty]');
    const summaryValues = {
        total: panel?.querySelector('[data-report-summary-total]'),
        cash: panel?.querySelector('[data-report-summary-cash]'),
        valuation: panel?.querySelector('[data-report-summary-valuation]'),
        performed: panel?.querySelector('[data-report-summary-performed]'),
        notPerformed: panel?.querySelector('[data-report-summary-not-performed]'),
    };
    const title = panel?.querySelector('[data-report-chart-title]');
    const description = panel?.querySelector('[data-report-chart-description]');
    const limitControl = panel?.querySelector('[data-report-chart-limit-control]');
    const styleControl = panel?.querySelector('[data-report-chart-style-control]');
    if (!panel || !dataElement || !definitionsElement || !canvas || !canvasWrap || !emptyState || !title || !description) return;

    const data = JSON.parse(dataElement.textContent || '{}');
    const definitions = JSON.parse(definitionsElement.textContent || '{}');
    const currency = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const percentage = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const limitButtons = Array.from(panel.querySelectorAll('[data-report-chart-limit]'));
    const styleButtons = Array.from(panel.querySelectorAll('[data-report-chart-style]'));
    let chart = null;
    let chartType = panel.dataset.reportChartType || 'program';
    let showAll = false;
    let trendStyle = 'line';
    const scheduleChartResize = () => window.requestAnimationFrame(() => chart?.resize());

    const rupiah = (value) => `Rp ${currency.format(Number(value) || 0)}`;
    const roundedAxisMaximum = (value) => {
        if (!Number.isFinite(value) || value <= 0) return 0;

        const magnitude = 10 ** Math.floor(Math.log10(value));
        const normalized = value / magnitude;
        const step = normalized <= 1 ? 1 : normalized <= 2 ? 2 : normalized <= 5 ? 5 : 10;

        return step * magnitude;
    };
    const shortLabel = (label) => label.length > 45 ? `${label.slice(0, 42)}...` : label;
    const isTrend = (type) => type === 'year' || type === 'month';

    function getReportRows(type) {
        const reportTable = document.querySelector(`[data-report-panel="${type}"] [data-report-filter-table]`);
        const tableRows = reportTable?.querySelectorAll('tbody [data-report-filter-row]');
        if (!tableRows) return data[type] || [];

        return Array.from(tableRows)
            .filter((row) => {
                if (row.hidden) return false;
                const amounts = getReportFilterAmounts(row);
                return matchesReportRealizationFilters(amounts.cash, amounts.valuation);
            })
            .map((row) => {
                const name = row.dataset.reportFilterName || row.cells[1]?.textContent.trim() || '';
                const tpb = row.dataset.reportFilterTpb || '';
                const amounts = getReportFilterAmounts(row);
                const sources = row.dataset.reportFilterSources === undefined
                    ? null
                    : JSON.parse(row.dataset.reportFilterSources);

                return {
                    label: row.dataset.reportFilterLabel || name,
                    name,
                    tpb,
                    planned: Number(row.dataset.reportFilterPlanned) || 0,
                    cash: amounts.cash,
                    valuation: amounts.valuation,
                    realized: amounts.realized,
                    sources,
                };
            });
    }

    function updateSummary(rows) {
        let cashTotal = 0;
        let valuationTotal = 0;
        let realizationTotal = 0;
        let performedCount = 0;
        let notPerformedCount = 0;

        rows.forEach((row) => {
            cashTotal += Number(row.cash) || 0;
            valuationTotal += Number(row.valuation) || 0;
            const realization = Number(row.realized) || 0;
            realizationTotal += realization;
            if (row.sources === null) {
                if (realization > 0) performedCount += 1;
                if (realization === 0) notPerformedCount += 1;
            }
        });

        if (rows.some((row) => row.sources !== null)) {
            const programs = new Map();
            rows.forEach((row) => {
                row.sources
                    ?.filter((source) => matchesReportRealizationFilters(
                        Number(source.filter_cash ?? source.cash) || 0,
                        Number(source.filter_valuation ?? source.valuation) || 0,
                    ))
                    .forEach((source) => {
                        if (source.program_id === undefined) return;
                        const realized = getReportSourceRealized(source);
                        programs.set(String(source.program_id), realized);
                    });
            });
            performedCount = Array.from(programs.values()).filter((realized) => realized > 0).length;
            notPerformedCount = Array.from(programs.values()).filter((realized) => realized === 0).length;
        }

        if (summaryValues.total) summaryValues.total.textContent = rupiah(realizationTotal);
        if (summaryValues.cash) summaryValues.cash.textContent = rupiah(cashTotal);
        if (summaryValues.valuation) summaryValues.valuation.textContent = rupiah(valuationTotal);
        if (summaryValues.performed) summaryValues.performed.textContent = currency.format(performedCount);
        if (summaryValues.notPerformed) summaryValues.notPerformed.textContent = currency.format(notPerformedCount);
    }

    function setPressed(buttons, selectedValue, dataKey) {
        buttons.forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset[dataKey] === selectedValue));
        });
    }

    function render(type) {
        chartType = definitions[type] ? type : 'program';
        const allRows = getReportRows(chartType);
        updateSummary(allRows);
        document.dispatchEvent(new CustomEvent('report-chart:summary-data', { detail: { rows: allRows } }));
        const trend = isTrend(chartType);
        const orderedRows = trend
            ? allRows
            : [...allRows].sort((left, right) => Math.max(Number(right.planned) || 0, Number(right.realized) || 0)
                - Math.max(Number(left.planned) || 0, Number(left.realized) || 0));
        const rows = !trend && !showAll ? orderedRows.slice(0, 8) : orderedRows;
        const labels = rows.map((row) => shortLabel(String(row.label || '')));
        const line = trend && trendStyle === 'line';
        const singleSeries = ['year', 'month', 'region'].includes(chartType);
        const datasets = singleSeries
            ? [{
                label: 'Total Realisasi',
                data: rows.map((row) => Number(row.realized) || 0),
                backgroundColor: '#14b8a6',
                borderColor: '#14b8a6',
                borderWidth: line ? 3 : 0,
                borderRadius: line ? 0 : 6,
                borderSkipped: false,
                fill: false,
                tension: line ? 0.35 : 0,
                pointRadius: line ? 4 : 0,
                pointHoverRadius: line ? 6 : 0,
            }]
            : [{
                label: 'RKA',
                data: rows.map((row) => Number(row.planned) || 0),
                backgroundColor: '#1e3a8a',
                borderColor: '#1e3a8a',
                borderRadius: 6,
                borderSkipped: false,
            }, {
                label: 'Total Realisasi',
                data: rows.map((row) => Number(row.realized) || 0),
                backgroundColor: '#14b8a6',
                borderColor: '#14b8a6',
                borderRadius: 6,
                borderSkipped: false,
            }];
        const datasetsWithTypes = datasets.map((dataset) => ({
            ...dataset,
            type: trend ? (line ? 'line' : 'bar') : 'bar',
            ...(!trend ? { clip: false } : {}),
        }));
        const axisValues = rows.flatMap((row) => singleSeries
            ? [Number(row.realized) || 0]
            : [Number(row.planned) || 0, Number(row.realized) || 0]);
        const axisMinimum = axisValues.reduce((minimum, value) => Math.min(minimum, value), 0);
        const axisMaximum = roundedAxisMaximum(
            axisValues.reduce((maximum, value) => Math.max(maximum, value), 0),
        );
        const currencyScale = currencyEndpointScale(axisMinimum, axisMaximum, (value) => rupiah(value));
        const options = {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 600, easing: 'easeOutQuart' },
            indexAxis: trend ? 'x' : 'y',
            interaction: { mode: 'nearest', intersect: true },
            ...(!trend ? { layout: { padding: { left: 16, right: 48, top: 8, bottom: 8 } } } : {}),
            plugins: {
                homeValueLabels: {
                    formatter: (value) => rupiah(value),
                    fontSize: 10,
                    insideOnly: true,
                    compactWhenNeeded: true,
                    insideTextColor: '#ffffff',
                    textStrokeColor: 'rgba(15, 23, 42, 0.8)',
                    textStrokeWidth: 2,
                    onlyDatasetLabel: 'Total Realisasi',
                },
                legend: {
                    display: true,
                    position: 'bottom',
                    labels: { usePointStyle: true, padding: 18, color: '#334155', font: { family: 'Poppins', weight: '600' } },
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleColor: '#f8fafc',
                    bodyColor: '#e2e8f0',
                    borderColor: '#334155',
                    borderWidth: 1,
                    padding: 12,
                    cornerRadius: 10,
                    displayColors: false,
                    callbacks: {
                        title: (items) => {
                            const row = rows[items[0]?.dataIndex];
                            if (!row) return '';
                            const tpb = String(row.tpb || '').trim();
                            return `${row.name || row.label}${tpb ? ` · ${tpb.toUpperCase().startsWith('TPB') ? tpb : `TPB ${tpb}`}` : ''}`;
                        },
                        beforeBody: (items) => {
                            const row = rows[items[0]?.dataIndex];
                            if (!row) return [];
                            const planned = Number(row.planned) || 0;
                            const realized = Number(row.realized) || 0;
                            const absorption = planned > 0 ? realized / planned * 100 : 0;

                            return [
                                `RKA: ${rupiah(planned)}`,
                                `Realisasi (Dana TJSL): ${rupiah(row.cash)}`,
                                `Realisasi (Valuasi): ${rupiah(row.valuation)}`,
                                `Total Realisasi: ${rupiah(realized)} (${percentage.format(absorption)}%)`,
                            ];
                        },
                        label: () => [],
                    },
                },
            },
            scales: trend
                ? {
                    x: { grid: { display: false }, ticks: { color: '#475569', font: { family: 'Poppins' } } },
                    y: currencyScale,
                }
                : {
                    x: currencyScale,
                    y: {
                        grid: { display: false },
                        ticks: {
                            color: '#475569',
                            callback(value) {
                                return shortLabel(String(this.getLabelForValue(value)));
                            },
                            font: { family: 'Poppins', size: 11 },
                        },
                    },
                },
        };
        const [heading, subheading] = definitions[chartType];
        title.textContent = heading;
        description.textContent = subheading;
        panel.setAttribute('aria-label', `${heading}. ${subheading}`);
        canvas.setAttribute('aria-label', heading);
        canvasWrap.hidden = rows.length === 0;
        emptyState.hidden = rows.length > 0;
        if (limitControl) limitControl.hidden = trend;
        if (styleControl) styleControl.hidden = !trend;
        setPressed(limitButtons, showAll ? 'all' : '8', 'reportChartLimit');
        setPressed(styleButtons, trendStyle, 'reportChartStyle');
        canvasWrap.style.height = `${Math.max(380, rows.length * 32 + 100)}px`;

        if (!chart) {
            chart = new Chart(canvas, {
                type: 'bar',
                data: { labels, datasets: datasetsWithTypes },
                plugins: [homeValueLabels],
                options,
            });
            scheduleChartResize();
            return;
        }

        chart.data.labels = labels;
        chart.data.datasets = datasetsWithTypes;
        chart.options.indexAxis = options.indexAxis;
        chart.options.scales = options.scales;
        chart.options.plugins = options.plugins;
        chart.options.animation = options.animation;
        chart.options.interaction = options.interaction;
        chart.options.layout = options.layout;
        chart.update();
        scheduleChartResize();
    }

    limitButtons.forEach((button) => button.addEventListener('click', () => {
        showAll = button.dataset.reportChartLimit === 'all';
        render(chartType);
    }));
    styleButtons.forEach((button) => button.addEventListener('click', () => {
        trendStyle = button.dataset.reportChartStyle;
        render(chartType);
    }));
    document.addEventListener('report-realization-filters:change', () => render(chartType));
    document.addEventListener('report-chart:change', (event) => render(event.detail?.type));
    window.addEventListener('beforeprint', () => chart?.resize());
    window.addEventListener('afterprint', scheduleChartResize);
    render(chartType);
}

function initializeProgramReportFilters() {
    const filterForm = document.querySelector('[data-report-realization-filters]');
    const cashFilter = filterForm?.querySelector('[data-report-filter-realization-cash]');
    const valuationFilter = filterForm?.querySelector('[data-report-filter-realization-valuation]');
    const tables = Array.from(document.querySelectorAll('[data-report-filter-table]'));
    const summaryDialog = document.querySelector('[data-report-summary-dialog]');
    const dialogTitle = summaryDialog?.querySelector('[data-report-summary-dialog-title]');
    const dialogTotal = summaryDialog?.querySelector('[data-report-summary-dialog-total]');
    const dialogRows = summaryDialog?.querySelector('[data-report-summary-dialog-rows]');
    const dialogEmpty = summaryDialog?.querySelector('[data-report-summary-dialog-empty]');
    const summaryTriggers = Array.from(document.querySelectorAll('[data-report-summary-trigger]'));
    if (!filterForm || !cashFilter || !valuationFilter) return;

    const currency = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
    const percentage = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    let summaryRows = [];
    let activeSummaryType = null;

    function updateSummaryDialog() {
        if (!activeSummaryType || !summaryDialog || !dialogTitle || !dialogTotal || !dialogRows || !dialogEmpty) return;

        const summaryTypes = {
            cash: { title: 'Rincian Realisasi Dana (TJSL)', key: 'cash', currency: true },
            valuation: { title: 'Rincian Realisasi (Valuasi)', key: 'valuation', currency: true },
            performed: { title: 'Rincian Program terlaksana', key: 'realized', status: 'positive' },
            'not-performed': { title: 'Rincian Program belum terlaksana', key: 'realized', status: 'zero' },
        };
        const summary = summaryTypes[activeSummaryType];
        if (!summary) return;

        const detailByProgram = new Map();
        const detailRows = [];
        summaryRows.forEach((row) => {
            if (row.sources === null) {
                detailRows.push(row);
                return;
            }

            row.sources
                ?.filter((source) => matchesReportRealizationFilters(
                    Number(source.filter_cash ?? source.cash) || 0,
                    Number(source.filter_valuation ?? source.valuation) || 0,
                ))
                .forEach((source) => {
                    if (source.program_id === undefined) return;
                    const programId = String(source.program_id);
                    const detail = detailByProgram.get(programId) || {
                        name: source.name || row.name,
                        tpb: '',
                        cash: 0,
                        valuation: 0,
                        realized: 0,
                        filterRealized: getReportSourceRealized(source),
                    };
                    detail.cash += Number(source.cash) || 0;
                    detail.valuation += Number(source.valuation) || 0;
                    detail.realized += source.realized === undefined
                        ? (Number(source.cash) || 0) + (Number(source.valuation) || 0)
                        : Number(source.realized) || 0;
                    detailByProgram.set(programId, detail);
                });
        });
        detailRows.push(...detailByProgram.values());
        const filteredDetailRows = detailRows.filter((row) => {
            const realization = row.filterRealized ?? row.realized;
            return summary.status === 'positive'
                ? realization > 0
                : summary.status === 'zero'
                    ? realization === 0
                    : true;
        });
        const total = filteredDetailRows.reduce((sum, row) => sum + (Number(row[summary.key]) || 0), 0);
        dialogTitle.textContent = summary.title;
        dialogTotal.textContent = summary.currency
            ? `${filteredDetailRows.length} program · Rp ${currency.format(total)}`
            : `${filteredDetailRows.length} program`;
        dialogRows.replaceChildren(...filteredDetailRows.map((row) => {
            const tr = document.createElement('tr');
            const name = document.createElement('td');
            const value = document.createElement('td');
            name.textContent = `${row.name || row.label}${row.tpb ? ` · TPB ${row.tpb}` : ''}`;
            value.textContent = `Rp ${currency.format(Number(row[summary.key]) || 0)}`;
            tr.append(name, value);
            return tr;
        }));
        dialogEmpty.hidden = filteredDetailRows.length > 0;
    }

    function updateReportTables() {
        tables.forEach((table) => {
            const rows = Array.from(table.querySelectorAll('tbody [data-report-filter-row]'));
            const totals = { count: 0, planned: 0, cash: 0, valuation: 0, realized: 0 };
            const uniqueProgramIds = new Set();
            const hasActiveFilters = reportRealizationFilterState.cash !== 'semua'
                || reportRealizationFilterState.valuation !== 'semua';
            let visibleCount = 0;

            rows.forEach((row) => {
                const hasSources = row.dataset.reportFilterSources !== undefined;
                const sources = hasSources ? JSON.parse(row.dataset.reportFilterSources) : null;
                const matchingSources = sources?.filter((source) => matchesReportRealizationFilters(
                    Number(source.filter_cash ?? source.cash) || 0,
                    Number(source.filter_valuation ?? source.valuation) || 0,
                ));
                const matches = hasSources
                    ? !hasActiveFilters || matchingSources.length > 0
                    : matchesReportRealizationFilters(
                        getReportFilterAmounts(row).cash,
                        getReportFilterAmounts(row).valuation,
                    );
                row.hidden = !matches;

                if (hasSources) {
                    const selectedSources = matchingSources || [];
                    const sumSourceField = (field) => selectedSources.reduce(
                        (sum, source) => sum + (Number(source[field]) || 0),
                        0,
                    );
                    const cash = sumSourceField('cash');
                    const valuation = sumSourceField('valuation');
                    const realized = selectedSources.reduce(
                        (sum, source) => sum + (Number(source.realized) || (Number(source.cash) || 0) + (Number(source.valuation) || 0)),
                        0,
                    );
                    const count = selectedSources.reduce((sum, source) => sum + (Number(source.count) || 1), 0);
                    const planned = selectedSources.some((source) => Object.prototype.hasOwnProperty.call(source, 'planned'))
                        ? sumSourceField('planned')
                        : Number(row.dataset.reportFilterPlanned) || 0;

                    row.dataset.reportFilterCount = String(count);
                    row.dataset.reportFilterPlanned = String(planned);
                    row.dataset.reportFilterCash = String(cash);
                    row.dataset.reportFilterValuation = String(valuation);
                    row.dataset.reportFilterRealized = String(realized);

                    const rowCountCell = row.querySelector('[data-report-filter-row-count]');
                    if (rowCountCell) rowCountCell.textContent = currency.format(count);
                    const rowPlannedCell = row.querySelector('[data-report-filter-row-planned]');
                    if (rowPlannedCell) rowPlannedCell.textContent = `Rp ${currency.format(planned)}`;
                    const rowCashCell = row.querySelector('[data-report-filter-row-cash]');
                    if (rowCashCell) rowCashCell.textContent = `Rp ${currency.format(cash)}`;
                    const rowValuationCell = row.querySelector('[data-report-filter-row-valuation]');
                    if (rowValuationCell) rowValuationCell.textContent = `Rp ${currency.format(valuation)}`;
                    const rowRealizedCell = row.querySelector('[data-report-filter-row-realized]');
                    if (rowRealizedCell) rowRealizedCell.textContent = `Rp ${currency.format(realized)}`;
                }

                if (!matches) return;

                visibleCount += 1;
                const amounts = getReportFilterAmounts(row);
                const planned = Number(row.dataset.reportFilterPlanned) || 0;
                const rowCount = row.dataset.reportFilterCount === undefined
                    ? 1
                    : Number(row.dataset.reportFilterCount);
                if (table.dataset.reportFilterCountMode === 'unique' && hasSources) {
                    matchingSources.forEach((source) => {
                        if (source.program_id !== undefined) uniqueProgramIds.add(String(source.program_id));
                    });
                } else {
                    totals.count += Number.isFinite(rowCount) ? rowCount : 1;
                }
                totals.planned += planned;
                totals.cash += amounts.cash;
                totals.valuation += amounts.valuation;
                totals.realized += amounts.realized;

                const number = row.querySelector('[data-report-filter-number]');
                if (number) number.textContent = String(visibleCount);
            });
            if (table.dataset.reportFilterCountMode === 'unique') totals.count = uniqueProgramIds.size;

            rows.filter((row) => !row.hidden).forEach((row) => {
                const percent = row.querySelector('[data-report-filter-row-percent]');
                if (!percent) return;
                const type = percent.dataset.reportFilterRowPercent;
                const rowRealized = Number(row.dataset.reportFilterRealized) || 0;
                const rowPlanned = Number(row.dataset.reportFilterPlanned) || 0;
                const ratio = type === 'contribution'
                    ? (totals.realized > 0 ? rowRealized / totals.realized * 100 : 0)
                    : (rowPlanned > 0 ? rowRealized / rowPlanned * 100 : 0);
                percent.textContent = `${percentage.format(ratio)}%`;
            });

            const countLabel = table.querySelector('[data-report-filter-count-label] td:first-child');
            if (countLabel) countLabel.textContent = `TOTAL (${currency.format(totals.count)} program kerja RKA)`;
            table.querySelectorAll('[data-report-filter-empty]').forEach((emptyRow) => {
                emptyRow.hidden = rows.some((row) => !row.hidden);
            });
            table.querySelectorAll('[data-report-filter-total]').forEach((cell) => {
                const field = cell.dataset.reportFilterTotal;
                if (field === 'count') cell.textContent = currency.format(totals.count);
                if (field === 'planned') cell.textContent = `Rp ${currency.format(totals.planned)}`;
                if (field === 'cash') cell.textContent = `Rp ${currency.format(totals.cash)}`;
                if (field === 'valuation') cell.textContent = `Rp ${currency.format(totals.valuation)}`;
                if (field === 'realized') cell.textContent = `Rp ${currency.format(totals.realized)}`;
                if (field === 'absorption') cell.textContent = `${percentage.format(totals.planned > 0 ? totals.realized / totals.planned * 100 : 0)}%`;
                if (field === 'contribution') cell.textContent = `${percentage.format(totals.realized > 0 ? totals.realized / totals.realized * 100 : 0)}%`;
            });
            table.closest('[data-report-panel]')?.querySelectorAll('[data-report-filter-summary]').forEach((element) => {
                const field = element.dataset.reportFilterSummary;
                if (field === 'count') element.textContent = currency.format(totals.count);
                if (field === 'planned') element.textContent = `Rp ${currency.format(totals.planned)}`;
                if (field === 'cash') element.textContent = `Rp ${currency.format(totals.cash)}`;
                if (field === 'valuation') element.textContent = `Rp ${currency.format(totals.valuation)}`;
                if (field === 'realized') element.textContent = `Rp ${currency.format(totals.realized)}`;
                if (field === 'absorption') element.textContent = `${percentage.format(totals.planned > 0 ? totals.realized / totals.planned * 100 : 0)}%`;
            });
        });
    }

    function publishFilterState() {
        reportRealizationFilterState.cash = cashFilter.value;
        reportRealizationFilterState.valuation = valuationFilter.value;
        updateReportTables();
        document.dispatchEvent(new CustomEvent('report-realization-filters:change', {
            detail: { ...reportRealizationFilterState },
        }));
    }

    summaryTriggers.forEach((trigger) => trigger.addEventListener('click', () => {
        activeSummaryType = trigger.dataset.reportSummaryTrigger;
        updateSummaryDialog();
        summaryDialog?.showModal();
    }));
    summaryDialog?.querySelector('[data-report-summary-dialog-close]')?.addEventListener('click', () => summaryDialog.close());
    summaryDialog?.addEventListener('click', (event) => {
        if (event.target === summaryDialog) summaryDialog.close();
    });
    document.addEventListener('report-chart:summary-data', (event) => {
        if (!Array.isArray(event.detail?.rows)) return;
        summaryRows = event.detail.rows;
        updateSummaryDialog();
    });
    cashFilter.addEventListener('change', publishFilterState);
    valuationFilter.addEventListener('change', publishFilterState);
    filterForm.addEventListener('reset', (event) => {
        event.preventDefault();
        cashFilter.value = 'semua';
        valuationFilter.value = 'semua';
        publishFilterState();
    });
    publishFilterState();
}

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
    initializeProgramReportChart();
    initializeProgramReportFilters();
    document.querySelectorAll('[data-pillar-hero]').forEach((hero) => {
        const slides = JSON.parse(hero.dataset.slides || '[]');
        const title = hero.querySelector('[data-pillar-title]');
        const description = hero.querySelector('[data-pillar-description]');
        let index = 0;
        if (!slides.length) return;
        window.setInterval(() => {
            title.parentElement.classList.add('opacity-0', 'translate-y-2');
            window.setTimeout(() => {
                index = (index + 1) % slides.length;
                title.textContent = slides[index].title;
                description.textContent = slides[index].description;
                title.parentElement.classList.remove('opacity-0', 'translate-y-2');
            }, 350);
        }, 4200);
    });
    document.querySelectorAll('[data-menu-button]').forEach((button) => button.addEventListener('click', () => document.querySelector('[data-mobile-menu]')?.classList.toggle('hidden')));
    document.querySelectorAll('[data-faq-button]').forEach((button) => button.addEventListener('click', () => {
        const answer = button.nextElementSibling;
        const isExpanded = button.getAttribute('aria-expanded') === 'true';

        button.setAttribute('aria-expanded', String(!isExpanded));
        answer?.classList.toggle('hidden', isExpanded);
    }));
    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminOverlay = document.querySelector('[data-admin-overlay]');
    document.querySelectorAll('[data-admin-menu-button]').forEach((button) => button.addEventListener('click', () => {
        adminSidebar?.classList.toggle('-translate-x-full');
        adminOverlay?.classList.toggle('hidden');
    }));
    adminOverlay?.addEventListener('click', () => {
        adminSidebar?.classList.add('-translate-x-full');
        adminOverlay.classList.add('hidden');
    });

    document.querySelector('[data-add-target]')?.addEventListener('click', () => {
        const wrapper = document.querySelector('[data-repeat-targets]');
        const row = document.createElement('div');
        row.className = 'mb-2 flex gap-2';
        row.innerHTML = '<textarea name="targets[]" required class="min-h-16 flex-1 rounded bg-[#eeeeee] p-3"></textarea><button type="button" class="rounded bg-action-light px-4 text-white" data-remove-row>Hapus</button>';
        wrapper?.append(row);
    });
    document.querySelector('[data-add-detail]')?.addEventListener('click', () => {
        const wrapper = document.querySelector('[data-repeat-details]');
        const index = wrapper?.querySelectorAll('fieldset').length ?? 0;
        const fieldset = document.createElement('fieldset');
        fieldset.className = 'mt-7 rounded-lg border p-4';
        fieldset.innerHTML = `<legend class="px-2 text-xl font-semibold">Rincian ${index + 1}</legend>${[['rincian_kegiatan','Rincian Kegiatan'],['penerima_bantuan','Penerima Bantuan'],['jenis_bantuan','Jenis Bantuan'],['quality','Quality'],['nominal_bantuan','Nominal Bantuan']].map(([name,label]) => `<label class="grid gap-3 py-2 md:grid-cols-[220px_1fr]"><span>${label}</span><input required name="details[${index}][${name}]" type="${name === 'nominal_bantuan' ? 'number' : 'text'}" class="h-11 rounded bg-[#eeeeee] px-3"></label>`).join('')}<label class="grid gap-3 py-2 md:grid-cols-[220px_1fr]"><span>Foto Dokumentasi</span><input type="file" multiple name="details[${index}][photos][]" accept="image/*" class="rounded bg-[#eeeeee] p-2"></label><button type="button" data-remove-row class="mt-2 rounded bg-action-light px-4 py-2 text-white">Hapus Rincian</button>`;
        wrapper?.append(fieldset);
    });
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-remove-row]')) event.target.closest('[data-remove-row]').parentElement.remove();
    });
    document.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-realized-assistance]');
        if (removeButton) {
            removeButton.closest('[data-realized-assistance-row]').remove();
            return;
        }

        const addButton = event.target.closest('[data-add-realized-assistance]');
        if (!addButton) return;

        const type = addButton.dataset.addRealizedAssistance;
        if (!['barang', 'jasa'].includes(type)) return;

        const wrapper = document.querySelector(`[data-realized-assistance-list="${type}"]`);
        if (!wrapper) return;

        const index = Number(wrapper.dataset.nextIndex || 0);
        wrapper.dataset.nextIndex = String(index + 1);
        const row = document.createElement('div');
        row.className = 'grid gap-3 rounded-xl border border-slate-200 bg-white p-3 sm:grid-cols-2 lg:grid-cols-3';
        row.setAttribute('data-realized-assistance-row', '');
        row.innerHTML = `<label class="text-sm font-medium">Nama barang/jasa<input class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" name="realized_assistance_items[${type}][${index}][nama_item]" required></label><label class="text-sm font-medium">Jumlah<input class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" name="realized_assistance_items[${type}][${index}][jumlah]"></label><label class="text-sm font-medium">Nilai keluar (Rp)<input class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" type="number" name="realized_assistance_items[${type}][${index}][nominal]" min="0" step="0.01" required></label><label class="text-sm font-medium">Tanggal keluar<input class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" type="date" name="realized_assistance_items[${type}][${index}][tanggal_keluar]"></label><label class="text-sm font-medium sm:col-span-2">Keterangan<input class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2" name="realized_assistance_items[${type}][${index}][keterangan]"></label><button type="button" class="self-end justify-self-start rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50" data-remove-realized-assistance>Hapus rincian</button>`;
        wrapper.append(row);
    });
});
