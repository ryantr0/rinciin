<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BillingAdminController extends Controller
{
    public function index(Request $request, GatewayRegistry $registry): View
    {
        $statusFilter = (string) $request->query('status', 'semua');

        $query = Subscription::query()->with(['user.businessProfiles', 'verifiedByAdmin']);

        if ($statusFilter === 'pending') {
            $query->where('status', SubscriptionStatus::Pending);
        } elseif ($statusFilter === 'lunas') {
            $query->where('status', SubscriptionStatus::Paid);
        } elseif ($statusFilter === 'expired') {
            $query->where('status', SubscriptionStatus::Expired);
        }

        $subscriptions = $query->orderByDesc('user_claimed_paid_at')->orderByDesc('id')->paginate(25)->withQueryString();

        $pendingItems = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->get();

        return view('admin.billing.index', [
            'subscriptions' => $subscriptions,
            'statusFilter' => $statusFilter,
            'monthRevenue' => (int) Subscription::query()
                ->where('status', SubscriptionStatus::Paid)
                ->whereMonth('paid_at', now()->month)
                ->whereYear('paid_at', now()->year)
                ->sum('amount_idr'),
            'paidCount' => Subscription::query()->where('status', SubscriptionStatus::Paid)->count(),
            'pendingCount' => $pendingItems->count(),
            'pendingTotalIdr' => (int) $pendingItems->sum('amount_idr'),
            'expiredCount' => Subscription::query()->where('status', SubscriptionStatus::Expired)->count(),
            'totalCount' => Subscription::query()->count(),
            'proActiveCount' => User::query()->where('plan_status', PlanStatus::Pro)->count(),
            'priceIdr' => (int) AppSetting::getValue('subscription_price_idr', 12000),
            'freeQuota' => (int) AppSetting::getValue('free_calc_quota', 2),
            'activeGateway' => $registry->activeCode(),
        ]);
    }

    public function editSettings(GatewayRegistry $registry): View
    {
        return view('admin.billing.settings', [
            'priceIdr' => (int) AppSetting::getValue('subscription_price_idr', 12000),
            'freeQuota' => (int) AppSetting::getValue('free_calc_quota', 2),
            'activeGateway' => $registry->activeCode(),
        ]);
    }

    public function show(Subscription $subscription): View
    {
        $subscription->load(['user.businessProfiles', 'verifiedByAdmin']);

        return view('admin.billing.show', [
            'subscription' => $subscription,
        ]);
    }

    public function confirmForm(Subscription $subscription): View
    {
        $subscription->load('user');

        return view('admin.billing.approve', [
            'subscription' => $subscription,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subscription_price_idr' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'free_calc_quota' => ['required', 'integer', 'min:0', 'max:20'],
            'active_qris_gateway' => ['required', 'in:manual_static,mayar,midtrans,xendit'],
        ]);

        $adminId = Auth::guard('admin')->id();
        AppSetting::setValue('subscription_price_idr', (int) $validated['subscription_price_idr'], $adminId);
        AppSetting::setValue('free_calc_quota', (int) $validated['free_calc_quota'], $adminId);
        AppSetting::setValue('active_qris_gateway', $validated['active_qris_gateway'], $adminId);

        return redirect()->route('admin.billing.index')->with('success', 'Pengaturan paket, kuota gratis & gateway QRIS diperbarui.');
    }

    public function approveManual(
        Request $request,
        Subscription $subscription,
        SubscriptionBillingService $billing
    ): RedirectResponse {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'reason_note.required' => 'Nomor referensi mutasi / catatan rekonsiliasi wajib diisi.',
        ]);

        $billing->markAsPaid(
            $subscription,
            Auth::guard('admin')->user(),
            trim($validated['reason_note']),
            $request->ip()
        );

        return redirect()->route('admin.billing.show', $subscription)->with('success', "Tagihan {$subscription->invoice_code} berhasil dikonfirmasi LUNAS.");
    }

    public function resendQr(Subscription $subscription, SubscriptionBillingService $billing): RedirectResponse
    {
        $newSub = $billing->createQrisInvoice($subscription->user);

        return back()->with('success', "Kode QRIS baru {$newSub->invoice_code} berhasil dibuat untuk {$subscription->user->displayName()}.");
    }
}
