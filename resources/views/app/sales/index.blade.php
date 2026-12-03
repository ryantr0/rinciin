<x-layouts.app title="Penjualan & Pendapatan Harian" activeMenu="sales" headerTitle="Penjualan & Pendapatan Harian" :headerBadge="'Tanggal: '.$date->translatedFormat('d M Y')">
    <div x-data="{ editingSale: null, editingRefund: null }" class="space-y-5">
        {{-- Header Date Picker Bar (GAP-06) --}}
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-date-pill :date="$date" routeName="app.sales.index" />
            <a href="{{ route('app.sales.create', ['date' => $date->toDateString()]) }}"
               class="lg:hidden inline-flex items-center justify-center h-11 px-4 rounded-xl bg-[#EA580C] text-white text-sm font-bold">
                + Tambah Terjual / Refund
            </a>
        </div>

        {{-- Top Hero Orange Card --}}
        <div class="rinciin-orange-card rounded-2xl p-4 sm:p-5 text-white grid grid-cols-1 sm:grid-cols-3 gap-3 items-center shadow-xs">
            <div>
                <div class="text-[11px] uppercase opacity-80">Terjual Hari Ini</div>
                <div class="text-lg sm:text-xl font-medium tabular-nums mt-0.5">{{ $summary['total_porsi'] }} Porsi</div>
            </div>
            <div>
                <div class="text-[11px] uppercase opacity-80">Omzet Masuk</div>
                <div class="text-lg sm:text-xl font-medium tabular-nums mt-0.5">@rupiah($summary['omzet_masuk'])</div>
            </div>
            <div class="sm:text-right">
                <div class="text-[11px] uppercase opacity-80">Pendapatan Bersih Harian</div>
                <div class="text-lg sm:text-xl font-medium tabular-nums mt-0.5">
                    {{ $summary['pendapatan_bersih_usaha'] >= 0 ? '+Rp '.number_format($summary['pendapatan_bersih_usaha'], 0, ',', '.') : '-Rp '.number_format(abs($summary['pendapatan_bersih_usaha']), 0, ',', '.') }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Left List: Clean Sold + Separate Refund + Operational Out --}}
            <div class="lg:col-span-6 bg-white rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-medium text-[15px] text-[#18181B]">Catatan Produk Terjual (Bersih)</h2>
                    <a href="{{ route('app.sales.create', ['date' => $date->toDateString()]) }}" class="lg:hidden px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs font-medium text-[#C2410C]">+ Tambah</a>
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
                                        <div class="font-medium text-sm text-[#18181B] truncate">{{ $sale->product_name_snapshot }}</div>
                                        <div class="text-xs text-[#71717A] mt-0.5">
                                            {{ $sale->qty }} porsi · Offline @rupiah($sale->unit_offline_price_idr) · HPP @rupiah($sale->unit_hpp_idr)
                                        </div>
                                        <div class="flex items-center gap-3 mt-1">
                                            <button type="button" @click="editingSale = { id: {{ $sale->id }}, name: @js($sale->product_name_snapshot), qty: {{ $sale->qty }} }" class="text-[11px] font-medium text-[#18181B] hover:underline cursor-pointer">Ubah</button>
                                            <form method="POST" action="{{ route('app.sales.destroy', $sale) }}" onsubmit="return confirm('Hapus catatan penjualan ini?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="text-[11px] font-medium text-[#18181B] hover:underline cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0 space-y-1">
                                    <div class="font-medium text-sm tabular-nums text-[#18181B]">+@rupiah($sale->total_omzet_idr)</div>
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] font-medium text-[#C2410C] tabular-nums">
                                        {{ $sale->total_profit_idr >= 0 ? '+Rp '.number_format($sale->total_profit_idr, 0, ',', '.') : '-Rp '.number_format(abs($sale->total_profit_idr), 0, ',', '.') }}
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Separate Refund Card --}}
                <div class="space-y-2.5 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-sm text-[#DC2626]">Produk Direfund (Card Terpisah)</h3>
                        <a href="{{ route('app.sales.create', ['date' => $date->toDateString()]) }}" class="lg:hidden text-xs font-bold text-[#18181B]">Ubah / Tambah ></a>
                    </div>

                    @forelse ($summary['refunds'] as $refund)
                        <div class="p-3.5 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-start justify-between gap-3">
                            <div class="min-w-0 space-y-0.5">
                                <div class="font-bold text-sm text-[#DC2626]">{{ $refund->item_note }}</div>
                                <div class="text-xs text-[#991B1B]">Customer: {{ $refund->customer_name }} · No. Order: {{ $refund->order_number }}</div>
                                <div class="flex items-center gap-2 pt-1">
                                    <button type="button"
                                            @click="editingRefund = { id: {{ $refund->id }}, item_note: @js($refund->item_note), customer_name: @js($refund->customer_name), order_number: @js($refund->order_number), manual_refund_idr: {{ $refund->manual_refund_idr }} }"
                                            class="text-[11px] font-semibold text-[#18181B] underline cursor-pointer">Ubah</button>
                                    <form method="POST" action="{{ route('app.refunds.destroy', $refund) }}" onsubmit="return confirm('Hapus catatan refund ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-[11px] font-semibold text-[#18181B] underline cursor-pointer">Hapus</button>
                                    </form>
                                </div>
                            </div>
                            <span class="font-extrabold text-sm tabular-nums text-[#DC2626] shrink-0">-@rupiah($refund->manual_refund_idr)</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A] p-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">Tidak ada pesanan direfund di tanggal ini.</div>
                    @endforelse
                </div>

                {{-- Operational Cash Out from Arus Kas (Anti-Double-Count Note) --}}
                <div class="space-y-2 pt-2 border-t border-[#E4E4E7]">
                    <div class="flex items-center justify-between">
                        <h3 class="font-extrabold text-sm text-[#18181B]">Potongan Operasional (Dari Arus Kas)</h3>
                        <span class="text-[11px] text-[#71717A]">Belanja bahan masuk kas riil</span>
                    </div>
                    @forelse ($summary['operational_entries'] as $op)
                        <div class="p-3 rounded-xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between text-xs">
                            <span class="font-semibold text-[#18181B]">{{ $op->description }} ({{ $op->formattedQty() }} {{ $op->unit_name }})</span>
                            <span class="font-bold tabular-nums text-[#DC2626]">-@rupiah($op->amount_idr)</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Belum ada pengeluaran operasional non-bahan hari ini.</div>
                    @endforelse
                </div>

                <a href="{{ route('app.cashflow.index', ['date' => $date->toDateString()]) }}"
                   class="w-full h-12 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-bold text-sm flex items-center justify-center hover:bg-[#FFEDD5]">
                    Buka Template Arus Kas Detail ->
                </a>
            </div>

            {{-- Right Desktop Forms --}}
            <div class="hidden lg:block lg:col-span-6">
                @include('app.sales.partials.forms', ['products' => $products, 'date' => $date])
            </div>
        </div>

        {{-- GAP-07 Modal Edit Penjualan --}}
        <div x-show="editingSale" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="editingSale = null" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Ubah Jumlah Terjual</h3>
                <template x-if="editingSale">
                    <form method="POST" :action="`/app/penjualan/terjual/${editingSale.id}`" class="space-y-4">
                        @csrf @method('PUT')
                        <div class="text-sm font-bold text-[#52525B]" x-text="editingSale.name"></div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Jumlah Porsi</label>
                            <input type="number" name="qty" x-model="editingSale.qty" min="1" required class="w-full h-12 px-4 rounded-xl border border-[#E4E4E7] font-bold tabular-nums">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="editingSale = null" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold">Batal</button>
                            <button type="submit" class="h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-bold">Simpan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- GAP-07 Modal Edit Refund --}}
        <div x-show="editingRefund" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="editingRefund = null" class="w-full max-w-md bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
                <h3 class="font-extrabold text-lg text-[#DC2626]">Ubah Catatan Refund</h3>
                <template x-if="editingRefund">
                    <form method="POST" :action="`/app/penjualan/refund/${editingRefund.id}`" class="space-y-3">
                        @csrf @method('PUT')
                        <div>
                            <label class="block text-xs font-bold mb-1">Nama Produk</label>
                            <input type="text" name="item_note" x-model="editingRefund.item_note" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-semibold">
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-bold mb-1">Nama Customer</label>
                                <input type="text" name="customer_name" x-model="editingRefund.customer_name" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-bold mb-1">Nomor Order</label>
                                <input type="text" name="order_number" x-model="editingRefund.order_number" required class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] text-sm font-semibold">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">Nominal Refund (Rp)</label>
                            <input type="number" name="manual_refund_idr" x-model="editingRefund.manual_refund_idr" min="100" required class="w-full h-11 px-3 rounded-xl border border-[#FECACA] text-sm font-bold text-[#DC2626] tabular-nums">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="editingRefund = null" class="h-11 px-4 rounded-xl border border-[#E4E4E7] text-sm font-semibold">Batal</button>
                            <button type="submit" class="h-11 px-5 rounded-xl bg-[#DC2626] text-white text-sm font-bold">Simpan Perubahan</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-layouts.app>
