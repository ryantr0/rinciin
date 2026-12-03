<x-layouts.app title="Tambah Menu" activeMenu="products" headerTitle="Tambah Menu" :headerBadge="'Total: '.$products->count().' Menu Tersimpan'">
    @php
        $activeStates = $products->pluck('is_active', 'id')->map(fn ($v) => (bool) $v)->all();
        $defaultOldCat = old('category', $categories[0] ?? '');
        if ($defaultOldCat !== '' && ! in_array($defaultOldCat, $categories, true)) {
            $categories[] = $defaultOldCat;
        }
    @endphp
    <div x-data="{
            csrfToken: @js(csrf_token()),
            categories: @js($categories),
            selectedCategory: @js($defaultOldCat),
            filterCategory: 'Semua',
            productCategories: @js($products->pluck('category')->values()->all()),
            addingCategory: @js(count($categories) === 0),
            newCategoryName: '',
            categoryError: '',
            categorySaving: false,
            activeStates: @js($activeStates),
            togglingId: null,
            categoryCount(cat) {
                if (cat === 'Semua') return this.productCategories.length;
                return this.productCategories.filter(c => c === cat).length;
            },
            isMenuActive(id) {
                return Boolean(this.activeStates[id]);
            },
            async saveNewCategory() {
                const trimmed = (this.newCategoryName || '').trim();
                if (!trimmed) {
                    this.categoryError = 'Masukkan nama kategori baru dulu.';
                    return;
                }
                this.categorySaving = true;
                this.categoryError = '';
                try {
                    const res = await fetch('{{ route('app.products.categories.store') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                        body: JSON.stringify({ name: trimmed }),
                    });
                    const data = await res.json();
                    if (!res.ok) {
                        this.categoryError = data.message || 'Gagal menyimpan kategori.';
                        return;
                    }
                    this.categories = Array.isArray(data.categories) ? data.categories : this.categories;
                    this.selectedCategory = data.category || trimmed;
                    this.newCategoryName = '';
                    this.addingCategory = false;
                } catch (e) {
                    this.categoryError = 'Koneksi bermasalah, coba lagi.';
                } finally {
                    this.categorySaving = false;
                }
            },
            async toggleActive(id) {
                if (this.togglingId === id) return;
                this.togglingId = id;
                const prev = this.isMenuActive(id);
                this.activeStates[id] = !prev;
                try {
                    const res = await fetch(`/app/produk/${id}/toggle`, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken,
                        },
                    });
                    const data = await res.json();
                    if (res.ok && typeof data.is_active === 'boolean') {
                        this.activeStates[id] = data.is_active;
                    } else {
                        this.activeStates[id] = prev;
                    }
                } catch (e) {
                    this.activeStates[id] = prev;
                } finally {
                    this.togglingId = null;
                }
            },
            fmt(n) {
                return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID');
            }
         }"
         class="space-y-6">

        {{-- Top 3 Summary KPIs (Desktop) --}}
        <div class="hidden sm:grid sm:grid-cols-3 gap-3.5">
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4">
                <div class="text-[11px] uppercase text-[#71717A]">Total Menu</div>
                <div class="text-lg font-medium mt-0.5 text-[#18181B]">{{ $products->count() }} Menu</div>
            </div>
            <div class="rinciin-orange-card rounded-2xl p-4 text-white">
                <div class="text-[11px] uppercase opacity-80">Pendapatan Bersih Hari Ini</div>
                <div class="text-lg font-medium tabular-nums mt-0.5">
                    {{ $todayNetProfit >= 0 ? '+Rp '.number_format($todayNetProfit, 0, ',', '.') : '-Rp '.number_format(abs($todayNetProfit), 0, ',', '.') }}
                </div>
            </div>
            <div class="bg-[#FEF2F2] rounded-2xl border border-[#FECACA] p-4">
                <div class="text-[11px] uppercase text-[#DC2626]">Menu Boncos (HPP &gt; Offline)</div>
                <div class="text-lg font-medium text-[#DC2626] mt-0.5">{{ $boncosCount }} Menu</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Form Tambah Menu Baru --}}
            <div id="tambah-menu" class="lg:col-span-5 bg-white rounded-2xl border border-[#FED7AA] p-4 sm:p-5 space-y-4">
                <h2 class="font-medium text-[15px] text-[#18181B]">+ Tambah Menu Baru</h2>

                <form method="POST" action="{{ route('app.products.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Foto Menu (Opsional)</label>
                        <input type="file" name="photo" accept="image/png,image/jpeg,image/webp"
                               class="block w-full text-xs text-[#52525B] file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nama Menu</label>
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Contoh: Ayam Geprek Sambal Matah"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] text-sm font-normal outline-none">
                    </div>

                    {{-- Wajib Tambah Kategori Terlebih Dahulu (Tanpa Template Bawaan) --}}
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-[13px] font-normal text-[#18181B]">Kategori</label>
                            <button type="button"
                                    @click="addingCategory = !addingCategory; categoryError = ''; if (addingCategory) $nextTick(() => $refs.catInput?.focus())"
                                    class="text-xs font-normal text-[#EA580C] hover:underline cursor-pointer">
                                <span x-text="addingCategory ? 'Tutup' : '+ Tambah Kategori'"></span>
                            </button>
                        </div>

                        <input type="hidden" name="category" :value="selectedCategory">

                        <p x-show="categories.length === 0" x-cloak class="text-xs text-[#C2410C] bg-[#FFF7ED] border border-[#FED7AA] rounded-xl px-3 py-2">
                            Belum ada kategori menu. Buat minimal 1 kategori dulu di bawah sebelum menambahkan menu.
                        </p>

                        <div x-show="categories.length > 0" class="flex flex-wrap items-center gap-2">
                            <template x-for="catItem in categories" :key="catItem">
                                <button type="button"
                                        @click="selectedCategory = catItem"
                                        :class="selectedCategory === catItem ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                        class="h-10 px-4 rounded-full border text-[13px] font-normal transition cursor-pointer"
                                        x-text="catItem">
                                </button>
                            </template>
                        </div>

                        <div x-show="addingCategory" x-cloak class="pt-1 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <input type="text"
                                       x-ref="catInput"
                                       x-model="newCategoryName"
                                       @keydown.enter.prevent="saveNewCategory()"
                                       maxlength="60"
                                       placeholder="Misal: Mie, Makanan, Minuman, Snack"
                                       class="flex-1 min-w-0 h-10 px-3 rounded-xl border border-[#FED7AA] bg-[#FFF7ED]/30 text-sm outline-none focus:border-[#EA580C]">
                                <button type="button"
                                        @click="saveNewCategory()"
                                        :disabled="categorySaving"
                                        class="h-10 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer shrink-0">
                                    <span x-text="categorySaving ? '...' : 'Simpan'"></span>
                                </button>
                            </div>
                            <p x-show="categoryError" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                        <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', 0)" placeholder="20.000" required />
                    </div>

                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3 flex items-center justify-between gap-2">
                        <div>
                            <div class="font-normal text-[13px] text-[#18181B]">Rincian HPP</div>
                            <div class="text-xs text-[#C2410C]">Pecah bahan per porsi &amp; kemasan per menu</div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px] font-normal shrink-0">
                            {{ auth()->user()->isProActive() ? 'Pro Aktif' : 'Gratis 2x Simpan' }}
                        </span>
                    </div>

                    <button type="submit"
                            :disabled="categories.length === 0 || !selectedCategory"
                            :class="(categories.length === 0 || !selectedCategory) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#C2410C] cursor-pointer'"
                            class="w-full h-11 rounded-xl bg-[#EA580C] text-white font-normal text-sm transition">
                        + Simpan Menu
                    </button>
                </form>
            </div>

            {{-- Daftar Menu Tersimpan: Toggle On/Off + Detail (berisi HPP, Ubah, Hapus) --}}
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-medium text-[15px] text-[#18181B]">Menu Tersimpan ({{ $products->count() }})</h2>
                        <span class="text-xs text-[#71717A]">Ketuk Detail untuk HPP, Ubah &amp; Hapus</span>
                    </div>

                    {{-- Tab Filter Kategori untuk lihat menu per kategori lebih rinci --}}
                    <div class="flex flex-wrap items-center gap-1.5 pb-1">
                        <button type="button"
                                @click="filterCategory = 'Semua'"
                                :class="filterCategory === 'Semua' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                class="h-8 px-3 rounded-full border text-xs font-medium transition cursor-pointer inline-flex items-center gap-1">
                            <span>Semua</span>
                            <span class="text-[11px] opacity-80" x-text="'(' + categoryCount('Semua') + ')'"></span>
                        </button>

                        <template x-for="catTab in categories" :key="'filter-' + catTab">
                            <button type="button"
                                    @click="filterCategory = catTab"
                                    :class="filterCategory === catTab ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                    class="h-8 px-3 rounded-full border text-xs font-medium transition cursor-pointer inline-flex items-center gap-1">
                                <span x-text="catTab"></span>
                                <span class="text-[11px] opacity-80" x-text="'(' + categoryCount(catTab) + ')'"></span>
                            </button>
                        </template>
                    </div>

                    @if ($products->isEmpty())
                        <x-empty-state title="Belum ada menu di usaha ini" description="Tambahkan menu pertama di formulir di atas atau di sebelah kiri." />
                    @else
                        <div x-show="filterCategory !== 'Semua' && categoryCount(filterCategory) === 0" x-cloak class="py-8 text-center text-xs text-[#71717A] border-t border-[#E4E4E7]">
                            Belum ada menu di kategori <span class="text-[#18181B]" x-text="filterCategory"></span>.
                        </div>

                        <div class="border-t border-[#E4E4E7]">
                            @foreach ($products as $prod)
                                <div x-show="filterCategory === 'Semua' || filterCategory === @js($prod->category)"
                                     class="py-3.5 border-b border-[#E4E4E7] last:border-b-0 flex items-center justify-between gap-3 transition-opacity"
                                     :class="!isMenuActive({{ $prod->id }}) ? 'opacity-60' : ''">
                                    <div class="flex items-start gap-3 min-w-0 flex-1">
                                        @if ($prod->photoUrl())
                                            <img src="{{ $prod->photoUrl() }}" alt="{{ $prod->name }}" class="w-11 h-11 rounded-xl object-cover border border-[#E4E4E7] shrink-0 mt-0.5">
                                        @else
                                            <span class="w-11 h-11 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0 mt-0.5">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                            </span>
                                        @endif
                                        <div class="min-w-0 space-y-1">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="font-normal text-sm text-[#18181B]">{{ $prod->name }}</span>
                                                <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#F4F4F5] text-[#52525B]">{{ $prod->category }}</span>
                                                <span x-show="!isMenuActive({{ $prod->id }})" x-cloak class="text-[11px] px-2 py-0.5 rounded-full bg-[#F4F4F5] text-[#71717A] border border-[#E4E4E7]">Nonaktif</span>
                                                @if ($prod->is_boncos)
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] font-normal">Boncos</span>
                                                @elseif ($prod->cached_hpp_idr > 0)
                                                    <span class="text-[11px] px-2 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Aman</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[#71717A]">
                                                Harga Offline: <span class="font-normal text-[#18181B]">@rupiah($prod->offline_price_idr)</span>
                                                · Modal HPP: <span class="font-normal text-[#18181B]">@rupiah($prod->cached_hpp_idr)</span>
                                            </div>
                                            {{-- Input HPP / Detail di bawah menu tanpa background --}}
                                            <div class="flex items-center gap-1.5 pt-0.5 text-xs font-normal">
                                                <a href="{{ route('app.products.hpp.edit', $prod) }}"
                                                   class="hover:underline {{ $prod->is_boncos ? 'text-[#DC2626]' : 'text-[#EA580C]' }}">
                                                    Input HPP
                                                </a>
                                                <span class="text-[#A1A1AA]">/</span>
                                                <a href="{{ route('app.products.show', $prod) }}"
                                                   class="inline-flex items-center gap-0.5 hover:underline {{ $prod->is_boncos ? 'text-[#DC2626]' : 'text-[#EA580C]' }}">
                                                    <span>{{ $prod->is_boncos ? 'Boncos · Detail' : 'Detail' }}</span>
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                                </a>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="shrink-0">
                                        {{-- Toggle On/Off polos di samping kanan tanpa teks Aktif/Nonaktif --}}
                                        <button type="button"
                                                role="switch"
                                                :aria-checked="isMenuActive({{ $prod->id }}).toString()"
                                                :aria-label="isMenuActive({{ $prod->id }}) ? 'Nonaktifkan menu' : 'Aktifkan menu'"
                                                @click="toggleActive({{ $prod->id }})"
                                                :disabled="togglingId === {{ $prod->id }}"
                                                :title="isMenuActive({{ $prod->id }}) ? 'Nonaktifkan menu (tanpa hapus)' : 'Aktifkan menu'"
                                                class="inline-flex items-center cursor-pointer">
                                            <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200"
                                                  :class="isMenuActive({{ $prod->id }}) ? 'bg-[#EA580C]' : 'bg-[#D4D4D8]'">
                                                <span class="inline-block h-4.5 w-4.5 transform rounded-full bg-white shadow-xs transition-transform duration-200"
                                                      :class="isMenuActive({{ $prod->id }}) ? 'translate-x-[22px]' : 'translate-x-1'"></span>
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @foreach ($products->where('is_boncos', true) as $boncos)
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 flex items-center justify-between gap-3">
                        <div class="text-xs sm:text-sm text-[#DC2626] font-normal">
                            {{ $boncos->name }} rugi @rupiah($boncos->cached_hpp_idr - $boncos->offline_price_idr)/porsi (HPP @rupiah($boncos->cached_hpp_idr) &gt; Offline @rupiah($boncos->offline_price_idr))
                        </div>
                        <a href="{{ route('app.products.hpp.edit', $boncos) }}" class="shrink-0 text-xs font-normal text-[#DC2626] underline">Cek HPP -&gt;</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
