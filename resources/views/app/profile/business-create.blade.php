<x-layouts.app title="Tambah Profil Usaha Baru" activeMenu="profile" headerTitle="Tambah Profil Usaha" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <h2 class="font-normal text-lg text-[#18181B]">Tambah Profil Usaha Baru</h2>
            <p class="text-xs text-[#71717A] leading-relaxed">Langganan Pro Anda langsung berlaku untuk semua profil cabang atau usaha baru.</p>

            <form method="POST" action="{{ route('app.profile.businesses.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nama Cabang / Usaha</label>
                    <input type="text" name="business_name_optional" required value="{{ old('business_name_optional') }}" placeholder="Contoh: Kopi Sebelah"
                           class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Buat &amp; Aktifkan Usaha Ini
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
