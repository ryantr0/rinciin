<x-layouts.app title="Hapus Catatan Penjualan" activeMenu="sales" headerTitle="Hapus Catatan Penjualan" :backUrl="route('app.sales.index', ['date' => $sale->sale_date->toDateString()])" :headerBadge="$sale->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px] font-normal">KONFIRMASI HAPUS</span>
            <h2 class="font-normal text-lg text-[#DC2626]">Hapus Catatan Penjualan?</h2>
            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1 text-sm">
                <div class="font-normal text-[#18181B]">{{ $sale->product_name_snapshot }}</div>
                <div class="text-xs text-[#71717A]">{{ $sale->qty }} porsi · Omzet +@rupiah($sale->total_omzet_idr)</div>
            </div>

            <form method="POST" action="{{ route('app.sales.destroy', $sale) }}"
                  data-swal-confirm="delete"
                  data-swal-title="Hapus Catatan Penjualan?"
                  data-swal-text="Penjualan {{ $sale->product_name_snapshot }} ({{ $sale->qty }} porsi) akan dihapus permanen."
                  data-swal-confirm-text="Ya, Hapus">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Ya, Hapus Catatan Penjualan
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
