<x-layouts.auth title="Masuk Pakai WhatsApp - Rinciin">
    <main class="min-h-screen grid lg:grid-cols-2 relative overflow-x-hidden">
        {{-- Sisi Kiri: Brand & Ringkasan Nilai ala Pesanvo (Tanpa Gambar Background) --}}
        <div class="hidden lg:flex flex-col justify-between p-10 xl:p-14 bg-[#EA580C] text-white select-none">
            <div>
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-3">
                    <span class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shadow-xs">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <div class="flex flex-col">
                        <span class="text-lg font-medium tracking-tight text-white">Rinciin</span>
                        <span class="text-xs text-[#FFEDD5]">Kalkulator Harga &amp; Kas F&amp;B</span>
                    </div>
                </a>
            </div>

            <div class="my-auto py-8 max-w-md space-y-5">
                <h2 class="text-3xl xl:text-4xl font-bold leading-[1.15] tracking-tight text-white">
                    Semua hitungan jualan &amp; kas warung, satu akun.
                </h2>

                <p class="text-sm xl:text-base leading-relaxed text-[#FFF7ED]/90">
                    Cek harga jual ShopeeFood, GrabFood, GoFood, dan Maxim Food tanpa menebak. Pantau modal HPP per porsi, penjualan harian, hingga arus kas riil dari HP atau laptop.
                </p>

                <ul class="space-y-3 pt-2 text-sm text-[#FFF7ED]">
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">1</span>
                        <span>Langsung masuk cukup dengan nomor WhatsApp aktif, tanpa OTP.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">2</span>
                        <span>Semua 4 menu utama langsung terbuka untuk dicoba (2x gratis per fitur).</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center text-xs shrink-0 mt-0.5">3</span>
                        <span>Nama pemilik dan cabang usaha dilengkapi opsional kapan saja di Profil.</span>
                    </li>
                </ul>
            </div>

            <div class="text-xs text-[#FFEDD5]/85 flex flex-wrap items-center justify-between gap-2">
                <span>&copy; {{ date('Y') }} Rinciin · rinciin.com</span>
                <span>ShopeeFood · GrabFood · GoFood · Maxim</span>
            </div>
        </div>

        {{-- Sisi Kanan: Panel Form Login Bersih --}}
        <div class="relative flex flex-col justify-center min-h-screen bg-[#FFFFFF] p-6 sm:p-8 lg:p-10">
            {{-- Topbar Mobile --}}
            <div class="lg:hidden flex items-center justify-between gap-4 w-full mb-8">
                <a href="{{ route('landing') }}" class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="text-base font-medium text-[#18181B]">Rinciin</span>
                </a>
                <span class="px-2.5 py-1 rounded-full text-xs font-medium bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Tanpa OTP</span>
            </div>

            <div class="w-full max-w-[400px] mx-auto my-auto py-4">
                <div class="mb-6">
                    <h1 class="text-2xl font-medium tracking-tight text-[#18181B]">Selamat Datang</h1>
                    <p class="mt-1.5 text-sm text-[#71717A]">Masuk ke workspace Rinciin pakai nomor WhatsApp Anda.</p>
                </div>

                @if ($isLockedNewWa)
                    <div class="mb-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-xs sm:text-sm text-[#991B1B]">
                        <span class="font-medium">Pendaftaran nomor baru sedang ditutup sementara.</span> Nomor yang sudah pernah masuk tetap dapat langsung mengakses akun.
                    </div>
                @endif

                @if ($pendingDemo)
                    <div class="mb-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#EA580C] text-white font-medium text-[10px]">HASIL DEMO SIAP DIBUKA</span>
                        <div class="font-medium text-[#18181B]">{{ $pendingDemo['platform_name'] ?? 'ShopeeFood' }} · {{ $pendingDemo['product_name'] ?? 'Ayam Geprek' }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-sm text-[#DC2626]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('auth.login.direct') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="whatsapp_number" class="mb-1.5 block text-xs font-medium uppercase tracking-wider text-[#18181B]">
                            Nomor WhatsApp / Telepon
                        </label>
                        <div class="flex items-center h-12 rounded-xl border border-[#E4E4E7] focus-within:border-[#EA580C] focus-within:ring-2 focus-within:ring-[#FED7AA] bg-white overflow-hidden transition">
                            <span class="px-3.5 h-full bg-[#F4F4F5] text-sm font-medium text-[#52525B] flex items-center border-r border-[#E4E4E7]">+62</span>
                            <input id="whatsapp_number"
                                   name="whatsapp_number"
                                   type="tel"
                                   inputmode="numeric"
                                   required
                                   autofocus
                                   value="{{ old('whatsapp_number') }}"
                                   placeholder="0812-8845-2190"
                                   class="w-full h-full px-3.5 text-sm sm:text-[15px] font-normal text-[#18181B] outline-none">
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3.5 py-2.5 text-xs text-[#C2410C]">
                        Nomor baru otomatis aktif &amp; langsung masuk tanpa kode OTP.
                    </div>

                    <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer">
                        {{ $pendingDemo ? 'Masuk & Buka Hasil Demo' : 'Masuk Pakai WhatsApp' }}
                    </button>
                </form>

                <div class="mt-6 pt-5 border-t border-[#E4E4E7]">
                    <a href="{{ route('landing') }}"
                       class="inline-flex w-full h-11 items-center justify-center gap-2 rounded-xl border border-[#E4E4E7] bg-white text-sm font-medium text-[#18181B] hover:border-[#EA580C] transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                        <span>Kembali ke Website</span>
                    </a>
                </div>

                <div class="mt-5 flex items-center justify-center gap-3 text-xs text-[#71717A]">
                    <a href="{{ route('legal.privacy') }}" class="hover:text-[#EA580C]">Privasi</a>
                    <span>·</span>
                    <a href="{{ route('legal.terms') }}" class="hover:text-[#EA580C]">Syarat</a>
                    <span>·</span>
                    <a href="{{ route('support.index') }}" class="hover:text-[#EA580C]">Bantuan</a>
                </div>
            </div>
        </div>
    </main>
</x-layouts.auth>
