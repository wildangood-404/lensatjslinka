<section
    id="home-showcase"
    class="home-showcase mx-auto w-full max-w-7xl px-4 pb-14 pt-8 sm:px-6 lg:px-8"
    data-initial-mode="{{ ($chartsOnly ?? false) ? 'charts' : 'news' }}"
    x-data="homeShowcase($el)"
    @keydown.escape.window="closeAnnualDetail(); closeNews()"
>
    @php($showCharts = $showCharts ?? true)
    @php($chartsOnly = $chartsOnly ?? false)
    @php($showcaseData = $chartsOnly ? array_merge($homeShowcase, ['news' => []]) : $homeShowcase)
    <style>
        [x-cloak]{display:none!important}
        .home-showcase{font-family:Poppins,sans-serif}
        .home-print-title{display:none}
        @media print{
            @page{size:A4;margin:12mm}
            html,body{width:auto!important;min-height:0!important;background:#fff!important}
            .admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.admin-topbar,.pumk-header,.pumk-sidebar,.pumk-mobile-toggle,.pumk-overlay,body>nav,footer{display:none!important}
            .admin-main,.pumk-main,.admin-shell,.pumk-shell,.sidebar-collapsed .admin-main{width:auto!important;min-height:0!important;margin:0!important;padding:0!important;background:#fff!important}
            .home-showcase{width:100%!important;max-width:none!important;min-height:0!important;margin:0!important;padding:0!important;font-size:8pt!important}
            .home-showcase [x-show="mode === 'news'"]{display:none!important}
            .home-showcase [x-show="mode === 'charts'"]{display:block!important}
            .home-mode-switch,.home-chart-filter-form,.home-chart-navigation,.home-chart-navigation button,.home-chart-print-button,.home-showcase [x-show="selectedNews"],.home-showcase [x-show="selectedAnnualDetail"]{display:none!important}
            .home-print-title{display:block!important;margin:0 0 3mm;border-bottom:1px solid #cbd5e1;padding-bottom:1.5mm}
            .home-print-title h1{overflow:hidden;margin:0;color:#0f172a;font-size:12pt;font-weight:800;line-height:1.2;text-overflow:ellipsis;white-space:nowrap}
            .home-print-title p{overflow:hidden;margin:1mm 0 0;color:#475569;font-size:7pt;line-height:1.25;text-overflow:ellipsis;white-space:nowrap}
            .home-showcase [x-show="mode === 'charts'"] section>div.grid:first-child{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:3mm!important}
            .home-showcase [x-show="mode === 'charts'"] article,.home-showcase [x-show="mode === 'charts'"] button{min-height:0!important;padding:4mm!important;border:1px solid #cbd5e1!important;border-radius:12px!important;box-shadow:none!important;break-inside:avoid;page-break-inside:avoid}
            .home-showcase [x-show="mode === 'charts'"] h2{font-size:9pt!important}
            .home-showcase [x-show="mode === 'charts'"] section>div.grid article p,.home-showcase [x-show="mode === 'charts'"] section>div.grid button p{font-size:7pt!important}
            .home-dashboard-chart-grid,.home-program-charts{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:3mm!important}
            .home-dashboard-chart,.home-program-chart{height:auto!important;min-height:260px!important;max-height:none!important;margin-top:2mm!important}
            .home-program-dashboard{display:block!important}
            .home-showcase [x-show="mode === 'charts'"] .home-program-kpis{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:3mm!important}
            .home-showcase [x-show="mode === 'charts'"] .home-regular-kpis{grid-template-columns:repeat(2,minmax(0,1fr))!important}
            .home-showcase [x-show="mode === 'charts'"] .home-bri-kpis{grid-template-columns:repeat(2,minmax(0,1fr))!important}
            .home-showcase [x-show="mode === 'charts'"] .home-program-kpis article{height:100%!important;min-height:0!important;padding:4mm!important;border:1px solid #cbd5e1!important;border-radius:12px!important;font-size:8pt!important}
            .home-showcase [x-show="mode === 'charts'"] .home-program-kpis article:first-child{-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .home-showcase [x-show="mode === 'charts'"] .home-program-pillar-cards{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:3mm!important}
            .home-showcase [x-show="mode === 'charts'"] .home-program-chart-card{padding:4mm!important;border-radius:12px!important}
            .home-showcase [x-show="mode === 'charts'"] .home-program-kpis article,.home-showcase [x-show="mode === 'charts'"] .home-program-pillar-cards button,.home-showcase [x-show="mode === 'charts'"] .home-program-chart-card{-webkit-print-color-adjust:exact;print-color-adjust:exact;break-inside:avoid;page-break-inside:avoid}
            .home-showcase canvas{max-width:100%!important}
            .home-program-chart-card table{width:100%!important;min-width:0!important;table-layout:fixed;font-size:5.5pt!important}
            .home-program-chart-card th,.home-program-chart-card td{padding:1.2mm!important;overflow-wrap:anywhere;white-space:normal!important}
            .home-program-chart-card .overflow-x-auto{overflow:visible!important}
            .home-program-chart-card th:first-child,.home-program-chart-card td:first-child{width:6%}
            .home-program-chart-card th:nth-child(2),.home-program-chart-card td:nth-child(2){width:24%}
            .home-program-chart-card th:nth-child(5),.home-program-chart-card td:nth-child(5){width:40%}
        }
    </style>
    <script type="application/json" data-home-showcase-data>{!! json_encode($showcaseData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}</script>

    @if ($showCharts && ! $chartsOnly)
        <div class="home-mode-switch mb-7 inline-flex max-w-full items-center gap-1 rounded-2xl border border-slate-200/80 bg-slate-100 p-1.5 shadow-sm" role="tablist" aria-label="Pilih tampilan Home">
            <button type="button" role="tab" @click="setMode('news')" :aria-selected="mode === 'news'" :class="mode === 'news' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-xl px-3.5 text-sm font-semibold transition sm:px-4">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 4.75h14A1.25 1.25 0 0 1 20.25 6v14H5A1.25 1.25 0 0 1 3.75 18.75V6A1.25 1.25 0 0 1 5 4.75ZM7 8h10M7 11h10M7 14h6"/></svg>
                <span>News &amp; Kegiatan TJSL</span>
            </button>
            <button type="button" role="tab" @click="setMode('charts')" :aria-selected="mode === 'charts'" :class="mode === 'charts' ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600 hover:text-slate-900'" class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-xl px-3.5 text-sm font-semibold transition sm:px-4">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 19.25V12h4v7.25h-4Zm5.5 0V5h4v14.25h-4Zm5.5 0v-9h4v9h-4Z"/></svg>
                <span>Grafik &amp; Capaian</span>
            </button>
        </div>
    @endif

    <div x-show="selectedAnnualDetail" x-cloak x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-slate-950/70 p-4 sm:p-8" @click.self="closeAnnualDetail()" role="presentation">
        <article x-show="selectedAnnualDetail" x-transition class="my-auto w-full max-w-xl rounded-2xl bg-white p-6 shadow-2xl sm:p-8" role="dialog" aria-modal="true" aria-labelledby="home-annual-detail-title">
            <div class="mb-6 flex items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Rincian Tahun</p>
                    <h2 id="home-annual-detail-title" class="mt-1 text-xl font-bold text-slate-950" x-text="annualDetailTitle()"></h2>
                </div>
                <button type="button" @click="closeAnnualDetail()" aria-label="Tutup rincian tahunan" class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-slate-100 text-2xl leading-none text-slate-600 hover:bg-slate-200">×</button>
            </div>

            <div x-show="selectedAnnualDetail?.type === 'program'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">RKA</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.rka)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Jumlah Program Kerja RKA</p><strong class="mt-1 block text-lg font-bold tabular-nums text-slate-900" x-text="number(selectedAnnualDetail?.point.program_kerja_count)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Realisasi (Dana TJSL)</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.cash_real)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Realisasi (Valuasi)</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.valuation)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Total Realisasi</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.realization)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Persentase Capaian</p><strong class="mt-1 block text-lg font-bold tabular-nums text-slate-900" x-text="percentage(selectedAnnualDetail?.point.percentage)"></strong></div>
            </div>

            <div x-show="selectedAnnualDetail?.type === 'regular'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Outstanding</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.outstanding)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Jumlah Mitra</p><strong class="mt-1 block text-lg font-bold tabular-nums text-slate-900" x-text="number(selectedAnnualDetail?.point.mitra_count)"></strong></div>
                <p class="text-xs text-slate-500 sm:col-span-2">Ringkasan posisi UMKM Binaan reguler untuk tahun yang dipilih.</p>
            </div>

            <div x-show="selectedAnnualDetail?.type === 'bri'" class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Total Dana Ditransfer</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.total_dana_ditransfer)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4"><p class="text-xs font-medium text-slate-500">Penyaluran</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.penyaluran)"></strong></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2"><p class="text-xs font-medium text-slate-500">Sisa Dana Akhir Tahun</p><strong class="mt-1 block whitespace-nowrap text-right text-lg font-bold tabular-nums text-slate-900" x-text="rupiah(selectedAnnualDetail?.point.sisa_dana_akhir)"></strong></div>
            </div>

            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a x-show="selectedAnnualDetail?.type === 'program' && selectedAnnualDetail?.point.target?.url" :href="selectedAnnualDetail?.point.target?.url" class="inline-flex min-h-10 items-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white hover:bg-blue-800">Buka Report Program</a>
                <a x-show="selectedAnnualDetail?.type === 'regular' && data.regularReportUrl" :href="annualOutstandingUrl()" class="inline-flex min-h-10 items-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white hover:bg-blue-800">Buka Report Outstanding</a>
                <a x-show="selectedAnnualDetail?.type === 'bri' && data.briReportUrl" :href="annualOutstandingUrl()" class="inline-flex min-h-10 items-center rounded-xl bg-blue-700 px-4 py-2 text-sm font-bold text-white hover:bg-blue-800">Buka Report Outstanding</a>
                <button type="button" @click="closeAnnualDetail()" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Tutup</button>
            </div>
        </article>
    </div>

    @unless ($chartsOnly)
    <div x-show="mode === 'news'" x-transition.opacity>
        <div class="overflow-hidden rounded-[1.75rem] border border-slate-200 bg-white shadow-xl shadow-slate-900/5" @mouseenter="pauseNews = true" @mouseleave="pauseNews = false">
            <template x-if="news.length">
                <div class="grid min-h-[410px] lg:grid-cols-[1.15fr_.85fr]">
                    <div class="relative min-h-[270px] bg-slate-200 lg:min-h-[470px]">
                        <img :src="currentNews.image_url || fallbackImage" :alt="currentNews.title" x-on:error="$event.target.src = fallbackImage; $event.target.onerror = null" class="absolute inset-0 h-full w-full object-cover">
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-transparent to-slate-950/10"></div>
                        <div class="absolute left-5 top-5 flex flex-wrap gap-2 sm:left-7 sm:top-7">
                            <span class="rounded-full bg-white/95 px-3 py-1.5 text-xs font-bold text-blue-800 shadow-sm" x-text="currentNews.category"></span>
                            <span class="rounded-full bg-slate-950/70 px-3 py-1.5 text-xs font-semibold text-white backdrop-blur" x-text="currentNews.published_date"></span>
                        </div>
                        <div class="absolute bottom-5 left-5 right-5 flex items-center justify-between sm:bottom-7 sm:left-7 sm:right-7">
                            <div class="flex items-center gap-2" aria-label="Pilih berita">
                                <template x-for="(item, index) in news" :key="`${item.title}-${index}`">
                                    <button type="button" @click="goToNews(index)" :aria-label="`Tampilkan berita ${index + 1}`" :aria-current="newsIndex === index ? 'true' : 'false'" :class="newsIndex === index ? 'w-8 bg-white' : 'w-2.5 bg-white/60 hover:bg-white/90'" class="h-2.5 rounded-full transition-all"></button>
                                </template>
                            </div>
                            <div class="flex gap-2">
                                <button type="button" @click="previousNews()" aria-label="Berita sebelumnya" class="grid h-11 w-11 place-items-center rounded-full border border-white/40 bg-slate-950/30 text-3xl leading-none text-white backdrop-blur transition hover:bg-slate-950/60">‹</button>
                                <button type="button" @click="nextNews()" aria-label="Berita selanjutnya" class="grid h-11 w-11 place-items-center rounded-full border border-white/40 bg-slate-950/30 text-3xl leading-none text-white backdrop-blur transition hover:bg-slate-950/60">›</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col justify-center p-6 sm:p-9 lg:p-10">
                        <p class="mb-3 text-xs font-bold uppercase tracking-[.16em] text-blue-700">Kabar terbaru</p>
                        <h2 class="text-2xl font-bold leading-tight text-slate-950 sm:text-3xl" x-text="currentNews.title"></h2>
                        <p class="mt-4 line-clamp-3 text-sm leading-7 text-slate-600 sm:text-base" x-text="currentNews.caption"></p>
                        <div class="mt-7">
                            <button type="button" @click="openNews(currentNews)" class="inline-flex min-h-12 items-center gap-2 rounded-xl bg-blue-700 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200">
                                Baca Selengkapnya
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </template>
            <div x-show="!news.length" class="grid min-h-[320px] place-items-center px-6 py-12 text-center">
                <div><p class="font-semibold text-slate-800">Belum ada berita yang diterbitkan.</p><p class="mt-2 text-sm text-slate-500">Berita terbaru akan tampil di sini setelah dipublikasikan.</p></div>
            </div>
        </div>

        <div class="mb-4 mt-10 flex items-end justify-between gap-4">
            <div><p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700">Jelajahi kabar</p><h2 class="mt-1 text-2xl font-bold text-slate-950">Berita terbaru</h2></div>
            <span class="hidden text-sm text-slate-500 sm:block">Cerita kegiatan dan dampak TJSL INKA</span>
        </div>
        <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            <template x-for="(item, index) in news.slice(0, 3)" :key="`latest-${item.title}-${index}`">
                <button type="button" @click="openNews(item)" class="group overflow-hidden rounded-2xl border border-slate-200 bg-white text-left shadow-sm transition hover:-translate-y-1 hover:shadow-lg focus:outline-none focus:ring-4 focus:ring-blue-200">
                    <div class="relative h-52 overflow-hidden bg-slate-100">
                        <img :src="item.image_url || fallbackImage" :alt="item.title" x-on:error="$event.target.src = fallbackImage; $event.target.onerror = null" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        <span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-blue-800" x-text="item.category"></span>
                    </div>
                    <div class="p-5">
                        <p class="text-xs font-medium text-slate-500" x-text="item.published_date"></p>
                        <h3 class="mt-2 line-clamp-2 text-lg font-bold leading-snug text-slate-900" x-text="item.title"></h3>
                        <p class="mt-2 line-clamp-3 text-sm leading-6 text-slate-600" x-text="item.caption"></p>
                        <span class="mt-4 inline-flex items-center gap-1 text-sm font-bold text-blue-700">Baca berita <span aria-hidden="true">→</span></span>
                    </div>
                </button>
            </template>
            <div x-show="!news.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-sm text-slate-500 md:col-span-2 lg:col-span-3">Berita terbaru akan segera hadir.</div>
        </div>
    </div>
    @endunless

    @if ($showCharts)
    <div x-show="mode === 'charts'" x-transition.opacity>
        @if ($chartsOnly)
            <h1 class="mb-5 text-2xl font-bold text-slate-950">Grafik &amp; Capaian</h1>
        @endif
        <header class="home-print-title hidden print:block" aria-label="Judul laporan cetak">
            <h1 x-text="printTitle"></h1>
            <p x-text="printFilterSummary"></p>
        </header>
        @if(request()->routeIs('admin.home'))
            <form method="GET" action="{{ route('admin.home') }}" class="home-chart-filter-form mb-5 grid items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-[minmax(0,0.9fr)_minmax(0,1.15fr)_minmax(0,0.9fr)_minmax(0,1fr)_auto]">
                <label class="min-w-0 text-sm font-semibold text-slate-700">Tahun
                    <select name="tahun" class="mt-1 block h-10 min-w-0 w-full rounded-lg border border-slate-300 px-3">
                        @foreach($homeShowcase['programYears']->push((int) $homeShowcase['dashboardFilters']['tahun'])->unique()->sortDesc() as $year)
                            <option value="{{ $year }}" @selected((int) $homeShowcase['dashboardFilters']['tahun'] === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0 text-sm font-semibold text-slate-700">Periode Bulan
                    <select name="bulan" class="mt-1 block h-10 min-w-0 w-full rounded-lg border border-slate-300 px-3">
                        <option value="">Semua bulan</option>
                        @foreach($homeShowcase['programMonths'] as $month => $label)
                            <option value="{{ $month }}" @selected((string) $homeShowcase['dashboardFilters']['bulan'] === (string) $month)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0 text-sm font-semibold text-slate-700">TPB
                    <select name="tpb_dashboard_id" class="mt-1 block h-10 min-w-0 w-full rounded-lg border border-slate-300 px-3">
                        <option value="">Semua TPB</option>
                        @foreach($homeShowcase['tpbOptions'] as $tpb)
                            <option value="{{ $tpb->id }}" @selected((string) $homeShowcase['dashboardFilters']['tpb_dashboard_id'] === (string) $tpb->id)>{{ filled($tpb->nomor_tpb) ? $tpb->nomor_tpb : 'TPB '.$tpb->id }}@if(filled($tpb->nama_tpb)) — {{ $tpb->nama_tpb }}@endif</option>
                        @endforeach
                    </select>
                </label>
                <label class="min-w-0 text-sm font-semibold text-slate-700">Program Prioritas
                    <select name="is_program_prioritas" class="mt-1 block h-10 min-w-0 w-full rounded-lg border border-slate-300 px-3">
                        <option value="">Semua</option>
                        <option value="1" @selected((string) $homeShowcase['dashboardFilters']['is_program_prioritas'] === '1')>Prioritas</option>
                        <option value="0" @selected((string) $homeShowcase['dashboardFilters']['is_program_prioritas'] === '0')>Non-Prioritas</option>
                    </select>
                </label>
                <div class="flex shrink-0 items-end justify-end gap-2 sm:col-span-2 lg:col-span-1">
                    <button class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap rounded-lg bg-blue-700 px-4 text-sm font-bold text-white hover:bg-blue-800">Terapkan Filter</button>
                    <a href="{{ route('admin.home') }}" class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-slate-300 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
                </div>
            </form>
        @endif
        <div class="home-chart-navigation mb-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex max-w-full flex-wrap gap-2" role="tablist" aria-label="Kategori grafik">
                <button type="button" @click="goToChart(0)" :aria-selected="chartIndex === 0" :class="chartIndex === 0 ? 'border-blue-700 bg-blue-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-blue-300'" class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xl border px-3.5 text-sm font-semibold transition">1. Program TJSL</button>
                <button type="button" @click="goToChart(1)" :aria-selected="chartIndex === 1" :class="chartIndex === 1 ? 'border-blue-700 bg-blue-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-blue-300'" class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xl border px-3.5 text-sm font-semibold transition">2. UMKM Binaan</button>
                <button type="button" @click="goToChart(2)" :aria-selected="chartIndex === 2" :class="chartIndex === 2 ? 'border-blue-700 bg-blue-700 text-white shadow-sm' : 'border-slate-200 bg-white text-slate-700 hover:border-blue-300'" class="inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xl border px-3.5 text-sm font-semibold transition">3. UMKM Binaan Via BRI</button>
            </div>
            <div class="flex gap-2">
                <button type="button" @click="previousChart()" aria-label="Grafik sebelumnya" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-2xl text-slate-700 shadow-sm transition hover:bg-slate-50">‹</button>
                <button type="button" @click="nextChart()" aria-label="Grafik selanjutnya" class="inline-flex h-10 w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-2xl text-slate-700 shadow-sm transition hover:bg-slate-50">›</button>
                <button type="button" @click="window.print()" class="home-chart-print-button inline-flex h-10 items-center justify-center whitespace-nowrap rounded-xl bg-blue-700 px-4 text-sm font-bold text-white shadow-sm transition hover:bg-blue-800 print:hidden">Cetak</button>
            </div>
        </div>

        <template x-if="chartIndex === 0">
            <section class="home-program-dashboard space-y-5">
                <div class="home-program-kpis grid grid-cols-1 gap-4 md:grid-cols-2">
                    <article class="flex min-h-[150px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">RKA</p>
                        <strong class="mt-2 block break-all text-2xl font-bold tabular-nums text-slate-950 sm:text-3xl" x-text="rupiah(programs.report_summary.rka_budget)"></strong>
                        <p class="mt-2 text-sm text-slate-600" x-text="periodLabel()"></p>
                        <p class="mt-1 text-sm text-slate-600"><strong class="font-semibold tabular-nums text-slate-900" x-text="number(programs.report_summary.program_count)"></strong> program kerja RKA</p>
                    </article>
                    <article class="flex min-h-[150px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-slate-500">Total Realisasi Program</p>
                        <strong class="mt-2 block break-all text-2xl font-bold tabular-nums text-slate-950 sm:text-3xl" x-text="rupiah(programs.report_summary.actual_realization_total)"></strong>
                        <div class="mt-3 grid grid-cols-1 gap-x-5 gap-y-1 text-xs leading-5 text-slate-600 sm:grid-cols-2 sm:text-sm">
                            <p class="flex flex-wrap justify-between gap-x-2">Realisasi (Dana TJSL) <strong class="break-all font-semibold tabular-nums text-slate-900" x-text="rupiah(programs.report_summary.cash_total)"></strong></p>
                            <p class="flex flex-wrap justify-between gap-x-2">Realisasi (Valuasi) <strong class="break-all font-semibold tabular-nums text-slate-900" x-text="rupiah(programs.report_summary.valuation_total)"></strong></p>
                        </div>
                        <p class="mt-auto pt-3 text-sm text-slate-600">
                            Program terlaksana
                            <strong class="font-semibold tabular-nums text-slate-900" x-text="number(programs.report_summary.performed_program_count)"></strong>
                            dari
                            <strong class="font-semibold tabular-nums text-slate-900" x-text="number(programs.report_summary.program_count)"></strong>
                            program kerja RKA
                        </p>
                    </article>
                </div>
                <div class="home-program-pillar-cards grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <template x-for="pillar in programs.pillars" :key="pillar.label">
                        <button
                            type="button"
                            @click="openPillar(pillar)"
                            :disabled="!data.reportUrl || !pillar.id"
                            class="flex h-full min-h-[236px] min-w-0 flex-col justify-start rounded-2xl border border-l-4 p-5 text-left text-slate-800 shadow-sm disabled:cursor-default disabled:opacity-100 enabled:cursor-pointer enabled:transition enabled:hover:-translate-y-0.5 enabled:hover:shadow-md"
                            :class="{
                                'bg-rose-50 border-rose-200 border-l-rose-500': pillar.label === 'Hukum & Tata Kelola',
                                'bg-amber-50 border-amber-200 border-l-amber-500': pillar.label === 'Ekonomi',
                                'bg-emerald-50 border-emerald-200 border-l-emerald-500': pillar.label === 'Lingkungan',
                                'bg-sky-50 border-sky-200 border-l-sky-500': pillar.label === 'Sosial',
                                'bg-slate-50 border-slate-200 border-l-slate-400': !['Hukum & Tata Kelola', 'Ekonomi', 'Lingkungan', 'Sosial'].includes(pillar.label)
                            }"
                        >
                            <p
                                class="inline-flex max-w-full self-start rounded-full px-3 py-1 text-sm font-semibold"
                                :class="{
                                    'bg-rose-100 text-rose-700': pillar.label === 'Hukum & Tata Kelola',
                                    'bg-amber-100 text-amber-800': pillar.label === 'Ekonomi',
                                    'bg-emerald-100 text-emerald-700': pillar.label === 'Lingkungan',
                                    'bg-sky-100 text-sky-700': pillar.label === 'Sosial',
                                    'bg-slate-100 text-slate-700': !['Hukum & Tata Kelola', 'Ekonomi', 'Lingkungan', 'Sosial'].includes(pillar.label)
                                }"
                                x-text="pillar.label"
                            ></p>
                            <div class="mt-3 flex items-baseline gap-2">
                                <strong class="text-3xl font-bold tabular-nums text-slate-900" x-text="number(pillar.program_kerja_count)"></strong>
                                <span class="text-sm font-semibold text-slate-700">Program Kerja</span>
                            </div>
                            <div class="mt-4 w-full space-y-2 border-t border-slate-300/80 pt-3">
                                <p class="flex justify-between gap-2 text-xs"><span>RKA</span><strong class="whitespace-nowrap text-right tabular-nums text-slate-800" x-text="rupiah(pillar.rka_budget)"></strong></p>
                                <p class="flex justify-between gap-2 text-xs"><span>Realisasi (Dana TJSL)</span><strong class="whitespace-nowrap text-right tabular-nums text-slate-800" x-text="rupiah(pillar.cash_real)"></strong></p>
                                <p class="flex justify-between gap-2 text-xs"><span>Realisasi (Valuasi)</span><strong class="whitespace-nowrap text-right tabular-nums text-slate-800" x-text="rupiah(pillar.valuation_total)"></strong></p>
                                <p class="flex justify-between gap-2 text-xs font-bold"><span>Total Realisasi</span><strong class="whitespace-nowrap text-right tabular-nums text-slate-900" x-text="rupiah(pillar.realized_total)"></strong></p>
                                <p class="flex justify-between gap-2 text-xs"><span>Persentase Capaian</span><strong class="whitespace-nowrap text-right tabular-nums text-slate-800" x-text="percentage(pillar.achievement_percentage)"></strong></p>
                            </div>
                            <p class="mt-auto pt-3 text-[11px] text-slate-500">Klik untuk rincian</p>
                        </button>
                    </template>
                </div>
                <div class="home-program-charts grid grid-cols-1 items-stretch gap-5 lg:grid-cols-2">
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-lg font-bold text-slate-900">Distribusi Program per Pilar</h2><p class="mt-1 text-sm text-slate-500">Jumlah program pada tiap pilar</p><div class="home-program-chart relative mt-4 h-64 min-h-[16rem] w-full"><canvas data-home-chart="program-pillars" role="img" aria-label="Grafik distribusi program per pilar"></canvas></div></article>
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-lg font-bold text-slate-900">Komposisi Realisasi per Pilar</h2><p class="mt-1 text-sm text-slate-500">Realisasi (Dana TJSL) dan Realisasi (Valuasi)</p><div class="home-program-chart relative mt-4 h-64 min-h-[16rem] w-full"><canvas data-home-chart="program-pillar-budget" role="img" aria-label="Grafik komposisi realisasi anggaran per pilar"></canvas></div></article>
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Realisasi Anggaran per Bulan</h2><p class="mt-1 text-sm text-slate-500">Tren dalam tahun terpilih · Total realisasi program</p><div class="home-program-chart relative mt-4 h-[360px] min-h-[360px] w-full"><canvas data-home-chart="program-monthly-realization" role="img" aria-label="Grafik realisasi anggaran per bulan"></canvas></div></article>
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Progres Program TJSL per Tahun</h2><p class="mt-1 text-sm text-slate-500">RKA dan realisasi dalam Rupiah, persentase capaian, serta jumlah Program Kerja RKA pada tooltip</p><div class="home-program-chart relative mt-4 h-72 min-h-[18rem] w-full tabular-nums"><canvas data-home-chart="program-yearly-progress" role="img" aria-label="Grafik RKA, realisasi, dan persentase Program TJSL per tahun"></canvas></div></article>
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Rencana dan Realisasi per TPB</h2><p class="mt-1 text-sm text-slate-500">Pagu alokasi program pada hasil filter</p><div class="home-program-chart relative mt-4 h-64 min-h-[16rem] w-full"><canvas data-home-chart="program-tpb-budget" role="img" aria-label="Grafik rencana dan realisasi anggaran per TPB"></canvas></div></article>
                    <article class="home-program-chart-card flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Status Program</h2><p class="mt-1 text-sm text-slate-500">Status pelaksanaan program</p><div class="home-program-chart relative mt-4 h-64 min-h-[16rem] w-full"><canvas data-home-chart="program-status" role="img" aria-label="Grafik status program"></canvas></div></article>
                </div>
                <article class="home-program-chart-card min-w-0 overflow-hidden rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                        <div><h2 class="text-lg font-bold text-slate-900">Rincian Realisasi Anggaran Program TJSL</h2><p class="mt-1 text-sm text-slate-500">Rincian mengikuti filter tahun, bulan, TPB, dan status prioritas yang dipilih.</p></div>
                        <span class="text-xs font-medium text-slate-500" x-text="periodLabel()"></span>
                    </div>
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-slate-50/80 text-xs uppercase tracking-wide text-slate-600">
                                <tr>
                                    <th class="px-5 py-3.5">No</th>
                                    <th class="px-5 py-3.5">Nama Program &amp; Tanggal</th>
                                    <th class="px-5 py-3.5">Pilar</th>
                                    <th class="px-5 py-3.5">Kategori</th>
                                    <th class="px-5 py-3.5">Rincian Bantuan</th>
                                    <th class="px-5 py-3.5 text-right">Total Realisasi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <template x-for="(row, index) in programs.details" :key="`${row.name}-${row.date}-${index}`">
                                    <tr class="transition-colors hover:bg-blue-50/40">
                                        <td class="whitespace-nowrap px-5 py-4 text-slate-500" x-text="index + 1"></td>
                                        <td class="max-w-[320px] whitespace-normal px-5 py-4">
                                            <p class="font-semibold leading-5 text-slate-900" x-text="row.name"></p>
                                            <p class="mt-1 text-xs text-slate-500" x-text="row.date"></p>
                                        </td>
                                        <td class="px-5 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                                :class="{
                                                    'bg-sky-100 text-sky-700': row.pillar === 'Sosial',
                                                    'bg-amber-100 text-amber-800': row.pillar === 'Ekonomi',
                                                    'bg-emerald-100 text-emerald-700': row.pillar === 'Lingkungan',
                                                    'bg-rose-100 text-rose-700': row.pillar === 'Hukum & Tata Kelola',
                                                    'bg-slate-100 text-slate-600': !['Sosial', 'Ekonomi', 'Lingkungan', 'Hukum & Tata Kelola'].includes(row.pillar)
                                                }"
                                                x-text="row.pillar"
                                            ></span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4">
                                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold"
                                                :class="row.priority ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600'"
                                                x-text="row.priority ? 'Prioritas' : 'Reguler'"
                                            ></span>
                                        </td>
                                        <td class="px-5 py-4 text-sm text-slate-700">
                                            <div x-show="Number(row.cash_real) > 0" class="leading-5">Realisasi (Dana TJSL): <span class="font-medium tabular-nums" x-text="rupiah(row.cash_real)"></span></div>
                                            <div x-show="Number(row.valuation) > 0" class="leading-5">Realisasi (Valuasi): <span class="font-medium tabular-nums" x-text="rupiah(row.valuation)"></span></div>
                                            <div x-show="Number(row.other_realization) > 0" class="leading-5">Alokasi Lainnya: <span class="font-medium tabular-nums" x-text="rupiah(row.other_realization)"></span></div>
                                            <span x-show="Number(row.cash_real) <= 0 && Number(row.valuation) <= 0 && Number(row.other_realization) <= 0" class="text-slate-400">Belum ada realisasi</span>
                                        </td>
                                        <td class="whitespace-nowrap px-5 py-4 text-right font-bold tabular-nums text-emerald-800" x-text="rupiah(row.total_realization)"></td>
                                    </tr>
                                </template>
                                <tr x-show="!programs.details.length"><td colspan="6" class="px-5 py-8 text-center text-slate-500">Tidak ada realisasi program pada filter yang dipilih.</td></tr>
                            </tbody>
                            <tfoot class="border-t-2 border-slate-200 bg-slate-50/80">
                                <tr>
                                    <td colspan="5" class="px-5 py-4 font-bold text-slate-800">
                                        Total Keseluruhan
                                        <span class="ml-1 text-xs font-medium text-slate-500" x-text="`(${number(programs.details.length)} program)`"></span>
                                    </td>
                                    <td class="whitespace-nowrap px-5 py-4 text-right font-extrabold tabular-nums text-emerald-800" x-text="rupiah(programs.summary.total_realization)"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </article>
            </section>
        </template>

        <template x-if="chartIndex === 1">
            <section class="space-y-5">
                <div class="home-regular-kpis grid items-stretch gap-4 sm:grid-cols-2">
                    <article class="flex min-h-[132px] min-w-0 flex-col rounded-2xl border border-emerald-600 bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-sm"><p class="text-sm font-medium text-emerald-100">Total UMKM Binaan</p><strong class="mt-3 block text-3xl font-bold" x-text="number(regular.total_mitra)"></strong><p class="mt-auto pt-1 text-xs text-emerald-100">Mitra kategori reguler</p></article>
                    <article class="flex min-h-[132px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-medium text-slate-500">Nilai Penyaluran</p><strong class="mt-3 block text-2xl font-bold text-slate-950 sm:text-3xl" x-text="rupiah(regular.total_penyaluran)"></strong><p class="mt-auto pt-1 text-xs text-slate-500">Akumulasi pokok pinjaman tercatat</p></article>
                </div>
                @if($homeShowcase['regularReportUrl'] && $homeShowcase['regularMitraUrl'])
                    <nav class="flex flex-wrap gap-3" aria-label="Laporan UMKM Binaan">
                        <a href="{{ $homeShowcase['regularReportUrl'] }}" class="inline-flex min-h-10 items-center rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">Report Outstanding</a>
                        <a href="{{ $homeShowcase['regularMitraUrl'] }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">Daftar Mitra Binaan</a>
                    </nav>
                @endif
                <div class="home-dashboard-chart-grid grid items-stretch gap-5 lg:auto-rows-fr lg:grid-cols-2">
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Progres Outstanding UMKM Binaan per Tahun</h2><p class="mt-1 text-sm text-slate-500">Outstanding dalam Rupiah dan jumlah mitra pada sumbu terpisah</p><div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full tabular-nums"><canvas data-home-chart="regular-yearly-progress" role="img" aria-label="Grafik outstanding dan jumlah mitra UMKM Binaan per tahun"></canvas></div></article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-lg font-bold text-slate-900">Mitra berdasarkan Wilayah</h2><p class="mt-1 text-sm text-slate-500">Enam wilayah dengan jumlah mitra terbanyak</p><div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="regular-regions" role="img" aria-label="Grafik UMKM berdasarkan wilayah"></canvas></div></article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-lg font-bold text-slate-900">Mitra berdasarkan Sektor Usaha</h2><p class="mt-1 text-sm text-slate-500">Enam sektor dengan jumlah mitra terbanyak</p><div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="regular-sectors" role="img" aria-label="Grafik UMKM berdasarkan sektor usaha"></canvas></div></article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Kualitas Piutang UMKM Binaan</h2><p class="mt-1 text-sm text-slate-500">Pinjaman aktif menurut kolektibilitas</p><div class="home-dashboard-chart relative mx-auto mt-4 h-72 min-h-[18rem] w-full max-w-xl"><canvas data-home-chart="regular-quality" role="img" aria-label="Grafik kualitas piutang UMKM Binaan"></canvas></div></article>
                </div>
            </section>
        </template>

        <template x-if="chartIndex === 2">
            <section class="space-y-5">
                <div class="home-bri-kpis grid grid-cols-1 items-stretch gap-4 sm:grid-cols-3">
                    <article class="flex min-h-[132px] min-w-0 flex-col rounded-2xl border border-amber-500 bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-sm"><p class="text-sm font-medium text-amber-50">RKA Penyaluran Dana PUMK ke BRI</p><strong class="mt-3 block whitespace-nowrap text-xl lg:text-2xl font-bold" x-text="rupiah(bri.total_rka)"></strong></article>
                    <article class="flex min-h-[132px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-medium text-slate-500">Total Realisasi Penyaluran Dana ke BRI</p><strong class="mt-3 block whitespace-nowrap text-xl lg:text-2xl font-bold text-slate-950" x-text="rupiah(bri.total_realization)"></strong></article>
                    <article class="flex min-h-[132px] min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm"><p class="text-sm font-medium text-slate-500">UMKM Binaan Via BRI</p><strong class="mt-3 block text-3xl font-bold text-slate-950" x-text="number(bri.total_mitra)"></strong><p class="mt-auto pt-1 text-xs text-slate-500">Mitra kategori BRI</p></article>
                </div>
                @if($homeShowcase['briReportUrl'] && $homeShowcase['briMitraUrl'])
                    <nav class="flex flex-wrap gap-3" aria-label="Laporan UMKM Binaan Via BRI">
                        <a href="{{ $homeShowcase['briReportUrl'] }}" class="inline-flex min-h-10 items-center rounded-xl bg-amber-600 px-4 py-2 text-sm font-bold text-white hover:bg-amber-700">Report Outstanding</a>
                        <a href="{{ $homeShowcase['briMitraUrl'] }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50">Daftar UMKM Binaan</a>
                    </nav>
                @endif
                <div class="home-dashboard-chart-grid grid items-stretch gap-5 lg:auto-rows-fr lg:grid-cols-2">
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2"><h2 class="text-lg font-bold text-slate-900">Perhitungan Dana Tahunan PUMK BRI</h2><p class="mt-1 text-sm text-slate-500">Dana ditransfer, penyaluran, dan sisa dana akhir tahun dalam Rupiah</p><div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full tabular-nums"><canvas data-home-chart="bri-annual-fund-progress" role="img" aria-label="Grafik dana ditransfer, penyaluran, dan sisa dana tahunan PUMK BRI"></canvas></div></article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6"><h2 class="text-lg font-bold text-slate-900">RKA vs Realisasi per Periode Tahun</h2><p class="mt-1 text-sm text-slate-500">Perbandingan anggaran dan penyaluran PUMK BRI</p><div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="bri-periods" role="img" aria-label="Grafik RKA dan realisasi PUMK BRI per periode"></canvas></div></article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="text-lg font-bold text-slate-900">Kualitas Piutang Via BRI</h2>
                        <p class="mt-1 text-sm text-slate-500">Pinjaman aktif menurut kolektibilitas</p>
                        @if(!empty($homeShowcase['bri']['quality']))
                            <div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="bri-quality" role="img" aria-label="Grafik kualitas piutang UMKM Binaan Via BRI"></canvas></div>
                        @else
                            <div class="home-dashboard-chart relative mt-4 grid h-72 min-h-[18rem] w-full place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-sm text-slate-500" role="status">Belum ada data kolektibilitas pada snapshot BRI.</div>
                        @endif
                    </article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="text-lg font-bold text-slate-900">Mitra Berdasarkan Wilayah</h2>
                        <p class="mt-1 text-sm text-slate-500">Jumlah mitra UMKM binaan Via BRI berdasarkan wilayah</p>
                        @if(!empty($homeShowcase['bri']['regions']))
                            <div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="bri-regions" role="img" aria-label="Grafik mitra UMKM binaan Via BRI berdasarkan wilayah"></canvas></div>
                        @else
                            <div class="home-dashboard-chart relative mt-4 grid h-72 min-h-[18rem] w-full place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-sm text-slate-500" role="status">Belum ada data wilayah mitra BRI.</div>
                        @endif
                    </article>
                    <article class="flex h-full min-w-0 flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                        <h2 class="text-lg font-bold text-slate-900">Mitra Berdasarkan Sektor Usaha</h2>
                        <p class="mt-1 text-sm text-slate-500">Jumlah mitra UMKM binaan Via BRI berdasarkan sektor usaha</p>
                        @if(!empty($homeShowcase['bri']['sectors']))
                            <div class="home-dashboard-chart relative mt-4 h-72 min-h-[18rem] w-full"><canvas data-home-chart="bri-sectors" role="img" aria-label="Grafik mitra UMKM binaan Via BRI berdasarkan sektor usaha"></canvas></div>
                        @else
                            <div class="home-dashboard-chart relative mt-4 grid h-72 min-h-[18rem] w-full place-items-center rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4 text-center text-sm text-slate-500" role="status">Belum ada data sektor usaha mitra BRI.</div>
                        @endif
                    </article>
                </div>
            </section>
        </template>
    </div>
    @endif

    @unless ($chartsOnly)
    <div x-show="selectedNews" x-transition.opacity class="fixed inset-0 z-[70] grid place-items-center overflow-y-auto bg-slate-950/70 p-4 sm:p-8" @click.self="closeNews()" role="presentation">
        <article x-show="selectedNews" x-transition class="my-auto w-full max-w-3xl overflow-hidden rounded-2xl bg-white shadow-2xl" role="dialog" aria-modal="true" aria-labelledby="home-news-title">
            <div class="relative h-56 bg-slate-200 sm:h-80">
                <img :src="selectedNews ? (selectedNews.image_url || fallbackImage) : fallbackImage" :alt="selectedNews ? selectedNews.title : ''" x-on:error="$event.target.src = fallbackImage; $event.target.onerror = null" class="h-full w-full object-cover">
                <button type="button" @click="closeNews()" aria-label="Tutup berita" class="absolute right-4 top-4 grid h-10 w-10 place-items-center rounded-full bg-white/95 text-2xl text-slate-700 shadow hover:bg-white">×</button>
            </div>
            <div class="max-h-[55vh] overflow-y-auto p-6 sm:p-8">
                <div class="mb-3 flex flex-wrap gap-2">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-800" x-text="selectedNews ? selectedNews.category : ''"></span>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600" x-text="selectedNews ? selectedNews.published_date : ''"></span>
                </div>
                <h2 id="home-news-title" class="text-2xl font-bold leading-tight text-slate-950 sm:text-3xl" x-text="selectedNews ? selectedNews.title : ''"></h2>
                <p class="mt-4 font-medium leading-7 text-slate-700" x-text="selectedNews ? selectedNews.caption : ''"></p>
                <p class="mt-4 whitespace-pre-line text-sm leading-7 text-slate-600" x-text="selectedNews ? selectedNews.content : ''"></p>
            </div>
        </article>
    </div>
    @endunless
</section>
