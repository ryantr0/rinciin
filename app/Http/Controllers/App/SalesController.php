<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\DailyRefund;
use App\Models\DailySale;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Ledger\DailyLedgerService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $date = $this->parseDate($request->query('date'));
        $user = $request->user();
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        $stores = $storeScope['stores'];
        $products = Product::query()
            ->with('businessProfile')
            ->whereIn('business_profile_id', $stores->pluck('id'))
            ->active()
            ->orderBy('name')
            ->get();

        return view('app.sales.index', [
            'date' => $date,
            'stores' => $stores,
            'selectedToko' => $storeScope['selected_toko'],
            'targetStore' => $storeScope['target_store'],
            'summary' => $ledger->summaryForDate($storeScope['scope'], $date),
            'calendar' => $ledger->salesCalendarMonth($storeScope['scope'], $date),
            'products' => $products,
            'platformOptions' => DailySale::salesPlatformOptions(),
            'isPro' => $user->isProActive(),
            'remainingSalesQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_SALES),
        ]);
    }

    public function create(Request $request, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $date = $this->parseDate($request->query('date'));
        $user = $request->user();
        $storeScope = $user->resolveStoreScope($request->query('toko'), $activeProfile);
        $stores = $storeScope['stores'];
        $products = Product::query()
            ->with('businessProfile')
            ->whereIn('business_profile_id', $stores->pluck('id'))
            ->active()
            ->orderBy('name')
            ->get();

        return view('app.sales.create', [
            'date' => $date,
            'stores' => $stores,
            'selectedToko' => $storeScope['selected_toko'],
            'targetStore' => $storeScope['target_store'],
            'summary' => $ledger->summaryForDate($storeScope['scope'], $date),
            'products' => $products,
            'platformOptions' => DailySale::salesPlatformOptions(),
            'isPro' => $user->isProActive(),
            'remainingSalesQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_SALES),
        ]);
    }

    public function storeSale(Request $request, EntitlementService $entitlement): RedirectResponse
    {
        $user = $request->user();

        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_SALES)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_SALES,
            ]);
        }

        $platformKeys = implode(',', array_keys(DailySale::platformOptions()));

        $validated = $request->validate([
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'sale_time' => ['nullable', 'date_format:H:i'],
            'order_number' => ['nullable', 'string', 'max:60'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'items' => ['required_without:product_id', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required_with:items', 'integer'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:100000'],
            'product_id' => ['required_without:items', 'nullable', 'integer'],
            'qty' => ['required_without:items', 'nullable', 'integer', 'min:1', 'max:100000'],
        ], [
            'items.required_without' => 'Pilih minimal 1 menu yang terjual.',
            'product_id.required_without' => 'Pilih menu yang terjual.',
            'qty.required_without' => 'Jumlah porsi wajib diisi.',
            'qty.min' => 'Jumlah porsi minimal 1.',
            'items.*.qty.min' => 'Jumlah porsi minimal 1.',
        ]);

        $requestedItems = $this->normalizeRequestedMenuItems($validated);
        if ($requestedItems === []) {
            return back()->with('error', 'Pilih minimal 1 menu yang terjual.')->withInput();
        }

        $ownedProducts = $this->findOwnedProducts($user, array_keys($requestedItems));
        if ($ownedProducts->count() !== count($requestedItems)) {
            return back()->with('error', 'Menu tidak ditemukan di akun Anda.')->withInput();
        }

        foreach ($ownedProducts as $ownedProduct) {
            if (! $ownedProduct->is_active) {
                return back()->with('error', 'Menu sedang nonaktif. Aktifkan lagi di Tambah Menu jika ingin mencatat penjualan.')->withInput();
            }
        }

        $orderNumber = filled($validated['order_number'] ?? null)
            ? trim((string) $validated['order_number'])
            : null;
        $platformCode = $validated['platform_code'] ?? 'offline';
        $saleTime = filled($validated['sale_time'] ?? null) ? $validated['sale_time'] : now()->format('H:i');
        $totalQty = 0;

        DB::transaction(function () use ($requestedItems, $ownedProducts, $validated, $orderNumber, $platformCode, $saleTime, $user, $entitlement, &$totalQty): void {
            foreach ($requestedItems as $pid => $qty) {
                /** @var Product $product */
                $product = $ownedProducts->get($pid);
                $unitPrice = (int) $product->offline_price_idr;
                $unitHpp = (int) $product->cached_hpp_idr;
                $totalOmzet = $qty * $unitPrice;
                $totalProfit = $totalOmzet - ($qty * $unitHpp);
                $totalQty += $qty;

                DailySale::query()->create([
                    'business_profile_id' => $product->business_profile_id,
                    'product_id' => $product->id,
                    'product_name_snapshot' => $product->name,
                    'order_number' => $orderNumber,
                    'platform_code' => $platformCode,
                    'sale_date' => $validated['sale_date'],
                    'sale_time' => $saleTime,
                    'qty' => $qty,
                    'unit_offline_price_idr' => $unitPrice,
                    'unit_hpp_idr' => $unitHpp,
                    'total_omzet_idr' => $totalOmzet,
                    'total_profit_idr' => $totalProfit,
                ]);
            }

            $entitlement->consumeFeature($user, EntitlementService::FEATURE_SALES);
        });

        $menuCount = count($requestedItems);
        if ($menuCount === 1) {
            $firstProduct = $ownedProducts->first();
            $successMessage = "Berhasil catat {$totalQty} porsi {$firstProduct->name}.";
        } else {
            $orderSuffix = $orderNumber ? " ({$orderNumber})" : '';
            $successMessage = "Berhasil catat {$menuCount} menu ({$totalQty} porsi){$orderSuffix}.";
        }

        return redirect()
            ->route('app.sales.index', ['date' => $validated['sale_date']])
            ->with('success', $successMessage);
    }

    public function editSale(Request $request, DailySale $sale): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $sale->business_profile_id), 403);

        return view('app.sales.edit-sale', [
            'sale' => $sale->load('businessProfile'),
            'platformOptions' => DailySale::salesPlatformOptions(),
        ]);
    }

    public function confirmDestroySale(Request $request, DailySale $sale): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $sale->business_profile_id), 403);

        return view('app.sales.delete-sale', [
            'sale' => $sale->load('businessProfile'),
        ]);
    }

    public function updateSale(Request $request, DailySale $sale): RedirectResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $sale->business_profile_id), 403);

        $platformKeys = implode(',', array_keys(DailySale::platformOptions()));

        $validated = $request->validate([
            'sale_time' => ['nullable', 'date_format:H:i'],
            'order_number' => ['nullable', 'string', 'max:60'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'qty' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);

        $qty = (int) $validated['qty'];
        $totalOmzet = $qty * $sale->unit_offline_price_idr;
        $totalProfit = $totalOmzet - ($qty * $sale->unit_hpp_idr);

        $updatePayload = [
            'qty' => $qty,
            'total_omzet_idr' => $totalOmzet,
            'total_profit_idr' => $totalProfit,
        ];
        if (array_key_exists('sale_time', $validated) && filled($validated['sale_time'])) {
            $updatePayload['sale_time'] = $validated['sale_time'];
        }
        if (array_key_exists('order_number', $validated)) {
            $updatePayload['order_number'] = filled($validated['order_number']) ? trim((string) $validated['order_number']) : null;
        }
        if (array_key_exists('platform_code', $validated) && filled($validated['platform_code'])) {
            $updatePayload['platform_code'] = $validated['platform_code'];
        }

        $sale->update($updatePayload);

        return redirect()
            ->route('app.sales.index', ['date' => $sale->sale_date->toDateString()])
            ->with('success', 'Jumlah porsi terjual berhasil diperbarui.');
    }

    public function destroySale(Request $request, DailySale $sale): RedirectResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $sale->business_profile_id), 403);

        $saleDate = $sale->sale_date->toDateString();
        $sale->delete();

        return redirect()
            ->route('app.sales.index', ['date' => $saleDate])
            ->with('success', 'Catatan penjualan dihapus.');
    }

    public function storeRefund(Request $request, EntitlementService $entitlement): RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        if (! $entitlement->canUseFeature($user, EntitlementService::FEATURE_SALES)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'quota_exceeded',
                'feature' => EntitlementService::FEATURE_SALES,
            ]);
        }

        $platformKeys = implode(',', array_keys(DailyRefund::platformOptions()));

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'sale_date' => ['required', 'date', 'before_or_equal:today'],
            'sale_time' => ['nullable', 'date_format:H:i'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*.product_id' => ['required_with:items', 'integer'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:1000'],
            'product_id' => ['required_without_all:items,item_note', 'nullable', 'integer'],
            'item_note' => ['required_without_all:items,product_id', 'nullable', 'string', 'max:150'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'customer_name' => ['required', 'string', 'max:100'],
            'order_number' => ['required', 'string', 'max:60'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'manual_refund_idr' => ['required', 'integer', 'min:100', 'max:100000000'],
        ], [
            'product_id.required_without_all' => 'Pilih menu yang direfund.',
            'item_note.required_without_all' => 'Nama produk yang direfund wajib diisi.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'order_number.required' => 'Nomor order wajib diisi.',
            'manual_refund_idr.required' => 'Nominal refund wajib diisi.',
        ]);

        $requestedItems = $this->normalizeRequestedMenuItems($validated, 1);
        $targetProfile = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $activeProfile
        );

        $customerName = trim($validated['customer_name']);
        $orderNumber = trim($validated['order_number']);
        $platformCode = $validated['platform_code'] ?? 'offline';
        $saleTime = filled($validated['sale_time'] ?? null) ? $validated['sale_time'] : now()->format('H:i');
        $totalRefundIdr = (int) $validated['manual_refund_idr'];

        if ($requestedItems !== []) {
            $ownedProducts = $this->findOwnedProducts($user, array_keys($requestedItems));
            if ($ownedProducts->count() !== count($requestedItems)) {
                return back()->with('error', 'Menu tidak ditemukan di akun Anda.')->withInput();
            }

            $weights = [];
            foreach ($requestedItems as $pid => $itemQty) {
                $prod = $ownedProducts->get($pid);
                $weights[$pid] = max(1, (int) $prod->offline_price_idr) * $itemQty;
            }
            $weightSum = max(1, array_sum($weights));
            $allocatedTotal = 0;
            $itemKeys = array_keys($requestedItems);
            $lastIndex = count($itemKeys) - 1;
            $totalQty = array_sum($requestedItems);

            DB::transaction(function () use (
                $itemKeys,
                $lastIndex,
                $requestedItems,
                $ownedProducts,
                $weights,
                $weightSum,
                $totalRefundIdr,
                &$allocatedTotal,
                $validated,
                $customerName,
                $orderNumber,
                $platformCode,
                $saleTime,
                $user,
                $entitlement
            ): void {
                foreach ($itemKeys as $idx => $pid) {
                    /** @var Product $owned */
                    $owned = $ownedProducts->get($pid);
                    $qty = $requestedItems[$pid];
                    if ($idx === $lastIndex) {
                        $lineRefundIdr = max(0, $totalRefundIdr - $allocatedTotal);
                    } else {
                        $lineRefundIdr = (int) round(($totalRefundIdr * $weights[$pid]) / $weightSum);
                        $allocatedTotal += $lineRefundIdr;
                    }

                    DailyRefund::query()->create([
                        'business_profile_id' => $owned->business_profile_id,
                        'product_id' => $owned->id,
                        'sale_date' => $validated['sale_date'],
                        'sale_time' => $saleTime,
                        'item_note' => "{$owned->name} ({$qty} porsi)",
                        'qty' => $qty,
                        'customer_name' => $customerName,
                        'order_number' => $orderNumber,
                        'platform_code' => $platformCode,
                        'manual_refund_idr' => $lineRefundIdr,
                    ]);
                }

                $entitlement->consumeFeature($user, EntitlementService::FEATURE_SALES);
            });

            $menuCount = count($requestedItems);
            $message = $menuCount === 1
                ? 'Catatan produk direfund berhasil disimpan.'
                : "Berhasil catat {$menuCount} menu direfund ({$totalQty} porsi).";

            return redirect()
                ->route('app.sales.index', ['date' => $validated['sale_date']])
                ->with('success', $message);
        }

        $qty = max(1, (int) ($validated['qty'] ?? 1));
        $itemNote = trim((string) ($validated['item_note'] ?? ''));

        DB::transaction(function () use (
            $targetProfile,
            $validated,
            $itemNote,
            $qty,
            $customerName,
            $orderNumber,
            $platformCode,
            $saleTime,
            $totalRefundIdr,
            $user,
            $entitlement
        ): void {
            DailyRefund::query()->create([
                'business_profile_id' => $targetProfile->id,
                'product_id' => null,
                'sale_date' => $validated['sale_date'],
                'sale_time' => $saleTime,
                'item_note' => $itemNote,
                'qty' => $qty,
                'customer_name' => $customerName,
                'order_number' => $orderNumber,
                'platform_code' => $platformCode,
                'manual_refund_idr' => $totalRefundIdr,
            ]);

            $entitlement->consumeFeature($user, EntitlementService::FEATURE_SALES);
        });

        return redirect()
            ->route('app.sales.index', ['date' => $validated['sale_date']])
            ->with('success', 'Catatan produk direfund berhasil disimpan.');
    }

    public function editRefund(Request $request, DailyRefund $refund): View
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $refund->business_profile_id), 403);

        return view('app.sales.edit-refund', [
            'refund' => $refund->load('businessProfile'),
            'products' => $refund->businessProfile->products()->orderBy('name')->get(),
            'platformOptions' => DailyRefund::salesPlatformOptions(),
        ]);
    }

    public function confirmDestroyRefund(Request $request, DailyRefund $refund): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $refund->business_profile_id), 403);

        return view('app.sales.delete-refund', [
            'refund' => $refund->load('businessProfile'),
        ]);
    }

    public function updateRefund(Request $request, DailyRefund $refund): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $refund->business_profile_id), 403);

        $platformKeys = implode(',', array_keys(DailyRefund::platformOptions()));

        $validated = $request->validate([
            'sale_time' => ['nullable', 'date_format:H:i'],
            'product_id' => ['required_without:item_note', 'nullable', 'integer'],
            'item_note' => ['required_without:product_id', 'nullable', 'string', 'max:150'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'customer_name' => ['required', 'string', 'max:100'],
            'order_number' => ['required', 'string', 'max:60'],
            'platform_code' => ['nullable', "in:{$platformKeys}"],
            'manual_refund_idr' => ['required', 'integer', 'min:100', 'max:100000000'],
        ]);

        $qty = max(1, (int) ($validated['qty'] ?? $refund->qty ?? 1));
        $productId = $refund->product_id;
        $itemNote = trim((string) ($validated['item_note'] ?? $refund->item_note));

        if (! empty($validated['product_id'])) {
            $owned = Product::query()
                ->whereIn('business_profile_id', $user->businessProfiles()->pluck('id'))
                ->find($validated['product_id']);
            if (! $owned) {
                return back()->with('error', 'Menu tidak ditemukan di akun Anda.');
            }
            $productId = $owned->id;
            $itemNote = "{$owned->name} ({$qty} porsi)";
        }

        $refundPayload = [
            'product_id' => $productId,
            'qty' => $qty,
            'item_note' => $itemNote,
            'customer_name' => trim($validated['customer_name']),
            'order_number' => trim($validated['order_number']),
            'manual_refund_idr' => (int) $validated['manual_refund_idr'],
        ];
        if (array_key_exists('platform_code', $validated) && filled($validated['platform_code'])) {
            $refundPayload['platform_code'] = $validated['platform_code'];
        }
        if (array_key_exists('sale_time', $validated) && filled($validated['sale_time'])) {
            $refundPayload['sale_time'] = $validated['sale_time'];
        }

        $refund->update($refundPayload);

        return redirect()
            ->route('app.sales.index', ['date' => $refund->sale_date->toDateString()])
            ->with('success', 'Catatan refund berhasil diperbarui.');
    }

    public function destroyRefund(Request $request, DailyRefund $refund): RedirectResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $refund->business_profile_id), 403);

        $refundDate = $refund->sale_date->toDateString();
        $refund->delete();

        return redirect()
            ->route('app.sales.index', ['date' => $refundDate])
            ->with('success', 'Catatan refund dihapus.');
    }

    /**
     * Normalizes either multi-menu `items` or single-menu `product_id` + `qty` into [product_id => qty].
     *
     * @param  array<string, mixed>  $validated
     * @return array<int, int>
     */
    private function normalizeRequestedMenuItems(array $validated, ?int $defaultSingleQty = null): array
    {
        $items = [];
        if (! empty($validated['items']) && is_array($validated['items'])) {
            foreach ($validated['items'] as $row) {
                $pid = (int) ($row['product_id'] ?? 0);
                $rowQty = (int) ($row['qty'] ?? 0);
                if ($pid > 0 && $rowQty > 0) {
                    $items[$pid] = ($items[$pid] ?? 0) + $rowQty;
                }
            }
        } elseif (! empty($validated['product_id'])) {
            $pid = (int) $validated['product_id'];
            $singleQty = (int) ($validated['qty'] ?? ($defaultSingleQty ?? 0));
            if ($pid > 0 && $singleQty > 0) {
                $items[$pid] = $singleQty;
            }
        }

        return $items;
    }

    /**
     * Resolves owned products for the given IDs, keyed by product id.
     *
     * @param  array<int, int>  $productIds
     * @return Collection<int, Product>
     */
    private function findOwnedProducts(User $user, array $productIds): Collection
    {
        return Product::query()
            ->whereIn('business_profile_id', $user->businessProfiles()->pluck('id'))
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');
    }

    private function parseDate(?string $raw): Carbon
    {
        try {
            $parsed = $raw ? Carbon::parse($raw) : now();

            return $parsed->isFuture() ? now() : $parsed;
        } catch (\Throwable) {
            return now();
        }
    }
}
