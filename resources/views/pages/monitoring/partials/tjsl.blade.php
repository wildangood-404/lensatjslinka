    @if($dashboardType === 'tjsl')
    <style>
        .monitoring-pillar-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-bottom:12px}
        .monitoring-pillar-link{display:block;border:1px solid #e5e7eb;border-left:5px solid #ad3032;border-radius:10px;background:#fff;padding:12px;color:#111827;text-decoration:none;box-shadow:0 2px 5px rgba(15,23,42,.08)}
        .monitoring-pillar-link:hover{box-shadow:0 6px 14px rgba(15,23,42,.14)}
        .monitoring-pillar-link strong,.monitoring-pillar-link span{display:block}
        .monitoring-pillar-link strong{font-size:13px}
        .monitoring-pillar-link span{margin-top:5px;color:#6b7280;font-size:10px}
        .monitoring-pillar-link b{display:block;margin-top:8px;font-size:13px}
        .monitoring-program-detail{margin:12px 0}
        @media(max-width:720px){.monitoring-pillar-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:480px){.monitoring-pillar-grid{grid-template-columns:1fr}}
        @media print{.monitoring-filter-form{display:none!important}.monitoring-pillar-link{break-inside:avoid;box-shadow:none}}
    </style>
    <section class="tjsl-report-section">
        <div class="container-site">
            <div class="tjsl-report-frame">
                <header class="report-header">
                    <img
                        src="{{ asset('images/logo/danantara.png') }}"
                        alt="Danantara Indonesia"
                        class="report-logo danantara"
                    >
                    <h2 class="report-title">
                        Realisasi Anggaran Program TJSL
                    </h2>
                    <img
                        src="{{ asset('images/logo/inka.png') }}"
                        alt="PT INKA"
                        class="report-logo inka"
                    >
                </header>

                <div class="report-subhead">
                    <span>Pembaruan terakhir: {{ $dashboardUpdatedAt ? $dashboardUpdatedAt->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y H.i').' WIB' : 'Belum tersedia' }}</span>
                    <button type="button" class="report-download monitoring-print-button print:hidden" onclick="window.print()">
                        Cetak
                    </button>
                </div>

                <form method="GET" action="{{ route('monitoring.tjsl') }}" class="report-filters monitoring-filter-form" aria-label="Filter laporan TJSL">
                    <select class="report-filter" name="tahun" aria-label="Tahun">
                        @foreach($programYears as $year)
                            <option value="{{ $year }}" @selected((int) $monitoringFilters['tahun'] === (int) $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                    <select class="report-filter" name="bulan" aria-label="Periode bulan">
                        <option value="">Semua bulan</option>
                        @foreach($programMonths as $month => $label)
                            <option value="{{ $month }}" @selected((string) $monitoringFilters['bulan'] === (string) $month)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <select class="report-filter" name="tpb_dashboard_id" aria-label="TPB">
                        <option value="">Semua TPB</option>
                        @foreach($tpbDashboard as $tpb)
                            <option value="{{ $tpb->id }}" @selected((string) $monitoringFilters['tpb_dashboard_id'] === (string) $tpb->id)>{{ $tpb->nomor_tpb }} — {{ $tpb->nama_tpb }}</option>
                        @endforeach
                    </select>
                    <select class="report-filter" name="is_program_prioritas" aria-label="Program prioritas">
                        <option value="">Semua program</option>
                        <option value="1" @selected((string) $monitoringFilters['is_program_prioritas'] === '1')>Prioritas</option>
                        <option value="0" @selected((string) $monitoringFilters['is_program_prioritas'] === '0')>Non-prioritas</option>
                    </select>
                    <button class="report-filter" type="submit">Terapkan Filter</button>
                </form>

                <div class="monitoring-pillar-grid" aria-label="Realisasi per pilar">
                    @foreach($perPilar as $item)
                        <a class="monitoring-pillar-link" style="border-left-color:{{ $item->pillar?->color_hex ?: '#ad3032' }}" href="{{ route('monitoring.tjsl', array_merge($monitoringFilters, ['pillar_id' => $item->pillar_id])) }}">
                            <strong>{{ $item->pillar?->name }}</strong>
                            <span>{{ number_format($item->total, 0, ',', '.') }} program · Klik untuk rincian</span>
                            <b>Realisasi Program {{ $formatRupiah($item->program_realized_total) }}</b>
                            <span>Realisasi (Dana TJSL) {{ $formatRupiah($item->cash_real) }} · Realisasi (Valuasi) {{ $formatRupiah($item->valuation_total) }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="report-grid">
                    <div class="report-summary">
                        <article class="report-total-card">
                            <span>Pagu RKA TPB</span>
                            <strong>{{ $formatRupiah($rkaBudget) }}</strong>
                        </article>
                        <article class="report-total-card">
                            <span>Realisasi RKA TPB</span>
                            <strong>{{ $formatRupiah($rkaRealized) }}</strong>
                        </article>
                        <article class="report-total-card">
                            <span>Realisasi (Dana TJSL)</span>
                            <strong>{{ $formatRupiah($totalCashReal) }}</strong>
                        </article>
                        <article class="report-total-card">
                            <span>Realisasi (Valuasi)</span>
                            <strong>{{ $formatRupiah($totalValuation) }}</strong>
                        </article>
                        <article class="report-total-card">
                            <span>Sisa Dana RKA</span>
                            <strong>{{ $formatRupiah($remainingBudget) }}</strong>
                        </article>
                    </div>

                    <article class="report-card report-gauge-card">
                        <h3 class="report-card-title">Progres Penyerapan (%)</h3>
                        <div class="report-gauge">
                            <svg viewBox="0 0 200 110" aria-hidden="true">
                                <path
                                    d="M20 100 A80 80 0 0 1 180 100"
                                    fill="none"
                                    stroke="#f8dada"
                                    stroke-width="28"
                                    pathLength="100"
                                />
                                <path
                                    d="M20 100 A80 80 0 0 1 180 100"
                                    fill="none"
                                    stroke="#ad3032"
                                    stroke-width="28"
                                    pathLength="100"
                                    @style(['stroke-dasharray:'.$penyerapan.' 100'])
                                />
                            </svg>
                            <div class="report-gauge-center">
                                <span>Penyerapan (%)</span>
                                <strong>{{ number_format($penyerapan, 1, ',', '.') }}%</strong>
                            </div>
                        </div>
                        <div class="report-gauge-scale"><span>0%</span><span>100%</span></div>
                    </article>

                    <article class="report-card report-pillar-card">
                        <h3 class="report-card-title">Rencana dan Realisasi Anggaran per Pilar</h3>
                        <div class="report-chart">
                            <canvas
                                id="per-pilar-chart"
                                aria-label="Grafik rencana dan realisasi anggaran per pilar"
                            ></canvas>
                        </div>
                    </article>

                    <article class="report-card report-tpb-card">
                        <h3 class="report-card-title">
                            Rencana dan Realisasi Anggaran per Tujuan Pembangunan Berkelanjutan (TPB)
                        </h3>
                        <div class="report-chart">
                            <canvas id="tpb-chart" aria-label="Grafik rencana dan realisasi per TPB"></canvas>
                        </div>
                    </article>

                    <article class="report-card report-priority-card">
                        <h3 class="report-card-title">Realisasi Anggaran untuk Bidang Prioritas</h3>
                        <div class="report-chart">
                            <canvas
                                id="priority-chart"
                                aria-label="Grafik persentase penyerapan anggaran bidang prioritas"
                            ></canvas>
                        </div>
                    </article>

                    <article class="report-card report-regions-card">
                        <h3 class="report-card-title">Realisasi Anggaran per Wilayah</h3>
                        <div class="report-regions-content">
                            <div class="region-chart">
                                <canvas
                                    id="region-chart"
                                    aria-label="Grafik realisasi anggaran berdasarkan wilayah"
                                ></canvas>
                            </div>

                            <div
                                id="peta-wilayah"
                                class="region-map"
                                aria-label="Peta realisasi anggaran berdasarkan wilayah"
                            ></div>
                        </div>
                    </article>
                </div>
                @if($selectedPillar)
                    @php
                        $selectedPillarModel = $perPilar->firstWhere('pillar_id', $selectedPillar)?->pillar;
                    @endphp
                    <section class="report-card monitoring-program-detail">
                        <h3 class="report-card-title">Rincian Program — {{ $selectedPillarModel?->name }}</h3>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead><tr><th>Nama Program</th><th>Tanggal</th><th>Prioritas</th><th>Realisasi (Dana TJSL)</th><th>Realisasi (Valuasi)</th><th>Total Realisasi</th></tr></thead>
                                <tbody>
                                    @forelse($pillarDetails as $row)
                                        <tr>
                                            <td>{{ $row['program']->nama_program }}</td>
                                            <td>{{ $row['date'] }}</td>
                                            <td>{{ $row['program']->is_program_prioritas ? 'Prioritas' : 'Non-prioritas' }}</td>
                                            <td>{{ $formatRupiah($row['realization']['cash_real']) }}</td>
                                            <td>{{ $formatRupiah($row['realization']['valuation_total']) }}</td>
                                            <td>{{ $formatRupiah($row['realization']['total_realization']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td class="report-empty" colspan="6">Belum ada program pada pilar dan filter yang dipilih.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endif
            </div>
        </div>
    </section>
    @endif
