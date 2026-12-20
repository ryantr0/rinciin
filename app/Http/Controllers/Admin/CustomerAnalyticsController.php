<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\MarketingLink;
use App\Models\MarketingLinkClick;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerAnalyticsController extends Controller
{
    public function acquisition(Request $request): View
    {
        $preset = (string) $request->query('range', '30d');
        $selectedLinkId = (int) $request->query('link_id', 0);
        $selectedChannel = trim((string) $request->query('channel', 'semua'));

        $today = now()->endOfDay();
        if ($preset === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            try {
                $startDate = Carbon::parse((string) $request->query('start_date'))->startOfDay();
                $endDate = Carbon::parse((string) $request->query('end_date'))->endOfDay();
                if ($startDate->greaterThan($endDate)) {
                    [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
                }
                if ($startDate->diffInDays($endDate) > 90) {
                    $startDate = $endDate->copy()->subDays(90)->startOfDay();
                }
            } catch (\Throwable) {
                $preset = '30d';
                $startDate = now()->subDays(29)->startOfDay();
                $endDate = $today;
            }
        } elseif ($preset === '7d') {
            $startDate = now()->subDays(6)->startOfDay();
            $endDate = $today;
        } elseif ($preset === '14d') {
            $startDate = now()->subDays(13)->startOfDay();
            $endDate = $today;
        } elseif ($preset === 'bulan_ini') {
            $startDate = now()->startOfMonth();
            $endDate = $today;
        } else {
            $preset = '30d';
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = $today;
        }

        $allLinks = MarketingLink::query()->orderBy('name')->get();
        $channelLinkIds = [];
        if ($selectedChannel !== '' && $selectedChannel !== 'semua') {
            $channelLinkIds = $allLinks->where('channel', $selectedChannel)->pluck('id')->all();
        }

        // Base Clicks query (non-bot)
        $clicksQuery = MarketingLinkClick::query()
            ->where('is_bot', false)
            ->whereBetween('clicked_at', [$startDate, $endDate]);

        if ($selectedLinkId > 0) {
            $clicksQuery->where('marketing_link_id', $selectedLinkId);
        } elseif ($selectedChannel !== '' && $selectedChannel !== 'semua') {
            $clicksQuery->where(function ($q) use ($channelLinkIds, $selectedChannel): void {
                if ($channelLinkIds !== []) {
                    $q->whereIn('marketing_link_id', $channelLinkIds)
                        ->orWhere('utm_source', $selectedChannel);
                } else {
                    $q->where('utm_source', $selectedChannel);
                }
            });
        }

        // Base Signups query (non-anonymized within selected date window)
        $signupsQuery = User::query()
            ->whereNull('anonymized_at')
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($selectedLinkId > 0) {
            $signupsQuery->where('marketing_link_id', $selectedLinkId);
        } elseif ($selectedChannel !== '' && $selectedChannel !== 'semua') {
            $signupsQuery->where(function ($q) use ($channelLinkIds, $selectedChannel): void {
                if ($channelLinkIds !== []) {
                    $q->whereIn('marketing_link_id', $channelLinkIds)
                        ->orWhere('utm_source', $selectedChannel);
                } else {
                    $q->where('utm_source', $selectedChannel);
                }
            });
        }

        // Daily time-series buckets for Chart.js
        $clicksDaily = (clone $clicksQuery)
            ->selectRaw('DATE(clicked_at) as d, count(*) as total_clicks, sum(case when is_unique_daily = 1 then 1 else 0 end) as unique_clicks')
            ->groupByRaw('DATE(clicked_at)')
            ->get()
            ->keyBy('d');

        $signupsDaily = (clone $signupsQuery)
            ->selectRaw('DATE(created_at) as d, count(*) as total_signups')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total_signups', 'd');

        $paidDailyQuery = DB::table('users')
            ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
            ->whereNull('users.anonymized_at')
            ->where('users.is_partner', false)
            ->where('subscriptions.status', SubscriptionStatus::Paid->value)
            ->where('subscriptions.amount_idr', '>', 0)
            ->whereNotNull('subscriptions.paid_at')
            ->whereBetween('subscriptions.paid_at', [$startDate, $endDate]);

        if ($selectedLinkId > 0) {
            $paidDailyQuery->where('users.marketing_link_id', $selectedLinkId);
        } elseif ($selectedChannel !== '' && $selectedChannel !== 'semua') {
            $paidDailyQuery->where(function ($q) use ($channelLinkIds, $selectedChannel): void {
                if ($channelLinkIds !== []) {
                    $q->whereIn('users.marketing_link_id', $channelLinkIds)
                        ->orWhere('users.utm_source', $selectedChannel);
                } else {
                    $q->where('users.utm_source', $selectedChannel);
                }
            });
        }

        $paidDaily = (clone $paidDailyQuery)
            ->selectRaw('DATE(subscriptions.paid_at) as d, count(distinct users.id) as paid_users')
            ->groupByRaw('DATE(subscriptions.paid_at)')
            ->pluck('paid_users', 'd');

        $chartLabels = [];
        $chartClicks = [];
        $chartUniqueClicks = [];
        $chartSignups = [];
        $chartPaid = [];

        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $key = $cursor->toDateString();
            $rowClick = $clicksDaily->get($key);
            $chartLabels[] = $cursor->translatedFormat('d M');
            $chartClicks[] = (int) ($rowClick->total_clicks ?? 0);
            $chartUniqueClicks[] = (int) ($rowClick->unique_clicks ?? 0);
            $chartSignups[] = (int) ($signupsDaily[$key] ?? 0);
            $chartPaid[] = (int) ($paidDaily[$key] ?? 0);
            $cursor->addDay();
        }

        $rangeTotalClicks = array_sum($chartClicks);
        $rangeUniqueClicks = array_sum($chartUniqueClicks);
        $rangeTotalSignups = array_sum($chartSignups);

        $paidSummary = (clone $paidDailyQuery)
            ->selectRaw('count(distinct users.id) as paid_users, coalesce(sum(subscriptions.amount_idr), 0) as revenue_idr')
            ->first();
        $rangePaidBuyers = (int) ($paidSummary->paid_users ?? 0);
        $rangeRevenue = (int) ($paidSummary->revenue_idr ?? 0);

        $linksForBudget = $allLinks;
        if ($selectedLinkId > 0) {
            $linksForBudget = $allLinks->where('id', $selectedLinkId);
        } elseif ($selectedChannel !== '' && $selectedChannel !== 'semua') {
            $linksForBudget = $allLinks->where('channel', $selectedChannel);
        }
        $totalBudget = (int) $linksForBudget->sum('budget_idr');
        $costPerSignup = ($totalBudget > 0 && $rangeTotalSignups > 0) ? (int) round($totalBudget / $rangeTotalSignups) : null;

        // Per-Link Performance Table (within selected range)
        $linkClickRange = MarketingLinkClick::query()
            ->where('is_bot', false)
            ->whereNotNull('marketing_link_id')
            ->whereBetween('clicked_at', [$startDate, $endDate])
            ->selectRaw('marketing_link_id, count(*) as clicks, sum(case when is_unique_daily = 1 then 1 else 0 end) as unique_clicks')
            ->groupBy('marketing_link_id')
            ->get()
            ->keyBy('marketing_link_id');

        $linkSignupRange = User::query()
            ->whereNull('anonymized_at')
            ->whereNotNull('marketing_link_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('marketing_link_id, count(*) as signups')
            ->groupBy('marketing_link_id')
            ->pluck('signups', 'marketing_link_id');

        $linkPaidRange = DB::table('users')
            ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
            ->whereNull('users.anonymized_at')
            ->where('users.is_partner', false)
            ->whereNotNull('users.marketing_link_id')
            ->where('subscriptions.status', SubscriptionStatus::Paid->value)
            ->where('subscriptions.amount_idr', '>', 0)
            ->whereBetween('users.created_at', [$startDate, $endDate])
            ->selectRaw('users.marketing_link_id, count(distinct users.id) as paid_users, coalesce(sum(subscriptions.amount_idr), 0) as revenue_idr')
            ->groupBy('users.marketing_link_id')
            ->get()
            ->keyBy('marketing_link_id');

        $linkRows = $linksForBudget->map(function (MarketingLink $link) use ($linkClickRange, $linkSignupRange, $linkPaidRange): array {
            $c = $linkClickRange->get($link->id);
            $clicks = (int) ($c->clicks ?? 0);
            $unique = (int) ($c->unique_clicks ?? 0);
            $signups = (int) ($linkSignupRange[$link->id] ?? 0);
            $p = $linkPaidRange->get($link->id);
            $paid = (int) ($p->paid_users ?? 0);
            $rev = (int) ($p->revenue_idr ?? 0);
            $budget = (int) $link->budget_idr;

            return [
                'link' => $link,
                'clicks' => $clicks,
                'unique_clicks' => $unique,
                'signups' => $signups,
                'click_to_signup' => $clicks > 0 ? round(($signups / $clicks) * 100, 1) : 0.0,
                'paid_users' => $paid,
                'signup_to_paid' => $signups > 0 ? round(($paid / $signups) * 100, 1) : 0.0,
                'revenue_idr' => $rev,
                'budget_idr' => $budget,
                'cpr_idr' => ($budget > 0 && $signups > 0) ? (int) round($budget / $signups) : null,
            ];
        })->sortByDesc(fn (array $r): int => ($r['signups'] * 100000) + $r['clicks'])->values();

        // Direct UTM clicks (not tied to a managed shortlink)
        $directUtmClicks = (int) MarketingLinkClick::query()
            ->where('is_bot', false)
            ->whereNull('marketing_link_id')
            ->whereBetween('clicked_at', [$startDate, $endDate])
            ->count();
        $directUtmSignups = (int) User::query()
            ->whereNull('anonymized_at')
            ->whereNull('marketing_link_id')
            ->whereNotNull('utm_source')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->count();

        // Self-reported dropdown breakdown (fixed: excludes partner & Rp 0 subscriptions + respects date window)
        $signups = User::query()
            ->whereNull('anonymized_at')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->selectRaw('acquisition_source, count(*) as total')
            ->groupBy('acquisition_source')
            ->pluck('total', 'acquisition_source');

        $paidAgg = DB::table('users')
            ->join('subscriptions', 'subscriptions.user_id', '=', 'users.id')
            ->whereNull('users.anonymized_at')
            ->where('users.is_partner', false)
            ->where('subscriptions.status', SubscriptionStatus::Paid->value)
            ->where('subscriptions.amount_idr', '>', 0)
            ->whereBetween('users.created_at', [$startDate, $endDate])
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
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('acquisition_source', 'other')
            ->whereNotNull('acquisition_source_other')
            ->selectRaw('acquisition_source_other, count(*) as total')
            ->groupBy('acquisition_source_other')
            ->orderByDesc('total')
            ->limit(20)
            ->get();

        return view('admin.customers.acquisition', [
            'preset' => $preset,
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
            'selectedLinkId' => $selectedLinkId,
            'selectedChannel' => $selectedChannel,
            'allLinks' => $allLinks,
            'channelOptions' => MarketingLink::CHANNELS,
            'chartPayload' => [
                'labels' => $chartLabels,
                'clicks' => $chartClicks,
                'uniqueClicks' => $chartUniqueClicks,
                'signups' => $chartSignups,
                'paid' => $chartPaid,
            ],
            'adsKpis' => [
                'total_clicks' => $rangeTotalClicks,
                'unique_clicks' => $rangeUniqueClicks,
                'total_signups' => $rangeTotalSignups,
                'click_to_signup' => $rangeTotalClicks > 0 ? round(($rangeTotalSignups / $rangeTotalClicks) * 100, 1) : 0.0,
                'paid_buyers' => $rangePaidBuyers,
                'signup_to_paid' => $rangeTotalSignups > 0 ? round(($rangePaidBuyers / $rangeTotalSignups) * 100, 1) : 0.0,
                'revenue_idr' => $rangeRevenue,
                'budget_idr' => $totalBudget,
                'cpr_idr' => $costPerSignup,
            ],
            'linkRows' => $linkRows,
            'directUtmClicks' => $directUtmClicks,
            'directUtmSignups' => $directUtmSignups,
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
            ->whereHas('businessProfiles.products')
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
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->where(fn ($q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))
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
            ->paginate(25);

        return view('admin.customers.boncos', [
            'boncosProducts' => $boncosProducts,
        ]);
    }
}
