@php
    $storesCount = ($stores ?? collect())->count();
    $initialSelectedProduct = old('product_id');
    if (! $initialSelectedProduct && $latestCalculation && $products->contains('id', $latestCalculation->product_id)) {
        $initialSelectedProduct = $latestCalculation->product_id;
    }

    $productsCatalog = $products->map(fn ($p) => [
        'id' => (int) $p->id,
        'store_id' => (int) $p->business_profile_id,
        'store_name' => (string) ($p->businessProfile?->business_name_optional ?? ''),
        'name' => (string) $p->name,
        'label' => ($storesCount > 1 && $p->businessProfile?->business_name_optional)
            ? ($p->name.' · '.$p->businessProfile->business_name_optional)
            : $p->name,
    ])->values()->all();

    $initialPlatformCode = old('platform_code', $latestCalculation?->platform?->code ?? $platforms->first()?->code);
    $premiumId = $campaigns->firstWhere('code', 'voucher_premium')?->id;

    $campaignMeta = $campaigns->map(fn ($camp) => [
        'id' => (int) $camp->id,
        'code' => $camp->code,
        'platform' => $camp->platform?->code,
        'campaign_group' => $camp->campaign_group ?? 'co_funding',
        'exclusive_group' => $camp->exclusive_group,
        'is_mandatory' => (bool) $camp->is_mandatory,
    ])->values()->all();

    if (is_array(old('campaign_ids'))) {
        $initialOptionalCampaignIds = collect(old('campaign_ids'))
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    } elseif ($latestCalculation) {
        $initialOptionalCampaignIds = $latestCalculation->calculationCampaigns
            ->filter(fn ($row) => $row->campaign && ! $row->campaign->is_mandatory)
            ->pluck('campaign_id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    } else {
        $initialOptionalCampaignIds = ($premiumId && $initialPlatformCode === 'shopeefood') ? [(int) $premiumId] : [];
    }

    $initialShowMorePromos = $campaigns
        ->whereIn('id', $initialOptionalCampaignIds)
        ->contains(fn ($camp) => ! $camp->is_mandatory && in_array($camp->campaign_group, ['ads', 'other'], true));

    if (is_array(old('custom_promos'))) {
        $initialCustomPromos = collect(old('custom_promos'))
            ->map(fn ($row) => [
                'name' => trim((string) ($row['name'] ?? '')),
                'percent' => max(1, min(100, (int) ($row['percent'] ?? 10))),
            ])
            ->filter(fn ($row) => $row['name'] !== '')
            ->values()
            ->all();
    } elseif ($latestCalculation) {
        $initialCustomPromos = $latestCalculation->calculationCampaigns
            ->where('is_custom', true)
            ->map(fn ($row) => [
                'name' => (string) $row->label_snapshot,
                'percent' => max(1, min(100, (int) ($row->custom_rate_percent ?? 10))),
            ])
            ->values()
            ->all();
    } else {
        $initialCustomPromos = [];
    }
@endphp
<x-layouts.app title="Hitung Cepat Harga Jual"
               activeMenu="calculator"
               headerTitle="Hitung Cepat Harga Jual"
               :backUrl="(request()->filled('calc_id') && $latestCalculation) ? route('app.calculator.index') : null"
               :headerBadge="$latestCalculation ? 'Menu: '.$latestCalculation->product_name_snapshot : null">
    <div x-data="{
            selectedProduct: '{{ $initialSelectedProduct ?? '' }}',
            selectedFormStore: 'all',
            selectedHistoryStore: 'all',
            allProducts: @js($productsCatalog),
            selectedPlatform: '{{ $initialPlatformCode }}',
            productPrices: @js($products->pluck('offline_price_idr', 'id')),
            campaignMeta: @js($campaignMeta),
            selectedCampaignIds: @js($initialOptionalCampaignIds),
            customPromos: @js($initialCustomPromos),
            showMorePromos: @js($initialShowMorePromos),
            showFormOnMobile: {{ $latestCalculation ? 'false' : 'true' }},
            addCustomPromo() {
                if (this.customPromos.length >= 5) return;
                this.customPromos.push({ name: '', percent: 10 });
            },
            removeCustomPromo(idx) {
                this.customPromos.splice(idx, 1);
            },
            stepCustomPercent(idx, delta) {
                const item = this.customPromos[idx];
                if (!item) return;
                const current = parseInt(item.percent, 10) || 1;
                item.percent = Math.min(100, Math.max(1, current + delta));
            },
            normalizeCustomPercent(idx) {
                const item = this.customPromos[idx];
                if (!item) return;
                const parsed = parseInt(item.percent, 10);
                item.percent = isNaN(parsed) ? 1 : Math.min(100, Math.max(1, parsed));
            },
            selectFormStore(val) {
                this.selectedFormStore = String(val);
                if (this.selectedProduct && !this.filteredFormProducts.some(p => String(p.id) === String(this.selectedProduct))) {
                    this.selectedProduct = '';
                }
            },
            get filteredFormProducts() {
                if (this.selectedFormStore === 'all') return this.allProducts;
                const tid = Number(this.selectedFormStore);
                return this.allProducts.filter(p => Number(p.store_id) === tid);
            },
            init() {
                this.$watch('selectedPlatform', (plat) => {
                    this.prunePlatformCampaigns(plat);
                    this.enforceExclusiveGroups();
                    this.showMorePromos = this.extendedSelectedCount > 0;
                });
                this.prunePlatformCampaigns(this.selectedPlatform);
                this.enforceExclusiveGroups();
            },
            isCampaignForPlatform(campPlatform) {
                return !campPlatform || campPlatform === this.selectedPlatform;
            },
            isCampaignGroupForPlatform(campPlatform, groupName) {
                return this.isCampaignForPlatform(campPlatform) && this.campaignMeta.some(c =>
                    !c.is_mandatory && c.campaign_group === groupName && this.isCampaignForPlatform(c.platform)
                );
            },
            hasExtendedCampaignsForPlatform() {
                return this.campaignMeta.some(c =>
                    !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform)
                );
            },
            get extendedSelectedCount() {
                const extIds = new Set(
                    this.campaignMeta
                        .filter(c => !c.is_mandatory && (c.campaign_group === 'ads' || c.campaign_group === 'other') && this.isCampaignForPlatform(c.platform))
                        .map(c => c.id)
                );
                return this.selectedCampaignIds.filter(id => extIds.has(id)).length;
            },
            prunePlatformCampaigns(plat = this.selectedPlatform) {
                const allowed = new Set(
                    this.campaignMeta
                        .filter(c => !c.is_mandatory && (!c.platform || c.platform === plat))
                        .map(c => c.id)
                );
                this.selectedCampaignIds = this.selectedCampaignIds.filter(id => allowed.has(id));
            },
            get visibleSelectedCampaignIds() {
                const allowed = new Set(
                    this.campaignMeta
                        .filter(c => !c.is_mandatory && this.isCampaignForPlatform(c.platform))
                        .map(c => c.id)
                );
                return this.selectedCampaignIds.filter(id => allowed.has(id));
            },
            enforceExclusiveGroups() {
                const seenGroups = new Set();
                const cleaned = [];
                for (const id of this.selectedCampaignIds) {
                    const meta = this.campaignMeta.find(c => c.id === id);
                    if (meta && meta.exclusive_group) {
                        if (seenGroups.has(meta.exclusive_group)) continue;
                        seenGroups.add(meta.exclusive_group);
                    }
                    cleaned.push(id);
                }
                this.selectedCampaignIds = cleaned;
            },
            isCampaignSelected(id) {
                return this.selectedCampaignIds.includes(id);
            },
            toggleCampaign(id) {
                if (this.isCampaignSelected(id)) {
                    this.selectedCampaignIds = this.selectedCampaignIds.filter(cid => cid !== id);
                    return;
                }
                const meta = this.campaignMeta.find(c => c.id === id);
                let next = [...this.selectedCampaignIds];
                if (meta && meta.exclusive_group) {
                    const siblingIds = this.campaignMeta
                        .filter(c => c.exclusive_group === meta.exclusive_group)
                        .map(c => c.id);
                    next = next.filter(cid => !siblingIds.includes(cid));
                }
                next.push(id);
                this.selectedCampaignIds = next;
            },
            get selectedOfflinePrice() {
                if (!this.selectedProduct || !(this.selectedProduct in this.productPrices)) return '';
                const raw = this.productPrices[this.selectedProduct] ?? 0;
                return 'Rp ' + Number(raw).toLocaleString('id-ID');
            }
         }"
         class="space-y-5">

        {{-- Top Hero Orange Summary (when result exists) --}}
        @if ($latestCalculation)
            <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white grid grid-cols-1 sm:grid-cols-3 gap-3 items-center shadow-xs">
                <div>
                    <div class="text-[11px] uppercase opacity-80">Menu Dipilih</div>
                    <div class="font-medium text-sm sm:text-base truncate">{{ $latestCalculation->product_name_snapshot }}</div>
                </div>
                <div>
                    <div class="text-[11px] uppercase opacity-80">Platform Dipilih</div>
                    <div class="font-medium text-sm sm:text-base">{{ $latestCalculation->platform?->name }}</div>
                </div>
                <div class="sm:text-right flex sm:block items-center justify-between">
                    <div class="text-[11px] uppercase opacity-80">Estimasi Harga Jual</div>
                    <div class="font-medium text-lg sm:text-xl tabular-nums">@rupiah($latestCalculation->recommended_price_idr)</div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Form Hitung Cepat (M05 / D01) --}}
            <div class="lg:col-span-5 bg-white rounded-2xl border border-[#FED7AA] p-4 sm:p-5 space-y-4"
                 :class="{ 'hidden lg:block': !showFormOnMobile }">
                <div class="flex items-center justify-between">
                    <h2 class="font-medium text-[15px] text-[#18181B]">Atur Pilihan Hitung</h2>
                    @if (!$isPro)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-[#FFF7ED] text-[#C2410C]">Sisa {{ $remainingQuota }}x gratis</span>
                    @endif
                </div>

                @if ($products->isEmpty())
                    <x-empty-state
                        title="Belum ada menu aktif tersimpan"
                        description="Tambahkan atau aktifkan minimal 1 menu warung beserta Harga Offline sebelum menghitung harga jual di aplikasi."
                        ctaLabel="+ Tambah Menu Pertama"
                        :ctaHref="route('app.products.index')" />
                @else
                    <form method="POST" action="{{ route('app.calculator.calculate') }}" class="space-y-4">
                        @csrf
                        <div class="space-y-3">
                            @if ($storesCount > 0)
                                <div class="space-y-1.5">
                                    <label class="block text-[13px] font-medium text-[#18181B]">Pilih Toko</label>
                                    <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Hitung Cepat">
                                        <button type="button"
                                                role="tab"
                                                @click="selectFormStore('all')"
                                                :aria-selected="(selectedFormStore === 'all').toString()"
                                                :class="selectedFormStore === 'all' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                                class="h-9 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                                            Semua Toko
                                        </button>
                                        @foreach ($stores as $st)
                                            <button type="button"
                                                    role="tab"
                                                    @click="selectFormStore({{ $st->id }})"
                                                    :aria-selected="(selectedFormStore === '{{ $st->id }}').toString()"
                                                    :class="selectedFormStore === '{{ $st->id }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                                    class="h-9 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                                                {{ $st->business_name_optional }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            <div>
                                <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Pilih Menu</label>
                                @if ($storesCount > 1)
                                    <select name="product_id" x-model="selectedProduct" required class="w-full h-11 px-3.5 rounded-xl border border-[#EA580C] bg-white text-sm font-normal text-[#18181B] outline-none">
                                        <option value="">-- Pilih menu --</option>
                                        <template x-for="prodItem in filteredFormProducts" :key="'calc-opt-' + prodItem.id">
                                            <option :value="String(prodItem.id)"
                                                    :selected="String(prodItem.id) === String(selectedProduct)"
                                                    x-text="selectedFormStore === 'all' ? prodItem.label : prodItem.name"></option>
                                        </template>
                                    </select>
                                @else
                                    <select name="product_id" x-model="selectedProduct" required class="w-full h-11 px-3.5 rounded-xl border border-[#EA580C] bg-white text-sm font-normal text-[#18181B] outline-none">
                                        <option value="">-- Pilih menu --</option>
                                        @foreach ($products as $prod)
                                            <option value="{{ $prod->id }}">{{ $prod->name }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </div>

                            <div x-show="Boolean(selectedProduct)" x-cloak x-transition>
                                <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Harga Menu</label>
                                <div class="h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] flex items-center text-sm font-medium tabular-nums text-[#18181B]">
                                    <span class="truncate" x-text="selectedOfflinePrice"></span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-[13px] font-medium text-[#18181B]">Pilih 1 Platform</label>
                                <span class="text-[11px] text-[#71717A] px-2 py-0.5 rounded-full bg-[#F4F4F5]">Pilih dari sini</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach ($platforms as $pl)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="platform_code" value="{{ $pl->code }}" x-model="selectedPlatform" class="sr-only">
                                        <div :class="selectedPlatform === '{{ $pl->code }}' ? 'border-2 border-[#EA580C] bg-[#FFF7ED]' : 'border border-[#E4E4E7] bg-white hover:border-[#FED7AA]'"
                                             class="h-11 px-3 rounded-xl flex items-center justify-between gap-2 transition">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-5 h-5 object-contain shrink-0">
                                                <span class="text-[13px] font-medium text-[#18181B] truncate">{{ $pl->name }}</span>
                                            </span>
                                            <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                                  :class="selectedPlatform === '{{ $pl->code }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'">
                                                <span x-show="selectedPlatform === '{{ $pl->code }}'" class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                                            </span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <label class="text-[13px] font-medium text-[#18181B]">Campaign / Voucher / Promo</label>
                                <span x-show="selectedPlatform === 'shopeefood' || selectedPlatform === 'gofood'"
                                      x-cloak
                                      class="text-[11px] text-[#C2410C] bg-[#FFF7ED] border border-[#FED7AA] px-2 py-0.5 rounded-full"
                                      x-text="selectedPlatform === 'gofood' ? 'Promo Maksimal pilih 1' : 'Subsidi Eksklusif pilih 1'"></span>
                            </div>
                            <template x-for="cid in visibleSelectedCampaignIds" :key="'camp-hidden-' + cid">
                                <input type="hidden" name="campaign_ids[]" :value="cid">
                            </template>

                            {{-- Grup Utama: Potongan Wajib & Co-Funding --}}
                            <div class="space-y-1.5">
                                @foreach ($campaigns->filter(fn ($c) => $c->is_mandatory || $c->campaign_group === 'co_funding') as $camp)
                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                    <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                           x-cloak
                                           class="flex items-center justify-between gap-2 px-3 py-2 min-h-[44px] rounded-xl border cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F4F4F5] border-[#E4E4E7]' : 'bg-white border-[#E4E4E7] hover:border-[#EA580C]' }}">
                                        <span class="flex items-start gap-2.5 min-w-0">
                                            @if ($camp->is_mandatory)
                                                <input type="hidden"
                                                       name="campaign_ids[]"
                                                       value="{{ $camp->id }}"
                                                       :disabled="!isCampaignForPlatform('{{ $campPlatformCode }}')">
                                                <input type="checkbox" checked disabled class="mt-0.5 w-4 h-4 rounded text-[#EA580C] shrink-0">
                                            @else
                                                <input type="checkbox"
                                                       :checked="isCampaignSelected({{ $camp->id }})"
                                                       @change="toggleCampaign({{ $camp->id }})"
                                                       class="mt-0.5 w-4 h-4 rounded border-[#D4D4D8] text-[#EA580C] focus:ring-[#EA580C] shrink-0">
                                            @endif
                                            <span class="min-w-0">
                                                <span class="block text-[13px] font-normal text-[#18181B]">{{ $camp->label }}</span>
                                                @if ($camp->description)
                                                    <span class="block text-[11px] font-normal text-[#71717A] leading-snug">{{ $camp->description }}</span>
                                                @endif
                                            </span>
                                        </span>
                                        @if ($camp->is_mandatory)
                                            <span class="px-2 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px] font-medium shrink-0">Wajib</span>
                                        @elseif ($camp->exclusive_group)
                                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] text-[10px] font-normal shrink-0">Pilih 1</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>

                            {{-- Grup Tambahan: Iklan & Layanan Lainnya --}}
                            <div x-show="hasExtendedCampaignsForPlatform()" x-cloak class="mt-2.5 space-y-2">
                                <button type="button"
                                        @click="showMorePromos = !showMorePromos"
                                        class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA] flex items-center justify-between text-xs font-medium text-[#18181B] cursor-pointer transition">
                                    <span class="flex items-center gap-2 min-w-0">
                                        <span class="truncate">Iklan &amp; Layanan Lainnya</span>
                                        <span x-show="extendedSelectedCount > 0"
                                              class="px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] text-[10px] font-normal shrink-0"
                                              x-text="extendedSelectedCount + ' dipilih'"></span>
                                    </span>
                                    <span class="text-[#71717A] text-sm shrink-0" x-text="showMorePromos ? '−' : '+'"></span>
                                </button>

                                <div x-show="showMorePromos" x-cloak x-transition class="space-y-3 pt-1">
                                    @foreach (['ads' => 'Iklan & Biaya Promosi', 'other' => 'Layanan Lainnya'] as $groupKey => $groupTitle)
                                        @php $groupItems = $campaigns->filter(fn ($c) => ! $c->is_mandatory && $c->campaign_group === $groupKey); @endphp
                                        @if ($groupItems->isNotEmpty())
                                            <div x-show="campaignMeta.some(c => !c.is_mandatory && c.campaign_group === '{{ $groupKey }}' && isCampaignForPlatform(c.platform))"
                                                 class="space-y-1.5">
                                                <div class="text-[11px] font-medium text-[#71717A] px-1">{{ $groupTitle }}</div>
                                                @foreach ($groupItems as $camp)
                                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                                    <label x-show="isCampaignForPlatform('{{ $campPlatformCode }}')"
                                                           x-cloak
                                                           class="flex items-center justify-between gap-2 px-3 py-2 min-h-[44px] rounded-xl border bg-white border-[#E4E4E7] hover:border-[#EA580C] cursor-pointer">
                                                        <span class="flex items-start gap-2.5 min-w-0">
                                                            <input type="checkbox"
                                                                   :checked="isCampaignSelected({{ $camp->id }})"
                                                                   @change="toggleCampaign({{ $camp->id }})"
                                                                   class="mt-0.5 w-4 h-4 rounded border-[#D4D4D8] text-[#EA580C] focus:ring-[#EA580C] shrink-0">
                                                            <span class="min-w-0">
                                                                <span class="block text-[13px] font-normal text-[#18181B]">{{ $camp->label }}</span>
                                                                @if ($camp->description)
                                                                    <span class="block text-[11px] font-normal text-[#71717A] leading-snug">{{ $camp->description }}</span>
                                                                @endif
                                                            </span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            {{-- Input Promo / Voucher Manual Sendiri (Slider 1-100 + Kontrol Angka Kanan) --}}
                            <div class="mt-3 pt-3 border-t border-[#E4E4E7] space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-[#18181B]">Promo / Voucher Sendiri (Opsional)</span>
                                    <button type="button"
                                            @click="addCustomPromo()"
                                            :disabled="customPromos.length >= 5"
                                            :class="customPromos.length >= 5 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#FFEDD5] cursor-pointer'"
                                            class="h-8 px-3 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-normal text-[#C2410C] transition">
                                        + Tambah Promo
                                    </button>
                                </div>

                                <template x-if="customPromos.length === 0">
                                    <p class="text-[11px] text-[#71717A] leading-snug">
                                        Ikut promo atau voucher khusus yang belum ada di daftar? Tambahkan nama dan potongan promonya sendiri.
                                    </p>
                                </template>

                                <div class="space-y-2.5">
                                    <template x-for="(cp, cIdx) in customPromos" :key="'custom-promo-' + cIdx">
                                        <div class="rounded-xl border border-[#FED7AA] bg-[#FFF7ED] p-3 space-y-2.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <label :for="'custom_promo_name_' + cIdx" class="text-[11px] font-normal text-[#52525B]">Nama Campaign / Voucher / Promo</label>
                                                <button type="button"
                                                        @click="removeCustomPromo(cIdx)"
                                                        class="text-[11px] text-[#DC2626] hover:underline cursor-pointer">
                                                    Hapus
                                                </button>
                                            </div>
                                            <input type="text"
                                                   :id="'custom_promo_name_' + cIdx"
                                                   :name="'custom_promos[' + cIdx + '][name]'"
                                                   x-model="cp.name"
                                                   maxlength="120"
                                                   class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] focus:border-[#EA580C] text-xs sm:text-sm font-normal text-[#18181B] outline-none">

                                            <div class="space-y-1.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <label :for="'custom_promo_percent_' + cIdx" class="block text-[11px] font-normal text-[#52525B]">
                                                        Persentase Potongan Promo (1% - 100%)
                                                    </label>
                                                    <span class="px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[11px] font-normal text-[#C2410C] tabular-nums"
                                                          x-text="(cp.percent || 1) + '%'"></span>
                                                </div>
                                                <div class="flex items-center gap-2.5">
                                                    <div class="flex-1 min-w-0 space-y-0.5">
                                                        <input type="range"
                                                               min="1"
                                                               max="100"
                                                               step="1"
                                                               x-model.number="cp.percent"
                                                               aria-label="Geser persentase potongan promo"
                                                               class="w-full accent-[#EA580C] cursor-pointer">
                                                        <div class="flex items-center justify-between text-[10px] text-[#71717A] tabular-nums">
                                                            <span>1%</span>
                                                            <span>50%</span>
                                                            <span>100%</span>
                                                        </div>
                                                    </div>
                                                    <div class="inline-flex items-center h-9 rounded-xl border border-[#E4E4E7] bg-white overflow-hidden shrink-0">
                                                        <button type="button"
                                                                @click="stepCustomPercent(cIdx, -1)"
                                                                aria-label="Kurangi persentase"
                                                                class="w-8 h-full flex items-center justify-center text-sm text-[#52525B] hover:bg-[#FAFAFA] cursor-pointer">−</button>
                                                        <div class="inline-flex items-center h-full border-x border-[#E4E4E7] px-1.5">
                                                            <input type="number"
                                                                   :id="'custom_promo_percent_' + cIdx"
                                                                   :name="'custom_promos[' + cIdx + '][percent]'"
                                                                   x-model.number="cp.percent"
                                                                   @blur="normalizeCustomPercent(cIdx)"
                                                                   min="1"
                                                                   max="100"
                                                                   step="1"
                                                                   class="w-10 h-full text-center text-xs sm:text-sm font-normal tabular-nums text-[#18181B] outline-none">
                                                            <span class="text-xs font-normal text-[#71717A] select-none">%</span>
                                                        </div>
                                                        <button type="button"
                                                                @click="stepCustomPercent(cIdx, 1)"
                                                                aria-label="Tambah persentase"
                                                                class="w-8 h-full flex items-center justify-center text-sm text-[#52525B] hover:bg-[#FAFAFA] cursor-pointer">+</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer shadow-xs">
                            Buatkan Estimasi Harga Jual
                        </button>

                        @if ($recentCalculations->isNotEmpty())
                            <a href="#riwayat-hitungan"
                               class="lg:hidden w-full h-10 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs font-normal flex items-center justify-center gap-1.5">
                                <span>Lihat Riwayat Hitungan ({{ $recentCalculations->count() }})</span>
                                <span>↓</span>
                            </a>
                        @endif

                        @if (!$isPro)
                            <div class="text-center text-xs font-medium text-[#71717A]">
                                Sisa {{ $remainingQuota }}x hitung gratis sebelum paket Pro
                            </div>
                        @endif
                    </form>
                @endif
            </div>

            {{-- Right Column: Result View + Riwayat Hitungan (Selalu tampil di Mobile & Desktop) --}}
            <div class="lg:col-span-7 space-y-5">
                <div :class="{ 'hidden lg:block': showFormOnMobile && {{ $latestCalculation ? 'false' : 'true' }} }">
                @if ($latestCalculation)
                    <div class="bg-white rounded-2xl border {{ $latestCalculation->is_loss_alert ? 'border-[#FECACA]' : 'border-[#FED7AA]' }} p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                @if ($latestCalculation->product?->photoUrl())
                                    <img src="{{ $latestCalculation->product->photoUrl() }}" alt="{{ $latestCalculation->product_name_snapshot }}" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                                @else
                                    <span class="rinciin-logo-plate w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                                        <img src="{{ $latestCalculation->platform?->logoPath() }}" alt="{{ $latestCalculation->platform?->name }}" class="w-full h-full object-contain">
                                    </span>
                                @endif
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-medium text-[15px] text-[#18181B]">{{ $latestCalculation->platform?->name }}</span>
                                        @if ($latestCalculation->businessProfile?->business_name_optional)
                                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] font-normal text-[#C2410C]">{{ $latestCalculation->businessProfile->business_name_optional }}</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#71717A]">{{ $latestCalculation->product_name_snapshot }}</div>
                                </div>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-medium {{ $latestCalculation->is_loss_alert ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' }}">
                                {{ $latestCalculation->is_loss_alert ? 'Alarm Boncos' : 'Aman Untung' }}
                            </span>
                        </div>

                        @if ($latestCalculation->hpp_snapshot_idr === 0)
                            <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C]">
                                Modal HPP menu ini masih Rp 0. Lengkapi bahan dan kemasan di Menu Rincian HPP agar untung bersih akurat.
                            </div>
                        @endif

                        <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-4 grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                            <div>
                                <div class="text-xs text-[#C2410C]">Estimasi Harga Jual</div>
                                <div class="text-xl sm:text-2xl font-medium tabular-nums text-[#C2410C] mt-0.5">@rupiah($latestCalculation->recommended_price_idr)</div>
                            </div>
                            <div class="sm:border-l sm:border-[#FED7AA] sm:pl-4">
                                <div class="text-xs text-[#52525B]">Estimasi Uang yang Diterima</div>
                                <div class="text-base sm:text-lg font-medium tabular-nums text-[#18181B] mt-0.5">@rupiah($latestCalculation->net_payout_idr)</div>
                                <div class="text-xs text-[#71717A]">Harga Offline: @rupiah($latestCalculation->offline_price_snapshot_idr)</div>
                            </div>
                        </div>

                        {{-- Breakdown in Rupiah Only (NO %, skala rapi ala Shopee Partner) --}}
                        <div class="divide-y divide-[#E4E4E7] text-[13px]">
                            <div class="py-2.5 flex items-center justify-between">
                                <span class="text-[#18181B]">Estimasi Harga Aplikasi</span>
                                <span class="font-medium tabular-nums text-[#18181B]">@rupiah($latestCalculation->recommended_price_idr)</span>
                            </div>
                            <div class="py-2.5 flex items-center justify-between text-[#52525B]">
                                <span>Potongan Platform (Wajib)</span>
                                <span class="font-normal tabular-nums text-[#18181B]">-@rupiah($latestCalculation->platform_cut_idr)</span>
                            </div>
                            @foreach ($latestCalculation->calculationCampaigns->where('deduction_idr', '>', 0) as $campRow)
                                @if ($campRow->is_custom || $campRow->campaign?->is_mandatory === false)
                                    <div class="py-2.5 flex items-center justify-between gap-2 text-[#71717A]">
                                        <span class="min-w-0">
                                            <span>{{ $campRow->label_snapshot }}</span>
                                            @if ($campRow->is_custom)
                                                <span class="ml-1 inline-block px-1.5 py-0.5 rounded bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">Promo Sendiri</span>
                                            @elseif ($campRow->campaign?->is_separate_ad_fee)
                                                <span class="ml-1 inline-block px-1.5 py-0.5 rounded bg-[#FAFAFA] border border-[#E4E4E7] text-[10px] text-[#71717A]">Iklan Terpisah</span>
                                            @endif
                                        </span>
                                        <span class="font-normal tabular-nums text-[#52525B] shrink-0">-@rupiah($campRow->deduction_idr)</span>
                                    </div>
                                @endif
                            @endforeach
                            <div class="py-2.5 flex items-center justify-between text-[#71717A]">
                                <span>Modal HPP Menu</span>
                                <span class="font-normal tabular-nums text-[#52525B]">-@rupiah($latestCalculation->hpp_snapshot_idr)</span>
                            </div>
                            <div class="pt-3 pb-1 flex items-center justify-between font-medium text-[15px]">
                                <span class="text-[#18181B]">Estimasi Uang yang Diterima</span>
                                <span class="tabular-nums text-[#EA580C]">@rupiah($latestCalculation->net_payout_idr)</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-[#71717A] leading-relaxed">Angka merupakan estimasi perhitungan sesuai pilihan promo saat ini; tetap cek rincian potongan aktual di aplikasi mitra.</p>

                        @if ($latestCalculation->is_loss_alert)
                            <div class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-4 text-[#DC2626] flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-medium text-sm">Alarm Boncos · Estimasi Rugi Per Porsi</div>
                                    <div class="text-xs text-[#991B1B]">Estimasi uang yang diterima tidak menutup modal HPP</div>
                                </div>
                                <div class="text-base sm:text-lg font-medium tabular-nums">
                                    -Rp {{ number_format(abs($latestCalculation->net_profit_idr), 0, ',', '.') }}
                                </div>
                            </div>
                        @else
                            <div class="rinciin-orange-card rounded-xl p-4 text-white flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-medium text-sm">Estimasi Untung Bersih Per Porsi</div>
                                    <div class="text-xs opacity-90">Perkiraan setelah potongan &amp; voucher terpilih</div>
                                </div>
                                <div class="text-base sm:text-lg font-medium tabular-nums whitespace-nowrap shrink-0">+@rupiah($latestCalculation->net_profit_idr)</div>
                            </div>
                        @endif

                        <button type="button" @click="showFormOnMobile = true" class="lg:hidden w-full h-12 rounded-2xl border border-[#E4E4E7] font-normal text-sm text-[#18181B]">
                            Hitung Ulang / Ganti Pilihan
                        </button>
                    </div>
                @else
                    <div class="hidden lg:block bg-white rounded-3xl border border-[#E4E4E7] p-8">
                        <x-empty-state
                            title="Pilih menu & 1 platform di sebelah kiri"
                            description="Tekan Buatkan Estimasi Harga Jual untuk melihat perkiraan harga aplikasi, potongan platform, estimasi uang yang diterima, dan estimasi untung bersih dalam Rupiah." />
                    </div>
                @endif
                </div>

                {{-- GAP-17: Riwayat Hitung Terakhir (Selalu tampil di Mobile & Desktop, gratis dibaca kapan saja, bisa dihapus tanpa reset kuota gratis) --}}
                @if ($recentCalculations->isNotEmpty())
                    <div id="riwayat-hitungan" class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3 overflow-hidden">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-normal text-sm text-[#18181B]">Riwayat Hitungan Terakhir</h3>
                            <span class="text-xs text-[#71717A] shrink-0">Ketuk untuk buka</span>
                        </div>
                        @if ($storesCount > 0)
                            <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter Riwayat per Toko">
                                <button type="button"
                                        role="tab"
                                        @click="selectedHistoryStore = 'all'"
                                        :class="selectedHistoryStore === 'all' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                        class="h-8 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                                    Semua Toko
                                </button>
                                @foreach ($stores as $st)
                                    <button type="button"
                                            role="tab"
                                            @click="selectedHistoryStore = '{{ $st->id }}'"
                                            :class="selectedHistoryStore === '{{ $st->id }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                            class="h-8 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                                        {{ $st->business_name_optional }}
                                    </button>
                                @endforeach
                            </div>
                        @endif
                        <div class="divide-y divide-[#E4E4E7]">
                            @foreach ($recentCalculations as $hist)
                                <div x-show="selectedHistoryStore === 'all' || Number(selectedHistoryStore) === {{ (int) $hist->business_profile_id }}"
                                     class="py-3 flex items-center justify-between gap-2.5 hover:bg-[#FFF7ED]/60 px-2.5 rounded-xl transition overflow-hidden">
                                    <a href="{{ route('app.calculator.index', ['calc_id' => $hist->id]) }}"
                                       class="flex items-center justify-between gap-3 min-w-0 flex-1">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-normal text-sm text-[#18181B] truncate">{{ $hist->product_name_snapshot }}</span>
                                                @if ($hist->businessProfile?->business_name_optional)
                                                    <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] font-normal text-[#C2410C] shrink-0">{{ $hist->businessProfile->business_name_optional }}</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[#71717A] truncate">{{ $hist->platform?->name }} · {{ $hist->created_at->translatedFormat('d M H:i') }}</div>
                                        </div>
                                        <div class="text-right shrink-0">
                                            <div class="font-normal text-sm tabular-nums text-[#C2410C]">@rupiah($hist->recommended_price_idr)</div>
                                            <div class="text-[11px] font-normal {{ $hist->is_loss_alert ? 'text-[#DC2626]' : 'text-[#52525B]' }}">
                                                {{ $hist->is_loss_alert ? 'Estimasi Boncos' : 'Estimasi +Rp '.number_format($hist->net_profit_idr, 0, ',', '.') }}
                                            </div>
                                        </div>
                                    </a>
                                    <button type="button"
                                            data-swal-destroy-url="{{ route('app.calculator.destroy', $hist) }}"
                                            data-swal-title="Hapus Riwayat Hitungan?"
                                            data-swal-text="Riwayat {{ $hist->product_name_snapshot }} di {{ $hist->platform?->name }} akan dihapus. Sisa jatah hitung gratis tidak berubah."
                                            data-swal-confirm-text="Ya, Hapus"
                                            aria-label="Hapus riwayat {{ $hist->product_name_snapshot }}"
                                            title="Hapus riwayat"
                                            class="w-9 h-9 rounded-xl border border-[#E4E4E7] hover:border-[#FECACA] hover:bg-[#FEF2F2] text-[#71717A] hover:text-[#DC2626] flex items-center justify-center shrink-0 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
