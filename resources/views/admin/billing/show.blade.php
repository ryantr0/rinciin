<x-layouts.admin :title="'Detail Tagihan - '.$subscription->invoice_code" activeTab="billing" :backUrl="route('admin.billing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4 text-sm">
            <div class="flex items-center justify-between gap-2">
                <h1 class="font-extrabold text-lg text-[#18181B]">Struk &amp; Detail Tagihan QRIS</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $subscription->status->value === 'paid' ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : ($subscription->status->value === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-[#F4F4F5] text-[#71717A]') }}">
                    {{ strtoupper($subscription->status->value) }}
                </span>
            </div>

            <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Order ID</span><strong>{{ $subscription->invoice_code }}</strong></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Merchant</span><strong>{{ $subscription->user?->displayName() }}</strong></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">WhatsApp</span><strong>{{ $subscription->user?->formattedWhatsapp() }}</strong></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Nominal</span><strong>@rupiah($subscription->amount_idr)</strong></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Gateway</span><strong>{{ strtoupper($subscription->gateway_provider) }}</strong></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Waktu Lunas</span><strong>{{ $subscription->paid_at?->translatedFormat('d M Y H:i') ?? '-' }}</strong></div>
                @if ($subscription->verifiedByAdmin)
                    <div class="flex justify-between gap-2"><span class="text-[#71717A]">Diverifikasi Oleh</span><strong>{{ $subscription->verifiedByAdmin->name }}</strong></div>
                @endif
            </div>

            <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#52525B]">
                <div class="font-bold text-[#18181B] mb-1">Catatan Verifikasi</div>
                <div>{{ $subscription->verification_note ?: '-' }}</div>
            </div>

            @if ($subscription->status->value === 'pending')
                <a href="{{ route('admin.billing.approve.form', $subscription) }}"
                   class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold flex items-center justify-center">
                    Konfirmasi Lunas Sekarang
                </a>
            @endif
        </div>
    </div>
</x-layouts.admin>
