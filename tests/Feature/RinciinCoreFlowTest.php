<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Models\Admin;
use App\Models\AppSetting;
use App\Models\BusinessProfile;
use App\Models\Campaign;
use App\Models\DataDeletionRequest;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\Auth\WhatsAppOtpService;
use App\Services\Billing\SubscriptionBillingService;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RinciinCoreFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
    }

    public function test_public_pages_seo_favicon_and_docs_render_cleanly(): void
    {
        $landing = $this->get('/');
        $landing->assertOk()
            ->assertSee('Jangan sampai orderanmu boncos, daftar sekarang!')
            ->assertSee('Supported by')
            ->assertSee('Pradipa Group')
            ->assertSee('pradipa-group.png', false)
            ->assertSee('Join Komunitas')
            ->assertSee('+62 819-9864-0246')
            ->assertSee('wa.me/6281998640246', false)
            ->assertSee('chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV', false)
            ->assertSee('web.facebook.com/groups/1118736307859277', false)
            ->assertSee('Facebook')
            ->assertDontSee('Threads')
            ->assertSee('Buatkan Estimasi Harga Jual')
            ->assertSee('rinciin-real-phone', false)
            ->assertSee('Plus+Jakarta+Sans', false)
            ->assertDontSee('hand-phone-cutout.png', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('favicon-64.png', false)
            ->assertSee('og:title', false)
            ->assertDontSee('HPP, Penjualan &amp; Arus Kas')
            ->assertDontSee('02 / Web Desktop')
            ->assertDontSee('Kalkulator &amp; Kas F&amp;B')
            ->assertDontSee('Rp 12.000')
            ->assertDontSee('flustra.id')
            ->assertDontSee('pesanvo.com');

        $this->get('/masuk')
            ->assertOk()
            ->assertSee('lg:grid-cols-2', false)
            ->assertSee('Selamat Datang')
            ->assertSee('Nama Toko')
            ->assertDontSee('Dari mana Anda mengenal Rinciin?');

        $this->get('/docs')->assertOk()->assertSee('Dokumentasi Lengkap Rinciin');
        $this->get('/docs/hitung-cepat-4-platform')->assertOk()->assertSee('Hitung Cepat 4 Platform');
        $this->get('/docs/cari?q=boncos')->assertOk()->assertJsonStructure(['items']);
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('UU PDP No. 27 Tahun 2022');
        $this->get('/syarat-ketentuan')->assertOk()->assertSee('Syarat & Ketentuan');
        $this->get('/bantuan')->assertOk()->assertSee('Penghapusan Akun & Data Permanen');
        $this->get('/status')->assertOk()->assertSee('Operasional Normal');
        $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
        $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml');
    }

    public function test_landing_demo_unlocks_via_direct_whatsapp_login_without_otp_and_without_consuming_free_quota(): void
    {
        $shopee = Platform::query()->where('code', 'shopeefood')->firstOrFail();
        $voucher = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();

        $this->postJson('/demo/hitung', [
            'product_name' => 'Ayam Geprek Sambal Matah',
            'hpp_idr' => 14000,
            'offline_idr' => 20000,
            'platform_code' => $shopee->code,
            'campaign_ids' => [$voucher->id],
        ])->assertOk();

        // Pendaftar baru langsung masuk cukup dengan nomor WhatsApp tanpa gate sumber kenal wajib
        $this->post('/masuk', [
            'whatsapp_number' => '081288452190',
            'business_name' => 'Warung Geprek Mantap',
            'acquisition_source' => 'threads',
        ])->assertRedirect('/app/hitung-cepat');

        $user = User::query()->where('whatsapp_number', '6281288452190')->firstOrFail();
        $this->assertSame('threads', $user->acquisition_source);
        $this->assertSame('Warung Geprek Mantap', $user->businessProfiles()->firstOrFail()->business_name_optional);
        $this->assertSame(0, $user->free_calc_used);

        // Buka /app/hitung-cepat -> hasil demo terbuka tanpa kurangi jatah 2x gratis
        $res = $this->actingAs($user)->get('/app/hitung-cepat');
        $res->assertOk()->assertSee('Rp 37.500')->assertSee('+Rp 6.125');
        $this->assertDatabaseHas('products', [
            'business_profile_id' => $user->businessProfiles()->firstOrFail()->id,
            'is_sample' => true,
        ]);

        $user->refresh();
        $this->assertSame(0, $user->free_calc_used);

        // Daftar nomor baru langsung (tanpa demo) tidak membuat produk dummy; pilih 'other' wajib isi keterangan
        $this->flushSession();
        $this->post('/masuk', [
            'whatsapp_number' => '081200009999',
            'acquisition_source' => 'other',
        ])->assertSessionHasErrors('acquisition_source_other');

        $this->post('/masuk', [
            'whatsapp_number' => '081200009999',
            'acquisition_source' => 'other',
            'acquisition_source_other' => 'Komunitas Kuliner Jakarta',
        ])->assertRedirect('/app/hitung-cepat');
        $cleanUser = User::query()->where('whatsapp_number', '6281200009999')->firstOrFail();
        $this->assertSame('other', $cleanUser->acquisition_source);
        $this->assertSame('Komunitas Kuliner Jakarta', $cleanUser->acquisition_source_other);
        $this->assertSame(0, $cleanUser->businessProfiles()->firstOrFail()->products()->count());
    }

    public function test_all_four_menus_open_for_free_user_with_two_free_actions_per_feature(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281111111111',
            'plan_status' => PlanStatus::Free,
            'free_calc_used' => 0,
            'free_hpp_used' => 0,
            'free_sales_used' => 0,
            'free_cashflow_used' => 0,
        ]);
        $profile = BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Warung Uji', 'is_default' => true]);
        $product = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Es Kopi',
            'category' => 'Minuman',
            'offline_price_idr' => 12000,
            'cached_hpp_idr' => 6500,
        ]);

        // Semua 4 menu terbuka penuh untuk user gratis
        $this->actingAs($user)->get('/app/hitung-cepat')->assertOk();
        $this->actingAs($user)->get('/app/produk')->assertOk();
        $this->actingAs($user)->get("/app/produk/{$product->id}/hpp")->assertOk();
        $this->actingAs($user)->get('/app/penjualan')->assertOk();
        $this->actingAs($user)->get('/app/arus-kas')->assertOk();

        // 1) Menu 1 Hitung Cepat: 3x sukses, ke-4 paywall
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'shopeefood'])->assertRedirect();
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'grabfood'])->assertRedirect();
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'maxim'])->assertRedirect();
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'gofood'])
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=calculator');

        // 2) Menu 2 Rincian HPP: 3x simpan sukses, ke-4 paywall
        $hppPayload = ['items' => [['group_type' => 'bahan_baku', 'item_name' => 'Kopi', 'cost_idr' => 5000]]];
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)->assertRedirect();
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)->assertRedirect();
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)->assertRedirect();
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=hpp');

        // 3) Menu 3 Penjualan & Refund: 3x catat sukses, ke-4 paywall
        $this->actingAs($user)->post('/app/penjualan/terjual', ['sale_date' => today()->toDateString(), 'product_id' => $product->id, 'qty' => 2])->assertRedirect();
        $this->actingAs($user)->post('/app/penjualan/refund', ['sale_date' => today()->toDateString(), 'item_note' => 'Es Kopi', 'customer_name' => 'Ani', 'order_number' => '#1', 'manual_refund_idr' => 12000])->assertRedirect();
        $this->actingAs($user)->post('/app/penjualan/terjual', ['sale_date' => today()->toDateString(), 'product_id' => $product->id, 'qty' => 1])->assertRedirect();
        $this->actingAs($user)->post('/app/penjualan/terjual', ['sale_date' => today()->toDateString(), 'product_id' => $product->id, 'qty' => 1])
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=sales');

        // 4) Menu 4 Arus Kas: 3x entri sukses, ke-4 paywall
        $entryPayload = ['cash_date' => today()->toDateString(), 'entry_type' => 'keluar', 'expense_category' => 'operational', 'description' => 'Es Batu', 'qty' => 1, 'unit_choice' => 'Pack', 'amount_idr' => 5000];
        $this->actingAs($user)->post('/app/arus-kas/entri', $entryPayload)->assertRedirect();
        $this->actingAs($user)->post('/app/arus-kas/entri', $entryPayload)->assertRedirect();
        $this->actingAs($user)->post('/app/arus-kas/entri', $entryPayload)->assertRedirect();
        $this->actingAs($user)->post('/app/arus-kas/entri', $entryPayload)
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=cashflow');
    }

    public function test_cashflow_separates_cogs_purchase_from_profit_and_carries_over_opening_balance(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6282222222222',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(20),
        ]);
        $profile = BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Warung Kas', 'is_default' => true]);
        $product = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Ayam Geprek',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 14000,
        ]);

        $yesterday = now()->subDay()->toDateString();
        $today = now()->toDateString();

        // Set Saldo Awal kemarin Rp 500.000
        $this->actingAs($user)->post('/app/arus-kas/saldo-awal', [
            'cash_date' => $yesterday,
            'opening_balance_idr' => 500000,
        ])->assertRedirect();

        // Terjual 25 porsi kemarin (Omzet 500rb, HPP terpakai 350rb)
        $this->actingAs($user)->post('/app/penjualan/terjual', [
            'sale_date' => $yesterday,
            'product_id' => $product->id,
            'qty' => 25,
        ]);

        // Belanja bahan baku Rp 50.000 (cogs_purchase -> tidak memotong Laba Menu 3)
        $this->actingAs($user)->post('/app/arus-kas/entri', [
            'cash_date' => $yesterday,
            'entry_type' => 'keluar',
            'expense_category' => 'cogs_purchase',
            'description' => 'Belanja Ayam',
            'qty' => 2,
            'unit_choice' => 'Kg',
            'amount_idr' => 50000,
        ]);

        // Belanja operasional Gas LPG Rp 25.000 (operational -> memotong Laba & Kas, disertai platform_code)
        $this->actingAs($user)->post('/app/arus-kas/entri', [
            'cash_date' => $yesterday,
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'shopeefood',
            'description' => 'Gas LPG 3kg',
            'qty' => 1,
            'unit_choice' => 'Tabung',
            'amount_idr' => 25000,
        ]);

        // Tambahan Uang Masuk dari pencairan GrabFood
        $this->actingAs($user)->post('/app/arus-kas/entri', [
            'cash_date' => $yesterday,
            'entry_type' => 'masuk',
            'platform_code' => 'grabfood',
            'description' => 'Pencairan Promo GrabFood',
            'qty' => 1,
            'unit_choice' => 'Pack',
            'amount_idr' => 30000,
        ]);

        // Refund Rp 20.000
        $this->actingAs($user)->post('/app/penjualan/refund', [
            'sale_date' => $yesterday,
            'item_note' => 'Ayam Geprek (1 porsi)',
            'customer_name' => 'Budi',
            'order_number' => '#ORD-01',
            'manual_refund_idr' => 20000,
        ]);

        $ledger = app(\App\Services\Ledger\DailyLedgerService::class);
        $sumYesterday = $ledger->summaryForDate($profile, now()->subDay());

        // Estimasi Pendapatan Bersih Harian Menu 3 = 500.000 - 350.000 - 20.000 = 130.000 (Arus Kas tidak memotong Penjualan)
        $this->assertSame(130000, $sumYesterday['pendapatan_bersih_usaha']);
        // Saldo Kas Akhir = 500.000 + (500.000 + 30.000) - (50.000 + 25.000 + 20.000) = 935.000
        $this->assertSame(935000, $sumYesterday['saldo_kas_akhir']);

        // Verifikasi platform tersimpan, UI hijau/merah, tombol Ubah/Hapus hitam, dan layout boxed desktop Pesanvo
        $this->actingAs($user)->get("/app/arus-kas?date={$yesterday}")
            ->assertOk()
            ->assertSee('ShopeeFood')
            ->assertSee('GrabFood')
            ->assertSee('bg-[#F0FDF4]', false)
            ->assertSee('text-[#16A34A]', false)
            ->assertSee('bg-[#FEF2F2]', false)
            ->assertSee('text-[#DC2626]', false)
            ->assertSee('text-[#18181B]', false)
            ->assertSee('panel-sidebar', false)
            ->assertSee('konten-utama', false);

        // Update entri kas juga menyimpan platform_code baru
        $gasEntry = \App\Models\CashflowEntry::query()->where('description', 'Gas LPG 3kg')->firstOrFail();
        $this->actingAs($user)->put("/app/arus-kas/entri/{$gasEntry->id}", [
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'gofood',
            'description' => 'Gas LPG 3kg',
            'qty' => 1,
            'unit_name' => 'Tabung',
            'amount_idr' => 25000,
        ])->assertRedirect();
        $this->assertSame('gofood', $gasEntry->fresh()->platform_code);

        // Hari ini Saldo Awal otomatis carry-over 935.000
        $sumToday = $ledger->summaryForDate($profile, now());
        $this->assertSame(935000, $sumToday['opening_balance_idr']);
    }

    public function test_qris_settlement_is_idempotent_and_unlocks_multiple_business_profiles(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6283333333333',
            'plan_status' => PlanStatus::Free,
        ]);
        BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Cabang 1', 'is_default' => true]);
        BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Cabang 2', 'is_default' => false]);

        $admin = Admin::query()->create([
            'name' => 'Admin Test',
            'email' => 'admin@test.local',
            'password' => 'secret123',
        ]);

        $billing = app(SubscriptionBillingService::class);
        $sub = $billing->createQrisInvoice($user);

        $billing->markAsPaid($sub, $admin, 'Mutasi 12.000 OK');
        $firstExpiry = $user->fresh()->pro_expires_at->copy();

        // Panggilan kedua harus idempotent (tidak menambah +30 hari lagi)
        $billing->markAsPaid($sub, $admin, 'Duplikat callback');
        $secondExpiry = $user->fresh()->pro_expires_at;

        $this->assertTrue($user->fresh()->isProActive());
        $this->assertEquals($firstExpiry->timestamp, $secondExpiry->timestamp);
        $this->assertSame('paid', $sub->fresh()->status->value);
    }

    public function test_wa_registration_lock_blocks_only_new_numbers(): void
    {
        User::query()->create(['whatsapp_number' => '6284444444444', 'plan_status' => PlanStatus::Free]);
        AppSetting::setValue('new_wa_registration_locked', true);

        // Nomor baru ditolak saat kunci aktif
        $this->post('/masuk', ['whatsapp_number' => '085555555555'])
            ->assertSessionHasErrors('whatsapp_number');

        // Nomor lama tetap langsung masuk
        $this->post('/masuk', ['whatsapp_number' => '084444444444'])
            ->assertRedirect('/app/hitung-cepat');
    }

    public function test_idor_isolation_admin_impersonation_and_uupdp_deletion_flow(): void
    {
        $userA = User::query()->create(['whatsapp_number' => '6286666666666', 'plan_status' => PlanStatus::Pro, 'pro_expires_at' => now()->addDays(10)]);
        $profA = BusinessProfile::query()->create(['user_id' => $userA->id, 'business_name_optional' => 'Usaha A', 'is_default' => true]);
        $prodA = Product::query()->create(['business_profile_id' => $profA->id, 'name' => 'Rahasia A', 'category' => 'Makanan', 'offline_price_idr' => 15000]);

        $userB = User::query()->create(['whatsapp_number' => '6287777777777', 'plan_status' => PlanStatus::Pro, 'pro_expires_at' => now()->addDays(10)]);
        BusinessProfile::query()->create(['user_id' => $userB->id, 'business_name_optional' => 'Usaha B', 'is_default' => true]);

        // User B tidak boleh edit/hapus produk User A
        $this->actingAs($userB)->delete("/app/produk/{$prodA->id}")->assertForbidden();
        $this->flushSession();

        // User A ajukan penghapusan data via /bantuan -> Admin proses
        $this->post('/bantuan/hapus-data', [
            'whatsapp_number' => '086666666666',
            'requester_name' => 'Pemilik A',
            'reason' => 'Tutup permanen sesuai hak UU PDP.',
            'confirm_permanent' => '1',
        ])->assertRedirect('/bantuan');

        $delReq = DataDeletionRequest::query()->firstOrFail();
        $admin = Admin::query()->create(['name' => 'Super', 'email' => 'super@test.local', 'password' => 'secret123']);

        $this->actingAs($admin, 'admin')->post("/admin/sistem/pdp/{$delReq->id}/proses", [
            'action' => 'approve',
            'admin_note' => 'Terverifikasi UU PDP',
        ])->assertRedirect();

        $this->assertNotNull($userA->fresh()->anonymized_at);
        $this->assertDatabaseHas('admin_audit_logs', ['action_code' => 'PROCESS_PDP_DELETE']);
    }

    public function test_all_merchant_pro_and_admin_pages_render_without_errors(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6289999999999',
            'full_name_optional' => 'Bu Sari',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(30),
        ]);
        $profile = BusinessProfile::query()->create(['user_id' => $user->id, 'business_name_optional' => 'Warung Bu Sari', 'is_default' => true]);
        $product = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Ayam Geprek',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 14000,
        ]);

        // All merchant screens
        $this->actingAs($user)->get('/app/hitung-cepat')->assertOk();
        $this->actingAs($user)->get('/app/produk')->assertOk();
        $this->actingAs($user)->get("/app/produk/{$product->id}/hpp")->assertOk();
        $this->actingAs($user)->get('/app/penjualan')->assertOk();
        $this->actingAs($user)->get('/app/penjualan/catat')->assertOk();
        $this->actingAs($user)->get('/app/arus-kas')->assertOk();
        $this->actingAs($user)->get('/app/arus-kas/input')->assertOk();
        $this->actingAs($user)->get('/app/arus-kas/rekap/pdf')->assertOk();
        $this->actingAs($user)->get('/app/arus-kas/rekap/csv')->assertOk();
        $this->actingAs($user)->get('/app/langganan/riwayat')->assertOk();
        $this->actingAs($user)->get('/app/profil')->assertOk();

        // Free user Paywall & QRIS checkout screens
        $freeUser = User::query()->create(['whatsapp_number' => '6288888888888', 'plan_status' => PlanStatus::Free]);
        BusinessProfile::query()->create(['user_id' => $freeUser->id, 'business_name_optional' => 'Warung Gratis', 'is_default' => true]);
        $this->flushSession();
        $this->actingAs($freeUser)->get('/app/langganan')->assertOk();
        $this->actingAs($freeUser)->post('/app/langganan/qris')->assertRedirect();

        // Admin panel screens
        $admin = Admin::query()->create(['name' => 'Super Admin', 'email' => 'admin2@test.local', 'password' => 'secret123']);
        $this->flushSession();
        $this->get('/admin/login')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/merchant')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/mesin-harga')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/keuangan')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/sistem')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/sistem/cms')->assertOk();
    }

    public function test_profile_avatar_product_photo_upload_and_real_ecosystem_logos(): void
    {
        Storage::fake('public');

        $user = User::query()->create([
            'whatsapp_number' => '6281212121212',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(15),
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Foto',
            'is_default' => true,
        ]);

        // Upload foto profil
        $this->actingAs($user)->put('/app/profil', [
            'full_name_optional' => 'Bu Sari Foto',
            'business_name_optional' => 'Warung Foto',
            'avatar' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ])->assertRedirect('/app/profil');

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        // Profil menampilkan foto + logo asli Flustra & Pesanvo
        $this->actingAs($user)->get('/app/profil')
            ->assertOk()
            ->assertSee($user->avatarUrl(), false)
            ->assertSee('/images/ecosystems/flustra.jpg', false)
            ->assertSee('/images/ecosystems/pesanvo.png', false);

        // Upload foto produk
        $this->actingAs($user)->post('/app/produk', [
            'name' => 'Ayam Bakar Madu',
            'category' => 'Makanan',
            'offline_price_idr' => 25000,
            'photo' => UploadedFile::fake()->image('ayam.png', 300, 300),
        ])->assertRedirect('/app/produk');

        $product = Product::query()->where('business_profile_id', $profile->id)->firstOrFail();
        $this->assertNotNull($product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);

        $this->actingAs($user)->get('/app/produk')
            ->assertOk()
            ->assertSee($product->photoUrl(), false);
    }

    public function test_custom_menu_category_toggle_active_and_split_calculator(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281313131313',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(15),
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Kedai Menu Baru',
            'is_default' => true,
        ]);

        // Tidak ada template kategori bawaan (wajib tambah kategori dulu dari awal)
        $this->assertSame([], $profile->availableCategories());

        $this->actingAs($user)->get('/app/produk')
            ->assertOk()
            ->assertSee('Tambah Menu')
            ->assertSee('Belum ada kategori menu')
            ->assertDontSee('Camilan');

        // Simpan menu tanpa kategori wajib ditolak
        $this->actingAs($user)->post('/app/produk', [
            'name' => 'Pudding Mangga',
            'category' => '',
            'offline_price_idr' => 15000,
        ])->assertSessionHasErrors('category');

        // Tambah kategori custom -> langsung tersimpan (tanpa Makanan/Minuman otomatis)
        $this->actingAs($user)->postJson('/app/produk/kategori', ['name' => 'Dessert'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'category' => 'Dessert',
                'categories' => ['Dessert'],
            ]);

        // Simpan menu memakai kategori custom
        $this->actingAs($user)->post('/app/produk', [
            'name' => 'Pudding Mangga',
            'category' => 'Dessert',
            'offline_price_idr' => 15000,
        ])->assertRedirect('/app/produk');

        $menu = Product::query()->where('business_profile_id', $profile->id)->firstOrFail();
        $this->assertSame('Dessert', $menu->category);
        $this->assertTrue($menu->is_active);

        // Hitung Cepat memisahkan kolom Pilih Menu dan Harga Menu
        $this->actingAs($user)->get('/app/hitung-cepat')
            ->assertOk()
            ->assertSee('Pilih Menu')
            ->assertSee('Harga Menu')
            ->assertSee('Pudding Mangga')
            ->assertDontSee('Pudding Mangga (Offline Rp');

        // Toggle Off menonaktifkan menu tanpa menghapusnya
        $this->actingAs($user)->patchJson("/app/produk/{$menu->id}/toggle")
            ->assertOk()
            ->assertJson(['ok' => true, 'is_active' => false]);

        $this->assertFalse($menu->fresh()->is_active);
        $this->assertDatabaseHas('products', ['id' => $menu->id, 'deleted_at' => null]);

        // Menu nonaktif disembunyikan dari dropdown Hitung Cepat dan ditolak jika di-submit langsung
        $this->actingAs($user)->get('/app/hitung-cepat')
            ->assertOk()
            ->assertSee('Belum ada menu aktif tersimpan');

        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'shopeefood',
        ])->assertSessionHas('error');

        // Toggle On mengaktifkan menu kembali
        $this->actingAs($user)->patchJson("/app/produk/{$menu->id}/toggle")
            ->assertOk()
            ->assertJson(['ok' => true, 'is_active' => true]);

        $this->actingAs($user)->get('/app/hitung-cepat')
            ->assertOk()
            ->assertSee('Pudding Mangga');

        // ShopeeFood hanya boleh pilih salah satu dalam exclusive_group (misal Paket Standard ATAU Premium+)
        $this->assertSame(0, Campaign::query()->where('is_active', true)->where('code', 'voucher_standar')->count());
        $paketStandard = Campaign::query()->where('code', 'shopee_paket_standard')->firstOrFail();
        $premium = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();
        $ongkir = Campaign::query()->where('code', 'shopee_ongkir')->firstOrFail();

        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$paketStandard->id, $premium->id],
        ])->assertSessionHas('error');

        $this->postJson('/demo/hitung', [
            'product_name' => 'Pudding Mangga',
            'hpp_idr' => 7000,
            'offline_idr' => 15000,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$paketStandard->id, $premium->id],
        ])->assertStatus(422);

        // Salah satu Voucher Eksklusif + Voucher Ongkir tetap valid di ShopeeFood
        $grabOngkir = Campaign::query()->where('code', 'grab_ongkir')->firstOrFail();
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$premium->id, $ongkir->id, $grabOngkir->id],
        ])->assertRedirect();

        // Campaign nonaktif (shopee_ongkir) dan khusus GrabFood otomatis terfilter dan tidak masuk rincian perhitungan ShopeeFood
        $latestCalc = \App\Models\PriceCalculation::query()->latest('id')->firstOrFail();
        $this->assertDatabaseMissing('calculation_campaigns', [
            'calculation_id' => $latestCalc->id,
            'campaign_id' => $ongkir->id,
        ]);
        $this->assertDatabaseMissing('calculation_campaigns', [
            'calculation_id' => $latestCalc->id,
            'campaign_id' => $grabOngkir->id,
        ]);

        // Perhitungan GrabFood valid memakai Diskon Ongkir GrabFood
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'grabfood',
            'campaign_ids' => [$grabOngkir->id],
        ])->assertRedirect();

        $grabCalc = \App\Models\PriceCalculation::query()->latest('id')->firstOrFail();
        $this->assertDatabaseHas('calculation_campaigns', [
            'calculation_id' => $grabCalc->id,
            'campaign_id' => $grabOngkir->id,
            'deduction_idr' => 3000,
        ]);
    }

    public function test_three_column_hpp_units_sales_labels_setting_nav_and_no_bold_classes(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281234567899',
            'plan_status' => 'pro',
            'pro_expires_at' => now()->addMonth(),
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Bakmi Jaya',
            'is_default' => true,
        ]);
        $menu = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Bakmi Ayam',
            'category' => 'Mie',
            'offline_price_idr' => 18000,
        ]);

        // Halaman Tambah Menu memakai baris 1-tap langsung ke Detail Menu tanpa teks Input HPP/Detail maupun pill kategori/Aman di list
        $this->actingAs($user)->get('/app/produk')
            ->assertOk()
            ->assertSee('Estimasi Pendapatan Bersih Hari Ini')
            ->assertSee(route('app.products.show', $menu), false)
            ->assertDontSee('Input HPP')
            ->assertDontSee('>Aman<', false)
            ->assertDontSee('>Boncos<', false);

        // Di halaman Detail Menu, pill kategori & status tetap tampil saat menu diklik, plus toggle switch di samping Hapus Menu
        $this->actingAs($user)->get(route('app.products.show', $menu))
            ->assertOk()
            ->assertSee('Mie')
            ->assertSee('Atur Rincian HPP')
            ->assertSee('role="switch"', false)
            ->assertDontSee('Klik untuk Nonaktifkan');

        // Halaman Rincian HPP pakai label baru, mulai langsung di ml tanpa placeholder Satuan, & bebas kelas bold
        $hppPage = $this->actingAs($user)->get("/app/produk/{$menu->id}/hpp");
        $hppPage->assertOk()
            ->assertSee('1. Rincian Bahan per Porsi')
            ->assertSee('2. Kemasan &amp; Bungkus', false)
            ->assertSee('Rekap Modal HPP Semua Menu (Tanpa Platform)')
            ->assertSee('Tempel dari Catatan')
            ->assertDontSee('>Satuan</option>', false)
            ->assertDontSee('font-bold')
            ->assertDontSee('font-extrabold')
            ->assertDontSee('font-semibold');

        // Simpan HPP dengan takaran + satuan serta baris kosong starter
        $this->actingAs($user)->put("/app/produk/{$menu->id}/hpp", [
            'items' => [
                ['group_type' => 'bahan_baku', 'item_name' => 'Minyak ayam', 'qty_amount' => '15', 'unit_name' => 'ml', 'cost_idr' => 600],
                ['group_type' => 'bahan_baku', 'item_name' => 'Mie basah mentah', 'qty_amount' => '120', 'unit_name' => 'gr', 'cost_idr' => 2500],
                ['group_type' => 'bahan_baku', 'item_name' => '', 'qty_amount' => '', 'unit_name' => '', 'cost_idr' => 0],
                ['group_type' => 'kemasan', 'item_name' => 'Box ivory UK M', 'qty_amount' => '1', 'unit_name' => 'pcs', 'cost_idr' => 814],
                ['group_type' => 'kemasan', 'item_name' => '', 'qty_amount' => '', 'unit_name' => '', 'cost_idr' => 0],
            ],
        ])->assertRedirect(route('app.products.show', $menu));

        $this->assertSame(3914, $menu->fresh()->cached_hpp_idr);
        $this->assertDatabaseHas('product_hpp_items', [
            'product_id' => $menu->id,
            'item_name' => 'Minyak ayam',
            'unit_name' => 'ml',
            'cost_idr' => 600,
        ]);

        // Halaman Penjualan: semua KPI pakai kata Estimasi, label Estimasi Pendapatan Bersih Harian, kalender default ter-minimize, bebas kelas bold
        $salesPage = $this->actingAs($user)->get('/app/penjualan');
        $salesPage->assertOk()
            ->assertSee('Estimasi Terjual Hari Ini')
            ->assertSee('Estimasi Omzet Masuk')
            ->assertSee('Estimasi Pendapatan Bersih Harian')
            ->assertDontSee('Estimasi Pendapatan Omzet Harian')
            ->assertSee('Kalender Penjualan')
            ->assertSee('calendarOpen: (window.innerWidth >= 1024)', false)
            ->assertSee('Catatan Omzet Terjual')
            ->assertSee('Menu Direfund')
            ->assertSee('Setting')
            ->assertDontSee('Potongan Operasional (Dari Arus Kas)')
            ->assertDontSee('Belanja bahan masuk kas riil')
            ->assertDontSee('Buka Template Arus Kas Detail')
            ->assertDontSee('Produk Direfund (Card Terpisah)')
            ->assertDontSee('Catatan Produk Terjual (Bersih)')
            ->assertDontSee('font-bold')
            ->assertDontSee('font-extrabold')
            ->assertDontSee('font-semibold');

        $this->actingAs($user)->get('/app/penjualan?cal=1')
            ->assertOk()
            ->assertSee('calendarOpen: true', false);
    }

    public function test_mayar_gateway_invoice_webhook_and_landing_login_button(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Login')
            ->assertDontSee('Masuk via WhatsApp')
            ->assertDontSee('Masuk Pakai WhatsApp');

        config([
            'services.qris.default_gateway' => 'mayar',
            'services.qris.mayar.api_key' => 'test_mayar_jwt_key',
            'services.qris.mayar.webhook_token' => 'test_mayar_webhook_secret',
            'services.qris.mayar.merchant_slug' => '',
            'services.qris.mayar.base_url' => 'https://api.mayar.id/hl/v1',
            'services.qris.mayar.v2_base_url' => 'https://api.mayar.id/hl/v2',
        ]);
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        $user = User::query()->create([
            'whatsapp_number' => '6281234509988',
            'full_name_optional' => 'Warung Test Mayar',
            'plan_status' => 'free',
        ]);
        BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Mayar',
            'is_default' => true,
        ]);

        $sub = null;
        $txCall = 0;

        \Illuminate\Support\Facades\Http::fake([
            'https://api.mayar.id/hl/v2/invoices/create' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-mayar-uuid-001',
                    'transactionId' => 'trx-mayar-uuid-001',
                    'link' => 'https://vexahostcloud.myr.id/invoices/abc123',
                    'paymentDetail' => [
                        'type' => 'QR_CODE',
                        'qr_code' => [
                            'channel_properties' => [
                                'qr_string' => '00020101021226650013CO.XENDIT.TESTQRIS12000',
                                'expires_at' => now()->addMinutes(15)->utc()->toIso8601String(),
                            ],
                        ],
                    ],
                ],
            ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-mayar-uuid-001' => function () use (&$sub, &$txCall) {
                $txCall++;

                if ($txCall === 1) {
                    return \Illuminate\Support\Facades\Http::response([
                        'statusCode' => 200,
                        'messages' => 'success',
                        'data' => [
                            'id' => 'trx-mayar-uuid-001',
                            'status' => 'created',
                            'amount' => 24999,
                            'extraData' => json_encode([
                                'subscription_id' => (string) ($sub?->id ?? ''),
                                'invoice_code' => (string) ($sub?->invoice_code ?? ''),
                            ]),
                        ],
                    ], 200);
                }

                return \Illuminate\Support\Facades\Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'trx-mayar-uuid-001',
                        'status' => 'paid',
                        'amount' => 24999,
                        'extraData' => json_encode([
                            'subscription_id' => (string) ($sub?->id ?? ''),
                            'invoice_code' => (string) ($sub?->invoice_code ?? ''),
                        ]),
                    ],
                ], 200);
            },
        ]);

        // Buat tagihan Mayar V2 Native (QRIS)
        $this->actingAs($user)->post('/app/langganan/qris', [
            'payment_method' => 'qris',
        ])->assertRedirect();

        $sub = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('mayar', $sub->gateway_provider);
        $this->assertSame('qris', $sub->payment_method);
        $this->assertSame('inv-mayar-uuid-001', $sub->gateway_reference);
        $this->assertSame('trx-mayar-uuid-001', $sub->gateway_transaction_id);
        $this->assertSame('https://vexahostcloud.myr.id/invoices/abc123', $sub->qris_payload);
        $this->assertSame('00020101021226650013CO.XENDIT.TESTQRIS12000', $sub->parsedPaymentDetail()['qr_string'] ?? null);

        // Unauthorized webhook wajib 401 (dan path secret salah wajib 404)
        $this->postJson('/webhooks/qris/mayar', ['event' => 'payment.received'])
            ->assertStatus(401);
        $this->postJson('/webhooks/qris/mayar/salah-secret', ['event' => 'payment.received'])
            ->assertStatus(404);

        // Event testing dari dashboard Mayar pakai query ?token= wajib 200 OK
        $this->postJson('/webhooks/qris/mayar?token=test_mayar_webhook_secret', [
            'event' => 'testing',
            'data' => ['id' => 'test-ping'],
        ])->assertOk()->assertJson(['ok' => true]);

        // Event pengingat 29 menit (payment.reminder) dengan data.status=true TIDAK BOLEH melunaskan tagihan
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.reminder',
                'data' => [
                    'id' => 'rem-mayar-001',
                    'paymentLinkId' => 'inv-mayar-uuid-001',
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('pending', $sub->fresh()->status->value);
        $this->assertFalse($user->fresh()->isProActive());

        // Klaim payment.received saat GET /hl/v2/transactions/{id} masih created wajib ditolak agar tidak lunas palsu
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'trx-bogus-001',
                    'transactionId' => 'trx-mayar-uuid-001',
                    'amount' => 24999,
                    'status' => true,
                    'customerEmail' => "merchant-{$user->id}@rinciin.com",
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'verified_paid' => false]);

        $this->assertNotSame('paid', $sub->fresh()->status->value);
        $this->assertFalse($user->fresh()->isProActive());

        // Webhook payment.received asli memakai header x-callback-token diverifikasi via V2 GET /transactions/{id} -> LUNAS
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'wh-mayar-real-001',
                    'transactionId' => 'trx-mayar-uuid-001',
                    'amount' => 24999,
                    'customerEmail' => "merchant-{$user->id}@rinciin.com",
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('paid', $sub->fresh()->status->value);
        $this->assertTrue($user->fresh()->isProActive());

        // Webhook log tidak boleh menyimpan token atau email mentah
        $log = \App\Models\PaymentWebhookLog::query()->where('external_event_id', 'mayar_wh-mayar-real-001_payment.received')->firstOrFail();
        $this->assertSame('completed', $log->status);
        $this->assertArrayNotHasKey('customerEmail', (array) ($log->payload_json['data'] ?? []));

        // Webhook replay setelah event completed wajib idempoten
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'wh-mayar-real-001',
                    'transactionId' => 'trx-mayar-uuid-001',
                    'amount' => 24999,
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'duplicate' => true]);

        // Lease recovery: processing dengan locked_until kedaluwarsa & status failed tetap boleh diklaim ulang
        $expiredLeaseLog = \App\Models\PaymentWebhookLog::query()->create([
            'provider' => 'mayar',
            'external_event_id' => 'mayar_lease_recover_001',
            'signature_valid' => true,
            'status' => 'processing',
            'locked_until' => now()->subMinute(),
            'attempt_count' => 1,
            'payload_json' => ['event' => 'payment.received'],
            'created_at' => now()->subMinutes(6),
        ]);
        $billingService = app(\App\Services\Billing\SubscriptionBillingService::class);
        $this->assertTrue($billingService->claimWebhookLease($expiredLeaseLog));
        $this->assertSame('processing', $expiredLeaseLog->fresh()->status);
        $this->assertSame(2, $expiredLeaseLog->fresh()->attempt_count);

        $failedLog = \App\Models\PaymentWebhookLog::query()->create([
            'provider' => 'mayar',
            'external_event_id' => 'mayar_failed_retry_001',
            'signature_valid' => true,
            'status' => 'failed',
            'last_error' => 'Simulated timeout',
            'attempt_count' => 1,
            'payload_json' => ['event' => 'payment.received'],
            'created_at' => now()->subMinutes(2),
        ]);
        $this->assertTrue($billingService->claimWebhookLease($failedLog));
        $this->assertNull($failedLog->fresh()->last_error);
        $this->assertSame(2, $failedLog->fresh()->attempt_count);
    }

    public function test_mayar_merchant_slug_override_rewrites_old_subdomain_on_create_and_pending_reuse(): void
    {
        config([
            'services.qris.default_gateway' => 'mayar',
            'services.qris.mayar.api_key' => 'test_mayar_jwt_key',
            'services.qris.mayar.merchant_slug' => 'rinciin',
            'services.qris.mayar.base_url' => 'https://api.mayar.id/hl/v1',
            'services.qris.mayar.v2_base_url' => 'https://api.mayar.id/hl/v2',
        ]);
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        \Illuminate\Support\Facades\Http::fake([
            'https://api.mayar.id/hl/v2/invoices/create' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-slug-001',
                    'transactionId' => 'trx-slug-001',
                    'link' => 'https://vexahostcloud.myr.id/invoices/3thqxjaoem',
                ],
            ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-slug-001' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'trx-slug-001',
                    'status' => 'created',
                    'amount' => 24999,
                ],
            ], 200),
            'https://api.mayar.id/hl/v1/invoice/inv-stale-002' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-stale-002',
                    'status' => 'unpaid',
                    'transactions' => [],
                ],
            ], 200),
        ]);

        $user = User::query()->create([
            'whatsapp_number' => '6281234507777',
            'full_name_optional' => 'Warung Slug Baru',
            'plan_status' => 'free',
        ]);
        BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Slug',
            'is_default' => true,
        ]);

        // Tagihan baru (dengan paymentDetail null fallback) wajib memakai rinciin.myr.id meski host API lama
        $this->actingAs($user)->post('/app/langganan/qris', ['payment_method' => 'qris'])->assertRedirect();
        $created = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('https://rinciin.myr.id/invoices/3thqxjaoem', $created->qris_payload);
        $this->assertNull($created->parsedPaymentDetail());

        // Tagihan pending lama di DB dengan URL host lama ikut otomatis diperbaiki saat halaman tagihan dibuka
        $stale = \App\Models\Subscription::query()->create([
            'user_id' => $user->id,
            'invoice_code' => '#QR-261204-STALE',
            'plan_code' => 'pro_monthly',
            'amount_idr' => 1000,
            'duration_days' => 30,
            'payment_method' => 'qris',
            'gateway_provider' => 'mayar',
            'gateway_reference' => 'inv-stale-002',
            'qris_payload' => 'https://vexahostcloud.myr.id/invoices/stalexyz',
            'status' => \App\Enums\SubscriptionStatus::Pending,
            'qris_expires_at' => now()->addMinutes(10),
        ]);

        $this->actingAs($user)
            ->get("/app/langganan/qris/{$stale->id}")
            ->assertOk()
            ->assertSee('https://rinciin.myr.id/invoices/stalexyz', false)
            ->assertDontSee('vexahostcloud.myr.id', false);

        $this->assertSame('https://rinciin.myr.id/invoices/stalexyz', $stale->fresh()->qris_payload);

        // Reuse via POST /app/langganan/qris mempertahankan channel + membersihkan host lama
        $stale->update(['qris_payload' => 'https://vexahostcloud.myr.id/invoices/stalexyz']);
        $this->actingAs($user)->post('/app/langganan/qris', ['payment_method' => 'qris'])->assertRedirect("/app/langganan/qris/{$stale->id}");
        $this->assertSame('https://rinciin.myr.id/invoices/stalexyz', $stale->fresh()->qris_payload);
    }

    public function test_mayar_v2_native_checkout_va_channel_switch_cas_claim_envelope_429_and_reconcile(): void
    {
        config([
            'services.qris.default_gateway' => 'mayar',
            'services.qris.mayar.api_key' => 'test_mayar_jwt_key',
            'services.qris.mayar.webhook_token' => 'test_mayar_webhook_secret',
            'services.qris.mayar.merchant_slug' => 'rinciin',
            'services.qris.mayar.v2_base_url' => 'https://api.mayar.id/hl/v2',
        ]);
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        $user = User::query()->create([
            'whatsapp_number' => '6281234506666',
            'full_name_optional' => 'Warung Native VA',
            'plan_status' => 'free',
        ]);
        BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung VA',
            'is_default' => true,
        ]);

        // Paywall menampilkan 4 channel aktif sesuai tema & bebas class bold
        $this->actingAs($user)
            ->get('/app/langganan')
            ->assertOk()
            ->assertSee('Pilih Metode Pembayaran')
            ->assertSee('QRIS')
            ->assertSee('Bank Transfer Mandiri')
            ->assertSee('Bank Transfer BNI')
            ->assertSee('Bank Transfer BRI')
            ->assertDontSee('font-bold');

        // Channel yang tidak diizinkan server (misal outlet/indomaret) ditolak validasi
        $this->actingAs($user)
            ->post('/app/langganan/qris', ['payment_method' => 'outlet/indomaret'])
            ->assertSessionHasErrors('payment_method');

        // Keamanan XSS URL skema e-wallet berbahaya ditolak parser
        $this->assertNull(\App\Services\Billing\Mayar\MayarPaymentDetailParser::safeActionUrl('javascript:alert(1)'));
        $this->assertSame('dana://pay/123', \App\Services\Billing\Mayar\MayarPaymentDetailParser::safeActionUrl('dana://pay/123'));

        $vaSub = null;
        $vaPaidReady = false;

        \Illuminate\Support\Facades\Http::fake([
            'https://api.mayar.id/hl/v2/invoices/create' => \Illuminate\Support\Facades\Http::sequence()
                ->push([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'inv-qris-native-1',
                        'transactionId' => 'trx-qris-native-1',
                        'link' => 'https://rinciin.myr.id/invoices/qrisnative1',
                        'paymentDetail' => [
                            'type' => 'QR_CODE',
                            'qr_code' => [
                                'channel_properties' => [
                                    'qr_string' => '000201010212NATIVEQR12000',
                                    'expires_at' => now()->addMinutes(20)->utc()->toIso8601String(),
                                ],
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'inv-va-mandiri-1',
                        'transactionId' => 'trx-va-mandiri-1',
                        'link' => 'https://rinciin.myr.id/invoices/vamandiri1',
                        'paymentDetail' => [
                            'type' => 'VIRTUAL_ACCOUNT',
                            'virtual_account' => [
                                'channel_code' => 'MANDIRI',
                                'channel_properties' => [
                                    'customer_name' => 'FLUSTRA',
                                    'virtual_account_number' => '889088620265833236',
                                    'expires_at' => now()->addMinutes(40)->utc()->toIso8601String(),
                                ],
                            ],
                        ],
                    ],
                ], 200)
                ->push([
                    // Envelope V2 mengembalikan 429 walau HTTP 200
                    'statusCode' => 429,
                    'messages' => 'Duplicate request detected. Please wait 1 minute before trying again.',
                ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-qris-native-1' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'trx-qris-native-1',
                    'status' => 'created',
                    'amount' => 24999,
                ],
            ], 200),
            'https://api.mayar.id/hl/v2/transactions/trx-va-mandiri-1' => function () use (&$vaSub, &$vaPaidReady) {
                if (! $vaPaidReady) {
                    return \Illuminate\Support\Facades\Http::response([
                        'statusCode' => 200,
                        'messages' => 'success',
                        'data' => [
                            'id' => 'trx-va-mandiri-1',
                            'status' => 'created',
                            'amount' => 24999,
                        ],
                    ], 200);
                }

                return \Illuminate\Support\Facades\Http::response([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'trx-va-mandiri-1',
                        'status' => 'paid',
                        'amount' => 24999,
                        'extraData' => json_encode([
                            'subscription_id' => (string) ($vaSub?->id ?? ''),
                            'invoice_code' => (string) ($vaSub?->invoice_code ?? ''),
                        ]),
                    ],
                ], 200);
            },
        ]);

        // 1. Buat tagihan QRIS -> render QR canvas native
        $this->actingAs($user)->post('/app/langganan/qris', ['payment_method' => 'qris'])->assertRedirect();
        $qrisSub = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->actingAs($user)->get("/app/langganan/qris/{$qrisSub->id}")
            ->assertOk()
            ->assertSee('qris-canvas', false)
            ->assertSee('Simpan Gambar QRIS');

        // 2. Ganti ke VA Mandiri -> buat invoice VA baru, invoice QRIS lama TETAP pending (tidak dimatikan paksa)
        $this->actingAs($user)->post('/app/langganan/qris', ['payment_method' => 'va/mandiri'])->assertRedirect();
        $vaSub = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertNotSame($qrisSub->id, $vaSub->id);
        $this->assertSame('pending', $qrisSub->fresh()->status->value);
        $this->assertTrue($vaSub->expires_grace_until->greaterThan($vaSub->qris_expires_at));

        // Render nomor VA Mandiri native langsung di UI Rinciin
        $this->actingAs($user)->get("/app/langganan/qris/{$vaSub->id}")
            ->assertOk()
            ->assertSee('889088620265833236')
            ->assertSee('FLUSTRA')
            ->assertSee('Salin VA');

        // Poll kedua langsung setelah render WAJIB ter-throttle oleh CAS last_checked_at
        $this->actingAs($user)->getJson("/app/langganan/qris/{$vaSub->id}/status")
            ->assertOk()
            ->assertJson(['throttled' => true, 'is_paid' => false]);

        // 3. Envelope 429 pada channel baru (va/bri) ditangani sebagai penolakan & bukti failed row tersimpan tanpa bocor di history
        $this->actingAs($user)->post('/app/langganan/qris', ['payment_method' => 'va/bri'])
            ->assertRedirect('/app/langganan')
            ->assertSessionHas('error');
        $this->assertDatabaseHas('subscriptions', [
            'user_id' => $user->id,
            'payment_method' => 'va/bri',
            'status' => 'failed',
        ]);
        $this->actingAs($user)->get('/app/langganan/riwayat')
            ->assertOk()
            ->assertDontSee('BRI VA');

        // 4. Cron rekonsiliasi melunaskan VA Mandiri setelah gap lewat (bahkan jika melewati qris_expires_at tapi masih dalam grace)
        $vaSub->update(['last_checked_at' => now()->subMinutes(2)]);
        $vaPaidReady = true;

        $this->artisan('rinciin:subscriptions:reconcile')->assertSuccessful();
        $this->assertSame('paid', $vaSub->fresh()->status->value);
        $this->assertTrue($user->fresh()->isProActive());
    }

    public function test_mobile_ui_calendar_header_dropdown_bank_logos_business_detail_and_auto_refund(): void
    {
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        $freeUser = User::query()->create([
            'whatsapp_number' => '6281399001122',
            'full_name_optional' => 'Pemilik Uji Revisi',
            'plan_status' => PlanStatus::Free,
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $freeUser->id,
            'business_name_optional' => 'Bakmi Uji',
            'is_default' => true,
        ]);
        $menu = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Bakmi Ayam Komplit',
            'category' => 'Bakmi',
            'offline_price_idr' => 24000,
            'cached_hpp_idr' => 11000,
            'is_active' => true,
        ]);
        $platform = Platform::query()->firstOrFail();
        \App\Models\PriceCalculation::query()->create([
            'business_profile_id' => $profile->id,
            'product_id' => $menu->id,
            'platform_id' => $platform->id,
            'product_name_snapshot' => $menu->name,
            'offline_price_snapshot_idr' => 24000,
            'hpp_snapshot_idr' => 11000,
            'recommended_price_idr' => 31500,
            'platform_cut_idr' => 6300,
            'campaign_cut_idr' => 0,
            'net_payout_idr' => 25200,
            'net_profit_idr' => 14200,
            'is_loss_alert' => false,
            'is_demo' => false,
        ]);

        // 1. Mobile Hitung Cepat menampilkan Riwayat Hitungan Terakhir meskipun calc_id belum dibuka + header dropdown sisa paket gratis + bottom nav lebih besar & naik
        $this->actingAs($freeUser)->get('/app/hitung-cepat')
            ->assertOk()
            ->assertSee('id="riwayat-hitungan"', false)
            ->assertSee('Riwayat Hitungan Terakhir')
            ->assertSee('Bakmi Ayam Komplit')
            ->assertSee('Sisa Paket Gratis')
            ->assertSee('Setting')
            ->assertSee('bottom-8', false)
            ->assertSee('h-[80px]', false);

        // 2. Paywall pakai logo bank real dari public/images/banks/
        $this->actingAs($freeUser)->get('/app/langganan')
            ->assertOk()
            ->assertSee('/images/banks/mandiri.png', false)
            ->assertSee('/images/banks/bni.png', false)
            ->assertSee('/images/banks/bri.png', false);

        // 3. Upgrade user menjadi Pro & cek header dropdown menampilkan Sisa masa aktif
        $freeUser->update([
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(25),
        ]);
        $this->actingAs($freeUser)->get('/app/hitung-cepat')
            ->assertOk()
            ->assertSee('Paket Pro Max')
            ->assertSee('hari aktif');

        // 4. Tambah & ubah profil usaha dengan detail lengkap (selain nama tetap opsional)
        $this->actingAs($freeUser)->get('/app/profil/usaha/tambah')
            ->assertOk()
            ->assertSee('Jenis Usaha (Opsional)')
            ->assertSee('Alamat Lengkap Outlet (Opsional)');

        $this->actingAs($freeUser)->post('/app/profil/usaha', [
            'business_name_optional' => 'Bakmi Uji Cabang Tebet',
            'category_optional' => 'Bakmi & Mie',
            'phone_optional' => '081234567899',
            'city_optional' => 'Jakarta Selatan',
            'address_optional' => 'Jl. Tebet Barat Dalam No. 9',
            'notes_optional' => 'Buka 09.00 - 21.00',
        ])->assertRedirect('/app/profil');

        $newBiz = BusinessProfile::query()->where('business_name_optional', 'Bakmi Uji Cabang Tebet')->firstOrFail();
        $this->assertSame('Bakmi & Mie', $newBiz->category_optional);
        $this->assertSame('Jakarta Selatan', $newBiz->city_optional);

        // Opsional dikosongkan saat buat usaha tetap valid
        $this->actingAs($freeUser)->post('/app/profil/usaha', [
            'business_name_optional' => 'Bakmi Uji Minimal',
        ])->assertRedirect('/app/profil');

        // Switch balik ke $profile yang punya $menu
        $this->actingAs($freeUser)->post("/app/profil/usaha/{$profile->id}/pilih")->assertRedirect();

        // 5. Menu Direfund wajib pilih otomatis product_id (nama menu otomatis terbentuk), & Penjualan punya kalender mobile + row 1-tap tanpa bagian operasional/tambah duplikat
        $today = today()->toDateString();
        $this->actingAs($freeUser)->post('/app/penjualan/terjual', [
            'sale_date' => $today,
            'product_id' => $menu->id,
            'qty' => 2,
        ])->assertRedirect();

        $this->actingAs($freeUser)->post('/app/penjualan/refund', [
            'sale_date' => $today,
            'product_id' => $menu->id,
            'qty' => 2,
            'customer_name' => 'Rina',
            'order_number' => '#ORD-AUTO-99',
            'manual_refund_idr' => 48000,
        ])->assertRedirect();

        $refund = \App\Models\DailyRefund::query()->where('order_number', '#ORD-AUTO-99')->firstOrFail();
        $this->assertSame($menu->id, $refund->product_id);
        $this->assertSame('Bakmi Ayam Komplit (2 porsi)', $refund->item_note);

        $sale = \App\Models\DailySale::query()->where('business_profile_id', $profile->id)->firstOrFail();

        $salesIndex = $this->actingAs($freeUser)->get("/app/penjualan?date={$today}");
        $salesIndex->assertOk()
            ->assertSee(now()->translatedFormat('F Y'))
            ->assertSee(route('app.sales.edit', $sale), false)
            ->assertSee(route('app.refunds.edit', $refund), false)
            ->assertDontSee('Potongan Operasional (Dari Arus Kas)')
            ->assertDontSee('Buka Template Arus Kas Detail')
            ->assertDontSee('>Otomatis</', false) // sanity check clean text
            ->assertDontSee('>Input Manual<', false);

        $this->actingAs($freeUser)->get('/app/penjualan/catat')
            ->assertOk()
            ->assertSee('Otomatis dari Menu')
            ->assertSee('[product_id]', false)
            ->assertSee('incrementRefundProduct');
    }

    public function test_clean_titles_no_placeholders_cashflow_range_monochrome_rekap_and_swal_hooks(): void
    {
        // Guest login page bersih dari strip & placeholder
        $guestLogin = $this->get('/masuk')->assertOk();
        if (preg_match('/<title>(.*?)<\/title>/si', $guestLogin->getContent(), $lm)) {
            $this->assertStringNotContainsString(' - ', $lm[1]);
        }
        $this->assertStringNotContainsString('placeholder="', $guestLogin->getContent());

        $user = User::query()->create([
            'whatsapp_number' => '628127770001',
            'full_name_optional' => 'Owner Monokrom',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(20),
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Kedai Monokrom',
            'category_optional' => 'Kopi & Roti',
            'city_optional' => 'Bandung',
            'address_optional' => 'Jl. Braga No. 8',
            'is_default' => true,
        ]);
        $user->update(['active_business_profile_id' => $profile->id]);

        $day1 = now()->subDays(2)->toDateString();
        $day2 = now()->toDateString();

        $this->actingAs($user)->post('/app/arus-kas/saldo-awal', [
            'cash_date' => $day1,
            'opening_balance_idr' => 250000,
        ])->assertRedirect();

        $inEntry = \App\Models\CashflowEntry::query()->create([
            'business_profile_id' => $profile->id,
            'cash_date' => $day1,
            'entry_type' => \App\Enums\CashflowEntryType::Masuk,
            'expense_category' => \App\Enums\CashflowExpenseCategory::OtherIncome,
            'platform_code' => 'offline',
            'description' => 'Setoran Modal Tambahan',
            'qty' => 1,
            'unit_name' => 'Paket',
            'amount_idr' => 150000,
        ]);

        \App\Models\CashflowEntry::query()->create([
            'business_profile_id' => $profile->id,
            'cash_date' => $day2,
            'entry_type' => \App\Enums\CashflowEntryType::Keluar,
            'expense_category' => \App\Enums\CashflowExpenseCategory::Operational,
            'platform_code' => 'offline',
            'description' => 'Beli Gas Elpiji 3kg',
            'qty' => 2,
            'unit_name' => 'Tabung',
            'amount_idr' => 44000,
        ]);

        // 1. Judul halaman bebas strip & input bebas placeholder
        foreach (['/', '/app/hitung-cepat', '/app/produk', '/app/penjualan', '/app/arus-kas', '/app/profil', '/docs', '/status'] as $path) {
            $resp = $this->actingAs($user)->get($path)->assertOk();
            if (preg_match('/<title>(.*?)<\/title>/si', $resp->getContent(), $m)) {
                $this->assertStringNotContainsString(' - ', $m[1], "Title pada {$path} tidak boleh ada strip");
                $this->assertStringNotContainsString('—', $m[1]);
                $this->assertStringNotContainsString(' | ', $m[1]);
            }
            $this->assertStringNotContainsString('placeholder="', $resp->getContent(), "Placeholder masih muncul pada {$path}");
        }

        // 2. Arus kas rentang tanggal + top Rekap dropdown + zero bottom CSV/PDF buttons
        $rangeRes = $this->actingAs($user)->get(route('app.cashflow.index', [
            'start_date' => $day1,
            'end_date' => $day2,
        ]));

        $rangeRes->assertOk()
            ->assertSee('name="start_date"', false)
            ->assertSee('name="end_date"', false)
            ->assertSee('name="cash_date"', false)
            ->assertSee('>Rekap<', false)
            ->assertSee(route('app.cashflow.export.pdf', ['start_date' => $day1, 'end_date' => $day2]))
            ->assertSee(route('app.cashflow.export.csv', ['start_date' => $day1, 'end_date' => $day2]))
            ->assertDontSee('Unduh Rekap Harian (PDF)')
            ->assertDontSee('Unduh Tabel (CSV)')
            ->assertDontSee('Info Modal HPP Terpakai')
            ->assertSee('Saldo Kas Akhir')
            ->assertSee('Masuk:')
            ->assertSee('Keluar:')
            ->assertDontSee('Bersih:')
            ->assertDontSee('Total Pemasukan')
            ->assertDontSee('Total Pengeluaran')
            ->assertSee('Setoran Modal Tambahan')
            ->assertSee('Beli Gas Elpiji 3kg')
            ->assertSee('Rp 150.000')
            ->assertSee('Rp 44.000');

        // 3. Rekap PDF range + verifikasi view monokrom + logo Rinciin + hijau/merah
        $pdfResp = $this->actingAs($user)->get(route('app.cashflow.export.pdf', [
            'start_date' => $day1,
            'end_date' => $day2,
        ]))->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfResp->getContent());

        // 4. Rekap CSV range terstruktur sesuai periode input (murni Pemasukan & Pengeluaran tanpa Total/HPP/Pendapatan)
        $csvResp = $this->actingAs($user)->get(route('app.cashflow.export.csv', [
            'start_date' => $day1,
            'end_date' => $day2,
        ]))->assertOk();
        $csvText = $csvResp->streamedContent();
        $this->assertStringContainsString('RINCIIN REKAP ARUS KAS', $csvText);
        $this->assertStringContainsString('Setoran Modal Tambahan', $csvText);
        $this->assertStringContainsString('Beli Gas Elpiji 3kg', $csvText);
        $this->assertStringContainsString('150000', $csvText);
        $this->assertStringContainsString('44000', $csvText);
        $this->assertStringNotContainsString('TOTAL PERIODE', $csvText);
        $this->assertStringNotContainsString('Modal HPP Terpakai', $csvText);

        // 5. SweetAlert2 confirmation hooks di Edit & Delete tanpa raw confirm( / fixed inset-0
        $this->actingAs($user)->get(route('app.cashflow.entry.edit', $inEntry))
            ->assertOk()
            ->assertSee('data-swal-confirm="edit"', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.cashflow.entry.delete', $inEntry))
            ->assertOk()
            ->assertSee('data-swal-confirm="delete"', false)
            ->assertDontSee('confirm(', false)
            ->assertDontSee('fixed inset-0', false);
    }

    public function test_appearance_mode_four_themes_default_and_landing_isolation(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281277001122',
            'full_name_optional' => 'Owner Tema Rinciin',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(20),
        ]);
        BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Kedai Tema Rinciin',
            'is_default' => true,
        ]);

        // 1. Default user wajib Light Mode + ShopeeFood Orange & tanpa OS prefers-color-scheme auto-dark
        $calcDefault = $this->actingAs($user)->get(route('app.calculator.index'));
        $calcDefault->assertOk()
            ->assertSee('data-rinciin-mode="light"', false)
            ->assertSee('data-rinciin-theme="shopeefood"', false)
            ->assertDontSee('prefers-color-scheme', false);

        // 2. Halaman Setting menampilkan 2 kolom Mode + 4 pilihan tema di bawahnya
        $profilePage = $this->actingAs($user)->get(route('app.profile.edit'));
        $profilePage->assertOk()
            ->assertSee('Tampilan &amp; Tema', false)
            ->assertSee('Light Mode')
            ->assertSee('Dark Mode')
            ->assertSee('ShopeeFood')
            ->assertSee('GoFood')
            ->assertSee('GrabFood')
            ->assertSee('Maxim Food')
            ->assertSee('data-appearance-mode="light"', false)
            ->assertSee('data-appearance-mode="dark"', false)
            ->assertSee('data-theme-choice="shopeefood"', false)
            ->assertSee('data-theme-choice="gofood"', false)
            ->assertSee('data-theme-choice="grabfood"', false)
            ->assertSee('data-theme-choice="maximfood"', false)
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);

        // 3. Validasi input invalid ditolak (422)
        $this->actingAs($user)->putJson(route('app.profile.appearance.update'), [
            'appearance_mode' => 'midnight-blue',
            'theme_color' => 'shopeefood',
        ])->assertStatus(422);

        $this->actingAs($user)->putJson(route('app.profile.appearance.update'), [
            'appearance_mode' => 'dark',
            'theme_color' => 'unknown-platform',
        ])->assertStatus(422);

        // 4. Simpan ke Dark Mode & uji tiap tema (GoFood Merah, GrabFood Hijau, Maxim Kuning)
        foreach (['gofood', 'grabfood', 'maximfood', 'shopeefood'] as $themeKey) {
            $resp = $this->actingAs($user)->putJson(route('app.profile.appearance.update'), [
                'appearance_mode' => 'dark',
                'theme_color' => $themeKey,
            ]);

            $resp->assertOk()->assertJson([
                'ok' => true,
                'appearance_mode' => 'dark',
                'theme_color' => $themeKey,
            ]);

            $user->refresh();
            $this->assertSame('dark', $user->appearance_mode);
            $this->assertSame($themeKey, $user->theme_color);

            $this->actingAs($user)->get(route('app.calculator.index'))
                ->assertOk()
                ->assertSee('data-rinciin-mode="dark"', false)
                ->assertSee('data-rinciin-theme="'.$themeKey.'"', false);
        }

        // 5. Set ke Dark + Maxim Food lalu pastikan Landing Page (/) tetap Light + Orange default (tidak ikut tema app)
        $this->actingAs($user)->putJson(route('app.profile.appearance.update'), [
            'appearance_mode' => 'dark',
            'theme_color' => 'maximfood',
        ])->assertOk();

        $this->actingAs($user)->get(route('landing'))
            ->assertOk()
            ->assertDontSee('data-rinciin-mode="dark"', false)
            ->assertDontSee('data-rinciin-theme="maximfood"', false);
    }

    public function test_optional_security_pin_password_otp_admin_wa_config_and_single_phone_uniqueness(): void
    {
        config([
            'services.vexahost_wa.base_url' => 'https://wa.vexahostcloud.my.id',
            'services.vexahost_wa.api_key' => null,
            'services.vexahost_wa.sender_label' => '+62 819-9864-0246',
            'services.vexahost_wa.timeout' => 10,
        ]);

        // 1. Normalisasi nomor WA memetakan semua format ke 1 nomor kanonik tanpa duplikat
        $otpService = app(WhatsAppOtpService::class);
        $this->assertSame('6281355667788', $otpService->normalizePhone('081355667788'));
        $this->assertSame('6281355667788', $otpService->normalizePhone('+62 0813-5566-7788'));
        $this->assertSame('6281355667788', $otpService->normalizePhone('6281355667788'));
        $this->assertSame('6281355667788', $otpService->normalizePhone('81355667788'));

        $gateway = app(VexaHostWhatsAppGateway::class);
        $this->assertFalse($gateway->isConfigured());

        // 2. User baru langsung masuk tanpa kunci tambahan (security_mode = none)
        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '081355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_verification' => false,
                'method' => 'none',
                'needs_acquisition_source' => true,
            ]);

        $this->post(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'acquisition_source' => 'instagram',
        ])
            ->assertRedirect('/app/hitung-cepat');

        $user = User::query()->where('whatsapp_number', '6281355667788')->firstOrFail();
        $userId = $user->id;
        $this->assertSame('none', $user->security_mode);
        $this->assertSame('instagram', $user->acquisition_source);

        // User lama yang sudah mengisi sumber kenal tidak diminta mengisi ulang
        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '081355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'needs_acquisition_source' => false,
            ]);

        // 3. Meski pendaftaran baru dikunci admin, login ulang dengan format nomor beda (+62 0813-5566-7788) tetap pakai user yang sama & tidak dobel
        AppSetting::setValue('wa_registration_locked', '1');
        $this->post(route('logout'))->assertRedirect();

        $this->post(route('auth.login.direct'), ['whatsapp_number' => '+62 0813-5566-7788'])
            ->assertRedirect('/app/hitung-cepat');
        $this->assertSame(1, User::query()->where('whatsapp_number', '6281355667788')->count());
        $this->assertSame($userId, auth()->id());

        // 4. Saat WA Gateway API Key belum diatur di Admin, OTP WA nonaktif dan ditolak jika dipaksa, sementara PIN & Password tersedia
        $profilePage = $this->actingAs($user)->get(route('app.profile.edit'));
        $profilePage->assertOk()
            ->assertSee('Keamanan Akun (Opsional)')
            ->assertSee('Butuh API Key WA di Admin')
            ->assertDontSee('Langsung Masuk')
            ->assertDontSee('Tanpa kunci tambahan')
            ->assertDontSee('Tanpa Kunci')
            ->assertDontSee('Matikan Pengamanan Akun')
            ->assertDontSee('aria-label="Kembali"', false)
            ->assertDontSee('placeholder=', false)
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);
        $this->assertSame(1, substr_count($profilePage->getContent(), 'Keamanan Akun (Opsional)'));

        $this->actingAs($user)->get(route('app.profile.detail'))
            ->assertOk()
            ->assertSee('aria-label="Kembali"', false);

        // User Free (maks. 1 toko) diarahkan ke paywall saat coba tambah toko ke-2
        $this->actingAs($user)->get(route('app.profile.businesses.create'))
            ->assertRedirect(route('app.billing.paywall', ['reason' => 'store_limit', 'tier' => 'pro_plus']));

        $this->actingAs($user)->put(route('app.profile.security.update'), [
            'security_mode' => 'otp',
        ])->assertSessionHasErrors('security_mode');

        // 5. Aktifkan PIN 6 digit & verifikasi 2-langkah login PIN
        $this->actingAs($user)->put(route('app.profile.security.update'), [
            'security_mode' => 'pin',
            'pin' => '246810',
            'pin_confirmation' => '246810',
        ])->assertRedirect(route('app.profile.edit'))
            ->assertSessionHas('success');

        $this->actingAs($user)->get(route('app.profile.edit'))
            ->assertOk()
            ->assertSee('Matikan Pengamanan Akun');

        $user->refresh();
        $this->assertSame('pin', $user->security_mode);
        $this->assertTrue($user->hasPin());

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();

        $loginHtml = $this->get(route('login'))
            ->assertOk()
            ->assertDontSee('placeholder=', false)
            ->assertDontSee('Masuk ke workspace Rinciin pakai nomor WhatsApp Anda.')
            ->assertSee("x-show=\"step !== 'pin'\"", false)
            ->assertSee("x-show=\"step === 'pin'\"", false)
            ->assertSee("x-show=\"step === 'password'\"", false)
            ->assertSee("x-show=\"step === 'otp'\"", false)
            ->getContent();
        $this->assertNotEmpty($loginHtml);

        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '081355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_verification' => true,
                'method' => 'pin',
            ]);

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'pin' => '111111',
        ])->assertStatus(422);
        $this->assertGuest();

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '+62081355667788',
            'pin' => '246810',
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($userId, auth()->id());

        // 6. Ganti ke Password & verifikasi login Password
        $this->actingAs($user)->put(route('app.profile.security.update'), [
            'security_mode' => 'password',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('app.profile.edit'))
            ->assertSessionHas('success');

        $this->post(route('logout'))->assertRedirect();
        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '6281355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_verification' => true,
                'method' => 'password',
            ]);

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'password' => 'salah-banget',
        ])->assertStatus(422);
        $this->assertGuest();

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'password' => 'rahasia123',
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($userId, auth()->id());

        // 7. Admin mengatur WA Gateway di Admin Panel -> OTP WhatsApp aktif & berfungsi via VexaHost API
        $admin = Admin::query()->create([
            'name' => 'Admin Gateway',
            'email' => 'gateway@test.local',
            'password' => 'secret123',
        ]);

        $this->actingAs($admin, 'admin')->put(route('admin.system.wa.update'), [
            'wa_base_url' => 'https://wa.vexahostcloud.my.id',
            'wa_api_key' => 'vx-secret-key-9876',
            'wa_sender_label' => '+62 811-2233-4455',
            'wa_timeout' => 12,
        ])->assertRedirect(route('admin.system.index'))
            ->assertSessionHas('success');

        $this->assertTrue(app(VexaHostWhatsAppGateway::class)->isConfigured());
        $this->actingAs($admin, 'admin')->get(route('admin.system.index'))
            ->assertOk()
            ->assertSee('Konfigurasi WA Gateway (wa.vexahostcloud)')
            ->assertDontSee('vx-secret-key-9876', false);

        $this->actingAs($user)->put(route('app.profile.security.update'), [
            'security_mode' => 'otp',
        ])->assertRedirect(route('app.profile.edit'))
            ->assertSessionHas('success');

        $this->post(route('logout'))->assertRedirect();

        $capturedOtpMessage = null;
        Http::fake([
            'https://wa.vexahostcloud.my.id/api/v1/messages/text' => function ($request) use (&$capturedOtpMessage) {
                $this->assertSame('vx-secret-key-9876', $request->header('X-Api-Key')[0] ?? null);
                $capturedOtpMessage = (string) ($request->data()['message'] ?? '');

                return Http::response(['status' => true, 'id' => 'wa-msg-999'], 200);
            },
        ]);

        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '081355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_verification' => true,
                'method' => 'otp',
            ]);

        $this->assertNotNull($capturedOtpMessage);
        $this->assertSame(1, preg_match('/\b(\d{6})\b/', $capturedOtpMessage, $otpMatches));
        $issuedCode = $otpMatches[1];
        $this->assertSame(1, WhatsappOtp::query()->where('whatsapp_number', '6281355667788')->count());

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'otp_code' => '000000',
        ])->assertStatus(422);
        $this->assertGuest();

        $this->postJson(route('auth.login.direct'), [
            'whatsapp_number' => '081355667788',
            'otp_code' => $issuedCode,
        ])->assertOk()->assertJson(['ok' => true]);
        $this->assertSame($userId, auth()->id());

        // 8. Jika Admin menghapus API Key WA Gateway, OTP kembali nonaktif dan akun OTP fallback aman ke langsung masuk
        $this->actingAs($admin, 'admin')->put(route('admin.system.wa.update'), [
            'wa_base_url' => 'https://wa.vexahostcloud.my.id',
            'wa_sender_label' => '+62 811-2233-4455',
            'wa_timeout' => 12,
            'clear_api_key' => '1',
        ])->assertRedirect(route('admin.system.index'));

        $this->assertFalse(app(VexaHostWhatsAppGateway::class)->isConfigured());
        $this->post(route('logout'))->assertRedirect();

        $this->postJson(route('auth.login.check'), ['whatsapp_number' => '081355667788'])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_verification' => false,
                'method' => 'none',
            ]);

        $this->assertSame(1, User::query()->where('whatsapp_number', '6281355667788')->count());

        // 9. Cek header back button di Riwayat Hitung Cepat (?calc_id) & kalender interaktif Penjualan Desktop+Mobile
        $profile = $user->businessProfiles()->firstOrFail();
        $product = $profile->products()->first() ?? Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Bakmi Spesial',
            'category' => 'Bakmi',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 11000,
            'is_active' => true,
        ]);
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'shopeefood',
        ])->assertRedirect();

        $calc = \App\Models\PriceCalculation::query()
            ->where('business_profile_id', $profile->id)
            ->latest('id')
            ->firstOrFail();

        $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertDontSee('aria-label="Kembali"', false);

        $this->actingAs($user)->get(route('app.calculator.index', ['calc_id' => $calc->id]))
            ->assertOk()
            ->assertSee('aria-label="Kembali"', false)
            ->assertSee('href="'.route('app.calculator.index').'"', false);

        $this->actingAs($user)->get(route('app.sales.index'))
            ->assertOk()
            ->assertSee('aria-label="Bulan sebelumnya"', false)
            ->assertDontSee('type="date"', false)
            ->assertDontSee('lg:hidden bg-white rounded-3xl border border-[#FED7AA]', false);
    }

    public function test_four_platform_campaigns_ux_no_percent_and_admin_grouped_pricing(): void
    {
        // 1. Landing demo default pakai Premium+ tanpa Standard+ dan nol simbol % di teks merchant
        $landing = $this->get('/')->assertOk();
        $landing
            ->assertSee('Paket Subsidi Eksklusif Premium+')
            ->assertSee('Rp 37.500')
            ->assertDontSee('voucher_standar')
            ->assertDontSee('Standard+');

        $visibleLandingText = strip_tags(preg_replace('/<(script|style)\b[^>]*>.*?<\/\1>/is', '', $landing->getContent()) ?? '');
        $this->assertStringNotContainsString('%', $visibleLandingText);

        // 2. Hitung Cepat merchant rapi terkelompok per platform, tanpa Standard+, nol bold & nol % di teks tampilan
        $user = User::query()->create([
            'whatsapp_number' => '6281599887766',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(30),
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung 4 Platform',
            'is_default' => true,
        ]);
        $product = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Ayam Geprek Sambal Matah',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 14000,
            'is_active' => true,
        ]);

        $calcPage = $this->actingAs($user)->get(route('app.calculator.index'))->assertOk();
        $calcPage
            ->assertSee('Paket Subsidi Eksklusif Premium+')
            ->assertSee('Paket Subsidi Eksklusif Standard')
            ->assertSee('Diskon Puas Jakarta (Tier Cuan)')
            ->assertSee('Diskon Ongkir Min. Rp 50.000')
            ->assertSee('Tambahan Diskon Ongkir 10rb')
            ->assertSee('Super Deals GrabFood (Siang / Sore / Malam)')
            ->assertSee('Langganan Hemat Ongkir Rp 3.000')
            ->assertSee('Langganan Hemat Ongkir Rp 5.000')
            ->assertSee('Iklan &amp; Layanan Lainnya', false)
            ->assertDontSee('Voucher Diskon Ongkir ShopeeFood')
            ->assertDontSee('Paket Subsidi Eksklusif Premium<', false)
            ->assertDontSee('Promo Co-Funding GrabFood')
            ->assertDontSee('GrabAds (Iklan per Order + Pajak)')
            ->assertDontSee('GrabFood Dine Out (Makan di Tempat)')
            ->assertDontSee('Ambil Sendiri (Self Pick-Up)')
            ->assertDontSee('Checkout Murah (Undangan BD)')
            ->assertDontSee('ShopeeFood Deals &amp; Live (Keranjang Oren)', false)
            ->assertDontSee('ShopeeFood Ads (Biaya Iklan Klik)')
            ->assertDontSee('Voucher Gratis Ongkir Xtra (ShopeePay)')
            ->assertDontSee('GoFood PLUS (Langganan Pembeli)')
            ->assertDontSee('Co-Branding Banner Toko (Gratis)')
            ->assertDontSee('Promo Mandiri')
            ->assertSee('Promo Maksimal Reguler GoFood')
            ->assertSee('Menu Banting Harga GoFood')
            ->assertDontSee('voucher_standar')
            ->assertDontSee('Standard+')
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);

        $visibleCalcText = strip_tags(preg_replace('/<(script|style|template)\b[^>]*>.*?<\/\1>/is', '', $calcPage->getContent()) ?? '');
        $this->assertStringNotContainsString('%', $visibleCalcText);

        // Hitung GoFood blend 90% struk Yudhis (19% + PPN 11%) & 10% tarif standar (20% + Rp 1.000 + PPN 11%) = 21.201% + Rp 111
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'gofood',
        ])->assertRedirect();

        $goCalc = \App\Models\PriceCalculation::query()
            ->where('business_profile_id', $profile->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(26000, $goCalc->recommended_price_idr);
        $this->assertSame(5623, $goCalc->platform_cut_idr);
        $this->assertSame(20377, $goCalc->net_payout_idr);

        // Hitung Maxim Food (0% bebas komisi) + promo mandiri manual 10% dari user
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'maxim',
            'custom_promos' => [
                ['name' => 'Diskon Mandiri Toko', 'percent' => 10],
            ],
        ])->assertRedirect();

        $maximCalc = \App\Models\PriceCalculation::query()
            ->where('business_profile_id', $profile->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(22500, $maximCalc->recommended_price_idr);
        $this->assertSame(0, $maximCalc->platform_cut_idr);
        $this->assertSame(2250, $maximCalc->campaign_cut_idr);
        $this->assertSame(20250, $maximCalc->net_payout_idr);

        // 3. Admin /admin/harga menampilkan promo terkelompok per platform, edit atribut baru & jaga sandbox konflik
        $admin = Admin::query()->create([
            'name' => 'Super Admin',
            'email' => 'pricing-admin@rinciin.test',
            'password' => bcrypt('secret123'),
            'role' => 'superadmin',
        ]);

        $this->actingAs($admin, 'admin')->get(route('admin.pricing.index'))
            ->assertOk()
            ->assertSee('Daftar Campaign, Voucher &amp; Promo per Platform', false)
            ->assertSee('16 Item Aktif', false)
            ->assertSee('Diskon Puas Jakarta (Tier Cuan)')
            ->assertSee('Tambahan Diskon Ongkir 10rb')
            ->assertSee('Campaign Nonaktif / Arsip Historis')
            ->assertSee('Voucher Diskon Ongkir ShopeeFood')
            ->assertSee('Paket Subsidi Eksklusif Premium')
            ->assertSee('Promo Co-Funding GrabFood')
            ->assertSee('GrabAds (Iklan per Order + Pajak)')
            ->assertSee('GrabFood Dine Out (Makan di Tempat)')
            ->assertSee('Ambil Sendiri (Self Pick-Up)')
            ->assertSee('Checkout Murah (Undangan BD)')
            ->assertSee('Efektif 21.2% + Rp 111')
            ->assertSee('Bebas Komisi 0%');

        $diskonPuas = Campaign::query()->where('code', 'grab_diskon_puas')->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.pricing.campaign.edit', $diskonPuas))
            ->assertOk()
            ->assertSee('Tambahan Komisi (desimal)')
            ->assertSee('PPN Iklan/Layanan (desimal)');

        $this->actingAs($admin, 'admin')
            ->put(route('admin.pricing.campaign.update', $diskonPuas), [
                'label' => 'Diskon Puas Prioritas',
                'description' => 'Tambahan penyesuaian komisi layanan selama masa promo',
                'campaign_group' => Campaign::GROUP_CO_FUNDING,
                'exclusive_group' => '',
                'subsidy_idr' => 0,
                'promo_rate' => 0,
                'extra_commission_rate' => 0.06,
                'ad_vat_rate' => 0,
                'deduct_before_commission' => 1,
                'is_separate_ad_fee' => 0,
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.pricing.index'));

        $diskonPuas->refresh();
        $this->assertSame('Diskon Puas Prioritas', $diskonPuas->label);
        $this->assertEqualsWithDelta(0.06, (float) $diskonPuas->extra_commission_rate, 0.0001);

        $paketStandard = Campaign::query()->where('code', 'shopee_paket_standard')->firstOrFail();
        $premiumPlus = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();
        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.pricing.simulate'), [
                'hpp_idr' => 14000,
                'offline_idr' => 20000,
                'platform_code' => 'shopeefood',
                'campaign_ids' => [$paketStandard->id, $premiumPlus->id],
            ])
            ->assertStatus(422);
    }

    public function test_estimation_wording_history_deletion_without_quota_refund_and_detail_save_returns(): void
    {
        $freeUser = User::query()->create([
            'whatsapp_number' => '628170001122',
            'plan_status' => PlanStatus::Free,
            'free_calc_used' => 0,
            'free_hpp_used' => 0,
            'free_sales_used' => 0,
            'free_cashflow_used' => 0,
        ]);
        $profile = BusinessProfile::query()->create([
            'user_id' => $freeUser->id,
            'business_name_optional' => 'Warung Estimasi',
            'is_default' => true,
        ]);
        $product = Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => 'Bakso Urat',
            'category' => 'Makanan',
            'offline_price_idr' => 20000,
            'cached_hpp_idr' => 12000,
            'is_active' => true,
        ]);

        // 1. Pakai habis jatah 3x hitung gratis
        $this->actingAs($freeUser)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'shopeefood',
        ])->assertRedirect();

        $this->actingAs($freeUser)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'grabfood',
        ])->assertRedirect();

        $this->actingAs($freeUser)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'gofood',
        ])->assertRedirect();

        $freeUser->refresh();
        $this->assertSame(3, $freeUser->free_calc_used);

        $latestCalc = \App\Models\PriceCalculation::query()
            ->where('business_profile_id', $profile->id)
            ->latest('id')
            ->firstOrFail();

        // 2. Cek tampilan Hitung Cepat pakai framing Estimasi, tombol hapus SweetAlert2, tanpa label fix, tanpa bold & %
        $calcView = $this->actingAs($freeUser)
            ->get(route('app.calculator.index', ['calc_id' => $latestCalc->id]))
            ->assertOk()
            ->assertSee('Buatkan Estimasi Harga Jual')
            ->assertSee('Estimasi Harga Jual')
            ->assertSee('Estimasi Harga Aplikasi')
            ->assertSee('Estimasi Uang yang Diterima')
            ->assertSee('Estimasi Untung Bersih Per Porsi')
            ->assertSee('rinciin-desktop-ticker', false)
            ->assertSee('rinciin-marquee-track', false)
            ->assertSee('shopeefood_full.svg', false)
            ->assertSee('grabfood_green.png', false)
            ->assertSee('Gofood_logo.svg', false)
            ->assertSee('maxim_clean.svg', false)
            ->assertDontSee('Platform Didukung')
            ->assertSee('data-swal-destroy-url="'.route('app.calculator.destroy', $latestCalc).'"', false)
            ->assertDontSee('Harga Jual Disarankan')
            ->assertDontSee('Uang Bersih Masuk Kantong')
            ->assertDontSee('font-bold', false)
            ->assertDontSee('font-semibold', false);

        $visibleCalcText = strip_tags(preg_replace('/<(script|style|template)\b[^>]*>.*?<\/\1>/is', '', $calcView->getContent()) ?? '');
        $this->assertStringNotContainsString('%', $visibleCalcText);

        // 3. IDOR guard saat user lain coba hapus riwayat hitungan
        $intruder = User::query()->create([
            'whatsapp_number' => '628179998887',
            'plan_status' => PlanStatus::Free,
        ]);
        BusinessProfile::query()->create([
            'user_id' => $intruder->id,
            'business_name_optional' => 'Warung Lain',
            'is_default' => true,
        ]);
        $this->actingAs($intruder)
            ->delete(route('app.calculator.destroy', $latestCalc))
            ->assertForbidden();
        $this->assertDatabaseHas('price_calculations', ['id' => $latestCalc->id]);

        // 4. Hapus riwayat oleh pemilik sah -> row & pivot terhapus, TAPI kuota gratis tetap 3 (tidak balik lagi)
        $this->actingAs($freeUser)
            ->delete(route('app.calculator.destroy', $latestCalc))
            ->assertRedirect(route('app.calculator.index'));

        $this->assertDatabaseMissing('price_calculations', ['id' => $latestCalc->id]);
        $this->assertDatabaseMissing('calculation_campaigns', ['calculation_id' => $latestCalc->id]);

        $freeUser->refresh();
        $this->assertSame(3, $freeUser->free_calc_used);

        // Hitung ke-4 masih harus ditahan ke paywall walaupun riwayat sudah dihapus
        $this->actingAs($freeUser)->post('/app/hitung-cepat', [
            'product_id' => $product->id,
            'platform_code' => 'maxim',
        ])->assertRedirect(route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'calculator']));

        // 5. Halaman detail/edit HPP dan Catat Penjualan/Refund kembali ke halaman asalnya setelah simpan
        $this->actingAs($freeUser)
            ->get(route('app.products.hpp.edit', $product))
            ->assertOk()
            ->assertSee('href="'.route('app.products.show', $product).'"', false);

        $this->actingAs($freeUser)
            ->put(route('app.products.hpp.update', $product), [
                'return_to' => 'index',
                'items' => [
                    ['group_type' => 'bahan_baku', 'item_name' => 'Daging sapi', 'qty_amount' => '100', 'unit_name' => 'gr', 'cost_idr' => 11000],
                ],
            ])
            ->assertRedirect(route('app.products.index'));

        $today = today()->toDateString();
        $this->actingAs($freeUser)
            ->post('/app/penjualan/terjual', [
                'sale_date' => $today,
                'product_id' => $product->id,
                'qty' => 2,
            ])
            ->assertRedirect(route('app.sales.index', ['date' => $today]));

        $this->actingAs($freeUser)
            ->post('/app/penjualan/refund', [
                'sale_date' => $today,
                'product_id' => $product->id,
                'qty' => 1,
                'customer_name' => 'Dodi',
                'order_number' => '#REF-RET-01',
                'manual_refund_idr' => 20000,
            ])
            ->assertRedirect(route('app.sales.index', ['date' => $today]));
    }

    public function test_image_auto_compression_offline_net_profit_label_profile_collapse_and_ui_fixes(): void
    {
        Storage::fake('public');

        $user = User::query()->create([
            'whatsapp_number' => '6281277788899',
            'full_name_optional' => 'Pemilik Uji Kompresi',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $profile = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Uji Kompresi',
            'is_default' => true,
        ]);

        // 1. Foto menu beresolusi besar (2400x1800) otomatis diperkecil & dikompres menjadi WebP ringan
        $this->actingAs($user)
            ->postJson('/app/produk/kategori', ['name' => 'Minuman'])
            ->assertOk();

        $bigMenuPhoto = UploadedFile::fake()->image('kamera-menu.jpg', 2400, 1800);
        $this->actingAs($user)
            ->post('/app/produk', [
                'name' => 'Es Matcha Spesial',
                'category' => 'Minuman',
                'offline_price_idr' => 22000,
                'photo' => $bigMenuPhoto,
            ])
            ->assertRedirect(route('app.products.index'));

        $product = Product::query()->where('business_profile_id', $profile->id)->firstOrFail();
        $this->assertNotNull($product->photo_path);
        $this->assertStringEndsWith('.webp', $product->photo_path);
        Storage::disk('public')->assertExists($product->photo_path);

        $menuBytes = Storage::disk('public')->get($product->photo_path);
        $menuInfo = @getimagesizefromstring($menuBytes);
        $this->assertIsArray($menuInfo);
        $this->assertLessThanOrEqual(1200, $menuInfo[0]);
        $this->assertLessThanOrEqual(1200, $menuInfo[1]);

        // 2. Detail produk menampilkan "Laba Bersih Offline" (bukan lagi "Laba Offline")
        $this->actingAs($user)
            ->get(route('app.products.show', $product))
            ->assertOk()
            ->assertSee('Laba Bersih Offline')
            ->assertDontSee('Laba Offline');

        // 3. Foto profil besar (1600x1600) juga otomatis dikompres <= 800px WebP
        $bigAvatar = UploadedFile::fake()->image('kamera-avatar.png', 1600, 1600);
        $this->actingAs($user)
            ->put('/app/profil', [
                'full_name_optional' => 'Pemilik Uji Kompresi',
                'business_name_optional' => 'Warung Uji Kompresi',
                'avatar' => $bigAvatar,
            ])
            ->assertRedirect(route('app.profile.edit'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);
        $this->assertStringEndsWith('.webp', $user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);

        $avatarInfo = @getimagesizefromstring(Storage::disk('public')->get($user->avatar_path));
        $this->assertIsArray($avatarInfo);
        $this->assertLessThanOrEqual(800, $avatarInfo[0]);
        $this->assertLessThanOrEqual(800, $avatarInfo[1]);

        // 4. Setting profil mengarah ke halaman khusus Detail Profil Akun (bukan dropdown akordeon) + dock kapsul aktif
        $this->actingAs($user)
            ->get(route('app.profile.edit'))
            ->assertOk()
            ->assertSee('Detail Profil Akun')
            ->assertSee(route('app.profile.detail'), false)
            ->assertSee('Ubah Profil')
            ->assertDontSee('accountEditOpen')
            ->assertSee('rinciin-dock-active', false)
            ->assertSee('rinciin-liquid-bubble w-full h-full relative overflow-hidden rounded-full bg-white', false);

        // Halaman dedicated Detail Profil Akun punya kompresi foto akun & tombol kembali ke Setting
        $this->actingAs($user)
            ->get(route('app.profile.detail'))
            ->assertOk()
            ->assertSee(route('app.profile.edit'), false)
            ->assertSee('Foto Profil Akun')
            ->assertSee('data-rinciin-compress-image="avatar"', false)
            ->assertDontSee('font-bold')
            ->assertDontSee('font-semibold')
            ->assertDontSee('placeholder="', false);

        // Simpan detail profil akun tanpa field nama toko tetap valid
        $this->actingAs($user)
            ->put(route('app.profile.update'), [
                'full_name_optional' => 'Owner Terbaru',
                'email_optional' => 'owner@rinciin.test',
            ])
            ->assertRedirect(route('app.profile.edit'));
        $this->assertSame('Owner Terbaru', $user->fresh()->full_name_optional);

        // 5. Landing Hero iPhone demo memakai no-scrollbar
        $this->get('/')
            ->assertOk()
            ->assertSee('overflow-y-auto no-scrollbar', false);
    }

    public function test_unified_multi_store_tabs_store_photo_in_setting_and_pure_account_avatar(): void
    {
        Storage::fake('public');

        $user = User::query()->create([
            'whatsapp_number' => '6281299900011',
            'full_name_optional' => 'Owner Multi Cabang',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $pusat = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Pusat',
            'is_default' => true,
        ]);

        // 1. Upload foto profil akun (pure untuk header/sidebar)
        $accountAvatar = UploadedFile::fake()->image('akun-owner.png', 600, 600);
        $this->actingAs($user)
            ->put('/app/profil', [
                'full_name_optional' => 'Owner Multi Cabang',
                'business_name_optional' => 'Warung Pusat',
                'avatar' => $accountAvatar,
            ])
            ->assertRedirect(route('app.profile.edit'));

        $user->refresh();
        $this->assertNotNull($user->avatar_path);

        // 2. Tambah cabang ke-2 dengan foto profil toko khusus Setting
        $storePhoto = UploadedFile::fake()->image('cabang-tebet.jpg', 1000, 1000);
        $this->actingAs($user)
            ->post('/app/profil/usaha', [
                'business_name_optional' => 'Cabang Tebet',
                'category_optional' => 'Bakmi & Mie',
                'city_optional' => 'Jakarta Selatan',
                'photo' => $storePhoto,
            ])
            ->assertRedirect(route('app.profile.edit'));

        $tebet = BusinessProfile::query()
            ->where('user_id', $user->id)
            ->where('business_name_optional', 'Cabang Tebet')
            ->firstOrFail();

        $this->assertNotNull($tebet->photo_path);
        $this->assertStringEndsWith('.webp', $tebet->photo_path);
        Storage::disk('public')->assertExists($tebet->photo_path);

        // Di Setting tampil foto profil toko & tidak ada tombol switch "Pilih Usaha Ini"
        $this->actingAs($user)
            ->get(route('app.profile.edit'))
            ->assertOk()
            ->assertSee($tebet->photoUrl(), false)
            ->assertSee($user->avatarUrl(), false)
            ->assertDontSee('Pilih Usaha Ini');

        // Edit detail toko bisa ganti/hapus foto toko
        $this->actingAs($user)
            ->get(route('app.profile.businesses.edit', $tebet))
            ->assertOk()
            ->assertSee('Foto Profil Toko (Opsional)')
            ->assertSee('enctype="multipart/form-data"', false);

        // 3. Tambah kategori & menu langsung per toko tanpa switch, tampil jadi satu dengan tab toko & asal toko
        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'name' => 'Ayam',
                'business_profile_id' => $pusat->id,
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'name' => 'Bakmi',
                'business_profile_id' => $tebet->id,
            ])
            ->assertOk();

        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $pusat->id,
            'name' => 'Ayam Bakar Pusat',
            'category' => 'Ayam',
            'offline_price_idr' => 25000,
        ])->assertRedirect(route('app.products.index'));

        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $tebet->id,
            'name' => 'Bakmi Spesial Tebet',
            'category' => 'Bakmi',
            'offline_price_idr' => 28000,
        ])->assertRedirect(route('app.products.index'));

        $prodPusat = Product::query()->where('business_profile_id', $pusat->id)->firstOrFail();
        $prodTebet = Product::query()->where('business_profile_id', $tebet->id)->firstOrFail();

        // Di Tambah Menu: dua-duanya tampil, ada tab pilih toko & asal toko, foto profil tetap pure foto akun
        $menuPage = $this->actingAs($user)->get(route('app.products.index'));
        $menuPage->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('Semua Toko')
            ->assertSee('Warung Pusat')
            ->assertSee('Cabang Tebet')
            ->assertSee('Ayam Bakar Pusat')
            ->assertSee('Bakmi Spesial Tebet')
            ->assertSee($user->avatarUrl(), false)
            ->assertDontSee($tebet->photoUrl(), false)
            ->assertDontSee('font-bold')
            ->assertDontSee('font-semibold');

        // Detail Menu, Ubah & HPP bisa dibuka lintas cabang tanpa harus switch dulu
        $this->actingAs($user)->get(route('app.products.show', $prodPusat))
            ->assertOk()
            ->assertSee('Toko: Warung Pusat');

        $this->actingAs($user)->get(route('app.products.show', $prodTebet))
            ->assertOk()
            ->assertSee('Toko: Cabang Tebet');

        $this->actingAs($user)->get(route('app.products.hpp.edit', $prodTebet))
            ->assertOk()
            ->assertSee('Cabang Tebet');

        // Guard IDOR antar user tetap ketat 403
        $stranger = User::query()->create(['whatsapp_number' => '6281999888777', 'plan_status' => PlanStatus::Pro, 'pro_expires_at' => now()->addMonth()]);
        $strangerBiz = BusinessProfile::query()->create(['user_id' => $stranger->id, 'business_name_optional' => 'Toko Lain', 'is_default' => true]);
        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $strangerBiz->id,
            'name' => 'Menu Ilegal',
            'category' => 'Ayam',
            'offline_price_idr' => 20000,
        ])->assertForbidden();

        // 4. Hitung Cepat: tampil semua menu + tab toko, simpan otomatis ke toko pemilik menu
        $calcPage = $this->actingAs($user)->get(route('app.calculator.index'));
        $calcPage->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('Warung Pusat')
            ->assertSee('Cabang Tebet')
            ->assertSee('Bakmi Spesial Tebet')
            ->assertDontSee($tebet->photoUrl(), false);

        $this->actingAs($user)->post(route('app.calculator.calculate'), [
            'product_id' => $prodTebet->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [],
        ])->assertRedirect();

        $this->assertDatabaseHas('price_calculations', [
            'business_profile_id' => $tebet->id,
            'product_id' => $prodTebet->id,
        ]);

        // 5. Penjualan & Arus Kas: mode Semua Toko terpadu + filter tab per toko + ekspor CSV/PDF
        $today = today()->toDateString();
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'product_id' => $prodTebet->id,
            'qty' => 3,
        ])->assertRedirect();

        $this->assertDatabaseHas('daily_sales', [
            'business_profile_id' => $tebet->id,
            'product_id' => $prodTebet->id,
            'qty' => 3,
        ]);

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $today]))
            ->assertOk()
            ->assertSee('Semua Toko')
            ->assertSee('Bakmi Spesial Tebet')
            ->assertSee('Cabang Tebet');

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $today, 'toko' => $pusat->id]))
            ->assertOk()
            ->assertSee('Belum ada transaksi di tanggal ini');

        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $tebet->id,
            'cash_date' => $today,
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Listrik Cabang Tebet',
            'qty' => 1,
            'unit_choice' => 'Paket',
            'amount_idr' => 50000,
        ])->assertRedirect();

        $this->actingAs($user)->get(route('app.cashflow.index', ['start_date' => $today, 'end_date' => $today]))
            ->assertOk()
            ->assertSee('Semua Toko')
            ->assertSee('Listrik Cabang Tebet')
            ->assertSee('Cabang Tebet');

        $this->actingAs($user)->get(route('app.cashflow.export.csv', ['start_date' => $today, 'end_date' => $today]))
            ->assertOk();
    }

    public function test_single_store_always_shows_store_tabs_and_inline_tambah_toko_in_product_flows(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281234500999',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $store = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Tunggal',
            'is_default' => true,
        ]);

        // 1. User 1 toko tetap melihat Pilih Toko, + Tambah Toko, Semua Toko di halaman Produk/Menu
        $this->actingAs($user)->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('+ Tambah Toko')
            ->assertSee('Semua Toko')
            ->assertSee('Warung Tunggal');

        // 2. Simpan 1 menu lalu buka Ubah Data Menu -> Pilih Toko & + Tambah Toko tetap muncul
        $this->actingAs($user)->post(route('app.products.store'), [
            'business_profile_id' => $store->id,
            'name' => 'Es Kopi Susu',
            'category' => 'Kopi',
            'offline_price_idr' => 18000,
        ])->assertRedirect(route('app.products.index'));

        $product = Product::query()->where('business_profile_id', $store->id)->firstOrFail();

        $this->actingAs($user)->get(route('app.products.edit', $product))
            ->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('+ Tambah Toko')
            ->assertSee('Warung Tunggal');

        // 3. Hitung Cepat, Penjualan, Arus Kas juga selalu menampilkan Pilih Toko & Semua Toko
        $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('Semua Toko')
            ->assertSee('Warung Tunggal');

        $this->actingAs($user)->get(route('app.sales.index'))
            ->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('Semua Toko')
            ->assertSee('Warung Tunggal');

        $this->actingAs($user)->get(route('app.cashflow.index'))
            ->assertOk()
            ->assertSee('Pilih Toko')
            ->assertSee('Semua Toko')
            ->assertSee('Warung Tunggal');

        // 4. Tambah toko inline via JSON endpoint langsung dari form menu berhasil & siap dipakai
        $this->actingAs($user)
            ->postJson(route('app.profile.businesses.store'), [
                'business_name_optional' => 'Cabang Kilat',
                'business_type' => 'Kopi',
                'city' => 'Bandung',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('store.name', 'Cabang Kilat');

        $this->assertDatabaseHas('business_profiles', [
            'user_id' => $user->id,
            'business_name_optional' => 'Cabang Kilat',
        ]);
    }

    public function test_cashflow_pure_entries_with_date_picker_and_sales_store_first_menu_tabs(): void
    {
        $user = User::query()->create([
            'whatsapp_number' => '6281277711223',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $pusat = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Toko Pusat',
            'is_default' => true,
        ]);

        $menuPusat = Product::query()->create([
            'business_profile_id' => $pusat->id,
            'name' => 'Ayam Bakar Pusat',
            'category' => 'Makanan',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 14000,
        ]);

        // 1. User 1 toko di /app/penjualan: toko tunggal aktif otomatis & menu langsung jadi tab radio (tanpa <select dropdown)
        $singleSalesPage = $this->actingAs($user)->get(route('app.sales.index'));
        $singleSalesPage->assertOk()
            ->assertSee("saleStoreTab: '{$pusat->id}'", false)
            ->assertSee('role="radiogroup"', false)
            ->assertSee('Ayam Bakar Pusat')
            ->assertDontSee('<select name="product_id"', false);

        // Catat penjualan agar HPP & omzet Menu 3 terisi + uji Order ID opsional (#150) dan platform wajib logo
        $backdate = now()->subDays(2)->toDateString();
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $backdate,
            'product_id' => $menuPusat->id,
            'order_number' => '#150',
            'platform_code' => 'shopeefood',
            'qty' => 2,
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $savedSale = \App\Models\DailySale::query()->latest('id')->firstOrFail();
        $this->assertSame('#150', $savedSale->order_number);
        $this->assertSame('shopeefood', $savedSale->platform_code);

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $backdate]))
            ->assertOk()
            ->assertSee('name="order_number"', false)
            ->assertSee('name="platform_code"', false)
            ->assertSee('#150')
            ->assertSee('Ayam Bakar Pusat')
            ->assertSee('Toko Pusat')
            ->assertSee('/images/platforms/shopeefood_icon.svg', false)
            ->assertSee('text-[17px]', false);

        $this->actingAs($user)->put(route('app.sales.update', $savedSale), [
            'order_number' => '#152',
            'platform_code' => 'grabfood',
            'qty' => 3,
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $this->assertSame('#152', $savedSale->fresh()->order_number);
        $this->assertSame('grabfood', $savedSale->fresh()->platform_code);
        $this->assertSame(3, $savedSale->fresh()->qty);

        // Catat & ubah refund juga wajib menyimpan platform_code + tampilkan logo platform
        $this->actingAs($user)->post(route('app.refunds.store'), [
            'sale_date' => $backdate,
            'product_id' => $menuPusat->id,
            'platform_code' => 'gofood',
            'qty' => 1,
            'customer_name' => 'Anggie',
            'order_number' => '#RF-150',
            'manual_refund_idr' => 25000,
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $savedRefund = \App\Models\DailyRefund::query()->latest('id')->firstOrFail();
        $this->assertSame('gofood', $savedRefund->platform_code);

        $this->actingAs($user)->put(route('app.refunds.update', $savedRefund), [
            'product_id' => $menuPusat->id,
            'platform_code' => 'maxim',
            'qty' => 1,
            'customer_name' => 'Anggie',
            'order_number' => '#RF-151',
            'manual_refund_idr' => 25000,
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $this->assertSame('maxim', $savedRefund->fresh()->platform_code);

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $backdate]))
            ->assertOk()
            ->assertSee('/images/platforms/grabfood_green.png', false)
            ->assertSee('/images/platforms/maxim_badge.png', false);

        // 2. Tambah Cabang ke-2: di /app/penjualan wajib pilih toko dulu (saleStoreTab: "")
        $cabang = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Toko Cabang',
            'is_default' => false,
        ]);

        $menuCabang = Product::query()->create([
            'business_profile_id' => $cabang->id,
            'name' => 'Es Teh Cabang',
            'category' => 'Minuman',
            'offline_price_idr' => 8000,
            'cached_hpp_idr' => 3000,
        ]);

        $multiSalesPage = $this->actingAs($user)->get(route('app.sales.index'));
        $multiSalesPage->assertOk()
            ->assertSee("saleStoreTab: ''", false)
            ->assertSee("refundStoreTab: ''", false)
            ->assertSee('Toko Pusat')
            ->assertSee('Toko Cabang')
            ->assertDontSee('/storage/store-photos/toko-cabang.webp', false)
            ->assertSee('Ayam Bakar Pusat')
            ->assertSee('Es Teh Cabang')
            ->assertDontSee('<select name="product_id"', false);

        // Bila toko cabang punya logo foto, toko cabang tampil sebagai logo (sedangkan Toko Pusat tanpa foto tetap nama toko)
        $cabang->update(['photo_path' => 'store-photos/toko-cabang.webp']);
        $menuCabang2 = Product::query()->create([
            'business_profile_id' => $cabang->id,
            'name' => 'Pisang Goreng Cabang',
            'category' => 'Camilan',
            'offline_price_idr' => 12000,
            'cached_hpp_idr' => 5000,
        ]);

        // Input >1 menu sekaligus dalam 1 Order ID (#154) dengan porsi per menu di samping masing-masing menu
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $backdate,
            'order_number' => '#154',
            'platform_code' => 'shopeefood',
            'items' => [
                ['product_id' => $menuCabang->id, 'qty' => 2],
                ['product_id' => $menuCabang2->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $multiOrderRows = \App\Models\DailySale::query()->where('order_number', '#154')->orderBy('id')->get();
        $this->assertCount(2, $multiOrderRows);
        $this->assertSame(2, $multiOrderRows[0]->qty);
        $this->assertSame(1, $multiOrderRows[1]->qty);
        $this->assertSame('shopeefood', $multiOrderRows[0]->platform_code);
        $this->assertSame('shopeefood', $multiOrderRows[1]->platform_code);

        // Input >1 menu direfund sekaligus dalam 1 Nomor Order (#RF-154) + cek total refund terdistribusi tepat ke tiap menu
        $this->actingAs($user)->post(route('app.refunds.store'), [
            'sale_date' => $backdate,
            'platform_code' => 'grabfood',
            'customer_name' => 'Sinta',
            'order_number' => '#RF-154',
            'manual_refund_idr' => 28000,
            'items' => [
                ['product_id' => $menuCabang->id, 'qty' => 2],
                ['product_id' => $menuCabang2->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $backdate]));

        $multiRefundRows = \App\Models\DailyRefund::query()->where('order_number', '#RF-154')->orderBy('id')->get();
        $this->assertCount(2, $multiRefundRows);
        $this->assertSame(2, $multiRefundRows[0]->qty);
        $this->assertSame(1, $multiRefundRows[1]->qty);
        $this->assertSame('grabfood', $multiRefundRows[0]->platform_code);
        $this->assertSame(28000, (int) $multiRefundRows->sum('manual_refund_idr'));

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $backdate]))
            ->assertOk()
            ->assertSee('/storage/store-photos/toko-cabang.webp', false)
            ->assertSee('/images/platforms/shopeefood_icon.svg', false)
            ->assertSee('/images/platforms/grabfood_green.png', false)
            ->assertSee('#154')
            ->assertSee('#RF-154')
            ->assertSee('2 menu · 3 porsi')
            ->assertSee('Pisang Goreng Cabang')
            ->assertSee('incrementSaleProduct')
            ->assertSee('decrementSaleProduct')
            ->assertSee('incrementRefundProduct')
            ->assertSee('decrementRefundProduct')
            ->assertSee('Bisa lebih dari 1')
            ->assertSee('Toko Pusat');

        // 3. Arus Kas: input bisa pilih tanggal bebas, card Saldo Kas Akhir tampil lengkap TANPA Bersih, & tanpa list HPP/pendapatan/total
        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $cabang->id,
            'cash_date' => $backdate,
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Beli Es Kristal Backdate',
            'qty' => 3,
            'unit_choice' => 'Pack',
            'amount_idr' => 30000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $backdate]));

        $this->actingAs($user)->get(route('app.cashflow.index', ['date' => $backdate]))
            ->assertOk()
            ->assertSee('type="date"', false)
            ->assertSee('name="cash_date"', false)
            ->assertSee('Beli Es Kristal Backdate')
            ->assertSee('Saldo Kas Akhir')
            ->assertSee('Masuk:')
            ->assertSee('Keluar:')
            ->assertDontSee('Bersih:')
            ->assertDontSee('Ayam Bakar Pusat (2 Porsi)')
            ->assertDontSee('Estimasi Pendapatan')
            ->assertDontSee('Info Modal HPP Terpakai')
            ->assertDontSee('Total Pemasukan')
            ->assertDontSee('Total Pengeluaran');
    }

    public function test_landing_community_pradipa_acquisition_source_support_wa_and_isolated_sales_net_profit(): void
    {
        // 1. Landing hero tagline, Supported by Pradipa Group, Join Komunitas popup & hero + no placeholder
        $landing = $this->get('/');
        $landing->assertOk()
            ->assertSee('Jangan sampai orderanmu boncos, daftar sekarang!')
            ->assertSee('Supported by')
            ->assertSee('Pradipa Group')
            ->assertSee('/images/rinciin/pradipa-group.png', false)
            ->assertSee('Join Komunitas')
            ->assertSee('Grup WhatsApp Komunitas')
            ->assertSee('chat.whatsapp.com/J1Fqrc3JsdR7O1TzcUm1FV', false)
            ->assertSee('web.facebook.com/groups/1118736307859277', false)
            ->assertSee('wa.me/6281998640246', false)
            ->assertSee('Facebook')
            ->assertDontSee('Threads')
            ->assertSee('communityPopup()', false)
            ->assertDontSee('placeholder="', false);

        // 2. Halaman masuk kini ringkas (WA + Nama Toko opsional) tanpa placeholder & tanpa gate sumber kenal wajib
        $login = $this->get(route('login'));
        $login->assertOk()
            ->assertSee('Nomor WhatsApp')
            ->assertSee('Nama Toko')
            ->assertSee('Mulai Gratis')
            ->assertDontSee('Dari mana Anda mengenal Rinciin?')
            ->assertDontSee('placeholder="', false);

        // 3. Sistem support WA global (+62 819-9864-0246) konsisten di Bantuan, Paywall, dan Setting
        $this->get(route('support.index'))
            ->assertOk()
            ->assertSee('+62 819-9864-0246')
            ->assertSee('wa.me/6281998640246', false);

        $this->post('/masuk', [
            'whatsapp_number' => '081911223344',
            'acquisition_source' => 'facebook',
        ])->assertRedirect(route('app.calculator.index'));

        $user = User::query()->where('whatsapp_number', '6281911223344')->firstOrFail();
        $store = $user->businessProfiles()->firstOrFail();

        $this->actingAs($user)->get(route('app.billing.paywall'))
            ->assertOk()
            ->assertSee('+62 819-9864-0246')
            ->assertSee('wa.me/6281998640246', false);

        $user->update(['plan_status' => PlanStatus::Pro, 'pro_expires_at' => now()->addMonth()]);

        $this->actingAs($user)->get(route('app.profile.edit'))
            ->assertOk()
            ->assertSee('+62 819-9864-0246');

        // Admin merchant menampilkan ringkasan & sumber kenal user
        $admin = Admin::query()->create(['name' => 'Super', 'email' => 'super-acq@test.local', 'password' => 'secret123']);
        $this->actingAs($admin, 'admin')->get(route('admin.merchants.index'))
            ->assertOk()
            ->assertSee('Sumber Kenal Rinciin:')
            ->assertSee('Sumber: Facebook');

        // 4. Penjualan Estimasi Pendapatan Bersih Harian murni dari penjualan & refund, tidak terpengaruh pengeluaran Arus Kas
        $menu = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Bakso Urat',
            'category' => 'Bakso',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 15000,
        ]);

        $today = today()->toDateString();
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'product_id' => $menu->id,
            'platform_code' => 'offline',
            'qty' => 4,
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        // Tambah pengeluaran operasional besar di Arus Kas -> Penjualan tetap +Rp 40.000
        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store->id,
            'cash_date' => $today,
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Bayar Sewa Lapak',
            'qty' => 1,
            'unit_choice' => 'Paket',
            'amount_idr' => 200000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $today]));

        $this->actingAs($user)->get(route('app.sales.index', ['date' => $today]))
            ->assertOk()
            ->assertSee('Estimasi Pendapatan Bersih Harian')
            ->assertDontSee('Estimasi Pendapatan Omzet Harian')
            ->assertSee('+Rp 40.000');
    }
}
