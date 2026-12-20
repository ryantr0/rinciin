<x-layouts.admin :title="'Konfirmasi Lunas '.$subscription->invoice_code" activeTab="billing" headerTitle="Konfirmasi Pembayaran Lunas" :backUrl="route('admin.billing.show', $subscription)">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-6 space-y-4">
            <h2 class="text-lg font-normal text-[#18181B]">Konfirmasi Pembayaran Lunas Manual</h2>
            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1 text-xs">
                <div>Tagihan: <span class="text-[#18181B]">{{ $subscription->invoice_code }}</span></div>
                <div>Paket: <span class="text-[#18181B]">{{ $subscription->planDisplayLabel() }} ({{ (int) $subscription->duration_days }} hari)</span></div>
                <div>Channel: <span class="text-[#18181B]">{{ strtoupper($subscription->gateway_provider) }} · {{ $subscription->channelLabel() }}</span></div>
                <div>Merchant: <span class="text-[#18181B]">{{ $subscription->user?->displayName() }}</span> ({{ $subscription->user?->formattedWhatsapp() }})</div>
                <div>Nominal: <span class="text-[#18181B] tabular-nums">@rupiah($subscription->amount_idr)</span></div>
            </div>

            <form method="POST" action="{{ route('admin.billing.approve', $subscription) }}" class="space-y-4">
                @csrf
                <div class="space-y-1">
                    <label for="verification_note" class="block text-xs text-[#52525B]">Nomor Referensi Mutasi / Catatan Verifikasi</label>
                    <input id="verification_note" type="text" name="verification_note" required value="{{ old('verification_note', old('reason_note')) }}"
                           class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                    Aktifkan {{ $subscription->planDisplayLabel() }} ({{ (int) $subscription->duration_days }} Hari) Sekarang
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
