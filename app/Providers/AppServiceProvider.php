<?php

namespace App\Providers;

use App\Models\PumkAngsuran;
use App\Observers\PumkAngsuranObserver;
use App\Services\PublicPages\HomeShowcaseData;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PumkAngsuran::observe(PumkAngsuranObserver::class);
        View::composer('components.home-showcase', function (\Illuminate\View\View $view): void {
            $filters = (array) ($view->getData()['dashboardFilters'] ?? []);
            $data = app(HomeShowcaseData::class)->build(
                $filters,
            );
            $programReportRoute = match (true) {
                request()->routeIs('admin.home') => 'admin.report-program',
                request()->routeIs('superadmin.home') => 'superadmin.report-program',
                default => null,
            };
            $data['reportUrl'] = $programReportRoute === null ? null : route($programReportRoute);
            $data['regularReportUrl'] = match (true) {
                request()->routeIs('admin.home') => route('pumk-admin.umkm-binaan.report-outstanding'),
                request()->routeIs('superadmin.home') => route('superadmin.umkm-binaan.report-outstanding'),
                default => null,
            };
            $data['regularMitraUrl'] = match (true) {
                request()->routeIs('admin.home') => route('pumk-admin.umkm-binaan.index'),
                request()->routeIs('superadmin.home') => route('superadmin.umkm-binaan.index'),
                default => null,
            };
            $data['briReportUrl'] = match (true) {
                request()->routeIs('admin.home') => route('pumk-admin.umkm-binaan-bri.report-outstanding'),
                request()->routeIs('superadmin.home') => route('superadmin.umkm-binaan-bri.report-outstanding'),
                default => null,
            };
            $data['briMitraUrl'] = match (true) {
                request()->routeIs('admin.home') => route('pumk-admin.umkm-binaan-bri.index'),
                request()->routeIs('superadmin.home') => route('superadmin.umkm-binaan-bri.index'),
                default => null,
            };
            $regularAnnualTargetUrl = $data['regularReportUrl']
                ?? (request()->routeIs('home') ? route('monitoring.inka') : null);
            $briAnnualTargetUrl = match (true) {
                request()->routeIs('admin.home') => route('pumk-admin.umkm-binaan-bri.pumk-bri.index'),
                request()->routeIs('superadmin.home') => null,
                request()->routeIs('home') => route('monitoring.bri'),
                default => null,
            };
            $data['programs']['annual_series'] = collect($data['programs']['annual_series'])
                ->map(function (array $point) use ($programReportRoute): array {
                    $point['target']['url'] = $programReportRoute === null
                        ? null
                        : route($programReportRoute, $point['target']['params']);

                    return $point;
                })
                ->all();
            $data['regular']['annual_series'] = collect($data['regular']['annual_series'])
                ->map(function (array $point) use ($regularAnnualTargetUrl): array {
                    $point['target']['url'] = $regularAnnualTargetUrl;

                    return $point;
                })
                ->all();
            $data['bri']['annual_series'] = collect($data['bri']['annual_series'])
                ->map(function (array $point) use ($briAnnualTargetUrl): array {
                    $point['target']['url'] = $briAnnualTargetUrl;

                    return $point;
                })
                ->all();
            $view->with('homeShowcase', $data);
        });
    }
}
