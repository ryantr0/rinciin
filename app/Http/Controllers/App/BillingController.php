<?php

namespace App\Http\Controllers\App;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function paywall(Request $request, EntitlementService $entitlement): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isProActive()) {
            return redirect()->route('app.billing.history');
        }

        $feature = (string) $request->query('feature', EntitlementService::FEATURE_CALCULATOR);

        return view('app.billing.paywall', [
            'priceIdr' => $entitlement->subscriptionPriceIdr(),
            'quotaUsed' => $entitlement->usedCount($user, $feature),
            'quotaLimit' => $entitlement->freeQuotaLimit(),
            'featureLabel' => $entitlement->featureLabel($feature),
            'reason' => (string) $request->query('reason', 'quota_exceeded'),
        ]);
    }

    public function createQris(Request $request, SubscriptionBillingService $billing): RedirectResponse
    {
        try {
            $subscription = $billing->createQrisInvoice($request->user());
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.billing.paywall')
                ->with('error', 'Tagihan pembayaran belum berhasil dibuat: '.$e->getMessage());
        }

        return redirect()->route('app.billing.qris.show', $subscription);
    }

    public function showQris(Request $request, Subscription $subscription, SubscriptionBillingService $billing): View|RedirectResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        if ($subscription->status === SubscriptionStatus::Pending && $subscription->gateway_provider === 'mayar') {
            $subscription = $billing->syncPendingCheckoutUrl($subscription);
            $subscription = $billing->checkGatewayAndSync($subscription);
        }

        if ($subscription->status === SubscriptionStatus::Paid) {
            return redirect()->route('app.billing.success', $subscription);
        }

        $remainingSeconds = $subscription->qris_expires_at && $subscription->qris_expires_at->isFuture()
            ? now()->diffInSeconds($subscription->qris_expires_at)
            : 0;

        return view('app.billing.qris', [
            'subscription' => $subscription,
            'remainingSeconds' => $remainingSeconds,
            'isExpired' => $subscription->isQrisExpired(),
        ]);
    }

    public function pollStatus(Request $request, Subscription $subscription, SubscriptionBillingService $billing): JsonResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        $updated = $billing->checkGatewayAndSync($subscription);

        return response()->json([
            'status' => $updated->status->value,
            'is_paid' => $updated->status === SubscriptionStatus::Paid,
            'is_expired' => $updated->isQrisExpired(),
            'claimed' => $updated->user_claimed_paid_at !== null,
            'success_url' => route('app.billing.success', $updated),
        ]);
    }

    public function claimPaid(Request $request, Subscription $subscription, SubscriptionBillingService $billing): RedirectResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        $updated = $billing->markUserClaimedPaid($subscription);

        if ($updated->status === SubscriptionStatus::Paid) {
            return redirect()->route('app.billing.success', $updated);
        }

        return redirect()
            ->route('app.billing.qris.show', $updated)
            ->with('info', 'Konfirmasi Anda sudah kami terima. Bila pembayaran via QRIS belum terbaca otomatis, admin akan langsung memverifikasi mutasi dalam antrean prioritas.');
    }

    public function success(Request $request, Subscription $subscription): View|RedirectResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        if ($subscription->status !== SubscriptionStatus::Paid) {
            return redirect()->route('app.billing.qris.show', $subscription);
        }

        return view('app.billing.success', [
            'subscription' => $subscription,
        ]);
    }

    public function history(Request $request): View
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->orderByDesc('id')
            ->get();

        return view('app.billing.history', [
            'subscriptions' => $subscriptions,
        ]);
    }
}
