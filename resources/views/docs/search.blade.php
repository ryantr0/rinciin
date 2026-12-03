<x-layouts.docs title="Cari Dokumentasi Rinciin" :grouped="$grouped">
    <div class="max-w-3xl mx-auto space-y-6">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('docs.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-[#E4E4E7] text-xs font-semibold text-[#52525B] hover:border-[#EA580C]">
                &lt;- Kembali ke Dokumentasi
            </a>
        </div>

        <div class="rounded-3xl bg-white border border-[#FED7AA] p-6 sm:p-8 space-y-4"
             x-data="{
                 query: @js($query),
                 items: @js($results->map(fn ($a) => [
                     'slug' => $a->slug,
                     'section' => $a->sectionLabel(),
                     'title' => $a->title,
                     'summary' => $a->summary,
                     'url' => match ($a->slug) {
                         'kebijakan-privasi' => route('legal.privacy'),
                         'syarat-ketentuan' => route('legal.terms'),
                         default => route('docs.show', $a->slug),
                     },
                 ])->values()),
                 loading: false,
                 async liveSearch() {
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
             }">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Cari Panduan &amp; Dokumen Legal</h1>

            <form method="GET" action="{{ route('docs.search.page') }}" class="flex items-center gap-2">
                <div class="flex-1 flex items-center gap-2.5 h-12 px-4 rounded-2xl border border-[#E4E4E7] focus-within:border-[#EA580C] bg-[#FAFAFA]">
                    <svg class="w-4 h-4 text-[#EA580C] shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 1010.5 18a7.5 7.5 0 006.15-3.35z"/></svg>
                    <input type="text" name="q" x-model="query" @input.debounce.200ms="liveSearch()" autofocus
                           placeholder="Cari panduan menu, Alarm Boncos, QRIS, atau pasal UU PDP..."
                           class="w-full text-sm bg-transparent outline-none text-[#18181B] placeholder:text-[#71717A]">
                </div>
                <button type="submit" class="h-12 px-5 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-semibold cursor-pointer shrink-0">
                    Cari
                </button>
            </form>

            <div class="space-y-2.5 pt-2">
                <template x-if="loading">
                    <div class="p-6 text-sm text-[#71717A] text-center">Mencari dokumen...</div>
                </template>
                <template x-if="!loading && items.length === 0">
                    <div class="p-6 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm text-[#71717A] text-center">
                        Tidak ditemukan artikel yang cocok dengan kata kunci tersebut.
                    </div>
                </template>
                <template x-for="item in items" :key="item.slug">
                    <a :href="item.url" class="block p-4 rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#FED7AA] transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[#18181B]" x-text="item.title"></span>
                            <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[#52525B]" x-text="item.section"></span>
                        </div>
                        <p class="text-xs text-[#71717A] mt-1" x-text="item.summary"></p>
                    </a>
                </template>
            </div>
        </div>
    </div>
</x-layouts.docs>
