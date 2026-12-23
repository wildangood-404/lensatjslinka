<div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
    <button
        type="button"
        class="program-report-button whitespace-nowrap"
        aria-haspopup="true"
        :aria-expanded="open.toString()"
        @click="open = !open"
    >
        {{ $buttonLabel ?? 'Unduh Report' }}
        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 7.47a.75.75 0 0 1 1.06 0L10 11.19l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 8.53a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd"/></svg>
    </button>
    <div
        x-show="open"
        x-cloak
        role="menu"
        class="absolute right-0 top-full z-50 mt-2 min-w-48 overflow-hidden rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg"
    >
        <a href="{{ $reportExportUrl($exportType, 'pdf', $exportFilters ?? []) }}" role="menuitem" class="block whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100" @click="open = false">Unduh PDF</a>
        <a href="{{ $reportExportUrl($exportType, 'excel', $exportFilters ?? []) }}" role="menuitem" class="block whitespace-nowrap rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100" @click="open = false">Unduh Excel</a>
    </div>
</div>
