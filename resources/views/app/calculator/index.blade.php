<x-layouts.app title="Hitung Cepat Harga Jual" activeMenu="calculator" headerTitle="Hitung Cepat Harga Jual" :headerBadge="$latestCalculation ? 'Produk: '.$latestCalculation->product_name_snapshot : null">
    <div x-data="{
            selectedProduct: '{{ old('product_id', $latestCalculation?->product_id ?? $products->first()?->id) }}',
            selectedPlatform: '{{ old('platform_code', $latestCalculation?->platform?->code ?? $platforms->first()?->code) }}',
            showFormOnMobile: {{ $latestCalculation ? 'false' : 'true' }}
         }"
         class="space-y-5">

        {{-- Top Hero Orange Summary (when result exists) --}}
        @if ($latestCalculation)
            <div class="rinciin-orange-card rounded-3xl p-5 sm:p-6 text-white grid grid-cols-1 sm:grid-cols-3 gap-4 items-center shadow-sm">
                <div>
                    <div class="text-[11px] font-bold uppercase opacity-80">Produk Dipilih</div>
                    <div class="font-extrabold text-lg truncate">{{ $latestCalculation->product_name_snapshot }}</div>
                </div>
                <div>
                    <div class="text-[11px] font-bold uppercase opacity-80">Platform Dipilih</div>
                    <div class="font-extrabold text-lg">{{ $latestCalculation->platform?->name }}</div>
                </div>
                <div class="sm:text-right flex sm:block items-center justify-between">
                    <div class="text-[11px] font-bold uppercase opacity-80">Harga Jual Disarankan</div>
                    <div class="font-extrabold text-2xl sm:text-3xl tabular-nums">@rupiah($latestCalculation->recommended_price_idr)</div>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Form Hitung Cepat (M05 / D01) --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5"
                 :class="{ 'hidden lg:block': !showFormOnMobile }">
                <div class="flex items-center justify-between">
                    <h2 class="font-extrabold text-base sm:text-lg text-[#18181B]">Atur Pilihan Hitung</h2>
                    @if (!$isPro)
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#FFF7ED] text-[#C2410C]">Sisa {{ $remainingQuota }}x gratis</span>
                    @endif
                </div>

                @if ($products->isEmpty())
                    <x-empty-state
                        title="Belum ada produk tersimpan"
                        description="Tambahkan minimal 1 menu warung beserta Harga Offline sebelum menghitung harga jual di aplikasi."
                        ctaLabel="+ Tambah Produk Pertama"
                        :ctaHref="route('app.products.index')" />
                @else
                    <form method="POST" action="{{ route('app.calculator.calculate') }}" class="space-y-5">
                        @csrf
                        <div>
                            <label class="block text-sm font-bold text-[#18181B] mb-2">Pilih Produk</label>
                            <select name="product_id" x-model="selectedProduct" class="w-full h-13 px-4 rounded-2xl border-2 border-[#EA580C] bg-white text-sm sm:text-base font-bold text-[#18181B] outline-none">
                                @foreach ($products as $prod)
                                    <option value="{{ $prod->id }}">
                                        {{ $prod->name }} (Offline @rupiah($prod->offline_price_idr))
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label class="text-sm font-bold text-[#18181B]">Pilih 1 Platform</label>
                                <span class="text-[11px] font-semibold text-[#71717A] px-2.5 py-0.5 rounded-full bg-[#F4F4F5]">Pilih dari sini</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2.5">
                                @foreach ($platforms as $pl)
                                    <label class="cursor-pointer">
                                        <input type="radio" name="platform_code" value="{{ $pl->code }}" x-model="selectedPlatform" class="sr-only">
                                        <div :class="selectedPlatform === '{{ $pl->code }}' ? 'border-2 border-[#EA580C] bg-[#FFF7ED]' : 'border border-[#E4E4E7] bg-white hover:border-[#FED7AA]'"
                                             class="h-13 px-3 rounded-2xl flex items-center justify-between gap-2 transition">
                                            <span class="flex items-center gap-2 min-w-0">
                                                <img src="{{ $pl->logoPath() }}" alt="{{ $pl->name }}" class="w-6 h-6 object-contain shrink-0">
                                                <span class="text-xs sm:text-sm font-bold text-[#18181B] truncate">{{ $pl->name }}</span>
                                            </span>
                                            <span class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0"
                                                  :class="selectedPlatform === '{{ $pl->code }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'">
                                                <span x-show="selectedPlatform === '{{ $pl->code }}'" class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                                            </span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-[#18181B] mb-2">Campaign / Voucher / Promo</label>
                            <div class="space-y-2">
                                @foreach ($campaigns as $camp)
                                    <label class="flex items-center justify-between px-3.5 min-h-[48px] rounded-2xl border cursor-pointer {{ $camp->is_mandatory ? 'bg-[#F4F4F5] border-[#E4E4E7]' : 'bg-white border-[#E4E4E7] hover:border-[#EA580C]' }}">
                                        <span class="flex items-center gap-2.5">
                                            @if ($camp->is_mandatory)
                                                <input type="hidden" name="campaign_ids[]" value="{{ $camp->id }}">
                                                <input type="checkbox" checked disabled class="w-5 h-5 rounded text-[#EA580C]">
                                            @else
                                                <input type="checkbox"
                                                       name="campaign_ids[]"
                                                       value="{{ $camp->id }}"
                                                       {{ in_array($camp->code, ['voucher_standar'], true) && !$latestCalculation ? 'checked' : ($latestCalculation?->calculationCampaigns->contains('campaign_id', $camp->id) ? 'checked' : '') }}
                                                       class="w-5 h-5 rounded border-[#D4D4D8] text-[#EA580C] focus:ring-[#EA580C]">
                                            @endif
                                            <span class="text-xs sm:text-sm font-semibold text-[#18181B]">{{ $camp->label }}</span>
                                        </span>
                                        @if ($camp->is_mandatory)
                                            <span class="px-2.5 py-0.5 rounded-full bg-[#EA580C] text-white text-[11px] font-bold">Wajib</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-bold text-base transition cursor-pointer shadow-xs">
                            Buatkan Harga Jual
                        </button>

                        @if (!$isPro)
                            <div class="text-center text-xs font-medium text-[#71717A]">
                                Sisa {{ $remainingQuota }}x hitung gratis sebelum paket Pro
                            </div>
                        @endif
                    </form>
                @endif
            </div>

            {{-- Right Column: Result View M06 / D01 --}}
            <div class="lg:col-span-7 space-y-5"
                 :class="{ 'hidden lg:block': showFormOnMobile && {{ $latestCalculation ? 'false' : 'true' }} }">
                @if ($latestCalculation)
                    <div class="bg-white rounded-3xl border {{ $latestCalculation->is_loss_alert ? 'border-[#FECACA]' : 'border-[#FED7AA]' }} p-5 sm:p-7 space-y-5">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-white border border-[#E4E4E7] p-1.5 flex items-center justify-center">
                                    <img src="{{ $latestCalculation->platform?->logoPath() }}" alt="{{ $latestCalculation->platform?->name }}" class="w-full h-full object-contain">
                                </span>
                                <div>
                                    <div class="font-extrabold text-lg text-[#18181B]">{{ $latestCalculation->platform?->name }}</div>
                                    <div class="text-xs text-[#71717A]">{{ $latestCalculation->product_name_snapshot }}</div>
                                </div>
                            </div>
                            <span class="px-3 py-1 rounded-full text-xs font-bold {{ $latestCalculation->is_loss_alert ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' }}">
                                {{ $latestCalculation->is_loss_alert ? 'Alarm Boncos' : 'Aman Untung' }}
                            </span>
                        </div>

                        @if ($latestCalculation->hpp_snapshot_idr === 0)
                            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 text-xs text-[#C2410C]">
                                Modal HPP produk ini masih Rp 0. Lengkapi bahan dan kemasan di Menu Rincian HPP agar untung bersih akurat.
                            </div>
                        @endif

                        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-5 grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                            <div>
                                <div class="text-xs font-semibold text-[#C2410C]">Harga Jual Disarankan</div>
                                <div class="text-3xl sm:text-4xl font-extrabold tabular-nums text-[#C2410C] mt-1">@rupiah($latestCalculation->recommended_price_idr)</div>
                            </div>
                            <div class="sm:border-l sm:border-[#FED7AA] sm:pl-5">
                                <div class="text-xs font-semibold text-[#52525B]">Masuk Kantong</div>
                                <div class="text-2xl font-extrabold tabular-nums text-[#18181B] mt-0.5">@rupiah($latestCalculation->net_payout_idr)</div>
                                <div class="text-xs text-[#71717A]">Harga Offline: @rupiah($latestCalculation->offline_price_snapshot_idr)</div>
                            </div>
                        </div>

                        {{-- Breakdown in Rupiah Only (NO %) --}}
                        <div class="divide-y divide-[#E4E4E7] text-sm">
                            <div class="py-3 flex items-center justify-between">
                                <span class="text-[#52525B]">Harga Jual Aplikasi</span>
                                <span class="font-bold tabular-nums">@rupiah($latestCalculation->recommended_price_idr)</span>
                            </div>
                            <div class="py-3 flex items-center justify-between">
                                <span class="text-[#52525B]">Potongan Platform (Wajib)</span>
                                <span class="font-bold tabular-nums text-[#18181B]">-@rupiah($latestCalculation->platform_cut_idr)</span>
                            </div>
                            @foreach ($latestCalculation->calculationCampaigns->where('deduction_idr', '>', 0) as $campRow)
                                @if ($campRow->campaign?->is_mandatory === false)
                                    <div class="py-3 flex items-center justify-between">
                                        <span class="text-[#52525B]">{{ $campRow->label_snapshot }}</span>
                                        <span class="font-bold tabular-nums text-[#18181B]">-@rupiah($campRow->deduction_idr)</span>
                                    </div>
                                @endif
                            @endforeach
                            <div class="py-3 flex items-center justify-between">
                                <span class="text-[#52525B]">Modal HPP Produk</span>
                                <span class="font-bold tabular-nums text-[#18181B]">-@rupiah($latestCalculation->hpp_snapshot_idr)</span>
                            </div>
                            <div class="py-3.5 flex items-center justify-between font-extrabold text-base">
                                <span>Uang Bersih Masuk Kantong</span>
                                <span class="tabular-nums">@rupiah($latestCalculation->net_payout_idr)</span>
                            </div>
                        </div>

                        @if ($latestCalculation->is_loss_alert)
                            <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-5 text-[#DC2626] flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-extrabold text-base">Alarm Boncos · Rugi Per Porsi</div>
                                    <div class="text-xs text-[#991B1B]">Uang masuk tidak menutup modal HPP</div>
                                </div>
                                <div class="text-2xl font-extrabold tabular-nums">
                                    -Rp {{ number_format(abs($latestCalculation->net_profit_idr), 0, ',', '.') }}
                                </div>
                            </div>
                        @else
                            <div class="rinciin-orange-card rounded-2xl p-5 text-white flex items-center justify-between gap-4">
                                <div>
                                    <div class="font-extrabold text-base">Untung Bersih Per Porsi</div>
                                    <div class="text-xs opacity-90">Setelah potongan & voucher terpilih</div>
                                </div>
                                <div class="text-2xl font-extrabold tabular-nums">+@rupiah($latestCalculation->net_profit_idr)</div>
                            </div>
                        @endif

                        <button type="button" @click="showFormOnMobile = true" class="lg:hidden w-full h-12 rounded-2xl border border-[#E4E4E7] font-bold text-sm text-[#18181B]">
                            Hitung Ulang / Ganti Pilihan
                        </button>
                    </div>
                @else
                    <div class="hidden lg:block bg-white rounded-3xl border border-[#E4E4E7] p-8">
                        <x-empty-state
                            title="Pilih produk & 1 platform di sebelah kiri"
                            description="Tekan Buatkan Harga Jual untuk melihat rekomendasi harga jual aplikasi, potongan platform, uang bersih masuk kantong, dan untung bersih dalam Rupiah." />
                    </div>
                @endif

                {{-- GAP-17: Riwayat Hitung Terakhir (Gratis dibaca kapan saja tanpa makan kuota) --}}
                @if ($recentCalculations->isNotEmpty())
                    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h3 class="font-bold text-sm text-[#18181B]">Riwayat Hitungan Terakhir</h3>
                            <span class="text-xs text-[#71717A]">Ketuk untuk buka ulang gratis</span>
                        </div>
                        <div class="divide-y divide-[#E4E4E7]">
                            @foreach ($recentCalculations as $hist)
                                <a href="{{ route('app.calculator.index', ['calc_id' => $hist->id]) }}"
                                   class="py-3 flex items-center justify-between gap-3 hover:bg-[#FAFAFA] px-2 rounded-xl transition">
                                    <div class="min-w-0">
                                        <div class="font-bold text-sm text-[#18181B] truncate">{{ $hist->product_name_snapshot }}</div>
                                        <div class="text-xs text-[#71717A]">{{ $hist->platform?->name }} · {{ $hist->created_at->translatedFormat('d M H:i') }}</div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="font-extrabold text-sm tabular-nums text-[#C2410C]">@rupiah($hist->recommended_price_idr)</div>
                                        <div class="text-[11px] font-semibold {{ $hist->is_loss_alert ? 'text-[#DC2626]' : 'text-[#52525B]' }}">
                                            {{ $hist->is_loss_alert ? 'Boncos' : 'Untung +Rp '.number_format($hist->net_profit_idr, 0, ',', '.') }}
                                        </div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
