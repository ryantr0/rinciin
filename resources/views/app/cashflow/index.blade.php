@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 0 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
    $rangeQuery = array_merge([
        'start_date' => $startDate->toDateString(),
        'end_date' => $endDate->toDateString(),
    ], $tokoQuery);
    $todayDate = now()->startOfDay();
    $rangeBadge = $summary['is_single_day']
        ? $endDate->translatedFormat('d M Y')
        : $startDate->translatedFormat('d M').' s.d. '.$endDate->translatedFormat('d M Y');
    $isTodayActive = $startDate->isSameDay($todayDate) && $endDate->isSameDay($todayDate);
    $isSevenDaysActive = $startDate->isSameDay($todayDate->copy()->subDays(6)) && $endDate->isSameDay($todayDate);
    $isMonthActive = $startDate->isSameDay($todayDate->copy()->startOfMonth()) && $endDate->isSameDay($todayDate);
@endphp
<x-layouts.app title="Arus Kas Harian" activeMenu="cashflow" headerTitle="Arus Kas Harian" :headerBadge="$rangeBadge">
    <div class="space-y-4">
        @if ($storesCount > 0)
            <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Arus Kas">
                <a href="{{ route('app.cashflow.index', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'toko' => 'all']) }}"
                   role="tab"
                   aria-selected="{{ $activeToko === 'all' ? 'true' : 'false' }}"
                   class="h-9 px-3.5 rounded-full border text-xs font-normal inline-flex items-center transition {{ $activeToko === 'all' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50' }}">
                    Semua Toko
                </a>
                @foreach ($storesList as $st)
                    <a href="{{ route('app.cashflow.index', ['start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString(), 'toko' => $st->id]) }}"
                       role="tab"
                       aria-selected="{{ $activeToko === (string) $st->id ? 'true' : 'false' }}"
                       class="h-9 px-3.5 rounded-full border text-xs font-normal inline-flex items-center transition {{ $activeToko === (string) $st->id ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50' }}">
                        {{ $st->business_name_optional }}
                    </a>
                @endforeach
            </div>
        @endif

        {{-- Baris Paling Atas: Preset Periode, Jam Realtime & Dropdown Rekap (PDF / CSV) --}}
        <div class="flex flex-wrap items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center whitespace-nowrap border transition {{ $isTodayActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    Hari Ini
                </a>
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->copy()->subDays(6)->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center whitespace-nowrap border transition {{ $isSevenDaysActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    7 Hari
                </a>
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->copy()->startOfMonth()->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center whitespace-nowrap border transition {{ $isMonthActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    Bulan Ini
                </a>
            </div>

            <div class="flex items-center justify-between sm:justify-end gap-2 w-full sm:w-auto shrink-0">
                <x-realtime-clock-pill label="Jam" />
                <div class="relative shrink-0" x-data="{ rekapOpen: false }" @click.outside="rekapOpen = false">
                <button type="button"
                        @click="rekapOpen = !rekapOpen"
                        aria-haspopup="true"
                        :aria-expanded="rekapOpen.toString()"
                        class="h-10 px-4 rounded-xl bg-[#18181B] hover:bg-[#27272A] text-white text-xs sm:text-sm font-normal inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                    <span>Rekap</span>
                    <svg class="w-4 h-4 transition-transform" :class="rekapOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div x-show="rekapOpen"
                     x-cloak
                     x-transition.opacity.duration.150ms
                     class="absolute right-0 mt-2 w-48 rounded-2xl bg-white border border-[#E4E4E7] shadow-lg p-1.5 z-40">
                    <a href="{{ route('app.cashflow.export.pdf', $rangeQuery) }}"
                       @click="rekapOpen = false"
                       class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-normal text-[#18181B] hover:bg-[#F4F4F5] transition">
                        <span>Download PDF</span>
                        <span class="px-1.5 py-0.5 rounded bg-[#18181B] text-white text-[10px]">PDF</span>
                    </a>
                    <a href="{{ route('app.cashflow.export.csv', $rangeQuery) }}"
                       @click="rekapOpen = false"
                       class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-xs sm:text-sm font-normal text-[#18181B] hover:bg-[#F4F4F5] transition">
                        <span>Download CSV</span>
                        <span class="px-1.5 py-0.5 rounded bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] text-[10px]">CSV</span>
                    </a>
                </div>
                </div>
            </div>
        </div>

        {{-- Pemilih Rentang Tanggal Wajib --}}
        <form method="GET" action="{{ route('app.cashflow.index') }}" class="bg-white rounded-2xl border border-[#E4E4E7] p-3.5 sm:p-4">
            @if ($storesCount > 1 && $activeToko !== 'all')
                <input type="hidden" name="toko" value="{{ $activeToko }}">
            @endif
            <div class="grid grid-cols-2 sm:grid-cols-12 gap-2.5 items-end">
                <div class="sm:col-span-5 min-w-0">
                    <label for="cashflow-start-date" class="block text-[11px] font-normal text-[#71717A] mb-1">Dari Tanggal</label>
                    <input id="cashflow-start-date"
                           type="date"
                           name="start_date"
                           value="{{ $startDate->toDateString() }}"
                           max="{{ now()->toDateString() }}"
                           required
                           class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs sm:text-sm font-normal text-[#18181B] tabular-nums outline-none focus:border-[#EA580C]">
                </div>
                <div class="sm:col-span-5 min-w-0">
                    <label for="cashflow-end-date" class="block text-[11px] font-normal text-[#71717A] mb-1">Sampai Tanggal</label>
                    <input id="cashflow-end-date"
                           type="date"
                           name="end_date"
                           value="{{ $endDate->toDateString() }}"
                           max="{{ now()->toDateString() }}"
                           required
                           class="w-full h-10 px-3 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] text-xs sm:text-sm font-normal text-[#18181B] tabular-nums outline-none focus:border-[#EA580C]">
                </div>
                <div class="col-span-2 sm:col-span-2 flex gap-2">
                    <button type="submit" class="w-full h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs sm:text-sm font-normal transition cursor-pointer whitespace-nowrap">
                        Tampilkan
                    </button>
                </div>
            </div>
        </form>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Hero Saldo Kas Akhir (tanpa Bersih) + Pure Pemasukan & Pengeluaran Kas List --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-4">
                <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] uppercase opacity-80">
                                {{ $summary['is_single_day'] ? 'Saldo Kas Akhir Hari Ini' : 'Saldo Kas Akhir Periode' }}
                            </div>
                            <div class="text-xl sm:text-2xl font-normal tabular-nums mt-0.5">@rupiah($summary['saldo_kas_akhir'])</div>
                            @if (! $summary['is_single_day'])
                                <div class="text-[11px] opacity-85 mt-0.5">{{ $rangeBadge }} ({{ $summary['days_count'] }} hari)</div>
                            @endif
                        </div>
                        {{-- Clickable Opening Balance Chip (anchors on startDate) --}}
                        <a href="{{ route('app.cashflow.opening.edit', array_merge(['date' => $startDate->toDateString()], $tokoQuery)) }}"
                           class="inline-flex items-center px-3 py-1 rounded-full bg-white/20 hover:bg-white/30 text-xs font-normal backdrop-blur transition shrink-0">
                            Saldo Awal: @rupiah($summary['opening_balance_idr']) ✎
                        </a>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-3 border-t border-white/25 text-xs font-normal tabular-nums">
                        <div class="px-2.5 py-2 rounded-xl bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]">
                            Masuk: +@rupiah($summary['total_kas_masuk'])
                        </div>
                        <div class="px-2.5 py-2 rounded-xl bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">
                            Keluar: -@rupiah($summary['total_kas_keluar_riil'])
                        </div>
                    </div>
                </div>

                <a href="{{ route('app.cashflow.create', array_merge(['date' => $endDate->toDateString()], $tokoQuery)) }}" class="lg:hidden w-full h-12 rounded-2xl bg-[#EA580C] text-white font-normal text-sm flex items-center justify-center">
                    + Input Arus Kas
                </a>

                {{-- Rincian Pemasukan per Platform --}}
                @include('app.partials.platform-income-breakdown', [
                    'rows' => $summary['platform_income_breakdown'] ?? collect(),
                    'mode' => 'cashflow',
                    'title' => 'Rincian Pemasukan per Platform',
                ])

                {{-- Daftar Pemasukan: Penjualan Terhubung + Pemasukan Kas Lain (Hijau) --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="font-normal text-sm text-[#18181B]">
                            {{ $summary['is_single_day'] ? 'Pemasukan Hari Ini' : 'Pemasukan Periode Ini' }}
                        </h2>
                        @if (($summary['omzet_masuk'] ?? 0) > 0)
                            <a href="{{ route('app.sales.index', array_merge(['date' => $endDate->toDateString()], $tokoQuery)) }}"
                               class="text-[11px] font-normal text-[#15803D] hover:underline shrink-0">
                                Penjualan: +@rupiah($summary['omzet_masuk']) ›
                            </a>
                        @endif
                    </div>

                    @if (($summary['sale_groups'] ?? collect())->isNotEmpty())
                        <div class="space-y-2">
                            <div class="flex items-center justify-between px-0.5">
                                <span class="text-[11px] font-normal text-[#15803D]">Penjualan Terhubung ({{ $summary['sale_groups']->count() }} order · {{ $summary['total_porsi'] }} porsi)</span>
                            </div>
                            @foreach ($summary['sale_groups'] as $group)
                                @php
                                    $firstSale = $group->first();
                                    $groupOmzet = (int) $group->sum('total_omzet_idr');
                                    $groupQty = (int) $group->sum('qty');
                                    $saleUrl = route('app.sales.index', ['date' => $firstSale->sale_date->toDateString()]);
                                @endphp
                                <a href="{{ $saleUrl }}"
                                   class="block p-3 rounded-2xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#FED7AA] transition text-xs space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                                            @if ($firstSale->order_number)
                                                <span class="font-normal text-sm text-[#18181B] tabular-nums">{{ $firstSale->order_number }}</span>
                                            @endif
                                            @include('app.sales.partials.origin-badges', ['entry' => $firstSale, 'tone' => 'sale', 'compact' => true])
                                            <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] font-normal text-[#15803D]">Penjualan</span>
                                            @if ($firstSale->resolvedTimeLabel() !== '-')
                                                <span class="text-[10px] text-[#52525B] tabular-nums">{{ $firstSale->resolvedTimeLabel() }} WIB</span>
                                            @endif
                                        </div>
                                        <span class="font-normal text-[#15803D] tabular-nums shrink-0">+@rupiah($groupOmzet)</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 text-[11px] text-[#52525B]">
                                        <span class="truncate">
                                            @if (! $summary['is_single_day'])
                                                {{ $firstSale->sale_date->translatedFormat('d M Y') }} ·
                                            @endif
                                            {{ $group->map(fn ($s) => $s->product_name_snapshot.' ('.$s->qty.' porsi)')->implode(', ') }}
                                        </span>
                                        <span class="text-[#EA580C] shrink-0 whitespace-nowrap">{{ $groupQty }} porsi · Detail ›</span>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <div class="space-y-2">
                        @foreach ($summary['income_entries'] as $inc)
                            @php
                                $incQtyUnit = $inc->formattedQuantityWithUnit();
                                $incTime = $inc->resolvedTimeLabel();
                            @endphp
                            <div class="p-3 rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-normal text-[#18181B]">{{ $inc->description }}</span>
                                        @if ($inc->businessProfile?->business_name_optional)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[10px] font-normal text-[#C2410C]">{{ $inc->businessProfile->business_name_optional }}</span>
                                        @endif
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-[#BBF7D0] text-[10px] font-normal text-[#18181B]">
                                            <img src="{{ $inc->platformLogo() }}" alt="{{ $inc->platformLabel() }}" class="w-3.5 h-3.5 object-contain">
                                            {{ $inc->platformLabel() }}
                                        </span>
                                    </div>
                                    @if (filled($inc->notes))
                                        <div class="text-[11px] text-[#52525B] mt-0.5">{{ $inc->notes }}</div>
                                    @endif
                                    <div class="text-[#15803D] mt-0.5 tabular-nums">
                                        @php
                                            $incMeta = [];
                                            if (! $summary['is_single_day']) {
                                                $incMeta[] = $inc->cash_date->translatedFormat('d M Y');
                                            }
                                            if ($incTime !== '-') {
                                                $incMeta[] = $incTime.' WIB';
                                            }
                                            if ($incQtyUnit !== null) {
                                                $incMeta[] = $incQtyUnit;
                                            }
                                            $incMeta[] = 'Input Arus Kas';
                                        @endphp
                                        {{ implode(' · ', $incMeta) }}
                                    </div>
                                    <div class="flex gap-3 mt-1.5">
                                        <a href="{{ route('app.cashflow.entry.edit', $inc) }}" class="text-[11px] font-normal text-[#18181B] underline">Ubah</a>
                                        <a href="{{ route('app.cashflow.entry.delete', $inc) }}"
                                           data-swal-destroy-url="{{ route('app.cashflow.destroy', $inc) }}"
                                           data-swal-title="Hapus Pemasukan Kas?"
                                           data-swal-text="Catatan {{ $inc->description }} (+@rupiah($inc->amount_idr)) akan dihapus permanen."
                                           data-swal-confirm-text="Ya, Hapus"
                                           class="text-[11px] font-normal text-[#DC2626] underline">Hapus</a>
                                    </div>
                                </div>
                                <span class="font-normal text-[#16A34A] tabular-nums shrink-0">+@rupiah($inc->amount_idr)</span>
                            </div>
                        @endforeach
                        @if ($summary['income_entries']->isEmpty() && ($summary['sale_groups'] ?? collect())->isEmpty())
                            <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA]">Belum ada pemasukan kas pada periode ini.</div>
                        @endif
                    </div>
                </div>

                {{-- Daftar Pengeluaran Kas (Merah) --}}
                <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h2 class="font-normal text-sm text-[#18181B]">
                            {{ $summary['is_single_day'] ? 'Pengeluaran Hari Ini' : 'Pengeluaran Periode Ini' }}
                        </h2>
                    </div>

                    <div class="space-y-2">
                        @foreach ($summary['expense_entries'] as $exp)
                            @php
                                $expQtyUnit = $exp->formattedQuantityWithUnit();
                                $expTime = $exp->resolvedTimeLabel();
                            @endphp
                            <div class="p-3 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-normal text-[#18181B]">{{ $exp->description }}</span>
                                        @if ($exp->businessProfile?->business_name_optional)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[10px] font-normal text-[#C2410C]">{{ $exp->businessProfile->business_name_optional }}</span>
                                        @endif
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-normal text-[#18181B]">
                                            <img src="{{ $exp->platformLogo() }}" alt="{{ $exp->platformLabel() }}" class="w-3.5 h-3.5 object-contain">
                                            {{ $exp->platformLabel() }}
                                        </span>
                                    </div>
                                    @if (filled($exp->notes))
                                        <div class="text-[11px] text-[#52525B] mt-0.5">{{ $exp->notes }}</div>
                                    @endif
                                    <div class="text-[#991B1B] mt-0.5 tabular-nums">
                                        @php
                                            $expMeta = [];
                                            if (! $summary['is_single_day']) {
                                                $expMeta[] = $exp->cash_date->translatedFormat('d M Y');
                                            }
                                            if ($expTime !== '-') {
                                                $expMeta[] = $expTime.' WIB';
                                            }
                                            if ($expQtyUnit !== null) {
                                                $expMeta[] = $expQtyUnit;
                                            }
                                            $expMeta[] = $exp->expense_category->label();
                                        @endphp
                                        {{ implode(' · ', $expMeta) }}
                                    </div>
                                    <div class="flex gap-3 mt-1.5">
                                        <a href="{{ route('app.cashflow.entry.edit', $exp) }}" class="text-[11px] font-normal text-[#18181B] underline">Ubah</a>
                                        <a href="{{ route('app.cashflow.entry.delete', $exp) }}"
                                           data-swal-destroy-url="{{ route('app.cashflow.destroy', $exp) }}"
                                           data-swal-title="Hapus Pengeluaran Kas?"
                                           data-swal-text="Catatan {{ $exp->description }} (-@rupiah($exp->amount_idr)) akan dihapus permanen."
                                           data-swal-confirm-text="Ya, Hapus"
                                           class="text-[11px] font-normal text-[#DC2626] underline">Hapus</a>
                                    </div>
                                </div>
                                <span class="font-normal text-[#DC2626] tabular-nums shrink-0">-@rupiah($exp->amount_idr)</span>
                            </div>
                        @endforeach

                        @if ($summary['expense_entries']->isEmpty())
                            <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA]">Belum ada pengeluaran kas pada periode ini.</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Right Desktop Form --}}
            <div class="hidden lg:block lg:col-span-6">
                @include('app.cashflow.partials.entry-form', [
                    'date' => $endDate,
                    'summary' => $summary,
                    'units' => $units,
                    'platformOptions' => $platformOptions,
                    'stores' => $storesList,
                    'targetStore' => $targetStore ?? null,
                ])
            </div>
        </div>
    </div>
</x-layouts.app>
