<x-layouts.admin title="Funnel Akuisisi & Konversi Customer" activeTab="acquisition" headerTitle="Funnel Akuisisi & Konversi per Channel" :backUrl="route('admin.merchants.index')">
    <div class="space-y-6">
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5">
                <div class="text-xs text-[#71717A]">Total Pendaftar</div>
                <div class="text-2xl font-normal tabular-nums mt-1 text-[#18181B]">{{ number_format($totalSignups) }}</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5">
                <div class="text-xs text-[#71717A]">Pernah Bayar Pro</div>
                <div class="text-2xl font-normal tabular-nums mt-1 text-[#18181B]">{{ number_format($totalBuyers) }}</div>
            </div>
            <div class="rinciin-orange-card rounded-3xl p-5 text-white">
                <div class="text-xs text-white/85">Tingkat Konversi Keseluruhan</div>
                <div class="text-2xl font-normal tabular-nums mt-1">{{ $conversionRate }}%</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5">
                <div class="text-xs text-[#71717A]">Total Omzet dari Pendaftar</div>
                <div class="text-2xl font-normal tabular-nums mt-1 text-[#18181B]">@rupiah($totalRevenue)</div>
            </div>
        </div>

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Performa per Sumber Kenal Rinciin</h2>
            <div class="space-y-3">
                @foreach (array_merge($channels, ['unrecorded' => $unrecorded]) as $code => $row)
                    @php $pctWidth = $maxBar > 0 ? round(($row['pendaftar'] / $maxBar) * 100) : 0; @endphp
                    <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="text-sm text-[#18181B]">{{ $row['label'] }}</span>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] text-[#71717A]">{{ $row['distribusi'] }}% share</span>
                            </div>
                            <div class="text-xs text-[#52525B] tabular-nums">
                                {{ $row['pendaftar'] }} daftar · {{ $row['pembayar'] }} bayar ({{ $row['konversi'] }}%) · <span class="text-[#C2410C]">@rupiah($row['revenue_idr'])</span>
                            </div>
                        </div>
                        <div class="h-2.5 rounded-full bg-white border border-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#EA580C]" style="width: {{ $row['pendaftar'] > 0 ? max(3, $pctWidth) : 0 }}%;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($otherDetails->isNotEmpty())
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                <h2 class="text-base font-normal text-[#18181B]">Isian Manual Sumber "Lainnya" Teratas</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($otherDetails as $item)
                        <span class="px-3 py-1.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#18181B]">
                            {{ $item->acquisition_source_other }} ({{ $item->total }})
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
