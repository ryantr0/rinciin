<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BillingAdminController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\PricingEngineController;
use App\Http\Controllers\Admin\SystemAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');

Route::middleware('admin.auth')->group(function (): void {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    // A01 & AM01: Ringkasan Platform
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/pengingat-wa/{user}', [DashboardController::class, 'sendWaReminder'])->name('reminder.wa');

    // A02 & AM02: Merchant & Multi-Profil
    Route::get('/merchant', [MerchantController::class, 'index'])->name('merchants.index');
    Route::get('/merchant/export', [MerchantController::class, 'exportCsv'])->name('merchants.export');
    Route::post('/merchant/{user}/impersonate', [MerchantController::class, 'impersonate'])->name('merchants.impersonate');
    Route::post('/merchant/{user}/extend-pro', [MerchantController::class, 'extendPro'])->name('merchants.extend');
    Route::post('/merchant/{user}/reset-quota', [MerchantController::class, 'resetQuota'])->name('merchants.reset-quota');
    Route::delete('/merchant/{user}/hapus-pdp', [MerchantController::class, 'destroyPdp'])->name('merchants.pdp-delete');

    // A03 & AM03: Mesin Harga Platform & Satuan Kas
    Route::get('/mesin-harga', [PricingEngineController::class, 'index'])->name('pricing.index');
    Route::put('/mesin-harga/platform/{platform}', [PricingEngineController::class, 'updatePlatform'])->name('pricing.platform.update');
    Route::put('/mesin-harga/campaign/{campaign}', [PricingEngineController::class, 'updateCampaign'])->name('pricing.campaign.update');
    Route::post('/mesin-harga/simulasi', [PricingEngineController::class, 'simulate'])->name('pricing.simulate');
    Route::post('/mesin-harga/satuan/promosi', [PricingEngineController::class, 'promoteUnit'])->name('pricing.units.promote');

    // A04 & AM04: Keuangan, Paket & Tagihan QRIS
    Route::get('/keuangan', [BillingAdminController::class, 'index'])->name('billing.index');
    Route::put('/keuangan/pengaturan', [BillingAdminController::class, 'updateSettings'])->name('billing.settings.update');
    Route::post('/keuangan/tagihan/{subscription}/konfirmasi', [BillingAdminController::class, 'approveManual'])->name('billing.approve');
    Route::post('/keuangan/tagihan/{subscription}/kirim-ulang-qr', [BillingAdminController::class, 'resendQr'])->name('billing.resend');

    // A05 & AM05: WhatsApp OTP, CMS & Audit
    Route::get('/sistem', [SystemAdminController::class, 'index'])->name('system.index');
    Route::post('/sistem/kunci-akses', [SystemAdminController::class, 'toggleWaLock'])->name('system.toggle-lock');
    Route::post('/sistem/uji-otp', [SystemAdminController::class, 'testOtp'])->name('system.test-otp');
    Route::post('/sistem/pdp/{deletionRequest}/proses', [SystemAdminController::class, 'processDeletion'])->name('system.pdp.process');

    // CMS Editor (Demo Blur, Docs, Privasi & Syarat)
    Route::get('/sistem/cms', [CmsController::class, 'index'])->name('cms.index');
    Route::put('/sistem/cms/demo', [CmsController::class, 'updateDemoConfig'])->name('cms.demo.update');
    Route::post('/sistem/cms/docs', [CmsController::class, 'storeArticle'])->name('cms.docs.store');
    Route::put('/sistem/cms/docs/{article}', [CmsController::class, 'updateArticle'])->name('cms.docs.update');
});
