<x-layouts.auth title="Masuk Pakai WhatsApp - Rinciin">
    <div class="w-full max-w-4xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        {{-- Left Desktop Info Panel --}}
        <div class="hidden lg:flex lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-7 flex-col justify-between">
            <div class="space-y-5">
                <a href="{{ route('landing') }}" class="inline-flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                        <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                    </span>
                    <span class="font-extrabold text-xl">Rinciin</span>
                </a>
                <h2 class="text-2xl font-extrabold leading-tight text-[#18181B]">Masuk Sekali Pakai Nomor WhatsApp</h2>
                <p class="text-sm text-[#52525B] leading-relaxed">Langsung masuk tanpa kode OTP dan tanpa form daftar panjang. Nomor baru otomatis dibuatkan profil usaha.</p>
                <ul class="space-y-3 text-sm text-[#52525B] pt-2">
                    <li class="flex items-start gap-2.5"><span class="w-2 h-2 rounded-full bg-[#EA580C] mt-2 shrink-0"></span>Cukup masukkan nomor WhatsApp aktif lalu langsung masuk</li>
                    <li class="flex items-start gap-2.5"><span class="w-2 h-2 rounded-full bg-[#EA580C] mt-2 shrink-0"></span>Nomor baru langsung aktif otomatis tanpa tunggu OTP</li>
                    <li class="flex items-start gap-2.5"><span class="w-2 h-2 rounded-full bg-[#EA580C] mt-2 shrink-0"></span>Nama lengkap, email &amp; nama bisnis dilengkapi opsional di Profil</li>
                </ul>
            </div>

            <div class="pt-6 border-t border-[#E4E4E7] space-y-2">
                <div class="text-xs font-semibold text-[#71717A]">Platform didukung:</div>
                <div class="flex items-center gap-3">
                    @foreach ($platforms as $pl)
                        <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="h-6 object-contain">
                    @endforeach
                    <img src="/images/platforms/warung_icon.svg" alt="Offline" class="h-6 object-contain">
                </div>
            </div>
        </div>

        {{-- Right Direct Login Card --}}
        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 flex flex-col justify-between space-y-6">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <a href="{{ route('landing') }}" class="lg:hidden flex items-center gap-2">
                        <span class="w-9 h-9 rounded-xl bg-white border border-[#E4E4E7] p-1 flex items-center justify-center">
                            <img src="/images/rinciin/rinciin-icon-192.png" alt="Rinciin" class="w-full h-full object-contain">
                        </span>
                        <span class="font-extrabold text-lg">Rinciin</span>
                    </a>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Masuk Langsung WA</span>
                </div>

                <div>
                    <h1 class="text-2xl font-extrabold text-[#18181B]">Masuk Pakai WhatsApp</h1>
                    <p class="text-sm text-[#71717A] mt-1">Masukkan nomor telepon atau WhatsApp aktif Anda untuk langsung masuk ke aplikasi.</p>
                </div>

                {{-- Notice jika Kunci Akses Nomor WA Baru aktif --}}
                @if ($isLockedNewWa)
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 text-xs sm:text-sm text-[#991B1B]">
                        <span class="font-bold">Pendaftaran nomor baru sedang ditutup sementara.</span> Jika Anda sudah pernah masuk sebelumnya, silakan lanjut memasukkan nomor WhatsApp Anda.
                    </div>
                @endif

                @if ($pendingDemo)
                    <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#EA580C] text-white font-bold text-[10px] mb-1">DEMO SIAP DIBUKA</span>
                        <div class="font-bold text-[#18181B]">{{ $pendingDemo['platform_name'] ?? 'ShopeeFood' }} · {{ $pendingDemo['product_name'] ?? 'Ayam Geprek' }}</div>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-3.5 text-sm font-medium text-[#DC2626]">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('auth.login.direct') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="whatsapp_number" class="block text-sm font-bold text-[#18181B] mb-2">Nomor Telepon / WhatsApp</label>
                        <div class="flex items-center h-14 rounded-2xl border-2 border-[#EA580C] bg-white overflow-hidden focus-within:ring-2 focus-within:ring-[#FED7AA]">
                            <span class="px-4 h-full bg-[#F4F4F5] text-sm font-bold text-[#18181B] flex items-center border-r border-[#E4E4E7]">+62</span>
                            <input id="whatsapp_number"
                                   name="whatsapp_number"
                                   type="tel"
                                   inputmode="numeric"
                                   required
                                   autofocus
                                   value="{{ old('whatsapp_number') }}"
                                   placeholder="0812-8845-2190"
                                   class="w-full h-full px-4 text-base sm:text-lg font-bold text-[#18181B] outline-none">
                        </div>
                    </div>

                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C]">
                        <span class="font-bold">Langsung masuk tanpa kode OTP &amp; tanpa daftar.</span> Nama, email &amp; bisnis dilengkapi opsional di Profil.
                    </div>

                    <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-base transition cursor-pointer">
                        {{ $pendingDemo ? 'Masuk & Buka Hasil Demo' : 'Masuk Pakai WhatsApp' }}
                    </button>
                </form>

                <a href="{{ route('landing') }}" class="w-full h-11 rounded-2xl border border-[#E4E4E7] flex items-center justify-center text-sm font-semibold text-[#52525B] hover:border-[#EA580C]">
                    Kembali ke Landing Page
                </a>
            </div>
        </div>
    </div>
</x-layouts.auth>
