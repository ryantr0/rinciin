<x-layouts.app title="Pembayaran Berhasil" activeMenu="calculator" headerTitle="Langganan Aktif">
    @php
        $planDisplay = $subscription->planDisplayLabel();
        $isTrialBonus = $currentUser->isTrialUnlockActive();
    @endphp
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-6 sm:p-8 space-y-6 text-center">
        <div class="w-16 h-16 rounded-full bg-[#FFF7ED] border-2 border-[#EA580C] mx-auto flex items-center justify-center text-[#EA580C]">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>

        <div>
            <h2 class="text-2xl font-normal text-[#18181B]">Pembayaran Berhasil!</h2>
            <p class="text-sm text-[#71717A] mt-1">Paket {{ $currentUser->planTierLabel() }} untuk akun {{ $currentUser->displayName() }} sudah aktif.</p>
        </div>

        <div class="rinciin-orange-card rounded-3xl p-5 text-white text-left space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="rinciin-logo-plate w-7 h-7 rounded-lg bg-white p-1 flex items-center justify-center">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-normal text-sm">{{ $planDisplay }}</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white text-[#C2410C] text-[10px] font-normal">AKTIF</span>
            </div>
            <div class="text-2xl font-normal">{{ $currentUser->planTierLabel() }}</div>
            <div class="flex items-center justify-between text-xs opacity-90">
                <span>Berlaku s/d {{ ($currentUser->pro_expires_at ?? $subscription->expires_at)?->translatedFormat('d M Y') }}</span>
                <span>{{ $subscription->channelLabel() }} · @rupiah($subscription->amount_idr)</span>
            </div>
        </div>

        @if ($isTrialBonus && $currentUser->trial_unlock_ends_at)
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 text-left space-y-1 text-xs text-[#C2410C]">
                <div>Bonus Free Offer 7 Hari Full Akses Aktif!</div>
                <div class="text-[#52525B]">Sampai {{ $currentUser->trial_unlock_ends_at->translatedFormat('d M Y') }}, Anda bebas menikmati Rincian HPP Lengkap, Arus Kas &amp; Unlimited Toko tanpa biaya tambahan.</div>
            </div>
        @endif

        <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 text-left space-y-2 text-xs">
            <div class="font-normal text-[#18181B]">Status Akses Saat Ini</div>
            <div class="flex justify-between"><span>Hitung Cepat &amp; Menu</span><span class="font-normal text-[#C2410C]">Aktif Unlimited</span></div>
            <div class="flex justify-between"><span>Penjualan &amp; Pendapatan</span><span class="font-normal text-[#C2410C]">Aktif</span></div>
            <div class="flex justify-between"><span>Rincian HPP &amp; Arus Kas</span><span class="font-normal text-[#C2410C]">{{ in_array($currentUser->effectivePlanTier(), ['pro_plus', 'pro_max'], true) ? ($isTrialBonus ? 'Aktif (Trial 7 Hari)' : 'Aktif') : 'Paket Pro+ / Pro Max' }}</span></div>
        </div>

        <div class="space-y-2.5">
            <a href="{{ route('app.calculator.index') }}" class="w-full h-13 rounded-2xl bg-[#EA580C] text-white font-normal text-base flex items-center justify-center">
                Mulai Hitung Harga Jual
            </a>
            <a href="{{ route('app.products.index') }}" class="w-full h-12 rounded-2xl border border-[#E4E4E7] text-sm font-normal text-[#52525B] flex items-center justify-center">
                Tambah Menu Pertama
            </a>
        </div>
    </div>
    @if (!empty($purchasePixelEvent) && is_array($purchasePixelEvent))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var ev = @js($purchasePixelEvent);
                window.rinciinTrackEvent?.(ev.event, ev);
            });
        </script>
    @endif
</x-layouts.app>
