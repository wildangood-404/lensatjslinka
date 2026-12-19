@props(['templateUrl'])

<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
    <details class="rounded-2xl border border-blue-200 bg-blue-50/70 px-5 py-3.5 text-blue-900">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 font-semibold">
            <span>Panduan Pengisian Excel</span>
            <svg class="h-5 w-5 shrink-0 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
            </svg>
        </summary>
        <div class="mt-4 space-y-3 text-sm leading-6">
            <a href="{{ $templateUrl }}" class="inline-flex max-w-full items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3.75h9l5 5v11.5H5zM14 3.75v5h5M8 12h8M8 15h8M8 18h5"/>
                </svg>
                <span>Download Template Excel</span>
            </a>
            <div class="space-y-3">{{ $guidance }}</div>
        </div>
    </details>
    <div class="mt-5">{{ $slot }}</div>
</section>
