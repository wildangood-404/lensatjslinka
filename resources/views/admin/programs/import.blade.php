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

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">Format file</h2>
            <ul class="mt-3 list-inside list-disc space-y-1 text-sm text-slate-600">
                <li>Gunakan worksheet <strong>Program TJSL 2026</strong> atau worksheet pertama.</li>
                <li>Tanggal Program harus berada pada tahun 2026. Format tanggal yang didukung: YYYY-MM-DD atau DD/MM/YYYY.</li>
                <li>Kolom Status memakai salah satu kode berikut: <code>{{ implode(', ', $statuses) }}</code>; kosong berarti <code>draft</code>.</li>
                <li>Prioritas diisi Ya/Tidak. Anggaran boleh berupa angka atau nominal dengan pemisah ribuan.</li>
                <li>Maksimal 1.000 baris dan ukuran file 10 MB. Program dengan nama dan tanggal yang sudah ada akan dilewati.</li>
            </ul>
            <a href="{{ route('admin.programs.import.template') }}" class="mt-5 inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800">
                Unduh Template Excel
            </a>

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
            <section class="mt-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm" aria-live="polite">
                <h2 class="text-lg font-semibold text-slate-900">Hasil Import</h2>
                <p class="mt-2 text-sm text-slate-700">
                    {{ $result['imported'] }} berhasil,
                    {{ $result['skipped'] }} dilewati,
                    {{ $result['failed'] }} gagal.
                </p>
                @if($result['rows'] !== [])
                    <div class="mt-4 overflow-x-auto">
                        <table class="min-w-full border-collapse text-left text-sm">
                            <thead><tr class="bg-slate-100"><th class="border px-3 py-2">Baris Excel</th><th class="border px-3 py-2">Pesan</th></tr></thead>
                            <tbody>
                                @foreach($result['rows'] as $row)
                                    <tr>
                                        <td class="border px-3 py-2 font-semibold">{{ $row['row'] }}</td>
                                        <td class="border px-3 py-2">{{ $row['message'] }}</td>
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
