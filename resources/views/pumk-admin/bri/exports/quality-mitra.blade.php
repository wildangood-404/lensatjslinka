<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }}</title>
    <style>
        @page { size: landscape; margin: 12mm; }
        body { margin: 0; color: #0f172a; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .print-toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        .print-toolbar button { border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; padding: 9px 14px; cursor: pointer; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        .period { margin: 0 0 14px; color: #475569; }
        .summary { display: table; width: 100%; margin-bottom: 14px; border-collapse: separate; border-spacing: 8px 0; }
        .summary-item { display: table-cell; width: 33.333%; border: 1px solid #cbd5e1; border-radius: 8px; background: #f8fafc; padding: 10px; }
        .summary-item span { display: block; color: #64748b; font-size: 10px; }
        .summary-item strong { display: block; margin-top: 4px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: middle; }
        th { background: #eff6ff; font-weight: 700; text-align: center; }
        td.number { text-align: right; white-space: nowrap; }
        td.center { text-align: center; }
        .text-left { text-align: left; }
        tfoot td { background: #f1f5f9; font-weight: 700; }
        @media print {
            .print-toolbar { display: none !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    @if($printPreview)
        <div class="print-toolbar">
            <button type="button" onclick="window.print()">Cetak</button>
        </div>
    @endif

    <h1>{{ $documentTitle }}</h1>
    <p class="period">Periode laporan: <strong>{{ $periodLabel }}</strong></p>
    <div class="summary">
        <div class="summary-item"><span>Jumlah UMKM</span><strong>{{ number_format($mitraCount, 0, ',', '.') }}</strong></div>
        <div class="summary-item"><span>Total Nilai Realisasi (Penyaluran)</span><strong>Rp {{ number_format((float) $realizationTotal, 0, ',', '.') }}</strong></div>
        <div class="summary-item"><span>Total Outstanding / Piutang</span><strong>Rp {{ number_format((float) $outstandingTotal, 0, ',', '.') }}</strong></div>
    </div>

    <table>
        <thead>
        <tr>
            <th>No</th>
            <th>Nama UMKM / Mitra</th>
            <th>Unit BRI</th>
            <th>KC BRI</th>
            <th>Sektor Usaha</th>
            <th>Nilai Realisasi (Rp)</th>
            <th>Outstanding / Piutang (Rp)</th>
        </tr>
        </thead>
        <tbody>
        @forelse($partners as $index => $partner)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td class="text-left">{{ $partner['nama_mitra'] }}</td>
                <td class="text-left">{{ $partner['unit_bri'] }}</td>
                <td class="text-left">{{ $partner['kc_bri'] }}</td>
                <td class="text-left">{{ $partner['sektor_usaha'] }}</td>
                <td class="number">Rp {{ number_format((float) $partner['nilai_realisasi'], 0, ',', '.') }}</td>
                <td class="number">Rp {{ number_format((float) $partner['outstanding'], 0, ',', '.') }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="center">Tidak ada mitra pada kategori ini.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            <td colspan="5" class="text-left">Total</td>
            <td class="number">Rp {{ number_format((float) $realizationTotal, 0, ',', '.') }}</td>
            <td class="number">Rp {{ number_format((float) $outstandingTotal, 0, ',', '.') }}</td>
        </tr>
        </tfoot>
    </table>
</body>
</html>
