<x-layouts.admin title="Funnel Akuisisi & Grafik Ads" activeTab="acquisition" headerTitle="Funnel Akuisisi, Jumlah Klik & Grafik Daftar" headerBadge="{{ $startDate }} s/d {{ $endDate }}">
    <div class="space-y-5">
        {{-- Filter Periode, Channel & Link --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap gap-1.5 text-xs">
                    @foreach ([
                        '7d' => '7 Hari',
                        '14d' => '14 Hari',
                        '30d' => '30 Hari',
                        'bulan_ini' => 'Bulan Ini',
                    ] as $rKey => $rLabel)
                        <a href="{{ route('admin.customers.acquisition', array_filter(['range' => $rKey, 'link_id' => $selectedLinkId ?: null, 'channel' => $selectedChannel !== 'semua' ? $selectedChannel : null])) }}"
                           class="px-3 py-1.5 rounded-full border transition {{ $preset === $rKey ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#FED7AA]' }}">
                            {{ $rLabel }}
                        </a>
                    @endforeach
                </div>

                <a href="{{ route('admin.customers.links.index') }}"
                   class="h-9 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] hover:border-[#EA580C] text-[#C2410C] text-xs inline-flex items-center gap-1.5 shrink-0">
                    <span>Kelola &amp; Buat Link Tracking Ads</span>
                    <span>›</span>
                </a>
            </div>

            <form method="GET" action="{{ route('admin.customers.acquisition') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <input type="hidden" name="range" value="custom">
                <div class="sm:col-span-2 space-y-1">
                    <label for="acq_start" class="block text-xs text-[#52525B]">Dari Tanggal</label>
                    <input id="acq_start" type="date" name="start_date" value="{{ $startDate }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                </div>
                <div class="sm:col-span-2 space-y-1">
                    <label for="acq_end" class="block text-xs text-[#52525B]">Sampai Tanggal</label>
                    <input id="acq_end" type="date" name="end_date" value="{{ $endDate }}" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                </div>
                <div class="sm:col-span-3 space-y-1">
                    <label for="acq_channel" class="block text-xs text-[#52525B]">Channel Ads</label>
                    <select id="acq_channel" name="channel" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="semua" {{ $selectedChannel === 'semua' ? 'selected' : '' }}>Semua Channel</option>
                        @foreach ($channelOptions as $chKey => $chLabel)
                            <option value="{{ $chKey }}" {{ $selectedChannel === $chKey ? 'selected' : '' }}>{{ $chLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3 space-y-1">
                    <label for="acq_link" class="block text-xs text-[#52525B]">Link Spesifik</label>
                    <select id="acq_link" name="link_id" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="0">Semua Link &amp; Organik</option>
                        @foreach ($allLinks as $lnk)
                            <option value="{{ $lnk->id }}" {{ $selectedLinkId === (int) $lnk->id ? 'selected' : '' }}>{{ $lnk->name }} (/go/{{ $lnk->slug }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                        Terapkan
                    </button>
                </div>
            </form>
        </div>

        {{-- 4 KPI Utama Klik & Daftar --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="rinciin-orange-card rounded-3xl p-5 text-white space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-white/85">Total Klik Link</div>
                <div class="text-2xl sm:text-3xl tabular-nums">{{ number_format($adsKpis['total_clicks']) }}</div>
                <div class="text-[11px] text-white/90">Klik unik harian: {{ number_format($adsKpis['unique_clicks']) }}</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Jumlah Daftar</div>
                <div class="text-2xl sm:text-3xl tabular-nums text-[#15803D]">{{ number_format($adsKpis['total_signups']) }}</div>
                <div class="text-[11px] text-[#71717A]">Klik ke Daftar: {{ number_format($adsKpis['click_to_signup'], 1) }}%</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Pembayar Pro</div>
                <div class="text-2xl sm:text-3xl tabular-nums text-[#C2410C]">{{ number_format($adsKpis['paid_buyers']) }}</div>
                <div class="text-[11px] text-[#71717A]">Daftar ke Pro: {{ number_format($adsKpis['signup_to_paid'], 1) }}%</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase tracking-wide text-[#71717A]">Omzet &amp; Budget Ads</div>
                <div class="text-2xl tabular-nums text-[#18181B]">@rupiah($adsKpis['revenue_idr'])</div>
                <div class="text-[11px] text-[#71717A]">
                    Budget @rupiah($adsKpis['budget_idr'])
                    @if ($adsKpis['cpr_idr'] !== null)
                        · CPR @rupiah($adsKpis['cpr_idr'])
                    @endif
                </div>
            </div>
        </div>

        {{-- Grafik Time-Series Chart.js: Jumlah Klik vs Jumlah Daftar --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Grafik Harian Jumlah Klik vs Jumlah Daftar</h2>
                    <p class="text-xs text-[#71717A]">Pantau lonjakan klik iklan dan pendaftaran merchant per hari (non-bot).</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs text-[#52525B]">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>Jumlah Klik</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#71717A]"></span>Klik Unik</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#15803D]"></span>Jumlah Daftar</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-[#0284C7]"></span>Bayar Pro</span>
                </div>
            </div>

            <div class="relative w-full h-[280px] sm:h-[320px]">
                <canvas data-rinciin-ads-chart
                        data-chart-payload="{{ json_encode($chartPayload) }}"></canvas>
            </div>
        </div>

        {{-- Tabel Performa per Link Tracking --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Performa per Link Tracking Ads</h2>
                    <p class="text-xs text-[#71717A]">Data otomatis berdasarkan klik link /go/... atau parameter UTM pada periode dipilih.</p>
                </div>
                @if ($directUtmClicks > 0 || $directUtmSignups > 0)
                    <span class="px-3 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#52525B]">
                        UTM Langsung: {{ number_format($directUtmClicks) }} klik · {{ number_format($directUtmSignups) }} daftar
                    </span>
                @endif
            </div>

            @if ($linkRows->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[700px] text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[#E4E4E7] text-[11px] uppercase text-[#71717A]">
                                <th class="py-2.5 pr-3 font-normal">Link &amp; Channel</th>
                                <th class="py-2.5 px-2 text-right font-normal">Klik</th>
                                <th class="py-2.5 px-2 text-right font-normal">Unik</th>
                                <th class="py-2.5 px-2 text-right font-normal">Daftar</th>
                                <th class="py-2.5 px-2 text-right font-normal">CVR</th>
                                <th class="py-2.5 px-2 text-right font-normal">Pro</th>
                                <th class="py-2.5 px-2 text-right font-normal">Omzet</th>
                                <th class="py-2.5 px-2 text-right font-normal">Budget / CPR</th>
                                <th class="py-2.5 pl-2 pr-2 text-right font-normal whitespace-nowrap">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E4E4E7]">
                            @foreach ($linkRows as $lr)
                                @php $lnk = $lr['link']; @endphp
                                <tr class="hover:bg-[#FAFAFA]">
                                    <td class="py-3 pr-3 min-w-[180px]">
                                        <div class="text-sm text-[#18181B]">{{ $lnk->name }}</div>
                                        <div class="text-[11px] text-[#71717A] flex flex-wrap items-center gap-1.5 mt-0.5">
                                            <span>{{ $lnk->channelLabel() }}</span>
                                            <span class="font-mono">/go/{{ $lnk->slug }}</span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#18181B]">{{ number_format($lr['clicks']) }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#52525B]">{{ number_format($lr['unique_clicks']) }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#15803D]">{{ number_format($lr['signups']) }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#52525B]">{{ number_format($lr['click_to_signup'], 1) }}%</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#C2410C]">{{ number_format($lr['paid_users']) }}</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#18181B]">@rupiah($lr['revenue_idr'])</td>
                                    <td class="py-3 px-2 text-right tabular-nums text-[#52525B]">
                                        <div>@rupiah($lr['budget_idr'])</div>
                                        @if ($lr['cpr_idr'] !== null)
                                            <div class="text-[10px] text-[#71717A]">CPR @rupiah($lr['cpr_idr'])</div>
                                        @endif
                                    </td>
                                    <td class="py-3 pl-2 pr-2 text-right whitespace-nowrap">
                                        <button type="button"
                                                onclick="window.copyRinciinLink && window.copyRinciinLink(@js($lnk->shortUrl()), this)"
                                                class="px-2.5 py-1 rounded-lg bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] text-[11px] cursor-pointer">
                                            Salin
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A] flex flex-wrap items-center justify-between gap-2">
                    <span>Belum ada link tracking iklan dibuat. Buat link /go/... agar setiap klik iklan dan pendaftar otomatis terekam.</span>
                    <a href="{{ route('admin.customers.links.index') }}" class="text-[#EA580C] hover:underline">Buat Link Sekarang ›</a>
                </div>
            @endif
        </div>

        {{-- Perbandingan Jawaban Manual Dropdown "Dari mana Anda mengenal Rinciin?" --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Perbandingan Jawaban Manual Pendaftar (Periode Dipilih)</h2>
                    <p class="text-xs text-[#71717A]">Berasal dari pilihan "Dari mana Anda mengenal Rinciin?" saat daftar di /masuk (rekanan &amp; Rp 0 dikecualikan).</p>
                </div>
                <div class="text-xs text-[#52525B] tabular-nums">
                    {{ number_format($totalSignups) }} daftar · {{ number_format($totalBuyers) }} bayar ({{ number_format($conversionRate, 1) }}%) · @rupiah($totalRevenue)
                </div>
            </div>

            <div class="space-y-3">
                @foreach ($channels as $code => $row)
                    @php $pct = $maxBar > 0 ? round(($row['pendaftar'] / $maxBar) * 100) : 0; @endphp
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <a href="{{ route('admin.merchants.index', ['source' => $code]) }}" class="text-sm text-[#18181B] hover:text-[#EA580C]">
                                {{ $row['label'] }}
                            </a>
                            <div class="flex flex-wrap items-center gap-3 tabular-nums text-[#52525B]">
                                <span>{{ number_format($row['pendaftar']) }} daftar ({{ $row['distribusi'] }}%)</span>
                                <span class="text-[#15803D]">{{ number_format($row['pembayar']) }} bayar ({{ $row['konversi'] }}%)</span>
                                <span class="text-[#18181B]">@rupiah($row['revenue_idr'])</span>
                            </div>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#EA580C]" style="width: {{ max($row['pendaftar'] > 0 ? 3 : 0, $pct) }}%;"></div>
                        </div>
                    </div>
                @endforeach

                @if ($unrecorded['pendaftar'] > 0)
                    @php $pctUn = $maxBar > 0 ? round(($unrecorded['pendaftar'] / $maxBar) * 100) : 0; @endphp
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-dashed border-[#D4D4D8] space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                            <a href="{{ route('admin.merchants.index', ['source' => 'none']) }}" class="text-sm text-[#71717A] hover:text-[#EA580C]">
                                {{ $unrecorded['label'] }}
                            </a>
                            <div class="flex flex-wrap items-center gap-3 tabular-nums text-[#71717A]">
                                <span>{{ number_format($unrecorded['pendaftar']) }} daftar ({{ $unrecorded['distribusi'] }}%)</span>
                                <span>{{ number_format($unrecorded['pembayar']) }} bayar ({{ $unrecorded['konversi'] }}%)</span>
                                <span>@rupiah($unrecorded['revenue_idr'])</span>
                            </div>
                        </div>
                        <div class="w-full h-2.5 rounded-full bg-[#E4E4E7] overflow-hidden">
                            <div class="h-full rounded-full bg-[#A1A1AA]" style="width: {{ max(3, $pctUn) }}%;"></div>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        @if ($otherDetails->isNotEmpty())
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
                <h2 class="text-base font-normal text-[#18181B]">Rincian Jawaban "Lainnya"</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($otherDetails as $od)
                        <span class="px-3 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#52525B]">
                            {{ $od->acquisition_source_other }} ({{ $od->total }})
                        </span>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.admin>
