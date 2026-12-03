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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monthRevenue = (int) Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount_idr');

        $paidCountMonth = Subscription::query()
            ->where('status', SubscriptionStatus::Paid)
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->count();

        $totalMerchants = User::query()->whereNull('anonymized_at')->count();
        $totalOutlets = BusinessProfile::query()->count();
        $proUsersCount = User::query()->whereNull('anonymized_at')->where('plan_status', PlanStatus::Pro)->count();
        $freeUsersCount = User::query()->whereNull('anonymized_at')->where('plan_status', PlanStatus::Free)->count();

        $todayCalcCount = PriceCalculation::query()->whereDate('created_at', today())->count();
        $todayOtpCount = WhatsappOtp::query()->whereDate('created_at', today())->count();
        $todayOtpFailed = WhatsappOtp::query()->whereDate('created_at', today())->where('status', 'failed')->count();

        $totalProducts = Product::query()->count();
        $boncosProductsCount = Product::query()->where('is_boncos', true)->count();
        $todayPortions = (int) DailySale::query()->whereDate('sale_date', today())->sum('qty');
        $todayRefunds = DailyRefund::query()->whereDate('sale_date', today())->count();
        $todayCashEntries = CashflowEntry::query()->whereDate('cash_date', today())->count();

        $pendingQrisQueue = Subscription::query()
            ->with(['user.businessProfiles'])
            ->where('status', SubscriptionStatus::Pending)
            ->orderByDesc('user_claimed_paid_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get();

        $expiringSoonUsers = User::query()
            ->with('businessProfiles')
            ->whereNull('anonymized_at')
            ->where('plan_status', PlanStatus::Pro)
            ->whereNotNull('pro_expires_at')
            ->whereBetween('pro_expires_at', [now(), now()->addDays(2)])
            ->get();

        $recentTransactions = Subscription::query()
            ->with(['user.businessProfiles'])
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'monthRevenue' => $monthRevenue,
            'paidCountMonth' => $paidCountMonth,
            'totalMerchants' => $totalMerchants,
            'totalOutlets' => $totalOutlets,
            'proUsersCount' => $proUsersCount,
            'freeUsersCount' => $freeUsersCount,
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
            'expiringSoonUsers' => $expiringSoonUsers,
            'recentTransactions' => $recentTransactions,
        ]);
    }

    public function sendWaReminder(Request $request, User $user): RedirectResponse
    {
        $expiryLabel = $user->pro_expires_at?->translatedFormat('d M Y') ?? 'segera';
        $message = "Halo {$user->displayName()}, paket Rinciin Pro Anda akan berakhir pada {$expiryLabel}. Perpanjang Rp 12.000 via QRIS agar pencatatan HPP, penjualan & arus kas tetap lancar.";

        if (config('queue.default') !== 'sync') {
            SendWhatsAppNotificationJob::dispatch($user->whatsapp_number, $message);
        } else {
            SendWhatsAppNotificationJob::dispatchSync($user->whatsapp_number, $message);
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'SEND_EXPIRY_REMINDER_WA',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => 'Kirim pengingat WA masa aktif habis',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Pengingat WhatsApp berhasil dikirim ke {$user->displayName()}.");
    }
}
