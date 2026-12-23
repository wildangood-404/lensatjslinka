<x-layouts.admin title="Report Program TJSL">
    @php
        $formatRupiah = static fn ($value): string => 'Rp '.number_format((float) $value, 0, ',', '.');
        $programTpbNumbers = static function (array $row) use ($tpbs): string {
            return collect($row['tpb_allocations'] ?? [])
                ->pluck('tpb_dashboard_id')
                ->unique()
                ->map(fn ($id) => $tpbs->firstWhere('id', (int) $id)?->nomor_tpb)
                ->filter()
                ->implode(', ');
        };
        $programLabel = static function (array $row) use ($programTpbNumbers): string {
            $name = $row['program']->nama_program;
            $tpbNumbers = $programTpbNumbers($row);

            return $name.($tpbNumbers !== '' ? ' [TPB '.$tpbNumbers.']' : '');
        };
        $comparisonChartData = static function ($rows, callable $label, callable $name, callable $tpb): array {
            return collect($rows)->map(fn (array $row): array => [
                'label' => $label($row),
                'name' => $name($row),
                'tpb' => $tpb($row),
                'planned' => (float) ($row['planned_budget'] ?? 0),
                'cash' => (float) ($row['cash_amount'] ?? $row['cash_total'] ?? 0),
                'valuation' => (float) ($row['valuation_amount'] ?? $row['valuation_total'] ?? 0),
                'realized' => (float) ($row['total_realization'] ?? 0),
            ])->sortByDesc(fn (array $row): float => max($row['planned'], $row['realized']))
                ->values()
                ->all();
        };
        $reportChartData = [
            'program' => $comparisonChartData(
                $programKerjaReportRows,
                fn (array $row): string => $row['program_kerja']->nama_program_kerja.' [TPB '.$row['program_kerja']->no_tpb.']',
                fn (array $row): string => $row['program_kerja']->nama_program_kerja,
                fn (array $row): string => (string) $row['program_kerja']->no_tpb,
            ),
            'tpb' => $tpbReportRows->map(fn (array $row): array => [
                'label' => trim($row['nomor'].' '.$row['name']),
                'name' => $row['name'],
                'tpb' => $row['nomor'],
                'planned' => (float) $row['planned_budget'],
                'cash' => (float) $row['cash_total'],
                'valuation' => (float) $row['valuation_total'],
                'realized' => (float) $row['total_realization'],
            ])->values()->all(),
            'year' => $yearReportRows->map(fn (array $row): array => [
                'label' => (string) $row['year'],
                'name' => (string) $row['year'],
                'tpb' => '',
                'planned' => (float) $row['planned_budget'],
                'cash' => (float) $row['cash_total'],
                'valuation' => (float) $row['valuation_total'],
                'realized' => (float) $row['total_realization'],
            ])->values()->all(),
            'month' => $monthlyReportRows->map(fn (array $row): array => [
                'label' => $row['name'],
                'name' => $row['name'],
                'tpb' => '',
                'planned' => (float) ($row['planned_budget'] ?? 0),
                'cash' => (float) $row['cash_total'],
                'valuation' => (float) $row['valuation_total'],
                'realized' => (float) $row['total_realization'],
            ])->values()->all(),
            'region' => $regionReportRows->map(fn (array $row): array => [
                'label' => $row['name'],
                'name' => $row['name'],
                'tpb' => '',
                'planned' => (float) ($row['planned_budget'] ?? 0),
                'cash' => (float) $row['cash_total'],
                'valuation' => (float) $row['valuation_total'],
                'realized' => (float) $row['total_realization'],
            ])->values()->all(),
            'strategy-csv' => $comparisonChartData($csvReportRows, $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'strategy-priority' => $comparisonChartData($priorityReportRows, $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'strategy-pendidikan' => $comparisonChartData($priorityAreaReports['pendidikan']['rows'], $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'strategy-lingkungan' => $comparisonChartData($priorityAreaReports['lingkungan']['rows'], $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'strategy-umk' => $comparisonChartData($priorityAreaReports['umk']['rows'], $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'strategy-non-priority' => $comparisonChartData($nonPriorityRows, $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
            'sroi' => $comparisonChartData($sroiReportRows, $programLabel, fn (array $row): string => $row['program']->nama_program, $programTpbNumbers),
        ];
        $reportChartDefinitions = [
            'program' => ['Perbandingan RKA vs Total Realisasi per Program Kerja', 'Program kerja dengan nilai pagu atau realisasi tertinggi pada filter aktif.'],
            'tpb' => ['Pagu RKA vs Realisasi per TPB', 'Perbandingan pagu dan total realisasi untuk setiap TPB.'],
            'year' => ['Tren Realisasi per Tahun', 'Total realisasi program pada setiap tahun yang tersedia.'],
            'month' => ['Tren Realisasi per Bulan', 'Total realisasi program dari Januari hingga Desember.'],
            'region' => ['Realisasi per Wilayah', 'Total realisasi program pada setiap wilayah yang tercatat.'],
            'strategy-csv' => ['Perbandingan RKA vs Total Realisasi', 'Program CSV pada filter aktif.'],
            'strategy-priority' => ['Perbandingan RKA vs Total Realisasi', 'Program prioritas pada filter aktif.'],
            'strategy-pendidikan' => ['Perbandingan RKA vs Total Realisasi', 'Program prioritas bidang pendidikan.'],
            'strategy-lingkungan' => ['Perbandingan RKA vs Total Realisasi', 'Program prioritas bidang lingkungan.'],
            'strategy-umk' => ['Perbandingan RKA vs Total Realisasi', 'Program prioritas pengembangan UMK.'],
            'strategy-non-priority' => ['Perbandingan RKA vs Total Realisasi', 'Program non-prioritas pada filter aktif.'],
            'sroi' => ['Perbandingan RKA vs Total Realisasi', 'Program unggulan/SROI pada filter aktif.'],
        ];
        $reportRouteName = request()->routeIs('superadmin.*') ? 'superadmin.report-program' : 'admin.report-program';
        $programDetailRouteName = request()->routeIs('superadmin.*') ? 'superadmin.programs.show' : 'admin.programs.show';
        $reportExportPrefix = request()->routeIs('superadmin.*') ? 'superadmin' : 'admin';
        $exportFilters = array_filter([
            'tahun' => $selectedYear,
            'bulan' => $selectedMonth,
            'pillar_id' => $selectedPillar,
            'status' => $selectedStatus,
            'tpb_dashboard_id' => $selectedTpb,
            'is_program_prioritas' => $selectedPriority,
        ], static fn ($value): bool => $value !== null && $value !== '');
        $reportExportUrl = static function (string $type, string $format, array $additionalFilters = []) use ($reportExportPrefix, $exportFilters): string {
            $filters = $exportFilters + $additionalFilters;
            if ($type === 'program') {
                return route($reportExportPrefix.'.report-program.export.'.$format, $filters);
            }

            return route($reportExportPrefix.'.report-program.export.type', ['type' => $type, 'format' => $format] + $filters);
        };
    @endphp

    <style>
        .program-report{max-width:1500px;margin:0 auto}
        [x-cloak]{display:none!important}
        .program-report-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:16px}
        .program-report-actions{display:flex;min-width:0;max-width:100%;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:10px}
        .program-report-button{display:inline-flex;min-height:42px;align-items:center;justify-content:center;border:1px solid #1d4ed8;border-radius:12px;background:#1d4ed8;padding:9px 16px;color:#fff;font-size:14px;font-weight:700;cursor:pointer}
        .program-report-button:hover{background:#1e40af}
        .program-report-export-actions{display:flex;flex-wrap:nowrap;align-items:center;justify-content:flex-end;gap:10px}
        .program-report-realization-filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px;margin:0}
        .program-report-realization-filter{display:grid;min-width:150px;gap:4px}
        .program-report-realization-filter span{color:#475569;font-size:10px;font-weight:700;line-height:1.3}
        .program-report-realization-filter select{min-height:40px;width:100%;border:1px solid #cbd5e1;border-radius:10px;background:#fff;padding:8px 30px 8px 10px;color:#334155;font:600 12px Poppins,sans-serif}
        .program-report-realization-reset{min-height:40px;border:1px solid #cbd5e1;border-radius:10px;background:#f8fafc;padding:8px 11px;color:#475569;font:600 11px Poppins,sans-serif;cursor:pointer}
        .program-report-realization-reset:hover{background:#f1f5f9}
        .program-report-download-pdf{border-color:#e11d48;background:#e11d48}
        .program-report-download-pdf:hover{background:#be123c}
        .program-report-download-excel{border-color:#059669;background:#059669}
        .program-report-download-excel:hover{background:#047857}
        .program-report-period{margin:0 0 24px;color:#64748b;font-size:13px}
        .program-report-summary-group{margin:24px 0}
        .program-report-summary-title{margin:0 0 10px;color:#0f172a;font-size:16px;font-weight:800}
        .program-report-kpis{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:16px}
        .program-report-pillar{text-decoration:none}
        .program-report-kpi{min-width:0;min-height:120px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:18px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-kpi span{display:block;color:#64748b;font-size:13px;font-weight:600;line-height:1.45}
        .program-report-kpi strong{display:block;margin-top:12px;color:#0f172a;font-size:24px;line-height:1.2;font-weight:800;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .program-report-kpi .program-report-footer-row strong{display:inline;margin-top:0;font-size:inherit;line-height:inherit;font-variant-numeric:tabular-nums}
        .program-report-kpi small{display:block;margin-top:5px;color:#64748b;font-size:11px}
        .program-report-kpi strong.program-report-kpi-budget{white-space:nowrap;overflow-wrap:normal;font-size:clamp(1rem,2vw,1.5rem)}
        .program-report-kpi.is-primary{border-color:#1E3A8A;background:#1E3A8A}
        .program-report-kpi.is-primary span,.program-report-kpi.is-primary strong,.program-report-kpi.is-primary small{color:#fff}
        .program-report-dynamic-chart{margin:0;padding:18px}
        .program-report-dynamic-chart-header{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px}
        .program-report-dynamic-chart-kicker{margin:0 0 3px;color:#1e3a8a;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .program-report-dynamic-chart-header h3{margin:0;color:#0f172a;font-size:16px;font-weight:800}
        .program-report-dynamic-chart-header p{margin:4px 0 0;color:#64748b;font-size:12px}
        .program-report-chart-controls{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px}
        .program-report-shared-filters{display:flex;flex-wrap:wrap;align-items:flex-end;gap:8px;margin:0}
        .program-report-chart-control-group{display:flex;gap:4px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;padding:3px}
        .program-report-chart-control{border:0;border-radius:7px;background:transparent;padding:6px 10px;color:#475569;font:600 11px Poppins,sans-serif;cursor:pointer}
        .program-report-chart-control[aria-pressed="true"]{background:#1e3a8a;color:#fff;box-shadow:0 1px 2px rgba(15,23,42,.16)}
        .program-report-chart-control-group[hidden]{display:none}
        .program-report-chart-summary{margin-top:14px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;padding:14px}
        .program-report-chart-summary-header{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:10px}
        .program-report-chart-summary-header h4{margin:0;color:#0f172a;font-size:13px;font-weight:800}
        .program-report-chart-summary-header strong{color:#1e3a8a;font-size:16px;font-weight:800;font-variant-numeric:tabular-nums}
        .program-report-chart-summary-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr) minmax(220px,.9fr);gap:10px}
        .program-report-chart-summary-item{display:flex;min-width:0;flex-direction:column;justify-content:center;gap:7px;border:1px solid #e2e8f0;border-radius:10px;background:#fff;padding:12px}
        .program-report-chart-summary-item span{color:#64748b;font-size:11px;font-weight:600;line-height:1.4}
        .program-report-chart-summary-item strong{color:#0f172a;font-size:16px;font-weight:800;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .program-report-chart-summary-trigger{width:100%;text-align:left;cursor:pointer;transition:border-color .15s,background .15s}
        .program-report-chart-summary-trigger:hover,.program-report-chart-summary-trigger:focus-visible{border-color:#93c5fd;background:#eff6ff;outline:none}
        .program-report-chart-summary-status{display:grid;grid-template-rows:repeat(2,minmax(0,1fr));gap:8px}
        .program-report-chart-summary-status .program-report-chart-summary-item{flex-direction:row;align-items:center;justify-content:space-between;gap:10px}
        .program-report-chart-summary-status .program-report-chart-summary-item strong{flex:0 0 auto;font-size:14px}
        .program-report-summary-dialog{width:min(680px,calc(100% - 24px));max-width:none;max-height:min(80vh,720px);border:0;border-radius:16px;padding:0;box-shadow:0 24px 60px rgba(15,23,42,.25)}
        .program-report-summary-dialog::backdrop{background:rgba(15,23,42,.5)}
        .program-report-summary-dialog-content{padding:20px}
        .program-report-summary-dialog-header{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .program-report-summary-dialog-header h5{margin:0;color:#0f172a;font-size:16px;font-weight:800}
        .program-report-summary-dialog-total{margin:10px 0;color:#1e3a8a;font-size:14px;font-weight:700}
        .program-report-summary-dialog-table-wrap{max-height:55vh;overflow:auto}
        .program-report-summary-dialog-table-wrap .program-report-table{min-width:0}
        .program-report-summary-dialog-table-wrap th:last-child,.program-report-summary-dialog-table-wrap td:last-child{text-align:right;white-space:nowrap}
        .program-report-chart-canvas-wrap{position:relative;width:100%;height:380px;margin-top:14px}
        .program-report-chart-canvas-wrap[hidden]{display:none}
        .program-report-chart-empty{margin:16px 0 0;color:#64748b;font-size:13px}
        .program-report-card{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:20px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-card.program-report-financial-summary{padding:0}
        .program-report-financial-summary .program-report-kpi{border:0;border-radius:0;box-shadow:none}
        .program-report-card h2{margin:0;color:#0f172a;font-size:18px;font-weight:800}
        .program-report-card p{margin:5px 0 0;color:#64748b;font-size:13px}
        .program-report-table-wrap{overflow-x:auto}
        .program-report-table{width:100%;min-width:1320px;border-collapse:collapse;font-size:12px}
        .program-report-table th,.program-report-table td{border:1px solid #e2e8f0;padding:9px 10px;vertical-align:top}
        .program-report-table thead th{background:#eff6ff;color:#1e3a8a;text-align:left;font-weight:800}
        .program-report-table tbody td{color:#334155}
        .program-report-table .number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
        .program-report-table tfoot td{border-top:2px solid #94a3b8;background:#f8fafc;font-weight:800}
        .program-report-table .empty-row{padding:24px;text-align:center;color:#64748b}
        .program-report-cid-badge{display:inline-flex;align-items:center;border:1px solid transparent;border-radius:9999px;padding:3px 8px;font-size:10px;font-weight:800;letter-spacing:.03em;white-space:nowrap}
        .program-report-cid-badge.is-cid{border-color:#bfdbfe;background:#dbeafe;color:#1e3a8a}
        .program-report-cid-badge.is-non-cid{border-color:#cbd5e1;background:#f1f5f9;color:#475569}
        .program-report-assistance-list{display:grid;gap:7px;min-width:170px}
        .program-report-assistance-item{border-left:3px solid #2563eb;padding-left:8px;line-height:1.45}
        .program-report-assistance-item strong{display:block;color:#0f172a}
        .program-report-assistance-item small{display:block;color:#64748b}
        .program-report-status{display:inline-flex;border-radius:999px;background:#f1f5f9;padding:4px 9px;color:#334155;font-size:11px;font-weight:700;white-space:nowrap}
        .program-report-pillar-priority{display:inline-block;max-width:190px;white-space:normal;overflow-wrap:anywhere;line-height:1.35}
        .program-report-status.is-completed{background:#dcfce7;color:#166534}
        .program-report-status.is-active{background:#dbeafe;color:#1d4ed8}
        .program-report-status.is-closed{background:#fee2e2;color:#b91c1c}
        .program-report-status.is-warning{background:#fef3c7;color:#92400e}
        .program-report-pillar-detail{scroll-margin-top:24px}
        .program-report-pillar-detail-header{display:flex;align-items:flex-start;justify-content:space-between;gap:16px}
        .program-report-pillar-detail-header h2{margin-top:4px;font-size:22px}
        .program-report-pillar-detail-actions,.program-report-pillar-nav{display:flex;flex-wrap:wrap;gap:8px}
        .program-report-pillar-detail-actions{justify-content:flex-end}
        .program-report-pillar-nav{margin-top:16px;border-bottom:1px solid #e2e8f0;padding-bottom:12px}
        .program-report-pillar-nav a{border:1px solid #cbd5e1;border-radius:999px;padding:6px 12px;color:#334155;font-size:12px;font-weight:700;text-decoration:none}
        .program-report-pillar-nav a[aria-current="page"]{border-color:#1d4ed8;background:#eff6ff;color:#1d4ed8}
        .program-report-pillar-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;margin:18px 0}
        .program-report-pillar-stat{border:1px solid #e2e8f0;border-radius:14px;background:#fff;padding:14px}
        .program-report-pillar-stat span{display:block;color:#64748b;font-size:12px;font-weight:600}
        .program-report-pillar-stat strong{display:block;margin-top:6px;color:#0f172a;font-size:18px;font-weight:800;font-variant-numeric:tabular-nums}
        .program-report-pillar-detail-table{min-width:1150px}
        .program-report-pillar-detail-table th:nth-child(6),.program-report-pillar-detail-table td:nth-child(6){min-width:145px;max-width:220px}
        .program-report-pillar-detail-table .program-report-group-start td{border-top:1px solid #cbd5e1}
        .program-report-report-groups{display:grid;gap:24px;margin-top:24px}
        .program-report-tab-container{padding:24px}
        .program-report-tab-groups{display:grid;grid-template-columns:minmax(0,1fr);gap:24px}
        .program-report-tab-group{min-width:0}
        .program-report-tab-group-title{margin:0 0 12px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
        .program-report-tabs{display:flex;flex-wrap:wrap;gap:10px}
        .program-report-tab{flex:0 0 auto;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;padding:10px 14px;color:#334155;font-size:13px;font-weight:700;cursor:pointer}
        .program-report-tab:hover{background:#f1f5f9}
        .program-report-tab[aria-selected="true"]{border-color:#1e3a8a;background:#1e3a8a;color:#fff;box-shadow:0 1px 2px rgba(15,23,42,.12)}
        @media(min-width:768px){.program-report-tab-groups{grid-template-columns:repeat(3,minmax(0,1fr))}}
        .program-report-tab-panel[hidden]{display:none!important}
        .program-report-tab-panel{margin-top:0}
        .program-report-tab-panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px}
        .program-report-tab-panel-heading h3{color:#0f172a;font-size:16px;font-weight:800}
        .program-report-report-table{min-width:1050px}
        .program-report-report-table tfoot td{font-weight:800}
        .program-report-note{margin-top:10px;color:#64748b;font-size:12px}
        .program-report-print-header,.program-report-print-summary,.program-report-print-signature{display:none}
        .program-report-print-period{display:none}
        .program-report-print-header{align-items:center;justify-content:space-between;gap:20px;border-bottom:3px solid #1e3a8a;padding-bottom:12px;margin-bottom:16px}
        .program-report-print-header h1{color:#000000;font-size:22px;font-weight:800}
        .program-report-print-header p{margin:3px 0;color:#475569;font-size:11px}
        .program-report-print-summary{grid-template-columns:repeat(4,minmax(0,1fr));gap:8px;margin:12px 0}
        .program-report-print-summary-item{border:1px solid #cbd5e1;border-radius:8px;padding:8px}
        .program-report-print-summary-item span{display:block;color:#475569;font-size:9px}
        .program-report-print-summary-item strong{display:block;margin-top:3px;color:#0f172a;font-size:12px;font-variant-numeric:tabular-nums}
        @media(min-width:768px){.program-report-actions{flex-wrap:nowrap}}
        @media(min-width:768px){.program-report-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(max-width:760px){.program-report-heading{flex-direction:column}}
        @media(max-width:760px){.program-report-shared-filters{width:100%}.program-report-shared-filters .program-report-realization-filter{flex:1 1 180px}}
        @media(max-width:760px){.program-report-chart-summary-grid{grid-template-columns:minmax(0,1fr)}}
        @media(max-width:560px){.program-report-pillar-summary{grid-template-columns:1fr}.program-report-heading .program-report-actions{width:100%;justify-content:flex-end}.program-report-button{flex:1}.program-report-pillar-detail-header{flex-direction:column}.program-report-pillar-detail-actions{width:100%;justify-content:stretch}.program-report-tab-panel-heading{align-items:flex-start;flex-direction:column}}
        @media print{
            @page{size:A4 landscape;margin:10mm}
            .admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.program-report-settings-button,.program-report-print-button,.program-report-download-button,.program-report-shared-filters{display:none!important}
            .admin-main,.sidebar-collapsed .admin-main{margin:0!important;padding:0!important}
            .admin-shell,.program-report{width:100%!important;max-width:none!important;background:#fff!important;font-size:8pt!important}
            .program-report-heading{margin-bottom:3mm}
            .program-report-heading h1{font-size:18px}
            .program-report-period{margin-bottom:2mm}
            .program-report-summary-group{margin:2mm 0}
            .program-report-summary-title{margin-bottom:1mm;font-size:9pt}
            .program-report-pillar-grid{grid-template-columns:repeat(4,minmax(0,1fr));gap:2mm}
            .program-report-pillar{padding:2mm;box-shadow:none}
            .program-report-pillar span{margin-top:1mm;font-size:7pt}
            .program-report-pillar b{margin-top:1mm;font-size:9pt}
            .program-report-kpis{grid-template-columns:repeat(3,minmax(0,1fr));gap:2mm}
            .program-report-kpi{min-height:18mm;padding:2mm;box-shadow:none}
            .program-report-kpi span{font-size:7pt}
            .program-report-kpi strong{margin-top:1mm;font-size:11pt}
            .program-report-kpi small{margin-top:1mm;font-size:6.5pt}
            .program-report-dynamic-chart{break-inside:avoid;padding:2mm;box-shadow:none}
            .program-report-chart-summary{break-inside:avoid;padding:2mm;margin-top:2mm}
            .program-report-chart-summary-header{margin-bottom:1mm}
            .program-report-chart-summary-item{padding:2mm}
            .program-report-chart-canvas-wrap{height:70mm!important}
            .program-report-card{break-inside:avoid;padding:2mm;box-shadow:none}
            .program-report-card h2{font-size:9pt}
            .program-report-card p{font-size:7pt}
            .program-report-table-section{display:none!important}
            .program-report-kpi,.program-report-dynamic-chart,.program-report-table thead th,.program-report-table tfoot td{-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .program-report.has-pillar-detail:not(.print-single):not(.print-total)>:not(#pillar-detail){display:none!important}
            .program-report.has-pillar-detail:not(.print-single):not(.print-total) #pillar-detail{display:block!important;border:0;padding:0;box-shadow:none}
            .program-report.has-pillar-detail .program-report-pillar-detail-actions,.program-report.has-pillar-detail .program-report-pillar-nav{display:none!important}
            .program-report.has-pillar-detail .program-report-pillar-detail-table{min-width:0!important;font-size:7pt}
            .program-report.has-pillar-detail .program-report-pillar-detail-table th,.program-report.has-pillar-detail .program-report-pillar-detail-table td{padding:1mm}
            .program-report.has-pillar-detail .program-report-table-wrap{overflow:visible}
            .program-report.has-pillar-detail .program-report-pillar-detail-table tr{break-inside:avoid;page-break-inside:avoid}
            .program-report.print-single>:not(.program-report-print-header):not(.program-report-report-groups){display:none!important}
            .program-report.print-single .program-report-tabs,.program-report.print-single .program-report-print-signature{display:none!important}
            .program-report.print-single .program-report-tab-panel:not(.print-selected){display:none!important}
            .program-report.print-single .program-report-tab-panel.print-selected{display:block!important}
            .program-report.print-single .program-report-tab-panel-heading p:not(.program-report-print-period),.program-report.print-single .program-report-note{display:none!important}
            .program-report.print-total>:not(.program-report-print-header):not(.program-report-report-groups):not(.program-report-print-signature){display:none!important}
            .program-report.print-total .program-report-tabs{display:none!important}
            .program-report.print-total .program-report-tab-panel,.program-report.print-total .program-report-tab-panel[hidden]{display:block!important}
            .program-report.print-total .program-report-tab-panel+.program-report-tab-panel{break-before:page;page-break-before:always}
            .program-report.print-single .program-report-print-header,.program-report.print-total .program-report-print-header{display:flex!important}
            .program-report.print-single .program-report-print-summary,.program-report.print-total .program-report-print-summary{display:grid!important}
            .program-report.print-total .program-report-print-signature{display:block!important;break-before:page;page-break-before:always}
            .program-report.print-single .program-report-tab-panel,.program-report.print-total .program-report-tab-panel{border:0;padding:0;box-shadow:none}
            .program-report.print-single .program-report-tab-panel,.program-report.print-total .program-report-tab-panel{break-inside:auto;page-break-inside:auto}
            .program-report.print-single .program-report-table-wrap,.program-report.print-total .program-report-table-wrap{overflow:visible}
            .program-report.print-single .program-report-report-table,.program-report.print-total .program-report-report-table{width:100%;min-width:0!important;font-size:7pt}
            .program-report.print-single .program-report-report-table th,.program-report.print-single .program-report-report-table td,.program-report.print-total .program-report-report-table th,.program-report.print-total .program-report-report-table td{padding:1.5mm 1mm}
            .program-report.print-single .program-report-report-table thead,.program-report.print-total .program-report-report-table thead{display:table-header-group}
            .program-report.print-single .program-report-report-table tr,.program-report.print-total .program-report-report-table tr{break-inside:avoid;page-break-inside:avoid}
            .program-report.print-single .program-report-tab-panel-heading,.program-report.print-total .program-report-tab-panel-heading{margin-bottom:2mm}
            .program-report.print-single .program-report-print-period,.program-report.print-total .program-report-print-period{display:block;margin-top:1mm;color:#475569;font-size:8pt}
            .program-report-print-summary-item,.program-report-print-header,.program-report-print-signature{-webkit-print-color-adjust:exact;print-color-adjust:exact}
            .program-report-print-signature-grid{display:grid;grid-template-columns:1fr 1fr;gap:35mm;margin-top:20mm;text-align:center}
            .program-report-print-signature-cell{min-height:45mm;color:#334155;font-size:10pt}
            .program-report-print-signature-line{display:block;margin:30mm auto 0;border-bottom:1px solid #334155;width:65mm}
        }
    </style>

    <main class="program-report{{ $pillarDetail ? ' has-pillar-detail' : '' }}">
        <header class="program-report-heading">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">Report Program TJSL</h1>
                <p class="mt-2 text-sm text-slate-600">Realisasi anggaran serta penyaluran bantuan program berdasarkan periode, pilar, dan status.</p>
            </div>
        </header>

        <div class="program-report-print-header" aria-hidden="true">
            <div>
                <h1>TJSL INKA</h1>
                <p>PT INKA (Persero) · Laporan Program TJSL</p>
                <p>Filter: {{ $filterSummary }}</p>
                <p>Tanggal cetak: {{ now()->format('d-m-Y H:i') }}</p>
            </div>
        </div>

        <p class="program-report-period">Periode laporan: <strong>{{ $periodLabel }}</strong></p>

        <section class="program-report-summary-group" aria-labelledby="program-summary-title">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <h2 id="program-summary-title" class="program-report-summary-title mb-0">Program TJSL</h2>
                <div class="program-report-actions">
                    <button type="button" class="program-report-button program-report-print-button print:hidden whitespace-nowrap" onclick="printAllReports()">Cetak Total (Semua Report)</button>
                    @include('admin.programs.report.partials.download-dropdown', ['exportType' => 'all'])
                </div>
            </div>
            <div id="program-report-summary" class="program-report-card program-report-financial-summary grid grid-cols-1 divide-y divide-slate-200 md:grid-cols-2 md:divide-x md:divide-y-0" aria-label="Ringkasan Report Program">
                <article class="program-report-kpi">
                    <span>RKA</span>
                    <strong class="program-report-kpi-budget whitespace-nowrap text-xl lg:text-2xl">{{ $formatRupiah($summary['rka_budget']) }}</strong>
                    <div class="program-report-footer-row mt-1 flex flex-col space-y-1 text-sm font-medium text-slate-700 sm:text-base">
                        <span class="text-slate-700">Periode {{ $selectedMonth === null ? 'Januari-Desember' : $months[$selectedMonth] }} {{ $selectedYear }}</span>
                        <strong class="m-0 font-semibold text-slate-900">{{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }} program</strong>
                    </div>
                </article>
                <article class="program-report-kpi">
                    <span>Total Realisasi Program</span>
                    <strong>{{ $formatRupiah($summary['actual_realization_total']) }}</strong>
                    <div class="program-report-footer-row mt-1 flex flex-wrap items-baseline justify-between gap-2 text-sm font-medium text-slate-700 sm:text-base">
                        <span class="text-slate-700">Realisasi (Dana TJSL) ditambah Realisasi (Valuasi)</span>
                        <span class="text-slate-700">
                            <strong class="m-0 inline font-semibold text-slate-900">{{ number_format($programKerjaReportSummary['performed_program_count'], 0, ',', '.') }}</strong>
                            program terlaksana dari
                            <strong class="m-0 inline font-semibold text-slate-900">{{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }}</strong>
                            program kerja RKA
                        </span>
                    </div>
                </article>
            </div>
        </section>

        <section class="program-report-summary-group" aria-labelledby="pillar-summary-title">
            <h2 id="pillar-summary-title" class="program-report-summary-title">Pilar</h2>
            <div class="program-report-pillar-grid grid grid-cols-1 items-stretch gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach($pillarSummaries as $pillarSummary)
                    <a
                        @class([
                            'program-report-pillar flex h-full min-h-[236px] min-w-0 flex-col justify-start rounded-2xl border border-l-4 p-5 text-left text-slate-800 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md',
                            'bg-rose-50 border-rose-200 border-l-rose-500' => $pillarSummary['pillar']->name === 'Hukum & Tata Kelola',
                            'bg-amber-50 border-amber-200 border-l-amber-500' => $pillarSummary['pillar']->name === 'Ekonomi',
                            'bg-emerald-50 border-emerald-200 border-l-emerald-500' => $pillarSummary['pillar']->name === 'Lingkungan',
                            'bg-sky-50 border-sky-200 border-l-sky-500' => $pillarSummary['pillar']->name === 'Sosial',
                            'bg-slate-50 border-slate-200 border-l-slate-400' => ! in_array($pillarSummary['pillar']->name, ['Hukum & Tata Kelola', 'Ekonomi', 'Lingkungan', 'Sosial'], true),
                        ])
                        href="{{ route($reportRouteName, ['tahun' => $selectedYear, 'bulan' => $selectedMonth, 'status' => $selectedStatus, 'tpb_dashboard_id' => $selectedTpb, 'is_program_prioritas' => $selectedPriority, 'pilar_detail_id' => $pillarSummary['pillar']->id]) }}#pillar-detail"
                    >
                        <p @class([
                            'inline-flex max-w-full self-start rounded-full px-3 py-1 text-sm font-semibold',
                            'bg-rose-100 text-rose-700' => $pillarSummary['pillar']->name === 'Hukum & Tata Kelola',
                            'bg-amber-100 text-amber-800' => $pillarSummary['pillar']->name === 'Ekonomi',
                            'bg-emerald-100 text-emerald-700' => $pillarSummary['pillar']->name === 'Lingkungan',
                            'bg-sky-100 text-sky-700' => $pillarSummary['pillar']->name === 'Sosial',
                            'bg-slate-100 text-slate-700' => ! in_array($pillarSummary['pillar']->name, ['Hukum & Tata Kelola', 'Ekonomi', 'Lingkungan', 'Sosial'], true),
                        ])>{{ $pillarSummary['pillar']->name }}</p>
                        <div class="mt-3 flex items-baseline gap-2">
                            <strong class="text-3xl font-bold tabular-nums text-slate-900">{{ number_format($pillarSummary['program_kerja_count'], 0, ',', '.') }}</strong>
                            <span class="text-sm font-semibold text-slate-700">Program Kerja</span>
                        </div>
                        <dl class="mt-4 space-y-2 border-t border-slate-200/80 pt-3 text-xs">
                            <div class="flex items-start justify-between gap-3">
                                <dt class="min-w-0 text-slate-600">RKA</dt>
                                <dd class="shrink-0 whitespace-nowrap text-right tabular-nums text-slate-800">{{ $formatRupiah($pillarSummary['rka_budget']) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="min-w-0 text-slate-600">Realisasi (Dana TJSL)</dt>
                                <dd class="shrink-0 whitespace-nowrap text-right tabular-nums text-slate-800">{{ $formatRupiah($pillarSummary['cash_realization']) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="min-w-0 text-slate-600">Realisasi (Valuasi)</dt>
                                <dd class="shrink-0 whitespace-nowrap text-right tabular-nums text-slate-800">{{ $formatRupiah($pillarSummary['valuation_realization']) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3 font-semibold text-slate-900">
                                <dt class="min-w-0">Total Realisasi</dt>
                                <dd class="shrink-0 whitespace-nowrap text-right tabular-nums">{{ $formatRupiah($pillarSummary['total_realization']) }}</dd>
                            </div>
                            <div class="flex items-start justify-between gap-3">
                                <dt class="min-w-0 text-slate-600">Persentase Capaian</dt>
                                <dd class="shrink-0 whitespace-nowrap text-right tabular-nums text-slate-800">{{ number_format($pillarSummary['achievement_percentage'], 1, ',', '.') }}%</dd>
                            </div>
                        </dl>
                        <p class="mt-auto pt-3 text-[11px] text-slate-500">Klik untuk rincian</p>
                    </a>
                @endforeach
            </div>
        </section>

        @if($pillarDetail)
            <section id="pillar-detail" class="program-report-card program-report-pillar-detail" aria-labelledby="pillar-detail-title" tabindex="-1">
                <div class="program-report-pillar-detail-header">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wide text-blue-700">Report Per Pilar · {{ $periodLabel }}</p>
                        <h2 id="pillar-detail-title">{{ $pillarDetail->name }}</h2>
                        <p>Rincian program, anggaran, dan realisasi pada pilar ini.</p>
                    </div>
                    <div class="program-report-pillar-detail-actions">
                        <a class="program-report-reset" href="{{ route($reportRouteName, array_filter(['tahun' => $selectedYear, 'bulan' => $selectedMonth, 'pillar_id' => $selectedPillar, 'status' => $selectedStatus, 'tpb_dashboard_id' => $selectedTpb, 'is_program_prioritas' => $selectedPriority], fn ($value) => $value !== null)) }}#program-report-summary">← Kembali ke Ringkasan</a>
                        <button type="button" class="program-report-button program-report-print-button" onclick="window.print()">Cetak Pilar</button>
                        @include('admin.programs.report.partials.download-dropdown', [
                            'exportType' => 'pillar-detail',
                            'buttonLabel' => 'Unduh Pilar',
                            'exportFilters' => ['pilar_detail_id' => $pillarDetail->id],
                        ])
                    </div>
                </div>
                <nav class="program-report-pillar-nav" aria-label="Navigasi report per pilar">
                    @foreach($pillarSummaries as $pillarSummary)
                        <a
                            href="{{ route($reportRouteName, ['tahun' => $selectedYear, 'bulan' => $selectedMonth, 'status' => $selectedStatus, 'tpb_dashboard_id' => $selectedTpb, 'is_program_prioritas' => $selectedPriority, 'pilar_detail_id' => $pillarSummary['pillar']->id]) }}#pillar-detail"
                            @if($pillarSummary['pillar']->id === $pillarDetail->id) aria-current="page" @endif
                        >{{ $pillarSummary['pillar']->name }}</a>
                    @endforeach
                </nav>
                <div class="program-report-pillar-summary" aria-label="Ringkasan {{ $pillarDetail->name }}">
                    <article class="program-report-pillar-stat"><span>Jumlah Program</span><strong>{{ number_format($pillarDetailSummary['program_count'], 0, ',', '.') }}</strong></article>
                    <article class="program-report-pillar-stat"><span>Total RKA</span><strong>{{ $formatRupiah($pillarDetailSummary['planned_budget']) }}</strong></article>
                    <article class="program-report-pillar-stat"><span>Total Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($pillarDetailSummary['cash_total']) }}</strong></article>
                    <article class="program-report-pillar-stat"><span>Total Realisasi (Valuasi)</span><strong>{{ $formatRupiah($pillarDetailSummary['valuation_total']) }}</strong></article>
                    <article class="program-report-pillar-stat"><span>Total Realisasi Keseluruhan</span><strong>{{ $formatRupiah($pillarDetailSummary['total_realization']) }}</strong></article>
                    <article class="program-report-pillar-stat"><span>% Serapan</span><strong>{{ number_format($pillarDetailSummary['absorption_percent'], 1, ',', '.') }}%</strong></article>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-pillar-detail-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Program</th>
                                <th>Nama Program Kerja</th>
                                <th>Nama Program</th>
                                <th>TPB</th>
                                <th>Prioritas</th>
                                <th>Status</th>
                                <th class="text-right">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right">Total Realisasi (Rp)</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $programKerjaGroups = $pillarDetailRows->groupBy(
                                    fn (array $row): string => $row['program']->programKerjaRka === null
                                        ? 'unlinked'
                                        : 'program-kerja-'.$row['program']->programKerjaRka->id,
                                );
                                $rowNumber = 0;
                            @endphp
                            @forelse($programKerjaGroups as $programKerjaGroup)
                                @foreach($programKerjaGroup as $row)
                                    @php
                                        $program = $row['program'];
                                        $isGroupStart = $loop->first;
                                        $showGroupSeparator = $isGroupStart && $rowNumber > 0;
                                        $rowNumber++;
                                        $tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values();
                                        $statusClass = match ($program->status) {
                                            'selesai', 'completed' => 'is-completed',
                                            'berhenti', 'ditolak', 'kasbon_ditolak' => 'is-closed',
                                            'draft', 'pending_fase1', 'pending_fase2', 'menunggu_review_proposal', 'revisi',
                                            'menunggu_review_survei', 'perbaikan', 'tertunda', 'menunggu_review_laporan_akhir',
                                            'revisi_laporan_akhir' => 'is-warning',
                                            default => 'is-active',
                                        };
                                    @endphp
                                    <tr @if($showGroupSeparator) class="program-report-group-start" @endif>
                                        <td>{{ $rowNumber }}</td>
                                        <td class="whitespace-nowrap">{{ $row['date'] }}</td>
                                        @if($isGroupStart)
                                            <td rowspan="{{ $programKerjaGroup->count() }}">{{ $program->programKerjaRka?->nama_program_kerja ?: '-' }}</td>
                                        @endif
                                        <td>{{ $program->nama_program }}</td>
                                        <td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td>
                                            <span
                                                class="program-report-status program-report-pillar-priority {{ $row['priority_label'] !== 'Non-Prioritas' ? 'is-active' : '' }}"
                                                title="{{ $row['priority_label'] }}"
                                            >
                                                {{ $row['priority_label'] }}
                                            </span>
                                        </td>
                                        <td><span class="program-report-status {{ $statusClass }}">{{ $row['status_label'] }}</span></td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($row['total_realization']) }}</td>
                                        <td><a class="program-report-reset whitespace-nowrap" href="{{ route($programDetailRouteName, $program) }}">Lihat Detail</a></td>
                                    </tr>
                                @endforeach
                            @empty
                                <tr><td class="empty-row" colspan="11">Tidak ada program pada pilar dan filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="7">TOTAL</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($pillarDetailSummary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($pillarDetailSummary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($pillarDetailSummary['total_realization']) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        @endif

        <div class="program-report-report-groups">
            <div class="program-report-card program-report-tab-container">
                <div class="program-report-tab-groups grid grid-cols-1 md:grid-cols-3 gap-6">
                    <section class="program-report-tab-group">
                        <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-[#1E3A8A]">Rekap Utama &amp; Dimensi</h3>
                        <div class="program-report-tabs flex flex-wrap gap-2.5" role="tablist" aria-label="Rekap Utama dan Dimensi">
                            <button id="tab-program" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="true" aria-controls="panel-program" data-report-tab="program">Report Program TJSL</button>
                            <button id="tab-detail-program" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-detail-program" data-report-tab="detail-program" tabindex="-1">Report Detail Program</button>
                            <button id="tab-tpb" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-tpb" data-report-tab="tpb" tabindex="-1">Report Per TPB</button>
                            <button id="tab-year" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-year" data-report-tab="year" tabindex="-1">Report Per Tahun</button>
                            <button id="tab-month" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-month" data-report-tab="month" tabindex="-1">Report Per Bulan</button>
                            <button id="tab-region" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-region" data-report-tab="region" tabindex="-1">Report Per Wilayah</button>
                        </div>
                    </section>
                    <section class="program-report-tab-group">
                        <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-slate-700">CSV &amp; Program Prioritas</h3>
                        <div class="program-report-tabs flex flex-wrap gap-2.5" role="tablist" aria-label="CSV dan Program Prioritas">
                            <button id="tab-strategy-csv" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-csv" data-report-tab="strategy-csv" tabindex="-1">Program CSV {{ $selectedYear }}</button>
                            <button id="tab-strategy-priority" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-priority" data-report-tab="strategy-priority" tabindex="-1">Program Prioritas {{ $selectedYear }}</button>
                            <button id="tab-strategy-pendidikan" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-pendidikan" data-report-tab="strategy-pendidikan" tabindex="-1">Prioritas Pendidikan</button>
                            <button id="tab-strategy-lingkungan" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-lingkungan" data-report-tab="strategy-lingkungan" tabindex="-1">Prioritas Lingkungan</button>
                            <button id="tab-strategy-umk" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-umk" data-report-tab="strategy-umk" tabindex="-1">Prioritas Pengembangan UMK</button>
                            <button id="tab-strategy-non-priority" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-non-priority" data-report-tab="strategy-non-priority" tabindex="-1">Program Non-Prioritas</button>
                        </div>
                    </section>
                    <section class="program-report-tab-group">
                        <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-[#14B8A6]">Dampak &amp; Program Unggulan</h3>
                        <div class="program-report-tabs flex flex-wrap gap-2.5" role="tablist" aria-label="Dampak dan Program Unggulan">
                            <button id="tab-sroi" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-sroi" data-report-tab="sroi" tabindex="-1">Program Unggulan {{ $selectedYear }} (SROI)</button>
                        </div>
                    </section>
                </div>
            </div>

            <section class="program-report-card program-report-dynamic-chart" aria-labelledby="report-chart-title" aria-live="polite">
                <header class="program-report-dynamic-chart-header">
                    <div>
                        <p class="program-report-dynamic-chart-kicker">Grafik Ringkasan Dinamis</p>
                        <h3 id="report-chart-title" data-report-chart-title>Perbandingan RKA vs Total Realisasi</h3>
                        <p data-report-chart-description>Per program kerja pada filter aktif.</p>
                    </div>
                    <form class="program-report-realization-filters program-report-shared-filters" aria-label="Filter realisasi seluruh report" data-report-realization-filters>
                        <label class="program-report-realization-filter" for="filter-realisasi-dana">
                            <span>Filter Realisasi Dana (TJSL)</span>
                            <select id="filter-realisasi-dana" aria-label="Filter Realisasi Dana (TJSL)" data-report-filter-realization-cash>
                                <option value="semua" selected>Semua</option>
                                <option value="terealisasi">Terealisasi</option>
                                <option value="belum_terealisasi">Belum terealisasi</option>
                            </select>
                        </label>
                        <label class="program-report-realization-filter" for="filter-realisasi-valuasi">
                            <span>Filter Realisasi (Valuasi)</span>
                            <select id="filter-realisasi-valuasi" aria-label="Filter Realisasi (Valuasi)" data-report-filter-realization-valuation>
                                <option value="semua" selected>Semua</option>
                                <option value="valuasi">Valuasi</option>
                                <option value="belum_tervaluasi">Belum tervaluasi</option>
                            </select>
                        </label>
                        <button class="program-report-realization-reset" type="reset">Atur ulang</button>
                    </form>
                    <div class="program-report-chart-controls" aria-label="Kontrol grafik">
                        <div class="program-report-chart-control-group" role="group" aria-label="Jumlah data" data-report-chart-limit-control>
                            <button class="program-report-chart-control" type="button" aria-pressed="true" data-report-chart-limit="8">Top 8</button>
                            <button class="program-report-chart-control" type="button" aria-pressed="false" data-report-chart-limit="all">Semua Data</button>
                        </div>
                        <div class="program-report-chart-control-group" role="group" aria-label="Jenis grafik tren" data-report-chart-style-control hidden>
                            <button class="program-report-chart-control" type="button" aria-pressed="false" data-report-chart-style="bar">Batang</button>
                            <button class="program-report-chart-control" type="button" aria-pressed="true" data-report-chart-style="line">Garis</button>
                        </div>
                    </div>
                </header>
                <section class="program-report-chart-summary" aria-labelledby="report-chart-summary-title" data-report-chart-summary>
                    <header class="program-report-chart-summary-header">
                        <h4 id="report-chart-summary-title">Total Realisasi</h4>
                        <strong data-report-summary-total>{{ $formatRupiah($programKerjaReportSummary['actual_realization_total']) }}</strong>
                    </header>
                    <div class="program-report-chart-summary-grid">
                        <button class="program-report-chart-summary-item program-report-chart-summary-trigger" type="button" data-report-summary-trigger="cash">
                            <span>Realisasi Dana (TJSL)</span>
                            <strong data-report-summary-cash>{{ $formatRupiah($programKerjaReportSummary['cash_total']) }}</strong>
                        </button>
                        <button class="program-report-chart-summary-item program-report-chart-summary-trigger" type="button" data-report-summary-trigger="valuation">
                            <span>Realisasi (Valuasi)</span>
                            <strong data-report-summary-valuation>{{ $formatRupiah($programKerjaReportSummary['valuation_total']) }}</strong>
                        </button>
                        <div class="program-report-chart-summary-status">
                            <button class="program-report-chart-summary-item program-report-chart-summary-trigger" type="button" data-report-summary-trigger="performed">
                                <span>Program terlaksana</span>
                                <strong><span data-report-summary-performed>{{ number_format($programKerjaReportSummary['performed_program_count'], 0, ',', '.') }}</span> program</strong>
                            </button>
                            <button class="program-report-chart-summary-item program-report-chart-summary-trigger" type="button" data-report-summary-trigger="not-performed">
                                <span>Program belum terlaksana</span>
                                <strong><span data-report-summary-not-performed>{{ number_format($programKerjaReportSummary['not_performed_program_count'], 0, ',', '.') }}</span> program</strong>
                            </button>
                        </div>
                    </div>
                    <dialog class="program-report-summary-dialog" aria-labelledby="report-summary-dialog-title" data-report-summary-dialog>
                        <div class="program-report-summary-dialog-content">
                            <header class="program-report-summary-dialog-header">
                                <h5 id="report-summary-dialog-title" data-report-summary-dialog-title>Rincian realisasi</h5>
                                <button class="program-report-realization-reset" type="button" aria-label="Tutup rincian" data-report-summary-dialog-close>Tutup</button>
                            </header>
                            <p class="program-report-summary-dialog-total" data-report-summary-dialog-total></p>
                            <div class="program-report-summary-dialog-table-wrap">
                                <table class="program-report-table">
                                    <thead><tr><th>Program Kerja</th><th class="text-right">Nilai</th></tr></thead>
                                    <tbody data-report-summary-dialog-rows></tbody>
                                </table>
                            </div>
                            <p class="program-report-chart-empty" hidden data-report-summary-dialog-empty>Tidak ada data untuk ditampilkan.</p>
                        </div>
                    </dialog>
                </section>
                <div class="program-report-chart-canvas-wrap relative h-[380px] w-full" data-report-chart-canvas-wrap>
                    <canvas role="img" aria-label="Grafik ringkasan berdasarkan tab aktif" data-report-chart-canvas></canvas>
                </div>
                <p class="program-report-chart-empty" hidden data-report-chart-empty>Tidak ada data untuk ditampilkan pada tab ini.</p>
            </section>
            <script type="application/json" data-report-chart-data>@json($reportChartData)</script>
            <script type="application/json" data-report-chart-definitions>@json($reportChartDefinitions)</script>

            <section id="panel-detail-program" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-detail-program" data-report-panel="detail-program" hidden>
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Detail Program</h3>
                        <p>Nama Program dikelompokkan berdasarkan Nama Program Kerja dengan subtotal per grup dan Grand Total.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'detail-program', 'panelId' => 'panel-detail-program', 'openPrintPreview' => true])
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table">
                        <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Program Kerja</th>
                            <th>Nama Program</th>
                            <th>CID / NON CID</th>
                            <th>Pilar</th>
                            <th>TPB</th>
                            <th class="text-right tabular-nums">RKA (Rp)</th>
                            <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                            <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                            <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                            <th class="text-right tabular-nums">% Realisasi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php $detailNumber = 0; ?>
                        <?php if ($programDetailReport['groups']->isEmpty()) : ?>
                            <tr><td class="empty-row" colspan="11">Tidak ada data detail program pada periode dan filter yang dipilih.</td></tr>
                        <?php else : ?>
                            <?php foreach ($programDetailReport['groups'] as $group) : ?>
                                <?php $programRowspan = $group['programs']->count(); ?>
                                <?php $programRowIndex = 0; ?>
                                <?php foreach ($group['programs'] as $program) : ?>
                                    <?php $detailNumber++; ?>
                                    <tr>
                                        <td class="number">{{ $detailNumber }}</td>
                                        <?php if ($programRowIndex === 0) : ?>
                                            <td rowspan="{{ $programRowspan }}" class="text-left align-top">{{ $group['nama_program_kerja'] }}</td>
                                        <?php endif; ?>
                                        <td class="text-left">{{ $program['nama_program'] }}</td>
                                        <td class="text-left">{{ $program['cid_non_cid'] }}</td>
                                        <td class="text-left">{{ $program['pilar'] }}</td>
                                        <td class="text-left">{{ $program['tpb'] }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($program['rka']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($program['cash']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($program['valuation']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($program['total']) }}</td>
                                        <td class="number text-right tabular-nums">{{ number_format((float) $program['percentage'], 2, ',', '.') }}%</td>
                                    </tr>
                                    <?php $programRowIndex++; ?>
                                <?php endforeach; ?>
                                <?php if ($group['programs']->isNotEmpty()) : ?>
                                    <tr class="program-report-detail-subtotal">
                                        <td colspan="6" class="text-left font-semibold">SUBTOTAL — {{ $group['nama_program_kerja'] }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($group['subtotal']['rka']) }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($group['subtotal']['cash']) }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($group['subtotal']['valuation']) }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($group['subtotal']['total']) }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ number_format((float) $group['subtotal']['percentage'], 2, ',', '.') }}%</td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                        <tfoot>
                        <tr>
                            <td colspan="6" class="text-left">GRAND TOTAL</td>
                            <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($programDetailReport['grand_total']['rka']) }}</td>
                            <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($programDetailReport['grand_total']['cash']) }}</td>
                            <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($programDetailReport['grand_total']['valuation']) }}</td>
                            <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($programDetailReport['grand_total']['total']) }}</td>
                            <td class="number font-semibold text-right tabular-nums">{{ number_format((float) $programDetailReport['grand_total']['percentage'], 2, ',', '.') }}%</td>
                        </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="panel-program" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-program" data-report-panel="program">
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Program TJSL</h3>
                        <p>Satu baris per Program Kerja RKA tahun {{ $selectedYear }}; realisasi dijumlahkan dari rekaman Program TJSL terkait. Satu Program Kerja dapat memiliki nol atau beberapa rekaman Program TJSL. Filter bulan/status membatasi rekaman terkait, bukan jumlah baris RKA.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'program', 'panelId' => 'panel-program'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Jumlah Program Kerja RKA</span><strong data-report-program-print-count data-report-filter-summary="count">{{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-program-print-planned data-report-filter-summary="planned">{{ $formatRupiah($programKerjaReportSummary['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-program-print-cash data-report-filter-summary="cash">{{ $formatRupiah($programKerjaReportSummary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-program-print-valuation data-report-filter-summary="valuation">{{ $formatRupiah($programKerjaReportSummary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-program-print-realized data-report-filter-summary="realized">{{ $formatRupiah($programKerjaReportSummary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table" data-report-filter-table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal Program</th>
                                <th>Nama Program Kerja</th>
                                <th>CID / NON CID</th>
                                <th>Pilar</th>
                                <th>TPB</th>
                                <th class="text-right tabular-nums">RKA (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                                <th class="text-right tabular-nums">% Realisasi</th>
                            </tr>
                        </thead>
                        <tbody data-report-program-body>
                            @foreach($programKerjaReportRows as $row)
                                @php
                                    $programKerja = $row['program_kerja'];
                                    $plannedBudget = (float) $row['planned_budget'];
                                    $totalRealization = (float) $row['total_realization'];
                                    $realizationPercent = $plannedBudget > 0
                                        ? $totalRealization / $plannedBudget * 100
                                        : 0;
                                @endphp
                                <tr data-report-program-row data-report-filter-row data-report-filter-count="1" data-report-filter-name="{{ $programKerja->nama_program_kerja }}" data-report-filter-label="{{ $programKerja->nama_program_kerja }} [TPB {{ $programKerja->no_tpb }}]" data-report-filter-tpb="{{ $programKerja->no_tpb }}" data-report-program-name="{{ $programKerja->nama_program_kerja }}" data-report-program-tpb="{{ $programKerja->no_tpb }}" data-report-program-planned="{{ $plannedBudget }}" data-report-program-cash="{{ (float) $row['cash_amount'] }}" data-report-program-valuation="{{ (float) $row['valuation_amount'] }}" data-report-program-realized="{{ $totalRealization }}" data-report-filter-planned="{{ $plannedBudget }}" data-report-filter-cash="{{ (float) $row['cash_amount'] }}" data-report-filter-valuation="{{ (float) $row['valuation_amount'] }}" data-report-filter-realized="{{ $totalRealization }}">
                                    <td data-report-program-row-number data-report-filter-number>{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap tabular-nums">{{ $row['program_date'] }}</td>
                                    <td>{{ $programKerja->nama_program_kerja }}</td>
                                    <td>
                                        @if($programKerja->jenis_program === 'CID')
                                            <span class="program-report-cid-badge is-cid">CID</span>
                                        @elseif($programKerja->jenis_program === 'NON CID')
                                            <span class="program-report-cid-badge is-non-cid">NON CID</span>
                                        @else
                                            {{ $programKerja->jenis_program ?: '—' }}
                                        @endif
                                    </td>
                                    <td>{{ $programKerja->pilar }}</td>
                                    <td>TPB {{ $programKerja->no_tpb }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($plannedBudget) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($totalRealization) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-percent="absorption">{{ number_format($realizationPercent, 1, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                            <tr data-report-program-empty data-report-filter-empty @if($programKerjaReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="11">Tidak ada program pada periode dan filter realisasi yang dipilih.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr data-report-program-total-row data-report-filter-count-label>
                                <td colspan="6">TOTAL ({{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }} program kerja RKA)</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($programKerjaReportSummary['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($programKerjaReportSummary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($programKerjaReportSummary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($programKerjaReportSummary['actual_realization_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="absorption">{{ $programKerjaReportSummary['planned_budget'] > 0 ? number_format($programKerjaReportSummary['actual_realization_total'] / $programKerjaReportSummary['planned_budget'] * 100, 1, ',', '.').'%' : '0,0%' }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="panel-tpb" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-tpb" data-report-panel="tpb" hidden>
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Per TPB</h3>
                        <p>Rekap alokasi program dan realisasi pada tahun {{ $selectedYear }}.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'tpb', 'panelId' => 'panel-tpb'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($tpbReportTotals['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Pagu RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($tpbReportTotals['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($tpbReportTotals['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($tpbReportTotals['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($tpbReportTotals['total_realization']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>% Serapan</span><strong data-report-filter-summary="absorption">{{ number_format($tpbReportTotals['absorption_percent'], 1, ',', '.') }}%</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table" data-report-filter-table data-report-filter-count-mode="unique">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>TPB</th>
                                <th class="text-right tabular-nums">Jumlah Program</th>
                                <th class="text-right tabular-nums">RKA (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                                <th class="text-right tabular-nums">% Serapan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tpbReportRows as $tpbRow)
                                <tr data-report-filter-row data-report-filter-sources="{{ json_encode($tpbRow['filter_sources']) }}" data-report-filter-count="{{ $tpbRow['program_count'] }}" data-report-filter-planned="{{ $tpbRow['planned_budget'] }}" data-report-filter-cash="{{ $tpbRow['cash_total'] }}" data-report-filter-valuation="{{ $tpbRow['valuation_total'] }}" data-report-filter-realized="{{ $tpbRow['total_realization'] }}">
                                    <td data-report-filter-number>{{ $loop->iteration }}</td>
                                    <td>{{ $tpbRow['nomor'] }}{{ $tpbRow['nomor'] !== '' ? ' — ' : '' }}{{ $tpbRow['name'] }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-count>{{ number_format($tpbRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($tpbRow['planned_budget']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-cash>{{ $formatRupiah($tpbRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-valuation>{{ $formatRupiah($tpbRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums" data-report-filter-row-realized>{{ $formatRupiah($tpbRow['total_realization']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-percent="absorption">{{ number_format($tpbRow['absorption_percent'], 1, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                            <tr data-report-filter-empty @if($tpbReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="8">Tidak ada alokasi TPB pada periode dan filter yang dipilih.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="count">{{ number_format($tpbReportTotals['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($tpbReportTotals['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($tpbReportTotals['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($tpbReportTotals['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($tpbReportTotals['total_realization']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="absorption">{{ number_format($tpbReportTotals['absorption_percent'], 1, ',', '.') }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="panel-year" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-year" data-report-panel="year" hidden>
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Per Tahun</h3>
                        <p>Perbandingan program pada seluruh tahun yang tersedia; bulan dan filter dimensi lain tetap diterapkan.</p>
                        <p class="program-report-print-period">Filter periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'year', 'panelId' => 'panel-year'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Total Program</span><strong data-report-filter-summary="count">{{ number_format($yearReportTotals['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($yearReportTotals['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($yearReportTotals['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($yearReportTotals['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($yearReportTotals['total_realization']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table" data-report-filter-table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tahun</th>
                                <th class="text-right tabular-nums">Jumlah Program</th>
                                <th class="text-right tabular-nums">RKA (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($yearReportRows as $yearRow)
                                <tr data-report-filter-row data-report-filter-sources="{{ json_encode($yearRow['filter_sources']) }}" data-report-filter-count="{{ $yearRow['program_count'] }}" data-report-filter-planned="{{ $yearRow['planned_budget'] }}" data-report-filter-cash="{{ $yearRow['cash_total'] }}" data-report-filter-valuation="{{ $yearRow['valuation_total'] }}" data-report-filter-realized="{{ $yearRow['total_realization'] }}">
                                    <td data-report-filter-number>{{ $loop->iteration }}</td>
                                    <td>{{ $yearRow['year'] }}{{ $yearRow['year'] === $selectedYear ? ' · Tahun terpilih' : '' }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-row-count>{{ number_format($yearRow['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-row-planned>{{ $formatRupiah($yearRow['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-row-cash>{{ $formatRupiah($yearRow['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-row-valuation>{{ $formatRupiah($yearRow['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-row-realized>{{ $formatRupiah($yearRow['total_realization']) }}</td>
                                </tr>
                            @endforeach
                            <tr data-report-filter-empty @if($yearReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="7">Tidak ada data program untuk perbandingan tahun.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="count">{{ number_format($yearReportTotals['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($yearReportTotals['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($yearReportTotals['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($yearReportTotals['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($yearReportTotals['total_realization']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="panel-month" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-month" data-report-panel="month" hidden>
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Per Bulan · {{ $selectedYear }}</h3>
                        <p>Rekap Januari–Desember mengikuti filter tahun, bulan, pilar, status, TPB, dan prioritas.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'month', 'panelId' => 'panel-month'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($summary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($summary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($summary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($summary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table" data-report-filter-table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Bulan</th>
                                <th class="text-right tabular-nums">Jumlah Program</th>
                                <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($monthlyReportRows as $monthRow)
                                <tr data-report-filter-row data-report-filter-sources="{{ json_encode($monthRow['filter_sources']) }}" data-report-filter-count="{{ $monthRow['program_count'] }}" data-report-filter-cash="{{ $monthRow['cash_total'] }}" data-report-filter-valuation="{{ $monthRow['valuation_total'] }}" data-report-filter-realized="{{ $monthRow['total_realization'] }}">
                                    <td data-report-filter-number>{{ $loop->iteration }}</td>
                                    <td>{{ $monthRow['name'] }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-count>{{ number_format($monthRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-cash>{{ $formatRupiah($monthRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-valuation>{{ $formatRupiah($monthRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums" data-report-filter-row-realized>{{ $formatRupiah($monthRow['total_realization']) }}</td>
                                </tr>
                            @endforeach
                            <tr data-report-filter-empty hidden><td class="empty-row" colspan="6">Tidak ada data program pada periode dan filter yang dipilih.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="count">{{ number_format($summary['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($summary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($summary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($summary['actual_realization_total']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section id="panel-region" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-region" data-report-panel="region" hidden>
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Per Wilayah</h3>
                        <p>Pengelompokan memakai nilai lokasi program yang tercatat.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'region', 'panelId' => 'panel-region'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($summary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($summary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($summary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($summary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table" data-report-filter-table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Wilayah</th>
                                <th class="text-right tabular-nums">Jumlah Program</th>
                                <th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th>
                                <th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th>
                                <th class="text-right tabular-nums">Total Realisasi (Rp)</th>
                                <th class="text-right tabular-nums">% Kontribusi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($regionReportRows as $regionRow)
                                <tr data-report-filter-row data-report-filter-sources="{{ json_encode($regionRow['filter_sources']) }}" data-report-filter-count="{{ $regionRow['program_count'] }}" data-report-filter-cash="{{ $regionRow['cash_total'] }}" data-report-filter-valuation="{{ $regionRow['valuation_total'] }}" data-report-filter-realized="{{ $regionRow['total_realization'] }}">
                                    <td data-report-filter-number>{{ $loop->iteration }}</td>
                                    <td>{{ $regionRow['name'] }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-count>{{ number_format($regionRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-cash>{{ $formatRupiah($regionRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-valuation>{{ $formatRupiah($regionRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums" data-report-filter-row-realized>{{ $formatRupiah($regionRow['total_realization']) }}</td>
                                    <td class="number text-right tabular-nums" data-report-filter-row-percent="contribution">{{ number_format($regionRow['contribution_percent'], 1, ',', '.') }}%</td>
                                </tr>
                            @endforeach
                            <tr data-report-filter-empty @if($regionReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="7">Tidak ada data wilayah pada periode dan filter yang dipilih.</td></tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="count">{{ number_format($summary['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($summary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($summary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($summary['actual_realization_total']) }}</td>
                                <td class="number text-right tabular-nums" data-report-filter-total="contribution">{{ $summary['actual_realization_total'] > 0 ? '100,0' : '0,0' }}%</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        <section id="panel-strategy-csv" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-strategy-csv" data-report-panel="strategy-csv" hidden>
                    <div class="program-report-tab-panel-heading">
                        <div>
                            <h3>Program CSV (Creating Shared Value) {{ $selectedYear }}</h3>
                            <p>Daftar program dengan penanda CSV/Creating Shared Value pada data program yang tersedia.</p>
                            <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                        </div>
                        @include('admin.programs.report.partials.export-actions', ['exportType' => 'strategy-csv', 'panelId' => 'panel-strategy-csv'])
                    </div>
                    <div class="program-report-print-summary">
                        <div class="program-report-print-summary-item"><span>Jumlah Program CSV</span><strong data-report-filter-summary="count">{{ number_format($csvReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($csvReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($csvReportSummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($csvReportSummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($csvReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <p class="program-report-note">Klasifikasi memakai penanda CSV/Creating Shared Value yang telah tercatat; tidak ada migration atau klasifikasi baru yang dipaksakan.</p>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table" data-report-filter-table>
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @foreach($csvReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr data-report-filter-row data-report-filter-count="1" data-report-filter-planned="{{ $row['planned_budget'] }}" data-report-filter-cash="{{ $row['cash_amount'] }}" data-report-filter-valuation="{{ $row['valuation_amount'] }}" data-report-filter-realized="{{ $row['total_realization'] }}">
                                        <td data-report-filter-number>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @endforeach
                                <tr data-report-filter-empty @if($csvReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="8">Belum ada program yang ditandai CSV pada data dan filter terpilih.</td></tr>
                            </tbody>
                            <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($csvReportSummary['planned_budget']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($csvReportSummary['cash_total']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($csvReportSummary['valuation_total']) }}</td></tr></tfoot>
                        </table>
                    </div>
                </section>

                <section id="panel-strategy-priority" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-strategy-priority" data-report-panel="strategy-priority" hidden>
                    <div class="program-report-tab-panel-heading">
                        <div>
                            <h3>Report Program Prioritas {{ $selectedYear }}</h3>
                            <p>Rekap gabungan seluruh program yang ditandai sebagai prioritas.</p>
                            <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                        </div>
                        @include('admin.programs.report.partials.export-actions', ['exportType' => 'strategy-priority', 'panelId' => 'panel-strategy-priority'])
                    </div>
                    <div class="program-report-print-summary">
                        <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($priorityReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($priorityReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($priorityReportSummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($priorityReportSummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($priorityReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table" data-report-filter-table>
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>Bidang Prioritas</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @foreach($priorityReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    @php($priorityAreaNames = collect($priorityAreaReports)->filter(fn ($area) => $area['rows']->contains(fn ($areaRow) => $areaRow['program']->id === $program->id))->pluck('title')->implode(', '))
                                    <tr data-report-filter-row data-report-filter-count="1" data-report-filter-planned="{{ $row['planned_budget'] }}" data-report-filter-cash="{{ $row['cash_amount'] }}" data-report-filter-valuation="{{ $row['valuation_amount'] }}" data-report-filter-realized="{{ $row['total_realization'] }}">
                                        <td data-report-filter-number>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $priorityAreaNames ?: 'Prioritas umum' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @endforeach
                                <tr data-report-filter-empty @if($priorityReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="9">Tidak ada program prioritas pada periode dan filter terpilih.</td></tr>
                            </tbody>
                            <tfoot><tr><td colspan="6">TOTAL</td><td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($priorityReportSummary['planned_budget']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($priorityReportSummary['cash_total']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($priorityReportSummary['valuation_total']) }}</td></tr></tfoot>
                        </table>
                    </div>
                </section>

                @foreach($priorityAreaReports as $slug => $priorityArea)
                    <section id="panel-strategy-{{ $slug }}" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-strategy-{{ $slug }}" data-report-panel="strategy-{{ $slug }}" hidden>
                        <div class="program-report-tab-panel-heading">
                            <div>
                                <h3>{{ $priorityArea['title'] }}</h3>
                                <p>Hasil pemetaan menggunakan pilar, TPB, dan informasi program yang tersedia.</p>
                                <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                            </div>
                            @include('admin.programs.report.partials.export-actions', ['exportType' => 'strategy-'.$slug, 'panelId' => 'panel-strategy-'.$slug])
                        </div>
                        <div class="program-report-print-summary">
                            <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($priorityArea['summary']['program_count'], 0, ',', '.') }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($priorityArea['summary']['planned_budget']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($priorityArea['summary']['cash_total']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($priorityArea['summary']['valuation_total']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($priorityArea['summary']['total_realization']) }}</strong></div>
                        </div>
                        <div class="program-report-table-wrap">
                            <table class="program-report-table program-report-report-table" data-report-filter-table>
                                <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                                <tbody>
                                    @foreach($priorityArea['rows'] as $row)
                                        @php($program = $row['program'])
                                        @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                        <tr data-report-filter-row data-report-filter-count="1" data-report-filter-planned="{{ $row['planned_budget'] }}" data-report-filter-cash="{{ $row['cash_amount'] }}" data-report-filter-valuation="{{ $row['valuation_amount'] }}" data-report-filter-realized="{{ $row['total_realization'] }}">
                                            <td data-report-filter-number>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                            <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr data-report-filter-empty @if($priorityArea['rows']->isNotEmpty()) hidden @endif><td class="empty-row" colspan="8">Tidak ada program pada kriteria prioritas bidang ini.</td></tr>
                                </tbody>
                                <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($priorityArea['summary']['planned_budget']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($priorityArea['summary']['cash_total']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($priorityArea['summary']['valuation_total']) }}</td></tr></tfoot>
                            </table>
                        </div>
                    </section>
                @endforeach

                <section id="panel-strategy-non-priority" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-strategy-non-priority" data-report-panel="strategy-non-priority" hidden>
                    <div class="program-report-tab-panel-heading">
                        <div>
                            <h3>Report Program Non-Prioritas</h3>
                            <p>Rekap seluruh program non-prioritas berdasarkan pilar.</p>
                            <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                        </div>
                        @include('admin.programs.report.partials.export-actions', ['exportType' => 'strategy-non-priority', 'panelId' => 'panel-strategy-non-priority'])
                    </div>
                    <div class="program-report-print-summary">
                        <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong data-report-filter-summary="count">{{ number_format($nonPrioritySummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($nonPrioritySummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong data-report-filter-summary="cash">{{ $formatRupiah($nonPrioritySummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong data-report-filter-summary="valuation">{{ $formatRupiah($nonPrioritySummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($nonPrioritySummary['total_realization']) }}</strong></div>
                    </div>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table" data-report-filter-table>
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @foreach($nonPriorityRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr data-report-filter-row data-report-filter-count="1" data-report-filter-planned="{{ $row['planned_budget'] }}" data-report-filter-cash="{{ $row['cash_amount'] }}" data-report-filter-valuation="{{ $row['valuation_amount'] }}" data-report-filter-realized="{{ $row['total_realization'] }}">
                                        <td data-report-filter-number>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @endforeach
                                <tr data-report-filter-empty @if($nonPriorityRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="8">Tidak ada program non-prioritas pada periode dan filter terpilih.</td></tr>
                            </tbody>
                            <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums" data-report-filter-total="planned">{{ $formatRupiah($nonPrioritySummary['planned_budget']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="cash">{{ $formatRupiah($nonPrioritySummary['cash_total']) }}</td><td class="number text-right tabular-nums" data-report-filter-total="valuation">{{ $formatRupiah($nonPrioritySummary['valuation_total']) }}</td></tr></tfoot>
                        </table>
                    </div>
        <section id="panel-sroi" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-sroi" data-report-panel="sroi" hidden>
                    <div class="program-report-tab-panel-heading">
                        <div>
                            <h3 id="report-sroi-title">Program Unggulan {{ $selectedYear }} · SROI</h3>
                            <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                        </div>
                        @include('admin.programs.report.partials.export-actions', ['exportType' => 'sroi', 'panelId' => 'panel-sroi'])
                    </div>
                    <div class="program-report-print-summary">
                        <div class="program-report-print-summary-item"><span>Jumlah Program Unggulan</span><strong data-report-filter-summary="count">{{ number_format($sroiReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Investasi / RKA</span><strong data-report-filter-summary="planned">{{ $formatRupiah($sroiReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong data-report-filter-summary="realized">{{ $formatRupiah($sroiReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <p class="program-report-note">
                        @if($hasSroiFlagColumn)
                            Daftar menggunakan penanda is_unggulan yang tersedia. Kolom rasio/status SROI ditampilkan hanya bila skemanya tersedia.
                        @else
                            Kolom is_unggulan belum tersedia; daftar menggunakan program prioritas sebagai fallback. Status dan rasio SROI belum dapat dianggap telah dihitung.
                        @endif
                    </p>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table" data-report-filter-table>
                            <thead><tr><th>No</th><th>Nama Program</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">Total Realisasi (Rp)</th><th>Status / Rasio SROI</th><th>Catatan Dampak</th></tr></thead>
                            <tbody>
                                @foreach($sroiReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr data-report-filter-row data-report-filter-count="1" data-report-filter-planned="{{ $row['planned_budget'] }}" data-report-filter-cash="{{ $row['cash_amount'] }}" data-report-filter-valuation="{{ $row['valuation_amount'] }}" data-report-filter-realized="{{ $row['total_realization'] }}">
                                        <td data-report-filter-number>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($row['total_realization']) }}</td>
                                        <td><span class="program-report-status is-warning">{{ $row['sroi_status_label'] }}@if($row['sroi_ratio'] !== null) · {{ number_format((float) $row['sroi_ratio'], 2, ',', '.') }}:1 @endif</span></td>
                                        <td>{{ $row['impact_note'] }}</td>
                                    </tr>
                                @endforeach
                                <tr data-report-filter-empty @if($sroiReportRows->isNotEmpty()) hidden @endif><td class="empty-row" colspan="7">Belum ada program unggulan/SROI yang sesuai filter aktif.</td></tr>
                            </tbody>
                            <tfoot><tr><td colspan="4">TOTAL</td><td class="number font-semibold text-right tabular-nums" data-report-filter-total="realized">{{ $formatRupiah($sroiReportSummary['total_realization']) }}</td><td colspan="2"></td></tr></tfoot>
                        </table>
                    </div>
        </section>
        </div>

        <section class="program-report-print-signature" aria-label="Pengesahan laporan">
            <h2 class="text-xl font-bold text-slate-900">Pengesahan Laporan</h2>
            <p class="mt-2 text-sm text-slate-600">Periode {{ $periodLabel }} · Dicetak {{ now()->format('d-m-Y H:i') }}</p>
            <div class="program-report-print-signature-grid">
                <div class="program-report-print-signature-cell">
                    <p>Mengetahui,</p>
                    <p>Pimpinan yang Berwenang</p>
                    <span class="program-report-print-signature-line"></span>
                    <p>Nama dan Jabatan</p>
                </div>
                <div class="program-report-print-signature-cell">
                    <p>Disusun oleh,</p>
                    <p>Unit TJSL</p>
                    <span class="program-report-print-signature-line"></span>
                    <p>Nama dan Jabatan</p>
                </div>
            </div>
        </section>
    </main>

    <script>
        const reportTabButtons = Array.from(document.querySelectorAll('[data-report-tab]'));
        const reportTabPanels = Array.from(document.querySelectorAll('[data-report-panel]'));
        const reportChartPanel = document.querySelector('.program-report-dynamic-chart');
        function activateReportTab(tab, focusTab) {
            reportTabButtons.forEach((button) => {
                const isSelected = button === tab;
                button.setAttribute('aria-selected', String(isSelected));
                button.tabIndex = isSelected ? 0 : -1;
            });
            reportTabPanels.forEach((panel) => {
                panel.hidden = panel.dataset.reportPanel !== tab.dataset.reportTab;
            });
            reportChartPanel.dataset.reportChartType = tab.dataset.reportTab;
            document.dispatchEvent(new CustomEvent('report-chart:change', { detail: { type: tab.dataset.reportTab } }));
            if (focusTab) tab.focus();
            if (window.history?.replaceState) window.history.replaceState(null, '', `#${tab.dataset.reportTab}`);
        }
        reportTabButtons.forEach((tab, index) => {
            tab.addEventListener('click', () => activateReportTab(tab, false));
            tab.addEventListener('keydown', (event) => {
                let nextIndex = index;
                if (event.key === 'ArrowRight') nextIndex = (index + 1) % reportTabButtons.length;
                if (event.key === 'ArrowLeft') nextIndex = (index - 1 + reportTabButtons.length) % reportTabButtons.length;
                if (event.key === 'Home') nextIndex = 0;
                if (event.key === 'End') nextIndex = reportTabButtons.length - 1;
                if (nextIndex !== index) {
                    event.preventDefault();
                    activateReportTab(reportTabButtons[nextIndex], true);
                }
            });
        });
        const initialReportTab = reportTabButtons.find((tab) => tab.dataset.reportTab === window.location.hash.slice(1))
            || reportTabButtons[0];
        if (initialReportTab) activateReportTab(initialReportTab, false);
        function printReport(panelId) {
            const report = document.querySelector('.program-report');
            report.classList.remove('print-total');
            report.classList.add('print-single');
            document.querySelectorAll('.program-report-tab-panel').forEach((panel) => {
                panel.classList.toggle('print-selected', panel.id === panelId);
            });
            window.requestAnimationFrame(() => {
                window.print();
            });
        }
        function printAllReports() {
            const report = document.querySelector('.program-report');
            report.classList.remove('print-single');
            report.classList.add('print-total');
            document.querySelectorAll('.program-report-tab-panel').forEach((panel) => {
                panel.classList.remove('print-selected');
            });
            window.requestAnimationFrame(() => {
                window.print();
            });
        }
        window.addEventListener('afterprint', () => {
            const report = document.querySelector('.program-report');
            report.classList.remove('print-single', 'print-total');
            document.querySelectorAll('.program-report-tab-panel').forEach((panel) => {
                panel.classList.remove('print-selected');
            });
        });
        @if($pillarDetail)
            const pillarDetailSection = document.getElementById('pillar-detail');
            pillarDetailSection?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            pillarDetailSection?.focus({ preventScroll: true });
        @endif
    </script>
</x-layouts.admin>
