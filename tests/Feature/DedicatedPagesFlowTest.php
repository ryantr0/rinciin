<?php

namespace Tests\Feature;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Admin;
use App\Models\BusinessProfile;
use App\Models\Campaign;
use App\Models\CashflowEntry;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\RinciinCoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DedicatedPagesFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RinciinCoreSeeder::class);
    }

    public function test_public_docs_uses_dedicated_search_page_without_modal(): void
    {
        $index = $this->get(route('docs.index'))->assertOk();
        $index->assertSee(route('docs.search.page'), false);
        $index->assertDontSee('fixed inset-0', false);
        $index->assertDontSee('docsSearchModal', false);

        $search = $this->get(route('docs.search.page', ['q' => 'boncos']))->assertOk();
        $search->assertSee(route('docs.index'), false);
        $search->assertSee('Kembali ke Dokumentasi', false);
        $search->assertDontSee('fixed inset-0', false);
        $search->assertDontSee('confirm(', false);
    }

    public function test_merchant_dedicated_detail_edit_and_delete_pages_work_with_back_buttons_and_idor_guards(): void
    {
        $user = User::create([
            'whatsapp_number' => '628123450001',
            'full_name_optional' => 'Budi Pemilik',
            'email_optional' => 'budi@example.com',
            'whatsapp_verified_at' => now(),
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(30),
        ]);

        $profile = BusinessProfile::create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Budi Pusat',
            'is_default' => true,
        ]);

        $secondProfile = BusinessProfile::create([
            'user_id' => $user->id,
            'business_name_optional' => 'Warung Budi Cabang 2',
            'is_default' => false,
        ]);

        $product = Product::create([
            'business_profile_id' => $profile->id,
            'name' => 'Ayam Bakar Spesial',
            'category' => 'Makanan',
            'offline_price_idr' => 25000,
            'cached_hpp_idr' => 14000,
            'is_boncos' => false,
            'is_active' => true,
            'is_sample' => false,
        ]);

        $today = now()->toDateString();

        $sale = DailySale::create([
            'business_profile_id' => $profile->id,
            'product_id' => $product->id,
            'product_name_snapshot' => $product->name,
            'sale_date' => $today,
            'qty' => 5,
            'unit_offline_price_idr' => 25000,
            'unit_hpp_idr' => 14000,
            'total_omzet_idr' => 125000,
            'total_profit_idr' => 55000,
        ]);

        $refund = DailyRefund::create([
            'business_profile_id' => $profile->id,
            'product_id' => $product->id,
            'sale_date' => $today,
            'item_note' => 'Ayam Bakar Spesial (1 porsi)',
            'qty' => 1,
            'customer_name' => 'Siti',
            'order_number' => 'ORD-001',
            'manual_refund_idr' => 25000,
        ]);

        $entry = CashflowEntry::create([
            'business_profile_id' => $profile->id,
            'cash_date' => $today,
            'entry_type' => CashflowEntryType::Keluar,
            'expense_category' => CashflowExpenseCategory::Operational,
            'platform_code' => 'offline',
            'description' => 'Beli Gas Elpiji 3 Kg',
            'qty' => 2,
            'unit_name' => 'Tabung',
            'is_custom_unit' => true,
            'amount_idr' => 44000,
        ]);

        // Ensure no modals or confirm() popups on main merchant list pages
        foreach ([
            route('app.products.index'),
            route('app.sales.index', ['date' => $today]),
            route('app.cashflow.index', ['date' => $today]),
            route('app.profile.edit'),
        ] as $listUrl) {
            $resp = $this->actingAs($user)->get($listUrl)->assertOk();
            $resp->assertDontSee('fixed inset-0', false);
            $resp->assertDontSee('confirm(', false);
        }

        // Products detail, edit, update, delete confirmation
        $this->actingAs($user)->get(route('app.products.show', $product))
            ->assertOk()
            ->assertSee(route('app.products.index'), false)
            ->assertSee(route('app.products.edit', $product), false)
            ->assertSee(route('app.products.delete', $product), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.products.edit', $product))
            ->assertOk()
            ->assertSee(route('app.products.show', $product), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->put(route('app.products.update', $product), [
            'name' => 'Ayam Bakar Madu',
            'category' => 'Makanan',
            'offline_price_idr' => 27000,
        ])->assertRedirect(route('app.products.show', $product));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Ayam Bakar Madu',
            'offline_price_idr' => 27000,
        ]);

        $this->actingAs($user)->get(route('app.products.delete', $product))
            ->assertOk()
            ->assertSee(route('app.products.show', $product), false)
            ->assertDontSee('fixed inset-0', false)
            ->assertDontSee('confirm(', false);

        // Sales & Refunds edit/delete pages
        $this->actingAs($user)->get(route('app.sales.edit', $sale))
            ->assertOk()
            ->assertSee(route('app.sales.index', ['date' => $today]), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->put(route('app.sales.update', $sale), ['qty' => 8])
            ->assertRedirect(route('app.sales.index', ['date' => $today]));

        $this->actingAs($user)->get(route('app.sales.delete', $sale))
            ->assertOk()
            ->assertSee(route('app.sales.index', ['date' => $today]), false)
            ->assertDontSee('confirm(', false);

        $this->actingAs($user)->get(route('app.refunds.edit', $refund))
            ->assertOk()
            ->assertSee(route('app.sales.index', ['date' => $today]), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->put(route('app.refunds.update', $refund), [
            'item_note' => 'Ayam Bakar Madu',
            'customer_name' => 'Siti Aminah',
            'order_number' => 'ORD-002',
            'manual_refund_idr' => 27000,
        ])->assertRedirect(route('app.sales.index', ['date' => $today]));

        $this->actingAs($user)->get(route('app.refunds.delete', $refund))
            ->assertOk()
            ->assertSee(route('app.sales.index', ['date' => $today]), false)
            ->assertDontSee('confirm(', false);

        // Cashflow opening balance, edit entry, delete confirmation
        $this->actingAs($user)->get(route('app.cashflow.opening.edit', ['date' => $today]))
            ->assertOk()
            ->assertSee(route('app.cashflow.index', ['date' => $today]), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.cashflow.entry.edit', $entry))
            ->assertOk()
            ->assertSee(route('app.cashflow.index', ['date' => $today]), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->put(route('app.cashflow.update', $entry), [
            'entry_type' => 'keluar',
            'expense_category' => 'operational',
            'platform_code' => 'offline',
            'description' => 'Beli Gas Elpiji Revisi',
            'qty' => 3,
            'unit_name' => 'Tabung',
            'amount_idr' => 66000,
        ])->assertRedirect(route('app.cashflow.index', ['date' => $today]));

        $this->actingAs($user)->get(route('app.cashflow.entry.delete', $entry))
            ->assertOk()
            ->assertSee(route('app.cashflow.index', ['date' => $today]), false)
            ->assertDontSee('confirm(', false);

        // Profile detail & business create, edit, delete confirmation
        $this->actingAs($user)->get(route('app.profile.detail'))
            ->assertOk()
            ->assertSee(route('app.profile.edit'), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.profile.businesses.create'))
            ->assertOk()
            ->assertSee(route('app.profile.edit'), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.profile.businesses.edit', $secondProfile))
            ->assertOk()
            ->assertSee(route('app.profile.edit'), false)
            ->assertDontSee('fixed inset-0', false);

        $this->actingAs($user)->get(route('app.profile.businesses.delete', $secondProfile))
            ->assertOk()
            ->assertSee(route('app.profile.edit'), false)
            ->assertDontSee('confirm(', false);

        // IDOR 403 guards for another merchant
        $otherUser = User::create([
            'whatsapp_number' => '628999990002',
            'full_name_optional' => 'Orang Lain',
            'whatsapp_verified_at' => now(),
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => now()->addDays(30),
        ]);
        BusinessProfile::create([
            'user_id' => $otherUser->id,
            'business_name_optional' => 'Usaha Orang Lain',
            'is_default' => true,
        ]);

        foreach ([
            route('app.products.show', $product),
            route('app.products.edit', $product),
            route('app.products.delete', $product),
            route('app.sales.edit', $sale),
            route('app.sales.delete', $sale),
            route('app.refunds.edit', $refund),
            route('app.refunds.delete', $refund),
            route('app.cashflow.entry.edit', $entry),
            route('app.cashflow.entry.delete', $entry),
            route('app.profile.businesses.edit', $secondProfile),
            route('app.profile.businesses.delete', $secondProfile),
        ] as $forbiddenUrl) {
            $this->actingAs($otherUser)->get($forbiddenUrl)->assertForbidden();
        }
    }

    public function test_admin_dedicated_pages_render_without_modals_and_redirect_cleanly(): void
    {
        $admin = Admin::create([
            'name' => 'Admin Rinciin',
            'email' => 'admin@rinciin.test',
            'password' => Hash::make('secret123'),
            'role' => 'superadmin',
        ]);

        $merchant = User::create([
            'whatsapp_number' => '628111222333',
            'full_name_optional' => 'Merchant Uji',
            'whatsapp_verified_at' => now(),
            'plan_status' => PlanStatus::Free,
        ]);

        BusinessProfile::create([
            'user_id' => $merchant->id,
            'business_name_optional' => 'Warung Uji',
            'is_default' => true,
        ]);

        $pendingSub = Subscription::create([
            'user_id' => $merchant->id,
            'invoice_code' => 'INV-PEND-001',
            'plan_code' => 'pro_monthly',
            'amount_idr' => 12000,
            'duration_days' => 30,
            'payment_method' => 'qris',
            'gateway_provider' => 'manual_static',
            'status' => SubscriptionStatus::Pending,
        ]);

        $paidSub = Subscription::create([
            'user_id' => $merchant->id,
            'invoice_code' => 'INV-PAID-002',
            'plan_code' => 'pro_monthly',
            'amount_idr' => 12000,
            'duration_days' => 30,
            'payment_method' => 'qris',
            'gateway_provider' => 'manual_static',
            'status' => SubscriptionStatus::Paid,
            'paid_at' => now(),
            'expires_at' => now()->addDays(30),
            'verification_note' => 'Mutasi terverifikasi',
        ]);

        $platform = Platform::query()->firstOrFail();
        $campaign = Campaign::query()->firstOrFail();

        $adminPages = [
            route('admin.merchants.index'),
            route('admin.merchants.show', $merchant),
            route('admin.merchants.action', [$merchant, 'extend']),
            route('admin.merchants.action', [$merchant, 'reset-quota']),
            route('admin.merchants.action', [$merchant, 'hapus-pdp']),
            route('admin.pricing.index'),
            route('admin.pricing.platform.edit', $platform),
            route('admin.pricing.campaign.edit', $campaign),
            route('admin.billing.index'),
            route('admin.billing.settings.edit'),
            route('admin.billing.show', $paidSub),
            route('admin.billing.approve.form', $pendingSub),
            route('admin.system.index'),
            route('admin.system.test-wa.form'),
        ];

        foreach ($adminPages as $url) {
            $res = $this->actingAs($admin, 'admin')->get($url)->assertOk();
            $res->assertDontSee('fixed inset-0', false);
            $res->assertDontSee('confirm(', false);
        }

        // Approving QRIS from dedicated page redirects to dedicated receipt/detail page
        $this->actingAs($admin, 'admin')
            ->post(route('admin.billing.approve', $pendingSub), [
                'reason_note' => 'Mutasi BCA Rp 12.000 cocok',
            ])
            ->assertRedirect(route('admin.billing.show', $pendingSub));

        // Extending Pro from dedicated action page redirects to merchant detail page
        $this->actingAs($admin, 'admin')
            ->post(route('admin.merchants.extend', $merchant), [
                'reason_note' => 'Bonus kompensasi kendala teknis',
            ])
            ->assertRedirect(route('admin.merchants.show', $merchant));
    }
}
