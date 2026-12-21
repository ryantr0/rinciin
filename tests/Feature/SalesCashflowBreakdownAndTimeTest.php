<?php

namespace Tests\Feature;

use App\Enums\PlanStatus;
use App\Models\BusinessProfile;
use App\Models\CashflowEntry;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCashflowBreakdownAndTimeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
    }

    public function test_sales_linked_to_cashflow_platform_breakdown_optional_qty_notes_time_and_card_colors(): void
    {
        $user = User::query()->create([
            'name' => 'Test Merchant Ledger',
            'whatsapp_number' => '6281234500999',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $store = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Nusantara',
            'is_default' => true,
        ]);

        $ayam = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Ayam Bakar Madu',
            'category' => 'Lauk',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 12000,
        ]);

        $esTeh = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Es Teh Manis',
            'category' => 'Minuman',
            'offline_price_idr' => 6000,
            'cached_hpp_idr' => 2000,
        ]);

        $today = today()->toDateString();

        // 1. Catat penjualan ShopeeFood (#SPF-701) & GrabFood (#GRB-88) dengan jam eksplisit
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'sale_time' => '13:45',
            'order_number' => '#SPF-701',
            'platform_code' => 'shopeefood',
            'items' => [
                ['product_id' => $ayam->id, 'qty' => 2],
                ['product_id' => $esTeh->id, 'qty' => 2],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'sale_time' => '14:15',
            'order_number' => '#GRB-88',
            'platform_code' => 'grabfood',
            'items' => [
                ['product_id' => $ayam->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        // Catat refund terpisah untuk kontras card hijau vs merah
        $this->actingAs($user)->post(route('app.refunds.store'), [
            'business_profile_id' => $store->id,
            'sale_date' => $today,
            'sale_time' => '15:05',
            'order_number' => '#GOF-19',
            'customer_name' => 'Budi',
            'platform_code' => 'gofood',
            'manual_refund_idr' => 25000,
            'items' => [
                ['product_id' => $ayam->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $spfSale = DailySale::query()->where('order_number', '#SPF-701')->firstOrFail();
        $refund = DailyRefund::query()->where('order_number', '#GOF-19')->firstOrFail();
        $this->assertSame('13:45', $spfSale->sale_time);
        $this->assertSame('15:05', $refund->sale_time);

        // Penjualan index: per-platform breakdown netral, realtime clock, input jam, card INPUT Terjual hijau vs Refund merah
        $salesPage = $this->actingAs($user)->get(route('app.sales.index', ['date' => $today]));
        $salesPage->assertOk()
            ->assertSee('Rincian Pendapatan per Platform')
            ->assertSee('ShopeeFood')
            ->assertSee('GrabFood')
            ->assertSee('+Rp 62.000')
            ->assertSee('+Rp 25.000')
            ->assertSee('13:45 WIB')
            ->assertSee('14:15 WIB')
            ->assertSee('15:05 WIB')
            ->assertSee('Jam Transaksi')
            ->assertSee('Jam Refund')
            ->assertSee('name="sale_time"', false)
            ->assertSee('bg-[#DCFCE7] rounded-2xl border-2 border-[#16A34A]', false)
            ->assertSee('bg-[#FEE2E2] rounded-2xl border-2 border-[#DC2626]', false)
            ->assertDontSee('fmt(estimasiOmzet)', false)
            ->assertDontSee('placeholder="', false);

        // Hitung Cepat & Landing bebas Promo Mandiri
        $this->actingAs($user)->get(route('app.calculator.index'))
            ->assertOk()
            ->assertSee('Iklan &amp; Layanan Lainnya', false)
            ->assertDontSee('Promo Mandiri');
        $this->get('/')
            ->assertOk()
            ->assertSee('Iklan &amp; Layanan Lainnya', false)
            ->assertDontSee('Promo Mandiri');

        // Edit penjualan & refund menyimpan sale_time baru
        $this->actingAs($user)->put(route('app.sales.update', $spfSale), [
            'sale_time' => '13:50',
            'order_number' => '#SPF-701',
            'platform_code' => 'shopeefood',
            'qty' => 2,
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));
        $this->assertSame('13:50', $spfSale->fresh()->sale_time);

        // 2. Arus Kas: input Pengeluaran TANPA qty & satuan (opsional) dengan Nama Pengeluaran + Deskripsi + Jam
        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store->id,
            'cash_date' => $today,
            'transacted_time' => '16:20',
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Token Listrik Dapur',
            'notes' => 'Isi token meteran utama warung bulan ini',
            'qty' => '',
            'unit_choice' => '',
            'amount_idr' => 100000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $today]));

        // Input Uang Masuk tambahan dari ShopeeFood (e.g. bonus/insentif) tanpa qty
        $this->actingAs($user)->post(route('app.cashflow.store'), [
            'business_profile_id' => $store->id,
            'cash_date' => $today,
            'transacted_time' => '17:00',
            'entry_type' => 'masuk',
            'platform_code' => 'shopeefood',
            'description' => 'Insentif Merchant ShopeeFood',
            'notes' => 'Bonus target order harian',
            'amount_idr' => 30000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $today]));

        $expense = CashflowEntry::query()->where('description', 'Token Listrik Dapur')->firstOrFail();
        $this->assertNull($expense->qty);
        $this->assertNull($expense->unit_name);
        $this->assertSame('16:20', $expense->transacted_time);
        $this->assertSame('Isi token meteran utama warung bulan ini', $expense->notes);

        // Halaman Arus Kas: omzet penjualan terhubung (#SPF-701, #GRB-88), platform income breakdown, nama pengeluaran & deskripsi, jam
        $cashflowPage = $this->actingAs($user)->get(route('app.cashflow.index', ['date' => $today]));
        $cashflowPage->assertOk()
            ->assertSee('Rincian Pemasukan per Platform')
            ->assertSee('Penjualan Terhubung')
            ->assertSee('#SPF-701')
            ->assertSee('#GRB-88')
            ->assertSee('Jual Rp 62.000 (1 order)')
            ->assertSee('Kas Rp 30.000 (1x)')
            ->assertSee('+Rp 92.000') // 62.000 penjualan + 30.000 insentif ShopeeFood
            ->assertSee('Token Listrik Dapur')
            ->assertSee('Isi token meteran utama warung bulan ini')
            ->assertSee('16:20 WIB')
            ->assertSee('17:00 WIB')
            ->assertSee('3. Nama Pengeluaran')
            ->assertSee('Deskripsi (Opsional)')
            ->assertSee('Kuantitas / Qty (Opsional)')
            ->assertSee('name="transacted_time"', false)
            ->assertSee('name="notes"', false)
            ->assertDontSee('placeholder="', false);

        // Edit cashflow tetap menjaga qty opsional
        $editPage = $this->actingAs($user)->get(route('app.cashflow.entry.edit', $expense));
        $editPage->assertOk()
            ->assertSee('Nama Pengeluaran')
            ->assertSee('Deskripsi (Opsional)')
            ->assertSee('Jam Transaksi')
            ->assertDontSee('placeholder="', false);

        $this->actingAs($user)->put(route('app.cashflow.update', $expense), [
            'cash_date' => $today,
            'transacted_time' => '16:25',
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Token Listrik Dapur Utama',
            'notes' => 'Diperbarui setelah cek struk',
            'qty' => '',
            'unit_name' => '',
            'amount_idr' => 105000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $today]));

        $expense->refresh();
        $this->assertNull($expense->qty);
        $this->assertNull($expense->unit_name);
        $this->assertSame('16:25', $expense->transacted_time);
        $this->assertSame('Diperbarui setelah cek struk', $expense->notes);

        // Export CSV & PDF menyertakan penjualan terhubung dan deskripsi cashflow
        $csv = $this->actingAs($user)->get(route('app.cashflow.export.csv', ['date' => $today]));
        $csv->assertOk();
        $csvText = $csv->streamedContent();
        $this->assertStringContainsString('#SPF-701', $csvText);
        $this->assertStringContainsString('Token Listrik Dapur Utama - Diperbarui setelah cek struk', $csvText);
    }

    public function test_multi_menu_order_stays_unified_after_editing_platform_or_blank_order_id_and_cashflow_income_is_green(): void
    {
        $user = User::query()->create([
            'name' => 'Yudhis Merchant',
            'whatsapp_number' => '6281234500777',
            'plan_status' => PlanStatus::Pro,
            'plan_tier' => User::PLAN_TIER_PRO_PLUS,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $store = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Bakmi Yudhis',
            'is_default' => true,
        ]);

        $mie = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Mie Ayam Original',
            'category' => 'Makanan',
            'offline_price_idr' => 13500,
            'cached_hpp_idr' => 9016,
        ]);

        $pangsit = Product::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Pangsit chili oil',
            'category' => 'Makanan',
            'offline_price_idr' => 13000,
            'cached_hpp_idr' => 6878,
        ]);

        $today = today()->toDateString();

        // Kasus 1 (Order 182): 2 menu disimpan Offline, lalu user edit 1 item ke ShopeeFood -> keduanya harus sinkron jadi 1 kartu!
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'sale_time' => '22:06',
            'order_number' => '182',
            'platform_code' => 'offline',
            'items' => [
                ['product_id' => $mie->id, 'qty' => 1],
                ['product_id' => $pangsit->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $order182Rows = DailySale::query()->where('order_number', '182')->orderBy('id')->get();
        $this->assertCount(2, $order182Rows);
        $this->assertNotNull($order182Rows[0]->order_group_key);
        $this->assertSame($order182Rows[0]->order_group_key, $order182Rows[1]->order_group_key);

        // Halaman edit menampilkan info sibling & checkbox sinkron order (checked by default)
        $this->actingAs($user)->get(route('app.sales.edit', $order182Rows[1]))
            ->assertOk()
            ->assertSee('Order ini berisi 2 menu')
            ->assertSee('name="apply_to_order"', false)
            ->assertDontSee('placeholder="', false);

        // Edit platform & jam pada salah satu item -> item sibling ikut tersinkron
        $this->actingAs($user)->put(route('app.sales.update', $order182Rows[1]), [
            'order_number' => '182',
            'sale_time' => '22:08',
            'platform_code' => 'shopeefood',
            'qty' => 1,
            'apply_to_order' => '1',
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $order182Fresh = DailySale::query()->where('order_number', '182')->orderBy('id')->get();
        $this->assertSame(['shopeefood', 'shopeefood'], $order182Fresh->pluck('platform_code')->all());
        $this->assertSame(['22:08', '22:08'], $order182Fresh->pluck('sale_time')->all());

        // Kasus 2 (Order 184): 2 menu disimpan TANPA Order ID -> tetap 1 kartu via order_group_key, lalu diisi Order ID 184 -> keduanya terisi 184!
        $this->actingAs($user)->post(route('app.sales.store'), [
            'sale_date' => $today,
            'sale_time' => '12:52',
            'order_number' => '',
            'platform_code' => 'shopeefood',
            'items' => [
                ['product_id' => $mie->id, 'qty' => 1],
                ['product_id' => $pangsit->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $blankOrderRows = DailySale::query()->whereNull('order_number')->orderBy('id')->get();
        $this->assertCount(2, $blankOrderRows);
        $this->assertSame($blankOrderRows[0]->order_group_key, $blankOrderRows[1]->order_group_key);

        // Sebelum diisi Order ID pun sudah jadi 1 kartu (total 2 order: 182 + batch tanpa ID)
        $this->actingAs($user)->get(route('app.cashflow.index', ['date' => $today]))
            ->assertOk()
            ->assertSee('Penjualan Terhubung (2 order · 4 porsi)')
            ->assertSee('2 menu · 2 porsi')
            ->assertSee('bg-[#F0FDF4] border border-[#BBF7D0]', false);

        // Isi Order ID 184 di salah satu item -> sibling ikut dapat Order ID 184
        $this->actingAs($user)->put(route('app.sales.update', $blankOrderRows[1]), [
            'order_number' => '184',
            'sale_time' => '12:52',
            'platform_code' => 'shopeefood',
            'qty' => 1,
            'apply_to_order' => '1',
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $order184Fresh = DailySale::query()->where('order_number', '184')->orderBy('id')->get();
        $this->assertCount(2, $order184Fresh);

        // Di Penjualan & Arus Kas keduanya tampil utuh sebagai 2 order (masing-masing 2 menu · 2 porsi), bukan 4 kartu terpisah
        $this->actingAs($user)->get(route('app.sales.index', ['date' => $today]))
            ->assertOk()
            ->assertSee('182')
            ->assertSee('184')
            ->assertSee('2 menu · 2 porsi')
            ->assertSee('+Rp 26.500');

        $cashflowPage = $this->actingAs($user)->get(route('app.cashflow.index', ['date' => $today]));
        $cashflowPage->assertOk()
            ->assertSee('Penjualan Terhubung (2 order · 4 porsi)')
            ->assertSee('182')
            ->assertSee('184')
            ->assertSee('2 menu · 2 porsi')
            ->assertSee('bg-[#F0FDF4] border border-[#BBF7D0]', false)
            ->assertDontSee('bg-[#FAFAFA] hover:bg-[#FFF7ED]', false);

        // Kasus 3: Jika user sengaja uncheck apply_to_order (0), hanya item yang diedit yang berpindah platform
        $this->actingAs($user)->put(route('app.sales.update', $order184Fresh[1]), [
            'order_number' => '184',
            'sale_time' => '12:52',
            'platform_code' => 'grabfood',
            'qty' => 1,
            'apply_to_order' => '0',
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $this->assertSame('shopeefood', $order184Fresh[0]->fresh()->platform_code);
        $this->assertSame('grabfood', $order184Fresh[1]->fresh()->platform_code);

        // Kasus 4: Multi-menu Refund juga sinkron saat platform/order diubah
        $this->actingAs($user)->post(route('app.refunds.store'), [
            'business_profile_id' => $store->id,
            'sale_date' => $today,
            'sale_time' => '21:10',
            'order_number' => 'RF-182',
            'customer_name' => 'Yudhis',
            'platform_code' => 'offline',
            'manual_refund_idr' => 26500,
            'items' => [
                ['product_id' => $mie->id, 'qty' => 1],
                ['product_id' => $pangsit->id, 'qty' => 1],
            ],
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $refundRows = DailyRefund::query()->where('order_number', 'RF-182')->orderBy('id')->get();
        $this->assertCount(2, $refundRows);
        $this->assertSame($refundRows[0]->order_group_key, $refundRows[1]->order_group_key);

        $this->actingAs($user)->put(route('app.refunds.update', $refundRows[0]), [
            'product_id' => $mie->id,
            'qty' => 1,
            'customer_name' => 'Yudhis',
            'order_number' => 'RF-182',
            'platform_code' => 'shopeefood',
            'sale_time' => '21:15',
            'manual_refund_idr' => 13500,
            'apply_to_order' => '1',
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $refundFresh = DailyRefund::query()->where('order_number', 'RF-182')->orderBy('id')->get();
        $this->assertSame(['shopeefood', 'shopeefood'], $refundFresh->pluck('platform_code')->all());
        $this->assertSame(['21:15', '21:15'], $refundFresh->pluck('sale_time')->all());
    }

    public function test_menu_category_can_be_edited_synced_across_products_and_isolated_per_store(): void
    {
        $user = User::query()->create([
            'name' => 'Owner Kategori',
            'whatsapp_number' => '6281990001122',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $storeA = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Outlet Utama',
            'is_default' => true,
        ]);

        $storeB = BusinessProfile::query()->create([
            'user_id' => $user->id,
            'business_name_optional' => 'Outlet Cabang',
            'is_default' => false,
        ]);

        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Minuman Dingin',
            ])
            ->assertOk()
            ->assertJsonPath('category', 'Minuman Dingin');

        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Makanan Berat',
            ])
            ->assertOk();

        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'business_profile_id' => $storeB->id,
                'name' => 'Minuman Dingin',
            ])
            ->assertOk();

        $prodA1 = Product::query()->create([
            'business_profile_id' => $storeA->id,
            'name' => 'Es Teh Jumbo',
            'category' => 'Minuman Dingin',
            'offline_price_idr' => 7000,
            'cached_hpp_idr' => 2500,
        ]);

        $prodA2 = Product::query()->create([
            'business_profile_id' => $storeA->id,
            'name' => 'Es Jeruk Segar',
            'category' => 'minuman dingin',
            'offline_price_idr' => 10000,
            'cached_hpp_idr' => 4000,
            'is_active' => false,
        ]);

        $prodB = Product::query()->create([
            'business_profile_id' => $storeB->id,
            'name' => 'Es Teh Cabang',
            'category' => 'Minuman Dingin',
            'offline_price_idr' => 8000,
            'cached_hpp_idr' => 3000,
        ]);

        // UI /app/produk dan /app/produk/{id}/ubah menampilkan kontrol Ubah & Hapus Kategori tanpa placeholder atau quote bocor di x-data
        $this->actingAs($user)->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('Ubah Kategori')
            ->assertSee('Hapus Kategori')
            ->assertSee('Ubah Nama Kategori:')
            ->assertSee(route('app.products.categories.update'), false)
            ->assertSee(route('app.products.categories.destroy'), false)
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('fixed inset-0', false)
            ->assertDontSee('Kategori "${', false);

        $this->actingAs($user)->get(route('app.products.edit', $prodA1))
            ->assertOk()
            ->assertSee('Ubah Kategori')
            ->assertSee('Hapus Kategori')
            ->assertSee(route('app.products.categories.update'), false)
            ->assertSee(route('app.products.categories.destroy'), false)
            ->assertDontSee('placeholder="', false)
            ->assertDontSee('Kategori "${', false);

        // Tolak duplikasi kategori lain yang sudah ada di toko yang sama
        $this->actingAs($user)
            ->putJson(route('app.products.categories.update'), [
                'business_profile_id' => $storeA->id,
                'old_name' => 'Minuman Dingin',
                'new_name' => 'makanan berat',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);

        // Berhasil ubah nama kategori di store A & otomatis sinkron ke seluruh menu store A (termasuk nonaktif), tanpa menyentuh store B
        $this->actingAs($user)
            ->putJson(route('app.products.categories.update'), [
                'business_profile_id' => $storeA->id,
                'old_name' => 'Minuman Dingin',
                'new_name' => 'Minuman   Segar',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('old_category', 'Minuman Dingin')
            ->assertJsonPath('category', 'Minuman Segar')
            ->assertJsonPath('categories', ['Minuman Segar', 'Makanan Berat']);

        $this->assertSame('Minuman Segar', $prodA1->fresh()->category);
        $this->assertSame('Minuman Segar', $prodA2->fresh()->category);
        $this->assertSame('Minuman Dingin', $prodB->fresh()->category);

        // IDOR guard: user lain tidak bisa ubah atau hapus kategori milik owner
        $intruder = User::query()->create([
            'name' => 'Intruder',
            'whatsapp_number' => '6281990009999',
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addMonth(),
        ]);
        BusinessProfile::query()->create([
            'user_id' => $intruder->id,
            'business_name_optional' => 'Toko Lain',
            'is_default' => true,
        ]);

        $this->actingAs($intruder)
            ->putJson(route('app.products.categories.update'), [
                'business_profile_id' => $storeA->id,
                'old_name' => 'Minuman Segar',
                'new_name' => 'Dibajak',
            ])
            ->assertForbidden();

        $this->actingAs($intruder)
            ->deleteJson(route('app.products.categories.destroy'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Minuman Segar',
                'replacement_category' => 'Makanan Berat',
            ])
            ->assertForbidden();

        $this->assertSame('Minuman Segar', $prodA1->fresh()->category);

        // Hapus kategori kosong langsung berhasil
        $this->actingAs($user)
            ->postJson(route('app.products.categories.store'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Kategori Kosong',
            ])
            ->assertOk();

        $this->actingAs($user)
            ->deleteJson(route('app.products.categories.destroy'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Kategori Kosong',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('moved_count', 0)
            ->assertJsonPath('categories', ['Minuman Segar', 'Makanan Berat']);

        // Hapus kategori yang masih dipakai tanpa kategori pengganti ditolak (422 needs_replacement=true)
        $this->actingAs($user)
            ->deleteJson(route('app.products.categories.destroy'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Minuman Segar',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false)
            ->assertJsonPath('needs_replacement', true)
            ->assertJsonPath('affected_count', 2)
            ->assertJsonPath('alternatives', ['Makanan Berat']);

        // Hapus kategori yang masih dipakai + kategori pengganti -> semua menu store A pindah atomik, store B tidak tersentuh
        $this->actingAs($user)
            ->deleteJson(route('app.products.categories.destroy'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Minuman Segar',
                'replacement_category' => 'Makanan Berat',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('deleted_category', 'Minuman Segar')
            ->assertJsonPath('replacement_category', 'Makanan Berat')
            ->assertJsonPath('moved_count', 2)
            ->assertJsonPath('categories', ['Makanan Berat']);

        $this->assertSame('Makanan Berat', $prodA1->fresh()->category);
        $this->assertSame('Makanan Berat', $prodA2->fresh()->category);
        $this->assertSame('Minuman Dingin', $prodB->fresh()->category);

        // Tidak boleh menghapus satu-satunya kategori tersisa yang masih dipakai menu
        $this->actingAs($user)
            ->deleteJson(route('app.products.categories.destroy'), [
                'business_profile_id' => $storeA->id,
                'name' => 'Makanan Berat',
            ])
            ->assertStatus(422)
            ->assertJsonPath('ok', false);
        $this->assertSame('Makanan Berat', $prodA1->fresh()->category);
    }

    public function test_subscribed_merchant_has_instant_hpp_button_when_adding_menu(): void
    {
        $proMaxUser = User::query()->create([
            'name' => 'Owner Pro Max',
            'whatsapp_number' => '6281333000111',
            'plan_status' => PlanStatus::Pro,
            'plan_tier' => User::PLAN_TIER_PRO_MAX,
            'pro_expires_at' => now()->addMonth(),
        ]);

        $store = BusinessProfile::query()->create([
            'user_id' => $proMaxUser->id,
            'business_name_optional' => 'Yola Food',
            'is_default' => true,
        ]);
        \App\Models\MenuCategory::query()->create([
            'business_profile_id' => $store->id,
            'name' => 'Cemilan',
            'sort_order' => 1,
        ]);

        // 1. Subscribed Pro Max user sees direct "Simpan & Tambah Rincian HPP ->" button in Tambah Menu
        $this->actingAs($proMaxUser)
            ->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('Simpan &amp; Tambah Rincian HPP', false)
            ->assertSee('name="after_save"', false);

        // 2. Submitting with after_save=hpp saves menu and redirects straight to Rincian HPP Lengkap (from=index)
        $response = $this->actingAs($proMaxUser)->post(route('app.products.store'), [
            'business_profile_id' => $store->id,
            'name' => 'Wonton Chili Oil',
            'category' => 'Cemilan',
            'offline_price_idr' => 20000,
            'after_save' => 'hpp',
        ]);

        $product = Product::query()
            ->where('business_profile_id', $store->id)
            ->where('name', 'Wonton Chili Oil')
            ->firstOrFail();

        $response->assertRedirect(route('app.products.hpp.edit', [
            'product' => $product,
            'from' => 'index',
        ]));

        // 3. Pro (base tier, without Pro+ / Trial) sees Paket Pro+ lock and posting after_save=hpp routes to paywall safely
        $proBaseUser = User::query()->create([
            'name' => 'Owner Pro Base',
            'whatsapp_number' => '6281333000222',
            'plan_status' => PlanStatus::Pro,
            'plan_tier' => User::PLAN_TIER_PRO,
            'pro_expires_at' => now()->addMonth(),
        ]);
        $baseStore = BusinessProfile::query()->create([
            'user_id' => $proBaseUser->id,
            'business_name_optional' => 'Warung Base',
            'is_default' => true,
        ]);
        \App\Models\MenuCategory::query()->create([
            'business_profile_id' => $baseStore->id,
            'name' => 'Utama',
            'sort_order' => 1,
        ]);

        $this->actingAs($proBaseUser)
            ->get(route('app.products.index'))
            ->assertOk()
            ->assertSee('Paket Pro+')
            ->assertDontSee('name="after_save"', false);

        $this->actingAs($proBaseUser)
            ->post(route('app.products.store'), [
                'business_profile_id' => $baseStore->id,
                'name' => 'Nasi Goreng',
                'category' => 'Utama',
                'offline_price_idr' => 18000,
                'after_save' => 'hpp',
            ])
            ->assertRedirect(route('app.billing.paywall', [
                'reason' => 'plan_upgrade',
                'feature' => \App\Services\Billing\EntitlementService::FEATURE_HPP,
                'tier' => User::PLAN_TIER_PRO_PLUS,
            ]));
    }
}
