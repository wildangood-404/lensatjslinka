@props([
    'result',
    'identityLabel' => 'Identitas Data',
    'title' => 'Hasil Impor',
    'subtitle' => null,
])

@php
    $validCount = $result['valid'] ?? $result['imported'];
    $warningCount = $result['warning'] ?? 0;
    $detailRows = collect($result['rows'] ?? []);

    foreach (($result['warning_rows'] ?? []) as $warningRow) {
        $warningRow['status'] = 'Catatan';
        $detailRows->push($warningRow);
    }

    $detailRows = $detailRows->sortBy('row')->values();
@endphp

<section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-live="polite">
    <h2 class="text-xl font-bold text-slate-900">{{ $title }}</h2>
    @if($subtitle)
        <p class="mt-1 text-sm text-slate-600">{{ $subtitle }}</p>
    @endif
    <p class="mt-2 text-sm text-slate-600">Berhasil diimpor: <strong>{{ $result['imported'] }}</strong> total</p>
    @if(isset($result['pesan']))
        <p class="mt-1 text-sm text-slate-600">{{ $result['pesan'] }}</p>
    @endif

    <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl bg-emerald-50 p-4">
            <span class="text-sm text-emerald-800">Berhasil diimpor (valid penuh)</span>
            <strong class="mt-1 block text-2xl text-emerald-950">{{ $validCount }}</strong>
        </div>
        <div class="rounded-xl bg-amber-50 p-4">
            <span class="text-sm text-amber-800">Berhasil dengan catatan</span>
            <strong class="mt-1 block text-2xl text-amber-950">{{ $warningCount }}</strong>
        </div>
        <div class="rounded-xl bg-yellow-50 p-4">
            <span class="text-sm text-yellow-800">Dilewati</span>
            <strong class="mt-1 block text-2xl text-yellow-950">{{ $result['skipped'] }}</strong>
        </div>
        <div class="rounded-xl bg-red-50 p-4">
            <span class="text-sm text-red-800">Gagal</span>
            <strong class="mt-1 block text-2xl text-red-950">{{ $result['failed'] }}</strong>
        </div>
    </div>

    @if($detailRows->isNotEmpty())
        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
            <table class="w-full min-w-[900px] border-collapse text-left text-sm">
                <thead class="bg-slate-100 text-slate-700">
                    <tr>
                        <th class="p-3 font-bold">Baris Excel</th>
                        <th class="p-3 font-bold">{{ $identityLabel }}</th>
                        <th class="p-3 font-bold">Status</th>
                        <th class="p-3 font-bold">Kolom Bermasalah</th>
                        <th class="p-3 font-bold">Pesan Error / Alasan Dilewati</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($detailRows as $row)
                        @php($status = $row['status'] ?? 'Catatan')
                        @php($identity = $row['identity'] ?? $row['program'] ?? '')
                        <tr class="border-t border-slate-200 align-top">
                            <td class="whitespace-nowrap p-3 font-semibold text-slate-800">{{ $row['row'] }}</td>
                            <td class="min-w-[180px] p-3 text-slate-700">{{ $identity !== '' ? $identity : '—' }}</td>
                            <td class="whitespace-nowrap p-3">
                                @if($status === 'Gagal')
                                    <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-800">Gagal</span>
                                @elseif($status === 'Dilewati')
                                    <span class="inline-flex rounded-full bg-yellow-100 px-2.5 py-1 text-xs font-bold text-yellow-800">Dilewati</span>
                                @else
                                    <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-bold text-amber-800">Catatan</span>
                                @endif
                            </td>
                            <td class="min-w-[160px] p-3 text-slate-700">{{ $row['column'] ?: '—' }}</td>
                            <td class="min-w-[320px] break-words p-3 text-slate-700">{{ $row['message'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
