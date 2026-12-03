<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\Platform;
use App\Services\Pricing\PricingEngineService;
use App\Services\Providers\WhatsApp\VexaHostWhatsAppGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Throwable;

class LandingController extends Controller
{
    public function index(PricingEngineService $pricing): View
    {
        $demoConfig = AppSetting::getValue('demo_blur_config', [
            'product_name' => 'Ayam Geprek Sambal Matah',
            'hpp_idr' => 14000,
            'offline_idr' => 20000,
            'platform' => 'shopeefood',
        ]);

        $platforms = Platform::query()->where('is_active', true)->orderBy('sort_order')->get();
        $campaigns = Campaign::query()->where('is_active', true)->orderBy('sort_order')->get();

        $defaultPlatform = $platforms->firstWhere('code', $demoConfig['platform'] ?? 'shopeefood') ?? $platforms->first();
        $defaultSelected = $campaigns->whereIn('code', ['platform_mandatory', 'voucher_standar']);

        $initialDemo = $defaultPlatform
            ? $pricing->simulate((int) ($demoConfig['offline_idr'] ?? 20000), (int) ($demoConfig['hpp_idr'] ?? 14000), $defaultPlatform, $defaultSelected)
            : null;

        $demoProducts = [
            [
                'id' => 'demo-1',
                'name' => $demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah',
                'offline_idr' => (int) ($demoConfig['offline_idr'] ?? 20000),
                'hpp_idr' => (int) ($demoConfig['hpp_idr'] ?? 14000),
            ],
            [
                'id' => 'demo-2',
                'name' => 'Es Kopi Susu Gula Aren',
                'offline_idr' => 18000,
                'hpp_idr' => 7500,
            ],
            [
                'id' => 'demo-3',
                'name' => 'Nasi Goreng Spesial',
                'offline_idr' => 22000,
                'hpp_idr' => 14500,
            ],
            [
                'id' => 'demo-4',
                'name' => 'Mie Ayam Pangsit',
                'offline_idr' => 24000,
                'hpp_idr' => 15000,
            ],
        ];

        return view('public.landing', [
            'demoConfig' => $demoConfig,
            'demoProducts' => $demoProducts,
            'platforms' => $platforms,
            'campaigns' => $campaigns,
            'initialDemo' => $initialDemo,
        ]);
    }

    public function simulateDemo(Request $request, PricingEngineService $pricing): JsonResponse
    {
        $validated = $request->validate([
            'product_name' => ['required', 'string', 'max:120'],
            'hpp_idr' => ['required', 'integer', 'min:0', 'max:10000000'],
            'offline_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'platform_code' => ['required', 'string', 'exists:platforms,code'],
            'campaign_ids' => ['array'],
            'campaign_ids.*' => ['integer', 'exists:campaigns,id'],
        ]);

        $platform = Platform::query()->where('code', $validated['platform_code'])->firstOrFail();

        if ($pricing->hasConflictingShopeeVouchers($platform, $validated['campaign_ids'] ?? [])) {
            return response()->json([
                'ok' => false,
                'message' => 'Untuk ShopeeFood, pilih salah satu antara Subsidi Voucher Eksklusif Standar atau Subsidi Voucher Eksklusif Premium+.',
            ], 422);
        }

        $selectedCampaigns = Campaign::query()
            ->where('is_active', true)
            ->whereIn('id', $validated['campaign_ids'] ?? [])
            ->get();

        $sim = $pricing->simulate(
            (int) $validated['offline_idr'],
            (int) $validated['hpp_idr'],
            $platform,
            $selectedCampaigns
        );

        session([
            'pending_demo_calc' => [
                'product_name' => $validated['product_name'],
                'hpp_idr' => (int) $validated['hpp_idr'],
                'offline_idr' => (int) $validated['offline_idr'],
                'platform_id' => $platform->id,
                'platform_code' => $platform->code,
                'platform_name' => $platform->name,
                'campaign_ids' => collect($sim['campaigns'])->pluck('campaign_id')->values()->all(),
                'result' => $sim,
                'created_at' => now()->toIso8601String(),
            ],
        ]);

        return response()->json([
            'ok' => true,
            'blurred_preview' => [
                'platform_name' => $platform->name,
                'product_name' => $validated['product_name'],
                'recommended_price_idr' => $sim['recommended_price_idr'],
                'net_payout_idr' => $sim['net_payout_idr'],
                'net_profit_idr' => $sim['net_profit_idr'],
                'platform_cut_idr' => $sim['platform_cut_idr'],
                'masked_price' => 'Rp '.number_format($sim['recommended_price_idr'], 0, ',', '.'),
                'is_loss_alert' => $sim['is_loss_alert'],
            ],
            'login_url' => route('login'),
        ]);
    }

    public function status(VexaHostWhatsAppGateway $gateway): View
    {
        $dbOk = true;
        try {
            DB::select('SELECT 1');
        } catch (Throwable) {
            $dbOk = false;
        }

        $waConfigured = $gateway->isConfigured();

        return view('public.status', [
            'dbOk' => $dbOk,
            'waLabel' => $waConfigured ? 'Tersambung (VexaHost Gateway)' : 'Mode Lokal Siaga',
            'qrisGateway' => AppSetting::getValue('active_qris_gateway', 'manual_static'),
        ]);
    }

    public function health(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json(['status' => 'ok', 'app' => 'rinciin', 'time' => now()->toIso8601String()]);
        } catch (Throwable $e) {
            return response()->json(['status' => 'degraded', 'error' => $e->getMessage()], 503);
        }
    }

    public function sitemap(): Response
    {
        $urls = [
            url('/'),
            url('/docs'),
            url('/kebijakan-privasi'),
            url('/syarat-ketentuan'),
            url('/bantuan'),
        ];

        $articles = \App\Models\DocsArticle::query()
            ->where('is_published', true)
            ->where('section', '!=', 'hukum')
            ->get(['slug', 'updated_at']);

        $xml = view('public.sitemap', compact('urls', 'articles'))->render();

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
