<x-layouts.admin title="Monitor Alarm Boncos Global" activeTab="boncos" headerTitle="Monitor Menu Terdeteksi Boncos (HPP &gt; Offline)" headerBadge="Bantu Merchant Selamat">
    <div class="space-y-5">
        <div class="bg-[#FEF2F2] rounded-3xl border border-[#FECACA] p-5 text-xs text-[#991B1B]">
            Daftar seluruh menu merchant di mana Modal HPP melebihi Harga Offline saat ini. Gunakan daftar ini untuk edukasi proaktif via WhatsApp atau masuk melihat detail outlet di Customer 360°.
        </div>

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-3">
            @forelse ($boncosProducts as $prod)
                @php
                    $owner = $prod->businessProfile?->user;
                    $loss = max(0, (int) $prod->cached_hpp_idr - (int) $prod->offline_price_idr);
                @endphp
                <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex flex-wrap items-center justify-between gap-3">
                    <div class="min-w-0 space-y-0.5">
                        <div class="text-sm text-[#18181B]">{{ $prod->name }}</div>
                        <div class="text-xs text-[#71717A]">
                            Outlet: {{ $prod->businessProfile?->business_name_optional ?? '-' }}
                            · Owner: {{ $owner?->displayName() ?? '-' }} ({{ $owner?->formattedWhatsapp() ?? '-' }})
                        </div>
                        <div class="text-xs text-[#DC2626] tabular-nums">
                            Modal HPP @rupiah($prod->cached_hpp_idr) vs Harga Offline @rupiah($prod->offline_price_idr) (Rugi @rupiah($loss)/porsi)
                        </div>
                    </div>
                    @if ($owner)
                        <a href="{{ route('admin.merchants.show', ['user' => $owner, 'tab' => 'outlet']) }}"
                           class="h-9 px-3.5 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center shrink-0">
                            Lihat di Customer 360°
                        </a>
                    @endif
                </div>
            @empty
                <x-empty-state title="Tidak ada menu boncos ditemukan" description="Semua menu aktif merchant berada di margin positif." />
            @endforelse
        </div>

        <div>
            {{ $boncosProducts->links() }}
        </div>
    </div>
</x-layouts.admin>
