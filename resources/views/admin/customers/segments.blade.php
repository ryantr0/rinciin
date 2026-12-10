<x-layouts.admin title="Segmen & Prospek Konversi" activeTab="segments" headerTitle="Funnel Aktivasi & Daftar Prospek Hangat" :backUrl="route('admin.merchants.index')">
    <div class="space-y-6">
        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Funnel Aktivasi Produk Merchant</h2>
            @php $base = max(1, $funnel['registered']); @endphp
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                    <div class="text-xs text-[#71717A]">1. Daftar Akun</div>
                    <div class="text-2xl tabular-nums text-[#18181B]">{{ number_format($funnel['registered']) }}</div>
                    <div class="text-[11px] text-[#71717A]">100% basis</div>
                </div>
                <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                    <div class="text-xs text-[#71717A]">2. Buat Menu Asli</div>
                    <div class="text-2xl tabular-nums text-[#18181B]">{{ number_format($funnel['created_menu']) }}</div>
                    <div class="text-[11px] text-[#C2410C]">{{ round(($funnel['created_menu'] / $base) * 100, 1) }}% dari pendaftar</div>
                </div>
                <div class="p-4 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] space-y-1">
                    <div class="text-xs text-[#71717A]">3. Aktif Fitur / Kas</div>
                    <div class="text-2xl tabular-nums text-[#18181B]">{{ number_format($funnel['active_feature']) }}</div>
                    <div class="text-[11px] text-[#C2410C]">{{ round(($funnel['active_feature'] / $base) * 100, 1) }}% dari pendaftar</div>
                </div>
                <div class="rinciin-orange-card rounded-2xl p-4 text-white space-y-1">
                    <div class="text-xs text-white/85">4. Pelanggan Pro Aktif</div>
                    <div class="text-2xl tabular-nums">{{ number_format($funnel['pro_active']) }}</div>
                    <div class="text-[11px] text-white/90">{{ round(($funnel['pro_active'] / $base) * 100, 1) }}% konversi Pro</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-normal text-[#18181B]">Mentok Kuota Gratis {{ $quotaLimit }}/{{ $quotaLimit }} (Prospek Hot)</h2>
                    <a href="{{ route('admin.merchants.index', ['filter' => 'quota_full']) }}" class="text-xs text-[#EA580C] hover:underline">Lihat Semua ›</a>
                </div>
                <div class="space-y-2">
                    @forelse ($exhaustedUsers as $u)
                        <div class="p-3.5 rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.merchants.show', $u) }}" class="text-sm text-[#18181B] hover:text-[#EA580C] truncate block">{{ $u->displayName() }}</a>
                                <div class="text-[11px] text-[#71717A]">{{ $u->formattedWhatsapp() }} · Kuota {{ $u->maxFreeQuotaUsed() }}/{{ $quotaLimit }}</div>
                            </div>
                            <a href="{{ route('admin.merchants.show', ['user' => $u, 'tab' => 'crm']) }}" class="h-8 px-3 rounded-xl bg-[#EA580C] text-white text-xs inline-flex items-center shrink-0">Follow-up CRM</a>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Belum ada akun gratis yang mencapai batas kuota.</div>
                    @endforelse
                </div>
            </div>

            <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-normal text-[#18181B]">Pro Berakhir &lt;= 5 Hari (Risiko Churn)</h2>
                    <a href="{{ route('admin.merchants.index', ['filter' => 'expiring']) }}" class="text-xs text-[#EA580C] hover:underline">Lihat Semua ›</a>
                </div>
                <div class="space-y-2">
                    @forelse ($expiringUsers as $u)
                        <div class="p-3.5 rounded-2xl bg-[#FFF7ED] border border-[#FED7AA] flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <a href="{{ route('admin.merchants.show', $u) }}" class="text-sm text-[#18181B] hover:text-[#EA580C] truncate block">{{ $u->displayName() }}</a>
                                <div class="text-[11px] text-[#C2410C]">{{ $u->formattedWhatsapp() }} · Sisa {{ $u->pro_expires_at?->diffForHumans() }}</div>
                            </div>
                            <form method="POST" action="{{ route('admin.reminder.wa', $u) }}">
                                @csrf
                                <button type="submit" class="h-8 px-3 rounded-xl bg-[#EA580C] text-white text-xs cursor-pointer shrink-0">Ingatkan WA</button>
                            </form>
                        </div>
                    @empty
                        <div class="text-xs text-[#71717A]">Tidak ada pelanggan Pro yang hampir berakhir.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-layouts.admin>
