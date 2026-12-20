<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PlanStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\BusinessProfile;
use App\Models\CashflowEntry;
use App\Models\CustomerTag;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\PriceCalculation;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Admin\ActionCenterService;
use App\Services\Billing\EntitlementService;
use App\Services\Compliance\AccountDeletionService;
use App\Services\Ledger\DailyLedgerService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantController extends Controller
{
    public function index(Request $request, EntitlementService $entitlement): View
    {
        $filter = (string) $request->query('filter', 'semua');
        $q = trim((string) $request->query('q', ''));
        $rawSource = trim((string) $request->query('source', ''));
        $source = in_array($rawSource, ['', 'semua'], true) ? 'semua' : ($rawSource === 'unrecorded' ? 'none' : $rawSource);
        $tagId = (string) $request->query('tag', '');
        $rawSecurity = trim((string) $request->query('security', ''));
        $security = in_array($rawSecurity, ['', 'semua'], true) ? 'semua' : $rawSecurity;
        $sort = (string) $request->query('sort', 'terbaru');
        $quotaLimit = $entitlement->freeQuotaLimit();

        $query = $this->buildFilteredQuery($filter, $q, $source, $tagId, $security, $quotaLimit)
            ->with([
                'businessProfiles' => fn ($bp) => $bp
                    ->with(['products'])
                    ->withCount([
                        'products',
                        'products as boncos_products_count' => fn ($pq) => $pq->where('is_boncos', true),
                    ])
                    ->orderByDesc('is_default')
                    ->orderBy('id'),
                'tags',
            ])
            ->withCount('businessProfiles')
            ->withSum([
                'subscriptions as paid_ltv_idr' => fn ($s) => $s->where('status', SubscriptionStatus::Paid),
            ], 'amount_idr');

        $since30d = now()->subDays(29)->toDateString();
        if (in_array($sort, ['active', 'aktif_terakhir'], true)) {
            $query->orderByDesc('last_active_at')->orderByDesc('id');
        } elseif ($sort === 'ltv') {
            $query->orderByDesc('paid_ltv_idr')->orderByDesc('id');
        } elseif ($sort === 'omzet_tertinggi') {
            $query->addSelect([
                'portions_30d_sort' => DailySale::query()
                    ->selectRaw('COALESCE(SUM(qty), 0)')
                    ->join('business_profiles', 'business_profiles.id', '=', 'daily_sales.business_profile_id')
                    ->whereColumn('business_profiles.user_id', 'users.id')
                    ->where('daily_sales.sale_date', '>=', $since30d),
            ])->orderByDesc('portions_30d_sort')->orderByDesc('id');
        } elseif ($sort === 'pro_segera_habis') {
            $query->orderByRaw("CASE WHEN plan_status = 'pro' AND pro_expires_at IS NOT NULL THEN 0 ELSE 1 END ASC")
                ->orderBy('pro_expires_at')
                ->orderByDesc('id');
        } elseif (in_array($sort, ['outlets', 'toko_terbanyak'], true)) {
            $query->orderByDesc('business_profiles_count')->orderByDesc('id');
        } else {
            $query->orderByDesc('id');
        }

        $merchants = $query->paginate(20)->withQueryString();

        // Agregasi 1 query batch (hindari N+1) untuk aktivitas 30 hari & hitung cepat per halaman
        $storeToUser = [];
        foreach ($merchants as $merchant) {
            foreach ($merchant->businessProfiles as $bp) {
                $storeToUser[$bp->id] = $merchant->id;
            }
        }
        $storeIds = array_keys($storeToUser);

        $calcByUser = [];
        $portions30dByUser = [];
        if ($storeIds !== []) {
            $calcRows = PriceCalculation::query()
                ->selectRaw('business_profile_id, count(*) as total')
                ->whereIn('business_profile_id', $storeIds)
                ->groupBy('business_profile_id')
                ->get();
            foreach ($calcRows as $row) {
                $uid = $storeToUser[$row->business_profile_id] ?? null;
                if ($uid) {
                    $calcByUser[$uid] = ($calcByUser[$uid] ?? 0) + (int) $row->total;
                }
            }

            $saleRows = DailySale::query()
                ->selectRaw('business_profile_id, sum(qty) as total_qty')
                ->whereIn('business_profile_id', $storeIds)
                ->where('sale_date', '>=', now()->subDays(29)->toDateString())
                ->groupBy('business_profile_id')
                ->get();
            foreach ($saleRows as $row) {
                $uid = $storeToUser[$row->business_profile_id] ?? null;
                if ($uid) {
                    $portions30dByUser[$uid] = ($portions30dByUser[$uid] ?? 0) + (int) $row->total_qty;
                }
            }
        }

        $acquisitionCounts = User::query()
            ->whereNull('anonymized_at')
            ->selectRaw('acquisition_source, count(*) as total')
            ->groupBy('acquisition_source')
            ->pluck('total', 'acquisition_source');

        $acquisitionBreakdown = collect(User::acquisitionSourceLabels())
            ->map(fn (string $label, string $code): array => [
                'code' => $code,
                'label' => $label,
                'count' => (int) ($acquisitionCounts[$code] ?? 0),
            ])
            ->filter(fn (array $row): bool => $row['count'] > 0)
            ->sortByDesc('count')
            ->values();

        return view('admin.merchants.index', [
            'merchants' => $merchants,
            'filter' => $filter,
            'searchQuery' => $q,
            'selectedSource' => $source,
            'selectedTag' => $tagId,
            'selectedSecurity' => $security,
            'sort' => $sort,
            'quotaLimit' => $quotaLimit,
            'calcByUser' => $calcByUser,
            'portions30dByUser' => $portions30dByUser,
            'allTags' => CustomerTag::query()->orderBy('name')->get(),
            'acquisitionLabels' => User::acquisitionSourceLabels(),
            'acquisitionBreakdown' => $acquisitionBreakdown,
            'counts' => $this->segmentCounts($quotaLimit),
        ]);
    }

    public function show(Request $request, User $user, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        abort_if($user->anonymized_at !== null, 404);

        $activeTab = (string) $request->query('tab', 'ringkasan');
        if (! in_array($activeTab, ['ringkasan', 'outlet', 'aktivitas', 'billing', 'crm', 'keamanan'], true)) {
            $activeTab = 'ringkasan';
        }

        $user->load([
            'businessProfiles.products.hppItems',
            'businessProfiles.menuCategories',
            'businessProfiles.priceCalculations.platform',
            'tags',
            'customerNotes.admin',
            'whatsappMessageLogs.sentByAdmin',
            'blockedByAdmin',
            'subscriptions.verifiedByAdmin',
            'subscriptions.promoCode',
            'dataDeletionRequests',
        ]);

        $stores = $user->businessProfiles
            ->sortBy([['is_default', 'desc'], ['id', 'asc']])
            ->values();
        $storeIds = $stores->pluck('id')->all();

        $ledgerSummary = $stores->isNotEmpty() ? $ledger->summaryForDate($stores, now()) : null;
        $ledger30d = $stores->isNotEmpty() ? $ledger->summaryForRange($stores, now()->subDays(29), now()) : null;

        $allProducts = $stores->flatMap->products;
        $boncosProducts = $allProducts->where('is_boncos', true)->values();
        $totalCalculations = $storeIds === []
            ? 0
            : PriceCalculation::query()->whereIn('business_profile_id', $storeIds)->count();
        $recentCalculations = $storeIds === []
            ? collect()
            : PriceCalculation::query()
                ->with(['platform', 'businessProfile'])
                ->whereIn('business_profile_id', $storeIds)
                ->orderByDesc('id')
                ->limit(25)
                ->get();

        $recentSales = $storeIds === []
            ? collect()
            : DailySale::query()
                ->with('businessProfile')
                ->whereIn('business_profile_id', $storeIds)
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->limit(30)
                ->get();

        $recentRefunds = $storeIds === []
            ? collect()
            : DailyRefund::query()
                ->with('businessProfile')
                ->whereIn('business_profile_id', $storeIds)
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->limit(20)
                ->get();

        $recentCashEntries = $storeIds === []
            ? collect()
            : CashflowEntry::query()
                ->with('businessProfile')
                ->whereIn('business_profile_id', $storeIds)
                ->orderByDesc('cash_date')
                ->orderByDesc('id')
                ->limit(25)
                ->get();

        $channelBreakdown = $storeIds === []
            ? collect()
            : DailySale::query()
                ->selectRaw('platform_code, sum(qty) as total_qty, sum(total_omzet_idr) as total_omzet')
                ->whereIn('business_profile_id', $storeIds)
                ->groupBy('platform_code')
                ->orderByDesc('total_omzet')
                ->get();

        $lifetimeStats = [
            'calc_count' => $totalCalculations,
            'sale_qty' => $storeIds === [] ? 0 : (int) DailySale::query()->whereIn('business_profile_id', $storeIds)->sum('qty'),
            'sale_omzet' => $storeIds === [] ? 0 : (int) DailySale::query()->whereIn('business_profile_id', $storeIds)->sum('total_omzet_idr'),
            'refund_count' => $storeIds === [] ? 0 : DailyRefund::query()->whereIn('business_profile_id', $storeIds)->count(),
            'cash_entries' => $storeIds === [] ? 0 : CashflowEntry::query()->whereIn('business_profile_id', $storeIds)->count(),
            'ltv_idr' => (int) $user->subscriptions->where('status', SubscriptionStatus::Paid)->sum('amount_idr'),
            'paid_count' => $user->subscriptions->where('status', SubscriptionStatus::Paid)->count(),
        ];

        $auditTrail = AdminAuditLog::query()
            ->with('admin')
            ->where('target_type', User::class)
            ->where('target_id', $user->id)
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        $health = $this->computeHealthScore($user, $stores, $allProducts, $lifetimeStats);

        return view('admin.merchants.show', [
            'merchant' => $user,
            'activeTab' => $activeTab,
            'stores' => $stores,
            'ledgerSummary' => $ledgerSummary,
            'ledger30d' => $ledger30d,
            'boncosProducts' => $boncosProducts,
            'recentCalculations' => $recentCalculations,
            'recentSales' => $recentSales,
            'recentRefunds' => $recentRefunds,
            'recentCashEntries' => $recentCashEntries,
            'channelBreakdown' => $channelBreakdown,
            'lifetimeStats' => $lifetimeStats,
            'auditTrail' => $auditTrail,
            'allTags' => CustomerTag::query()->orderBy('name')->get(),
            'quotaLimit' => $entitlement->freeQuotaLimit(),
            'health' => $health,
            'tempPasswordFlash' => session('temp_password_once'),
        ]);
    }

    public function confirmAction(User $user, string $action): View
    {
        $meta = match ($action) {
            'extend' => [
                'type' => 'extend',
                'method' => 'POST',
                'url' => route('admin.merchants.extend', $user),
                'title' => 'Perpanjang Pro / Rekanan Manual',
                'buttonLabel' => 'Aktifkan Sekarang',
                'danger' => false,
            ],
            'reset-quota' => [
                'type' => 'reset',
                'method' => 'POST',
                'url' => route('admin.merchants.reset-quota', $user),
                'title' => 'Reset Kuota Gratis Semua Menu (0/3)',
                'buttonLabel' => 'Reset Kuota 0/3 Semua Menu',
                'danger' => false,
            ],
            'blokir' => [
                'type' => 'block',
                'method' => 'POST',
                'url' => route('admin.merchants.block', $user),
                'title' => $user->isBlocked() ? 'Buka Blokir Akun Merchant' : 'Tangguhkan / Blokir Akun Merchant',
                'buttonLabel' => $user->isBlocked() ? 'Buka Blokir Akun' : 'Tangguhkan Akun',
                'danger' => ! $user->isBlocked(),
            ],
            'reset-keamanan' => [
                'type' => 'reset_security',
                'method' => 'POST',
                'url' => route('admin.merchants.reset-security', $user),
                'title' => 'Pulihkan Akses Keamanan (PIN / Password / OTP)',
                'buttonLabel' => 'Terapkan Pemulihan Akses',
                'danger' => false,
            ],
            'hapus-pdp' => [
                'type' => 'pdp',
                'method' => 'DELETE',
                'url' => route('admin.merchants.pdp-delete', $user),
                'title' => 'Hapus Akun & Data (Permintaan UU PDP)',
                'buttonLabel' => 'Hapus Permanen UU PDP',
                'danger' => true,
            ],
            default => abort(404),
        };

        return view('admin.merchants.action', [
            'merchant' => $user,
            'meta' => $meta,
        ]);
    }

    public function exportCsv(Request $request, EntitlementService $entitlement): StreamedResponse
    {
        $filter = (string) $request->query('filter', 'semua');
        $q = trim((string) $request->query('q', ''));
        $source = trim((string) $request->query('source', ''));
        $tagId = (string) $request->query('tag', '');
        $security = trim((string) $request->query('security', ''));
        $quotaLimit = $entitlement->freeQuotaLimit();

        $users = $this->buildFilteredQuery($filter, $q, $source, $tagId, $security, $quotaLimit)
            ->with(['businessProfiles.products', 'tags'])
            ->withSum([
                'subscriptions as paid_ltv_idr' => fn ($s) => $s->where('status', SubscriptionStatus::Paid),
            ], 'amount_idr')
            ->orderBy('id')
            ->get();

        return response()->streamDownload(function () use ($users, $quotaLimit): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID',
                'Nama',
                'WhatsApp',
                'Email',
                'Sumber Kenal',
                'Usaha Utama',
                'Kota',
                'Jumlah Outlet',
                'Status Paket',
                'Rekanan',
                'Berlaku Sampai',
                'Total LTV (Rp)',
                'Total Menu',
                'Menu Boncos',
                'Kuota Hitung',
                'Kuota HPP',
                'Kuota Penjualan',
                'Kuota Kas',
                'Keamanan',
                'Tag CRM',
                'Terakhir Aktif',
                'Tgl Daftar',
            ]);

            foreach ($users as $u) {
                $firstBp = $u->businessProfiles->first();
                $allProds = $u->businessProfiles->flatMap->products;
                fputcsv($out, [
                    $u->id,
                    $u->full_name_optional ?? '-',
                    $u->formattedWhatsapp(),
                    $u->email_optional ?? '-',
                    $u->acquisitionSourceLabel(),
                    $firstBp?->business_name_optional ?? '-',
                    $firstBp?->city_optional ?? '-',
                    $u->businessProfiles->count(),
                    $u->isBlocked() ? 'blocked' : $u->plan_status->value,
                    $u->is_partner ? 'Ya' : 'Tidak',
                    $u->pro_expires_at?->format('Y-m-d') ?? '-',
                    (int) ($u->paid_ltv_idr ?? 0),
                    $allProds->count(),
                    $allProds->where('is_boncos', true)->count(),
                    "{$u->free_calc_used}/{$quotaLimit}",
                    "{$u->free_hpp_used}/{$quotaLimit}",
                    "{$u->free_sales_used}/{$quotaLimit}",
                    "{$u->free_cashflow_used}/{$quotaLimit}",
                    $u->security_mode ?? 'none',
                    $u->tags->pluck('name')->implode(', ') ?: '-',
                    $u->last_active_at?->format('Y-m-d H:i') ?? '-',
                    $u->created_at?->format('Y-m-d H:i') ?? '-',
                ]);
            }

            fclose($out);
        }, 'rinciin-merchants-'.now()->format('Y-m-d').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportUserJson(Request $request, User $user): Response
    {
        $user->load([
            'businessProfiles.products.hppItems',
            'businessProfiles.menuCategories',
            'businessProfiles.priceCalculations',
            'businessProfiles.dailySales',
            'businessProfiles.dailyRefunds',
            'businessProfiles.cashflowEntries',
            'subscriptions',
            'tags',
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'EXPORT_USER_PDP_JSON',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => 'Unduh paket data portabilitas UU PDP',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $payload = json_encode([
            'exported_at' => now()->toIso8601String(),
            'user' => [
                'id' => $user->id,
                'whatsapp_number' => $user->whatsapp_number,
                'full_name' => $user->full_name_optional,
                'email' => $user->email_optional,
                'acquisition_source' => $user->acquisitionSourceLabel(),
                'plan_status' => $user->plan_status->value,
                'pro_expires_at' => $user->pro_expires_at?->toIso8601String(),
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'business_profiles' => $user->businessProfiles->toArray(),
            'subscriptions' => $user->subscriptions->toArray(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return response((string) $payload, 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="rinciin-pdp-user-'.$user->id.'-'.now()->format('Ymd').'.json"',
        ]);
    }

    public function impersonate(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['nullable', 'string', 'max:255'],
        ]);

        $admin = Auth::guard('admin')->user();
        $reason = trim((string) ($validated['reason_note'] ?? 'Support bantuan teknis merchant'));

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'IMPERSONATE_SUPPORT',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName().' ('.$user->formattedWhatsapp().')',
            'reason_note' => $reason,
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        Auth::guard('web')->login($user);
        session([
            'impersonator_admin_id' => $admin?->id,
            'impersonator_admin_name' => $admin?->name ?? 'Admin',
            'active_business_profile_id' => $user->businessProfiles()->first()?->id,
        ]);

        return redirect()->route('app.calculator.index');
    }

    public function extendPro(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
            'days' => ['nullable', 'integer', 'in:7,14,30,90,365'],
            'grant_type' => ['nullable', 'in:paid_manual,partner'],
        ], [
            'reason_note.required' => 'Alasan audit wajib diisi.',
        ]);

        $days = (int) ($validated['days'] ?? 30);
        $isPartnerGrant = ($validated['grant_type'] ?? 'paid_manual') === 'partner';
        $base = ($user->pro_expires_at !== null && $user->pro_expires_at->isFuture()) ? $user->pro_expires_at : now();
        $newExpiry = $base->copy()->addDays($days);

        $update = [
            'plan_status' => PlanStatus::Pro,
            'pro_expires_at' => $newExpiry,
        ];
        if ($isPartnerGrant) {
            $update['is_partner'] = true;
            $update['partner_note'] = Str::limit(trim($validated['reason_note']), 155);
        }

        $user->update($update);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => $isPartnerGrant ? 'GRANT_PARTNER_PRO' : 'EXTEND_PRO_MANUAL',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note'])." (+{$days} hari)",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return redirect()
            ->route('admin.merchants.show', $user)
            ->with('success', "Paket Pro {$user->displayName()} diperpanjang {$days} hari hingga {$newExpiry->translatedFormat('d M Y')}.");
    }

    public function resetQuota(
        Request $request,
        User $user,
        EntitlementService $entitlement
    ): RedirectResponse {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan audit wajib diisi.',
        ]);

        $entitlement->resetAllFreeQuotas($user);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'RESET_QUOTA',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note']),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return redirect()
            ->route('admin.merchants.show', $user)
            ->with('success', "Kuota gratis {$entitlement->freeQuotaLimit()}x di semua menu {$user->displayName()} di-reset ke 0.");
    }

    public function toggleBlock(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan audit wajib diisi.',
        ]);

        $admin = Auth::guard('admin')->user();
        $unblocking = $user->isBlocked();

        if ($unblocking) {
            $user->forceFill([
                'blocked_at' => null,
                'blocked_reason' => null,
                'blocked_by_admin_id' => null,
            ])->save();
            $actionCode = 'UNBLOCK_USER';
            $flash = "Blokir akun {$user->displayName()} dibuka kembali.";
        } else {
            $user->forceFill([
                'blocked_at' => now(),
                'blocked_reason' => trim($validated['reason_note']),
                'blocked_by_admin_id' => $admin?->id,
                'remember_token' => Str::random(60),
            ])->save();
            $actionCode = 'BLOCK_USER';
            $flash = "Akun {$user->displayName()} ditangguhkan.";
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => $actionCode,
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note']),
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'keamanan'])
            ->with('success', $flash);
    }

    public function resetSecurity(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => ['required', 'in:clear_to_none,temp_password'],
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan pemulihan akses wajib diisi.',
        ]);

        $admin = Auth::guard('admin')->user();
        $tempPass = null;

        if ($validated['mode'] === 'clear_to_none') {
            $user->forceFill([
                'security_mode' => 'none',
                'pin_hash' => null,
                'password_hash' => null,
                'remember_token' => Str::random(60),
            ])->save();
            $flash = "Keamanan akun {$user->displayName()} direset ke mode Masuk Langsung WA.";
        } else {
            $tempPass = Str::password(10, symbols: false);
            $user->forceFill([
                'security_mode' => 'password',
                'password_hash' => $tempPass,
                'pin_hash' => null,
                'remember_token' => Str::random(60),
            ])->save();
            $flash = "Password sementara berhasil dibuat untuk {$user->displayName()}. Salin segera karena hanya tampil sekali.";
        }

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => $admin?->id,
            'action_code' => 'RESET_USER_SECURITY',
            'target_type' => User::class,
            'target_id' => $user->id,
            'target_label' => $user->displayName(),
            'reason_note' => trim($validated['reason_note'])." ({$validated['mode']})",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        $redirect = redirect()
            ->route('admin.merchants.show', ['user' => $user, 'tab' => 'keamanan'])
            ->with('success', $flash);

        if ($tempPass !== null) {
            $redirect->with('temp_password_once', $tempPass);
        }

        return $redirect;
    }

    public function destroyPdp(Request $request, User $user, AccountDeletionService $deletionService): RedirectResponse
    {
        $validated = $request->validate([
            'reason_note' => ['required', 'string', 'min:4', 'max:255'],
        ], [
            'reason_note.required' => 'Alasan penghapusan UU PDP wajib diisi.',
        ]);

        $deletionService->executePermanentDeletion(
            $user,
            Auth::guard('admin')->user(),
            trim($validated['reason_note']),
            null,
            $request->ip()
        );

        ActionCenterService::invalidate();

        return redirect()->route('admin.merchants.index')->with('success', 'Data akun merchant telah dihapus permanen sesuai UU PDP.');
    }

    /**
     * Query segmentasi 11 filter pelanggan terpusat untuk daftar & ekspor CSV.
     */
    private function buildFilteredQuery(
        string $filter,
        string $q,
        string $source,
        string $tagId,
        string $security,
        int $quotaLimit
    ): Builder {
        $query = User::query()->whereNull('anonymized_at');

        if ($filter === 'pro') {
            $query->whereNull('blocked_at')
                ->where('plan_status', PlanStatus::Pro)
                ->where(fn ($s) => $s->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()));
        } elseif ($filter === 'free') {
            $query->whereNull('blocked_at')->where('plan_status', PlanStatus::Free);
        } elseif ($filter === 'quota_full') {
            $query->whereNull('blocked_at')
                ->where('plan_status', PlanStatus::Free)
                ->where(function ($sub) use ($quotaLimit): void {
                    $sub->where('free_calc_used', '>=', $quotaLimit)
                        ->orWhere('free_hpp_used', '>=', $quotaLimit)
                        ->orWhere('free_sales_used', '>=', $quotaLimit)
                        ->orWhere('free_cashflow_used', '>=', $quotaLimit);
                });
        } elseif ($filter === 'expiring') {
            $query->whereNull('blocked_at')
                ->where('plan_status', PlanStatus::Pro)
                ->whereNotNull('pro_expires_at')
                ->whereBetween('pro_expires_at', [now(), now()->addDays(3)]);
        } elseif ($filter === 'churn') {
            $query->whereNull('blocked_at')->where(function ($sub): void {
                $sub->where('plan_status', PlanStatus::Expired)
                    ->orWhere(fn ($q2) => $q2->where('plan_status', PlanStatus::Pro)->whereNotNull('pro_expires_at')->where('pro_expires_at', '<=', now()));
            });
        } elseif ($filter === 'boncos') {
            $query->whereHas('businessProfiles.products', fn ($sub) => $sub->where('is_boncos', true));
        } elseif ($filter === 'multi_outlet') {
            $query->has('businessProfiles', '>=', 2);
        } elseif ($filter === 'new_7d') {
            $query->where('created_at', '>=', now()->subDays(7));
        } elseif ($filter === 'pasif') {
            $query->where('created_at', '<=', now()->subDays(3))
                ->whereDoesntHave('businessProfiles.dailySales')
                ->whereDoesntHave('businessProfiles.cashflowEntries')
                ->whereDoesntHave('businessProfiles.priceCalculations');
        } elseif ($filter === 'diblokir') {
            $query->whereNotNull('blocked_at');
        }

        if ($source !== '' && $source !== 'semua') {
            if (in_array($source, ['none', 'unrecorded'], true)) {
                $query->whereNull('acquisition_source');
            } else {
                $query->where('acquisition_source', $source);
            }
        }

        if ($tagId !== '' && ctype_digit($tagId) && (int) $tagId > 0) {
            $query->whereHas('tags', fn ($t) => $t->where('customer_tags.id', (int) $tagId));
        }

        if ($security !== '' && $security !== 'semua' && in_array($security, User::SECURITY_MODES, true)) {
            $query->where('security_mode', $security);
        }

        if ($q !== '') {
            $like = '%'.$q.'%';
            $digitsOnly = preg_replace('/\D+/', '', $q) ?: '';
            $normalizedDigits = $digitsOnly !== '' && str_starts_with($digitsOnly, '0')
                ? '62'.substr($digitsOnly, 1)
                : $digitsOnly;

            $query->where(function ($sub) use ($like, $normalizedDigits): void {
                $sub->where('whatsapp_number', 'like', $like)
                    ->orWhere('full_name_optional', 'like', $like)
                    ->orWhere('email_optional', 'like', $like)
                    ->orWhereHas('businessProfiles', function ($bp) use ($like): void {
                        $bp->where('business_name_optional', 'like', $like)
                            ->orWhere('city_optional', 'like', $like);
                    })
                    ->orWhereHas('businessProfiles.dailySales', fn ($ds) => $ds->where('order_number', 'like', $like));

                if ($normalizedDigits !== '') {
                    $sub->orWhere('whatsapp_number', 'like', '%'.$normalizedDigits.'%');
                }
            });
        }

        return $query;
    }

    /**
     * @return array<string, int>
     */
    private function segmentCounts(int $quotaLimit): array
    {
        return [
            'semua' => User::query()->whereNull('anonymized_at')->count(),
            'pro' => User::query()->whereNull('anonymized_at')->whereNull('blocked_at')->where('plan_status', PlanStatus::Pro)
                ->where(fn ($s) => $s->whereNull('pro_expires_at')->orWhere('pro_expires_at', '>', now()))->count(),
            'free' => User::query()->whereNull('anonymized_at')->whereNull('blocked_at')->where('plan_status', PlanStatus::Free)->count(),
            'quota_full' => User::query()->whereNull('anonymized_at')->whereNull('blocked_at')->where('plan_status', PlanStatus::Free)
                ->where(fn ($sub) => $sub->where('free_calc_used', '>=', $quotaLimit)
                    ->orWhere('free_hpp_used', '>=', $quotaLimit)
                    ->orWhere('free_sales_used', '>=', $quotaLimit)
                    ->orWhere('free_cashflow_used', '>=', $quotaLimit))->count(),
            'expiring' => User::query()->whereNull('anonymized_at')->whereNull('blocked_at')->where('plan_status', PlanStatus::Pro)
                ->whereNotNull('pro_expires_at')->whereBetween('pro_expires_at', [now(), now()->addDays(3)])->count(),
            'churn' => User::query()->whereNull('anonymized_at')->whereNull('blocked_at')->where(function ($sub): void {
                $sub->where('plan_status', PlanStatus::Expired)
                    ->orWhere(fn ($q2) => $q2->where('plan_status', PlanStatus::Pro)->whereNotNull('pro_expires_at')->where('pro_expires_at', '<=', now()));
            })->count(),
            'boncos' => User::query()->whereNull('anonymized_at')->whereHas('businessProfiles.products', fn ($s) => $s->where('is_boncos', true))->count(),
            'multi_outlet' => User::query()->whereNull('anonymized_at')->has('businessProfiles', '>=', 2)->count(),
            'new_7d' => User::query()->whereNull('anonymized_at')->where('created_at', '>=', now()->subDays(7))->count(),
            'pasif' => User::query()->whereNull('anonymized_at')->where('created_at', '<=', now()->subDays(3))
                ->whereDoesntHave('businessProfiles.dailySales')
                ->whereDoesntHave('businessProfiles.cashflowEntries')
                ->whereDoesntHave('businessProfiles.priceCalculations')->count(),
            'diblokir' => User::query()->whereNull('anonymized_at')->whereNotNull('blocked_at')->count(),
            'outlets' => BusinessProfile::query()->count(),
        ];
    }

    /**
     * @param  \Illuminate\Support\Collection<int, BusinessProfile>  $stores
     * @param  \Illuminate\Support\Collection<int, \App\Models\Product>  $products
     * @param  array<string, int>  $lifetimeStats
     * @return array{score: int, label: string, tone: string, pillars: array<int, array{label: string, ok: bool}>}
     */
    private function computeHealthScore(User $user, $stores, $products, array $lifetimeStats): array
    {
        $hasProfileDetail = filled($user->full_name_optional) || $stores->contains(fn ($bp) => filled($bp->city_optional));
        $hasRealProducts = $products->where('is_sample', false)->isNotEmpty();
        $hasRecentActivity = $user->last_active_at !== null && $user->last_active_at->gte(now()->subDays(7));
        $usedLedger = $lifetimeStats['sale_qty'] > 0 || $lifetimeStats['cash_entries'] > 0;
        $marginHealthy = $products->where('is_boncos', true)->isEmpty() && $products->isNotEmpty();

        $pillars = [
            ['label' => 'Profil Bisnis Dilengkapi', 'ok' => $hasProfileDetail, 'pts' => 20],
            ['label' => 'Punya Menu Asli & HPP', 'ok' => $hasRealProducts, 'pts' => 25],
            ['label' => 'Aktif 7 Hari Terakhir', 'ok' => $hasRecentActivity, 'pts' => 20],
            ['label' => 'Pakai Penjualan / Kas', 'ok' => $usedLedger, 'pts' => 20],
            ['label' => 'Margin Menu Bebas Boncos', 'ok' => $marginHealthy, 'pts' => 15],
        ];

        $score = (int) collect($pillars)->sum(fn (array $p): int => $p['ok'] ? $p['pts'] : 0);

        if ($score >= 75) {
            [$label, $tone] = ['Sehat & Aktif', 'success'];
        } elseif ($score >= 45) {
            [$label, $tone] = ['Perlu Pendampingan', 'warning'];
        } else {
            [$label, $tone] = ['Berisiko Churn', 'danger'];
        }

        return [
            'score' => $score,
            'label' => $label,
            'tone' => $tone,
            'pillars' => $pillars,
        ];
    }
}
