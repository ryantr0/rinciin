<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Product;
use App\Services\Ledger\DailyLedgerService;
use App\Services\Ledger\HppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request, DailyLedgerService $ledger): View
    {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        $products = $profile->products()->orderByDesc('id')->get();
        $todaySummary = $ledger->summaryForDate($profile, now());

        return view('app.products.index', [
            'products' => $products,
            'boncosCount' => $products->where('is_boncos', true)->count(),
            'todayNetProfit' => $todaySummary['pendapatan_bersih_usaha'],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:Makanan,Minuman,Camilan'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required' => 'Nama produk wajib diisi.',
            'offline_price_idr.required' => 'Harga offline warung wajib diisi.',
            'offline_price_idr.min' => 'Harga offline minimal Rp 500.',
            'photo.image' => 'Foto produk harus berupa file gambar (JPG, PNG, atau WebP).',
            'photo.max' => 'Ukuran foto produk maksimal 2 MB.',
        ]);

        $photoPath = $request->hasFile('photo')
            ? $request->file('photo')->store('products', 'public')
            : null;

        Product::query()->create([
            'business_profile_id' => $profile->id,
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'photo_path' => $photoPath,
            'offline_price_idr' => (int) $validated['offline_price_idr'],
            'cached_hpp_idr' => 0,
            'is_boncos' => false,
            'is_sample' => false,
        ]);

        return redirect()->route('app.products.index')->with('success', 'Produk berhasil disimpan ke katalog.');
    }

    public function update(Request $request, Product $product, HppService $hppService): RedirectResponse
    {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        abort_if($product->business_profile_id !== $profile->id, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'in:Makanan,Minuman,Camilan'],
            'offline_price_idr' => ['required', 'integer', 'min:500', 'max:10000000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ]);

        $photoPath = $product->photo_path;
        if ($request->boolean('remove_photo') && $photoPath) {
            Storage::disk('public')->delete($photoPath);
            $photoPath = null;
        }
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                Storage::disk('public')->delete($photoPath);
            }
            $photoPath = $request->file('photo')->store('products', 'public');
        }

        $product->update([
            'name' => trim($validated['name']),
            'category' => $validated['category'],
            'photo_path' => $photoPath,
            'offline_price_idr' => (int) $validated['offline_price_idr'],
        ]);

        $hppService->refreshBoncosFlag($product);

        return redirect()->route('app.products.index')->with('success', 'Perubahan produk berhasil disimpan.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var BusinessProfile $profile */
        $profile = $request->attributes->get('activeProfile');
        abort_if($product->business_profile_id !== $profile->id, 403);

        $product->delete();

        return redirect()->route('app.products.index')->with('success', 'Produk berhasil dihapus dari daftar aktif.');
    }
}
