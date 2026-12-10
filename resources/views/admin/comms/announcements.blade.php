<x-layouts.admin title="Pengumuman In-App Dashboard User" activeTab="announcements" headerTitle="Banner Pengumuman Dashboard Merchant">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Terbitkan Banner In-App Baru</h2>
            @if (auth('admin')->user()?->isSuperadmin())
                <form method="POST" action="{{ route('admin.comms.announcements.store') }}" class="space-y-3.5">
                    @csrf
                    <div class="space-y-1">
                        <label for="ann_title" class="block text-xs text-[#52525B]">Judul Pengumuman</label>
                        <input id="ann_title" type="text" name="title" value="{{ old('title') }}" required class="w-full h-11 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="space-y-1">
                        <label for="ann_body" class="block text-xs text-[#52525B]">Pesan Singkat</label>
                        <textarea id="ann_body" name="body" rows="3" required class="w-full p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">{{ old('body') }}</textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="ann_tone" class="block text-xs text-[#52525B]">Nada / Warna Banner</label>
                            <select id="ann_tone" name="tone" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                                <option value="info">Info (Netral)</option>
                                <option value="promo">Promo (Oranye Brand)</option>
                                <option value="warning">Peringatan (Merah)</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <label for="ann_plan" class="block text-xs text-[#52525B]">Target Pengguna</label>
                            <select id="ann_plan" name="target_plan" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                                <option value="all">Semua Merchant</option>
                                <option value="free">Hanya Akun Gratis</option>
                                <option value="pro">Hanya Pelanggan Pro</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="space-y-1">
                            <label for="ann_cta_label" class="block text-xs text-[#52525B]">Teks Tombol CTA (Opsional)</label>
                            <input id="ann_cta_label" type="text" name="cta_label" value="{{ old('cta_label') }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        </div>
                        <div class="space-y-1">
                            <label for="ann_cta_url" class="block text-xs text-[#52525B]">Link Tujuan CTA (Opsional)</label>
                            <input id="ann_cta_url" type="text" name="cta_url" value="{{ old('cta_url') }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label for="ann_ends_at" class="block text-xs text-[#52525B]">Berakhir Otomatis Tanggal (Opsional)</label>
                        <input id="ann_ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at') }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>

                    <button type="submit" class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal cursor-pointer">
                        Terbitkan Pengumuman ke User App
                    </button>
                </form>
            @else
                <div class="p-4 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-xs text-[#C2410C]">
                    Penerbitan banner dashboard user khusus Superadmin.
                </div>
            @endif
        </div>

        <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Daftar Banner Pengumuman ({{ $announcements->count() }})</h2>
            <div class="space-y-3">
                @forelse ($announcements as $ann)
                    <div class="p-4 rounded-2xl border {{ $ann->is_active ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-[#18181B]">{{ $ann->title }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] text-[#52525B]">Target: {{ strtoupper($ann->target_plan) }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $ann->is_active ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#71717A]' }}">
                                    {{ $ann->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            @if (auth('admin')->user()?->isSuperadmin())
                                <div class="flex items-center gap-2 text-xs">
                                    <form method="POST" action="{{ route('admin.comms.announcements.toggle', $ann) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-white border border-[#E4E4E7] cursor-pointer">
                                            {{ $ann->is_active ? 'Matikan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.comms.announcements.destroy', $ann) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="h-8 px-3 rounded-lg bg-white border border-[#FECACA] text-[#DC2626] cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            @endif
                        </div>
                        <div class="text-xs text-[#52525B]">{{ $ann->body }}</div>
                        @if ($ann->cta_label)
                            <div class="text-[11px] text-[#C2410C]">Tombol: {{ $ann->cta_label }} ({{ $ann->cta_url }})</div>
                        @endif
                    </div>
                @empty
                    <x-empty-state title="Belum ada banner pengumuman" description="Buat pengumuman penting atau promo aktif agar muncul langsung di layar user." />
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.admin>
