<x-layouts.pumk-admin title="Tambah UMKM Binaan Via BRI">
    @include('pumk-admin.partials.module-styles')

    <style>
        .bri-monthly-import{padding-top:14px}
        .bri-monthly-import-header{display:flex;flex-direction:column;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px}
        .bri-monthly-import-header-actions{display:flex;align-items:center;justify-content:flex-end;gap:14px;flex-wrap:wrap}
        .bri-monthly-import-header-actions>a{flex:0 0 auto}
        .bri-upload-panel{display:grid;gap:12px;border:1px solid #e2e8f0;border-radius:12px;background:#f8fafc;padding:16px}
        .bri-upload-intro{display:flex;align-items:center;gap:12px}
        .bri-upload-icon{display:grid;width:42px;height:42px;flex:none;place-items:center;border-radius:10px;background:#e0e7ff;color:#3730a3}
        .bri-upload-icon svg{width:22px;height:22px}
        .bri-upload-input{display:block;width:100%;min-height:52px;border:1px dashed #94a3b8;border-radius:9px;background:#fff;padding:7px;color:#475569;font:400 13px Poppins,sans-serif}
        .bri-upload-input:focus{border-color:#2653ff;outline:3px solid rgba(38,83,255,.14)}
        .bri-upload-input::file-selector-button{margin-right:12px;border:0;border-radius:7px;background:#e2e8f0;padding:10px 14px;color:#1e293b;font:600 13px Poppins,sans-serif;cursor:pointer}
        .bri-upload-input::file-selector-button:hover{background:#cbd5e1}
        .bri-upload-selected{min-height:18px;margin:0;color:#475569;font-size:12px;overflow-wrap:anywhere}
        .bri-template-columns{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px 12px;margin:0;padding:0;list-style:none}
        .bri-template-item{display:flex;min-height:48px;align-items:center;gap:10px;border:1px solid #e2e8f0;border-radius:9px;background:#fff;padding:9px 11px;color:#475569;font-size:12px;line-height:1.45;overflow-wrap:anywhere}
        .bri-template-number{display:grid;width:25px;height:25px;flex:none;place-items:center;border-radius:999px;background:#eef2ff;color:#3730a3;font-size:11px;font-weight:700}
        @media(min-width:768px){.bri-monthly-import-header{flex-direction:row;align-items:center}}
        @media(max-width:767px){.bri-monthly-import-header-actions{width:100%;justify-content:space-between}}
        @media(max-width:800px){.bri-template-columns{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:540px){.bri-monthly-import-header-actions{justify-content:flex-start;gap:10px}.bri-template-columns{grid-template-columns:1fr}.bri-upload-panel{padding:13px}}
    </style>

    <div class="pumk-page bri-monthly-import">
        <div class="pumk-page-header bri-monthly-import-header">
            <div>
                <h1 class="pumk-page-title">Tambah UMKM Binaan Via BRI</h1>
                <p class="pumk-page-subtitle">Unggah satu laporan bulanan. Unggahan ulang pada periode yang sama mengganti snapshot periode tersebut saja.</p>
            </div>
            <div class="pumk-page-header-actions bri-monthly-import-header-actions">
                <a href="{{ route('pumk-admin.umkm-binaan-bri.index') }}" class="pumk-secondary-button">Kembali ke daftar</a>
                @include('pumk-admin.partials.partner-logos', ['showBri' => true])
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
            <section class="pumk-card" style="margin-bottom:20px;padding:18px">
                <h2 style="margin:0 0 10px;font-size:16px;font-weight:700">Hasil Upload</h2>
                <p style="margin:0">
                    {{ $months[$result['bulan']] ?? '—' }} {{ $result['tahun'] }} ·
                    {{ $result['baris'] }} baris · Total outstanding Rp {{ number_format((float) $result['total_saldo'], 0, ',', '.') }}.
                    {{ $result['pesan'] }}
                </p>
            </section>
        @endif

        <section class="pumk-card" style="padding:22px">
            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:18px">
                <div>
                    <h2 style="margin:0;font-size:16px;font-weight:700">Upload Laporan Bulanan</h2>
                    <p style="margin:5px 0 0;color:#64748b;font-size:12px">Format .xlsx, .xls, atau .csv; ukuran maksimal 15 MB.</p>
                </div>
                <a href="{{ route('pumk-admin.umkm-binaan-bri.template') }}" class="pumk-secondary-button">Unduh Template Excel</a>
            </div>

            <form method="POST" action="{{ route('pumk-admin.umkm-binaan-bri.import') }}" enctype="multipart/form-data">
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
                        <label for="import_file">File Excel / CSV</label>
                        <div class="bri-upload-panel">
                            <div class="bri-upload-intro">
                                <span class="bri-upload-icon" aria-hidden="true">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5"/><path d="M5 14v4.5A1.5 1.5 0 0 0 6.5 20h11a1.5 1.5 0 0 0 1.5-1.5V14"/></svg>
                                </span>
                                <div>
                                    <p style="margin:0;font-size:13px;font-weight:700;color:#1e293b">Pilih laporan Excel atau CSV</p>
                                    <p style="margin:3px 0 0;font-size:12px;color:#64748b">Format XLSX, XLS, atau CSV · Maksimal 15 MB</p>
                                </div>
                            </div>
                            <input
                                id="import_file"
                                name="import_file"
                                type="file"
                                accept=".xlsx,.xls,.csv"
                                class="bri-upload-input"
                                x-on:change="fileName = $event.target.files.length ? $event.target.files[0].name : ''"
                                required
                            >
                            <p class="bri-upload-selected" role="status" x-text="fileName || 'Belum ada file dipilih'">Belum ada file dipilih</p>
                        </div>
                        @error('import_file')<span class="pumk-field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:18px">
                    <button type="submit" class="pumk-primary-button">Upload dan Perbarui Snapshot</button>
                </div>
            </form>
        </section>

        <section class="pumk-card" style="margin-top:18px;padding:18px">
            <h2 style="margin:0 0 10px;font-size:15px;font-weight:700">Kolom Template (17 atribut)</h2>
            <ol class="bri-template-columns">
                @foreach(\App\Services\Pumk\PumkBriMonthlySnapshotImportService::TEMPLATE_HEADERS as $header)
                    <li class="bri-template-item"><span class="bri-template-number">{{ $loop->iteration }}</span><span>{{ $header }}</span></li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts.pumk-admin>
