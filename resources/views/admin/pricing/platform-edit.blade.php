<x-layouts.admin :title="'Ubah Tarif '.$platform->name" activeTab="pricing" :backUrl="route('admin.pricing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                    <img src="{{ $platform->logoPath() }}" alt="{{ $platform->name }}" class="w-full h-full object-contain">
                </span>
                <h1 class="font-extrabold text-lg text-[#18181B]">Ubah Tarif {{ $platform->name }}</h1>
            </div>

            <form method="POST" action="{{ route('admin.pricing.platform.update', $platform) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">Faktor Komisi (desimal)</label>
                        <input type="number" step="0.0001" name="commission_rate" value="{{ old('commission_rate', $platform->commission_rate) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Fee Tetap (Rp)</label>
                        <input type="number" name="fixed_fee_idr" value="{{ old('fixed_fee_idr', $platform->fixed_fee_idr) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">PPN Atas Komisi (0 = off)</label>
                        <input type="number" step="0.01" name="vat_on_commission_rate" value="{{ old('vat_on_commission_rate', $platform->vat_on_commission_rate) }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Pembulatan Harga (Rp)</label>
                        <select name="rounding_step_idr" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold bg-white">
                            @foreach ([100, 500, 1000] as $step)
                                <option value="{{ $step }}" {{ (int) old('rounding_step_idr', $platform->rounding_step_idr) === $step ? 'selected' : '' }}>Rp {{ number_format($step, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Catatan Audit Settlement</label>
                    <input type="text" name="audit_note" value="{{ old('audit_note', $platform->audit_note) }}" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm">
                </div>

                <label class="flex items-center gap-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $platform->is_active) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                    <span>Aktif di kalkulator merchant</span>
                </label>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold cursor-pointer">
                    Terapkan Tarif ke Live
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
