<x-layouts.app title="Tambah Menu" activeMenu="products" headerTitle="Tambah Menu" :headerBadge="'Total: '.$products->count().' Menu Tersimpan'">
    @php
        $storesCount = $stores->count();
        $initialFormStore = collect($storesPayload)->firstWhere('id', (int) $selectedFormStoreId) ?? ($storesPayload[0] ?? ['categories' => []]);
        $initialFormCats = $initialFormStore['categories'] ?? [];
        $defaultOldCat = old('category', $initialFormCats[0] ?? '');
        if ($defaultOldCat !== '' && ! in_array($defaultOldCat, $initialFormCats, true)) {
            $initialFormCats[] = $defaultOldCat;
        }
        $activeStates = $products->pluck('is_active', 'id')->map(fn ($v) => (bool) $v)->all();
        $productItems = $products->map(fn ($p) => [
            'id' => (int) $p->id,
            'store_id' => (int) $p->business_profile_id,
            'category' => (string) $p->category,
        ])->values()->all();
    @endphp
    <div x-data="{
            csrfToken: @js(csrf_token()),
            storesMeta: @js($storesPayload),
            formStoreId: {{ (int) $selectedFormStoreId }},
            listStoreId: @js((string) $selectedListStore),
            categories: @js($initialFormCats),
            selectedCategory: @js($defaultOldCat),
            filterCategory: 'Semua',
            productItems: @js($productItems),
            addingCategory: @js(count($initialFormCats) === 0),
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
            activeStates: @js($activeStates),
            togglingId: null,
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
            categoryMenuCount(catName, storeId = null) {
                const sid = Number(storeId ?? this.formStoreId);
                const key = String(catName || '').trim().toLowerCase();
                if (!key) return 0;
                return this.productItems.filter(p => Number(p.store_id) === sid && String(p.category || '').trim().toLowerCase() === key).length;
            },
            get deleteAlternativeCategories() {
                const targetLower = String(this.deletingCategoryName || '').trim().toLowerCase();
                return this.categories.filter(c => String(c || '').trim().toLowerCase() !== targetLower);
            },
            prepareDeletePanel(catName) {
                this.deletingCategoryName = catName;
                this.deleteAffectedCount = this.categoryMenuCount(catName, this.formStoreId);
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
                const count = this.categoryMenuCount(this.selectedCategory, this.formStoreId);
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
                const count = this.categoryMenuCount(targetName, this.formStoreId);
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
                    const deletedLower = String(data.deleted_category || targetName).toLowerCase();
                    const movedTo = data.replacement_category || replacement;
                    this.categories = nextCats;
                    const targetStore = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                    if (targetStore) {
                        targetStore.categories = [...nextCats];
                        if (data.category_counts) {
                            targetStore.category_counts = data.category_counts;
                        }
                    }
                    if (movedTo) {
                        this.productItems.forEach(p => {
                            if (Number(p.store_id) === Number(this.formStoreId) && String(p.category || '').toLowerCase() === deletedLower) {
                                p.category = movedTo;
                            }
                        });
                    }
                    if (String(this.filterCategory || '').toLowerCase() === deletedLower) {
                        this.filterCategory = movedTo || 'Semua';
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
            jumpToManageCategory(catName, mode = 'edit') {
                const targetStore = this.listStoreId !== 'all'
                    ? this.storesMeta.find(s => Number(s.id) === Number(this.listStoreId))
                    : this.storesMeta.find(s => (s.categories || []).some(c => String(c).toLowerCase() === String(catName).toLowerCase()));
                if (targetStore) {
                    this.selectFormStore(targetStore.id);
                    const exact = (targetStore.categories || []).find(c => String(c).toLowerCase() === String(catName).toLowerCase()) || catName;
                    this.selectedCategory = exact;
                }
                const el = document.getElementById('tambah-menu');
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                if (mode === 'delete') {
                    this.$nextTick(() => this.startDeleteCategory());
                } else {
                    this.$nextTick(() => {
                        this.editingCategory = false;
                        this.toggleEditCategory();
                    });
                }
            },
            selectListStore(val) {
                this.listStoreId = String(val);
                this.filterCategory = 'Semua';
            },
            get listCategories() {
                const seen = new Set();
                const out = [];
                const pushCat = (c) => {
                    const clean = String(c || '').trim();
                    if (!clean) return;
                    const key = clean.toLowerCase();
                    if (!seen.has(key)) {
                        seen.add(key);
                        out.push(clean);
                    }
                };
                if (this.listStoreId === 'all') {
                    this.storesMeta.forEach(s => (s.categories || []).forEach(pushCat));
                    this.productItems.forEach(p => pushCat(p.category));
                } else {
                    const targetId = Number(this.listStoreId);
                    const found = this.storesMeta.find(s => Number(s.id) === targetId);
                    if (found && Array.isArray(found.categories)) {
                        found.categories.forEach(pushCat);
                    }
                    this.productItems.filter(p => Number(p.store_id) === targetId).forEach(p => pushCat(p.category));
                }
                return out;
            },
            storeCount(val) {
                if (String(val) === 'all') return this.productItems.length;
                const targetId = Number(val);
                return this.productItems.filter(p => Number(p.store_id) === targetId).length;
            },
            categoryCount(cat) {
                const scoped = this.listStoreId === 'all'
                    ? this.productItems
                    : this.productItems.filter(p => Number(p.store_id) === Number(this.listStoreId));
                if (cat === 'Semua') return scoped.length;
                return scoped.filter(p => p.category === cat).length;
            },
            matchesListFilters(prodId, storeId) {
                const storeOk = this.listStoreId === 'all' || Number(this.listStoreId) === Number(storeId);
                if (!storeOk) return false;
                if (this.filterCategory === 'Semua') return true;
                const item = this.productItems.find(p => Number(p.id) === Number(prodId));
                return item ? item.category === this.filterCategory : false;
            },
            isMenuActive(id) {
                return Boolean(this.activeStates[id]);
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
                    const resolvedNew = data.category || trimmed;
                    const resolvedOld = data.old_category || oldName;
                    this.categories = nextCats;
                    const targetStore = this.storesMeta.find(s => Number(s.id) === Number(this.formStoreId));
                    if (targetStore) {
                        targetStore.categories = [...nextCats];
                        if (data.category_counts) {
                            targetStore.category_counts = data.category_counts;
                        }
                    }
                    this.productItems.forEach(p => {
                        if (Number(p.store_id) === Number(this.formStoreId) && p.category.toLowerCase() === resolvedOld.toLowerCase()) {
                            p.category = resolvedNew;
                        }
                    });
                    if (this.filterCategory.toLowerCase() === resolvedOld.toLowerCase()) {
                        this.filterCategory = resolvedNew;
                    }
                    this.selectedCategory = resolvedNew;
                    this.editingCategory = false;
                    this.categorySuccess = `Kategori ${resolvedOld} berhasil diubah menjadi ${resolvedNew}.`;
                } catch (e) {
                    this.categoryError = 'Koneksi bermasalah, coba lagi.';
                } finally {
                    this.categorySaving = false;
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
                <div class="text-[11px] uppercase opacity-80">Estimasi Pendapatan Bersih Hari Ini</div>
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
                    <input type="hidden" name="business_profile_id" :value="formStoreId">

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-[13px] font-medium text-[#18181B]">Pilih Toko</label>
                            <button type="button"
                                    @click="addingStore = !addingStore; storeError = ''; if (addingStore) $nextTick(() => $refs.storeInput?.focus())"
                                    class="text-xs font-normal text-[#EA580C] hover:underline cursor-pointer">
                                <span x-text="addingStore ? 'Tutup' : '+ Tambah Toko'"></span>
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Pilih Toko Tujuan">
                            <template x-for="st in storesMeta" :key="'form-store-' + st.id">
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

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Foto Menu (Opsional)</label>
                        <input type="file" name="photo" accept="image/*" data-rinciin-compress-image="menu"
                               class="block w-full text-xs text-[#52525B] file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border file:border-[#FED7AA] file:text-xs file:font-medium file:bg-[#FFF7ED] file:text-[#C2410C] hover:file:bg-[#FFEDD5] cursor-pointer">
                        <p data-rinciin-compress-status class="text-[11px] text-[#71717A] mt-1">Foto ukuran besar otomatis diperkecil agar hemat penyimpanan.</p>
                    </div>

                    <div>
                        <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nama Menu</label>
                        <input type="text" name="name" required value="{{ old('name') }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] focus:border-[#EA580C] text-sm font-normal outline-none">
                    </div>

                    {{-- Wajib Tambah Kategori Terlebih Dahulu (Tanpa Template Bawaan) --}}
                    @include('app.products.partials.category-selector')

                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Harga Offline (Warung)</label>
                        <x-rupiah-input name="offline_price_idr" :value="old('offline_price_idr', 0)" required />
                    </div>

                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Modal HPP per Porsi (Opsional)</label>
                        <x-rupiah-input name="manual_hpp_idr" :value="old('manual_hpp_idr', 0)" />
                        <p class="text-[11px] text-[#71717A] mt-1">Isi langsung total modal per porsi jika tidak perlu memecah bahan satu per satu.</p>
                    </div>

                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="font-normal text-[13px] text-[#18181B]">Rincian HPP Lengkap</div>
                                <div class="text-xs text-[#C2410C]">Pecah bahan per porsi &amp; kemasan per menu</div>
                            </div>
                            @if ($isHppLockedByPlan ?? false)
                                <a href="{{ route('app.billing.paywall', ['reason' => 'plan_upgrade', 'feature' => 'hpp', 'tier' => 'pro_plus']) }}"
                                   class="px-2.5 py-0.5 rounded-full bg-white border border-[#EA580C] text-[#C2410C] text-[11px] font-normal shrink-0">
                                    Paket Pro+
                                </a>
                            @elseif (! ($canAccessHppDetail ?? false))
                                <a href="{{ route('app.billing.paywall', ['reason' => 'quota_exceeded', 'feature' => 'hpp']) }}"
                                   class="px-2.5 py-0.5 rounded-full bg-white border border-[#EA580C] text-[#C2410C] text-[11px] font-normal shrink-0">
                                    Upgrade Pro+
                                </a>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px] font-normal shrink-0">
                                    {{ auth()->user()->isProActive() ? (auth()->user()->isTrialUnlockActive() ? 'Trial 7 Hari' : auth()->user()->planTierLabel().' Aktif') : 'Sisa '.($remainingHppQuota ?? ($freeQuotaLimit ?? 3)).'x Gratis' }}
                                </span>
                            @endif
                        </div>

                        @if ($canAccessHppDetail ?? false)
                            <button type="submit"
                                    name="after_save"
                                    value="hpp"
                                    :disabled="categories.length === 0 || !selectedCategory"
                                    :class="(categories.length === 0 || !selectedCategory) ? 'opacity-50 cursor-not-allowed' : 'hover:bg-[#FFEDD5] cursor-pointer'"
                                    class="w-full h-10 px-3.5 rounded-xl bg-white border border-[#EA580C] text-[#C2410C] text-xs sm:text-sm font-normal inline-flex items-center justify-center gap-1.5 transition">
                                <span>Simpan &amp; Tambah Rincian HPP</span>
                                <span>-&gt;</span>
                            </button>
                        @endif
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
                        <h2 class="font-medium text-[15px] text-[#18181B]">Menu Tersimpan (<span x-text="storeCount(listStoreId)">{{ $products->count() }}</span>)</h2>
                        <span class="text-xs text-[#71717A]">Ketuk Detail untuk HPP, Ubah &amp; Hapus</span>
                    </div>

                    {{-- Tab Pilih Toko untuk Lihat Menu Langsung Jadi Satu atau Filter per Toko --}}
                    <div class="p-1.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Filter Menu per Toko">
                        <button type="button"
                                role="tab"
                                @click="selectListStore('all')"
                                :aria-selected="(listStoreId === 'all').toString()"
                                :class="listStoreId === 'all' ? 'bg-[#EA580C] text-white border-[#EA580C] shadow-2xs' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                class="h-8 px-3 rounded-xl border text-xs font-normal transition cursor-pointer inline-flex items-center gap-1">
                            <span>Semua Toko</span>
                            <span class="text-[11px] opacity-80" x-text="'(' + storeCount('all') + ')'"></span>
                        </button>

                        <template x-for="stTab in storesMeta" :key="'list-store-' + stTab.id">
                            <button type="button"
                                    role="tab"
                                    @click="selectListStore(stTab.id)"
                                    :aria-selected="(listStoreId === String(stTab.id)).toString()"
                                    :class="listStoreId === String(stTab.id) ? 'bg-[#EA580C] text-white border-[#EA580C] shadow-2xs' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                    class="h-8 px-3 rounded-xl border text-xs font-normal transition cursor-pointer inline-flex items-center gap-1">
                                <span x-text="stTab.name"></span>
                                <span class="text-[11px] opacity-80" x-text="'(' + storeCount(stTab.id) + ')'"></span>
                            </button>
                        </template>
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

                        <template x-for="catTab in listCategories" :key="'filter-' + listStoreId + '-' + catTab">
                            <button type="button"
                                    @click="filterCategory = catTab"
                                    :class="filterCategory === catTab ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#F4F4F5] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                    class="h-8 px-3 rounded-full border text-xs font-medium transition cursor-pointer inline-flex items-center gap-1">
                                <span x-text="catTab"></span>
                                <span class="text-[11px] opacity-80" x-text="'(' + categoryCount(catTab) + ')'"></span>
                            </button>
                        </template>
                    </div>

                    <div x-show="filterCategory !== 'Semua'" x-cloak class="flex flex-wrap items-center gap-3 pb-1 text-xs">
                        <span class="text-[#71717A]">Kelola kategori <span class="text-[#18181B]" x-text="filterCategory"></span>:</span>
                        <button type="button"
                                @click="jumpToManageCategory(filterCategory, 'edit')"
                                class="text-[#EA580C] hover:underline cursor-pointer">
                            Ubah Nama
                        </button>
                        <button type="button"
                                @click="jumpToManageCategory(filterCategory, 'delete')"
                                class="text-[#DC2626] hover:underline cursor-pointer">
                            Hapus
                        </button>
                    </div>

                    @if ($products->isEmpty())
                        <x-empty-state title="Belum ada menu di usaha ini" description="Tambahkan menu pertama di formulir di atas atau di sebelah kiri." />
                    @else
                        <div x-show="categoryCount(filterCategory) === 0" x-cloak class="py-8 text-center text-xs text-[#71717A] border-t border-[#E4E4E7]">
                            Belum ada menu pada pilihan toko/kategori ini.
                        </div>

                        <div class="border-t border-[#E4E4E7]">
                            @foreach ($products as $prod)
                                <div x-show="matchesListFilters({{ $prod->id }}, {{ $prod->business_profile_id }})"
                                     class="py-3.5 border-b border-[#E4E4E7] last:border-b-0 flex items-center justify-between gap-3 transition-opacity"
                                     :class="!isMenuActive({{ $prod->id }}) ? 'opacity-60' : ''">
                                    <a href="{{ route('app.products.show', $prod) }}"
                                       class="group flex items-center justify-between gap-3 min-w-0 flex-1 py-0.5 rounded-xl transition">
                                        <div class="flex items-start gap-3 min-w-0 flex-1">
                                            @if ($prod->photoUrl())
                                                <img src="{{ $prod->photoUrl() }}" alt="{{ $prod->name }}" class="w-11 h-11 rounded-xl object-cover border border-[#E4E4E7] shrink-0 mt-0.5">
                                            @else
                                                <span class="w-11 h-11 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0 mt-0.5">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                                </span>
                                            @endif
                                            <div class="min-w-0 space-y-1 flex-1">
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="font-normal text-sm text-[#18181B] group-hover:text-[#EA580C] transition-colors truncate">{{ $prod->name }}</span>
                                                    @if ($prod->businessProfile?->business_name_optional)
                                                        <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] font-normal text-[#C2410C] shrink-0">{{ $prod->businessProfile->business_name_optional }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-[#71717A] leading-relaxed">
                                                    <span>Harga Offline: <span class="font-normal text-[#18181B] tabular-nums whitespace-nowrap">@rupiah($prod->offline_price_idr)</span></span>
                                                    <span class="mx-1">·</span>
                                                    <span>Modal HPP: <span class="font-normal text-[#18181B] tabular-nums whitespace-nowrap">@rupiah($prod->cached_hpp_idr)</span></span>
                                                </div>
                                            </div>
                                        </div>
                                        <svg class="w-4 h-4 text-[#A1A1AA] group-hover:text-[#EA580C] shrink-0 transition" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </a>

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
                        <a href="{{ route('app.products.hpp.edit', [$boncos, 'from' => 'index']) }}" class="shrink-0 text-xs font-normal text-[#DC2626] underline">Cek HPP -&gt;</a>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.app>
