<x-layouts.app title="Tambah Produk" activeMenu="products" headerTitle="Tambah Produk" :headerBadge="'Total: '.$products->count().' Produk Tersimpan'">
    <div x-data="{
            editingProduct: null,
            deletingProduct: null,
            openEdit(prod) { this.editingProduct = { ...prod }; },
            openDelete(prod) { this.deletingProduct = prod; }
         }"
         class="space-y-6">

        {{-- Top 3 Summary KPIs (Desktop) --}}
        <div class="hidden sm:grid sm:grid-cols-3 gap-4">
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-5">
                <div class="text-xs font-bold uppercase text-[#71717A]">Total Produk</div>
                <div class="text-2xl font-extrabold mt-1">{{ $products->count() }} Produk</div>
            </div>
            <div class="rinciin-orange-card rounded-2xl p-5 text-white">
                <div class="text-xs font-bold uppercase opacity-80">Pendapatan Bersih Hari Ini</div>
                <div class="text-2xl font-extrabold tabular-nums mt-1">
                    {{ $todayNetProfit >= 0 ? '+Rp '.number_format($todayNetProfit, 0, ',', '.') : '-Rp '.number_format(abs($todayNetProfit), 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-[#FEF2F2] rounded-2xl border border-[#FECACA] p-5">
                <div class="text-xs font-bold uppercase text-[#DC2626]">Menu Boncos (HPP > Offline)</div>
                <div class="text-2xl font-extrabold text-[#DC2626] mt-1">{{ $boncosCount }} Produk</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Form Tambah Produk Baru --}}
            <div id="tambah-produk" class="lg:col-span-5 bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5">
                <h2 class="font-extrabold text-lg text-[#18181B]">+ Tambah Produk Baru</h2>

                <form method="POST" action="{{ route('app.products.store') }}" class="space-y-4" x-data="{ cat: '{{ old('category', 'Makanan') }}' }">
                    @csrf
                    <div>
                        <label class="block text-sm font-bold text-[#18181B] mb-1.5">Nama Produk</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Contoh: Ayam Geprek Sambal Matah"
                               class="w-full h-13 px-4 rounded-2xl border-2 border-[#E4E4E7] focus:border-[#EA580C] text-sm sm:text-base font-bold outline-none">
                    </div>

                    {{-- Sinkron Desktop & Mobile: Pill Kategori --}}
                    <div>
                        <label class="block text-sm font-bold text-[#18181B] mb-1.5">Kategori</label>
                        <input type="hidden" name="category" :value="cat">
                        <div class="grid grid-cols-3 gap-2">
                            @foreach (['Makanan', 'Minuman', 'Camilan'] as $cat)
                                <button type="button"
                                        @click="cat = '{{ $cat }}'"
                                        :class="cat === '{{ $cat }}' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7]'"
                                        class="h-11 rounded-full border text-xs sm:text-sm font-bold transition cursor-pointer">
                                    {{ $cat }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                        <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', 0)" placeholder="20.000" required />
                    </div>

                    <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-bold text-sm text-[#18181B]">Rincian HPP</div>
                            <div class="text-xs text-[#C2410C]">Pecah bahan baku &amp; kemasan per produk</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full bg-[#EA580C] text-white text-[11px] font-bold shrink-0">
                            {{ auth()->user()->isProActive() ? 'Pro Aktif' : 'Gratis 2x Simpan' }}
                        </span>
                    </div>

                    <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-base transition cursor-pointer">
                        + Simpan Produk
                    </button>
                </form>
            </div>

            {{-- Daftar Produk Tersimpan + Aksi Edit/Hapus/Detail HPP --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-base sm:text-lg text-[#18181B]">Produk Tersimpan ({{ $products->count() }})</h2>
                        <span class="text-xs font-semibold text-[#C2410C]">Detail di Menu HPP</span>
                    </div>

                    @if ($products->isEmpty())
                        <x-empty-state title="Belum ada produk di usaha ini" description="Tambahkan produk pertama di formulir di atas atau di sebelah kiri." />
                    @else
                        <div class="divide-y divide-[#E4E4E7]">
                            @foreach ($products as $prod)
                                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="min-w-0 space-y-0.5">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-bold text-base text-[#18181B]">{{ $prod->name }}</span>
                                            <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#F4F4F5] text-[#52525B] font-semibold">{{ $prod->category }}</span>
                                            @if ($prod->is_boncos)
                                                <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] font-bold">Boncos</span>
                                            @elseif ($prod->cached_hpp_idr > 0)
                                                <span class="text-[11px] px-2.5 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] font-semibold">Aman</span>
                                            @endif
                                        </div>
                                        <div class="text-xs text-[#71717A]">
                                            Harga Offline: <strong class="text-[#18181B]">@rupiah($prod->offline_price_idr)</strong>
                                            · Modal HPP: <strong class="text-[#18181B]">@rupiah($prod->cached_hpp_idr)</strong>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button type="button"
                                                @click="openEdit({ id: {{ $prod->id }}, name: @js($prod->name), category: @js($prod->category), offline_price_idr: {{ $prod->offline_price_idr }} })"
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
            <div @click.outside="editingProduct = null" class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg text-[#18181B]">Ubah Data Produk</h3>
                <template x-if="editingProduct">
                    <form method="POST" :action="`/app/produk/${editingProduct.id}`" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-xs font-bold text-[#52525B] mb-1">Nama Produk</label>
                            <input type="text" name="name" x-model="editingProduct.name" required class="w-full h-12 px-3.5 rounded-xl border border-[#E4E4E7] font-bold outline-none focus:border-[#EA580C]">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#52525B] mb-1">Kategori</label>
                            <select name="category" x-model="editingProduct.category" class="w-full h-12 px-3.5 rounded-xl border border-[#E4E4E7] font-bold outline-none">
                                <option value="Makanan">Makanan</option>
                                <option value="Minuman">Minuman</option>
                                <option value="Camilan">Camilan</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-[#52525B] mb-1">Harga Offline (Rp)</label>
                            <input type="number" name="offline_price_idr" x-model="editingProduct.offline_price_idr" min="500" required class="w-full h-12 px-3.5 rounded-xl border border-[#E4E4E7] font-bold tabular-nums outline-none focus:border-[#EA580C]">
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="editingProduct = null" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold text-[#52525B]">Batal</button>
                            <button type="submit" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold">Simpan Perubahan</button>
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
