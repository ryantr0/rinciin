<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\AdminAuditLog;
use App\Models\AppSetting;
use App\Models\PromoCode;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Admin\ActionCenterService;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\Mayar\MayarApiException;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingAdminController extends Controller
{
    public function index(Request $request, GatewayRegistry $registry): View
    {
        $statusFilter = (string) $request->query('status', 'semua');
        $gatewayFilter = (string) $request->query('gateway', 'semua');
        $channelFilter = (string) $request->query('channel', 'semua');
        $search = trim((string) $request->query('q', ''));

        $query = Subscription::query()->with(['user.businessProfiles', 'verifiedByAdmin', 'promoCode']);

        if ($statusFilter === 'pending') {
            $query->where('status', SubscriptionStatus::Pending);
        } elseif ($statusFilter === 'lunas') {
            $query->where('status', SubscriptionStatus::Paid);
        } elseif ($statusFilter === 'expired') {
            $query->where('status', SubscriptionStatus::Expired);
        } elseif ($statusFilter === 'gagal') {
            $query->where('status', SubscriptionStatus::Failed);
        }

        if ($gatewayFilter !== 'semua' && $gatewayFilter !== '') {
            $query->where('gateway_provider', $gatewayFilter);
        }

        if ($channelFilter !== 'semua' && $channelFilter !== '') {
            $query->where('payment_method', $channelFilter);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('invoice_code', 'like', $like)
                    ->orWhere('gateway_reference', 'like', $like)
                    ->orWhere('gateway_transaction_id', 'like', $like)
                    ->orWhereHas('user', function ($uq) use ($like): void {
                        $uq->where('whatsapp_number', 'like', $like)
                            ->orWhere('full_name_optional', 'like', $like);
                    });
            });
        }

        $subscriptions = $query->orderByDesc('user_claimed_paid_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $pendingItems = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->get();

        $monthRevenue = (int) Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->where('amount_idr', '>', 0)
            ->whereHas('user', fn ($q) => $q->where('is_partner', false))
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount_idr');

        $promoCodes = PromoCode::query()->withCount('subscriptions')->latest('id')->get();

        return view('admin.billing.index', [
            'subscriptions' => $subscriptions,
            'statusFilter' => $statusFilter,
            'gatewayFilter' => $gatewayFilter,
            'channelFilter' => $channelFilter,
            'channelCatalog' => \App\Services\Billing\Mayar\MayarPaymentChannels::catalog(),
            'search' => $search,
            'monthRevenue' => $monthRevenue,
            'paidCount' => Subscription::query()->where('status', SubscriptionStatus::Paid)->count(),
            'pendingCount' => $pendingItems->count(),
            'pendingTotalIdr' => (int) $pendingItems->sum('amount_idr'),
            'expiredCount' => Subscription::query()->where('status', SubscriptionStatus::Expired)->count(),
            'totalCount' => Subscription::query()->count(),
            'proActiveCount' => User::query()->where('plan_status', PlanStatus::Pro)->whereNull('anonymized_at')->count(),
            'partnerCount' => User::query()->where('is_partner', true)->whereNull('anonymized_at')->count(),
            'priceIdr' => (int) AppSetting::getValue('subscription_price_idr', 24999),
            'proPlusPriceIdr' => (int) AppSetting::getValue('pro_plus_price_idr', 39999),
            'proMaxPriceIdr' => (int) AppSetting::getValue('pro_max_price_idr', 49999),
            'freeQuota' => (int) AppSetting::getValue('free_calc_quota', 3),
            'activeGateway' => $registry->activeCode(),
            'promoCodes' => $promoCodes,
        ]);
    }

    public function analytics(Request $request, EntitlementService $entitlement): View
    {
        $priceIdr = $entitlement->planMonthlyPriceIdr(User::PLAN_TIER_PRO);

        // Hanya hitung transaksi berbayar asli (bukan akun partner/kompensasi gratis Rp 0)
        $paidBaseQuery = fn () => Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->where('amount_idr', '>', 0)
            ->whereNotNull('paid_at')
            ->whereHas('user', fn ($q) => $q->where('is_partner', false));

        $activePaidUserModels = User::query()
            ->where('plan_status', PlanStatus::Pro)
            ->where('is_partner', false)
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where(fn ($q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))
            ->get(['id', 'plan_status', 'plan_tier']);

        $paidActiveUsers = $activePaidUserModels->count();

        $partnerActiveUsers = User::query()
            ->where('plan_status', PlanStatus::Pro)
            ->where('is_partner', true)
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where(fn ($q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))
            ->count();

        $mrrIdr = (int) $activePaidUserModels->sum(
            fn (User $u): int => $entitlement->planMonthlyPriceIdr($u->resolvedPlanTier())
        );
        $arrIdr = $mrrIdr * 12;

        $thisMonthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth();

        $thisMonthRevenue = (int) $paidBaseQuery()->where('paid_at', '>=', $thisMonthStart)->sum('amount_idr');
        $lastMonthRevenue = (int) $paidBaseQuery()->whereBetween('paid_at', [$lastMonthStart, $lastMonthEnd])->sum('amount_idr');
        $totalLifetimeRevenue = (int) $paidBaseQuery()->sum('amount_idr');
        $totalDiscountGiven = (int) $paidBaseQuery()->sum('discount_idr');

        $expiredLast30 = User::query()
            ->where('plan_status', PlanStatus::Expired)
            ->where('is_partner', false)
            ->whereNull('anonymized_at')
            ->whereBetween('pro_expires_at', [now()->subDays(30), now()])
            ->count();

        $churnBase = max(1, $paidActiveUsers + $expiredLast30);
        $churnRatePct = round(($expiredLast30 / $churnBase) * 100, 1);

        $renewedUsersCount = User::query()
            ->where('is_partner', false)
            ->whereNull('anonymized_at')
            ->whereHas('subscriptions', fn ($q) => $q->where('status', SubscriptionStatus::Paid)->where('amount_idr', '>', 0), '>=', 2)
            ->count();

        $everPaidUsersCount = max(1, User::query()
            ->where('is_partner', false)
            ->whereNull('anonymized_at')
            ->whereHas('subscriptions', fn ($q) => $q->where('status', SubscriptionStatus::Paid)->where('amount_idr', '>', 0))
            ->count());
        $repeatRatePct = round(($renewedUsersCount / $everPaidUsersCount) * 100, 1);

        // 12 bulan tren omzet & invoice lunas
        $start12 = now()->subMonthsNoOverflow(11)->startOfMonth();
        $paid12 = $paidBaseQuery()
            ->where('paid_at', '>=', $start12)
            ->get(['amount_idr', 'discount_idr', 'paid_at', 'payment_method', 'gateway_provider']);

        $monthlyTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $month = now()->subMonthsNoOverflow($i);
            $key = $month->format('Y-m');
            $items = $paid12->filter(fn ($s) => Carbon::parse($s->paid_at)->format('Y-m') === $key);
            $monthlyTrend[] = [
                'key' => $key,
                'label' => $month->translatedFormat('M y'),
                'revenue_idr' => (int) $items->sum('amount_idr'),
                'count' => $items->count(),
                'discount_idr' => (int) $items->sum('discount_idr'),
            ];
        }
        $maxMonthlyRev = max(1, collect($monthlyTrend)->max('revenue_idr'));

        $channelBreakdown = Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->where('amount_idr', '>', 0)
            ->whereHas('user', fn ($q) => $q->where('is_partner', false))
            ->select('payment_method', 'gateway_provider', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount_idr) as total_idr'))
            ->groupBy('payment_method', 'gateway_provider')
            ->orderByDesc('total_idr')
            ->get();

        $topPromos = PromoCode::query()
            ->withCount(['subscriptions as paid_uses_count' => fn ($q) => $q->where('status', SubscriptionStatus::Paid)])
            ->withSum(['subscriptions as paid_revenue_idr' => fn ($q) => $q->where('status', SubscriptionStatus::Paid)], 'amount_idr')
            ->orderByDesc('paid_uses_count')
            ->limit(10)
            ->get();

        return view('admin.billing.analytics', compact(
            'priceIdr',
            'paidActiveUsers',
            'partnerActiveUsers',
            'mrrIdr',
            'arrIdr',
            'thisMonthRevenue',
            'lastMonthRevenue',
            'totalLifetimeRevenue',
            'totalDiscountGiven',
            'expiredLast30',
            'churnRatePct',
            'renewedUsersCount',
            'repeatRatePct',
            'monthlyTrend',
            'maxMonthlyRev',
            'channelBreakdown',
            'topPromos'
        ));
    }

    public function exportAnalyticsCsv(Request $request): StreamedResponse
    {
        $filename = 'rinciin-transaksi-lunas-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if (! $out) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Invoice', 'Tanggal Lunas', 'Nama Merchant', 'No WA', 'Partner', 'Gateway', 'Channel', 'Nominal', 'Diskon', 'Promo']);

            Subscription::query()
                ->with(['user', 'promoCode'])
                ->where('status', SubscriptionStatus::Paid)
                ->orderByDesc('paid_at')
                ->chunk(200, function ($rows) use ($out): void {
                    foreach ($rows as $sub) {
                        fputcsv($out, [
                            $sub->invoice_code,
                            optional($sub->paid_at)->toDateTimeString() ?: '',
                            $sub->user?->full_name_optional ?: '-',
                            $sub->user?->whatsapp_number ?: '-',
                            $sub->user?->is_partner ? 'Ya (Rekanan)' : 'Tidak',
                            $sub->gateway_provider,
                            $sub->payment_method,
                            $sub->amount_idr,
                            $sub->discount_idr,
                            $sub->promoCode?->code ?: '-',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function editSettings(GatewayRegistry $registry): View
    {
        return view('admin.billing.settings', [
            'priceIdr' => (int) AppSetting::getValue('subscription_price_idr', 24999),
            'proPlusPriceIdr' => (int) AppSetting::getValue('pro_plus_price_idr', 39999),
            'proMaxPriceIdr' => (int) AppSetting::getValue('pro_max_price_idr', 49999),
            'freeQuota' => (int) AppSetting::getValue('free_calc_quota', 3),
            'activeGateway' => $registry->activeCode(),
            'promoCodes' => PromoCode::query()->latest('id')->get(),
        ]);
    }

    public function show(Subscription $subscription): View
    {
        $subscription->load(['user.businessProfiles', 'verifiedByAdmin', 'promoCode']);

        return view('admin.billing.show', [
            'subscription' => $subscription,
        ]);
    }

    public function confirmForm(Subscription $subscription): View
    {
        $subscription->load(['user', 'promoCode']);

        return view('admin.billing.approve', [
            'subscription' => $subscription,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_price_idr' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'pro_plus_price_idr' => ['nullable', 'integer', 'min:1000', 'max:2000000'],
            'pro_max_price_idr' => ['nullable', 'integer', 'min:1000', 'max:5000000'],
            'free_calc_quota' => ['required', 'integer', 'min:1', 'max:20'],
            'active_qris_gateway' => ['required', 'in:manual_static,mayar,midtrans,xendit'],
        ]);

        $adminId = Auth::guard('admin')->id();
        AppSetting::setValue('subscription_price_idr', (int) $validated['subscription_price_idr'], $adminId);
        if (isset($validated['pro_plus_price_idr'])) {
            AppSetting::setValue('pro_plus_price_idr', (int) $validated['pro_plus_price_idr'], $adminId);
        }
        if (isset($validated['pro_max_price_idr'])) {
            AppSetting::setValue('pro_max_price_idr', (int) $validated['pro_max_price_idr'], $adminId);
        }
        AppSetting::setValue('free_calc_quota', (int) $validated['free_calc_quota'], $adminId);
        AppSetting::setValue('active_qris_gateway', $validated['active_qris_gateway'], $adminId);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'UPDATE_BILLING_SETTINGS',
            'target_type' => AppSetting::class,
            'target_id' => 0,
            'target_label' => 'Harga Paket & Gateway',
            'reason_note' => "Pro Rp {$validated['subscription_price_idr']} · Kuota {$validated['free_calc_quota']} · Gateway {$validated['active_qris_gateway']}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return redirect()->route('admin.billing.index')->with('success', 'Pengaturan paket, kuota gratis & gateway QRIS diperbarui.');
    }

    public function approveManual(
        Request $request,
        Subscription $subscription,
        SubscriptionBillingService $billing
    ): RedirectResponse {
        $validated = $request->validate([
            'verification_note' => ['nullable', 'string', 'max:255'],
            'reason_note' => ['nullable', 'string', 'max:255'],
        ]);

        $note = trim((string) ($validated['verification_note'] ?? $validated['reason_note'] ?? ''))
            ?: 'Disetujui manual setelah cek mutasi QRIS / transfer';

        $billing->markAsPaid(
            $subscription,
            Auth::guard('admin')->user(),
            $note,
            $request->ip()
        );

        ActionCenterService::invalidate();

        return redirect()->route('admin.billing.show', $subscription)->with('success', "Invoice {$subscription->invoice_code} ({$subscription->planDisplayLabel()}) disetujui & akun aktif.");
    }

    public function reconcileSingle(
        Request $request,
        Subscription $subscription,
        SubscriptionBillingService $billing
    ): RedirectResponse {
        if ($subscription->status === SubscriptionStatus::Paid) {
            return back()->with('success', "Invoice {$subscription->invoice_code} sudah berstatus Lunas.");
        }

        try {
            $result = $billing->reconcileSubscription($subscription, 0, null, true);
        } catch (MayarApiException $e) {
            return back()->with('error', 'Mayar API menolak atau membatasi permintaan: '.$e->getMessage());
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal memeriksa status ke gateway: '.$e->getMessage());
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RECONCILE_SINGLE_INVOICE',
            'target_type' => Subscription::class,
            'target_id' => $subscription->id,
            'target_label' => $subscription->invoice_code,
            'reason_note' => ($result['paid'] ?? false) ? 'Ditemukan Lunas via API Mayar' : 'Masih Pending di API Mayar',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        if ($result['paid'] ?? false) {
            return back()->with('success', "Berhasil rekonsiliasi! Invoice {$subscription->invoice_code} terkonfirmasi LUNAS dan Pro aktif.");
        }

        return back()->with('success', "Status tagihan {$subscription->invoice_code} sudah dicek langsung ke gateway: masih Pending / belum dibayar.");
    }

    public function resendQr(Request $request, Subscription $subscription): RedirectResponse
    {
        $subscription->loadMissing('user');
        $user = $subscription->user;
        if (! $user || ! $user->whatsapp_number || $user->anonymized_at) {
            return back()->with('error', 'Nomor WhatsApp merchant tidak tersedia atau akun sudah dianonimkan.');
        }

        $nominal = 'Rp '.number_format((int) $subscription->amount_idr, 0, ',', '.');
        $message = $subscription->status === SubscriptionStatus::Paid
            ? "Halo {$user->displayName()}! Pengingat struk: Langganan Rinciin Unlimited invoice {$subscription->invoice_code} ({$nominal}) sudah LUNAS dan aktif s/d ".optional($user->pro_expires_at)->format('d M Y').". Terima kasih telah memakai Rinciin!"
            : "Halo {$user->displayName()}, tagihan Rinciin Unlimited {$subscription->invoice_code} ({$nominal}) menunggu pembayaran. Silakan buka: ".route('app.billing.qris.show', $subscription);

        SendWhatsAppNotificationJob::dispatch(
            $user->whatsapp_number,
            $message,
            'billing_resend',
            $user->id,
            Auth::guard('admin')->id()
        );

        return back()->with('success', "Pesan WhatsApp ulang untuk invoice {$subscription->invoice_code} dikirim ke antrean VexaHost.");
    }
}
