<x-layouts.app title="Ubah Catatan Refund" activeMenu="sales" headerTitle="Ubah Catatan Refund" :backUrl="route('app.sales.index', ['date' => $refund->sale_date->toDateString()])" :headerBadge="$refund->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-5 sm:p-6 space-y-4">
            <h2 class="font-normal text-lg text-[#DC2626]">Ubah Catatan Refund</h2>

            <form method="POST" action="{{ route('app.refunds.update', $refund) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nama Menu (beserta porsi)</label>
                    <input type="text" name="item_note" required value="{{ old('item_note', $refund->item_note) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nama Customer</label>
                        <input type="text" name="customer_name" required value="{{ old('customer_name', $refund->customer_name) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nomor Order</label>
                        <input type="text" name="order_number" required value="{{ old('order_number', $refund->order_number) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nominal Refund (Rp)</label>
                    <x-rupiah-input name="manual_refund_idr" :value="old('manual_refund_idr', $refund->manual_refund_idr)" placeholder="20.000" accent="red" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Refund
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
