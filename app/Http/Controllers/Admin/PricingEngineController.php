<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Campaign;
use App\Models\CashflowEntry;
use App\Models\CashflowUnit;
use App\Models\Platform;
use App\Services\Pricing\PricingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PricingEngineController extends Controller
{
    public function index(PricingEngineService $pricing): View
    {
        $platforms = Platform::query()->orderBy('sort_order')->get();
        $campaigns = Campaign::query()->orderBy('sort_order')->get();
        $units = CashflowUnit::query()->orderBy('sort_order')->get();

        $unitUsage = CashflowEntry::query()
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->pluck('total', 'unit_name');

        $standardNames = $units->pluck('name')->map(fn ($n) => strtolower($n))->all();
        $customUnitCandidates = CashflowEntry::query()
            ->select('unit_name', DB::raw('COUNT(*) as total'))
            ->groupBy('unit_name')
            ->orderByDesc('total')
            ->get()
            ->filter(fn ($row) => ! in_array(strtolower($row->unit_name), $standardNames, true))
            ->values();

        $defaultPlatform = $platforms->first();
        $defaultCampaigns = $campaigns->whereIn('code', ['platform_mandatory', 'voucher_standar']);
        $defaultSim = $defaultPlatform ? $pricing->simulate(20000, 14000, $defaultPlatform, $defaultCampaigns) : null;

        return view('admin.pricing.index', [
            'platforms' => $platforms,
            'campaigns' => $campaigns,
            'units' => $units,
            'unitUsage' => $unitUsage,
            'customUnitCandidates' => $customUnitCandidates,
            'defaultSim' => $defaultSim,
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
            'is_active' => $request->boolean('is_active', true),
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

    public function editCampaign(Campaign $campaign): View
    {
        return view('admin.pricing.campaign-edit', [
            'campaign' => $campaign,
        ]);
    }

    public function updateCampaign(Request $request, Campaign $campaign): RedirectResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:100'],
            'subsidy_idr' => ['required', 'integer', 'min:0', 'max:500000'],
            'promo_rate' => ['required', 'numeric', 'min:0', 'max:0.50'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $campaign->update([
            'label' => trim($validated['label']),
            'subsidy_idr' => (int) $validated['subsidy_idr'],
            'promo_rate' => (float) $validated['promo_rate'],
            'is_active' => $campaign->is_mandatory ? true : $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.pricing.index')->with('success', "Campaign {$campaign->label} diperbarui.");
    }

    public function simulate(Request $request, PricingEngineService $pricing): JsonResponse
    {
        $validated = $request->validate([
            'hpp_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'offline_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'platform_code' => ['required', 'string', 'exists:platforms,code'],
            'campaign_ids' => ['array'],
        ]);

        $platform = Platform::query()->where('code', $validated['platform_code'])->firstOrFail();
        $campaigns = Campaign::query()->whereIn('id', $validated['campaign_ids'] ?? [])->get();

        return response()->json([
            'result' => $pricing->simulate(
                (int) $validated['offline_idr'],
                (int) $validated['hpp_idr'],
                $platform,
                $campaigns
            ),
        ]);
    }

    public function promoteUnit(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'unit_name' => ['required', 'string', 'max:40'],
        ]);

        $name = trim($validated['unit_name']);
        $maxSort = (int) CashflowUnit::query()->max('sort_order');

        CashflowUnit::query()->updateOrCreate(
            ['name' => $name],
            ['is_core' => false, 'is_active' => true, 'sort_order' => $maxSort + 1]
        );

        return back()->with('success', "Satuan '{$name}' berhasil dipromosikan menjadi pilihan standar.");
    }
}
