<x-layouts.app :title="'Hapus Menu '.$product->name" activeMenu="products" headerTitle="Konfirmasi Hapus Menu" :backUrl="route('app.products.show', $product)">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px] font-normal">KONFIRMASI HAPUS</span>
            <h2 class="font-normal text-lg text-[#DC2626]">Hapus Menu "{{ $product->name }}"?</h2>
            <p class="text-sm text-[#52525B] leading-relaxed">
                Menu <span class="text-[#18181B]">{{ $product->name }}</span>@if ($product->businessProfile?->business_name_optional) dari toko <span class="text-[#18181B]">{{ $product->businessProfile->business_name_optional }}</span>@endif ({{ $product->category }} · Offline @rupiah($product->offline_price_idr)) akan dihapus dari daftar aktif. Catatan penjualan lama Anda tetap tersimpan rapi.
            </p>

            <form method="POST" action="{{ route('app.products.destroy', $product) }}"
                  data-swal-confirm="delete"
                  data-swal-title="Hapus Menu {{ $product->name }}?"
                  data-swal-text="Menu akan dihapus dari daftar aktif, sementara riwayat penjualan lama tetap aman."
                  data-swal-confirm-text="Ya, Hapus"
                  class="pt-2 space-y-3">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Ya, Hapus Menu Sekarang
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
