@php
    $isSuperAdminView = request()->routeIs('superadmin.*');
    $reportRouteName = $isSuperAdminView
        ? 'superadmin.umkm-binaan-bri.report-outstanding'
        : 'pumk-admin.umkm-binaan-bri.report-outstanding';
    $qualityExportRouteName = $isSuperAdminView
        ? 'superadmin.umkm-binaan-bri.report-outstanding.quality-export'
        : 'pumk-admin.umkm-binaan-bri.report-outstanding.quality-export';
    $qualityPrintUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'print',
        'bulan' => $selectedMonth,
        'tahun' => $selectedYear,
    ]);
    $qualityPdfUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'pdf',
        'bulan' => $selectedMonth,
        'tahun' => $selectedYear,
    ]);
    $qualityExcelUrlTemplate = route($qualityExportRouteName, [
        'kategori' => '__QUALITY_CATEGORY__',
        'format' => 'excel',
        'bulan' => $selectedMonth,
        'tahun' => $selectedYear,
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
            'Lunas' => 'is-lunas',
        ];
    @endphp

    <style>
        .outstanding-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}
        .outstanding-header-logos{display:flex;justify-content:flex-end}
        .outstanding-filter{display:block;margin-bottom:20px;padding:16px}
        .outstanding-filter-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .outstanding-section{margin-top:24px;overflow:hidden}
        .outstanding-section h2{margin:0;padding:20px 22px 14px;font-size:20px;font-weight:700;color:#0f172a}
        .outstanding-section-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;padding:20px 22px 14px}
        .outstanding-section-heading h2{flex:1 1 220px;padding:0}
        .outstanding-print-button{flex:none}
        .outstanding-period{margin:0 0 12px;color:#64748b;font-size:12px}
        .outstanding-table-wrap{overflow-x:auto}
        .outstanding-table{width:100%;border-collapse:collapse;font-size:13px}
        .outstanding-table th,.outstanding-table td{border-right:1px solid #e2e8f0;border-bottom:1px solid #e2e8f0;padding:10px 16px}
        .outstanding-table tr>:first-child{border-left:1px solid #e2e8f0}
        .outstanding-table thead tr:first-child>th{border-top:1px solid #e2e8f0}
        .outstanding-table thead th{border-bottom:2px solid #cbd5e1;background:#eff6ff;color:#0f172a;text-align:center;vertical-align:middle;font-weight:700}
        .outstanding-table tbody td{color:#334155}
        .outstanding-table tbody tr:nth-child(odd){background:#fff}
        .outstanding-table tbody tr:nth-child(even){background:rgba(248,250,252,.7)}
        .outstanding-table tbody tr:hover{background:rgba(239,246,255,.6)}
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
        .quality-modal-download-trigger{gap:6px;cursor:pointer}
        .quality-modal-download-trigger svg{width:16px;height:16px}
        .quality-modal-download-menu{position:absolute;top:calc(100% + 8px);right:0;z-index:50;min-width:170px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;padding:6px;box-shadow:0 12px 30px rgba(15,23,42,.18)}
        .quality-modal-download-menu[hidden]{display:none}
        .quality-modal-download-menu a{display:block;border-radius:7px;padding:9px 10px;color:#334155;font-size:13px;font-weight:600;text-decoration:none;white-space:nowrap}
        .quality-modal-download-menu a:hover{background:#f1f5f9}
        .quality-modal-search{padding:0 24px 14px}
        .quality-modal-search label{display:block;margin-bottom:6px;color:#334155;font-size:12px;font-weight:600}
        .quality-modal-search-results{margin:6px 0 0;color:#64748b;font-size:12px}
        .quality-modal-table-scroll{flex:1 1 auto;min-height:0;max-height:60vh;overflow:auto;border-top:1px solid #e2e8f0}
        .quality-modal-table{min-width:1100px;border-collapse:separate;border-spacing:0}
        .quality-modal-table thead th{position:sticky;top:0;z-index:2}
        .quality-modal-footer{display:flex;justify-content:flex-end;padding:14px 24px;border-top:1px solid #e2e8f0}
        @media(max-width:639px){.quality-modal-header{padding:16px}.quality-modal-summary{grid-template-columns:1fr;padding:0 16px 14px}.quality-modal-footer{padding:12px 16px}}
        @media(max-width:700px){.outstanding-heading{flex-direction:column}.outstanding-header-logos{align-self:flex-end}.outstanding-filter-grid{grid-template-columns:1fr}}
        @media print{@page{size:landscape;margin:10mm}.admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.outstanding-print-button,.outstanding-filter{display:none!important}.admin-main{margin:0!important;padding:0!important}.admin-shell{background:#fff}.pumk-page{max-width:none}.outstanding-section{break-inside:auto;box-shadow:none}.outstanding-table-wrap{overflow:visible!important}.outstanding-table{min-width:0!important;font-size:9px}.outstanding-table th,.outstanding-table td{padding:4px 6px}.outstanding-table thead{display:table-header-group}.outstanding-table tr{break-inside:avoid}.outstanding-table th,.outstanding-table tfoot td{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
    </style>

    <div class="pumk-page">
        <div class="outstanding-heading">
            <div>
                <h1 class="pumk-page-title">{{ $pageTitle }}</h1>
                <p class="pumk-page-subtitle">Rekapitulasi penyaluran dan outstanding berdasarkan unit kerja, Kantor Cabang, sektor, dan kualitas piutang.</p>
            </div>
            <div class="outstanding-header-logos">
                @include('pumk-admin.partials.partner-logos', ['showBri' => true])
            </div>
        </div>

        <form method="GET" action="{{ route($reportRouteName) }}" class="pumk-card outstanding-filter">
            <div class="outstanding-filter-grid">
                <div class="pumk-field">
                    <label for="bulan">Bulan laporan</label>
                    <select id="bulan" name="bulan" class="pumk-select" required>
                        @foreach($months as $month => $label)
                            <option value="{{ $month }}" @selected($selectedMonth === $month)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="pumk-field">
                    <label for="tahun">Tahun laporan</label>
                    <select id="tahun" name="tahun" class="pumk-select" required>
                        @foreach($years as $year)
                            <option value="{{ $year }}" @selected($selectedYear === $year)>{{ $year }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px">
                <button type="submit" class="pumk-primary-button">Tampilkan</button>
                <a href="{{ route($reportRouteName) }}" class="pumk-secondary-button">Periode terbaru</a>
            </div>
        </form>

        <p class="outstanding-period">Periode laporan: <strong>{{ $months[$selectedMonth] }} {{ $selectedYear }}</strong></p>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-quality-title">
            <h2 id="outstanding-quality-title">Rekapitulasi Kualitas Piutang</h2>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Kategori Kualitas Piutang</th>
                        <th>Jumlah UMKM</th>
                        <th>Nilai Realisasi (Penyaluran)</th>
                        <th>Outstanding / Piutang</th>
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
                            data-quality-realization="{{ $formatRupiah($row['realization']) }}"
                            data-quality-outstanding="{{ $formatRupiah($row['outstanding']) }}"
                            title="Klik untuk melihat daftar mitra"
                            tabindex="0">
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">
                                <button type="button"
                                    class="quality-badge {{ $qualityClasses[$row['label']] }} quality-trigger-button"
                                    data-quality-trigger
                                    aria-haspopup="dialog"
                                    aria-controls="quality-partners-dialog"
                                    title="Klik untuk melihat daftar mitra">{{ $row['label'] }}</button>
                            </td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['realization']) }}</td>
                            <td class="number">{{ $formatRupiah($row['outstanding']) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2" class="text-left">Total</td>
                        <td class="number">{{ number_format($qualityTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($qualityTotal['realization']) }}</td>
                        <td class="number">{{ $formatRupiah($qualityTotal['outstanding']) }}</td>
                    </tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <section class="pumk-card outstanding-section" aria-labelledby="outstanding-region-title">
            <div class="outstanding-section-heading">
                <h2 id="outstanding-region-title">Rekapitulasi Outstanding Berdasarkan Unit &amp; KC BRI</h2>
                <button type="button" class="pumk-primary-button outstanding-print-button print:hidden" onclick="window.print()">Cetak</button>
            </div>
            <div class="outstanding-table-wrap">
                <table class="outstanding-table">
                    <thead>
                    <tr>
                        <th>No</th>
                        <th>Unit BRI</th>
                        <th>KC BRI</th>
                        <th>Jumlah UMKM</th>
                        <th>Nilai Realisasi (Penyaluran)</th>
                        <th>Outstanding / Piutang</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($regionRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">{{ $row['label'] }}</td>
                            <td class="text-left">{{ $row['kc_label'] }}</td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['realization']) }}</td>
                            <td class="number">{{ $formatRupiah($row['outstanding']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="6">Belum ada data snapshot pada periode ini.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="3" class="text-left">Total</td>
                        <td class="number">{{ number_format($regionTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['realization']) }}</td>
                        <td class="number">{{ $formatRupiah($regionTotal['outstanding']) }}</td>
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
                        <th>No</th>
                        <th>Sektor Usaha</th>
                        <th>Jumlah UMKM</th>
                        <th>Nilai Realisasi (Penyaluran)</th>
                        <th>Outstanding / Piutang</th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse($sectorRows as $row)
                        <tr>
                            <td class="center">{{ $loop->iteration }}</td>
                            <td class="text-left">{{ $row['label'] }}</td>
                            <td class="number">{{ number_format($row['mitra_count'], 0, ',', '.') }}</td>
                            <td class="number">{{ $formatRupiah($row['realization']) }}</td>
                            <td class="number">{{ $formatRupiah($row['outstanding']) }}</td>
                        </tr>
                    @empty
                        <tr><td class="empty-row" colspan="5">Belum ada data snapshot pada periode ini.</td></tr>
                    @endforelse
                    </tbody>
                    <tfoot>
                    <tr>
                        <td colspan="2" class="text-left">Total</td>
                        <td class="number">{{ number_format($sectorTotal['mitra_count'], 0, ',', '.') }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['realization']) }}</td>
                        <td class="number">{{ $formatRupiah($sectorTotal['outstanding']) }}</td>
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
                        <td class="text-left">{{ $partner['unit_bri'] }}</td>
                        <td class="text-left">{{ $partner['kc_bri'] }}</td>
                        <td class="text-left">{{ $partner['sektor_usaha'] }}</td>
                        <td class="number">{{ $formatRupiah($partner['nilai_realisasi']) }}</td>
                        <td class="number">{{ $formatRupiah($partner['outstanding']) }}</td>
                        <td class="center">
                            @if($partner['profile_url'])
                                <a href="{{ $partner['profile_url'] }}" class="pumk-table-action is-primary">Profil</a>
                            @else
                                —
                            @endif
                        </td>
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
                    <div class="quality-modal-summary-item"><span>Jumlah UMKM</span><strong id="quality-modal-count">0</strong></div>
                    <div class="quality-modal-summary-item"><span>Nilai Realisasi (Penyaluran)</span><strong id="quality-modal-realization">Rp 0</strong></div>
                    <div class="quality-modal-summary-item"><span>Outstanding / Piutang</span><strong id="quality-modal-outstanding">Rp 0</strong></div>
                </div>
                <div class="quality-modal-search">
                    <label for="quality-modal-search">Cari Nama UMKM / Mitra, Unit BRI, atau KC BRI</label>
                    <input id="quality-modal-search" type="search" class="pumk-input" autocomplete="off" aria-describedby="quality-modal-search-results" placeholder="Ketik nama mitra, Unit BRI, atau KC BRI">
                    <p id="quality-modal-search-results" class="quality-modal-search-results" role="status" aria-live="polite">Menampilkan 0 dari 0 mitra</p>
                </div>
                <div class="quality-modal-table-scroll">
                    <table class="outstanding-table quality-modal-table">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama UMKM / Mitra</th>
                            <th>Unit BRI</th>
                            <th>KC BRI</th>
                            <th>Sektor Usaha</th>
                            <th>Nilai Realisasi (Rp)</th>
                            <th>Outstanding / Piutang (Rp)</th>
                            <th>Aksi</th>
                        </tr>
                        </thead>
                        <tbody id="quality-modal-partners">
                            <tr><td class="empty-row" colspan="8">Pilih kategori untuk melihat mitra.</td></tr>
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
                var realization = document.getElementById('quality-modal-realization');
                var outstanding = document.getElementById('quality-modal-outstanding');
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

                function updatePartnerSearch() {
                    var query = searchInput.value.trim().toLocaleLowerCase();
                    var rows = Array.prototype.slice.call(partnerRows.querySelectorAll('[data-quality-partner-row]'));
                    var visibleCount = 0;

                    rows.forEach(function (row) {
                        var name = row.cells[1].textContent || '';
                        var unit = row.cells[2].textContent || '';
                        var kc = row.cells[3].textContent || '';
                        var matches = (name + ' ' + unit + ' ' + kc).toLocaleLowerCase().includes(query);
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

                function openQualityDialog(row) {
                    var template = document.getElementById('quality-partners-' + row.dataset.qualityCategory);
                    if (!template) {
                        return;
                    }

                    lastTrigger = row.querySelector('[data-quality-trigger]') || row;
                    document.getElementById('quality-modal-title').textContent = 'Daftar mitra - ' + row.dataset.qualityLabel;
                    categoryBadge.textContent = row.dataset.qualityLabel;
                    categoryBadge.className = 'quality-badge ' + row.dataset.qualityClass;
                    count.textContent = row.dataset.qualityCount;
                    realization.textContent = row.dataset.qualityRealization;
                    outstanding.textContent = row.dataset.qualityOutstanding;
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
                    emptyCell.colSpan = 8;
                    emptyCell.textContent = 'Belum ada mitra pada kategori ini.';
                    emptyRow.appendChild(emptyCell);
                    content.appendChild(emptyRow);
                    partnerRows.replaceChildren(content);

                    if (template.content.childElementCount > 0) {
                        emptyRow.hidden = true;
                    }
                    searchInput.value = '';
                    updatePartnerSearch();
                    dialog.showModal();
                    searchInput.focus();
                }

                document.querySelectorAll('[data-quality-open]').forEach(function (row) {
                    row.addEventListener('click', function () {
                        openQualityDialog(row);
                    });
                    row.addEventListener('keydown', function (event) {
                        if (event.key === 'Enter' || event.key === ' ') {
                            event.preventDefault();
                            openQualityDialog(row);
                        }
                    });
                });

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
    </div>
</x-layouts.admin>
