<x-layouts.admin :title="'Ubah Campaign - '.$campaign->label" activeTab="pricing" :backUrl="route('admin.pricing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <h1 class="font-extrabold text-lg text-[#18181B]">Ubah Campaign Global</h1>

            <form method="POST" action="{{ route('admin.pricing.campaign.update', $campaign) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold mb-1">Label Tampilan</label>
                    <input type="text" name="label" value="{{ old('label', $campaign->label) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Subsidi Nominal (Rp)</label>
                        <input type="number" name="subsidy_idr" value="{{ old('subsidy_idr', $campaign->subsidy_idr) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Promo Rate (desimal)</label>
                        <input type="number" step="0.001" name="promo_rate" value="{{ old('promo_rate', $campaign->promo_rate) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                </div>

                @if (! $campaign->is_mandatory)
                    <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" {{ old('is_active', $campaign->is_active) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                        <span>Aktif di kalkulator</span>
                    </label>
                @endif

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold cursor-pointer">
                    Simpan Campaign
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
