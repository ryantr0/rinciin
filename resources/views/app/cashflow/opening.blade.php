@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 1 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
    $defaultStoreId = (int) old('business_profile_id', $targetStore?->id ?? $storesList->first()?->id ?? 0);
    $balancesMap = $openingByStore ?? [];
@endphp
<x-layouts.app title="Atur Saldo Kas Awal" activeMenu="cashflow" headerTitle="Atur Saldo Kas Awal" :backUrl="route('app.cashflow.index', array_merge(['date' => $date->toDateString()], $tokoQuery))" :headerBadge="$date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             formStoreId: {{ $defaultStoreId }},
             balances: @js($balancesMap),
             selectStore(id) {
                 this.formStoreId = Number(id);
                 const info = this.balances[this.formStoreId] || { opening_balance_idr: 0 };
                 window.dispatchEvent(new CustomEvent('rinciin-set-rupiah', {
                     detail: { name: 'opening_balance_idr', value: parseInt(info.opening_balance_idr || 0, 10) }
                 }));
             }
         }">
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
                <input type="hidden" name="business_profile_id" :value="formStoreId">

                @if ($storesCount > 0)
                    <div class="space-y-1.5">
                        <label class="block text-[13px] font-medium text-[#18181B]">Pilih Toko</label>
                        <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Saldo Awal">
                            @foreach ($storesList as $st)
                                <button type="button"
                                        role="tab"
                                        @click="selectStore({{ $st->id }})"
                                        :class="Number(formStoreId) === {{ $st->id }} ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                        class="h-9 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                                    {{ $st->business_name_optional }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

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
