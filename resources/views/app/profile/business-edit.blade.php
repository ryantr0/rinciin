<x-layouts.app title="Ubah Detail Usaha" activeMenu="profile" headerTitle="Ubah Detail Usaha" :backUrl="route('app.profile.edit')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1">
                <h2 class="font-normal text-lg text-[#18181B]">Ubah Detail Usaha</h2>
                <p class="text-xs text-[#71717A] leading-relaxed">Perbarui informasi outlet atau cabang usaha Anda; kolom selain nama bersifat opsional.</p>
            </div>

            <form method="POST" action="{{ route('app.profile.businesses.update', $business) }}"
                  enctype="multipart/form-data"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Detail Usaha?"
                  data-swal-text="Informasi cabang {{ $business->business_name_optional }} akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')
                @include('app.profile.partials.business-detail-fields', ['business' => $business])

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Detail Usaha
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
