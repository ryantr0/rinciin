@php
    $firstPlatformCode = $platforms->first()?->code ?? 'shopeefood';
    $adminCampaignMeta = $campaigns->map(fn ($c) => [
        'id' => (int) $c->id,
        'code' => $c->code,
        'label' => $c->label,
        'platform' => $c->platform?->code,
        'campaign_group' => $c->campaign_group ?? 'co_funding',
        'exclusive_group' => $c->exclusive_group,
        'is_mandatory' => (bool) $c->is_mandatory,
        'is_active' => (bool) $c->is_active,
    ])->values();
    $defaultSimIds = $campaigns
        ->where('is_active', true)
        ->filter(fn ($c) => $c->platform?->code === $firstPlatformCode)
        ->filter(fn ($c) => $c->is_mandatory || $c->code === 'voucher_premium')
        ->pluck('id')
        ->map(fn ($id) => (int) $id)
        ->values();
@endphp
<x-layouts.admin title="Mesin Harga Platform & Satuan Kas" activeTab="pricing">
    <div x-data="{
            simHpp: 14000,
            simOffline: 20000,
            simPlatform: '{{ $firstPlatformCode }}',
            campaignMeta: @js($adminCampaignMeta),
            simCampaigns: @js($defaultSimIds),
            simShowExtended: false,
            simError: '',
            simResult: @js($defaultSim),
            isCampForSimPlatform(campPlatform) {
                return !campPlatform || campPlatform === this.simPlatform;
            },
            enforceSimExclusive() {
                const seen = new Set();
                const kept = [];
                for (const id of this.simCampaigns) {
                    const meta = this.campaignMeta.find(c => c.id === id);
                    if (meta && meta.exclusive_group) {
                        if (seen.has(meta.exclusive_group)) continue;
                        seen.add(meta.exclusive_group);
                    }
                    kept.push(id);
                }
                this.simCampaigns = kept;
            },
            onPlatformChange() {
                const allowed = new Set(
                    this.campaignMeta
                        .filter(c => c.is_active && (!c.platform || c.platform === this.simPlatform))
                        .map(c => c.id)
                );
                const mandatory = this.campaignMeta
                    .filter(c => c.is_mandatory && c.is_active && (!c.platform || c.platform === this.simPlatform))
                    .map(c => c.id);
                this.simCampaigns = Array.from(new Set([
                    ...mandatory,
                    ...this.simCampaigns.filter(id => allowed.has(id)),
                ]));
                this.enforceSimExclusive();
                this.runSim();
            },
            toggleSimCampaign(id) {
                const meta = this.campaignMeta.find(c => c.id === id);
                if (!meta || meta.is_mandatory) return;
                if (this.simCampaigns.includes(id)) {
                    this.simCampaigns = this.simCampaigns.filter(cid => cid !== id);
                } else {
                    let next = [...this.simCampaigns];
                    if (meta.exclusive_group) {
                        const siblings = this.campaignMeta
                            .filter(c => c.exclusive_group === meta.exclusive_group)
                            .map(c => c.id);
                        next = next.filter(cid => !siblings.includes(cid));
                    }
                    next.push(id);
                    this.simCampaigns = next;
                }
                this.runSim();
            },
            async runSim() {
                this.simError = '';
                const allowed = new Set(
                    this.campaignMeta
                        .filter(c => c.is_active && (!c.platform || c.platform === this.simPlatform))
                        .map(c => c.id)
                );
                const res = await fetch('{{ route('admin.pricing.simulate') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        hpp_idr: this.simHpp,
                        offline_idr: this.simOffline,
                        platform_code: this.simPlatform,
                        campaign_ids: this.simCampaigns.filter(id => allowed.has(id))
                    })
                });
                const json = await res.json();
                if (!res.ok) {
                    this.simError = json.message || 'Gagal menghitung simulasi.';
                    return;
                }
                this.simResult = json.result;
            },
            fmt(n) { return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID'); }
         }"
         class="space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Mesin Harga Platform & Satuan Kas</h1>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white border border-[#E4E4E7]">4 Delivery + Offline</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ $units->count() }} Satuan Aktif</span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                {{-- 4 Platform Factor Table --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-extrabold text-base">Tarif & Faktor Potongan 4 Platform (Menu 1)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C]">Tampil Rupiah ke User (Tanpa Persen)</span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($platforms as $pl)
                            <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="w-10 h-10 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                                        <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-full h-full object-contain">
                                    </span>
                                    <div>
                                        <div class="font-bold text-sm">{{ $pl->name }}</div>
                                        <div class="text-xs text-[#71717A]">Faktor {{ number_format($pl->commission_rate, 3) }} · Fee @rupiah($pl->fixed_fee_idr) · PPN Faktor {{ number_format($pl->vat_on_commission_rate, 2) }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-[#71717A]">Dicek {{ $pl->last_audited_at?->translatedFormat('d M') ?? '-' }}</span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C]">{{ $pl->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    <a href="{{ route('admin.pricing.platform.edit', $pl) }}"
                                       class="inline-flex items-center h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold">
                                        Ubah Tarif
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Campaign Checklist Terkelompok per Platform --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-extrabold text-base">Daftar Campaign, Voucher &amp; Promo per Platform</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF7ED] text-[#C2410C]">{{ $campaigns->where('is_active', true)->count() }} Item Aktif · Tanpa Standard+</span>
                    </div>

                    <div class="space-y-4">
                        @foreach ($platforms as $pl)
                            @php
                                $platformCampaigns = $campaigns->where('platform_id', $pl->id)->where('is_active', true);
                                $effectivePct = round((float) $pl->commission_rate * (1 + (float) $pl->vat_on_commission_rate) * 100, 1);
                                $effectiveFee = (int) round((int) $pl->fixed_fee_idr * (1 + (float) $pl->vat_on_commission_rate));
                            @endphp
                            <div class="rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] p-4 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-[#E4E4E7]">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center shrink-0">
                                            <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-full h-full object-contain">
                                        </span>
                                        <div>
                                            <div class="font-extrabold text-sm text-[#18181B]">{{ $pl->name }}</div>
                                            <div class="text-[11px] text-[#71717A]">
                                                @if ((float) $pl->commission_rate <= 0 && (int) $pl->fixed_fee_idr <= 0)
                                                    Bebas Komisi 0%
                                                @else
                                                    Efektif {{ number_format($effectivePct, 1) }}%@if ($effectiveFee > 0) + @rupiah($effectiveFee)@endif
                                                @endif
                                                · {{ $platformCampaigns->count() }} promo aktif
                                            </div>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-white border border-[#E4E4E7] text-[#52525B]">
                                        {{ $pl->code }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach ($platformCampaigns as $camp)
                                        <div class="p-3 rounded-xl border {{ $camp->is_mandatory ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-white border-[#E4E4E7]' }} flex items-start justify-between gap-2">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#F4F4F5] text-[#52525B]">
                                                        {{ $camp->groupLabel() }}
                                                    </span>
                                                    @if ($camp->exclusive_group)
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Eksklusif</span>
                                                    @endif
                                                    @if ($camp->is_separate_ad_fee)
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-[#EEF2FF] text-[#4338CA]">Iklan Terpisah</span>
                                                    @endif
                                                </div>
                                                <div class="font-bold text-xs text-[#18181B] leading-snug">{{ $camp->label }}</div>
                                                <div class="text-[11px] text-[#71717A] leading-snug">
                                                    Subsidi @rupiah($camp->subsidy_idr)
                                                    @if ((float) $camp->promo_rate > 0)
                                                        · Rate {{ number_format((float) $camp->promo_rate * 100, 1) }}%
                                                    @endif
                                                    @if ((float) ($camp->extra_commission_rate ?? 0) > 0)
                                                        · +Komisi {{ number_format((float) $camp->extra_commission_rate * 100, 1) }}%
                                                    @endif
                                                    @if ((float) ($camp->ad_vat_rate ?? 0) > 0)
                                                        · +PPN {{ number_format((float) $camp->ad_vat_rate * 100, 0) }}%
                                                    @endif
                                                    @if (! $camp->is_mandatory && ! $camp->is_separate_ad_fee)
                                                        · {{ $camp->deduct_before_commission ? 'Sebelum komisi' : 'Setelah komisi' }}
                                                    @endif
                                                </div>
                                            </div>
                                            <a href="{{ route('admin.pricing.campaign.edit', $camp) }}"
                                               class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] font-bold {{ $camp->is_mandatory ? 'bg-[#EA580C] text-white' : 'bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C]' }}">
                                                {{ $camp->is_mandatory ? 'Wajib' : 'Ubah' }}
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        @php $inactiveCampaigns = $campaigns->where('is_active', false); @endphp
                        @if ($inactiveCampaigns->isNotEmpty())
                            <div class="rounded-2xl border border-dashed border-[#D4D4D8] bg-[#FAFAFA] p-3.5 space-y-2">
                                <div class="text-xs font-bold text-[#71717A]">Campaign Nonaktif / Arsip Historis ({{ $inactiveCampaigns->count() }})</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($inactiveCampaigns as $arch)
                                        <a href="{{ route('admin.pricing.campaign.edit', $arch) }}"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E4E4E7] text-[11px] text-[#71717A] hover:border-[#EA580C]">
                                            <span>{{ $arch->label }} ({{ $arch->code }})</span>
                                            <span class="font-bold text-[#18181B]">Nonaktif</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- 13 Core Units + Custom Unit Promotion --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-base">Standar 13 Satuan Arus Kas + Pemakaian Merchant</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FAFAFA] border border-[#E4E4E7]">Terkunci 13 + Lainnya</span>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs font-bold">
                        @foreach ($units as $u)
                            <div class="px-3 py-2 rounded-xl text-center {{ $u->is_core ? 'bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C]' : 'bg-[#FAFAFA] border border-[#E4E4E7] text-[#18181B]' }}">
                                {{ $u->name }} · {{ $unitUsage[$u->name] ?? 0 }}x
                            </div>
                        @endforeach
                    </div>

                    @if ($customUnitCandidates->isNotEmpty())
                        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 space-y-2">
                            <div class="text-xs font-bold text-[#C2410C]">Satuan Baru Dipakai Merchant (Lainnya):</div>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($customUnitCandidates as $cand)
                                    <form method="POST" action="{{ route('admin.pricing.units.promote') }}" class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-[#FED7AA] text-xs">
                                        @csrf
                                        <input type="hidden" name="unit_name" value="{{ $cand->unit_name }}">
                                        <span class="font-bold">{{ $cand->unit_name }} ({{ $cand->total }}x)</span>
                                        <button type="submit" class="px-2.5 py-0.5 rounded-lg bg-[#EA580C] text-white font-bold cursor-pointer">Jadikan Standar</button>
                                    </form>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right Column: Live Formula Sandbox --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border-2 border-[#EA580C] p-5 sm:p-6 space-y-4 sticky top-6">
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">SANDBOX UJI RUMUS ADMIN</span>
                <h2 class="text-lg font-extrabold text-[#18181B]">Simulasi Verifikasi Tarif</h2>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Modal HPP Sampel (Rp)</label>
                        <input type="number" x-model.number="simHpp" @input.debounce.250ms="runSim()" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Target Uang Masuk Kantong / Offline (Rp)</label>
                        <input type="number" x-model.number="simOffline" @input.debounce.250ms="runSim()" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold tabular-nums">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Platform Uji</label>
                        <select x-model="simPlatform" @change="onPlatformChange()" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                            @foreach ($platforms as $pl)
                                <option value="{{ $pl->code }}">{{ $pl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Promo Uji (Wajib &amp; Co-Funding)</label>
                        <div class="space-y-1.5">
                            @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => $c->is_mandatory || $c->campaign_group === 'co_funding') as $camp)
                                @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                <label x-show="isCampForSimPlatform('{{ $campPlatformCode }}')"
                                       x-cloak
                                       class="flex items-center justify-between px-3 py-2 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs cursor-pointer">
                                    <span class="flex items-center gap-2 min-w-0">
                                        @if ($camp->is_mandatory)
                                            <input type="checkbox" checked disabled class="rounded text-[#EA580C] shrink-0">
                                        @else
                                            <input type="checkbox"
                                                   :checked="simCampaigns.includes({{ $camp->id }})"
                                                   @change="toggleSimCampaign({{ $camp->id }})"
                                                   class="rounded text-[#EA580C] shrink-0">
                                        @endif
                                        <span class="font-semibold truncate">{{ $camp->label }}</span>
                                    </span>
                                    @if ($camp->is_mandatory)
                                        <span class="text-[10px] font-bold text-[#EA580C] shrink-0">Wajib</span>
                                    @elseif ($camp->exclusive_group)
                                        <span class="text-[10px] font-bold text-[#C2410C] shrink-0">Pilih 1</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-2 space-y-1.5">
                            <button type="button"
                                    @click="simShowExtended = !simShowExtended"
                                    class="w-full h-9 px-3 rounded-xl border border-[#E4E4E7] bg-white flex items-center justify-between text-xs font-bold text-[#52525B] cursor-pointer">
                                <span>Promo Mandiri, Iklan &amp; Lainnya</span>
                                <span x-text="simShowExtended ? '−' : '+'"></span>
                            </button>
                            <div x-show="simShowExtended" x-cloak class="space-y-1.5">
                                @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => ! $c->is_mandatory && $c->campaign_group !== 'co_funding') as $camp)
                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                    <label x-show="isCampForSimPlatform('{{ $campPlatformCode }}')"
                                           x-cloak
                                           class="flex items-center justify-between px-3 py-2 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs cursor-pointer">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox"
                                                   :checked="simCampaigns.includes({{ $camp->id }})"
                                                   @change="toggleSimCampaign({{ $camp->id }})"
                                                   class="rounded text-[#EA580C] shrink-0">
                                            <span class="font-semibold truncate">{{ $camp->label }}</span>
                                        </span>
                                        <span class="text-[10px] text-[#71717A] shrink-0">{{ $camp->is_separate_ad_fee ? 'Iklan' : 'Mandiri' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div x-show="simError" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-2.5 text-xs font-semibold text-[#DC2626]" x-text="simError"></div>
                </div>

                <template x-if="simResult">
                    <div :class="simResult.is_loss_alert ? 'bg-[#DC2626]' : 'rinciin-orange-card'" class="rounded-2xl p-5 text-white space-y-2">
                        <div class="text-[11px] font-bold uppercase opacity-85">Hasil Simulasi ke Layar Merchant</div>
                        <div class="text-3xl font-extrabold tabular-nums">Rp <span x-text="fmt(simResult.recommended_price_idr)"></span></div>
                        <div class="text-xs opacity-90">
                            Potongan Wajib: -Rp <span x-text="fmt(simResult.platform_cut_idr)"></span> · Promo/Voucher: -Rp <span x-text="fmt(simResult.campaign_cut_idr)"></span>
                            <template x-if="Number(simResult.separate_ad_cut_idr || 0) > 0">
                                <span> (Termasuk Iklan Terpisah: -Rp <span x-text="fmt(simResult.separate_ad_cut_idr)"></span>)</span>
                            </template>
                        </div>
                        <div class="pt-2 border-t border-white/25 flex justify-between text-xs font-bold">
                            <span>Masuk Kantong: Rp <span x-text="fmt(simResult.net_payout_idr)"></span></span>
                            <span>Untung: <span x-text="simResult.net_profit_idr < 0 ? '-Rp ' : '+Rp '"></span><span x-text="fmt(simResult.net_profit_idr)"></span></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
