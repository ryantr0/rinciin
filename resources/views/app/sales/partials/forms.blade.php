@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $platformOptions = $platformOptions ?? \App\Models\DailySale::salesPlatformOptions();
    $oldProductId = old('product_id');
    $inferredStoreId = '';
    if ($oldProductId) {
        $matchedOldProduct = $products->firstWhere('id', (int) $oldProductId);
        if ($matchedOldProduct) {
            $inferredStoreId = (string) $matchedOldProduct->business_profile_id;
        }
    }
    $initialStoreTab = $storesCount === 1
        ? (string) $storesList->first()->id
        : (string) old('business_profile_id', $inferredStoreId);

    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => [
            'id' => (int) $p->id,
            'store_id' => (int) $p->business_profile_id,
            'store_name' => (string) ($p->businessProfile?->business_name_optional ?? ''),
            'name' => $p->name,
            'price' => $p->offline_price_idr,
        ],
    ]);

    $initialSaleProductId = (string) old('product_id', '');
    $initialRefundProductId = (string) old('product_id', '');
    $initialRefundQty = max(1, (int) old('qty', 1));
    $initialRefundDefault = old('manual_refund_idr');
    if ($initialRefundDefault === null && $initialRefundProductId !== '' && isset($productsMap[$initialRefundProductId])) {
        $initialRefundDefault = ((int) $productsMap[$initialRefundProductId]['price']) * $initialRefundQty;
    }
@endphp
<div class="space-y-5"
     x-data="{
         products: @js($productsMap),
         productsList: @js($productsMap->values()->all()),
         saleStoreTab: @js($initialStoreTab),
         refundStoreTab: @js($initialStoreTab),
         salePlatformCode: @js(old('form_scope') === 'sale' ? old('platform_code', 'offline') : 'offline'),
         refundPlatformCode: @js(old('form_scope') === 'refund' ? old('platform_code', 'offline') : 'offline'),
         saleProductId: @js($initialSaleProductId),
         saleQty: {{ (int) old('qty', 1) }},
         saleError: '',
         refundProductId: @js($initialRefundProductId),
         refundQty: {{ $initialRefundQty }},
         refundError: '',
         selectSaleStore(val) {
             this.saleStoreTab = String(val);
             this.saleError = '';
             const visible = this.saleProducts;
             if (!visible.some(p => String(p.id) === String(this.saleProductId))) {
                 this.saleProductId = '';
             }
         },
         selectSaleProduct(id) {
             this.saleProductId = String(id);
             this.saleError = '';
         },
         selectRefundStore(val) {
             this.refundStoreTab = String(val);
             this.refundError = '';
             const visible = this.refundProducts;
             if (!visible.some(p => String(p.id) === String(this.refundProductId))) {
                 this.refundProductId = '';
             }
         },
         selectRefundProduct(id) {
             this.refundProductId = String(id);
             this.refundError = '';
         },
         get saleProducts() {
             if (!this.saleStoreTab) return [];
             const tid = Number(this.saleStoreTab);
             return this.productsList.filter(p => Number(p.store_id) === tid);
         },
         get refundProducts() {
             if (!this.refundStoreTab) return [];
             const tid = Number(this.refundStoreTab);
             return this.productsList.filter(p => Number(p.store_id) === tid);
         },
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
            <form method="POST"
                  action="{{ route('app.sales.store') }}"
                  @submit="if (!saleProductId) { $event.preventDefault(); saleError = saleStoreTab ? 'Pilih menu yang terjual terlebih dahulu.' : 'Pilih toko dulu untuk memunculkan menu.'; }"
                  class="space-y-4">
                @csrf
                <input type="hidden" name="form_scope" value="sale">
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="business_profile_id" :value="saleStoreTab">
                <input type="hidden" name="product_id" :value="saleProductId">
                <input type="hidden" name="platform_code" :value="salePlatformCode">

                <div>
                    <label for="sale-order-number" class="block text-[13px] font-normal text-[#18181B] mb-1.5">Order ID (Opsional)</label>
                    <input id="sale-order-number"
                           type="text"
                           name="order_number"
                           maxlength="60"
                           value="{{ old('form_scope') === 'sale' ? old('order_number') : '' }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">
                </div>

                @if ($storesCount > 0)
                    <div class="space-y-1.5">
                        <label class="block text-[13px] font-normal text-[#18181B]">1. Pilih Toko</label>
                        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Catat Terjual">
                            @foreach ($storesList as $st)
                                <button type="button"
                                        role="tab"
                                        title="{{ $st->business_name_optional }}"
                                        aria-label="{{ $st->business_name_optional }}"
                                        :aria-selected="(saleStoreTab === '{{ $st->id }}').toString()"
                                        @click="selectSaleStore({{ $st->id }})"
                                        :class="saleStoreTab === '{{ $st->id }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                        class="h-9 {{ $st->photoUrl() ? 'px-2' : 'px-3.5' }} rounded-full border text-xs font-normal inline-flex items-center justify-center transition cursor-pointer">
                                    @if ($st->photoUrl())
                                        <img src="{{ $st->photoUrl() }}" alt="{{ $st->business_name_optional }}" class="w-6 h-6 rounded-full object-cover shrink-0">
                                    @else
                                        {{ $st->business_name_optional }}
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-[13px] font-normal text-[#18181B]">2. Pilih Menu</label>
                        <span x-show="saleStoreTab !== ''" class="text-[11px] text-[#71717A]" x-text="saleProducts.length + ' menu'"></span>
                    </div>

                    <div x-show="saleStoreTab === ''" x-cloak class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3.5 py-3 text-xs text-[#71717A]">
                        Pilih toko di atas dulu agar daftar menu dari toko tersebut muncul.
                    </div>

                    <div x-show="saleStoreTab !== '' && saleProducts.length === 0" x-cloak class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3.5 py-3 text-xs text-[#C2410C] flex items-center justify-between gap-2">
                        <span>Toko ini belum memiliki menu aktif.</span>
                        <a href="{{ route('app.products.index') }}" class="underline shrink-0">+ Tambah Menu</a>
                    </div>

                    <div x-show="saleStoreTab !== '' && saleProducts.length > 0"
                         class="grid grid-cols-1 sm:grid-cols-2 gap-2"
                         role="radiogroup"
                         aria-label="Pilih Menu Terjual">
                        <template x-for="prodItem in saleProducts" :key="'sale-tab-' + prodItem.id">
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(String(saleProductId) === String(prodItem.id)).toString()"
                                    @click="selectSaleProduct(prodItem.id)"
                                    :class="String(saleProductId) === String(prodItem.id)
                                        ? 'border-2 border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]'
                                        : 'border border-[#E4E4E7] bg-[#FAFAFA] text-[#18181B] hover:border-[#FED7AA]'"
                                    class="px-3.5 py-2.5 rounded-xl text-left transition cursor-pointer flex items-center justify-between gap-2">
                                <span class="text-xs sm:text-sm font-normal truncate" x-text="prodItem.name"></span>
                                <span class="text-[11px] font-normal tabular-nums shrink-0 opacity-85" x-text="'Rp ' + fmt(prodItem.price)"></span>
                            </button>
                        </template>
                    </div>

                    <p x-show="saleError !== ''" x-cloak class="text-xs text-[#DC2626]" x-text="saleError"></p>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-normal text-[#18181B]">3. Pilih Platform</label>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Pilih Platform Terjual">
                        @foreach ($platformOptions as $opt)
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(salePlatformCode === '{{ $opt['code'] }}').toString()"
                                    @click="salePlatformCode = '{{ $opt['code'] }}'"
                                    :class="salePlatformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FED7AA]'"
                                    class="h-10 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                                <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-4 h-4 object-contain shrink-0">
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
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

    {{-- 2. Menu Direfund (Pilih Toko Dulu lalu Pilih Tab Menu) --}}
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
            <form method="POST"
                  action="{{ route('app.refunds.store') }}"
                  @submit="if (!refundProductId) { $event.preventDefault(); refundError = refundStoreTab ? 'Pilih menu yang direfund terlebih dahulu.' : 'Pilih toko dulu untuk memunculkan menu.'; }"
                  class="space-y-3.5">
                @csrf
                <input type="hidden" name="form_scope" value="refund">
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="business_profile_id" :value="refundStoreTab">
                <input type="hidden" name="product_id" :value="refundProductId">
                <input type="hidden" name="platform_code" :value="refundPlatformCode">

                @if ($storesCount > 0)
                    <div class="space-y-1.5">
                        <label class="block text-xs font-normal text-[#18181B]">1. Pilih Toko</label>
                        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Catat Refund">
                            @foreach ($storesList as $st)
                                <button type="button"
                                        role="tab"
                                        title="{{ $st->business_name_optional }}"
                                        aria-label="{{ $st->business_name_optional }}"
                                        :aria-selected="(refundStoreTab === '{{ $st->id }}').toString()"
                                        @click="selectRefundStore({{ $st->id }})"
                                        :class="refundStoreTab === '{{ $st->id }}' ? 'bg-[#DC2626] text-white border-[#DC2626]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#DC2626]/50'"
                                        class="h-9 {{ $st->photoUrl() ? 'px-2' : 'px-3.5' }} rounded-full border text-xs font-normal inline-flex items-center justify-center transition cursor-pointer">
                                    @if ($st->photoUrl())
                                        <img src="{{ $st->photoUrl() }}" alt="{{ $st->business_name_optional }}" class="w-6 h-6 rounded-full object-cover shrink-0">
                                    @else
                                        {{ $st->business_name_optional }}
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-normal text-[#18181B]">2. Pilih Menu Direfund</label>
                        <span x-show="refundStoreTab !== ''" class="text-[11px] text-[#71717A]" x-text="refundProducts.length + ' menu'"></span>
                    </div>

                    <div x-show="refundStoreTab === ''" x-cloak class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3.5 py-3 text-xs text-[#71717A]">
                        Pilih toko di atas dulu agar daftar menu dari toko tersebut muncul.
                    </div>

                    <div x-show="refundStoreTab !== '' && refundProducts.length === 0" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3.5 py-3 text-xs text-[#DC2626] flex items-center justify-between gap-2">
                        <span>Toko ini belum memiliki menu aktif.</span>
                        <a href="{{ route('app.products.index') }}" class="underline shrink-0">+ Tambah Menu</a>
                    </div>

                    <div x-show="refundStoreTab !== '' && refundProducts.length > 0"
                         class="grid grid-cols-1 sm:grid-cols-2 gap-2"
                         role="radiogroup"
                         aria-label="Pilih Menu Direfund">
                        <template x-for="prodItem in refundProducts" :key="'refund-tab-' + prodItem.id">
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(String(refundProductId) === String(prodItem.id)).toString()"
                                    @click="selectRefundProduct(prodItem.id)"
                                    :class="String(refundProductId) === String(prodItem.id)
                                        ? 'border-2 border-[#DC2626] bg-[#FEF2F2] text-[#DC2626]'
                                        : 'border border-[#E4E4E7] bg-[#FAFAFA] text-[#18181B] hover:border-[#FECACA]'"
                                    class="px-3.5 py-2.5 rounded-xl text-left transition cursor-pointer flex items-center justify-between gap-2">
                                <span class="text-xs sm:text-sm font-normal truncate" x-text="prodItem.name"></span>
                                <span class="text-[11px] font-normal tabular-nums shrink-0 opacity-85" x-text="'Rp ' + fmt(prodItem.price)"></span>
                            </button>
                        </template>
                    </div>

                    <p x-show="refundError !== ''" x-cloak class="text-xs text-[#DC2626]" x-text="refundError"></p>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-xs font-normal text-[#18181B]">3. Pilih Platform</label>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Pilih Platform Refund">
                        @foreach ($platformOptions as $opt)
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(refundPlatformCode === '{{ $opt['code'] }}').toString()"
                                    @click="refundPlatformCode = '{{ $opt['code'] }}'"
                                    :class="refundPlatformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#DC2626] bg-[#FEF2F2] text-[#DC2626]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FECACA]'"
                                    class="h-10 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                                <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-4 h-4 object-contain shrink-0">
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1">Jumlah Porsi</label>
                    <div class="rinciin-input-group flex items-center justify-between h-11 rounded-xl border border-[#E4E4E7] bg-white px-2">
                        <button type="button" @click="refundQty = Math.max(1, refundQty - 1)" class="w-8 h-8 rounded-lg bg-[#F4F4F5] font-normal text-base text-[#18181B] cursor-pointer">-</button>
                        <input type="number" name="qty" x-model.number="refundQty" min="1" required class="w-14 text-center font-normal text-sm tabular-nums outline-none">
                        <button type="button" @click="refundQty = refundQty + 1" class="w-8 h-8 rounded-lg bg-[#FEF2F2] border border-[#FECACA] font-normal text-base text-[#DC2626] cursor-pointer">+</button>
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
                        <input type="text" name="order_number" required value="{{ old('form_scope') === 'refund' ? old('order_number') : '' }}"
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
