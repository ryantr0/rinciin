@php
    $storesCount = ($stores ?? collect())->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 0 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
@endphp
<x-layouts.app title="Penjualan & Pendapatan Harian" activeMenu="sales" headerTitle="Penjualan & Pendapatan Harian" :headerBadge="'Tanggal: '.$date->translatedFormat('d M Y')">
    <div class="space-y-4 sm:space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Penjualan">
                @if ($storesCount > 0)
                    <a href="{{ route('app.sales.index', ['date' => $date->toDateString(), 'toko' => 'all']) }}"
                       role="tab"
                       aria-selected="{{ $activeToko === 'all' ? 'true' : 'false' }}"
                       class="h-9 px-3.5 rounded-full border text-xs font-normal inline-flex items-center transition {{ $activeToko === 'all' ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50' }}">
                        Semua Toko
                    </a>
                    @foreach ($stores as $st)
                        <a href="{{ route('app.sales.index', ['date' => $date->toDateString(), 'toko' => $st->id]) }}"
                           role="tab"
                           title="{{ $st->business_name_optional }}"
                           aria-label="{{ $st->business_name_optional }}"
                           aria-selected="{{ $activeToko === (string) $st->id ? 'true' : 'false' }}"
                           class="h-9 {{ $st->photoUrl() ? 'px-2' : 'px-3.5' }} rounded-full border text-xs font-normal inline-flex items-center justify-center transition {{ $activeToko === (string) $st->id ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-white text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50' }}">
                            @if ($st->photoUrl())
                                <img src="{{ $st->photoUrl() }}" alt="{{ $st->business_name_optional }}" class="w-6 h-6 rounded-full object-cover shrink-0">
                            @else
                                {{ $st->business_name_optional }}
                            @endif
                        </a>
                    @endforeach
                @endif
            </div>
            <x-realtime-clock-pill label="Jam" />
        </div>

        {{-- 1. Top Hero Orange Summary Card --}}
        <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white grid grid-cols-1 sm:grid-cols-3 gap-3 items-center shadow-xs overflow-hidden">
            <div class="flex items-center justify-between sm:block">
                <div class="text-[11px] uppercase opacity-80">Estimasi Terjual Hari Ini</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">{{ $summary['total_porsi'] }} Porsi</div>
            </div>
            <div class="flex items-center justify-between sm:block">
                <div class="text-[11px] uppercase opacity-80">Estimasi Omzet Masuk</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">@rupiah($summary['omzet_masuk'])</div>
            </div>
            <div class="flex items-center justify-between sm:block sm:text-right">
                <div class="text-[11px] uppercase opacity-80">Estimasi Pendapatan Bersih Harian</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">
                    {{ $summary['pendapatan_bersih_usaha'] >= 0 ? '+Rp '.number_format($summary['pendapatan_bersih_usaha'], 0, ',', '.') : '-Rp '.number_format(abs($summary['pendapatan_bersih_usaha']), 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- 2. Mobile Add Button Right Above Calendar --}}
        <div class="lg:hidden">
            <a href="{{ route('app.sales.create', array_merge(['date' => $date->toDateString()], $tokoQuery)) }}"
               class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal flex items-center justify-center shadow-xs transition">
                + Tambah Terjual / Refund ({{ $date->translatedFormat('d M') }})
            </a>
        </div>

        {{-- 3. Grid Utama: Mobile (Kalender -> Catatan); Desktop Kiri (Kalender + Catatan) & Kanan (Form Terjual & Refund) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <div class="lg:col-span-6 space-y-5 min-w-0">
                {{-- Kalender Interaktif Penjualan (Bisa di-minimize di Mobile & Desktop) --}}
                <div x-data="{ @if (request()->boolean('cal')) calendarOpen: true @else calendarOpen: (window.innerWidth >= 1024) @endif }"
                     class="bg-white rounded-3xl border border-[#FED7AA] p-4 sm:p-5 space-y-3 overflow-hidden">
                    <button type="button"
                            @click="calendarOpen = !calendarOpen"
                            :aria-expanded="calendarOpen.toString()"
                            class="w-full flex items-center justify-between gap-2 text-left cursor-pointer">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <div class="text-[11px] text-[#71717A] leading-none">Kalender Penjualan</div>
                                <div class="text-sm font-normal text-[#18181B] truncate mt-1">{{ $date->translatedFormat('d M Y') }}</div>
                            </div>
                        </div>
                        <span class="h-9 px-3 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] text-xs font-normal inline-flex items-center gap-1.5 shrink-0">
                            <span x-text="calendarOpen ? 'Tutup' : 'Buka'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="calendarOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </span>
                    </button>

                    <div x-show="calendarOpen" x-collapse x-cloak class="space-y-3 pt-2 border-t border-[#FED7AA]/60">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('app.sales.index', array_merge(['date' => $calendar['prev_date'], 'cal' => 1], $tokoQuery)) }}"
                               class="w-10 h-10 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-center text-[#18181B]"
                               aria-label="Bulan sebelumnya">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                            </a>

                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-normal text-base text-[#18181B] truncate">{{ $calendar['month_label'] }}</span>
                                @if (! $date->isToday())
                                    <a href="{{ route('app.sales.index', array_merge(['date' => $calendar['today_date'], 'cal' => 1], $tokoQuery)) }}"
                                       class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C] shrink-0">
                                        Hari Ini
                                    </a>
                                @endif
                            </div>

                            @if ($calendar['next_date'])
                                <a href="{{ route('app.sales.index', array_merge(['date' => $calendar['next_date'], 'cal' => 1], $tokoQuery)) }}"
                                   class="w-10 h-10 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-center text-[#18181B]"
                                   aria-label="Bulan berikutnya">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </a>
                            @else
                                <span class="w-10 h-10 rounded-xl bg-[#FAFAFA] border border-[#F4F4F5] flex items-center justify-center text-[#D4D4D8]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-7 gap-1 text-center text-[11px] text-[#71717A] pt-1">
                            <span>Min</span>
                            <span>Sen</span>
                            <span>Sel</span>
                            <span>Rab</span>
                            <span>Kam</span>
                            <span>Jum</span>
                            <span>Sab</span>
                        </div>

                        <div class="grid grid-cols-7 gap-1.5">
                            @for ($b = 0; $b < $calendar['leading_blanks']; $b++)
                                <div class="min-h-[48px]"></div>
                            @endfor

                            @foreach ($calendar['days'] as $cell)
                                @if ($cell['is_future'])
                                    <div class="min-h-[48px] rounded-2xl bg-[#FAFAFA] border border-[#F4F4F5] text-[#D4D4D8] flex flex-col items-center justify-center p-1 text-xs tabular-nums">
                                        <span>{{ $cell['day'] }}</span>
                                    </div>
                                @else
                                    <a href="{{ route('app.sales.index', array_merge(['date' => $cell['date']], $tokoQuery)) }}"
                                       class="min-h-[48px] rounded-2xl border flex flex-col items-center justify-center gap-0.5 p-1 transition overflow-hidden
                                           {{ $cell['is_selected']
                                               ? 'bg-[#EA580C] border-[#EA580C] text-white shadow-xs'
                                               : ($cell['has_activity']
                                                   ? 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]'
                                                   : 'bg-[#FAFAFA] border-[#E4E4E7] text-[#18181B]') }}">
                                        <span class="text-xs sm:text-sm tabular-nums leading-none">{{ $cell['day'] }}</span>
                                        @if ($cell['has_activity'])
                                            <span class="inline-flex items-center gap-0.5 text-[9px] leading-none tabular-nums {{ $cell['is_selected'] ? 'text-white/95' : 'text-[#EA580C]' }}">
                                                <span class="w-1.5 h-1.5 rounded-full {{ $cell['is_selected'] ? 'bg-white' : ($cell['refund_count'] > 0 && $cell['sales_count'] === 0 ? 'bg-[#DC2626]' : 'bg-[#EA580C]') }}"></span>
                                                <span>{{ $cell['tx_count'] }}</span>
                                            </span>
                                        @elseif ($cell['is_today'])
                                            <span class="text-[8px] leading-none {{ $cell['is_selected'] ? 'text-white/85' : 'text-[#EA580C]' }}">Kini</span>
                                        @endif
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Rincian Pendapatan per Platform --}}
                @include('app.partials.platform-income-breakdown', [
                    'rows' => $summary['platform_sales_breakdown'] ?? collect(),
                    'mode' => 'sales',
                    'title' => 'Rincian Pendapatan per Platform',
                ])

                {{-- Catatan Omzet Terjual & Refund --}}
                <div class="bg-white rounded-2xl border border-[#E4E4E7] p-3 sm:p-4 space-y-2.5 overflow-hidden">
                <div class="flex items-center justify-between gap-2 px-0.5">
                    <h2 class="font-normal text-sm text-[#18181B] truncate">Catatan Omzet Terjual &amp; Refund</h2>
                    <span class="text-[11px] text-[#71717A] shrink-0">{{ $date->translatedFormat('d M Y') }}</span>
                </div>

                @if ($summary['sales']->isEmpty() && $summary['refunds']->isEmpty())
                    <x-empty-state title="Belum ada transaksi di tanggal ini" description="Pilih tanggal lain di kalender atau catat porsi terjual dari tombol di atas." />
                @else
                    @if (($summary['sale_groups'] ?? collect())->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($summary['sale_groups'] as $group)
                                @if ($group->count() === 1)
                                    @php $sale = $group->first(); @endphp
                                    <a href="{{ route('app.sales.edit', $sale) }}"
                                       class="block w-full px-3 py-2.5 rounded-xl bg-[#FAFAFA] hover:bg-[#FFF7ED] border border-[#E4E4E7] hover:border-[#FED7AA] transition overflow-hidden space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                                                @if ($sale->order_number)
                                                    <span class="font-normal text-[17px] text-[#18181B] tracking-tight tabular-nums leading-none">{{ $sale->order_number }}</span>
                                                @endif
                                                @include('app.sales.partials.origin-badges', ['entry' => $sale, 'tone' => 'sale', 'compact' => true])
                                                <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] font-normal text-[#15803D] leading-none shrink-0">Terjual</span>
                                                @if ($sale->resolvedTimeLabel() !== '-')
                                                    <span class="text-[10px] text-[#52525B] tabular-nums leading-none">{{ $sale->resolvedTimeLabel() }} WIB</span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-[#EA580C] shrink-0 leading-none">Detail ›</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                                @if ($sale->product?->photoUrl())
                                                    <img src="{{ $sale->product->photoUrl() }}" alt="{{ $sale->product_name_snapshot }}" class="w-8 h-8 rounded-lg object-cover border border-[#E4E4E7] shrink-0">
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-normal text-[13px] text-[#18181B] truncate leading-tight">{{ $sale->product_name_snapshot }}</div>
                                                    <div class="text-[11px] text-[#71717A] leading-snug mt-0.5">
                                                        {{ $sale->qty }} porsi · Offline @rupiah($sale->unit_offline_price_idr) · HPP @rupiah($sale->unit_hpp_idr)
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="font-normal text-[13px] tabular-nums text-[#18181B] leading-tight whitespace-nowrap">+@rupiah($sale->total_omzet_idr)</div>
                                                <div class="text-[11px] font-normal text-[#C2410C] tabular-nums leading-tight mt-0.5 whitespace-nowrap">
                                                    Laba {{ $sale->total_profit_idr >= 0 ? '+Rp '.number_format($sale->total_profit_idr, 0, ',', '.') : '-Rp '.number_format(abs($sale->total_profit_idr), 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </div>
                                    </a>
                                @else
                                    @php
                                        $first = $group->first();
                                        $groupOmzet = (int) $group->sum('total_omzet_idr');
                                        $groupProfit = (int) $group->sum('total_profit_idr');
                                    @endphp
                                    <div class="block w-full px-3 py-2.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] overflow-hidden space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-[#E4E4E7]">
                                            <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                                                @if ($first->order_number)
                                                    <span class="font-normal text-[17px] text-[#18181B] tracking-tight tabular-nums leading-none">{{ $first->order_number }}</span>
                                                @endif
                                                @include('app.sales.partials.origin-badges', ['entry' => $first, 'tone' => 'sale', 'compact' => true])
                                                <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] font-normal text-[#15803D] leading-none shrink-0">Terjual</span>
                                                <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] font-normal text-[#52525B] leading-none shrink-0">{{ $group->count() }} menu · {{ $group->sum('qty') }} porsi</span>
                                                @if ($first->resolvedTimeLabel() !== '-')
                                                    <span class="text-[10px] text-[#52525B] tabular-nums leading-none">{{ $first->resolvedTimeLabel() }} WIB</span>
                                                @endif
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="font-normal text-[13px] tabular-nums text-[#18181B] leading-tight whitespace-nowrap">+@rupiah($groupOmzet)</div>
                                                <div class="text-[11px] font-normal text-[#C2410C] tabular-nums leading-tight mt-0.5 whitespace-nowrap">
                                                    Laba {{ $groupProfit >= 0 ? '+Rp '.number_format($groupProfit, 0, ',', '.') : '-Rp '.number_format(abs($groupProfit), 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            @foreach ($group as $sale)
                                                <a href="{{ route('app.sales.edit', $sale) }}"
                                                   class="flex items-center justify-between gap-2.5 px-2 py-1.5 -mx-1 rounded-lg hover:bg-[#FFF7ED] transition">
                                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                                        @if ($sale->product?->photoUrl())
                                                            <img src="{{ $sale->product->photoUrl() }}" alt="{{ $sale->product_name_snapshot }}" class="w-7 h-7 rounded-md object-cover border border-[#E4E4E7] shrink-0">
                                                        @endif
                                                        <div class="min-w-0 flex-1">
                                                            <div class="font-normal text-[13px] text-[#18181B] truncate leading-tight">{{ $sale->product_name_snapshot }}</div>
                                                            <div class="text-[11px] text-[#71717A] leading-snug mt-0.5">
                                                                {{ $sale->qty }} porsi · Offline @rupiah($sale->unit_offline_price_idr) · HPP @rupiah($sale->unit_hpp_idr)
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-right shrink-0 flex items-center gap-2">
                                                        <span class="font-normal text-xs tabular-nums text-[#18181B] whitespace-nowrap">+@rupiah($sale->total_omzet_idr)</span>
                                                        <span class="text-[11px] text-[#EA580C] leading-none">Detail ›</span>
                                                    </div>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if (($summary['refund_groups'] ?? collect())->isNotEmpty())
                        <div class="space-y-2 {{ $summary['sales']->isNotEmpty() ? 'pt-2.5 border-t border-[#E4E4E7]' : '' }}">
                            <div class="text-xs text-[#DC2626] px-0.5">Menu Direfund ({{ $summary['refunds']->count() }})</div>
                            @foreach ($summary['refund_groups'] as $group)
                                @if ($group->count() === 1)
                                    @php $refund = $group->first(); @endphp
                                    <a href="{{ route('app.refunds.edit', $refund) }}"
                                       class="block w-full px-3 py-2.5 rounded-xl bg-[#FEF2F2] hover:bg-[#FEE2E2] border border-[#FECACA] transition overflow-hidden space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                                                @if ($refund->order_number)
                                                    <span class="font-normal text-[17px] text-[#991B1B] tracking-tight tabular-nums leading-none">{{ $refund->order_number }}</span>
                                                @endif
                                                @include('app.sales.partials.origin-badges', ['entry' => $refund, 'tone' => 'refund', 'compact' => true])
                                                @if ($refund->resolvedTimeLabel() !== '-')
                                                    <span class="text-[10px] text-[#991B1B] tabular-nums leading-none">{{ $refund->resolvedTimeLabel() }} WIB</span>
                                                @endif
                                            </div>
                                            <span class="text-[11px] text-[#DC2626] shrink-0 leading-none">Detail ›</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2.5">
                                            <div class="flex items-center gap-2 min-w-0 flex-1">
                                                @if ($refund->product?->photoUrl())
                                                    <img src="{{ $refund->product->photoUrl() }}" alt="{{ $refund->item_note }}" class="w-8 h-8 rounded-lg object-cover border border-[#FECACA] shrink-0">
                                                @endif
                                                <div class="min-w-0 flex-1">
                                                    <div class="font-normal text-[13px] text-[#18181B] truncate leading-tight">{{ $refund->item_note }}</div>
                                                    <div class="text-[11px] text-[#991B1B] truncate leading-tight mt-0.5">{{ $refund->customer_name }}</div>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="font-normal text-[13px] tabular-nums text-[#DC2626] leading-tight whitespace-nowrap">-@rupiah($refund->manual_refund_idr)</div>
                                                <div class="text-[10px] text-[#DC2626] leading-tight mt-0.5 whitespace-nowrap">Refund</div>
                                            </div>
                                        </div>
                                    </a>
                                @else
                                    @php
                                        $firstRefund = $group->first();
                                        $groupRefundTotal = (int) $group->sum('manual_refund_idr');
                                        $groupRefundQty = (int) $group->sum('qty');
                                    @endphp
                                    <div class="block w-full px-3 py-2.5 rounded-xl bg-[#FEF2F2] border border-[#FECACA] overflow-hidden space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 pb-1.5 border-b border-[#FECACA]">
                                            <div class="flex items-center gap-1.5 min-w-0 flex-wrap">
                                                @if ($firstRefund->order_number)
                                                    <span class="font-normal text-[17px] text-[#991B1B] tracking-tight tabular-nums leading-none">{{ $firstRefund->order_number }}</span>
                                                @endif
                                                @include('app.sales.partials.origin-badges', ['entry' => $firstRefund, 'tone' => 'refund', 'compact' => true])
                                                <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-normal text-[#991B1B] leading-none shrink-0">Refund</span>
                                                <span class="px-1.5 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-normal text-[#991B1B] leading-none shrink-0">{{ $group->count() }} menu · {{ $groupRefundQty }} porsi</span>
                                                @if ($firstRefund->resolvedTimeLabel() !== '-')
                                                    <span class="text-[10px] text-[#991B1B] tabular-nums leading-none">{{ $firstRefund->resolvedTimeLabel() }} WIB</span>
                                                @endif
                                            </div>
                                            <div class="text-right shrink-0">
                                                <div class="font-normal text-[13px] tabular-nums text-[#DC2626] leading-tight whitespace-nowrap">-@rupiah($groupRefundTotal)</div>
                                                <div class="text-[11px] font-normal text-[#991B1B] leading-tight mt-0.5 truncate max-w-[120px]">{{ $firstRefund->customer_name }}</div>
                                            </div>
                                        </div>
                                        <div class="space-y-1">
                                            @foreach ($group as $refund)
                                                <a href="{{ route('app.refunds.edit', $refund) }}"
                                                   class="flex items-center justify-between gap-2.5 px-2 py-1.5 -mx-1 rounded-lg hover:bg-[#FEE2E2] transition">
                                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                                        @if ($refund->product?->photoUrl())
                                                            <img src="{{ $refund->product->photoUrl() }}" alt="{{ $refund->item_note }}" class="w-7 h-7 rounded-md object-cover border border-[#FECACA] shrink-0">
                                                        @endif
                                                        <div class="min-w-0 flex-1">
                                                            <div class="font-normal text-[13px] text-[#18181B] truncate leading-tight">{{ $refund->item_note }}</div>
                                                        </div>
                                                    </div>
                                                    <div class="text-right shrink-0 flex items-center gap-2">
                                                        <span class="font-normal text-xs tabular-nums text-[#DC2626] whitespace-nowrap">-@rupiah($refund->manual_refund_idr)</span>
                                                        <span class="text-[11px] text-[#DC2626] leading-none">Detail ›</span>
                                                    </div>
                                                </a>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif
                @endif
                </div>
            </div>

            {{-- Right Desktop Forms --}}
            <div class="hidden lg:block lg:col-span-6">
                @include('app.sales.partials.forms', [
                    'products' => $products,
                    'date' => $date,
                    'stores' => $stores ?? collect(),
                    'selectedToko' => $activeToko,
                    'targetStore' => $targetStore ?? null,
                ])
            </div>
        </div>
    </div>
</x-layouts.app>
