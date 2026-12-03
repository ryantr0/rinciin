<x-layouts.admin title="CMS Konten Publik & Demo Blur" activeTab="system">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('admin.system.index') }}" class="text-xs font-bold text-[#EA580C]"><- Kembali ke WA OTP & Audit</a>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B] mt-1">Editor CMS Konten Publik</h1>
            </div>
        </div>

        {{-- Demo Kalkulator Blur Config --}}
        <div id="demo" class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="font-extrabold text-base">Konfigurasi Demo Kalkulator Blur (Landing Page D00 / M00)</h2>
            <form method="POST" action="{{ route('admin.cms.demo.update') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf @method('PUT')
                <div>
                    <label class="block text-xs font-bold mb-1">Nama Menu Contoh</label>
                    <input type="text" name="product_name" value="{{ $demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah' }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Modal HPP (Rp)</label>
                    <input type="number" name="hpp_idr" value="{{ $demoConfig['hpp_idr'] ?? 14000 }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">Harga Offline (Rp)</label>
                    <input type="number" name="offline_idr" value="{{ $demoConfig['offline_idr'] ?? 20000 }}" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                </div>
                <div class="flex gap-2">
                    <select name="platform" class="flex-1 h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                        @foreach ($platforms as $pl)
                            <option value="{{ $pl->code }}" {{ ($demoConfig['platform'] ?? 'shopeefood') === $pl->code ? 'selected' : '' }}>{{ $pl->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="h-11 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-bold cursor-pointer">Simpan</button>
                </div>
            </form>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2">
                <h2 class="font-extrabold text-sm text-[#18181B] mb-2">Daftar Artikel & Pasal Hukum</h2>
                @foreach ($articles as $art)
                    <a href="{{ route('admin.cms.index', ['slug' => $art->slug]) }}"
                       class="block p-3 rounded-xl border {{ $editingArticle && $editingArticle->id === $art->id ? 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]' : 'bg-[#FAFAFA] border-[#E4E4E7] text-[#18181B]' }} text-xs">
                        <div class="font-bold">{{ $art->title }}</div>
                        <div class="text-[11px] opacity-80">{{ $art->sectionLabel() }} · v{{ $art->version }}</div>
                    </a>
                @endforeach
            </div>

            @if ($editingArticle)
                <div class="lg:col-span-8 bg-white rounded-3xl border border-[#FED7AA] p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-base">Edit: {{ $editingArticle->title }}</h2>
                        <span class="text-xs text-[#71717A]">Slug: {{ $editingArticle->slug }}</span>
                    </div>

                    <form method="POST" action="{{ route('admin.cms.docs.update', $editingArticle) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-bold mb-1">Judul</label>
                                <input type="text" name="title" value="{{ $editingArticle->title }}" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Versi</label>
                                <input type="text" name="version" value="{{ $editingArticle->version }}" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Ringkasan Singkat</label>
                            <input type="text" name="summary" value="{{ $editingArticle->summary }}" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Tanggal Berlaku</label>
                                <input type="date" name="effective_date" value="{{ $editingArticle->effective_date?->toDateString() }}" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Estimasi Baca (menit)</label>
                                <input type="number" name="read_minutes" value="{{ $editingArticle->read_minutes }}" min="1" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-bold">
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Isi Artikel / Pasal (Markdown, tanpa simbol persen & tanpa em-dash)</label>
                            <textarea name="body_markdown" rows="12" required class="w-full p-4 rounded-2xl border border-[#E4E4E7] text-sm font-mono">{{ $editingArticle->body_markdown }}</textarea>
                        </div>

                        <label class="flex items-center gap-2 text-xs font-semibold">
                            <input type="checkbox" name="is_published" value="1" {{ $editingArticle->is_published ? 'checked' : '' }} class="rounded text-[#EA580C]">
                            <span>Terbitkan ke halaman publik</span>
                        </label>

                        <button type="submit" class="h-11 px-6 rounded-xl bg-[#EA580C] text-white text-sm font-bold cursor-pointer">Simpan Pembaruan Konten</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
