@php
    $tutorialSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'HowTo',
        'name' => 'Tutorial Lengkap Penggunaan Rinciin',
        'description' => 'Panduan lengkap cara memakai Rinciin: masuk WhatsApp, atur profil toko, hitung HPP, kalkulator harga jual ShopeeFood/GrabFood/GoFood/Maxim, pencatatan penjualan, refund, dan arus kas.',
        'inLanguage' => 'id-ID',
    ];
@endphp
<x-layouts.public
    title="Tutorial Lengkap Rinciin"
    description="Panduan langkah demi langkah memakai Rinciin dari daftar WhatsApp, input menu dan HPP, hitung cepat 4 platform, catat penjualan, hingga arus kas harian."
    :schema="$tutorialSchema">

    <div class="min-h-screen flex flex-col bg-[#FAFAFA] text-[#18181B]">
        {{-- Sticky Clean Public Header --}}
        <header class="sticky top-0 z-40 bg-[#FFFFFF]/95 backdrop-blur border-b border-[#E4E4E7]">
            <div class="max-w-6xl mx-auto px-4 lg:px-8 h-16 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <a href="{{ route('landing') }}" class="flex items-center gap-2 shrink-0">
                        <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] flex items-center justify-center p-1 shadow-xs">
                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                        </span>
                        <span class="font-medium text-base tracking-tight text-[#18181B]">Rinciin</span>
                    </a>
                    <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-medium text-[#C2410C] whitespace-nowrap">Tutorial</span>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('landing') }}"
                       class="hidden sm:inline-flex items-center justify-center h-9 px-3.5 rounded-full border border-[#E4E4E7] bg-white hover:bg-[#FAFAFA] text-xs font-medium text-[#52525B] transition whitespace-nowrap">
                        Kembali ke Beranda
                    </a>
                    <a href="{{ auth()->check() ? route('app.calculator.index') : route('login') }}"
                       class="inline-flex items-center justify-center h-9 px-4 rounded-full bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-medium transition whitespace-nowrap">
                        {{ auth()->check() ? 'Buka Aplikasi' : 'Login' }}
                    </a>
                </div>
            </div>
        </header>

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 lg:px-8 py-6 lg:py-8">
            @include('partials.tutorial-guide', ['inApp' => false])
        </main>

        <footer class="bg-white border-t border-[#E4E4E7] mt-auto">
            <div class="max-w-6xl mx-auto px-4 lg:px-8 py-5 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-[#71717A]">
                <div class="flex flex-wrap items-center gap-2">
                    <span>&copy; {{ date('Y') }} Rinciin · rinciin.com · Supported by Pradipa Group</span>
                </div>
                <div class="flex items-center gap-4">
                    <a href="{{ route('landing') }}" class="hover:text-[#EA580C]">Beranda</a>
                    <a href="{{ route('docs.index') }}" class="hover:text-[#EA580C]">Dokumentasi</a>
                    <a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Pusat Bantuan</a>
                </div>
            </div>
        </footer>
    </div>
</x-layouts.public>
