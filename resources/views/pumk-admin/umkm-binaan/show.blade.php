<x-layouts.pumk-admin :title="$sourceCategory === 'bri' ? 'Profil UMKM Binaan Via BRI' : 'Profil UMKM Binaan'">
    @include('pumk-admin.partials.module-styles')

    @php
        $briMode = $sourceCategory === 'bri';
        $binaanLabel = $briMode ? 'UMKM Binaan Via BRI' : 'UMKM Binaan';
        $binaanRoutePrefix = $briMode ? 'pumk-admin.umkm-binaan-bri' : 'pumk-admin.umkm-binaan';
        $mitraRoutePrefix = $briMode ? 'pumk-admin.umkm-binaan-bri' : 'pumk-admin.mitra';
        $pinjaman = $selectedLoan;
        $initialTab = request()->query('tab') === 'monitoring'
            ? 'monitoring'
            : (request()->query('tab') === 'piutang' && ! $briMode ? 'piutang' : 'profil');
        $profileValue = static fn ($value) => filled($value) ? $value : 'Belum diisi';
        $formatDate = static fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d-m-Y') : 'Belum diisi';
        $rupiah = static fn ($value) => 'Rp '.number_format((float) ($value ?? 0), 0, ',', '.');
        $angka = static fn ($value) => number_format((float) ($value ?? 0), 0, ',', '.');
        $moneyInput = static fn ($value) => $value === null || $value === '' ? '' : number_format((float) $value, 0, ',', '.');
        $addressDetails = static function (string $prefix) use ($mitra): array {
            $legacyFallback = $prefix === 'ktp';

            return [
                'full' => $mitra->{"alamat_{$prefix}_lengkap"} ?: ($legacyFallback ? $mitra->alamat : null),
                'desa' => $mitra->{"alamat_{$prefix}_desa"},
                'rt' => $mitra->{"alamat_{$prefix}_rt"},
                'rw' => $mitra->{"alamat_{$prefix}_rw"},
                'kecamatan' => $mitra->{"alamat_{$prefix}_kecamatan"},
                'kabupaten' => $mitra->{"alamat_{$prefix}_kabupaten_kota"} ?: ($legacyFallback ? ($mitra->kabupaten_kota ?: $mitra->wilayah?->nama) : null),
                'provinsi' => $mitra->{"alamat_{$prefix}_provinsi"} ?: ($legacyFallback ? $mitra->provinsi : null),
                'share_lok' => $mitra->{"alamat_{$prefix}_share_lok"},
            ];
        };
        $ktpAddress = $addressDetails('ktp');
        $domicileAddress = $mitra->alamat_domisili_sama_ktp ? $ktpAddress : $addressDetails('domisili');
        $businessAddress = $mitra->alamat_usaha_sama_ktp ? $ktpAddress : $addressDetails('usaha');
        $googleMapsUrl = static function ($value): ?string {
            $location = trim((string) $value);
            if ($location === '') {
                return null;
            }

            if (filter_var($location, FILTER_VALIDATE_URL)) {
                $scheme = strtolower((string) parse_url($location, PHP_URL_SCHEME));
                $host = strtolower((string) parse_url($location, PHP_URL_HOST));
                $isGoogleMapsHost = $host === 'google.com'
                    || str_ends_with($host, '.google.com')
                    || $host === 'maps.app.goo.gl';

                return in_array($scheme, ['http', 'https'], true) && $isGoogleMapsHost ? $location : null;
            }

            if (preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $location, $matches)) {
                $latitude = (float) $matches[1];
                $longitude = (float) $matches[2];
                if (abs($latitude) <= 90 && abs($longitude) <= 180) {
                    return 'https://www.google.com/maps?q='.rawurlencode("{$latitude},{$longitude}");
                }
            }

            return null;
        };
        $collectibilityLabels = [
            'lancar' => 'Lancar',
            'kurang_lancar' => 'Kurang Lancar',
            'diragukan' => 'Diragukan',
            'macet' => 'Macet',
            'bermasalah' => 'Bermasalah',
        ];
        $statusLabels = $collectibilityLabels;
        $status = array_key_exists('kolektibilitas', $calculation ?? [])
            ? $calculation['kolektibilitas']
            : $selectedLoan?->kolektibilitas;
        $isRescheduled = filled($selectedLoan?->reschedule_ke1)
            || filled($selectedLoan?->reschedule_ke2)
            || filled($selectedLoan?->reschedule_ke3)
            || filled($selectedLoan?->reschedule_ke4)
            || $selectedLoan?->rescheduleVersions->isNotEmpty();
        $collectibilityClass = match ($selectedLoan?->kolektibilitas) {
            'lancar' => 'is-good',
            'kurang_lancar' => 'is-warning',
            'diragukan' => 'is-orange',
            'macet' => 'is-danger',
            'bermasalah' => 'is-critical',
            default => 'is-muted',
        };
        $loanStatusLabels = [
            'aktif' => 'Aktif',
            'lunas' => 'Lunas',
            'reschedule' => 'Reschedule',
            'bermasalah' => 'Bermasalah',
        ];
        $documents = $mitra->dokumenPendukung->map(function ($document) use ($mitra, $binaanRoutePrefix): array {
            $previewable = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            return [
                'kind' => 'Dokumen Pendukung',
                'filename' => $document->nama_file_asli,
                'mime' => $document->mime_type,
                'size' => $document->file_size,
                'reference' => null,
                'can_preview' => in_array($document->mime_type, $previewable, true),
                'preview_url' => route($binaanRoutePrefix.'.documents.view', [$mitra, $document]),
                'download_url' => route($binaanRoutePrefix.'.documents.download', [$mitra, $document]),
            ];
        })->concat($mitra->pinjaman->flatMap(function ($loan) use ($mitra, $binaanRoutePrefix): array {
            $previewable = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            return $loan->dokumenKontrak->map(function ($document) use ($mitra, $loan, $previewable, $binaanRoutePrefix): array {
                return [
                    'kind' => \App\Models\PumkPinjamanDokumen::TYPES[$document->jenis_dokumen] ?? 'Dokumen Kontrak',
                    'filename' => $document->nama_file_asli,
                    'mime' => $document->mime_type,
                    'size' => $document->file_size,
                    'reference' => $loan->spj_awal,
                    'can_preview' => in_array($document->mime_type, $previewable, true),
                    'preview_url' => route($binaanRoutePrefix.'.loans.documents.view', [$mitra, $loan, $document]),
                    'download_url' => route($binaanRoutePrefix.'.loans.documents.download', [$mitra, $loan, $document]),
                ];
            })->all();
        }))->values();
    @endphp

    @unless($briMode)
        @include('pumk-admin.mitra.partials.card.styles')
    @endunless
    <style>
        [x-cloak]{display:none!important}
        .umkm-profile-page{max-width:1280px;padding:18px;border-radius:24px;background:rgba(248,250,252,.72)}
        .umkm-profile-back{display:inline-flex;align-items:center;gap:7px;margin-bottom:14px;color:#475569;font-size:13px;font-weight:600;text-decoration:none}
        .umkm-profile-back:hover{color:#2563eb}
        .umkm-profile-hero,.umkm-profile-card{border:1px solid rgba(226,232,240,.9);border-radius:18px;background:#fff;box-shadow:0 2px 6px rgba(15,23,42,.045)}
        .umkm-profile-hero{padding:24px}
        .umkm-hero-top{display:flex;align-items:flex-start;justify-content:space-between;gap:20px}
        .umkm-hero-top h1{margin:0;color:#0f172a;font-size:28px;font-weight:700;letter-spacing:-.03em;line-height:1.25}
        .umkm-hero-subtitle{display:flex;flex-wrap:wrap;align-items:center;gap:7px;margin-top:8px;color:#64748b;font-size:12px}
        .umkm-hero-separator{color:#cbd5e1}
        .umkm-status-badge{display:inline-flex;align-items:center;border-radius:999px;padding:5px 10px;font-size:10px;font-weight:700;white-space:nowrap}
        .umkm-status-badge.is-good{background:#dcfce7;color:#166534}
        .umkm-status-badge.is-warning{background:#fef3c7;color:#92400e}
        .umkm-status-badge.is-orange{background:#ffedd5;color:#9a3412}
        .umkm-status-badge.is-danger{background:#fee2e2;color:#991b1b}
        .umkm-status-badge.is-critical{border:1px solid #7f1d1d;background:#7f1d1d;color:#fff}
        .umkm-status-badge.is-muted{background:#f1f5f9;color:#475569}
        .umkm-profile-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px;margin-top:24px;border:1px solid #e2e8f0;border-radius:12px;background:#f1f5f9;padding:5px}
        .umkm-profile-tabs button{display:flex;min-height:42px;align-items:center;justify-content:center;gap:8px;border:0;border-radius:8px;background:transparent;color:#64748b;font:500 12px Poppins,sans-serif;cursor:pointer}
        .umkm-profile-tabs button.is-active{background:#fff;color:#2563eb;font-weight:700;box-shadow:0 1px 3px rgba(15,23,42,.12)}
        .umkm-profile-tabs svg{width:17px;height:17px}
        .umkm-profile-card{margin-top:16px;padding:24px}
        .umkm-profile-heading{display:flex;align-items:flex-start;gap:12px;margin-bottom:20px}
        .umkm-profile-icon{display:grid;width:40px;height:40px;flex:none;place-items:center;border:1px solid #dbeafe;border-radius:12px;background:#eff6ff;color:#2563eb}
        .umkm-profile-icon svg{width:20px;height:20px}
        .umkm-profile-heading h2{margin:0;color:#0f172a;font-size:16px;font-weight:700}
        .umkm-profile-heading p{margin:4px 0 0;color:#64748b;font-size:12px}
        .umkm-profile-photo-frame{display:flex;aspect-ratio:3/4;max-width:200px;align-items:center;justify-content:center;overflow:hidden;border:1px solid #e2e8f0;border-radius:13px;background:#f8fafc;color:#94a3b8}
        .umkm-profile-photo-frame img{width:100%;height:100%;object-fit:cover}
        .umkm-profile-photo-empty{display:flex;flex-direction:column;align-items:center;gap:10px;text-align:center}
        .umkm-profile-photo-empty svg{width:42px;height:42px;color:#94a3b8}
        .umkm-profile-photo-empty span{font-size:11px}
        .umkm-profile-rows{overflow:hidden;border:1px solid #e2e8f0;border-radius:12px}
        .umkm-profile-row{display:grid;grid-template-columns:minmax(150px,.8fr) minmax(0,1.4fr);gap:16px;padding:11px 14px}
        .umkm-profile-row:nth-child(even){background:#f8fafc}
        .umkm-profile-row>span{color:#64748b;font-size:11px;font-weight:600}
        .umkm-profile-row>strong{min-width:0;color:#1e293b;font-size:12px;font-weight:600;overflow-wrap:anywhere;line-height:1.55}
        .umkm-profile-address{height:100%;border:1px solid #e2e8f0;border-radius:14px;background:#fff;padding:18px}
        .umkm-profile-address-heading{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:14px}
        .umkm-profile-address-heading h3{margin:0;color:#334155;font-size:11px;font-weight:700;letter-spacing:.07em}
        .umkm-address-details{overflow:hidden;border:1px solid #e2e8f0;border-radius:10px}
        .umkm-address-row{display:grid;grid-template-columns:minmax(115px,.8fr) minmax(0,1.4fr);gap:12px;padding:9px 11px}
        .umkm-address-row:nth-child(even){background:#f8fafc}
        .umkm-address-row span{color:#64748b;font-size:10px;font-weight:600}
        .umkm-address-row strong{color:#334155;font-size:11px;font-weight:500;line-height:1.5;overflow-wrap:anywhere}
        .umkm-map-link{display:inline-flex;align-items:center;gap:6px;margin-top:12px;border-radius:8px;background:#eff6ff;padding:8px 11px;color:#2563eb;font-size:11px;font-weight:700;text-decoration:none}
        .umkm-map-link:hover{background:#dbeafe}
        .umkm-map-link svg{width:15px;height:15px}
        .umkm-profile-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
        .umkm-profile-item{min-width:0;border:1px solid #e2e8f0;border-radius:11px;background:#fff;padding:13px}
        .umkm-profile-item span{display:block;color:#64748b;font-size:10px;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
        .umkm-profile-item strong{display:block;margin-top:6px;color:#0f172a;font-size:13px;font-weight:600;overflow-wrap:anywhere;line-height:1.55}
        .umkm-finance-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px}
        .umkm-finance-card{min-width:0;border:1px solid #dbeafe;border-radius:12px;background:linear-gradient(135deg,#f8fbff,#eff6ff);padding:14px}
        .umkm-finance-card span{display:block;color:#64748b;font-size:10px;font-weight:600;line-height:1.5}
        .umkm-finance-card strong{display:block;margin-top:7px;color:#0f172a;font-size:15px;font-weight:700;overflow-wrap:anywhere}
        .umkm-table-wrap{overflow-x:auto;border:1px solid #e2e8f0;border-radius:12px}
        .umkm-profile-table{width:100%;border-collapse:collapse;min-width:720px}
        .umkm-profile-table th{background:#f8fafc;color:#64748b;font-size:10px;font-weight:700;text-align:left;text-transform:uppercase;letter-spacing:.04em}
        .umkm-profile-table th,.umkm-profile-table td{border-bottom:1px solid #e2e8f0;padding:11px 12px;vertical-align:middle}
        .umkm-profile-table td{color:#334155;font-size:11px}
        .umkm-profile-table tbody tr:last-child td{border-bottom:0}
        .umkm-document-list{display:grid;gap:9px}
        .umkm-document-card{display:flex;align-items:center;justify-content:space-between;gap:15px;border:1px solid #e2e8f0;border-radius:12px;background:#fff;padding:13px}
        .umkm-document-meta{display:flex;min-width:0;align-items:center;gap:12px}
        .umkm-document-icon{display:grid;width:38px;height:38px;flex:none;place-items:center;border-radius:10px;background:#eff6ff;color:#2563eb}
        .umkm-document-icon svg{width:19px;height:19px}
        .umkm-document-meta strong{display:block;color:#1e293b;font-size:12px;font-weight:700}
        .umkm-document-meta span{display:block;margin-top:3px;color:#64748b;font-size:10px;overflow-wrap:anywhere}
        .umkm-document-actions{display:flex;flex:none;gap:7px}
        .umkm-document-actions a{display:inline-flex;min-height:33px;align-items:center;justify-content:center;border:1px solid #dbeafe;border-radius:8px;background:#eff6ff;padding:0 11px;color:#2563eb;font-size:10px;font-weight:700;text-decoration:none}
        .umkm-document-actions a:hover{background:#dbeafe}
        .umkm-document-actions a.is-download{border-color:#e2e8f0;background:#f8fafc;color:#475569}
        .umkm-profile-empty{border:1px dashed #cbd5e1;border-radius:12px;background:#f8fafc;padding:28px 18px;color:#64748b;text-align:center}
        .umkm-profile-empty svg{width:32px;height:32px;margin:0 auto 9px;color:#94a3b8}
        .umkm-profile-empty strong{display:block;color:#334155;font-size:12px}
        .umkm-profile-empty p{margin:5px 0 0;font-size:11px}
        .umkm-profile-section-label{margin:20px 0 10px;color:#334155;font-size:12px;font-weight:700}
        .umkm-profile-page .pumk-primary-button{white-space:nowrap}
        .profile-card-actions{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:12px}
        .umkm-profile-page .profile-update-panel{margin-top:24px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 2px 6px rgba(15,23,42,.045)}
        .profile-history-panel{margin-top:24px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;padding:22px;box-shadow:0 2px 6px rgba(15,23,42,.045)}
        .profile-history-panel>.umkm-profile-section-label:first-child{margin-top:0}
        .profile-history-panel .umkm-profile-section-label{margin-top:24px}
        .umkm-profile-page .receivable-brand{grid-template-columns:minmax(125px,180px) minmax(0,1fr) minmax(125px,180px);gap:12px;padding:12px 18px}
        .umkm-profile-page .receivable-brand img{width:100%;max-width:145px}
        .umkm-profile-page .receivable-brand-title span{font-size:13px}
        .umkm-profile-page .receivable-brand-title strong{font-size:clamp(16px,2vw,21px)}
        .umkm-profile-page .receivable-info{grid-template-columns:minmax(0,1.15fr) minmax(300px,.85fr)}
        .umkm-profile-page .receivable-info-left{padding:14px 18px}
        .umkm-profile-page .receivable-info-row{grid-template-columns:minmax(120px,145px) 10px minmax(0,1fr);gap:4px;padding:4px 0;font-size:12px;line-height:1.35}
        .umkm-profile-page .receivable-info-right{padding:14px 18px}
        .umkm-profile-page .receivable-mini-finance{gap:12px}
        .umkm-profile-page .receivable-table{width:100%;min-width:760px;table-layout:fixed;font-size:11px}
        .umkm-profile-page .receivable-col-number{width:5%}
        .umkm-profile-page .receivable-col-date{width:11%}
        .umkm-profile-page .receivable-col-proof{width:21%}
        .umkm-profile-page .receivable-col-amount{width:12.6%}
        .umkm-profile-page .receivable-table th,.umkm-profile-page .receivable-table td{padding:6px 8px;font-size:11px;line-height:1.35}
        .umkm-profile-page .receivable-table tbody td,.umkm-profile-page .receivable-table tfoot td{font-variant-numeric:tabular-nums}
        .umkm-profile-page .receivable-table tbody td:nth-child(n+4),.umkm-profile-page .receivable-table tfoot td:last-child{white-space:nowrap}
        .umkm-profile-page .receivable-table tfoot td:last-child{padding-right:10px}
        @media(max-width:900px){.umkm-finance-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
        @media(min-width:761px) and (max-width:900px){
            .umkm-profile-page .receivable-brand{grid-template-columns:minmax(100px,125px) minmax(0,1fr) minmax(100px,125px);gap:8px;padding:10px 12px}
            .umkm-profile-page .receivable-brand img{max-width:115px}
            .umkm-profile-page .receivable-brand-title span{font-size:11px}
            .umkm-profile-page .receivable-brand-title strong{font-size:15px}
            .umkm-profile-page .receivable-status{display:inline-flex;font-size:9px}
            .umkm-profile-page .receivable-info{grid-template-columns:minmax(0,1.15fr) minmax(250px,.85fr)}
        }
        @media(max-width:760px){
            .umkm-profile-page{padding:12px;border-radius:16px}
            .umkm-profile-hero,.umkm-profile-card{padding:18px}
            .umkm-hero-top{flex-direction:column}
            .umkm-profile-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
            .umkm-profile-tabs button{font-size:11px}
            .umkm-profile-tabs svg{width:15px;height:15px}
            .umkm-profile-page .receivable-brand{grid-template-columns:95px minmax(0,1fr);gap:8px;padding:8px 10px}
            .umkm-profile-page .receivable-brand img{max-width:88px}
            .umkm-profile-page .receivable-brand-title span{font-size:10px}
            .umkm-profile-page .receivable-brand-title strong{font-size:14px}
            .umkm-profile-page .receivable-status{display:none}
            .umkm-profile-page .receivable-info{grid-template-columns:1fr}
            .umkm-profile-page .receivable-info-right{border-top:2px solid #111827;border-left:0}
        }
        @media(max-width:540px){.umkm-profile-tabs button{gap:4px;flex-direction:column;min-height:53px;padding:6px 3px;font-size:9px}.umkm-profile-row,.umkm-address-row{grid-template-columns:1fr;gap:4px}.umkm-finance-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.umkm-document-card{align-items:flex-start;flex-direction:column}.umkm-document-actions{width:100%;padding-left:50px}.umkm-document-actions a{flex:1}}
        @media(max-width:400px){.umkm-profile-grid{grid-template-columns:1fr}.umkm-hero-top h1{font-size:23px}}
        @media print{
            .umkm-profile-page{max-width:none;margin:0;padding:0;background:#fff}
            .umkm-profile-page .umkm-profile-back,.umkm-profile-page .umkm-profile-hero,.umkm-profile-page #profile-panel,.umkm-profile-page #monitoring-panel,.umkm-profile-page .profile-print-hide,.umkm-profile-page .profile-receivable-title,.umkm-profile-page .profile-update-panel,.umkm-profile-page .profile-history-panel{display:none!important}
            .umkm-profile-page #receivable-panel{display:block!important;margin:0;border:0;padding:0;box-shadow:none}
            .umkm-profile-page .profile-card-print-area{display:block!important}
            .umkm-profile-page .umkm-finance-grid{grid-template-columns:repeat(4,minmax(0,1fr))}
            .umkm-profile-page .receivable-sheet{box-shadow:none}
            .umkm-profile-page .receivable-table{min-width:0;font-size:9px}
            .umkm-profile-page .receivable-table th,.umkm-profile-page .receivable-table td{padding:4px 5px;font-size:9px}
        }
    </style>

    <div class="pumk-page umkm-profile-page bg-slate-50/70 p-4 md:p-8" x-data="{ tab: @js($initialTab), selectTab(tab) { this.tab = tab; const url = new URL(window.location.href); if (tab === 'monitoring' || tab === 'piutang') url.searchParams.set('tab', tab); else url.searchParams.delete('tab'); window.history.replaceState({}, '', url); } }">
        <a href="{{ route($binaanRoutePrefix.'.index') }}" class="umkm-profile-back">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 18-6-6 6-6M9 12h11"/></svg>
            Kembali ke Daftar
        </a>

        <section class="umkm-profile-hero" aria-label="Ringkasan profil {{ $binaanLabel }}">
            <div class="umkm-hero-top">
                <div>
                    <h1>{{ $mitra->nama_mitra }}</h1>
                    <div class="umkm-hero-subtitle">
                        <span>{{ $profileValue($mitra->nama_pemilik) }}</span>
                        <span class="umkm-hero-separator" aria-hidden="true">•</span>
                        <span>NIK {{ $profileValue($mitra->nik) }}</span>
                        <span class="umkm-hero-separator" aria-hidden="true">•</span>
                        <span>{{ $mitra->wilayah_label ?? 'Wilayah belum ditentukan' }}</span>
                        <span class="umkm-status-badge {{ $collectibilityClass }}">
                            {{ $collectibilityLabels[$selectedLoan?->kolektibilitas] ?? 'Kolektibilitas belum ditentukan' }}
                        </span>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route($binaanRoutePrefix.'.edit', [$mitra, 'pinjaman' => $selectedLoan?->id, 'return_to_profile' => 1]) }}" class="pumk-primary-button">Edit Profil</a>
                    @include('pumk-admin.partials.partner-logos', ['showBri' => $briMode])
                </div>
            </div>
            @unless($briMode)
                <nav class="umkm-profile-tabs" role="tablist" aria-label="Navigasi profil UMKM Binaan">
                    <button type="button" role="tab" id="profile-tab" aria-controls="profile-panel" :aria-selected="tab === 'profil'" :class="{ 'is-active': tab === 'profil' }" @click="selectTab('profil')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5.5h16v13H4zM8 9h8M8 13h5"/></svg>
                        Profil
                    </button>
                    <button type="button" role="tab" id="receivable-tab" aria-controls="receivable-panel" :aria-selected="tab === 'piutang'" :class="{ 'is-active': tab === 'piutang' }" @click="selectTab('piutang')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5h17v12h-17zM7 7.5V5h10v2.5M7 12h4m-4 3.5h7"/></svg>
                        Kartu Piutang
                    </button>
                    <button type="button" role="tab" id="monitoring-tab" aria-controls="monitoring-panel" :aria-selected="tab === 'monitoring'" :class="{ 'is-active': tab === 'monitoring' }" @click="selectTab('monitoring')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18.5V5.5m0 13h16M8 15v-4m4 4V7m4 8v-6"/></svg>
                        Monitoring
                    </button>
                </nav>
            @endunless
        </section>

        <div id="profile-panel" role="tabpanel" aria-labelledby="profile-tab" x-show="tab === 'profil'" x-cloak>
            <section class="umkm-profile-card" aria-labelledby="identity-heading">
                <div class="umkm-profile-heading">
                    <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.12a7.5 7.5 0 0 1 15 0"/></svg></span>
                    <div><h2 id="identity-heading">Identitas Utama &amp; Biodata Pemilik</h2><p>Informasi pemilik dan kontak yang tersimpan di profil.</p></div>
                </div>
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="lg:col-span-3">
                        <div class="umkm-profile-photo-frame">
                            @if($mitra->pasfoto)
                                <img src="{{ route($binaanRoutePrefix.'.photo', $mitra) }}" alt="Pasfoto pemilik {{ $mitra->nama_mitra }}">
                            @else
                                <div class="umkm-profile-photo-empty">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.5 20.12a7.5 7.5 0 0 1 15 0"/></svg>
                                    <span>Belum ada pasfoto</span>
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="lg:col-span-9">
                        <div class="umkm-profile-rows">
                            <div class="umkm-profile-row"><span>Nama Usaha / UMKM Binaan</span><strong>{{ $mitra->nama_mitra }}</strong></div>
                            <div class="umkm-profile-row"><span>Nama Lengkap Pemilik</span><strong>{{ $profileValue($mitra->nama_pemilik) }}</strong></div>
                            <div class="umkm-profile-row"><span>NIK</span><strong>{{ $profileValue($mitra->nik) }}</strong></div>
                            <div class="umkm-profile-row"><span>Jenis Kelamin</span><strong>{{ $profileValue($mitra->jenis_kelamin) }}</strong></div>
                            <div class="umkm-profile-row"><span>Tempat, Tanggal Lahir</span><strong>{{ collect([$mitra->tempat_lahir, $mitra->tanggal_lahir?->format('d-m-Y')])->filter()->implode(', ') ?: 'Belum diisi' }}</strong></div>
                            <div class="umkm-profile-row"><span>No. Ponsel / WhatsApp</span><strong>{{ $profileValue($mitra->no_telepon_encrypted) }}</strong></div>
                            <div class="umkm-profile-row"><span>Email</span><strong>{{ $profileValue($mitra->email) }}</strong></div>
                            <div class="umkm-profile-row"><span>Nomor Rekening</span><strong>{{ $profileValue($mitra->no_rekening_encrypted) }}</strong></div>
                            <div class="umkm-profile-row"><span>Status Mitra</span><strong><span class="umkm-status-badge {{ $mitra->is_active ? 'is-good' : 'is-muted' }}">{{ $mitra->is_active ? 'Aktif' : 'Arsip' }}</span></strong></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="umkm-profile-card" aria-labelledby="address-heading">
                <div class="umkm-profile-heading">
                    <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.2"/></svg></span>
                    <div><h2 id="address-heading">Alamat KTP &amp; Domisili</h2><p>Rincian alamat sesuai KTP dan tempat tinggal saat ini.</p></div>
                </div>
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                    @foreach([
                        ['title' => 'ALAMAT SESUAI KTP', 'address' => $ktpAddress, 'badge' => null],
                        ['title' => 'ALAMAT DOMISILI SAAT INI', 'address' => $domicileAddress, 'badge' => $mitra->alamat_domisili_sama_ktp ? 'Sama dengan KTP' : 'Alamat berbeda'],
                    ] as $addressCard)
                        <div class="umkm-profile-address">
                            <div class="umkm-profile-address-heading">
                                <h3>{{ $addressCard['title'] }}</h3>
                                @if($addressCard['badge'])
                                    <span class="umkm-status-badge {{ $mitra->alamat_domisili_sama_ktp ? 'is-good' : 'is-muted' }}">{{ $addressCard['badge'] }}</span>
                                @endif
                            </div>
                            <div class="umkm-address-details">
                                <div class="umkm-address-row"><span>Alamat Lengkap</span><strong>{{ $profileValue($addressCard['address']['full']) }}</strong></div>
                                <div class="umkm-address-row"><span>Desa / Kelurahan</span><strong>{{ $profileValue($addressCard['address']['desa']) }}</strong></div>
                                <div class="umkm-address-row"><span>RT / RW</span><strong>{{ collect([$addressCard['address']['rt'] ? 'RT '.$addressCard['address']['rt'] : null, $addressCard['address']['rw'] ? 'RW '.$addressCard['address']['rw'] : null])->filter()->implode(' / ') ?: 'Belum diisi' }}</strong></div>
                                <div class="umkm-address-row"><span>Kecamatan</span><strong>{{ $profileValue($addressCard['address']['kecamatan']) }}</strong></div>
                                <div class="umkm-address-row"><span>Kab/Kota (Wilayah)</span><strong>{{ $profileValue($addressCard['address']['kabupaten']) }}</strong></div>
                                <div class="umkm-address-row"><span>Provinsi</span><strong>{{ $profileValue($addressCard['address']['provinsi']) }}</strong></div>
                            </div>
                            @php
                                $mapUrl = $googleMapsUrl($addressCard['address']['share_lok']);
                            @endphp
                            @if($mapUrl)
                                <a href="{{ $mapUrl }}" class="umkm-map-link" target="_blank" rel="noopener noreferrer">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.2"/></svg>
                                    Buka Google Maps
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="umkm-profile-card" aria-labelledby="business-heading">
                <div class="umkm-profile-heading">
                    <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 20h18M5 20V8l7-4 7 4v12M9 11h.01M15 11h.01M9 15h.01M15 15h.01"/></svg></span>
                    <div><h2 id="business-heading">Identitas Usaha &amp; Lokasi Usaha</h2><p>Informasi kegiatan dan lokasi operasional UMKM binaan.</p></div>
                </div>
                <div class="umkm-profile-grid">
                    <div class="umkm-profile-item"><span>Nama Usaha</span><strong>{{ $mitra->nama_mitra }}</strong></div>
                    <div class="umkm-profile-item"><span>Sektor Usaha</span><strong>{{ $profileValue($mitra->sektorUsaha?->nama ?? $mitra->sektor_sumber) }}</strong></div>
                    <div class="umkm-profile-item"><span>Jenis Usaha</span><strong>{{ $profileValue($mitra->jenis_usaha) }}</strong></div>
                </div>
                <div class="umkm-profile-address mt-4">
                    <div class="umkm-profile-address-heading">
                        <h3>ALAMAT USAHA</h3>
                        <span class="umkm-status-badge {{ $mitra->alamat_usaha_sama_ktp ? 'is-good' : 'is-muted' }}">{{ $mitra->alamat_usaha_sama_ktp ? 'Sama dengan KTP' : 'Alamat berbeda' }}</span>
                    </div>
                    <div class="umkm-address-details">
                        <div class="umkm-address-row"><span>Alamat Lengkap</span><strong>{{ $profileValue($businessAddress['full']) }}</strong></div>
                        <div class="umkm-address-row"><span>Desa / Kelurahan</span><strong>{{ $profileValue($businessAddress['desa']) }}</strong></div>
                        <div class="umkm-address-row"><span>RT / RW</span><strong>{{ collect([$businessAddress['rt'] ? 'RT '.$businessAddress['rt'] : null, $businessAddress['rw'] ? 'RW '.$businessAddress['rw'] : null])->filter()->implode(' / ') ?: 'Belum diisi' }}</strong></div>
                        <div class="umkm-address-row"><span>Kecamatan</span><strong>{{ $profileValue($businessAddress['kecamatan']) }}</strong></div>
                        <div class="umkm-address-row"><span>Kab/Kota</span><strong>{{ $profileValue($businessAddress['kabupaten']) }}</strong></div>
                        <div class="umkm-address-row"><span>Provinsi</span><strong>{{ $profileValue($businessAddress['provinsi']) }}</strong></div>
                    </div>
                    @if($mapUrl = $googleMapsUrl($businessAddress['share_lok']))
                        <a href="{{ $mapUrl }}" class="umkm-map-link" target="_blank" rel="noopener noreferrer">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-5.2 7-11a7 7 0 1 0-14 0c0 5.8 7 11 7 11Z"/><circle cx="12" cy="10" r="2.2"/></svg>
                            Share Lokasi Usaha
                        </a>
                    @endif
                </div>
            </section>

            <section class="umkm-profile-card" aria-labelledby="loan-summary-heading">
                <div class="umkm-profile-heading">
                    <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5h17v12h-17zM7 7.5V5h10v2.5M7 12h4m-4 3.5h7"/></svg></span>
                    <div><h2 id="loan-summary-heading">Ringkasan Data Pinjaman</h2><p>Ringkasan saldo dan kontrak pinjaman terbaru.</p></div>
                </div>
                @if($selectedLoan)
                    <div class="umkm-finance-grid">
                        <div class="umkm-finance-card"><span>Nilai Pokok Pencairan</span><strong>{{ $rupiah($selectedLoan->pinjaman_pokok) }}</strong></div>
                        <div class="umkm-finance-card"><span>Sisa Pinjaman Pokok</span><strong>{{ $rupiah($selectedLoan->sisa_pokok) }}</strong></div>
                        <div class="umkm-finance-card"><span>Sisa Pinjaman Bunga</span><strong>{{ $rupiah($selectedLoan->sisa_bunga) }}</strong></div>
                        <div class="umkm-finance-card"><span>Total Sisa Pinjaman</span><strong>{{ $rupiah($selectedLoan->total_sisa) }}</strong></div>
                        <div class="umkm-finance-card"><span>Denda</span><strong>{{ $rupiah($selectedLoan->denda) }}</strong></div>
                    </div>
                    <div class="umkm-profile-grid mt-4">
                        <div class="umkm-profile-item"><span>Nomor SPJ Awal</span><strong>{{ $profileValue($selectedLoan->spj_awal) }}</strong></div>
                        <div class="umkm-profile-item"><span>Tanggal Pencairan</span><strong>{{ $formatDate($selectedLoan->tanggal_pencairan) }}</strong></div>
                        <div class="umkm-profile-item"><span>Tahun Pencairan</span><strong>{{ $profileValue($selectedLoan->tahun_pencairan) }}</strong></div>
                        <div class="umkm-profile-item"><span>Kolektibilitas</span><strong>{{ $collectibilityLabels[$selectedLoan->kolektibilitas] ?? 'Belum diisi' }}</strong></div>
                        <div class="umkm-profile-item"><span>Status Pinjaman</span><strong>{{ $loanStatusLabels[$selectedLoan->status_pinjaman] ?? \Illuminate\Support\Str::headline((string) $selectedLoan->status) }}</strong></div>
                        <div class="umkm-profile-item">
                            <span>Status Reschedule</span>
                            <strong>{{ $isRescheduled ? 'Pernah di-reschedule' : 'Belum pernah di-reschedule' }}</strong>
                            <small>{{ $isRescheduled ? 'Jadwal pinjaman telah diperbarui; lihat Riwayat Reschedule Bertingkat.' : 'Tidak ada perubahan jadwal reschedule yang tercatat.' }}</small>
                        </div>
                    </div>
                    @unless($briMode)
                        <div class="mt-4 flex justify-end">
                            <button type="button" class="pumk-secondary-button" @click="selectTab('piutang')">Lihat Rincian Kartu Piutang</button>
                        </div>
                    @endunless
                @else
                    <div class="umkm-profile-empty"><strong>Belum ada data pinjaman</strong><p>Ringkasan pinjaman akan tampil setelah data pinjaman ditambahkan.</p></div>
                @endif
            </section>

            <section class="umkm-profile-card" aria-labelledby="documents-heading">
                <div class="umkm-profile-heading">
                    <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4 4v12.5H7zM14 4v4h4M10 13h5m-5 3.5h5"/></svg></span>
                    <div><h2 id="documents-heading">Berkas &amp; Dokumen UMKM Binaan</h2><p>Dokumen tersimpan untuk mitra ini. Untuk menambah atau mengganti berkas, gunakan tombol Edit Profil.</p></div>
                </div>
                @if($documents->isNotEmpty())
                    <div class="umkm-document-list">
                        @foreach($documents as $document)
                            <div class="umkm-document-card">
                                <div class="umkm-document-meta">
                                    <span class="umkm-document-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4 4v12.5H7zM14 4v4h4M10 13h5m-5 3.5h5"/></svg></span>
                                    <div>
                                        <strong>{{ $document['kind'] }}{{ $document['reference'] ? ' · '.$document['reference'] : '' }}</strong>
                                        <span>{{ $document['filename'] }} · {{ number_format($document['size'] / 1024, 0, ',', '.') }} KB</span>
                                    </div>
                                </div>
                                <div class="umkm-document-actions">
                                    @if($document['can_preview'])
                                        <a href="{{ $document['preview_url'] }}" target="_blank" rel="noopener noreferrer">Lihat</a>
                                    @endif
                                    <a class="is-download" href="{{ $document['download_url'] }}">Unduh</a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="umkm-profile-empty">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 3.75h7l4 4v12.5H7zM14 4v4h4M10 13h5m-5 3.5h5"/></svg>
                        <strong>Belum ada berkas atau dokumen</strong>
                        <p>Dokumen pendukung dan SPJ dapat ditambahkan melalui Edit Profil.</p>
                    </div>
                @endif
            </section>
        </div>

        @unless($briMode)
        <section id="receivable-panel" class="umkm-profile-card" role="tabpanel" aria-labelledby="receivable-tab" x-show="tab === 'piutang'" x-cloak>
            <div class="umkm-profile-heading profile-receivable-title">
                <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 7.5h17v12h-17zM7 7.5V5h10v2.5M7 12h4m-4 3.5h7"/></svg></span>
                <div><h2>Kartu Piutang &amp; Riwayat Pinjaman</h2><p>Kartu, pencatatan pembayaran, dan seluruh riwayat untuk pinjaman terpilih.</p></div>
            </div>

            @if(session('success'))
                <div class="pumk-alert success profile-print-hide" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="pumk-alert error profile-print-hide" role="alert">
                    <strong>Periksa kembali isian:</strong>
                    <ul style="margin:8px 0 0;padding-left:20px">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            @if($mitra->pinjaman->isNotEmpty())
                @if($mitra->pinjaman->count() > 1)
                    <form method="GET" action="{{ route('pumk-admin.umkm-binaan.show', $mitra) }}" class="loan-selector profile-print-hide">
                        <input type="hidden" name="tab" value="piutang">
                        <label for="profile-selected-loan">Pilih nomor SPJ / pinjaman</label>
                        <select id="profile-selected-loan" name="pinjaman" class="pumk-select" onchange="this.form.submit()">
                            @foreach($mitra->pinjaman as $loan)
                                <option value="{{ $loan->id }}" @selected($loan->id === $selectedLoan?->id)>
                                    {{ $loan->spj_awal ?: 'SPJ belum diisi' }} — {{ $formatDate($loan->tanggal_pencairan) }} — {{ $loanStatusLabels[$loan->status_pinjaman] ?? \Illuminate\Support\Str::headline((string) $loan->status) }}
                                </option>
                            @endforeach
                        </select>
                        <noscript><button type="submit" class="pumk-secondary-button">Tampilkan Kartu</button></noscript>
                    </form>
                @endif

                @if($selectedLoan && $kartu && $calculation)
                    @php
                        $cardStatus = $calculation['kolektibilitas'] ?? $selectedLoan->kolektibilitas;
                        $cardRowsByMonth = collect($kartu['jadwal'])->keyBy(fn ($row) => $row['tanggal']->format('Y-m'));
                    @endphp
                    <div class="profile-card-print-area">
                        <h3 class="umkm-profile-section-label profile-print-hide">Pinjaman terpilih · {{ $selectedLoan->spj_awal ?: 'SPJ belum diisi' }}</h3>
                        <div class="umkm-finance-grid">
                            <div class="umkm-finance-card"><span>Sisa Pokok</span><strong>{{ $rupiah($calculation['sisa_pokok']) }}</strong></div>
                            <div class="umkm-finance-card"><span>Sisa Bunga</span><strong>{{ $rupiah($calculation['sisa_bunga']) }}</strong></div>
                            <div class="umkm-finance-card"><span>Total Sisa</span><strong>{{ $rupiah($calculation['total_sisa']) }}</strong></div>
                            <div class="umkm-finance-card"><span>Denda Tercatat</span><strong>{{ $rupiah($kartu['denda']) }}</strong></div>
                        </div>
                        <div class="umkm-profile-grid mt-4 profile-print-hide">
                            <div class="umkm-profile-item"><span>Kolektibilitas</span><strong>{{ $collectibilityLabels[$cardStatus] ?? 'Belum dihitung' }}</strong></div>
                            <div class="umkm-profile-item"><span>Status Pinjaman</span><strong>{{ $loanStatusLabels[$selectedLoan->status_pinjaman] ?? \Illuminate\Support\Str::headline((string) $selectedLoan->status) }}</strong></div>
                        </div>
                        @include('pumk-admin.mitra.partials.card.receivable-card')
                    </div>

                    <div class="profile-card-actions profile-print-hide">
                        <button type="button" class="pumk-primary-button" onclick="window.print()">Cetak Kartu Piutang</button>
                        @if($loanIsActive)
                            <button type="button" class="danger-button" data-open-paid-dialog>Tandai Pinjaman Lunas</button>
                        @endif
                    </div>

                    @if($sourceCategory === 'reguler')
                        <section class="profile-history-panel profile-print-hide">
                            <h3 class="umkm-profile-section-label">Riwayat Reschedule Bertingkat</h3>
                            <div class="umkm-table-wrap">
                                <table class="umkm-profile-table">
                                    <thead><tr><th>Versi</th><th>Nomor SPG</th><th>Tanggal Efektif</th><th>Jadwal Angsuran</th><th>Nilai Bulanan</th><th>Surat</th></tr></thead>
                                    <tbody>
                                        <tr>
                                            <td>Awal</td>
                                            <td>{{ $selectedLoan->spj_awal ?: '—' }}</td>
                                            <td>{{ $formatDate($selectedLoan->tanggal_pencairan) }}</td>
                                            <td>{{ $formatDate($selectedLoan->mulai_angsuran) }} — {{ $formatDate($selectedLoan->selesai_angsuran) }}</td>
                                            <td>{{ $rupiah($selectedLoan->nilai_angsuran_bulanan) }}</td>
                                            <td>Jadwal awal</td>
                                        </tr>
                                        @foreach($selectedLoan->rescheduleVersions as $version)
                                            <tr>
                                                <td>Reschedule {{ $version->version }}x</td>
                                                <td>{{ $version->nomor_spg ?: '—' }}</td>
                                                <td>{{ $formatDate($version->tanggal_efektif) }}</td>
                                                <td>{{ $formatDate($version->mulai_angsuran) }} — {{ $formatDate($version->selesai_angsuran) }}</td>
                                                <td>{{ $rupiah($version->nilai_angsuran_bulanan) }}</td>
                                                <td><a href="{{ route('pumk-admin.mitra.reschedule.document', [$mitra, $selectedLoan, $version]) }}" class="pumk-table-action">{{ $version->surat_nama_asli }}</a></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @if($loanIsActive)
                                <form action="{{ route('pumk-admin.mitra.reschedule.store', [$mitra, $selectedLoan]) }}" method="POST" enctype="multipart/form-data" class="mt-5 grid gap-4 rounded-xl border border-blue-100 bg-blue-50/50 p-4 md:grid-cols-2">
                                    @csrf
                                    <h4 class="text-base font-bold text-slate-900 md:col-span-2">Tambah Jadwal Reschedule {{ $selectedLoan->rescheduleVersions->count() + 1 }}x</h4>
                                    <label class="block text-sm font-semibold text-slate-700">Nomor SPG Baru
                                        <input name="nomor_spg" value="{{ old('nomor_spg') }}" maxlength="255" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <label class="block text-sm font-semibold text-slate-700">Tanggal Efektif
                                        <input type="date" name="tanggal_efektif" value="{{ old('tanggal_efektif', today()->toDateString()) }}" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <label class="block text-sm font-semibold text-slate-700">Mulai Angsuran Baru
                                        <input type="date" name="mulai_angsuran" value="{{ old('mulai_angsuran') }}" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <label class="block text-sm font-semibold text-slate-700">Selesai Angsuran Baru
                                        <input type="date" name="selesai_angsuran" value="{{ old('selesai_angsuran') }}" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <label class="block text-sm font-semibold text-slate-700">Nilai Angsuran Bulanan (Rp)
                                        <input type="text" inputmode="numeric" data-rupiah-input name="nilai_angsuran_bulanan" value="{{ old('nilai_angsuran_bulanan', $moneyInput($selectedLoan->nilai_angsuran_bulanan)) }}" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <label class="block text-sm font-semibold text-slate-700">Surat Keterangan Reschedule
                                        <input type="file" name="surat_reschedule" accept=".pdf,.jpg,.jpeg,.png" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 font-normal">
                                    </label>
                                    <div class="flex justify-end md:col-span-2"><button type="submit" class="pumk-primary-button">Simpan Reschedule</button></div>
                                </form>
                            @endif
                        </section>
                    @endif

                    @if($loanIsActive)
                        @include('pumk-admin.mitra.partials.card.installment-form', [
                            'installmentHeading' => 'Update Piutang',
                            'returnToProfile' => true,
                        ])
                        @include('pumk-admin.mitra.partials.card.edit-installment-dialog')
                        @include('pumk-admin.mitra.partials.card.settlement-dialog')
                    @else
                        <section class="pumk-card installment-panel profile-update-panel">
                            <div class="installment-heading">
                                <div><h2>Update Piutang</h2><p class="pumk-page-subtitle">Pinjaman berstatus {{ $loanStatusLabels[$selectedLoan->status_pinjaman] ?? \Illuminate\Support\Str::headline((string) $selectedLoan->status) }} dan tidak menerima angsuran baru.</p></div>
                            </div>
                        </section>
                    @endif

                    <section class="profile-history-panel" aria-labelledby="receivable-history-heading">
                        <h3 id="receivable-history-heading" class="umkm-profile-section-label">Riwayat</h3>
                        <h4 class="umkm-profile-section-label">Riwayat Pinjaman</h4>
                        <div class="umkm-table-wrap">
                            <table class="umkm-profile-table">
                                <thead><tr><th>Nomor SPJ</th><th>Tanggal Pencairan</th><th>Pokok Pencairan</th><th>Total Sisa</th><th>Kolektibilitas</th><th>Status</th><th>Pilih / Lihat</th></tr></thead>
                                <tbody>
                                    @foreach($mitra->pinjaman as $loan)
                                        <tr>
                                            <td>{{ $loan->spj_awal ?: 'Belum diisi' }}</td>
                                            <td>{{ $formatDate($loan->tanggal_pencairan) }}</td>
                                            <td>{{ $rupiah($loan->pinjaman_pokok) }}</td>
                                            <td>{{ $rupiah($loan->total_sisa) }}</td>
                                            <td>{{ $collectibilityLabels[$loan->kolektibilitas] ?? 'Belum dihitung' }}</td>
                                            <td>{{ $loanStatusLabels[$loan->status_pinjaman] ?? \Illuminate\Support\Str::headline((string) $loan->status) }}</td>
                                            <td><a href="{{ route('pumk-admin.umkm-binaan.show', ['mitra' => $mitra, 'tab' => 'piutang', 'pinjaman' => $loan->id]) }}" class="pumk-table-action">{{ $loan->id === $selectedLoan->id ? 'Terpilih' : 'Pilih' }}</a></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <h4 class="umkm-profile-section-label">Riwayat Angsuran · {{ $selectedLoan->spj_awal ?: 'Pinjaman terpilih' }}</h4>
                        @if($selectedLoan->angsuran->isNotEmpty())
                            <div class="umkm-table-wrap">
                                <table class="umkm-profile-table">
                                    <thead><tr><th>Tanggal Bayar (Periode)</th><th>Angsuran Pokok</th><th>Angsuran Bunga</th><th>Denda</th><th>Total Bayar</th><th>Sisa Saldo setelah transaksi</th></tr></thead>
                                    <tbody>
                                        @foreach($selectedLoan->angsuran as $payment)
                                            @php
                                                $balanceRow = $cardRowsByMonth->get($payment->periode?->format('Y-m'));
                                            @endphp
                                            <tr>
                                                <td>{{ $payment->periode?->translatedFormat('F Y') ?? '—' }}</td>
                                                <td>{{ $rupiah($payment->pokok) }}</td>
                                                <td>{{ $rupiah($payment->bunga) }}</td>
                                                <td>{{ $rupiah($payment->denda) }}</td>
                                                <td>{{ $rupiah($payment->total) }}</td>
                                                <td>{{ $balanceRow ? $rupiah((float) $balanceRow['saldo_pokok'] + (float) $balanceRow['saldo_bunga']) : '—' }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="umkm-profile-empty"><strong>Belum ada riwayat angsuran</strong><p>Transaksi angsuran yang tercatat akan tampil di bagian ini.</p></div>
                        @endif
                    </section>
                @else
                    <div class="umkm-profile-empty"><strong>Belum ada data kartu piutang</strong><p>Data pinjaman akan tampil setelah ditambahkan melalui Edit Profil.</p></div>
                @endif
            @else
                <div class="umkm-profile-empty"><strong>Belum ada data kartu piutang</strong><p>Data pinjaman akan tampil setelah ditambahkan melalui Edit Profil.</p></div>
            @endif
        </section>

        <section id="monitoring-panel" class="umkm-profile-card" role="tabpanel" aria-labelledby="monitoring-tab" x-show="tab === 'monitoring'" x-cloak>
            <div class="umkm-profile-heading">
                <span class="umkm-profile-icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 18.5V5.5m0 13h16M8 15v-4m4 4V7m4 8v-6"/></svg></span>
                <div><h2>Riwayat Monitoring</h2><p>Catatan kunjungan, tindak lanjut, dan dokumentasi lapangan UMKM binaan.</p></div>
            </div>
            @if(session('success'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status">{{ session('success') }}</div>
            @endif
            @if($monitoringHistory->isNotEmpty())
                <details class="mb-5 rounded-xl border border-slate-200 bg-white p-4">
                    <summary class="cursor-pointer text-sm font-semibold text-slate-700">Lihat snapshot posisi pinjaman dari Upload Monitoring</summary>
                    <div class="umkm-table-wrap mt-4">
                        <table class="umkm-profile-table">
                            <thead><tr><th>Tanggal Snapshot</th><th>Nomor SPJ</th><th>Saldo Pokok</th><th>Saldo Bunga</th><th>Kolektibilitas</th><th>Sumber</th></tr></thead>
                            <tbody>
                                @foreach($monitoringHistory as $snapshot)
                                    <tr>
                                        <td>{{ $snapshot->report?->as_of_date?->format('d-m-Y') ?? '—' }}</td>
                                        <td>{{ $snapshot->pinjaman?->spj_awal ?: 'Belum diisi' }}</td>
                                        <td>{{ $rupiah($snapshot->saldo_pokok) }}</td>
                                        <td>{{ $rupiah($snapshot->saldo_bunga) }}</td>
                                        <td>{{ $collectibilityLabels[$snapshot->kolektibilitas] ?? 'Belum dihitung' }}</td>
                                        <td>{{ \Illuminate\Support\Str::headline($snapshot->source_kind) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif

            <form method="GET" action="{{ route($binaanRoutePrefix.'.show', $mitra) }}" class="mb-5 flex flex-wrap items-end gap-3 rounded-xl border border-slate-200 bg-white p-4">
                <input type="hidden" name="tab" value="monitoring">
                @if($selectedLoan)
                    <input type="hidden" name="pinjaman" value="{{ $selectedLoan->id }}">
                @endif
                <label for="monitoring-period" class="block text-sm font-semibold text-slate-700">
                    Periode Kunjungan
                    <input id="monitoring-period" type="month" name="periode" value="{{ $monitoringPeriod }}" list="monitoring-period-options" class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 font-normal">
                </label>
                <datalist id="monitoring-period-options">
                    @foreach($monitoringPeriods as $period)
                        <option value="{{ $period }}">
                    @endforeach
                </datalist>
                <button type="submit" class="pumk-primary-button">Terapkan Periode</button>
                <a href="{{ route($binaanRoutePrefix.'.show', [$mitra, 'tab' => 'monitoring', 'pinjaman' => $selectedLoan?->id]) }}" class="pumk-secondary-button">Semua Periode</a>
                <span class="text-sm text-slate-500">{{ $monitoringRecords->count() }} catatan</span>
            </form>

            <div class="umkm-table-wrap">
                <table class="umkm-profile-table min-w-[1080px]">
                    <thead>
                        <tr>
                            <th class="w-14 text-center">No.</th>
                            <th class="text-center">Tanggal Kunjungan</th>
                            <th class="text-center">Periode Tahun</th>
                            <th>Jenis Kunjungan</th>
                            <th>Tindaklanjut</th>
                            <th>Keterangan</th>
                            <th>Dokumentasi</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($monitoringRecords as $record)
                            @php
                                $attachments = is_array($record->dokumentasi) ? $record->dokumentasi : [];
                            @endphp
                            <tr>
                                <td class="text-center">{{ $loop->iteration }}</td>
                                <td class="text-center">{{ $record->tanggal_kunjungan?->format('d-m-Y') ?? $record->created_at?->format('d-m-Y') }}</td>
                                <td class="text-center"><span class="rounded-full bg-blue-50 px-3 py-1 font-semibold text-blue-700">{{ $record->periode_tahun }}</span></td>
                                <td><span class="rounded-full bg-slate-100 px-2.5 py-1 font-semibold text-slate-700">{{ $record->jenis_kunjungan }}</span></td>
                                <td class="whitespace-pre-line">{{ $record->tindak_lanjut }}</td>
                                <td class="whitespace-pre-line">{{ $record->keterangan ?: '—' }}</td>
                                <td>
                                    @if($attachments !== [])
                                        <div class="flex flex-wrap gap-2">
                                            @foreach(array_slice($attachments, 0, 4) as $attachment)
                                                @if(is_array($attachment) && filled($attachment['path'] ?? null))
                                                    @php
                                                        $documentUrl = route('pumk-admin.umkm-binaan.monitoring.document', [$mitra, $record, $loop->index]);
                                                    @endphp
                                                    <a href="{{ $documentUrl }}" target="_blank" rel="noopener noreferrer" title="{{ $attachment['name'] ?? 'Buka dokumentasi' }}" class="block h-16 w-16 overflow-hidden rounded-lg border border-slate-200 bg-slate-50 shadow-sm">
                                                        @if(str_starts_with((string) ($attachment['mime'] ?? ''), 'image/'))
                                                            <img src="{{ $documentUrl }}" alt="{{ $attachment['name'] ?? 'Dokumentasi kunjungan' }}" class="h-full w-full object-cover">
                                                        @else
                                                            <span class="flex h-full w-full flex-col items-center justify-center gap-1 text-[10px] font-bold text-rose-700"><span class="text-lg">PDF</span><span class="max-w-14 truncate">Buka file</span></span>
                                                        @endif
                                                    </a>
                                                @endif
                                            @endforeach
                                            @if(count($attachments) > 4)
                                                <span class="flex h-16 min-w-16 items-center justify-center rounded-lg border border-slate-200 bg-slate-100 px-2 text-xs font-semibold text-slate-600">+{{ count($attachments) - 4 }} file</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-500">Tidak ada foto</span>
                                    @endif
                                </td>
                                <td class="text-center text-slate-400">—</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="py-8 text-center text-slate-500">{{ $monitoringPeriod ? 'Tidak ada catatan kunjungan pada periode '.\Illuminate\Support\Carbon::createFromFormat('!Y-m', $monitoringPeriod)->format('m/Y').'.' : 'Belum ada catatan kunjungan monitoring untuk UMKM binaan ini.' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <section class="mt-6 rounded-xl border border-slate-200/80 bg-slate-50/70 p-4 md:p-6" aria-labelledby="update-monitoring-heading">
                <div class="mb-5">
                    <h3 id="update-monitoring-heading" class="text-base font-bold text-slate-900">Update Monitoring</h3>
                    <p class="mt-1 text-sm text-slate-500">Tambahkan catatan kunjungan dan dokumentasi usaha mitra.</p>
                </div>
                <form action="{{ route('pumk-admin.umkm-binaan.monitoring.store', $mitra) }}" method="POST" enctype="multipart/form-data" x-data="{ jenis: @js(old('jenis_kunjungan', 'Kunjungan Rutin')), previews: [], previewFiles(event) { this.previews = Array.from(event.target.files || []).map(file => ({ name: file.name, image: file.type.startsWith('image/'), url: file.type.startsWith('image/') ? URL.createObjectURL(file) : null })); } }">
                    @csrf
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <label class="block text-sm font-semibold text-slate-700">
                            Tanggal Kunjungan <span class="text-rose-600">*</span>
                            <input type="date" name="tanggal_kunjungan" required value="{{ old('tanggal_kunjungan', today()->toDateString()) }}" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            @error('tanggal_kunjungan')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">
                            Jenis Kunjungan <span class="text-rose-600">*</span>
                            <select name="jenis_kunjungan" x-model="jenis" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                                @foreach(['Kunjungan Rutin', 'Monitoring Perkembangan Usaha', 'Pembinaan & Pendampingan', 'Penagihan & Restrukturisasi', 'Lainnya'] as $visitType)
                                    <option value="{{ $visitType }}" @selected(old('jenis_kunjungan', 'Kunjungan Rutin') === $visitType)>{{ $visitType }}</option>
                                @endforeach
                            </select>
                            @error('jenis_kunjungan')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                            <input x-cloak x-show="jenis === 'Lainnya'" type="text" name="jenis_kunjungan_custom" value="{{ old('jenis_kunjungan_custom') }}" maxlength="120" placeholder="Tuliskan jenis kunjungan" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                            @error('jenis_kunjungan_custom')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 md:col-span-2">
                            Tindaklanjut <span class="text-rose-600">*</span>
                            <textarea name="tindak_lanjut" rows="3" required class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('tindak_lanjut') }}</textarea>
                            @error('tindak_lanjut')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block text-sm font-semibold text-slate-700 md:col-span-2">
                            Keterangan
                            <textarea name="keterangan" rows="3" class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">{{ old('keterangan') }}</textarea>
                            @error('keterangan')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                        </label>
                        <div class="md:col-span-2">
                            <span class="block text-sm font-semibold text-slate-700">Dokumentasi (Foto / Berkas Kunjungan)</span>
                            <div class="mt-2 rounded-xl border border-dashed border-slate-300 bg-white p-4">
                                <input x-ref="monitoringFiles" type="file" name="dokumentasi[]" accept=".jpg,.jpeg,.png,.webp,.pdf" multiple class="sr-only" @change="previewFiles($event)">
                                <button type="button" @click="$refs.monitoringFiles.click()" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">Pilih File</button>
                                <p class="mt-2 text-xs text-slate-500">Format JPG, JPEG, PNG, WEBP, atau PDF; maksimal 10 MB per file.</p>
                                @error('dokumentasi')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                                @error('dokumentasi.*')<span class="mt-1 block text-xs font-medium text-rose-600">{{ $message }}</span>@enderror
                                <div x-cloak x-show="previews.length" class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                                    <template x-for="(file, index) in previews" :key="`${file.name}-${index}`">
                                        <div class="min-w-0">
                                            <div class="flex aspect-square items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
                                                <template x-if="file.image"><img :src="file.url" :alt="file.name" class="h-full w-full object-cover"></template>
                                                <template x-if="!file.image"><span class="text-sm font-bold text-rose-700">PDF</span></template>
                                            </div>
                                            <p class="mt-1 truncate text-xs text-slate-600" x-text="file.name"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="mt-5 flex justify-end">
                        <button type="submit" class="inline-flex min-h-11 items-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-300">Simpan Update Monitoring</button>
                    </div>
                </form>
            </section>
        </section>
        @endunless
        @unless($briMode)
            @include('pumk-admin.mitra.partials.card.scripts')
        @endunless
    </div>
</x-layouts.pumk-admin>
