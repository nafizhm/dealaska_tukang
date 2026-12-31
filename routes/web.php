<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GajiTukangController;
use App\Http\Controllers\JenisPekerjaanController;
use App\Http\Controllers\PropertyController;
use App\Http\Controllers\ProyekController;
use App\Http\Controllers\ProyekPaymentController;
use App\Http\Controllers\ProyekProgressController;
use App\Http\Controllers\TukangController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RecordActivity;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));
Route::get('/lampiran-pembayaran/{token}/{document}', [ProyekPaymentController::class, 'sharedDocument'])
    ->whereUuid('token')->whereIn('document', ['kwitansi', 'rekap'])
    ->middleware('signed')->name('payments.shared-document');

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware(RecordActivity::class)->name('login.store');
});

Route::middleware(['auth', RecordActivity::class])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware('can:view-progress')->group(function (): void {
        Route::get('/progres', [ProyekProgressController::class, 'index'])->name('progress.index');
        Route::get('/progres/foto/{progress}/{index}', [ProyekProgressController::class, 'photo'])->whereNumber('index')->name('progress.photo');
        Route::get('/progres/{proyek}', [ProyekProgressController::class, 'show'])->name('progress.show');
        Route::post('/progres/{proyek}', [ProyekProgressController::class, 'store'])->middleware('can:update-progress')->name('progress.store');
        Route::post('/progres/{proyek}/foto', [ProyekProgressController::class, 'uploadPhoto'])->middleware('can:update-progress')->name('progress.photo-upload');
        Route::post('/progres/{proyek}/pencairan', [ProyekProgressController::class, 'requestDisbursement'])->middleware('can:update-progress')->name('progress.disbursement-request');
        Route::put('/progres/pencairan/{requestRecord}', [ProyekProgressController::class, 'reviewDisbursement'])->middleware('can:access-admin')->name('progress.disbursement-review');
    });

    Route::middleware('can:access-admin')->group(function (): void {
        Route::get('/dashboard/proyek', [DashboardController::class, 'projects'])->name('dashboard.projects');
        Route::get('/dashboard/pembayaran', [DashboardController::class, 'payments'])->name('dashboard.payments');
        Route::get('/dashboard/pembayaran/rekap.pdf', [DashboardController::class, 'payments'])->name('dashboard.payments.pdf');
        Route::get('/dashboard/unit-progres', [DashboardController::class, 'units'])->name('dashboard.units');
        Route::get('/dashboard/rekap-pekerjaan/{jenisPekerjaan}', [DashboardController::class, 'jobDetail'])->name('dashboard.job-detail');
        Route::get('/dashboard/proyek/rekap.pdf', [DashboardController::class, 'projects'])->name('dashboard.projects.pdf');
        Route::post('/dashboard/proyek/{proyek}/gajian', [DashboardController::class, 'storePlan'])->name('dashboard.project-plan.store');
        Route::post('/dashboard/proyek/{proyek}/persetujuan', [DashboardController::class, 'storeApproval'])->name('dashboard.project-approval.store');
        Route::get('/tukang/data', [TukangController::class, 'data'])->name('tukang.data');
        Route::get('/gaji-tukang', [GajiTukangController::class, 'index'])->name('gaji-tukang.index');
        Route::get('/gaji-tukang/rekap', [GajiTukangController::class, 'recap'])->name('gaji-tukang.recap');
        Route::post('/gaji-tukang', [GajiTukangController::class, 'store'])->name('gaji-tukang.store');
        Route::resource('tukang', TukangController::class)->except(['create', 'edit']);

        Route::get('/jenis-pekerjaan/data', [JenisPekerjaanController::class, 'data'])->name('jenis-pekerjaan.data');
        Route::resource('jenis-pekerjaan', JenisPekerjaanController::class)->parameters(['jenis-pekerjaan' => 'jenisPekerjaan'])->except(['create', 'edit']);

        Route::get('/lokasi', [PropertyController::class, 'lokasi'])->name('lokasi.index');
        Route::put('/lokasi/{lokasi}', [PropertyController::class, 'updateLokasi'])->whereNumber('lokasi')->name('lokasi.update');
        Route::get('/kavling', [PropertyController::class, 'kavling'])->name('kavling.index');
        Route::get('/{kind}/data-import', [PropertyController::class, 'data'])->whereIn('kind', ['lokasi', 'kavling'])->name('properties.data');
        Route::get('/{kind}/detail/{id}', [PropertyController::class, 'detail'])->whereIn('kind', ['lokasi', 'kavling'])->whereNumber('id')->name('properties.detail');

        Route::get('/kasbon', [ProyekPaymentController::class, 'kasbon'])->name('kasbon.index');
        Route::get('/kasbon/{payment}/bukti', [ProyekPaymentController::class, 'kasbonProof'])->name('kasbon.proof');
        Route::post('/pembayaran-proyek', [ProyekPaymentController::class, 'store'])->name('payments.store');
        Route::put('/pembayaran-proyek/{payment}', [ProyekPaymentController::class, 'update'])->name('payments.update');
        Route::delete('/pembayaran-proyek/{payment}', [ProyekPaymentController::class, 'destroy'])->name('payments.destroy');
        Route::post('/proyek/{proyek}/pembayaran/{payment}/cetak', [ProyekPaymentController::class, 'printReceipt'])->name('payments.print');
        Route::post('/proyek/{proyek}/pembayaran/{payment}/bagikan', [ProyekPaymentController::class, 'shareReceipt'])->name('payments.share');
        Route::get('/proyek/{proyek}/pembayaran/{payment}/kwitansi', [ProyekPaymentController::class, 'receipt'])->name('payments.receipt');
        Route::get('/proyek/{proyek}/pembayaran/{payment}/kwitansi.pdf', [ProyekPaymentController::class, 'receipt'])->name('payments.receipt.pdf');
        Route::get('/proyek/{proyek}/detail', [ProyekPaymentController::class, 'detail'])->name('proyek.detail');
        Route::get('/proyek/{proyek}/rekap-pembayaran', [ProyekPaymentController::class, 'recap'])->name('payments.recap');
        Route::post('/proyek/{proyek}/pengajuan-kasbon', [ProyekPaymentController::class, 'requestKasbon'])->name('kasbon.request');
        Route::patch('/proyek/{proyek}/pengajuan-kasbon/{kasbonRequest}', [ProyekPaymentController::class, 'reviewKasbon'])->middleware('can:approve-kasbon')->name('kasbon.review');

        Route::get('/proyek/arsip', [ProyekController::class, 'archive'])->name('proyek.archive');
        Route::get('/proyek/arsip/data', [ProyekController::class, 'archiveData'])->name('proyek.archive-data');
        Route::resource('proyek', ProyekController::class)->except(['create', 'edit']);

        Route::middleware('can:manage-users')->group(function (): void {
            Route::get('/pengaturan/log-aktivitas', ActivityLogController::class)->name('activity.index');
            Route::get('/pengaturan/pengguna/data', [UserController::class, 'data'])->name('users.data');
            Route::resource('/pengaturan/pengguna', UserController::class)
                ->parameters(['pengguna' => 'user'])->names('users')->except(['create', 'edit']);
        });
    });
});
