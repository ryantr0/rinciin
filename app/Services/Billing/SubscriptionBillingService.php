<?php

namespace App\Services\Billing;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\PaymentWebhookLog;
use App\Models\PromoCode;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Billing\Gateways\MayarQrisGateway;
use App\Services\Billing\Mayar\MayarApiException;
use App\Services\Billing\Mayar\MayarPaymentChannels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubscriptionBillingService
{
    private const MAX_WEBHOOK_CANDIDATES = 5;

    private const WEBHOOK_LEASE_MINUTES = 5;

    public function __construct(
        private readonly EntitlementService $entitlement,
        private readonly GatewayRegistry $registry
    ) {
    }

    public function createQrisInvoice(User $user, ?string $paymentMethod = null, ?string $promoCode = null): Subscription
    {
        $activeCode = $this->registry->activeCode();
        $channel = $activeCode === 'mayar'
            ? MayarPaymentChannels::normalizeOrFail((string) ($paymentMethod ?? MayarPaymentChannels::DEFAULT_CHANNEL))
            : 'qris';

        $promo = null;
        $cleanCode = strtoupper(trim((string) $promoCode));
        if ($cleanCode !== '') {
            $promo = PromoCode::query()
                ->whereRaw('UPPER(code) = ?', [$cleanCode])
                ->where('is_active', true)
                ->first();

            if (! $promo) {
                throw new \InvalidArgumentException('Kode promo tidak ditemukan atau tidak aktif.');
            }
            if ($promo->starts_at && $promo->starts_at->isFuture()) {
                throw new \InvalidArgumentException('Kode promo belum mulai berlaku.');
            }
            if ($promo->expires_at && $promo->expires_at->isPast()) {
                throw new \InvalidArgumentException('Kode promo sudah kedaluwarsa.');
            }
            if ($promo->max_uses !== null && $promo->used_count >= $promo->max_uses) {
                throw new \InvalidArgumentException('Kuota kode promo sudah habis.');
            }
        }

        // Reuse invoice pending yang cocok (user + paket + gateway + channel + promo) dan belum kedaluwarsa.
        $existingQuery = $user->subscriptions()
            ->where('plan_code', 'pro_monthly')
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', $activeCode)
            ->where('payment_method', $channel)
            ->whereNotNull('qris_payload')
            ->where('qris_expires_at', '>', now());

        if ($promo) {
            $existingQuery->where('promo_code_id', $promo->id);
        } else {
            $existingQuery->whereNull('promo_code_id');
        }

        $existing = $existingQuery->latest('id')->first();

        if ($existing) {
            return $this->syncPendingCheckoutUrl($existing);
        }

        $baseAmount = $this->entitlement->subscriptionPriceIdr();
        $discountIdr = 0;
        if ($promo) {
            $rawDiscount = $promo->discount_type === 'percent'
                ? (int) round($baseAmount * min(100, max(0, $promo->discount_value)) / 100)
                : (int) max(0, $promo->discount_value);
            $amount = max(1000, $baseAmount - $rawDiscount);
            $discountIdr = max(0, $baseAmount - $amount);
        } else {
            $amount = $baseAmount;
        }

        $invoiceCode = $this->generateInvoiceCode();
        $fallbackExpiry = now()->addMinutes(max(15, (int) config('services.qris.expiry_minutes', 60)));

        // Tulis order lebih dulu sebelum memanggil Mayar agar kegagalan create tetap meninggalkan jejak audit.
        $subscription = Subscription::query()->create([
            'user_id' => $user->id,
            'promo_code_id' => $promo?->id,
            'discount_idr' => $discountIdr,
            'invoice_code' => $invoiceCode,
            'plan_code' => 'pro_monthly',
            'amount_idr' => $amount,
            'duration_days' => 30,
            'payment_method' => $channel,
            'gateway_provider' => $activeCode,
            'status' => SubscriptionStatus::Pending,
            'qris_expires_at' => $fallbackExpiry,
            'expires_grace_until' => $fallbackExpiry,
        ]);

        $gateway = $this->registry->resolve();
        try {
            $charge = $gateway->createQrisCharge($subscription);
        } catch (\Throwable $e) {
            $subscription->update([
                'status' => SubscriptionStatus::Failed,
                'verification_note' => Str::limit($e->getMessage(), 240),
            ]);
            throw $e;
        }

        $subscription->update([
            'gateway_provider' => $gateway->code(),
            'gateway_reference' => $charge['gateway_reference'] ?? null,
            'gateway_transaction_id' => $charge['gateway_transaction_id'] ?? null,
            'qris_payload' => $charge['qris_payload'] ?? null,
            'payment_detail_json' => $charge['payment_detail_json'] ?? null,
            'qris_expires_at' => $charge['qris_expires_at'] ?? $fallbackExpiry,
            'expires_grace_until' => $charge['expires_grace_until'] ?? ($charge['qris_expires_at'] ?? $fallbackExpiry),
        ]);

        return $subscription->fresh();
    }

    public function syncPendingCheckoutUrl(Subscription $subscription): Subscription
    {
        if (
            $subscription->status !== SubscriptionStatus::Pending
            || $subscription->gateway_provider !== 'mayar'
            || trim((string) $subscription->qris_payload) === ''
        ) {
            return $subscription;
        }

        $gateway = $this->registry->resolve('mayar');
        if (! $gateway instanceof MayarQrisGateway) {
            return $subscription;
        }

        $normalized = $gateway->normalizeCheckoutUrl(
            (string) $subscription->qris_payload,
            (string) $subscription->gateway_reference
        );

        if ($normalized !== '' && $normalized !== $subscription->qris_payload) {
            $subscription->update(['qris_payload' => $normalized]);

            return $subscription->fresh();
        }

        return $subscription;
    }

    public function nextPollDelayMs(Subscription $subscription): int
    {
        if ($subscription->status !== SubscriptionStatus::Pending) {
            return 0;
        }

        $ageSeconds = $subscription->created_at ? $subscription->created_at->diffInSeconds(now()) : 999;

        return $ageSeconds < 120 ? 5000 : 15000;
    }

    /**
     * Satu gerbang verifikasi & klaim baca (CAS last_checked_at) untuk poll browser, tombol cek status, maupun cron.
     *
     * @param array<string, mixed>|null $preverifiedTx
     * @return array{paid: bool, throttled: bool, api_reached: bool, rate_limited?: bool, retry_after?: int, verified_tx?: array<string, mixed>|null, subscription: Subscription}
     */
    public function reconcileSubscription(
        Subscription $subscription,
        ?int $minGapSeconds = null,
        ?array $preverifiedTx = null,
        bool $throwOnRateLimit = false
    ): array {
        if ($subscription->status === SubscriptionStatus::Paid) {
            return [
                'paid' => true,
                'throttled' => false,
                'api_reached' => true,
                'verified_tx' => null,
                'subscription' => $subscription,
            ];
        }

        $gateway = $this->registry->resolve($subscription->gateway_provider);

        if ($preverifiedTx !== null && $gateway instanceof MayarQrisGateway) {
            if (! $gateway->transactionMatchesPaidSubscription($preverifiedTx, $subscription)) {
                return [
                    'paid' => false,
                    'throttled' => false,
                    'api_reached' => true,
                    'verified_tx' => $preverifiedTx,
                    'subscription' => $subscription,
                ];
            }

            $paid = $this->markAsPaid($subscription, null, 'Terverifikasi otomatis dari Mayar V2');

            return [
                'paid' => true,
                'throttled' => false,
                'api_reached' => true,
                'verified_tx' => $preverifiedTx,
                'subscription' => $paid,
            ];
        }

        $gap = $minGapSeconds;
        if ($gap === null) {
            $ageSeconds = $subscription->created_at ? $subscription->created_at->diffInSeconds(now()) : 999;
            $gap = $ageSeconds < 120 ? 15 : 60;
        }

        // Compare-and-swap pada last_checked_at agar N tab browser + cron hanya menembak 1 request ke Mayar
        $claimQuery = Subscription::query()
            ->where('id', $subscription->id)
            ->where('status', SubscriptionStatus::Pending)
            ->whereNull('paid_at');

        if ($gap > 0) {
            $staleBefore = now()->subSeconds($gap);
            $claimQuery->where(function ($q) use ($staleBefore): void {
                $q->whereNull('last_checked_at')
                    ->orWhere('last_checked_at', '<', $staleBefore);
            });
        }

        $claimed = $claimQuery->update(['last_checked_at' => now()]);
        if ($claimed === 0) {
            return [
                'paid' => false,
                'throttled' => true,
                'api_reached' => true,
                'verified_tx' => null,
                'subscription' => $subscription->fresh() ?? $subscription,
            ];
        }

        try {
            $status = $gateway->queryChargeStatus($subscription);
        } catch (MayarApiException $e) {
            if ($throwOnRateLimit || ! $e->isRateLimited()) {
                throw $e;
            }

            return [
                'paid' => false,
                'throttled' => true,
                'rate_limited' => true,
                'retry_after' => $e->retryAfterSeconds ?? 60,
                'api_reached' => false,
                'verified_tx' => null,
                'subscription' => $subscription->fresh() ?? $subscription,
            ];
        }

        if ($status['paid']) {
            $paid = $this->markAsPaid($subscription, null, 'Terverifikasi otomatis dari gateway pembayaran');

            return [
                'paid' => true,
                'throttled' => false,
                'api_reached' => (bool) ($status['api_reached'] ?? true),
                'verified_tx' => $status['verified_tx'] ?? null,
                'subscription' => $paid,
            ];
        }

        $fresh = $subscription->fresh() ?? $subscription;
        if (($status['expired'] ?? false) && ! $fresh->isWithinReconcileGrace()) {
            $fresh->update(['status' => SubscriptionStatus::Expired]);
            $fresh = $fresh->fresh() ?? $fresh;
        }

        return [
            'paid' => false,
            'throttled' => false,
            'api_reached' => (bool) ($status['api_reached'] ?? true),
            'verified_tx' => $status['verified_tx'] ?? null,
            'subscription' => $fresh,
        ];
    }

    public function checkGatewayAndSync(Subscription $subscription): Subscription
    {
        return $this->reconcileSubscription($subscription)['subscription'];
    }

    public function markUserClaimedPaid(Subscription $subscription): Subscription
    {
        // Klik tombol manual "Cek Status" mendapat baca langsung (gap 0) sambil menulis stamp last_checked_at
        $subscription = $this->reconcileSubscription($subscription, 0)['subscription'];

        if ($subscription->status === SubscriptionStatus::Pending && $subscription->user_claimed_paid_at === null) {
            $subscription->update([
                'user_claimed_paid_at' => now(),
            ]);
        }

        return $subscription->fresh();
    }

    /**
     * Klaim lease atomic pada PaymentWebhookLog agar replay/crash tidak melunaskan dua kali atau nyangkut selamanya.
     */
    public function claimWebhookLease(PaymentWebhookLog $log): bool
    {
        $lockedUntil = now()->addMinutes(self::WEBHOOK_LEASE_MINUTES);

        $affected = PaymentWebhookLog::query()
            ->where('id', $log->id)
            ->where(function ($q): void {
                $q->whereIn('status', ['received', 'failed', 'ignored'])
                    ->orWhere(function ($q2): void {
                        $q2->where('status', 'processing')
                            ->where(function ($q3): void {
                                $q3->whereNull('locked_until')
                                    ->orWhere('locked_until', '<', now());
                            });
                    });
            })
            ->update([
                'status' => 'processing',
                'attempt_count' => DB::raw('attempt_count + 1'),
                'last_error' => null,
                'locked_until' => $lockedUntil,
            ]);

        return $affected > 0;
    }

    /**
     * Cari & verifikasi kandidat tagihan pending saat webhook Mayar tiba (payload dianggap hint, bukti sah hanya dari GET transaction/invoice).
     *
     * @param array<string, mixed> $parsed
     * @return array{api_reached: bool, subscription: Subscription|null, verified_tx: array<string, mixed>|null}
     */
    public function findVerifiedCandidateForMayarWebhook(array $parsed, MayarQrisGateway $gateway): array
    {
        $hintTxId = trim((string) ($parsed['hinted_transaction_id'] ?? ''));
        $hintRef = trim((string) ($parsed['gateway_reference'] ?? ''));
        $hintInvoice = trim((string) ($parsed['invoice_code'] ?? ''));
        $amount = $parsed['amount'] ?? null;
        $customerEmail = $parsed['customer_email'] ?? null;
        $customerMobile = $parsed['customer_mobile'] ?? null;

        $query = Subscription::query()
            ->with('user')
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', 'mayar');

        if ($amount !== null) {
            $query->where('amount_idr', (int) $amount);
        }

        // Batasi agar tidak menabrak limit 50 req/menit jika ada spam webhook
        $candidates = $query
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        // Urutkan kandidat paling relevan terlebih dulu, lalu batasi max 5 cek ke API Mayar
        $prioritized = $candidates->sortByDesc(function (Subscription $sub) use ($hintTxId, $hintRef, $hintInvoice, $customerEmail, $customerMobile): int {
            $score = 0;
            if ($hintTxId !== '' && $sub->gateway_transaction_id === $hintTxId) {
                $score += 100;
            }
            if ($hintRef !== '' && $sub->gateway_reference === $hintRef) {
                $score += 80;
            }
            if ($hintInvoice !== '' && $sub->invoice_code === $hintInvoice) {
                $score += 60;
            }
            $user = $sub->user;
            if ($user) {
                $fallbackEmail = 'merchant-'.$user->id.'@rinciin.com';
                if ($customerEmail !== null && in_array($customerEmail, [strtolower((string) $user->email_optional), $fallbackEmail], true)) {
                    $score += 40;
                }
                if ($customerMobile !== null && str_ends_with(preg_replace('/\D+/', '', (string) $user->whatsapp_number), substr(preg_replace('/\D+/', '', $customerMobile), -8))) {
                    $score += 30;
                }
            }

            return $score;
        })->take(self::MAX_WEBHOOK_CANDIDATES);

        $anyApiFailure = false;

        foreach ($prioritized as $candidate) {
            try {
                // Tulis stamp last_checked_at saat verifikasi kandidat agar poll background ikut mundur
                Subscription::query()
                    ->where('id', $candidate->id)
                    ->where('status', SubscriptionStatus::Pending)
                    ->update(['last_checked_at' => now()]);

                $status = $gateway->queryChargeStatus($candidate);
            } catch (MayarApiException $e) {
                if ($e->isRateLimited()) {
                    return ['api_reached' => false, 'subscription' => null, 'verified_tx' => null];
                }
                $anyApiFailure = true;
                continue;
            }

            if (($status['api_reached'] ?? true) === false) {
                $anyApiFailure = true;
                continue;
            }

            if ($status['paid']) {
                return [
                    'api_reached' => true,
                    'subscription' => $candidate,
                    'verified_tx' => $status['verified_tx'] ?? null,
                ];
            }

            if (($status['expired'] ?? false) && ! $candidate->isWithinReconcileGrace()) {
                $candidate->update(['status' => SubscriptionStatus::Expired]);
            }
        }

        return [
            'api_reached' => ! $anyApiFailure,
            'subscription' => null,
            'verified_tx' => null,
        ];
    }

    /**
     * Idempotent settlement dengan distributed lock + DB lockForUpdate (anti double extension).
     */
    public function markAsPaid(
        Subscription $subscription,
        ?Admin $admin = null,
        string $note = 'Pembayaran terkonfirmasi',
        ?string $ipAddress = null
    ): Subscription {
        return Cache::lock("sub_settle:{$subscription->id}", 10)->block(5, function () use ($subscription, $admin, $note, $ipAddress): Subscription {
            return DB::transaction(function () use ($subscription, $admin, $note, $ipAddress): Subscription {
                /** @var Subscription $locked */
                $locked = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);

                if ($locked->status === SubscriptionStatus::Paid) {
                    return $locked;
                }

                /** @var User $user */
                $user = User::query()->lockForUpdate()->findOrFail($locked->user_id);

                $baseExpiry = ($user->pro_expires_at !== null && $user->pro_expires_at->isFuture())
                    ? $user->pro_expires_at
                    : now();
                $newExpiry = $baseExpiry->copy()->addDays($locked->duration_days);

                $locked->update([
                    'status' => SubscriptionStatus::Paid,
                    'paid_at' => now(),
                    'expires_at' => $newExpiry,
                    'verified_by_admin_id' => $admin?->id,
                    'verification_note' => $note,
                ]);

                $user->update([
                    'plan_status' => PlanStatus::Pro,
                    'pro_expires_at' => $newExpiry,
                ]);

                if ($admin) {
                    AdminAuditLog::query()->create([
                        'actor_type' => 'admin',
                        'admin_id' => $admin->id,
                        'action_code' => 'APPROVE_QRIS_MANUAL',
                        'target_type' => Subscription::class,
                        'target_id' => $locked->id,
                        'target_label' => $user->displayName().' ('.$locked->invoice_code.')',
                        'reason_note' => $note,
                        'ip_address' => $ipAddress,
                        'created_at' => now(),
                    ]);
                }

                $formattedExpiry = $newExpiry->translatedFormat('d M Y');
                if (config('queue.default') !== 'sync') {
                    SendWhatsAppNotificationJob::dispatch(
                        $user->whatsapp_number,
                        "Pembayaran Rinciin {$locked->invoice_code} (Rp ".number_format($locked->amount_idr, 0, ',', '.').") sudah lunas. Akun Pro Unlimited Anda aktif sampai {$formattedExpiry}."
                    );
                }

                return $locked->fresh();
            });
        });
    }

    private function generateInvoiceCode(): string
    {
        $prefix = '#QR-'.now()->format('ymd').'-';
        $count = Subscription::query()->where('invoice_code', 'like', $prefix.'%')->count() + 1;

        return $prefix.str_pad((string) $count, 2, '0', STR_PAD_LEFT).strtoupper(substr(uniqid(), -2));
    }
}
