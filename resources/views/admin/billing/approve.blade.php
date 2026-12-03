<x-layouts.admin :title="'Konfirmasi Lunas - '.$subscription->invoice_code" activeTab="billing" :backUrl="route('admin.billing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-6 space-y-4">
            <h1 class="font-extrabold text-lg text-[#18181B]">Konfirmasi Pembayaran QRIS Lunas</h1>
            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1 text-xs">
                <div>Tagihan: <strong>{{ $subscription->invoice_code }}</strong></div>
                <div>Merchant: <strong>{{ $subscription->user?->displayName() }}</strong> ({{ $subscription->user?->formattedWhatsapp() }})</div>
                <div>Nominal: <strong>@rupiah($subscription->amount_idr)</strong></div>
            </div>

            <form method="POST" action="{{ route('admin.billing.approve', $subscription) }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">Nomor Referensi Mutasi / Catatan Verifikasi</label>
                    <input type="text" name="reason_note" required value="{{ old('reason_note') }}" placeholder="Contoh: Mutasi QRIS masuk Rp 12.000 terverifikasi"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-bold cursor-pointer">
                    Aktifkan Pro Sekarang
                </button>
            </form>
        </div>
    </div>
</x-layouts.admin>
