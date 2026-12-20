<x-layouts.admin title="Dashboard Operasional Admin" activeTab="dashboard" headerTitle="Ringkasan Eksekutif & Customer Intelligence" headerBadge="{{ strtoupper($activeGateway) }}">
    <div class="space-y-6">
        {{-- Top Hero & Executive KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rinciin-orange-card rounded-3xl p-5 text-white space-y-2">
                <div class="flex items-center justify-between text-[11px] uppercase tracking-wide text-white/85">
                    <span>Pendapatan Bulan Ini</span>
                    <span>{{ $paidCountMonth }} Tx</span>
                </div>
                <div class="text-2xl sm:text-3xl font-normal tabular-nums">@rupiah($monthRevenue)</div>
                <div class="text-xs text-white/90">
                    MRR Terproyeksi: @rupiah($estimatedMrr)
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2">
                <div class="flex items-center justify-between text-[11px] uppercase tracking-wide text-[#71717A]">
                    <span>Total Akun &amp; Outlet</span>
                    <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] whitespace-nowrap shrink-0">+{{ $todayNewUsersCount }} Hari Ini</span>
                </div>
                <div class="text-2xl sm:text-3xl font-normal tabular-nums text-[#18181B]">
                    {{ number_format($totalMerchants) }} <span class="text-sm text-[#71717A]">akun · {{ number_format($totalOutlets) }} toko</span>
                </div>
                <div class="text-xs text-[#71717A]">
                    Pro {{ $proUsersCount }} · Rekanan {{ $partnerUsersCount }} · Gratis {{ $freeUsersCount }}
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-2">
                <div class="flex items-center justify-between text-[11px] uppercase tracking-wide text-[#71717A]">
                    <span>Aktif &amp; Retensi 7 Hari</span>
                    <span class="text-[#15803D]">Sehat</span>
                </div>
                <div class="text-2xl sm:text-3xl font-normal tabular-nums text-[#18181B]">{{ number_format($active7dCount) }}</div>
                <div class="text-xs text-[#71717A]">
                    Prospek Mentok Kuota Gratis: <a href="{{ route('admin.merchants.index', ['filter' => 'quota_full']) }}" class="text-[#EA580C] hover:underline">{{ $exhaustedFreeCount }} akun</a>
                </div>
            </div>

            <div class="rounded-3xl border p-5 space-y-2 {{ $actionCenterCount > 0 ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-white border-[#E4E4E7]' }}">
                <div class="flex items-center justify-between text-[11px] uppercase tracking-wide {{ $actionCenterCount > 0 ? 'text-[#DC2626]' : 'text-[#71717A]' }}">
                    <span>Pusat Tindakan</span>
                    <span>{{ $pendingQrisCount }} Pending</span>
                </div>
                <div class="text-2xl sm:text-3xl font-normal tabular-nums {{ $actionCenterCount > 0 ? 'text-[#DC2626]' : 'text-[#18181B]' }}">{{ $actionCenterCount }}</div>
                <div class="text-xs">
                    <a href="{{ route('admin.action-center') }}" class="{{ $actionCenterCount > 0 ? 'text-[#DC2626]' : 'text-[#EA580C]' }} hover:underline">
                        Buka Antrean Kerja ›
                    </a>
                </div>
            </div>
        </div>

        {{-- Live Daily Pulse (4 Pillars Activity) --}}
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-1">
                <div class="text-[11px] text-[#71717A]">Hitung Harga Hari Ini</div>
                <div class="text-xl font-normal tabular-nums text-[#18181B]">{{ number_format($todayCalcCount) }}</div>
            </div>
            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-1">
                <div class="text-[11px] text-[#71717A]">Porsi Penjualan Hari Ini</div>
                <div class="text-xl font-normal tabular-nums text-[#18181B]">{{ number_format($todayPortions) }}</div>
            </div>
            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-1">
                <div class="text-[11px] text-[#71717A]">Transaksi Kas / Refund</div>
                <div class="text-xl font-normal tabular-nums text-[#18181B]">{{ $todayCashEntries }} / {{ $todayRefunds }}</div>
            </div>
            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-1">
                <div class="text-[11px] text-[#71717A]">Menu Boncos Terdeteksi</div>
                <div class="text-xl font-normal tabular-nums {{ $boncosProductsCount > 0 ? 'text-[#DC2626]' : 'text-[#15803D]' }}">
                    <a href="{{ route('admin.customers.boncos') }}" class="hover:underline">{{ number_format($boncosProductsCount) }} menu</a>
                </div>
            </div>
            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-1 col-span-2 lg:col-span-1">
                <div class="text-[11px] text-[#71717A]">OTP WA Hari Ini</div>
                <div class="text-xl font-normal tabular-nums text-[#18181B]">
                    {{ $todayOtpCount }}
                    @if ($todayOtpFailed > 0)
                        <span class="text-xs text-[#DC2626]">({{ $todayOtpFailed }} gagal)</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Main Operational Columns --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Column: Pending Payments & Expiring Winback --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-normal text-[#18181B]">Antrean Verifikasi Tagihan ({{ $pendingQrisCount }})</h2>
                            <p class="text-xs text-[#71717A]">Invoice pending yang menunggu pembayaran atau rekonsiliasi Mayar.</p>
                        </div>
                        <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="text-xs text-[#EA580C] hover:underline shrink-0">Semua ›</a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($pendingQrisQueue as $sub)
                            <div class="p-3.5 rounded-2xl border {{ $sub->user_claimed_paid_at ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0 space-y-0.5">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-sm text-[#18181B]">{{ $sub->invoice_code }}</span>
                                        <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] text-[#52525B]">{{ strtoupper($sub->gateway_provider) }} · {{ $sub->channelLabel() }}</span>
                                        @if ($sub->user_claimed_paid_at)
                                            <span class="px-2 py-0.5 rounded-full bg-[#DC2626] text-white text-[10px]">User Klaim Bayar</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-[#71717A]">
                                        {{ $sub->user?->displayName() ?? '-' }} ({{ $sub->user?->formattedWhatsapp() ?? '-' }}) · @rupiah($sub->amount_idr)
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.billing.show', $sub) }}" class="h-8 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs text-[#52525B] inline-flex items-center">Detail</a>
                                    @if (auth('admin')->user()?->isSuperadmin())
                                        <a href="{{ route('admin.billing.approve.form', $sub) }}" class="h-8 px-3 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center">Konfirmasi</a>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A]">
                                Tidak ada antrean tagihan pending saat ini.
                            </div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-normal text-[#18181B]">Pro Segera Berakhir (&lt;= 3 Hari)</h2>
                            <p class="text-xs text-[#71717A]">Kirim pengingat perpanjangan WhatsApp agar retensi tetap terjaga.</p>
                        </div>
                        <a href="{{ route('admin.merchants.index', ['filter' => 'expiring']) }}" class="text-xs text-[#EA580C] hover:underline shrink-0">Filter Segmen ›</a>
                    </div>

                    <div class="space-y-2.5">
                        @forelse ($expiringSoonUsers as $expUser)
                            <div class="p-3.5 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex flex-wrap items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.merchants.show', $expUser) }}" class="text-sm text-[#18181B] hover:text-[#EA580C] truncate block">
                                        {{ $expUser->displayName() }}
                                    </a>
                                    <div class="text-xs text-[#C2410C]">
                                        {{ $expUser->formattedWhatsapp() }} · Berakhir {{ $expUser->pro_expires_at?->diffForHumans() }}
                                    </div>
                                </div>
                                <form method="POST" action="{{ route('admin.reminder.wa', $expUser) }}">
                                    @csrf
                                    <button type="submit" class="h-8 px-3 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                                        Kirim WA Pengingat
                                    </button>
                                </form>
                            </div>
                        @empty
                            <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs text-[#71717A]">
                                Belum ada pelanggan Pro yang masa aktifnya tersisa 3 hari atau kurang.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- Right Column: Recent Merchants & Recent Transactions --}}
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-normal text-[#18181B]">Pendaftar Terbaru</h2>
                        <a href="{{ route('admin.merchants.index') }}" class="text-xs text-[#EA580C] hover:underline">Direktori Customer ›</a>
                    </div>
                    <div class="space-y-2">
                        @forelse ($recentUsers as $ru)
                            <a href="{{ route('admin.merchants.show', $ru) }}" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#FED7AA] transition">
                                <div class="min-w-0">
                                    <div class="text-sm text-[#18181B] truncate">{{ $ru->displayName() }}</div>
                                    <div class="text-[11px] text-[#71717A] truncate">{{ $ru->formattedWhatsapp() }} · {{ $ru->businessProfiles->count() }} toko</div>
                                </div>
                                <span class="px-2 py-0.5 rounded-full text-[10px] shrink-0 {{ $ru->isProActive() ? 'bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C]' : 'bg-white border border-[#E4E4E7] text-[#52525B]' }}">
                                    {{ strtoupper($ru->plan_status->value) }}
                                </span>
                            </a>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada akun merchant terdaftar.</div>
                        @endforelse
                    </div>
                </div>

                <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-normal text-[#18181B]">Transaksi Terbaru</h2>
                        <a href="{{ route('admin.billing.analytics') }}" class="text-xs text-[#EA580C] hover:underline">Analitik MRR ›</a>
                    </div>
                    <div class="space-y-2">
                        @forelse ($recentTransactions as $tx)
                            <a href="{{ route('admin.billing.show', $tx) }}" class="flex items-center justify-between gap-3 p-3 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#FED7AA] transition">
                                <div class="min-w-0">
                                    <div class="text-xs text-[#18181B] truncate">{{ $tx->invoice_code }} · {{ $tx->user?->displayName() ?? '-' }}</div>
                                    <div class="text-[11px] text-[#71717A]">{{ $tx->created_at?->diffForHumans() }}</div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="text-xs text-[#18181B] tabular-nums">@rupiah($tx->amount_idr)</div>
                                    <div class="text-[10px] {{ $tx->status->value === 'paid' ? 'text-[#15803D]' : 'text-[#C2410C]' }}">{{ strtoupper($tx->status->value) }}</div>
                                </div>
                            </a>
                        @empty
                            <div class="text-xs text-[#71717A]">Belum ada riwayat transaksi.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
