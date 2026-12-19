<div class="program-report-export-actions">
    <button type="button" class="program-report-button program-report-print-button" onclick="printReport('{{ $panelId }}')">Cetak Report Ini</button>
    <a href="{{ $reportExportUrl($exportType, 'pdf') }}" class="program-report-button program-report-download-button program-report-download-pdf">Unduh PDF</a>
    <a href="{{ $reportExportUrl($exportType, 'excel') }}" class="program-report-button program-report-download-button program-report-download-excel">Unduh Excel</a>
</div>
