@php
    $isSuperAdminView = request()->routeIs('superadmin.*');
    $qualityExportRouteName = $isSuperAdminView
        ? 'superadmin.umkm-binaan.report-outstanding.quality-export'
        : 'pumk-admin.umkm-binaan.report-outstanding.quality-export';
    $mitraListRouteName = $isSuperAdminView
        ? 'superadmin.umkm-binaan.index'
        : 'pumk-admin.umkm-binaan.index';
    $sectionExportRouteName = $isSuperAdminView
        ? 'superadmin.umkm-binaan.report-outstanding.export'
        : 'pumk-admin.umkm-binaan.report-outstanding.export';
    $qualityPrintUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'print',
    ]);
    $qualityPdfUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'pdf',
    ]);
    $qualityExcelUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'excel',
    ]);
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
            'Lunas' => 'is-lunas',
        ];
    @endphp

    <style>
        .outstanding-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}
        .outstanding-header-logos{display:flex;justify-content:flex-end}
        .outstanding-section{margin-top:24px;overflow:hidden}
        .outstanding-kpis{display:grid;grid-template-columns:minmax(0,1fr);gap:16px}
        .outstanding-kpi{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:17px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .outstanding-kpi span{display:block;color:#64748b;font-size:12px;font-weight:600}
        .outstanding-kpi small{display:block;margin-top:5px;color:#94a3b8;font-size:11px;font-weight:500}
        .outstanding-kpi strong{display:block;margin-top:8px;color:#0f172a;font-size:24px;font-weight:800;font-variant-numeric:tabular-nums}
        .outstanding-kpi-link{text-decoration:none;color:inherit;transition:border-color .15s ease,box-shadow .15s ease,transform .15s ease}
        .outstanding-kpi-link:hover{border-color:#93c5fd;box-shadow:0 8px 18px rgba(37,99,235,.12);transform:translateY(-1px)}
        .outstanding-kpi-link:focus-visible{outline:3px solid #bfdbfe;outline-offset:2px}
        .outstanding-section h2{margin:0;padding:20px 22px 14px;font-size:20px;font-weight:700;color:#0f172a}
        .outstanding-section-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:20px 22px 14px}
        .outstanding-section-heading h2{flex:1 1 220px;padding:0}
        .outstanding-print-button{flex:none}
        .outstanding-table-wrap{overflow-x:auto}
        .outstanding-partner-table-wrap{max-height:520px;overflow:auto}
        .outstanding-table{width:100%;border-collapse:collapse;font-size:13px}
        .outstanding-partner-table{border-collapse:separate;border-spacing:0}
        .outstanding-table th,.outstanding-table td{border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;padding:10px 16px}
        .outstanding-table tr>:first-child{border-left:1px solid #e2e8f0}
        .outstanding-table thead tr:first-child>th{border-top:1px solid #e2e8f0}
        .outstanding-table thead th{border-bottom:2px solid #cbd5e1;background:#eff6ff;color:#0f172a;text-align:center;vertical-align:middle;font-weight:700}
        .outstanding-table thead tr:nth-child(2) th{background:#f1f5f9}
        .outstanding-table thead tr.region-subheader th.region-subheader-active{background:#dcfce7!important;color:#052e16!important;border-bottom:2px solid #94a3b8;border-right:2px solid #86efac}
        .outstanding-table thead tr.region-subheader th.region-subheader-problem{background:#ffe4e6!important;color:#4c0519!important;border-bottom:2px solid #94a3b8;border-right:2px solid #fca5a5}
        .outstanding-table thead tr.region-subheader th.region-subheader-lunas{background:#e0f2fe!important;color:#082f49!important;border-bottom:2px solid #94a3b8;border-right:2px solid #93c5fd}
        .outstanding-table thead tr.region-subheader th.region-subheader-active-last{border-right:2px solid #86efac}
        .outstanding-table thead tr.sector-subheader th.sector-subheader-active{background:#dcfce7!important;color:#052e16!important;border-bottom:2px solid #94a3b8;border-right:2px solid #86efac}
        .outstanding-table thead tr.sector-subheader th.sector-subheader-problem{background:#ffe4e6!important;color:#4c0519!important;border-bottom:2px solid #94a3b8;border-right:2px solid #fca5a5}
        .outstanding-table thead tr.sector-subheader th.sector-subheader-lunas{background:#e0f2fe!important;color:#082f49!important;border-bottom:2px solid #94a3b8;border-right:2px solid #93c5fd}
        .outstanding-table thead .outstanding-group-heading{border-bottom:2px solid #94a3b8;background:#dbeafe}
        .outstanding-table thead .outstanding-active-group{background:#dcfce7;border-right:2px solid #86efac}
        .outstanding-table thead .outstanding-problem-group{background:#fee2e2;border-right:2px solid #fca5a5}
        .outstanding-table thead .outstanding-lunas-group{background:#dbeafe;border-right:2px solid #93c5fd}
        .outstanding-table thead .outstanding-reschedule-group{background:#dbeafe;border-right:2px solid #93c5fd}
        .outstanding-table thead .outstanding-group-divider{border-right:2px solid #94a3b8}
        .outstanding-table tbody td{color:#334155}
        .outstanding-table tbody tr:nth-child(odd){background:#fff}
        .outstanding-table tbody tr:nth-child(even){background:rgba(248,250,252,.7)}
        .outstanding-table tbody tr:hover{filter:brightness(.985)}
        .outstanding-table tbody tr.region-group-row td.region-active-group{background:rgba(236,253,245,.45)}
        .outstanding-table tbody tr.region-group-row:nth-child(even) td.region-active-group{background:rgba(236,253,245,.75)}
        .outstanding-table tbody tr.region-group-row td.region-problem-group{background:rgba(255,241,242,.45)}
        .outstanding-table tbody tr.region-group-row:nth-child(even) td.region-problem-group{background:rgba(255,241,242,.75)}
        .outstanding-table tbody tr.region-group-row td.region-lunas-group{background:rgba(240,249,255,.45)}
        .outstanding-table tbody tr.region-group-row:nth-child(even) td.region-lunas-group{background:rgba(240,249,255,.75)}
        .outstanding-table tfoot tr.region-total-row td.region-active-group{background:rgba(209,250,229,.80);font-weight:700}
        .outstanding-table tfoot tr.region-total-row td.region-problem-group{background:rgba(255,228,230,.80);font-weight:700}
        .outstanding-table tfoot tr.region-total-row td.region-lunas-group{background:rgba(224,242,254,.80);font-weight:700}
        .outstanding-table td.region-active-group{border-right:2px solid #86efac}
        .outstanding-table td.region-problem-group{border-right:2px solid #fca5a5}
        .outstanding-table td.region-lunas-group{border-right:2px solid #93c5fd}
        .outstanding-table tbody tr.sector-group-row td.sector-active-group{background:rgba(236,253,245,.45)}
        .outstanding-table tbody tr.sector-group-row:nth-child(even) td.sector-active-group{background:rgba(236,253,245,.75)}
        .outstanding-table tbody tr.sector-group-row td.sector-problem-group{background:rgba(255,241,242,.45)}
        .outstanding-table tbody tr.sector-group-row:nth-child(even) td.sector-problem-group{background:rgba(255,241,242,.75)}
        .outstanding-table tbody tr.sector-group-row td.sector-lunas-group{background:rgba(240,249,255,.45)}
        .outstanding-table tbody tr.sector-group-row:nth-child(even) td.sector-lunas-group{background:rgba(240,249,255,.75)}
        .outstanding-table tfoot tr.sector-total-row td.sector-active-group{background:rgba(209,250,229,.80);font-weight:700}
        .outstanding-table tfoot tr.sector-total-row td.sector-problem-group{background:rgba(255,228,230,.80);font-weight:700}
        .outstanding-table tfoot tr.sector-total-row td.sector-lunas-group{background:rgba(224,242,254,.80);font-weight:700}
        .outstanding-table td.sector-active-group{border-right:2px solid #86efac}
        .outstanding-table td.sector-problem-group{border-right:2px solid #fca5a5}
        .outstanding-table td.sector-lunas-group{border-right:2px solid #93c5fd}
        .outstanding-partner-table thead th{position:sticky;top:0;z-index:10}
        .outstanding-table .text-left{text-align:left}
        .outstanding-table .number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .outstanding-table .center{text-align:center}
        .outstanding-table tfoot td{border-top:2px solid #cbd5e1;background:#f1f5f9;font-weight:600}
        .outstanding-table .empty-row{text-align:center;padding:22px;color:#64748b}
        .quality-badge{display:inline-flex;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700}
        .quality-badge.is-lancar{background:#dcfce7;color:#166534}
        .quality-badge.is-kurang-lancar{background:#fef9c3;color:#854d0e}
        .quality-badge.is-diragukan{background:#ffedd5;color:#9a3412}
        .quality-badge.is-macet{background:#fee2e2;color:#991b1b}
        .quality-badge.is-bermasalah{border:1px solid #7f1d1d;background:#7f1d1d;color:#fff}
        .quality-badge.is-lunas{background:#dbeafe;color:#1d4ed8}
        .quality-trigger-row{cursor:pointer;transition:background-color .15s ease}
        .outstanding-table tbody tr.quality-trigger-row:hover{background:#eff6ff}
        .quality-trigger-row:focus-within{outline:2px solid #2563eb;outline-offset:-2px}
        .quality-trigger-button{border:0;cursor:pointer;font-family:inherit}
        .quality-modal{width:min(1200px,calc(100vw - 24px));max-width:1200px;max-height:90vh;margin:auto;border:0;border-radius:16px;padding:0;overflow:hidden;background:#fff;box-shadow:0 24px 70px rgba(15,23,42,.3)}
        .quality-modal::backdrop{background:rgba(15,23,42,.58)}
        .quality-modal-panel{display:flex;max-height:90vh;flex-direction:column}
        .quality-modal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;padding:20px 24px 14px}
        .quality-modal-header-main{min-width:0}
        .quality-modal-title{margin:0;color:#0f172a;font-size:20px;font-weight:700}
        .quality-modal-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;padding:0 24px 18px}
        .quality-modal-summary-item{min-width:0;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;padding:12px}
        .quality-modal-summary-item span{display:block;color:#64748b;font-size:12px}
        .quality-modal-summary-item strong{display:block;margin-top:4px;color:#0f172a;font-size:16px;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .quality-modal-close{display:inline-flex;flex:none;align-items:center;justify-content:center;min-width:38px;min-height:38px;border:1px solid #cbd5e1;border-radius:9px;background:#fff;color:#334155;font-size:24px;line-height:1;cursor:pointer}
        .quality-modal-close:hover{background:#f1f5f9}
        .quality-modal-header-actions{display:flex;flex:none;align-items:center;gap:8px}
        .quality-modal-action{display:inline-flex;align-items:center;justify-content:center;min-height:38px;border:1px solid #1d4ed8;border-radius:9px;background:#1d4ed8;padding:8px 12px;color:#fff;font-size:13px;font-weight:700;text-decoration:none;white-space:nowrap}
        .quality-modal-action:hover{background:#1e40af}
        .quality-modal-download{position:relative;z-index:50}
        .quality-modal-download-trigger{display:inline-flex;align-items:center;gap:6px;cursor:pointer}
        .quality-modal-download-trigger svg{width:16px;height:16px}
        .quality-modal-download-menu{position:absolute;top:calc(100% + 8px);right:0;z-index:50;min-width:170px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;padding:6px;box-shadow:0 12px 30px rgba(15,23,42,.18)}
        .quality-modal-download-menu[hidden]{display:none}
        .quality-modal-download-menu a{display:block;border-radius:7px;padding:9px 10px;color:#334155;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap}
        .quality-modal-download-menu a:hover{background:#f1f5f9}
        .outstanding-section-actions{display:flex;flex:none;align-items:center;justify-content:flex-end;gap:8px}
        .outstanding-section-download{position:relative;z-index:50}
        .outstanding-section-download-trigger{display:inline-flex;align-items:center;gap:6px;cursor:pointer}
        .outstanding-section-download-trigger svg{width:16px;height:16px}
        .outstanding-section-download-menu{position:absolute;top:calc(100% + 8px);right:0;z-index:50;min-width:170px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;padding:6px;box-shadow:0 12px 30px rgba(15,23,42,.18)}
        .outstanding-section-download-menu[hidden]{display:none}
        .outstanding-section-download-menu a{display:block;border-radius:7px;padding:9px 10px;color:#334155;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap}
        .outstanding-section-download-menu a:hover{background:#f1f5f9}
        .quality-modal-search{padding:0 24px 14px}
        .quality-modal-search label{display:block;margin-bottom:6px;color:#334155;font-size:12px;font-weight:600}
        .quality-modal-search-results{margin:6px 0 0;color:#64748b;font-size:12px}
        .quality-modal-table-scroll{flex:1 1 auto;min-height:0;max-height:60vh;overflow:auto;border-top:1px solid #e2e8f0}
        .quality-modal-table{min-width:1100px;border-collapse:separate;border-spacing:0}
        .quality-modal-table thead th{position:sticky;top:0;z-index:2}
        .quality-modal-footer{display:flex;justify-content:flex-end;padding:14px 24px;border-top:1px solid #e2e8f0}
        @media(max-width:639px){.quality-modal-header{padding:16px}.quality-modal-summary{grid-template-columns:1fr;padding:0 16px 14px}.quality-modal-footer{padding:12px 16px}}
        .reschedule-badge{display:inline-flex;border-radius:999px;padding:4px 10px;font-size:12px;font-weight:700;white-space:nowrap}
        .reschedule-badge.is-normal{background:#f1f5f9;color:#475569}
        .reschedule-badge.is-reschedule-1{background:#dbeafe;color:#1d4ed8}
        .reschedule-badge.is-reschedule-2{background:#fef3c7;color:#92400e}
        .reschedule-badge.is-reschedule-3{background:#ffedd5;color:#c2410c}
        .reschedule-badge.is-reconditioning{background:#ede9fe;color:#5b21b6}
        .reschedule-total-row td{border-top:2px solid #cbd5e1;background:#f1f5f9;font-weight:600}
        .outstanding-note{margin-top:16px;color:#64748b;font-size:13px}
        @media(min-width:640px){.outstanding-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(min-width:1024px){.outstanding-kpis{grid-template-columns:repeat(4,minmax(0,1fr))}}
        @media(max-width:700px){.outstanding-heading{flex-direction:column}.outstanding-header-logos{align-self:flex-end}}
        @media print{@page{size:landscape;margin:10mm}.admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.outstanding-print-button{display:none!important}.admin-main{margin:0!important;padding:0!important}.admin-shell{background:#fff}.pumk-page{max-width:none}.outstanding-section{break-inside:auto;box-shadow:none}.outstanding-table-wrap,.outstanding-partner-table-wrap{max-height:none;overflow:visible!important}.outstanding-table{min-width:0!important;font-size:9px}.outstanding-table th,.outstanding-table td{padding:4px 6px}.outstanding-table thead{display:table-header-group}.outstanding-table tr{break-inside:avoid}.outstanding-table th,.outstanding-table tfoot td,.outstanding-table .reschedule-total-row td{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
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

        <section class="outstanding-kpis grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4" aria-label="Ringkasan mitra binaan">
            <article class="outstanding-kpi">
                <span>Jumlah Mitra Binaan</span>
                <strong>{{ number_format($jumlah_mitra_binaan, 0, ',', '.') }}</strong>
                <small>Total seluruh mitra tercatat</small>
            </article>
            <a class="outstanding-kpi outstanding-kpi-link"
                href="{{ route($mitraListRouteName, ['status' => 'aktif']) }}"
                aria-label="Buka daftar mitra aktif">
                <span>Jumlah Mitra Aktif</span>
                <strong>{{ number_format($jumlah_mitra_aktif, 0, ',', '.') }}</strong>
                <small>Belum lunas / kategori aktif</small>
            </a>
            <a class="outstanding-kpi outstanding-kpi-link"
                href="{{ route($mitraListRouteName, ['status' => 'semua', 'kolektibilitas' => 'lunas']) }}"
                aria-label="Buka daftar mitra lunas">
                <span>Jumlah Mitra Lunas</span>
                <strong>{{ number_format($jumlah_mitra_lunas, 0, ',', '.') }}</strong>
                <small>Berkategori Lunas</small>
            </a>
            <article class="outstanding-kpi">
                <span>Total Saldo Piutang</span>
                <strong>{{ $formatRupiah($total_saldo_piutang) }}</strong>
                <small>Termasuk pokok &amp; bunga</small>
                @if(bccomp($total_sisa_reschedule, $total_saldo_piutang, 2) !== 0)
                    <small>Selisih total sisa reschedule: {{ $formatRupiah(bcsub($total_sisa_reschedule, $total_saldo_piutang, 2)) }}</small>
                @endif
            </article>
        </section>

        <div class="flex justify-end items-center gap-2 mt-4 mb-2" data-all-report-actions>
            <a href="{{ route($sectionExportRouteName, ['section' => 'all', 'format' => 'print']) }}" target="_blank" rel="noopener" class="quality-modal-action">Cetak All Report</a>
            <div class="outstanding-section-download" data-section-download>
                <button type="button" class="quality-modal-action outstanding-section-download-trigger" data-section-download-trigger aria-haspopup="menu" aria-expanded="false">
                    Unduh
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                </button>
                <div class="outstanding-section-download-menu" data-section-download-menu role="menu" hidden>
                    <a href="{{ route($sectionExportRouteName, ['section' => 'all', 'format' => 'pdf']) }}" role="menuitem" data-section-download-close>Unduh PDF</a>
                    <a href="{{ route($sectionExportRouteName, ['section' => 'all', 'format' => 'excel']) }}" role="menuitem" data-section-download-close>Unduh Excel</a>
                </div>
            </div>
        </div>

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
                        @php($qualityCategory = str_replace(' ', '_', strtolower($row['label'])))
                        <tr class="quality-trigger-row cursor-pointer"
                            data-quality-open
                            data-quality-category="{{ $qualityCategory }}"
                            data-quality-label="{{ $row['label'] }}"
                            data-quality-class="{{ $qualityClasses[$row['label']] }}"
                            data-quality-count="{{ number_format($row['mitra_count'], 0, ',', '.') }}"
                            data-quality-principal="{{ $formatRupiah($row['principal']) }}"
                            data-quality-interest="{{ $formatRupiah($row['interest']) }}"
                            title="Klik untuk melihat daftar mitra">
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">
                                <button type="button" class="quality-badge {{ $qualityClasses[$row['label']] }} quality-trigger-button"
                                    data-quality-trigger
                                    aria-haspopup="dialog"
                                    aria-controls="quality-partners-dialog"
                                    title="Klik untuk melihat daftar mitra">{{ $row['label'] }}</button>
                            </td>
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
                        <td colspan="2" class="text-left">Total</td>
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

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-reschedule-summary-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-reschedule-summary-title">Rekapitulasi Reschedule UMKM</h2>
                <div class="outstanding-section-actions">
                    <a href="{{ route($sectionExportRouteName, ['section' => 'reschedule', 'format' => 'print']) }}" target="_blank" rel="noopener" class="quality-modal-action">Cetak Report</a>
                    <div class="outstanding-section-download" data-section-download>
                        <button type="button" class="quality-modal-action outstanding-section-download-trigger" data-section-download-trigger aria-haspopup="menu" aria-expanded="false">
                            Unduh
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </button>
                        <div class="outstanding-section-download-menu" data-section-download-menu role="menu" hidden>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'reschedule', 'format' => 'pdf']) }}" role="menuitem" data-section-download-close>Unduh PDF</a>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'reschedule', 'format' => 'excel']) }}" role="menuitem" data-section-download-close>Unduh Excel</a>
                        </div>
                    </div>
                </div>
            </div>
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
                            <td class="text-left">{{ $row['label'] }}</td>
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

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-region-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-region-title">Rekapitulasi Outstanding Berdasarkan Wilayah</h2>
                <div class="outstanding-section-actions">
                    <a href="{{ route($sectionExportRouteName, ['section' => 'wilayah', 'format' => 'print']) }}" target="_blank" rel="noopener" class="quality-modal-action">Cetak Report</a>
                    <div class="outstanding-section-download" data-section-download>
                        <button type="button" class="quality-modal-action outstanding-section-download-trigger" data-section-download-trigger aria-haspopup="menu" aria-expanded="false">
                            Unduh
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </button>
                        <div class="outstanding-section-download-menu" data-section-download-menu role="menu" hidden>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'wilayah', 'format' => 'pdf']) }}" role="menuitem" data-section-download-close>Unduh PDF</a>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'wilayah', 'format' => 'excel']) }}" role="menuitem" data-section-download-close>Unduh Excel</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Wilayah</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-active-group">Jumlah UMKM Binaan Aktif</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-problem-group">Bermasalah</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-lunas-group outstanding-group-divider">Jumlah UMKM Binaan Lunas</th>
                    </tr>
                    <tr class="region-subheader">
                        <th class="region-subheader-active">Jumlah UMKM Binaan</th>
                        <th class="region-subheader-active">Nilai Pokok Piutang (Rp)</th>
                        <th class="region-subheader-active region-subheader-active-last">Bunga (Rp)</th>
                        <th class="region-subheader-problem">Jumlah UMKM Binaan</th>
                        <th class="region-subheader-problem">Nilai Pokok Piutang (Rp)</th>
                        <th class="region-subheader-problem">Bunga (Rp)</th>
                        <th class="region-subheader-lunas">Jumlah UMKM Binaan</th>
                        <th class="region-subheader-lunas">Nilai Pokok Piutang (Rp)</th>
                        <th class="region-subheader-lunas">Bunga (Rp)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($regionRows as $row)
                        <tr class="region-group-row">
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">{{ $row['label'] }}</td>
                            <td class="number region-active-group">{{ number_format($row['active_count'], 0, ',', '.') }}</td>
                            <td class="number region-active-group">{{ $formatRupiah($row['active_principal']) }}</td>
                            <td class="number region-active-group">{{ $formatRupiah($row['active_interest']) }}</td>
                            <td class="number region-problem-group">{{ number_format($row['problem_count'], 0, ',', '.') }}</td>
                            <td class="number region-problem-group">{{ $formatRupiah($row['problem_principal']) }}</td>
                            <td class="number region-problem-group">{{ $formatRupiah($row['problem_interest']) }}</td>
                            <td class="number region-lunas-group">{{ number_format($row['lunas_count'], 0, ',', '.') }}</td>
                            <td class="number region-lunas-group">{{ $formatRupiah($row['lunas_principal']) }}</td>
                            <td class="number region-lunas-group">{{ $formatRupiah($row['lunas_interest']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="11">Belum ada data outstanding untuk ditampilkan.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr class="region-total-row">
                        <td colspan="2" class="text-left">Total</td>
                        <td class="number region-active-group">{{ number_format($regionTotal['active_count'], 0, ',', '.') }}</td>
                        <td class="number region-active-group">{{ $formatRupiah($regionTotal['active_principal']) }}</td>
                        <td class="number region-active-group">{{ $formatRupiah($regionTotal['active_interest']) }}</td>
                        <td class="number region-problem-group">{{ number_format($regionTotal['problem_count'], 0, ',', '.') }}</td>
                        <td class="number region-problem-group">{{ $formatRupiah($regionTotal['problem_principal']) }}</td>
                        <td class="number region-problem-group">{{ $formatRupiah($regionTotal['problem_interest']) }}</td>
                        <td class="number region-lunas-group">{{ number_format($regionTotal['lunas_count'], 0, ',', '.') }}</td>
                        <td class="number region-lunas-group">{{ $formatRupiah($regionTotal['lunas_principal']) }}</td>
                        <td class="number region-lunas-group">{{ $formatRupiah($regionTotal['lunas_interest']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-sector-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-sector-title">Rekapitulasi Outstanding Berdasarkan Sektor Usaha</h2>
                <div class="outstanding-section-actions">
                    <a href="{{ route($sectionExportRouteName, ['section' => 'sektor', 'format' => 'print']) }}" target="_blank" rel="noopener" class="quality-modal-action">Cetak Report</a>
                    <div class="outstanding-section-download" data-section-download>
                        <button type="button" class="quality-modal-action outstanding-section-download-trigger" data-section-download-trigger aria-haspopup="menu" aria-expanded="false">
                            Unduh
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </button>
                        <div class="outstanding-section-download-menu" data-section-download-menu role="menu" hidden>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'sektor', 'format' => 'pdf']) }}" role="menuitem" data-section-download-close>Unduh PDF</a>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'sektor', 'format' => 'excel']) }}" role="menuitem" data-section-download-close>Unduh Excel</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th rowspan="2">No</th>
                        <th rowspan="2">Sektor Usaha</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-active-group">Jumlah UMKM Binaan Aktif</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-problem-group">Bermasalah</th>
                        <th colspan="3" class="outstanding-group-heading outstanding-lunas-group outstanding-group-divider">Jumlah UMKM Binaan Lunas</th>
                    </tr>
                    <tr class="sector-subheader">
                        <th class="sector-subheader-active">Jumlah UMKM Binaan</th>
                        <th class="sector-subheader-active">Nilai Pokok Piutang (Rp)</th>
                        <th class="sector-subheader-active">Bunga (Rp)</th>
                        <th class="sector-subheader-problem">Jumlah UMKM Binaan</th>
                        <th class="sector-subheader-problem">Nilai Pokok Piutang (Rp)</th>
                        <th class="sector-subheader-problem">Bunga (Rp)</th>
                        <th class="sector-subheader-lunas">Jumlah UMKM Binaan</th>
                        <th class="sector-subheader-lunas">Nilai Pokok Piutang (Rp)</th>
                        <th class="sector-subheader-lunas">Bunga (Rp)</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($sectorRows as $row)
                        <tr class="sector-group-row">
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">{{ $row['label'] }}</td>
                            <td class="number sector-active-group">{{ number_format($row['active_count'], 0, ',', '.') }}</td>
                            <td class="number sector-active-group">{{ $formatRupiah($row['active_principal']) }}</td>
                            <td class="number sector-active-group">{{ $formatRupiah($row['active_interest']) }}</td>
                            <td class="number sector-problem-group">{{ number_format($row['problem_count'], 0, ',', '.') }}</td>
                            <td class="number sector-problem-group">{{ $formatRupiah($row['problem_principal']) }}</td>
                            <td class="number sector-problem-group">{{ $formatRupiah($row['problem_interest']) }}</td>
                            <td class="number sector-lunas-group">{{ number_format($row['lunas_count'], 0, ',', '.') }}</td>
                            <td class="number sector-lunas-group">{{ $formatRupiah($row['lunas_principal']) }}</td>
                            <td class="number sector-lunas-group">{{ $formatRupiah($row['lunas_interest']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="11">Belum ada data outstanding untuk ditampilkan.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr class="sector-total-row">
                        <td colspan="2" class="text-left">Total</td>
                        <td class="number sector-active-group">{{ number_format($sectorTotal['active_count'], 0, ',', '.') }}</td>
                        <td class="number sector-active-group">{{ $formatRupiah($sectorTotal['active_principal']) }}</td>
                        <td class="number sector-active-group">{{ $formatRupiah($sectorTotal['active_interest']) }}</td>
                        <td class="number sector-problem-group">{{ number_format($sectorTotal['problem_count'], 0, ',', '.') }}</td>
                        <td class="number sector-problem-group">{{ $formatRupiah($sectorTotal['problem_principal']) }}</td>
                        <td class="number sector-problem-group">{{ $formatRupiah($sectorTotal['problem_interest']) }}</td>
                        <td class="number sector-lunas-group">{{ number_format($sectorTotal['lunas_count'], 0, ',', '.') }}</td>
                        <td class="number sector-lunas-group">{{ $formatRupiah($sectorTotal['lunas_principal']) }}</td>
                        <td class="number sector-lunas-group">{{ $formatRupiah($sectorTotal['lunas_interest']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        @foreach($qualityPartnerGroups as $category => $partners)
            <template id="quality-partners-{{ $category }}">
                @foreach($partners as $partner)
                    <tr data-quality-partner-row>
                        <td class="center">{{ $loop->iteration }}</td>
                        <td class="text-left">{{ $partner['nama_mitra'] }}</td>
                        <td class="text-left">{{ $partner['wilayah'] }}</td>
                        <td class="text-left">{{ $partner['sektor_usaha'] }}</td>
                        <td class="center">{{ $partner['status_pinjaman'] }}</td>
                        <td class="center"><span class="reschedule-badge is-{{ str_replace('_', '-', strtolower(str_replace(' ', '_', $partner['status_reschedule']))) }}">{{ $partner['status_reschedule'] }}</span></td>
                        <td class="number">{{ $formatRupiah($partner['pokok_piutang']) }}</td>
                        <td class="number">{{ $formatRupiah($partner['bunga']) }}</td>
                        <td class="center"><a href="{{ $partner['profile_url'] }}" class="pumk-table-action is-primary">Profil</a></td>
                    </tr>
                @endforeach
            </template>
        @endforeach

        <dialog id="quality-partners-dialog" class="quality-modal" aria-modal="true" aria-labelledby="quality-modal-title">
            <div class="quality-modal-panel">
                <div class="quality-modal-header">
                    <div class="quality-modal-header-main">
                        <h3 id="quality-modal-title" class="quality-modal-title">Daftar mitra</h3>
                        <span id="quality-modal-category" class="quality-badge"></span>
                    </div>
                    <div class="quality-modal-header-actions">
                        <a id="quality-modal-print" href="#" target="_blank" rel="noopener" class="quality-modal-action">Cetak Report</a>
                        <div class="quality-modal-download" data-quality-download>
                            <button type="button" class="quality-modal-action quality-modal-download-trigger" data-quality-download-trigger aria-haspopup="menu" aria-expanded="false">
                                Unduh
                                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                            </button>
                            <div class="quality-modal-download-menu" data-quality-download-menu role="menu" hidden>
                                <a id="quality-modal-pdf" href="#" role="menuitem">Unduh PDF</a>
                                <a id="quality-modal-excel" href="#" role="menuitem">Unduh Excel</a>
                            </div>
                        </div>
                        <button type="button" class="quality-modal-close" data-quality-dialog-close aria-label="Tutup dialog">&times;</button>
                    </div>
                </div>
                <div class="quality-modal-summary">
                    <div class="quality-modal-summary-item"><span>Jumlah mitra</span><strong id="quality-modal-count">0</strong></div>
                    <div class="quality-modal-summary-item"><span>Nilai Pokok Piutang</span><strong id="quality-modal-principal">Rp 0</strong></div>
                    <div class="quality-modal-summary-item"><span>Bunga</span><strong id="quality-modal-interest">Rp 0</strong></div>
                </div>
                <div class="quality-modal-search">
                    <label for="quality-modal-search">Cari Nama UMKM / Mitra atau Wilayah</label>
                    <input id="quality-modal-search" type="search" class="pumk-input" autocomplete="off" aria-describedby="quality-modal-search-results" placeholder="Ketik nama mitra atau wilayah">
                    <p id="quality-modal-search-results" class="quality-modal-search-results" role="status" aria-live="polite">Menampilkan 0 dari 0 mitra</p>
                </div>
                <div class="quality-modal-table-scroll">
                    <table class="outstanding-table quality-modal-table">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama UMKM / Mitra</th>
                            <th>Wilayah</th>
                            <th>Sektor Usaha</th>
                            <th>Status Pinjaman</th>
                            <th>Status Reschedule</th>
                            <th>Pokok Piutang (Rp)</th>
                            <th>Bunga (Rp)</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody id="quality-modal-partners">
                        <tr><td class="empty-row" colspan="9">Pilih kategori untuk melihat mitra.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="quality-modal-footer">
                    <button type="button" class="pumk-secondary-button" data-quality-dialog-close>Tutup</button>
                </div>
            </div>
        </dialog>

        <script>
            (function () {
                var dialog = document.getElementById('quality-partners-dialog');
                var categoryBadge = document.getElementById('quality-modal-category');
                var count = document.getElementById('quality-modal-count');
                var principal = document.getElementById('quality-modal-principal');
                var interest = document.getElementById('quality-modal-interest');
                var partnerRows = document.getElementById('quality-modal-partners');
                var searchInput = document.getElementById('quality-modal-search');
                var searchResults = document.getElementById('quality-modal-search-results');
                var printLink = document.getElementById('quality-modal-print');
                var pdfLink = document.getElementById('quality-modal-pdf');
                var excelLink = document.getElementById('quality-modal-excel');
                var downloadTrigger = document.querySelector('[data-quality-download-trigger]');
                var downloadMenu = document.querySelector('[data-quality-download-menu]');
                var lastTrigger = null;
                var printUrlTemplate = @json($qualityPrintUrlTemplate);
                var pdfUrlTemplate = @json($qualityPdfUrlTemplate);
                var excelUrlTemplate = @json($qualityExcelUrlTemplate);

                if (!dialog || typeof dialog.showModal !== 'function') {
                    return;
                }

                function closeDownloadMenu() {
                    if (!downloadMenu || !downloadTrigger) {
                        return;
                    }
                    downloadMenu.hidden = true;
                    downloadTrigger.setAttribute('aria-expanded', 'false');
                }

                downloadTrigger.addEventListener('click', function (event) {
                    event.stopPropagation();
                    var willOpen = downloadMenu.hidden;
                    downloadMenu.hidden = !willOpen;
                    downloadTrigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                });

                [pdfLink, excelLink].forEach(function (link) {
                    link.addEventListener('click', closeDownloadMenu);
                });

                document.addEventListener('click', function (event) {
                    if (!event.target.closest('[data-quality-download]')) {
                        closeDownloadMenu();
                    }
                });

                document.querySelectorAll('[data-quality-open]').forEach(function (row) {
                    row.addEventListener('click', function () {
                        var template = document.getElementById('quality-partners-' + row.dataset.qualityCategory);
                        if (!template) {
                            return;
                        }

                        lastTrigger = row.querySelector('[data-quality-trigger]');
                        document.getElementById('quality-modal-title').textContent = 'Daftar mitra - ' + row.dataset.qualityLabel;
                        categoryBadge.textContent = row.dataset.qualityLabel;
                        categoryBadge.className = 'quality-badge ' + row.dataset.qualityClass;
                        count.textContent = row.dataset.qualityCount;
                        principal.textContent = row.dataset.qualityPrincipal;
                        interest.textContent = row.dataset.qualityInterest;
                        var category = row.dataset.qualityCategory;
                        printLink.href = printUrlTemplate.replace('__QUALITY_CATEGORY__', category);
                        pdfLink.href = pdfUrlTemplate.replace('__QUALITY_CATEGORY__', category);
                        excelLink.href = excelUrlTemplate.replace('__QUALITY_CATEGORY__', category);
                        closeDownloadMenu();

                        var content = template.content.cloneNode(true);
                        var emptyRow = document.createElement('tr');
                        var emptyCell = document.createElement('td');
                        emptyRow.setAttribute('data-quality-empty', '');
                        emptyCell.className = 'empty-row';
                        emptyCell.colSpan = 9;
                        emptyRow.appendChild(emptyCell);
                        content.appendChild(emptyRow);
                        partnerRows.replaceChildren(content);
                        searchInput.value = '';
                        updatePartnerSearch();
                        dialog.showModal();
                        searchInput.focus();
                    });
                });

                function updatePartnerSearch() {
                    var query = searchInput.value.trim().toLocaleLowerCase();
                    var rows = Array.prototype.slice.call(partnerRows.querySelectorAll('[data-quality-partner-row]'));
                    var visibleCount = 0;

                    rows.forEach(function (row) {
                        var name = row.cells[1].textContent || '';
                        var region = row.cells[2].textContent || '';
                        var matches = (name + ' ' + region).toLocaleLowerCase().includes(query);
                        row.hidden = !matches;
                        if (matches) {
                            visibleCount += 1;
                            row.cells[0].textContent = String(visibleCount);
                        }
                    });

                    var emptyRow = partnerRows.querySelector('[data-quality-empty]');
                    if (emptyRow) {
                        emptyRow.hidden = visibleCount > 0;
                        emptyRow.cells[0].textContent = rows.length === 0
                            ? 'Belum ada mitra pada kategori ini.'
                            : 'Tidak ada mitra yang cocok dengan pencarian.';
                    }
                    searchResults.textContent = 'Menampilkan ' + visibleCount + ' dari ' + rows.length + ' mitra';
                }

                searchInput.addEventListener('input', updatePartnerSearch);

                document.querySelectorAll('[data-quality-dialog-close]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        dialog.close();
                    });
                });

                dialog.addEventListener('click', function (event) {
                    if (event.target === dialog) {
                        dialog.close();
                    }
                });
                dialog.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        event.preventDefault();
                        closeDownloadMenu();
                        dialog.close();
                    }
                });
                dialog.addEventListener('close', function () {
                    closeDownloadMenu();
                    if (lastTrigger) {
                        lastTrigger.focus();
                        lastTrigger = null;
                    }
                });
            })();
        </script>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-reschedule-details-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-reschedule-details-title">Rincian Status Reschedule per Mitra</h2>
                <div class="outstanding-section-actions">
                    <a href="{{ route($sectionExportRouteName, ['section' => 'mitra-reschedule', 'format' => 'print']) }}" target="_blank" rel="noopener" class="quality-modal-action">Cetak Report</a>
                    <div class="outstanding-section-download" data-section-download>
                        <button type="button" class="quality-modal-action outstanding-section-download-trigger" data-section-download-trigger aria-haspopup="menu" aria-expanded="false">
                            Unduh
                            <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
                        </button>
                        <div class="outstanding-section-download-menu" data-section-download-menu role="menu" hidden>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'mitra-reschedule', 'format' => 'pdf']) }}" role="menuitem" data-section-download-close>Unduh PDF</a>
                            <a href="{{ route($sectionExportRouteName, ['section' => 'mitra-reschedule', 'format' => 'excel']) }}" role="menuitem" data-section-download-close>Unduh Excel</a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="outstanding-table-wrap outstanding-partner-table-wrap">
                <table class="outstanding-table outstanding-partner-table">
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
                            <td class="text-left">{{ $row['nama_mitra'] }}</td>
                            <td class="center">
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

        @if($unratedLoans > 0)
            <p class="outstanding-note">{{ number_format($unratedLoans, 0, ',', '.') }} pinjaman belum memiliki kualitas piutang yang dapat dinilai; saldo tetap disertakan pada rekap wilayah dan sektor.</p>
        @endif

        <script>
            (function () {
                var dropdowns = Array.prototype.slice.call(document.querySelectorAll('[data-section-download]'));

                function closeDropdown(dropdown) {
                    var trigger = dropdown.querySelector('[data-section-download-trigger]');
                    var menu = dropdown.querySelector('[data-section-download-menu]');
                    if (menu) {
                        menu.hidden = true;
                    }
                    if (trigger) {
                        trigger.setAttribute('aria-expanded', 'false');
                    }
                }

                function closeAllDropdowns() {
                    dropdowns.forEach(closeDropdown);
                }

                dropdowns.forEach(function (dropdown) {
                    var trigger = dropdown.querySelector('[data-section-download-trigger]');
                    var menu = dropdown.querySelector('[data-section-download-menu]');
                    if (!trigger || !menu) {
                        return;
                    }

                    trigger.addEventListener('click', function (event) {
                        event.stopPropagation();
                        var willOpen = menu.hidden;
                        closeAllDropdowns();
                        menu.hidden = !willOpen;
                        trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                    });

                    dropdown.querySelectorAll('[data-section-download-close]').forEach(function (link) {
                        link.addEventListener('click', function () {
                            closeDropdown(dropdown);
                        });
                    });
                });

                document.addEventListener('click', function (event) {
                    if (!event.target.closest('[data-section-download]')) {
                        closeAllDropdowns();
                    }
                });
                document.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape') {
                        closeAllDropdowns();
                    }
                });
            })();
        </script>
    </div>
</x-layouts.admin>
