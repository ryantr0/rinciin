<?php

namespace App\Http\Controllers\App;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\Mayar\MayarPaymentChannels;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BillingController extends Controller
{
    public function paywall(Request $request, EntitlementService $entitlement, GatewayRegistry $registry): View|RedirectResponse
    {
        $user = $request->user();
        $isProActive = $user->isProActive();
        $currentTier = $user->resolvedPlanTier();
        $isNearRenewal = $user->pro_expires_at !== null && $user->pro_expires_at->lte(now()->addDays(14));

        if ($isProActive && $currentTier === User::PLAN_TIER_PRO_MAX && ! $request->boolean('renew') && ! $isNearRenewal) {
            return redirect()->route('app.billing.history');
        }

        $feature = (string) $request->query('feature', EntitlementService::FEATURE_CALCULATOR);
        $activeGateway = $registry->activeCode();
        $channels = $activeGateway === 'mayar' ? MayarPaymentChannels::activeChannels() : [];

        $planCatalog = $entitlement->planCatalog();
        $cycleCatalog = $entitlement->cycleCatalog();
        $isFirstTimePurchase = $entitlement->isFirstTimePurchase($user);
        $canChooseCycles = $entitlement->canChooseMultiMonthCycles($user);
        $upgradeOffers = $entitlement->availableUpgradeOffers($user);

        $requestedTier = (string) old('plan_tier', (string) $request->query('tier', ''));
        $requestedCycle = (string) old('billing_cycle', (string) $request->query('cycle', EntitlementService::CYCLE_1M));
        $wantsRenew = $request->boolean('renew');

        if ($isFirstTimePurchase) {
            $selectedTier = in_array($requestedTier, User::PAID_PLAN_TIERS, true)
                ? $requestedTier
                : User::PLAN_TIER_PRO_MAX;
            $selectedCycle = EntitlementService::CYCLE_1M;
            $selectedAsUpgrade = false;
        } elseif ($upgradeOffers !== [] && ! $wantsRenew) {
            $selectedTier = isset($upgradeOffers[$requestedTier])
                ? $requestedTier
                : (string) array_key_first($upgradeOffers);
            $selectedCycle = EntitlementService::CYCLE_1M;
            $selectedAsUpgrade = true;
        } else {
            $fallbackTier = in_array($currentTier, User::PAID_PLAN_TIERS, true) ? $currentTier : User::PLAN_TIER_PRO;
            $selectedTier = in_array($requestedTier, User::PAID_PLAN_TIERS, true) ? $requestedTier : $fallbackTier;
            $selectedCycle = ($canChooseCycles && in_array($requestedCycle, EntitlementService::VALID_CYCLES, true))
                ? $requestedCycle
                : EntitlementService::CYCLE_1M;
            $selectedAsUpgrade = false;
        }

        if ($isFirstTimePurchase) {
            $initialPriceIdr = (int) $entitlement->firstPurchasePricing($selectedTier)['price_idr'];
        } elseif ($selectedAsUpgrade && isset($upgradeOffers[$selectedTier])) {
            $initialPriceIdr = (int) $upgradeOffers[$selectedTier]['payable_idr'];
        } else {
            $initialPriceIdr = $entitlement->priceForPlanAndCycle($selectedTier, $selectedCycle);
        }

        $pendingSubscriptions = $user->subscriptions()
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', $activeGateway)
            ->whereNotNull('qris_payload')
            ->where('qris_expires_at', '>', now())
            ->latest('id')
            ->get();

        $requestedChannel = strtolower(trim((string) old('payment_method', (string) $request->query('channel', MayarPaymentChannels::DEFAULT_CHANNEL))));
        $selectedChannel = ($activeGateway === 'mayar' && MayarPaymentChannels::isValid($requestedChannel))
            ? $requestedChannel
            : MayarPaymentChannels::DEFAULT_CHANNEL;

        return view('app.billing.paywall', [
            'priceIdr' => $initialPriceIdr,
            'quotaUsed' => $entitlement->usedCount($user, $feature),
            'quotaLimit' => $entitlement->freeQuotaLimit(),
            'featureLabel' => $entitlement->featureLabel($feature),
            'reason' => (string) $request->query('reason', 'quota_exceeded'),
            'activeGateway' => $activeGateway,
            'channels' => $channels,
            'selectedChannel' => $selectedChannel,
            'pendingSubscriptions' => $pendingSubscriptions,
            'planCatalog' => $planCatalog,
            'cycleCatalog' => $cycleCatalog,
            'isFirstTimePurchase' => $isFirstTimePurchase,
            'isMandatoryFirstPro' => $isFirstTimePurchase,
            'canChooseCycles' => $canChooseCycles,
            'upgradeOffers' => $upgradeOffers,
            'isProActive' => $isProActive,
            'currentTier' => $currentTier,
            'currentTierLabel' => $user->planTierLabel($currentTier),
            'effectiveTier' => $user->effectivePlanTier(),
            'isTrialActive' => $user->isTrialUnlockActive(),
            'trialEndsAt' => $user->trial_unlock_ends_at,
            'isUpgradeOfferWindow' => $user->isUpgradeOfferWindowActive(),
            'offerEndsAt' => $user->upgrade_offer_ends_at,
            'selectedTier' => $selectedTier,
            'selectedCycle' => $selectedCycle,
            'selectedAsUpgrade' => $selectedAsUpgrade,
            'wantsRenew' => $wantsRenew,
        ]);
    }

    public function createQris(Request $request, SubscriptionBillingService $billing, GatewayRegistry $registry): RedirectResponse
    {
        $activeCode = $registry->activeCode();
        $paymentMethod = null;

        $rules = [
            'promo_code' => ['nullable', 'string', 'max:40'],
            'plan_tier' => ['nullable', 'string', Rule::in(User::PAID_PLAN_TIERS)],
            'billing_cycle' => ['nullable', 'string', Rule::in(EntitlementService::VALID_CYCLES)],
            'as_upgrade' => ['nullable', 'boolean'],
        ];
        if ($activeCode === 'mayar') {
            $rules['payment_method'] = ['nullable', 'string', Rule::in(MayarPaymentChannels::activeCodes())];
        }

        $validated = $request->validate($rules, [
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak tersedia.',
            'plan_tier.in' => 'Paket langganan yang dipilih tidak tersedia.',
            'billing_cycle.in' => 'Durasi langganan yang dipilih tidak tersedia.',
        ]);

        if ($activeCode === 'mayar') {
            $paymentMethod = $validated['payment_method'] ?? MayarPaymentChannels::DEFAULT_CHANNEL;
        }

        try {
            $subscription = $billing->createQrisInvoice(
                $request->user(),
                $paymentMethod,
                $validated['promo_code'] ?? null,
                $validated['plan_tier'] ?? null,
                $validated['billing_cycle'] ?? null,
                $request->boolean('as_upgrade')
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('app.billing.paywall')
                ->withInput()
                ->with('error', 'Tagihan pembayaran belum berhasil dibuat: '.$e->getMessage());
        }

        return redirect()->route('app.billing.qris.show', $subscription);
    }

    public function showQris(Request $request, Subscription $subscription, SubscriptionBillingService $billing): View|RedirectResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        if ($subscription->status === SubscriptionStatus::Failed && trim((string) $subscription->qris_payload) === '') {
            return redirect()
                ->route('app.billing.paywall')
                ->with('error', 'Tagihan pembayaran sebelumnya gagal dibuat. Silakan pilih metode bayar kembali.');
        }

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

        $paymentDetail = $subscription->parsedPaymentDetail();
        $channelMeta = MayarPaymentChannels::find($subscription->payment_method);

        return view('app.billing.qris', [
            'subscription' => $subscription,
            'paymentDetail' => $paymentDetail,
            'channelMeta' => $channelMeta,
            'remainingSeconds' => $remainingSeconds,
            'isExpired' => $subscription->isQrisExpired(),
            'nextPollMs' => $billing->nextPollDelayMs($subscription),
        ]);
    }

    public function pollStatus(Request $request, Subscription $subscription, SubscriptionBillingService $billing): JsonResponse
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        $result = $billing->reconcileSubscription($subscription);
        $updated = $result['subscription'];

        return response()->json([
            'status' => $updated->status->value,
            'is_paid' => $updated->status === SubscriptionStatus::Paid,
            'is_expired' => $updated->isQrisExpired(),
            'claimed' => $updated->user_claimed_paid_at !== null,
            'throttled' => (bool) ($result['throttled'] ?? false),
            'next_poll_ms' => $billing->nextPollDelayMs($updated),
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

        return back()->with('success', 'Status pembayaran sudah dicek ke sistem Mayar. Jika baru saja transfer, tunggu sebentar lalu cek kembali.');
    }

    public function success(Request $request, Subscription $subscription): View
    {
        abort_if($subscription->user_id !== $request->user()->id, 403);

        $purchasePixelEvent = null;
        if ($subscription->status === SubscriptionStatus::Paid && ! session()->has("tracked_purchase_{$subscription->id}")) {
            session()->put("tracked_purchase_{$subscription->id}", true);
            $purchasePixelEvent = [
                'event' => 'Purchase',
                'event_id' => 'pay_'.$subscription->id,
                'value' => (int) $subscription->amount_idr,
                'currency' => 'IDR',
                'content_name' => $subscription->planDisplayLabel(),
            ];
        }

        return view('app.billing.success', [
            'subscription' => $subscription,
            'purchasePixelEvent' => $purchasePixelEvent,
        ]);
    }

    public function history(Request $request): View
    {
        $subscriptions = $request->user()
            ->subscriptions()
            ->where(function ($q): void {
                $q->where('status', '!=', SubscriptionStatus::Failed)
                    ->where(function ($q2): void {
                        $q2->where('status', '!=', SubscriptionStatus::Pending)
                            ->orWhereNotNull('qris_payload');
                    });
            })
            ->latest('id')
            ->get();

        return view('app.billing.history', [
            'subscriptions' => $subscriptions,
        ]);
    }
}
