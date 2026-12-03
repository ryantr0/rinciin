@php
    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => ['name' => $p->name, 'price' => $p->offline_price_idr]
    ]);
    $selectedProductId = old('product_id', $refund->product_id);
@endphp
<x-layouts.app title="Ubah Catatan Refund" activeMenu="sales" headerTitle="Ubah Catatan Refund" :backUrl="route('app.sales.index', ['date' => $refund->sale_date->toDateString()])" :headerBadge="$refund->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             products: @js($productsMap),
             refundProductId: '{{ $selectedProductId }}',
             refundQty: {{ max(1, (int) old('qty', $refund->qty ?? 1)) }},
             init() {
                 const syncNominal = () => {
                     const p = this.products[this.refundProductId];
                     if (p) {
                         const total = parseInt(p.price || 0, 10) * Math.max(1, parseInt(this.refundQty || 1, 10));
                         window.dispatchEvent(new CustomEvent('rinciin-set-rupiah', {
                             detail: { name: 'manual_refund_idr', value: total }
                         }));
                     }
                 };
                 this.$watch('refundProductId', syncNominal);
                 this.$watch('refundQty', syncNominal);
             }
         }">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-5 sm:p-6 space-y-4">
            <h2 class="font-normal text-lg text-[#DC2626]">Ubah Catatan Refund</h2>

            <form method="POST" action="{{ route('app.refunds.update', $refund) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Refund?"
                  data-swal-text="Nominal dan detail catatan refund order {{ $refund->order_number }} akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')

                @if ($products->isNotEmpty())
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-8">
                            <label class="block text-xs font-normal text-[#18181B] mb-1.5">Menu Direfund</label>
                            <select name="product_id" x-model="refundProductId" required
                                    class="w-full h-11 px-3.5 rounded-xl border border-[#DC2626] bg-white text-sm font-normal text-[#18181B] outline-none">
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-xs font-normal text-[#18181B] mb-1.5">Porsi</label>
                            <div class="rinciin-input-group flex items-center justify-between h-11 rounded-xl border border-[#E4E4E7] bg-white px-2">
                                <button type="button" @click="refundQty = Math.max(1, refundQty - 1)" class="w-8 h-8 rounded-lg bg-[#F4F4F5] font-normal text-base text-[#18181B] cursor-pointer">-</button>
                                <input type="number" name="qty" x-model.number="refundQty" min="1" required class="w-10 text-center font-normal text-sm tabular-nums outline-none">
                                <button type="button" @click="refundQty = refundQty + 1" class="w-8 h-8 rounded-lg bg-[#FEF2F2] border border-[#FECACA] font-normal text-base text-[#DC2626] cursor-pointer">+</button>
                            </div>
                        </div>
                    </div>
                @else
                    <div>
                        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Menu Direfund</label>
                        <input type="text" name="item_note" required value="{{ old('item_note', $refund->item_note) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                @endif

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
                    <x-rupiah-input name="manual_refund_idr" :value="old('manual_refund_idr', $refund->manual_refund_idr)" accent="red" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Refund
                </button>
            </form>

            <a href="{{ route('app.refunds.delete', $refund) }}"
               data-swal-destroy-url="{{ route('app.refunds.destroy', $refund) }}"
               data-swal-title="Hapus Catatan Refund?"
               data-swal-text="Catatan refund {{ $refund->customer_name }} ({{ $refund->order_number }}) akan dihapus permanen."
               data-swal-confirm-text="Ya, Hapus"
               class="w-full h-11 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#DC2626] font-normal text-sm flex items-center justify-center transition">
                Hapus Catatan Refund
            </a>
        </div>
    </div>
</x-layouts.app>
