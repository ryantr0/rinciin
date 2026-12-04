<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\MenuCategory;
use App\Models\Product;
use App\Services\Ledger\DailyLedgerService;
use App\Services\Ledger\HppService;
use App\Services\Media\ImageUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger): View
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();
        $stores = $user->orderedBusinessProfiles();
        $profileIds = $stores->pluck('id')->all();

        $products = Product::query()
            ->with(['hppItems', 'businessProfile'])
            ->whereIn('business_profile_id', $profileIds)
            ->orderByDesc('id')
            ->get();

        $storesPayload = $stores->map(fn (BusinessProfile $store): array => [
            'id' => (int) $store->id,
            'name' => (string) $store->business_name_optional,
            'categories' => $store->availableCategories(),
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
        ]);
    }

    public function store(Request $request, ImageUploadService $imageUpload): RedirectResponse
    {
        /** @var BusinessProfile $activeProfile */
        $activeProfile = $request->attributes->get('activeProfile');
        $user = $request->user();

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'min:1', 'max:60'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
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

        $category = $this->resolveCategory($targetStore, $validated['category']);

        $photoPath = $request->hasFile('photo')
            ? $imageUpload->storeCompressed($request->file('photo'), 'products', 1200, 80)
            : null;

        Product::query()->create([
            'business_profile_id' => $targetStore->id,
            'name' => trim($validated['name']),
            'category' => $category,
            'photo_path' => $photoPath,
            'offline_price_idr' => (int) $validated['offline_price_idr'],
            'cached_hpp_idr' => 0,
            'is_boncos' => false,
            'is_active' => true,
            'is_sample' => false,
        ]);

        return redirect()->route('app.products.index')->with('success', 'Menu berhasil disimpan ke katalog.');
    }

    public function storeCategory(Request $request): JsonResponse|RedirectResponse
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

        $targetStore = $user->resolveOwnedBusinessProfile(
            isset($validated['business_profile_id']) ? (int) $validated['business_profile_id'] : null,
            $activeProfile
        );

        $category = $this->resolveCategory($targetStore, $validated['name']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'store_id' => (int) $targetStore->id,
                'category' => $category,
                'categories' => $targetStore->availableCategories(),
            ]);
        }

        return redirect()->route('app.products.index')->with('success', "Kategori \"{$category}\" ditambahkan.");
    }

    public function show(Request $request, Product $product): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $product->load(['hppItems', 'businessProfile']);

        return view('app.products.show', [
            'product' => $product,
        ]);
    }

    public function edit(Request $request, Product $product): View
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $stores = $user->orderedBusinessProfiles();
        $storesPayload = $stores->map(function (BusinessProfile $store) use ($product): array {
            $cats = $store->availableCategories();
            if ($store->id === $product->business_profile_id && $product->category && ! in_array($product->category, $cats, true)) {
                $cats[] = $product->category;
            }

            return [
                'id' => (int) $store->id,
                'name' => (string) $store->business_name_optional,
                'categories' => $cats,
            ];
        })->values()->all();

        $storeCategories = collect($storesPayload)->firstWhere('id', (int) $product->business_profile_id)['categories'] ?? [];

        return view('app.products.edit', [
            'product' => $product->load('businessProfile'),
            'stores' => $stores,
            'storesPayload' => $storesPayload,
            'categories' => $storeCategories,
        ]);
    }

    public function confirmDelete(Request $request, Product $product): View
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        return view('app.products.delete', [
            'product' => $product->load('businessProfile'),
        ]);
    }

    public function update(Request $request, Product $product, HppService $hppService, ImageUploadService $imageUpload): RedirectResponse
    {
        $user = $request->user();
        abort_if(! $user->ownsBusinessProfileId((int) $product->business_profile_id), 403);

        $validated = $request->validate([
            'business_profile_id' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'min:1', 'max:60'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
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

        $product->update([
            'business_profile_id' => $targetStore->id,
            'name' => trim($validated['name']),
            'category' => $category,
            'photo_path' => $photoPath,
            'offline_price_idr' => (int) $validated['offline_price_idr'],
        ]);

        $hppService->refreshBoncosFlag($product);

        return redirect()->route('app.products.show', $product)->with('success', 'Perubahan menu berhasil disimpan.');
    }

    public function toggleActive(Request $request, Product $product): JsonResponse|RedirectResponse
    {
        abort_if(! $request->user()->ownsBusinessProfileId((int) $product->business_profile_id), 403);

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
