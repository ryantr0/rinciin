<x-layouts.app title="Hapus Catatan Refund" activeMenu="sales" headerTitle="Hapus Catatan Refund" :backUrl="route('app.sales.index', ['date' => $refund->sale_date->toDateString()])" :headerBadge="$refund->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px] font-normal">KONFIRMASI HAPUS</span>
            <h2 class="font-normal text-lg text-[#DC2626]">Hapus Catatan Refund?</h2>
            <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1 text-sm">
                <div class="font-normal text-[#DC2626]">{{ $refund->item_note }}</div>
                <div class="text-xs text-[#991B1B]">Customer: {{ $refund->customer_name }} · No. Order: {{ $refund->order_number }} · -@rupiah($refund->manual_refund_idr)</div>
            </div>

            <form method="POST" action="{{ route('app.refunds.destroy', $refund) }}"
                  data-swal-confirm="delete"
                  data-swal-title="Hapus Catatan Refund?"
                  data-swal-text="Catatan refund {{ $refund->customer_name }} ({{ $refund->order_number }}) akan dihapus permanen."
                  data-swal-confirm-text="Ya, Hapus">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Ya, Hapus Catatan Refund
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
