<div class="program-report-export-actions flex items-center gap-2.5 whitespace-nowrap">
    @if($openPrintPreview ?? false)
        <a href="{{ $reportExportUrl($exportType, 'print') }}" target="_blank" rel="noopener" class="program-report-button program-report-print-button">Cetak Report</a>
    @else
        <button type="button" class="program-report-button program-report-print-button" onclick="printReport('{{ $panelId }}')">Cetak Report Ini</button>
    @endif
    @include('admin.programs.report.partials.download-dropdown', ['exportType' => $exportType])
</div>
