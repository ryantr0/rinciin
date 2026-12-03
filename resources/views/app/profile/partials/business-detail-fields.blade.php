@props([
    'business' => null,
])
<div class="space-y-3.5">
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
