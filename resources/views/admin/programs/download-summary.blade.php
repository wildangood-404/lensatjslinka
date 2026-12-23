<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Ringkasan Program TJSL INKA #{{ $program->id }}</title>
    <style>
        body{font-family:Arial,sans-serif;color:#1f2937;line-height:1.5;margin:36px}
        h1{font-size:22px;margin:0 0 4px}
        h2{font-size:16px;margin:28px 0 10px}
        .muted{color:#64748b;font-size:12px}
        table{width:100%;border-collapse:collapse;margin-top:12px}
        th,td{border:1px solid #cbd5e1;padding:8px 10px;text-align:left;vertical-align:top}
        th{background:#f1f5f9;width:28%}
        .money{font-variant-numeric:tabular-nums;white-space:nowrap}
        ul{margin:8px 0;padding-left:22px}
    </style>
</head>
<body>
    <h1>Ringkasan Program TJSL INKA</h1>
    <div class="muted">Dibuat {{ now()->format('d-m-Y H:i') }} · ID Program {{ $program->id }}</div>

    @php
        $money = fn ($value) => $value === null || $value === ''
            ? '-'
            : 'Rp '.number_format((float) $value, 0, ',', '.');
    @endphp
    <h2>Identitas dan Nilai Program</h2>
    <table>
        <tbody>
            <tr><th>Nama Program</th><td>{{ $program->nama_program ?: '-' }}</td></tr>
            <tr><th>Nama Program Kerja</th><td>{{ $program->programKerjaRka?->nama_program_kerja ?: '-' }}</td></tr>
            <tr><th>Mitra</th><td>{{ $program->nama_mitra ?: $program->mitra_program ?: '-' }}</td></tr>
            <tr><th>Pilar</th><td>{{ $program->pillar?->name ?: '-' }}</td></tr>
            <tr><th>Jenis Kerja Sama</th><td>{{ $program->tipe_kerjasama ?: $program->jenis_kerjasama ?: '-' }}</td></tr>
            <tr><th>Kategori Program</th><td>{{ $program->kategori_program ?: '-' }}</td></tr>
            <tr><th>CID / NON CID</th><td>{{ $program->jenis_cid ?: '-' }}</td></tr>
            <tr><th>TPB</th><td>{{ $program->no_tpb ? 'TPB '.$program->no_tpb : '-' }}{{ $program->tpbDashboard?->nama_tpb ? ' - '.$program->tpbDashboard->nama_tpb : '' }}</td></tr>
            <tr><th>Tanggal Program</th><td>{{ $program->tanggal_program?->format('d-m-Y') ?: '-' }}</td></tr>
            <tr><th>Tanggal Pelaksanaan</th><td>{{ $program->tanggal_pelaksanaan?->format('d-m-Y') ?: '-' }}</td></tr>
            <tr><th>Status</th><td>{{ $statusLabels[$program->status] ?? ucfirst(str_replace('_', ' ', $program->status)) }}</td></tr>
            <tr><th>Lokasi</th><td>{{ $program->lokasi_program ?: '-' }}</td></tr>
            <tr><th>Sasaran</th><td>{{ $program->sasaran_program ?: '-' }}</td></tr>
            <tr><th>Deskripsi</th><td>{{ $program->deskripsi_program ?: '-' }}</td></tr>
            <tr><th>Tujuan</th><td>{{ $program->tujuan_program ?: '-' }}</td></tr>
            <tr><th>Dibuat Oleh</th><td>{{ $program->creator?->name ?: '-' }}</td></tr>
            <tr><th>RKA Program</th><td class="money">{{ $money($program->rencana_anggaran) }}</td></tr>
            @if($program->programKerjaRka)
                <tr><th>RKA Program Kerja</th><td class="money">{{ $money($program->programKerjaRka->rka) }}</td></tr>
            @endif
            @if($hasRealizationBreakdown)
                <tr><th>Realisasi Dana TJSL</th><td class="money">{{ $money($realization['cash_real']) }}</td></tr>
                <tr><th>Realisasi Valuasi</th><td class="money">{{ $money($realization['valuation_total']) }}</td></tr>
            @endif
            <tr><th>Total Realisasi</th><td class="money">{{ $money($realization['total_realization']) }}</td></tr>
        </tbody>
    </table>

    <h2>Riwayat Perubahan Status</h2>
    @if($statusHistory->isNotEmpty())
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Dari Status</th><th>Ke Status</th><th>Oleh</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @foreach($statusHistory as $history)
                    <tr>
                        <td>{{ $history->created_at?->format('d-m-Y H:i') ?: '-' }}</td>
                        <td>{{ $history->from_status ? ($statusLabels[$history->from_status] ?? ucfirst(str_replace('_', ' ', $history->from_status))) : '-' }}</td>
                        <td>{{ $statusLabels[$history->to_status] ?? ucfirst(str_replace('_', ' ', $history->to_status)) }}</td>
                        <td>{{ $history->changer?->name ?: '-' }}</td>
                        <td>{{ $history->catatan ?: '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p class="muted">Belum ada riwayat perubahan status yang tercatat.</p>
    @endif

    <h2>Berkas dalam Arsip</h2>
    <p>{{ $includedFileCount }} berkas disertakan.</p>
    @if($missingFiles !== [])
        <p>Berkas berikut tercatat tetapi tidak ditemukan pada penyimpanan:</p>
        <ul>
            @foreach($missingFiles as $missingFile)
                <li>{{ $missingFile }}</li>
            @endforeach
        </ul>
    @elseif($includedFileCount === 0)
        <p class="muted">Tidak ada berkas yang dilampirkan; ringkasan program tetap disertakan.</p>
    @endif
</body>
</html>
