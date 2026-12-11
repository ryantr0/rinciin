@php
    $platformOptions = $platformOptions ?? \App\Models\DailySale::salesPlatformOptions();
    $siblingList = $siblingSales ?? collect();
    $orderTotalMenus = $siblingList->count() + 1;
@endphp
<x-layouts.app title="Ubah Jumlah Terjual" activeMenu="sales" headerTitle="Ubah Jumlah Terjual" :backUrl="route('app.sales.index', ['date' => $sale->sale_date->toDateString()])" :headerBadge="$sale->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             qty: {{ (int) old('qty', $sale->qty) }},
             platformCode: @js(old('platform_code', $sale->platform_code ?? 'offline')),
             unitPrice: {{ (int) $sale->unit_offline_price_idr }},
             get estimasiOmzet() {
                 return this.unitPrice * Math.max(1, parseInt(this.qty || 1, 10));
             },
             fmt(n) {
                 return Math.abs(parseInt(n || 0, 10)).toLocaleString('id-ID');
             }
         }">

        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1.5">
                @if ($sale->order_number)
                    <div class="text-lg font-normal text-[#18181B] tabular-nums tracking-tight">{{ $sale->order_number }}</div>
                @endif
                <div class="flex flex-wrap items-center gap-1.5">
                    @include('app.sales.partials.origin-badges', ['entry' => $sale, 'tone' => 'sale', 'compact' => false])
                </div>
                <h2 class="font-normal text-lg text-[#18181B]">{{ $sale->product_name_snapshot }}</h2>
                <div class="text-xs text-[#71717A]">Harga Offline @rupiah($sale->unit_offline_price_idr) · Modal HPP @rupiah($sale->unit_hpp_idr) / porsi</div>
                @if ($siblingList->isNotEmpty())
                    <div class="rounded-xl bg-[#FFF7ED] border border-[#FED7AA] px-3 py-2 text-[11px] text-[#C2410C] leading-relaxed">
                        Order ini berisi {{ $orderTotalMenus }} menu: {{ $siblingList->pluck('product_name_snapshot')->prepend($sale->product_name_snapshot)->implode(', ') }}.
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('app.sales.update', $sale) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Penjualan?"
                  data-swal-text="Jumlah porsi dan omzet penjualan {{ $sale->product_name_snapshot }} akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="platform_code" :value="platformCode">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit-sale-order-number" class="block text-[13px] font-normal text-[#18181B] mb-1.5">Order ID (Opsional)</label>
                        <input id="edit-sale-order-number"
                               type="text"
                               name="order_number"
                               maxlength="60"
                               value="{{ old('order_number', $sale->order_number) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">
                    </div>
                    <x-time-input name="sale_time" id="edit-sale-time" label="Jam Transaksi" :value="old('sale_time', $sale->resolvedTimeLabel() !== '-' ? $sale->resolvedTimeLabel() : null)" :liveDefault="false" />
                </div>

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-normal text-[#18181B]">Platform Penjualan</label>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Pilih Platform Penjualan">
                        @foreach ($platformOptions as $opt)
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(platformCode === '{{ $opt['code'] }}').toString()"
                                    @click="platformCode = '{{ $opt['code'] }}'"
                                    :class="platformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FED7AA]'"
                                    class="h-10 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                                <span class="rinciin-logo-plate w-5 h-5 rounded bg-white border border-[#E4E4E7] flex items-center justify-center shrink-0">
                                    <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-3.5 h-3.5 object-contain">
                                </span>
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($siblingList->isNotEmpty())
                    <label class="flex items-start gap-2.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3 py-2.5 cursor-pointer">
                        <input type="hidden" name="apply_to_order" value="0">
                        <input type="checkbox"
                               name="apply_to_order"
                               value="1"
                               {{ old('apply_to_order', '1') ? 'checked' : '' }}
                               class="mt-0.5 w-4 h-4 rounded border-[#D4D4D8] accent-[#EA580C] shrink-0">
                        <span class="min-w-0">
                            <span class="block text-xs font-normal text-[#18181B]">Terapkan Order ID, Jam &amp; Platform ke semua {{ $orderTotalMenus }} menu di order ini</span>
                            <span class="block text-[11px] text-[#71717A] mt-0.5">Agar seluruh menu di order ini tetap jadi 1 kartu di Penjualan dan Arus Kas.</span>
                        </span>
                    </label>
                @endif

                <div>
                    <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">
                        {{ $siblingList->isNotEmpty() ? 'Jumlah Porsi Terjual ('.$sale->product_name_snapshot.')' : 'Jumlah Porsi Terjual' }}
                    </label>
                    <div class="flex items-center justify-between h-12 rounded-xl border border-[#E4E4E7] bg-white px-2.5">
                        <button type="button" @click="qty = Math.max(1, qty - 1)" class="w-9 h-9 rounded-lg bg-[#F4F4F5] font-normal text-base text-[#18181B] cursor-pointer">-</button>
                        <div class="flex items-center gap-1.5">
                            <input type="number" name="qty" x-model.number="qty" min="1" required class="w-20 text-center font-normal text-base tabular-nums outline-none">
                            <span class="text-xs text-[#71717A]">porsi</span>
                        </div>
                        <button type="button" @click="qty = qty + 1" class="w-9 h-9 rounded-lg bg-[#FFF7ED] border border-[#FED7AA] font-normal text-base text-[#C2410C] cursor-pointer">+</button>
                    </div>
                </div>

                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 flex items-center justify-between">
                    <span class="text-xs font-normal text-[#C2410C]">Estimasi Omzet Baru</span>
                    <span class="text-base font-normal tabular-nums text-[#EA580C]">Rp <span x-text="fmt(estimasiOmzet)"></span></span>
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan
                </button>
            </form>

            <a href="{{ route('app.sales.delete', $sale) }}"
               data-swal-destroy-url="{{ route('app.sales.destroy', $sale) }}"
               data-swal-title="Hapus Catatan Penjualan?"
               data-swal-text="Penjualan {{ $sale->product_name_snapshot }} ({{ $sale->qty }} porsi) akan dihapus dari catatan tanggal ini."
               data-swal-confirm-text="Ya, Hapus"
               class="w-full h-11 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#DC2626] font-normal text-sm flex items-center justify-center transition">
                Hapus Catatan Penjualan
            </a>
        </div>
    </div>
</x-layouts.app>
