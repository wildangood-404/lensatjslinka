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
        h2 { margin: 18px 0 10px; font-size: 16px; break-after: avoid; }
        .print-date { margin: 0 0 14px; color: #64748b; }
        .summary-grid { display: table; width: 100%; border-spacing: 8px 0; }
        .summary-card { display: table-cell; width: 25%; border: 1px solid #cbd5e1; border-radius: 8px; padding: 10px; background: #f8fafc; }
        .summary-card span { display: block; color: #64748b; }
        .summary-card strong { display: block; margin-top: 5px; font-size: 14px; }
        .section-block { break-before: page; }
        .section-block:first-of-type { break-before: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 8px; vertical-align: middle; }
        th { background: #eff6ff; font-weight: 700; text-align: center; }
        td.number { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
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
        <div class="print-toolbar"><button type="button" onclick="window.print()">Cetak</button></div>
    @endif
    <h1>{{ $title }}</h1>
    <p class="print-date">Tanggal cetak: {{ $generatedAt->format('d-m-Y H:i') }}</p>

    <section class="section-block">
        <h2>{{ $blocks['summary']['title'] }}</h2>
        <div class="summary-grid">
            @foreach($blocks['summary']['items'] as $item)
                <div class="summary-card"><span>{{ $item[0] }}</span><strong>{{ is_int($item[1]) ? number_format($item[1], 0, ',', '.') : $item[1] }}</strong></div>
            @endforeach
        </div>
        <p>{{ $blocks['summary']['note'] }}</p>
    </section>

    @foreach(['quality', 'reschedule', 'wilayah', 'sektor', 'mitra'] as $blockName)
        @php($block = $blocks[$blockName])
        <section class="section-block">
            <h2>{{ $block['title'] }}</h2>
            <table>
                <thead><tr>@foreach($block['headers'] as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse($block['rows'] as $row)
                    <tr>@foreach($row as $index => $value)<td class="{{ $index === 0 ? 'text-left' : 'number' }}">{{ $value }}</td>@endforeach</tr>
                @empty
                    <tr><td class="center" colspan="{{ count($block['headers']) }}">Tidak ada data untuk ditampilkan.</td></tr>
                @endforelse
                </tbody>
                <tfoot><tr>@foreach($block['totals'] as $index => $value)<td class="{{ $index === 0 ? 'text-left' : 'number' }}">{{ $value }}</td>@endforeach</tr></tfoot>
            </table>
        </section>
    @endforeach
</body>
</html>
