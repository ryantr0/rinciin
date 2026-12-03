<x-layouts.admin title="Ringkasan Platform Rinciin" activeTab="dashboard">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Ringkasan Platform Rinciin</h1>
        <div class="flex items-center gap-2">
            <span class="hidden sm:inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-white border border-[#E4E4E7]">{{ $totalOutlets }} Profil Usaha</span>
            <span class="hidden sm:inline-flex px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Login Langsung WA: Aktif</span>
            <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs sm:text-sm font-bold inline-flex items-center">
                Cek Antrean QRIS ({{ $pendingQrisCount }})
            </a>
        </div>
    </div>

    @if ($pendingQrisCount > 0 || $boncosProductsCount > 0)
        <div class="rounded-2xl bg-[#FEF2F2] border border-[#FECACA] p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs sm:text-sm font-semibold text-[#DC2626]">
                Perlu Tindakan: {{ $pendingQrisCount }} tagihan QRIS butuh verifikasi dan {{ $boncosProductsCount }} menu merchant terdeteksi Alarm Boncos.
            </div>
            <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="shrink-0 h-9 px-4 rounded-xl bg-[#DC2626] text-white text-xs font-bold inline-flex items-center justify-center">
                Buka Antrean ->
            </a>
        </div>
    @endif

    {{-- 4 Hero Metric Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="rinciin-orange-card rounded-2xl p-5 text-white">
            <div class="text-[11px] font-bold uppercase opacity-85">Pendapatan QRIS (Bulan Ini)</div>
            <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">@rupiah($monthRevenue)</div>
            <div class="text-xs opacity-90 mt-1">{{ $paidCountMonth }} langganan Pro lunas</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E4E4E7] p-5">
            <div class="text-[11px] font-bold uppercase text-[#71717A]">Akun WA & Outlet</div>
            <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">{{ $totalMerchants }} · {{ $totalOutlets }} Usaha</div>
            <div class="text-xs text-[#71717A] mt-1">{{ $proUsersCount }} Pro · {{ $freeUsersCount }} Gratis 2x</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E4E4E7] p-5">
            <div class="text-[11px] font-bold uppercase text-[#71717A]">Hitung Cepat Hari Ini</div>
            <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">{{ $todayCalcCount }} Hitung</div>
            <div class="text-xs text-[#71717A] mt-1">Simulasi 4 platform delivery</div>
        </div>
        <div class="bg-white rounded-2xl border border-[#E4E4E7] p-5">
            <div class="text-[11px] font-bold uppercase text-[#71717A]">Login Langsung &amp; Arus Kas</div>
            <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">{{ $todayCashEntries }} Entri Kas</div>
            <div class="text-xs text-[#71717A] mt-1">Login tanpa OTP · {{ $totalMerchants }} akun WA</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Monitor 4 Menu Utama --}}
        <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-base text-[#18181B]">Monitor 4 Menu Utama User (Hari Ini)</h2>
                <a href="{{ route('admin.pricing.index') }}" class="px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs font-bold text-[#C2410C]">Mesin Tarif ></a>
            </div>
            <div class="space-y-2.5 text-sm">
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                    <div>
                        <div class="font-bold">1. Hitung Cepat 4 Platform</div>
                        <div class="text-xs text-[#71717A]">{{ $todayCalcCount }} simulasi hari ini</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Aktif</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                    <div>
                        <div class="font-bold">2. Produk & Rincian HPP (Pro)</div>
                        <div class="text-xs text-[#71717A]">{{ $totalProducts }} produk · bahan + kemasan</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">{{ $boncosProductsCount }} Alarm Boncos</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                    <div>
                        <div class="font-bold">3. Penjualan & Daftar Refund</div>
                        <div class="text-xs text-[#71717A]">{{ $todayPortions }} porsi tercatat hari ini</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">{{ $todayRefunds }} refund</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between">
                    <div>
                        <div class="font-bold">4. Arus Kas per Qty & Satuan</div>
                        <div class="text-xs text-[#71717A]">{{ $todayCashEntries }} entri buku kas hari ini</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">13 Satuan Pokok</span>
                </div>
            </div>
        </div>

        {{-- Antrean Kerja & Langganan Berakhir --}}
        <div class="lg:col-span-6 bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-extrabold text-base text-[#18181B]">Antrean Kerja & Langganan Berakhir</h2>
                <a href="{{ route('admin.merchants.index') }}" class="px-3 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs font-semibold text-[#52525B]">Lihat Merchant ></a>
            </div>

            <div class="space-y-2.5">
                @forelse ($pendingQrisQueue as $qris)
                    <div class="p-3.5 rounded-2xl bg-[#FEF2F2] border border-[#FECACA] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-xs sm:text-sm text-[#DC2626]">QRIS Pending {{ $qris->invoice_code }}</div>
                            <div class="text-xs text-[#991B1B] truncate">{{ $qris->user?->displayName() }} · @rupiah($qris->amount_idr)</div>
                        </div>
                        <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="shrink-0 h-9 px-3.5 rounded-xl bg-[#EA580C] text-white text-xs font-bold inline-flex items-center">Konfirmasi</a>
                    </div>
                @empty
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A]">Tidak ada antrean QRIS pending saat ini.</div>
                @endforelse

                @foreach ($expiringSoonUsers as $expUser)
                    <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-xs sm:text-sm text-[#18181B]">Langganan Habis {{ $expUser->pro_expires_at?->diffForHumans() }}</div>
                            <div class="text-xs text-[#71717A] truncate">{{ $expUser->displayName() }} ({{ $expUser->formattedWhatsapp() }})</div>
                        </div>
                        <form method="POST" action="{{ route('admin.reminder.wa', $expUser) }}">
                            @csrf
                            <button type="submit" class="shrink-0 h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold text-[#18181B] cursor-pointer">Kirim Info WA</button>
                        </form>
                    </div>
                @endforeach

                <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                    <div>
                        <div class="font-bold text-xs sm:text-sm">Audit Biaya 4 Platform</div>
                        <div class="text-xs text-[#71717A]">Cek kesesuaian potongan wajib & statement settlement</div>
                    </div>
                    <a href="{{ route('admin.pricing.index') }}" class="h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs font-bold text-[#52525B] inline-flex items-center">Periksa</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Transactions --}}
    <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-extrabold text-base text-[#18181B]">Transaksi QRIS Terbaru</h2>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ $paidCountMonth }} Lunas · {{ $pendingQrisCount }} Pending</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-[#E4E4E7] text-[11px] uppercase text-[#71717A]">
                        <th class="py-2.5 pr-4">ID Order</th>
                        <th class="py-2.5 pr-4">Usaha / Outlet</th>
                        <th class="py-2.5 pr-4">WhatsApp</th>
                        <th class="py-2.5 pr-4">Nominal</th>
                        <th class="py-2.5 pr-4">Status</th>
                        <th class="py-2.5">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4E4E7]">
                    @forelse ($recentTransactions as $tx)
                        <tr>
                            <td class="py-3 pr-4 font-bold">{{ $tx->invoice_code }}</td>
                            <td class="py-3 pr-4 font-semibold">{{ $tx->user?->displayName() }}</td>
                            <td class="py-3 pr-4 text-[#52525B]">{{ $tx->user?->formattedWhatsapp() }}</td>
                            <td class="py-3 pr-4 font-bold tabular-nums">@rupiah($tx->amount_idr) QRIS</td>
                            <td class="py-3 pr-4">
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $tx->status->value === 'paid' ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : ($tx->status->value === 'pending' ? 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' : 'bg-[#F4F4F5] text-[#71717A]') }}">
                                    {{ strtoupper($tx->status->value) }}
                                </span>
                            </td>
                            <td class="py-3 text-[#71717A]">{{ $tx->created_at->translatedFormat('d M · H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-[#71717A]">Belum ada transaksi QRIS.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.admin>
