<x-layouts.admin title="Program Kerja & RKA">
    <div class="mx-auto max-w-6xl space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-bold uppercase tracking-wide text-blue-700">Pengaturan Anggaran</p>
                <h1 class="mt-1 text-3xl font-bold text-slate-950">Program Kerja &amp; RKA</h1>
                <p class="mt-2 text-sm text-slate-600">Kelola rencana Program Kerja &amp; RKA untuk tahun {{ $year }}.</p>
            </div>
            <a href="{{ route('admin.report-program', ['tahun' => $year]) }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Kembali ke Report Program</a>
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
            <label class="block text-sm font-semibold text-slate-700">Per Tahun
                <select name="tahun" class="mt-1 block h-10 min-w-[8rem] rounded-lg border border-slate-300 px-3">
                    @foreach($years as $optionYear)
                        <option value="{{ $optionYear }}" @selected($year === (int) $optionYear)>{{ $optionYear }}</option>
                    @endforeach
                </select>
            </label>
            <button class="inline-flex h-10 items-center justify-center rounded-lg bg-slate-800 px-4 font-semibold text-white">Tampilkan</button>
        </form>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="program-kerja-form-heading">
            <h2 id="program-kerja-form-heading" class="text-xl font-bold text-slate-950">Tambah Program Kerja &amp; RKA</h2>
            <p class="mt-1 text-sm text-slate-600">Catat rencana kerja dan klasifikasinya untuk tahun {{ $year }}.</p>
            <form method="POST" action="{{ route('admin.tpb-rka.program-kerja.store') }}" class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                <input type="hidden" name="tahun" value="{{ $year }}">

                <label class="block text-sm font-semibold text-slate-700">Pilar
                    <input type="text" name="pilar" required maxlength="255" value="{{ old('pilar') }}" data-title-case class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" placeholder="Contoh: Sosial">
                </label>
                <label class="block text-sm font-semibold text-slate-700">No. TPB
                    <input type="number" name="no_tpb" required min="1" max="17" step="1" value="{{ old('no_tpb') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" placeholder="Contoh: 1">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Nama TPB
                    <input type="text" name="nama_tpb" required maxlength="255" value="{{ old('nama_tpb') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" placeholder="Contoh: Tanpa Kemiskinan">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Nama Program Kerja
                    <input type="text" name="nama_program_kerja" required maxlength="255" value="{{ old('nama_program_kerja') }}" data-title-case class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal">
                </label>
                <label class="block text-sm font-semibold text-slate-700">RKA (Nominal Rp.)
                    <input type="text" name="rka" required inputmode="numeric" pattern="[0-9]+" value="{{ old('rka') }}" class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal" placeholder="Contoh: 15000000">
                </label>
                <label class="block text-sm font-semibold text-slate-700">CID / NON CID / PUMK
                    <select name="jenis_program" required class="mt-1 block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">
                        <option value="">Pilih klasifikasi</option>
                        @foreach(['CID', 'NON CID', 'PUMK'] as $programType)
                            <option value="{{ $programType }}" @selected(old('jenis_program') === $programType)>{{ $programType }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Prioritas Bidang <span class="font-normal text-slate-500">(opsional)</span>
                    <input type="text" name="prioritas_bidang" maxlength="255" value="{{ old('prioritas_bidang') }}" data-title-case class="mt-1 block h-10 w-full rounded-lg border border-slate-300 px-3 font-normal">
                </label>
                <label class="block text-sm font-semibold text-slate-700">Program CSV
                    <select name="is_csv" required class="mt-1 block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">
                        <option value="1" @selected(old('is_csv') === '1')>Ya</option>
                        <option value="0" @selected(old('is_csv', '0') === '0')>Tidak</option>
                    </select>
                </label>
                <label class="block text-sm font-semibold text-slate-700">Program Unggulan (SROI)
                    <select name="is_unggulan" required class="mt-1 block h-10 w-full rounded-lg border border-slate-300 bg-white px-3 font-normal">
                        <option value="1" @selected(old('is_unggulan') === '1')>Ya</option>
                        <option value="0" @selected(old('is_unggulan', '0') === '0')>Tidak</option>
                    </select>
                </label>
                <div class="flex items-end lg:col-span-3">
                    <button type="submit" class="inline-flex min-h-10 items-center bg-blue-900 hover:bg-blue-800 text-white font-semibold px-6 py-2.5 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Simpan Program Kerja &amp; RKA</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="program-kerja-upload-heading">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 id="program-kerja-upload-heading" class="text-xl font-bold text-slate-950">Upload Data (Excel/CSV)</h2>
                    <p class="mt-1 text-sm text-slate-600">Unggah maksimal 1.000 baris dengan urutan 9 kolom sesuai template. Tahun mengikuti pilihan {{ $year }}.</p>
                </div>
                <a href="{{ route('admin.tpb-rka.program-kerja.template') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Download Template</a>
            </div>
            <form method="POST" action="{{ route('admin.tpb-rka.program-kerja.import') }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="tahun" value="{{ $year }}">
                <label class="block min-w-[16rem] flex-1 text-sm font-semibold text-slate-700">File Excel atau CSV
                    <input type="file" name="import_file" required accept=".xlsx,.xls,.csv" class="mt-1 block min-h-10 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal">
                </label>
                <button type="submit" class="inline-flex min-h-10 items-center bg-blue-900 hover:bg-blue-800 text-white font-semibold px-6 py-2.5 rounded-xl shadow-sm focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Upload Data</button>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="program-kerja-list-heading">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 id="program-kerja-list-heading" class="text-lg font-bold text-slate-950">Daftar Program Kerja {{ $year }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1380px] text-left text-sm">
                    <thead class="bg-slate-50 text-slate-600">
                        <tr>
                            <th class="px-4 py-3">Pilar</th>
                            <th class="px-4 py-3">TPB</th>
                            <th class="px-4 py-3">Nama Program Kerja</th>
                            <th class="px-4 py-3 text-right">RKA (Rp)</th>
                            <th class="px-4 py-3">CID / NON CID / PUMK</th>
                            <th class="px-4 py-3">Prioritas Bidang</th>
                            <th class="px-4 py-3">CSV</th>
                            <th class="px-4 py-3">Unggulan (SROI)</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($programKerjaRows as $programKerja)
                            <tr>
                                <td class="px-4 py-3">{{ $programKerja->pilar }}</td>
                                <td class="px-4 py-3">{{ $programKerja->no_tpb }} — {{ $programKerja->nama_tpb }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $programKerja->nama_program_kerja }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums">Rp {{ number_format((float) $programKerja->rka, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $programKerja->jenis_program }}</td>
                                <td class="px-4 py-3">{{ $programKerja->prioritas_bidang ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $programKerja->is_csv ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3">{{ $programKerja->is_unggulan ? 'Ya' : 'Tidak' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-start gap-3">
                                        <details class="relative">
                                            <summary class="cursor-pointer list-none rounded-lg border border-blue-200 px-3 py-1.5 font-semibold text-blue-800 hover:bg-blue-50">Edit</summary>
                                            <form method="POST" action="{{ route('admin.tpb-rka.program-kerja.update', $programKerja) }}" class="absolute right-0 z-10 mt-2 grid w-[min(34rem,85vw)] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-xl sm:grid-cols-2">
                                                @csrf
                                                @method('PUT')
                                                <input type="hidden" name="tahun" value="{{ $programKerja->tahun }}">
                                                <label class="text-xs font-semibold text-slate-700">Pilar
                                                    <input name="pilar" required maxlength="255" value="{{ $programKerja->pilar }}" data-title-case class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">No. TPB
                                                        <input type="number" name="no_tpb" required min="1" max="17" step="1" value="{{ $programKerja->no_tpb }}" class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal" placeholder="Contoh: 1">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Nama TPB
                                                        <input type="text" name="nama_tpb" required maxlength="255" value="{{ $programKerja->nama_tpb }}" class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal" placeholder="Contoh: Tanpa Kemiskinan">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Nama Program Kerja
                                                    <input name="nama_program_kerja" required maxlength="255" value="{{ $programKerja->nama_program_kerja }}" data-title-case class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">RKA (Rp)
                                                    <input name="rka" required inputmode="numeric" pattern="[0-9]+" value="{{ $programKerja->rka }}" class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">CID / NON CID / PUMK
                                                    <select name="jenis_program" required class="mt-1 block h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm font-normal">
                                                        @foreach(['CID', 'NON CID', 'PUMK'] as $programType)
                                                            <option value="{{ $programType }}" @selected($programKerja->jenis_program === $programType)>{{ $programType }}</option>
                                                        @endforeach
                                                    </select>
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Prioritas Bidang
                                                    <input name="prioritas_bidang" maxlength="255" value="{{ $programKerja->prioritas_bidang }}" data-title-case class="mt-1 block h-9 w-full rounded-lg border border-slate-300 px-2 text-sm font-normal">
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Program CSV
                                                    <select name="is_csv" required class="mt-1 block h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm font-normal">
                                                        <option value="1" @selected($programKerja->is_csv)>Ya</option>
                                                        <option value="0" @selected(! $programKerja->is_csv)>Tidak</option>
                                                    </select>
                                                </label>
                                                <label class="text-xs font-semibold text-slate-700">Program Unggulan (SROI)
                                                    <select name="is_unggulan" required class="mt-1 block h-9 w-full rounded-lg border border-slate-300 bg-white px-2 text-sm font-normal">
                                                        <option value="1" @selected($programKerja->is_unggulan)>Ya</option>
                                                        <option value="0" @selected(! $programKerja->is_unggulan)>Tidak</option>
                                                    </select>
                                                </label>
                                                <button type="submit" class="rounded-lg bg-blue-900 px-3 py-2 text-sm font-semibold text-white hover:bg-blue-800 sm:col-span-2">Simpan Perubahan</button>
                                            </form>
                                        </details>
                                        <form method="POST" action="{{ route('admin.tpb-rka.program-kerja.destroy', $programKerja) }}" onsubmit="return confirm('Hapus Program Kerja & RKA ini?')" class="shrink-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 font-semibold text-red-700 hover:bg-red-50">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-4 py-8 text-center text-slate-500">Belum ada Program Kerja &amp; RKA untuk tahun {{ $year }}.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="border-t-2 border-slate-300 bg-slate-50 font-bold">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-slate-800">TOTAL RKA (Rp)</td>
                            <td class="whitespace-nowrap px-4 py-3 text-right tabular-nums text-slate-800">Rp {{ number_format((float) $programKerjaTotalRka, 0, ',', '.') }}</td>
                            <td colspan="5" class="px-4 py-3"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </section>
    </div>

    <script>
        document.querySelectorAll('[data-title-case]').forEach((input) => {
            input.addEventListener('input', () => {
                const cursor = input.selectionStart;
                input.value = input.value.toLocaleLowerCase('id-ID')
                    .replace(/(^|[\s-])(\p{L})/gu, (match, separator, letter) => separator + letter.toLocaleUpperCase('id-ID'));
                input.setSelectionRange(cursor, cursor);
            });
        });
    </script>
</x-layouts.admin>
