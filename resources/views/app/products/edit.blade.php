@php
    $storesCount = $stores->count();
    $selectedStoreId = (int) old('business_profile_id', $product->business_profile_id);
    $selectedStoreObj = collect($storesPayload)->firstWhere('id', $selectedStoreId);
    $categories = $selectedStoreObj['categories'] ?? $categories;
    $selectedCategory = old('category', $product->category);
    if (! in_array($selectedCategory, $categories, true)) {
        $categories[] = $selectedCategory;
    }
    $storeName = $product->businessProfile?->business_name_optional;
    $editBadge = $storeName ? ($storeName.' · '.$product->category) : $product->category;
@endphp
<x-layouts.app :title="'Ubah Menu '.$product->name" activeMenu="products" headerTitle="Ubah Data Menu" :backUrl="route('app.products.show', $product)" :headerBadge="$editBadge">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             csrfToken: @js(csrf_token()),
             storesMeta: @js($storesPayload),
             formStoreId: {{ $selectedStoreId }},
             categories: @js($categories),
             selectedCategory: @js($selectedCategory),
             addingCategory: false,
             newCategoryName: '',
             editingCategory: false,
             editingCategoryOldName: '',
             editCategoryName: '',
             deletingCategory: false,
             deletingCategoryName: '',
             deleteAffectedCount: 0,
             deleteReplacementCategory: '',
             categoryError: '',
             categorySuccess: '',
             categorySaving: false,
             addingStore: false,
             newStoreName: '',
             storeError: '',
             storeSaving: false,
             selectFormStore(storeId) {
                 const nextId = Number(storeId);
                 this.formStoreId = nextId;
                 const found = this.storesMeta.find(s => Number(s.id) === nextId);
                 this.categories = found && Array.isArray(found.categories) ? [...found.categories] : [];
                 if (!this.categories.includes(this.selectedCategory)) {
                     this.selectedCategory = this.categories[0] || '';
                 }
                 this.addingCategory = this.categories.length === 0;
                 this.editingCategory = false;
                 this.deletingCategory = false;
                 this.categoryError = '';
                 this.categorySuccess = '';
             },
             selectCategory(catItem) {
                 this.selectedCategory = catItem;
                 this.categorySuccess = '';
                 if (this.editingCategory) {
                     this.editingCategoryOldName = catItem;
                     this.editCategoryName = catItem;
                     this.categoryError = '';
                 }
                 if (this.deletingCategory) {
                     this.prepareDeletePanel(catItem);
                 }
             },
             categoryMenuCount(catName) {
                 const found = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                 const counts = (found && found.category_counts) ? found.category_counts : {};
                 const key = String(catName || '').trim().toLowerCase();
                 return Number(counts[key] || 0);
             },
             get deleteAlternativeCategories() {
                 const targetLower = String(this.deletingCategoryName || '').trim().toLowerCase();
                 return this.categories.filter(c => String(c || '').trim().toLowerCase() !== targetLower);
             },
             prepareDeletePanel(catName) {
                 this.deletingCategoryName = catName;
                 this.deleteAffectedCount = this.categoryMenuCount(catName);
                 const alts = this.deleteAlternativeCategories;
                 this.deleteReplacementCategory = alts[0] || '';
                 this.categoryError = '';
             },
             toggleEditCategory() {
                 if (this.editingCategory) {
                     this.editingCategory = false;
                     this.categoryError = '';
                     return;
                 }
                 if (!this.selectedCategory) return;
                 this.addingCategory = false;
                 this.deletingCategory = false;
                 this.editingCategoryOldName = this.selectedCategory;
                 this.editCategoryName = this.selectedCategory;
                 this.categoryError = '';
                 this.categorySuccess = '';
                 this.editingCategory = true;
                 this.$nextTick(() => this.$refs.editCatInput?.focus());
             },
             async startDeleteCategory() {
                 if (this.deletingCategory) {
                     this.deletingCategory = false;
                     this.categoryError = '';
                     return;
                 }
                 if (!this.selectedCategory) return;
                 this.addingCategory = false;
                 this.editingCategory = false;
                 this.categoryError = '';
                 this.categorySuccess = '';
                 const count = this.categoryMenuCount(this.selectedCategory);
                 if (count > 0) {
                     this.prepareDeletePanel(this.selectedCategory);
                     this.deletingCategory = true;
                     return;
                 }
                 this.deletingCategoryName = this.selectedCategory;
                 this.deleteAffectedCount = 0;
                 this.deleteReplacementCategory = '';
                 await this.confirmDeleteCategory();
             },
             async confirmDeleteCategory() {
                 const targetName = (this.deletingCategoryName || '').trim();
                 if (!targetName) return;
                 const count = this.categoryMenuCount(targetName);
                 const replacement = count > 0 ? (this.deleteReplacementCategory || '').trim() : '';
                 if (count > 0 && !replacement) {
                     this.categoryError = 'Pilih kategori pengganti terlebih dahulu.';
                     return;
                 }
                 const confirmText = count > 0
                     ? `Kategori ${targetName} akan dihapus dan ${count} menu akan dipindahkan ke ${replacement}.`
                     : `Kategori ${targetName} akan dihapus dari toko ini.`;
                 if (window.rinciinConfirm) {
                     const res = await window.rinciinConfirm({
                         mode: 'delete',
                         title: 'Hapus Kategori?',
                         text: confirmText,
                         confirmText: 'Ya, Hapus',
                     });
                     if (!res.isConfirmed) return;
                 }
                 this.categorySaving = true;
                 this.categoryError = '';
                 try {
                     const res = await fetch('{{ route('app.products.categories.destroy') }}', {
                         method: 'DELETE',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': this.csrfToken,
                         },
                         body: JSON.stringify({
                             business_profile_id: this.formStoreId,
                             name: targetName,
                             replacement_category: replacement || null,
                         }),
                     });
                     const data = await res.json();
                     if (!res.ok) {
                         if (data.needs_replacement) {
                             this.deleteAffectedCount = Number(data.affected_count || count);
                             this.deleteReplacementCategory = (data.alternatives && data.alternatives[0]) || '';
                             this.deletingCategory = true;
                         }
                         this.categoryError = data.message || 'Gagal menghapus kategori.';
                         return;
                     }
                     const nextCats = Array.isArray(data.categories) ? data.categories : [];
                     const movedTo = data.replacement_category || replacement;
                     this.categories = nextCats;
                     const targetStore = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                     if (targetStore) {
                         targetStore.categories = [...nextCats];
                         if (data.category_counts) {
                             targetStore.category_counts = data.category_counts;
                         }
                     }
                     this.selectedCategory = movedTo && nextCats.includes(movedTo) ? movedTo : (nextCats[0] || '');
                     this.deletingCategory = false;
                     this.addingCategory = nextCats.length === 0;
                     this.categorySuccess = data.message || `Kategori ${targetName} berhasil dihapus.`;
                 } catch (e) {
                     this.categoryError = 'Koneksi bermasalah, coba lagi.';
                 } finally {
                     this.categorySaving = false;
                 }
             },
             async saveNewStore() {
                 const trimmed = (this.newStoreName || '').trim();
                 if (!trimmed) {
                     this.storeError = 'Masukkan nama toko baru dulu.';
                     return;
                 }
                 this.storeSaving = true;
                 this.storeError = '';
                 try {
                     const res = await fetch('{{ route('app.profile.businesses.store') }}', {
                         method: 'POST',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': this.csrfToken,
                         },
                         body: JSON.stringify({
                             business_name_optional: trimmed,
                         }),
                     });
                     const data = await res.json();
                     if (!res.ok || !data.store) {
                         this.storeError = data.message || 'Gagal menambahkan toko baru.';
                         return;
                     }
                     this.storesMeta.push(data.store);
                     this.newStoreName = '';
                     this.addingStore = false;
                     this.selectFormStore(data.store.id);
                 } catch (e) {
                     this.storeError = 'Koneksi bermasalah, coba lagi.';
                 } finally {
                     this.storeSaving = false;
                 }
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
                         body: JSON.stringify({
                             name: trimmed,
                             business_profile_id: this.formStoreId,
                         }),
                     });
                     const data = await res.json();
                     if (!res.ok) {
                         this.categoryError = data.message || 'Gagal menyimpan kategori.';
                         return;
                     }
                     const nextCats = Array.isArray(data.categories) ? data.categories : this.categories;
                     this.categories = nextCats;
                     const targetStore = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                     if (targetStore) {
                         targetStore.categories = [...nextCats];
                     }
                     this.selectedCategory = data.category || trimmed;
                     this.newCategoryName = '';
                     this.addingCategory = false;
                 } catch (e) {
                     this.categoryError = 'Koneksi bermasalah, coba lagi.';
                 } finally {
                     this.categorySaving = false;
                 }
             },
             async saveEditedCategory() {
                 const oldName = (this.editingCategoryOldName || '').trim();
                 const trimmed = (this.editCategoryName || '').trim();
                 if (!oldName || !trimmed) {
                     this.categoryError = 'Masukkan nama kategori baru dulu.';
                     return;
                 }
                 this.categorySaving = true;
                 this.categoryError = '';
                 try {
                     const res = await fetch('{{ route('app.products.categories.update') }}', {
                         method: 'PUT',
                         headers: {
                             'Content-Type': 'application/json',
                             'Accept': 'application/json',
                             'X-CSRF-TOKEN': this.csrfToken,
                         },
                         body: JSON.stringify({
                             business_profile_id: this.formStoreId,
                             old_name: oldName,
                             new_name: trimmed,
                         }),
                     });
                     const data = await res.json();
                     if (!res.ok) {
                         this.categoryError = data.message || 'Gagal mengubah kategori.';
                         return;
                     }
                     const nextCats = Array.isArray(data.categories) ? data.categories : this.categories;
                     this.categories = nextCats;
                     const targetStore = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                     if (targetStore) {
                         targetStore.categories = [...nextCats];
                         if (data.category_counts) {
                             targetStore.category_counts = data.category_counts;
                         }
                     }
                     this.selectedCategory = data.category || trimmed;
                     this.editingCategory = false;
                     this.categorySuccess = `Kategori berhasil diubah menjadi ${data.category || trimmed}.`;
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
                <input type="hidden" name="business_profile_id" :value="formStoreId">

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-medium text-[#52525B]">Pilih Toko</label>
                        <button type="button"
                                @click="addingStore = !addingStore; storeError = ''; if (addingStore) $nextTick(() => $refs.storeInput?.focus())"
                                class="text-xs font-normal text-[#EA580C] hover:underline cursor-pointer">
                            <span x-text="addingStore ? 'Tutup' : '+ Tambah Toko'"></span>
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilih Toko Menu">
                        <template x-for="st in storesMeta" :key="'edit-store-' + st.id">
                            <button type="button"
                                    role="tab"
                                    @click="selectFormStore(st.id)"
                                    :aria-selected="(Number(formStoreId) === Number(st.id)).toString()"
                                    :class="Number(formStoreId) === Number(st.id) ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                    class="h-10 px-3.5 rounded-full border text-xs font-normal transition cursor-pointer"
                                    x-text="st.is_locked ? (st.name + ' (Terkunci)') : st.name">
                            </button>
                        </template>
                    </div>
                    <div x-show="addingStore" x-cloak class="pt-1 space-y-1.5">
                        <div class="flex items-center gap-2">
                            <input type="text"
                                   x-ref="storeInput"
                                   x-model="newStoreName"
                                   @keydown.enter.prevent="saveNewStore()"
                                   maxlength="120"
                                   class="flex-1 min-w-0 h-10 px-3 rounded-xl border border-[#FED7AA] bg-[#FFF7ED]/30 text-sm outline-none focus:border-[#EA580C]">
                            <button type="button"
                                    @click="saveNewStore()"
                                    :disabled="storeSaving"
                                    class="h-10 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer shrink-0">
                                <span x-text="storeSaving ? '...' : 'Simpan'"></span>
                            </button>
                        </div>
                        <p x-show="storeError" x-text="storeError" class="text-xs text-[#DC2626]"></p>
                    </div>
                </div>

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

                @include('app.products.partials.category-selector')

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                    <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', $product->offline_price_idr)" required />
                </div>

                @if (! ($hasDetailedHpp ?? false))
                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Modal HPP per Porsi (Opsional)</label>
                        <x-rupiah-input name="manual_hpp_idr" :value="old('manual_hpp_idr', $product->cached_hpp_idr)" />
                        <p class="text-[11px] text-[#71717A] mt-1">Ubah langsung angka modal HPP per porsi tanpa perlu rincian bahan.</p>
                    </div>
                @else
                    <div class="rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3.5 py-2.5 text-xs text-[#52525B]">
                        Modal HPP saat ini (@rupiah($product->cached_hpp_idr)) dihitung otomatis dari Rincian HPP Bahan &amp; Kemasan.
                    </div>
                @endif

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Menu
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
