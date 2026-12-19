@php
    $programWorkSelectedId = (int) old('program_kerja_id', $program->program_kerja_id);
    $programWorkSelected = $programKerjaRows->firstWhere('id', $programWorkSelectedId);
    $programWorkRemaining = $programWorkSelected
        ? bcsub((string) $programWorkSelected->rka, (string) $programWorkSelected->total_realisasi_terpakai, 2)
        : null;
@endphp
<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-program-work-dropdown>
    <header class="verification-box-header">
        <div>
            <h3 class="verification-box-title">{{ $title }}</h3>
            <p class="verification-box-description">Pilih Program Kerja &amp; RKA. Informasi klasifikasi dan sisa pagu diambil otomatis.</p>
        </div>
    </header>
    <div class="program-field">
        <label for="{{ $instance }}-trigger">Pilih Program Kerja &amp; RKA @if($required)<span aria-hidden="true">*</span>@endif</label>
        <div class="relative w-full max-w-full">
            <input id="{{ $instance }}-select" type="hidden" name="program_kerja_id" value="{{ $programWorkSelected?->id ?? '' }}" data-program-work-id>
            <button
                id="{{ $instance }}-trigger"
                type="button"
                class="flex w-full max-w-full items-start justify-between gap-3 rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-left leading-snug text-slate-900 shadow-sm whitespace-normal break-words"
                aria-expanded="false"
                @if($required) aria-required="true" @endif
                aria-haspopup="listbox"
                aria-controls="{{ $instance }}-options"
                data-program-work-trigger
            >
                <span class="min-w-0 flex-1 whitespace-normal break-words text-left leading-snug" data-program-work-label>{{ $programWorkSelected ? $programWorkSelected->nama_program_kerja.' [TPB '.$programWorkSelected->no_tpb.']' : 'Pilih Program Kerja & RKA' }}</span>
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
            </button>
            <div class="absolute left-0 top-full z-30 mt-1 hidden w-full max-w-full overflow-hidden rounded-xl border border-slate-200 bg-white shadow-lg" hidden data-program-work-menu>
                <div class="sticky top-0 z-10 border-b border-slate-200 bg-white p-2">
                    <input
                        type="search"
                        class="block w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
                        placeholder="Cari TPB atau nama program..."
                        aria-label="Cari TPB atau nama program"
                        data-program-work-search
                    >
                </div>
                <div id="{{ $instance }}-options" class="max-h-[260px] overflow-y-auto p-1" style="max-height: 260px; overflow-y: auto;" role="listbox" aria-label="Daftar Program Kerja" data-program-work-options>
                    @foreach($programKerjaRows as $programKerja)
                        <button
                            type="button"
                            role="option"
                            aria-selected="{{ $programWorkSelectedId === (int) $programKerja->id ? 'true' : 'false' }}"
                            class="block w-full max-w-full rounded-lg px-3 py-2.5 text-left leading-snug whitespace-normal break-words text-slate-700 hover:bg-slate-50"
                            data-program-work-option
                            data-program-work-id="{{ $programKerja->id }}"
                            data-label="{{ $programKerja->nama_program_kerja }} [TPB {{ $programKerja->no_tpb }}]"
                            data-pilar="{{ $programKerja->pilar }}"
                            data-tpb-number="{{ $programKerja->no_tpb }}"
                            data-tpb-name="{{ $programKerja->nama_tpb }}"
                            data-classification="{{ $programKerja->jenis_program }}"
                            data-priority="{{ $programKerja->prioritas_bidang }}"
                            data-csv="{{ $programKerja->is_csv ? 'Ya' : 'Tidak' }}"
                            data-featured="{{ $programKerja->is_unggulan ? 'Ya' : 'Tidak' }}"
                            data-rka="{{ $programKerja->rka }}"
                            data-realized="{{ $programKerja->total_realisasi_terpakai }}"
                        >{{ $programKerja->nama_program_kerja }} [TPB {{ $programKerja->no_tpb }}]</button>
                    @endforeach
                    <p class="px-3 py-2 text-sm text-slate-500" hidden data-program-work-empty>Tidak ada Program Kerja yang cocok.</p>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-2" @if(! $programWorkSelected) hidden @endif data-program-work-summary>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Pilar</span>
            <strong data-program-work-pillar>{{ $programWorkSelected?->pilar ?? '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">TPB</span>
            <strong data-program-work-tpb>{{ $programWorkSelected ? $programWorkSelected->no_tpb.' — '.$programWorkSelected->nama_tpb : '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Klasifikasi</span>
            <strong data-program-work-classification>{{ $programWorkSelected?->jenis_program ?? '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Prioritas Bidang</span>
            <strong data-program-work-priority>{{ $programWorkSelected?->prioritas_bidang ?: '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Program CSV</span>
            <strong data-program-work-csv>{{ $programWorkSelected ? ($programWorkSelected->is_csv ? 'Ya' : 'Tidak') : '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Program Unggulan (SROI)</span>
            <strong data-program-work-featured>{{ $programWorkSelected ? ($programWorkSelected->is_unggulan ? 'Ya' : 'Tidak') : '—' }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Pagu RKA Program Kerja</span>
            <strong data-program-work-rka>Rp {{ number_format((float) ($programWorkSelected?->rka ?? 0), 0, ',', '.') }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3">
            <span class="block text-xs font-medium text-slate-500">Total Realisasi Terpakai</span>
            <strong data-program-work-realized>Rp {{ number_format((float) ($programWorkSelected?->total_realisasi_terpakai ?? 0), 0, ',', '.') }}</strong>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-3 md:col-span-2">
            <span class="block text-xs font-medium text-slate-500">Sisa Anggaran Program Kerja</span>
            <strong data-program-work-remaining class="block text-lg font-bold tabular-nums {{ (float) $programWorkRemaining >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">Rp {{ number_format((float) $programWorkRemaining, 0, ',', '.') }}</strong>
        </div>
    </div>
</section>
