<x-layouts.admin title="Merchant & Multi-Profil Usaha" activeTab="merchants">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-xl sm:text-2xl font-extrabold text-[#18181B]">Merchant & Multi-Profil Usaha</h1>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-white border border-[#E4E4E7]">{{ $counts['semua'] }} Pemilik · {{ $counts['outlets'] }} Usaha</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">{{ $counts['boncos'] }} Deteksi Boncos</span>
                <a href="{{ route('admin.billing.index', ['status' => 'pending']) }}" class="h-10 px-4 rounded-xl bg-[#EA580C] text-white text-xs font-bold inline-flex items-center">Kelola QRIS Pending</a>
            </div>
        </div>

        {{-- Search & Filter Pills --}}
        <form method="GET" action="{{ route('admin.merchants.index') }}" class="bg-white rounded-2xl border border-[#E4E4E7] p-3 flex flex-wrap items-center justify-between gap-3">
            <div class="flex-1 min-w-[220px]">
                <input type="text" name="q" value="{{ $searchQuery }}"
                       class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm outline-none focus:border-[#EA580C]">
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-bold">
                <a href="{{ route('admin.merchants.index', ['filter' => 'semua']) }}" class="px-3.5 py-2 rounded-full {{ $filter === 'semua' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Semua ({{ $counts['semua'] }})</a>
                <a href="{{ route('admin.merchants.index', ['filter' => 'pro']) }}" class="px-3.5 py-2 rounded-full {{ $filter === 'pro' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Pro Aktif ({{ $counts['pro'] }})</a>
                <a href="{{ route('admin.merchants.index', ['filter' => 'free']) }}" class="px-3.5 py-2 rounded-full {{ $filter === 'free' ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">Gratis 2x ({{ $counts['free'] }})</a>
                <a href="{{ route('admin.merchants.index', ['filter' => 'boncos']) }}" class="px-3.5 py-2 rounded-full {{ $filter === 'boncos' ? 'bg-[#DC2626] text-white' : 'bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA]' }}">Alarm Boncos ({{ $counts['boncos'] }})</a>
                <a href="{{ route('admin.merchants.export') }}" class="px-3.5 py-2 rounded-full bg-white border border-[#E4E4E7] text-[#18181B]">Export CSV</a>
            </div>
        </form>

        @if (($acquisitionBreakdown ?? collect())->isNotEmpty())
            <div class="bg-white rounded-2xl border border-[#E4E4E7] p-3.5 flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold text-[#71717A] mr-1">Sumber Kenal Rinciin:</span>
                @foreach ($acquisitionBreakdown as $acq)
                    <span class="px-2.5 py-1 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[#C2410C] font-semibold">
                        {{ $acq['label'] }} ({{ $acq['count'] }})
                    </span>
                @endforeach
            </div>
        @endif

        <div class="space-y-3">
            @forelse ($merchants as $m)
                @php
                    $boncosItems = $m->businessProfiles->flatMap->products->where('is_boncos', true)->count();
                @endphp
                <div class="bg-white rounded-2xl border border-[#E4E4E7] p-4 space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <div class="sm:col-span-4">
                            <div class="font-bold text-sm text-[#18181B]">{{ $m->displayName() }}</div>
                            <div class="text-xs text-[#71717A]">{{ $m->formattedWhatsapp() }}</div>
                        </div>
                        <div class="sm:col-span-4">
                            <div class="font-semibold text-xs sm:text-sm">{{ $m->businessProfiles->first()?->business_name_optional ?? 'Usaha Saya' }}</div>
                            <div class="text-[11px] text-[#71717A]">{{ $m->businessProfiles->count() }} Profil Usaha · Sumber: {{ $m->acquisitionSourceLabel() }}</div>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $m->isProActive() ? 'bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]' : 'bg-[#F4F4F5] text-[#52525B]' }}">
                                {{ $m->isProActive() ? 'Pro Aktif' : "Gratis {$m->free_calc_used}/2" }}
                            </span>
                        </div>
                        <div class="sm:col-span-2 text-xs font-bold {{ $boncosItems > 0 ? 'text-[#DC2626]' : 'text-[#52525B]' }}">
                            {{ $boncosItems > 0 ? "{$boncosItems} Boncos" : 'Aman' }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-[#F4F4F5]">
                        <a href="{{ route('admin.merchants.show', $m) }}"
                           class="h-9 px-3.5 rounded-xl text-xs font-bold inline-flex items-center border border-[#E4E4E7] hover:border-[#EA580C] text-[#18181B]">
                            Buka Detail ->
                        </a>
                        <form method="POST" action="{{ route('admin.merchants.impersonate', $m) }}">
                            @csrf
                            <button type="submit" class="h-9 px-3.5 rounded-xl border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-semibold text-[#52525B] cursor-pointer">
                                Mode Bantuan
                            </button>
                        </form>
                        <a href="{{ route('admin.merchants.action', [$m, 'extend']) }}"
                           class="h-9 px-3.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] text-xs font-bold text-[#C2410C] inline-flex items-center">
                            Reset / +30 Hari
                        </a>
                    </div>
                </div>
            @empty
                <x-empty-state title="Merchant tidak ditemukan" description="Coba ubah filter atau kata kunci pencarian." />
            @endforelse

            <div>{{ $merchants->links() }}</div>
        </div>
    </div>
</x-layouts.admin>
