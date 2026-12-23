@php
    $pumkBriDashboard = $pumkBriDashboard ?? [];
    $pumkLiveDashboard = $pumkLiveDashboard ?? [];

    $formatRupiah = fn ($value) => $value === null ? 'Belum tersedia' : 'Rp '.number_format((float) $value, 0, ',', '.');
    $briYear = (int) ($pumkBriDashboard['year'] ?? now()->year);
    $briMonth = (int) ($pumkBriDashboard['latest_month'] ?? 0);
    $briHasSnapshot = (bool) ($pumkBriDashboard['ketersediaan']['snapshot'] ?? false);
    $briHasRka = (bool) ($pumkBriDashboard['ketersediaan']['rka'] ?? false);
    $briHasRealisasi = (bool) ($pumkBriDashboard['ketersediaan']['realisasi'] ?? false);
    $briUpdatedAt = filled($pumkBriDashboard['updated_at'] ?? null)
        ? \Illuminate\Support\Carbon::parse($pumkBriDashboard['updated_at'])
        : null;
    $liveUpdatedAt = filled($pumkLiveDashboard['updated_at'] ?? null)
        ? \Illuminate\Support\Carbon::parse($pumkLiveDashboard['updated_at'])
        : null;
@endphp

@include('pages.monitoring.partials.head')

@include('pages.monitoring.partials.scripts')

<x-layouts.app title="Home — LENSA TJSL INKA">
    <template
        id="home-dashboard-data"
        @if($dashboardType === 'bri')
        data-pumk-bri="{{ collect($pumkBriDashboard)->except('updated_at')->toJson() }}"
        @elseif($dashboardType === 'inka')
        data-pumk-live="{{ collect($pumkLiveDashboard)->except('updated_at')->toJson() }}"
        @endif
    ></template>
    @include('pages.monitoring.partials.bri')

    @include('pages.monitoring.partials.inka')

    <section class="faq-section">
        <div class="container-site">
            <h2 class="faq-heading">Frequently Asked Questions (FAQ)</h2>
            <x-faq-accordion :faqs="$faqs" />
        </div>
    </section>
</x-layouts.app>
