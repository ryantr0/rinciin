@php
    $offlineProfit = $product->offlineProfitIdr();
    $bahanItems = $product->hppItems->where('group_type', \App\Enums\HppGroupType::BahanBaku);
    $kemasanItems = $product->hppItems->where('group_type', \App\Enums\HppGroupType::Kemasan);
    $storesCount = ($userProfiles ?? collect())->count();
    $storeName = $product->businessProfile?->business_name_optional;
    $showBadge = $storeName ? ($storeName.' · '.$product->category) : $product->category;
@endphp
<x-layouts.app :title="'Detail Menu '.$product->name" activeMenu="products" headerTitle="Detail Menu" :backUrl="route('app.products.index')" :headerBadge="$showBadge">
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    @if ($product->photoUrl())
                        <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-16 h-16 rounded-2xl object-cover border border-[#E4E4E7] shrink-0">
                    @else
                        <span class="w-16 h-16 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-center text-[#EA580C] shrink-0">
                            <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                    @endif
                    <div class="min-w-0 space-y-1.5">
                        <h2 class="font-normal text-lg sm:text-xl text-[#18181B]">{{ $product->name }}</h2>
                        <div class="flex items-center gap-2 flex-wrap">
                            @if ($storeName)
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Toko: {{ $storeName }}</span>
                            @endif
                            <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#F4F4F5] text-[#52525B]">{{ $product->category }}</span>
                            <span class="text-xs px-2.5 py-0.5 rounded-full {{ $product->is_active ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'bg-[#F4F4F5] text-[#71717A] border border-[#E4E4E7]' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if ($product->is_boncos)
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] font-normal">Boncos</span>
                            @elseif ($product->cached_hpp_idr > 0)
                                <span class="text-xs px-2.5 py-0.5 rounded-full bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Aman</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4">
                    <div class="text-xs text-[#71717A]">Harga Offline</div>
                    <div class="text-base sm:text-lg font-normal tabular-nums text-[#18181B] mt-1">@rupiah($product->offline_price_idr)</div>
                </div>
                <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4">
                    <div class="text-xs text-[#71717A]">Modal HPP</div>
                    <div class="text-base sm:text-lg font-normal tabular-nums text-[#18181B] mt-1">@rupiah($product->cached_hpp_idr)</div>
                </div>
                <div class="rounded-2xl p-4 border {{ $offlineProfit < 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FFF7ED] border-[#FED7AA]' }}">
                    <div class="text-xs {{ $offlineProfit < 0 ? 'text-[#DC2626]' : 'text-[#C2410C]' }}">
                        {{ $offlineProfit < 0 ? 'Alarm Boncos Offline' : 'Laba Bersih Offline' }}
                    </div>
                    <div class="text-base sm:text-lg font-normal tabular-nums mt-1 {{ $offlineProfit < 0 ? 'text-[#DC2626]' : 'text-[#EA580C]' }}">
                        {{ $offlineProfit < 0 ? '-Rp '.number_format(abs($offlineProfit), 0, ',', '.') : '+Rp '.number_format($offlineProfit, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            {{-- Rincian HPP (Bahan per Porsi & Kemasan) --}}
            <div class="rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-sm font-normal text-[#18181B]">Rincian HPP (Bahan per Porsi &amp; Kemasan)</h3>
                        @if ($isHppLockedByPlan ?? false)
                            <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">Paket Pro+</span>
                        @endif
                    </div>
                    <a href="{{ route('app.products.hpp.edit', $product) }}"
                       class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal inline-flex items-center transition">
                        {{ ($isHppLockedByPlan ?? false) ? 'Lihat Rincian HPP ->' : 'Atur Rincian HPP ->' }}
                    </a>
                </div>

                @if ($product->hppItems->isNotEmpty())
                    <div class="divide-y divide-[#E4E4E7] text-sm">
                        @foreach ($bahanItems as $hpp)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-[#F4F4F5] text-[#52525B] text-[11px] shrink-0">Bahan</span>
                                    <span class="text-[#18181B] truncate">{{ $hpp->item_name }}</span>
                                    @if ($hpp->unitSummary())
                                        <span class="text-xs text-[#71717A] shrink-0">{{ $hpp->unitSummary() }}</span>
                                    @endif
                                </div>
                                <span class="font-normal tabular-nums text-[#18181B] shrink-0">@rupiah($hpp->cost_idr)</span>
                            </div>
                        @endforeach
                        @foreach ($kemasanItems as $hpp)
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA] text-[11px] shrink-0">Kemasan</span>
                                    <span class="text-[#18181B] truncate">{{ $hpp->item_name }}</span>
                                    @if ($hpp->unitSummary())
                                        <span class="text-xs text-[#71717A] shrink-0">{{ $hpp->unitSummary() }}</span>
                                    @endif
                                </div>
                                <span class="font-normal tabular-nums text-[#18181B] shrink-0">@rupiah($hpp->cost_idr)</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-[#71717A]">Belum ada rincian bahan per porsi &amp; kemasan. Klik <span class="text-[#18181B]">Atur Rincian HPP</span> untuk mengisi modal per porsi.</p>
                @endif
            </div>

            {{-- Aksi Ubah & Hapus --}}
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[#E4E4E7]">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('app.products.delete', $product) }}"
                       data-swal-destroy-url="{{ route('app.products.destroy', $product) }}"
                       data-swal-title="Hapus Menu {{ $product->name }}?"
                       data-swal-text="Menu akan dihapus dari daftar aktif. Catatan penjualan lama tetap tersimpan rapi."
                       data-swal-confirm-text="Ya, Hapus"
                       class="h-11 px-5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-sm font-normal text-[#DC2626] inline-flex items-center justify-center transition">
                        Hapus Menu
                    </a>

                    <form method="POST" action="{{ route('app.products.toggle', $product) }}"
                          data-swal-confirm="edit"
                          data-swal-title="{{ $product->is_active ? 'Nonaktifkan Menu Ini?' : 'Aktifkan Menu Ini?' }}"
                          data-swal-text="Status tampil menu {{ $product->name }} di kalkulator dan catatan penjualan akan diubah."
                          data-swal-confirm-text="Ya, Ubah Status"
                          class="inline-flex items-center">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                                role="switch"
                                aria-checked="{{ $product->is_active ? 'true' : 'false' }}"
                                aria-label="{{ $product->is_active ? 'Nonaktifkan menu' : 'Aktifkan menu' }}"
                                class="inline-flex items-center gap-2.5 h-11 px-3 rounded-xl border border-[#E4E4E7] bg-[#FAFAFA] hover:border-[#FED7AA] transition cursor-pointer">
                            <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-200 {{ $product->is_active ? 'bg-[#EA580C]' : 'bg-[#D4D4D8]' }}">
                                <span class="inline-block h-4.5 w-4.5 transform rounded-full shadow-xs transition-transform duration-200 {{ $product->is_active ? 'translate-x-[22px]' : 'translate-x-1' }}"
                                      style="background-color: #FFFFFF;"></span>
                            </span>
                            <span class="text-xs font-normal {{ $product->is_active ? 'text-[#18181B]' : 'text-[#71717A]' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </button>
                    </form>
                </div>

                <a href="{{ route('app.products.edit', $product) }}"
                   class="h-11 px-6 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal inline-flex items-center justify-center transition">
                    Ubah Data Menu
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
