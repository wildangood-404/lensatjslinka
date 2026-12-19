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
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 6px; vertical-align: top; }
        th { background: #1e3a8a; color: #fff; font-weight: bold; text-align: left; }
        td.number { text-align: right; white-space: nowrap; }
        tfoot td { background: #e2e8f0; font-weight: bold; }
        .empty { color: #64748b; text-align: center; }
    </style>
</head>
<body>
    @foreach($tables as $table)
        <section class="report-section">
            <div class="brand">TJSL INKA</div>
            <h1>{{ $table['title'] }}</h1>
            <p class="filters">Periode {{ $table['periodLabel'] }} · {{ $table['filterSummary'] }}</p>
            <table>
                <thead>
                    <tr>
                        @foreach($table['columns'] as $column)
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse($table['rows'] as $row)
                        <tr>
                            @foreach($row as $index => $value)
                                <td class="{{ in_array($table['columns'][$index]['format'], ['currency', 'integer', 'percentage'], true) ? 'number' : '' }}">
                                    @if($table['columns'][$index]['format'] === 'currency')
                                        {{ number_format((float) $value, 0, ',', '.') }}
                                    @elseif($table['columns'][$index]['format'] === 'integer')
                                        {{ number_format((float) $value, 0, ',', '.') }}
                                    @elseif($table['columns'][$index]['format'] === 'percentage')
                                        {{ number_format((float) $value * 100, 1, ',', '.') }}%
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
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
                                    {{ number_format((float) $value * 100, 1, ',', '.') }}%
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
