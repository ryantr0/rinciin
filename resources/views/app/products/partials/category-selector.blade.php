<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-[13px] font-normal text-[#18181B]">Kategori</label>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
            <button type="button"
                    x-show="categories.length > 0 && selectedCategory !== ''"
                    x-cloak
                    @click="toggleEditCategory()"
                    class="text-xs font-normal text-[#52525B] hover:text-[#EA580C] underline cursor-pointer">
                <span x-text="editingCategory ? 'Batal Edit' : 'Ubah Kategori'"></span>
            </button>
            <button type="button"
                    x-show="categories.length > 0 && selectedCategory !== ''"
                    x-cloak
                    @click="startDeleteCategory()"
                    class="text-xs font-normal text-[#DC2626] hover:underline cursor-pointer">
                <span x-text="deletingCategory ? 'Batal Hapus' : 'Hapus Kategori'"></span>
            </button>
            <button type="button"
                    @click="editingCategory = false; deletingCategory = false; addingCategory = !addingCategory; categoryError = ''; if (addingCategory) $nextTick(() => $refs.catInput?.focus())"
                    class="text-xs font-normal text-[#EA580C] hover:underline cursor-pointer">
                <span x-text="addingCategory ? 'Tutup' : '+ Tambah Kategori'"></span>
            </button>
        </div>
    </div>

    <input type="hidden" name="category" :value="selectedCategory">

    <p x-show="categories.length === 0" x-cloak class="text-xs text-[#C2410C] bg-[#FFF7ED] border border-[#FED7AA] rounded-xl px-3 py-2">
        Belum ada kategori menu. Buat minimal 1 kategori dulu di bawah sebelum menambahkan menu.
    </p>

    <div x-show="categories.length > 0" class="flex flex-wrap items-center gap-2">
        <template x-for="catItem in categories" :key="catItem">
            <button type="button"
                    @click="selectCategory(catItem)"
                    :class="selectedCategory === catItem ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                    class="h-10 px-4 rounded-full border text-[13px] font-normal transition cursor-pointer"
                    x-text="catItem">
            </button>
        </template>
    </div>

    <div x-show="editingCategory" x-cloak class="pt-1">
        <div class="rounded-xl border border-[#FED7AA] bg-[#FFF7ED] p-3 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label class="text-xs font-normal text-[#18181B]">
                    Ubah Nama Kategori: <span class="text-[#C2410C]" x-text="editingCategoryOldName"></span>
                </label>
                <button type="button"
                        @click="editingCategory = false; categoryError = ''"
                        class="text-[11px] font-normal text-[#71717A] hover:text-[#18181B] cursor-pointer">
                    Batal
                </button>
            </div>
            <div class="flex items-center gap-2">
                <input type="text"
                       x-ref="editCatInput"
                       x-model="editCategoryName"
                       @keydown.enter.prevent="saveEditedCategory()"
                       maxlength="60"
                       aria-label="Nama kategori baru"
                       class="flex-1 min-w-0 h-10 px-3 rounded-xl border border-[#FED7AA] bg-white text-sm font-normal text-[#18181B] outline-none focus:border-[#EA580C]">
                <button type="button"
                        @click="saveEditedCategory()"
                        :disabled="categorySaving"
                        class="h-10 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer shrink-0">
                    <span x-text="categorySaving ? '...' : 'Simpan'"></span>
                </button>
            </div>
            <p x-show="categoryError" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
        </div>
    </div>

    <div x-show="deletingCategory" x-cloak class="pt-1">
        <div class="rounded-xl border border-[#FECACA] bg-[#FEF2F2] p-3 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-normal text-[#DC2626]">
                    Hapus Kategori: <span x-text="deletingCategoryName"></span>
                </span>
                <button type="button"
                        @click="deletingCategory = false; categoryError = ''"
                        class="text-[11px] font-normal text-[#71717A] hover:text-[#18181B] cursor-pointer">
                    Batal
                </button>
            </div>

            <template x-if="deleteAffectedCount > 0 && deleteAlternativeCategories.length === 0">
                <div class="space-y-2">
                    <p class="text-xs text-[#991B1B]"
                       x-text="'Kategori ini masih dipakai oleh ' + deleteAffectedCount + ' menu. Buat kategori lain dulu sebelum menghapus.'"></p>
                    <button type="button"
                            @click="deletingCategory = false; addingCategory = true; categoryError = ''; $nextTick(() => $refs.catInput?.focus())"
                            class="h-9 px-3 rounded-xl bg-white border border-[#FECACA] text-[#DC2626] text-xs font-normal cursor-pointer">
                        + Tambah Kategori Lain
                    </button>
                </div>
            </template>

            <template x-if="deleteAffectedCount > 0 && deleteAlternativeCategories.length > 0">
                <div class="space-y-2.5">
                    <p class="text-xs text-[#991B1B]"
                       x-text="'Masih dipakai oleh ' + deleteAffectedCount + ' menu. Pindahkan menu tersebut ke kategori:'"></p>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <template x-for="altCat in deleteAlternativeCategories" :key="'alt-' + altCat">
                            <button type="button"
                                    @click="deleteReplacementCategory = altCat"
                                    :class="deleteReplacementCategory === altCat ? 'bg-[#DC2626] text-white border-[#DC2626]' : 'bg-white text-[#52525B] border-[#FECACA] hover:border-[#DC2626]'"
                                    class="h-9 px-3 rounded-full border text-xs font-normal transition cursor-pointer"
                                    x-text="altCat">
                            </button>
                        </template>
                    </div>
                    <button type="button"
                            @click="confirmDeleteCategory()"
                            :disabled="categorySaving || !deleteReplacementCategory"
                            class="h-10 px-4 rounded-xl bg-[#DC2626] hover:bg-[#B91C1C] text-white text-xs font-normal transition cursor-pointer">
                        <span x-text="categorySaving ? 'Menghapus...' : 'Pindahkan & Hapus Kategori'"></span>
                    </button>
                </div>
            </template>

            <p x-show="categoryError" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
        </div>
    </div>

    <div x-show="addingCategory" x-cloak class="pt-1 space-y-1.5">
        <div class="flex items-center gap-2">
            <input type="text"
                   x-ref="catInput"
                   x-model="newCategoryName"
                   @keydown.enter.prevent="saveNewCategory()"
                   maxlength="60"
                   aria-label="Nama kategori baru"
                   class="flex-1 min-w-0 h-10 px-3 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] text-sm font-normal text-[#18181B] outline-none focus:border-[#EA580C]">
            <button type="button"
                    @click="saveNewCategory()"
                    :disabled="categorySaving"
                    class="h-10 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer shrink-0">
                <span x-text="categorySaving ? '...' : 'Simpan'"></span>
            </button>
        </div>
        <p x-show="categoryError && !editingCategory && !deletingCategory" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
    </div>

    <p x-show="!editingCategory && !deletingCategory && !addingCategory && categoryError" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
    <p x-show="categorySuccess" x-text="categorySuccess" x-cloak class="text-xs text-[#15803D]"></p>
</div>
