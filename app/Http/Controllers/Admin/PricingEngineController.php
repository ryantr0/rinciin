<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Campaign;
use App\Models\CashflowEntry;
use App\Models\CashflowUnit;
use App\Models\CustomCampaignSubmission;
use App\Models\Platform;
use App\Services\Admin\ActionCenterService;
use App\Services\Pricing\PricingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PricingEngineController extends Controller
{
    public function index(PricingEngineService $pricing): View
    {
        $platforms = Platform::query()->orderBy('sort_order')->get();
        $campaigns = Campaign::query()->with('platform')->orderBy('sort_order')->orderBy('id')->get();
        $units = CashflowUnit::query()->orderBy('sort_order')->get();

        $unitUsage = CashflowEntry::query()
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->pluck('total', 'unit_name');

        $standardNames = $units->pluck('name')->map(fn ($n) => strtolower($n))->all();
        $customUnitCandidates = CashflowEntry::query()
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->get()
            ->filter(fn ($row) => ! in_array(strtolower((string) $row->unit_name), $standardNames, true))
            ->values();

        $defaultPlatform = $platforms->first();
        $defaultCampaigns = $campaigns
            ->where('is_active', true)
            ->filter(fn (Campaign $c) => $defaultPlatform && (int) $c->platform_id === (int) $defaultPlatform->id)
            ->filter(fn (Campaign $c) => $c->is_mandatory || $c->code === 'voucher_premium');
        $defaultSim = null;
        if ($defaultPlatform) {
            try {
                $defaultSim = $pricing->simulate(20000, 14000, $defaultPlatform, $defaultCampaigns);
            } catch (\InvalidArgumentException) {
                $defaultSim = null;
            }
        }

        return view('admin.pricing.index', [
            'platforms' => $platforms,
            'campaigns' => $campaigns,
            'groupOptions' => Campaign::groupOptions(),
            'units' => $units,
            'unitUsage' => $unitUsage,
            'customUnitCandidates' => $customUnitCandidates,
            'defaultSim' => $defaultSim,
            'newCustomPromoCount' => CustomCampaignSubmission::query()->where('review_status', CustomCampaignSubmission::STATUS_NEW)->count(),
        ]);
    }

    public function editPlatform(Platform $platform): View
    {
        return view('admin.pricing.platform-edit', [
            'platform' => $platform,
        ]);
    }

    public function updatePlatform(Request $request, Platform $platform): RedirectResponse
    {
        $validated = $request->validate([
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:0.85'],
            'fixed_fee_idr' => ['required', 'integer', 'min:0', 'max:100000'],
            'vat_on_commission_rate' => ['required', 'numeric', 'min:0', 'max:0.50'],
            'rounding_step_idr' => ['required', 'integer', 'in:100,500,1000'],
            'audit_note' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $platform->update([
            'commission_rate' => (float) $validated['commission_rate'],
            'fixed_fee_idr' => (int) $validated['fixed_fee_idr'],
            'vat_on_commission_rate' => (float) $validated['vat_on_commission_rate'],
            'rounding_step_idr' => (int) $validated['rounding_step_idr'],
            'audit_note' => $validated['audit_note'] ?? null,
            'last_audited_at' => now()->toDateString(),
            'is_active' => $request->boolean('is_active'),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'VERIFY_PLATFORM_RATE',
            'target_type' => Platform::class,
            'target_id' => $platform->id,
            'target_label' => $platform->name,
            'reason_note' => $validated['audit_note'] ?: "Update faktor {$platform->commission_rate}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.pricing.index')->with('success', "Tarif {$platform->name} berhasil disimpan ke live.");
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'platform_id' => ['required', 'integer', 'exists:platforms,id'],
            'code' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9_]+$/', 'unique:campaigns,code'],
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:160'],
            'campaign_group' => ['required', Rule::in(array_keys(Campaign::groupOptions()))],
            'exclusive_group' => ['nullable', 'string', 'max:48'],
            'subsidy_idr' => ['required', 'integer', 'min:0', 'max:500000'],
            'promo_rate' => ['required', 'numeric', 'min:0', 'max:0.85'],
            'extra_commission_rate' => ['required', 'numeric', 'min:0', 'max:0.50'],
            'ad_vat_rate' => ['required', 'numeric', 'min:0', 'max:0.50'],
            'deduct_before_commission' => ['nullable', 'boolean'],
            'is_separate_ad_fee' => ['nullable', 'boolean'],
            'is_mandatory' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $campaign = Campaign::query()->create([
            'platform_id' => (int) $validated['platform_id'],
            'code' => Str::lower(trim($validated['code'])),
            'label' => trim($validated['label']),
            'description' => $validated['description'] ?? null,
            'campaign_group' => $validated['campaign_group'],
            'exclusive_group' => trim((string) ($validated['exclusive_group'] ?? '')) ?: null,
            'subsidy_idr' => (int) $validated['subsidy_idr'],
            'promo_rate' => (float) $validated['promo_rate'],
            'extra_commission_rate' => (float) $validated['extra_commission_rate'],
            'ad_vat_rate' => (float) $validated['ad_vat_rate'],
            'deduct_before_commission' => $request->boolean('deduct_before_commission'),
            'is_separate_ad_fee' => $request->boolean('is_separate_ad_fee'),
            'is_mandatory' => $request->boolean('is_mandatory'),
            'is_active' => $request->boolean('is_active', true),
            'sort_order' => min(255, ((int) Campaign::query()->max('sort_order')) + 1),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'CREATE_CAMPAIGN_RULE',
            'target_type' => Campaign::class,
            'target_id' => $campaign->id,
            'target_label' => $campaign->label,
            'reason_note' => "Tambah campaign {$campaign->code}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.pricing.index')->with('success', "Campaign {$campaign->label} berhasil ditambahkan ke Mesin Harga.");
    }

    public function editCampaign(Campaign $campaign): View
    {
        $campaign->load('platform');

        return view('admin.pricing.campaign-edit', [
            'campaign' => $campaign,
            'platforms' => Platform::query()->orderBy('sort_order')->get(),
            'groupOptions' => Campaign::groupOptions(),
        ]);
    }

    public function updateCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $isMandatory = (bool) $campaign->is_mandatory;
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:160'],
            'campaign_group' => ['required', Rule::in(array_keys(Campaign::groupOptions()))],
            'exclusive_group' => ['nullable', 'string', 'max:48'],
            'subsidy_idr' => ['required', 'integer', 'min:0', 'max:500000'],
            'promo_rate' => ['required', 'numeric', 'min:0', 'max:0.85'],
            'extra_commission_rate' => [$isMandatory ? 'nullable' : 'required', 'numeric', 'min:0', 'max:0.50'],
            'ad_vat_rate' => [$isMandatory ? 'nullable' : 'required', 'numeric', 'min:0', 'max:0.50'],
            'deduct_before_commission' => ['nullable', 'boolean'],
            'is_separate_ad_fee' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $campaign->update([
            'label' => trim($validated['label']),
            'description' => $validated['description'] ?? null,
            'campaign_group' => $isMandatory ? $campaign->campaign_group : $validated['campaign_group'],
            'exclusive_group' => $isMandatory ? $campaign->exclusive_group : (trim((string) ($validated['exclusive_group'] ?? '')) ?: null),
            'subsidy_idr' => (int) $validated['subsidy_idr'],
            'promo_rate' => (float) $validated['promo_rate'],
            'extra_commission_rate' => $isMandatory ? (float) $campaign->extra_commission_rate : (float) $validated['extra_commission_rate'],
            'ad_vat_rate' => $isMandatory ? (float) $campaign->ad_vat_rate : (float) $validated['ad_vat_rate'],
            'deduct_before_commission' => $isMandatory ? (bool) $campaign->deduct_before_commission : $request->boolean('deduct_before_commission'),
            'is_separate_ad_fee' => $isMandatory ? (bool) $campaign->is_separate_ad_fee : $request->boolean('is_separate_ad_fee'),
            'is_active' => $isMandatory ? true : $request->boolean('is_active'),
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'UPDATE_CAMPAIGN_RULE',
            'target_type' => Campaign::class,
            'target_id' => $campaign->id,
            'target_label' => $campaign->label,
            'reason_note' => "Rate ".round(((float) $campaign->promo_rate) * 100, 1)."% · Extra ".round(((float) $campaign->extra_commission_rate) * 100, 1)."%",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return redirect()->route('admin.pricing.index')->with('success', "Campaign {$campaign->label} berhasil diperbarui.");
    }

    public function toggleCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $campaign->update(['is_active' => ! $campaign->is_active]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'TOGGLE_CAMPAIGN_RULE',
            'target_type' => Campaign::class,
            'target_id' => $campaign->id,
            'target_label' => $campaign->label,
            'reason_note' => $campaign->is_active ? 'Diaktifkan' : 'Dinonaktifkan',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status campaign {$campaign->label} kini ".($campaign->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function simulate(Request $request, PricingEngineService $pricing): JsonResponse
    {
        $validated = $request->validate([
            'hpp_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'offline_idr' => ['required', 'integer', 'min:1000', 'max:10000000'],
            'platform_code' => ['required', 'string', 'exists:platforms,code'],
            'campaign_ids' => ['nullable', 'array'],
            'campaign_ids.*' => ['integer', 'exists:campaigns,id'],
        ]);

        $platform = Platform::query()->where('code', $validated['platform_code'])->firstOrFail();
        $campaignIds = array_map('intval', $validated['campaign_ids'] ?? []);

        if ($pricing->hasConflictingCampaigns($platform, $campaignIds)) {
            return response()->json([
                'ok' => false,
                'message' => 'Dua campaign dalam grup eksklusif yang sama tidak dapat digabung bersamaan.',
            ], 422);
        }

        $selected = $campaignIds === []
            ? collect()
            : Campaign::query()->whereIn('id', $campaignIds)->get();

        try {
            $sim = $pricing->simulate(
                (int) $validated['offline_idr'],
                (int) $validated['hpp_idr'],
                $platform,
                $selected
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'ok' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'ok' => true,
            'result' => $sim,
        ]);
    }

    public function unitsIndex(): View
    {
        $units = CashflowUnit::query()->orderBy('sort_order')->orderBy('id')->get();
        $unitUsage = CashflowEntry::query()
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->pluck('total', 'unit_name');

        $standardNames = $units->pluck('name')->map(fn ($n) => strtolower($n))->all();
        $customUnitCandidates = CashflowEntry::query()
            ->whereNotNull('unit_name')
            ->where('unit_name', '!=', '')
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->get()
            ->filter(fn ($row) => ! in_array(strtolower((string) $row->unit_name), $standardNames, true))
            ->values();

        return view('admin.pricing.units', compact('units', 'unitUsage', 'customUnitCandidates'));
    }

    public function storeUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:40'],
        ]);

        $name = trim($validated['name']);
        $exists = CashflowUnit::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
        if ($exists) {
            return back()->with('error', "Satuan '{$name}' sudah ada di daftar standar.");
        }

        $unit = CashflowUnit::query()->create([
            'name' => $name,
            'is_core' => false,
            'is_active' => true,
            'sort_order' => ((int) CashflowUnit::query()->max('sort_order')) + 1,
        ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'ADD_STANDARD_UNIT',
            'target_type' => CashflowUnit::class,
            'target_id' => $unit->id,
            'target_label' => $unit->name,
            'reason_note' => 'Tambah satuan arus kas baru',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        ActionCenterService::invalidate();

        return back()->with('success', "Satuan '{$unit->name}' berhasil ditambahkan.");
    }

    public function toggleUnit(Request $request, CashflowUnit $unit): RedirectResponse
    {
        $unit->update(['is_active' => ! $unit->is_active]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'TOGGLE_STANDARD_UNIT',
            'target_type' => CashflowUnit::class,
            'target_id' => $unit->id,
            'target_label' => $unit->name,
            'reason_note' => $unit->is_active ? 'Diaktifkan' : 'Dinonaktifkan',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Satuan '{$unit->name}' kini ".($unit->is_active ? 'Aktif' : 'Nonaktif').'.');
    }

    public function promoteUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_name' => ['required', 'string', 'max:40'],
        ]);

        $name = trim($validated['unit_name']);
        $exists = CashflowUnit::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->exists();
        if (! $exists) {
            $unit = CashflowUnit::query()->create([
                'name' => $name,
                'is_core' => false,
                'is_active' => true,
                'sort_order' => ((int) CashflowUnit::query()->max('sort_order')) + 1,
            ]);

            AdminAuditLog::query()->create([
                'actor_type' => 'admin',
                'admin_id' => Auth::guard('admin')->id(),
                'action_code' => 'PROMOTE_CASHFLOW_UNIT',
                'target_type' => CashflowUnit::class,
                'target_id' => $unit->id,
                'target_label' => $unit->name,
                'reason_note' => 'Dipromosikan dari satuan custom terbanyak',
                'ip_address' => $request->ip(),
                'created_at' => now(),
            ]);
        }

        ActionCenterService::invalidate();

        return back()->with('success', "Satuan '{$name}' dipromosikan menjadi satuan standar.");
    }

    public function researchIndex(Request $request): View
    {
        $platforms = Platform::query()->orderBy('sort_order')->get();
        $platformId = $request->integer('platform_id') ?: null;
        $statusFilter = trim((string) $request->query('status', ''));

        $baseQuery = CustomCampaignSubmission::query();
        if ($platformId) {
            $baseQuery->where('platform_id', $platformId);
        }
        if (in_array($statusFilter, [
            CustomCampaignSubmission::STATUS_NEW,
            CustomCampaignSubmission::STATUS_REVIEWED,
            CustomCampaignSubmission::STATUS_PROMOTED,
            CustomCampaignSubmission::STATUS_IGNORED,
        ], true)) {
            $baseQuery->where('review_status', $statusFilter);
        }

        $groupedRaw = (clone $baseQuery)
            ->select([
                'platform_id',
                'promo_name_normalized',
                DB::raw('COUNT(*) as total_submissions'),
                DB::raw('COUNT(DISTINCT user_id) as unique_users'),
                DB::raw('COUNT(DISTINCT business_profile_id) as unique_stores'),
                DB::raw('AVG(promo_percent) as avg_percent'),
                DB::raw('MIN(promo_percent) as min_percent'),
                DB::raw('MAX(promo_percent) as max_percent'),
                DB::raw('MAX(id) as latest_id'),
                DB::raw('MAX(created_at) as last_used_at'),
            ])
            ->groupBy('platform_id', 'promo_name_normalized')
            ->orderByDesc('total_submissions')
            ->orderByDesc('latest_id')
            ->limit(80)
            ->get();

        $latestMap = CustomCampaignSubmission::query()
            ->with(['platform', 'promotedCampaign'])
            ->whereIn('id', $groupedRaw->pluck('latest_id')->filter()->all())
            ->get()
            ->keyBy('id');

        $trends = $groupedRaw->map(function ($row) use ($latestMap): array {
            /** @var CustomCampaignSubmission|null $sample */
            $sample = $latestMap->get($row->latest_id);

            return [
                'sample' => $sample,
                'platform_name' => $sample?->platform?->name ?? '-',
                'platform_code' => $sample?->platform?->code ?? '',
                'promo_name' => $sample?->promo_name ?? $row->promo_name_normalized,
                'promo_name_normalized' => $row->promo_name_normalized,
                'total_submissions' => (int) $row->total_submissions,
                'unique_users' => (int) $row->unique_users,
                'unique_stores' => (int) $row->unique_stores,
                'avg_percent' => (int) round((float) $row->avg_percent),
                'min_percent' => (int) $row->min_percent,
                'max_percent' => (int) $row->max_percent,
                'review_status' => $sample?->review_status ?? CustomCampaignSubmission::STATUS_NEW,
                'promoted_campaign' => $sample?->promotedCampaign,
                'last_used_at' => $row->last_used_at,
            ];
        })->values();

        $recentSubmissions = (clone $baseQuery)
            ->with(['user', 'businessProfile', 'platform', 'promotedCampaign'])
            ->latest('id')
            ->limit(60)
            ->get();

        $uniqueSubquery = CustomCampaignSubmission::query()
            ->select('platform_id', 'promo_name_normalized')
            ->distinct();

        $kpis = [
            'total_submissions' => CustomCampaignSubmission::query()->count(),
            'unique_promos' => (int) DB::query()->fromSub($uniqueSubquery, 'unique_promos_t')->count(),
            'new_count' => CustomCampaignSubmission::query()
                ->where('review_status', CustomCampaignSubmission::STATUS_NEW)
                ->count(),
            'promoted_count' => CustomCampaignSubmission::query()
                ->where('review_status', CustomCampaignSubmission::STATUS_PROMOTED)
                ->count(),
        ];

        return view('admin.pricing.research', [
            'platforms' => $platforms,
            'platformId' => $platformId,
            'statusFilter' => $statusFilter,
            'trends' => $trends,
            'recentSubmissions' => $recentSubmissions,
            'kpis' => $kpis,
        ]);
    }

    public function updateResearchStatus(Request $request, CustomCampaignSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'review_status' => ['required', Rule::in([
                CustomCampaignSubmission::STATUS_NEW,
                CustomCampaignSubmission::STATUS_REVIEWED,
                CustomCampaignSubmission::STATUS_IGNORED,
            ])],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        CustomCampaignSubmission::query()
            ->where('platform_id', $submission->platform_id)
            ->where('promo_name_normalized', $submission->promo_name_normalized)
            ->update([
                'review_status' => $validated['review_status'],
                'admin_note' => $validated['admin_note'] ?? $submission->admin_note,
            ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'REVIEW_CUSTOM_PROMO',
            'target_type' => CustomCampaignSubmission::class,
            'target_id' => $submission->id,
            'target_label' => $submission->promo_name,
            'reason_note' => "Status riset diubah menjadi {$validated['review_status']}",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Status riset promo \"{$submission->promo_name}\" diperbarui.");
    }

    public function promoteResearchSubmission(Request $request, CustomCampaignSubmission $submission): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'percent' => ['nullable', 'integer', 'min:1', 'max:85'],
            'campaign_group' => ['nullable', Rule::in([
                Campaign::GROUP_CO_FUNDING,
                Campaign::GROUP_ADS,
                Campaign::GROUP_OTHER,
            ])],
        ]);

        $label = mb_substr(trim((string) ($validated['label'] ?? $submission->promo_name)), 0, 100);
        $percent = (int) ($validated['percent'] ?? $submission->promo_percent);
        $percent = max(1, min(85, $percent));
        $group = $validated['campaign_group'] ?? Campaign::GROUP_CO_FUNDING;

        $baseCode = 'user_'.substr(Str::slug($label, '_'), 0, 29);
        if ($baseCode === 'user_') {
            $baseCode = 'user_promo_'.$submission->id;
        }
        $code = substr($baseCode, 0, 40);
        $suffix = 2;
        while (Campaign::query()->where('code', $code)->exists()) {
            $suffixStr = '_'.$suffix;
            $code = substr($baseCode, 0, 40 - strlen($suffixStr)).$suffixStr;
            $suffix++;
        }

        $campaign = Campaign::query()->create([
            'platform_id' => $submission->platform_id,
            'code' => $code,
            'label' => $label,
            'description' => mb_substr("Dipromosikan dari riset promo merchant ({$percent}%).", 0, 160),
            'campaign_group' => $group,
            'subsidy_idr' => 0,
            'promo_rate' => round($percent / 100.0, 4),
            'extra_commission_rate' => 0.0,
            'ad_vat_rate' => 0.0,
            'deduct_before_commission' => true,
            'is_separate_ad_fee' => $group === Campaign::GROUP_ADS,
            'is_mandatory' => false,
            'is_active' => true,
            'sort_order' => min(255, ((int) Campaign::query()->max('sort_order')) + 1),
        ]);

        CustomCampaignSubmission::query()
            ->where('platform_id', $submission->platform_id)
            ->where('promo_name_normalized', $submission->promo_name_normalized)
            ->update([
                'review_status' => CustomCampaignSubmission::STATUS_PROMOTED,
                'promoted_campaign_id' => $campaign->id,
            ]);

        AdminAuditLog::query()->create([
            'actor_type' => 'admin',
            'admin_id' => Auth::guard('admin')->id(),
            'action_code' => 'PROMOTE_CUSTOM_PROMO',
            'target_type' => Campaign::class,
            'target_id' => $campaign->id,
            'target_label' => $campaign->label,
            'reason_note' => "Promosi riset promo merchant ({$percent}%) ke katalog resmi",
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ]);

        return back()->with('success', "Promo \"{$campaign->label}\" ({$percent}%) berhasil dipromosikan ke katalog resmi Mesin Harga.");
    }
}
