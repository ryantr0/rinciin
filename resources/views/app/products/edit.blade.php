@php
    $selectedCategory = old('category', $product->category);
    if (! in_array($selectedCategory, $categories, true)) {
        $categories[] = $selectedCategory;
    }
@endphp
<x-layouts.app :title="'Ubah Menu '.$product->name" activeMenu="products" headerTitle="Ubah Data Menu" :backUrl="route('app.products.show', $product)" :headerBadge="$product->category">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             csrfToken: @js(csrf_token()),
             categories: @js($categories),
             selectedCategory: @js($selectedCategory),
             addingCategory: false,
             newCategoryName: '',
             categoryError: '',
             categorySaving: false,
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
             }
         }">

        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5">
            <h2 class="font-normal text-lg text-[#18181B]">Ubah Data Menu</h2>

            <form method="POST" action="{{ route('app.products.update', $product) }}"
                  enctype="multipart/form-data"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Menu?"
                  data-swal-text="Data menu {{ $product->name }} akan langsung diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')

                <div class="space-y-2">
                    <label class="block text-xs font-medium text-[#52525B]">Foto Menu (Opsional)</label>
                    <div class="flex items-center gap-3">
                        @if ($product->photoUrl())
                            <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-14 h-14 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                        @endif
                        <input type="file" name="photo" accept="image/*" data-rinciin-compress-image="menu"
                               class="block w-full text-xs text-[#52525B] file:mr-2.5 file:py-2 file:px-3 file:rounded-xl file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] cursor-pointer">
                    </div>
                    <p data-rinciin-compress-status class="text-[11px] text-[#71717A]">Foto ukuran besar otomatis diperkecil agar hemat penyimpanan.</p>
                    @if ($product->photoUrl())
                        <label class="inline-flex items-center gap-1.5 text-xs text-[#71717A] cursor-pointer">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-[#E4E4E7] text-[#EA580C]">
                            <span>Hapus foto menu saat ini</span>
                        </label>
                    @endif
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nama Menu</label>
                    <input type="text" name="name" required value="{{ old('name', $product->name) }}"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal outline-none focus:border-[#EA580C]">
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-[13px] font-medium text-[#18181B]">Kategori</label>
                        <button type="button"
                                @click="addingCategory = !addingCategory; categoryError = ''; if (addingCategory) $nextTick(() => $refs.catInput?.focus())"
                                class="text-xs font-medium text-[#EA580C] hover:underline cursor-pointer">
                            <span x-text="addingCategory ? 'Tutup' : '+ Tambah Kategori'"></span>
                        </button>
                    </div>
                    <input type="hidden" name="category" :value="selectedCategory">
                    <div class="flex flex-wrap items-center gap-2">
                        <template x-for="catItem in categories" :key="catItem">
                            <button type="button"
                                    @click="selectedCategory = catItem"
                                    :class="selectedCategory === catItem ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                    class="h-10 px-4 rounded-full border text-[13px] font-medium transition cursor-pointer"
                                    x-text="catItem">
                            </button>
                        </template>
                    </div>
                    <div x-show="addingCategory" x-cloak class="pt-1 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <input type="text" x-ref="catInput" x-model="newCategoryName" @keydown.enter.prevent="saveNewCategory()" maxlength="60"
                                   class="flex-1 min-w-0 h-10 px-3 rounded-xl border border-[#FED7AA] bg-[#FFF7ED]/30 text-sm outline-none focus:border-[#EA580C]">
                            <button type="button" @click="saveNewCategory()" :disabled="categorySaving"
                                    class="h-10 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-medium transition cursor-pointer shrink-0">
                                <span x-text="categorySaving ? '...' : 'Simpan'"></span>
                            </button>
                        </div>
                        <p x-show="categoryError" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
                    </div>
                </div>

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                    <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', $product->offline_price_idr)" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Menu
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
