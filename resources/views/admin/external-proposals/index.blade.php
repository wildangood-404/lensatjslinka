<x-layouts.admin title="Proposal Eksternal">
    <div class="mx-auto max-w-6xl">
        <div class="mb-6">
            <h1 class="text-3xl font-bold">Proposal Eksternal</h1>
            <p class="mt-1 text-sm text-slate-600">Daftar proposal kegiatan / program dari instansi dan organisasi eksternal.</p>
        </div>

        <form method="GET" action="{{ route('admin.external-proposals.index') }}" class="mb-5 grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-5">
            <label class="lg:col-span-2">
                <span class="mb-1 block text-xs font-semibold text-slate-600">Pencarian</span>
                <input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Asal instansi atau nama kegiatan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-slate-600">Status</span>
                <select name="status" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    @foreach(['semua' => 'Semua', 'menunggu_review' => 'Menunggu Review', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? 'semua') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-slate-600">Bulan Masuk</span>
                <select name="bulan" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua bulan</option>
                    @foreach(range(1, 12) as $month)
                        <option value="{{ $month }}" @selected((string) ($filters['bulan'] ?? '') === (string) $month)>{{ \Illuminate\Support\Carbon::create()->month($month)->translatedFormat('F') }}</option>
                    @endforeach
                </select>
            </label>
            <label>
                <span class="mb-1 block text-xs font-semibold text-slate-600">Tahun Masuk</span>
                <select name="tahun" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua tahun</option>
                    @foreach(range(today()->year, today()->year - 5) as $year)
                        <option value="{{ $year }}" @selected((string) ($filters['tahun'] ?? '') === (string) $year)>{{ $year }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                <button class="rounded-lg bg-blue-700 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-800">Terapkan Filter</button>
                <a href="{{ route('admin.external-proposals.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        @if(session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr><th class="px-4 py-3">No.</th><th class="px-4 py-3">Asal Instansi</th><th class="px-4 py-3">Nama Kegiatan / Program</th><th class="px-4 py-3">Tanggal Masuk Proposal</th><th class="px-4 py-3 text-center">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($proposals as $proposal)
                        @php
                            $statusLabel = match($proposal->status) {
                                'menunggu_review' => 'Menunggu Review',
                                'diterima' => 'Diterima',
                                'ditolak' => 'Ditolak',
                                default => str($proposal->status)->replace('_', ' ')->title(),
                            };
                            $statusStyle = match($proposal->status) {
                                'diterima' => 'bg-emerald-100 text-emerald-800',
                                'ditolak' => 'bg-red-100 text-red-800',
                                default => 'bg-amber-100 text-amber-800',
                            };
                        @endphp
                        <tr>
                            <td class="px-4 py-3">{{ $proposals->firstItem() + $loop->index }}</td>
                            <td class="px-4 py-3 font-medium">{{ $proposal->asal_proposal ?: '—' }}</td>
                            <td class="px-4 py-3">{{ $proposal->program ?: '—' }}</td>
                            <td class="px-4 py-3">
                                <span class="block">{{ $proposal->tanggal_diterima?->format('d-m-Y') ?: '—' }}</span>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold {{ $statusStyle }}">{{ $statusLabel }}</span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('admin.external-proposals.show', $proposal) }}" aria-label="Lihat Detail" title="Lihat Detail" class="inline-grid h-9 w-9 place-items-center rounded-lg text-slate-700 hover:bg-slate-100">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.75"/></svg>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-slate-500">Belum ada proposal eksternal yang sesuai filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $proposals->links() }}</div>
    </div>
</x-layouts.admin>
