<x-layouts.app title="Penjualan & Pendapatan Harian" activeMenu="sales" headerTitle="Penjualan & Pendapatan Harian" :headerBadge="'Tanggal: '.$date->translatedFormat('d M Y')">
    <div class="space-y-5">
        {{-- Header Date Picker Bar (GAP-06) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-date-pill :date="$date" routeName="app.sales.index" />
            <a href="{{ route('app.sales.create', ['date' => $date->toDateString()]) }}"
               class="lg:hidden inline-flex items-center justify-center h-11 px-4 rounded-xl bg-[#EA580C] text-white text-sm font-normal">
                + Tambah Terjual / Refund
            </a>
        </div>

        {{-- Top Hero Orange Card --}}
        <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white grid grid-cols-1 sm:grid-cols-3 gap-3 items-center shadow-xs">
            <div>
                <div class="text-[11px] uppercase opacity-80">Terjual Hari Ini</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">{{ $summary['total_porsi'] }} Porsi</div>
            </div>
            <div>
                <div class="text-[11px] uppercase opacity-80">Omzet Masuk</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">@rupiah($summary['omzet_masuk'])</div>
            </div>
            <div class="sm:text-right">
                <div class="text-[11px] uppercase opacity-80">Pendapatan Omzet Harian</div>
                <div class="text-lg sm:text-xl font-normal tabular-nums mt-0.5">
                    {{ $summary['pendapatan_bersih_usaha'] >= 0 ? '+Rp '.number_format($summary['pendapatan_bersih_usaha'], 0, ',', '.') : '-Rp '.number_format(abs($summary['pendapatan_bersih_usaha']), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left List: Clean Sold + Operational Out --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-normal text-[15px] text-[#18181B]">Catatan Omzet Terjual</h2>
                    <a href="{{ route('app.sales.create', ['date' => $date->toDateString()]) }}" class="lg:hidden px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs font-normal text-[#C2410C]">+ Tambah</a>
                </div>

                @if ($summary['sales']->isEmpty())
                    <x-empty-state title="Belum ada penjualan di tanggal ini" description="Catat porsi terjual di formulir sebelah kanan atau klik + Tambah." />
                @else
                    <div class="space-y-2">
                        @foreach ($summary['sales'] as $sale)
                            <div class="p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    @if ($sale->product?->photoUrl())
                                        <img src="{{ $sale->product->photoUrl() }}" alt="{{ $sale->product_name_snapshot }}" class="w-10 h-10 rounded-xl object-cover border border-[#E4E4E7] shrink-0">
                                    @endif
                                    <div class="min-w-0">
                                        <div class="font-normal text-sm text-[#18181B] truncate">{{ $sale->product_name_snapshot }}</div>
                                        <div class="text-xs text-[#71717A] mt-0.5">
                                            {{ $sale->qty }} porsi · Offline @rupiah($sale->unit_offline_price_idr) · HPP @rupiah($sale->unit_hpp_idr)
                                        </div>
                                        <div class="flex items-center gap-3 mt-1">
                                            <a href="{{ route('app.sales.edit', $sale) }}" class="text-[11px] font-normal text-[#18181B] hover:underline">Ubah</a>
                                            <a href="{{ route('app.sales.delete', $sale) }}" class="text-[11px] font-normal text-[#18181B] hover:underline">Hapus</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 space-y-1">
                                    <div class="font-normal text-sm tabular-nums text-[#18181B]">+@rupiah($sale->total_omzet_idr)</div>
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-normal text-[#C2410C] tabular-nums">
                                        {{ $sale->total_profit_idr >= 0 ? '+Rp '.number_format($sale->total_profit_idr, 0, ',', '.') : '-Rp '.number_format(abs($sale->total_profit_idr), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Operational Cash Out from Arus Kas (Anti-Double-Count Note) --}}
                <div class="space-y-2 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h3 class="font-normal text-sm text-[#18181B]">Potongan Operasional (Dari Arus Kas)</h3>
                        <span class="text-[11px] text-[#71717A]">Belanja bahan masuk kas riil</span>
                    </div>
                    @forelse ($summary['operational_entries'] as $op)
                        <div class="p-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                            <span class="font-normal text-[#18181B]">{{ $op->description }} ({{ $op->formattedQty() }} {{ $op->unit_name }})</span>
                            <span class="font-normal tabular-nums text-[#DC2626]">-@rupiah($op->amount_idr)</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Belum ada pengeluaran operasional non-bahan hari ini.</div>
                    @endforelse
                </div>

                <a href="{{ route('app.cashflow.index', ['date' => $date->toDateString()]) }}"
                   class="w-full h-12 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-normal text-sm flex items-center justify-center hover:bg-[#FFEDD5]">
                    Buka Template Arus Kas Detail ->
                </a>
            </div>

            {{-- Right Desktop Forms --}}
            <div class="hidden lg:block lg:col-span-6">
                @include('app.sales.partials.forms', ['products' => $products, 'date' => $date])
            </div>
        </div>
    </div>
</x-layouts.app>
