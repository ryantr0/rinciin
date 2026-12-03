<div x-show="open"
     x-cloak
     @keydown.escape.window="closeModal()"
     class="fixed inset-0 z-50 flex items-start justify-center pt-16 px-4 bg-[#18181B]/30 backdrop-blur-xs">
    <div @click.outside="closeModal()" class="w-full max-w-xl rounded-3xl bg-[#FFFFFF] border border-[#E4E4E7] shadow-2xl overflow-hidden">
        <div class="flex items-center gap-3 px-5 py-4 border-b border-[#E4E4E7]">
            <svg class="w-5 h-5 text-[#EA580C] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
            <input type="text"
                   x-ref="searchInput"
                   x-model="query"
                   @input.debounce.200ms="search()"
                   placeholder="Cari panduan menu, Alarm Boncos, QRIS, atau pasal UU PDP..."
                   class="w-full text-sm sm:text-base outline-none text-[#18181B] placeholder:text-[#71717A]">
            <button type="button" @click="closeModal()" class="text-xs px-2 py-1 rounded-lg border border-[#E4E4E7] text-[#52525B]">Esc</button>
        </div>

        <div class="max-h-96 overflow-y-auto p-3 space-y-1.5">
            <template x-if="loading">
                <div class="p-4 text-sm text-[#71717A] text-center">Mencari dokumen...</div>
            </template>
            <template x-if="!loading && items.length === 0">
                <div class="p-4 text-sm text-[#71717A] text-center">Tidak ditemukan artikel yang cocok.</div>
            </template>
            <template x-for="item in items" :key="item.slug">
                <a :href="item.url" class="block p-3 rounded-2xl hover:bg-[#FFF7ED] border border-transparent hover:border-[#FED7AA] transition">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-sm text-[#18181B]" x-text="item.title"></span>
                        <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]" x-text="item.section"></span>
                    </div>
                    <p class="text-xs text-[#71717A] mt-0.5" x-text="item.summary"></p>
                </a>
            </template>
        </div>
    </div>
</div>

<script>
function docsSearchModal() {
    return {
        open: false,
        query: '',
        items: [],
        loading: false,
        openModal() {
            this.open = true;
            this.$nextTick(() => {
                this.$refs.searchInput?.focus();
            });
            if (this.items.length === 0) {
                this.search();
            }
        },
        closeModal() {
            this.open = false;
        },
        async search() {
            this.loading = true;
            try {
                const res = await fetch(`{{ route('docs.search') }}?q=${encodeURIComponent(this.query)}`);
                const json = await res.json();
                this.items = json.items || [];
            } catch (e) {
                this.items = [];
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
