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
}
