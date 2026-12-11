@props([
    'rows' => collect(),
    'mode' => 'sales',
    'title' => 'Rincian Pendapatan per Platform',
])
@if ($rows->isNotEmpty())
    <div class="bg-white rounded-2xl border border-[#E4E4E7] p-3.5 sm:p-4 space-y-2.5 overflow-hidden">
        <div class="flex items-center justify-between gap-2">
            <div class="min-w-0">
                <h2 class="font-normal text-sm text-[#18181B]">{{ $title }}</h2>
                <p class="text-[11px] text-[#71717A] mt-0.5">
                    @if ($mode === 'cashflow')
                        Rekap pemasukan dari penjualan terhubung &amp; kas masuk per platform.
                    @else
                        Rekap omzet &amp; estimasi laba bersih per saluran penjualan.
                    @endif
                </p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-[#FAFAFA] text-[#52525B] border border-[#E4E4E7] tabular-nums whitespace-nowrap shrink-0">
                {{ $rows->count() }} platform
            </span>
        </div>

        <div class="space-y-2">
            @foreach ($rows as $row)
                <div class="rounded-xl border {{ $mode === 'cashflow' ? 'border-[#BBF7D0] bg-[#F0FDF4]' : 'border-[#E4E4E7] bg-[#FAFAFA]' }} px-3 py-2.5 flex items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5 min-w-0 flex-1">
                        <span class="rinciin-logo-plate w-8 h-8 rounded-lg bg-white border {{ $mode === 'cashflow' ? 'border-[#BBF7D0]' : 'border-[#E4E4E7]' }} flex items-center justify-center shrink-0">
                            <img src="{{ $row['logo'] }}" alt="{{ $row['name'] }}" class="w-5 h-5 object-contain">
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs sm:text-[13px] font-normal text-[#18181B] truncate">{{ $row['name'] }}</div>
                            @if ($mode === 'cashflow')
                                <div class="text-[11px] text-[#52525B] truncate tabular-nums">
                                    @php
                                        $parts = [];
                                        if ($row['sales_omzet_idr'] > 0) {
                                            $parts[] = 'Jual Rp '.number_format($row['sales_omzet_idr'], 0, ',', '.').' ('.$row['sales_orders_count'].' order)';
                                        }
                                        if ($row['cash_in_extra_idr'] > 0) {
                                            $parts[] = 'Kas Rp '.number_format($row['cash_in_extra_idr'], 0, ',', '.').' ('.$row['cash_in_count'].'x)';
                                        }
                                    @endphp
                                    {{ implode(' · ', $parts) }}
                                </div>
                            @else
                                <div class="text-[11px] text-[#52525B] truncate tabular-nums">
                                    {{ $row['sales_orders_count'] }} order · {{ number_format($row['sales_porsi_count'], 0, ',', '.') }} porsi
                                    @if ($row['refund_orders_count'] > 0)
                                        · {{ $row['refund_orders_count'] }} refund
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="text-right shrink-0">
                        @if ($mode === 'cashflow')
                            <div class="text-xs sm:text-sm font-normal text-[#15803D] tabular-nums whitespace-nowrap">
                                +Rp {{ number_format($row['total_income_idr'], 0, ',', '.') }}
                            </div>
                            <div class="text-[10px] text-[#52525B] tabular-nums mt-0.5 whitespace-nowrap">
                                @if ($row['sales_porsi_count'] > 0)
                                    {{ number_format($row['sales_porsi_count'], 0, ',', '.') }} porsi
                                @else
                                    {{ $row['cash_in_count'] }} entri kas
                                @endif
                            </div>
                        @else
                            <div class="text-xs sm:text-sm font-normal text-[#15803D] tabular-nums whitespace-nowrap">
                                +Rp {{ number_format($row['sales_omzet_idr'], 0, ',', '.') }}
                            </div>
                            <div class="text-[10px] text-[#C2410C] bg-white border border-[#FED7AA] px-1.5 py-0.5 rounded-md inline-block mt-0.5 tabular-nums whitespace-nowrap">
                                Laba +Rp {{ number_format($row['sales_profit_idr'], 0, ',', '.') }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif
