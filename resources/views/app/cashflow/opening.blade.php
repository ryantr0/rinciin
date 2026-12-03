<x-layouts.app title="Atur Saldo Kas Awal" activeMenu="cashflow" headerTitle="Atur Saldo Kas Awal" :backUrl="route('app.cashflow.index', ['date' => $date->toDateString()])" :headerBadge="$date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5">
        <div class="bg-white rounded-3xl border border-[#FED7AA] p-5 sm:p-6 space-y-4">
            <h2 class="font-normal text-lg text-[#18181B]">Atur Saldo Kas Awal</h2>
            <p class="text-xs text-[#71717A] leading-relaxed">
                {{ $summary['is_opening_manual_override'] ? 'Tanggal ini memakai angka saldo awal yang Anda atur manual.' : 'Saat ini otomatis meneruskan Saldo Kas Akhir hari kemarin.' }}
            </p>

            <form method="POST" action="{{ route('app.cashflow.opening.update') }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Saldo Kas Awal?"
                  data-swal-text="Saldo kas awal tanggal {{ $date->translatedFormat('d M Y') }} akan diperbarui sesuai input Anda."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                <input type="hidden" name="cash_date" value="{{ $date->toDateString() }}">

                <div>
                    <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">Nominal Saldo Awal ({{ $date->translatedFormat('d M Y') }})</label>
                    <x-rupiah-input name="opening_balance_idr" :value="old('opening_balance_idr', $summary['opening_balance_idr'])" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Saldo Kas Awal
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
