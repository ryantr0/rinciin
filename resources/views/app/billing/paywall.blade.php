<x-layouts.app title="Buka Akses Tanpa Batas" activeMenu="calculator" headerTitle="Langganan Rinciin Unlimited" :backUrl="route('app.calculator.index')">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-2">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">
                {{ $reason === 'quota_exceeded' ? "Jatah Gratis {$featureLabel} Habis ({$quotaUsed}/{$quotaLimit})" : 'Aktifkan Rinciin Unlimited' }}
            </span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#18181B]">Buka Akses Tanpa Batas</h2>
            <p class="text-sm text-[#71717A]">Hitung dan simpan semua menu, Rincian HPP, Penjualan &amp; Arus Kas unlimited.</p>
        </div>

        <div class="rinciin-orange-card rounded-3xl p-6 text-white space-y-1.5">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-white text-[#C2410C] text-[10px] font-extrabold uppercase">Paket Bulanan</span>
            <div class="flex items-baseline gap-2">
                <span class="text-4xl font-extrabold tabular-nums">@rupiah($priceIdr)</span>
                <span class="text-sm font-semibold opacity-90">/ bulan</span>
            </div>
            <div class="text-xs opacity-90">Bayar pakai QRIS · Berlaku untuk semua cabang usaha Anda</div>
        </div>

        <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-5 space-y-3">
            <div class="text-sm font-bold text-[#18181B]">Yang Anda Dapatkan:</div>
            <ul class="space-y-2.5 text-sm text-[#52525B]">
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-xs font-bold">✓</span>
                    <span>Hitung Cepat 4 Platform & Campaign unlimited</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-xs font-bold">✓</span>
                    <span>Rincian HPP bahan & kemasan lengkap per produk</span>
                </li>
                <li class="flex items-center gap-2.5">
                    <span class="w-5 h-5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-xs font-bold">✓</span>
                    <span>Catat penjualan harian, refund & arus kas per satuan</span>
                </li>
            </ul>
        </div>

        <form method="POST" action="{{ route('app.billing.qris.create') }}" class="space-y-3">
            @csrf
            <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-base transition cursor-pointer">
                Bayar @rupiah($priceIdr) via QRIS
            </button>
            <a href="{{ route('app.products.index') }}" class="w-full h-12 rounded-2xl border border-[#E4E4E7] flex items-center justify-center text-sm font-semibold text-[#52525B] hover:border-[#EA580C]">
                Nanti Dulu
            </a>
        </form>
    </div>
</x-layouts.app>
