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
        $reportExportUrl = static function (string $type, string $format) use ($reportExportPrefix, $exportFilters): string {
            if ($type === 'program') {
                return route($reportExportPrefix.'.report-program.export.'.$format, $exportFilters);
            }

            return route($reportExportPrefix.'.report-program.export.type', ['type' => $type, 'format' => $format] + $exportFilters);
        };
    @endphp

    <style>
        .program-report{max-width:1500px;margin:0 auto}
        .program-report-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:22px}
        .program-report-actions{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:10px}
        .program-report-button{display:inline-flex;min-height:42px;align-items:center;justify-content:center;border:1px solid #1d4ed8;border-radius:12px;background:#1d4ed8;padding:9px 16px;color:#fff;font-size:14px;font-weight:700;cursor:pointer}
        .program-report-button:hover{background:#1e40af}
        .program-report-export-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px}
        .program-report-download-pdf{border-color:#e11d48;background:#e11d48}
        .program-report-download-pdf:hover{background:#be123c}
        .program-report-download-excel{border-color:#059669;background:#059669}
        .program-report-download-excel:hover{background:#047857}
        .program-report-filter{margin-bottom:20px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:18px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-filter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
        .program-report-field label{display:block;margin-bottom:6px;color:#334155;font-size:13px;font-weight:700}
        .program-report-field select{width:100%;height:42px;border:1px solid #cbd5e1;border-radius:10px;background:#fff;padding:0 12px;color:#0f172a;font:500 14px Poppins,sans-serif}
        .program-report-filter-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:16px}
        .program-report-reset{display:inline-flex;min-height:42px;align-items:center;border:1px solid #cbd5e1;border-radius:12px;background:#fff;padding:9px 16px;color:#334155;font-size:14px;font-weight:700;text-decoration:none}
        .program-report-period{margin:0 0 12px;color:#64748b;font-size:13px}
        .program-report-summary-group{margin:18px 0}
        .program-report-summary-title{margin:0 0 10px;color:#0f172a;font-size:16px;font-weight:800}
        .program-report-kpis{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:16px}
        .program-report-pillar-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
        .program-report-pillar{display:block;border:1px solid #e2e8f0;border-left:5px solid #2563eb;border-radius:16px;background:#fff;padding:15px;color:#0f172a;text-decoration:none;box-shadow:0 2px 6px rgba(15,23,42,.06);transition:transform .15s,box-shadow .15s}
        .program-report-pillar:hover{transform:translateY(-2px);box-shadow:0 8px 18px rgba(15,23,42,.1)}
        .program-report-pillar strong{display:block;font-size:14px}
        .program-report-pillar span{display:block;margin-top:8px;color:#64748b;font-size:12px}
        .program-report-pillar b{display:block;margin-top:5px;font-size:16px}
        .program-report-kpi{min-width:0;min-height:120px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:18px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
        .program-report-kpi span{display:block;color:#64748b;font-size:13px;font-weight:600;line-height:1.45}
        .program-report-kpi strong{display:block;margin-top:12px;color:#0f172a;font-size:24px;line-height:1.2;font-weight:800;font-variant-numeric:tabular-nums;overflow-wrap:anywhere}
        .program-report-kpi small{display:block;margin-top:5px;color:#64748b;font-size:11px}
        .program-report-kpi strong.program-report-kpi-budget{white-space:nowrap;overflow-wrap:normal;font-size:clamp(1rem,2vw,1.5rem)}
        .program-report-kpi.is-primary{border-color:#1E3A8A;background:#1E3A8A}
        .program-report-kpi.is-primary span,.program-report-kpi.is-primary strong,.program-report-kpi.is-primary small{color:#fff}
        .program-report-dynamic-chart{margin:0 0 14px;padding:18px}
        .program-report-dynamic-chart-header{display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px}
        .program-report-dynamic-chart-kicker{margin:0 0 3px;color:#1e3a8a;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase}
        .program-report-dynamic-chart-header h3{margin:0;color:#0f172a;font-size:16px;font-weight:800}
        .program-report-dynamic-chart-header p{margin:4px 0 0;color:#64748b;font-size:12px}
        .program-report-chart-controls{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:8px}
        .program-report-chart-control-group{display:flex;gap:4px;border:1px solid #e2e8f0;border-radius:10px;background:#f8fafc;padding:3px}
        .program-report-chart-control{border:0;border-radius:7px;background:transparent;padding:6px 10px;color:#475569;font:600 11px Poppins,sans-serif;cursor:pointer}
        .program-report-chart-control[aria-pressed="true"]{background:#1e3a8a;color:#fff;box-shadow:0 1px 2px rgba(15,23,42,.16)}
        .program-report-chart-control-group[hidden]{display:none}
        .program-report-chart-canvas-wrap{position:relative;width:100%;height:380px;margin-top:14px}
        .program-report-chart-canvas-wrap[hidden]{display:none}
        .program-report-chart-empty{margin:16px 0 0;color:#64748b;font-size:13px}
        .program-report-card{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:20px;box-shadow:0 2px 6px rgba(15,23,42,.06)}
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
        .program-report-pillar-detail-table{min-width:1050px}
        .program-report-tab-groups{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-bottom:14px}
        .program-report-tab-group{min-width:0;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:16px;box-shadow:0 1px 2px rgba(15,23,42,.08)}
        .program-report-tab-group-title{margin:0 0 12px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
        .program-report-tabs{display:flex;flex-wrap:wrap;gap:8px}
        .program-report-tab{flex:0 0 auto;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;padding:10px 14px;color:#334155;font-size:13px;font-weight:700;cursor:pointer}
        .program-report-tab:hover{background:#f1f5f9}
        .program-report-tab[aria-selected="true"]{border-color:#1e3a8a;background:#1e3a8a;color:#fff;box-shadow:0 1px 2px rgba(15,23,42,.12)}
        @media(min-width:1024px){.program-report-tab-groups{grid-template-columns:repeat(3,minmax(0,1fr))}}
        .program-report-tab-panel[hidden]{display:none!important}
        .program-report-tab-panel{margin-top:14px}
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
        @media(min-width:768px){.program-report-kpis{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(min-width:1024px){.program-report-pillar-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
        @media(max-width:1100px){.program-report-filter-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:760px){.program-report-heading{flex-direction:column}}
        @media(max-width:560px){.program-report-filter-grid,.program-report-pillar-summary{grid-template-columns:1fr}.program-report-heading .program-report-actions{width:100%;justify-content:flex-end}.program-report-button{flex:1}.program-report-pillar-detail-header{flex-direction:column}.program-report-pillar-detail-actions{width:100%;justify-content:stretch}.program-report-tab-panel-heading{align-items:flex-start;flex-direction:column}}
        @media print{
            @page{size:A4 landscape;margin:10mm}
            .admin-header,.admin-sidebar,.admin-mobile-toggle,.admin-overlay,.program-report-filter,.program-report-settings-button,.program-report-print-button,.program-report-download-button{display:none!important}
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
            <div class="program-report-actions">
                <button type="button" class="program-report-button program-report-print-button print:hidden" onclick="printAllReports()">Cetak Total (Semua Report)</button>
                <a href="{{ $reportExportUrl('all', 'pdf') }}" class="program-report-button program-report-download-button program-report-download-pdf">Unduh PDF (Semua Report)</a>
                <a href="{{ $reportExportUrl('all', 'excel') }}" class="program-report-button program-report-download-button program-report-download-excel">Unduh Excel (Semua Report)</a>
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

        <section class="program-report-summary-group" aria-labelledby="pillar-summary-title">
            <h2 id="pillar-summary-title" class="program-report-summary-title">Pilar</h2>
            <div class="program-report-pillar-grid grid grid-cols-2 lg:grid-cols-4 gap-4">
                @foreach($pillarSummaries as $pillarSummary)
                    <a class="program-report-pillar" style="border-left-color:{{ $pillarSummary['pillar']->color_hex ?: '#2563eb' }}" href="{{ route($reportRouteName, ['tahun' => $selectedYear, 'bulan' => $selectedMonth, 'status' => $selectedStatus, 'tpb_dashboard_id' => $selectedTpb, 'is_program_prioritas' => $selectedPriority, 'pilar_detail_id' => $pillarSummary['pillar']->id]) }}#pillar-detail">
                        <strong>{{ $pillarSummary['pillar']->name }}</strong>
                        <span>{{ number_format($pillarSummary['total'], 0, ',', '.') }} program pada periode</span>
                        <b>{{ $formatRupiah($pillarSummary['realized']) }}</b>
                        <span>Lihat rincian program per pilar</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="program-report-summary-group" aria-labelledby="program-summary-title">
            <h2 id="program-summary-title" class="program-report-summary-title">Program TJSL</h2>
            <div id="program-report-summary" class="program-report-kpis grid grid-cols-1 md:grid-cols-3 gap-4" aria-label="Ringkasan Report Program">
                <article class="program-report-kpi is-primary"><span>Total Program TJSL</span><strong>{{ number_format($summary['program_count'], 0, ',', '.') }} program</strong><small>Program dalam hasil filter</small></article>
                <article class="program-report-kpi"><span>Pagu RKA TPB</span><strong class="program-report-kpi-budget whitespace-nowrap text-xl lg:text-2xl">{{ $formatRupiah($summary['rka_budget']) }}</strong><small>Periode {{ $selectedMonth === null ? 'Januari-Desember' : $months[$selectedMonth] }} {{ $selectedYear }}</small></article>
                <article class="program-report-kpi"><span>Total Realisasi Program</span><strong>{{ $formatRupiah($summary['actual_realization_total']) }}</strong><small>Realisasi (Dana TJSL) ditambah Realisasi (Valuasi)</small></article>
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
                            @forelse($pillarDetailRows as $row)
                                @php
                                    $program = $row['program'];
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
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td class="whitespace-nowrap">{{ $row['date'] }}</td>
                                    <td>{{ $program->nama_program }}</td>
                                    <td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                    <td>
                                        <span class="program-report-status {{ $program->is_program_prioritas ? 'is-active' : '' }}">
                                            {{ $program->is_program_prioritas ? 'Prioritas' : 'Non-Prioritas' }}
                                        </span>
                                    </td>
                                    <td><span class="program-report-status {{ $statusClass }}">{{ $row['status_label'] }}</span></td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($row['total_realization']) }}</td>
                                    <td><a class="program-report-reset whitespace-nowrap" href="{{ route($programDetailRouteName, $program) }}">Lihat Detail</a></td>
                                </tr>
                            @empty
                                <tr><td class="empty-row" colspan="10">Tidak ada program pada pilar dan filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6">TOTAL</td>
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
            <div class="program-report-tab-groups grid grid-cols-1 lg:grid-cols-3 gap-4">
                <section class="program-report-tab-group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-[#1E3A8A]">Rekap Utama &amp; Dimensi</h3>
                    <div class="program-report-tabs flex flex-wrap gap-2" role="tablist" aria-label="Rekap Utama dan Dimensi">
                        <button id="tab-program" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="true" aria-controls="panel-program" data-report-tab="program">Report Program TJSL</button>
                        <button id="tab-tpb" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-tpb" data-report-tab="tpb" tabindex="-1">Report Per TPB</button>
                        <button id="tab-year" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-year" data-report-tab="year" tabindex="-1">Report Per Tahun</button>
                        <button id="tab-month" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-month" data-report-tab="month" tabindex="-1">Report Per Bulan</button>
                        <button id="tab-region" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-region" data-report-tab="region" tabindex="-1">Report Per Wilayah</button>
                    </div>
                </section>
                <section class="program-report-tab-group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-slate-700">CSV &amp; Program Prioritas</h3>
                    <div class="program-report-tabs flex flex-wrap gap-2" role="tablist" aria-label="CSV dan Program Prioritas">
                        <button id="tab-strategy-csv" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-csv" data-report-tab="strategy-csv" tabindex="-1">Program CSV {{ $selectedYear }}</button>
                        <button id="tab-strategy-priority" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-priority" data-report-tab="strategy-priority" tabindex="-1">Program Prioritas {{ $selectedYear }}</button>
                        <button id="tab-strategy-pendidikan" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-pendidikan" data-report-tab="strategy-pendidikan" tabindex="-1">Prioritas Pendidikan</button>
                        <button id="tab-strategy-lingkungan" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-lingkungan" data-report-tab="strategy-lingkungan" tabindex="-1">Prioritas Lingkungan</button>
                        <button id="tab-strategy-umk" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-umk" data-report-tab="strategy-umk" tabindex="-1">Prioritas Pengembangan UMK</button>
                        <button id="tab-strategy-non-priority" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-strategy-non-priority" data-report-tab="strategy-non-priority" tabindex="-1">Program Non-Prioritas</button>
                    </div>
                </section>
                <section class="program-report-tab-group rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <h3 class="program-report-tab-group-title text-xs font-bold uppercase tracking-wider mb-3 text-[#14B8A6]">Dampak &amp; Program Unggulan</h3>
                    <div class="program-report-tabs flex flex-wrap gap-2" role="tablist" aria-label="Dampak dan Program Unggulan">
                        <button id="tab-sroi" class="program-report-tab bg-slate-50 border border-slate-200 text-slate-700 hover:bg-slate-100" type="button" role="tab" aria-selected="false" aria-controls="panel-sroi" data-report-tab="sroi" tabindex="-1">Program Unggulan {{ $selectedYear }} (SROI)</button>
                    </div>
                </section>
            </div>

            <section class="program-report-card program-report-dynamic-chart" aria-labelledby="report-chart-title" aria-live="polite">
                <header class="program-report-dynamic-chart-header">
                    <div>
                        <p class="program-report-dynamic-chart-kicker">Grafik Ringkasan Dinamis</p>
                        <h3 id="report-chart-title" data-report-chart-title>Perbandingan RKA vs Total Realisasi</h3>
                        <p data-report-chart-description>Per program kerja pada filter aktif.</p>
                    </div>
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
                <div class="program-report-chart-canvas-wrap relative h-[380px] w-full" data-report-chart-canvas-wrap>
                    <canvas role="img" aria-label="Grafik ringkasan berdasarkan tab aktif" data-report-chart-canvas></canvas>
                </div>
                <p class="program-report-chart-empty" hidden data-report-chart-empty>Tidak ada data untuk ditampilkan pada tab ini.</p>
            </section>
            <script type="application/json" data-report-chart-data>@json($reportChartData)</script>
            <script type="application/json" data-report-chart-definitions>@json($reportChartDefinitions)</script>

            <section id="panel-program" class="program-report-card program-report-tab-panel" role="tabpanel" aria-labelledby="tab-program" data-report-panel="program">
                <div class="program-report-tab-panel-heading">
                    <div>
                        <h3>Report Program TJSL</h3>
                        <p>Rincian program sesuai periode dan filter aktif.</p>
                        <p class="program-report-print-period">Periode {{ $periodLabel }} · {{ $filterSummary }}</p>
                    </div>
                    @include('admin.programs.report.partials.export-actions', ['exportType' => 'program', 'panelId' => 'panel-program'])
                </div>
                <div class="program-report-print-summary">
                    <div class="program-report-print-summary-item"><span>Jumlah Program Kerja</span><strong>{{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($programKerjaReportSummary['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($programKerjaReportSummary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($programKerjaReportSummary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($programKerjaReportSummary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table">
                        <thead>
                            <tr>
                                <th>No</th>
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
                        <tbody>
                            @forelse($programKerjaReportRows as $row)
                                @php
                                    $programKerja = $row['program_kerja'];
                                    $plannedBudget = (float) $row['planned_budget'];
                                    $totalRealization = (float) $row['total_realization'];
                                    $realizationPercent = $plannedBudget > 0
                                        ? $totalRealization / $plannedBudget * 100
                                        : 0;
                                @endphp
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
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
                                    <td class="number text-right tabular-nums">{{ number_format($realizationPercent, 1, ',', '.') }}%</td>
                                </tr>
                            @empty
                                <tr><td class="empty-row" colspan="10">Tidak ada program pada periode dan filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5">TOTAL ({{ number_format($programKerjaReportSummary['program_count'], 0, ',', '.') }} program kerja)</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($programKerjaReportSummary['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($programKerjaReportSummary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($programKerjaReportSummary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($programKerjaReportSummary['actual_realization_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $programKerjaReportSummary['planned_budget'] > 0 ? number_format($programKerjaReportSummary['actual_realization_total'] / $programKerjaReportSummary['planned_budget'] * 100, 1, ',', '.').'%' : '0,0%' }}</td>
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
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($tpbReportTotals['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Pagu RKA</span><strong>{{ $formatRupiah($tpbReportTotals['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($tpbReportTotals['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($tpbReportTotals['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($tpbReportTotals['total_realization']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>% Serapan</span><strong>{{ number_format($tpbReportTotals['absorption_percent'], 1, ',', '.') }}%</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table">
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
                            @forelse($tpbReportRows as $tpbRow)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $tpbRow['nomor'] }}{{ $tpbRow['nomor'] !== '' ? ' — ' : '' }}{{ $tpbRow['name'] }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($tpbRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($tpbRow['planned_budget']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($tpbRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($tpbRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($tpbRow['total_realization']) }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($tpbRow['absorption_percent'], 1, ',', '.') }}%</td>
                                </tr>
                            @empty
                                <tr><td class="empty-row" colspan="8">Tidak ada alokasi TPB pada periode dan filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums">{{ number_format($tpbReportTotals['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($tpbReportTotals['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($tpbReportTotals['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($tpbReportTotals['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($tpbReportTotals['total_realization']) }}</td>
                                <td class="number text-right tabular-nums">{{ number_format($tpbReportTotals['absorption_percent'], 1, ',', '.') }}%</td>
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
                    <div class="program-report-print-summary-item"><span>Total Program</span><strong>{{ number_format($yearReportTotals['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($yearReportTotals['planned_budget']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($yearReportTotals['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi (Valuasi)</span><strong>{{ $formatRupiah($yearReportTotals['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($yearReportTotals['total_realization']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table">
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
                            @forelse($yearReportRows as $yearRow)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $yearRow['year'] }}{{ $yearRow['year'] === $selectedYear ? ' · Tahun terpilih' : '' }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($yearRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($yearRow['planned_budget']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($yearRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($yearRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($yearRow['total_realization']) }}</td>
                                </tr>
                            @empty
                                <tr><td class="empty-row" colspan="7">Tidak ada data program untuk perbandingan tahun.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums">{{ number_format($yearReportTotals['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($yearReportTotals['planned_budget']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($yearReportTotals['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($yearReportTotals['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($yearReportTotals['total_realization']) }}</td>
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
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($summary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($summary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($summary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($summary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table">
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
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $monthRow['name'] }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($monthRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($monthRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($monthRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($monthRow['total_realization']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums">{{ number_format($summary['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($summary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($summary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($summary['actual_realization_total']) }}</td>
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
                    <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($summary['program_count'], 0, ',', '.') }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($summary['cash_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($summary['valuation_total']) }}</strong></div>
                    <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($summary['actual_realization_total']) }}</strong></div>
                </div>
                <div class="program-report-table-wrap">
                    <table class="program-report-table program-report-report-table">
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
                            @forelse($regionReportRows as $regionRow)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $regionRow['name'] }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($regionRow['program_count'], 0, ',', '.') }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($regionRow['cash_total']) }}</td>
                                    <td class="number text-right tabular-nums">{{ $formatRupiah($regionRow['valuation_total']) }}</td>
                                    <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($regionRow['total_realization']) }}</td>
                                    <td class="number text-right tabular-nums">{{ number_format($regionRow['contribution_percent'], 1, ',', '.') }}%</td>
                                </tr>
                            @empty
                                <tr><td class="empty-row" colspan="7">Tidak ada data wilayah pada periode dan filter yang dipilih.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">TOTAL</td>
                                <td class="number text-right tabular-nums">{{ number_format($summary['program_count'], 0, ',', '.') }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($summary['cash_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $formatRupiah($summary['valuation_total']) }}</td>
                                <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($summary['actual_realization_total']) }}</td>
                                <td class="number text-right tabular-nums">{{ $summary['actual_realization_total'] > 0 ? '100,0' : '0,0' }}%</td>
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
                        <div class="program-report-print-summary-item"><span>Jumlah Program CSV</span><strong>{{ number_format($csvReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($csvReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($csvReportSummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($csvReportSummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($csvReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <p class="program-report-note">Klasifikasi memakai penanda CSV/Creating Shared Value yang telah tercatat; tidak ada migration atau klasifikasi baru yang dipaksakan.</p>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table">
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @forelse($csvReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr>
                                        <td>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="8">Belum ada program yang ditandai CSV pada data dan filter terpilih.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums">{{ $formatRupiah($csvReportSummary['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($csvReportSummary['cash_total']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($csvReportSummary['valuation_total']) }}</td></tr></tfoot>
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
                        <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($priorityReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($priorityReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($priorityReportSummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($priorityReportSummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($priorityReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table">
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>Bidang Prioritas</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @forelse($priorityReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    @php($priorityAreaNames = collect($priorityAreaReports)->filter(fn ($area) => $area['rows']->contains(fn ($areaRow) => $areaRow['program']->id === $program->id))->pluck('title')->implode(', '))
                                    <tr>
                                        <td>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $priorityAreaNames ?: 'Prioritas umum' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="9">Tidak ada program prioritas pada periode dan filter terpilih.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><td colspan="6">TOTAL</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityReportSummary['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityReportSummary['cash_total']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityReportSummary['valuation_total']) }}</td></tr></tfoot>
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
                            <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($priorityArea['summary']['program_count'], 0, ',', '.') }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($priorityArea['summary']['planned_budget']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($priorityArea['summary']['cash_total']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($priorityArea['summary']['valuation_total']) }}</strong></div>
                            <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($priorityArea['summary']['total_realization']) }}</strong></div>
                        </div>
                        <div class="program-report-table-wrap">
                            <table class="program-report-table program-report-report-table">
                                <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                                <tbody>
                                    @forelse($priorityArea['rows'] as $row)
                                        @php($program = $row['program'])
                                        @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                        <tr>
                                            <td>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                            <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td class="empty-row" colspan="8">Tidak ada program pada kriteria prioritas bidang ini.</td></tr>
                                    @endforelse
                                </tbody>
                                <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityArea['summary']['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityArea['summary']['cash_total']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($priorityArea['summary']['valuation_total']) }}</td></tr></tfoot>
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
                        <div class="program-report-print-summary-item"><span>Jumlah Program</span><strong>{{ number_format($nonPrioritySummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total RKA</span><strong>{{ $formatRupiah($nonPrioritySummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Dana TJSL)</span><strong>{{ $formatRupiah($nonPrioritySummary['cash_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Realisasi (Valuasi)</span><strong>{{ $formatRupiah($nonPrioritySummary['valuation_total']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($nonPrioritySummary['total_realization']) }}</strong></div>
                    </div>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table">
                            <thead><tr><th>No</th><th>Nama Program</th><th>CID / NON CID</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">RKA (Rp)</th><th class="text-right tabular-nums">Realisasi (Dana TJSL) (Rp)</th><th class="text-right tabular-nums">Realisasi (Valuasi) (Rp)</th></tr></thead>
                            <tbody>
                                @forelse($nonPriorityRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr>
                                        <td>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->jenis_cid ?: '—' }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['planned_budget']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['cash_amount']) }}</td>
                                        <td class="number text-right tabular-nums">{{ $formatRupiah($row['valuation_amount']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="8">Tidak ada program non-prioritas pada periode dan filter terpilih.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><td colspan="5">TOTAL</td><td class="number text-right tabular-nums">{{ $formatRupiah($nonPrioritySummary['planned_budget']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($nonPrioritySummary['cash_total']) }}</td><td class="number text-right tabular-nums">{{ $formatRupiah($nonPrioritySummary['valuation_total']) }}</td></tr></tfoot>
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
                        <div class="program-report-print-summary-item"><span>Jumlah Program Unggulan</span><strong>{{ number_format($sroiReportSummary['program_count'], 0, ',', '.') }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Investasi / RKA</span><strong>{{ $formatRupiah($sroiReportSummary['planned_budget']) }}</strong></div>
                        <div class="program-report-print-summary-item"><span>Total Realisasi</span><strong>{{ $formatRupiah($sroiReportSummary['total_realization']) }}</strong></div>
                    </div>
                    <p class="program-report-note">
                        @if($hasSroiFlagColumn)
                            Daftar menggunakan penanda is_unggulan yang tersedia. Kolom rasio/status SROI ditampilkan hanya bila skemanya tersedia.
                        @else
                            Kolom is_unggulan belum tersedia; daftar menggunakan program prioritas sebagai fallback. Status dan rasio SROI belum dapat dianggap telah dihitung.
                        @endif
                    </p>
                    <div class="program-report-table-wrap">
                        <table class="program-report-table program-report-report-table">
                            <thead><tr><th>No</th><th>Nama Program</th><th>Pilar</th><th>TPB</th><th class="text-right tabular-nums">Total Realisasi (Rp)</th><th>Status / Rasio SROI</th><th>Catatan Dampak</th></tr></thead>
                            <tbody>
                                @forelse($sroiReportRows as $row)
                                    @php($program = $row['program'])
                                    @php($tpbNames = $row['tpb_allocations']->map(fn ($allocation) => $allocation->tpb?->nomor_tpb)->filter()->unique()->values())
                                    <tr>
                                        <td>{{ $loop->iteration }}</td><td>{{ $program->nama_program }}</td><td>{{ $program->pillar?->name ?? '—' }}</td><td>{{ $tpbNames->implode(', ') ?: '—' }}</td>
                                        <td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($row['total_realization']) }}</td>
                                        <td><span class="program-report-status is-warning">{{ $row['sroi_status_label'] }}@if($row['sroi_ratio'] !== null) · {{ number_format((float) $row['sroi_ratio'], 2, ',', '.') }}:1 @endif</span></td>
                                        <td>{{ $row['impact_note'] }}</td>
                                    </tr>
                                @empty
                                    <tr><td class="empty-row" colspan="7">Belum ada program unggulan/SROI yang sesuai filter aktif.</td></tr>
                                @endforelse
                            </tbody>
                            <tfoot><tr><td colspan="4">TOTAL</td><td class="number font-semibold text-right tabular-nums">{{ $formatRupiah($sroiReportSummary['total_realization']) }}</td><td colspan="2"></td></tr></tfoot>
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
