@php
    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => ['name' => $p->name, 'price' => $p->offline_price_idr]
    ]);
    $initialSaleProductId = old('product_id', $products->first()?->id);
    $initialRefundProductId = old('product_id', $products->first()?->id);
    $initialRefundQty = max(1, (int) old('qty', 1));
    $initialRefundDefault = old('manual_refund_idr');
    if ($initialRefundDefault === null && $initialRefundProductId && isset($productsMap[$initialRefundProductId])) {
        $initialRefundDefault = ((int) $productsMap[$initialRefundProductId]['price']) * $initialRefundQty;
    }
@endphp
<div class="space-y-5"
     x-data="{
         products: @js($productsMap),
         saleProductId: '{{ $initialSaleProductId }}',
         saleQty: {{ (int) old('qty', 1) }},
         refundProductId: '{{ $initialRefundProductId }}',
         refundQty: {{ $initialRefundQty }},
         init() {
             const syncRefundNominal = () => {
                 const p = this.products[this.refundProductId];
                 if (p) {
                     const total = (parseInt(p.price || 0, 10)) * Math.max(1, parseInt(this.refundQty || 1, 10));
                     window.dispatchEvent(new CustomEvent('rinciin-set-rupiah', {
                         detail: { name: 'manual_refund_idr', value: total }
                     }));
                 }
             };
             this.$watch('refundProductId', syncRefundNominal);
             this.$watch('refundQty', syncRefundNominal);
         },
         get estimasiOmzet() {
             const p = this.products[this.saleProductId];
             return p ? (p.price * Math.max(1, parseInt(this.saleQty || 1, 10))) : 0;
         },
         get selectedUnitPrice() {
             const p = this.products[this.saleProductId];
             return p ? p.price : 0;
         },
         get selectedRefundUnitPrice() {
             const p = this.products[this.refundProductId];
             return p ? p.price : 0;
         },
         fmt(n) {
             return parseInt(n || 0, 10).toLocaleString('id-ID');
         }
     }">

    {{-- 1. Tambah Menu Terjual --}}
    <div class="bg-white rounded-2xl border border-[#FED7AA] p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-[#EA580C] text-white text-xs font-normal flex items-center justify-center shrink-0">1</span>
                <h3 class="font-normal text-[15px] text-[#18181B]">Tambah Menu Terjual</h3>
            </div>
            <span class="text-xs text-[#71717A] shrink-0" x-show="selectedUnitPrice > 0">Rp <span x-text="fmt(selectedUnitPrice)"></span>/porsi</span>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Menu belum ada" description="Tambahkan atau aktifkan menu di Tab Tambah Menu dulu." ctaLabel="+ Tambah Menu" :ctaHref="route('app.products.index')" />
        @else
            <form method="POST" action="{{ route('app.sales.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <div>
                    <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Pilih Menu</label>
                    <select name="product_id" x-model="saleProductId" class="w-full h-11 px-3.5 rounded-xl border border-[#EA580C] bg-white font-normal text-sm outline-none">
                        @foreach ($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Jumlah Porsi</label>
                        <div class="rinciin-input-group flex items-center justify-between h-11 rounded-xl border border-[#E4E4E7] bg-white px-2">
                            <button type="button" @click="saleQty = Math.max(1, saleQty - 1)" class="w-8 h-8 rounded-lg bg-[#F4F4F5] font-normal text-base text-[#18181B] cursor-pointer">-</button>
                            <div class="flex items-center gap-1">
                                <input type="number" name="qty" x-model.number="saleQty" min="1" class="w-14 text-center font-normal text-sm tabular-nums outline-none">
                                <span class="text-xs text-[#71717A]">porsi</span>
                            </div>
                            <button type="button" @click="saleQty = saleQty + 1" class="w-8 h-8 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] font-normal text-base text-[#C2410C] cursor-pointer">+</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Estimasi Omzet</label>
                        <div class="h-11 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center font-normal text-sm sm:text-[15px] text-[#C2410C] tabular-nums">
                            Rp <span x-text="fmt(estimasiOmzet)"></span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    + Simpan Menu Terjual
                </button>
                @if (!($isPro ?? true))
                    <div class="text-center text-xs font-normal text-[#71717A]">
                        Sisa {{ $remainingSalesQuota ?? 0 }}x catat gratis Penjualan &amp; Refund sebelum paket Pro
                    </div>
                @endif
            </form>
        @endif
    </div>

    {{-- 2. Menu Direfund (Otomatis Pilih dari Daftar Menu) --}}
    <div class="bg-white rounded-3xl border border-[#FECACA] p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-[#DC2626] text-white text-xs font-normal flex items-center justify-center shrink-0">2</span>
                <h3 class="font-normal text-[15px] text-[#18181B]">Menu Direfund</h3>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] shrink-0">Otomatis dari Menu</span>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Menu belum ada" description="Tambahkan menu terlebih dahulu agar bisa memilih menu untuk catatan refund." ctaLabel="+ Tambah Menu" :ctaHref="route('app.products.index')" />
        @else
            <form method="POST" action="{{ route('app.refunds.store') }}" class="space-y-3.5">
                @csrf
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">

                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                    <div class="sm:col-span-7">
                        <label class="block text-xs font-normal text-[#18181B] mb-1">Pilih Menu Direfund</label>
                        <select name="product_id" x-model="refundProductId" required
                                class="w-full h-11 px-3.5 rounded-xl bg-white border border-[#DC2626] text-sm font-normal text-[#18181B] outline-none">
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="sm:col-span-5">
                        <label class="block text-xs font-normal text-[#18181B] mb-1">Jumlah Porsi</label>
                        <div class="rinciin-input-group flex items-center justify-between h-11 rounded-xl border border-[#E4E4E7] bg-white px-2">
                            <button type="button" @click="refundQty = Math.max(1, refundQty - 1)" class="w-8 h-8 rounded-lg bg-[#F4F4F5] font-normal text-base text-[#18181B] cursor-pointer">-</button>
                            <input type="number" name="qty" x-model.number="refundQty" min="1" required class="w-12 text-center font-normal text-sm tabular-nums outline-none">
                            <button type="button" @click="refundQty = refundQty + 1" class="w-8 h-8 rounded-lg bg-[#FEF2F2] border border-[#FECACA] font-normal text-base text-[#DC2626] cursor-pointer">+</button>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-normal text-[#18181B] mb-1">Nama Customer</label>
                        <input type="text" name="customer_name" required value="{{ old('customer_name') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-normal text-[#18181B] mb-1">Nomor Order</label>
                        <input type="text" name="order_number" required value="{{ old('order_number') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1">
                        <label class="block text-xs font-normal text-[#18181B]">Nominal Refund (Otomatis / Bisa Disesuaikan)</label>
                        <span class="text-[11px] text-[#71717A]" x-show="selectedRefundUnitPrice > 0">Rp <span x-text="fmt(selectedRefundUnitPrice)"></span>/porsi</span>
                    </div>
                    <x-rupiah-input name="manual_refund_idr" :value="(int) ($initialRefundDefault ?? 0)" accent="red" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] text-[#DC2626] font-normal text-sm transition cursor-pointer">
                    + Simpan Produk Direfund
                </button>
            </form>
        @endif
    </div>
</div>
