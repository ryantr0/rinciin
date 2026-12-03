<x-layouts.app title="Hapus Catatan Arus Kas" activeMenu="cashflow" headerTitle="Hapus Catatan Arus Kas" :backUrl="route('app.cashflow.index', ['date' => $entry->cash_date->toDateString()])" :headerBadge="$entry->cash_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FECACA] p-6 space-y-4">
            <span class="inline-block px-2.5 py-0.5 rounded-full bg-[#FEF2F2] text-[#DC2626] border border-[#FECACA] text-[11px] font-normal">KONFIRMASI HAPUS</span>
            <h2 class="font-normal text-lg text-[#DC2626]">Hapus Catatan Arus Kas?</h2>
            <div class="rounded-2xl bg-[#FAFAFA] border border-[#E4E4E7] p-4 space-y-1 text-sm">
                <div class="font-normal text-[#18181B]">{{ $entry->description }}</div>
                <div class="text-xs text-[#71717A]">
                    {{ $entry->formattedQty() }} {{ $entry->unit_name }} · {{ $entry->platformLabel() }} ·
                    <span class="font-normal {{ $entry->entry_type->value === 'masuk' ? 'text-[#16A34A]' : 'text-[#DC2626]' }}">
                        {{ $entry->entry_type->value === 'masuk' ? '+' : '-' }}@rupiah($entry->amount_idr)
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('app.cashflow.destroy', $entry) }}"
                  data-swal-confirm="delete"
                  data-swal-title="Hapus Catatan Arus Kas?"
                  data-swal-text="Catatan {{ $entry->description }} akan dihapus dari riwayat kas Anda."
                  data-swal-confirm-text="Ya, Hapus">
                @csrf
                @method('DELETE')
                <button type="submit" class="w-full h-12 rounded-2xl bg-[#DC2626] hover:bg-[#B91C1C] text-white font-normal text-sm transition cursor-pointer">
                    Ya, Hapus Catatan Kas
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
