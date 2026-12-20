<?php

namespace App\Services\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Models\Admin;
use App\Models\CashflowEntry;
use App\Models\CashflowUnit;
use App\Models\DataDeletionRequest;
use App\Models\PaymentWebhookLog;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WhatsappMessageLog;
use App\Services\Billing\EntitlementService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ActionCenterService
{
    public const CACHE_KEY = 'admin:action_center_count:v1';

    public static function totalCount(): int
    {
        return (int) Cache::remember(self::CACHE_KEY, 60, fn () => (int) collect(self::cards())->sum('count'));
    }

    public static function invalidate(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Hanya hal yang benar-benar menunggu keputusan/tindakan manusia (pola ActionCenter Pesanvo).
     *
     * @return array<int, array{
     *     key: string,
     *     title: string,
     *     count: int,
     *     description: string,
     *     url: string,
     *     cta: string,
     *     tone: string
     * }>
     */
    public static function cards(): array
    {
        $quotaLimit = app(EntitlementService::class)->freeQuotaLimit();

        $pendingClaimedQris = Subscription::query()
            ->where('status', SubscriptionStatus::Pending)
            ->where(function ($q): void {
                $q->whereNotNull('user_claimed_paid_at')
                    ->orWhere('created_at', '<=', now()->subMinutes(15));
            })
            ->count();

        $failedWebhooks24h = PaymentWebhookLog::query()
            ->where('created_at', '>=', now()->subDay())
            ->where(function ($q): void {
                $q->where('signature_valid', false)->orWhereNull('processed_at');
            })
            ->count();

        $pdpPending = DataDeletionRequest::query()->where('status', 'pending')->count();

        $expiringPro = User::query()
            ->whereNull('anonymized_at')
            ->whereNull('blocked_at')
            ->where('plan_status', PlanStatus::Pro)
            ->whereNotNull('pro_expires_at')
            ->whereBetween('pro_expires_at', [now(), now()->addDays(3)])
            ->count();

        $exhaustedFree = User::query()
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

        $waFailed24h = Schema::hasTable('whatsapp_message_logs')
            ? WhatsappMessageLog::query()->where('created_at', '>=', now()->subDay())->where('status', 'failed')->count()
            : 0;

        $failedJobs = Schema::hasTable('failed_jobs')
            ? (int) DB::table('failed_jobs')->count()
            : 0;

        $standardUnitNames = CashflowUnit::query()->pluck('name')->map(fn ($n) => strtolower((string) $n))->all();
        $customUnitCandidates = CashflowEntry::query()
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->having('total', '>=', 5)
            ->get()
            ->filter(fn ($row) => ! in_array(strtolower((string) $row->unit_name), $standardUnitNames, true))
            ->count();

        $adminsNo2fa = Admin::query()
            ->where('role', 'superadmin')
            ->where('is_active', true)
            ->whereNull('two_factor_confirmed_at')
            ->count();

        return [
            [
                'key' => 'pending_qris',
                'title' => 'Tagihan QRIS Klaim / Menggantung',
                'count' => $pendingClaimedQris,
                'description' => 'Pembayaran menunggu konfirmasi mutasi atau sinkron status ke Mayar.',
                'url' => route('admin.billing.index', ['status' => 'pending']),
                'cta' => 'Cek Antrean Tagihan',
                'tone' => 'danger',
            ],
            [
                'key' => 'failed_webhooks',
                'title' => 'Webhook Pembayaran Bermasalah (24 Jam)',
                'count' => $failedWebhooks24h,
                'description' => 'Signature tidak valid atau payload Mayar belum berhasil diproses.',
                'url' => route('admin.billing.webhooks', ['filter' => 'issue']),
                'cta' => 'Periksa Webhook',
                'tone' => 'danger',
            ],
            [
                'key' => 'pdp_pending',
                'title' => 'Permintaan Hapus Data UU PDP',
                'count' => $pdpPending,
                'description' => 'Pengajuan penghapusan/anonimisasi data akun merchant menunggu keputusan.',
                'url' => route('admin.system.audit', ['tab' => 'pdp']),
                'cta' => 'Proses UU PDP',
                'tone' => 'danger',
            ],
            [
                'key' => 'expiring_pro',
                'title' => 'Langganan Pro Habis dalam 3 Hari',
                'count' => $expiringPro,
                'description' => 'Merchant aktif berbayar yang perlu dikirimi pengingat perpanjangan WA.',
                'url' => route('admin.merchants.index', ['filter' => 'expiring']),
                'cta' => 'Lihat & Follow-Up',
                'tone' => 'warning',
            ],
            [
                'key' => 'exhausted_free',
                'title' => "Prospek Hot: Kuota Gratis Mentok {$quotaLimit}/{$quotaLimit}",
                'count' => $exhaustedFree,
                'description' => 'Merchant gratis yang sudah mentok limit fitur — kandidat terkuat upgrade Pro.',
                'url' => route('admin.merchants.index', ['filter' => 'quota_full']),
                'cta' => 'Follow-Up Upgrade',
                'tone' => 'warning',
            ],
            [
                'key' => 'wa_failed',
                'title' => 'Notifikasi WhatsApp Gagal (24 Jam)',
                'count' => $waFailed24h,
                'description' => 'Pesan WA lewat VexaHost gagal terkirim — cek koneksi/API Key gateway.',
                'url' => route('admin.comms.wa-logs', ['status' => 'failed']),
                'cta' => 'Cek Log WA',
                'tone' => 'danger',
            ],
            [
                'key' => 'failed_jobs',
                'title' => 'Background Jobs Gagal',
                'count' => $failedJobs,
                'description' => 'Tugas antrean latar gagal dan butuh retry manual atau pembersihan.',
                'url' => route('admin.system.health'),
                'cta' => 'Kelola Antrean',
                'tone' => 'danger',
            ],
            [
                'key' => 'custom_units',
                'title' => 'Satuan Kustom Sering Dipakai (>= 5x)',
                'count' => $customUnitCandidates,
                'description' => 'Satuan baru ketikan merchant yang layak dipromosikan ke dropdown standar.',
                'url' => route('admin.pricing.units'),
                'cta' => 'Promosikan Satuan',
                'tone' => 'neutral',
            ],
            [
                'key' => 'admin_no_2fa',
                'title' => 'Superadmin Belum Pasang 2FA',
                'count' => $adminsNo2fa,
                'description' => 'Rekam keamanan tambahan bagi akun administrator penuh.',
                'url' => route('admin.system.team'),
                'cta' => 'Cek Tim Admin',
                'tone' => 'neutral',
            ],
        ];
    }
}
