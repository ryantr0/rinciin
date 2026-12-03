<x-layouts.app title="Ubah Nama Usaha" activeMenu="profile" headerTitle="Ubah Nama Usaha" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <h2 class="font-bold text-lg text-[#18181B]">Ubah Nama Usaha</h2>

            <form method="POST" action="{{ route('app.profile.businesses.update', $business) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold text-[#18181B] mb-1.5">Nama Cabang / Usaha</label>
                    <input type="text" name="business_name_optional" required value="{{ old('business_name_optional', $business->business_name_optional) }}"
                           class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold focus:border-[#EA580C] outline-none">
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-semibold text-sm transition cursor-pointer">
                    Simpan Nama Usaha
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
