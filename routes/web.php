<?php

use App\Http\Controllers\App\BillingController;
use App\Http\Controllers\App\CalculatorController;
use App\Http\Controllers\App\CashflowController;
use App\Http\Controllers\App\ProductController;
use App\Http\Controllers\App\ProductHppController;
use App\Http\Controllers\App\ProfileController;
use App\Http\Controllers\App\SalesController;
use App\Http\Controllers\Auth\WhatsAppAuthController;
use App\Http\Controllers\Public\DocsController;
use App\Http\Controllers\Public\LandingController;
use App\Http\Controllers\Public\SupportController;
use App\Http\Controllers\Webhooks\QrisWebhookController;
use Illuminate\Support\Facades\Route;

// Publik & SEO
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::post('/demo/hitung', [LandingController::class, 'simulateDemo'])->name('landing.demo');
Route::get('/status', [LandingController::class, 'status'])->name('system.status');
Route::get('/health', [LandingController::class, 'health'])->name('system.health');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('system.sitemap');

// Docs Hub, Legal & Pusat Bantuan UU PDP
Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/cari', [DocsController::class, 'search'])->name('docs.search');
Route::get('/docs/{slug}', [DocsController::class, 'show'])->name('docs.show');
Route::get('/docs/{slug}/unduh', [DocsController::class, 'downloadMarkdown'])->name('docs.download');

Route::get('/kebijakan-privasi', fn (DocsController $c) => $c->show('kebijakan-privasi'))->name('legal.privacy');
Route::get('/kebijakan-privasi/unduh', fn (DocsController $c) => $c->downloadMarkdown('kebijakan-privasi'))->name('legal.privacy.download');
Route::get('/syarat-ketentuan', fn (DocsController $c) => $c->show('syarat-ketentuan'))->name('legal.terms');
Route::get('/syarat-ketentuan/unduh', fn (DocsController $c) => $c->downloadMarkdown('syarat-ketentuan'))->name('legal.terms.download');

Route::get('/bantuan', [SupportController::class, 'index'])->name('support.index');
Route::post('/bantuan/hapus-data', [SupportController::class, 'storeDeletionRequest'])->name('support.deletion.store');

// Autentikasi Langsung Pakai Nomor WhatsApp (Tanpa OTP & Tanpa Form Daftar)
Route::get('/masuk', [WhatsAppAuthController::class, 'showLogin'])->name('login');
Route::post('/masuk', [WhatsAppAuthController::class, 'loginDirect'])->middleware('throttle:25,1')->name('auth.login.direct');
Route::post('/keluar', [WhatsAppAuthController::class, 'logout'])->middleware('auth:web')->name('logout');

// Aplikasi Merchant (4 Menu Utama + Sub-Halaman + Profil Header)
Route::prefix('app')
    ->name('app.')
    ->middleware(['auth:web', 'active.profile'])
    ->group(function (): void {
        Route::get('/', fn () => redirect()->route('app.calculator.index'))->name('home');

        // Menu 1: Hitung Cepat (Gratis 2x / Pro)
        Route::get('/hitung-cepat', [CalculatorController::class, 'index'])->name('calculator.index');
        Route::post('/hitung-cepat', [CalculatorController::class, 'calculate'])->name('calculator.calculate');

        // Menu 2: Tambah Menu + Kategori + Toggle Aktif + Sub Rincian HPP (2x gratis per fitur)
        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
        Route::post('/produk/kategori', [ProductController::class, 'storeCategory'])->name('products.categories.store');
        Route::patch('/produk/{product}/toggle', [ProductController::class, 'toggleActive'])->name('products.toggle');
        Route::put('/produk/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
        Route::get('/produk/{product}/hpp', [ProductHppController::class, 'edit'])->name('products.hpp.edit');
        Route::put('/produk/{product}/hpp', [ProductHppController::class, 'update'])->name('products.hpp.update');

        // Menu 3: Penjualan & Pendapatan Harian + Catat Terjual & Refund (2x gratis)
        Route::get('/penjualan', [SalesController::class, 'index'])->name('sales.index');
        Route::get('/penjualan/catat', [SalesController::class, 'create'])->name('sales.create');
        Route::post('/penjualan/terjual', [SalesController::class, 'storeSale'])->name('sales.store');
        Route::put('/penjualan/terjual/{sale}', [SalesController::class, 'updateSale'])->name('sales.update');
        Route::delete('/penjualan/terjual/{sale}', [SalesController::class, 'destroySale'])->name('sales.destroy');
        Route::post('/penjualan/refund', [SalesController::class, 'storeRefund'])->name('refunds.store');
        Route::put('/penjualan/refund/{refund}', [SalesController::class, 'updateRefund'])->name('refunds.update');
        Route::delete('/penjualan/refund/{refund}', [SalesController::class, 'destroyRefund'])->name('refunds.destroy');

        // Menu 4: Arus Kas Detail & Export PDF/CSV (2x gratis)
        Route::get('/arus-kas', [CashflowController::class, 'index'])->name('cashflow.index');
        Route::get('/arus-kas/input', [CashflowController::class, 'create'])->name('cashflow.create');
        Route::post('/arus-kas/saldo-awal', [CashflowController::class, 'updateOpeningBalance'])->name('cashflow.opening.update');
        Route::post('/arus-kas/entri', [CashflowController::class, 'storeEntry'])->name('cashflow.store');
        Route::put('/arus-kas/entri/{entry}', [CashflowController::class, 'updateEntry'])->name('cashflow.update');
        Route::delete('/arus-kas/entri/{entry}', [CashflowController::class, 'destroyEntry'])->name('cashflow.destroy');
        Route::get('/arus-kas/rekap/pdf', [CashflowController::class, 'exportPdf'])->name('cashflow.export.pdf');
        Route::get('/arus-kas/rekap/csv', [CashflowController::class, 'exportCsv'])->name('cashflow.export.csv');

        // Paywall, Checkout QRIS & Riwayat
        Route::get('/langganan', [BillingController::class, 'paywall'])->name('billing.paywall');
        Route::post('/langganan/qris', [BillingController::class, 'createQris'])->name('billing.qris.create');
        Route::get('/langganan/qris/{subscription}', [BillingController::class, 'showQris'])->name('billing.qris.show');
        Route::get('/langganan/qris/{subscription}/status', [BillingController::class, 'pollStatus'])->name('billing.qris.status');
        Route::post('/langganan/qris/{subscription}/konfirmasi-klaim', [BillingController::class, 'claimPaid'])->name('billing.qris.claim');
        Route::get('/langganan/sukses/{subscription}', [BillingController::class, 'success'])->name('billing.success');
        Route::get('/langganan/riwayat', [BillingController::class, 'history'])->name('billing.history');

        // Profil Header & Multi-Profil Usaha
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profil/usaha', [ProfileController::class, 'storeBusiness'])->name('profile.businesses.store');
        Route::post('/profil/usaha/{business}/pilih', [ProfileController::class, 'switchBusiness'])->name('profile.businesses.switch');
        Route::put('/profil/usaha/{business}', [ProfileController::class, 'updateBusiness'])->name('profile.businesses.update');
        Route::delete('/profil/usaha/{business}', [ProfileController::class, 'destroyBusiness'])->name('profile.businesses.destroy');
        Route::post('/impersonasi/keluar', [ProfileController::class, 'exitImpersonation'])->name('impersonate.exit');
    });

// Webhook Pembayaran QRIS
Route::post('/webhooks/qris/{provider}', [QrisWebhookController::class, 'handle'])
    ->middleware('qris.signature')
    ->name('webhooks.qris');
