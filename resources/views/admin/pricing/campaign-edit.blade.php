<x-layouts.admin :title="'Ubah Campaign '.$campaign->label" activeTab="pricing" headerTitle="Ubah Campaign {{ $campaign->label }}" :backUrl="route('admin.pricing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-normal text-[#18181B]">Ubah Campaign</h2>
                <span class="px-2.5 py-1 rounded-full text-[11px] bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">
                    {{ $campaign->platform?->name ?? 'Global (Semua Platform)' }}
                </span>
            </div>

            <form method="POST" action="{{ route('admin.pricing.campaign.update', $campaign) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-1">
                    <label for="camp_label" class="block text-xs text-[#52525B]">Label Tampilan</label>
                    <input id="camp_label" type="text" name="label" value="{{ old('label', $campaign->label) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>

                <div class="space-y-1">
                    <label for="camp_desc" class="block text-xs text-[#52525B]">Keterangan Merchant (Tanpa Persen)</label>
                    <input id="camp_desc" type="text" name="description" value="{{ old('description', $campaign->description) }}" maxlength="160" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="camp_group" class="block text-xs text-[#52525B]">Grup Tampilan</label>
                        @if ($campaign->is_mandatory)
                            <input type="hidden" name="campaign_group" value="{{ \App\Models\Campaign::GROUP_MANDATORY }}">
                            <input id="camp_group" type="text" value="Potongan Wajib Platform" disabled class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] bg-[#F4F4F5] text-xs text-[#71717A]">
                        @else
                            <select id="camp_group" name="campaign_group" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                                @foreach ($groupOptions as $gKey => $gLabel)
                                    @continue($gKey === \App\Models\Campaign::GROUP_MANDATORY)
                                    <option value="{{ $gKey }}" {{ old('campaign_group', $campaign->campaign_group) === $gKey ? 'selected' : '' }}>{{ $gLabel }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="space-y-1">
                        <label for="camp_excl" class="block text-xs text-[#52525B]">Grup Eksklusif (Opsional)</label>
                        <input id="camp_excl" type="text" name="exclusive_group" value="{{ old('exclusive_group', $campaign->exclusive_group) }}" {{ $campaign->is_mandatory ? 'disabled' : '' }} class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-xs {{ $campaign->is_mandatory ? 'bg-[#F4F4F5] text-[#71717A]' : 'bg-[#FAFAFA]' }}">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="camp_subsidy" class="block text-xs text-[#52525B]">Subsidi Nominal (Rp)</label>
                        <input id="camp_subsidy" type="number" name="subsidy_idr" value="{{ old('subsidy_idr', $campaign->subsidy_idr) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                    <div class="space-y-1">
                        <label for="camp_rate" class="block text-xs text-[#52525B]">Promo Rate (desimal)</label>
                        <input id="camp_rate" type="number" step="0.001" name="promo_rate" value="{{ old('promo_rate', $campaign->promo_rate) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                </div>

                @if (! $campaign->is_mandatory)
                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="extra_commission_rate" class="block text-xs text-[#52525B]">Tambahan Komisi (desimal)</label>
                            <input id="extra_commission_rate" type="number" step="0.001" min="0" max="0.50" name="extra_commission_rate" value="{{ old('extra_commission_rate', $campaign->extra_commission_rate ?? 0) }}" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                        </div>
                        <div class="space-y-1">
                            <label for="ad_vat_rate" class="block text-xs text-[#52525B]">PPN Iklan/Layanan (desimal)</label>
                            <input id="ad_vat_rate" type="number" step="0.001" min="0" max="0.50" name="ad_vat_rate" value="{{ old('ad_vat_rate', $campaign->ad_vat_rate ?? 0) }}" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                        </div>
                    </div>

                    <div class="space-y-2.5 text-xs text-[#52525B]">
                        <input type="hidden" name="deduct_before_commission" value="0">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="deduct_before_commission" value="1" {{ old('deduct_before_commission', $campaign->deduct_before_commission) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                            <span>Potong sebelum komisi platform (mengurangi dasar komisi)</span>
                        </label>

                        <input type="hidden" name="is_separate_ad_fee" value="0">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_separate_ad_fee" value="1" {{ old('is_separate_ad_fee', $campaign->is_separate_ad_fee) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                            <span>Biaya iklan / layanan terpisah (di luar rumus dasar komisi)</span>
                        </label>

                        <input type="hidden" name="is_active" value="0">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $campaign->is_active) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                            <span>Aktif di kalkulator</span>
                        </label>
                    </div>
                @endif

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                    Simpan Campaign
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
