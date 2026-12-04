@props([
    'business' => null,
])
<div class="space-y-3.5">
    {{-- Foto Profil Toko (ditampilkan khusus di halaman Setting Kelola Toko) --}}
    <div class="flex flex-wrap items-center gap-3.5 p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7]">
        @if ($business?->photoUrl())
            <img src="{{ $business->photoUrl() }}" alt="{{ $business->business_name_optional }}" class="w-14 h-14 rounded-2xl object-cover border border-[#FED7AA] shrink-0">
        @else
            <span class="w-14 h-14 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] text-base font-medium flex items-center justify-center shrink-0">
                {{ $business ? $business->initials() : 'TK' }}
            </span>
        @endif
        <div class="flex-1 min-w-[200px] space-y-1.5">
            <label class="block text-xs font-medium text-[#18181B]">Foto Profil Toko (Opsional)</label>
            <input type="file"
                   name="photo"
                   accept="image/*"
                   data-rinciin-compress-image="avatar"
                   class="block w-full text-xs text-[#52525B] file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
            <p data-rinciin-compress-status class="text-[11px] text-[#71717A]">Foto ukuran besar otomatis diperkecil agar hemat penyimpanan.</p>
            @if ($business?->photoUrl())
                <label class="inline-flex items-center gap-1.5 text-xs text-[#71717A] cursor-pointer">
                    <input type="checkbox" name="remove_photo" value="1" class="rounded border-[#E4E4E7] text-[#EA580C]">
                    <span>Hapus foto toko saat ini</span>
                </label>
            @endif
        </div>
    </div>

    <div>
        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nama Cabang / Usaha</label>
        <input type="text"
               name="business_name_optional"
               required
               value="{{ old('business_name_optional', $business?->business_name_optional) }}"
               class="w-full h-11 px-3.5 rounded-xl border border-[#EA580C] text-sm font-normal focus:border-[#EA580C] outline-none">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <div>
            <label class="block text-xs font-normal text-[#18181B] mb-1.5">Jenis Usaha (Opsional)</label>
            <input type="text"
                   name="category_optional"
                   list="rinciin-business-types"
                   value="{{ old('category_optional', $business?->category_optional) }}"
                   class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
            <datalist id="rinciin-business-types">
                <option value="Kopi & Minuman">
                <option value="Ayam & Bebek">
                <option value="Bakmi & Mie">
                <option value="Nasi & Lauk">
                <option value="Camilan & Kue">
                <option value="Warung Makan">
                <option value="Katering">
            </datalist>
        </div>

        <div>
            <label class="block text-xs font-normal text-[#18181B] mb-1.5">No. WhatsApp / Telepon Outlet (Opsional)</label>
            <input type="text"
                   name="phone_optional"
                   value="{{ old('phone_optional', $business?->phone_optional) }}"
                   class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
        </div>
    </div>

    <div>
        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Kota / Kecamatan (Opsional)</label>
        <input type="text"
               name="city_optional"
               value="{{ old('city_optional', $business?->city_optional) }}"
               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
    </div>

    <div>
        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Alamat Lengkap Outlet (Opsional)</label>
        <input type="text"
               name="address_optional"
               value="{{ old('address_optional', $business?->address_optional) }}"
               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
    </div>

    <div>
        <label class="block text-xs font-normal text-[#18181B] mb-1.5">Jam Operasional / Catatan Usaha (Opsional)</label>
        <textarea name="notes_optional"
                  rows="2"
                  class="w-full px-3.5 py-2.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">{{ old('notes_optional', $business?->notes_optional) }}</textarea>
    </div>
</div>
