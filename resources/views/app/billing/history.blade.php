<x-layouts.app title="Riwayat Tagihan" activeMenu="profile" headerTitle="Riwayat Tagihan" :backUrl="route('app.profile.edit')">
    <div class="max-w-3xl mx-auto bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-normal text-lg text-[#18181B]">Riwayat Pembayaran Langganan</h2>
                <p class="text-xs text-[#71717A]">Catatan seluruh tagihan paket langganan akun Anda.</p>
            </div>
            <a href="{{ route('app.billing.paywall', ['renew' => 1]) }}" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-normal inline-flex items-center shrink-0">Upgrade / Perpanjang</a>
        </div>

        @if ($subscriptions->isEmpty())
            <x-empty-state title="Belum ada riwayat tagihan" description="Saat Anda mengaktifkan paket Pro mulai Rp 24.999/bulan, struk tagihan akan tersimpan di sini." ctaLabel="Aktifkan Pro Sekarang" :ctaHref="route('app.billing.paywall')" />
        @else
            <div class="divide-y divide-[#E4E4E7]">
                @foreach ($subscriptions as $sub)
                    <div class="py-4 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <x-billing.channel-badge :code="$sub->payment_method" />
                            <div class="min-w-0">
                                <div class="font-normal text-sm text-[#18181B] truncate">{{ $sub->invoice_code }} · {{ $sub->planDisplayLabel() }}</div>
                                <div class="text-xs text-[#71717A] truncate">{{ $sub->created_at->translatedFormat('d M Y H:i') }} · {{ $sub->channelLabel() }}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <span class="font-normal text-sm tabular-nums">@rupiah($sub->amount_idr)</span>
                            @if ($sub->status->value === 'paid')
                                <span class="px-2.5 py-1 rounded-full text-xs font-normal bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">LUNAS</span>
                            @elseif ($sub->status->value === 'pending')
                                <a href="{{ route('app.billing.qris.show', $sub) }}" class="px-3 py-1 rounded-full text-xs font-normal bg-[#EA580C] text-white">Lanjut Bayar</a>
                            @else
                                <span class="px-2.5 py-1 rounded-full text-xs font-normal bg-[#F4F4F5] text-[#71717A]">{{ strtoupper($sub->status->value) }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
