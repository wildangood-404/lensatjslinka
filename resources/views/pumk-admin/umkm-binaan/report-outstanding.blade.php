@php
    $isSuperAdminView = request()->routeIs('superadmin.*');
@endphp
<x-layouts.admin :title="$pageTitle">
    @include('pumk-admin.partials.module-styles')
    @if($isSuperAdminView)
        @include('pumk-admin.partials.superadmin-readonly-styles')
    @endif
    @php
        $formatRupiah = static function (string $amount): string {
            $amount = (float) $amount;

            return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
        };
        $qualityClasses = [
            'Lancar' => 'is-lancar',
            'Kurang Lancar' => 'is-kurang-lancar',
            'Diragukan' => 'is-diragukan',
            'Macet' => 'is-macet',
            'Bermasalah' => 'is-bermasalah',
        ];
    @endphp

    <style>
        .outstanding-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}
        .outstanding-header-logos{display:flex;justify-content:flex-end}
        .outstanding-section{margin-top:24px;overflow:hidden}
        .outstanding-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .outstanding-kpi{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:17px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .outstanding-kpi span{display:block;color:#64748b;font-size:12px;font-weight:600}
        .outstanding-kpi strong{display:block;margin-top:8px;color:#0f172a;font-size:24px;font-weight:800}
        .outstanding-section h2{margin:0;padding:20px 22px 14px;font-size:20px;font-weight:700;color:#0f172a}
        .outstanding-section-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:20px 22px 14px}
        .outstanding-section-heading h2{flex:1 1 220px;padding:0}
        .outstanding-print-button{flex:none}
        .outstanding-table-wrap{overflow-x:auto}
        .outstanding-table{width:100%;border-collapse:collapse;font-size:13px}
        .outstanding-table th,.outstanding-table td{border:1px solid #e2e8f0;padding:10px 12px}
        .outstanding-table thead th{background:#f1f5f9;color:#334155;text-align:center;vertical-align:middle;font-weight:700}
        .outstanding-table tbody td{color:#334155}
        .outstanding-table .number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .outstanding-table .center{text-align:center}
        .outstanding-table tfoot td{border-top:2px solid #94a3b8;background:#f8fafc;font-weight:700}
        .outstanding-table .empty-row{text-align:center;padding:22px;color:#64748b}
        .quality-badge{display:inline-flex;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700}
        .quality-badge.is-lancar{background:#dcfce7;color:#166534}
        .quality-badge.is-kurang-lancar{background:#fef9c3;color:#854d0e}
        .quality-badge.is-diragukan{background:#ffedd5;color:#9a3412}
        .quality-badge.is-macet{background:#fee2e2;color:#991b1b}
        .quality-badge.is-bermasalah{border:1px solid #7f1d1d;background:#7f1d1d;color:#fff}
        .reschedule-badge{display:inline-flex;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700;white-space:nowrap}
        .reschedule-badge.is-normal{background:#f1f5f9;color:#475569}
        .reschedule-badge.is-reschedule-1{background:#dbeafe;color:#1d4ed8}
        .reschedule-badge.is-reschedule-2{background:#fef3c7;color:#92400e}
        .reschedule-badge.is-reschedule-3{background:#ffedd5;color:#c2410c}
        .reschedule-badge.is-reconditioning{background:#ede9fe;color:#5b21b6}
        .reschedule-total-row td{font-weight:800}
        .outstanding-note{margin-top:16px;color:#64748b;font-size:13px}
        @media(min-width:1024px){.outstanding-kpis{grid-template-columns:repeat(5,minmax(0,1fr))}}
        @media(max-width:700px){.outstanding-heading{flex-direction:column}.outstanding-header-logos{align-self:flex-end}}
        @media print{@page{size:landscape;margin:10mm}.admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.outstanding-print-button{display:none!important}.admin-main{margin:0!important;padding:0!important}.admin-shell{background:#fff}.pumk-page{max-width:none}.outstanding-section{break-inside:auto;box-shadow:none}.outstanding-table-wrap{overflow:visible!important}.outstanding-table{min-width:0!important;font-size:9px}.outstanding-table thead{display:table-header-group}.outstanding-table tr{break-inside:avoid}.outstanding-table th,.outstanding-table tfoot td{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>

    <div class="pumk-page">
        <div class="outstanding-heading">
            <div>
                <h1 class="pumk-page-title">{{ $pageTitle }}</h1>
                <p class="pumk-page-subtitle">Rekap saldo pokok dan bunga berdasarkan wilayah, sektor usaha, dan kualitas piutang.</p>
            </div>
            <div class="outstanding-header-logos">
                @include('pumk-admin.partials.partner-logos', ['showBri' => false])
            </div>
        </div>

        <section class="outstanding-kpis" aria-label="Ringkasan reschedule">
            @foreach([
                ['Normal', $rescheduleSummary['normal']],
                ['Reschedule 1', $rescheduleSummary['once']],
                ['Reschedule 2', $rescheduleSummary['twice']],
                ['Reschedule 3', $rescheduleSummary['three_or_more']],
                ['Reconditioning', $rescheduleSummary['reconditioning']],
            ] as [$label, $count])
                <article class="outstanding-kpi"><span>{{ $label }}</span><strong>{{ number_format($count, 0, ',', '.') }}</strong></article>
            @endforeach
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-reschedule-summary-title">
            <h2 id="outstanding-reschedule-summary-title">Rekapitulasi Reschedule UMKM</h2>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th>Kategori / Tahap Reschedule</th>
                        <th>Jumlah UMKM (Mitra)</th>
                        <th>Total Nilai Pinjaman / Realisasi</th>
                        <th>Total Sisa Outstanding / Piutang</th>
                        <th>Persentase UMKM</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($rescheduleRows as $row)
                        <tr @class(['reschedule-total-row' => $row['is_total']])>
                            <td>{{ $row['label'] }}</td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['loan_total']) }}</td>
                            <td class="number">{{ $formatRupiah($row['outstanding_total']) }}</td>
                            <td class="number">{{ number_format($row['percentage'], 1, ',', '.') }}%</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-reschedule-details-title">
            <h2 id="outstanding-reschedule-details-title">Rincian Status Reschedule per Mitra</h2>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama UMKM / Mitra</th>
                        <th>Status Reschedule</th>
                        <th>Total Nilai Pinjaman / Realisasi</th>
                        <th>Sisa Outstanding / Piutang</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($partnerRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>{{ $row['nama_mitra'] }}</td>
                            <td>
                                <span @class([
                                    'reschedule-badge',
                                    'is-'.$row['reschedule_status'],
                                ])>{{ $row['reschedule_label'] }}</span>
                            </td>
                            <td class="number">{{ $formatRupiah($row['loan_total']) }}</td>
                            <td class="number">{{ $formatRupiah($row['outstanding_total']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="5">Belum ada data mitra untuk ditampilkan.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-region-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-region-title">Rekapitulasi Outstanding Berdasarkan Wilayah</h2>
                <button type="button" class="pumk-primary-button outstanding-print-button print:hidden" onclick="window.print()">Cetak</button>
            </div>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Wilayah</th>
                        <th rowspan="2">Jumlah UMKM Binaan</th>
                        <th rowspan="2">Nilai Pokok Piutang (Rp)</th>
                        <th rowspan="2">Bunga (Rp)</th>
                        <th colspan="3">Bermasalah</th>
                        <th colspan="3">Reschedule (jumlah UMKM)</th>
                    </tr>
                    <tr>
                        <th>Jumlah UMKM Binaan</th>
                        <th>Nilai Pokok Piutang (Rp)</th>
                        <th>Bunga (Rp)</th>
                        <th>1x</th>
                        <th>2x</th>
                        <th>3x+</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($regionRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>{{ $row['label'] }}</td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['principal']) }}</td>
                            <td class="number">{{ $formatRupiah($row['interest']) }}</td>
                            <td class="number">{{ number_format($row['problem_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['problem_principal']) }}</td>
                            <td class="number">{{ $formatRupiah($row['problem_interest']) }}</td>
                            <td class="number">{{ $row['reschedule_once'] }}</td>
                            <td class="number">{{ $row['reschedule_twice'] }}</td>
                            <td class="number">{{ $row['reschedule_three_or_more'] }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="11">Belum ada data outstanding untuk ditampilkan.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="number">{{ number_format($regionTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['principal']) }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['interest']) }}</td>
                        <td class="number">{{ number_format($regionTotal['problem_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['problem_principal']) }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['problem_interest']) }}</td>
                        <td class="number">{{ $regionTotal['reschedule_once'] }}</td>
                        <td class="number">{{ $regionTotal['reschedule_twice'] }}</td>
                        <td class="number">{{ $regionTotal['reschedule_three_or_more'] }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-sector-title">
            <h2 id="outstanding-sector-title">Rekapitulasi Outstanding Berdasarkan Sektor Usaha</h2>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Sektor Usaha</th>
                        <th rowspan="2">Jumlah UMKM Binaan</th>
                        <th rowspan="2">Nilai Pokok Piutang (Rp)</th>
                        <th rowspan="2">Bunga (Rp)</th>
                        <th colspan="3">Bermasalah</th>
                        <th colspan="3">Reschedule (jumlah UMKM)</th>
                    </tr>
                    <tr>
                        <th>Jumlah UMKM Binaan</th>
                        <th>Nilai Pokok Piutang (Rp)</th>
                        <th>Bunga (Rp)</th>
                        <th>1x</th>
                        <th>2x</th>
                        <th>3x+</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($sectorRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td>{{ $row['label'] }}</td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['principal']) }}</td>
                            <td class="number">{{ $formatRupiah($row['interest']) }}</td>
                            <td class="number">{{ number_format($row['problem_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['problem_principal']) }}</td>
                            <td class="number">{{ $formatRupiah($row['problem_interest']) }}</td>
                            <td class="number">{{ $row['reschedule_once'] }}</td>
                            <td class="number">{{ $row['reschedule_twice'] }}</td>
                            <td class="number">{{ $row['reschedule_three_or_more'] }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="11">Belum ada data outstanding untuk ditampilkan.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="number">{{ number_format($sectorTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['principal']) }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['interest']) }}</td>
                        <td class="number">{{ number_format($sectorTotal['problem_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['problem_principal']) }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['problem_interest']) }}</td>
                        <td class="number">{{ $sectorTotal['reschedule_once'] }}</td>
                        <td class="number">{{ $sectorTotal['reschedule_twice'] }}</td>
                        <td class="number">{{ $sectorTotal['reschedule_three_or_more'] }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-quality-title">
            <h2 id="outstanding-quality-title">Rekapitulasi Kualitas Piutang</h2>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Kategori Kualitas Piutang</th>
                        <th>Jumlah UMKM Binaan</th>
                        <th>Nilai Pokok Piutang (Rp)</th>
                        <th>Bunga (Rp)</th>
                        <th>Reschedule 1x</th>
                        <th>Reschedule 2x</th>
                        <th>Reschedule 3x+</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($qualityRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td><span @class(['quality-badge', $qualityClasses[$row['label']]])>{{ $row['label'] }}</span></td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['principal']) }}</td>
                            <td class="number">{{ $formatRupiah($row['interest']) }}</td>
                            <td class="number">{{ $row['reschedule_once'] }}</td>
                            <td class="number">{{ $row['reschedule_twice'] }}</td>
                            <td class="number">{{ $row['reschedule_three_or_more'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2">Total</td>
                        <td class="number">{{ number_format($qualityTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($qualityTotal['principal']) }}</td>
                        <td class="number">{{ $formatRupiah($qualityTotal['interest']) }}</td>
                        <td class="number">{{ $qualityTotal['reschedule_once'] }}</td>
                        <td class="number">{{ $qualityTotal['reschedule_twice'] }}</td>
                        <td class="number">{{ $qualityTotal['reschedule_three_or_more'] }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        @if($unratedLoans > 0)
            <p class="outstanding-note">{{ number_format($unratedLoans, 0, ',', '.') }} pinjaman belum memiliki kualitas piutang yang dapat dinilai; saldo tetap disertakan pada rekap wilayah dan sektor.</p>
        @endif
    </div>
</x-layouts.admin>
