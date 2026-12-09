<x-layouts.admin title="Detail Proposal Eksternal">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('admin.external-proposals.index') }}" class="text-sm font-semibold text-blue-700 hover:underline">← Kembali ke Proposal Eksternal</a>
        <div class="mb-5 mt-4 flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold">Detail Proposal Eksternal</h1>
                <p class="mt-1 text-sm text-slate-600">Status:
                    <span class="font-semibold">{{ ['menunggu_review' => 'Menunggu Review', 'diterima' => 'Diterima', 'ditolak' => 'Ditolak'][$proposal->status] ?? str($proposal->status)->replace('_', ' ')->title() }}</span>
                </p>
            </div>
            @if($proposal->program_id)
                <a href="{{ route('admin.programs.show', $proposal->program_id) }}" class="rounded-lg border border-blue-200 px-4 py-2 text-sm font-semibold text-blue-700 hover:bg-blue-50">Buka Program TJSL</a>
            @endif
        </div>

        @if(session('success'))
            <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
        @endif

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <table class="w-full border-collapse text-sm">
                <tbody class="divide-y divide-slate-100">
                    <tr><th class="w-56 bg-slate-50 px-4 py-3 text-left font-semibold">Asal Instansi / Organisasi</th><td class="px-4 py-3">{{ $proposal->asal_proposal }}</td></tr>
                    <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">Nama Kegiatan / Program</th><td class="px-4 py-3">{{ $proposal->program }}</td></tr>
                    <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">Tanggal Masuk Proposal</th><td class="px-4 py-3">{{ $proposal->tanggal_diterima?->format('d-m-Y') ?: '—' }}</td></tr>
                    <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">Deskripsi Kegiatan / Program</th><td class="whitespace-pre-line px-4 py-3">{{ $proposal->deskripsi_kegiatan ?: $proposal->kebutuhan ?: '—' }}</td></tr>
                    <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">Nama PIC</th><td class="px-4 py-3">{{ $proposal->contact_person ?: '—' }}</td></tr>
                    <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">No. WA PIC</th><td class="px-4 py-3">{{ $proposal->no_wa_pic ?: '—' }}</td></tr>
                    <tr>
                        <th class="bg-slate-50 px-4 py-3 text-left font-semibold">Jenis Bantuan</th>
                        <td class="px-4 py-3">
                            {{ collect($proposal->jenis_bantuan ?? [])->map(fn ($type) => ['uang_tunai' => 'Bantuan Uang Tunai', 'uang' => 'Bantuan Uang Tunai', 'barang' => 'Barang', 'jasa' => 'Jasa'][$type] ?? $type)->implode(', ') ?: '—' }}
                            @if(in_array('uang_tunai', $proposal->jenis_bantuan ?? [], true))
                                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                                    <div><span class="block text-xs font-semibold text-slate-500">Jumlah Bantuan Uang Tunai</span><strong>Rp {{ number_format((float) $proposal->nominal_uang_tunai, 0, ',', '.') }}</strong></div>
                                    <div><span class="block text-xs font-semibold text-slate-500">Nama Penerima Bantuan</span><strong>{{ $proposal->nama_penerima }}</strong></div>
                                    <div><span class="block text-xs font-semibold text-slate-500">Nama Bank</span><strong>{{ $proposal->nama_bank_penerima }}</strong></div>
                                    <div><span class="block text-xs font-semibold text-slate-500">Nomor Rekening Penerima</span><strong>{{ $proposal->nomor_rekening_penerima }}</strong></div>
                                </div>
                            @endif
                            @foreach(['barang' => 'Barang', 'jasa' => 'Jasa'] as $type => $label)
                                @if(! empty($proposal->rincian_bantuan[$type] ?? []))
                                    <div class="mt-1">{{ $label }}: {{ collect($proposal->rincian_bantuan[$type])->pluck('nama_item')->implode(', ') }}</div>
                                @endif
                            @endforeach
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 px-4 py-3 text-left font-semibold">File Proposal</th>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="break-all">{{ $proposal->proposal_file_name ?: 'File tidak tersedia' }}</span>
                                @if($proposal->proposal_file_path)
                                    <a href="{{ route('admin.external-proposals.download', $proposal) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Unduh File</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                    <tr>
                        <th class="bg-slate-50 px-4 py-3 text-left font-semibold">Dokumen Survei Awal</th>
                        <td class="px-4 py-3">
                            @if($proposal->survei_file_path)
                                <a href="{{ route('admin.external-proposals.survey.download', $proposal) }}" class="rounded-md border border-slate-300 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50">Unduh {{ $proposal->survei_file_name }}</a>
                            @else
                                <span>Belum tersedia</span>
                            @endif
                        </td>
                    </tr>
                    @if($proposal->status === 'ditolak')
                        <tr><th class="bg-slate-50 px-4 py-3 text-left font-semibold">Alasan Penolakan</th><td class="whitespace-pre-line px-4 py-3">{{ $proposal->alasan_penolakan }}</td></tr>
                    @endif
                </tbody>
            </table>
        </section>

        @if($proposal->proposal_file_path)
            <section class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                <h2 class="border-b border-slate-200 px-4 py-3 font-semibold">Pratinjau Proposal</h2>
                <iframe title="Pratinjau file proposal" src="{{ route('admin.external-proposals.preview', $proposal) }}" class="h-[70vh] min-h-[420px] w-full border-0"></iframe>
            </section>
        @endif

        @if($proposal->status === 'menunggu_review')
            <section class="mt-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold">Keputusan Admin TJSL</h2>
                <p class="mt-1 text-sm text-slate-600">Proposal yang diterima akan diteruskan ke Program TJSL untuk review Super Admin.</p>
                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <form method="POST" action="{{ route('admin.external-proposals.accept', $proposal) }}" onsubmit="return confirm('Terima proposal dan teruskan ke Program TJSL?')">
                        @csrf
                        <button class="w-full rounded-lg bg-emerald-700 px-5 py-2.5 font-semibold text-white hover:bg-emerald-800 sm:w-auto">Diterima</button>
                    </form>
                    <form method="POST" action="{{ route('admin.external-proposals.reject', $proposal) }}" class="flex flex-1 flex-col gap-2 sm:flex-row">
                        @csrf
                        <label class="sr-only" for="rejection-reason">Alasan penolakan</label>
                        <textarea id="rejection-reason" name="alasan_penolakan" required maxlength="5000" rows="2" placeholder="Alasan penolakan wajib diisi" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alasan_penolakan') }}</textarea>
                        <button class="rounded-lg bg-red-700 px-5 py-2.5 font-semibold text-white hover:bg-red-800">Ditolak</button>
                    </form>
                </div>
                @error('alasan_penolakan')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
            </section>
        @endif
    </div>
</x-layouts.admin>
