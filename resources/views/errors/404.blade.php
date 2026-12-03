<x-layouts.docs title="Halaman Tidak Ditemukan (404) - Rinciin">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#E4E4E7] p-8 text-center space-y-4">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">404 · Tidak Ditemukan</span>
        <h1 class="text-2xl font-extrabold text-[#18181B]">Halaman yang Anda cari tidak ada</h1>
        <p class="text-sm text-[#52525B]">Mungkin tautan sudah berpindah atau salah ketik. Silakan kembali ke halaman utama atau buka kalkulator Rinciin.</p>
        <div class="flex flex-wrap justify-center gap-3 pt-2">
            <a href="{{ route('landing') }}" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold inline-flex items-center">Halaman Depan</a>
            <a href="{{ route('docs.index') }}" class="h-11 px-5 rounded-xl border border-[#E4E4E7] text-[#52525B] text-sm font-semibold inline-flex items-center">Buka Panduan</a>
        </div>
    </div>
</x-layouts.docs>
