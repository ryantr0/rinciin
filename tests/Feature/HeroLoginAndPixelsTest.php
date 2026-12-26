<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Support\RinciinPixels;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HeroLoginAndPixelsTest extends TestCase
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
            'email' => 'hero-admin@rinciin.test',
            'password' => 'SecretPass123!',
            'role' => 'superadmin',
            'is_active' => true,
        ]);

        $this->support = Admin::query()->create([
            'name' => 'Sipp Support',
            'email' => 'hero-support@rinciin.test',
            'password' => 'SecretPass123!',
            'role' => 'support',
            'is_active' => true,
        ]);
    }

    public function test_landing_hero_embeds_inline_wa_login_card_without_community_box_inside_hero(): void
    {
        $res = $this->get('/');
        $res->assertOk()
            ->assertSee('id="daftar-hero"', false)
            ->assertSee('id="hero_whatsapp_number"', false)
            ->assertSee('id="hero_business_name"', false)
            ->assertSee('rinciinQuickAuth(', false)
            ->assertSee('Mulai Gratis')
            ->assertSee('Daftar atau Masuk')
            ->assertSee('Cukup nomor WA · Hasil langsung terbuka')
            ->assertSee("window.rinciinTrackEvent?.('ViewContent'", false)
            ->assertSee('Join Komunitas Rinciin')
            ->assertSee('chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV', false)
            ->assertSee('web.facebook.com/groups/1118736307859277', false)
            ->assertDontSee('Dari mana Anda mengenal Rinciin?')
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('connect.facebook.net/en_US/fbevents.js', false)
            ->assertDontSee('googletagmanager.com/gtag/js', false)
            ->assertDontSee('analytics.tiktok.com/i18n/pixel/events.js', false);

        $html = $res->getContent();
        $heroPos = strpos($html, 'id="daftar-hero"');
        $preFooterPos = strpos($html, 'Mulai Operasional Lebih Terukur');
        $communityBoxPos = strpos($html, 'Join Komunitas Rinciin');

        $this->assertNotFalse($heroPos);
        $this->assertNotFalse($preFooterPos);
        $this->assertNotFalse($communityBoxPos);
        $this->assertGreaterThan($preFooterPos, $communityBoxPos, 'Box Join Komunitas harus di area Pre-Footer (bukan di Hero)');
    }

    public function test_frictionless_wa_signup_optional_store_name_and_complete_registration_pixel_only_for_new_users(): void
    {
        // 1. Pendaftar baru tanpa acquisition_source dan tanpa business_name -> otomatis Usaha Saya + CompleteRegistration
        $this->postJson('/masuk/cek', ['whatsapp_number' => '081234560001'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'is_new_user' => true,
                'requires_verification' => false,
            ]);

        $res1 = $this->post('/masuk', [
            'whatsapp_number' => '081234560001',
        ]);
        $res1->assertRedirect('/app/hitung-cepat');
        $res1->assertSessionHas('rinciin_pixel_event', function (array $ev): bool {
            return ($ev['event'] ?? '') === 'CompleteRegistration'
                && ($ev['is_new_user'] ?? false) === true
                && str_starts_with((string) ($ev['event_id'] ?? ''), 'reg_');
        });

        $u1 = User::query()->where('whatsapp_number', '6281234560001')->firstOrFail();
        $this->assertSame('Usaha Saya', $u1->businessProfiles()->firstOrFail()->business_name_optional);

        // 2. Pendaftar baru dengan business_name kustom
        $this->post('/logout');
        $this->flushSession();

        $this->post('/masuk', [
            'whatsapp_number' => '081234560002',
            'business_name' => '  Warung Test Hero  ',
        ])->assertRedirect('/app/hitung-cepat');

        $u2 = User::query()->where('whatsapp_number', '6281234560002')->firstOrFail();
        $this->assertSame('Warung Test Hero', $u2->businessProfiles()->firstOrFail()->business_name_optional);

        // 3. Login ulang user lama dengan business_name berbeda -> TIDAK menimpa nama toko & TIDAK memicu CompleteRegistration
        $this->post('/logout');
        $this->flushSession();

        $this->postJson('/masuk/cek', ['whatsapp_number' => '081234560002'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'is_new_user' => false,
            ]);

        $resReturn = $this->post('/masuk', [
            'whatsapp_number' => '081234560002',
            'business_name' => 'Nama Yang Tidak Boleh Menimpa',
        ]);
        $resReturn->assertRedirect('/app/hitung-cepat');
        $resReturn->assertSessionMissing('rinciin_pixel_event');
        $this->assertSame('Warung Test Hero', $u2->businessProfiles()->firstOrFail()->fresh()->business_name_optional);
    }

    public function test_admin_pixels_config_validation_rendering_and_purchase_deduplication(): void
    {
        // Support admin ditolak (khusus superadmin)
        $this->actingAs($this->support, 'admin')
            ->put('/admin/sistem/pixel', ['meta_pixel_id' => '123456789012'])
            ->assertStatus(403);

        // Format berbahaya / XSS ditolak validasi
        $this->actingAs($this->superadmin, 'admin')
            ->put('/admin/sistem/pixel', [
                'meta_pixel_id' => '<script>alert(1)</script>',
                'ga4_measurement_id' => 'BAD-ID',
                'google_ads_id' => '12345',
                'tiktok_pixel_id' => 'a',
            ])
            ->assertSessionHasErrors(['meta_pixel_id', 'ga4_measurement_id', 'google_ads_id', 'tiktok_pixel_id']);

        // Simpan konfigurasi valid via superadmin
        $this->actingAs($this->superadmin, 'admin')
            ->put('/admin/sistem/pixel', [
                'meta_pixel_id' => '123456789012345',
                'ga4_measurement_id' => 'g-abc1234567',
                'google_ads_id' => 'aw-987654321',
                'google_ads_signup_label' => 'AbCd_123',
                'google_ads_purchase_label' => 'XyZ_987',
                'tiktok_pixel_id' => 'ct1234567890',
            ])
            ->assertRedirect();

        $cfg = RinciinPixels::config();
        $this->assertTrue($cfg['any_enabled']);
        $this->assertSame('123456789012345', $cfg['meta_pixel_id']);
        $this->assertSame('G-ABC1234567', $cfg['ga4_measurement_id']);
        $this->assertSame('AW-987654321', $cfg['google_ads_id']);
        $this->assertSame('AbCd_123', $cfg['google_ads_signup_label']);
        $this->assertSame('XyZ_987', $cfg['google_ads_purchase_label']);
        $this->assertSame('CT1234567890', $cfg['tiktok_pixel_id']);

        // Halaman /admin/sistem menampilkan card Pixel tanpa placeholder
        $this->actingAs($this->superadmin, 'admin')
            ->get('/admin/sistem')
            ->assertOk()
            ->assertSee('Pixel &amp; Analytics Iklan', false)
            ->assertSee('123456789012345')
            ->assertSee('G-ABC1234567')
            ->assertDontSee('placeholder="', false);

        // Landing memancarkan 3 script pixel aktif
        $this->get('/')
            ->assertOk()
            ->assertSee('connect.facebook.net/en_US/fbevents.js', false)
            ->assertSee('123456789012345', false)
            ->assertSee('googletagmanager.com/gtag/js?id=G-ABC1234567', false)
            ->assertSee('AW-987654321', false)
            ->assertSee('analytics.tiktok.com/i18n/pixel/events.js', false)
            ->assertSee('CT1234567890', false);

        // Paywall memancarkan InitiateCheckout & Success memancarkan Purchase 1x saja (anti double-fire saat refresh)
        $user = User::query()->create([
            'whatsapp_number' => '6281999900011',
            'plan_status' => PlanStatus::Free,
        ]);
        $user->businessProfiles()->create([
            'business_name_optional' => 'Warung Pixel Test',
            'is_active' => true,
        ]);

        $paywallRes = $this->actingAs($user, 'web')
            ->get(route('app.billing.paywall'));
        $paywallRes->assertOk()
            ->assertSee("window.rinciinTrackEvent?.('InitiateCheckout'", false);

        $sub = Subscription::query()->create([
            'user_id' => $user->id,
            'invoice_code' => 'INV-PIXEL-TEST-1',
            'plan_code' => 'pro_1m',
            'amount_idr' => 24999,
            'gateway_provider' => 'mayar',
            'gateway_reference' => 'ref_hero_pixel_1',
            'payment_method' => 'qris',
            'status' => SubscriptionStatus::Paid,
            'paid_at' => now(),
            'expires_at' => now()->addDays(30),
        ]);

        $firstVisit = $this->actingAs($user, 'web')->get(route('app.billing.success', $sub));
        $firstVisit->assertOk()
            ->assertSee('Purchase', false)
            ->assertSee('pay_'.$sub->id, false)
            ->assertSee('24999', false);

        $secondVisit = $this->actingAs($user, 'web')->get(route('app.billing.success', $sub));
        $secondVisit->assertOk()
            ->assertDontSee('pay_'.$sub->id, false);
    }
}
