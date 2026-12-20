<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PaymentWebhookLog;
use App\Models\Subscription;
use App\Services\Admin\ActionCenterService;
use App\Services\Billing\Mayar\MayarApiException;
use App\Services\Billing\SubscriptionBillingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class WebhookAdminController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');
        $issueFilter = (string) $request->query('filter', '');
        $selectedId = (int) $request->query('inspect', 0);

        $query = PaymentWebhookLog::query()->with('subscription.user');

        if ($issueFilter === 'issue') {
            $statusFilter = 'issue';
            $query->where(function ($q): void {
                $q->where('signature_valid', false)
                    ->orWhereNull('processed_at')
                    ->orWhereIn('status', ['failed', 'ignored']);
            });
        } elseif ($statusFilter === 'processed') {
            $query->whereIn('status', ['processed', 'completed']);
        } elseif ($statusFilter !== 'semua' && $statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        $logs = $query->orderByDesc('id')->paginate(25)->withQueryString();
        $inspectedLog = $selectedId > 0
            ? PaymentWebhookLog::query()->with('subscription.user')->find($selectedId)
            : $logs->first();

        $pendingMayarCount = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', 'mayar')
            ->whereNotNull('gateway_transaction_id')
            ->count();

        $failedWebhookCount = PaymentWebhookLog::query()
            ->whereIn('status', ['failed', 'ignored'])
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return view('admin.billing.webhooks', [
            'logs' => $logs,
            'inspectedLog' => $inspectedLog,
            'statusFilter' => $statusFilter,
            'pendingMayarCount' => $pendingMayarCount,
            'failedWebhookCount' => $failedWebhookCount,
        ]);
    }

    public function show(PaymentWebhookLog $webhookLog): RedirectResponse
    {
        return redirect()->route('admin.billing.webhooks', ['inspect' => $webhookLog->id]);
    }

    public function reconcileBatch(Request $request, SubscriptionBillingService $billing): RedirectResponse
    {
        $pending = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->where('gateway_provider', 'mayar')
            ->whereNotNull('gateway_transaction_id')
            ->orderBy('last_checked_at')
            ->limit(15)
            ->get();

        $settled = 0;
        $checked = 0;
        $failed = 0;
        $rateLimited = false;

        foreach ($pending as $subscription) {
            try {
                $checked++;
                $result = $billing->reconcileSubscription($subscription, 0, null, true);
                if ($result['paid'] ?? false) {
                    $settled++;
                }
            } catch (MayarApiException $e) {
                $failed++;
                if ($e->isRateLimited()) {
                    $rateLimited = true;
                    break;
                }
            } catch (\Throwable $e) {
                $failed++;
                \Illuminate\Support\Facades\Log::warning('Admin batch reconcile failed for subscription.', [
                    'subscription_id' => $subscription->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RECONCILE_MAYAR_BATCH',
            'target_type' => PaymentWebhookLog::class,
            'target_id' => 0,
            'target_label' => 'Rekonsiliasi Batch Mayar',
            'reason_note' => "Dicek {$checked} tagihan, lunas {$settled}".($rateLimited ? ' (kena 429 rate-limit)' : ''),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        $msg = "Rekonsiliasi batch selesai: {$checked} tagihan diperiksa, {$settled} berhasil dilunaskan.";
        if ($rateLimited) {
            $msg .= ' Mayar rate-limit tercapai, sisanya akan dilanjut otomatis oleh cron.';
        }

        return back()->with('success', $msg);
    }
}
