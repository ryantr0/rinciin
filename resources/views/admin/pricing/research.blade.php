<x-layouts.admin title="Riset Promo Manual User" activeTab="promo-research" headerTitle="Riset Promo &amp; Voucher Manual Merchant" :backUrl="route('admin.pricing.index')">
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4">
                <div class="text-[11px] uppercase text-[#71717A]">Total Input Manual</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B] mt-1">{{ number_format($kpis['total_submissions']) }}</div>
            </div>
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4">
                <div class="text-[11px] uppercase text-[#71717A]">Jenis Promo Unik</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B] mt-1">{{ number_format($kpis['unique_promos']) }}</div>
            </div>
            <div class="bg-[#FFF7ED] rounded-2xl border border-[#FED7AA] p-4">
                <div class="text-[11px] uppercase text-[#C2410C]">Belum Ditinjau</div>
                <div class="text-2xl font-normal tabular-nums text-[#EA580C] mt-1">{{ number_format($kpis['new_count']) }}</div>
            </div>
            <div class="bg-[#F0FDF4] rounded-2xl border border-[#BBF7D0] p-4">
                <div class="text-[11px] uppercase text-[#15803D]">Sudah Dipromosikan</div>
                <div class="text-2xl font-normal tabular-nums text-[#16A34A] mt-1">{{ number_format($kpis['promoted_count']) }}</div>
            </div>
        </div>

        {{-- Filter Platform & Status --}}
        <form method="GET" action="{{ route('admin.pricing.research') }}" class="bg-white rounded-2xl border border-[#E4E4E7] p-4 flex flex-wrap items-end gap-3">
            <div class="min-w-[180px] flex-1">
                <label for="filter_platform" class="block text-xs text-[#52525B] mb-1">Filter Platform</label>
                <select id="filter_platform" name="platform_id" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="">Semua Platform</option>
                    @foreach ($platforms as $pl)
                        <option value="{{ $pl->id }}" @selected((int) $platformId === (int) $pl->id)>{{ $pl->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[180px] flex-1">
                <label for="filter_status" class="block text-xs text-[#52525B] mb-1">Filter Status Riset</label>
                <select id="filter_status" name="status" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                    <option value="">Semua Status</option>
                    <option value="new" @selected($statusFilter === 'new')>Baru (Belum Ditinjau)</option>
                    <option value="reviewed" @selected($statusFilter === 'reviewed')>Sudah Ditinjau</option>
                    <option value="promoted" @selected($statusFilter === 'promoted')>Dipromosikan ke Katalog</option>
                    <option value="ignored" @selected($statusFilter === 'ignored')>Diabaikan</option>
                </select>
            </div>
            <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer transition">
                Terapkan Filter
            </button>
            <a href="{{ route('admin.pricing.research') }}" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs text-[#52525B] inline-flex items-center">
                Reset
            </a>
        </form>

        {{-- Tren Promo Manual Terkelompok (Bahan Riset Utama) --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Tren Promo / Voucher Input Manual Merchant</h2>
                    <p class="text-xs text-[#71717A]">Dikelompokkan berdasarkan platform dan nama promo yang diketik merchant di Hitung Cepat. Data ini bersifat internal riset admin.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">{{ $trends->count() }} Grup Promo</span>
            </div>

            @if ($trends->isEmpty())
                <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-6 text-center text-xs text-[#71717A]">
                    Belum ada input promo manual dari merchant yang cocok dengan filter ini.
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($trends as $trend)
                        @php
                            $sample = $trend['sample'];
                            $statusBadge = match ($trend['review_status']) {
                                'promoted' => ['bg-[#F0FDF4] text-[#15803D] border-[#BBF7D0]', 'Dipromosikan'],
                                'reviewed' => ['bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7]', 'Ditinjau'],
                                'ignored' => ['bg-[#F4F4F5] text-[#71717A] border-[#E4E4E7]', 'Diabaikan'],
                                default => ['bg-[#FFF7ED] text-[#C2410C] border-[#FED7AA]', 'Baru'],
                            };
                        @endphp
                        <div class="rounded-2xl border border-[#E4E4E7] bg-[#FAFAFA] p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                            <div class="space-y-1 min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm text-[#18181B]">{{ $trend['promo_name'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[11px] text-[#52525B]">{{ $trend['platform_name'] }}</span>
                                    <span class="px-2 py-0.5 rounded-full border text-[10px] {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#71717A] tabular-nums">
                                    <span>Dipakai {{ $trend['total_submissions'] }}x</span>
                                    <span>·</span>
                                    <span>{{ $trend['unique_users'] }} Merchant ({{ $trend['unique_stores'] }} Toko)</span>
                                    <span>·</span>
                                    <span class="text-[#C2410C]">Rata-rata {{ $trend['avg_percent'] }}% (rentang {{ $trend['min_percent'] }}% - {{ $trend['max_percent'] }}%)</span>
                                </div>
                                @if ($trend['promoted_campaign'])
                                    <div class="text-[11px] text-[#15803D]">
                                        Sudah masuk katalog resmi sebagai: {{ $trend['promoted_campaign']->label }} ({{ $trend['promoted_campaign']->code }})
                                    </div>
                                @endif
                            </div>

                            @if ($sample && auth('admin')->user()?->isSuperadmin())
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    @if ($trend['review_status'] !== 'promoted')
                                        <form method="POST" action="{{ route('admin.pricing.research.promote', $sample) }}" class="inline-flex items-center gap-1.5">
                                            @csrf
                                            <input type="hidden" name="label" value="{{ $trend['promo_name'] }}">
                                            <input type="hidden" name="percent" value="{{ min(85, max(1, $trend['avg_percent'])) }}">
                                            <button type="submit" class="h-9 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer transition">
                                                Promosikan ke Katalog ({{ min(85, max(1, $trend['avg_percent'])) }}%)
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.pricing.research.status', $sample) }}">
                                            @csrf
                                            <input type="hidden" name="review_status" value="reviewed">
                                            <button type="submit" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs text-[#18181B] cursor-pointer">
                                                Tandai Ditinjau
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.pricing.research.status', $sample) }}">
                                            @csrf
                                            <input type="hidden" name="review_status" value="ignored">
                                            <button type="submit" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#DC2626] text-xs text-[#71717A] hover:text-[#DC2626] cursor-pointer">
                                                Abaikan
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.pricing.index') }}" class="h-9 px-3.5 rounded-xl bg-white border border-[#BBF7D0] text-[#15803D] text-xs inline-flex items-center">
                                            Lihat di Katalog ›
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Log Input Promo Terbaru --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Log Input Promo Manual Terbaru (60 Terakhir)</h2>

            @if ($recentSubmissions->isEmpty())
                <div class="text-xs text-[#71717A]">Belum ada data log.</div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#E4E4E7] text-[#71717A]">
                                <th class="py-2.5 pr-3 font-normal">Waktu</th>
                                <th class="py-2.5 px-3 font-normal">Merchant / Toko</th>
                                <th class="py-2.5 px-3 font-normal">Platform</th>
                                <th class="py-2.5 px-3 font-normal">Nama Promo</th>
                                <th class="py-2.5 px-3 font-normal text-right">Persen</th>
                                <th class="py-2.5 px-3 font-normal text-right">Potongan</th>
                                <th class="py-2.5 pl-3 font-normal text-right">Harga Aplikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E4E4E7]">
                            @foreach ($recentSubmissions as $sub)
                                <tr>
                                    <td class="py-2.5 pr-3 text-[#71717A] whitespace-nowrap tabular-nums">{{ $sub->created_at?->translatedFormat('d M H:i') }}</td>
                                    <td class="py-2.5 px-3 text-[#18181B]">
                                        <div>{{ $sub->user?->displayName() ?? '-' }}</div>
                                        <div class="text-[11px] text-[#71717A]">{{ $sub->businessProfile?->business_name_optional ?? '-' }}</div>
                                    </td>
                                    <td class="py-2.5 px-3 text-[#52525B] whitespace-nowrap">{{ $sub->platform?->name ?? '-' }}</td>
                                    <td class="py-2.5 px-3 text-[#18181B]">{{ $sub->promo_name }}</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-[#C2410C]">{{ $sub->promo_percent }}%</td>
                                    <td class="py-2.5 px-3 text-right tabular-nums text-[#52525B]">@rupiah($sub->computed_deduction_idr)</td>
                                    <td class="py-2.5 pl-3 text-right tabular-nums text-[#18181B]">@rupiah($sub->recommended_price_idr)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
</x-layouts.admin>
