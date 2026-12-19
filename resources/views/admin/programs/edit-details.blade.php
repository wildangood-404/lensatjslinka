<x-layouts.admin title="Edit Program TJSL">
    @php
        $money = static fn ($value): string => $value === null || $value === ''
            ? ''
            : number_format((float) $value, 0, ',', '.');
        $valuationInput = $financials['valuation_total'];
        $statusLabels = [
            'draft' => 'Draft',
            'pending_fase1' => 'Menunggu Persetujuan Fase 1',
            'approved_fase1' => 'Disetujui Fase 1',
            'pending_fase2' => 'Menunggu Fase 2',
            'completed' => 'Selesai',
            'menunggu_review_proposal' => 'Menunggu Review Proposal',
            'revisi' => 'Revisi Proposal',
            'proposal_approve' => 'Proposal Disetujui',
            'menunggu_review_survei' => 'Menunggu Review Survei',
            'perbaikan' => 'Perbaikan',
            'survei_disetujui' => 'Survei Disetujui',
            'tertunda' => 'Tertunda',
            'pelaksanaan' => 'Pelaksanaan',
            'kasbon_disetujui' => 'Kasbon Disetujui',
            'kasbon_ditolak' => 'Kasbon Ditolak',
            'menunggu_review_laporan_akhir' => 'Menunggu Review Laporan Akhir',
            'revisi_laporan_akhir' => 'Revisi Laporan Akhir',
            'selesai' => 'Selesai',
            'berhenti' => 'Berhenti',
            'ditolak' => 'Ditolak',
        ];
        $statusOptions = array_unique([... \App\Models\Program::WORKFLOW_STATUSES, ... \App\Models\Program::PUBLIC_STATUSES]);
    @endphp

    <main class="mx-auto max-w-5xl">
        <header class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-slate-950">Edit Program TJSL</h1>
                <p class="mt-1 text-sm text-slate-600">Perbarui informasi program dan realisasinya.</p>
            </div>
            <a href="{{ route('admin.programs.show', $program) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke Detail</a>
        </header>

        @if($errors->any())
            <div role="alert" class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800">
                <strong>Periksa kembali isian berikut:</strong>
                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.programs.update', $program) }}" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @method('PUT')
            <input type="hidden" name="admin_full_edit" value="1">

            <section aria-labelledby="program-data-heading">
                <h2 id="program-data-heading" class="mb-4 text-lg font-bold text-slate-900">Data Program</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">
                        Nama Program
                        <input name="nama_program" required maxlength="255" value="{{ old('nama_program', $program->nama_program) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700 sm:col-span-2">
                        Deskripsi Program
                        <textarea name="deskripsi_program" required maxlength="5000" rows="4" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">{{ old('deskripsi_program', $program->deskripsi_program) }}</textarea>
                    </label>
                    <div class="block text-sm font-semibold text-slate-700">
                        Pilar
                        <p class="mt-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 font-normal">
                            {{ $program->effective_pilar ?: 'Belum ditentukan' }}
                        </p>
                    </div>
                    <label class="block text-sm font-semibold text-slate-700">
                        TPB
                        <select name="tpb_dashboard_id" class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                            <option value="">Belum dipetakan</option>
                            @foreach($tpbs as $tpb)
                                <option value="{{ $tpb->id }}" @selected((string) old('tpb_dashboard_id', $program->tpb_dashboard_id) === (string) $tpb->id)>{{ $tpb->nomor_tpb }} — {{ $tpb->nama_tpb }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        CID / NON CID
                        <select name="jenis_cid" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                            <option value="">Pilih klasifikasi</option>
                            @foreach(['CID', 'NON CID'] as $cidType)
                                <option value="{{ $cidType }}" @selected(old('jenis_cid', $program->jenis_cid) === $cidType)>{{ $cidType }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Program Prioritas
                        <select name="is_program_prioritas" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                            <option value="1" @selected((string) old('is_program_prioritas', (int) $program->is_program_prioritas) === '1')>Ya</option>
                            <option value="0" @selected((string) old('is_program_prioritas', (int) $program->is_program_prioritas) === '0')>Tidak</option>
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Bidang Prioritas / Jenis Program TPB
                        <input name="jenis_program_tpb" maxlength="255" value="{{ old('jenis_program_tpb', $program->jenis_program_tpb) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Tanggal Program
                        <input type="date" name="tanggal_program" value="{{ old('tanggal_program', $program->tanggal_program?->format('Y-m-d')) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Wilayah / Lokasi
                        <input name="lokasi_program" maxlength="255" value="{{ old('lokasi_program', $program->lokasi_program) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Status Program
                        <select name="status" required class="mt-1.5 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                            @foreach($statusOptions as $status)
                                <option value="{{ $status }}" @selected(old('status', $program->status) === $status)>{{ $statusLabels[$status] ?? ucfirst(str_replace('_', ' ', $status)) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        RKA / Anggaran Rencana (Rp)
                        <input name="rencana_anggaran" inputmode="numeric" required value="{{ old('rencana_anggaran', $money($program->rencana_anggaran)) }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                </div>
            </section>

            <section aria-labelledby="program-realization-heading" class="border-t border-slate-200 pt-5">
                <h2 id="program-realization-heading" class="mb-4 text-lg font-bold text-slate-900">Realisasi Program</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-700">
                        Realisasi (Dana TJSL) (Rp)
                        <input name="realisasi_bantuan_uang_tunai" inputmode="numeric" value="{{ old('realisasi_bantuan_uang_tunai', $hasRealizationBreakdown ? $money($financials['cash_real']) : '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <label class="block text-sm font-semibold text-slate-700">
                        Realisasi (Valuasi) (Rp)
                        <input name="nilai_valuasi_program" inputmode="numeric" value="{{ old('nilai_valuasi_program', $hasRealizationBreakdown ? $money($valuationInput) : '') }}" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">
                    </label>
                    <input type="hidden" name="nilai_uang_barang_bekas" value="{{ old('nilai_uang_barang_bekas', $hasRealizationBreakdown ? $financials['used_goods_value'] : '') }}">
                    <label class="block text-sm font-semibold text-slate-700">
                        Catatan
                        <textarea name="catatan_terakhir" maxlength="5000" rows="3" class="mt-1.5 block w-full rounded-lg border border-slate-300 px-3 py-2.5 font-normal">{{ old('catatan_terakhir', $program->catatan_terakhir) }}</textarea>
                    </label>
                </div>
            </section>

            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 pt-5">
                <a href="{{ route('admin.programs.show', $program) }}" class="inline-flex min-h-11 items-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-900 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">Simpan Perubahan</button>
            </div>
        </form>
    </main>
</x-layouts.admin>
