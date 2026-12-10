<x-layouts.admin title="Kelola Satuan Standar Kas & Bahan" activeTab="units" headerTitle="Manajemen Satuan Standar & Usulan Merchant" :backUrl="route('admin.pricing.index')">
    <div class="space-y-6">
        @if (auth('admin')->user()?->isSuperadmin())
            <form method="POST" action="{{ route('admin.pricing.units.store') }}" class="bg-white rounded-3xl border border-[#E4E4E7] p-5 flex flex-wrap items-end gap-3">
                @csrf
                <div class="flex-1 min-w-[220px] space-y-1">
                    <label for="new_unit_name" class="block text-xs text-[#52525B]">Tambah Satuan Standar Baru</label>
                    <input id="new_unit_name" type="text" name="name" required class="w-full h-10 px-3.5 rounded-xl bg-[#FAFAFA] border border-[#E4E4E7] text-sm">
                </div>
                <button type="submit" class="h-10 px-5 rounded-xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-xs cursor-pointer">
                    + Simpan Satuan
                </button>
            </form>
        @endif

        @if ($customUnitCandidates->isNotEmpty())
            <div class="bg-[#FFF7ED] rounded-3xl border border-[#FED7AA] p-5 space-y-3">
                <h2 class="text-base font-normal text-[#C2410C]">Kandidat Satuan Baru dari Ketikan Merchant ({{ $customUnitCandidates->count() }})</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach ($customUnitCandidates as $cand)
                        <form method="POST" action="{{ route('admin.pricing.units.promote') }}" class="inline-flex items-center gap-2 bg-white px-3.5 py-2 rounded-2xl border border-[#FED7AA] text-xs">
                            @csrf
                            <input type="hidden" name="unit_name" value="{{ $cand->unit_name }}">
                            <span class="text-[#18181B]">{{ $cand->unit_name }}</span>
                            <span class="text-[#71717A] tabular-nums">({{ $cand->total }}x dipakai)</span>
                            @if (auth('admin')->user()?->isSuperadmin())
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-[#EA580C] text-white cursor-pointer">Promosikan</button>
                            @endif
                        </form>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="text-base font-normal text-[#18181B]">Daftar Satuan Terdaftar ({{ $units->count() }})</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach ($units as $u)
                    <div class="p-3.5 rounded-2xl border {{ $u->is_active ? 'bg-[#FAFAFA] border-[#E4E4E7]' : 'bg-[#FEF2F2] border-[#FECACA]' }} flex items-center justify-between gap-2 text-xs">
                        <div>
                            <div class="text-sm text-[#18181B]">
                                {{ $u->name }}
                                @if ($u->is_core)
                                    <span class="px-2 py-0.5 rounded-full bg-[#FFF7ED] border border-[#FED7AA] text-[10px] text-[#C2410C]">Inti</span>
                                @endif
                            </div>
                            <div class="text-[#71717A] tabular-nums">{{ $unitUsage[$u->name] ?? 0 }}x tercatat di Arus Kas</div>
                        </div>
                        @if (auth('admin')->user()?->isSuperadmin())
                            <form method="POST" action="{{ route('admin.pricing.units.toggle', $u) }}">
                                @csrf
                                <button type="submit" class="h-8 px-3 rounded-xl bg-white border border-[#E4E4E7] hover:border-[#EA580C] text-xs cursor-pointer">
                                    {{ $u->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.admin>
