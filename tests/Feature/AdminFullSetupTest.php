<?php

namespace Tests\Feature;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\BusinessProfile;
use App\Models\CashflowEntry;
use App\Models\CustomerNote;
use App\Models\CustomerTag;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\PaymentWebhookLog;
use App\Models\Platform;
use App\Models\PriceCalculation;
use App\Models\Product;
use App\Models\PromoCode;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappMessageLog;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminFullSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
    }

    public function test_admin_appearance_profile_and_blocked_admin_guard(): void
    {
        $super = Admin::query()->create([
            'name' => 'Ryan Founder',
            'email' => 'ryan@rinciin.test',
            'password' => 'secret123',
            'role' => 'superadmin',
        ]);

        $this->actingAs($super, 'admin')
            ->putJson(route('admin.profile.appearance'), [
                'appearance_mode' => 'dark',
                'theme_color' => 'grabfood',
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'appearance_mode' => 'dark', 'theme_color' => 'grabfood']);

        $this->assertSame('dark', $super->fresh()->appearance_mode);
        $this->assertSame('grabfood', $super->fresh()->theme_color);

        $this->actingAs($super, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-rinciin-mode="dark"', false)
            ->assertSee('data-rinciin-theme="grabfood"', false)
            ->assertSee('panel-sidebar', false)
            ->assertSee('rinciin-glass-dock', false);

        // Nonaktifkan akun admin -> wajib tertolak saat login & saat mengakses dashboard
        $blockedAdmin = Admin::query()->create([
            'name' => 'Ex Staff',
            'email' => 'ex@rinciin.test',
            'password' => 'secret123',
            'role' => 'support',
            'is_active' => false,
        ]);

        $this->post(route('admin.login.post'), [
            'email' => 'ex@rinciin.test',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($blockedAdmin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_customer_360_multi_outlet_crm_personal_wa_security_and_rbac(): void
    {
        AppSetting::setValue('vexahost_wa_url', 'https://wa.vexahost.test');
        AppSetting::setValue('vexahost_wa_key_mode', 'custom');
        AppSetting::setValue('vexahost_wa_api_key_enc', \Illuminate\Support\Facades\Crypt::encryptString('vx-test-123'));

        Http::fake([
            'https://wa.vexahost.test/*' => Http::response(['status' => true, 'id' => 'wa-msg-360'], 200),
        ]);

        $merchant = User::query()->create([
            'whatsapp_number' => '628120001122',
            'full_name_optional' => 'Kedai Multi Cabang',
            'email_optional' => 'owner@kedai.id',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(2),
            'acquisition_source' => 'tiktok',
            'free_calc_used' => 2,
            'last_active_at' => now()->subHour(),
        ]);

        $pusat = BusinessProfile::query()->create([
            'user_id' => $merchant->id,
            'business_name_optional' => 'Kedai Pusat Kemang',
            'city_optional' => 'Jakarta Selatan',
            'is_default' => true,
        ]);
        $cabang = BusinessProfile::query()->create([
            'user_id' => $merchant->id,
            'business_name_optional' => 'Kedai Cabang Depok',
            'city_optional' => 'Depok',
            'is_default' => false,
        ]);

        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();

        $prod1 = Product::query()->create([
            'business_profile_id' => $pusat->id,
            'name' => 'Ayam Bakar Kemang',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 14000,
            'is_boncos' => false,
            'is_sample' => false,
        ]);
        $prodBoncos = Product::query()->create([
            'business_profile_id' => $cabang->id,
            'name' => 'Kopi Susu Rugi Depok',
            'offline_price_idr' => 12000,
            'cached_hpp_idr' => 15500,
            'is_boncos' => true,
            'is_sample' => false,
        ]);

        PriceCalculation::query()->create([
            'business_profile_id' => $pusat->id,
            'product_id' => $prod1->id,
            'platform_id' => $shopee->id,
            'product_name_snapshot' => $prod1->name,
            'hpp_snapshot_idr' => 14000,
            'offline_price_snapshot_idr' => 25000,
            'recommended_price_idr' => 35000,
            'platform_cut_idr' => 8000,
            'campaign_cut_idr' => 1000,
            'net_payout_idr' => 26000,
            'net_profit_idr' => 12000,
            'is_loss_alert' => false,
        ]);

        DailySale::query()->create([
            'business_profile_id' => $pusat->id,
            'product_id' => $prod1->id,
            'sale_date' => today(),
            'order_number' => 'SHP-7788',
            'product_name_snapshot' => $prod1->name,
            'platform_code' => 'shopeefood',
            'qty' => 4,
            'unit_offline_price_idr' => 35000,
            'unit_hpp_idr' => 14000,
            'total_omzet_idr' => 140000,
            'total_hpp_idr' => 56000,
            'total_profit_idr' => 84000,
        ]);
        DailySale::query()->create([
            'business_profile_id' => $cabang->id,
            'product_id' => $prodBoncos->id,
            'sale_date' => today(),
            'order_number' => 'GRB-9911',
            'product_name_snapshot' => $prodBoncos->name,
            'platform_code' => 'grabfood',
            'qty' => 3,
            'unit_offline_price_idr' => 18000,
            'unit_hpp_idr' => 15500,
            'total_omzet_idr' => 54000,
            'total_hpp_idr' => 46500,
            'total_profit_idr' => 7500,
        ]);

        DailyRefund::query()->create([
            'business_profile_id' => $cabang->id,
            'product_id' => $prodBoncos->id,
            'sale_date' => today(),
            'customer_name' => 'Pembeli Cabang',
            'order_number' => 'GRB-9911',
            'platform_code' => 'grabfood',
            'qty' => 1,
            'manual_refund_idr' => 18000,
            'item_note' => 'Tumpah di jalan',
        ]);

        CashflowEntry::query()->create([
            'business_profile_id' => $pusat->id,
            'cash_date' => today(),
            'entry_type' => CashflowEntryType::Keluar,
            'expense_category' => CashflowExpenseCategory::CogsPurchase,
            'description' => 'Beras 25kg',
            'qty' => 1,
            'unit_name' => 'karung',
            'amount_idr' => 320000,
        ]);

        $super = Admin::query()->create([
            'name' => 'Super Owner',
            'email' => 'super360@rinciin.test',
            'password' => 'secret123',
            'role' => 'superadmin',
        ]);
        $support = Admin::query()->create([
            'name' => 'CS Support',
            'email' => 'cs@rinciin.test',
            'password' => 'secret123',
            'role' => 'support',
        ]);

        // Directory search & segmentasi
        $this->actingAs($support, 'admin')
            ->get(route('admin.merchants.index', ['filter' => 'multi_outlet', 'source' => 'tiktok', 'q' => 'SHP-7788']))
            ->assertOk()
            ->assertSee('Kedai Multi Cabang')
            ->assertSee('Sumber: TikTok');

        // Customer 360 melihat konsolidasi kedua outlet sekaligus
        $this->actingAs($support, 'admin')
            ->get(route('admin.merchants.show', ['user' => $merchant, 'tab' => 'outlet']))
            ->assertOk()
            ->assertSee('Kedai Pusat Kemang')
            ->assertSee('Kedai Cabang Depok')
            ->assertSee('Ayam Bakar Kemang')
            ->assertSee('Kopi Susu Rugi Depok');

        // Support dapat menambah catatan CRM, tag & kirim WA personal
        $this->actingAs($support, 'admin')
            ->post(route('admin.merchants.notes.store', $merchant), [
                'note' => 'Sudah edukasi via WA tentang harga kopi di cabang Depok.',
                'is_pinned' => '1',
            ])->assertRedirect();

        $note = CustomerNote::query()->firstOrFail();
        $this->assertTrue($note->is_pinned);

        $tag = CustomerTag::query()->where('slug', 'alarm-boncos')->firstOrFail();
        $this->actingAs($support, 'admin')
            ->post(route('admin.merchants.tags.attach', $merchant), ['tag_id' => $tag->id])
            ->assertRedirect();
        $this->assertTrue($merchant->fresh()->tags->contains('id', $tag->id));

        $this->actingAs($support, 'admin')
            ->post(route('admin.merchants.tags.store', $merchant), [
                'name' => 'Prioritas Followup',
                'color_hex' => '#EA580C',
            ])->assertRedirect();
        $this->assertDatabaseHas('customer_tags', ['name' => 'Prioritas Followup']);

        $this->actingAs($support, 'admin')
            ->post(route('admin.merchants.wa.send', $merchant), [
                'message' => 'Halo Pak/Bu, mohon cek menu Kopi Susu Depok di Rinciin ya.',
            ])->assertRedirect();

        $this->assertDatabaseHas('whatsapp_message_logs', [
            'user_id' => $merchant->id,
            'message_type' => 'crm_followup',
            'status' => 'sent',
        ]);

        // Export UU PDP JSON & CSV
        $this->actingAs($support, 'admin')
            ->get(route('admin.merchants.export-pdp', $merchant))
            ->assertOk()
            ->assertHeader('content-disposition');

        $csvResp = $this->actingAs($support, 'admin')
            ->get(route('admin.merchants.export', ['filter' => 'boncos']))
            ->assertOk();
        $this->assertStringContainsString('Kedai Multi Cabang', $csvResp->streamedContent());

        // Blokir akun user -> sesi user otomatis ditendang
        $this->actingAs($super, 'admin')
            ->post(route('admin.merchants.block', $merchant), ['reason_note' => 'Penyalahgunaan spam'])
            ->assertRedirect();
        $this->assertTrue($merchant->fresh()->isBlocked());

        $this->flushSession();
        $this->actingAs($merchant)
            ->get(route('app.calculator.index'))
            ->assertRedirect(route('login'));

        // Buka blokir & pulihkan keamanan ke temporary password
        $this->flushSession();
        $this->actingAs($super, 'admin')
            ->post(route('admin.merchants.block', $merchant), ['reason_note' => 'Sudah klarifikasi'])
            ->assertRedirect();
        $this->assertFalse($merchant->fresh()->isBlocked());

        $this->actingAs($super, 'admin')
            ->post(route('admin.merchants.reset-security', $merchant), [
                'mode' => 'temp_password',
                'reason_note' => 'User lupa sandi lama',
            ])->assertRedirect()->assertSessionHas('temp_password_once');

        // RBAC Guard: Role 'support' wajib ditolak (403) pada aksi sensitif Superadmin
        $this->actingAs($support, 'admin')
            ->delete(route('admin.merchants.pdp-delete', $merchant), ['reason_note' => 'Test'])
            ->assertStatus(403);
        $this->actingAs($support, 'admin')
            ->put(route('admin.billing.settings.update'), [
                'subscription_price_idr' => 15000,
                'free_calc_quota' => 2,
                'active_qris_gateway' => 'mayar',
            ])->assertStatus(403);
        $this->actingAs($support, 'admin')
            ->get(route('admin.system.team'))
            ->assertStatus(403);
        $this->actingAs($support, 'admin')
            ->post(route('admin.comms.broadcast.send'), [
                'title' => 'Ilegal',
                'audience_segment' => 'all',
                'message_template' => 'Test blocked',
            ])->assertStatus(403);
    }

    public function test_promo_code_checkout_paid_only_mrr_webhooks_broadcast_announcement_and_no_forbidden_patterns(): void
    {
        $super = Admin::query()->create([
            'name' => 'Finance Lead',
            'email' => 'fin@rinciin.test',
            'password' => 'secret123',
            'role' => 'superadmin',
        ]);

        // 1. Akun Rekanan (gratis partner grant) vs Pelanggan Berbayar Asli
        $partnerUser = User::query()->create([
            'whatsapp_number' => '6281311112222',
            'full_name_optional' => 'Komunitas Kuliner Gratis',
            'plan_status' => PlanStatus::Free,
        ]);
        BusinessProfile::query()->create(['user_id' => $partnerUser->id, 'business_name_optional' => 'Komunitas Kuliner', 'is_default' => true]);

        $this->actingAs($super, 'admin')
            ->post(route('admin.merchants.extend', $partnerUser), [
                'days' => 30,
                'grant_type' => 'partner',
                'reason_note' => 'Kerjasama Komunitas UMKM Bandung',
            ])->assertRedirect();
        $this->assertTrue($partnerUser->fresh()->is_partner);

        // 2. Promo Code creation & checkout via Paywall
        $this->actingAs($super, 'admin')
            ->post(route('admin.billing.promo.store'), [
                'code' => 'HEMAT4000',
                'label' => 'Promo Awal Bulan',
                'discount_type' => 'fixed',
                'discount_value' => 4000,
                'max_uses' => 50,
            ])->assertRedirect();

        $promo = PromoCode::query()->where('code', 'HEMAT4000')->firstOrFail();

        $buyer = User::query()->create([
            'whatsapp_number' => '6281322223333',
            'full_name_optional' => 'Warung Pembeli Promo',
            'plan_status' => PlanStatus::Free,
            'free_calc_used' => 3,
        ]);
        BusinessProfile::query()->create(['user_id' => $buyer->id, 'business_name_optional' => 'Warung Pembeli Promo', 'is_default' => true]);

        $this->flushSession();
        AppSetting::setValue('active_qris_gateway', 'manual_static');
        $qrisResp = $this->actingAs($buyer, 'web')
            ->post(route('app.billing.qris.create'), ['promo_code' => 'hemat4000']);
        $qrisResp->assertRedirect();
        $this->assertStringContainsString('/app/langganan/qris/', (string) $qrisResp->headers->get('Location'), 'Redirect: '.$qrisResp->headers->get('Location').' | err: '.session('error'));

        $discountedSub = Subscription::query()->where('user_id', $buyer->id)->latest('id')->firstOrFail();
        $this->assertSame(20999, $discountedSub->amount_idr);
        $this->assertSame(4000, $discountedSub->discount_idr);
        $this->assertSame($promo->id, $discountedSub->promo_code_id);

        // Admin menyetujui tagihan -> promo used_count naik jadi 1, MRR hanya hitung non-partner (buyer = 1 orang Pro -> 24999)
        $this->flushSession();
        $this->actingAs($super, 'admin')
            ->post(route('admin.billing.approve', $discountedSub), ['verification_note' => 'Transfer masuk Rp 20.999'])
            ->assertRedirect();

        $this->assertSame(1, $promo->fresh()->used_count);

        $this->actingAs($super, 'admin')
            ->get(route('admin.billing.analytics'))
            ->assertOk()
            ->assertSee('HEMAT4000')
            ->assertSee('Rp 24.999');

        // 3. Webhook log explorer
        PaymentWebhookLog::query()->create([
            'subscription_id' => $discountedSub->id,
            'provider' => 'mayar',
            'external_event_id' => 'evt-test-01',
            'signature_valid' => true,
            'status' => 'processed',
            'payload_json' => ['event' => 'payment.received', 'amount' => 20999],
            'processed_at' => now(),
            'created_at' => now(),
        ]);

        // 4. Broadcast WA (free_exhausted) + Announcement banner + Status incident + Maintenance mode
        AppSetting::setValue('vexahost_wa_url', 'https://wa.vexahost.test');
        AppSetting::setValue('vexahost_wa_key_mode', 'custom');
        AppSetting::setValue('vexahost_wa_api_key_enc', \Illuminate\Support\Facades\Crypt::encryptString('vx-test-999'));
        Http::fake([
            'https://wa.vexahost.test/*' => Http::response(['status' => true, 'id' => 'wa-bc-01'], 200),
        ]);

        $prospek = User::query()->create([
            'whatsapp_number' => '6281399990000',
            'full_name_optional' => 'Prospek Mentok',
            'plan_status' => PlanStatus::Free,
            'free_calc_used' => 3,
        ]);
        BusinessProfile::query()->create(['user_id' => $prospek->id, 'business_name_optional' => 'Kedai Prospek', 'is_default' => true]);

        $this->actingAs($super, 'admin')
            ->post(route('admin.comms.broadcast.send'), [
                'title' => 'Info Diskon Promo',
                'audience_segment' => 'free_exhausted',
                'message_template' => 'Halo {nama}, pakai kode HEMAT4000 ya!',
            ])->assertRedirect();

        $this->assertDatabaseHas('admin_wa_broadcasts', ['title' => 'Info Diskon Promo', 'recipient_count' => 1]);
        $this->assertSame(1, WhatsappMessageLog::query()->where('message_type', 'broadcast')->count());

        $this->actingAs($super, 'admin')
            ->post(route('admin.comms.announcements.store'), [
                'title' => 'Update Rumus Terbaru',
                'body' => 'Kami baru saja memperbarui tarif potongan platform delivery.',
                'tone' => 'promo',
                'target_plan' => 'all',
            ])->assertRedirect();

        $this->flushSession();
        $this->actingAs($buyer)
            ->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Update Rumus Terbaru');

        $this->flushSession();
        $this->actingAs($super, 'admin')
            ->post(route('admin.cms.incidents.store'), [
                'component_key' => 'whatsapp_gateway',
                'title' => 'Pemeliharaan Singkat VexaHost',
                'status' => 'monitoring',
                'impact' => 'minor',
                'note' => 'Sedang dipantau oleh tim infra.',
            ])->assertRedirect();

        $this->get(route('system.status'))
            ->assertOk()
            ->assertSee('Pemeliharaan Singkat VexaHost');

        // 5. Pastikan seluruh route Admin bebas dari fixed inset-0, confirm(, dan placeholder=
        $allAdminUrls = [
            route('admin.dashboard'),
            route('admin.action-center'),
            route('admin.profile.edit'),
            route('admin.merchants.index'),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'ringkasan']),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'outlet']),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'aktivitas']),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'billing']),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'crm']),
            route('admin.merchants.show', ['user' => $buyer, 'tab' => 'keamanan']),
            route('admin.merchants.action', [$buyer, 'blokir']),
            route('admin.merchants.action', [$buyer, 'reset-keamanan']),
            route('admin.customers.acquisition'),
            route('admin.customers.segments'),
            route('admin.customers.boncos'),
            route('admin.billing.index'),
            route('admin.billing.analytics'),
            route('admin.billing.webhooks'),
            route('admin.billing.settings.edit'),
            route('admin.pricing.index'),
            route('admin.pricing.units'),
            route('admin.comms.broadcast'),
            route('admin.comms.wa-logs'),
            route('admin.comms.announcements'),
            route('admin.system.index'),
            route('admin.system.health'),
            route('admin.system.team'),
            route('admin.system.audit'),
            route('admin.cms.index'),
        ];

        foreach ($allAdminUrls as $url) {
            $resp = $this->actingAs($super, 'admin')->get($url);
            $resp->assertOk();
            $resp->assertDontSee('fixed inset-0', false);
            $resp->assertDontSee('confirm(', false);
            $resp->assertDontSee('placeholder="', false);
        }

        // 6. Toggle Maintenance mode -> user app returns 503 while admin stays 200
        $this->actingAs($super, 'admin')
            ->post(route('admin.system.toggle-maintenance'))
            ->assertRedirect();

        $this->flushSession();
        $this->actingAs($buyer)
            ->get(route('app.calculator.index'))
            ->assertStatus(503)
            ->assertSee('Pemeliharaan Terjadwal');

        $this->flushSession();
        $this->actingAs($super, 'admin')
            ->get(route('admin.system.health'))
            ->assertOk();
    }
}
