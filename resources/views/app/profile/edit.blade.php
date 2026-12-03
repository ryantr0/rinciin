<x-layouts.app title="Profil & Pengaturan Akun" activeMenu="profile" headerTitle="Profil & Pengaturan Akun" :backUrl="route('app.calculator.index')" headerBadge="Dibuka dari Header · Non-Sidebar">
    <div x-data="{ addBusinessModal: false, renameBusiness: null }" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- Left Column: Multi-Profil Switcher + Form Data Akun --}}
        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-6">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-extrabold text-base text-[#18181B]">Kelola & Tambah Profil Usaha</h2>
                    <button type="button" @click="addBusinessModal = true" class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold cursor-pointer">
                        + Tambah Profil Usaha
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach ($profiles as $prof)
                        <div class="rounded-2xl border p-3.5 flex flex-col justify-between gap-2 {{ $prof->id === $activeProfile->id ? 'border-2 border-[#EA580C] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-[#FAFAFA]' }}">
                            <div>
                                <div class="font-bold text-sm text-[#18181B]">{{ $prof->business_name_optional }}</div>
                                <div class="text-xs font-semibold {{ $prof->id === $activeProfile->id ? 'text-[#C2410C]' : 'text-[#71717A]' }}">
                                    {{ $prof->id === $activeProfile->id ? 'Sedang Aktif' : 'Cabang / Profil' }}
                                </div>
                            </div>
                            <div class="flex items-center gap-2 pt-1">
                                @if ($prof->id !== $activeProfile->id)
                                    <form method="POST" action="{{ route('app.profile.businesses.switch', $prof) }}">
                                        @csrf
                                        <button type="submit" class="text-xs font-bold text-[#EA580C] hover:underline cursor-pointer">Pilih Usaha Ini</button>
                                    </form>
                                @endif
                                <button type="button" @click="renameBusiness = { id: {{ $prof->id }}, name: @js($prof->business_name_optional) }" class="text-xs font-semibold text-[#18181B] hover:underline cursor-pointer">Ubah Nama</button>
                                @if ($profiles->count() > 1)
                                    <form method="POST" action="{{ route('app.profile.businesses.destroy', $prof) }}" onsubmit="return confirm('Hapus cabang usaha ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-[#18181B] hover:underline cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="border-t border-[#E4E4E7] pt-5 space-y-4">
                <h2 class="font-medium text-[15px] text-[#18181B]">Data Akun &amp; Bisnis (Lengkapi Opsional)</h2>

                <form method="POST" action="{{ route('app.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf @method('PUT')

                    {{-- Foto Profil --}}
                    <div class="flex flex-wrap items-center gap-4 p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" alt="{{ $user->displayName() }}" class="w-14 h-14 rounded-full object-cover border border-[#FED7AA] shrink-0">
                        @else
                            <span class="w-14 h-14 rounded-full bg-[#EA580C] text-white text-base font-medium flex items-center justify-center shrink-0">{{ $user->initials() }}</span>
                        @endif
                        <div class="flex-1 min-w-[200px] space-y-1.5">
                            <label class="block text-xs font-medium text-[#18181B]">Foto Profil Usaha / Pemilik</label>
                            <input type="file" name="avatar" accept="image/png,image/jpeg,image/webp"
                                   class="block w-full text-xs text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
                            @if ($user->avatarUrl())
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#71717A] cursor-pointer">
                                    <input type="checkbox" name="remove_avatar" value="1" class="rounded border-[#E4E4E7] text-[#EA580C]">
                                    <span>Hapus foto profil saat ini</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nama Lengkap (Opsional)</label>
                        <input type="text" name="full_name_optional" value="{{ old('full_name_optional', $user->full_name_optional) }}" placeholder="Sari Wulandari"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Email (Opsional)</label>
                        <input type="email" name="email_optional" value="{{ old('email_optional', $user->email_optional) }}" placeholder="busari@warungbusari.id"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#18181B] mb-1.5">Nama Bisnis (Opsional)</label>
                        <input type="text" name="business_name_optional" required value="{{ old('business_name_optional', $activeProfile->business_name_optional) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#EA580C] text-sm font-normal outline-none">
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nomor Telepon / WhatsApp</label>
                        <div class="flex items-center h-11 rounded-xl border border-[#E4E4E7] bg-[#F4F4F5] px-3.5 text-sm font-medium text-[#52525B]">
                            {{ $user->formattedWhatsapp() }}
                        </div>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm cursor-pointer">
                        Simpan Perubahan Profil
                    </button>
                </form>

                <div class="rounded-2xl bg-[#F4F4F5] p-3.5 text-xs text-[#52525B] text-center">
                    Halaman profil hanya dibuka dari tombol Profil di header atas, supaya 4 menu utama tetap ringkas.
                </div>
            </div>
        </div>

        {{-- Right Column: Produk Bisnis Lainnya (STRICTLY Profile Only) + Subscription Status + Logout --}}
        <div class="lg:col-span-5 space-y-5">
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-extrabold text-base text-[#18181B]">Produk Bisnis Lainnya</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Ekosistem Kami</span>
                </div>
                <p class="text-xs text-[#71717A]">Lengkapi operasional usaha Anda dengan produk lain yang saling melengkapi:</p>

                <a href="https://flustra.id" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] transition">
                    <div class="flex items-center gap-3">
                        <img src="/images/ecosystems/flustra.jpg" alt="Flustra.id" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">flustra.id</div>
                            <div class="text-xs text-[#71717A]">Catat keuangan pribadi &amp; usaha</div>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-[#FED7AA] text-xs font-medium text-[#C2410C]">Buka flustra.id ↗</span>
                </a>

                <a href="https://pesanvo.com" target="_blank" rel="noopener" class="flex items-center justify-between gap-3 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] transition">
                    <div class="flex items-center gap-3">
                        <img src="/images/ecosystems/pesanvo.png" alt="Pesanvo.com" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                        <div>
                            <div class="font-medium text-sm text-[#18181B]">pesanvo.com</div>
                            <div class="text-xs text-[#71717A]">Bisnis CRM, data pelanggan &amp; follow-up</div>
                        </div>
                    </div>
                    <span class="px-3 py-1.5 rounded-xl bg-white border border-[#E4E4E7] text-xs font-medium text-[#18181B]">Buka pesanvo.com ↗</span>
                </a>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-base text-[#18181B]">Status Langganan & Keluar Akun</h3>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-sm text-[#18181B]">
                            {{ $user->isProActive() ? 'Rinciin Unlimited (Rp 12.000/bulan)' : 'Paket Uji Coba Gratis (2x Hitung)' }}
                        </div>
                        <div class="text-xs text-[#C2410C]">
                            {{ $user->isProActive() ? 'Aktif sampai '.($user->pro_expires_at?->translatedFormat('d M Y') ?? '-') : 'Aktifkan QRIS untuk akses semua menu' }}
                        </div>
                    </div>
                    <a href="{{ $user->isProActive() ? route('app.billing.history') : route('app.billing.paywall') }}"
                       class="px-3 py-1.5 rounded-xl bg-[#EA580C] text-white text-xs font-bold shrink-0">
                        {{ $user->isProActive() ? 'Riwayat' : 'Upgrade' }}
                    </a>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] text-[#DC2626] font-bold text-sm cursor-pointer">
                        Keluar dari Akun (Logout)
                    </button>
                </form>
            </div>
        </div>

        {{-- GAP-09 Modal Tambah Profil Usaha --}}
        <div x-show="addBusinessModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="addBusinessModal = false" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Tambah Profil Usaha Baru</h3>
                <p class="text-xs text-[#71717A]">Langganan Pro Anda langsung berlaku untuk semua profil usaha baru.</p>
                <form method="POST" action="{{ route('app.profile.businesses.store') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold mb-1">Nama Cabang / Usaha</label>
                        <input type="text" name="business_name_optional" required placeholder="Contoh: Kopi Sebelah" class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] font-bold focus:border-[#EA580C] outline-none">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="addBusinessModal = false" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold">Batal</button>
                        <button type="submit" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold">Buat & Aktifkan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- GAP-09 Modal Ubah Nama Cabang --}}
        <div x-show="renameBusiness" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="renameBusiness = null" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Ubah Nama Usaha</h3>
                <template x-if="renameBusiness">
                    <form method="POST" :action="`/app/profil/usaha/${renameBusiness.id}`" class="space-y-4">
                        @csrf @method('PUT')
                        <input type="text" name="business_name_optional" x-model="renameBusiness.name" required class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] font-bold focus:border-[#EA580C] outline-none">
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="renameBusiness = null" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold">Batal</button>
                            <button type="submit" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold">Simpan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-layouts.app>
