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
use App\Services\Billing\SubscriptionBillingService;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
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
            ->assertSee('Hitung harga jual tanpa nombok')
            ->assertSee('Buatkan Harga Jual')
            ->assertSee('hand-phone-cutout.png', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('favicon-64.png', false)
            ->assertSee('og:title', false)
            ->assertDontSee('HPP, Penjualan &amp; Arus Kas')
            ->assertDontSee('02 / Web Desktop')
            ->assertDontSee('Kalkulator &amp; Kas F&amp;B')
            ->assertDontSee('Rp 12.000')
            ->assertDontSee('flustra.id')
            ->assertDontSee('pesanvo.com');

        $this->get('/masuk')->assertOk()->assertSee('lg:grid-cols-2', false)->assertSee('Selamat Datang');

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
        $voucher = Campaign::query()->where('code', 'voucher_standar')->firstOrFail();

        $this->postJson('/demo/hitung', [
            'product_name' => 'Ayam Geprek Sambal Matah',
            'hpp_idr' => 14000,
            'offline_idr' => 20000,
            'platform_code' => $shopee->code,
            'campaign_ids' => [$voucher->id],
        ])->assertOk();

        // Langsung masuk cukup pakai nomor WhatsApp tanpa OTP
        $this->post('/masuk', [
            'whatsapp_number' => '081288452190',
        ])->assertRedirect('/app/hitung-cepat');

        $user = User::query()->where('whatsapp_number', '6281288452190')->firstOrFail();
        $this->assertSame(0, $user->free_calc_used);

        // Buka /app/hitung-cepat -> hasil demo terbuka tanpa kurangi jatah 2x gratis
        $res = $this->actingAs($user)->get('/app/hitung-cepat');
        $res->assertOk()->assertSee('Rp 28.500')->assertSee('+Rp 6.200');
        $this->assertDatabaseHas('products', [
            'business_profile_id' => $user->businessProfiles()->firstOrFail()->id,
            'is_sample' => true,
        ]);

        $user->refresh();
        $this->assertSame(0, $user->free_calc_used);

        // Daftar nomor baru langsung (tanpa demo) tidak membuat produk dummy
        $this->flushSession();
        $this->post('/masuk', ['whatsapp_number' => '081200009999'])->assertRedirect('/app/hitung-cepat');
        $cleanUser = User::query()->where('whatsapp_number', '6281200009999')->firstOrFail();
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

        // 1) Menu 1 Hitung Cepat: 2x sukses, ke-3 paywall
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'shopeefood'])->assertRedirect();
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'grabfood'])->assertRedirect();
        $this->actingAs($user)->post('/app/hitung-cepat', ['product_id' => $product->id, 'platform_code' => 'gofood'])
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=calculator');

        // 2) Menu 2 Rincian HPP: 2x simpan sukses, ke-3 paywall
        $hppPayload = ['items' => [['group_type' => 'bahan_baku', 'item_name' => 'Kopi', 'cost_idr' => 5000]]];
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)->assertRedirect();
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)->assertRedirect();
        $this->actingAs($user)->put("/app/produk/{$product->id}/hpp", $hppPayload)
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=hpp');

        // 3) Menu 3 Penjualan & Refund: 2x catat sukses, ke-3 paywall
        $this->actingAs($user)->post('/app/penjualan/terjual', ['sale_date' => today()->toDateString(), 'product_id' => $product->id, 'qty' => 2])->assertRedirect();
        $this->actingAs($user)->post('/app/penjualan/refund', ['sale_date' => today()->toDateString(), 'item_note' => 'Es Kopi', 'customer_name' => 'Ani', 'order_number' => '#1', 'manual_refund_idr' => 12000])->assertRedirect();
        $this->actingAs($user)->post('/app/penjualan/terjual', ['sale_date' => today()->toDateString(), 'product_id' => $product->id, 'qty' => 1])
            ->assertRedirect('/app/langganan?reason=quota_exceeded&feature=sales');

        // 4) Menu 4 Arus Kas: 2x entri sukses, ke-3 paywall
        $entryPayload = ['cash_date' => today()->toDateString(), 'entry_type' => 'keluar', 'expense_category' => 'operational', 'description' => 'Es Batu', 'qty' => 1, 'unit_choice' => 'Pack', 'amount_idr' => 5000];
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

        // Laba Menu 3 = 500.000 - 350.000 - 20.000 - 25.000 = 105.000 (Belanja Bahan 50rb tidak dobel potong)
        $this->assertSame(105000, $sumYesterday['pendapatan_bersih_usaha']);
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

        // ShopeeFood hanya boleh pilih salah satu Voucher Eksklusif (Standar ATAU Premium+)
        $standar = Campaign::query()->where('code', 'voucher_standar')->firstOrFail();
        $premium = Campaign::query()->where('code', 'voucher_premium')->firstOrFail();
        $flash = Campaign::query()->where('code', 'flash_sale')->firstOrFail();

        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$standar->id, $premium->id],
        ])->assertSessionHas('error');

        $this->postJson('/demo/hitung', [
            'product_name' => 'Pudding Mangga',
            'hpp_idr' => 7000,
            'offline_idr' => 15000,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$standar->id, $premium->id],
        ])->assertStatus(422);

        // Salah satu Voucher Eksklusif + Flash Sale tetap valid di ShopeeFood
        $this->actingAs($user)->post('/app/hitung-cepat', [
            'product_id' => $menu->id,
            'platform_code' => 'shopeefood',
            'campaign_ids' => [$premium->id, $flash->id],
        ])->assertRedirect();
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

        // Halaman Tambah Menu punya link langsung Input HPP / Detail di bawah menu
        $this->actingAs($user)->get('/app/produk')
            ->assertOk()
            ->assertSee('Input HPP')
            ->assertSee('Detail');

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
        ])->assertRedirect("/app/produk/{$menu->id}/hpp");

        $this->assertSame(3914, $menu->fresh()->cached_hpp_idr);
        $this->assertDatabaseHas('product_hpp_items', [
            'product_id' => $menu->id,
            'item_name' => 'Minyak ayam',
            'unit_name' => 'ml',
            'cost_idr' => 600,
        ]);

        // Halaman Penjualan: label baru, tanpa card terpisah Produk Direfund, ada tab Setting di bottom nav, dan bebas kelas bold
        $salesPage = $this->actingAs($user)->get('/app/penjualan');
        $salesPage->assertOk()
            ->assertSee('Pendapatan Omzet Harian')
            ->assertSee('Catatan Omzet Terjual')
            ->assertSee('Potongan Operasional (Dari Arus Kas)')
            ->assertSee('Menu Direfund')
            ->assertSee('Setting')
            ->assertDontSee('Produk Direfund (Card Terpisah)')
            ->assertDontSee('Pendapatan Bersih Harian')
            ->assertDontSee('Catatan Produk Terjual (Bersih)')
            ->assertDontSee('font-bold')
            ->assertDontSee('font-extrabold')
            ->assertDontSee('font-semibold');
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
        ]);
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        \Illuminate\Support\Facades\Http::fake([
            'https://api.mayar.id/hl/v1/invoice/create' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-mayar-uuid-001',
                    'transactionId' => 'trx-mayar-uuid-001',
                    'link' => 'https://vexahostcloud.myr.id/invoices/abc123',
                ],
            ], 200),
            'https://api.mayar.id/hl/v1/invoice/inv-mayar-uuid-001' => \Illuminate\Support\Facades\Http::sequence()
                ->push([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'inv-mayar-uuid-001',
                        'status' => 'closed',
                        'transactions' => [['id' => 'tx-created', 'status' => 'created']],
                    ],
                ], 200)
                ->push([
                    'statusCode' => 200,
                    'messages' => 'success',
                    'data' => [
                        'id' => 'inv-mayar-uuid-001',
                        'status' => 'paid',
                        'paymentUrl' => 'https://vexahostcloud.myr.id/invoices/abc123',
                        'transactions' => [['id' => 'trx-mayar-uuid-001', 'status' => 'paid']],
                    ],
                ], 200),
        ]);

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

        // Buat tagihan Mayar
        $this->actingAs($user)->post('/app/langganan/qris')->assertRedirect();

        $sub = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('mayar', $sub->gateway_provider);
        $this->assertSame('inv-mayar-uuid-001', $sub->gateway_reference);
        $this->assertSame('https://vexahostcloud.myr.id/invoices/abc123', $sub->qris_payload);

        // Unauthorized webhook wajib 401
        $this->postJson('/webhooks/qris/mayar', ['event' => 'payment.received'])
            ->assertStatus(401);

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

        // Klaim payment.received saat GET /invoice/{id} Mayar masih closed/created wajib ditolak agar tidak lunas palsu
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'trx-bogus-001',
                    'paymentLinkId' => 'inv-mayar-uuid-001',
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'verified_paid' => false]);

        $this->assertNotSame('paid', $sub->fresh()->status->value);
        $this->assertFalse($user->fresh()->isProActive());

        // Webhook payment.received asli pakai header x-callback-token mengaktifkan Pro idempoten
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'trx-mayar-uuid-001',
                    'paymentLinkId' => 'inv-mayar-uuid-001',
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame('paid', $sub->fresh()->status->value);
        $this->assertTrue($user->fresh()->isProActive());

        // Replay event yang sama terdeteksi duplikat idempoten
        $this->withHeaders(['x-callback-token' => 'test_mayar_webhook_secret'])
            ->postJson('/webhooks/qris/mayar', [
                'event' => 'payment.received',
                'data' => [
                    'id' => 'trx-mayar-uuid-001',
                    'paymentLinkId' => 'inv-mayar-uuid-001',
                    'status' => true,
                    'extraData' => ['invoice_code' => $sub->invoice_code],
                ],
            ])
            ->assertOk()
            ->assertJson(['ok' => true, 'duplicate' => true]);
    }

    public function test_mayar_merchant_slug_override_rewrites_old_subdomain_on_create_and_pending_reuse(): void
    {
        config([
            'services.qris.default_gateway' => 'mayar',
            'services.qris.mayar.api_key' => 'test_mayar_jwt_key',
            'services.qris.mayar.merchant_slug' => 'rinciin',
            'services.qris.mayar.base_url' => 'https://api.mayar.id/hl/v1',
        ]);
        \App\Models\AppSetting::setValue('active_qris_gateway', 'mayar');

        \Illuminate\Support\Facades\Http::fake([
            'https://api.mayar.id/hl/v1/invoice/create' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-slug-001',
                    'paymentUrl' => 'https://vexahostcloud.myr.id/invoices/3thqxjaoem',
                    'link' => '3thqxjaoem',
                ],
            ], 200),
            'https://api.mayar.id/hl/v1/invoice/inv-slug-001' => \Illuminate\Support\Facades\Http::response([
                'statusCode' => 200,
                'messages' => 'success',
                'data' => [
                    'id' => 'inv-slug-001',
                    'status' => 'unpaid',
                    'transactions' => [],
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

        // Tagihan baru wajib langsung memakai rinciin.myr.id meski Mayar mengembalikan host lama
        $this->actingAs($user)->post('/app/langganan/qris')->assertRedirect();
        $created = \App\Models\Subscription::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertSame('https://rinciin.myr.id/invoices/3thqxjaoem', $created->qris_payload);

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

        // Reuse via POST /app/langganan/qris juga tetap mempertahankan rinciin.myr.id dan membersihkan host lama
        $stale->update(['qris_payload' => 'https://vexahostcloud.myr.id/invoices/stalexyz']);
        $this->actingAs($user)->post('/app/langganan/qris')->assertRedirect("/app/langganan/qris/{$stale->id}");
        $this->assertSame('https://rinciin.myr.id/invoices/stalexyz', $stale->fresh()->qris_payload);
    }
}
