@php
    $isHostedCheckout = str_starts_with((string) $subscription->qris_payload, 'http');
@endphp
<x-layouts.app title="Bayar Langganan" activeMenu="calculator" headerTitle="Bayar Langganan" :backUrl="route('app.billing.paywall')" :headerBadge="'Rp '.number_format($subscription->amount_idr, 0, ',', '.')">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-6 sm:p-8 space-y-5"
         x-data="{
             remaining: {{ (int) $remainingSeconds }},
             expired: {{ $isExpired ? 'true' : 'false' }},
             isHosted: {{ $isHostedCheckout ? 'true' : 'false' }},
             init() {
                 if (!this.isHosted && !this.expired && @js($subscription->qris_payload)) {
                     this.$nextTick(() => {
                         if (window.renderRinciinQr) {
                             window.renderRinciinQr('qris-canvas', @js($subscription->qris_payload));
                         }
                     });
                 }
                 const timer = setInterval(() => {
                     if (this.remaining > 0) {
                         this.remaining--;
                     } else if (!this.expired && !@js($subscription->user_claimed_paid_at !== null)) {
                         this.expired = true;
                     }
                 }, 1000);

                 const poller = setInterval(async () => {
                     if (this.expired) return;
                     try {
                         const res = await fetch('{{ route('app.billing.qris.status', $subscription) }}', { headers: { 'Accept': 'application/json' } });
                         const data = await res.json();
                         if (data.is_paid) {
                             clearInterval(timer);
                             clearInterval(poller);
                             window.location.href = data.success_url;
                         } else if (data.is_expired) {
                             this.expired = true;
                         }
                     } catch (e) {}
                 }, 5000);
             },
             get formattedTimer() {
                 const m = Math.floor(this.remaining / 60);
                 const s = this.remaining % 60;
                 return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
             }
         }">

        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 flex items-center justify-between">
            <div>
                <div class="font-normal text-sm text-[#18181B]">Rinciin Unlimited (1 Bulan)</div>
                <div class="text-xs text-[#71717A]">{{ $subscription->invoice_code }} · {{ $currentUser->formattedWhatsapp() }}</div>
            </div>
            <div class="text-xl font-normal text-[#C2410C] tabular-nums">@rupiah($subscription->amount_idr)</div>
        </div>

        <template x-if="!expired">
            @if ($isHostedCheckout)
                <div class="rounded-3xl border border-[#FED7AA] bg-[#FFF7ED]/50 p-5 sm:p-6 text-center space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <img src="/images/platforms/qris_logo.png" alt="QRIS" class="h-6 object-contain">
                        <span class="px-3 py-1 rounded-full bg-white border border-[#FED7AA] text-xs font-normal text-[#C2410C] tabular-nums">
                            Berlaku <span x-text="formattedTimer"></span>
                        </span>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-sm font-normal text-[#18181B]">Pembayaran Otomatis via Mayar</div>
                        <p class="text-xs text-[#52525B] leading-relaxed">
                            Mendukung QRIS, GoPay, DANA, OVO, ShopeePay, dan Virtual Account. Status aktif otomatis begitu bayar selesai.
                        </p>
                    </div>

                    <a href="{{ $subscription->qris_payload }}"
                       class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm inline-flex items-center justify-center transition">
                        Bayar Sekarang via Mayar
                    </a>
                </div>
            @else
                <div class="rounded-3xl border-2 border-[#FED7AA] bg-white p-5 text-center space-y-3">
                    <div class="flex items-center justify-between">
                        <img src="/images/platforms/qris_logo.png" alt="QRIS" class="h-6 object-contain">
                        <span class="text-xs font-normal text-[#18181B]">Scan Pakai E-Wallet / m-Banking</span>
                    </div>

                    <div class="flex justify-center py-2">
                        <canvas id="qris-canvas" class="rounded-xl border border-[#E4E4E7]"></canvas>
                    </div>

                    <div class="font-normal text-sm tracking-wider text-[#18181B]">RINCIIN</div>
                    <span class="inline-block px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs font-normal text-[#C2410C] tabular-nums">
                        Berlaku <span x-text="formattedTimer"></span>
                    </span>
                </div>
            @endif
        </template>

        <template x-if="expired">
            <div class="rounded-3xl border border-[#FECACA] bg-[#FEF2F2] p-6 text-center space-y-3">
                <div class="font-normal text-base text-[#DC2626]">Tagihan pembayaran sudah kedaluwarsa</div>
                <p class="text-xs text-[#991B1B]">Batas waktu pembayaran sudah habis. Buat tagihan baru untuk melanjutkan.</p>
                <form method="POST" action="{{ route('app.billing.qris.create') }}">
                    @csrf
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] text-white font-normal text-sm cursor-pointer">
                        Buat Tagihan Baru
                    </button>
                </form>
            </div>
        </template>

        <div x-show="!expired" class="space-y-3">
            @if (!$isHostedCheckout)
                <button type="button" onclick="window.downloadRinciinQrPng('qris-canvas', 'rinciin-qris-{{ ltrim($subscription->invoice_code, '#') }}.png')"
                        class="w-full h-12 rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] font-normal text-sm text-[#18181B] cursor-pointer">
                    Simpan Gambar QRIS
                </button>
            @endif

            <form method="POST" action="{{ route('app.billing.qris.claim', $subscription) }}">
                @csrf
                <button type="submit" class="w-full h-13 rounded-2xl {{ $isHostedCheckout ? 'border border-[#EA580C] bg-white hover:bg-[#FFF7ED] text-[#C2410C]' : 'bg-[#EA580C] hover:bg-[#C2410C] text-white' }} font-normal text-base cursor-pointer">
                    {{ $isHostedCheckout ? 'Saya Sudah Bayar / Cek Status' : 'Saya Sudah Bayar' }}
                </button>
            </form>

            @if ($subscription->user_claimed_paid_at)
                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C] font-normal text-center">
                    Klaim bayar tercatat pukul {{ $subscription->user_claimed_paid_at->format('H:i') }} WIB · Menunggu konfirmasi otomatis / admin.
                </div>
            @endif
        </div>

        <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1 text-xs text-[#52525B]">
            <div class="font-normal text-[#18181B]">Cara Bayar:</div>
            <div>1. Simpan QRIS ke galeri HP atau scan langsung.</div>
            <div>2. Bayar lewat GoPay / DANA / OVO / ShopeePay / m-Banking.</div>
            <div class="font-normal text-[#C2410C]">3. Klik Saya Sudah Bayar agar akun aktif secepatnya.</div>
        </div>
    </div>
</x-layouts.app>
