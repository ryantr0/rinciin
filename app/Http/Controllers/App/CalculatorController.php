<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\PriceCalculation;
use App\Models\Product;
use App\Services\Billing\EntitlementService;
use App\Services\Pricing\PricingEngineService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalculatorController extends Controller
{
    public function index(
        Request $request,
        EntitlementService $entitlement,
        PricingEngineService $pricing
    ): View {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $products = $profile->products()->orderByDesc('id')->get();
        $platforms = Platform::query()->where('is_active', true)->orderBy('sort_order')->get();
        $campaigns = Campaign::query()->where('is_active', true)->orderBy('sort_order')->get();

        $latestCalculation = null;

        // Jika baru datang dari Demo Landing Page, buka hasil demo tanpa memotong jatah 2x gratis
        if (session('unlock_demo_on_load') && session()->has('pending_demo_calc')) {
            $demo = session('pending_demo_calc');
            session()->forget(['unlock_demo_on_load', 'pending_demo_calc']);

            $demoProduct = $products->first();
            $demoPlatform = $platforms->firstWhere('code', $demo['platform_code'] ?? 'shopeefood') ?? $platforms->first();

            if ($demoProduct && $demoPlatform) {
                $latestCalculation = $pricing->calculateAndPersist(
                    $profile,
                    $demoProduct,
                    $demoPlatform,
                    $demo['campaign_ids'] ?? [],
                    isDemoUnlock: true
                );
            }
        } elseif ($request->filled('calc_id')) {
            $latestCalculation = PriceCalculation::query()
                ->with(['platform', 'product', 'calculationCampaigns'])
                ->where('business_profile_id', $profile->id)
                ->find((int) $request->query('calc_id'));
        }

        $recentCalculations = PriceCalculation::query()
            ->with('platform')
            ->where('business_profile_id', $profile->id)
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('app.calculator.index', [
            'products' => $products,
            'platforms' => $platforms,
            'campaigns' => $campaigns,
            'latestCalculation' => $latestCalculation,
            'recentCalculations' => $recentCalculations,
            'remainingQuota' => $entitlement->remainingFreeQuota($user),
            'quotaLimit' => $entitlement->freeQuotaLimit(),
            'isPro' => $user->isProActive(),
        ]);
    }

    public function calculate(
        Request $request,
        EntitlementService $entitlement,
        PricingEngineService $pricing
    ): RedirectResponse|JsonResponse {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'platform_code' => ['required', 'string', 'exists:platforms,code'],
            'campaign_ids' => ['array'],
            'campaign_ids.*' => ['integer', 'exists:campaigns,id'],
        ], [
            'product_id.required' => 'Pilih produk terlebih dahulu.',
            'platform_code.required' => 'Pilih 1 platform pengantaran.',
        ]);

        /** @var Product|null $product */
        $product = Product::query()
            ->where('business_profile_id', $profile->id)
            ->find($validated['product_id']);

        if (! $product) {
            return back()->with('error', 'Produk tidak ditemukan di profil usaha aktif.');
        }

        if (! $entitlement->canCalculateQuickPrice($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'ERR_QUOTA_EXCEEDED',
                    'message' => 'Jatah gratis 2x hitung sudah habis. Aktifkan Rinciin Pro Rp 12.000/bulan.',
                    'paywall_url' => route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'calculator']),
                ], 402);
            }

            return redirect()->route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'calculator']);
        }

        $platform = Platform::query()->where('code', $validated['platform_code'])->where('is_active', true)->firstOrFail();

        $calculation = $pricing->calculateAndPersist(
            $profile,
            $product,
            $platform,
            $validated['campaign_ids'] ?? [],
            isDemoUnlock: false
        );

        $entitlement->consumeFreeCalculation($user);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'calculation_id' => $calculation->id,
                'redirect_url' => route('app.calculator.index', ['calc_id' => $calculation->id]),
            ]);
        }

        return redirect()->route('app.calculator.index', ['calc_id' => $calculation->id]);
    }
}
