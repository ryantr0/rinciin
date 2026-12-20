<x-layouts.admin :title="'Detail Tagihan '.$subscription->invoice_code" activeTab="billing" headerTitle="Struk & Detail Tagihan {{ $subscription->invoice_code }}" :backUrl="route('admin.billing.index')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4 text-sm">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-lg font-normal text-[#18181B]">Struk &amp; Detail Tagihan</h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ $subscription->status->value === 'paid' ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : ($subscription->status->value === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-[#F4F4F5] text-[#71717A]') }}">
                    {{ strtoupper($subscription->status->value) }}
                </span>
            </div>

            <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Order ID</span><span class="text-[#18181B]">{{ $subscription->invoice_code }}</span></div>
                <div class="flex justify-between gap-2">
                    <span class="text-[#71717A]">Merchant</span>
                    @if ($subscription->user)
                        <a href="{{ route('admin.merchants.show', $subscription->user) }}" class="text-[#EA580C] hover:underline">{{ $subscription->user->displayName() }}</a>
                    @else
                        <span>-</span>
                    @endif
                </div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">WhatsApp</span><span>{{ $subscription->user?->formattedWhatsapp() ?? '-' }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Nominal Tagihan</span><span class="tabular-nums text-[#18181B]">@rupiah($subscription->amount_idr)</span></div>
                @if ($subscription->discount_idr > 0 || $subscription->promoCode)
                    <div class="flex justify-between gap-2"><span class="text-[#71717A]">Diskon Promo ({{ $subscription->promoCode?->code ?? 'PROMO' }})</span><span class="text-[#15803D] tabular-nums">-@rupiah($subscription->discount_idr)</span></div>
                @endif
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Paket &amp; Durasi</span><span class="text-[#18181B]">{{ $subscription->planDisplayLabel() }} ({{ (int) $subscription->duration_days }} hari)</span></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Gateway &amp; Channel</span><span class="text-right">{{ strtoupper($subscription->gateway_provider) }} · {{ $subscription->channelLabel() }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A] shrink-0">Ref / Tx Gateway</span><span class="text-xs font-mono text-[#52525B] break-all min-w-0 text-right">{{ $subscription->gateway_transaction_id ?: ($subscription->gateway_reference ?: '-') }}</span></div>
                <div class="flex justify-between gap-2"><span class="text-[#71717A]">Waktu Lunas</span><span>{{ $subscription->paid_at?->translatedFormat('d M Y H:i') ?? '-' }}</span></div>
                @if ($subscription->verifiedByAdmin)
                    <div class="flex justify-between gap-2"><span class="text-[#71717A]">Diverifikasi Oleh</span><span>{{ $subscription->verifiedByAdmin->name }}</span></div>
                @endif
            </div>

            <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#52525B]">
                <div class="text-[#18181B] mb-1">Catatan Verifikasi</div>
                <div>{{ $subscription->verification_note ?: '-' }}</div>
            </div>

            <div class="flex flex-wrap gap-2 pt-1">
                @if ($subscription->status->value === 'pending')
                    <form method="POST" action="{{ route('admin.billing.reconcile-single', $subscription) }}" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full h-11 rounded-xl bg-white border border-[#FED7AA] text-[#C2410C] text-xs cursor-pointer">
                            Cek Status ke Gateway
                        </button>
                    </form>
                    @if (auth('admin')->user()?->isSuperadmin())
                        <a href="{{ route('admin.billing.approve.form', $subscription) }}"
                           class="flex-1 h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs flex items-center justify-center">
                            Konfirmasi Lunas
                        </a>
                    @endif
                @endif
                <form method="POST" action="{{ route('admin.billing.resend', $subscription) }}" class="w-full">
                    @csrf
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#16A34A] text-xs text-[#52525B] cursor-pointer">
                        Kirim Notifikasi / Struk Ulang via WA
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-layouts.admin>
