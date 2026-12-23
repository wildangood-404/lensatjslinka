<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }}</title>
    <style>
        @page { size: A4 landscape; margin: 18px; }
        body { color: #0f172a; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .report-section { page-break-after: always; }
        .report-section:last-child { page-break-after: auto; }
        .brand { color: #000000; font-size: 10px; font-weight: bold; letter-spacing: 1px; }
        h1 { margin: 4px 0; font-size: 18px; }
        .filters { margin: 0 0 12px; color: #475569; font-size: 9px; }
        .print-toolbar { display: flex; justify-content: flex-end; margin-bottom: 12px; }
        .print-toolbar button { border: 0; border-radius: 6px; background: #1d4ed8; color: #fff; padding: 8px 12px; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        th { background: #1e3a8a; color: #fff; font-weight: bold; text-align: left; }
        th.priority, td.priority { max-width: 150px; overflow-wrap: anywhere; white-space: normal; }
        td.number { text-align: right; white-space: nowrap; }
        tr.subtotal td { background: #f1f5f9; font-weight: bold; }
        tfoot td { background: #e2e8f0; font-weight: bold; }
        .empty { color: #64748b; text-align: center; }
        @media print { .print-toolbar { display: none; } thead { display: table-header-group; } tr { break-inside: avoid; } }
    </style>
</head>
<body>
    @if($printPreview ?? false)
        <div class="print-toolbar"><button type="button" onclick="window.print()">Cetak</button></div>
    @endif
    @foreach($tables as $table)
        <section class="report-section">
            <div class="brand">TJSL INKA</div>
            <h1>{{ $table['title'] }}</h1>
            <p class="filters">Periode {{ $table['periodLabel'] }} · {{ $table['filterSummary'] }}</p>
            <table>
                <thead>
                    <tr>
                        @foreach($table['columns'] as $column)
                            @if($column['label'] === 'Prioritas')
                                <th class="priority">{{ $column['label'] }}</th>
                            @else
                                <th>{{ $column['label'] }}</th>
                            @endif
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($table['rows'] as $rowIndex => $row)
                        @php($isSubtotal = ($table['rowTypes'][$rowIndex] ?? 'data') === 'subtotal')
                        @php($rowSpan = (int) ($table['rowSpans'][$rowIndex] ?? 1))
                        <tr @if($isSubtotal) class="subtotal" @endif>
                            @if($isSubtotal)
                                <td colspan="{{ $table['totalLabelSpan'] }}">{{ $row[0] }}</td>
                                @foreach(array_slice($row, $table['totalLabelSpan']) as $offset => $value)
                                    @php($columnIndex = $table['totalLabelSpan'] + $offset)
                                    <td class="{{ in_array($table['columns'][$columnIndex]['format'], ['currency', 'integer', 'percentage'], true) ? 'number' : '' }}">
                                        @if($table['columns'][$columnIndex]['format'] === 'currency' || $table['columns'][$columnIndex]['format'] === 'integer')
                                            {{ number_format((float) $value, 0, ',', '.') }}
                                        @elseif($table['columns'][$columnIndex]['format'] === 'percentage')
                                            {{ number_format((float) $value * 100, (int) ($table['columns'][$columnIndex]['precision'] ?? 1), ',', '.') }}%
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            @else
                                @foreach($row as $index => $value)
                                    @if($index === 1 && $table['type'] === 'detail-program' && $rowSpan === 0)
                                        @continue
                                    @endif
                                    <td
                                        @if($index === 1 && $table['type'] === 'detail-program' && $rowSpan > 1) rowspan="{{ $rowSpan }}" @endif
                                        class="{{ in_array($table['columns'][$index]['format'], ['currency', 'integer', 'percentage'], true) ? 'number' : '' }}{{ $index === 1 && $table['type'] === 'detail-program' ? ' align-top' : '' }}{{ $table['columns'][$index]['label'] === 'Prioritas' ? ' priority' : '' }}"
                                    >
                                        @if($table['columns'][$index]['format'] === 'currency' || $table['columns'][$index]['format'] === 'integer')
                                            {{ number_format((float) $value, 0, ',', '.') }}
                                        @elseif($table['columns'][$index]['format'] === 'percentage')
                                            {{ number_format((float) $value * 100, (int) ($table['columns'][$index]['precision'] ?? 1), ',', '.') }}%
                                        @else
                                            {{ $value }}
                                        @endif
                                    </td>
                                @endforeach
                            @endif
                        </tr>
                    @empty
                        <tr><td class="empty" colspan="{{ count($table['columns']) }}">{{ $table['emptyMessage'] ?? 'Tidak ada data.' }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="{{ $table['totalLabelSpan'] }}">{{ $table['totalLabel'] }}</td>
                        @foreach($table['totalValues'] as $index => $value)
                            @php($column = $table['columns'][$table['totalLabelSpan'] + $index])
                            <td class="{{ in_array($column['format'], ['currency', 'integer', 'percentage'], true) ? 'number' : '' }}">
                                @if($value === null)
                                    &nbsp;
                                @elseif($column['format'] === 'currency' || $column['format'] === 'integer')
                                    {{ number_format((float) $value, 0, ',', '.') }}
                                @elseif($column['format'] === 'percentage')
                                    {{ number_format((float) $value * 100, (int) ($column['precision'] ?? 1), ',', '.') }}%
                                @else
                                    {{ $value }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </section>
    @endforeach
</body>
</html>
