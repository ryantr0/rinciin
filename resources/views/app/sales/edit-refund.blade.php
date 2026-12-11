@php
    $platformOptions = $platformOptions ?? \App\Models\DailyRefund::salesPlatformOptions();
    $siblingList = $siblingRefunds ?? collect();
    $orderTotalMenus = $siblingList->count() + 1;
    $productsMap = $products->mapWithKeys(fn ($p) => [
        $p->id => ['name' => $p->name, 'price' => $p->offline_price_idr]
    ]);
    $selectedProductId = old('product_id', $refund->product_id);
@endphp
<x-layouts.app title="Ubah Catatan Refund" activeMenu="sales" headerTitle="Ubah Catatan Refund" :backUrl="route('app.sales.index', ['date' => $refund->sale_date->toDateString()])" :headerBadge="$refund->sale_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             products: @js($productsMap),
             refundProductId: '{{ $selectedProductId }}',
             platformCode: @js(old('platform_code', $refund->platform_code ?? 'offline')),
             refundQty: {{ max(1, (int) old('qty', $refund->qty ?? 1)) }},
             init() {
                 const syncNominal = () => {
                     const p = this.products[this.refundProductId];
                     if (p) {
                         const total = parseInt(p.price || 0, 10) * Math.max(1, parseInt(this.refundQty || 1, 10));
                         window.dispatchEvent(new CustomEvent('rinciin-set-rupiah', {
                             detail: { name: 'manual_refund_idr', value: total }
                         }));
                     }
                 };
                 this.$watch('refundProductId', syncNominal);
                 this.$watch('refundQty', syncNominal);
             }
         }">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-5 sm:p-6 space-y-4">
            <div class="space-y-1.5">
                <h2 class="font-normal text-lg text-[#DC2626]">Ubah Catatan Refund</h2>
                <div class="flex flex-wrap items-center gap-1.5">
                    @include('app.sales.partials.origin-badges', ['entry' => $refund, 'tone' => 'refund', 'compact' => false])
                </div>
                @if ($siblingList->isNotEmpty())
                    <div class="rounded-xl bg-[#FEF2F2] border border-[#FECACA] px-3 py-2 text-[11px] text-[#991B1B] leading-relaxed">
                        Refund order ini berisi {{ $orderTotalMenus }} menu: {{ $siblingList->pluck('item_note')->prepend($refund->item_note)->implode(', ') }}.
                    </div>
                @endif
            </div>

            <form method="POST" action="{{ route('app.refunds.update', $refund) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Refund?"
                  data-swal-text="Nominal dan detail catatan refund order {{ $refund->order_number }} akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="platform_code" :value="platformCode">

                <div class="space-y-1.5">
                    <label class="block text-[13px] font-normal text-[#18181B]">Platform Refund</label>
                    <div class="grid grid-cols-2 gap-2" role="radiogroup" aria-label="Pilih Platform Refund">
                        @foreach ($platformOptions as $opt)
                            <button type="button"
                                    role="radio"
                                    :aria-checked="(platformCode === '{{ $opt['code'] }}').toString()"
                                    @click="platformCode = '{{ $opt['code'] }}'"
                                    :class="platformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#DC2626] bg-[#FEF2F2] text-[#DC2626]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FECACA]'"
                                    class="h-10 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                                <span class="rinciin-logo-plate w-5 h-5 rounded bg-white border border-[#E4E4E7] flex items-center justify-center shrink-0">
                                    <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-3.5 h-3.5 object-contain">
                                </span>
                                <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                @if ($products->isNotEmpty())
                    <input type="hidden" name="product_id" :value="refundProductId">
                    <input type="hidden" name="qty" :value="refundQty">
                    <div class="space-y-2">
                        <label class="block text-[13px] font-normal text-[#18181B]">Menu Direfund <span class="text-[#71717A]">(Porsi di samping menu)</span></label>
                        <div class="space-y-2" role="radiogroup" aria-label="Pilih Menu Direfund">
                            @foreach ($products as $prod)
                                <div role="radio"
                                     :aria-checked="(String(refundProductId) === '{{ $prod->id }}').toString()"
                                     @click="if (String(refundProductId) !== '{{ $prod->id }}') { refundProductId = '{{ $prod->id }}'; refundQty = Math.max(1, parseInt(refundQty || 1, 10) || 1); }"
                                     :class="String(refundProductId) === '{{ $prod->id }}'
                                         ? 'border-2 border-[#DC2626] bg-[#FEF2F2]'
                                         : 'border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FECACA]'"
                                     class="px-3 py-2.5 rounded-xl transition cursor-pointer flex items-center justify-between gap-2.5">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                        <span class="w-5 h-5 rounded-md border flex items-center justify-center shrink-0 transition"
                                              :class="String(refundProductId) === '{{ $prod->id }}' ? 'bg-[#DC2626] border-[#DC2626] text-white' : 'bg-white border-[#D4D4D8] text-transparent'">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <div class="text-xs sm:text-sm font-normal text-[#18181B] truncate">{{ $prod->name }}</div>
                                            <div class="text-[11px] font-normal tabular-nums text-[#71717A]">@rupiah($prod->offline_price_idr) / porsi</div>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0" @click.stop>
                                        <button type="button"
                                                @click="if (String(refundProductId) !== '{{ $prod->id }}') { refundProductId = '{{ $prod->id }}'; refundQty = 1; } else { refundQty = Math.max(1, refundQty - 1); }"
                                                aria-label="Kurangi porsi refund"
                                                class="w-7 h-7 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#DC2626] font-normal text-sm text-[#18181B] flex items-center justify-center cursor-pointer transition">-</button>
                                        <input type="number"
                                               min="1"
                                               max="1000"
                                               aria-label="Jumlah porsi refund {{ $prod->name }}"
                                               :value="String(refundProductId) === '{{ $prod->id }}' ? refundQty : 0"
                                               @input="refundProductId = '{{ $prod->id }}'; refundQty = Math.max(1, Math.min(1000, parseInt($event.target.value || 1, 10) || 1))"
                                               :class="String(refundProductId) === '{{ $prod->id }}' ? 'text-[#DC2626]' : 'text-[#71717A]'"
                                               class="w-10 h-7 text-center font-normal text-xs sm:text-sm tabular-nums bg-white border border-[#E4E4E7] rounded-lg outline-none focus:border-[#DC2626]">
                                        <button type="button"
                                                @click="if (String(refundProductId) !== '{{ $prod->id }}') { refundProductId = '{{ $prod->id }}'; refundQty = 1; } else { refundQty = Math.min(1000, refundQty + 1); }"
                                                aria-label="Tambah porsi refund"
                                                class="w-7 h-7 rounded-lg bg-[#FEF2F2] border border-[#FECACA] hover:bg-[#FEE2E2] font-normal text-sm text-[#DC2626] flex items-center justify-center cursor-pointer transition">+</button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Menu Direfund</label>
                        <input type="text" name="item_note" required value="{{ old('item_note', $refund->item_note) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Nama Customer</label>
                        <input type="text" name="customer_name" required value="{{ old('customer_name', $refund->customer_name) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                    <div>
                        <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Nomor Order</label>
                        <input type="text" name="order_number" required value="{{ old('order_number', $refund->order_number) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#DC2626] outline-none">
                    </div>
                    <x-time-input name="sale_time" id="edit-refund-time" label="Jam Refund" :value="old('sale_time', $refund->resolvedTimeLabel() !== '-' ? $refund->resolvedTimeLabel() : null)" :liveDefault="false" />
                </div>

                @if ($siblingList->isNotEmpty())
                    <label class="flex items-start gap-2.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] px-3 py-2.5 cursor-pointer">
                        <input type="hidden" name="apply_to_order" value="0">
                        <input type="checkbox"
                               name="apply_to_order"
                               value="1"
                               {{ old('apply_to_order', '1') ? 'checked' : '' }}
                               class="mt-0.5 w-4 h-4 rounded border-[#D4D4D8] accent-[#DC2626] shrink-0">
                        <span class="min-w-0">
                            <span class="block text-xs font-normal text-[#18181B]">Terapkan Nomor Order, Customer, Jam &amp; Platform ke semua {{ $orderTotalMenus }} menu refund ini</span>
                            <span class="block text-[11px] text-[#71717A] mt-0.5">Agar seluruh menu refund di order ini tetap jadi 1 kartu.</span>
                        </span>
                    </label>
                @endif

                <div>
                    <label class="block text-[13px] font-normal text-[#18181B] mb-1.5">Nominal Refund (Rp)</label>
                    <x-rupiah-input name="manual_refund_idr" :value="old('manual_refund_idr', $refund->manual_refund_idr)" accent="red" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Refund
                </button>
            </form>

            <a href="{{ route('app.refunds.delete', $refund) }}"
               data-swal-destroy-url="{{ route('app.refunds.destroy', $refund) }}"
               data-swal-title="Hapus Catatan Refund?"
               data-swal-text="Catatan refund {{ $refund->customer_name }} ({{ $refund->order_number }}) akan dihapus permanen."
               data-swal-confirm-text="Ya, Hapus"
               class="w-full h-11 rounded-2xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-[#DC2626] font-normal text-sm flex items-center justify-center transition">
                Hapus Catatan Refund
            </a>
        </div>
    </div>
</x-layouts.app>
