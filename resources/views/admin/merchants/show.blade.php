<x-layouts.admin :title="'Detail Merchant '.$merchant->displayName()" activeTab="merchants" :backUrl="route('admin.merchants.index')">
    <div class="max-w-4xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-end gap-3">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $merchant->isProActive() ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">
                {{ $merchant->isProActive() ? 'PRO UNLIMITED · s/d '.$merchant->pro_expires_at?->translatedFormat('d M Y') : "GRATIS · Hitung {$merchant->free_calc_used}/2" }}
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-5">
                <div>
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">DETAIL MERCHANT</span>
                    <h1 class="text-xl font-extrabold text-[#18181B] mt-2">{{ $merchant->displayName() }}</h1>
                    <div class="text-xs text-[#71717A] mt-0.5">{{ $merchant->formattedWhatsapp() }} · {{ $merchant->email_optional ?: 'Tanpa email' }} · Sumber: {{ $merchant->acquisitionSourceLabel() }}</div>
                </div>

                <div class="space-y-2">
                    <div class="text-[11px] font-bold uppercase text-[#71717A]">Profil Usaha Terdaftar ({{ $merchant->businessProfiles->count() }})</div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach ($merchant->businessProfiles as $idx => $bp)
                            <div class="p-3 rounded-xl border {{ $idx === 0 ? 'border-[#EA580C] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-[#FAFAFA]' }} text-xs">
                                <div class="font-bold truncate text-[#18181B]">{{ $bp->business_name_optional }}</div>
                                <div class="text-[11px] text-[#71717A]">{{ $idx === 0 ? 'Profil Utama' : 'Cabang #'.($idx + 1) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($ledgerSummary)
                    <div class="space-y-2.5 text-xs">
                        <div class="text-[11px] font-bold uppercase text-[#71717A]">Ringkasan Data 4 Menu User</div>
                        <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                            <div class="font-bold text-[#18181B]">1. HITUNG CEPAT</div>
                            <div class="text-[#52525B] mt-0.5">{{ $merchant->businessProfiles->first()?->priceCalculations->count() ?? 0 }} hitungan tersimpan</div>
                        </div>
                        <div class="p-3.5 rounded-xl {{ $ledgerSummary['boncos_products']->isNotEmpty() ? 'bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]' : 'bg-[#FAFAFA] border border-[#E4E4E7]' }}">
                            <div class="font-bold">2. PRODUK &amp; HPP</div>
                            <div class="mt-0.5">{{ $merchant->businessProfiles->first()?->products->count() ?? 0 }} Menu · {{ $ledgerSummary['boncos_products']->count() }} Alarm Boncos</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                            <div class="font-bold text-[#18181B]">3. PENJUALAN &amp; REFUND (HARI INI)</div>
                            <div class="text-[#52525B] mt-0.5">{{ $ledgerSummary['total_porsi'] }} Porsi · Omzet @rupiah($ledgerSummary['omzet_masuk'])</div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7]">
                            <div class="font-bold text-[#18181B]">4. ARUS KAS HARIAN</div>
                            <div class="text-[#52525B] mt-0.5">Saldo Kas Akhir: @rupiah($ledgerSummary['saldo_kas_akhir'])</div>
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-5 bg-white rounded-3xl border-2 border-[#EA580C] p-6 space-y-3">
                <h2 class="font-extrabold text-base text-[#18181B]">Aksi Support &amp; Audit</h2>
                <form method="POST" action="{{ route('admin.merchants.impersonate', $merchant) }}">
                    @csrf
                    <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold cursor-pointer">
                        Masuk Sebagai Merchant (Support)
                    </button>
                </form>
                <a href="{{ route('admin.merchants.action', [$merchant, 'extend']) }}"
                   class="w-full h-11 rounded-xl border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold text-[#18181B] flex items-center justify-center">
                    Perpanjang Pro Manual (+30 Hari)
                </a>
                <a href="{{ route('admin.merchants.action', [$merchant, 'reset-quota']) }}"
                   class="w-full h-11 rounded-xl border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold text-[#18181B] flex items-center justify-center">
                    Reset Kuota Gratis Semua Menu (0/2)
                </a>
                <a href="{{ route('admin.merchants.action', [$merchant, 'hapus-pdp']) }}"
                   class="w-full h-11 rounded-xl bg-[#FEF2F2] border border-[#FECACA] hover:bg-[#FEE2E2] text-xs font-bold text-[#DC2626] flex items-center justify-center">
                    Hapus Akun &amp; Data (Permintaan UU PDP)
                </a>
            </div>
        </div>
    </div>
</x-layouts.admin>
