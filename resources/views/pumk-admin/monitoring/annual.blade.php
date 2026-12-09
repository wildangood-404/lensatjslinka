<x-layouts.pumk-admin title="Monitoring Kunjungan Tahunan">
    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-blue-700">UMKM Binaan Internal</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-950">Monitoring Kunjungan Tahunan</h1>
                <p class="mt-2 text-sm text-slate-600">Rekap tanggal kunjungan, tindak lanjut, keterangan, serta dokumentasi per tahun.</p>
            </div>
            <form method="GET" action="{{ route('pumk-admin.monitoring.annual') }}" class="flex items-end gap-2 rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                <label class="text-sm font-semibold text-slate-700">Tahun
                    <select name="tahun" class="mt-1 block rounded-lg border border-slate-300 px-3 py-2">
                        @foreach($years as $optionYear)
                            <option value="{{ $optionYear }}" @selected((int) $optionYear === $year)>{{ $optionYear }}</option>
                        @endforeach
                    </select>
                </label>
                <button class="rounded-lg bg-blue-700 px-4 py-2 font-semibold text-white">Tampilkan</button>
            </form>
        </header>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan monitoring tahunan">
            @foreach([
                ['Total Kunjungan', $summary['visits']],
                ['UMKM Dikunjungi', $summary['partners']],
                ['Catatan Tindak Lanjut', $summary['followups']],
                ['Kunjungan dengan Dokumentasi', $summary['documented']],
            ] as [$label, $value])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                    <strong class="mt-3 block text-3xl font-bold text-slate-950">{{ number_format($value, 0, ',', '.') }}</strong>
                    <p class="mt-1 text-xs text-slate-500">Tahun {{ $year }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] border-collapse text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Tanggal Kunjungan</th>
                            <th class="px-4 py-3">Nama UMKM</th>
                            <th class="px-4 py-3">Periode</th>
                            <th class="px-4 py-3">Jenis Kunjungan</th>
                            <th class="px-4 py-3">Tindak Lanjut</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3">Dokumentasi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700">
                        @forelse($records as $record)
                            @php($attachments = is_array($record->dokumentasi) ? $record->dokumentasi : [])
                            <tr>
                                <td class="whitespace-nowrap px-4 py-3">{{ $record->tanggal_kunjungan?->format('d-m-Y') ?? $record->created_at?->format('d-m-Y') }}</td>
                                <td class="px-4 py-3 font-semibold">{{ $record->mitra?->nama_mitra ?? 'Mitra dihapus' }}</td>
                                <td class="px-4 py-3">{{ $record->periode_tahun }}</td>
                                <td class="px-4 py-3">{{ $record->jenis_kunjungan }}</td>
                                <td class="max-w-sm whitespace-pre-line px-4 py-3">{{ $record->tindak_lanjut }}</td>
                                <td class="max-w-sm whitespace-pre-line px-4 py-3">{{ $record->keterangan ?: '—' }}</td>
                                <td class="px-4 py-3">
                                    @forelse($attachments as $index => $attachment)
                                        @if(is_array($attachment) && filled($attachment['path'] ?? null))
                                            @php($documentUrl = route('pumk-admin.umkm-binaan.monitoring.document', [$record->mitra_id, $record, $index]))
                                            <a href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer" class="mr-2 inline-flex items-center rounded-md border border-slate-200 px-2 py-1 text-xs font-semibold text-blue-700 hover:bg-blue-50">{{ $attachment['name'] ?? 'Dokumentasi' }}</a>
                                        @endif
                                    @empty
                                        —
                                    @endforelse
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada kunjungan pada tahun {{ $year }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($records->hasPages())
                <div class="border-t border-slate-200 px-4 py-3">{{ $records->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.pumk-admin>
