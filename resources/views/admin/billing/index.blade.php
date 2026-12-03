<x-layouts.admin title="Keuangan, Paket & Tagihan QRIS" activeTab="billing">
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Keuangan, Paket & Tagihan QRIS</h1>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white border border-[#E4E4E7]">{{ $proActiveCount }} Pelanggan Pro</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ $pendingCount }} QRIS Pending</span>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="rinciin-orange-card rounded-2xl p-5 text-white">
                <div class="text-[11px] font-bold uppercase opacity-85">Pendapatan QRIS Bersih (Bulan Ini)</div>
                <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">@rupiah($monthRevenue)</div>
                <div class="text-xs opacity-90 mt-1">{{ $paidCount }} transaksi lunas</div>
            </div>
            <div class="bg-[#FEF2F2] rounded-2xl border border-[#FECACA] p-5">
                <div class="text-[11px] font-bold uppercase text-[#DC2626]">Tagihan Pending Rekonsiliasi</div>
                <div class="text-2xl sm:text-3xl font-extrabold text-[#DC2626] tabular-nums mt-1">{{ $pendingCount }} Tagihan · @rupiah($pendingTotalIdr)</div>
                <div class="text-xs text-[#991B1B] mt-1">Cek mutasi bila user klik Saya Sudah Bayar</div>
            </div>
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-5">
                <div class="text-[11px] font-bold uppercase text-[#71717A]">Konfigurasi Paywall Aktif</div>
                <div class="text-2xl sm:text-3xl font-extrabold tabular-nums mt-1">@rupiah($priceIdr) / bulan</div>
                <div class="text-xs text-[#71717A] mt-1">Paywall muncul pada klik ke-{{ $freeQuota + 1 }}</div>
            </div>
        </div>

        {{-- Pengaturan Paket & Gateway --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 flex flex-wrap items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-6 text-sm">
                <div>
                    <div class="text-xs text-[#71717A]">Harga Paket Bulanan</div>
                    <div class="font-extrabold text-base">@rupiah($priceIdr)</div>
                </div>
                <div>
                    <div class="text-xs text-[#71717A]">Kuota Hitung Gratis Awal</div>
                    <div class="font-extrabold text-base">{{ $freeQuota }} Kali Hitung</div>
                </div>
                <div>
                    <div class="text-xs text-[#71717A]">Gateway Aktif</div>
                    <div class="font-extrabold text-base text-[#C2410C]">{{ strtoupper($activeGateway) }}</div>
                </div>
            </div>
            <a href="{{ route('admin.billing.settings.edit') }}" class="inline-flex items-center h-10 px-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-xs font-bold text-[#C2410C]">
                Edit Harga, Kuota & Gateway
            </a>
        </div>

        {{-- Daftar Tagihan & Rekonsiliasi --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-extrabold text-base">Daftar Tagihan & Rekonsiliasi Pembayaran QRIS</h2>
                <div class="flex flex-wrap gap-1.5 text-xs font-bold">
                    <a href="{{ route('admin.billing.index', ['status' => 'semua']) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'semua' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Semua ({{ $totalCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">Pending ({{ $pendingCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'lunas']) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'lunas' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Lunas ({{ $paidCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'expired']) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'expired' ? 'bg-[#18181B] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Expired ({{ $expiredCount }})</a>
                </div>
            </div>

            <div class="space-y-2.5">
                @forelse ($subscriptions as $sub)
                    <div class="p-4 rounded-2xl border {{ $sub->status->value === 'pending' ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2">
                                <span class="font-extrabold text-sm">{{ $sub->invoice_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sub->status->value === 'paid' ? 'bg-[#FFF7ED] text-[#C2410C]' : ($sub->status->value === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-white text-[#71717A]') }}">
                                    {{ strtoupper($sub->status->value) }}
                                </span>
                                @if ($sub->user_claimed_paid_at)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white text-[#DC2626] border border-[#FECACA]">User Klik Sudah Bayar</span>
                                @endif
                            </div>
                            <div class="text-xs text-[#52525B]">
                                <strong>{{ $sub->user?->displayName() }}</strong> ({{ $sub->user?->formattedWhatsapp() }}) · @rupiah($sub->amount_idr)
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($sub->status->value === 'pending')
                                <a href="{{ route('admin.billing.approve.form', $sub) }}"
                                   class="inline-flex items-center h-10 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold">
                                    Konfirmasi Lunas
                                </a>
                            @elseif ($sub->status->value === 'expired')
                                <form method="POST" action="{{ route('admin.billing.resend', $sub) }}">
                                    @csrf
                                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-white border border-[#E4E4E7] text-xs font-bold cursor-pointer">Buat QR Baru</button>
                                </form>
                            @else
                                <a href="{{ route('admin.billing.show', $sub) }}"
                                   class="inline-flex items-center h-9 px-3.5 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-bold">
                                    Struk / Detail
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada tagihan QRIS" description="Tagihan langganan merchant akan muncul otomatis di sini." />
                @endforelse
            </div>

            <div>{{ $subscriptions->links() }}</div>
        </div>

    </div>
</x-layouts.admin>
