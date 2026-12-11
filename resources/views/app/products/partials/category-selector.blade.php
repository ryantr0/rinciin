<div class="space-y-2">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <label class="block text-[13px] font-normal text-[#18181B]">Kategori</label>
        <div class="flex items-center gap-3">
            <button type="button"
                    x-show="categories.length > 0 && selectedCategory !== ''"
                    x-cloak
                    @click="toggleEditCategory()"
                    class="text-xs font-normal text-[#52525B] hover:text-[#EA580C] underline cursor-pointer">
                <span x-text="editingCategory ? 'Batal Edit' : 'Ubah Kategori'"></span>
            </button>
            <button type="button"
                    @click="editingCategory = false; addingCategory = !addingCategory; categoryError = ''; if (addingCategory) $nextTick(() => $refs.catInput?.focus())"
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
        <p x-show="categoryError && !editingCategory" x-text="categoryError" class="text-xs text-[#DC2626]"></p>
    </div>
</div>
