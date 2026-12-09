@php
    $pillarName = $program->effective_pilar;
    $pillarSlug = \Illuminate\Support\Str::slug((string) $pillarName);
    $pillarStyles = [
        'hukum-tata-kelola' => [
            'card' => 'bg-rose-50 border border-rose-200 border-l-4 border-l-rose-500 text-slate-800',
            'badge' => 'bg-rose-100 text-rose-700',
        ],
        'ekonomi' => [
            'card' => 'bg-amber-50 border border-amber-200 border-l-4 border-l-amber-500 text-slate-800',
            'badge' => 'bg-amber-100 text-amber-800',
        ],
        'lingkungan' => [
            'card' => 'bg-emerald-50 border border-emerald-200 border-l-4 border-l-emerald-500 text-slate-800',
            'badge' => 'bg-emerald-100 text-emerald-700',
        ],
        'sosial' => [
            'card' => 'bg-sky-50 border border-sky-200 border-l-4 border-l-sky-500 text-slate-800',
            'badge' => 'bg-sky-100 text-sky-700',
        ],
    ];
    $pillarStyle = $pillarStyles[$pillarSlug] ?? [
        'card' => 'bg-slate-50 border border-slate-200 border-l-4 border-l-slate-400 text-slate-800',
        'badge' => 'bg-slate-100 text-slate-700',
    ];
    $isExternal = in_array($program->jenis_pengajuan, ['external_stakeholder', 'External (Stakeholder)'], true)
        && filled($program->nama_mitra);
    $partnerName = $isExternal ? $program->nama_mitra : 'TJSL';
    $pillarName = $pillarName ?: 'Belum ditentukan';
    $programDate = $program->updated_at ?? $program->submitted_at;
    $followUpStages = [
        'proposal_approve' => ['stage-2-edit', 'Lanjutkan Pengisian'],
        'survei_disetujui' => ['stage-3', 'Lanjutkan Pengisian'],
        'tertunda' => ['stage-4', 'Lanjutkan Pengisian'],
        'pelaksanaan' => ['stage-5', 'Lanjutkan Pengisian'],
        'revisi' => ['stage-1', 'Perbaiki Berkas'],
        'perbaikan' => ['stage-2-edit', 'Perbaiki Berkas'],
        'revisi_laporan_akhir' => ['stage-5', 'Perbaiki Berkas'],
    ];
    $isSuperAdminCard = \Illuminate\Support\Str::startsWith($detailRouteName, 'superadmin.');
    $followUp = $isSuperAdminCard ? null : ($followUpStages[$program->status] ?? null);
    $followUpUrl = $followUp
        ? route($detailRouteName, $program).'#'.$followUp[0]
        : route($detailRouteName, $program);
    $followUpLabel = $followUp[1] ?? 'Lihat Detail';
    $followUpClass = match ($followUpLabel) {
        'Perbaiki Berkas' => 'bg-white text-orange-700 hover:bg-orange-50 border border-white',
        'Lanjutkan Pengisian' => 'bg-white text-emerald-600 hover:bg-emerald-50 border border-white',
        default => 'bg-white hover:bg-slate-50 border border-slate-300 text-slate-700',
    };
@endphp

<article
    data-program-status="{{ $program->status }}"
    class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 rounded-xl p-5 sm:p-6 shadow-sm {{ $pillarStyle['card'] }}"
>
    <a href="{{ route($detailRouteName, $program) }}" class="flex-1 min-w-0 space-y-1.5 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-500">
        <h2 class="text-lg font-bold text-slate-900 leading-tight">{{ $partnerName }}</h2>
        <div class="flex flex-wrap items-center gap-2">
            <p class="text-sm text-slate-600 font-medium">{{ $program->nama_program }}</p>
            @if ($program->is_program_prioritas)
                <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                    ★ Program Prioritas
                </span>
            @endif
        </div>
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $pillarStyle['badge'] }}">
            Pilar: {{ $pillarName }}
        </span>
    </a>

    <div class="flex flex-col items-start md:items-end gap-2 shrink-0">
        @include('admin.partials.status-badge', [
            'status' => $program->status,
            'phaseTwoRejected' => filled($program->fase2_rejected_reason),
            'programCard' => true,
        ])
        <a href="{{ $followUpUrl }}" class="inline-flex min-w-[180px] items-center justify-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold shadow-sm transition whitespace-nowrap {{ $followUpClass }}">
            {{ $followUpLabel }}
        </a>
        <time class="text-xs text-slate-600 font-medium whitespace-nowrap">
            {{ $programDate?->format('H.i d/m/Y') ?? '-' }}
        </time>
    </div>
</article>
