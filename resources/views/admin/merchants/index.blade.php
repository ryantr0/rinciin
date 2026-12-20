@php
    $segmentTabs = [
        'semua' => ['label' => 'Semua', 'count' => $counts['semua'] ?? 0],
        'pro' => ['label' => 'Pro Aktif', 'count' => $counts['pro'] ?? 0],
        'free' => ['label' => 'Gratis', 'count' => $counts['free'] ?? 0],
        'quota_full' => ['label' => "Mentok {$quotaLimit}/{$quotaLimit}", 'count' => $counts['quota_full'] ?? 0],
        'expiring' => ['label' => 'Hampir Habis', 'count' => $counts['expiring'] ?? 0],
        'churn' => ['label' => 'Expired/Churn', 'count' => $counts['churn'] ?? 0],
        'boncos' => ['label' => 'Alarm Boncos', 'count' => $counts['boncos'] ?? 0],
        'multi_outlet' => ['label' => 'Multi-Cabang', 'count' => $counts['multi_outlet'] ?? 0],
        'new_7d' => ['label' => 'Baru 7 Hari', 'count' => $counts['new_7d'] ?? 0],
        'pasif' => ['label' => 'Pasif', 'count' => $counts['pasif'] ?? 0],
        'diblokir' => ['label' => 'Diblokir', 'count' => $counts['diblokir'] ?? 0],
    ];
@endphp
<x-layouts.admin title="Direktori Customer 360 & CRM" activeTab="merchants" headerTitle="Direktori Customer & Segmentasi CRM" headerBadge="{{ number_format($counts['semua'] ?? 0) }} Akun · {{ number_format($counts['outlets'] ?? 0) }} Toko">
    <div class="space-y-5">
        {{-- Search, Filters & CSV Export --}}
        <form method="GET" action="{{ route('admin.merchants.index') }}" class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
            <input type="hidden" name="filter" value="{{ $filter }}">

            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-4 space-y-1">
                    <label for="search_q" class="block text-xs text-[#52525B]">Cari Nama, No WA, Email, Nama Toko, Kota, atau Order ID</label>
                    <input id="search_q" type="text" name="q" value="{{ $searchQuery }}"
                           class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>

                <div class="md:col-span-2 space-y-1">
                    <label for="filter_source" class="block text-xs text-[#52525B]">Sumber Kenal Rinciin</label>
                    <select id="filter_source" name="source" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="semua" {{ $selectedSource === 'semua' ? 'selected' : '' }}>Semua Sumber</option>
                        @foreach ($acquisitionLabels as $code => $label)
                            <option value="{{ $code }}" {{ $selectedSource === $code ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                        <option value="none" {{ in_array($selectedSource, ['none', 'unrecorded'], true) ? 'selected' : '' }}>Belum Dicatat</option>
                    </select>
                </div>

                <div class="md:col-span-2 space-y-1">
                    <label for="filter_tag" class="block text-xs text-[#52525B]">Tag CRM</label>
                    <select id="filter_tag" name="tag" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="0">Semua Tag</option>
                        @foreach ($allTags as $tag)
                            <option value="{{ $tag->id }}" {{ (int) $selectedTag === (int) $tag->id ? 'selected' : '' }}>{{ $tag->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 space-y-1">
                    <label for="filter_sort" class="block text-xs text-[#52525B]">Urutkan</label>
                    <select id="filter_sort" name="sort" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="terbaru" {{ $sort === 'terbaru' ? 'selected' : '' }}>Daftar Terbaru</option>
                        <option value="aktif_terakhir" {{ $sort === 'aktif_terakhir' ? 'selected' : '' }}>Aktif Terakhir</option>
                        <option value="omzet_tertinggi" {{ $sort === 'omzet_tertinggi' ? 'selected' : '' }}>Porsi Terbanyak (30h)</option>
                        <option value="pro_segera_habis" {{ $sort === 'pro_segera_habis' ? 'selected' : '' }}>Pro Segera Berakhir</option>
                        <option value="toko_terbanyak" {{ $sort === 'toko_terbanyak' ? 'selected' : '' }}>Outlet Terbanyak</option>
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center gap-2">
                    <button type="submit" class="flex-1 h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                        Terapkan
                    </button>
                    <a href="{{ route('admin.merchants.export', request()->query()) }}"
                       class="h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] text-xs text-[#18181B] inline-flex items-center shrink-0">
                        CSV
                    </a>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-1 text-xs">
                <label class="text-[#71717A]" for="filter_security">Keamanan:</label>
                <select id="filter_security" name="security" class="h-8 px-2.5 rounded-lg bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="semua" {{ $selectedSecurity === 'semua' ? 'selected' : '' }}>Semua Mode</option>
                    <option value="none" {{ $selectedSecurity === 'none' ? 'selected' : '' }}>Masuk Langsung</option>
                    <option value="pin" {{ $selectedSecurity === 'pin' ? 'selected' : '' }}>PIN 6 Digit</option>
                    <option value="password" {{ $selectedSecurity === 'password' ? 'selected' : '' }}>Password</option>
                    <option value="otp" {{ $selectedSecurity === 'otp' ? 'selected' : '' }}>OTP WhatsApp</option>
                </select>
                @if ($searchQuery !== '' || !in_array($selectedSource, ['', 'semua'], true) || (int) $selectedTag > 0 || !in_array($selectedSecurity, ['', 'semua'], true) || $filter !== 'semua')
                    <a href="{{ route('admin.merchants.index') }}" class="text-[#EA580C] hover:underline">Reset Semua Filter</a>
                @endif
            </div>
        </form>

        {{-- Sumber Kenal Rinciin Summary Pills --}}
        @if ($acquisitionBreakdown->isNotEmpty())
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs text-[#52525B]">Sumber Kenal Rinciin:</span>
                    <a href="{{ route('admin.customers.acquisition') }}" class="text-xs text-[#EA580C] hover:underline">Lihat Funnel &amp; Konversi ›</a>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach ($acquisitionBreakdown as $acq)
                        <a href="{{ route('admin.merchants.index', array_merge(request()->except('page'), ['source' => $acq['code']])) }}"
                           class="px-3 py-1 rounded-full text-xs border {{ $selectedSource === $acq['code'] ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7]' }}">
                            {{ $acq['label'] }} ({{ $acq['count'] }})
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- 11 Segment Tabs --}}
        <div class="flex flex-wrap gap-1.5">
            @foreach ($segmentTabs as $segKey => $segMeta)
                @php $activeSeg = $filter === $segKey; @endphp
                <a href="{{ route('admin.merchants.index', array_merge(request()->except('page'), ['filter' => $segKey])) }}"
                   class="px-3 py-1.5 rounded-full text-xs border transition {{ $activeSeg ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#FED7AA]' }}">
                    {{ $segMeta['label'] }} <span class="tabular-nums opacity-85">({{ $segMeta['count'] }})</span>
                </a>
            @endforeach
        </div>

        {{-- Directory Cards --}}
        <div class="space-y-3">
            @forelse ($merchants as $m)
                @php
                    $storeCount = $m->businessProfiles->count();
                    $productCount = $m->businessProfiles->sum('products_count');
                    $boncosCount = $m->businessProfiles->sum('boncos_products_count');
                    $calcCount = (int) ($calcByUser[$m->id] ?? 0);
                    $portions30d = (int) ($portions30dByUser[$m->id] ?? 0);
                    $sourceDisplay = $m->acquisition_source ? $m->acquisitionSourceLabel() : null;
                @endphp
                <div class="bg-white rounded-3xl border {{ $m->isBlocked() ? 'border-[#FECACA] bg-[#FEF2F2]/40' : 'border-[#E4E4E7]' }} p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.merchants.show', $m) }}" class="text-base text-[#18181B] hover:text-[#EA580C]">
                                {{ $m->displayName() }}
                            </a>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ $m->isProActive() ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : ($m->plan_status->value === 'expired' ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#F4F4F5] text-[#52525B]') }}">
                                {{ strtoupper($m->plan_status->value) }}
                                @if ($m->isProActive() && $m->pro_expires_at)
                                    · s/d {{ $m->pro_expires_at->format('d M Y') }}
                                @endif
                            </span>
                            @if ($m->is_partner)
                                <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">Rekanan</span>
                            @endif
                            @if ($m->isBlocked())
                                <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px]">DIBLOKIR</span>
                            @endif
                            @if ($boncosCount > 0)
                                <span class="px-2 py-0.5 rounded-full bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626] text-[10px]">{{ $boncosCount }} Menu Boncos</span>
                            @endif
                        </div>

                        <div class="text-xs text-[#71717A] flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>{{ $m->formattedWhatsapp() }}</span>
                            <span>{{ $storeCount }} outlet · {{ $productCount }} menu · {{ $calcCount }} hitung · {{ number_format($portions30d) }} porsi (30h)</span>
                            <span>Kuota gratis max: {{ $m->maxFreeQuotaUsed() }}/{{ $quotaLimit }}</span>
                            @if ($sourceDisplay)
                                <span>Sumber: {{ $sourceDisplay }}</span>
                            @endif
                            @if ($m->last_active_at)
                                <span>Aktif {{ $m->last_active_at->diffForHumans() }}</span>
                            @endif
                        </div>

                        @if ($m->tags->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                @foreach ($m->tags as $tag)
                                    <span class="px-2 py-0.5 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-[10px] text-[#52525B]">
                                        #{{ $tag->name }}
                                    </span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <a href="{{ route('admin.merchants.show', $m) }}"
                           class="h-9 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs inline-flex items-center">
                            Customer 360° ›
                        </a>
                        <a href="{{ route('admin.merchants.action', [$m, 'extend']) }}"
                           class="h-9 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#FED7AA] text-xs text-[#18181B] inline-flex items-center">
                            + Pro
                        </a>
                        <form method="POST" action="{{ route('admin.merchants.impersonate', $m) }}">
                            @csrf
                            <button type="submit" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs text-[#52525B] cursor-pointer">
                                Masuk Akun
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <x-empty-state title="Tidak ada merchant pada kriteria ini" description="Coba ubah filter segmen, sumber akuisisi, atau kata kunci pencarian." />
            @endforelse
        </div>

        <div>
            {{ $merchants->links() }}
        </div>
    </div>
</x-layouts.admin>
