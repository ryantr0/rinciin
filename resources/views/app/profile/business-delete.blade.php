<x-layouts.app title="Hapus Cabang Usaha" activeMenu="profile" headerTitle="Hapus Cabang Usaha" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px] font-normal">KONFIRMASI HAPUS</span>
            <h2 class="font-normal text-lg text-[#DC2626]">Hapus Cabang "{{ $business->business_name_optional }}"?</h2>
            <p class="text-sm text-[#52525B] leading-relaxed">
                Profil cabang usaha ini beserta daftar menu dan catatannya akan dihapus dari akun Anda.
            </p>

            <form method="POST" action="{{ route('app.profile.businesses.destroy', $business) }}"
                  data-swal-confirm="delete"
                  data-swal-title="Hapus Cabang {{ $business->business_name_optional }}?"
                  data-swal-text="Profil cabang usaha ini beserta menu dan catatannya akan dihapus permanen."
                  data-swal-confirm-text="Ya, Hapus">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Ya, Hapus Cabang Usaha
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
