<x-layouts.docs title="Status Sistem Operasional - Rinciin">
    <div class="max-w-2xl mx-auto bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-[#18181B]">Status Layanan Rinciin</h1>
                <p class="text-sm text-[#71717A] mt-1">Pemantauan langsung layanan utama rinciin.com</p>
            </div>
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-bold {{ $dbOk ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                <span class="w-2 h-2 rounded-full {{ $dbOk ? 'bg-[#EA580C]' : 'bg-[#DC2626]' }}"></span>
                {{ $dbOk ? 'Operasional Normal' : 'Ada Gangguan' }}
            </span>
        </div>

        <div class="divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="font-bold text-[#18181B]">Database & Kalkulator Harga</div>
                    <div class="text-xs text-[#71717A]">Penyimpanan produk, HPP, penjualan & arus kas</div>
                </div>
                <span class="font-semibold {{ $dbOk ? 'text-[#C2410C]' : 'text-[#DC2626]' }}">{{ $dbOk ? 'Normal' : 'Terputus' }}</span>
            </div>
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="font-bold text-[#18181B]">Notifikasi WhatsApp Gateway</div>
                    <div class="text-xs text-[#71717A]">Pengiriman pengingat langganan &amp; struk QRIS</div>
                </div>
                <span class="font-semibold text-[#C2410C]">{{ $waLabel }}</span>
            </div>
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="font-bold text-[#18181B]">Pembayaran QRIS</div>
                    <div class="text-xs text-[#71717A]">Aktivasi paket Pro bulanan</div>
                </div>
                <span class="font-semibold text-[#C2410C]">Aktif ({{ strtoupper($qrisGateway) }})</span>
            </div>
        </div>

        <a href="{{ route('landing') }}" class="inline-flex h-11 px-5 rounded-xl border border-[#E4E4E7] items-center text-sm font-semibold text-[#52525B] hover:border-[#EA580C]">
            Kembali ke Halaman Depan
        </a>
    </div>
</x-layouts.docs>
