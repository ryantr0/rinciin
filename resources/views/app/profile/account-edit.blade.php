<x-layouts.app title="Detail Profil Akun" activeMenu="profile" headerTitle="Detail Profil Akun" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <h2 class="font-normal text-lg text-[#18181B]">Detail Profil Akun</h2>
                <p class="text-xs text-[#71717A] leading-relaxed">Atur foto profil akun, nama pemilik, dan alamat email untuk akun Anda.</p>
            </div>

            <form method="POST"
                  action="{{ route('app.profile.update') }}"
                  enctype="multipart/form-data"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Profil?"
                  data-swal-text="Data profil akun Anda akan langsung diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')

                {{-- Foto Profil Akun --}}
                <div class="flex flex-wrap items-center gap-4 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7]">
                    @if ($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="{{ $user->displayName() }}" class="w-14 h-14 rounded-full object-cover border border-[#FED7AA] shrink-0">
                    @else
                        <span class="w-14 h-14 rounded-full bg-[#EA580C] text-white text-base font-medium flex items-center justify-center shrink-0">{{ $user->initials() }}</span>
                    @endif
                    <div class="flex-1 min-w-[200px] space-y-1.5">
                        <label class="block text-xs font-medium text-[#18181B]">Foto Profil Akun</label>
                        <input type="file" name="avatar" accept="image/*" data-rinciin-compress-image="avatar"
                               class="block w-full text-xs text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
                        <p data-rinciin-compress-status class="text-[11px] text-[#71717A]">Foto ukuran besar otomatis diperkecil agar hemat penyimpanan.</p>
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
                    <input type="text" name="full_name_optional" value="{{ old('full_name_optional', $user->full_name_optional) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Email (Opsional)</label>
                    <input type="email" name="email_optional" value="{{ old('email_optional', $user->email_optional) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nomor Telepon / WhatsApp</label>
                    <div class="flex items-center h-11 rounded-xl border border-[#E4E4E7] bg-[#F4F4F5] px-3.5 text-sm font-medium text-[#52525B]">
                        {{ $user->formattedWhatsapp() }}
                    </div>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer">
                    Simpan Perubahan Profil
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
