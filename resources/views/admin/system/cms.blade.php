<x-layouts.admin title="CMS Konten Publik, Demo & Status Insiden" activeTab="cms" headerTitle="Editor CMS Konten, Demo & Insiden Layanan" :backUrl="route('admin.system.index')">
    <div class="space-y-6">
        {{-- Demo Kalkulator Blur Config --}}
        <div id="demo" class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Konfigurasi Demo Kalkulator Blur (Landing Page D00 / M00)</h2>
            @if (auth('admin')->user()?->isSuperadmin())
            <form method="POST" action="{{ route('admin.cms.demo.update') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                @csrf @method('PUT')
                <div class="space-y-1">
                    <label for="demo_product_name" class="block text-xs text-[#52525B]">Nama Menu Contoh</label>
                    <input id="demo_product_name" type="text" name="product_name" value="{{ $demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah' }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>
                <div class="space-y-1">
                    <label for="demo_hpp_idr" class="block text-xs text-[#52525B]">Modal HPP (Rp)</label>
                    <input id="demo_hpp_idr" type="number" name="hpp_idr" value="{{ $demoConfig['hpp_idr'] ?? 14000 }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                </div>
                <div class="space-y-1">
                    <label for="demo_offline_idr" class="block text-xs text-[#52525B]">Harga Offline (Rp)</label>
                    <input id="demo_offline_idr" type="number" name="offline_idr" value="{{ $demoConfig['offline_idr'] ?? 20000 }}" required class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                </div>
                <div class="flex gap-2 items-end">
                    <div class="flex-1 space-y-1">
                        <label for="demo_platform" class="block text-xs text-[#52525B]">Platform Demo</label>
                        <select id="demo_platform" name="platform" class="w-full h-11 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            @foreach ($platforms as $pl)
                                <option value="{{ $pl->code }}" {{ ($demoConfig['platform'] ?? 'shopeefood') === $pl->code ? 'selected' : '' }}>{{ $pl->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="h-11 px-4 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Simpan</button>
                </div>
            </form>
            @else
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A]">
                    Menu Demo: {{ $demoConfig['product_name'] ?? 'Ayam Geprek Sambal Matah' }} · HPP @rupiah($demoConfig['hpp_idr'] ?? 14000) · Offline @rupiah($demoConfig['offline_idr'] ?? 20000). Hanya Superadmin yang dapat mengubah konfigurasi ini.
                </div>
            @endif
        </div>

        {{-- Manajemen Insiden Halaman /status --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Pembaruan Status &amp; Insiden Layanan Publik (/status)</h2>
                    <p class="text-xs text-[#71717A]">Publikasikan pengumuman gangguan atau pemulihan layanan yang langsung tampil di halaman /status.</p>
                </div>
                <a href="{{ route('system.status') }}" target="_blank" rel="noopener noreferrer" class="text-xs text-[#EA580C] hover:underline">Lihat Halaman /status ↗</a>
            </div>

            @if (auth('admin')->user()?->isSuperadmin())
                <form method="POST" action="{{ route('admin.cms.incidents.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4">
                    @csrf
                    <div class="sm:col-span-3 space-y-1">
                        <label for="inc_comp" class="block text-xs text-[#52525B]">Komponen</label>
                        <select id="inc_comp" name="component_key" class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                            @foreach ($componentLabels as $cKey => $cLabel)
                                <option value="{{ $cKey }}">{{ $cLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-5 space-y-1">
                        <label for="inc_title" class="block text-xs text-[#52525B]">Judul Insiden / Pembaruan</label>
                        <input id="inc_title" type="text" name="title" required class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="inc_status" class="block text-xs text-[#52525B]">Status</label>
                        <select id="inc_status" name="status" class="w-full h-10 px-2.5 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                            <option value="investigating">Investigating</option>
                            <option value="identified">Identified</option>
                            <option value="monitoring">Monitoring</option>
                            <option value="resolved">Resolved</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="inc_impact" class="block text-xs text-[#52525B]">Dampak</label>
                        <select id="inc_impact" name="impact" class="w-full h-10 px-2.5 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                            <option value="minor">Minor</option>
                            <option value="major">Major</option>
                            <option value="none">None</option>
                        </select>
                    </div>
                    <div class="sm:col-span-10 space-y-1">
                        <label for="inc_note" class="block text-xs text-[#52525B]">Keterangan Kronologi</label>
                        <input id="inc_note" type="text" name="note" required class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full h-10 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">+ Publikasikan</button>
                    </div>
                </form>
            @endif

            @if ($incidents->isNotEmpty())
                <div class="space-y-2.5">
                    @foreach ($incidents as $inc)
                        <div class="p-3.5 rounded-2xl border {{ $inc->status === 'resolved' ? 'bg-[#FAFAFA] border-[#E4E4E7]' : 'bg-[#FFF7ED] border-[#FED7AA]' }} flex flex-wrap items-center justify-between gap-3 text-xs">
                            <div>
                                <div class="text-sm text-[#18181B]">{{ $inc->title }}</div>
                                <div class="text-[#71717A]">{{ $componentLabels[$inc->component_key] ?? $inc->component_key }} · Status: {{ strtoupper($inc->status) }} · {{ $inc->created_at?->format('d M Y H:i') }}</div>
                            </div>
                            @if (auth('admin')->user()?->isSuperadmin())
                                <form method="POST" action="{{ route('admin.cms.incidents.update', $inc) }}" class="flex items-center gap-2">
                                    @csrf @method('PUT')
                                    <select name="status" class="h-8 px-2 rounded-lg bg-white border border-[#E4E4E7] text-xs">
                                        @foreach (['investigating', 'identified', 'monitoring', 'resolved'] as $stOpt)
                                            <option value="{{ $stOpt }}" {{ $inc->status === $stOpt ? 'selected' : '' }}>{{ ucfirst($stOpt) }}</option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="h-8 px-3 rounded-lg bg-[#EA580C] text-white cursor-pointer">Update</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Articles Editor --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2.5">
                <h2 class="text-sm font-normal text-[#18181B] mb-2">Daftar Artikel &amp; Pasal Hukum</h2>
                @foreach ($articles as $art)
                    <a href="{{ route('admin.cms.index', ['slug' => $art->slug]) }}"
                       class="block p-3 rounded-xl border {{ $editingArticle && $editingArticle->id === $art->id ? 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]' : 'bg-[#FAFAFA] border-[#E4E4E7] text-[#18181B]' }} text-xs">
                        <div>{{ $art->title }}</div>
                        <div class="text-[11px] opacity-80">{{ $art->sectionLabel() }} · v{{ $art->version }}</div>
                    </a>
                @endforeach
            </div>

            @if ($editingArticle)
                <div class="lg:col-span-8 bg-white rounded-3xl border border-[#FED7AA] p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-normal text-[#18181B]">Edit: {{ $editingArticle->title }}</h2>
                        <span class="text-xs text-[#71717A]">Slug: {{ $editingArticle->slug }}</span>
                    </div>

                    @if (auth('admin')->user()?->isSuperadmin())
                    <form method="POST" action="{{ route('admin.cms.docs.update', $editingArticle) }}" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="sm:col-span-2 space-y-1">
                                <label for="art_title" class="block text-xs text-[#52525B]">Judul</label>
                                <input id="art_title" type="text" name="title" value="{{ $editingArticle->title }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            </div>
                            <div class="space-y-1">
                                <label for="art_ver" class="block text-xs text-[#52525B]">Versi</label>
                                <input id="art_ver" type="text" name="version" value="{{ $editingArticle->version }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="art_summary" class="block text-xs text-[#52525B]">Ringkasan Singkat</label>
                            <input id="art_summary" type="text" name="summary" value="{{ $editingArticle->summary }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="art_date" class="block text-xs text-[#52525B]">Tanggal Berlaku</label>
                                <input id="art_date" type="date" name="effective_date" value="{{ $editingArticle->effective_date?->toDateString() }}" class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                            </div>
                            <div class="space-y-1">
                                <label for="art_min" class="block text-xs text-[#52525B]">Estimasi Baca (menit)</label>
                                <input id="art_min" type="number" name="read_minutes" value="{{ $editingArticle->read_minutes }}" min="1" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                            </div>
                        </div>

                        <div class="space-y-1">
                            <label for="art_body" class="block text-xs text-[#52525B]">Isi Artikel / Pasal (Markdown, tanpa simbol persen &amp; tanpa em-dash)</label>
                            <textarea id="art_body" name="body_markdown" rows="10" required class="w-full p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm font-mono">{{ $editingArticle->body_markdown }}</textarea>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-[#52525B]">
                            <input type="checkbox" name="is_published" value="1" {{ $editingArticle->is_published ? 'checked' : '' }} class="rounded text-[#EA580C]">
                            <span>Terbitkan ke halaman publik</span>
                        </label>

                        <button type="submit" class="h-11 px-6 rounded-xl bg-[#EA580C] text-white text-sm cursor-pointer">Simpan Pembaruan Konten</button>
                    </form>
                    @else
                        <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A]">
                            Pratinjau konten: {{ $editingArticle->summary }}. Perubahan artikel hanya dapat dilakukan oleh Superadmin.
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
