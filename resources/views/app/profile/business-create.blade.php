<x-layouts.app title="Tambah Profil Usaha Baru" activeMenu="profile" headerTitle="Tambah Profil Usaha" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <h2 class="font-normal text-lg text-[#18181B]">Tambah Profil Usaha Baru</h2>
                <p class="text-xs text-[#71717A] leading-relaxed">Cukup isi nama usaha; detail lain boleh diisi nanti dan langganan Pro otomatis berlaku di semua cabang.</p>
            </div>

            <form method="POST" action="{{ route('app.profile.businesses.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @include('app.profile.partials.business-detail-fields', ['business' => null])

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Buat &amp; Aktifkan Usaha Ini
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
