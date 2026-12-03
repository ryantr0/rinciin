<x-layouts.app title="Ubah Jumlah Terjual" activeMenu="sales" headerTitle="Ubah Jumlah Terjual" :backUrl="route('app.sales.index', ['date' => $sale->sale_date->toDateString()])" :headerBadge="$sale->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             qty: {{ (int) old('qty', $sale->qty) }},
             unitPrice: {{ (int) $sale->unit_offline_price_idr }},
             get estimasiOmzet() {
                 return this.unitPrice * Math.max(1, parseInt(this.qty || 1, 10));
             },
             fmt(n) {
                 return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID');
             }
         }">

        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <h2 class="font-normal text-lg text-[#18181B]">{{ $sale->product_name_snapshot }}</h2>
                <div class="text-xs text-[#71717A]">Harga Offline @rupiah($sale->unit_offline_price_idr) · Modal HPP @rupiah($sale->unit_hpp_idr) / porsi</div>
            </div>

            <form method="POST" action="{{ route('app.sales.update', $sale) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Penjualan?"
                  data-swal-text="Jumlah porsi dan omzet penjualan {{ $sale->product_name_snapshot }} akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Jumlah Porsi Terjual</label>
                    <div class="flex items-center justify-between h-12 rounded-xl border border-[#E4E4E7] bg-white px-2.5">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-9 h-9 rounded-lg bg-[#F4F4F5] font-medium text-base text-[#18181B] cursor-pointer">-</button>
                        <div class="flex items-center gap-1.5">
                            <input type="number" name="qty" x-model.number="qty" min="1" required class="w-20 text-center font-normal text-base tabular-nums outline-none">
                            <span class="text-xs text-[#71717A]">porsi</span>
                        </div>
                        <button type="button" @click="qty = qty + 1" class="w-9 h-9 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] font-medium text-base text-[#C2410C] cursor-pointer">+</button>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 flex items-center justify-between">
                    <span class="text-xs font-medium text-[#C2410C]">Estimasi Omzet Baru</span>
                    <span class="text-base font-normal tabular-nums text-[#EA580C]">Rp <span x-text="fmt(estimasiOmzet)"></span></span>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </form>

            <a href="{{ route('app.sales.delete', $sale) }}"
               data-swal-destroy-url="{{ route('app.sales.destroy', $sale) }}"
               data-swal-title="Hapus Catatan Penjualan?"
               data-swal-text="Penjualan {{ $sale->product_name_snapshot }} ({{ $sale->qty }} porsi) akan dihapus dari catatan tanggal ini."
               data-swal-confirm-text="Ya, Hapus"
               class="w-full h-11 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#DC2626] font-normal text-sm flex items-center justify-center transition">
                Hapus Catatan Penjualan
            </a>
        </div>
    </div>
</x-layouts.app>
