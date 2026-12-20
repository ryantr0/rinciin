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
<x-layouts.admin title="Mesin Harga Platform & Satuan Kas" activeTab="pricing" headerTitle="Mesin Harga 4 Platform & Campaign">
    <div x-data="{
            simHpp: 14000,
            simOffline: 20000,
            simPlatform: '{{ $firstPlatformCode }}',
            campaignMeta: @js($adminCampaignMeta),
            simCampaigns: @js($defaultSimIds),
            simShowExtended: false,
            showAddCampaign: false,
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
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        hpp_idr: this.simHpp,
                        offline_idr: this.simOffline,
                        platform_code: this.simPlatform,
                        campaign_ids: this.simCampaigns.filter(id => allowed.has(id))
                    })
                });
                let json = {};
                try { json = await res.json(); } catch (e) { json = {}; }
                if (!res.ok) {
                    this.simError = json.message || 'Gagal menghitung simulasi. Pastikan HPP dan harga offline valid.';
                    return;
                }
                this.simResult = json.result;
            },
            fmt(n) { return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID'); }
         }"
         class="space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs bg-white border border-[#E4E4E7]">4 Delivery + Offline</span>
                <span class="px-3 py-1 rounded-full text-xs bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ $units->count() }} Satuan Terdaftar</span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.pricing.research') }}" class="h-9 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] hover:border-[#EA580C] text-[#C2410C] text-xs inline-flex items-center gap-1.5">
                    <span>Riset Promo User</span>
                    @if (($newCustomPromoCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[10px] tabular-nums">{{ $newCustomPromoCount }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.pricing.units') }}" class="h-9 px-3.5 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs inline-flex items-center">
                    Kelola Satuan Kas ›
                </a>
                @if (auth('admin')->user()?->isSuperadmin())
                    <button type="button" @click="showAddCampaign = !showAddCampaign" class="h-9 px-3.5 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">
                        + Tambah Campaign Baru
                    </button>
                @endif
            </div>
        </div>

        @if (auth('admin')->user()?->isSuperadmin())
            <div x-show="showAddCampaign" x-cloak class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
                <h2 class="text-base font-normal text-[#18181B]">Tambah Campaign / Voucher Platform Baru</h2>
                <form method="POST" action="{{ route('admin.pricing.campaign.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="sm:col-span-3 space-y-1">
                        <label for="new_camp_platform" class="block text-xs text-[#52525B]">Platform</label>
                        <select id="new_camp_platform" name="platform_id" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                            @foreach ($platforms as $pl)
                                <option value="{{ $pl->id }}">{{ $pl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label for="new_camp_code" class="block text-xs text-[#52525B]">Kode Unik (huruf_kecil)</label>
                        <input id="new_camp_code" type="text" name="code" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>
                    <div class="sm:col-span-6 space-y-1">
                        <label for="new_camp_label" class="block text-xs text-[#52525B]">Label Tampilan di Kalkulator</label>
                        <input id="new_camp_label" type="text" name="label" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>
                    <div class="sm:col-span-4 space-y-1">
                        <label for="new_camp_group" class="block text-xs text-[#52525B]">Grup Campaign</label>
                        <select id="new_camp_group" name="campaign_group" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                            @foreach ($groupOptions as $gKey => $gLabel)
                                @continue($gKey === \App\Models\Campaign::GROUP_MANDATORY)
                                <option value="{{ $gKey }}">{{ $gLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="new_camp_subsidy" class="block text-xs text-[#52525B]">Subsidi (Rp)</label>
                        <input id="new_camp_subsidy" type="number" name="subsidy_idr" value="0" min="0" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="new_camp_rate" class="block text-xs text-[#52525B]">Promo Rate (desimal)</label>
                        <input id="new_camp_rate" type="number" step="0.001" name="promo_rate" value="0" min="0" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="new_camp_extra" class="block text-xs text-[#52525B]">+Komisi (desimal)</label>
                        <input id="new_camp_extra" type="number" step="0.001" name="extra_commission_rate" value="0" min="0" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="new_camp_vat" class="block text-xs text-[#52525B]">PPN Iklan (desimal)</label>
                        <input id="new_camp_vat" type="number" step="0.001" name="ad_vat_rate" value="0" min="0" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-12 flex flex-wrap items-center justify-between gap-3 pt-1">
                        <div class="flex flex-wrap gap-4 text-xs text-[#52525B]">
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="deduct_before_commission" value="1" class="rounded text-[#EA580C]"> Potong sebelum komisi</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_separate_ad_fee" value="1" class="rounded text-[#EA580C]"> Biaya iklan terpisah</label>
                            <label class="inline-flex items-center gap-1.5"><input type="checkbox" name="is_active" value="1" checked class="rounded text-[#EA580C]"> Langsung aktif</label>
                        </div>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Simpan Campaign Baru</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                {{-- 4 Platform Factor Table --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-normal text-[#18181B]">Tarif &amp; Faktor Potongan 4 Platform (Menu 1)</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-[#FFF7ED] text-[#C2410C]">Tampil Rupiah ke User (Tanpa Persen)</span>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ($platforms as $pl)
                            <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span class="rinciin-logo-plate w-10 h-10 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                                        <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-full h-full object-contain">
                                    </span>
                                    <div>
                                        <div class="text-sm text-[#18181B]">{{ $pl->name }}</div>
                                        <div class="text-xs text-[#71717A] tabular-nums">Faktor {{ number_format($pl->commission_rate, 3) }} · Fee @rupiah($pl->fixed_fee_idr) · PPN Faktor {{ number_format($pl->vat_on_commission_rate, 2) }}</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-[#71717A]">Dicek {{ $pl->last_audited_at?->translatedFormat('d M') ?? '-' }}</span>
                                    <span class="px-2.5 py-1 rounded-full text-[11px] bg-[#FFF7ED] text-[#C2410C]">{{ $pl->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                    @if (auth('admin')->user()?->isSuperadmin())
                                        <a href="{{ route('admin.pricing.platform.edit', $pl) }}"
                                           class="inline-flex items-center h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs">
                                            Ubah Tarif
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Campaign Checklist Terkelompok per Platform --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-base font-normal text-[#18181B]">Daftar Campaign, Voucher &amp; Promo per Platform</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] bg-[#FFF7ED] text-[#C2410C]">{{ $campaigns->where('is_active', true)->count() }} Item Aktif · Tanpa Standard+</span>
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
                                        <span class="rinciin-logo-plate w-8 h-8 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center shrink-0">
                                            <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-full h-full object-contain">
                                        </span>
                                        <div>
                                            <div class="text-sm text-[#18181B]">{{ $pl->name }}</div>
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
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] bg-white border border-[#E4E4E7] text-[#52525B]">
                                        {{ $pl->code }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach ($platformCampaigns as $camp)
                                        <div class="p-3 rounded-xl border {{ $camp->is_mandatory ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-white border-[#E4E4E7]' }} flex items-start justify-between gap-2">
                                            <div class="min-w-0 space-y-1">
                                                <div class="flex flex-wrap items-center gap-1">
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#F4F4F5] text-[#52525B]">
                                                        {{ $camp->groupLabel() }}
                                                    </span>
                                                    @if ($camp->exclusive_group)
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Eksklusif</span>
                                                    @endif
                                                    @if ($camp->is_separate_ad_fee)
                                                        <span class="px-1.5 py-0.5 rounded text-[10px] bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]">Iklan Terpisah</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-[#18181B] leading-snug">{{ $camp->label }}</div>
                                                <div class="text-[11px] text-[#71717A] leading-snug tabular-nums">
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
                                                </div>
                                            </div>
                                            @if (auth('admin')->user()?->isSuperadmin())
                                                <a href="{{ route('admin.pricing.campaign.edit', $camp) }}"
                                                   class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] {{ $camp->is_mandatory ? 'bg-[#EA580C] text-white' : 'bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C]' }}">
                                                    {{ $camp->is_mandatory ? 'Wajib' : 'Ubah' }}
                                                </a>
                                            @else
                                                <span class="shrink-0 inline-flex items-center px-2.5 py-1 rounded-lg text-[11px] bg-[#F4F4F5] text-[#52525B]">
                                                    {{ $camp->is_mandatory ? 'Wajib' : 'Lihat' }}
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach

                        @php $inactiveCampaigns = $campaigns->where('is_active', false); @endphp
                        @if ($inactiveCampaigns->isNotEmpty())
                            <div class="rounded-2xl border border-dashed border-[#D4D4D8] bg-[#FAFAFA] p-3.5 space-y-2">
                                <div class="text-xs text-[#71717A]">Campaign Nonaktif / Arsip Historis ({{ $inactiveCampaigns->count() }})</div>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($inactiveCampaigns as $arch)
                                        <a href="{{ route('admin.pricing.campaign.edit', $arch) }}"
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-[#E4E4E7] text-[11px] text-[#71717A] hover:border-[#EA580C]">
                                            <span>{{ $arch->label }} ({{ $arch->code }})</span>
                                            <span class="text-[#18181B]">Nonaktif</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- Custom Unit Candidates Shortcut --}}
                @if ($customUnitCandidates->isNotEmpty())
                    <div class="rounded-3xl bg-[#FFF7ED] border border-[#FED7AA] p-5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="text-sm text-[#C2410C]">Satuan Baru Dipakai Merchant ({{ $customUnitCandidates->count() }})</div>
                            <a href="{{ route('admin.pricing.units') }}" class="text-xs text-[#EA580C] hover:underline">Kelola Semua Satuan ›</a>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($customUnitCandidates as $cand)
                                    @if (auth('admin')->user()?->isSuperadmin())
                                        <form method="POST" action="{{ route('admin.pricing.units.promote') }}" class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-[#FED7AA] text-xs">
                                            @csrf
                                            <input type="hidden" name="unit_name" value="{{ $cand->unit_name }}">
                                            <span>{{ $cand->unit_name }} ({{ $cand->total }}x)</span>
                                            <button type="submit" class="px-2.5 py-0.5 rounded-lg bg-[#EA580C] text-white cursor-pointer">Jadikan Standar</button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-2 bg-white px-3 py-1.5 rounded-xl border border-[#FED7AA] text-xs">
                                            {{ $cand->unit_name }} ({{ $cand->total }}x)
                                        </span>
                                    @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Right Column: Live Formula Sandbox --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border-2 border-[#EA580C] p-5 sm:p-6 space-y-4 lg:sticky lg:top-20">
                <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">SANDBOX UJI RUMUS ADMIN</span>
                <h2 class="text-lg font-normal text-[#18181B]">Simulasi Verifikasi Tarif</h2>

                <div class="space-y-3">
                    <div>
                        <label for="sim_hpp" class="block text-xs text-[#52525B] mb-1">Modal HPP Sampel (Rp)</label>
                        <input id="sim_hpp" type="number" x-model.number="simHpp" @input.debounce.250ms="runSim()" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                    <div>
                        <label for="sim_offline" class="block text-xs text-[#52525B] mb-1">Target Uang Masuk Kantong / Offline (Rp)</label>
                        <input id="sim_offline" type="number" x-model.number="simOffline" @input.debounce.250ms="runSim()" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                    <div>
                        <label for="sim_platform" class="block text-xs text-[#52525B] mb-1">Platform Uji</label>
                        <select id="sim_platform" x-model="simPlatform" @change="onPlatformChange()" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            @foreach ($platforms as $pl)
                                <option value="{{ $pl->code }}">{{ $pl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="text-xs text-[#52525B] mb-1">Promo Uji (Wajib &amp; Co-Funding)</div>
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
                                        <span class="truncate">{{ $camp->label }}</span>
                                    </span>
                                    @if ($camp->is_mandatory)
                                        <span class="text-[10px] text-[#EA580C] shrink-0">Wajib</span>
                                    @elseif ($camp->exclusive_group)
                                        <span class="text-[10px] text-[#C2410C] shrink-0">Pilih 1</span>
                                    @endif
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-2 space-y-1.5">
                            <button type="button"
                                    @click="simShowExtended = !simShowExtended"
                                    class="w-full h-9 px-3 rounded-xl border border-[#E4E4E7] bg-white flex items-center justify-between text-xs text-[#52525B] cursor-pointer">
                                <span>Iklan &amp; Layanan Lainnya</span>
                                <span x-text="simShowExtended ? '−' : '+'"></span>
                            </button>
                            <div x-show="simShowExtended" x-cloak class="space-y-1.5">
                                @foreach ($campaigns->where('is_active', true)->filter(fn ($c) => ! $c->is_mandatory && in_array($c->campaign_group, ['ads', 'other'], true)) as $camp)
                                    @php $campPlatformCode = $camp->platform?->code ?? ''; @endphp
                                    <label x-show="isCampForSimPlatform('{{ $campPlatformCode }}')"
                                           x-cloak
                                           class="flex items-center justify-between px-3 py-2 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs cursor-pointer">
                                        <span class="flex items-center gap-2 min-w-0">
                                            <input type="checkbox"
                                                   :checked="simCampaigns.includes({{ $camp->id }})"
                                                   @change="toggleSimCampaign({{ $camp->id }})"
                                                   class="rounded text-[#EA580C] shrink-0">
                                            <span class="truncate">{{ $camp->label }}</span>
                                        </span>
                                        <span class="text-[10px] text-[#71717A] shrink-0">{{ $camp->is_separate_ad_fee ? 'Iklan' : 'Mandiri' }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div x-show="simError" x-cloak class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-2.5 text-xs text-[#DC2626]" x-text="simError"></div>
                </div>

                <template x-if="simResult">
                    <div :class="simResult.is_loss_alert ? 'bg-[#DC2626]' : 'rinciin-orange-card'" class="rounded-2xl p-5 text-white space-y-2">
                        <div class="text-[11px] uppercase opacity-85">Hasil Simulasi ke Layar Merchant</div>
                        <div class="text-3xl font-normal tabular-nums">Rp <span x-text="fmt(simResult.recommended_price_idr)"></span></div>
                        <div class="text-xs opacity-90">
                            Potongan Wajib: -Rp <span x-text="fmt(simResult.platform_cut_idr)"></span> · Promo/Voucher: -Rp <span x-text="fmt(simResult.campaign_cut_idr)"></span>
                            <template x-if="Number(simResult.separate_ad_cut_idr || 0) > 0">
                                <span> (Termasuk Iklan Terpisah: -Rp <span x-text="fmt(simResult.separate_ad_cut_idr)"></span>)</span>
                            </template>
                        </div>
                        <div class="pt-2 border-t border-white/25 flex justify-between text-xs tabular-nums">
                            <span>Masuk Kantong: Rp <span x-text="fmt(simResult.net_payout_idr)"></span></span>
                            <span>Untung: <span x-text="simResult.net_profit_idr < 0 ? '-Rp ' : '+Rp '"></span><span x-text="fmt(simResult.net_profit_idr)"></span></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
