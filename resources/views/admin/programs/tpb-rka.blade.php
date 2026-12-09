<x-layouts.admin title="Pagu RKA TPB">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-blue-700">Pengaturan Anggaran</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-950">Pagu RKA per TPB</h1>
                <p class="mt-2 text-sm text-slate-600">Atur pagu untuk {{ $months[$month] }} {{ $year }}. Realisasi dan sisa anggaran dihitung dari alokasi program pada bulan tersebut.</p>
            </div>
            <a href="{{ route('admin.report-program', ['tahun' => $year, 'bulan' => $month]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke Report Program</a>
        </div>

        @if(session('success'))
            <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('admin.tpb-rka.index') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <label class="block text-sm font-semibold text-slate-700">Tahun
                <select name="tahun" class="mt-1 block h-10 min-w-[8rem] rounded-lg border border-slate-300 px-3">
                    @foreach($years as $optionYear)
                        <option value="{{ $optionYear }}" @selected($year === (int) $optionYear)>{{ $optionYear }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Bulan
                <select name="bulan" class="mt-1 block h-10 min-w-[10rem] rounded-lg border border-slate-300 px-3">
                    @foreach($months as $optionMonth => $monthLabel)
                        <option value="{{ $optionMonth }}" @selected($month === (int) $optionMonth)>{{ $monthLabel }}</option>
                    @endforeach
                </select>
            </label>
            <button class="inline-flex h-10 items-center justify-center rounded-lg bg-slate-800 px-4 font-semibold text-white">Tampilkan</button>
        </form>

        <form method="POST" action="{{ route('admin.tpb-rka.store') }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            @csrf
            <input type="hidden" name="tahun" value="{{ $year }}">
            <input type="hidden" name="bulan" value="{{ $month }}">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr><th class="px-4 py-3">TPB</th><th class="px-4 py-3 text-right">Pagu RKA (Rp)</th><th class="px-4 py-3 text-right">Realisasi (Rp)</th><th class="px-4 py-3 text-right">Sisa Anggaran (Rp)</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tpbs as $index => $tpb)
                            @php
                                $budget = $budgets->get($tpb->id);
                                $realized = (float) $realizations->get($tpb->id, 0);
                            @endphp
                            <tr>
                                <td class="min-w-[320px] whitespace-normal break-words px-4 py-3 font-semibold text-slate-800">
                                    <span>{{ $tpb->nomor_tpb }} — {{ $tpb->nama_tpb }}</span>
                                    <input type="hidden" name="budgets[{{ $index }}][tpb_dashboard_id]" value="{{ $tpb->id }}">
                                </td>
                                <td class="px-4 py-3">
                                    <label class="relative block">
                                        <span class="pointer-events-none absolute inset-y-0 left-3 inline-flex items-center text-sm font-medium text-slate-500">Rp</span>
                                        <input type="text" inputmode="numeric" data-rupiah-input name="budgets[{{ $index }}][pagu_anggaran]" value="{{ number_format((float) old("budgets.{$index}.pagu_anggaran", $budget?->pagu_anggaran ?? 0), 0, ',', '.') }}" class="w-full rounded-lg border border-slate-300 py-2 pl-10 pr-3 text-right tabular-nums" required aria-label="Pagu RKA {{ $tpb->nomor_tpb }}">
                                    </label>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-medium tabular-nums text-slate-700">Rp {{ number_format($realized, 0, ',', '.') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right font-bold tabular-nums {{ (float) ($budget?->pagu_anggaran ?? 0) - $realized < 0 ? 'text-red-700' : 'text-emerald-700' }}">Rp {{ number_format((float) ($budget?->pagu_anggaran ?? 0) - $realized, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-slate-500">Belum ada data TPB.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex justify-end border-t border-slate-200 p-4">
                <button class="rounded-lg bg-blue-700 px-5 py-2.5 font-semibold text-white hover:bg-blue-800">Simpan Pagu RKA</button>
            </div>
        </form>
    </div>
</x-layouts.admin>
