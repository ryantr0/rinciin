<x-layouts.admin title="Merchant & Multi-Profil Usaha" activeTab="merchants">
    <div x-data="{ auditAction: null }" class="space-y-5">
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
                <input type="text" name="q" value="{{ $searchQuery }}" placeholder="Cari nama, nomor WhatsApp, atau usaha..."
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

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            {{-- Left Merchant List --}}
            <div class="lg:col-span-8 space-y-3">
                @forelse ($merchants as $m)
                    @php
                        $boncosItems = $m->businessProfiles->flatMap->products->where('is_boncos', true)->count();
                        $isSelected = $inspectedUser && $inspectedUser->id === $m->id;
                    @endphp
                    <div class="bg-white rounded-2xl border {{ $isSelected ? 'border-2 border-[#EA580C]' : 'border-[#E4E4E7]' }} p-4 space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-4">
                                <div class="font-bold text-sm text-[#18181B]">{{ $m->displayName() }}</div>
                                <div class="text-xs text-[#71717A]">{{ $m->formattedWhatsapp() }}</div>
                            </div>
                            <div class="sm:col-span-4">
                                <div class="font-semibold text-xs sm:text-sm">{{ $m->businessProfiles->first()?->business_name_optional ?? 'Usaha Saya' }}</div>
                                <div class="text-[11px] text-[#71717A]">{{ $m->businessProfiles->count() }} Profil Usaha</div>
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
                            <a href="{{ route('admin.merchants.index', ['filter' => $filter, 'q' => $searchQuery, 'inspect' => $m->id]) }}"
                               class="h-9 px-3.5 rounded-xl text-xs font-bold inline-flex items-center {{ $isSelected ? 'bg-[#EA580C] text-white' : 'border border-[#E4E4E7] text-[#18181B]' }}">
                                {{ $isSelected ? 'Sedang Diinspeksi ->' : 'Buka Detail' }}
                            </a>
                            <form method="POST" action="{{ route('admin.merchants.impersonate', $m) }}">
                                @csrf
                                <button type="submit" class="h-9 px-3.5 rounded-xl border border-[#E4E4E7] hover:border-[#EA580C] text-xs font-semibold text-[#52525B] cursor-pointer">
                                    Mode Bantuan
                                </button>
                            </form>
                            <button type="button"
                                    @click="auditAction = { type: 'extend', userId: {{ $m->id }}, name: @js($m->displayName()), url: '{{ route('admin.merchants.extend', $m) }}', title: 'Perpanjang Pro Manual (+30 Hari)', buttonLabel: 'Perpanjang +30 Hari', danger: false }"
                                    class="h-9 px-3.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] text-xs font-bold text-[#C2410C] cursor-pointer">
                                Reset / +30 Hari
                            </button>
                        </div>
                    </div>
                @empty
                    <x-empty-state title="Merchant tidak ditemukan" description="Coba ubah filter atau kata kunci pencarian." />
                @endforelse

                <div>{{ $merchants->links() }}</div>
            </div>

            {{-- Right Merchant Inspector --}}
            @if ($inspectedUser)
                <div class="lg:col-span-4 bg-white rounded-3xl border-2 border-[#EA580C] p-5 space-y-4 sticky top-6">
                    <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">INSPEKTOR MERCHANT</span>
                    <div>
                        <h3 class="text-lg font-extrabold text-[#18181B]">{{ $inspectedUser->displayName() }}</h3>
                        <div class="text-xs text-[#71717A]">{{ $inspectedUser->formattedWhatsapp() }} · {{ $inspectedUser->email_optional ?: 'Tanpa email' }}</div>
                        <div class="mt-2">
                            <span class="inline-block px-3 py-1 rounded-full text-xs font-bold {{ $inspectedUser->isProActive() ? 'bg-[#EA580C] text-white' : 'bg-[#F4F4F5] text-[#52525B]' }}">
                                {{ $inspectedUser->isProActive() ? 'PRO UNLIMITED · s/d '.$inspectedUser->pro_expires_at?->translatedFormat('d M Y') : "GRATIS · Hitung {$inspectedUser->free_calc_used}/2" }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="text-[11px] font-bold uppercase text-[#71717A]">Profil Usaha Terdaftar ({{ $inspectedUser->businessProfiles->count() }})</div>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach ($inspectedUser->businessProfiles as $idx => $bp)
                                <div class="p-2.5 rounded-xl border {{ $idx === 0 ? 'border-[#EA580C] bg-[#FFF7ED]' : 'border-[#E4E4E7] bg-[#FAFAFA]' }} text-xs">
                                    <div class="font-bold truncate">{{ $bp->business_name_optional }}</div>
                                    <div class="text-[10px] text-[#71717A]">{{ $idx === 0 ? 'Profil Utama' : 'Cabang #'.($idx + 1) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    @if ($inspectedLedger)
                        <div class="space-y-2 text-xs">
                            <div class="text-[11px] font-bold uppercase text-[#71717A]">Ringkasan Data 4 Menu User</div>
                            <div class="p-3 rounded-xl bg-[#FAFAFA]">
                                <div class="font-bold">1. HITUNG CEPAT</div>
                                <div class="text-[#52525B]">{{ $inspectedUser->businessProfiles->first()?->priceCalculations->count() ?? 0 }} hitungan tersimpan</div>
                            </div>
                            <div class="p-3 rounded-xl {{ $inspectedLedger['boncos_products']->isNotEmpty() ? 'bg-[#FEF2F2] border border-[#FECACA] text-[#DC2626]' : 'bg-[#FAFAFA]' }}">
                                <div class="font-bold">2. PRODUK & HPP</div>
                                <div>{{ $inspectedUser->businessProfiles->first()?->products->count() ?? 0 }} Menu · {{ $inspectedLedger['boncos_products']->count() }} Alarm Boncos</div>
                            </div>
                            <div class="p-3 rounded-xl bg-[#FAFAFA]">
                                <div class="font-bold">3. PENJUALAN & REFUND (HARI INI)</div>
                                <div>{{ $inspectedLedger['total_porsi'] }} Porsi · Omzet @rupiah($inspectedLedger['omzet_masuk'])</div>
                            </div>
                            <div class="p-3 rounded-xl bg-[#FAFAFA]">
                                <div class="font-bold">4. ARUS KAS HARIAN</div>
                                <div>Saldo Kas Akhir: @rupiah($inspectedLedger['saldo_kas_akhir'])</div>
                            </div>
                        </div>
                    @endif

                    <div class="space-y-2 pt-2 border-t border-[#E4E4E7]">
                        <form method="POST" action="{{ route('admin.merchants.impersonate', $inspectedUser) }}">
                            @csrf
                            <button type="submit" class="w-full h-11 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs font-bold cursor-pointer">
                                Masuk Sebagai Merchant (Support)
                            </button>
                        </form>
                        <button type="button"
                                @click="auditAction = { type: 'extend', userId: {{ $inspectedUser->id }}, name: @js($inspectedUser->displayName()), url: '{{ route('admin.merchants.extend', $inspectedUser) }}', title: 'Perpanjang Pro Manual (+30 Hari)', buttonLabel: 'Perpanjang +30 Hari', danger: false }"
                                class="w-full h-10 rounded-xl border border-[#E4E4E7] text-xs font-bold text-[#18181B] cursor-pointer">
                            Perpanjang Pro Manual (+30 Hari)
                        </button>
                        <button type="button"
                                @click="auditAction = { type: 'reset', userId: {{ $inspectedUser->id }}, name: @js($inspectedUser->displayName()), url: '{{ route('admin.merchants.reset-quota', $inspectedUser) }}', title: 'Reset Kuota Gratis Semua Menu (0/2)', buttonLabel: 'Reset Kuota 0/2 Semua Menu', danger: false }"
                                class="w-full h-10 rounded-xl border border-[#E4E4E7] text-xs font-bold text-[#18181B] cursor-pointer">
                            Reset Kuota Gratis Semua Menu (0/2)
                        </button>
                        <button type="button"
                                @click="auditAction = { type: 'pdp', userId: {{ $inspectedUser->id }}, name: @js($inspectedUser->displayName()), url: '{{ route('admin.merchants.pdp-delete', $inspectedUser) }}', title: 'Hapus Akun & Data (Permintaan UU PDP)', buttonLabel: 'Hapus Permanen UU PDP', danger: true }"
                                class="w-full h-10 rounded-xl bg-[#FEF2F2] border border-[#FECACA] text-xs font-bold text-[#DC2626] cursor-pointer">
                            Hapus Akun & Data (Permintaan UU PDP)
                        </button>
                    </div>
                </div>
            @endif
        </div>

        {{-- GAP-13 Modal Alasan Audit Wajib --}}
        <div x-show="auditAction" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#18181B]/40 backdrop-blur-xs">
            <div @click.outside="auditAction = null" class="w-full max-w-md bg-white rounded-3xl border border-[#E4E4E7] p-6 space-y-4">
                <h3 class="font-extrabold text-lg" :class="auditAction?.danger ? 'text-[#DC2626]' : 'text-[#18181B]'" x-text="auditAction?.title"></h3>
                <p class="text-xs text-[#71717A]">Target Merchant: <strong x-text="auditAction?.name"></strong>. Catatan alasan akan tersimpan permanen di log audit admin.</p>
                <template x-if="auditAction">
                    <form method="POST" :action="auditAction.url" class="space-y-4">
                        @csrf
                        <template x-if="auditAction.type === 'pdp'">
                            <input type="hidden" name="_method" value="DELETE">
                        </template>
                        <div>
                            <label class="block text-xs font-bold mb-1">Alasan Audit (Wajib)</label>
                            <input type="text" name="reason_note" required placeholder="Contoh: Bantu cek selisih HPP / Mutasi QRIS terverifikasi" class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm outline-none focus:border-[#EA580C]">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="auditAction = null" class="h-10 px-4 rounded-xl border border-[#E4E4E7] text-xs font-semibold">Batal</button>
                            <button type="submit" :class="auditAction.danger ? 'bg-[#DC2626]' : 'bg-[#EA580C]'" class="h-10 px-5 rounded-xl text-white text-xs font-bold cursor-pointer" x-text="auditAction.buttonLabel"></button>
                        </div>
                    </form>
                </template>
            </div>
        </div>
    </div>
</x-layouts.admin>
