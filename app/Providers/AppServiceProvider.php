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
            $data = app(HomeShowcaseData::class)->build(
                (array) ($view->getData()['dashboardFilters'] ?? []),
            );
            $data['reportUrl'] = match (true) {
                request()->routeIs('admin.home') => route('admin.report-program'),
                request()->routeIs('superadmin.home') => route('superadmin.report-program'),
                default => null,
            };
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
            $view->with('homeShowcase', $data);
        });
    }
}
