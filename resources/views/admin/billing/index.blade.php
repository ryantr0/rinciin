<x-layouts.admin title="Keuangan, Tagihan & Kode Promo" activeTab="billing" headerTitle="Keuangan, Tagihan & Kode Promo" headerBadge="{{ strtoupper($activeGateway) }}">
    <div class="space-y-6">
        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="rinciin-orange-card rounded-3xl p-5 text-white space-y-1">
                <div class="text-[11px] uppercase opacity-85">Pendapatan Tunai (Bulan Ini)</div>
                <div class="text-2xl font-normal tabular-nums">@rupiah($monthRevenue)</div>
                <div class="text-xs opacity-90">{{ $paidCount }} total lunas (non-rekanan)</div>
            </div>
            <div class="bg-[#FEF2F2] rounded-3xl border border-[#FECACA] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#DC2626]">Tagihan Pending</div>
                <div class="text-2xl font-normal text-[#DC2626] tabular-nums">{{ $pendingCount }} · @rupiah($pendingTotalIdr)</div>
                <div class="text-xs text-[#991B1B]">Menunggu transfer / rekonsiliasi</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#71717A]">Pro Aktif &amp; Rekanan</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">{{ $proActiveCount }} Pro</div>
                <div class="text-xs text-[#71717A]">Termasuk {{ $partnerCount }} akun mitra rekanan</div>
            </div>
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-1">
                <div class="text-[11px] uppercase text-[#71717A]">Paywall Aktif</div>
                <div class="text-2xl font-normal tabular-nums text-[#18181B]">@rupiah($priceIdr)/bln</div>
                <div class="text-xs text-[#71717A]">Kuota gratis: {{ $freeQuota }}x per fitur</div>
            </div>
        </div>

        {{-- Quick Finance Actions Strip --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('admin.billing.analytics') }}" class="h-9 px-3.5 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] inline-flex items-center">
                    Analitik MRR &amp; Churn ›
                </a>
                <a href="{{ route('admin.billing.webhooks') }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#EA580C] text-[#18181B] inline-flex items-center">
                    Log Webhook Mayar ›
                </a>
                <a href="{{ route('admin.billing.analytics.export') }}" class="h-9 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B] inline-flex items-center">
                    Export Transaksi Lunas (CSV)
                </a>
            </div>
            @if (auth('admin')->user()?->isSuperadmin())
                <a href="{{ route('admin.billing.settings.edit') }}" class="h-9 px-4 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs inline-flex items-center">
                    Pengaturan Harga &amp; Gateway
                </a>
            @endif
        </div>

        {{-- Promo & Voucher Management --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-normal text-[#18181B]">Kode Promo &amp; Diskon Langganan ({{ $promoCodes->count() }})</h2>
                    <p class="text-xs text-[#71717A]">Dapat dimasukkan merchant saat checkout di halaman Paywall sebelum membuat tagihan QRIS/VA.</p>
                </div>
            </div>

            @if (auth('admin')->user()?->isSuperadmin())
                <form method="POST" action="{{ route('admin.billing.promo.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4">
                    @csrf
                    <div class="sm:col-span-2 space-y-1">
                        <label for="promo_code" class="block text-[11px] text-[#52525B]">Kode Promo</label>
                        <input id="promo_code" type="text" name="code" required class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs uppercase">
                    </div>
                    <div class="sm:col-span-3 space-y-1">
                        <label for="promo_label" class="block text-[11px] text-[#52525B]">Nama / Kampanye</label>
                        <input id="promo_label" type="text" name="label" required class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="promo_type" class="block text-[11px] text-[#52525B]">Tipe Diskon</label>
                        <select id="promo_type" name="discount_type" class="w-full h-10 px-2.5 rounded-xl bg-white border border-[#E4E4E7] text-xs">
                            <option value="fixed">Potongan Rp</option>
                            <option value="percent">Persen (%)</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2 space-y-1">
                        <label for="promo_value" class="block text-[11px] text-[#52525B]">Nilai Diskon</label>
                        <input id="promo_value" type="number" name="discount_value" min="1" required class="w-full h-10 px-3 rounded-xl bg-white border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-1 space-y-1">
                        <label for="promo_max" class="block text-[11px] text-[#52525B]">Kuota</label>
                        <input id="promo_max" type="number" name="max_uses" min="1" class="w-full h-10 px-2.5 rounded-xl bg-white border border-[#E4E4E7] text-xs tabular-nums">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="w-full h-10 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                            + Buat Promo
                        </button>
                    </div>
                </form>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @forelse ($promoCodes as $promo)
                    <div class="p-3.5 rounded-2xl border {{ $promo->is_active ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex items-start justify-between gap-3">
                        <div class="min-w-0 space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-mono text-[#18181B]">{{ $promo->code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $promo->is_active ? 'bg-white text-[#C2410C] border border-[#FED7AA]' : 'bg-white text-[#71717A] border border-[#E4E4E7]' }}">
                                    {{ $promo->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <div class="text-xs text-[#52525B] truncate">{{ $promo->label }}</div>
                            <div class="text-[11px] text-[#71717A] tabular-nums">
                                Diskon: {{ $promo->discount_type === 'percent' ? $promo->discount_value.'%' : 'Rp '.number_format($promo->discount_value, 0, ',', '.') }}
                                · Dipakai {{ $promo->used_count }}{{ $promo->max_uses ? '/'.$promo->max_uses : '' }}x
                            </div>
                        </div>
                        @if (auth('admin')->user()?->isSuperadmin())
                            <div class="flex flex-col gap-1 shrink-0 text-[11px]">
                                <form method="POST" action="{{ route('admin.billing.promo.toggle', $promo) }}">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-[#E4E4E7] hover:border-[#EA580C] cursor-pointer">
                                        {{ $promo->is_active ? 'Matikan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if ($promo->subscriptions_count === 0)
                                    <form method="POST" action="{{ route('admin.billing.promo.destroy', $promo) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-white border border-[#FECACA] text-[#DC2626] cursor-pointer">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-xs text-[#71717A] col-span-full">Belum ada kode promo terdaftar.</div>
                @endforelse
            </div>
        </div>

        {{-- Daftar Tagihan & Rekonsiliasi --}}
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <h2 class="text-base font-normal text-[#18181B]">Daftar Tagihan &amp; Rekonsiliasi Pembayaran</h2>
                <div class="flex flex-wrap gap-1.5 text-xs">
                    <a href="{{ route('admin.billing.index', ['status' => 'semua', 'q' => $search]) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'semua' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Semua ({{ $totalCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'pending', 'q' => $search]) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">Pending ({{ $pendingCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'lunas', 'q' => $search]) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'lunas' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Lunas ({{ $paidCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'expired', 'q' => $search, 'gateway' => $gatewayFilter, 'channel' => $channelFilter]) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'expired' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Expired ({{ $expiredCount }})</a>
                    <a href="{{ route('admin.billing.index', ['status' => 'gagal', 'q' => $search, 'gateway' => $gatewayFilter, 'channel' => $channelFilter]) }}" class="px-3 py-1.5 rounded-full {{ $statusFilter === 'gagal' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Gagal</a>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.billing.index') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="sm:col-span-4 space-y-1">
                    <label for="billing_search" class="block text-xs text-[#52525B]">Cari Invoice, Reference Mayar, Nama, atau No WA</label>
                    <input id="billing_search" type="text" name="q" value="{{ $search }}" class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>
                <div class="sm:col-span-2 space-y-1">
                    <label for="billing_gw" class="block text-xs text-[#52525B]">Gateway</label>
                    <select id="billing_gw" name="gateway" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="semua" {{ $gatewayFilter === 'semua' ? 'selected' : '' }}>Semua</option>
                        <option value="mayar" {{ $gatewayFilter === 'mayar' ? 'selected' : '' }}>Mayar</option>
                        <option value="manual_static" {{ $gatewayFilter === 'manual_static' ? 'selected' : '' }}>Manual Statis</option>
                        <option value="midtrans" {{ $gatewayFilter === 'midtrans' ? 'selected' : '' }}>Midtrans</option>
                        <option value="xendit" {{ $gatewayFilter === 'xendit' ? 'selected' : '' }}>Xendit</option>
                    </select>
                </div>
                <div class="sm:col-span-3 space-y-1">
                    <label for="billing_ch" class="block text-xs text-[#52525B]">Channel Bayar</label>
                    <select id="billing_ch" name="channel" class="w-full h-10 px-3 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-xs">
                        <option value="semua" {{ ($channelFilter ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Channel</option>
                        @foreach ($channelCatalog as $chMeta)
                            <option value="{{ $chMeta['code'] }}" {{ ($channelFilter ?? 'semua') === $chMeta['code'] ? 'selected' : '' }}>{{ $chMeta['short_label'] ?? $chMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3 flex gap-2">
                    <button type="submit" class="flex-1 h-10 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer">Cari Tagihan</button>
                    @if ($search !== '' || $gatewayFilter !== 'semua' || ($channelFilter ?? 'semua') !== 'semua')
                        <a href="{{ route('admin.billing.index') }}" class="h-10 px-3 rounded-xl border border-[#E4E4E7] text-xs inline-flex items-center">Reset</a>
                    @endif
                </div>
            </form>

            <div class="space-y-2.5">
                @forelse ($subscriptions as $sub)
                    <div class="p-4 rounded-2xl border {{ $sub->status->value === 'pending' ? 'bg-[#FEF2F2] border-[#FECACA]' : 'bg-[#FAFAFA] border-[#E4E4E7]' }} flex flex-wrap items-center justify-between gap-3">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm text-[#18181B]">{{ $sub->invoice_code }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] {{ $sub->status->value === 'paid' ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : ($sub->status->value === 'pending' ? 'bg-[#DC2626] text-white' : 'bg-white text-[#71717A] border border-[#E4E4E7]') }}">
                                    {{ strtoupper($sub->status->value) }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-white border border-[#E4E4E7] text-[10px] text-[#52525B]">
                                    {{ strtoupper($sub->gateway_provider) }} · {{ $sub->channelLabel() }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">
                                    {{ $sub->planDisplayLabel() }}
                                </span>
                                @if ($sub->promoCode)
                                    <span class="px-2 py-0.5 rounded-full bg-[#F0FDF4] border border-[#BBF7D0] text-[10px] text-[#15803D]">
                                        Promo {{ $sub->promoCode->code }} (-@rupiah($sub->discount_idr))
                                    </span>
                                @endif
                                @if ($sub->user_claimed_paid_at)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] bg-white text-[#DC2626] border border-[#FECACA]">User Klaim Bayar</span>
                                @endif
                            </div>
                            <div class="text-xs text-[#52525B]">
                                {{ $sub->user?->displayName() ?? '-' }} ({{ $sub->user?->formattedWhatsapp() ?? '-' }}) · <span class="tabular-nums">@rupiah($sub->amount_idr)</span>
                                · {{ $sub->created_at?->format('d M Y H:i') }}
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('admin.billing.show', $sub) }}"
                               class="inline-flex items-center h-9 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs text-[#18181B]">
                                Struk / Detail
                            </a>
                            @if ($sub->status->value === 'pending')
                                <form method="POST" action="{{ route('admin.billing.reconcile-single', $sub) }}">
                                    @csrf
                                    <button type="submit" class="h-9 px-3 rounded-xl bg-white border border-[#FED7AA] text-[#C2410C] text-xs cursor-pointer">
                                        Cek Status API
                                    </button>
                                </form>
                                @if (auth('admin')->user()?->isSuperadmin())
                                    <a href="{{ route('admin.billing.approve.form', $sub) }}"
                                       class="inline-flex items-center h-9 px-3.5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs">
                                        Konfirmasi Lunas
                                    </a>
                                @endif
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada tagihan ditemukan" description="Tagihan langganan merchant akan muncul otomatis di sini." />
                @endforelse
            </div>

            <div>
                {{ $subscriptions->links() }}
            </div>
        </div>
    </div>
</x-layouts.admin>
