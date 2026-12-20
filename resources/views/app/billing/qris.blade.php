@php
    $detail = $paymentDetail;
    $kind = $detail['kind'] ?? null;
    $nativeQrString = null;

    if ($kind === 'qris') {
        $nativeQrString = $detail['qr_string'] ?? null;
    } elseif ($kind === 'ewallet') {
        $nativeQrString = $detail['qr_string'] ?? null;
    } elseif ($subscription->gateway_provider !== 'mayar' && ! str_starts_with((string) $subscription->qris_payload, 'http')) {
        $nativeQrString = $subscription->qris_payload;
    }

    $isHostedFallback = $kind === null && str_starts_with((string) $subscription->qris_payload, 'http');
    $channelCode = (string) ($subscription->payment_method ?: 'qris');
    $channelLabel = $channelMeta['label'] ?? $subscription->channelLabel();
@endphp
<x-layouts.app title="Bayar Langganan" activeMenu="calculator" headerTitle="Bayar Langganan" :backUrl="route('app.billing.paywall', ['channel' => $channelCode])" :headerBadge="'Rp '.number_format($subscription->amount_idr, 0, ',', '.')">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5"
         x-data="{
             remaining: {{ (int) $remainingSeconds }},
             expired: {{ $isExpired ? 'true' : 'false' }},
             nextPollMs: {{ (int) $nextPollMs }},
             copiedVa: false,
             copiedAmount: false,
             copiedCode: false,
             qrString: @js($nativeQrString),
             copyText(val, flag) {
                 if (!val) return;
                 navigator.clipboard?.writeText(String(val));
                 this[flag] = true;
                 setTimeout(() => { this[flag] = false; }, 1800);
             },
             init() {
                 if (!this.expired && this.qrString) {
                     this.$nextTick(() => {
                         if (window.renderRinciinQr) {
                             window.renderRinciinQr('qris-canvas', this.qrString);
                         }
                     });
                 }

                 setInterval(() => {
                     if (this.remaining > 0) {
                         this.remaining--;
                     } else if (!this.expired && !@js($subscription->user_claimed_paid_at !== null)) {
                         this.expired = true;
                     }
                 }, 1000);

                 const schedulePoll = (delay) => {
                     if (this.expired || !delay || delay <= 0) return;
                     setTimeout(async () => {
                         if (this.expired) return;
                         try {
                             const res = await fetch('{{ route('app.billing.qris.status', $subscription) }}', {
                                 headers: { 'Accept': 'application/json' }
                             });
                             const data = await res.json();
                             if (data.is_paid) {
                                 window.location.href = data.success_url;
                                 return;
                             }
                             if (data.is_expired) {
                                 this.expired = true;
                                 return;
                             }
                             schedulePoll(data.next_poll_ms || 15000);
                         } catch (e) {
                             schedulePoll(15000);
                         }
                     }, delay);
                 };

                 if (!this.expired && this.nextPollMs > 0) {
                     schedulePoll(this.nextPollMs);
                 }
             },
             get formattedTimer() {
                 const m = Math.floor(this.remaining / 60);
                 const s = this.remaining % 60;
                 return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
             }
         }">

        {{-- Ringkasan Tagihan --}}
        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 flex items-center justify-between gap-3">
            <div class="min-w-0 space-y-0.5">
                <div class="font-normal text-sm text-[#18181B]">{{ $subscription->planDisplayLabel() }}</div>
                <div class="text-xs text-[#71717A] truncate">{{ $subscription->invoice_code }} · {{ $currentUser->formattedWhatsapp() }}</div>
                <div class="pt-1 flex items-center gap-2">
                    <span class="inline-block px-2.5 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[11px] text-[#C2410C]">
                        {{ $channelLabel }}
                    </span>
                    <span x-show="!expired" class="inline-block px-2.5 py-0.5 rounded-full bg-white border border-[#FED7AA] text-[11px] text-[#52525B] tabular-nums">
                        Berlaku <span x-text="formattedTimer"></span>
                    </span>
                </div>
            </div>
            <div class="text-right shrink-0">
                <div class="text-xs text-[#71717A]">Total Tagihan</div>
                <div class="text-xl font-normal text-[#C2410C] tabular-nums">@rupiah($subscription->amount_idr)</div>
            </div>
        </div>

        {{-- Instrumen Pembayaran Aktif --}}
        <template x-if="!expired">
            <div>
                @if ($kind === 'qris' || ($nativeQrString && $kind !== 'ewallet'))
                    <div class="rounded-3xl border border-[#FED7AA] bg-white p-5 text-center space-y-4">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rinciin-logo-plate inline-flex items-center rounded-lg bg-white px-2.5 py-1 border border-[#E4E4E7]">
                                <img src="/images/platforms/qris_logo.png" alt="QRIS" class="h-5 object-contain">
                            </span>
                            <span class="px-3 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-xs font-normal text-[#C2410C]">
                                Scan Langsung di Aplikasi
                            </span>
                        </div>

                        <div class="flex justify-center">
                            <div class="rinciin-qr-surface inline-block rounded-2xl border border-[#FED7AA] bg-white p-3">
                                <canvas id="qris-canvas" class="rounded-lg"></canvas>
                            </div>
                        </div>

                        <div class="space-y-0.5">
                            <div class="text-sm text-[#18181B]">RINCIIN BY MAYAR</div>
                            <div class="text-xs text-[#71717A]">Mendukung GoPay, DANA, OVO, ShopeePay &amp; seluruh m-Banking</div>
                        </div>
                    </div>
                @elseif ($kind === 'virtual_account')
                    @php
                        $bankCode = strtoupper((string) ($detail['bank'] ?? 'BANK'));
                        $vaNumber = (string) ($detail['account_number'] ?? '');
                        $vaAccountName = (string) ($detail['account_name'] ?? 'RINCIIN');
                    @endphp
                    <div class="rounded-3xl border border-[#FED7AA] bg-white p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <x-billing.channel-badge :code="$channelCode" />
                                <div>
                                    <div class="text-sm text-[#18181B]">Virtual Account {{ $bankCode }}</div>
                                    <div class="text-xs text-[#71717A]">Verifikasi otomatis setelah transfer berhasil</div>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 space-y-2">
                            <div class="text-xs text-[#C2410C]">Nomor Virtual Account</div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-lg sm:text-xl text-[#18181B] tracking-wider tabular-nums select-all break-all">{{ $vaNumber }}</span>
                                <button type="button"
                                        @click="copyText(@js($vaNumber), 'copiedVa')"
                                        class="shrink-0 px-3.5 py-2 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal transition cursor-pointer">
                                    <span x-text="copiedVa ? 'Tersalin ✓' : 'Salin VA'">Salin VA</span>
                                </button>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] divide-y divide-[#E4E4E7] text-xs">
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <span class="text-[#71717A]">Nama Rekening Tujuan</span>
                                <span class="text-[#18181B]">{{ $vaAccountName }}</span>
                            </div>
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <span class="text-[#71717A]">Nominal Transfer Persis</span>
                                <div class="flex items-center gap-2">
                                    <span class="text-sm text-[#C2410C] tabular-nums">@rupiah($subscription->amount_idr)</span>
                                    <button type="button"
                                            @click="copyText('{{ (int) $subscription->amount_idr }}', 'copiedAmount')"
                                            class="px-2.5 py-1 rounded-lg border border-[#E4E4E7] bg-white hover:border-[#EA580C] text-[11px] text-[#52525B] cursor-pointer">
                                        <span x-text="copiedAmount ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @elseif ($kind === 'retail')
                    <div class="rounded-3xl border border-[#FED7AA] bg-white p-5 space-y-4">
                        <div class="flex items-center gap-3">
                            <x-billing.channel-badge :code="$channelCode" />
                            <div>
                                <div class="text-sm text-[#18181B]">Pembayaran Kasir {{ $detail['outlet'] ?? 'Retail' }}</div>
                                <div class="text-xs text-[#71717A]">Tunjukkan kode pembayaran ke kasir gerai terdekat</div>
                            </div>
                        </div>

                        <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-4 space-y-2">
                            <div class="text-xs text-[#C2410C]">Kode Pembayaran</div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xl text-[#18181B] tracking-wider tabular-nums select-all">{{ $detail['payment_code'] }}</span>
                                <button type="button"
                                        @click="copyText(@js($detail['payment_code']), 'copiedCode')"
                                        class="shrink-0 px-3.5 py-2 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-normal cursor-pointer">
                                    <span x-text="copiedCode ? 'Tersalin ✓' : 'Salin Kode'">Salin Kode</span>
                                </button>
                            </div>
                        </div>
                    </div>
                @elseif ($kind === 'ewallet')
                    @php
                        $walletActionLinks = collect($detail['links'] ?? [])
                            ->sortBy(fn (array $a): int => match ($a['kind'] ?? '') {
                                'deeplink' => 0,
                                'mobile' => 1,
                                default => 2,
                            })
                            ->unique('url')
                            ->values();
                        $primaryWalletLink = $walletActionLinks->first();
                    @endphp
                    <div class="rounded-3xl border border-[#FED7AA] bg-white p-5 space-y-4">
                        <div class="flex items-center justify-between gap-3 text-left">
                            <div class="flex items-center gap-3">
                                <x-billing.channel-badge :code="$channelCode" />
                                <div>
                                    <div class="text-sm text-[#18181B]">Pembayaran via {{ $channelLabel }}</div>
                                    <div class="text-xs text-[#71717A]">Verifikasi otomatis setelah transaksi berhasil</div>
                                </div>
                            </div>
                        </div>

                        @if ($nativeQrString)
                            <div class="flex justify-center">
                                <div class="rinciin-qr-surface inline-block rounded-2xl border border-[#FED7AA] bg-white p-3">
                                    <canvas id="qris-canvas" class="rounded-lg"></canvas>
                                </div>
                            </div>
                        @endif

                        @if ($primaryWalletLink)
                            <a href="{{ $primaryWalletLink['url'] }}"
                               class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal inline-flex items-center justify-center transition">
                                Buka Aplikasi {{ $channelMeta['short_label'] ?? ($detail['channel'] ?? 'E-Wallet') }}
                            </a>
                        @endif
                    </div>
                @elseif ($isHostedFallback)
                    <div class="rounded-3xl border border-[#FED7AA] bg-[#FFF7ED]/50 p-5 space-y-4">
                        <div class="flex items-center gap-3 text-left">
                            <x-billing.channel-badge :code="$channelCode" />
                            <div class="min-w-0">
                                <div class="text-sm font-normal text-[#18181B]">Bayar via {{ $channelLabel }}</div>
                                <div class="text-xs text-[#71717A]">Lanjutkan di Halaman Aman Mayar · akun aktif otomatis</div>
                            </div>
                        </div>
                        <a href="{{ $subscription->qris_payload }}"
                           class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm inline-flex items-center justify-center transition">
                            Lanjutkan Pembayaran {{ $channelMeta['short_label'] ?? '' }} ›
                        </a>
                    </div>
                @endif
            </div>
        </template>

        {{-- State Kedaluwarsa --}}
        <template x-if="expired">
            <div class="rounded-3xl border border-[#FECACA] bg-[#FEF2F2] p-6 text-center space-y-3">
                <div class="font-normal text-base text-[#DC2626]">Tagihan pembayaran sudah kedaluwarsa</div>
                <p class="text-xs text-[#991B1B]">Batas waktu pembayaran sudah habis. Buat tagihan baru atau pilih metode bayar lain.</p>
                <form method="POST" action="{{ route('app.billing.qris.create') }}">
                    @csrf
                    <input type="hidden" name="payment_method" value="{{ $channelCode }}">
                    @if ($subscription->plan_tier)
                        <input type="hidden" name="plan_tier" value="{{ $subscription->plan_tier }}">
                    @endif
                    @if ($subscription->billing_cycle)
                        <input type="hidden" name="billing_cycle" value="{{ $subscription->billing_cycle }}">
                    @endif
                    @if ($subscription->is_upgrade_offer)
                        <input type="hidden" name="as_upgrade" value="1">
                    @endif
                    <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] text-white font-normal text-sm cursor-pointer">
                        Buat Tagihan Baru
                    </button>
                </form>
            </div>
        </template>

        {{-- Aksi & Cek Status --}}
        <div x-show="!expired" class="space-y-2.5">
            @if ($nativeQrString)
                <button type="button" onclick="window.downloadRinciinQrPng('qris-canvas', 'rinciin-qris-{{ ltrim($subscription->invoice_code, '#') }}.png')"
                        class="w-full h-11 rounded-2xl border border-[#E4E4E7] hover:border-[#EA580C] font-normal text-sm text-[#18181B] cursor-pointer">
                    Simpan Gambar QRIS
                </button>
            @endif

            <form method="POST" action="{{ route('app.billing.qris.claim', $subscription) }}">
                @csrf
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm cursor-pointer transition">
                    Saya Sudah Bayar / Cek Status
                </button>
            </form>

            <a href="{{ route('app.billing.paywall', ['channel' => $channelCode]) }}"
               class="w-full h-10 rounded-2xl border border-[#E4E4E7] hover:border-[#FED7AA] text-xs text-[#52525B] flex items-center justify-center transition">
                Ganti Metode Pembayaran Lain
            </a>

            @if ($subscription->user_claimed_paid_at)
                <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3 text-xs text-[#C2410C] font-normal text-center">
                    Pengecekan terakhir pukul {{ $subscription->user_claimed_paid_at->format('H:i') }} WIB · Status diperbarui otomatis saat dana masuk.
                </div>
            @endif
        </div>

        {{-- Panduan Singkat --}}
        <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1.5 text-xs text-[#52525B]">
            <div class="font-normal text-[#18181B]">Cara Bayar ({{ $channelLabel }}):</div>
            @if ($kind === 'virtual_account')
                <div>1. Buka aplikasi m-Banking {{ $detail['bank'] ?? '' }} / menu Transfer Virtual Account di ATM.</div>
                <div>2. Masukkan Nomor Virtual Account <span class="font-mono text-[#18181B]">{{ $detail['account_number'] ?? '' }}</span> dan cek nama tujuan <span class="text-[#18181B]">{{ $detail['account_name'] ?? 'RINCIIN' }}</span>.</div>
                <div>3. Konfirmasi transfer sebesar <span class="text-[#C2410C]">@rupiah($subscription->amount_idr)</span>; paket Unlimited aktif otomatis dalam hitungan detik.</div>
            @elseif ($kind === 'retail')
                <div>1. Kunjungi kasir {{ $detail['outlet'] ?? 'gerai retail' }} terdekat dan sebutkan pembayaran Mayar.</div>
                <div>2. Tunjukkan kode pembayaran <span class="font-mono text-[#18181B]">{{ $detail['payment_code'] ?? '' }}</span> sebesar <span class="text-[#C2410C]">@rupiah($subscription->amount_idr)</span>.</div>
                <div>3. Simpan struk; status langganan aktif otomatis setelah transaksi berhasil.</div>
            @elseif ($kind === 'ewallet')
                <div>1. Tekan tombol Buka Aplikasi {{ $channelMeta['short_label'] ?? '' }} di atas{{ $nativeQrString ? ' atau scan QR lewat aplikasi '.($channelMeta['short_label'] ?? '') : '' }}.</div>
                <div>2. Konfirmasi pembayaran sebesar <span class="text-[#C2410C]">@rupiah($subscription->amount_idr)</span> di aplikasi e-Wallet Anda.</div>
                <div>3. Status langganan aktif otomatis begitu pembayaran terkonfirmasi.</div>
            @elseif ($isHostedFallback)
                <div>1. Tekan tombol Lanjutkan Pembayaran {{ $channelMeta['short_label'] ?? '' }} untuk membuka Halaman Aman Mayar.</div>
                <div>2. Pilih &amp; selesaikan pembayaran lewat {{ $channelLabel }} sebesar <span class="text-[#C2410C]">@rupiah($subscription->amount_idr)</span>.</div>
                <div>3. Kembali ke Rinciin; paket aktif otomatis begitu dana terkonfirmasi atau tekan Saya Sudah Bayar / Cek Status.</div>
            @else
                <div>1. Buka aplikasi e-Wallet (GoPay, DANA, OVO, ShopeePay) atau m-Banking pilihan Anda.</div>
                <div>2. Pilih menu Scan QRIS lalu arahkan ke kode QR di atas (atau upload dari galeri lewat tombol Simpan Gambar QRIS).</div>
                <div>3. Selesaikan pembayaran; halaman ini akan otomatis mengaktifkan akses Unlimited begitu dana masuk.</div>
            @endif
            <div class="pt-1">
                Butuh bantuan pembayaran? <a href="{{ \App\Support\RinciinContact::whatsappUrl('Halo Admin Rinciin, saya butuh bantuan pembayaran invoice '.$subscription->invoice_code) }}" target="_blank" rel="noopener noreferrer" class="text-[#15803D] underline">Chat WhatsApp {{ \App\Support\RinciinContact::supportWhatsappDisplay() }}</a>.
            </div>
        </div>
    </div>
</x-layouts.app>
