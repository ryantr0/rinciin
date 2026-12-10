<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAnalyticsController extends Controller
{
    public function acquisition(): View
    {
        $signups = User::query()
            ->whereNull('anonymized_at')
            ->selectRaw('acquisition_source, count(*) as total')
            ->groupBy('acquisition_source')
            ->pluck('total', 'acquisition_source');

        $paidAgg = DB::table('users')
            ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
            ->whereNull('users.anonymized_at')
            ->where('subscriptions.status', SubscriptionStatus::Paid->value)
            ->selectRaw('users.acquisition_source, count(distinct users.id) as paid_users, sum(subscriptions.amount_idr) as revenue_idr')
            ->groupBy('users.acquisition_source')
            ->get()
            ->keyBy('acquisition_source');

        $labels = User::acquisitionSourceLabels();
        $totalSignups = (int) $signups->sum();
        $totalBuyers = (int) collect($paidAgg)->sum('paid_users');
        $totalRevenue = (int) collect($paidAgg)->sum('revenue_idr');

        $buildRow = static function (string $label, int $daftar, int $bayar, int $rev) use ($totalSignups): array {
            return [
                'label' => $label,
                'pendaftar' => $daftar,
                'distribusi' => $totalSignups > 0 ? round(($daftar / $totalSignups) * 100, 1) : 0.0,
                'pembayar' => $bayar,
                'konversi' => $daftar > 0 ? round(($bayar / $daftar) * 100, 1) : 0.0,
                'revenue_idr' => $rev,
            ];
        };

        $channels = [];
        foreach ($labels as $code => $label) {
            $paidRow = $paidAgg->get($code);
            $channels[$code] = $buildRow(
                $label,
                (int) ($signups[$code] ?? 0),
                (int) ($paidRow->paid_users ?? 0),
                (int) ($paidRow->revenue_idr ?? 0)
            );
        }

        $unrecordedSignups = $totalSignups - array_sum(array_column($channels, 'pendaftar'));
        $unrecordedBuyers = $totalBuyers - array_sum(array_column($channels, 'pembayar'));
        $unrecordedRev = $totalRevenue - array_sum(array_column($channels, 'revenue_idr'));

        $otherDetails = User::query()
            ->whereNull('anonymized_at')
            ->where('acquisition_source', 'other')
            ->whereNotNull('acquisition_source_other')
            ->selectRaw('acquisition_source_other, count(*) as total')
            ->groupBy('acquisition_source_other')
            ->orderByDesc('total')
            ->limit(20)
            ->get();

        return view('admin.customers.acquisition', [
            'channels' => $channels,
            'unrecorded' => $buildRow('Belum dicatat', max(0, $unrecordedSignups), max(0, $unrecordedBuyers), max(0, $unrecordedRev)),
            'totalSignups' => $totalSignups,
            'totalBuyers' => $totalBuyers,
            'totalRevenue' => $totalRevenue,
            'conversionRate' => $totalSignups > 0 ? round(($totalBuyers / $totalSignups) * 100, 1) : 0.0,
            'maxBar' => max(1, $unrecordedSignups, ...array_column($channels, 'pendaftar')),
            'otherDetails' => $otherDetails,
        ]);
    }

    public function segments(EntitlementService $entitlement): View
    {
        $quotaLimit = $entitlement->freeQuotaLimit();
        $totalUsers = User::query()->whereNull('anonymized_at')->count();

        $withProducts = User::query()
            ->whereNull('anonymized_at')
            ->whereHas('businessProfiles.products', fn ($q) => $q->where('is_sample', false))
            ->count();

        $withActivity = User::query()
            ->whereNull('anonymized_at')
            ->where(function ($q): void {
                $q->whereHas('businessProfiles.priceCalculations')
                    ->orWhereHas('businessProfiles.dailySales')
                    ->orWhereHas('businessProfiles.cashflowEntries');
            })
            ->count();

        $exhaustedUsers = User::query()
            ->with('businessProfiles')
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Free)
            ->where(function ($q) use ($quotaLimit): void {
                $q->where('free_calc_used', '>=', $quotaLimit)
                    ->orWhere('free_hpp_used', '>=', $quotaLimit)
                    ->orWhere('free_sales_used', '>=', $quotaLimit)
                    ->orWhere('free_cashflow_used', '>=', $quotaLimit);
            })
            ->orderByDesc('last_active_at')
            ->limit(25)
            ->get();

        $expiringUsers = User::query()
            ->with('businessProfiles')
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->whereNotNull('pro_expires_at')
            ->whereBetween('pro_expires_at', [now(), now()->addDays(5)])
            ->orderBy('pro_expires_at')
            ->limit(25)
            ->get();

        $paidActiveUsers = User::query()
            ->whereNull('anonymized_at')
            ->where('plan_status', PlanStatus::Pro)
            ->count();

        return view('admin.customers.segments', [
            'funnel' => [
                'registered' => $totalUsers,
                'created_menu' => $withProducts,
                'active_feature' => $withActivity,
                'pro_active' => $paidActiveUsers,
            ],
            'quotaLimit' => $quotaLimit,
            'exhaustedUsers' => $exhaustedUsers,
            'expiringUsers' => $expiringUsers,
        ]);
    }

    public function boncosMonitor(): View
    {
        $boncosProducts = Product::query()
            ->with(['businessProfile.user'])
            ->where('is_boncos', true)
            ->whereHas('businessProfile.user', fn ($u) => $u->whereNull('anonymized_at'))
            ->selectRaw('products.*, (CAST(cached_hpp_idr AS SIGNED) - CAST(offline_price_idr AS SIGNED)) as loss_per_portion')
            ->orderByDesc('loss_per_portion')
            ->paginate(30);

        return view('admin.customers.boncos', [
            'boncosProducts' => $boncosProducts,
        ]);
    }
}
