import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;
const homeCharts = new WeakMap();
const rupiahNumberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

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
    mode: 'news',
    newsIndex: 0,
    chartIndex: 0,
    pauseNews: false,
    selectedNews: null,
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
        return this.data.bri || { total_mitra: 0, total_rka: 0, total_realization: 0, periods: [], quality: [] };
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
        this.newsTimer = window.setInterval(() => {
            if (this.mode === 'news' && !this.pauseNews && this.news.length > 1) this.nextNews();
        }, 5000);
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
            this.$nextTick(() => this.renderCharts());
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
        this.$nextTick(() => this.renderCharts());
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
    openNews(news) {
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
    destroyCharts() {
        (homeCharts.get(this.root) || []).forEach((chart) => {
            chart.stop();
            chart.destroy();
        });
        homeCharts.delete(this.root);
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
            const chart = new Chart(canvas, {
                type,
                data: { labels: chartLabels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    plugins: {
                        legend: { position: type === 'doughnut' ? 'bottom' : 'top' },
                        tooltip: {
                            callbacks: {
                                label: (context) => `${context.dataset.label ? `${context.dataset.label}: ` : ''}${this.number(context.raw)}`,
                            },
                        },
                    },
                    ...options,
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
                onClick: (_event, elements) => {
                    if (elements.length) this.openPillar(this.programs.pillars[elements[0].index]);
                },
            });
            make('program-pillar-budget', 'bar', labels(this.programs.pillars), [{
                label: 'Uang Real',
                data: this.programs.pillars.map((pillar) => pillar.cash_real),
                backgroundColor: '#2563eb',
                borderRadius: 4,
            }, {
                label: 'Nilai Valuasi',
                data: this.programs.pillars.map((pillar) => pillar.goods_services_valuation),
                backgroundColor: '#10b981',
                borderRadius: 4,
            }, {
                label: 'Nilai Barang Bekas',
                data: this.programs.pillars.map((pillar) => pillar.used_goods_value),
                backgroundColor: '#f59e0b',
                borderRadius: 4,
            }], {
                indexAxis: 'y',
                scales: {
                    x: { beginAtZero: true, stacked: true, ticks: { callback: (value) => this.rupiah(value) } },
                    y: { stacked: true },
                },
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
                { label: 'Uang Real', data: monthly.map((month) => month.cash_real), backgroundColor: '#2563eb' },
                { label: 'Nilai Valuasi', data: monthly.map((month) => month.valuation), backgroundColor: '#10b981' },
                { label: 'Nilai Barang Bekas', data: monthly.map((month) => month.used_goods_value), backgroundColor: '#f59e0b' },
                { label: 'Realisasi Alokasi Lainnya', data: monthly.map((month) => month.other_realization), backgroundColor: '#64748b' },
            ], {
                scales: {
                    x: { stacked: true },
                    y: { beginAtZero: true, stacked: true, ticks: { callback: (value) => this.rupiah(value) } },
                },
                plugins: {
                    legend: { position: 'bottom' },
                    tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${this.rupiah(context.raw)}` } },
                },
            });
            const tpbBudgets = this.programs.tpb_realization || [];
            make('program-tpb-budget', 'bar', tpbBudgets.map((tpb) => {
                const label = String(tpb.label || `TPB ${tpb.id}`).trim();
                const name = String(tpb.name || '').trim();
                return name ? `${label} — ${name}` : label;
            }), [
                { label: 'Rencana', data: tpbBudgets.map((tpb) => tpb.planned_budget), backgroundColor: '#64748b', borderRadius: 4 },
                { label: 'Realisasi', data: tpbBudgets.map((tpb) => tpb.realized_budget), backgroundColor: '#2563eb', borderRadius: 4 },
            ], {
                indexAxis: 'y',
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: {
                            autoSkip: true,
                            maxTicksLimit: 4,
                            maxRotation: 0,
                            minRotation: 0,
                            callback: (value) => this.rupiah(value),
                        },
                    },
                    y: { beginAtZero: true },
                },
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
            make('regular-regions', 'bar', labels(this.regular.regions), [{
                label: 'Mitra',
                data: totals(this.regular.regions),
                backgroundColor: '#0f9f78',
                borderRadius: 6,
            }], { ...barOptions, indexAxis: 'y' });
            make('regular-sectors', 'bar', labels(this.regular.sectors), [{
                label: 'Mitra',
                data: totals(this.regular.sectors),
                backgroundColor: '#4f46e5',
                borderRadius: 6,
            }], { ...barOptions, indexAxis: 'y' });
            make('regular-quality', 'doughnut', labels(this.regular.quality), [{
                data: totals(this.regular.quality),
                backgroundColor: colors(this.regular.quality),
                borderColor: '#ffffff',
                borderWidth: 3,
            }]);
        } else {
            const periods = this.bri.periods || [];
            make('bri-periods', 'bar', periods.map((period) => period.year), [
                { label: 'Anggaran RKA', data: periods.map((period) => period.rka), backgroundColor: '#f59e0b', borderRadius: 5 },
                { label: 'Realisasi', data: periods.map((period) => period.realization), backgroundColor: '#2563eb', borderRadius: 5 },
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
            }]);
        }
    },
}));

Alpine.start();

document.addEventListener('DOMContentLoaded', () => {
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
