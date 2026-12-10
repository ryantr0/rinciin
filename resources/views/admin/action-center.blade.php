<x-layouts.admin title="Pusat Tindakan Admin" activeTab="action-center" headerTitle="Pusat Tindakan & Antrean Keputusan" headerBadge="{{ $totalPending }} Perlu Tindakan">
    <div class="space-y-6">
        <div class="rounded-3xl p-5 {{ $totalPending > 0 ? 'rinciin-orange-card text-white' : 'bg-[#F0FDF4] border border-[#BBF7D0] text-[#15803D]' }} flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs uppercase tracking-wide opacity-85">Status Operasional Harian</div>
                <h2 class="text-xl font-normal">
                    {{ $totalPending > 0 ? "{$totalPending} item menunggu keputusan atau tindak lanjut Anda" : 'Semua antrean bersih! Tidak ada masalah mendesak.' }}
                </h2>
            </div>
            <a href="{{ route('admin.dashboard') }}" class="h-10 px-4 rounded-xl {{ $totalPending > 0 ? 'bg-white text-[#EA580C]' : 'bg-white border border-[#BBF7D0] text-[#15803D]' }} text-xs inline-flex items-center shrink-0">
                ‹ Kembali ke Dashboard
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($cards as $card)
                @php
                    $isUrgent = $card['count'] > 0 && ($card['tone'] ?? 'info') === 'danger';
                    $isWarn = $card['count'] > 0 && ($card['tone'] ?? 'info') === 'warning';
                @endphp
                <div class="rounded-3xl border p-5 flex flex-col justify-between gap-4 {{ $isUrgent ? 'bg-[#FEF2F2] border-[#FECACA]' : ($isWarn ? 'bg-[#FFF7ED] border-[#FED7AA]' : 'bg-white border-[#E4E4E7]') }}">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="text-sm font-normal text-[#18181B]">{{ $card['title'] }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-xs tabular-nums shrink-0 {{ $isUrgent ? 'bg-[#DC2626] text-white' : ($card['count'] > 0 ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#71717A]') }}">
                                {{ number_format($card['count']) }}
                            </span>
                        </div>
                        <p class="text-xs text-[#71717A] leading-relaxed">{{ $card['description'] }}</p>
                    </div>

                    <div class="pt-3 border-t border-[#E4E4E7] flex items-center justify-between">
                        <a href="{{ $card['url'] }}"
                           class="inline-flex items-center gap-1 h-9 px-3.5 rounded-xl {{ $card['count'] > 0 ? 'bg-[#EA580C] text-white hover:bg-[#C2410C]' : 'bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]' }} text-xs transition">
                            <span>{{ $card['cta'] }}</span>
                            <span>›</span>
                        </a>
                        @if ($card['count'] === 0)
                            <span class="text-[11px] text-[#15803D]">Aman</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-layouts.admin>
