<x-layouts.admin title="Mesin Harga Platform & Satuan Kas" activeTab="pricing">
    <div x-data="{
            editPlatform: null,
            editCampaign: null,
            simHpp: 14000,
            simOffline: 20000,
            simPlatform: '{{ $platforms->first()?->code ?? 'shopeefood' }}',
            simCampaigns: @js($campaigns->whereIn('code', ['platform_mandatory', 'voucher_standar'])->pluck('id')->values()),
            simResult: @js($defaultSim),
            async runSim() {
                const res = await fetch('{{ route('admin.pricing.simulate') }}', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({
                        hpp_idr: this.simHpp,
                        offline_idr: this.simOffline,
                        platform_code: this.simPlatform,
                        campaign_ids: this.simCampaigns
                    })
                });
                const json = await res.json();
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
                                    <button type="button"
                                            @click="editPlatform = { id: {{ $pl->id }}, name: @js($pl->name), commission_rate: {{ $pl->commission_rate }}, fixed_fee_idr: {{ $pl->fixed_fee_idr }}, vat_on_commission_rate: {{ $pl->vat_on_commission_rate }}, rounding_step_idr: {{ $pl->rounding_step_idr }}, audit_note: @js($pl->audit_note ?? ''), is_active: {{ $pl->is_active ? 'true' : 'false' }} }"
                                            class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold cursor-pointer">
                                        Ubah Tarif
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Global Campaign Checklist --}}
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <h2 class="font-extrabold text-base">Checklist Campaign / Voucher / Promo Global</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach ($campaigns as $camp)
                            <div class="p-3.5 rounded-2xl border {{ $camp->is_mandatory ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex items-center justify-between gap-2">
                                <div>
                                    <div class="font-bold text-xs sm:text-sm">{{ $camp->label }}</div>
                                    <div class="text-[11px] text-[#71717A]">Subsidi @rupiah($camp->subsidy_idr)</div>
                                </div>
                                <button type="button"
                                        @click="editCampaign = { id: {{ $camp->id }}, label: @js($camp->label), subsidy_idr: {{ $camp->subsidy_idr }}, promo_rate: {{ $camp->promo_rate }}, is_active: {{ $camp->is_active ? 'true' : 'false' }}, is_mandatory: {{ $camp->is_mandatory ? 'true' : 'false' }} }"
                                        class="px-3 py-1 rounded-full text-xs font-bold {{ $camp->is_mandatory ? 'bg-[#EA580C] text-white' : 'bg-white border border-[#E4E4E7]' }} cursor-pointer">
                                    {{ $camp->is_mandatory ? 'Wajib' : ($camp->is_active ? 'Aktif · Ubah' : 'Nonaktif') }}
                                </button>
                            </div>
                        @endforeach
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
                        <select x-model="simPlatform" @change="runSim()" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                            @foreach ($platforms as $pl)
                                <option value="{{ $pl->code }}">{{ $pl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <template x-if="simResult">
                    <div :class="simResult.is_loss_alert ? 'bg-[#DC2626]' : 'rinciin-orange-card'" class="rounded-2xl p-5 text-white space-y-2">
                        <div class="text-[11px] font-bold uppercase opacity-85">Hasil Simulasi ke Layar Merchant</div>
                        <div class="text-3xl font-extrabold tabular-nums">Rp <span x-text="fmt(simResult.recommended_price_idr)"></span></div>
                        <div class="text-xs opacity-90">
                            Potongan Wajib: -Rp <span x-text="fmt(simResult.platform_cut_idr)"></span> · Voucher: -Rp <span x-text="fmt(simResult.campaign_cut_idr)"></span>
                        </div>
                        <div class="pt-2 border-t border-white/25 flex justify-between text-xs font-bold">
                            <span>Masuk Kantong: Rp <span x-text="fmt(simResult.net_payout_idr)"></span></span>
                            <span>Untung: <span x-text="simResult.net_profit_idr < 0 ? '-Rp ' : '+Rp '"></span><span x-text="fmt(simResult.net_profit_idr)"></span></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        {{-- GAP-13 Modal Edit Platform --}}
        <div x-show="editPlatform" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="editPlatform = null" class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Ubah Tarif <span x-text="editPlatform?.name"></span></h3>
                <template x-if="editPlatform">
                    <form method="POST" :action="`/admin/mesin-harga/platform/${editPlatform.id}`" class="space-y-3">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Faktor Komisi (desimal)</label>
                                <input type="number" step="0.0001" name="commission_rate" x-model="editPlatform.commission_rate" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Fee Tetap (Rp)</label>
                                <input type="number" name="fixed_fee_idr" x-model="editPlatform.fixed_fee_idr" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">PPN Atas Komisi (0 = off)</label>
                                <input type="number" step="0.01" name="vat_on_commission_rate" x-model="editPlatform.vat_on_commission_rate" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Pembulatan Harga (Rp)</label>
                                <select name="rounding_step_idr" x-model="editPlatform.rounding_step_idr" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                                    <option value="100">Rp 100</option>
                                    <option value="500">Rp 500</option>
                                    <option value="1000">Rp 1.000</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Catatan Audit Settlement</label>
                            <input type="text" name="audit_note" x-model="editPlatform.audit_note" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-semibold">
                            <input type="checkbox" name="is_active" value="1" x-model="editPlatform.is_active" class="rounded text-[#EA580C]">
                            <span>Aktif di kalkulator merchant</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editPlatform = null" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] text-white text-xs font-bold">Terapkan Tarif ke Live</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- GAP-13 Modal Edit Campaign --}}
        <div x-show="editCampaign" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="editCampaign = null" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Ubah Campaign Global</h3>
                <template x-if="editCampaign">
                    <form method="POST" :action="`/admin/mesin-harga/campaign/${editCampaign.id}`" class="space-y-3">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-xs font-bold mb-1">Label Tampilan</label>
                            <input type="text" name="label" x-model="editCampaign.label" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Subsidi Nominal (Rp)</label>
                                <input type="number" name="subsidy_idr" x-model="editCampaign.subsidy_idr" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Promo Rate (desimal)</label>
                                <input type="number" step="0.001" name="promo_rate" x-model="editCampaign.promo_rate" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-semibold" x-show="!editCampaign.is_mandatory">
                            <input type="checkbox" name="is_active" value="1" x-model="editCampaign.is_active" class="rounded text-[#EA580C]">
                            <span>Aktif di kalkulator</span>
                        </label>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editCampaign = null" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] text-white text-xs font-bold">Simpan Campaign</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
