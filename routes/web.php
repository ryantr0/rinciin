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
use App\Http\Controllers\Public\MarketingRedirectController;
use App\Http\Controllers\Public\SupportController;
use App\Http\Controllers\Public\TutorialController;
use App\Http\Controllers\Webhooks\QrisWebhookController;
use Illuminate\Support\Facades\Route;

// Publik & SEO
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/go/{slug}', [MarketingRedirectController::class, 'redirect'])
    ->where('slug', '[A-Za-z0-9_-]+')
    ->middleware('throttle:120,1')
    ->name('marketing.redirect');
Route::post('/demo/hitung', [LandingController::class, 'simulateDemo'])->name('landing.demo');
Route::get('/status', [LandingController::class, 'status'])->name('system.status');
Route::get('/health', [LandingController::class, 'health'])->name('system.health');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('system.sitemap');

// Docs Hub, Tutorial, Legal & Pusat Bantuan UU PDP
Route::get('/tutorial', [TutorialController::class, 'showPublic'])->name('tutorial');
Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/cari', [DocsController::class, 'search'])->name('docs.search');
Route::get('/docs/pencarian', [DocsController::class, 'searchPage'])->name('docs.search.page');
Route::get('/docs/{slug}', [DocsController::class, 'show'])->name('docs.show');
Route::get('/docs/{slug}/unduh', [DocsController::class, 'downloadMarkdown'])->name('docs.download');

Route::get('/kebijakan-privasi', fn (DocsController $c) => $c->show('kebijakan-privasi'))->name('legal.privacy');
Route::get('/kebijakan-privasi/unduh', fn (DocsController $c) => $c->downloadMarkdown('kebijakan-privasi'))->name('legal.privacy.download');
Route::get('/syarat-ketentuan', fn (DocsController $c) => $c->show('syarat-ketentuan'))->name('legal.terms');
Route::get('/syarat-ketentuan/unduh', fn (DocsController $c) => $c->downloadMarkdown('syarat-ketentuan'))->name('legal.terms.download');

Route::get('/bantuan', [SupportController::class, 'index'])->name('support.index');
Route::post('/bantuan/hapus-data', [SupportController::class, 'storeDeletionRequest'])->name('support.deletion.store');

// Autentikasi WhatsApp (Validasi Nomor Tunggal + Opsional PIN 6 Digit, Password, atau OTP WA)
Route::get('/masuk', [WhatsAppAuthController::class, 'showLogin'])->name('login');
Route::post('/masuk/cek', [WhatsAppAuthController::class, 'checkNumber'])->middleware('throttle:30,1')->name('auth.login.check');
Route::post('/masuk/kirim-otp', [WhatsAppAuthController::class, 'resendOtp'])->middleware('throttle:10,1')->name('auth.login.otp.resend');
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
        Route::delete('/hitung-cepat/{calculation}', [CalculatorController::class, 'destroy'])->whereNumber('calculation')->name('calculator.destroy');

        // Menu 2: Tambah Menu + Detail/Ubah/Hapus + Kategori + Toggle Aktif + Sub Rincian HPP (2x gratis per fitur)
        Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
        Route::post('/produk', [ProductController::class, 'store'])->name('products.store');
        Route::post('/produk/kategori', [ProductController::class, 'storeCategory'])->name('products.categories.store');
        Route::put('/produk/kategori', [ProductController::class, 'updateCategory'])->name('products.categories.update');
        Route::delete('/produk/kategori', [ProductController::class, 'destroyCategory'])->name('products.categories.destroy');
        Route::get('/produk/{product}', [ProductController::class, 'show'])->whereNumber('product')->name('products.show');
        Route::get('/produk/{product}/ubah', [ProductController::class, 'edit'])->whereNumber('product')->name('products.edit');
        Route::get('/produk/{product}/hapus', [ProductController::class, 'confirmDelete'])->whereNumber('product')->name('products.delete');
        Route::patch('/produk/{product}/toggle', [ProductController::class, 'toggleActive'])->whereNumber('product')->name('products.toggle');
        Route::put('/produk/{product}', [ProductController::class, 'update'])->whereNumber('product')->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])->whereNumber('product')->name('products.destroy');
        Route::get('/produk/{product}/hpp', [ProductHppController::class, 'edit'])->whereNumber('product')->name('products.hpp.edit');
        Route::put('/produk/{product}/hpp', [ProductHppController::class, 'update'])->whereNumber('product')->name('products.hpp.update');

        // Menu 3: Penjualan & Pendapatan Harian + Catat Terjual & Refund (2x gratis)
        Route::get('/penjualan', [SalesController::class, 'index'])->name('sales.index');
        Route::get('/penjualan/catat', [SalesController::class, 'create'])->name('sales.create');
        Route::post('/penjualan/terjual', [SalesController::class, 'storeSale'])->name('sales.store');
        Route::get('/penjualan/terjual/{sale}/ubah', [SalesController::class, 'editSale'])->whereNumber('sale')->name('sales.edit');
        Route::get('/penjualan/terjual/{sale}/hapus', [SalesController::class, 'confirmDestroySale'])->whereNumber('sale')->name('sales.delete');
        Route::put('/penjualan/terjual/{sale}', [SalesController::class, 'updateSale'])->whereNumber('sale')->name('sales.update');
        Route::delete('/penjualan/terjual/{sale}', [SalesController::class, 'destroySale'])->whereNumber('sale')->name('sales.destroy');
        Route::post('/penjualan/refund', [SalesController::class, 'storeRefund'])->name('refunds.store');
        Route::get('/penjualan/refund/{refund}/ubah', [SalesController::class, 'editRefund'])->whereNumber('refund')->name('refunds.edit');
        Route::get('/penjualan/refund/{refund}/hapus', [SalesController::class, 'confirmDestroyRefund'])->whereNumber('refund')->name('refunds.delete');
        Route::put('/penjualan/refund/{refund}', [SalesController::class, 'updateRefund'])->whereNumber('refund')->name('refunds.update');
        Route::delete('/penjualan/refund/{refund}', [SalesController::class, 'destroyRefund'])->whereNumber('refund')->name('refunds.destroy');

        // Menu 4: Arus Kas Detail & Export PDF/CSV (2x gratis)
        Route::get('/arus-kas', [CashflowController::class, 'index'])->name('cashflow.index');
        Route::get('/arus-kas/input', [CashflowController::class, 'create'])->name('cashflow.create');
        Route::get('/arus-kas/saldo-awal', [CashflowController::class, 'editOpeningBalance'])->name('cashflow.opening.edit');
        Route::post('/arus-kas/saldo-awal', [CashflowController::class, 'updateOpeningBalance'])->name('cashflow.opening.update');
        Route::post('/arus-kas/entri', [CashflowController::class, 'storeEntry'])->name('cashflow.store');
        Route::get('/arus-kas/entri/{entry}/ubah', [CashflowController::class, 'editEntry'])->whereNumber('entry')->name('cashflow.entry.edit');
        Route::get('/arus-kas/entri/{entry}/hapus', [CashflowController::class, 'confirmDestroyEntry'])->whereNumber('entry')->name('cashflow.entry.delete');
        Route::put('/arus-kas/entri/{entry}', [CashflowController::class, 'updateEntry'])->whereNumber('entry')->name('cashflow.update');
        Route::delete('/arus-kas/entri/{entry}', [CashflowController::class, 'destroyEntry'])->whereNumber('entry')->name('cashflow.destroy');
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
        Route::get('/tutorial', [TutorialController::class, 'showInApp'])->name('tutorial');
        Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::get('/profil/detail', [ProfileController::class, 'editAccount'])->name('profile.detail');
        Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/tampilan', [ProfileController::class, 'updateAppearance'])->name('profile.appearance.update');
        Route::put('/profil/keamanan', [ProfileController::class, 'updateSecurity'])->name('profile.security.update');
        Route::get('/profil/usaha/tambah', [ProfileController::class, 'createBusiness'])->name('profile.businesses.create');
        Route::post('/profil/usaha', [ProfileController::class, 'storeBusiness'])->name('profile.businesses.store');
        Route::get('/profil/usaha/{business}/ubah', [ProfileController::class, 'editBusiness'])->whereNumber('business')->name('profile.businesses.edit');
        Route::get('/profil/usaha/{business}/hapus', [ProfileController::class, 'confirmDestroyBusiness'])->whereNumber('business')->name('profile.businesses.delete');
        Route::post('/profil/usaha/{business}/pilih', [ProfileController::class, 'switchBusiness'])->whereNumber('business')->name('profile.businesses.switch');
        Route::put('/profil/usaha/{business}', [ProfileController::class, 'updateBusiness'])->whereNumber('business')->name('profile.businesses.update');
        Route::delete('/profil/usaha/{business}', [ProfileController::class, 'destroyBusiness'])->whereNumber('business')->name('profile.businesses.destroy');
        Route::post('/impersonasi/keluar', [ProfileController::class, 'exitImpersonation'])->name('impersonate.exit');
    });

// Webhook Pembayaran QRIS / Mayar (rate-limit & verifikasi signature / path secret)
Route::post('/webhooks/qris/{provider}', [QrisWebhookController::class, 'handle'])
    ->middleware(['throttle:60,1', 'qris.signature'])
    ->name('webhooks.qris');
Route::post('/webhooks/qris/{provider}/{secret}', [QrisWebhookController::class, 'handle'])
    ->middleware(['throttle:60,1', 'qris.signature'])
    ->name('webhooks.qris.secret');
