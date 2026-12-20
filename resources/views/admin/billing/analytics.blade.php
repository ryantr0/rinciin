<x-layouts.admin title="Analitik MRR, Churn & Pendapatan" activeTab="analytics" headerTitle="Analitik Keuangan SaaS (Paid Cash Only)" headerBadge="Non-Rekanan" :backUrl="route('admin.billing.index')">
    <div class="space-y-6">
        {{-- Top SaaS Metrics --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rinciin-orange-card rounded-3xl p-5 text-white space-y-1">
                <div class="text-[11px] uppercase opacity-85">MRR Terproyeksi ({{ $paidActiveUsers }} Pro Bayar)</div>
                <div class="text-2xl font-normal tabular-nums">@rupiah($mrrIdr)</div>
                <div class="text-xs opacity-90">ARR: @rupiah($arrIdr) / tahun</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#71717A]">Omzet Tunai Bulan Ini</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">@rupiah($thisMonthRevenue)</div>
                <div class="text-xs text-[#71717A]">Bulan lalu: @rupiah($lastMonthRevenue)</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#71717A]">Churn Rate (30 Hari)</div>
                <div class="text-2xl font-normal tabular-nums {{ $churnRatePct > 15 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">{{ $churnRatePct }}%</div>
                <div class="text-xs text-[#71717A]">{{ $expiredLast30 }} akun kedaluwarsa 30h</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#71717A]">Repeat Renewal Rate</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">{{ $repeatRatePct }}%</div>
                <div class="text-xs text-[#71717A]">{{ $renewedUsersCount }} merchant perpanjang &gt;= 2x</div>
            </div>
        </div>

        {{-- Partner Exclusion Notice & Total Lifetime Cash --}}
        <div class="bg-[#FFF7ED] rounded-3xl border border-[#FED7AA] p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div class="space-y-0.5 text-xs">
                <div class="text-[#C2410C]">Akuntansi Ketat Pendapatan Bersih</div>
                <div class="text-[#52525B]">
                    Total uang masuk seumur hidup: <span class="text-[#18181B] tabular-nums">@rupiah($totalLifetimeRevenue)</span>
                    · Diskon voucher diberikan: <span class="tabular-nums">@rupiah($totalDiscountGiven)</span>
                    · Akun Mitra/Rekanan aktif ({{ $partnerActiveUsers }}) dikecualikan dari MRR.
                </div>
            </div>
            <a href="{{ route('admin.billing.analytics.export') }}" class="h-9 px-4 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center shrink-0">
                Download Laporan CSV
            </a>
        </div>

        {{-- 12-Month Trend Bar Chart --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-normal text-[#18181B]">Tren Pendapatan 12 Bulan Terakhir</h2>
                <span class="text-xs text-[#71717A]">Harga dasar aktif: @rupiah($priceIdr)/bulan</span>
            </div>

            <div class="space-y-2.5">
                @foreach ($monthlyTrend as $m)
                    @php $barPct = $maxMonthlyRev > 0 ? round(($m['revenue_idr'] / $maxMonthlyRev) * 100) : 0; @endphp
                    <div class="grid grid-cols-12 items-center gap-3 text-xs">
                        <div class="col-span-2 sm:col-span-1 text-[#71717A]">{{ $m['label'] }}</div>
                        <div class="col-span-6 sm:col-span-8 h-3 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#EA580C]" style="width: {{ max($m['revenue_idr'] > 0 ? 3 : 0, $barPct) }}%;"></div>
                        </div>
                        <div class="col-span-4 sm:col-span-3 text-right tabular-nums text-[#18181B]">
                            @rupiah($m['revenue_idr']) <span class="text-[10px] text-[#71717A]">({{ $m['count'] }})</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Channel Breakdown & Top Promo Codes --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                <h3 class="text-base font-normal text-[#18181B]">Metode Pembayaran Terlaris</h3>
                <div class="space-y-2">
                    @forelse ($channelBreakdown as $ch)
                        <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3 text-xs">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <x-billing.channel-badge :code="$ch->payment_method ?: 'qris'" />
                                <div class="min-w-0">
                                    <div class="text-[#18181B] truncate">{{ \App\Services\Billing\Mayar\MayarPaymentChannels::labelFor($ch->payment_method ?: 'qris') }}</div>
                                    <div class="text-[10px] text-[#71717A]">{{ strtoupper($ch->gateway_provider) }}</div>
                                </div>
                            </div>
                            <span class="tabular-nums text-[#18181B] shrink-0">{{ $ch->tx_count }} tx · @rupiah($ch->total_idr)</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Belum ada transaksi lunas.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                <h3 class="text-base font-normal text-[#18181B]">Performa Kode Promo</h3>
                <div class="space-y-2">
                    @forelse ($topPromos as $tp)
                        <div class="p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between text-xs">
                            <div>
                                <span class="font-mono text-[#18181B]">{{ $tp->code }}</span>
                                <span class="text-[#71717A]">· {{ $tp->label }}</span>
                            </div>
                            <span class="tabular-nums text-[#18181B]">{{ $tp->paid_uses_count }} lunas · @rupiah($tp->paid_revenue_idr ?? 0)</span>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Belum ada pemakaian kode promo.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
