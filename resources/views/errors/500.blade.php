<x-layouts.docs title="Gangguan Sementara (500) - Rinciin">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FECACA] p-8 text-center space-y-4">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">500 · Gangguan Sistem</span>
        <h1 class="text-2xl font-extrabold text-[#18181B]">Maaf, ada kendala sementara</h1>
        <p class="text-sm text-[#52525B]">Data warung dan catatan Anda tetap aman. Coba muat ulang sebentar lagi atau hubungi Pusat Bantuan.</p>
        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="{{ route('landing') }}" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold inline-flex items-center">Muat Ulang</a>
            <a href="{{ route('support.index') }}" class="h-11 px-5 rounded-xl border border-[#E4E4E7] text-[#52525B] text-sm font-semibold inline-flex items-center">Pusat Bantuan</a>
        </div>
    </div>
</x-layouts.docs>
