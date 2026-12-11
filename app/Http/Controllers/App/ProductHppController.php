<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Ledger\HppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductHppController extends Controller
{
    public function edit(Request $request, Product $product, EntitlementService $entitlement): View
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $product->load(['hppItems', 'businessProfile']);
        $storeIds = $user->businessProfiles()->pluck('id');
        $allProducts = Product::query()
            ->with('businessProfile')
            ->whereIn('business_profile_id', $storeIds)
            ->orderBy('name')
            ->get();
        $returnTo = $request->query('from') === 'index' ? 'index' : 'show';
        $backUrl = $returnTo === 'index'
            ? route('app.products.index')
            : route('app.products.show', $product);
        $isHppLockedByPlan = $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_HPP);
        $isStoreLocked = $entitlement->isStoreLocked($user, (int) $product->business_profile_id);
        $upgradeOffers = $entitlement->availableUpgradeOffers($user);

        return view('app.products.hpp', [
            'product' => $product,
            'allProducts' => $allProducts,
            'boncosProducts' => $allProducts->where('is_boncos', true)->values(),
            'returnTo' => $returnTo,
            'backUrl' => $backUrl,
            'isPro' => $user->isProActive(),
            'remainingHppQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_HPP),
            'isHppLockedByPlan' => $isHppLockedByPlan,
            'isStoreLocked' => $isStoreLocked,
            'proPlusOffer' => $upgradeOffers[User::PLAN_TIER_PRO_PLUS] ?? null,
        ]);
    }

    public function update(
        Request $request,
        Product $product,
        HppService $hppService,
        EntitlementService $entitlement
    ): RedirectResponse {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        if ($entitlement->isStoreLocked($user, (int) $product->business_profile_id)) {
            $nextTier = $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS
                ? User::PLAN_TIER_PRO_MAX
                : User::PLAN_TIER_PRO_PLUS;

            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $nextTier,
            ]);
        }

        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_HPP)) {
            if ($entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_HPP)) {
                return redirect()->route('app.billing.paywall', [
                    'reason' => 'plan_upgrade',
                    'feature' => EntitlementService::FEATURE_HPP,
                    'tier' => User::PLAN_TIER_PRO_PLUS,
                ]);
            }

            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_HPP,
            ]);
        }

        $rawItems = collect($request->input('items', []))
            ->filter(function ($item): bool {
                if (! is_array($item)) {
                    return false;
                }
                $name = trim((string) ($item['item_name'] ?? ''));
                $cost = (int) ($item['cost_idr'] ?? 0);
                $qtyRaw = str_replace(',', '.', trim((string) ($item['qty_amount'] ?? '')));

                return $name !== '' || $cost > 0 || ($qtyRaw !== '' && (float) $qtyRaw > 0);
            })
            ->map(function (array $item): array {
                if (isset($item['qty_amount']) && is_string($item['qty_amount'])) {
                    $normalizedQty = str_replace(',', '.', trim($item['qty_amount']));
                    $item['qty_amount'] = $normalizedQty === '' ? null : $normalizedQty;
                }

                return $item;
            })
            ->values()
            ->all();

        $request->merge(['items' => $rawItems]);

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.group_type' => ['required', 'in:bahan_baku,kemasan'],
            'items.*.item_name' => ['required', 'string', 'max:120'],
            'items.*.qty_amount' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'items.*.unit_name' => ['nullable', 'string', 'max:40'],
            'items.*.cost_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [
            'items.*.item_name.required' => 'Nama bahan/kemasan tidak boleh kosong.',
            'items.*.qty_amount.numeric' => 'Takaran bahan harus berupa angka.',
            'items.*.cost_idr.required' => 'Nominal biaya bahan/kemasan wajib diisi.',
        ]);

        $hppService->syncItems($product, $validated['items'] ?? []);
        $entitlement->consumeFeature($user, EntitlementService::FEATURE_HPP);

        $redirectTarget = $request->input('return_to') === 'index'
            ? route('app.products.index')
            : route('app.products.show', $product);

        return redirect($redirectTarget)
            ->with('success', 'Rincian HPP berhasil disimpan dan modal per porsi diperbarui.');
    }
}
