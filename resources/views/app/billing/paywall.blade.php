@php
    $qrisChannels = collect($channels)->where('kind', 'qris')->values();
    $vaChannels = collect($channels)->where('kind', 'virtual_account')->values();
    $otherChannels = collect($channels)->whereNotIn('kind', ['qris', 'virtual_account'])->values();
    $channelLabelMap = collect($channels)->mapWithKeys(fn (array $ch): array => [$ch['code'] => $ch['short_label']])->all();
    $isFirstBuyer = (bool) ($isFirstTimePurchase ?? $isMandatoryFirstPro ?? false);

    $badgeText = match ($reason) {
        'quota_exceeded' => "Jatah Gratis {$featureLabel} Habis ({$quotaUsed}/{$quotaLimit})",
        'plan_upgrade' => "Fitur {$featureLabel} Tersedia di Paket Pro+ & Pro Max",
        'store_limit' => 'Batas Jumlah Toko Paket Aktif Tercapai',
        'store_locked' => 'Cabang Tambahan Terkunci · Upgrade untuk Buka Kembali',
        default => $isProActive ? "Paket Aktif: {$currentTierLabel}" : 'Pilih Paket Rinciin',
    };

    $headingText = $isFirstBuyer
        ? 'Pilih Paket Langganan Pertama'
        : ($upgradeOffers !== [] && $selectedAsUpgrade ? 'Offer Diskon Upgrade Paket' : 'Pilih Paket & Durasi Langganan');

    $subtitleText = $isFirstBuyer
        ? 'Khusus pembelian pertama, paket Pro Max mendapat diskon 20% (hemat Rp 10.000). Paket Pro & Pro+ otomatis dapat Free Offer 7 Hari Full Akses.'
        : ($upgradeOffers !== [] && $selectedAsUpgrade
            ? 'Nikmati harga offer diskon khusus pelanggan aktif tanpa bayar harga normal penuh.'
            : 'Pilih paket sesuai kebutuhan usaha Anda. Data lama selalu aman tersimpan.');
@endphp
<x-layouts.app title="Paket Langganan Rinciin" activeMenu="calculator" headerTitle="Paket Langganan" :backUrl="route('app.calculator.index')">
    <div class="max-w-3xl mx-auto bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5"
         x-data="{
             selectedChannel: @js($selectedChannel ?: 'qris'),
             labels: @js($channelLabelMap),
             planCatalog: @js($planCatalog),
             cycleCatalog: @js($cycleCatalog),
             upgradeOffers: @js($upgradeOffers),
             isFirstBuyer: @js($isFirstBuyer),
             canChooseCycles: @js($canChooseCycles),
             selectedTier: @js($selectedTier),
             selectedCycle: @js($selectedCycle),
             asUpgrade: @js($selectedAsUpgrade),
             formatRp(n) {
                 return 'Rp ' + Math.max(0, parseInt(n || 0, 10)).toLocaleString('id-ID');
             },
             selectUpgradeOffer(tier) {
                 this.asUpgrade = true;
                 this.selectedTier = tier;
                 this.selectedCycle = '1m';
             },
             selectStandardPlan(tier) {
                 this.asUpgrade = false;
                 this.selectedTier = tier;
                 if (!this.canChooseCycles || this.isFirstBuyer) {
                     this.selectedCycle = '1m';
                 }
             },
             selectCycle(cycle) {
                 if (!this.canChooseCycles || this.isFirstBuyer) return;
                 this.asUpgrade = false;
                 this.selectedCycle = cycle;
             },
             get activeOffer() {
                 if (!this.asUpgrade) return null;
                 return this.upgradeOffers[this.selectedTier] || null;
             },
             get activePlan() {
                 return this.planCatalog[this.selectedTier] || this.planCatalog.pro;
             },
             get activeCycleMeta() {
                 return this.cycleCatalog[this.selectedCycle] || this.cycleCatalog['1m'];
             },
             get payableAmount() {
                 if (this.activeOffer) {
                     return this.activeOffer.payable_idr;
                 }
                 if (this.isFirstBuyer && this.activePlan && this.activePlan.first_purchase) {
                     return this.activePlan.first_purchase.price_idr;
                 }
                 return (this.activePlan && this.activePlan.prices && this.activePlan.prices[this.selectedCycle])
                     ? this.activePlan.prices[this.selectedCycle]
                     : 24999;
             },
             cycleMetaFor(tier) {
                 const plan = this.planCatalog[tier];
                 if (!plan || !plan.cycle_meta) return null;
                 return plan.cycle_meta[this.selectedCycle] || plan.cycle_meta['1m'] || null;
             },
             get activeSummaryTitle() {
                 if (this.activeOffer) {
                     return 'Upgrade ' + this.activeOffer.from_label + ' ke ' + this.activeOffer.target_label;
                 }
                 if (this.isFirstBuyer && this.activePlan?.first_purchase?.has_discount) {
                     return 'Paket ' + this.activePlan.name + ' (1 Bulan · Diskon 20% Awal)';
                 }
                 return 'Paket ' + this.activePlan.name + ' (' + this.activeCycleMeta.label + ')';
             },
             get activeSummarySubtitle() {
                 if (this.activeOffer) {
                     return this.activeOffer.bonus_days_note;
                 }
                 if (this.isFirstBuyer && this.activePlan?.first_purchase?.has_discount) {
                     return 'Hemat ' + this.formatRp(this.activePlan.first_purchase.discount_idr) + ' di bulan pertama · Unlimited Toko & semua fitur aktif';
                 }
                 if (this.isFirstBuyer && this.activePlan?.bonus_trial) {
                     return this.activePlan.bonus_trial;
                 }
                 return this.activePlan.max_stores_label + ' · Aktif ' + this.activeCycleMeta.days + ' Hari';
             },
             get ctaText() {
                 const label = this.labels[this.selectedChannel] || 'QRIS';
                 const priceText = this.formatRp(this.payableAmount);
                 return this.selectedChannel === 'qris'
                     ? 'Bayar ' + priceText + ' via QRIS'
                     : 'Buat Kode ' + label + ' (' + priceText + ')';
             }
         }">

        <div class="text-center space-y-1.5">
            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-normal bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                {{ $badgeText }}
            </span>
            <h2 class="text-lg sm:text-xl font-normal text-[#18181B]">{{ $headingText }}</h2>
            <p class="text-[13px] text-[#71717A] max-w-xl mx-auto">{{ $subtitleText }}</p>
        </div>

        {{-- Status Trial / Offer Window Info --}}
        @if ($isTrialActive && $trialEndsAt)
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C] flex flex-wrap items-center justify-between gap-2">
                <span>Free Offer 7 Hari Full Akses sedang aktif sampai {{ $trialEndsAt->translatedFormat('d M Y') }}.</span>
                <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[11px]">Semua Fitur Terbuka</span>
            </div>
        @elseif ($isUpgradeOfferWindow && $offerEndsAt && $upgradeOffers !== [])
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#EA580C] p-3.5 text-xs text-[#C2410C] flex flex-wrap items-center justify-between gap-2">
                <span>Offer Diskon Upgrade aktif s.d. {{ $offerEndsAt->translatedFormat('d M Y') }}: nikmati harga spesial upgrade dan masa aktif bertambah 1 minggu!</span>
                <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px]">Offer Spesial</span>
            </div>
        @endif

        {{-- MODE A: Pembelian Pertama User Baru -> 3 Paket 1 Bulan (Hanya Pro Max Diskon 20% Awal) --}}
        @if ($isFirstBuyer)
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    @foreach ($planCatalog as $tierKey => $plan)
                        @php $fp = $plan['first_purchase']; @endphp
                        <button type="button"
                                @click="selectStandardPlan('{{ $tierKey }}')"
                                :class="selectedTier === '{{ $tierKey }}' ? 'bg-[#FFF7ED] border-[#EA580C] ring-1 ring-[#EA580C]/25' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                class="text-left rounded-2xl border p-4 space-y-2.5 transition cursor-pointer flex flex-col justify-between">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-1.5 flex-wrap">
                                    <span class="text-base text-[#18181B]">{{ $plan['name'] }}</span>
                                    @if ($fp['has_discount'])
                                        <span class="px-2 py-0.5 rounded-full bg-[#EA580C] text-white text-[10px]">Diskon 20%</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[10px] text-[#52525B]">
                                            {{ $plan['max_stores_label'] }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-[#71717A]">{{ $plan['tagline'] }}</div>

                                <div class="pt-1 space-y-1">
                                    @if ($fp['has_discount'])
                                        <div class="flex items-center gap-1.5 text-[11px]">
                                            <span class="text-[#71717A] line-through tabular-nums">@rupiah($fp['normal_price_idr'])</span>
                                            <span class="px-2 py-0.5 rounded-full bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D] tabular-nums">Hemat @rupiah($fp['discount_idr'])</span>
                                        </div>
                                    @endif
                                    <div class="flex items-baseline gap-1.5">
                                        <span class="text-xl text-[#C2410C] tabular-nums">@rupiah($fp['price_idr'])</span>
                                        <span class="text-xs text-[#71717A]">/ 1 bulan</span>
                                    </div>
                                </div>

                                @if (! empty($plan['bonus_trial']))
                                    <div class="rounded-xl bg-white border border-[#FED7AA] px-2.5 py-1.5 text-[11px] text-[#C2410C]">
                                        {{ $plan['bonus_trial'] }}
                                    </div>
                                @elseif ($fp['has_discount'])
                                    <div class="rounded-xl bg-white border border-[#FED7AA] px-2.5 py-1.5 text-[11px] text-[#C2410C]">
                                        Promo khusus pembelian bulan pertama (perpanjangan normal @rupiah($fp['normal_price_idr'])/bln)
                                    </div>
                                @endif

                                <ul class="space-y-1 text-xs text-[#52525B] pt-1">
                                    @foreach ($plan['features'] as $feat)
                                        <li>✓ {{ $feat }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </button>
                    @endforeach
                </div>

                {{-- Active First-Purchase Summary --}}
                <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white flex flex-wrap items-center justify-between gap-3">
                    <div class="space-y-0.5">
                        <div class="text-xs text-white/85" x-text="activeSummaryTitle"></div>
                        <div class="text-2xl font-normal tabular-nums" x-text="formatRp(payableAmount)">@rupiah($priceIdr)</div>
                        <div class="text-xs text-white/90" x-text="activeSummarySubtitle"></div>
                    </div>
                    <span class="px-3 py-1 rounded-full bg-white text-[#C2410C] text-xs font-normal shrink-0">Aktif 30 Hari</span>
                </div>
            </div>
        @else
            {{-- MODE B: Offer Diskon Upgrade (Khusus Pelanggan Aktif Pro / Pro+) --}}
            @if ($upgradeOffers !== [])
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-sm text-[#18181B]">Offer Diskon Upgrade Paket</div>
                            <div class="text-xs text-[#71717A]">Paket aktif saat ini: {{ $currentTierLabel }} · Harga spesial upgrade langsung aktif.</div>
                        </div>
                        @if ($canChooseCycles)
                            <button type="button"
                                    @click="asUpgrade = !asUpgrade; if (!asUpgrade) { selectedTier = '{{ $currentTier }}'; }"
                                    class="text-xs text-[#EA580C] hover:underline cursor-pointer"
                                    x-text="asUpgrade ? 'Atau Perpanjang Durasi Lain' : 'Lihat Offer Diskon Upgrade'">
                            </button>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 {{ count($upgradeOffers) > 1 ? 'sm:grid-cols-2' : '' }} gap-3">
                        @foreach ($upgradeOffers as $offerTier => $offer)
                            <button type="button"
                                    @click="selectUpgradeOffer('{{ $offerTier }}')"
                                    :class="asUpgrade && selectedTier === '{{ $offerTier }}' ? 'bg-[#FFF7ED] border-[#EA580C] ring-1 ring-[#EA580C]/25' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                    class="text-left rounded-2xl border p-4 space-y-2.5 transition cursor-pointer">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-base text-[#18181B]">Naik ke {{ $offer['target_label'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[10px]">
                                        Hemat @rupiah($offer['credited_amount_idr'])
                                    </span>
                                </div>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-xs text-[#71717A] line-through tabular-nums">@rupiah($offer['normal_price_idr'])</span>
                                    <span class="text-xl text-[#C2410C] tabular-nums">@rupiah($offer['payable_idr'])</span>
                                </div>
                                <div class="text-[11px] text-[#C2410C] bg-white border border-[#FED7AA] rounded-xl px-2.5 py-1.5">
                                    {{ $offer['bonus_days_note'] }}
                                </div>
                                <ul class="space-y-1 text-xs text-[#52525B]">
                                    @foreach ($offer['features'] as $feat)
                                        <li>✓ {{ $feat }}</li>
                                    @endforeach
                                </ul>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- MODE C: Pilihan 3 Paket + Cycle Durasi (1 Bln / 3 Bln / 6 Bln / 1 Thn) --}}
            @if ($canChooseCycles || $upgradeOffers === [])
                <div class="space-y-3 {{ $upgradeOffers !== [] ? 'pt-3 border-t border-[#E4E4E7]' : '' }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-sm text-[#18181B]">
                            {{ $upgradeOffers !== [] ? 'Perpanjang Paket & Pilih Durasi' : 'Pilih Paket & Durasi Langganan' }}
                        </div>
                        @if ($canChooseCycles)
                            <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">
                                Durasi Hemat Tersedia
                            </span>
                        @endif
                    </div>

                    @if ($canChooseCycles)
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2" role="tablist" aria-label="Pilih Durasi Langganan">
                            @foreach ($cycleCatalog as $cycleKey => $cycleMeta)
                                <button type="button"
                                        role="tab"
                                        @click="selectCycle('{{ $cycleKey }}')"
                                        :aria-selected="(!asUpgrade && selectedCycle === '{{ $cycleKey }}').toString()"
                                        :class="!asUpgrade && selectedCycle === '{{ $cycleKey }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#FED7AA]'"
                                        class="rounded-xl border px-3 py-2.5 text-center transition cursor-pointer space-y-0.5">
                                    <div class="text-xs sm:text-sm">{{ $cycleMeta['label'] }}</div>
                                    @if (! empty($cycleMeta['badge']))
                                        <div class="text-[10px]" :class="!asUpgrade && selectedCycle === '{{ $cycleKey }}' ? 'text-white/90' : 'text-[#C2410C]'">
                                            {{ $cycleMeta['badge'] }}
                                        </div>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach ($planCatalog as $tierKey => $plan)
                            <button type="button"
                                    @click="selectStandardPlan('{{ $tierKey }}')"
                                    :class="!asUpgrade && selectedTier === '{{ $tierKey }}' ? 'bg-[#FFF7ED] border-[#EA580C] ring-1 ring-[#EA580C]/25' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                    class="text-left rounded-2xl border p-4 space-y-2.5 transition cursor-pointer flex flex-col justify-between">
                                <div class="space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-base text-[#18181B]">{{ $plan['name'] }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[10px] text-[#52525B]">
                                            {{ $plan['max_stores_label'] }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-[#71717A]">{{ $plan['tagline'] }}</div>
                                    <div class="pt-1 space-y-1">
                                        <div class="flex items-baseline gap-1.5 flex-wrap">
                                            <span class="text-xl text-[#C2410C] tabular-nums" x-text="formatRp(planCatalog['{{ $tierKey }}'].prices[selectedCycle])">@rupiah($plan['monthly_price_idr'])</span>
                                            <span class="text-xs text-[#71717A]" x-text="'/ ' + activeCycleMeta.label">/ 1 Bulan</span>
                                        </div>
                                        <div x-show="selectedCycle !== '1m' && cycleMetaFor('{{ $tierKey }}')?.savings_idr > 0" x-cloak class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                            <span class="text-[#71717A] line-through tabular-nums" x-text="formatRp(cycleMetaFor('{{ $tierKey }}')?.normal_total_idr)"></span>
                                            <span class="px-2 py-0.5 rounded-full bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D] tabular-nums"
                                                  x-text="'Hemat ' + formatRp(cycleMetaFor('{{ $tierKey }}')?.savings_idr)"></span>
                                        </div>
                                        <div x-show="selectedCycle !== '1m'" x-cloak class="text-[11px] text-[#52525B] tabular-nums"
                                             x-text="'Setara ' + formatRp(cycleMetaFor('{{ $tierKey }}')?.effective_monthly_idr) + ' / bln'"></div>
                                    </div>
                                    <ul class="space-y-1 text-xs text-[#52525B] pt-1">
                                        @foreach ($plan['features'] as $feat)
                                            <li>✓ {{ $feat }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif

            {{-- Active Selection Summary Card --}}
            <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-0.5">
                    <div class="text-xs text-white/85" x-text="activeSummaryTitle"></div>
                    <div class="text-2xl font-normal tabular-nums" x-text="formatRp(payableAmount)">@rupiah($priceIdr)</div>
                    <div class="text-xs text-white/90" x-text="activeSummarySubtitle"></div>
                </div>
                <span class="px-3 py-1 rounded-full bg-white text-[#C2410C] text-xs font-normal shrink-0" x-text="asUpgrade ? 'Offer Upgrade' : activeCycleMeta.label"></span>
            </div>
        @endif

        @if ($pendingSubscriptions->isNotEmpty())
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 space-y-2">
                <div class="text-xs text-[#C2410C]">Tagihan aktif yang belum dibayar:</div>
                <div class="space-y-1.5">
                    @foreach ($pendingSubscriptions->take(2) as $pendingSub)
                        <a href="{{ route('app.billing.qris.show', $pendingSub) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-[#FED7AA] hover:border-[#EA580C] transition text-xs text-[#18181B]">
                            <span>{{ $pendingSub->planDisplayLabel() }} · {{ $pendingSub->channelLabel() }} · @rupiah($pendingSub->amount_idr)</span>
                            <span class="text-[#EA580C] shrink-0">Lanjutkan ›</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('app.billing.qris.create') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="payment_method" :value="selectedChannel">
            <input type="hidden" name="plan_tier" :value="selectedTier">
            <input type="hidden" name="billing_cycle" :value="asUpgrade ? '1m' : selectedCycle">
            <input type="hidden" name="as_upgrade" :value="asUpgrade ? '1' : '0'">

            @if ($channels !== [])
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-normal text-[#18181B]">Pilih Metode Pembayaran</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">Verifikasi Otomatis</span>
                    </div>

                    @if ($qrisChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Pembayaran Instan</div>
                            @foreach ($qrisChannels as $ch)
                                <button type="button"
                                        @click="selectedChannel = '{{ $ch['code'] }}'"
                                        :class="selectedChannel === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                        class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-billing.channel-badge :code="$ch['code']" />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm text-[#18181B]">{{ $ch['label'] }}</span>
                                                <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">{{ $ch['badge'] }}</span>
                                            </div>
                                            <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </div>
                                    <span :class="selectedChannel === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                          class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                        <span x-show="selectedChannel === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if ($vaChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Transfer Virtual Account</div>
                            <div class="space-y-2">
                                @foreach ($vaChannels as $ch)
                                    <button type="button"
                                            @click="selectedChannel = '{{ $ch['code'] }}'"
                                            :class="selectedChannel === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                            class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <x-billing.channel-badge :code="$ch['code']" />
                                            <div class="min-w-0">
                                                <div class="text-sm text-[#18181B]">{{ $ch['label'] }}</div>
                                                <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                            </div>
                                        </div>
                                        <span :class="selectedChannel === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                              class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                            <span x-show="selectedChannel === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($otherChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Gerai Retail</div>
                            @foreach ($otherChannels as $ch)
                                <button type="button"
                                        @click="selectedChannel = '{{ $ch['code'] }}'"
                                        :class="selectedChannel === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                        class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-billing.channel-badge :code="$ch['code']" />
                                        <div class="min-w-0">
                                            <div class="text-sm text-[#18181B]">{{ $ch['label'] }}</div>
                                            <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </div>
                                    <span :class="selectedChannel === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                          class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                        <span x-show="selectedChannel === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3.5 space-y-1.5">
                <label for="promo_code" class="block text-xs font-normal text-[#52525B]">Punya kode promo atau voucher? (Opsional)</label>
                <input id="promo_code" name="promo_code" type="text" value="{{ old('promo_code') }}"
                       class="w-full h-10 rounded-xl bg-white border border-[#E4E4E7] px-3 text-sm uppercase text-[#18181B]">
            </div>

            <div class="space-y-2.5">
                <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-base transition cursor-pointer">
                    @if ($channels !== [])
                        <span x-text="ctaText">Bayar @rupiah($priceIdr) via QRIS</span>
                    @else
                        Bayar @rupiah($priceIdr) via QRIS
                    @endif
                </button>
                <a href="{{ route('app.products.index') }}" class="w-full h-11 rounded-2xl border border-[#E4E4E7] flex items-center justify-center text-sm font-normal text-[#52525B] hover:border-[#EA580C]">
                    Nanti Dulu
                </a>
                <a href="{{ \App\Support\RinciinContact::whatsappUrl('Halo Admin Rinciin, saya butuh bantuan aktivasi paket Rinciin.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full h-10 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#16A34A] flex items-center justify-center text-xs font-normal text-[#52525B] hover:text-[#15803D] transition">
                    Butuh bantuan? Chat WhatsApp {{ \App\Support\RinciinContact::supportWhatsappDisplay() }}
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>
