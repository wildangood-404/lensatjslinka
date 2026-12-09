<x-layouts.admin title="Input Program Lampau">
    <main class="mx-auto max-w-6xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">Input Program Lampau</h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-600">
                    Impor program historis yang sudah berstatus akhir. Program yang berhasil akan langsung masuk ke Status Program, Report Program, Monitoring, dan grafik capaian.
                </p>
            </div>
            <a href="{{ route($routePrefix.'.programs.import-lampau.template') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">
                Download Template Excel
            </a>
        </header>

        @if(session('success'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <p class="font-bold">File belum dapat diproses.</p>
                <ul class="mt-2 list-inside list-disc space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="text-xl font-bold text-slate-900">Upload File Excel</h2>
            <p class="mt-1 text-sm text-slate-600">Format yang diterima: .xlsx atau .xls, maksimal 10 MB dan 1.000 baris.</p>
            <form method="POST" action="{{ route($routePrefix.'.programs.import-lampau.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <label for="historical-program-file" class="block text-sm font-semibold text-slate-700">File program historis</label>
                <input id="historical-program-file" name="import_file" type="file" accept=".xlsx,.xls"
                    required class="block w-full rounded-xl border border-slate-300 bg-white p-3 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:font-semibold file:text-blue-700">
                <button type="submit" class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">
                    Validasi dan Impor
                </button>
            </form>
        </section>

        <section class="rounded-2xl border border-blue-100 bg-blue-50/70 p-5 sm:p-6">
            <h2 class="text-base font-bold text-blue-950">Panduan pengisian</h2>
            <ul class="mt-3 list-inside list-disc space-y-2 text-sm leading-6 text-blue-900">
                <li>Gunakan seluruh header dari template. Tanggal program memakai format <code>YYYY-MM-DD</code>.</li>
                <li>Tipe kerja sama: <strong>PKS</strong> atau <strong>NON PKS</strong>; jenis pengajuan: <strong>Proposal TJSL</strong> atau <strong>External (Stakeholder)</strong>.</li>
                <li>Jenis bantuan dapat berisi satu atau beberapa nilai, dipisahkan koma: <strong>Bantuan Uang Tunai</strong>, <strong>Barang</strong>, <strong>Jasa</strong>.</li>
                <li>Jika Barang dan Jasa dipilih sekaligus, awali setiap rincian pada kolom Rincian Barang / Jasa dengan <code>Barang:</code> atau <code>Jasa:</code> dan pisahkan beberapa rincian dengan baris baru atau tanda <code>|</code>.</li>
                <li>Kolom TPB boleh memakai kode atau nama TPB yang sudah terdaftar. Nilai realisasi program dihitung dari Uang Real, Nilai Valuasi, dan Nilai Barang Bekas.</li>
                <li>Status akhir yang diterima: <strong>Selesai / Dilaksanakan</strong> atau <strong>Berhenti</strong>. Baris dengan format atau referensi yang tidak valid akan ditampilkan sebagai gagal, tanpa menggagalkan baris lain.</li>
            </ul>
        </section>

        @if($result)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-live="polite">
                <h2 class="text-xl font-bold text-slate-900">Hasil Impor</h2>
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-emerald-50 p-4"><span class="text-sm text-emerald-800">Berhasil diimpor</span><strong class="mt-1 block text-2xl text-emerald-950">{{ $result['imported'] }}</strong></div>
                    <div class="rounded-xl bg-amber-50 p-4"><span class="text-sm text-amber-800">Dilewati</span><strong class="mt-1 block text-2xl text-amber-950">{{ $result['skipped'] }}</strong></div>
                    <div class="rounded-xl bg-red-50 p-4"><span class="text-sm text-red-800">Gagal</span><strong class="mt-1 block text-2xl text-red-950">{{ $result['failed'] }}</strong></div>
                </div>
                @if($result['rows'] !== [])
                    <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                        <table class="w-full min-w-[560px] border-collapse text-left text-sm">
                            <thead class="bg-slate-100 text-slate-700">
                                <tr><th class="p-3 font-bold">Baris Excel</th><th class="p-3 font-bold">Keterangan</th></tr>
                            </thead>
                            <tbody>
                                @foreach($result['rows'] as $row)
                                    <tr class="border-t border-slate-200">
                                        <td class="whitespace-nowrap p-3 font-semibold text-slate-800">{{ $row['row'] }}</td>
                                        <td class="p-3 text-slate-700">{{ $row['message'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </main>
</x-layouts.admin>
