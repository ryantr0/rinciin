<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\MenuCategory;
use App\Models\Product;
use App\Models\User;
use App\Services\Billing\EntitlementService;
use App\Services\Ledger\DailyLedgerService;
use App\Services\Ledger\HppService;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger, EntitlementService $entitlement): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();
        $stores = $user->orderedBusinessProfiles();
        $profileIds = $stores->pluck('id')->all();
        $lockedStoreIds = $entitlement->lockedStoreIds($user);

        $products = Product::query()
            ->with(['hppItems', 'businessProfile'])
            ->whereIn('business_profile_id', $profileIds)
            ->orderByDesc('id')
            ->get();

        $categoryCountsByStore = $this->categoryCountsByStore($profileIds);
        $storesPayload = $stores->map(fn (BusinessProfile $store): array => [
            'id' => (int) $store->id,
            'name' => (string) $store->business_name_optional,
            'categories' => $store->availableCategories(),
            'category_counts' => $categoryCountsByStore[(int) $store->id] ?? [],
            'is_locked' => in_array((int) $store->id, $lockedStoreIds, true),
        ])->values()->all();

        $requestedStoreId = (int) $request->query('toko', 0);
        $hasValidQueryStore = $requestedStoreId > 0 && $stores->contains('id', $requestedStoreId);
        $oldFormStoreId = (int) old('business_profile_id', 0);
        $selectedFormStoreId = ($oldFormStoreId > 0 && $stores->contains('id', $oldFormStoreId))
            ? $oldFormStoreId
            : ($hasValidQueryStore ? $requestedStoreId : (int) $activeProfile->id);
        $selectedListStore = $hasValidQueryStore ? (string) $requestedStoreId : 'all';

        $allCategories = [];
        $seenCats = [];
        foreach ($storesPayload as $sp) {
            foreach ($sp['categories'] as $catName) {
                $key = mb_strtolower((string) $catName);
                if (! isset($seenCats[$key])) {
                    $seenCats[$key] = true;
                    $allCategories[] = $catName;
                }
            }
        }

        $todaySummary = $ledger->summaryForDate($stores->count() > 1 ? $stores : $activeProfile, now());

        return view('app.products.index', [
            'products' => $products,
            'stores' => $stores,
            'storesPayload' => $storesPayload,
            'selectedFormStoreId' => $selectedFormStoreId,
            'selectedListStore' => $selectedListStore,
            'categories' => $allCategories,
            'boncosCount' => $products->where('is_boncos', true)->count(),
            'todayNetProfit' => $todaySummary['pendapatan_bersih_usaha'],
            'lockedStoreIds' => $lockedStoreIds,
            'canAccessHppDetail' => $entitlement->canAccessHppDetail($user),
            'isHppLockedByPlan' => $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_HPP),
            'remainingHppQuota' => $entitlement->remainingFeatureQuota($user, EntitlementService::FEATURE_HPP),
            'freeQuotaLimit' => $entitlement->freeQuotaLimit(),
        ]);
    }

    public function store(Request $request, ImageUploadService $imageUpload, EntitlementService $entitlement): RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'min:1', 'max:60'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'manual_hpp_idr' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'photo' => ['nullable', 'file', 'image', 'max:30720'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'category.required' => 'Buat dan pilih minimal 1 kategori menu terlebih dahulu.',
            'offline_price_idr.required' => 'Harga offline warung wajib diisi.',
            'offline_price_idr.min' => 'Harga offline minimal Rp 500.',
            'photo.image' => 'Foto menu harus berupa file gambar.',
            'photo.max' => 'Ukuran foto menu maksimal 30 MB.',
        ]);

        $targetStore = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $activeProfile
        );

        if ($entitlement->isStoreLocked($user, (int) $targetStore->id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        $category = $this->resolveCategory($targetStore, $validated['category']);

        $photoPath = $request->hasFile('photo')
            ? $imageUpload->storeCompressed($request->file('photo'), 'products', 1200, 80)
            : null;

        $offlinePrice = (int) $validated['offline_price_idr'];
        $manualHpp = max(0, (int) ($validated['manual_hpp_idr'] ?? 0));

        $product = Product::query()->create([
            'business_profile_id' => $targetStore->id,
            'name' => trim($validated['name']),
            'category' => $category,
            'photo_path' => $photoPath,
            'offline_price_idr' => $offlinePrice,
            'cached_hpp_idr' => $manualHpp,
            'is_boncos' => $manualHpp > 0 && $manualHpp > $offlinePrice,
            'is_active' => true,
            'is_sample' => false,
        ]);

        if ($request->input('after_save') === 'hpp') {
            if ($entitlement->canAccessHppDetail($user)) {
                return redirect()
                    ->route('app.products.hpp.edit', [
                        'product' => $product,
                        'from' => 'index',
                    ])
                    ->with('success', 'Menu berhasil disimpan. Lanjutkan isi rincian bahan & kemasan per porsi.');
            }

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

        return redirect()->route('app.products.index')->with('success', 'Menu berhasil disimpan ke katalog.');
    }

    public function storeCategory(Request $request, EntitlementService $entitlement): JsonResponse|RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'min:1', 'max:60'],
        ], [
            'name.required' => 'Nama kategori baru wajib diisi.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
        ]);

        $targetStore = $this->resolveUnlockedCategoryStore(
            $request,
            $entitlement,
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            'Cabang ini sedang terkunci. Upgrade paket untuk menambah kategori.'
        );
        if (! $targetStore instanceof BusinessProfile) {
            return $targetStore;
        }

        $category = $this->resolveCategory($targetStore, $validated['name']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'store_id' => (int) $targetStore->id,
                'category' => $category,
                'categories' => $targetStore->availableCategories(),
                'category_counts' => $this->categoryCountsForStore((int) $targetStore->id),
            ]);
        }

        return redirect()->route('app.products.index')->with('success', "Kategori \"{$category}\" ditambahkan.");
    }

    public function updateCategory(Request $request, EntitlementService $entitlement): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'old_name' => ['required', 'string', 'min:1', 'max:60'],
            'new_name' => ['required', 'string', 'min:1', 'max:60'],
        ], [
            'old_name.required' => 'Pilih kategori yang ingin diubah.',
            'new_name.required' => 'Nama kategori baru wajib diisi.',
            'new_name.max' => 'Nama kategori maksimal 60 karakter.',
        ]);

        $targetStore = $this->resolveUnlockedCategoryStore(
            $request,
            $entitlement,
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            'Cabang ini sedang terkunci. Upgrade paket untuk mengubah kategori.'
        );
        if (! $targetStore instanceof BusinessProfile) {
            return $targetStore;
        }

        $cleanOld = (string) preg_replace('/\s+/', ' ', trim($validated['old_name']));
        $cleanNew = (string) preg_replace('/\s+/', ' ', trim($validated['new_name']));
        if ($cleanNew === '') {
            return $this->categoryErrorResponse($request, 'new_name', 'Nama kategori baru wajib diisi.');
        }

        $available = $targetStore->availableCategories();
        $matchedOld = null;
        foreach ($available as $existing) {
            if (mb_strtolower($existing) === mb_strtolower($cleanOld)) {
                $matchedOld = $existing;
                break;
            }
        }

        if ($matchedOld === null) {
            return $this->categoryErrorResponse($request, 'old_name', 'Kategori yang dipilih tidak ditemukan di toko ini.');
        }

        if (mb_strtolower($cleanNew) !== mb_strtolower($matchedOld)) {
            foreach ($available as $existing) {
                if (mb_strtolower($existing) === mb_strtolower($cleanNew)) {
                    return $this->categoryErrorResponse($request, 'new_name', 'Nama kategori tersebut sudah dipakai di toko ini.');
                }
            }
        }

        DB::transaction(function () use ($targetStore, $matchedOld, $cleanNew): void {
            $oldLower = mb_strtolower($matchedOld);
            $categoryRow = MenuCategory::query()
                ->where('business_profile_id', $targetStore->id)
                ->whereRaw('LOWER(name) = ?', [$oldLower])
                ->first();

            if ($categoryRow) {
                if ($categoryRow->name !== $cleanNew) {
                    $categoryRow->update(['name' => $cleanNew]);
                }
            } else {
                MenuCategory::query()->firstOrCreate([
                    'business_profile_id' => $targetStore->id,
                    'name' => $cleanNew,
                ]);
            }

            Product::query()
                ->where('business_profile_id', $targetStore->id)
                ->whereRaw('LOWER(category) = ?', [$oldLower])
                ->update(['category' => $cleanNew]);
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'store_id' => (int) $targetStore->id,
                'old_category' => $matchedOld,
                'category' => $cleanNew,
                'categories' => $targetStore->availableCategories(),
                'category_counts' => $this->categoryCountsForStore((int) $targetStore->id),
            ]);
        }

        return redirect()->route('app.products.index')->with('success', "Kategori \"{$matchedOld}\" berhasil diubah menjadi \"{$cleanNew}\".");
    }

    public function destroyCategory(Request $request, EntitlementService $entitlement): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'min:1', 'max:60'],
            'replacement_category' => ['nullable', 'string', 'max:60'],
        ], [
            'name.required' => 'Pilih kategori yang ingin dihapus.',
            'name.max' => 'Nama kategori maksimal 60 karakter.',
        ]);

        $targetStore = $this->resolveUnlockedCategoryStore(
            $request,
            $entitlement,
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            'Cabang ini sedang terkunci. Upgrade paket untuk menghapus kategori.'
        );
        if (! $targetStore instanceof BusinessProfile) {
            return $targetStore;
        }

        $cleanName = (string) preg_replace('/\s+/', ' ', trim($validated['name']));
        $available = $targetStore->availableCategories();
        $matchedName = null;
        foreach ($available as $existing) {
            if (mb_strtolower($existing) === mb_strtolower($cleanName)) {
                $matchedName = $existing;
                break;
            }
        }

        if ($matchedName === null) {
            return $this->categoryErrorResponse($request, 'name', 'Kategori yang dipilih tidak ditemukan di toko ini.');
        }

        $targetLower = mb_strtolower($matchedName);
        $affectedCount = Product::query()
            ->where('business_profile_id', $targetStore->id)
            ->whereRaw('LOWER(category) = ?', [$targetLower])
            ->count();

        $alternatives = array_values(array_filter(
            $available,
            static fn (string $cat): bool => mb_strtolower($cat) !== $targetLower
        ));

        $matchedReplacement = null;
        if ($affectedCount > 0) {
            if ($alternatives === []) {
                return $this->categoryErrorResponse(
                    $request,
                    'name',
                    "Kategori \"{$matchedName}\" masih dipakai oleh {$affectedCount} menu. Buat kategori lain dulu sebelum menghapus."
                );
            }

            $rawReplacement = (string) preg_replace('/\s+/', ' ', trim((string) ($validated['replacement_category'] ?? '')));
            if ($rawReplacement === '') {
                if ($request->expectsJson()) {
                    return response()->json([
                        'ok' => false,
                        'needs_replacement' => true,
                        'affected_count' => $affectedCount,
                        'alternatives' => $alternatives,
                        'message' => "Kategori \"{$matchedName}\" masih dipakai oleh {$affectedCount} menu. Pilih kategori pengganti terlebih dahulu.",
                        'errors' => ['replacement_category' => ["Pilih kategori pengganti untuk {$affectedCount} menu."]],
                    ], 422);
                }

                return back()->withErrors([
                    'replacement_category' => "Kategori \"{$matchedName}\" masih dipakai oleh {$affectedCount} menu. Pilih kategori pengganti terlebih dahulu.",
                ])->withInput();
            }

            foreach ($alternatives as $alt) {
                if (mb_strtolower($alt) === mb_strtolower($rawReplacement)) {
                    $matchedReplacement = $alt;
                    break;
                }
            }

            if ($matchedReplacement === null) {
                return $this->categoryErrorResponse(
                    $request,
                    'replacement_category',
                    'Kategori pengganti tidak ditemukan di toko ini.'
                );
            }
        }

        DB::transaction(function () use ($targetStore, $targetLower, $affectedCount, $matchedReplacement): void {
            if ($affectedCount > 0 && $matchedReplacement !== null) {
                Product::query()
                    ->where('business_profile_id', $targetStore->id)
                    ->whereRaw('LOWER(category) = ?', [$targetLower])
                    ->update(['category' => $matchedReplacement]);
            }

            MenuCategory::query()
                ->where('business_profile_id', $targetStore->id)
                ->whereRaw('LOWER(name) = ?', [$targetLower])
                ->delete();
        });

        $nextCategories = $targetStore->availableCategories();
        $message = $affectedCount > 0 && $matchedReplacement !== null
            ? "Kategori \"{$matchedName}\" dihapus. {$affectedCount} menu dipindahkan ke \"{$matchedReplacement}\"."
            : "Kategori \"{$matchedName}\" berhasil dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'store_id' => (int) $targetStore->id,
                'deleted_category' => $matchedName,
                'replacement_category' => $matchedReplacement,
                'moved_count' => $affectedCount,
                'categories' => $nextCategories,
                'category_counts' => $this->categoryCountsForStore((int) $targetStore->id),
                'message' => $message,
            ]);
        }

        return redirect()->route('app.products.index')->with('success', $message);
    }

    /**
     * @param  list<int>  $profileIds
     * @return array<int, array<string, int>>
     */
    private function categoryCountsByStore(array $profileIds): array
    {
        if ($profileIds === []) {
            return [];
        }

        $rows = Product::query()
            ->whereIn('business_profile_id', $profileIds)
            ->whereNotNull('category')
            ->selectRaw('business_profile_id, category, COUNT(*) as total')
            ->groupBy('business_profile_id', 'category')
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $sid = (int) $row->business_profile_id;
            $key = mb_strtolower(trim((string) $row->category));
            $result[$sid][$key] = ($result[$sid][$key] ?? 0) + (int) $row->total;
        }

        return $result;
    }

    /**
     * @return array<string, int>
     */
    private function categoryCountsForStore(int $storeId): array
    {
        return $this->categoryCountsByStore([$storeId])[$storeId] ?? [];
    }

    private function resolveUnlockedCategoryStore(
        Request $request,
        EntitlementService $entitlement,
        ?int $requestedStoreId,
        string $lockedMessage
    ): BusinessProfile|JsonResponse|RedirectResponse {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $targetStore = $user->resolveOwnedBusinessProfile($requestedStoreId, $activeProfile);

        if ($entitlement->isStoreLocked($user, (int) $targetStore->id)) {
            $paywallUrl = route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'message' => $lockedMessage,
                    'paywall_url' => $paywallUrl,
                ], 403);
            }

            return redirect($paywallUrl);
        }

        return $targetStore;
    }

    private function categoryErrorResponse(Request $request, string $field, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'ok' => false,
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return back()->withErrors([$field => $message])->withInput();
    }

    public function show(Request $request, Product $product, EntitlementService $entitlement): View
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $product->load(['hppItems', 'businessProfile']);

        return view('app.products.show', [
            'product' => $product,
            'isHppLockedByPlan' => $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_HPP),
            'isStoreLocked' => $entitlement->isStoreLocked($user, (int) $product->business_profile_id),
        ]);
    }

    public function edit(Request $request, Product $product, EntitlementService $entitlement): View
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $stores = $user->orderedBusinessProfiles();
        $lockedStoreIds = $entitlement->lockedStoreIds($user);
        $categoryCountsByStore = $this->categoryCountsByStore($stores->pluck('id')->all());
        $storesPayload = $stores->map(function (BusinessProfile $store) use ($product, $lockedStoreIds, $categoryCountsByStore): array {
            $cats = $store->availableCategories();
            if ($store->id === $product->business_profile_id && $product->category && ! in_array($product->category, $cats, true)) {
                $cats[] = $product->category;
            }

            return [
                'id' => (int) $store->id,
                'name' => (string) $store->business_name_optional,
                'categories' => $cats,
                'category_counts' => $categoryCountsByStore[(int) $store->id] ?? [],
                'is_locked' => in_array((int) $store->id, $lockedStoreIds, true),
            ];
        })->values()->all();

        $storeCategories = collect($storesPayload)->firstWhere('id', (int) $product->business_profile_id)['categories'] ?? [];

        return view('app.products.edit', [
            'product' => $product->load(['businessProfile', 'hppItems']),
            'stores' => $stores,
            'storesPayload' => $storesPayload,
            'categories' => $storeCategories,
            'hasDetailedHpp' => $product->hppItems->isNotEmpty(),
            'isHppLockedByPlan' => $entitlement->isFeatureLockedByPlan($user, EntitlementService::FEATURE_HPP),
        ]);
    }

    public function confirmDelete(Request $request, Product $product): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        return view('app.products.delete', [
            'product' => $product->load('businessProfile'),
        ]);
    }

    public function update(Request $request, Product $product, HppService $hppService, ImageUploadService $imageUpload, EntitlementService $entitlement): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'min:1', 'max:60'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'manual_hpp_idr' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'photo' => ['nullable', 'file', 'image', 'max:30720'],
            'remove_photo' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama menu wajib diisi.',
            'category.required' => 'Buat dan pilih minimal 1 kategori menu terlebih dahulu.',
            'offline_price_idr.required' => 'Harga offline warung wajib diisi.',
            'offline_price_idr.min' => 'Harga offline minimal Rp 500.',
            'photo.image' => 'Foto menu harus berupa file gambar.',
            'photo.max' => 'Ukuran foto menu maksimal 30 MB.',
        ]);

        $targetStore = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $product->businessProfile
        );

        if ($entitlement->isStoreLocked($user, (int) $product->business_profile_id) || $entitlement->isStoreLocked($user, (int) $targetStore->id)) {
            return redirect()->route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
        }

        $category = $this->resolveCategory($targetStore, $validated['category']);

        $photoPath = $product->photo_path;
        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $imageUpload->storeCompressed($request->file('photo'), 'products', 1200, 80);
        }

        $updatePayload = [
            'business_profile_id' => $targetStore->id,
            'name' => trim($validated['name']),
            'category' => $category,
            'photo_path' => $photoPath,
            'offline_price_idr' => (int) $validated['offline_price_idr'],
        ];

        if (array_key_exists('manual_hpp_idr', $validated) && $validated['manual_hpp_idr'] !== null && ! $product->hppItems()->exists()) {
            $updatePayload['cached_hpp_idr'] = max(0, (int) $validated['manual_hpp_idr']);
        }

        $product->update($updatePayload);

        $hppService->refreshBoncosFlag($product);

        return redirect()->route('app.products.show', $product)->with('success', 'Perubahan menu berhasil disimpan.');
    }

    public function toggleActive(Request $request, Product $product, EntitlementService $entitlement): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        if ($entitlement->isStoreLocked($user, (int) $product->business_profile_id)) {
            $paywallUrl = route('app.billing.paywall', [
                'reason' => 'store_locked',
                'tier' => $user->effectivePlanTier() === User::PLAN_TIER_PRO_PLUS ? User::PLAN_TIER_PRO_MAX : User::PLAN_TIER_PRO_PLUS,
            ]);
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'Cabang terkunci. Upgrade paket untuk mengubah status menu.', 'paywall_url' => $paywallUrl], 403);
            }

            return redirect($paywallUrl);
        }

        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        $message = $product->is_active
            ? "Menu \"{$product->name}\" diaktifkan kembali."
            : "Menu \"{$product->name}\" dinonaktifkan tanpa dihapus.";

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'is_active' => $product->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('info', $message);
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $product->delete();

        return redirect()->route('app.products.index')->with('success', 'Menu berhasil dihapus dari daftar.');
    }

    /**
     * Cocokkan nama kategori secara case-insensitive atau simpan kategori baru untuk usaha aktif.
     */
    private function resolveCategory(BusinessProfile $profile, string $raw): string
    {
        $clean = (string) preg_replace('/\s+/', ' ', trim($raw));
        if ($clean === '') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category' => 'Buat dan pilih minimal 1 kategori menu terlebih dahulu.',
            ]);
        }

        foreach ($profile->availableCategories() as $existing) {
            if (mb_strtolower($existing) === mb_strtolower($clean)) {
                return $existing;
            }
        }

        MenuCategory::query()->firstOrCreate([
            'business_profile_id' => $profile->id,
            'name' => $clean,
        ]);

        return $clean;
    }
}
