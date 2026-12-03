<?php

namespace App\Services\Billing;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\Admin;
use App\Models\AdminAuditLog;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\Gateways\GatewayRegistry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SubscriptionBillingService
{
    public function __construct(
        private readonly EntitlementService $entitlement,
        private readonly GatewayRegistry $registry
    ) {
    }

    public function createQrisInvoice(User $user): Subscription
    {
        $activeCode = $this->registry->activeCode();

        // Reuse invoice pending pada gateway aktif yang belum expired agar tidak spam invoice dobel
        $existing = $user->subscriptions()
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', $activeCode)
            ->where('qris_expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($existing) {
            return $this->syncPendingCheckoutUrl($existing);
        }

        $amount = $this->entitlement->subscriptionPriceIdr();
        $invoiceCode = $this->generateInvoiceCode();

        $subscription = Subscription::query()->create([
            'user_id' => $user->id,
            'invoice_code' => $invoiceCode,
            'plan_code' => 'pro_monthly',
            'amount_idr' => $amount,
            'duration_days' => 30,
            'payment_method' => 'qris',
            'gateway_provider' => $activeCode,
            'status' => SubscriptionStatus::Pending,
            'qris_expires_at' => now()->addMinutes((int) config('services.qris.expiry_minutes', 15)),
        ]);

        $gateway = $this->registry->resolve();
        try {
            $charge = $gateway->createQrisCharge($subscription);
        } catch (\Throwable $e) {
            $subscription->delete();
            throw $e;
        }

        $subscription->update([
            'gateway_provider' => $gateway->code(),
            'gateway_reference' => $charge['gateway_reference'],
            'qris_payload' => $charge['qris_payload'],
            'qris_expires_at' => $charge['qris_expires_at'],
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
        if (! $gateway instanceof \App\Services\Billing\Gateways\MayarQrisGateway) {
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

    public function checkGatewayAndSync(Subscription $subscription): Subscription
    {
        if ($subscription->status === SubscriptionStatus::Paid) {
            return $subscription;
        }

        $gateway = $this->registry->resolve($subscription->gateway_provider);
        $status = $gateway->queryChargeStatus($subscription);

        if ($status['paid']) {
            return $this->markAsPaid($subscription, null, 'Terverifikasi otomatis dari gateway QRIS');
        }

        if ($status['expired']) {
            $subscription->update(['status' => SubscriptionStatus::Expired]);
        }

        return $subscription->fresh();
    }

    public function markUserClaimedPaid(Subscription $subscription): Subscription
    {
        $subscription = $this->checkGatewayAndSync($subscription);

        if ($subscription->status === SubscriptionStatus::Pending && $subscription->user_claimed_paid_at === null) {
            $subscription->update([
                'user_claimed_paid_at' => now(),
            ]);
        }

        return $subscription->fresh();
    }

    /**
     * Idempotent settlement dengan distributed lock + DB lockForUpdate (anti double extension).
     */
    public function markAsPaid(
        Subscription $subscription,
        ?Admin $admin = null,
        string $note = 'Pembayaran QRIS terkonfirmasi',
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
