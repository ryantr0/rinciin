<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Campaign;
use App\Models\Platform;
use App\Models\PriceCalculation;
use App\Models\Product;
use App\Models\User;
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
        $stores = $user->orderedBusinessProfiles();
        $profileIds = $stores->pluck('id')->all();

        $products = Product::query()
            ->with('businessProfile')
            ->whereIn('business_profile_id', $profileIds)
            ->active()
            ->orderByDesc('id')
            ->get();
        $platforms = Platform::query()->where('is_active', true)->orderBy('sort_order')->get();
        $campaigns = Campaign::query()->with('platform')->where('is_active', true)->orderBy('sort_order')->get();

        $latestCalculation = null;

        // Jika baru datang dari Demo Landing Page, buka hasil demo tanpa memotong jatah 2x gratis
        if (session('unlock_demo_on_load') && session()->has('pending_demo_calc')) {
            $demo = session('pending_demo_calc');
            session()->forget(['unlock_demo_on_load', 'pending_demo_calc']);

            $demoName = trim((string) ($demo['product_name'] ?? ''));
            $demoOffline = (int) ($demo['offline_idr'] ?? 20000);
            $demoHpp = (int) ($demo['hpp_idr'] ?? 14000);

            $allProfileProducts = $profile->products()->orderByDesc('id')->get();
            $demoProduct = $allProfileProducts->first(fn (Product $p) => $p->name === $demoName)
                ?? $allProfileProducts->first(fn (Product $p) => $p->is_sample && $p->offline_price_idr === $demoOffline && $p->cached_hpp_idr === $demoHpp);

            if (! $demoProduct && $demoName !== '') {
                $demoProduct = Product::query()->create([
                    'business_profile_id' => $profile->id,
                    'name' => $demoName,
                    'category' => 'Makanan',
                    'offline_price_idr' => max(500, $demoOffline),
                    'cached_hpp_idr' => max(0, $demoHpp),
                    'is_boncos' => $demoHpp > $demoOffline,
                    'is_active' => true,
                    'is_sample' => true,
                ]);
                $products = Product::query()
                    ->with('businessProfile')
                    ->whereIn('business_profile_id', $profileIds)
                    ->active()
                    ->orderByDesc('id')
                    ->get();
            } elseif ($demoProduct && ! $demoProduct->is_active) {
                $demoProduct->update(['is_active' => true]);
                $products = Product::query()
                    ->with('businessProfile')
                    ->whereIn('business_profile_id', $profileIds)
                    ->active()
                    ->orderByDesc('id')
                    ->get();
            }

            $demoProduct = $demoProduct ?? $products->first();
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
                ->with(['platform', 'product', 'businessProfile', 'calculationCampaigns'])
                ->whereIn('business_profile_id', $profileIds)
                ->find((int) $request->query('calc_id'));
        }

        $recentCalculations = PriceCalculation::query()
            ->with(['platform', 'businessProfile'])
            ->whereIn('business_profile_id', $profileIds)
            ->orderByDesc('id')
            ->limit(24)
            ->get();

        return view('app.calculator.index', [
            'stores' => $stores,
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
        $user = $request->user();
        $profileIds = $user->businessProfiles()->pluck('id');

        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
            'platform_code' => ['required', 'string', 'exists:platforms,code'],
            'campaign_ids' => ['array'],
            'campaign_ids.*' => ['integer', 'exists:campaigns,id'],
            'custom_promos' => ['nullable', 'array', 'max:5'],
            'custom_promos.*.name' => ['nullable', 'string', 'max:120'],
            'custom_promos.*.percent' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'product_id.required' => 'Pilih menu terlebih dahulu.',
            'platform_code.required' => 'Pilih 1 platform pengantaran.',
            'custom_promos.*.percent.min' => 'Persentase potongan promo minimal 1%.',
            'custom_promos.*.percent.max' => 'Persentase potongan promo maksimal 100%.',
        ]);

        /** @var Product|null $product */
        $product = Product::query()
            ->with('businessProfile')
            ->whereIn('business_profile_id', $profileIds)
            ->find($validated['product_id']);

        if (! $product) {
            return back()->with('error', 'Menu tidak ditemukan di akun Anda.');
        }

        $targetProfile = $product->businessProfile;

        if ($entitlement->isStoreLocked($user, (int) $targetProfile->id)) {
            $nextTier = $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS
                ? User::PLAN_TIER_PRO_MAX
                : User::PLAN_TIER_PRO_PLUS;
            $paywallUrl = route('app.billing.paywall', ['reason' => 'store_locked', 'tier' => $nextTier]);

            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'ERR_STORE_LOCKED',
                    'message' => 'Cabang ini sedang terkunci sesuai batas paket aktif. Upgrade untuk membuka kembali.',
                    'paywall_url' => $paywallUrl,
                ], 402);
            }

            return redirect($paywallUrl);
        }

        if (! $product->is_active) {
            return back()->with('error', 'Menu sedang nonaktif. Aktifkan kembali di halaman Tambah Menu.');
        }

        if (! $entitlement->canCalculateQuickPrice($user)) {
            $quotaLimit = $entitlement->freeQuotaLimit();
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'ERR_QUOTA_EXCEEDED',
                    'message' => "Jatah gratis {$quotaLimit}x hitung sudah habis. Aktifkan Rinciin Pro mulai Rp 24.999/bulan.",
                    'paywall_url' => route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'calculator']),
                ], 402);
            }

            return redirect()->route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'calculator']);
        }

        $platform = Platform::query()->where('code', $validated['platform_code'])->where('is_active', true)->firstOrFail();

        $allowedCampaignIds = Campaign::query()
            ->where('is_active', true)
            ->whereIn('id', $validated['campaign_ids'] ?? [])
            ->where(function ($query) use ($platform) {
                $query->whereNull('platform_id')->orWhere('platform_id', $platform->id);
            })
            ->pluck('id')
            ->all();

        if ($pricing->hasConflictingCampaigns($platform, $allowedCampaignIds)) {
            $msg = $platform->code === 'shopeefood'
                ? 'Untuk ShopeeFood, cukup pilih salah satu Paket Subsidi Eksklusif karena promo eksklusif tidak dapat digabung bersamaan.'
                : "Untuk {$platform->name}, cukup pilih salah satu dari grup promo eksklusif yang sama.";
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

        $customPromos = collect($validated['custom_promos'] ?? [])
            ->map(fn ($row): array => [
                'name' => trim((string) ($row['name'] ?? '')),
                'percent' => max(0, min(100, (int) ($row['percent'] ?? 0))),
            ])
            ->filter(fn (array $row): bool => $row['name'] !== '' && $row['percent'] >= 1)
            ->values()
            ->all();

        try {
            $calculation = $pricing->calculateAndPersist(
                $targetProfile,
                $product,
                $platform,
                $allowedCampaignIds,
                isDemoUnlock: false,
                customPromos: $customPromos
            );
        } catch (\InvalidArgumentException) {
            $msg = 'Total gabungan potongan promo terlalu besar untuk dihitung. Kurangi nilai potongan promo lalu coba lagi.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $msg], 422);
            }

            return back()->withInput()->with('error', $msg);
        }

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

    public function destroy(Request $request, PriceCalculation $calculation): RedirectResponse|JsonResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $calculation->business_profile_id), 403);

        // Hapus riwayat tanpa mengembalikan jatah hitung gratis yang sudah terpakai.
        $calculation->calculationCampaigns()->delete();
        $calculation->delete();

        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->route('app.calculator.index')
            ->with('success', 'Riwayat hitungan berhasil dihapus.');
    }
}
