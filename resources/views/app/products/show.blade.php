@php
    $offlineProfit = $product->offlineProfitIdr();
    $bahanItems = $product->hppItems->where('group_type', \App\Enums\HppGroupType::BahanBaku);
    $kemasanItems = $product->hppItems->where('group_type', \App\Enums\HppGroupType::Kemasan);
@endphp
<x-layouts.app :title="'Detail Menu - '.$product->name" activeMenu="products" headerTitle="Detail Menu" :backUrl="route('app.products.index')" :headerBadge="$product->category">
    <div class="max-w-3xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-end gap-3">
            <form method="POST" action="{{ route('app.products.toggle', $product) }}">
                @csrf
                @method('PATCH')
                <button type="submit"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-full border text-xs font-normal cursor-pointer transition {{ $product->is_active ? 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C] hover:bg-[#FFEDD5]' : 'bg-[#F4F4F5] border-[#E4E4E7] text-[#52525B] hover:border-[#EA580C]' }}">
                    <span class="w-2 h-2 rounded-full {{ $product->is_active ? 'bg-[#EA580C]' : 'bg-[#A1A1AA]' }}"></span>
                    <span>{{ $product->is_active ? 'Menu Aktif (Klik untuk Nonaktifkan)' : 'Menu Nonaktif (Klik untuk Aktifkan)' }}</span>
                </button>
            </form>
        </div>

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
                        {{ $offlineProfit < 0 ? 'Alarm Boncos Offline' : 'Laba Offline' }}
                    </div>
                    <div class="text-base sm:text-lg font-normal tabular-nums mt-1 {{ $offlineProfit < 0 ? 'text-[#DC2626]' : 'text-[#EA580C]' }}">
                        {{ $offlineProfit < 0 ? '-Rp '.number_format(abs($offlineProfit), 0, ',', '.') : '+Rp '.number_format($offlineProfit, 0, ',', '.') }}
                    </div>
                </div>
            </div>

            {{-- Rincian HPP (Bahan per Porsi & Kemasan) --}}
            <div class="rounded-2xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-normal text-[#18181B]">Rincian HPP (Bahan per Porsi &amp; Kemasan)</h3>
                    <a href="{{ route('app.products.hpp.edit', $product) }}"
                       class="h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal inline-flex items-center transition">
                        Atur Rincian HPP -&gt;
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
                <a href="{{ route('app.products.delete', $product) }}"
                   class="h-11 px-5 rounded-xl border border-[#FECACA] bg-[#FEF2F2] hover:bg-[#FEE2E2] text-sm font-normal text-[#DC2626] inline-flex items-center justify-center transition">
                    Hapus Menu
                </a>
                <a href="{{ route('app.products.edit', $product) }}"
                   class="h-11 px-6 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal inline-flex items-center justify-center transition">
                    Ubah Data Menu
                </a>
            </div>
        </div>
    </div>
</x-layouts.app>
