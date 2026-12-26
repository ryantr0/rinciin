<?php

use App\Http\Controllers\Admin\ActionCenterController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminPreferenceController;
use App\Http\Controllers\Admin\BillingAdminController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\CommunicationAdminController;
use App\Http\Controllers\Admin\CustomerAnalyticsController;
use App\Http\Controllers\Admin\CustomerCrmController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\MarketingLinkController;
use App\Http\Controllers\Admin\MerchantController;
use App\Http\Controllers\Admin\PricingEngineController;
use App\Http\Controllers\Admin\PromoCodeController;
use App\Http\Controllers\Admin\SystemAdminController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\TeamAdminController;
use App\Http\Controllers\Admin\WebhookAdminController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AdminAuthController::class, 'login'])->name('login.post');

Route::middleware('admin.auth')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Dashboard, Pusat Tindakan & Preferensi Admin
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/pengingat-wa/{user}', [DashboardController::class, 'sendWaReminder'])->whereNumber('user')->name('reminder.wa');
        Route::get('/tindakan', [ActionCenterController::class, 'index'])->name('action-center');
        Route::get('/profil', [AdminPreferenceController::class, 'edit'])->name('profile.edit');
        Route::put('/profil/tampilan', [AdminPreferenceController::class, 'updateAppearance'])->name('profile.appearance');
        Route::put('/profil/sandi', [AdminPreferenceController::class, 'updatePassword'])->name('profile.password');

        // Customer 360 & CRM (Semua Admin: Superadmin & Support)
        Route::get('/merchant', [MerchantController::class, 'index'])->name('merchants.index');
        Route::get('/merchant/export', [MerchantController::class, 'exportCsv'])->name('merchants.export');
        Route::get('/merchant/{user}', [MerchantController::class, 'show'])->whereNumber('user')->name('merchants.show');
        Route::get('/merchant/{user}/export-pdp', [MerchantController::class, 'exportUserJson'])->whereNumber('user')->name('merchants.export-pdp');
        Route::get('/merchant/{user}/aksi/{action}', [MerchantController::class, 'confirmAction'])
            ->whereNumber('user')
            ->whereIn('action', ['extend', 'reset-quota', 'blokir', 'reset-keamanan', 'hapus-pdp'])
            ->name('merchants.action');
        Route::post('/merchant/{user}/impersonate', [MerchantController::class, 'impersonate'])->whereNumber('user')->name('merchants.impersonate');
        Route::post('/merchant/{user}/extend-pro', [MerchantController::class, 'extendPro'])->whereNumber('user')->name('merchants.extend');
        Route::post('/merchant/{user}/reset-quota', [MerchantController::class, 'resetQuota'])->whereNumber('user')->name('merchants.reset-quota');
        Route::post('/merchant/{user}/blokir', [MerchantController::class, 'toggleBlock'])->whereNumber('user')->name('merchants.block');
        Route::post('/merchant/{user}/reset-keamanan', [MerchantController::class, 'resetSecurity'])->whereNumber('user')->name('merchants.reset-security');

        Route::post('/merchant/{user}/catatan', [CustomerCrmController::class, 'storeNote'])->whereNumber('user')->name('merchants.notes.store');
        Route::post('/merchant/{user}/catatan/{note}/pin', [CustomerCrmController::class, 'togglePinNote'])->whereNumber(['user', 'note'])->name('merchants.notes.pin');
        Route::delete('/merchant/{user}/catatan/{note}', [CustomerCrmController::class, 'destroyNote'])->whereNumber(['user', 'note'])->name('merchants.notes.destroy');
        Route::post('/merchant/{user}/tag/tempel', [CustomerCrmController::class, 'attachTag'])->whereNumber('user')->name('merchants.tags.attach');
        Route::delete('/merchant/{user}/tag/{tag}', [CustomerCrmController::class, 'detachTag'])->whereNumber(['user', 'tag'])->name('merchants.tags.detach');
        Route::post('/merchant/{user}/tag/buat', [CustomerCrmController::class, 'storeTag'])->whereNumber('user')->name('merchants.tags.store');
        Route::post('/merchant/{user}/kirim-wa', [CustomerCrmController::class, 'sendPersonalWa'])->whereNumber('user')->name('merchants.wa.send');

        // Intelijen Pelanggan & Tracking Link Ads
        Route::get('/pelanggan/akuisisi', [CustomerAnalyticsController::class, 'acquisition'])->name('customers.acquisition');
        Route::get('/pelanggan/link-ads', [MarketingLinkController::class, 'index'])->name('customers.links.index');
        Route::get('/pelanggan/segmen', [CustomerAnalyticsController::class, 'segments'])->name('customers.segments');
        Route::get('/pelanggan/boncos', [CustomerAnalyticsController::class, 'boncosMonitor'])->name('customers.boncos');

        // Mesin Harga & Satuan (Read + Simulasi untuk semua admin; mutasi dijaga admin.super)
        Route::get('/mesin-harga', [PricingEngineController::class, 'index'])->name('pricing.index');
        Route::get('/mesin-harga/platform/{platform}/ubah', [PricingEngineController::class, 'editPlatform'])->whereNumber('platform')->name('pricing.platform.edit');
        Route::get('/mesin-harga/campaign/{campaign}/ubah', [PricingEngineController::class, 'editCampaign'])->whereNumber('campaign')->name('pricing.campaign.edit');
        Route::post('/mesin-harga/simulasi', [PricingEngineController::class, 'simulate'])->name('pricing.simulate');
        Route::get('/mesin-harga/satuan', [PricingEngineController::class, 'unitsIndex'])->name('pricing.units');
        Route::get('/mesin-harga/riset-promo', [PricingEngineController::class, 'researchIndex'])->name('pricing.research');

        // Keuangan, Webhook & Billing (Read + Follow-up untuk semua; mutasi finansial dijaga admin.super)
        Route::get('/keuangan', [BillingAdminController::class, 'index'])->name('billing.index');
        Route::get('/keuangan/analitik', [BillingAdminController::class, 'analytics'])->name('billing.analytics');
        Route::get('/keuangan/analitik/export', [BillingAdminController::class, 'exportAnalyticsCsv'])->name('billing.analytics.export');
        Route::get('/keuangan/webhook', [WebhookAdminController::class, 'index'])->name('billing.webhooks');
        Route::get('/keuangan/webhook/{webhookLog}', [WebhookAdminController::class, 'show'])->whereNumber('webhookLog')->name('billing.webhooks.show');
        Route::post('/keuangan/webhook/rekonsiliasi', [WebhookAdminController::class, 'reconcileBatch'])->name('billing.webhooks.reconcile');
        Route::get('/keuangan/pengaturan', [BillingAdminController::class, 'editSettings'])->name('billing.settings.edit');
        Route::get('/keuangan/tagihan/{subscription}', [BillingAdminController::class, 'show'])->whereNumber('subscription')->name('billing.show');
        Route::get('/keuangan/tagihan/{subscription}/konfirmasi', [BillingAdminController::class, 'confirmForm'])->whereNumber('subscription')->name('billing.approve.form');
        Route::post('/keuangan/tagihan/{subscription}/rekonsiliasi', [BillingAdminController::class, 'reconcileSingle'])->whereNumber('subscription')->name('billing.reconcile-single');
        Route::post('/keuangan/tagihan/{subscription}/kirim-ulang-qr', [BillingAdminController::class, 'resendQr'])->whereNumber('subscription')->name('billing.resend');

        // Komunikasi & Pengumuman
        Route::get('/komunikasi/broadcast', [CommunicationAdminController::class, 'broadcastIndex'])->name('comms.broadcast');
        Route::get('/komunikasi/broadcast/kontak-csv', [CommunicationAdminController::class, 'exportContacts'])->name('comms.broadcast.export');
        Route::get('/komunikasi/log-wa', [CommunicationAdminController::class, 'waLogs'])->name('comms.wa-logs');
        Route::get('/komunikasi/pengumuman', [CommunicationAdminController::class, 'announcementsIndex'])->name('comms.announcements');

        // Sistem, CMS, Kesehatan & Audit (Read)
        Route::get('/sistem', [SystemAdminController::class, 'index'])->name('system.index');
        Route::get('/sistem/uji-wa', [SystemAdminController::class, 'testWaForm'])->name('system.test-wa.form');
        Route::post('/sistem/uji-otp', [SystemAdminController::class, 'testOtp'])->name('system.test-otp');
        Route::get('/sistem/kesehatan', [SystemHealthController::class, 'index'])->name('system.health');
        Route::get('/sistem/audit', [SystemAdminController::class, 'auditIndex'])->name('system.audit');
        Route::get('/sistem/audit/export', [SystemAdminController::class, 'exportAuditCsv'])->name('system.audit.export');
        Route::get('/sistem/cms', [CmsController::class, 'index'])->name('cms.index');

        // Rute Khusus Superadmin (Keputusan Finansial, Penghapusan PDP, Infrastruktur & Tim)
        Route::middleware('admin.super')->group(function (): void {
            Route::delete('/merchant/{user}/hapus-pdp', [MerchantController::class, 'destroyPdp'])->whereNumber('user')->name('merchants.pdp-delete');

            Route::post('/pelanggan/link-ads', [MarketingLinkController::class, 'store'])->name('customers.links.store');
            Route::get('/pelanggan/link-ads/{marketingLink}/ubah', [MarketingLinkController::class, 'edit'])->whereNumber('marketingLink')->name('customers.links.edit');
            Route::put('/pelanggan/link-ads/{marketingLink}', [MarketingLinkController::class, 'update'])->whereNumber('marketingLink')->name('customers.links.update');
            Route::post('/pelanggan/link-ads/{marketingLink}/toggle', [MarketingLinkController::class, 'toggle'])->whereNumber('marketingLink')->name('customers.links.toggle');
            Route::delete('/pelanggan/link-ads/{marketingLink}', [MarketingLinkController::class, 'destroy'])->whereNumber('marketingLink')->name('customers.links.destroy');

            Route::put('/mesin-harga/platform/{platform}', [PricingEngineController::class, 'updatePlatform'])->whereNumber('platform')->name('pricing.platform.update');
            Route::post('/mesin-harga/campaign', [PricingEngineController::class, 'storeCampaign'])->name('pricing.campaign.store');
            Route::put('/mesin-harga/campaign/{campaign}', [PricingEngineController::class, 'updateCampaign'])->whereNumber('campaign')->name('pricing.campaign.update');
            Route::post('/mesin-harga/campaign/{campaign}/toggle', [PricingEngineController::class, 'toggleCampaign'])->whereNumber('campaign')->name('pricing.campaign.toggle');
            Route::post('/mesin-harga/satuan', [PricingEngineController::class, 'storeUnit'])->name('pricing.units.store');
            Route::post('/mesin-harga/satuan/{unit}/toggle', [PricingEngineController::class, 'toggleUnit'])->whereNumber('unit')->name('pricing.units.toggle');
            Route::post('/mesin-harga/satuan/promosi', [PricingEngineController::class, 'promoteUnit'])->name('pricing.units.promote');
            Route::post('/mesin-harga/riset-promo/{submission}/status', [PricingEngineController::class, 'updateResearchStatus'])->whereNumber('submission')->name('pricing.research.status');
            Route::post('/mesin-harga/riset-promo/{submission}/promosi', [PricingEngineController::class, 'promoteResearchSubmission'])->whereNumber('submission')->name('pricing.research.promote');

            Route::put('/keuangan/pengaturan', [BillingAdminController::class, 'updateSettings'])->name('billing.settings.update');
            Route::post('/keuangan/promo', [PromoCodeController::class, 'store'])->name('billing.promo.store');
            Route::post('/keuangan/promo/{promoCode}/toggle', [PromoCodeController::class, 'toggle'])->whereNumber('promoCode')->name('billing.promo.toggle');
            Route::delete('/keuangan/promo/{promoCode}', [PromoCodeController::class, 'destroy'])->whereNumber('promoCode')->name('billing.promo.destroy');
            Route::post('/keuangan/tagihan/{subscription}/konfirmasi', [BillingAdminController::class, 'approveManual'])->whereNumber('subscription')->name('billing.approve');

            Route::post('/komunikasi/broadcast', [CommunicationAdminController::class, 'sendBroadcast'])->name('comms.broadcast.send');
            Route::post('/komunikasi/pengumuman', [CommunicationAdminController::class, 'storeAnnouncement'])->name('comms.announcements.store');
            Route::post('/komunikasi/pengumuman/{announcement}/toggle', [CommunicationAdminController::class, 'toggleAnnouncement'])->whereNumber('announcement')->name('comms.announcements.toggle');
            Route::delete('/komunikasi/pengumuman/{announcement}', [CommunicationAdminController::class, 'destroyAnnouncement'])->whereNumber('announcement')->name('comms.announcements.destroy');

            Route::put('/sistem/wa-gateway', [SystemAdminController::class, 'updateWaGateway'])->name('system.wa.update');
            Route::put('/sistem/pixel', [SystemAdminController::class, 'updatePixels'])->name('system.pixels.update');
            Route::post('/sistem/kunci-akses', [SystemAdminController::class, 'toggleWaLock'])->name('system.toggle-lock');
            Route::post('/sistem/maintenance', [SystemAdminController::class, 'toggleMaintenance'])->name('system.toggle-maintenance');
            Route::post('/sistem/pdp/{deletionRequest}/proses', [SystemAdminController::class, 'processDeletion'])->name('system.pdp.process');

            Route::post('/sistem/kesehatan/jobs/{id}/retry', [SystemHealthController::class, 'retryJob'])->name('system.jobs.retry');
            Route::post('/sistem/kesehatan/jobs/purge', [SystemHealthController::class, 'purgeFailed'])->name('system.jobs.purge');

            Route::get('/sistem/tim', [TeamAdminController::class, 'index'])->name('system.team');
            Route::post('/sistem/tim', [TeamAdminController::class, 'store'])->name('system.team.store');
            Route::post('/sistem/tim/{admin}/toggle', [TeamAdminController::class, 'toggleStatus'])->whereNumber('admin')->name('system.team.toggle');
            Route::post('/sistem/tim/{admin}/role', [TeamAdminController::class, 'toggleRole'])->whereNumber('admin')->name('system.team.role');
            Route::post('/sistem/tim/{admin}/reset-sandi', [TeamAdminController::class, 'resetPassword'])->whereNumber('admin')->name('system.team.reset-password');

            Route::put('/sistem/cms/demo', [CmsController::class, 'updateDemoConfig'])->name('cms.demo.update');
            Route::post('/sistem/cms/docs', [CmsController::class, 'storeArticle'])->name('cms.docs.store');
            Route::put('/sistem/cms/docs/{article}', [CmsController::class, 'updateArticle'])->whereNumber('article')->name('cms.docs.update');
            Route::post('/sistem/cms/insiden', [CmsController::class, 'storeIncident'])->name('cms.incidents.store');
            Route::put('/sistem/cms/insiden/{incident}', [CmsController::class, 'updateIncident'])->whereNumber('incident')->name('cms.incidents.update');
        });
});
