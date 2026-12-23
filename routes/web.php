<?php

use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminBantuanCsrController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminHistoricalProgramImportController;
use App\Http\Controllers\AdminNewsController;
use App\Http\Controllers\AdminNotificationController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\AdminProgramController;
use App\Http\Controllers\AdminProgramImportController;
use App\Http\Controllers\AdminTerasPaketController;
use App\Http\Controllers\AdminTerasProdukController;
use App\Http\Controllers\ExternalProposalController;
use App\Http\Controllers\MonitoringUploadController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ProgramReportController;
use App\Http\Controllers\ProgramTpbAllocationController;
use App\Http\Controllers\TpbRkaBudgetController;
use App\Http\Controllers\PublicAuthController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\PumkAdminDashboardController;
use App\Http\Controllers\PumkBriController;
use App\Http\Controllers\PumkBriPlanningController;
use App\Http\Controllers\PumkMitraController;
use App\Http\Controllers\PumkAnnualMonitoringController;
use App\Http\Controllers\PumkMonitoringDiagnosticsController;
use App\Http\Controllers\PumkOutstandingReportController;
use App\Http\Controllers\PumkBriMonthlySnapshotController;
use App\Http\Controllers\PumkUmkmBinaanController;
use App\Http\Controllers\PumkUmkmBinaanImportController;
use App\Http\Controllers\SuperAdminAuthController;
use App\Http\Controllers\SuperAdminBantuanCsrController;
use App\Http\Controllers\SuperAdminDashboardController;
use App\Http\Controllers\SuperAdminNotificationController;
use App\Http\Controllers\SuperAdminProgramController;
use App\Http\Controllers\SuperAdminPumkMonitoringController;
use App\Http\Controllers\SuperAdminUserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicAuthController::class, 'entry'])->name('entry');
Route::get('/proposal-eksternal/ajukan', [ExternalProposalController::class, 'create'])->name('external-proposals.create');
Route::post('/proposal-eksternal', [ExternalProposalController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('external-proposals.store');
Route::get('/login', [PublicAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [PublicAuthController::class, 'login'])->name('login.store');

Route::middleware('auth:web')->group(function () {
    Route::get('/home', [PageController::class, 'showcase'])->name('home');
    Route::get('/monitoring', [PageController::class, 'home'])->name('monitoring.dashboard');
    Route::get('/monitoring/pumk-bri', [PageController::class, 'monitoringBri'])->name('monitoring.bri');
    Route::get('/monitoring/pumk-inka', [PageController::class, 'monitoringInka'])->name('monitoring.inka');
    Route::post('/logout', [PublicAuthController::class, 'logout'])->name('public.logout');
    Route::get('/profil', [PublicProfileController::class, 'edit'])->name('public.profile');
    Route::put('/profil', [PublicProfileController::class, 'update'])->name('public.profile.update');
    Route::put('/profil/password', [PublicProfileController::class, 'updatePassword'])->name('public.password.update');
    Route::get('/teras-tjsl', [PageController::class, 'teras'])->name('teras');
    Route::get('/program-tjsl/overview', [PageController::class, 'overview'])->name('program.overview');
    Route::get('/program-tjsl/overview/monitoring', [PageController::class, 'overviewMonitoring'])
        ->name('program.overview.monitoring');
    Route::get('/program-tjsl/rincian', [PageController::class, 'rincian'])->name('program.rincian');
    Route::get('/program-tjsl/rincian/bantuan-csr/{bantuanCsr}', [PageController::class, 'csrDetail'])
        ->name('program.csr.detail');
    Route::get('/program-tjsl/rincian/bantuan-csr/{bantuanCsr}/dokumen/{document}/lihat', [PageController::class, 'viewCsrDocument'])
        ->name('program.csr.documents.view');
    Route::get('/program-tjsl/rincian/bantuan-csr/{bantuanCsr}/dokumen/{document}/unduh', [PageController::class, 'downloadCsrDocument'])
        ->name('program.csr.documents.download');
    Route::get('/program-tjsl/rincian/{program:slug}/dokumen/{document}/lihat', [PageController::class, 'viewProgramDocument'])
        ->name('program.documents.view');
    Route::get('/program-tjsl/rincian/{program:slug}/dokumen/{document}/unduh', [PageController::class, 'downloadProgramDocument'])
        ->name('program.documents.download');
    Route::get('/program-tjsl/rincian/{slug}', [PageController::class, 'detail'])->name('program.detail');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', fn () => redirect()->route('login'))->name('login');
    Route::post('/login', [PublicAuthController::class, 'login'])->name('login.store');

    Route::middleware(['auth:admin', 'role:admin', 'admin.password.changed'])->group(function () {
        Route::get('/ganti-password', [AdminAuthController::class, 'showChangePassword'])->name('password.edit');
        Route::put('/ganti-password', [AdminAuthController::class, 'changePassword'])->name('password.update');
        Route::post('/logout', [PublicAuthController::class, 'logout'])->name('logout');

        Route::redirect('/', '/admin/home')->name('dashboard');
        Route::get('/home', AdminDashboardController::class)->name('home');
        Route::get('/report-program/export/excel', [ProgramReportController::class, 'exportExcel'])->name('report-program.export.excel');
        Route::get('/report-program/export/pdf', [ProgramReportController::class, 'exportPdf'])->name('report-program.export.pdf');
        Route::get('/report-program/export/{type}/{format}', [ProgramReportController::class, 'exportType'])
            ->whereIn('type', ['all', 'program', 'detail-program', 'pillar-detail', 'tpb', 'year', 'month', 'region', 'strategy-csv', 'strategy-priority', 'strategy-pendidikan', 'strategy-lingkungan', 'strategy-umk', 'strategy-non-priority', 'sroi'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('report-program.export.type');
        Route::get('/report-program', ProgramReportController::class)->name('report-program');
        Route::get('/program-tjsl/export/pdf', [AdminProgramController::class, 'exportStatusPdf'])->name('programs.export.pdf');
        Route::get('/program-tjsl/export/excel', [AdminProgramController::class, 'exportStatusExcel'])->name('programs.export.excel');
        Route::get('/program-tjsl/rka-tpb', [TpbRkaBudgetController::class, 'index'])->name('tpb-rka.index');
        Route::post('/program-tjsl/rka-tpb/program-kerja', [TpbRkaBudgetController::class, 'storeProgramKerja'])->name('tpb-rka.program-kerja.store');
        Route::get('/program-tjsl/rka-tpb/program-kerja/template', [TpbRkaBudgetController::class, 'templateProgramKerja'])->name('tpb-rka.program-kerja.template');
        Route::post('/program-tjsl/rka-tpb/program-kerja/import', [TpbRkaBudgetController::class, 'importProgramKerja'])->name('tpb-rka.program-kerja.import');
        Route::put('/program-tjsl/rka-tpb/program-kerja/{programKerjaRka}', [TpbRkaBudgetController::class, 'updateProgramKerja'])->name('tpb-rka.program-kerja.update');
        Route::delete('/program-tjsl/rka-tpb/program-kerja/{programKerjaRka}', [TpbRkaBudgetController::class, 'destroyProgramKerja'])->name('tpb-rka.program-kerja.destroy');
        Route::post('/program-tjsl/rka-tpb', [TpbRkaBudgetController::class, 'store'])->name('tpb-rka.store');
        Route::put('/program-tjsl/{program}/alokasi-tpb', [ProgramTpbAllocationController::class, 'update'])->name('programs.tpb-allocations.update');
        Route::get('/program-tjsl/import', [AdminProgramImportController::class, 'index'])->name('programs.import');
        Route::post('/program-tjsl/import', [AdminProgramImportController::class, 'store'])->name('programs.import.store');
        Route::get('/program-tjsl/import/template.xlsx', [AdminProgramImportController::class, 'template'])->name('programs.import.template');
        Route::get('/program-tjsl/import-lampau', [AdminHistoricalProgramImportController::class, 'index'])->name('programs.import-lampau');
        Route::post('/program-tjsl/import-lampau', [AdminHistoricalProgramImportController::class, 'store'])->name('programs.import-lampau.store');
        Route::get('/program-tjsl/import-lampau/template.xlsx', [AdminHistoricalProgramImportController::class, 'template'])->name('programs.import-lampau.template');
        Route::post('/program-tjsl/{program}/arsip-susulan', [AdminHistoricalProgramImportController::class, 'storeArchiveDocuments'])->name('programs.archive-documents.store');
        Route::get('/program-documents/{document}/lihat', [AdminProgramController::class, 'viewDocument'])->name('program-documents.view');
        Route::get('/program-documents/{document}', [AdminProgramController::class, 'downloadDocument'])->name('program-documents.download');
        Route::delete('/program-documents/{document}', [AdminProgramController::class, 'destroyDocument'])->name('program-documents.destroy');
        Route::post('/program-tjsl/{program}/cancel', [AdminProgramController::class, 'cancel'])->name('programs.cancel');
        Route::post('/program-tjsl/{program}/tahap-2', [AdminProgramController::class, 'storeTahap2'])->name('programs.tahap2.store');
        Route::post('/program-tjsl/{program}/pengajuan', [AdminProgramController::class, 'updatePengajuan'])->name('programs.pengajuan.update');
        Route::post('/program-tjsl/{program}/pelaksanaan', [AdminProgramController::class, 'updatePelaksanaan'])->name('programs.pelaksanaan.update');
        Route::post('/program-tjsl/{program}/kasbon', [AdminProgramController::class, 'updateKasbon'])->name('programs.kasbon.update');
        Route::post('/program-tjsl/{program}/laporan-akhir', [AdminProgramController::class, 'storeLaporanAkhir'])->name('programs.laporan-akhir.store');
        Route::get('/program-tjsl/{program}/bast-dokumentasi', [AdminProgramController::class, 'phaseTwo'])->name('programs.phase2');
        Route::post('/program-tjsl/{program}/bast', [AdminProgramController::class, 'uploadBast'])->name('programs.bast.store');
        Route::get('/program-tjsl/{program}/download-all', [AdminProgramController::class, 'downloadAll'])->name('programs.download-all');
        Route::get('/program-tjsl/create/{jenisKerjasama}', [AdminProgramController::class, 'createCooperationForm'])
            ->where('jenisKerjasama', 'pks|non-pks')
            ->name('programs.cooperation.form');
        Route::get('/program-tjsl/{program}/edit', [AdminProgramController::class, 'edit'])->name('programs.edit');
        Route::post('/program-tjsl/{program}/realisasi', [AdminProgramController::class, 'storeActualAssistanceItem'])
            ->name('programs.actual-assistance.store');
        Route::put('/program-tjsl/{program}/realisasi/{item}', [AdminProgramController::class, 'updateActualAssistanceItem'])
            ->name('programs.actual-assistance.update');
        Route::delete('/program-tjsl/{program}/realisasi/{item}', [AdminProgramController::class, 'destroyActualAssistanceItem'])
            ->name('programs.actual-assistance.destroy');
        Route::delete('/program-tjsl/{program}', [AdminProgramController::class, 'destroy'])->name('programs.destroy');
        Route::resource('program-tjsl', AdminProgramController::class)->parameters(['program-tjsl' => 'program'])->names('programs')->except(['destroy', 'edit']);
        Route::resource('berita', AdminNewsController::class)
            ->parameters(['berita' => 'berita'])
            ->names('news')
            ->except(['show']);
        Route::get('/bantuan-documents/{document}', [AdminBantuanCsrController::class, 'downloadDocument'])->name('assistance-documents.download');
        Route::delete('/bantuan-documents/{document}', [AdminBantuanCsrController::class, 'destroyDocument'])->name('assistance-documents.destroy');
        Route::post('/bantuan-csr/{bantuanCsr}/cancel', [AdminBantuanCsrController::class, 'cancel'])->name('assistance.cancel');
        Route::get('/bantuan-csr/{bantuanCsr}/bast', [AdminBantuanCsrController::class, 'phaseTwo'])->name('assistance.phase2');
        Route::post('/bantuan-csr/{bantuanCsr}/bast', [AdminBantuanCsrController::class, 'uploadBast'])->name('assistance.bast.store');
        Route::resource('bantuan-csr', AdminBantuanCsrController::class)->parameters(['bantuan-csr' => 'bantuanCsr'])->names('assistance')->except(['destroy', 'edit']);
        Route::patch('/teras-produk/{terasProduk}/toggle', [AdminTerasProdukController::class, 'toggle'])->name('teras.products.toggle');
        Route::resource('teras-produk', AdminTerasProdukController::class)->parameters(['teras-produk' => 'terasProduk'])->names('teras.products')->except(['show']);
        Route::patch('/teras-paket/{terasPaket}/toggle', [AdminTerasPaketController::class, 'toggle'])->name('teras.packages.toggle');
        Route::resource('teras-paket', AdminTerasPaketController::class)->parameters(['teras-paket' => 'terasPaket'])->names('teras.packages')->except(['show']);
        Route::get('/notifikasi', AdminNotificationController::class)->name('notifications');
        Route::get('/notifikasi/unread-count', fn (Request $request) => response()->json(['count' => $request->user()->adminNotifications()->where('is_read', false)->count()]))->name('notifications.unread');
        Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::get('/proposal-eksternal', [ExternalProposalController::class, 'index'])->name('external-proposals.index');
        Route::get('/proposal-eksternal/{proposal}', [ExternalProposalController::class, 'show'])->name('external-proposals.show');
        Route::get('/proposal-eksternal/{proposal}/preview', [ExternalProposalController::class, 'preview'])->name('external-proposals.preview');
        Route::get('/proposal-eksternal/{proposal}/download', [ExternalProposalController::class, 'download'])->name('external-proposals.download');
        Route::get('/proposal-eksternal/{proposal}/survei/download', [ExternalProposalController::class, 'downloadSurvey'])->name('external-proposals.survey.download');
        Route::post('/proposal-eksternal/{proposal}/terima', [ExternalProposalController::class, 'accept'])->name('external-proposals.accept');
        Route::post('/proposal-eksternal/{proposal}/tolak', [ExternalProposalController::class, 'reject'])->name('external-proposals.reject');
    });
});

Route::middleware(['auth:admin', 'role:admin', 'admin.password.changed'])
    ->prefix('admin/monitoring')
    ->name('pumk-admin.monitoring.')
    ->group(function (): void {
        Route::get('/upload', [MonitoringUploadController::class, 'index'])->name('upload');
        Route::post('/upload', [MonitoringUploadController::class, 'store'])->name('upload.store');
        Route::get('/template/tjsl', [MonitoringUploadController::class, 'downloadTjslTemplate'])->name('template.tjsl');
        Route::get('/template/pumk-bri', [MonitoringUploadController::class, 'downloadBriTemplate'])->name('template.bri');
    });

Route::prefix('admin-pumk')->name('pumk-admin.')->group(function () {
    Route::get('/login', fn () => redirect()->route('login'))->name('login');
    Route::post('/login', [PublicAuthController::class, 'login'])->name('login.store');

    Route::middleware(['auth:admin', 'role:admin', 'admin.password.changed'])->group(function () {
        Route::get('/ganti-password', [AdminAuthController::class, 'showChangePassword'])->name('password.edit');
        Route::put('/ganti-password', [AdminAuthController::class, 'changePassword'])->name('password.update');
        Route::post('/logout', [PublicAuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin-pumk/home')->name('dashboard');
        Route::get('/home', PumkAdminDashboardController::class)->name('home');
        Route::get('/monitoring/kunjungan-tahunan', PumkAnnualMonitoringController::class)->name('monitoring.annual');
        Route::get('/umkm-binaan/report-outstanding', PumkOutstandingReportController::class)->name('umkm-binaan.report-outstanding');
        Route::get('/umkm-binaan/report-outstanding/export/{section}/{format}', [PumkOutstandingReportController::class, 'sectionExport'])
            ->whereIn('section', ['all', 'reschedule', 'wilayah', 'sektor', 'mitra-reschedule'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('umkm-binaan.report-outstanding.export');
        Route::get('/umkm-binaan/report-outstanding/kualitas/{kategori}/{format}', [PumkOutstandingReportController::class, 'qualityExport'])
            ->whereIn('kategori', ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'bermasalah', 'lunas'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('umkm-binaan.report-outstanding.quality-export');
        Route::get('/umkm-binaan/daftar', [PumkMitraController::class, 'index'])->name('umkm-binaan.index');
        Route::get('/umkm-binaan/template.xlsx', [PumkUmkmBinaanImportController::class, 'template'])->name('umkm-binaan.template');
        Route::post('/umkm-binaan/import', [PumkUmkmBinaanImportController::class, 'import'])->name('umkm-binaan.import');
        Route::get('/umkm-binaan/{mitra}/edit', [PumkMitraController::class, 'edit'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.edit');
        Route::post('/umkm-binaan/{mitra}/monitoring', [PumkUmkmBinaanController::class, 'storeMonitoring'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.monitoring.store');
        Route::get('/umkm-binaan/{mitra}/monitoring/{monitoring}/dokumentasi/{index}', [PumkUmkmBinaanController::class, 'viewMonitoringDocument'])
            ->whereNumber('mitra')
            ->whereNumber('monitoring')
            ->whereNumber('index')
            ->name('umkm-binaan.monitoring.document');
        Route::get('/umkm-binaan/{mitra}/foto', [PumkUmkmBinaanController::class, 'photo'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.photo');
        Route::get('/umkm-binaan/{mitra}/dokumen/{document}/unduh', [PumkUmkmBinaanController::class, 'downloadDocument'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.documents.download');
        Route::get('/umkm-binaan/{mitra}/dokumen/{document}/lihat', [PumkUmkmBinaanController::class, 'viewDocument'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.documents.view');
        Route::get('/umkm-binaan/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/lihat', [PumkUmkmBinaanController::class, 'viewLoanDocument'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.loans.documents.view');
        Route::get('/umkm-binaan/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/unduh', [PumkUmkmBinaanController::class, 'downloadLoanDocument'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.loans.documents.download');
        Route::delete('/umkm-binaan/{mitra}/dokumen/{document}', [PumkUmkmBinaanController::class, 'destroyDocument'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.documents.destroy');
        Route::get('/umkm-binaan/{mitra}', [PumkUmkmBinaanController::class, 'show'])
            ->whereNumber('mitra')
            ->name('umkm-binaan.show');
        Route::prefix('umkm-binaan-bri')->name('umkm-binaan-bri.')->group(function (): void {
            Route::get('/pumk-bri', [PumkBriController::class, 'index'])->name('pumk-bri.index');
            Route::post('/pumk-bri/periode', [PumkBriController::class, 'storePeriod'])->name('pumk-bri.period.store');
            Route::post('/pumk-bri/realisasi', [PumkBriController::class, 'storeRealization'])->name('pumk-bri.realization.store');
            Route::post('/pumk-bri/perhitungan-dana', [PumkBriController::class, 'storeAnnualFundSummary'])
                ->name('pumk-bri.annual-fund.store');
            Route::get('/pumk-bri/realisasi/{realization}/dokumen', [PumkBriController::class, 'viewDocument'])
                ->whereNumber('realization')->name('pumk-bri.documents.view');
            Route::get('/pumk-bri/realisasi/{realization}/dokumen/unduh', [PumkBriController::class, 'downloadDocument'])
                ->whereNumber('realization')->name('pumk-bri.documents.download');
            Route::get('/report-outstanding', PumkOutstandingReportController::class)->name('report-outstanding');
            Route::get('/report-outstanding/kualitas/{kategori}/{format}', [PumkOutstandingReportController::class, 'briQualityExport'])
                ->whereIn('kategori', ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'lunas'])
                ->whereIn('format', ['print', 'pdf', 'excel'])
                ->name('report-outstanding.quality-export');
            Route::get('/daftar', [\App\Http\Controllers\PumkBriMonthlySnapshotController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\PumkBriMonthlySnapshotController::class, 'create'])->name('create');
            Route::post('/', [PumkMitraController::class, 'store'])->name('store');
            Route::get('/template.xlsx', [\App\Http\Controllers\PumkBriMonthlySnapshotController::class, 'template'])->name('template');
            Route::post('/import', [\App\Http\Controllers\PumkBriMonthlySnapshotController::class, 'store'])->name('import');
            Route::get('/profil/{mitra}', [\App\Http\Controllers\PumkBriMonthlySnapshotController::class, 'show'])
                ->whereNumber('mitra')->name('snapshot.show');
            Route::get('/{mitra}/edit', [PumkMitraController::class, 'edit'])->whereNumber('mitra')->name('edit');
            Route::put('/{mitra}', [PumkMitraController::class, 'update'])->whereNumber('mitra')->name('update');
            Route::get('/{mitra}/foto', [PumkUmkmBinaanController::class, 'photo'])->whereNumber('mitra')->name('photo');
            Route::get('/{mitra}/dokumen/{document}/unduh', [PumkUmkmBinaanController::class, 'downloadDocument'])->whereNumber('mitra')->name('documents.download');
            Route::get('/{mitra}/dokumen/{document}/lihat', [PumkUmkmBinaanController::class, 'viewDocument'])->whereNumber('mitra')->name('documents.view');
            Route::delete('/{mitra}/dokumen/{document}', [PumkUmkmBinaanController::class, 'destroyDocument'])->whereNumber('mitra')->name('documents.destroy');
            Route::get('/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/lihat', [PumkMitraController::class, 'viewDocument'])->whereNumber('mitra')->name('dokumen.view');
            Route::get('/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/unduh', [PumkMitraController::class, 'downloadDocument'])->whereNumber('mitra')->name('dokumen.download');
            Route::delete('/{mitra}/pinjaman/{pinjaman}/dokumen/{document}', [PumkMitraController::class, 'destroyDocument'])->whereNumber('mitra')->name('dokumen.destroy');
            Route::post('/{mitra}/pinjaman/{pinjaman}/angsuran', [PumkMitraController::class, 'storeAngsuran'])->name('installment.store');
            Route::patch('/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}', [PumkMitraController::class, 'updateAngsuran'])->name('installment.update');
            Route::get('/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/lihat', [PumkMitraController::class, 'viewPaymentProof'])->name('angsuran.bukti.view');
            Route::get('/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/unduh', [PumkMitraController::class, 'downloadPaymentProof'])->name('angsuran.bukti.download');
            Route::delete('/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti', [PumkMitraController::class, 'destroyPaymentProof'])->name('angsuran.bukti.destroy');
            Route::post('/{mitra}/pinjaman/{pinjaman}/buka-kembali', [PumkMitraController::class, 'reopen'])->name('pinjaman.reopen');
            Route::post('/{mitra}/pinjaman/{pinjaman}/lunas', [PumkMitraController::class, 'markPaid'])->name('pinjaman.lunas');
            Route::get('/{mitra}/pinjaman/{pinjaman}/kartu-piutang.xls', [PumkMitraController::class, 'exportExcel'])->name('kartu.excel');
            Route::get('/{mitra}/pinjaman/{pinjaman}/kartu-piutang.pdf', [PumkMitraController::class, 'exportPdf'])->name('kartu.pdf');
            Route::get('/{mitra}/kartu-piutang', [PumkMitraController::class, 'show'])->whereNumber('mitra')->name('card');
            Route::get('/{mitra}', [PumkUmkmBinaanController::class, 'show'])->whereNumber('mitra')->name('show');
        });
        Route::get('/monitoring/rincian-data', PumkMonitoringDiagnosticsController::class)->name('monitoring.diagnostics');
        Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [AdminProfileController::class, 'update'])->name('profile.update');
        Route::get('/pumk-bri/rka-realisasi', [PumkBriPlanningController::class, 'index'])->name('bri-planning.index');
        Route::post('/pumk-bri/tahun', [PumkBriPlanningController::class, 'storeYear'])->name('bri-planning.year.store');
        Route::post('/pumk-bri/rka', [PumkBriPlanningController::class, 'storeRka'])->name('bri-planning.rka.store');
        Route::post('/pumk-bri/realisasi', [PumkBriPlanningController::class, 'storeMonthly'])->name('bri-planning.monthly.store');
        Route::delete('/pumk-bri/realisasi/{penyaluran}', [PumkBriPlanningController::class, 'destroyMonthly'])->name('bri-planning.monthly.destroy');
        Route::get('/mitra', [PumkMitraController::class, 'index'])->name('mitra.index');
        Route::get('/mitra/create', [PumkMitraController::class, 'create'])->name('mitra.create');
        Route::post('/mitra', [PumkMitraController::class, 'store'])->name('mitra.store');
        Route::get('/mitra/{mitra}', [PumkMitraController::class, 'show'])->name('mitra.show');
        Route::get('/mitra/{mitra}/edit', [PumkMitraController::class, 'edit'])->name('mitra.edit');
        Route::put('/mitra/{mitra}', [PumkMitraController::class, 'update'])->name('mitra.update');
        Route::post('/mitra/{mitra}/pinjaman/{pinjaman}/angsuran', [PumkMitraController::class, 'storeAngsuran'])
            ->name('mitra.angsuran.store');
        Route::post('/mitra/{mitra}/pinjaman/{pinjaman}/reschedule', [PumkMitraController::class, 'storeReschedule'])
            ->name('mitra.reschedule.store');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/reschedule/{version}/dokumen', [PumkMitraController::class, 'downloadRescheduleDocument'])
            ->whereNumber('version')
            ->name('mitra.reschedule.document');
        Route::patch('/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}', [PumkMitraController::class, 'updateAngsuran'])
            ->name('mitra.angsuran.update');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/lihat', [PumkMitraController::class, 'viewPaymentProof'])
            ->name('mitra.angsuran.bukti.view');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/unduh', [PumkMitraController::class, 'downloadPaymentProof'])
            ->name('mitra.angsuran.bukti.download');
        Route::delete('/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti', [PumkMitraController::class, 'destroyPaymentProof'])
            ->name('mitra.angsuran.bukti.destroy');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/lihat', [PumkMitraController::class, 'viewDocument'])
            ->name('mitra.dokumen.view');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/unduh', [PumkMitraController::class, 'downloadDocument'])
            ->name('mitra.dokumen.download');
        Route::delete('/mitra/{mitra}/pinjaman/{pinjaman}/dokumen/{document}', [PumkMitraController::class, 'destroyDocument'])
            ->name('mitra.dokumen.destroy');
        Route::post('/mitra/{mitra}/pinjaman/{pinjaman}/buka-kembali', [PumkMitraController::class, 'reopen'])->name('mitra.pinjaman.reopen');
        Route::post('/mitra/{mitra}/pinjaman/{pinjaman}/lunas', [PumkMitraController::class, 'markPaid'])
            ->name('mitra.pinjaman.lunas');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/kartu-piutang.xls', [PumkMitraController::class, 'exportExcel'])
            ->name('mitra.kartu.excel');
        Route::get('/mitra/{mitra}/pinjaman/{pinjaman}/kartu-piutang.pdf', [PumkMitraController::class, 'exportPdf'])
            ->name('mitra.kartu.pdf');
    });
});

Route::middleware(['auth:superadmin', 'role:super_admin', 'admin.password.changed'])->group(function () {
    Route::get('/superadmin/program-tjsl/create', fn () => redirect()->route('superadmin.programs.index'));
    Route::get('/superadmin/bantuan-csr/create', fn () => redirect()->route('superadmin.assistance.index'));
});

Route::prefix('superadmin')->name('superadmin.')->group(function () {
    Route::get('/login', fn () => redirect()->route('login'))->name('login');
    Route::post('/login', [PublicAuthController::class, 'login'])->name('login.store');
    Route::middleware(['auth:superadmin', 'role:super_admin', 'admin.password.changed'])->group(function () {
        Route::get('/ganti-password', [SuperAdminAuthController::class, 'showChangePassword'])->name('password.edit');
        Route::put('/ganti-password', [SuperAdminAuthController::class, 'changePassword'])->name('password.update');
        Route::post('/logout', [PublicAuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/superadmin/home')->name('dashboard');
        Route::get('/home', SuperAdminDashboardController::class)->name('home');
        Route::get('/report-program/export/excel', [ProgramReportController::class, 'exportExcel'])->name('report-program.export.excel');
        Route::get('/report-program/export/pdf', [ProgramReportController::class, 'exportPdf'])->name('report-program.export.pdf');
        Route::get('/report-program/export/{type}/{format}', [ProgramReportController::class, 'exportType'])
            ->whereIn('type', ['all', 'detail-program', 'pillar-detail', 'program', 'tpb', 'year', 'month', 'region', 'strategy-csv', 'strategy-priority', 'strategy-pendidikan', 'strategy-lingkungan', 'strategy-umk', 'strategy-non-priority', 'sroi'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('report-program.export.type');
        Route::get('/report-program', ProgramReportController::class)->name('report-program');
        Route::get('/pumk', fn (Request $request) => redirect()->route(
            $request->query('tab') === 'bri'
                ? 'superadmin.umkm-binaan-bri.report-outstanding'
                : 'superadmin.umkm-binaan.report-outstanding',
        ))->name('pumk.index');
        Route::get('/umkm-binaan/report-outstanding', PumkOutstandingReportController::class)
            ->name('umkm-binaan.report-outstanding');
        Route::get('/umkm-binaan/report-outstanding/export/{section}/{format}', [PumkOutstandingReportController::class, 'sectionExport'])
            ->whereIn('section', ['all', 'reschedule', 'wilayah', 'sektor', 'mitra-reschedule'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('umkm-binaan.report-outstanding.export');
        Route::get('/umkm-binaan/report-outstanding/kualitas/{kategori}/{format}', [PumkOutstandingReportController::class, 'qualityExport'])
            ->whereIn('kategori', ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'bermasalah', 'lunas'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('umkm-binaan.report-outstanding.quality-export');
        Route::get('/umkm-binaan/daftar', [SuperAdminPumkMonitoringController::class, 'mitra'])
            ->name('umkm-binaan.index');
        Route::get('/umkm-binaan-bri/report-outstanding', PumkOutstandingReportController::class)
            ->name('umkm-binaan-bri.report-outstanding');
        Route::get('/umkm-binaan-bri/report-outstanding/kualitas/{kategori}/{format}', [PumkOutstandingReportController::class, 'briQualityExport'])
            ->whereIn('kategori', ['lancar', 'kurang_lancar', 'diragukan', 'macet', 'lunas'])
            ->whereIn('format', ['print', 'pdf', 'excel'])
            ->name('umkm-binaan-bri.report-outstanding.quality-export');
        Route::get('/umkm-binaan-bri/daftar', [PumkBriMonthlySnapshotController::class, 'index'])
            ->name('umkm-binaan-bri.index');
        Route::get('/umkm-binaan-bri/profil/{mitra}', [PumkBriMonthlySnapshotController::class, 'show'])
            ->whereNumber('mitra')->name('umkm-binaan-bri.snapshot.show');
        Route::get('/pumk/rincian-data', PumkMonitoringDiagnosticsController::class)->name('pumk.diagnostics');
        Route::get('/pumk/mitra', [SuperAdminPumkMonitoringController::class, 'mitra'])->name('pumk.mitra');
        Route::get('/pumk/mitra/{mitra}', [SuperAdminPumkMonitoringController::class, 'kartu'])->name('pumk.kartu');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/kartu-piutang.xls', [PumkMitraController::class, 'exportExcel'])->name('pumk.kartu.excel');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/kartu-piutang.pdf', [PumkMitraController::class, 'exportPdf'])->name('pumk.kartu.pdf');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/lihat', [PumkMitraController::class, 'viewDocument'])->name('pumk.dokumen.view');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/dokumen/{document}/unduh', [PumkMitraController::class, 'downloadDocument'])->name('pumk.dokumen.download');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/lihat', [PumkMitraController::class, 'viewPaymentProof'])->name('pumk.angsuran.bukti.view');
        Route::get('/pumk/mitra/{mitra}/pinjaman/{pinjaman}/angsuran/{angsuran}/bukti/unduh', [PumkMitraController::class, 'downloadPaymentProof'])->name('pumk.angsuran.bukti.download');

        Route::get('/program-tjsl/import-lampau', [AdminHistoricalProgramImportController::class, 'index'])->name('programs.import-lampau');
        Route::post('/program-tjsl/import-lampau', [AdminHistoricalProgramImportController::class, 'store'])->name('programs.import-lampau.store');
        Route::get('/program-tjsl/import-lampau/template.xlsx', [AdminHistoricalProgramImportController::class, 'template'])->name('programs.import-lampau.template');
        Route::post('/program-tjsl/{program}/arsip-susulan', [AdminHistoricalProgramImportController::class, 'storeArchiveDocuments'])->name('programs.archive-documents.store');
        Route::post('/program-tjsl/{program}/approve', [SuperAdminProgramController::class, 'approve'])->name('programs.approve');
        Route::post('/program-tjsl/{program}/reject', [SuperAdminProgramController::class, 'reject'])->name('programs.reject');
        Route::post('/program-tjsl/{program}/review-proposal', [SuperAdminProgramController::class, 'reviewTahap1'])->name('programs.review-proposal');
        Route::post('/program-tjsl/{program}/review-survei', [SuperAdminProgramController::class, 'reviewTahap2'])->name('programs.review-survei');
        Route::post('/program-tjsl/{program}/review-laporan-akhir', [SuperAdminProgramController::class, 'reviewLaporanAkhir'])->name('programs.review-laporan-akhir');
        Route::get('/program-documents/{document}/lihat', [SuperAdminProgramController::class, 'viewDocument'])->name('program-documents.view');
        Route::get('/program-documents/{document}', [SuperAdminProgramController::class, 'downloadDocument'])->name('program-documents.download');
        Route::resource('program-tjsl', SuperAdminProgramController::class)->parameters(['program-tjsl' => 'program'])->names('programs')->only(['index', 'show']);

        Route::post('/bantuan-csr/{bantuanCsr}/approve', [SuperAdminBantuanCsrController::class, 'approve'])->name('assistance.approve');
        Route::post('/bantuan-csr/{bantuanCsr}/reject', [SuperAdminBantuanCsrController::class, 'reject'])->name('assistance.reject');
        Route::get('/bantuan-documents/{document}', [SuperAdminBantuanCsrController::class, 'downloadDocument'])->name('assistance-documents.download');
        Route::resource('bantuan-csr', SuperAdminBantuanCsrController::class)->parameters(['bantuan-csr' => 'bantuanCsr'])->names('assistance')->only(['index', 'show']);

        Route::get('/notifikasi', [SuperAdminNotificationController::class, 'index'])->name('notifications');
        Route::get('/notifikasi/unread-count', [SuperAdminNotificationController::class, 'unread'])->name('notifications.unread');
        Route::resource('user', SuperAdminUserController::class)->parameters(['user' => 'user'])->names('users')->except(['show']);
        Route::get('/profil', [AdminProfileController::class, 'edit'])->name('profile');
        Route::put('/profil', [AdminProfileController::class, 'update'])->name('profile.update');
    });
});
