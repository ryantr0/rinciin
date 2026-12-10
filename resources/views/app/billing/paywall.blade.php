@php
    $qrisChannels = collect($channels)->where('kind', 'qris')->values();
    $vaChannels = collect($channels)->where('kind', 'virtual_account')->values();
    $otherChannels = collect($channels)->whereNotIn('kind', ['qris', 'virtual_account'])->values();
    $channelLabelMap = collect($channels)->mapWithKeys(fn (array $ch): array => [$ch['code'] => $ch['short_label']])->all();
    $formattedPrice = 'Rp '.number_format((int) $priceIdr, 0, ',', '.');
@endphp
<x-layouts.app title="Buka Akses Tanpa Batas" activeMenu="calculator" headerTitle="Langganan Rinciin Unlimited" :backUrl="route('app.calculator.index')">
    <div class="max-w-lg mx-auto bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-5"
         x-data="{
             selected: @js($selectedChannel ?: 'qris'),
             labels: @js($channelLabelMap),
             priceText: @js($formattedPrice),
             get ctaText() {
                 const label = this.labels[this.selected] || 'QRIS';
                 return this.selected === 'qris'
                     ? 'Bayar ' + this.priceText + ' via QRIS'
                     : 'Buat Kode ' + label + ' (' + this.priceText + ')';
             }
         }">

        <div class="text-center space-y-1.5">
            <span class="inline-block px-3 py-0.5 rounded-full text-xs font-normal bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]">
                {{ $reason === 'quota_exceeded' ? "Jatah Gratis {$featureLabel} Habis ({$quotaUsed}/{$quotaLimit})" : 'Aktifkan Rinciin Unlimited' }}
            </span>
            <h2 class="text-lg sm:text-xl font-normal text-[#18181B]">Buka Akses Tanpa Batas</h2>
            <p class="text-[13px] text-[#71717A]">Hitung dan simpan semua menu, Rincian HPP, Penjualan &amp; Arus Kas unlimited.</p>
        </div>

        <div class="rinciin-orange-card rounded-2xl p-5 text-white space-y-1.5">
            <div class="flex items-center justify-between gap-2">
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-white text-[#C2410C] text-[10px] font-normal uppercase">Paket Bulanan</span>
                <span class="text-[11px] text-white/90">Aktif 30 Hari</span>
            </div>
            <div class="flex items-baseline gap-2">
                <span class="text-2xl font-normal tabular-nums">@rupiah($priceIdr)</span>
                <span class="text-xs opacity-90">/ bulan</span>
            </div>
            <div class="text-xs opacity-90">Langsung bayar di Rinciin · Berlaku untuk semua cabang usaha Anda</div>
        </div>

        @if ($pendingSubscriptions->isNotEmpty())
            <div class="rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] p-3.5 space-y-2">
                <div class="text-xs text-[#C2410C]">Tagihan aktif yang belum dibayar:</div>
                <div class="space-y-1.5">
                    @foreach ($pendingSubscriptions->take(2) as $pendingSub)
                        <a href="{{ route('app.billing.qris.show', $pendingSub) }}"
                           class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white border border-[#FED7AA] hover:border-[#EA580C] transition text-xs text-[#18181B]">
                            <span>{{ $pendingSub->channelLabel() }} · {{ $pendingSub->invoice_code }}</span>
                            <span class="text-[#EA580C]">Lanjutkan ›</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('app.billing.qris.create') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="payment_method" :value="selected">

            @if ($channels !== [])
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-normal text-[#18181B]">Pilih Metode Pembayaran</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[11px] text-[#C2410C]">Verifikasi Otomatis</span>
                    </div>

                    @if ($qrisChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Pembayaran Instan</div>
                            @foreach ($qrisChannels as $ch)
                                <button type="button"
                                        @click="selected = '{{ $ch['code'] }}'"
                                        :class="selected === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                        class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-billing.channel-badge :code="$ch['code']" />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-sm text-[#18181B]">{{ $ch['label'] }}</span>
                                                <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">{{ $ch['badge'] }}</span>
                                            </div>
                                            <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </div>
                                    <span :class="selected === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                          class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                        <span x-show="selected === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif

                    @if ($vaChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Transfer Virtual Account</div>
                            <div class="space-y-2">
                                @foreach ($vaChannels as $ch)
                                    <button type="button"
                                            @click="selected = '{{ $ch['code'] }}'"
                                            :class="selected === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                            class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <x-billing.channel-badge :code="$ch['code']" />
                                            <div class="min-w-0">
                                                <div class="text-sm text-[#18181B]">{{ $ch['label'] }}</div>
                                                <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                            </div>
                                        </div>
                                        <span :class="selected === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                              class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                            <span x-show="selected === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($otherChannels->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs text-[#71717A]">Gerai Retail</div>
                            @foreach ($otherChannels as $ch)
                                <button type="button"
                                        @click="selected = '{{ $ch['code'] }}'"
                                        :class="selected === '{{ $ch['code'] }}' ? 'bg-[#FFF7ED] border-[#EA580C]' : 'bg-white border-[#E4E4E7] hover:border-[#FED7AA]'"
                                        class="w-full text-left rounded-2xl border p-3.5 flex items-center justify-between gap-3 transition cursor-pointer">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <x-billing.channel-badge :code="$ch['code']" />
                                        <div class="min-w-0">
                                            <div class="text-sm text-[#18181B]">{{ $ch['label'] }}</div>
                                            <div class="text-xs text-[#71717A] leading-snug">{{ $ch['subtitle'] }}</div>
                                        </div>
                                    </div>
                                    <span :class="selected === '{{ $ch['code'] }}' ? 'border-[#EA580C]' : 'border-[#D4D4D8]'"
                                          class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0">
                                        <span x-show="selected === '{{ $ch['code'] }}'" class="w-2.5 h-2.5 rounded-full bg-[#EA580C]"></span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="bg-[#FAFAFA] rounded-2xl border border-[#E4E4E7] p-4 space-y-2">
                <div class="text-xs text-[#18181B]">Yang Anda Dapatkan:</div>
                <ul class="space-y-1.5 text-xs text-[#52525B]">
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-[10px]">✓</span>
                        <span>Hitung Cepat 4 Platform &amp; Campaign unlimited</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-[10px]">✓</span>
                        <span>Rincian HPP bahan &amp; kemasan lengkap per menu</span>
                    </li>
                    <li class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#EA580C] flex items-center justify-center text-[10px]">✓</span>
                        <span>Catat penjualan harian, refund &amp; arus kas kasir</span>
                    </li>
                </ul>
            </div>

            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-3.5 space-y-1.5">
                <label for="promo_code" class="block text-xs font-normal text-[#52525B]">Punya kode promo atau voucher? (Opsional)</label>
                <input id="promo_code" name="promo_code" type="text" value="{{ old('promo_code') }}"
                       class="w-full h-10 rounded-xl bg-white border border-[#E4E4E7] px-3 text-sm uppercase text-[#18181B]">
            </div>

            <div class="space-y-2.5">
                <button type="submit" class="w-full h-13 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-base transition cursor-pointer">
                    @if ($channels !== [])
                        <span x-text="ctaText">Bayar @rupiah($priceIdr) via QRIS</span>
                    @else
                        Bayar @rupiah($priceIdr) via QRIS
                    @endif
                </button>
                <a href="{{ route('app.products.index') }}" class="w-full h-11 rounded-2xl border border-[#E4E4E7] flex items-center justify-center text-sm font-normal text-[#52525B] hover:border-[#EA580C]">
                    Nanti Dulu
                </a>
                <a href="{{ \App\Support\RinciinContact::whatsappUrl('Halo Admin Rinciin, saya butuh bantuan aktivasi paket Unlimited.') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full h-10 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] hover:border-[#16A34A] flex items-center justify-center text-xs font-normal text-[#52525B] hover:text-[#15803D] transition">
                    Butuh bantuan? Chat WhatsApp {{ \App\Support\RinciinContact::supportWhatsappDisplay() }}
                </a>
            </div>
        </form>
    </div>
</x-layouts.app>
