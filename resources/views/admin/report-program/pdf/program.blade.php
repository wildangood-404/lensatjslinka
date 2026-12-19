<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Report Program TJSL</title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { color: #0f172a; font-family: "DejaVu Sans", sans-serif; font-size: 8px; }
        .heading { width: 100%; margin-bottom: 10px; text-align: center; }
        .heading .brand { color: #000000; font-size: 11px; font-weight: bold; letter-spacing: 1px; }
        .heading h1 { margin: 3px 0; color: #1e3a8a; font-size: 17px; }
        .heading p { margin: 2px 0; color: #475569; font-size: 8px; }
        table.report { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .report th, .report td { border: 1px solid #94a3b8; padding: 4px 3px; vertical-align: top; overflow-wrap: anywhere; }
        .report th { background: #dbeafe; color: #1e3a8a; font-size: 7px; text-align: center; }
        .report td.number { text-align: right; white-space: nowrap; }
        .report tfoot td { background: #f1f5f9; font-weight: bold; }
        .report .empty { padding: 10px; text-align: center; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <header class="heading">
        <div class="brand">TJSL INKA</div>
        <h1>Report Program TJSL</h1>
        <p>Periode {{ $periodLabel }}</p>
        <p>{{ $filterSummary }}</p>
    </header>

    <table class="report">
        <colgroup>
            <col style="width: 4%">
            <col style="width: 18%">
            <col style="width: 8%">
            <col style="width: 9%">
            <col style="width: 10%">
            <col style="width: 9%">
            <col style="width: 11%">
            <col style="width: 10%">
            <col style="width: 12%">
            <col style="width: 9%">
        </colgroup>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Program Kerja</th>
                <th>CID / NON CID</th>
                <th>Pilar</th>
                <th>TPB</th>
                <th>RKA (Rp)</th>
                <th>Realisasi (Dana TJSL) (Rp)</th>
                <th>Realisasi (Valuasi) (Rp)</th>
                <th>Total Realisasi (Rp)</th>
                <th>% Realisasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $index => $row)
                @php
                    $programKerja = $row['program_kerja'];
                    $plannedBudget = (float) $row['planned_budget'];
                    $totalRealization = (float) $row['total_realization'];
                @endphp
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $programKerja->nama_program_kerja }}</td>
                    <td>{{ $programKerja->jenis_program }}</td>
                    <td>{{ $programKerja->pilar }}</td>
                    <td>TPB {{ $programKerja->no_tpb }}</td>
                    <td class="number">Rp {{ number_format($plannedBudget, 0, ',', '.') }}</td>
                    <td class="number">Rp {{ number_format((float) $row['cash_amount'], 0, ',', '.') }}</td>
                    <td class="number">Rp {{ number_format((float) $row['valuation_amount'], 0, ',', '.') }}</td>
                    <td class="number">Rp {{ number_format($totalRealization, 0, ',', '.') }}</td>
                    <td class="number">{{ number_format($plannedBudget > 0 ? $totalRealization / $plannedBudget * 100 : 0, 1, ',', '.') }}%</td>
                </tr>
            @empty
                <tr><td class="empty" colspan="10">Tidak ada program pada periode dan filter yang dipilih.</td></tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5">TOTAL ({{ number_format((int) $summary['program_count'], 0, ',', '.') }} program kerja)</td>
                <td class="number">Rp {{ number_format((float) $summary['planned_budget'], 0, ',', '.') }}</td>
                <td class="number">Rp {{ number_format((float) $summary['cash_total'], 0, ',', '.') }}</td>
                <td class="number">Rp {{ number_format((float) $summary['valuation_total'], 0, ',', '.') }}</td>
                <td class="number">Rp {{ number_format((float) $summary['actual_realization_total'], 0, ',', '.') }}</td>
                <td class="number">{{ number_format((float) $summary['planned_budget'] > 0 ? (float) $summary['actual_realization_total'] / (float) $summary['planned_budget'] * 100 : 0, 1, ',', '.') }}%</td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
