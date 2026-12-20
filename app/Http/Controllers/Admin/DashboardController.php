<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\AdminAuditLog;
use App\Models\BusinessProfile;
use App\Models\CashflowEntry;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\PriceCalculation;
use App\Models\Product;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappOtp;
use App\Services\Admin\ActionCenterService;
use App\Services\Billing\EntitlementService;
use App\Services\Billing\Gateways\GatewayRegistry;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        EntitlementService $entitlement,
        GatewayRegistry $registry,
        VexaHostWhatsAppGateway $waGateway
    ): View {
        $monthRevenue = (int) Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount_idr');

        $prevMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = now()->subMonthNoOverflow()->endOfMonth();
        $prevMonthRevenue = (int) Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereBetween('paid_at', [$prevMonthStart, $prevMonthEnd])
            ->sum('amount_idr');

        $paidCountMonth = Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->count();

        $totalMerchants = User::query()->whereNull('anonymized_at')->count();
        $totalOutlets = BusinessProfile::query()->count();
        $proUsersCount = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->where(fn ($q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))
            ->count();
        $partnerUsersCount = User::query()
            ->whereNull('anonymized_at')
            ->where('is_partner', true)
            ->count();
        $freeUsersCount = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Free)
            ->count();
        $blockedUsersCount = User::query()
            ->whereNull('anonymized_at')
            ->whereNotNull('blocked_at')
            ->count();

        $quotaLimit = $entitlement->freeQuotaLimit();
        $exhaustedFreeCount = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Free)
            ->where(function ($q) use ($quotaLimit): void {
                $q->where('free_calc_used', '>=', $quotaLimit)
                    ->orWhere('free_hpp_used', '>=', $quotaLimit)
                    ->orWhere('free_sales_used', '>=', $quotaLimit)
                    ->orWhere('free_cashflow_used', '>=', $quotaLimit);
            })
            ->count();

        $active7dCount = User::query()
            ->whereNull('anonymized_at')
            ->where('last_active_at', '>=', now()->subDays(7))
            ->count();
        $todayNewUsersCount = User::query()
            ->whereNull('anonymized_at')
            ->whereDate('created_at', today())
            ->count();

        $todayCalcCount = PriceCalculation::query()->whereDate('created_at', today())->count();
        $todayOtpCount = WhatsappOtp::query()->whereDate('created_at', today())->count();
        $todayOtpFailed = WhatsappOtp::query()->whereDate('created_at', today())->where('status', 'failed')->count();

        $totalProducts = Product::query()->count();
        $boncosProductsCount = Product::query()->where('is_boncos', true)->count();
        $todayPortions = (int) DailySale::query()->whereDate('sale_date', today())->sum('qty');
        $todayRefunds = DailyRefund::query()->whereDate('sale_date', today())->count();
        $todayCashEntries = CashflowEntry::query()->whereDate('cash_date', today())->count();

        $paidActiveUsers = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->where('is_partner', false)
            ->where(fn ($q) => $q->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))
            ->get(['id', 'plan_status', 'plan_tier']);
        $estimatedMrr = (int) $paidActiveUsers->sum(
            fn (User $u): int => $entitlement->planMonthlyPriceIdr($u->resolvedPlanTier())
        );

        $pendingQrisQueue = Subscription::query()
            ->with(['user.businessProfiles'])
            ->where('status', SubscriptionStatus::Pending)
            ->orderByDesc('user_claimed_paid_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $expiringSoonUsers = User::query()
            ->with('businessProfiles')
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->whereNotNull('pro_expires_at')
            ->whereBetween('pro_expires_at', [now(), now()->addDays(3)])
            ->orderBy('pro_expires_at')
            ->limit(6)
            ->get();

        $recentUsers = User::query()
            ->with('businessProfiles')
            ->whereNull('anonymized_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentTransactions = Subscription::query()
            ->with(['user.businessProfiles'])
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        return view('admin.dashboard', [
            'monthRevenue' => $monthRevenue,
            'prevMonthRevenue' => $prevMonthRevenue,
            'estimatedMrr' => $estimatedMrr,
            'paidCountMonth' => $paidCountMonth,
            'totalMerchants' => $totalMerchants,
            'totalOutlets' => $totalOutlets,
            'proUsersCount' => $proUsersCount,
            'partnerUsersCount' => $partnerUsersCount,
            'freeUsersCount' => $freeUsersCount,
            'blockedUsersCount' => $blockedUsersCount,
            'exhaustedFreeCount' => $exhaustedFreeCount,
            'active7dCount' => $active7dCount,
            'todayNewUsersCount' => $todayNewUsersCount,
            'todayCalcCount' => $todayCalcCount,
            'todayOtpCount' => $todayOtpCount,
            'todayOtpFailed' => $todayOtpFailed,
            'totalProducts' => $totalProducts,
            'boncosProductsCount' => $boncosProductsCount,
            'todayPortions' => $todayPortions,
            'todayRefunds' => $todayRefunds,
            'todayCashEntries' => $todayCashEntries,
            'pendingQrisQueue' => $pendingQrisQueue,
            'pendingQrisCount' => Subscription::query()->where('status', SubscriptionStatus::Pending)->count(),
            'actionCenterCount' => ActionCenterService::totalCount(),
            'expiringSoonUsers' => $expiringSoonUsers,
            'recentUsers' => $recentUsers,
            'recentTransactions' => $recentTransactions,
            'activeGateway' => $registry->activeCode(),
            'waConfigured' => $waGateway->isConfigured(),
        ]);
    }

    public function sendWaReminder(Request $request, User $user): RedirectResponse
    {
        $expiryLabel = $user->pro_expires_at?->translatedFormat('d M Y') ?? 'segera';
        $message = "Halo {$user->displayName()}, paket {$user->planTierLabel()} Rinciin Anda akan berakhir pada {$expiryLabel}. Perpanjang via QRIS agar pencatatan harga jual, HPP, penjualan & arus kas tetap lancar.";
        $adminId = Auth::guard('admin')->id();

        if (config('queue.default') !== 'sync') {
            SendWhatsAppNotificationJob::dispatch($user->whatsapp_number, $message, 'reminder', $user->id, $adminId);
            $flashKey = 'success';
            $flashMsg = "Pengingat WhatsApp dijadwalkan untuk {$user->displayName()}.";
        } else {
            SendWhatsAppNotificationJob::dispatchSync($user->whatsapp_number, $message, 'reminder', $user->id, $adminId);
            $lastLog = \App\Models\WhatsappMessageLog::query()
                ->where('user_id', $user->id)
                ->where('message_type', 'reminder')
                ->latest('id')
                ->first();
            if ($lastLog && $lastLog->status === 'failed') {
                $flashKey = 'error';
                $flashMsg = 'Gagal mengirim pengingat WhatsApp: '.($lastLog->error_message ?: 'cek Log Pesan WA.');
            } else {
                $flashKey = 'success';
                $flashMsg = "Pengingat WhatsApp berhasil dikirim ke {$user->displayName()}.";
            }
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $adminId,
            'action_code' => 'SEND_EXPIRY_REMINDER_WA',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => 'Kirim pengingat WA masa aktif habis',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return back()->with($flashKey, $flashMsg);
    }
}
