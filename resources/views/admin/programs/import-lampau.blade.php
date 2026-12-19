<x-layouts.admin title="Input Program Lampau">
    <main class="mx-auto max-w-6xl space-y-6">
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-950">Input Program Lampau</h1>
                <p class="mt-2 max-w-3xl text-sm text-slate-600">
                    Impor program historis yang sudah berstatus akhir. Program yang berhasil akan langsung masuk ke Status Program, Report Program, Monitoring, dan grafik capaian.
                </p>
            </div>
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

        <x-excel-upload-card :template-url="route($routePrefix.'.programs.import-lampau.template')">
            <x-slot:guidance>
                <p>Gunakan file <strong>.xlsx</strong> atau <strong>.xls</strong>, maksimal 10 MB dan 1.000 baris. Jangan mengubah, menghapus, atau memindahkan header pada baris 1. Nama Program maksimal 255 karakter.</p>
                <p><strong>Urutan 14 kolom:</strong> 1. Nama Program; 2. Program Kerja; 3. Tanggal Pelaksanaan; 4. Penerima; 5. Wilayah; 6. Bantuan Uang; 7. Jumlah Uang (Rp); 8. Barang; 9. Nama Barang; 10. Jasa; 11. Nama Jasa; 12. Realisasi (Dana TJSL) (Rp); 13. Realisasi (Dana Valuasi) (Rp); 14. Status Program.</p>
                <p><strong>Wajib:</strong> Nama Program, Program Kerja, Tanggal Pelaksanaan, Penerima, Wilayah, Bantuan Uang, Barang, Jasa, dan Status Program. Pilih <strong>Ya</strong> atau <strong>Tidak</strong> pada ketiga kolom bantuan.</p>
                <p><strong>Rincian bersyarat:</strong> Jumlah Uang (Rp) wajib diisi jika Bantuan Uang = Ya; kosongkan atau isi 0 jika Tidak. Nama Barang wajib diisi jika Barang = Ya, dan Nama Jasa wajib diisi jika Jasa = Ya. Jika Tidak, kolom rincian harus kosong.</p>
                <p><strong>Nama Barang / Nama Jasa:</strong> pisahkan beberapa item dengan koma. Contoh barang: <code>Laptop, Printer, Meja Kerja</code>; contoh jasa: <code>Pelatihan Digital Marketing, Pendampingan Sertifikasi</code>.</p>
                <p><strong>Wilayah:</strong> gunakan penulisan nama yang konsisten, misalnya <code>Kota Madiun</code>, <code>Kab. Madiun</code>, atau <code>Banyuwangi</code>.</p>
                <p><strong>Tanggal dan nominal:</strong> gunakan format tanggal <code>YYYY-MM-DD</code>, contoh <code>2025-03-15</code>. Jumlah Uang dan kedua kolom Realisasi harus berupa angka murni tanpa simbol Rp atau pemisah ribuan. Realisasi yang kosong dihitung 0.</p>
                <p><strong>Jumlah Uang (Rp)</strong> adalah nominal bantuan tunai, sedangkan <strong>Realisasi (Dana TJSL) (Rp)</strong> adalah total dana TJSL yang direalisasikan dan dihitung di grafik serta report.</p>
                <p><strong>Program Kerja:</strong> pilih dari dropdown Excel atau gunakan format <code>[Nama Program Kerja] [TPB n]</code> dari sheet <strong>Daftar Program Kerja</strong>. Pilar, TPB, CID / NON CID / PUMK, dan Status Prioritas diisi otomatis dari Program Kerja &amp; RKA. Status Program berisi <strong>Selesai / Dilaksanakan</strong> atau <strong>Berhenti</strong>.</p>
                <p>Baris dengan kombinasi Nama Program, Tanggal Pelaksanaan, dan Total Realisasi yang sudah ada akan dilewati. Program Kerja yang tidak ditemukan akan ditandai pada hasil validasi per baris.</p>
            </x-slot:guidance>
            <div>
                <h2 class="text-lg font-bold text-slate-900">Upload File Excel</h2>
                <p class="mt-1 text-sm text-slate-600">Format yang diterima: .xlsx atau .xls, maksimal 10 MB dan 1.000 baris.</p>
            </div>
            <form method="POST" action="{{ route($routePrefix.'.programs.import-lampau.store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <label for="historical-program-file" class="block text-sm font-semibold text-slate-700">File program historis</label>
                <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-4">
                    <input id="historical-program-file" name="import_file" type="file" accept=".xlsx,.xls" required
                        class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-xl file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100">
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 font-semibold text-white shadow-sm hover:bg-blue-700">
                    Validasi dan Impor
                </button>
            </form>
        </x-excel-upload-card>

        @if($result)
            <x-import-result-summary :result="$result" identity-label="Nama Program" />
        @endif
    </main>
</x-layouts.admin>
