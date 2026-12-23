<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { size: landscape; margin: 12mm; }
        body { margin: 0; color: #0f172a; font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        .print-toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        .print-toolbar button { border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; padding: 9px 14px; cursor: pointer; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        .print-date { margin: 0 0 14px; color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: middle; }
        th { background: #eff6ff; font-weight: 700; text-align: center; }
        td.number, tbody td:nth-child(n+2):not(:nth-child(2)) { text-align: right; font-variant-numeric: tabular-nums; }
        td.center { text-align: center; }
        .text-left { text-align: left; }
        tfoot td { background: #e2e8f0; font-weight: 700; }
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
    <h1>{{ $title }}</h1>
    <p class="print-date">Tanggal cetak: {{ $generatedAt->format('d-m-Y H:i') }}</p>
    <table>
        <thead>
        <tr>
            @foreach($headers as $header)
                <th>{{ $header }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @forelse($rows as $row)
            <tr>
                @foreach($row as $index => $value)
                    <td class="{{ $index === 0 ? 'center' : 'text-left' }}{{ is_numeric(str_replace(['.', ',', '%'], '', (string) $value)) ? ' number' : '' }}">{{ $value }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($headers) }}" class="center">Tidak ada data untuk ditampilkan.</td></tr>
        @endforelse
        </tbody>
        <tfoot>
        <tr>
            @foreach($totals as $index => $value)
                <td class="{{ $index === 0 ? 'text-left' : 'number' }}">{{ $value }}</td>
            @endforeach
        </tr>
        </tfoot>
    </table>
</body>
</html>
