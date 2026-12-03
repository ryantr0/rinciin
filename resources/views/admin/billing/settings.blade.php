<x-layouts.admin title="Pengaturan Paket & Gateway QRIS" activeTab="billing" :backUrl="route('admin.billing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <h1 class="font-extrabold text-lg text-[#18181B]">Pengaturan Paket &amp; Gateway</h1>

            <form method="POST" action="{{ route('admin.billing.settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold mb-1">Harga Paket Bulanan (Rp)</label>
                    <input type="number" name="subscription_price_idr" value="{{ old('subscription_price_idr', $priceIdr) }}" min="1000" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Kuota Hitung Gratis Awal</label>
                    <input type="number" name="free_calc_quota" value="{{ old('free_calc_quota', $freeQuota) }}" min="0" max="20" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Provider QRIS Aktif</label>
                    <select name="active_qris_gateway" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold bg-white">
                        <option value="manual_static" {{ old('active_qris_gateway', $activeGateway) === 'manual_static' ? 'selected' : '' }}>QRIS Statis / Cek Mutasi Manual</option>
                        <option value="midtrans" {{ old('active_qris_gateway', $activeGateway) === 'midtrans' ? 'selected' : '' }}>Midtrans QRIS API</option>
                        <option value="xendit" {{ old('active_qris_gateway', $activeGateway) === 'xendit' ? 'selected' : '' }}>Xendit QRIS API</option>
                    </select>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold cursor-pointer">
                    Simpan Pengaturan
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
