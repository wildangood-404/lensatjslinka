<x-layouts.admin title="Report Program TJSL">
    @php
        $formatRupiah = static fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
        $reportRouteName = request()->routeIs('superadmin.*') ? 'superadmin.report-program' : 'admin.report-program';
    @endphp

    <style>
        .program-report{max-width:1500px;margin:0 auto}
        .program-report-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:22px}
        .program-report-logos{display:flex;align-items:center;gap:14px}
        .program-report-logos img{width:auto;height:44px;object-fit:contain}
        .program-report-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px}
        .program-report-button{display:inline-flex;min-height:42px;align-items:center;justify-content:center;border:1px solid #1d4ed8;border-radius:12px;background:#1d4ed8;padding:9px 16px;color:#fff;font-size:14px;font-weight:700;cursor:pointer}
        .program-report-button:hover{background:#1e40af}
        .program-report-filter{margin-bottom:20px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:18px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-filter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
        .program-report-field label{display:block;margin-bottom:6px;color:#334155;font-size:13px;font-weight:700}
        .program-report-field select{width:100%;height:42px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;padding:0 12px;color:#0f172a;font:500 14px Poppins,sans-serif}
        .program-report-filter-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
        .program-report-reset{display:inline-flex;min-height:42px;align-items:center;border:1px solid #cbd5e1;border-radius:12px;background:#fff;padding:9px 16px;color:#334155;font-size:14px;font-weight:700;text-decoration:none}
        .program-report-period{margin:0 0 12px;color:#64748b;font-size:13px}
        .program-report-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:20px}
        .program-report-pillar-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin:18px 0}
        .program-report-pillar{display:block;border:1px solid #e2e8f0;border-left:5px solid #2563eb;border-radius:16px;background:#fff;padding:15px;color:#0f172a;text-decoration:none;box-shadow:0 2px 6px rgba(15,23,42,.06);transition:transform .15s,box-shadow .15s}
        .program-report-pillar:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(15,23,42,.1)}
        .program-report-pillar strong{display:block;font-size:14px}
        .program-report-pillar span{display:block;margin-top:8px;color:#64748b;font-size:12px}
        .program-report-pillar b{display:block;margin-top:5px;font-size:16px}
        .program-report-kpi{min-width:0;min-height:120px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:18px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-kpi span{display:block;color:#64748b;font-size:13px;font-weight:600;line-height:1.45}
        .program-report-kpi strong{display:block;margin-top:12px;color:#0f172a;font-size:24px;line-height:1.2;font-weight:800;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .program-report-kpi small{display:block;margin-top:5px;color:#64748b;font-size:11px}
        .program-report-kpi.is-primary{border-color:#1d4ed8;background:linear-gradient(135deg,#1d4ed8,#312e81)}
        .program-report-kpi.is-primary span,.program-report-kpi.is-primary strong,.program-report-kpi.is-primary small{color:#fff}
        .program-report-chart-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));align-items:stretch;gap:18px;margin-bottom:20px}
        .program-report-card{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:20px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-card h2{margin:0;color:#0f172a;font-size:18px;font-weight:800}
        .program-report-card p{margin:5px 0 0;color:#64748b;font-size:13px}
        .program-report-chart{position:relative;height:310px;margin-top:14px}
        .program-report-table-wrap{overflow-x:auto}
        .program-report-table{width:100%;min-width:1320px;border-collapse:collapse;font-size:12px}
        .program-report-table th,.program-report-table td{border:1px solid #e2e8f0;padding:9px 10px;vertical-align:top}
        .program-report-table thead th{background:#eff6ff;color:#1e3a8a;text-align:left;font-weight:800}
        .program-report-table tbody td{color:#334155}
        .program-report-table .number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .program-report-table tfoot td{border-top:2px solid #94a3b8;background:#f8fafc;font-weight:800}
        .program-report-table .empty-row{padding:24px;text-align:center;color:#64748b}
        .program-report-assistance-list{display:grid;gap:7px;min-width:170px}
        .program-report-assistance-item{border-left:3px solid #2563eb;padding-left:8px;line-height:1.45}
        .program-report-assistance-item strong{display:block;color:#0f172a}
        .program-report-assistance-item small{display:block;color:#64748b}
        .program-report-status{display:inline-flex;border-radius:999px;background:#f1f5f9;padding:4px 9px;color:#334155;font-size:11px;font-weight:700;white-space:nowrap}
        @media(max-width:1100px){.program-report-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.program-report-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.program-report-pillar-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){.program-report-heading{flex-direction:column}.program-report-logos{align-self:flex-end}.program-report-chart-grid{grid-template-columns:1fr}.program-report-chart{height:280px}}
        @media(max-width:560px){.program-report-filter-grid,.program-report-kpis,.program-report-pillar-grid{grid-template-columns:1fr}.program-report-heading .program-report-actions{width:100%;justify-content:stretch}.program-report-button{flex:1}}
        @media print{
            @page{size:A4 portrait;margin:10mm}
            .admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.program-report-filter,.program-report-settings-button,.program-report-print-button{display:none!important}
            .admin-main,.sidebar-collapsed .admin-main{margin:0!important;padding:0!important}
            .admin-shell,.program-report{width:100%!important;max-width:none!important;background:#fff!important;font-size:8pt!important}
            .program-report-heading{margin-bottom:3mm}
            .program-report-heading h1{font-size:18px}
            .program-report-logos img{height:26px}
            .program-report-period{margin-bottom:2mm}
            .program-report-pillar-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:2mm;margin:2mm 0}
            .program-report-pillar{padding:2mm;box-shadow:none}
            .program-report-pillar span{margin-top:1mm;font-size:7pt}
            .program-report-pillar b{margin-top:1mm;font-size:9pt}
            .program-report-kpis{grid-template-columns:repeat(4,minmax(0,1fr));gap:2mm;margin-bottom:2mm}
            .program-report-kpi{min-height:18mm;padding:2mm;box-shadow:none}
            .program-report-kpi span{font-size:7pt}
            .program-report-kpi strong{margin-top:1mm;font-size:11pt}
            .program-report-kpi small{margin-top:1mm;font-size:6.5pt}
            .program-report-chart-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:2mm;margin-bottom:0}
            .program-report-card{break-inside:avoid;padding:2mm;box-shadow:none}
            .program-report-card h2{font-size:9pt}
            .program-report-card p{font-size:7pt}
            .program-report-chart{height:32mm;margin-top:1mm}
            .program-report-table-section{display:none!important}
            .program-report-kpi,.program-report-table thead th,.program-report-table tfoot td{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        }
    </style>

    <main class="program-report">
        <header class="program-report-heading">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">Report Program TJSL</h1>
                <p class="mt-2 text-sm text-slate-600">Realisasi anggaran serta penyaluran bantuan program berdasarkan periode, pilar, dan status.</p>
            </div>
            <div class="program-report-actions">
                <div class="program-report-logos" aria-label="Logo laporan">
                    <img src="{{ asset('images/logo/danantara.png') }}" alt="Danantara Indonesia">
                    <img src="{{ asset('images/logo/inka.png') }}" alt="PT INKA (Persero)">
                </div>
                <button type="button" class="program-report-button program-report-print-button print:hidden" onclick="window.print()">Cetak</button>
            </div>
        </header>

        <form method="GET" action="{{ route($reportRouteName) }}" class="program-report-filter">
            <div class="program-report-filter-grid">
                <div class="program-report-field">
                    <label for="report-year">Tahun</label>
                    <select id="report-year" name="tahun">
                        @foreach($years as $year)
                            <option value="{{ $year }}" @selected((int) $year === $selectedYear)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="program-report-field">
                    <label for="report-month">Bulan</label>
                    <select id="report-month" name="bulan">
                        <option value="">Semua bulan</option>
                        @foreach($months as $month => $label)
                            <option value="{{ $month }}" @selected($selectedMonth === $month)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="program-report-field">
                    <label for="report-pillar">Pilar</label>
                    <select id="report-pillar" name="pillar_id">
                        <option value="">Semua pilar</option>
                        @foreach($pillars as $pillar)
                            <option value="{{ $pillar->id }}" @selected((string) $selectedPillar === (string) $pillar->id)>{{ $pillar->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="program-report-field">
                    <label for="report-status">Status program</label>
                    <select id="report-status" name="status">
                        <option value="">Semua status</option>
                        @foreach($statusLabels as $status => $label)
                            <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="program-report-field">
                    <label for="report-tpb">TPB</label>
                    <select id="report-tpb" name="tpb_dashboard_id">
                        <option value="">Semua TPB</option>
                        @foreach($tpbs as $tpb)
                            <option value="{{ $tpb->id }}" @selected((string) $selectedTpb === (string) $tpb->id)>{{ $tpb->nomor_tpb }} — {{ $tpb->nama_tpb }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="program-report-field">
                    <label for="report-priority">Program Prioritas</label>
                    <select id="report-priority" name="is_program_prioritas">
                        <option value="">Semua program</option>
                        <option value="1" @selected((string) $selectedPriority === '1')>Prioritas saja</option>
                        <option value="0" @selected((string) $selectedPriority === '0')>Non-prioritas</option>
                    </select>
                </div>
            </div>
            <div class="program-report-filter-actions">
                <a class="program-report-reset" href="{{ route($reportRouteName) }}">Atur ulang</a>
                <button type="submit" class="program-report-button">Tampilkan</button>
            </div>
        </form>

        <p class="program-report-period">Periode laporan: <strong>{{ $periodLabel }}</strong></p>

        <section class="program-report-pillar-grid" aria-label="Rincian serapan per pilar">
            @foreach($pillarSummaries as $pillarSummary)
                <a class="program-report-pillar" style="border-left-color:{{ $pillarSummary['pillar']->color_hex ?: '#2563eb' }}" href="{{ route($reportRouteName, ['tahun' => $selectedYear, 'bulan' => $selectedMonth, 'status' => $selectedStatus, 'tpb_dashboard_id' => $selectedTpb, 'is_program_prioritas' => $selectedPriority, 'pillar_id' => $pillarSummary['pillar']->id]) }}">
                    <strong>{{ $pillarSummary['pillar']->name }}</strong>
                    <span>{{ number_format($pillarSummary['total'], 0, ',', '.') }} program pada periode</span>
                    <b>{{ $formatRupiah($pillarSummary['realized']) }}</b>
                    <span>Serapan anggaran realisasi · Klik untuk rincian</span>
                </a>
            @endforeach
        </section>

        <section class="program-report-kpis" aria-label="Ringkasan Report Program">
            <article class="program-report-kpi is-primary"><span>Total Program TJSL</span><strong>{{ number_format($summary['program_count'], 0, ',', '.') }}</strong><small>Program dalam hasil filter</small></article>
            <article class="program-report-kpi"><span>Total Anggaran Rencana</span><strong>{{ $formatRupiah($summary['planned_budget']) }}</strong><small>Anggaran rencana yang tercatat</small></article>
            <article class="program-report-kpi"><span>Total Anggaran Realisasi</span><strong>{{ $formatRupiah($summary['realized_budget']) }}</strong><small>Realisasi keseluruhan program</small></article>
            <article class="program-report-kpi"><span>Uang Real</span><strong>{{ $formatRupiah($summary['cash_total']) }}</strong><small>Realisasi bantuan tunai</small></article>
            <article class="program-report-kpi"><span>Nilai Valuasi</span><strong>{{ $formatRupiah($summary['valuation_total']) }}</strong><small>Barang, jasa, dan nilai uang barang bekas</small></article>
            <article class="program-report-kpi"><span>Total Realisasi Program</span><strong>{{ $formatRupiah($summary['actual_realization_total']) }}</strong><small>Uang Real ditambah Nilai Valuasi</small></article>
            <article class="program-report-kpi"><span>Bantuan Barang Keluar</span><strong>{{ number_format($summary['goods_count'], 0, ',', '.') }} item</strong><small>Total nilai: {{ $formatRupiah($summary['goods_total']) }}</small></article>
            <article class="program-report-kpi"><span>Bantuan Jasa Keluar</span><strong>{{ number_format($summary['services_count'], 0, ',', '.') }} item</strong><small>Total nilai: {{ $formatRupiah($summary['services_total']) }}</small></article>
            <article class="program-report-kpi"><span>Pagu RKA TPB</span><strong>{{ $formatRupiah($summary['rka_budget']) }}</strong><small>Periode {{ $selectedMonth === null ? 'Januari-Desember' : $months[$selectedMonth] }} {{ $selectedYear }} · Realisasi: {{ $formatRupiah($summary['rka_realized']) }}</small></article>
            <article class="program-report-kpi"><span>Sisa Anggaran RKA</span><strong>{{ $formatRupiah($summary['remaining_budget']) }}</strong><small>Pagu dikurangi realisasi aktual TPB</small></article>
            <article class="program-report-kpi"><span>Capaian Program Prioritas</span><strong>{{ $summary['priority_percent'] }}%</strong><small>{{ number_format($summary['priority_completed'], 0, ',', '.') }} selesai dari {{ number_format($summary['priority_total'], 0, ',', '.') }} program prioritas</small></article>
        </section>

        <section class="program-report-chart-grid" aria-label="Grafik realisasi program">
            <article class="program-report-card">
                <h2>Realisasi Bantuan per Jenis</h2>
                <p>Perbandingan Uang Real dengan Nilai Valuasi barang, jasa, dan barang bekas.</p>
                <div class="program-report-chart"><canvas id="program-assistance-chart" role="img" aria-label="Grafik realisasi bantuan per jenis"></canvas></div>
            </article>
            <article class="program-report-card">
                <h2>Anggaran Rencana dan Realisasi</h2>
                <p>Maksimal 10 program dengan realisasi terbesar.</p>
                <div class="program-report-chart"><canvas id="program-budget-chart" role="img" aria-label="Grafik rencana dan realisasi anggaran program"></canvas></div>
            </article>
        </section>

        <section class="program-report-card program-report-table-section" aria-labelledby="program-report-table-title">
            <h2 id="program-report-table-title">Rincian Realisasi Anggaran dan Penyaluran Bantuan</h2>
            <p class="mb-4">Rincian aktual ditampilkan per barang/jasa; program historis menampilkan rincian impor dan nilai valuasi agregat.</p>
            <div class="program-report-table-wrap">
                <table class="program-report-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Tanggal Program</th>
                            <th>Nama Program</th>
                            <th>Pilar</th>
                            <th>Status</th>
                            <th>Prioritas</th>
                            <th>Alokasi TPB</th>
                            <th>Anggaran Rencana</th>
                            <th>Realisasi Anggaran</th>
                            <th>Uang Real</th>
                            <th>Nilai Valuasi</th>
                            <th>Nilai Uang Barang Bekas</th>
                            <th>Bantuan Barang Keluar</th>
                            <th>Bantuan Jasa Keluar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            @php($program = $row['program'])
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>{{ $row['date'] }}</td>
                                <td>{{ $program->nama_program }}</td>
                                <td>{{ $program->pillar?->name ?? '-' }}</td>
                                <td><span class="program-report-status">{{ $row['status_label'] }}</span></td>
                                <td>{{ $program->is_program_prioritas ? 'Prioritas' : '—' }}</td>
                                <td>
                                    @forelse($row['tpb_allocations'] as $allocation)
                                        <div>{{ $allocation->tpb?->nomor_tpb }} · {{ $formatRupiah($allocation->realisasi_anggaran) }}</div>
                                    @empty
                                        —
                                    @endforelse
                                </td>
                                <td class="number">{{ $formatRupiah($row['planned_budget']) }}</td>
                                <td class="number">{{ $formatRupiah($row['realized_budget']) }}</td>
                                <td class="number">{{ $formatRupiah($row['cash_amount']) }}</td>
                                <td class="number">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                <td class="number">{{ $formatRupiah($row['used_goods_value']) }}</td>
                                <td>
                                    <div class="program-report-assistance-list">
                                        @forelse($row['goods'] as $item)
                                            <div class="program-report-assistance-item"><strong>{{ $item->nama_item }}</strong><small>{{ $item->jumlah ?: 'Jumlah tidak dicatat' }} · {{ $item->nominal === null ? 'Nilai termasuk dalam Nilai Valuasi program' : $formatRupiah($item->nominal) }}{{ $item->tanggal_keluar ? ' · '.$item->tanggal_keluar->format('d-m-Y') : '' }}</small></div>
                                        @empty
                                            <span>-</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td>
                                    <div class="program-report-assistance-list">
                                        @forelse($row['services'] as $item)
                                            <div class="program-report-assistance-item"><strong>{{ $item->nama_item }}</strong><small>{{ $item->jumlah ?: 'Jumlah tidak dicatat' }} · {{ $item->nominal === null ? 'Nilai termasuk dalam Nilai Valuasi program' : $formatRupiah($item->nominal) }}{{ $item->tanggal_keluar ? ' · '.$item->tanggal_keluar->format('d-m-Y') : '' }}</small></div>
                                        @empty
                                            <span>-</span>
                                        @endforelse
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td class="empty-row" colspan="14">Tidak ada program pada periode dan filter yang dipilih.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
        const programReportCharts = @json($chartData);
        const reportRupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
        if (window.Chart) {
            const assistanceCanvas = document.getElementById('program-assistance-chart');
            new Chart(assistanceCanvas, {
                type: 'doughnut',
                data: {
                    labels: programReportCharts.assistance.labels,
                    datasets: [{ data: programReportCharts.assistance.values, backgroundColor: ['#2563eb', '#10b981', '#f59e0b', '#a855f7'], borderColor: '#fff', borderWidth: 3 }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { callbacks: { label: (context) => `${context.label}: Rp ${reportRupiah.format(context.raw)}` } },
                    },
                },
            });

            const budgetCanvas = document.getElementById('program-budget-chart');
            new Chart(budgetCanvas, {
                type: 'bar',
                data: {
                    labels: programReportCharts.programs.labels,
                    datasets: [
                        { label: 'Anggaran rencana', data: programReportCharts.programs.planned, backgroundColor: '#93c5fd', borderRadius: 5 },
                        { label: 'Realisasi anggaran', data: programReportCharts.programs.realized, backgroundColor: '#1d4ed8', borderRadius: 5 },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    indexAxis: 'y',
                    scales: {
                        x: { beginAtZero: true, ticks: { callback: (value) => reportRupiah.format(value) } },
                        y: { ticks: { autoSkip: false } },
                    },
                    plugins: {
                        legend: { position: 'bottom' },
                        tooltip: { callbacks: { label: (context) => `${context.dataset.label}: ${reportRupiah.format(context.raw)}` } },
                    },
                },
            });
        }
    </script>
</x-layouts.admin>
