<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Product;
use App\Services\Billing\EntitlementService;
use App\Services\Ledger\HppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductHppController extends Controller
{
    public function edit(Request $request, Product $product, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        abort_if($product->business_profile_id !== $profile->id, 403);

        $user = $request->user();
        $product->load('hppItems');
        $allProducts = $profile->products()->orderBy('name')->get();

        return view('app.products.hpp', [
            'product' => $product,
            'allProducts' => $allProducts,
            'boncosProducts' => $allProducts->where('is_boncos', true)->values(),
            'isPro' => $user->isProActive(),
            'remainingHppQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_HPP),
        ]);
    }

    public function update(
        Request $request,
        Product $product,
        HppService $hppService,
        EntitlementService $entitlement
    ): RedirectResponse {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        abort_if($product->business_profile_id !== $profile->id, 403);

        $user = $request->user();
        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_HPP)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_HPP,
            ]);
        }

        $validated = $request->validate([
            'items' => ['nullable', 'array'],
            'items.*.group_type' => ['required', 'in:bahan_baku,kemasan'],
            'items.*.item_name' => ['required', 'string', 'max:120'],
            'items.*.cost_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [
            'items.*.item_name.required' => 'Nama bahan/kemasan tidak boleh kosong.',
            'items.*.cost_idr.required' => 'Nominal biaya bahan/kemasan wajib diisi.',
        ]);

        $hppService->syncItems($product, $validated['items'] ?? []);
        $entitlement->consumeFeature($user, EntitlementService::FEATURE_HPP);

        return redirect()
            ->route('app.products.hpp.edit', $product)
            ->with('success', 'Rincian HPP berhasil disimpan dan modal per porsi diperbarui.');
    }
}
