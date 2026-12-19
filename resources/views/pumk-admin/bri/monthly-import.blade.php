<x-layouts.admin title="Tambah UMKM Binaan Via BRI">
    @include('pumk-admin.partials.module-styles')

    <style>
        .bri-monthly-import{padding-top:14px}
        .bri-upload-intro{display:flex;align-items:center;gap:12px}
        .bri-upload-icon{display:grid;width:42px;height:42px;flex:none;place-items:center;border-radius:10px;background:#e0e7ff;color:#3730a3}
        .bri-upload-icon svg{width:22px;height:22px}
        .bri-upload-selected{min-height:18px;margin:0;color:#475569;font-size:12px;overflow-wrap:anywhere}
        .bri-template-columns{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 12px;margin:0;padding:0;list-style:none}
        .bri-template-item{display:flex;min-height:48px;align-items:center;gap:10px;border:1px solid #e2e8f0;border-radius:9px;background:#fff;padding:9px 11px;color:#475569;font-size:12px;line-height:1.45;overflow-wrap:anywhere}
        .bri-template-number{display:grid;width:25px;height:25px;flex:none;place-items:center;border-radius:999px;background:#eef2ff;color:#3730a3;font-size:11px;font-weight:700}
        @media(max-width:800px){.bri-template-columns{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:540px){.bri-template-columns{grid-template-columns:1fr}}
    </style>

    <div class="pumk-page bri-monthly-import">
        <div class="pumk-action-header">
            <div class="pumk-action-header-top">
                <div>
                    <h1 class="pumk-page-title">Tambah UMKM Binaan Via BRI</h1>
                    <p class="pumk-page-subtitle">Unggah satu laporan bulanan. Unggahan ulang pada periode yang sama mengganti snapshot periode tersebut saja.</p>
                </div>
                @include('pumk-admin.partials.partner-logos', ['showBri' => true])
            </div>
            <div class="pumk-action-toolbar" role="toolbar" aria-label="Aksi UMKM Binaan Via BRI">
                <a href="{{ route('pumk-admin.umkm-binaan-bri.index') }}" class="pumk-action-button pumk-action-button-secondary">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m10 17-5-5 5-5M5 12h14"/></svg>
                    <span>Kembali ke daftar</span>
                </a>
            </div>
        </div>

        @if($errors->any())
            <div class="pumk-alert error" role="alert">
                <strong>File belum dapat diproses:</strong>
                <ul style="margin:8px 0 0;padding-left:20px">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if(session('success'))<div class="pumk-alert success" role="status">{{ session('success') }}</div>@endif
        @if(session('warning'))<div class="pumk-alert warning" role="status">{{ session('warning') }}</div>@endif

        @if($result = session('import_result'))
            <x-import-result-summary
                :result="$result"
                identity-label="Nama Mitra Binaan"
                title="Hasil Upload"
                :subtitle="($months[$result['bulan']] ?? '—').' '.$result['tahun'].' · '.$result['baris'].' baris · Total outstanding Rp '.number_format((float) $result['total_saldo'], 0, ',', '.')"
            />
        @endif

        <x-excel-upload-card :template-url="route('pumk-admin.umkm-binaan-bri.template')">
            <x-slot:guidance>
                <p>Gunakan .xlsx, .xls, atau .csv (maksimal 15 MB); jangan mengubah atau menghapus header baris pertama. Tanggal gunakan YYYY-MM-DD dan angka tanpa titik, koma, atau simbol Rp.</p>
                <p><strong>Kolom template (17 atribut):</strong> isi data mulai baris 2. Kolom Reschedule Ke bersifat opsional bila disertakan.</p>
                <ol class="bri-template-columns">
                    @foreach(\App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS as $header)
                        <li class="bri-template-item"><span class="bri-template-number">{{ $loop->iteration }}</span><span>{{ $header }}</span></li>
                    @endforeach
                </ol>
                <p><strong>Data wajib:</strong> Nama Mitra Binaan (maksimal 255 karakter), Outstanding (Rp), dan Kolektabilitas BUMN. Data lainnya opsional; tanggal kosong diperbolehkan. Jika kolom Reschedule Ke ditambahkan, isi 0–255 atau Ya/Tidak.</p>
                <p><strong>Kolektabilitas:</strong> Lancar, Kurang Lancar, Diragukan, atau Macet. Beberapa format tanggal umum dan tanggal Excel juga dapat dibaca.</p>
                <p><strong>Tips:</strong> unggahan ulang mengganti snapshot periode terpilih. Periksa tabel detail hasil, perbaiki nomor baris dan kolom yang disebutkan, lalu unggah ulang file.</p>
            </x-slot:guidance>
            <div class="mb-4">
                <h2 class="text-lg font-bold text-slate-900">Upload Laporan Bulanan</h2>
                <p class="mt-1 text-sm text-slate-600">Format .xlsx, .xls, atau .csv; ukuran maksimal 15 MB.</p>
            </div>
            <form method="POST" action="{{ route('pumk-admin.umkm-binaan-bri.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="pumk-field">
                        <label for="bulan">Bulan Laporan</label>
                        <select id="bulan" name="bulan" class="pumk-select" required>
                            @foreach($months as $month => $label)
                                <option value="{{ $month }}" @selected($defaultMonth === $month)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('bulan')<span class="pumk-field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="pumk-field">
                        <label for="tahun">Tahun Laporan</label>
                        <input id="tahun" name="tahun" type="number" min="1900" max="2100" step="1" value="{{ $defaultYear }}" class="pumk-input" required>
                        @error('tahun')<span class="pumk-field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="pumk-field sm:col-span-2" x-data="{ fileName: '' }">
                        <label for="import_file" class="text-sm font-semibold text-slate-700">File Excel / CSV</label>
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/60 p-4">
                            <input
                                id="import_file"
                                name="import_file"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="block w-full text-sm text-slate-700 file:mr-3 file:rounded-xl file:border-0 file:bg-blue-50 file:px-4 file:py-2 file:font-semibold file:text-blue-700 hover:file:bg-blue-100"
                                x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
                                required
                            >
                        </div>
                        <p class="bri-upload-selected" role="status" x-text="fileName || 'Belum ada file dipilih'">Belum ada file dipilih</p>
                        @error('import_file')<span class="pumk-field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-2.5 font-semibold text-white shadow-sm hover:bg-blue-700">
                    Upload dan Perbarui Snapshot
                </button>
            </form>
        </x-excel-upload-card>

    </div>
</x-layouts.admin>
