<x-layouts.admin :title="'Ubah Tarif '.$platform->name" activeTab="pricing" headerTitle="Ubah Tarif Platform {{ $platform->name }}" :backUrl="route('admin.pricing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <div class="flex items-center gap-3">
                <span class="rinciin-logo-plate w-10 h-10 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                    <img src="{{ $platform->logoPath() }}" alt="{{ $platform->name }}" class="w-full h-full object-contain">
                </span>
                <h2 class="text-lg font-normal text-[#18181B]">Ubah Tarif {{ $platform->name }}</h2>
            </div>

            <form method="POST" action="{{ route('admin.pricing.platform.update', $platform) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="commission_rate" class="block text-xs text-[#52525B]">Faktor Komisi (desimal)</label>
                        <input id="commission_rate" type="number" step="0.0001" name="commission_rate" value="{{ old('commission_rate', $platform->commission_rate) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                    <div class="space-y-1">
                        <label for="fixed_fee_idr" class="block text-xs text-[#52525B]">Fee Tetap (Rp)</label>
                        <input id="fixed_fee_idr" type="number" name="fixed_fee_idr" value="{{ old('fixed_fee_idr', $platform->fixed_fee_idr) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="space-y-1">
                        <label for="vat_on_commission_rate" class="block text-xs text-[#52525B]">PPN Atas Komisi (0 = off)</label>
                        <input id="vat_on_commission_rate" type="number" step="0.01" name="vat_on_commission_rate" value="{{ old('vat_on_commission_rate', $platform->vat_on_commission_rate) }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] tabular-nums">
                    </div>
                    <div class="space-y-1">
                        <label for="rounding_step_idr" class="block text-xs text-[#52525B]">Pembulatan Harga (Rp)</label>
                        <select id="rounding_step_idr" name="rounding_step_idr" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            @foreach ([100, 500, 1000] as $step)
                                <option value="{{ $step }}" {{ (int) old('rounding_step_idr', $platform->rounding_step_idr) === $step ? 'selected' : '' }}>Rp {{ number_format($step, 0, ',', '.') }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="audit_note" class="block text-xs text-[#52525B]">Catatan Audit Settlement</label>
                    <input id="audit_note" type="text" name="audit_note" value="{{ old('audit_note', $platform->audit_note) }}" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>

                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-2 text-xs text-[#52525B] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', $platform->is_active) ? 'checked' : '' }} class="rounded text-[#EA580C]">
                    <span>Aktif di kalkulator merchant</span>
                </label>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                    Terapkan Tarif ke Live
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
