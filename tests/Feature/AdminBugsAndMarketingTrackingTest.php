<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Admin;
use App\Models\BusinessProfile;
use App\Models\Campaign;
use App\Models\CustomCampaignSubmission;
use App\Models\DailySale;
use App\Models\MarketingLink;
use App\Models\MarketingLinkClick;
use App\Models\PaymentWebhookLog;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminBugsAndMarketingTrackingTest extends TestCase
{
    use RefreshDatabase;

    private Admin $superadmin;
    private Admin $support;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);

        $this->superadmin = Admin::query()->create([
            'name' => 'Ryan Super',
            'email' => 'ryan-test@rinciin.test',
            'password' => 'SecretPass123!',
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $this->support = Admin::query()->create([
            'name' => 'Sipp Support',
            'email' => 'sipp-test@rinciin.test',
            'password' => 'SecretPass123!',
            'role' => 'support',
            'is_active' => true,
        ]);
    }

    public function test_admin_layout_sidebar_headers_titles_and_entities_fixed(): void
    {
        $dash = $this->actingAs($this->superadmin, 'admin')->get('/admin');
        $dash->assertOk()
            ->assertSee('admin-sidebar-ciut', false)
            ->assertSee('admin-sidebar-nav', false)
            ->assertSee('admin-context-strip', false)
            ->assertSee('alihAdminCiut()', false)
            ->assertSee('Link Tracking Ads', false)
            ->assertSee('favicon-64.png', false)
            ->assertDontSee('favicon.svg', false);

        $html = $dash->getContent();
        preg_match('/<title>(.*?)<\/title>/s', $html, $matches);
        $this->assertStringNotContainsString(' - ', $matches[1] ?? '');

        $boncos = $this->actingAs($this->superadmin, 'admin')->get('/admin/pelanggan/boncos');
        $boncos->assertOk()
            ->assertSee('HPP &gt; Offline', false)
            ->assertDontSee('HPP &amp;gt; Offline', false);

        $research = $this->actingAs($this->superadmin, 'admin')->get('/admin/mesin-harga/riset-promo');
        $research->assertOk()
            ->assertSee('Riset Promo &amp; Voucher Manual Merchant', false)
            ->assertDontSee('Riset Promo &amp;amp; Voucher', false);
    }

    public function test_webhook_show_redirect_and_completed_filter_plus_billing_channel_labels(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '628111000111',
            'full_name_optional' => 'Toko Webhook',
            'plan_status' => PlanStatus::Pro,
            'plan_tier' => User::PLAN_TIER_PRO_MAX,
            'pro_expires_at' => now()->addDays(25),
        ]);
        BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Toko Webhook', 'is_default' => true]);

        $sub = Subscription::query()->create([
            'user_id' => $user->id,
            'invoice_code' => '#QR-TEST-BRILINK',
            'plan_code' => 'pro_max_1m',
            'plan_tier' => User::PLAN_TIER_PRO_MAX,
            'billing_cycle' => '1m',
            'amount_idr' => 49999,
            'duration_days' => 30,
            'payment_method' => 'retail/bri',
            'gateway_provider' => 'mayar',
            'status' => SubscriptionStatus::Paid,
            'paid_at' => now(),
        ]);

        $log = PaymentWebhookLog::query()->create([
            'provider' => 'mayar',
            'external_event_id' => 'evt-completed-001',
            'subscription_id' => $sub->id,
            'signature_valid' => true,
            'status' => 'completed',
            'payload_json' => ['event' => 'payment.received'],
            'processed_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
        ]);

        $this->actingAs($this->superadmin, 'admin')
            ->get("/admin/keuangan/webhook/{$log->id}")
            ->assertRedirect(route('admin.billing.webhooks', ['inspect' => $log->id]));

        $this->actingAs($this->superadmin, 'admin')
            ->get('/admin/keuangan/webhook?status=processed')
            ->assertOk()
            ->assertSee('evt-completed-001');

        $this->actingAs($this->superadmin, 'admin')
            ->get('/admin/keuangan?channel=retail/bri')
            ->assertOk()
            ->assertSee('Agen BRILink')
            ->assertDontSee('MAYAR · RETAIL/BRI');

        $this->actingAs($this->superadmin, 'admin')
            ->get("/admin/keuangan/tagihan/{$sub->id}/konfirmasi")
            ->assertOk()
            ->assertSee('Pro Max');
    }

    public function test_pricing_research_status_unique_count_mandatory_edit_and_platform_deactivate(): void
    {
        $platform = Platform::query()->where('code', 'shopeefood')->firstOrFail();

        // 2 duplicate normalized submissions + 1 distinct = 2 unique promos (NOT 3)
        CustomCampaignSubmission::query()->create([
            'platform_id' => $platform->id,
            'promo_name' => 'Diskon Kilat',
            'promo_name_normalized' => 'diskon kilat',
            'promo_percent' => 15,
            'review_status' => CustomCampaignSubmission::STATUS_NEW,
        ]);
        CustomCampaignSubmission::query()->create([
            'platform_id' => $platform->id,
            'promo_name' => 'diskon kilat',
            'promo_name_normalized' => 'diskon kilat',
            'promo_percent' => 20,
            'review_status' => CustomCampaignSubmission::STATUS_NEW,
        ]);
        $distinctSub = CustomCampaignSubmission::query()->create([
            'platform_id' => $platform->id,
            'promo_name' => 'Promo Gajian',
            'promo_name_normalized' => 'promo gajian',
            'promo_percent' => 10,
            'review_status' => CustomCampaignSubmission::STATUS_NEW,
        ]);

        $resPage = $this->actingAs($this->superadmin, 'admin')->get('/admin/mesin-harga/riset-promo');
        $resPage->assertOk();
        $this->assertSame(3, $resPage->viewData('kpis')['total_submissions']);
        $this->assertSame(2, $resPage->viewData('kpis')['unique_promos']);

        // Review status with admin_note no longer crashes 500
        $this->actingAs($this->superadmin, 'admin')
            ->post("/admin/mesin-harga/riset-promo/{$distinctSub->id}/status", [
                'review_status' => CustomCampaignSubmission::STATUS_REVIEWED,
                'admin_note' => 'Sudah dicek tim',
            ])
            ->assertRedirect();
        $this->assertSame('Sudah dicek tim', $distinctSub->fresh()->admin_note);

        // Mandatory campaign edit succeeds and keeps is_active=true
        $mandatory = Campaign::query()->where('platform_id', $platform->id)->where('is_mandatory', true)->firstOrFail();
        $this->actingAs($this->superadmin, 'admin')
            ->put("/admin/mesin-harga/campaign/{$mandatory->id}", [
                'label' => $mandatory->label,
                'description' => $mandatory->description,
                'campaign_group' => $mandatory->campaign_group,
                'subsidy_idr' => 0,
                'promo_rate' => $mandatory->promo_rate,
            ])
            ->assertRedirect(route('admin.pricing.index'));
        $this->assertTrue((bool) $mandatory->fresh()->is_active);

        // Platform can be deactivated cleanly
        $maxim = Platform::query()->where('code', 'maxim')->firstOrFail();
        $this->actingAs($this->superadmin, 'admin')
            ->put("/admin/mesin-harga/platform/{$maxim->id}", [
                'commission_rate' => $maxim->commission_rate,
                'fixed_fee_idr' => $maxim->fixed_fee_idr,
                'vat_on_commission_rate' => $maxim->vat_on_commission_rate,
                'rounding_step_idr' => 500,
                'audit_note' => 'Disable test',
            ])
            ->assertRedirect(route('admin.pricing.index'));
        $this->assertFalse((bool) $maxim->fresh()->is_active);

        // Support role does not see superadmin edit button
        $this->actingAs($this->support, 'admin')
            ->get('/admin/mesin-harga')
            ->assertOk()
            ->assertDontSee('Ubah Tarif')
            ->assertDontSee('Jadikan Standar');
    }

    public function test_merchant_filters_sort_counts_360_omzet_csv_and_anonymized_middleware_guard(): void
    {
        $u1 = User::query()->create([
            'whatsapp_number' => '628112223331',
            'full_name_optional' => 'Owner A',
            'acquisition_source' => 'instagram',
            'plan_status' => PlanStatus::Free,
        ]);
        $s1 = BusinessProfile::query()->create(['user_id' => $u1->id, 'business_name_optional' => 'Kedai A1', 'is_default' => true]);
        $s1b = BusinessProfile::query()->create(['user_id' => $u1->id, 'business_name_optional' => 'Kedai A2', 'is_default' => false]);
        $p1 = Product::query()->create([
            'business_profile_id' => $s1->id,
            'name' => 'Bakso Rugi',
            'offline_price_idr' => 10000,
            'cached_hpp_idr' => 15000,
            'is_boncos' => true,
            'is_active' => true,
        ]);
        DailySale::query()->create([
            'business_profile_id' => $s1->id,
            'product_id' => $p1->id,
            'product_name_snapshot' => 'Bakso Rugi',
            'sale_date' => now()->toDateString(),
            'qty' => 4,
            'unit_offline_price_idr' => 10000,
            'unit_hpp_idr' => 15000,
            'total_omzet_idr' => 40000,
            'total_profit_idr' => -20000,
            'platform_code' => 'offline',
        ]);

        $u2 = User::query()->create([
            'whatsapp_number' => '628112223332',
            'full_name_optional' => 'Owner B',
            'acquisition_source' => null,
            'plan_status' => PlanStatus::Free,
        ]);
        BusinessProfile::query()->create(['user_id' => $u2->id, 'business_name_optional' => 'Kedai B1', 'is_default' => true]);

        // Exact default form submission (?filter=semua&q=&source=semua&tag=0&sort=terbaru&security=semua) returns both merchants
        $list = $this->actingAs($this->superadmin, 'admin')->get('/admin/merchant?filter=semua&q=&source=semua&tag=0&sort=toko_terbanyak&security=semua');
        $list->assertOk()
            ->assertSee('Owner A')
            ->assertSee('Owner B')
            ->assertSee('Mentok 3/3')
            ->assertSee('1 Menu Boncos');
        $this->assertSame($u1->id, $list->viewData('merchants')->first()->id);

        // ?source=unrecorded maps to NULL acquisition_source
        $this->actingAs($this->superadmin, 'admin')
            ->get('/admin/merchant?source=unrecorded')
            ->assertOk()
            ->assertSee('Owner B')
            ->assertDontSee('Owner A');

        // Customer 360 hero shows real 30d omzet (Rp 40.000) & 4 porsi terjual
        $this->actingAs($this->superadmin, 'admin')
            ->get("/admin/merchant/{$u1->id}")
            ->assertOk()
            ->assertSee('Rp 40.000')
            ->assertSee('4 porsi terjual');

        // CSV emergency export uses acquisition_source label (not empty referral_source)
        $csv = $this->actingAs($this->superadmin, 'admin')
            ->get('/admin/komunikasi/broadcast/kontak-csv?segment=all_active')
            ->assertOk()
            ->streamedContent();
        $this->assertStringContainsString('Instagram', $csv);

        // Anonymized user cannot access /app/* even if session exists
        $u2->forceFill(['anonymized_at' => now()])->save();
        $this->actingAs($u2, 'web')
            ->get('/app/hitung-cepat')
            ->assertRedirect(route('login'));
        $this->assertSame(1, $u2->businessProfiles()->count());
    }

    public function test_marketing_link_tracking_clicks_bots_dedup_signup_attribution_and_chart_data(): void
    {
        // Support cannot create marketing links
        $this->actingAs($this->support, 'admin')
            ->post('/admin/pelanggan/link-ads', [
                'name' => 'Blocked',
                'channel' => 'meta_ads',
                'target_path' => '/',
            ])
            ->assertForbidden();

        // Superadmin creates marketing link with budget
        $this->actingAs($this->superadmin, 'admin')
            ->post('/admin/pelanggan/link-ads', [
                'name' => 'FB Ads Boncos A',
                'slug' => 'fb-boncos-a',
                'channel' => 'meta_ads',
                'target_path' => '/',
                'budget_idr' => 100000,
                'notes' => 'Hook struk 32.500',
            ])
            ->assertRedirect(route('admin.customers.links.index'));

        $link = MarketingLink::query()->where('slug', 'fb-boncos-a')->firstOrFail();

        // Click #1 (human visitor -> redirect + follow redirect to '/' must NOT double-count!)
        $r1 = $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)'])
            ->get('/go/fb-boncos-a');
        $r1->assertRedirect();
        $cookie = $r1->getCookie('rinciin_attr');
        $this->assertNotNull($cookie);

        $redirectUrl = $r1->headers->get('Location');
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)'])
            ->get($redirectUrl)
            ->assertOk();

        $this->assertSame(1, MarketingLinkClick::query()->where('marketing_link_id', $link->id)->where('is_bot', false)->count());

        // Click #2 (same human visitor same day -> total=2, unique=1)
        $this->withHeaders(['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0)'])
            ->get('/go/fb-boncos-a')
            ->assertRedirect();

        // Click #3 (bot crawler -> ignored from non-bot totals)
        $this->withHeaders(['User-Agent' => 'facebookexternalhit/1.1'])
            ->get('/go/fb-boncos-a')
            ->assertRedirect();

        $link->refresh();
        $this->assertSame(2, $link->clicks_count);
        $this->assertSame(1, $link->unique_clicks_count);
        $this->assertSame(1, MarketingLinkClick::query()->where('is_bot', true)->count());

        // New user registers via /masuk carrying session attribution -> auto-attributed invisibly
        $this->post('/masuk', [
            'whatsapp_number' => '081277778888',
            'acquisition_source' => 'facebook',
        ])->assertRedirect(route('app.calculator.index'));

        $newUser = User::query()->where('whatsapp_number', '6281277778888')->firstOrFail();
        $this->assertSame($link->id, $newUser->marketing_link_id);
        $this->assertSame('meta_ads', $newUser->utm_source);
        $this->assertSame('facebook', $newUser->acquisition_source);
        $this->assertNotNull($newUser->attributed_at);

        // Mark paid subscription + create partner subscription (excluded from revenue)
        Subscription::query()->create([
            'user_id' => $newUser->id,
            'invoice_code' => '#QR-ADS-001',
            'plan_code' => 'pro_1m',
            'plan_tier' => User::PLAN_TIER_PRO,
            'amount_idr' => 24999,
            'duration_days' => 30,
            'payment_method' => 'qris',
            'gateway_provider' => 'mayar',
            'status' => SubscriptionStatus::Paid,
            'paid_at' => now(),
        ]);

        // Verify Acquisition Analytics page with Chart.js payload, KPIs, CPR, and link row
        $acq = $this->actingAs($this->superadmin, 'admin')->get('/admin/pelanggan/akuisisi?range=7d');
        $acq->assertOk()
            ->assertSee('data-rinciin-ads-chart', false)
            ->assertSee('FB Ads Boncos A')
            ->assertSee('Rp 100.000');

        $adsKpis = $acq->viewData('adsKpis');
        $this->assertSame(2, $adsKpis['total_clicks']);
        $this->assertSame(1, $adsKpis['unique_clicks']);
        $this->assertSame(1, $adsKpis['total_signups']);
        $this->assertSame(1, $adsKpis['paid_buyers']);
        $this->assertSame(24999, $adsKpis['revenue_idr']);
        $this->assertSame(100000, $adsKpis['cpr_idr']);
        $this->assertCount(7, $acq->viewData('chartPayload')['labels']);

        // Edit, toggle, and delete pages stay modal-free & placeholder-free
        $editPage = $this->actingAs($this->superadmin, 'admin')->get("/admin/pelanggan/link-ads/{$link->id}/ubah");
        $editPage->assertOk();
        $html = $editPage->getContent();
        $this->assertStringNotContainsString('fixed inset-0', $html);
        $this->assertStringNotContainsString('placeholder="', $html);

        $this->actingAs($this->superadmin, 'admin')
            ->put("/admin/pelanggan/link-ads/{$link->id}", [
                'name' => 'FB Ads Boncos A Updated',
                'channel' => 'meta_ads',
                'utm_source' => 'meta_ads',
                'utm_medium' => 'paid_social',
                'utm_campaign' => 'fb-boncos-a',
                'target_path' => '/masuk',
                'budget_idr' => 150000,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.customers.links.index'));
        $this->assertSame('FB Ads Boncos A Updated', $link->fresh()->name);

        $this->actingAs($this->superadmin, 'admin')
            ->post("/admin/pelanggan/link-ads/{$link->id}/toggle")
            ->assertRedirect();
        $this->assertFalse((bool) $link->fresh()->is_active);

        $this->actingAs($this->superadmin, 'admin')
            ->delete("/admin/pelanggan/link-ads/{$link->id}")
            ->assertRedirect(route('admin.customers.links.index'));
        $this->assertNull(MarketingLink::query()->find($link->id));
        // Historical user remains attributed safe (nullOnDelete)
        $this->assertSame('meta_ads', $newUser->fresh()->utm_source);
    }
}
