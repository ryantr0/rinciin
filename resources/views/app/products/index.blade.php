<x-layouts.app title="Tambah Produk" activeMenu="products" headerTitle="Tambah Produk" :headerBadge="'Total: '.$products->count().' Produk Tersimpan'">
    <div x-data="{
            editingProduct: null,
            deletingProduct: null,
            openEdit(prod) { this.editingProduct = { ...prod }; },
            openDelete(prod) { this.deletingProduct = prod; }
         }"
         class="space-y-6">

        {{-- Top 3 Summary KPIs (Desktop) --}}
        <div class="hidden sm:grid sm:grid-cols-3 gap-3.5">
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4">
                <div class="text-[11px] uppercase text-[#71717A]">Total Produk</div>
                <div class="text-lg font-medium mt-0.5 text-[#18181B]">{{ $products->count() }} Produk</div>
            </div>
            <div class="rinciin-orange-card rounded-2xl p-4 text-white">
                <div class="text-[11px] uppercase opacity-80">Pendapatan Bersih Hari Ini</div>
                <div class="text-lg font-medium tabular-nums mt-0.5">
                    {{ $todayNetProfit >= 0 ? '+Rp '.number_format($todayNetProfit, 0, ',', '.') : '-Rp '.number_format(abs($todayNetProfit), 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-[#FEF2F2] rounded-2xl border border-[#FECACA] p-4">
                <div class="text-[11px] uppercase text-[#DC2626]">Menu Boncos (HPP > Offline)</div>
                <div class="text-lg font-medium text-[#DC2626] mt-0.5">{{ $boncosCount }} Produk</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Form Tambah Produk Baru --}}
            <div id="tambah-produk" class="lg:col-span-5 bg-white rounded-2xl border border-[#FED7AA] p-4 sm:p-5 space-y-4">
                <h2 class="font-medium text-[15px] text-[#18181B]">+ Tambah Produk Baru</h2>

                <form method="POST" action="{{ route('app.products.store') }}" enctype="multipart/form-data" class="space-y-4" x-data="{ cat: '{{ old('category', 'Makanan') }}' }">
                    @csrf
                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Foto Produk (Opsional)</label>
                        <input type="file" name="photo" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-[#52525B] file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
                    </div>
                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nama Produk</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Contoh: Ayam Geprek Sambal Matah"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] text-sm font-normal outline-none">
                    </div>

                    {{-- Sinkron Desktop & Mobile: Pill Kategori --}}
                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Kategori</label>
                        <input type="hidden" name="category" :value="cat">
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['Makanan', 'Minuman', 'Camilan'] as $cat)
                                <button type="button"
                                        @click="cat = '{{ $cat }}'"
                                        :class="cat === '{{ $cat }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7]'"
                                        class="h-10 rounded-full border text-[13px] font-medium transition cursor-pointer">
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                        <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', 0)" placeholder="20.000" required />
                    </div>

                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-medium text-[13px] text-[#18181B]">Rincian HPP</div>
                            <div class="text-xs text-[#C2410C]">Pecah bahan baku &amp; kemasan per produk</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px] font-medium shrink-0">
                            {{ auth()->user()->isProActive() ? 'Pro Aktif' : 'Gratis 2x Simpan' }}
                        </span>
                    </div>

                    <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-medium text-sm transition cursor-pointer">
                        + Simpan Produk
                    </button>
                </form>
            </div>

            {{-- Daftar Produk Tersimpan + Aksi Edit/Hapus/Detail HPP --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="font-medium text-[15px] text-[#18181B]">Produk Tersimpan ({{ $products->count() }})</h2>
                        <span class="text-xs text-[#C2410C]">Detail di Menu HPP</span>
                    </div>

                    @if ($products->isEmpty())
                        <x-empty-state title="Belum ada produk di usaha ini" description="Tambahkan produk pertama di formulir di atas atau di sebelah kiri." />
                    @else
                        <div class="divide-y divide-[#E4E4E7]">
                            @foreach ($products as $prod)
                                <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        @if ($prod->photoUrl())
                                            <img src="{{ $prod->photoUrl() }}" alt="{{ $prod->name }}" class="w-11 h-11 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                                        @else
                                            <span class="w-11 h-11 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-medium text-sm text-[#18181B]">{{ $prod->name }}</span>
                                                <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#F4F4F5] text-[#52525B]">{{ $prod->category }}</span>
                                                @if ($prod->is_boncos)
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] font-medium">Boncos</span>
                                                @elseif ($prod->cached_hpp_idr > 0)
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Aman</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[#71717A]">
                                                Harga Offline: <span class="font-medium text-[#18181B]">@rupiah($prod->offline_price_idr)</span>
                                                · Modal HPP: <span class="font-medium text-[#18181B]">@rupiah($prod->cached_hpp_idr)</span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button"
                                                @click="openEdit({ id: {{ $prod->id }}, name: @js($prod->name), category: @js($prod->category), offline_price_idr: {{ $prod->offline_price_idr }}, photo_url: @js($prod->photoUrl()) })"
                                                class="h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs font-semibold text-[#18181B] hover:border-[#EA580C] cursor-pointer">
                                            Ubah
                                        </button>
                                        <button type="button"
                                                @click="openDelete({ id: {{ $prod->id }}, name: @js($prod->name) })"
                                                class="h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs font-semibold text-[#18181B] hover:bg-[#F4F4F5] cursor-pointer">
                                            Hapus
                                        </button>
                                        <a href="{{ route('app.products.hpp.edit', $prod) }}"
                                           class="h-10 px-3.5 rounded-xl border text-xs font-bold inline-flex items-center {{ $prod->is_boncos ? 'bg-[#FEF2F2] border-[#FECACA] text-[#DC2626]' : 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]' }}">
                                            {{ $prod->is_boncos ? 'Boncos · HPP >' : 'Detail HPP >' }}
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @foreach ($products->where('is_boncos', true) as $boncos)
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 flex items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm text-[#DC2626] font-semibold">
                            {{ $boncos->name }} rugi @rupiah($boncos->cached_hpp_idr - $boncos->offline_price_idr)/porsi (HPP @rupiah($boncos->cached_hpp_idr) > Offline @rupiah($boncos->offline_price_idr))
                        </div>
                        <a href="{{ route('app.products.hpp.edit', $boncos) }}" class="shrink-0 text-xs font-bold text-[#DC2626] underline">Cek HPP -></a>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- GAP-04 Modal Edit Produk --}}
        <div x-show="editingProduct" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="editingProduct = null" class="w-full max-w-md bg-white rounded-2xl border border-[#E4E4E7] p-5 space-y-4">
                <h3 class="font-medium text-base text-[#18181B]">Ubah Data Produk</h3>
                <template x-if="editingProduct">
                    <form method="POST" :action="`/app/produk/${editingProduct.id}`" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="space-y-2">
                            <label class="block text-xs font-medium text-[#52525B]">Foto Produk (Opsional)</label>
                            <div class="flex items-center gap-3">
                                <template x-if="editingProduct.photo_url">
                                    <img :src="editingProduct.photo_url" :alt="editingProduct.name" class="w-12 h-12 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                                </template>
                                <input type="file" name="photo" accept="image/png,image/jpeg,image/webp"
                                       class="block w-full text-xs text-[#52525B] file:mr-2.5 file:py-1.5 file:px-3 file:rounded-lg file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] cursor-pointer">
                            </div>
                            <template x-if="editingProduct.photo_url">
                                <label class="inline-flex items-center gap-1.5 text-xs text-[#71717A] cursor-pointer">
                                    <input type="checkbox" name="remove_photo" value="1" class="rounded border-[#E4E4E7] text-[#EA580C]">
                                    <span>Hapus foto produk</span>
                                </label>
                            </template>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#52525B] mb-1">Nama Produk</label>
                            <input type="text" name="name" x-model="editingProduct.name" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal outline-none focus:border-[#EA580C]">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#52525B] mb-1">Kategori</label>
                            <select name="category" x-model="editingProduct.category" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal outline-none">
                                <option value="Makanan">Makanan</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Camilan">Camilan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-[#52525B] mb-1">Harga Offline (Rp)</label>
                            <input type="number" name="offline_price_idr" x-model="editingProduct.offline_price_idr" min="500" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-medium tabular-nums outline-none focus:border-[#EA580C]">
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="editingProduct = null" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-medium text-[#52525B] cursor-pointer">Batal</button>
                            <button type="submit" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-medium cursor-pointer">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- GAP-04 Modal Hapus Produk --}}
        <div x-show="deletingProduct" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="deletingProduct = null" class="w-full max-w-sm bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
                <h3 class="font-extrabold text-lg text-[#DC2626]">Hapus Produk?</h3>
                <p class="text-sm text-[#52525B]">Produk <strong x-text="deletingProduct?.name"></strong> akan dihapus dari daftar aktif. Catatan penjualan lama tetap tersimpan rapi.</p>
                <template x-if="deletingProduct">
                    <form method="POST" :action="`/app/produk/${deletingProduct.id}`" class="flex justify-end gap-2">
                        @csrf
                        @method('DELETE')
                        <button type="button" @click="deletingProduct = null" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold text-[#52525B]">Batal</button>
                        <button type="submit" class="h-11 px-5 rounded-xl bg-[#DC2626] text-white text-sm font-bold">Ya, Hapus</button>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-layouts.app>
