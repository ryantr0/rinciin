@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $platformOptions = $platformOptions ?? \App\Models\DailySale::salesPlatformOptions();
    $extractInitialQtys = function (string $scope) use ($products): array {
        $qtys = [];
        if (old('form_scope') !== $scope) {
            return $qtys;
        }
        $oldItems = old('items');
        if (is_array($oldItems)) {
            foreach ($oldItems as $oldItem) {
                $pid = (int) ($oldItem['product_id'] ?? 0);
                $pQty = max(0, (int) ($oldItem['qty'] ?? 0));
                if ($pid > 0 && $pQty > 0) {
                    $qtys[(string) $pid] = ($qtys[(string) $pid] ?? 0) + $pQty;
                }
            }
        } elseif ($oldProductId = old('product_id')) {
            $qtys[(string) ((int) $oldProductId)] = max(1, (int) old('qty', 1));
        }

        return $qtys;
    };

    $inferStoreTab = function (string $scope, array $initialQtys) use ($storesCount, $storesList, $products): string {
        if ($storesCount === 1) {
            return (string) $storesList->first()->id;
        }
        if (old('form_scope') === $scope) {
            if (old('business_profile_id')) {
                return (string) old('business_profile_id');
            }
            if ($initialQtys !== []) {
                $matched = $products->firstWhere('id', (int) array_key_first($initialQtys));
                if ($matched) {
                    return (string) $matched->business_profile_id;
                }
            }
        }

        return '';
    };

    $initialSaleQtys = $extractInitialQtys('sale');
    $initialRefundQtys = $extractInitialQtys('refund');
    $initialSaleStoreTab = $inferStoreTab('sale', $initialSaleQtys);
    $initialRefundStoreTab = $inferStoreTab('refund', $initialRefundQtys);

    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => [
            'id' => (int) $p->id,
            'store_id' => (int) $p->business_profile_id,
            'store_name' => (string) ($p->businessProfile?->business_name_optional ?? ''),
            'name' => $p->name,
            'price' => $p->offline_price_idr,
        ],
    ]);

    $initialRefundDefault = old('form_scope') === 'refund' ? old('manual_refund_idr') : null;
    if ($initialRefundDefault === null && $initialRefundQtys !== []) {
        $initialRefundDefault = (int) collect($initialRefundQtys)->sum(
            fn (int $q, string $id): int => ((int) ($productsMap[(int) $id]['price'] ?? 0)) * $q
        );
    }
@endphp
<div class="space-y-5"
     x-data="{
         products: @js($productsMap),
         productsList: @js($productsMap->values()->all()),
         saleStoreTab: @js($initialSaleStoreTab),
         refundStoreTab: @js($initialRefundStoreTab),
         salePlatformCode: @js(old('form_scope') === 'sale' ? old('platform_code', 'offline') : 'offline'),
         refundPlatformCode: @js(old('form_scope') === 'refund' ? old('platform_code', 'offline') : 'offline'),
         saleQtys: @js((object) $initialSaleQtys),
         refundQtys: @js((object) $initialRefundQtys),
         saleError: '',
         refundError: '',
         selectSaleStore(val) {
             this.saleStoreTab = String(val);
             this.saleError = '';
         },
         selectRefundStore(val) {
             this.refundStoreTab = String(val);
             this.refundError = '';
         },
         qtyFor(mapName, id) {
             return Math.max(0, parseInt(this[mapName]?.[String(id)] ?? 0, 10) || 0);
         },
         toggleItem(mapName, errName, id) {
             const key = String(id);
             const nextQty = this.qtyFor(mapName, key) > 0 ? 0 : 1;
             this[mapName] = { ...this[mapName], [key]: nextQty };
             this[errName] = '';
         },
         setItemQty(mapName, errName, id, nextVal) {
             const key = String(id);
             const safeQty = Math.max(0, Math.min(100000, parseInt(nextVal || 0, 10) || 0));
             this[mapName] = { ...this[mapName], [key]: safeQty };
             this[errName] = '';
         },
         stepItem(mapName, errName, id, delta) {
             this.setItemQty(mapName, errName, id, Math.max(0, this.qtyFor(mapName, id) + delta));
         },
         saleQtyFor(id) { return this.qtyFor('saleQtys', id); },
         toggleSaleProduct(id) { this.toggleItem('saleQtys', 'saleError', id); },
         setSaleProductQty(id, val) { this.setItemQty('saleQtys', 'saleError', id, val); },
         incrementSaleProduct(id) { this.stepItem('saleQtys', 'saleError', id, 1); },
         decrementSaleProduct(id) { this.stepItem('saleQtys', 'saleError', id, -1); },
         refundQtyFor(id) { return this.qtyFor('refundQtys', id); },
         toggleRefundProduct(id) { this.toggleItem('refundQtys', 'refundError', id); },
         setRefundProductQty(id, val) { this.setItemQty('refundQtys', 'refundError', id, val); },
         incrementRefundProduct(id) { this.stepItem('refundQtys', 'refundError', id, 1); },
         decrementRefundProduct(id) { this.stepItem('refundQtys', 'refundError', id, -1); },
         itemsForStore(storeTab, mapName) {
             if (!storeTab) return [];
             const tid = Number(storeTab);
             return this.productsList
                 .filter(p => Number(p.store_id) === tid)
                 .map(p => ({ id: p.id, name: p.name, price: p.price, qty: this.qtyFor(mapName, p.id) }))
                 .filter(item => item.qty > 0);
         },
         get saleProducts() {
             if (!this.saleStoreTab) return [];
             const tid = Number(this.saleStoreTab);
             return this.productsList.filter(p => Number(p.store_id) === tid);
         },
         get selectedSaleItems() {
             return this.itemsForStore(this.saleStoreTab, 'saleQtys');
         },
         get totalSaleQty() {
             return this.selectedSaleItems.reduce((sum, item) => sum + item.qty, 0);
         },
         get estimasiOmzet() {
             return this.selectedSaleItems.reduce((sum, item) => sum + (item.price * item.qty), 0);
         },
         get refundProducts() {
             if (!this.refundStoreTab) return [];
             const tid = Number(this.refundStoreTab);
             return this.productsList.filter(p => Number(p.store_id) === tid);
         },
         get selectedRefundItems() {
             return this.itemsForStore(this.refundStoreTab, 'refundQtys');
         },
         get totalRefundQty() {
             return this.selectedRefundItems.reduce((sum, item) => sum + item.qty, 0);
         },
         get estimasiRefundAuto() {
             return this.selectedRefundItems.reduce((sum, item) => sum + (item.price * item.qty), 0);
         },
         init() {
             const syncRefundNominal = () => {
                 window.dispatchEvent(new CustomEvent('rinciin-set-rupiah', {
                     detail: { name: 'manual_refund_idr', value: this.estimasiRefundAuto }
                 }));
             };
             this.$watch('refundQtys', syncRefundNominal);
             this.$watch('refundStoreTab', syncRefundNominal);
         },
         fmt(n) {
             return parseInt(n || 0, 10).toLocaleString('id-ID');
         }
     }">

    {{-- 1. Tambah Menu Terjual (Bisa Pilih Banyak Menu + Porsi di Samping Tiap Menu) --}}
    <div class="bg-white rounded-2xl border border-[#FED7AA] p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-[#EA580C] text-white text-xs font-normal flex items-center justify-center shrink-0">1</span>
                <h3 class="font-normal text-[15px] text-[#18181B]">Tambah Menu Terjual</h3>
            </div>
            <span class="text-xs text-[#C2410C] shrink-0" x-show="selectedSaleItems.length > 0" x-cloak x-text="selectedSaleItems.length + ' menu · ' + totalSaleQty + ' porsi'"></span>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Menu belum ada" description="Tambahkan atau aktifkan menu di Tab Tambah Menu dulu." ctaLabel="+ Tambah Menu" :ctaHref="route('app.products.index')" />
        @else
            <form method="POST"
                  action="{{ route('app.sales.store') }}"
                  @submit="if (selectedSaleItems.length === 0) { $event.preventDefault(); saleError = saleStoreTab ? 'Pilih minimal 1 menu yang terjual dan atur porsinya.' : 'Pilih toko dulu untuk memunculkan menu.'; }"
                  class="space-y-4">
                @csrf
                <input type="hidden" name="form_scope" value="sale">
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="business_profile_id" :value="saleStoreTab">
                <input type="hidden" name="platform_code" :value="salePlatformCode">
                <template x-for="(item, idx) in selectedSaleItems" :key="'sale-item-' + item.id">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="item.id">
                        <input type="hidden" :name="'items[' + idx + '][qty]'" :value="item.qty">
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="sale-order-number" class="block text-[13px] font-normal text-[#18181B] mb-1.5">Order ID (Opsional)</label>
                        <input id="sale-order-number"
                               type="text"
                               name="order_number"
                               maxlength="60"
                               value="{{ old('form_scope') === 'sale' ? old('order_number') : '' }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">
                    </div>
                    <x-time-input name="sale_time" id="sale-input-time" label="Jam Transaksi" :value="old('form_scope') === 'sale' ? old('sale_time') : null" />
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
                        <label class="block text-[13px] font-normal text-[#18181B]">2. Pilih Menu <span class="text-[#71717A]">(Bisa lebih dari 1)</span></label>
                        <span x-show="saleStoreTab !== ''" class="text-[11px] text-[#71717A]" x-text="selectedSaleItems.length > 0 ? (selectedSaleItems.length + ' dipilih · ' + totalSaleQty + ' porsi') : (saleProducts.length + ' menu')"></span>
                    </div>

                    <div x-show="saleStoreTab === ''" x-cloak class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3.5 py-3 text-xs text-[#71717A]">
                        Pilih toko di atas dulu agar daftar menu dari toko tersebut muncul.
                    </div>

                    <div x-show="saleStoreTab !== '' && saleProducts.length === 0" x-cloak class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3.5 py-3 text-xs text-[#C2410C] flex items-center justify-between gap-2">
                        <span>Toko ini belum memiliki menu aktif.</span>
                        <a href="{{ route('app.products.index') }}" class="underline shrink-0">+ Tambah Menu</a>
                    </div>

                    <div x-show="saleStoreTab !== '' && saleProducts.length > 0"
                         class="space-y-2"
                         role="group"
                         aria-label="Pilih Menu Terjual">
                        <template x-for="prodItem in saleProducts" :key="'sale-tab-' + prodItem.id">
                            <div @click="toggleSaleProduct(prodItem.id)"
                                 :class="saleQtyFor(prodItem.id) > 0
                                     ? 'border-2 border-[#EA580C] bg-[#FFF7ED]'
                                     : 'border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA]'"
                                 class="px-3 py-2.5 rounded-xl transition cursor-pointer flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <span class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition"
                                          :class="saleQtyFor(prodItem.id) > 0 ? 'bg-[#EA580C] border-[#EA580C] text-white' : 'bg-white border-[#D4D4D8] text-transparent'">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs sm:text-sm font-normal text-[#18181B] truncate" x-text="prodItem.name"></div>
                                        <div class="text-[11px] font-normal tabular-nums text-[#71717A]" x-text="'Rp ' + fmt(prodItem.price) + ' / porsi'"></div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0" @click.stop>
                                    <button type="button"
                                            @click="decrementSaleProduct(prodItem.id)"
                                            aria-label="Kurangi porsi"
                                            class="w-7 h-7 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#EA580C] font-normal text-sm text-[#18181B] flex items-center justify-center cursor-pointer transition">-</button>
                                    <input type="number"
                                           min="0"
                                           max="100000"
                                           aria-label="Jumlah porsi menu"
                                           :value="saleQtyFor(prodItem.id)"
                                           @input="setSaleProductQty(prodItem.id, $event.target.value)"
                                           :class="saleQtyFor(prodItem.id) > 0 ? 'text-[#C2410C]' : 'text-[#71717A]'"
                                           class="w-10 h-7 text-center font-normal text-xs sm:text-sm tabular-nums bg-white border border-[#E4E4E7] rounded-lg outline-none focus:border-[#EA580C]">
                                    <button type="button"
                                            @click="incrementSaleProduct(prodItem.id)"
                                            aria-label="Tambah porsi"
                                            class="w-7 h-7 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] hover:bg-[#FFEDD5] font-normal text-sm text-[#C2410C] flex items-center justify-center cursor-pointer transition">+</button>
                                </div>
                            </div>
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
                                <span class="rinciin-logo-plate w-5 h-5 rounded bg-white border border-[#E4E4E7] flex items-center justify-center shrink-0">
                                    <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-3.5 h-3.5 object-contain">
                                </span>
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="h-11 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-between gap-2">
                    <span class="text-xs sm:text-[13px] font-normal text-[#18181B]">
                        Estimasi Omzet <span class="text-[11px] text-[#71717A]" x-show="totalSaleQty > 0" x-cloak x-text="'(' + selectedSaleItems.length + ' menu · ' + totalSaleQty + ' porsi)'"></span>
                    </span>
                    <span class="font-normal text-sm sm:text-[15px] text-[#C2410C] tabular-nums">
                        Rp <span x-text="fmt(estimasiOmzet)"></span>
                    </span>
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

    {{-- 2. Menu Direfund (Bisa Pilih Banyak Menu + Porsi di Samping Tiap Menu) --}}
    <div class="bg-white rounded-2xl border border-[#FECACA] p-4 sm:p-5 space-y-4">
        <div class="flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span class="w-6 h-6 rounded-full bg-[#DC2626] text-white text-xs font-normal flex items-center justify-center shrink-0">2</span>
                <h3 class="font-normal text-[15px] text-[#18181B]">Menu Direfund</h3>
            </div>
            <span class="text-xs text-[#DC2626] shrink-0" x-show="selectedRefundItems.length > 0" x-cloak x-text="selectedRefundItems.length + ' menu · ' + totalRefundQty + ' porsi'"></span>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] shrink-0" x-show="selectedRefundItems.length === 0">Otomatis dari Menu</span>
        </div>

        @if ($products->isEmpty())
            <x-empty-state title="Menu belum ada" description="Tambahkan menu terlebih dahulu agar bisa memilih menu untuk catatan refund." ctaLabel="+ Tambah Menu" :ctaHref="route('app.products.index')" />
        @else
            <form method="POST"
                  action="{{ route('app.refunds.store') }}"
                  @submit="if (selectedRefundItems.length === 0) { $event.preventDefault(); refundError = refundStoreTab ? 'Pilih minimal 1 menu yang direfund dan atur porsinya.' : 'Pilih toko dulu untuk memunculkan menu.'; }"
                  class="space-y-4">
                @csrf
                <input type="hidden" name="form_scope" value="refund">
                <input type="hidden" name="sale_date" value="{{ $date->toDateString() }}">
                <input type="hidden" name="business_profile_id" :value="refundStoreTab">
                <input type="hidden" name="platform_code" :value="refundPlatformCode">
                <template x-for="(item, idx) in selectedRefundItems" :key="'refund-item-' + item.id">
                    <div>
                        <input type="hidden" :name="'items[' + idx + '][product_id]'" :value="item.id">
                        <input type="hidden" :name="'items[' + idx + '][qty]'" :value="item.qty">
                    </div>
                </template>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label for="refund-order-number" class="block text-[13px] font-normal text-[#18181B] mb-1.5">Nomor Order</label>
                        <input id="refund-order-number"
                               type="text"
                               name="order_number"
                               required
                               maxlength="60"
                               value="{{ old('form_scope') === 'refund' ? old('order_number') : '' }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#DC2626] outline-none">
                    </div>
                    <div>
                        <label for="refund-customer-name" class="block text-[13px] font-normal text-[#18181B] mb-1.5">Nama Customer</label>
                        <input id="refund-customer-name"
                               type="text"
                               name="customer_name"
                               required
                               maxlength="100"
                               value="{{ old('customer_name') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#DC2626] outline-none">
                    </div>
                    <x-time-input name="sale_time" id="refund-input-time" label="Jam Refund" :value="old('form_scope') === 'refund' ? old('sale_time') : null" />
                </div>

                @if ($storesCount > 0)
                    <div class="space-y-1.5">
                        <label class="block text-[13px] font-normal text-[#18181B]">1. Pilih Toko</label>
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
                        <label class="block text-[13px] font-normal text-[#18181B]">2. Pilih Menu Direfund <span class="text-[#71717A]">(Bisa lebih dari 1)</span></label>
                        <span x-show="refundStoreTab !== ''" class="text-[11px] text-[#71717A]" x-text="selectedRefundItems.length > 0 ? (selectedRefundItems.length + ' dipilih · ' + totalRefundQty + ' porsi') : (refundProducts.length + ' menu')"></span>
                    </div>

                    <div x-show="refundStoreTab === ''" x-cloak class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3.5 py-3 text-xs text-[#71717A]">
                        Pilih toko di atas dulu agar daftar menu dari toko tersebut muncul.
                    </div>

                    <div x-show="refundStoreTab !== '' && refundProducts.length === 0" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3.5 py-3 text-xs text-[#DC2626] flex items-center justify-between gap-2">
                        <span>Toko ini belum memiliki menu aktif.</span>
                        <a href="{{ route('app.products.index') }}" class="underline shrink-0">+ Tambah Menu</a>
                    </div>

                    <div x-show="refundStoreTab !== '' && refundProducts.length > 0"
                         class="space-y-2"
                         role="group"
                         aria-label="Pilih Menu Direfund">
                        <template x-for="prodItem in refundProducts" :key="'refund-tab-' + prodItem.id">
                            <div @click="toggleRefundProduct(prodItem.id)"
                                 :class="refundQtyFor(prodItem.id) > 0
                                     ? 'border-2 border-[#DC2626] bg-[#FEF2F2]'
                                     : 'border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FECACA]'"
                                 class="px-3 py-2.5 rounded-xl transition cursor-pointer flex items-center justify-between gap-2.5">
                                <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                    <span class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition"
                                          :class="refundQtyFor(prodItem.id) > 0 ? 'bg-[#DC2626] border-[#DC2626] text-white' : 'bg-white border-[#D4D4D8] text-transparent'">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs sm:text-sm font-normal text-[#18181B] truncate" x-text="prodItem.name"></div>
                                        <div class="text-[11px] font-normal tabular-nums text-[#71717A]" x-text="'Rp ' + fmt(prodItem.price) + ' / porsi'"></div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1 shrink-0" @click.stop>
                                    <button type="button"
                                            @click="decrementRefundProduct(prodItem.id)"
                                            aria-label="Kurangi porsi refund"
                                            class="w-7 h-7 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#DC2626] font-normal text-sm text-[#18181B] flex items-center justify-center cursor-pointer transition">-</button>
                                    <input type="number"
                                           min="0"
                                           max="1000"
                                           aria-label="Jumlah porsi refund"
                                           :value="refundQtyFor(prodItem.id)"
                                           @input="setRefundProductQty(prodItem.id, $event.target.value)"
                                           :class="refundQtyFor(prodItem.id) > 0 ? 'text-[#DC2626]' : 'text-[#71717A]'"
                                           class="w-10 h-7 text-center font-normal text-xs sm:text-sm tabular-nums bg-white border border-[#E4E4E7] rounded-lg outline-none focus:border-[#DC2626]">
                                    <button type="button"
                                            @click="incrementRefundProduct(prodItem.id)"
                                            aria-label="Tambah porsi refund"
                                            class="w-7 h-7 rounded-lg bg-[#FEF2F2] border border-[#FECACA] hover:bg-[#FEE2E2] font-normal text-sm text-[#DC2626] flex items-center justify-center cursor-pointer transition">+</button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p x-show="refundError !== ''" x-cloak class="text-xs text-[#DC2626]" x-text="refundError"></p>
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-normal text-[#18181B]">3. Pilih Platform</label>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Pilih Platform Refund">
                        @foreach ($platformOptions as $opt)
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(refundPlatformCode === '{{ $opt['code'] }}').toString()"
                                    @click="refundPlatformCode = '{{ $opt['code'] }}'"
                                    :class="refundPlatformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#DC2626] bg-[#FEF2F2] text-[#DC2626]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FECACA]'"
                                    class="h-10 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                                <span class="rinciin-logo-plate w-5 h-5 rounded bg-white border border-[#E4E4E7] flex items-center justify-center shrink-0">
                                    <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-3.5 h-3.5 object-contain">
                                </span>
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label class="block text-[13px] font-normal text-[#18181B]">Nominal Refund (Otomatis / Bisa Disesuaikan)</label>
                        <span class="text-[11px] text-[#71717A] shrink-0" x-show="selectedRefundItems.length > 0" x-cloak x-text="selectedRefundItems.length + ' menu · ' + totalRefundQty + ' porsi'"></span>
                    </div>
                    <x-rupiah-input name="manual_refund_idr" :value="(int) ($initialRefundDefault ?? 0)" accent="red" required />
                </div>

                <button type="submit" class="w-full h-11 rounded-xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] text-[#DC2626] font-normal text-sm transition cursor-pointer">
                    + Simpan Produk Direfund
                </button>
            </form>
        @endif
    </div>
</div>
