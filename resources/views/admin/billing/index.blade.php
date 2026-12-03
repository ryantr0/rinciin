<x-layouts.admin title="Keuangan, Paket & Tagihan QRIS" activeTab="billing">
    <div x-data="{ approveModal: null, settingsModal: false, detailModal: null }" class="space-y-6">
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
            <button type="button" @click="settingsModal = true" class="h-10 px-4 rounded-xl bg-[#FFF7ED] border border-[#FED7AA] text-xs font-bold text-[#C2410C] cursor-pointer">
                Edit Harga, Kuota & Gateway
            </button>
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
                                <button type="button"
                                        @click="approveModal = { id: {{ $sub->id }}, code: @js($sub->invoice_code), name: @js($sub->user?->displayName()) }"
                                        class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-bold cursor-pointer">
                                    Konfirmasi Lunas
                                </button>
                            @elseif ($sub->status->value === 'expired')
                                <form method="POST" action="{{ route('admin.billing.resend', $sub) }}">
                                    @csrf
                                    <button type="submit" class="h-9 px-3.5 rounded-xl bg-white border border-[#E4E4E7] text-xs font-bold cursor-pointer">Buat QR Baru</button>
                                </form>
                            @else
                                <button type="button"
                                        @click="detailModal = { code: @js($sub->invoice_code), name: @js($sub->user?->displayName()), amount: @js(number_format($sub->amount_idr, 0, ',', '.')), paid_at: @js($sub->paid_at?->translatedFormat('d M Y H:i')), note: @js($sub->verification_note ?? '-') }"
                                        class="h-9 px-3.5 rounded-xl bg-white border border-[#E4E4E7] text-xs font-bold cursor-pointer">
                                    Struk / Detail
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Belum ada tagihan QRIS" description="Tagihan langganan merchant akan muncul otomatis di sini." />
                @endforelse
            </div>

            <div>{{ $subscriptions->links() }}</div>
        </div>

        {{-- GAP-13 Modal Konfirmasi Lunas QRIS --}}
        <div x-show="approveModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="approveModal = null" class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Konfirmasi Pembayaran QRIS Lunas</h3>
                <p class="text-xs text-[#71717A]">Tagihan <strong x-text="approveModal?.code"></strong> milik <strong x-text="approveModal?.name"></strong>.</p>
                <template x-if="approveModal">
                    <form method="POST" :action="`/admin/keuangan/tagihan/${approveModal.id}/konfirmasi`" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold mb-1">Nomor Referensi Mutasi / Catatan Verifikasi</label>
                            <input type="text" name="reason_note" required placeholder="Contoh: Mutasi QRIS masuk Rp 12.000 terverifikasi" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="approveModal = null" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-semibold">Batal</button>
                            <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] text-white text-xs font-bold cursor-pointer">Aktifkan Pro Sekarang</button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- GAP-13 Modal Edit Pengaturan Paket --}}
        <div x-show="settingsModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="settingsModal = false" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg">Pengaturan Paket & Gateway</h3>
                <form method="POST" action="{{ route('admin.billing.settings.update') }}" class="space-y-3">
                    @csrf @method('PUT')
                    <div>
                        <label class="block text-xs font-bold mb-1">Harga Paket Bulanan (Rp)</label>
                        <input type="number" name="subscription_price_idr" value="{{ $priceIdr }}" min="1000" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Kuota Hitung Gratis Awal</label>
                        <input type="number" name="free_calc_quota" value="{{ $freeQuota }}" min="0" max="20" required class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Provider QRIS Aktif</label>
                        <select name="active_qris_gateway" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] font-bold">
                            <option value="manual_static" {{ $activeGateway === 'manual_static' ? 'selected' : '' }}>QRIS Statis / Cek Mutasi Manual</option>
                            <option value="midtrans" {{ $activeGateway === 'midtrans' ? 'selected' : '' }}>Midtrans QRIS API</option>
                            <option value="xendit" {{ $activeGateway === 'xendit' ? 'selected' : '' }}>Xendit QRIS API</option>
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="settingsModal = false" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-semibold">Batal</button>
                        <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] text-white text-xs font-bold">Simpan Pengaturan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- GAP-13 Modal Struk Detail --}}
        <div x-show="detailModal" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="detailModal = null" class="w-full max-w-sm bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-3 text-sm">
                <h3 class="font-extrabold text-lg">Struk Pembayaran QRIS</h3>
                <div class="flex justify-between"><span class="text-[#71717A]">Order ID</span><strong x-text="detailModal?.code"></strong></div>
                <div class="flex justify-between"><span class="text-[#71717A]">Merchant</span><strong x-text="detailModal?.name"></strong></div>
                <div class="flex justify-between"><span class="text-[#71717A]">Nominal</span><strong>Rp <span x-text="detailModal?.amount"></span></strong></div>
                <div class="flex justify-between"><span class="text-[#71717A]">Waktu Lunas</span><strong x-text="detailModal?.paid_at"></strong></div>
                <div class="p-3 rounded-xl bg-[#FAFAFA] text-xs text-[#52525B]" x-text="detailModal?.note"></div>
                <button type="button" @click="detailModal = null" class="w-full h-10 rounded-xl bg-[#18181B] text-white text-xs font-bold">Tutup</button>
            </div>
        </div>
    </div>
</x-layouts.admin>
