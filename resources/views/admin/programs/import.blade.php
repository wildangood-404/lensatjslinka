<x-layouts.admin title="Import Program TJSL">
    <main class="mx-auto max-w-5xl px-4 py-8">
        <header class="mb-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-900">Import Program TJSL 2026</h1>
                <p class="mt-2 text-sm text-slate-600">Unggah data program tahun 2026 menggunakan template Excel.</p>
            </div>
            <a href="{{ route('admin.programs.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Kembali ke Status Program
            </a>
        </header>

        @if($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                <strong>File belum dapat diimpor:</strong>
                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <details class="rounded-xl border border-blue-200 bg-blue-50/70 p-5">
            <summary class="cursor-pointer text-lg font-semibold text-blue-950">Panduan Pengisian Excel</summary>
            <div class="mt-4 space-y-3 text-sm leading-6 text-blue-900">
                <a href="{{ route('admin.programs.import.template') }}" class="inline-flex rounded-lg bg-blue-700 px-4 py-2.5 font-semibold text-white hover:bg-blue-800">
                    Download Template Excel
                </a>
                <p>Gunakan .xlsx, .xls, atau .csv, maksimal 10 MB dan 1.000 baris. Jangan mengubah, menghapus, atau memindahkan header pada baris 1. Tanggal harus berada pada tahun 2026 dan memakai format <code>YYYY-MM-DD</code> (DD/MM/YYYY juga diterima). Isi nominal dengan angka saja tanpa titik, koma, atau simbol Rp.</p>
                <p><strong>Wajib:</strong> Tanggal Program, Pilar, Nama Program, Deskripsi Program, Sasaran Program, Lokasi Program, Status, dan Prioritas. Slug yang dibuat dari Nama Program dan Tanggal Program dibatasi maksimal 200 karakter.</p>
                <p><strong>Opsional:</strong> Mitra Program, Tujuan Program, Rencana Anggaran, dan Realisasi Anggaran. Prioritas menerima Ya/Tidak, true/false, atau 1/0. Status: <code>{{ implode(', ', $statuses) }}</code>; sel kosong menjadi <code>draft</code>.</p>
                <p>Gunakan nama atau slug Pilar yang terdaftar. Baris dengan kombinasi Nama Program dan Tanggal yang sudah ada akan dilewati; nominal berbeda tidak mengubah aturan duplikat modul ini. Periksa tabel hasil untuk memperbaiki baris tanpa mengubah header.</p>
            </div>
        </details>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Upload File Excel</h2>
            <form method="POST" action="{{ route('admin.programs.import.store') }}" enctype="multipart/form-data" class="mt-6 border-t border-slate-200 pt-5">
                @csrf
                <label for="import_file" class="mb-2 block text-sm font-semibold text-slate-800">Pilih file Excel atau CSV</label>
                <input id="import_file" name="import_file" type="file" accept=".xlsx,.xls,.csv" required class="block w-full rounded-lg border border-slate-300 p-2 text-sm">
                <button type="submit" class="mt-4 rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800">
                    Impor Program
                </button>
            </form>
        </section>

        @if($result = session('import_result'))
            <x-import-result-summary :result="$result" identity-label="Nama Program" title="Hasil Impor" />
        @endif
    </main>
</x-layouts.admin>
