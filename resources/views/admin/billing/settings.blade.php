<x-layouts.admin title="Pengaturan Paket & Gateway QRIS" activeTab="billing" headerTitle="Pengaturan Harga Paket & Payment Gateway" :backUrl="route('admin.billing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
            <h2 class="text-lg font-normal text-[#18181B]">Konfigurasi Paket &amp; Gateway</h2>

            <form method="POST" action="{{ route('admin.billing.settings.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="space-y-1">
                        <label for="subscription_price_idr" class="block text-xs text-[#52525B]">Paket Pro (1 Bln)</label>
                        <input id="subscription_price_idr" type="number" name="subscription_price_idr" value="{{ old('subscription_price_idr', $priceIdr) }}" min="1000" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                    </div>
                    <div class="space-y-1">
                        <label for="pro_plus_price_idr" class="block text-xs text-[#52525B]">Paket Pro+ (1 Bln)</label>
                        <input id="pro_plus_price_idr" type="number" name="pro_plus_price_idr" value="{{ old('pro_plus_price_idr', $proPlusPriceIdr ?? 39999) }}" min="1000" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                    </div>
                    <div class="space-y-1">
                        <label for="pro_max_price_idr" class="block text-xs text-[#52525B]">Paket Pro Max (1 Bln)</label>
                        <input id="pro_max_price_idr" type="number" name="pro_max_price_idr" value="{{ old('pro_max_price_idr', $proMaxPriceIdr ?? 49999) }}" min="1000" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                    </div>
                </div>

                <div class="space-y-1">
                    <label for="free_calc_quota" class="block text-xs text-[#52525B]">Kuota Gratis Awal (per Fitur)</label>
                    <input id="free_calc_quota" type="number" name="free_calc_quota" value="{{ old('free_calc_quota', $freeQuota) }}" min="0" max="20" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                </div>

                <div class="space-y-1">
                    <label for="active_qris_gateway" class="block text-xs text-[#52525B]">Provider Pembayaran Aktif</label>
                    <select id="active_qris_gateway" name="active_qris_gateway" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                        <option value="mayar" {{ old('active_qris_gateway', $activeGateway) === 'mayar' ? 'selected' : '' }}>Mayar Payment Gateway (QRIS, E-Wallet, VA)</option>
                        <option value="manual_static" {{ old('active_qris_gateway', $activeGateway) === 'manual_static' ? 'selected' : '' }}>QRIS Statis / Cek Mutasi Manual</option>
                        <option value="midtrans" {{ old('active_qris_gateway', $activeGateway) === 'midtrans' ? 'selected' : '' }}>Midtrans QRIS API</option>
                        <option value="xendit" {{ old('active_qris_gateway', $activeGateway) === 'xendit' ? 'selected' : '' }}>Xendit QRIS API</option>
                    </select>
                </div>

                <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3.5 space-y-1 text-xs text-[#52525B]">
                    <div class="text-[#18181B]">Endpoint Webhook Mayar</div>
                    <code class="block text-[11px] text-[#C2410C] break-all">{{ url('/webhooks/qris/mayar') }}</code>
                    <div class="text-[11px] text-[#71717A]">Atau tambahkan parameter <code class="text-[#18181B]">?token=MAYAR_WEBHOOK_TOKEN</code> saat mendaftarkan URL Webhook di dashboard Mayar.</div>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                    Simpan Pengaturan
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
