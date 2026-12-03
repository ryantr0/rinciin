<x-layouts.app title="Pembayaran Berhasil" activeMenu="calculator" headerTitle="Status Aktif Unlimited">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-6 sm:p-8 space-y-6 text-center">
        <div class="w-16 h-16 rounded-full bg-[#FFF7ED] border-2 border-[#EA580C] mx-auto flex items-center justify-center text-[#EA580C]">
            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>

        <div>
            <h2 class="text-2xl font-normal text-[#18181B]">Pembayaran Berhasil!</h2>
            <p class="text-sm text-[#71717A] mt-1">Akun {{ $currentUser->displayName() }} sudah aktif tanpa batas.</p>
        </div>

        <div class="rinciin-orange-card rounded-3xl p-5 text-white text-left space-y-3">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="rinciin-logo-plate w-7 h-7 rounded-lg bg-white p-1 flex items-center justify-center">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-normal text-sm">Rinciin Unlimited</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-white text-[#C2410C] text-[10px] font-normal">AKTIF</span>
            </div>
            <div class="text-2xl font-normal">Tanpa Batas</div>
            <div class="flex items-center justify-between text-xs opacity-90">
                <span>Berlaku s/d {{ $subscription->expires_at?->translatedFormat('d M Y') }}</span>
                <span>QRIS · @rupiah($subscription->amount_idr)</span>
            </div>
        </div>

        <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 text-left space-y-2 text-xs">
            <div class="font-normal text-[#18181B]">Status Akun</div>
            <div class="flex justify-between"><span>Hitung Cepat</span><span class="font-normal text-[#C2410C]">Unlimited</span></div>
            <div class="flex justify-between"><span>Tambah Menu &amp; HPP</span><span class="font-normal text-[#C2410C]">Aktif</span></div>
            <div class="flex justify-between"><span>Penjualan & Arus Kas Detail</span><span class="font-normal text-[#C2410C]">Aktif</span></div>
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
</x-layouts.app>
