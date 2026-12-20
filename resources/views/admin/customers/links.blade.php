<x-layouts.admin title="Link Tracking Ads & Campaign" activeTab="marketing-links" headerTitle="Generator Link Tracking Ads & Campaign" headerBadge="{{ number_format($totals['links_active']) }} Link Aktif">
    <div class="space-y-5">
        {{-- Summary KPIs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rinciin-orange-card rounded-3xl p-4 sm:p-5 text-white space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-white/85">Link Aktif</div>
                <div class="text-2xl tabular-nums">{{ number_format($totals['links_active']) }}</div>
                <div class="text-[11px] text-white/90">Siap disebar ke iklan</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Total Klik (Non-Bot)</div>
                <div class="text-2xl tabular-nums text-[#18181B]">{{ number_format($totals['total_clicks']) }}</div>
                <div class="text-[11px] text-[#71717A]">Sepanjang waktu</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Pendaftar dari Link</div>
                <div class="text-2xl tabular-nums text-[#15803D]">{{ number_format($totals['total_attributed_signups']) }}</div>
                <div class="text-[11px] text-[#71717A]">Teratribusi otomatis</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Total Budget Tercatat</div>
                <div class="text-2xl tabular-nums text-[#18181B]">@rupiah($totals['total_budget_idr'])</div>
                <a href="{{ route('admin.customers.acquisition') }}" class="inline-block text-[11px] text-[#EA580C] hover:underline">Lihat Grafik &amp; Funnel ›</a>
            </div>
        </div>

        {{-- Create New Link Form (Superadmin) --}}
        @if (auth('admin')->user()?->isSuperadmin())
            <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-normal text-[#18181B]">Buat Link Tracking Baru</h2>
                        <p class="text-xs text-[#71717A]">Hasilkan shortlink siap sebar seperti /go/fb-boncos-1 lengkap dengan pelacakan klik &amp; pendaftaran otomatis.</p>
                    </div>
                    <a href="{{ route('admin.customers.acquisition') }}" class="h-9 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs inline-flex items-center">
                        Buka Grafik Klik vs Daftar ›
                    </a>
                </div>

                <form method="POST" action="{{ route('admin.customers.links.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    @csrf
                    <div class="md:col-span-4 space-y-1">
                        <label for="ml_name" class="block text-xs text-[#52525B]">Nama Campaign / Iklan</label>
                        <input id="ml_name" type="text" name="name" value="{{ old('name') }}" required class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                    </div>

                    <div class="md:col-span-3 space-y-1">
                        <label for="ml_slug" class="block text-xs text-[#52525B]">Kode URL /go/... (Opsional)</label>
                        <input id="ml_slug" type="text" name="slug" value="{{ old('slug') }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm font-mono">
                    </div>

                    <div class="md:col-span-3 space-y-1">
                        <label for="ml_channel" class="block text-xs text-[#52525B]">Platform / Channel</label>
                        <select id="ml_channel" name="channel" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                            @foreach ($channels as $chKey => $chLabel)
                                <option value="{{ $chKey }}" {{ old('channel', 'meta_ads') === $chKey ? 'selected' : '' }}>{{ $chLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2 space-y-1">
                        <label for="ml_budget" class="block text-xs text-[#52525B]">Budget Iklan (Rp)</label>
                        <input id="ml_budget" type="number" name="budget_idr" min="0" step="1000" value="{{ old('budget_idr', 0) }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm tabular-nums">
                    </div>

                    <div class="md:col-span-3 space-y-1">
                        <label for="ml_target" class="block text-xs text-[#52525B]">Tujuan Redirect</label>
                        <select id="ml_target" name="target_path" required class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                            @foreach ($targetPaths as $tpKey => $tpLabel)
                                <option value="{{ $tpKey }}" {{ old('target_path', '/') === $tpKey ? 'selected' : '' }}>{{ $tpLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3 space-y-1">
                        <label for="ml_utm_campaign" class="block text-xs text-[#52525B]">UTM Campaign (Opsional)</label>
                        <input id="ml_utm_campaign" type="text" name="utm_campaign" value="{{ old('utm_campaign') }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>

                    <div class="md:col-span-3 space-y-1">
                        <label for="ml_utm_content" class="block text-xs text-[#52525B]">UTM Content / Variasi (Opsional)</label>
                        <input id="ml_utm_content" type="text" name="utm_content" value="{{ old('utm_content') }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>

                    <div class="md:col-span-3">
                        <button type="submit" class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer transition">
                            + Buat Link Tracking
                        </button>
                    </div>

                    <div class="md:col-span-12 space-y-1">
                        <label for="ml_notes" class="block text-xs text-[#52525B]">Catatan Kreatif / Target Audiens (Opsional)</label>
                        <input id="ml_notes" type="text" name="notes" value="{{ old('notes') }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    </div>
                </form>
            </div>
        @endif

        {{-- Filter & List --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
            <form method="GET" action="{{ route('admin.customers.links.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-6 space-y-1">
                    <label for="link_q" class="block text-xs text-[#52525B]">Cari Nama Link, Slug, atau Campaign</label>
                    <input id="link_q" type="text" name="q" value="{{ $search }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>
                <div class="sm:col-span-3 space-y-1">
                    <label for="link_ch" class="block text-xs text-[#52525B]">Filter Channel</label>
                    <select id="link_ch" name="channel" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="semua" {{ $channelFilter === 'semua' ? 'selected' : '' }}>Semua Channel</option>
                        @foreach ($channels as $chKey => $chLabel)
                            <option value="{{ $chKey }}" {{ $channelFilter === $chKey ? 'selected' : '' }}>{{ $chLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3 flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Filter</button>
                    @if ($search !== '' || $channelFilter !== 'semua')
                        <a href="{{ route('admin.customers.links.index') }}" class="h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs inline-flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="space-y-3">
                @forelse ($links as $link)
                    @php
                        $cs = $clickStats->get($link->id);
                        $clicks = (int) ($cs->total_clicks ?? 0);
                        $uniqueClicks = (int) ($cs->unique_clicks ?? 0);
                        $signups = (int) ($signupStats[$link->id] ?? 0);
                        $ps = $paidStats->get($link->id);
                        $paidUsers = (int) ($ps->paid_users ?? 0);
                        $revenueIdr = (int) ($ps->revenue_idr ?? 0);
                        $cvr = $clicks > 0 ? round(($signups / $clicks) * 100, 1) : 0.0;
                        $cpr = ($link->budget_idr > 0 && $signups > 0) ? (int) round($link->budget_idr / $signups) : null;
                        $shortUrl = $link->shortUrl();
                    @endphp
                    <div class="p-4 rounded-2xl border {{ $link->is_active ? 'bg-[#FAFAFA] border-[#E4E4E7]' : 'bg-[#F4F4F5] border-dashed border-[#D4D4D8]' }} space-y-3">
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-[#18181B]">{{ $link->name }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] {{ $link->is_active ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-white text-[#71717A] border border-[#E4E4E7]' }}">
                                        {{ $link->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">
                                        {{ $link->channelLabel() }}
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-[#52525B]">
                                    <span class="font-mono break-all">{{ $shortUrl }}</span>
                                    <button type="button"
                                            onclick="window.copyRinciinLink && window.copyRinciinLink(@js($shortUrl), this)"
                                            class="px-2.5 py-0.5 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-[11px] text-[#18181B] cursor-pointer shrink-0">
                                        Salin Link
                                    </button>
                                </div>
                                @if ($link->notes)
                                    <div class="text-[11px] text-[#71717A]">{{ $link->notes }}</div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <a href="{{ route('admin.customers.acquisition', ['link_id' => $link->id]) }}"
                                   class="h-8 px-3 rounded-xl bg-white border border-[#FED7AA] text-[#C2410C] text-xs inline-flex items-center">
                                    Grafik ›
                                </a>
                                @if (auth('admin')->user()?->isSuperadmin())
                                    <a href="{{ route('admin.customers.links.edit', $link) }}"
                                       class="h-8 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs text-[#18181B] inline-flex items-center">
                                        Ubah
                                    </a>
                                    <form method="POST" action="{{ route('admin.customers.links.toggle', $link) }}">
                                        @csrf
                                        <button type="submit" class="h-8 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs text-[#52525B] cursor-pointer">
                                            {{ $link->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                    <form method="POST"
                                          action="{{ route('admin.customers.links.destroy', $link) }}"
                                          data-swal-confirm="delete"
                                          data-swal-title="Hapus Link Tracking?"
                                          data-swal-text="Link /go/{{ $link->slug }} akan dihapus. Data historis klik dan pendaftar tetap aman tersimpan.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="h-8 px-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-xs cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 pt-2.5 border-t border-[#E4E4E7] text-xs">
                            <div>
                                <div class="text-[10px] text-[#71717A]">Total Klik</div>
                                <div class="tabular-nums text-[#18181B]">{{ number_format($clicks) }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-[#71717A]">Klik Unik</div>
                                <div class="tabular-nums text-[#18181B]">{{ number_format($uniqueClicks) }}</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-[#71717A]">Jumlah Daftar</div>
                                <div class="tabular-nums text-[#15803D]">{{ number_format($signups) }} ({{ number_format($cvr, 1) }}%)</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-[#71717A]">Bayar Pro</div>
                                <div class="tabular-nums text-[#C2410C]">{{ number_format($paidUsers) }} user</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-[#71717A]">Omzet</div>
                                <div class="tabular-nums text-[#18181B]">@rupiah($revenueIdr)</div>
                            </div>
                            <div>
                                <div class="text-[10px] text-[#71717A]">Budget / CPR</div>
                                <div class="tabular-nums text-[#18181B]">
                                    @rupiah($link->budget_idr)
                                    @if ($cpr !== null)
                                        <span class="text-[10px] text-[#71717A]">· @rupiah($cpr)/daftar</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada link tracking iklan" description="Buat link pertama di form atas untuk melacak jumlah klik dan pendaftar dari Meta Ads, TikTok Ads, atau konten organik." />
                @endforelse
            </div>

            <div>
                {{ $links->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
