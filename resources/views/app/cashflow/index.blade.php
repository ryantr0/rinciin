<x-layouts.app title="Arus Kas Harian" activeMenu="cashflow" headerTitle="Arus Kas Harian & Input Detail" :headerBadge="'Menu 4 · '.$date->translatedFormat('d M Y')">
    <div class="space-y-5">
        {{-- Date Picker + Mobile CTA (GAP-06) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-date-pill :date="$date" routeName="app.cashflow.index" />
            <div class="flex items-center gap-2">
                <a href="{{ route('app.cashflow.create', ['date' => $date->toDateString()]) }}" class="lg:hidden h-11 px-4 rounded-xl bg-[#EA580C] text-white text-sm font-bold inline-flex items-center">
                    + Input Arus Kas
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left Column: Hero Saldo Akhir + Income + Expense Detail + Alarm Boncos + Export --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-4">
                <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] uppercase opacity-80">Saldo Kas Akhir Hari Ini</div>
                            <div class="text-xl sm:text-2xl font-medium tabular-nums mt-0.5">@rupiah($summary['saldo_kas_akhir'])</div>
                        </div>
                        {{-- GAP-08: Clickable Opening Balance Chip --}}
                        <a href="{{ route('app.cashflow.opening.edit', ['date' => $date->toDateString()]) }}"
                           class="inline-flex items-center px-3 py-1 rounded-full bg-white/20 hover:bg-white/30 text-xs font-medium backdrop-blur transition">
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

                <a href="{{ route('app.cashflow.create', ['date' => $date->toDateString()]) }}" class="lg:hidden w-full h-12 rounded-2xl bg-[#EA580C] text-white font-bold text-sm flex items-center justify-center">
                    + Input Arus Kas
                </a>

                {{-- Total Pemasukan Hari Ini (Hijau) --}}
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-sm text-[#18181B]">Total Pemasukan Hari Ini</h2>
                        <span class="font-extrabold text-sm text-[#16A34A] tabular-nums">+@rupiah($summary['total_kas_masuk'])</span>
                    </div>
                    <div class="space-y-2">
                        @foreach ($summary['sales'] as $sale)
                            <div class="p-3 rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <span class="font-bold text-[#18181B]">{{ $sale->product_name_snapshot }} ({{ $sale->qty }} Porsi)</span>
                                    <span class="ml-1 inline-flex items-center px-2 py-0.5 rounded-full bg-white border border-[#BBF7D0] text-[10px] font-semibold text-[#15803D]">Offline / Warung</span>
                                </div>
                                <span class="font-bold text-[#16A34A] tabular-nums shrink-0">+@rupiah($sale->total_omzet_idr)</span>
                            </div>
                        @endforeach
                        @foreach ($summary['income_entries'] as $inc)
                            <div class="p-3 rounded-2xl bg-[#F0FDF4] border border-[#BBF7D0] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-[#18181B]">{{ $inc->description }}</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-[#BBF7D0] text-[10px] font-semibold text-[#18181B]">
                                            <img src="{{ $inc->platformLogo() }}" alt="{{ $inc->platformLabel() }}" class="w-3.5 h-3.5 object-contain">
                                            {{ $inc->platformLabel() }}
                                        </span>
                                    </div>
                                    <div class="text-[#15803D] mt-0.5">{{ $inc->formattedQty() }} {{ $inc->unit_name }} · Input Arus Kas</div>
                                    <div class="flex gap-3 mt-1.5">
                                        <a href="{{ route('app.cashflow.entry.edit', $inc) }}" class="text-[11px] font-semibold text-[#18181B] underline">Ubah</a>
                                        <a href="{{ route('app.cashflow.entry.delete', $inc) }}" class="text-[11px] font-semibold text-[#DC2626] underline">Hapus</a>
                                    </div>
                                </div>
                                <span class="font-extrabold text-[#16A34A] tabular-nums shrink-0">+@rupiah($inc->amount_idr)</span>
                            </div>
                        @endforeach
                        @if ($summary['sales']->isEmpty() && $summary['income_entries']->isEmpty())
                            <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA]">Belum ada pemasukan kas hari ini.</div>
                        @endif
                    </div>
                </div>

                {{-- Total Pengeluaran Riil Detail (Merah) --}}
                <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h2 class="font-extrabold text-sm text-[#18181B]">Total Pengeluaran Kas Riil (Qty &amp; Satuan)</h2>
                        <span class="font-extrabold text-sm text-[#DC2626] tabular-nums">-@rupiah($summary['total_kas_keluar_riil'])</span>
                    </div>

                    <div class="space-y-2">
                        {{-- Info Penyisihan HPP Terpakai (Tidak Dobel Memotong Kas) --}}
                        @if ($summary['hpp_terpakai'] > 0)
                            <div class="p-3 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-[#C2410C]">Info Modal HPP Terpakai ({{ $summary['total_porsi'] }} Porsi)</div>
                                    <div class="text-[#71717A]">Sudah dihitung di Laba Menu 3, tidak memotong ganda Saldo Kas</div>
                                </div>
                                <span class="font-bold text-[#C2410C] tabular-nums">@rupiah($summary['hpp_terpakai'])</span>
                            </div>
                        @endif

                        @foreach ($summary['expense_entries'] as $exp)
                            <div class="p-3 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-[#18181B]">{{ $exp->description }}</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white border border-[#FECACA] text-[10px] font-semibold text-[#18181B]">
                                            <img src="{{ $exp->platformLogo() }}" alt="{{ $exp->platformLabel() }}" class="w-3.5 h-3.5 object-contain">
                                            {{ $exp->platformLabel() }}
                                        </span>
                                    </div>
                                    <div class="text-[#991B1B] mt-0.5">{{ $exp->formattedQty() }} {{ $exp->unit_name }} · {{ $exp->expense_category->label() }}</div>
                                    <div class="flex gap-3 mt-1.5">
                                        <a href="{{ route('app.cashflow.entry.edit', $exp) }}" class="text-[11px] font-semibold text-[#18181B] underline">Ubah</a>
                                        <a href="{{ route('app.cashflow.entry.delete', $exp) }}" class="text-[11px] font-semibold text-[#DC2626] underline">Hapus</a>
                                    </div>
                                </div>
                                <span class="font-extrabold text-[#DC2626] tabular-nums shrink-0">-@rupiah($exp->amount_idr)</span>
                            </div>
                        @endforeach

                        @foreach ($summary['refunds'] as $rf)
                            <div class="p-3 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                                <div>
                                    <div class="font-bold text-[#DC2626]">Refund {{ $rf->customer_name }} ({{ $rf->order_number }})</div>
                                    <div class="text-[#991B1B]">{{ $rf->item_note }}</div>
                                </div>
                                <span class="font-extrabold text-[#DC2626] tabular-nums">-@rupiah($rf->manual_refund_idr)</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Alarm Boncos --}}
                @if ($summary['has_alarm_boncos'])
                    <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 space-y-1">
                        <span class="inline-block px-2 py-0.5 rounded bg-[#DC2626] text-white text-[10px] font-bold">ALARM BONCOS</span>
                        @foreach ($summary['boncos_products'] as $bp)
                            <div class="text-xs font-bold text-[#DC2626]">{{ $bp->name }} Rugi @rupiah($bp->cached_hpp_idr - $bp->offline_price_idr)/porsi (HPP @rupiah($bp->cached_hpp_idr) > Offline @rupiah($bp->offline_price_idr))</div>
                        @endforeach
                        @if ($summary['arus_kas_bersih'] < 0)
                            <div class="text-xs font-bold text-[#DC2626]">Arus kas hari ini minus @rupiah(abs($summary['arus_kas_bersih'])).</div>
                        @endif
                    </div>
                @endif

                {{-- GAP-08: Unduh Rekap Harian PDF & CSV (Desktop + Mobile) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <a href="{{ route('app.cashflow.export.pdf', ['date' => $date->toDateString()]) }}"
                       class="h-11 rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] font-bold text-xs sm:text-sm text-[#18181B] flex items-center justify-center">
                        Unduh Rekap Harian (PDF)
                    </a>
                    <a href="{{ route('app.cashflow.export.csv', ['date' => $date->toDateString()]) }}"
                       class="h-11 rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] font-semibold text-xs sm:text-sm text-[#52525B] flex items-center justify-center">
                        Unduh Tabel (CSV)
                    </a>
                </div>
            </div>

            {{-- Right Desktop Form --}}
            <div class="hidden lg:block lg:col-span-6">
                @include('app.cashflow.partials.entry-form', ['date' => $date, 'summary' => $summary, 'units' => $units, 'platformOptions' => $platformOptions])
            </div>
        </div>
    </div>
</x-layouts.app>
