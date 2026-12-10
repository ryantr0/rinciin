<x-layouts.docs title="Status Sistem Operasional Rinciin">
    <div class="max-w-2xl mx-auto bg-white rounded-3xl border border-[#E4E4E7] p-6 sm:p-8 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-normal text-[#18181B]">Status Layanan Rinciin</h1>
                <p class="text-sm text-[#71717A] mt-1">Pemantauan langsung layanan utama rinciin.com</p>
            </div>
            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs {{ $dbOk ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">
                <span class="w-2 h-2 rounded-full {{ $dbOk ? 'bg-[#EA580C]' : 'bg-[#DC2626]' }}"></span>
                {{ $dbOk ? 'Operasional Normal' : 'Ada Gangguan' }}
            </span>
        </div>

        <div class="divide-y divide-[#E4E4E7] border-y border-[#E4E4E7] text-sm">
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="text-[#18181B]">Database &amp; Kalkulator Harga</div>
                    <div class="text-xs text-[#71717A]">Penyimpanan produk, HPP, penjualan &amp; arus kas</div>
                </div>
                <span class="text-xs {{ $dbOk ? 'text-[#C2410C]' : 'text-[#DC2626]' }}">{{ $dbOk ? 'Normal' : 'Terputus' }}</span>
            </div>
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="text-[#18181B]">Notifikasi WhatsApp Gateway</div>
                    <div class="text-xs text-[#71717A]">Pengiriman pengingat langganan &amp; struk QRIS</div>
                </div>
                <span class="text-xs text-[#C2410C]">{{ $waLabel }}</span>
            </div>
            <div class="py-4 flex items-center justify-between">
                <div>
                    <div class="text-[#18181B]">Pembayaran QRIS</div>
                    <div class="text-xs text-[#71717A]">Aktivasi paket Pro bulanan</div>
                </div>
                <span class="text-xs text-[#C2410C]">Aktif ({{ strtoupper($qrisGateway) }})</span>
            </div>
        </div>

        @if (!empty($incidents) && $incidents->isNotEmpty())
            <div class="space-y-3">
                <h2 class="text-sm text-[#18181B]">Riwayat Pembaruan &amp; Insiden Layanan</h2>
                <div class="space-y-2.5">
                    @foreach ($incidents as $inc)
                        <div class="rounded-2xl border p-4 space-y-2 {{ $inc->status === 'resolved' ? 'bg-[#FAFAFA] border-[#E4E4E7]' : 'bg-[#FFF7ED] border-[#FED7AA]' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-sm text-[#18181B]">{{ $inc->title }}</span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] {{ $inc->status === 'resolved' ? 'bg-[#F0FDF4] text-[#15803D] border border-[#BBF7D0]' : 'bg-white text-[#C2410C] border border-[#FED7AA]' }}">
                                    {{ strtoupper($inc->status) }}
                                </span>
                            </div>
                            <div class="text-xs text-[#71717A]">
                                Komponen: {{ \App\Models\StatusIncident::componentLabels()[$inc->component_key] ?? $inc->component_key }}
                                · {{ $inc->created_at?->format('d M Y H:i') }} WIB
                            </div>
                            @if (!empty($inc->updates_json))
                                <ul class="space-y-1 text-xs text-[#52525B] pt-1 border-t border-[#E4E4E7]">
                                    @foreach ($inc->updates_json as $upd)
                                        <li>
                                            <span class="text-[#71717A]">{{ \Illuminate\Support\Carbon::parse($upd['time'] ?? now())->format('d M H:i') }}:</span>
                                            {{ $upd['note'] ?? '' }}
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <a href="{{ route('landing') }}" class="inline-flex h-11 px-5 rounded-xl border border-[#E4E4E7] items-center text-sm text-[#52525B] hover:border-[#EA580C]">
            Kembali ke Halaman Depan
        </a>
    </div>
</x-layouts.docs>
