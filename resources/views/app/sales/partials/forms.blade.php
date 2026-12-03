@php
    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => ['name' => $p->name, 'price' => $p->offline_price_idr]
    ]);
@endphp
<div class="space-y-5"
     x-data="{
         products: @js($productsMap),
         saleProductId: '{{ old('product_id', $products->first()?->id) }}',
         saleQty: {{ (int) old('qty', 1) }},
         get estimasiOmzet() {
             const p = this.products[this.saleProductId];
             return p ? (p.price * Math.max(1, parseInt(this.saleQty || 1, 10))) : 0;
         },
         get selectedUnitPrice() {
             const p = this.products[this.saleProductId];
             return p ? p.price : 0;
         },
         fmt(n) {
             return parseInt(n || 0, 10).toLocaleString('id-ID');
         }
     }">

    {{-- 1. Tambah Produk Terjual --}}
    <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-[#EA580C] text-white text-xs font-extrabold flex items-center justify-center">1</span>
                <h3 class="font-extrabold text-base text-[#18181B]">Tambah Produk Terjual</h3>
            </div>
            <span class="text-xs font-semibold text-[#71717A]" x-show="selectedUnitPrice > 0">Rp <span x-text="fmt(selectedUnitPrice)"></span>/porsi</span>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Produk belum ada" description="Tambahkan menu di Tab Tambah Produk dulu." ctaLabel="+ Tambah Produk" :ctaHref="route('app.products.index')" />
        @else
            <form method="POST" action="{{ route('app.sales.store') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <div>
                    <label class="block text-xs font-bold text-[#18181B] mb-1.5">Pilih Produk</label>
                    <select name="product_id" x-model="saleProductId" class="w-full h-12 px-3.5 rounded-2xl border-2 border-[#EA580C] bg-white font-bold text-sm outline-none">
                        @foreach ($products as $prod)
                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-[#18181B] mb-1.5">Jumlah Porsi</label>
                        <div class="flex items-center justify-between h-12 rounded-2xl border border-[#E4E4E7] bg-white px-2">
                            <button type="button" @click="saleQty = Math.max(1, saleQty - 1)" class="w-9 h-9 rounded-xl bg-[#F4F4F5] font-extrabold text-lg text-[#18181B] cursor-pointer">-</button>
                            <div class="flex items-center gap-1">
                                <input type="number" name="qty" x-model.number="saleQty" min="1" class="w-16 text-center font-extrabold text-base tabular-nums outline-none">
                                <span class="text-xs font-semibold text-[#71717A]">porsi</span>
                            </div>
                            <button type="button" @click="saleQty = saleQty + 1" class="w-9 h-9 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] font-extrabold text-lg text-[#C2410C] cursor-pointer">+</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#18181B] mb-1.5">Estimasi Omzet</label>
                        <div class="h-12 px-4 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center font-extrabold text-base text-[#C2410C] tabular-nums">
                            Rp <span x-text="fmt(estimasiOmzet)"></span>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-sm transition cursor-pointer">
                    + Simpan Produk Terjual
                </button>
                @if (!($isPro ?? true))
                    <div class="text-center text-xs font-medium text-[#71717A]">
                        Sisa {{ $remainingSalesQuota ?? 0 }}x catat gratis Penjualan &amp; Refund sebelum paket Pro
                    </div>
                @endif
            </form>
        @endif
    </div>

    {{-- 2. Produk Direfund (Input Manual) --}}
    <div class="bg-white rounded-3xl border border-[#FECACA] p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-7 h-7 rounded-full bg-[#DC2626] text-white text-xs font-extrabold flex items-center justify-center">2</span>
                <h3 class="font-extrabold text-base text-[#18181B]">Produk Direfund</h3>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">Input Manual</span>
        </div>

        <form method="POST" action="{{ route('app.refunds.store') }}" class="space-y-3.5">
            @csrf
            <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
            <div>
                <label class="block text-xs font-bold text-[#18181B] mb-1">Nama Produk (beserta porsi)</label>
                <input type="text" name="item_note" required value="{{ old('item_note') }}" placeholder="Contoh: Ayam Geprek Sambal Matah (1 porsi)"
                       class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm font-semibold focus:border-[#DC2626] outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#18181B] mb-1">Nama Customer</label>
                    <input type="text" name="customer_name" required value="{{ old('customer_name') }}" placeholder="Budi Santoso"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#DC2626] outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#18181B] mb-1">Nomor Order</label>
                    <input type="text" name="order_number" required value="{{ old('order_number') }}" placeholder="#ORD-241202-08"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#DC2626] outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#18181B] mb-1">Nominal Refund (Input Harga Manual)</label>
                <x-rupiah-input name="manual_refund_idr" :value="old('manual_refund_idr', 0)" placeholder="20.000" accent="red" required />
            </div>

            <button type="submit" class="w-full h-12 rounded-2xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] text-[#DC2626] font-bold text-sm transition cursor-pointer">
                + Simpan Produk Direfund
            </button>
        </form>
    </div>
</div>
