@php
    $initialItems = $product->hppItems->map(fn ($i) => [
        'group_type' => $i->group_type->value,
        'item_name' => $i->item_name,
        'cost_idr' => $i->cost_idr,
    ])->values();
@endphp
<x-layouts.app title="Rincian HPP Lengkap" activeMenu="products" headerTitle="Rincian HPP Lengkap" :backUrl="route('app.products.index')" :headerBadge="'Offline Rp '.number_format($product->offline_price_idr, 0, ',', '.')">
    <div x-data="{
            items: @js($initialItems),
            offlinePrice: {{ (int) $product->offline_price_idr }},
            addItem(group) {
                this.items.push({ group_type: group, item_name: '', cost_idr: 0 });
            },
            removeItem(index) {
                this.items.splice(index, 1);
            },
            totalByGroup(group) {
                return this.items
                    .filter(i => i.group_type === group)
                    .reduce((sum, i) => sum + (parseInt(i.cost_idr || 0, 10) || 0), 0);
            },
            get totalHpp() {
                return this.totalByGroup('bahan_baku') + this.totalByGroup('kemasan');
            },
            get offlineProfit() {
                return this.offlinePrice - this.totalHpp;
            },
            fmt(n) {
                return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID');
            }
         }"
         class="space-y-5">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('app.products.index') }}" class="px-4 py-2 rounded-full bg-white border border-[#E4E4E7] text-xs font-semibold text-[#52525B] hover:border-[#EA580C]">
                <- Kembali ke Tambah Produk
            </a>
            <div class="flex items-center gap-2.5 text-xs sm:text-sm font-medium text-[#18181B]">
                @if ($product->photoUrl())
                    <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-8 h-8 rounded-lg object-cover border border-[#E4E4E7]">
                @endif
                <span>Produk Aktif: <span class="font-medium">{{ $product->name }}</span> (Harga Offline @rupiah($product->offline_price_idr))</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" action="{{ route('app.products.hpp.update', $product) }}" class="lg:col-span-7 space-y-5">
                @csrf
                @method('PUT')

                {{-- 1. Bahan Baku --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-base text-[#18181B]">1. Rincian Bahan Baku</h2>
                        <span class="font-extrabold text-sm tabular-nums text-[#C2410C]">Rp <span x-text="fmt(totalByGroup('bahan_baku'))"></span></span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(item, idx) in items" :key="idx">
                            <div x-show="item.group_type === 'bahan_baku'" class="grid grid-cols-12 gap-2 items-center bg-[#FAFAFA] p-2.5 rounded-2xl border border-[#E4E4E7]">
                                <input type="hidden" :name="`items[${idx}][group_type]`" :value="item.group_type" :disabled="item.group_type !== 'bahan_baku'">
                                <input type="text" :name="`items[${idx}][item_name]`" x-model="item.item_name" :disabled="item.group_type !== 'bahan_baku'" placeholder="Nama bahan (mis: Ayam fillet)"
                                       class="col-span-6 h-11 px-3 rounded-xl bg-white border border-[#E4E4E7] text-sm font-semibold outline-none focus:border-[#EA580C]">
                                <div class="col-span-5 flex items-center h-11 rounded-xl bg-white border border-[#E4E4E7] px-2.5">
                                    <span class="text-xs font-bold text-[#71717A] mr-1">Rp</span>
                                    <input type="number" :name="`items[${idx}][cost_idr]`" x-model.number="item.cost_idr" :disabled="item.group_type !== 'bahan_baku'" min="0"
                                           class="w-full text-sm font-bold tabular-nums outline-none">
                                </div>
                                <button type="button" @click="removeItem(idx)" class="col-span-1 h-11 rounded-xl text-[#18181B] font-bold hover:bg-[#F4F4F5] cursor-pointer" title="Hapus baris">×</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem('bahan_baku')" class="w-full h-11 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-bold text-sm hover:bg-[#FFEDD5] transition cursor-pointer">
                        + Tambah Bahan Baku
                    </button>
                </div>

                {{-- 2. Kemasan & Bungkus --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-base text-[#18181B]">2. Kemasan & Bungkus</h2>
                        <span class="font-extrabold text-sm tabular-nums text-[#C2410C]">Rp <span x-text="fmt(totalByGroup('kemasan'))"></span></span>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="(item, idx) in items" :key="'k'+idx">
                            <div x-show="item.group_type === 'kemasan'" class="grid grid-cols-12 gap-2 items-center bg-[#FAFAFA] p-2.5 rounded-2xl border border-[#E4E4E7]">
                                <input type="hidden" :name="`items[${idx}][group_type]`" :value="item.group_type" :disabled="item.group_type !== 'kemasan'">
                                <input type="text" :name="`items[${idx}][item_name]`" x-model="item.item_name" :disabled="item.group_type !== 'kemasan'" placeholder="Nama kemasan (mis: Box kraft)"
                                       class="col-span-6 h-11 px-3 rounded-xl bg-white border border-[#E4E4E7] text-sm font-semibold outline-none focus:border-[#EA580C]">
                                <div class="col-span-5 flex items-center h-11 rounded-xl bg-white border border-[#E4E4E7] px-2.5">
                                    <span class="text-xs font-bold text-[#71717A] mr-1">Rp</span>
                                    <input type="number" :name="`items[${idx}][cost_idr]`" x-model.number="item.cost_idr" :disabled="item.group_type !== 'kemasan'" min="0"
                                           class="w-full text-sm font-bold tabular-nums outline-none">
                                </div>
                                <button type="button" @click="removeItem(idx)" class="col-span-1 h-11 rounded-xl text-[#18181B] font-bold hover:bg-[#F4F4F5] cursor-pointer" title="Hapus baris">×</button>
                            </div>
                        </template>
                    </div>

                    <button type="button" @click="addItem('kemasan')" class="w-full h-11 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-bold text-sm hover:bg-[#FFEDD5] transition cursor-pointer">
                        + Tambah Biaya Kemasan
                    </button>
                </div>

                {{-- Live Summary Hero --}}
                <div :class="offlineProfit < 0 ? 'bg-[#DC2626]' : 'rinciin-orange-card'" class="rounded-2xl p-4 sm:p-5 text-white space-y-3">
                    <div class="grid grid-cols-2 gap-4 pb-3 border-b border-white/25">
                        <div>
                            <div class="text-[11px] uppercase opacity-80">Total Modal HPP</div>
                            <div class="text-lg sm:text-xl font-medium tabular-nums mt-0.5">Rp <span x-text="fmt(totalHpp)"></span></div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase opacity-80">Harga Offline</div>
                            <div class="text-lg sm:text-xl font-medium tabular-nums mt-0.5">@rupiah($product->offline_price_idr)</div>
                        </div>
                    </div>
                    <div class="flex items-center justify-between text-sm font-medium">
                        <span x-text="offlineProfit < 0 ? 'ALARM BONCOS OFFLINE:' : 'Untung Bersih Offline:'"></span>
                        <span class="text-base sm:text-lg tabular-nums">
                            <span x-text="offlineProfit < 0 ? '-Rp ' : '+Rp '"></span><span x-text="fmt(offlineProfit)"></span> / porsi
                        </span>
                    </div>
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer">
                    Simpan Rincian HPP
                </button>
                @if (!($isPro ?? false))
                    <div class="text-center text-xs font-medium text-[#71717A]">
                        Sisa {{ $remainingHppQuota ?? 0 }}x simpan gratis Rincian HPP sebelum paket Pro
                    </div>
                @endif
            </form>

            {{-- Right Panel: Rekap Modal HPP Semua Menu (Tanpa Platform) --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                <h3 class="font-extrabold text-base text-[#18181B]">Rekap Modal HPP Semua Menu (Tanpa Platform)</h3>

                @foreach ($boncosProducts as $b)
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">ALARM BONCOS · HPP > OFFLINE</span>
                        <div class="font-bold text-sm text-[#DC2626]">{{ $b->name }} Rugi @rupiah($b->cached_hpp_idr - $b->offline_price_idr) / porsi</div>
                        <div class="text-xs text-[#991B1B]">Modal HPP @rupiah($b->cached_hpp_idr) lebih tinggi dari Harga Offline @rupiah($b->offline_price_idr)</div>
                    </div>
                @endforeach

                <div class="space-y-2.5">
                    @foreach ($allProducts as $item)
                        <a href="{{ route('app.products.hpp.edit', $item) }}"
                           class="flex items-center justify-between p-3.5 rounded-2xl border {{ $item->id === $product->id ? 'border-[#EA580C] bg-[#FFF7ED]' : ($item->is_boncos ? 'border-[#FECACA] bg-[#FEF2F2]' : 'border-[#E4E4E7] bg-[#FAFAFA]') }}">
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-[#18181B] truncate">{{ $item->name }}</div>
                                <div class="text-xs text-[#71717A]">HPP @rupiah($item->cached_hpp_idr) · Offline @rupiah($item->offline_price_idr)</div>
                            </div>
                            <span class="shrink-0 px-3 py-1 rounded-full text-xs font-bold {{ $item->is_boncos ? 'bg-white border border-[#FECACA] text-[#DC2626]' : 'bg-white border border-[#FED7AA] text-[#C2410C]' }}">
                                {{ $item->offlineProfitIdr() < 0 ? 'Rugi -Rp '.number_format(abs($item->offlineProfitIdr()), 0, ',', '.') : 'Untung +Rp '.number_format($item->offlineProfitIdr(), 0, ',', '.') }}
                            </span>
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('app.sales.index') }}" class="w-full h-12 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-bold text-sm flex items-center justify-center hover:bg-[#FFEDD5]">
                    Buka Menu Penjualan & Pendapatan ->
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
