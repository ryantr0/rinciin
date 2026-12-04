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

        {{-- Baris Paling Atas: Preset Periode & Dropdown Rekap (PDF / CSV) --}}
        <div class="flex items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center border transition {{ $isTodayActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    Hari Ini
                </a>
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->copy()->subDays(6)->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center border transition {{ $isSevenDaysActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    7 Hari
                </a>
                <a href="{{ route('app.cashflow.index', array_merge(['start_date' => $todayDate->copy()->startOfMonth()->toDateString(), 'end_date' => $todayDate->toDateString()], $tokoQuery)) }}"
                   class="h-9 px-3 rounded-full text-xs font-normal inline-flex items-center border transition {{ $isMonthActive ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]' }}">
                    Bulan Ini
                </a>
            </div>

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
            {{-- Left Column: Hero Saldo Akhir + Income + Expense Detail + Alarm Boncos --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-4">
                <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-[11px] uppercase opacity-80">
                                {{ $summary['is_single_day'] ? 'Saldo Kas Akhir Hari Ini' : 'Saldo Kas Akhir Periode' }}
                            </div>
                            <div class="text-xl sm:text-2xl font-medium tabular-nums mt-0.5">@rupiah($summary['saldo_kas_akhir'])</div>
                            @if (! $summary['is_single_day'])
                                <div class="text-[11px] opacity-85 mt-0.5">{{ $rangeBadge }} ({{ $summary['days_count'] }} hari)</div>
                            @endif
                        </div>
                        {{-- Clickable Opening Balance Chip (anchors on startDate) --}}
                        <a href="{{ route('app.cashflow.opening.edit', array_merge(['date' => $startDate->toDateString()], $tokoQuery)) }}"
                           class="inline-flex items-center px-3 py-1 rounded-full bg-white/20 hover:bg-white/30 text-xs font-medium backdrop-blur transition shrink-0">
                            Saldo Awal: @rupiah($summary['opening_balance_idr']) ✎
                        </a>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 pt-3 border-t border-white/25 text-xs font-medium tabular-nums">
                        <div class="px-2.5 py-2 rounded-xl bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]">
                            Masuk: +@rupiah($summary['total_kas_masuk'])
                        </div>
                        <div class="px-2.5 py-2 rounded-xl bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">
                            Keluar: -@rupiah($summary['total_kas_keluar_riil'])
                        </div>
                        <div class="px-2.5 py-2 rounded-xl sm:text-right {{ $summary['arus_kas_bersih'] >= 0 ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                            Bersih: {{ $summary['arus_kas_bersih'] >= 0 ? '+Rp '.number_format($summary['arus_kas_bersih'], 0, ',', '.') : '-Rp '.number_format(abs($summary['arus_kas_bersih']), 0, ',', '.') }}
                        </div>
                    </div>
                </div>

                <a href="{{ route('app.cashflow.create', array_merge(['date' => $endDate->toDateString()], $tokoQuery)) }}" class="lg:hidden w-full h-12 rounded-2xl bg-[#EA580C] text-white font-normal text-sm flex items-center justify-center">
                    + Input Arus Kas
                </a>

                {{-- Total Pemasukan (Hijau) --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-normal text-sm text-[#18181B]">
                            {{ $summary['is_single_day'] ? 'Total Pemasukan Hari Ini' : 'Total Pemasukan Periode Ini' }}
                        </h2>
                        <span class="font-normal text-sm text-[#16A34A] tabular-nums">+@rupiah($summary['total_kas_masuk'])</span>
                    </div>
                    <div class="space-y-2">
                        @foreach ($summary['sales'] as $sale)
                            <div class="p-3 rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-normal text-[#18181B]">{{ $sale->product_name_snapshot }} ({{ $sale->qty }} Porsi)</span>
                                    @if ($sale->businessProfile?->business_name_optional)
                                        <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[10px] font-normal text-[#C2410C]">{{ $sale->businessProfile->business_name_optional }}</span>
                                    @endif
                                    <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#BBF7D0] text-[10px] font-normal text-[#15803D]">Offline / Warung</span>
                                    @if (! $summary['is_single_day'])
                                        <div class="text-[11px] text-[#71717A] mt-0.5">{{ $sale->sale_date->translatedFormat('d M Y') }}</div>
                                    @endif
                                </div>
                                <span class="font-normal text-[#16A34A] tabular-nums shrink-0">+@rupiah($sale->total_omzet_idr)</span>
                            </div>
                        @endforeach
                        @foreach ($summary['income_entries'] as $inc)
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
                                    <div class="text-[#15803D] mt-0.5">
                                        @if (! $summary['is_single_day'])
                                            {{ $inc->cash_date->translatedFormat('d M Y') }} ·
                                        @endif
                                        {{ $inc->formattedQty() }} {{ $inc->unit_name }} · Input Arus Kas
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
                        @if ($summary['sales']->isEmpty() && $summary['income_entries']->isEmpty())
                            <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA]">Belum ada pemasukan kas pada periode ini.</div>
                        @endif
                    </div>
                </div>

                {{-- Total Pengeluaran Riil Detail (Merah) --}}
                <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h2 class="font-normal text-sm text-[#18181B]">Total Pengeluaran Kas Riil (Qty &amp; Satuan)</h2>
                        <span class="font-normal text-sm text-[#DC2626] tabular-nums">-@rupiah($summary['total_kas_keluar_riil'])</span>
                    </div>

                    <div class="space-y-2">
                        @if ($summary['hpp_terpakai'] > 0)
                            <div class="p-3 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-normal text-[#C2410C]">Info Modal HPP Terpakai ({{ $summary['total_porsi'] }} Porsi)</div>
                                    <div class="text-[#71717A]">Sudah dihitung di Laba Menu 3, tidak memotong ganda Saldo Kas</div>
                                </div>
                                <span class="font-normal text-[#C2410C] tabular-nums">@rupiah($summary['hpp_terpakai'])</span>
                            </div>
                        @endif

                        @foreach ($summary['expense_entries'] as $exp)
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
                                    <div class="text-[#991B1B] mt-0.5">
                                        @if (! $summary['is_single_day'])
                                            {{ $exp->cash_date->translatedFormat('d M Y') }} ·
                                        @endif
                                        {{ $exp->formattedQty() }} {{ $exp->unit_name }} · {{ $exp->expense_category->label() }}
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

                        @foreach ($summary['refunds'] as $rf)
                            <div class="p-3 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                                <div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-normal text-[#DC2626]">Refund {{ $rf->customer_name }} ({{ $rf->order_number }})</span>
                                        @if ($rf->businessProfile?->business_name_optional)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-normal text-[#DC2626]">{{ $rf->businessProfile->business_name_optional }}</span>
                                        @endif
                                    </div>
                                    <div class="text-[#991B1B]">
                                        @if (! $summary['is_single_day'])
                                            {{ $rf->sale_date->translatedFormat('d M Y') }} ·
                                        @endif
                                        {{ $rf->item_note }}
                                    </div>
                                </div>
                                <span class="font-normal text-[#DC2626] tabular-nums">-@rupiah($rf->manual_refund_idr)</span>
                            </div>
                        @endforeach

                        @if ($summary['expense_entries']->isEmpty() && $summary['refunds']->isEmpty())
                            <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA]">Belum ada pengeluaran kas pada periode ini.</div>
                        @endif
                    </div>
                </div>

                {{-- Alarm Boncos --}}
                @if ($summary['has_alarm_boncos'])
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-normal">ALARM BONCOS</span>
                        @foreach ($summary['boncos_products'] as $bp)
                            <div class="text-xs font-normal text-[#DC2626]">{{ $bp->name }}@if ($bp->businessProfile?->business_name_optional) ({{ $bp->businessProfile->business_name_optional }})@endif Rugi @rupiah($bp->cached_hpp_idr - $bp->offline_price_idr)/porsi (HPP @rupiah($bp->cached_hpp_idr) > Offline @rupiah($bp->offline_price_idr))</div>
                        @endforeach
                        @if ($summary['arus_kas_bersih'] < 0)
                            <div class="text-xs font-normal text-[#DC2626]">Arus kas periode ini minus @rupiah(abs($summary['arus_kas_bersih'])).</div>
                        @endif
                    </div>
                @endif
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
