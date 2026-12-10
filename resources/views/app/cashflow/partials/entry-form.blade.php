@php
    $platformOptions = $platformOptions ?? \App\Models\CashflowEntry::platformOptions();
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $defaultStoreId = (int) old('business_profile_id', $targetStore?->id ?? $storesList->first()?->id ?? 0);
@endphp
<div :class="entryType === 'masuk' ? 'bg-[#DCFCE7] border-[#16A34A]' : 'bg-[#FEE2E2] border-[#DC2626]'"
     class="rounded-2xl border-2 p-4 sm:p-5 space-y-4 transition-colors"
     x-data="{
         formStoreId: {{ $defaultStoreId }},
         entryType: '{{ old('entry_type', 'keluar') }}',
         expenseCategory: '{{ old('expense_category', 'operational') }}',
         platformCode: '{{ old('platform_code', 'offline') }}',
         unitChoice: '{{ old('unit_choice', '') }}',
         amount: {{ (int) old('amount_idr', 0) }}
     }">
    <div class="flex items-center justify-between gap-2">
        <h2 class="font-normal text-base text-[#18181B]">Input Arus Kas</h2>
        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-[#FFF7ED] text-[#C2410C] border border-[#FED7AA]">Masuk &amp; Keluar</span>
    </div>

    <form method="POST" action="{{ route('app.cashflow.store') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="business_profile_id" :value="formStoreId">
        <input type="hidden" name="entry_type" :value="entryType">
        <input type="hidden" name="expense_category" :value="expenseCategory">
        <input type="hidden" name="platform_code" :value="platformCode">

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label for="cashflow-input-date" class="block text-xs font-normal text-[#18181B] mb-1.5">Tanggal Transaksi</label>
                <input id="cashflow-input-date"
                       type="date"
                       name="cash_date"
                       value="{{ old('cash_date', $date->toDateString()) }}"
                       max="{{ now()->toDateString() }}"
                       required
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] tabular-nums outline-none focus:border-[#EA580C]">
            </div>
            <x-time-input name="transacted_time" id="cashflow-input-time" label="Jam Transaksi" :value="old('transacted_time')" />
        </div>

        @if ($storesCount > 0)
            <div>
                <label class="block text-xs font-normal text-[#18181B] mb-1.5">Pilih Toko</label>
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Pilih Toko Arus Kas Form">
                    @foreach ($storesList as $st)
                        <button type="button"
                                role="tab"
                                @click="formStoreId = {{ $st->id }}"
                                :class="Number(formStoreId) === {{ $st->id }} ? 'bg-[#EA580C] text-white border-[#EA580C]' : 'bg-[#FAFAFA] text-[#52525B] border-[#E4E4E7] hover:border-[#EA580C]/50'"
                                class="h-9 px-3 rounded-full border text-xs font-normal transition cursor-pointer">
                            {{ $st->business_name_optional }}
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <div>
            <label class="block text-xs font-normal text-[#18181B] mb-1.5">1. Jenis Transaksi</label>
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" @click="entryType = 'masuk'"
                        :class="entryType === 'masuk' ? 'bg-white border-2 border-[#16A34A] text-[#15803D]' : 'bg-white/60 border border-[#E4E4E7] text-[#52525B]'"
                        class="h-12 rounded-full font-normal text-sm transition cursor-pointer">
                    (+) Uang Masuk
                </button>
                <button type="button" @click="entryType = 'keluar'"
                        :class="entryType === 'keluar' ? 'bg-white border-2 border-[#DC2626] text-[#DC2626]' : 'bg-white/60 border border-[#E4E4E7] text-[#52525B]'"
                        class="h-12 rounded-full font-normal text-sm transition cursor-pointer">
                    (-) Uang Keluar
                </button>
            </div>
        </div>

        <div x-show="entryType === 'keluar'" x-collapse>
            <label class="block text-xs font-normal text-[#18181B] mb-1.5">Keperluan Uang Keluar</label>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" @click="expenseCategory = 'operational'"
                        :class="expenseCategory === 'operational' ? 'bg-white border-2 border-[#DC2626] text-[#DC2626]' : 'bg-white/60 border border-[#E4E4E7] text-[#52525B]'"
                        class="px-3 py-2.5 rounded-xl text-xs font-normal text-left cursor-pointer">
                    Operasional / Gas / Lainnya
                    <span class="block text-[10px] font-normal text-[#71717A]">Pengeluaran operasional</span>
                </button>
                <button type="button" @click="expenseCategory = 'cogs_purchase'"
                        :class="expenseCategory === 'cogs_purchase' ? 'bg-white border-2 border-[#DC2626] text-[#DC2626]' : 'bg-white/60 border border-[#E4E4E7] text-[#52525B]'"
                        class="px-3 py-2.5 rounded-xl text-xs font-normal text-left cursor-pointer">
                    Belanja Bahan Baku / Stok
                    <span class="block text-[10px] font-normal text-[#71717A]">Belanja bahan &amp; stok</span>
                </button>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label class="text-xs font-normal text-[#18181B]">2. Pilih Platform / Sumber</label>
                <span class="text-[11px] font-normal text-[#71717A]">Pilih salah satu</span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach ($platformOptions as $opt)
                    <button type="button"
                            @click="platformCode = '{{ $opt['code'] }}'"
                            :class="platformCode === '{{ $opt['code'] }}' ? 'border-2 border-[#EA580C] bg-[#FFF7ED] text-[#C2410C]' : 'border border-[#E4E4E7] bg-white text-[#18181B] hover:border-[#FED7AA]'"
                            class="h-11 px-2.5 rounded-xl flex items-center gap-2 transition cursor-pointer text-left">
                        <span class="rinciin-logo-plate w-6 h-6 rounded-md bg-white border border-[#E4E4E7] flex items-center justify-center shrink-0">
                            <img src="{{ $opt['logo'] }}" alt="{{ $opt['name'] }}" class="w-4 h-4 object-contain">
                        </span>
                        <span class="text-xs font-normal truncate">{{ $opt['name'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="space-y-3">
            <div>
                <label for="cashflow-input-description"
                       class="block text-[13px] font-medium text-[#18181B] mb-1.5"
                       x-text="entryType === 'masuk' ? '3. Nama Pemasukan' : '3. Nama Pengeluaran'">3. Nama Pengeluaran</label>
                <input id="cashflow-input-description"
                       type="text" name="description" required value="{{ old('description') }}"
                       :class="entryType === 'masuk' ? 'border-[#16A34A]' : 'border-[#DC2626]'"
                       class="w-full h-11 px-3.5 rounded-xl border bg-white text-sm font-normal outline-none">
            </div>
            <div>
                <label for="cashflow-input-notes" class="block text-[13px] font-medium text-[#18181B] mb-1.5">Deskripsi (Opsional)</label>
                <textarea id="cashflow-input-notes"
                          name="notes"
                          rows="2"
                          maxlength="500"
                          class="w-full px-3.5 py-2.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] outline-none focus:border-[#EA580C]">{{ old('notes') }}</textarea>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label for="cashflow-input-qty" class="block text-[13px] font-medium text-[#18181B] mb-1.5">4. Kuantitas / Qty (Opsional)</label>
                <input id="cashflow-input-qty" type="number" name="qty" step="0.01" min="0.01" value="{{ old('qty') }}"
                       class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-medium tabular-nums outline-none focus:border-[#EA580C]">
            </div>
            <div>
                <label for="cashflow-input-unit" class="block text-[13px] font-medium text-[#18181B] mb-1.5">Jenis Satuan (Opsional)</label>
                <select id="cashflow-input-unit" name="unit_choice" x-model="unitChoice" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal outline-none focus:border-[#EA580C]">
                    <option value="">Tanpa Satuan (Opsional)</option>
                    @foreach ($units as $unit)
                        <option value="{{ $unit->name }}">{{ $unit->name }}</option>
                    @endforeach
                    <option value="Lainnya">Lainnya (Ketik Sendiri)</option>
                </select>
            </div>
        </div>

        <div x-show="unitChoice === 'Lainnya'" x-cloak>
            <label class="block text-xs font-medium text-[#C2410C] mb-1">Nama Satuan Manual</label>
            <input type="text" name="custom_unit_name" :required="unitChoice === 'Lainnya'" value="{{ old('custom_unit_name') }}"
                   class="w-full h-11 px-3.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] text-sm font-normal outline-none">
        </div>

        <div>
            <label class="block text-[13px] font-medium text-[#18181B] mb-1.5">5. Nominal Transaksi (Input Manual)</label>
            <div class="rinciin-input-group flex items-center h-11 rounded-xl border bg-white overflow-hidden"
                 :class="entryType === 'keluar' ? 'border-[#DC2626]' : 'border-[#16A34A]'">
                <span class="rinciin-input-addon px-3.5 h-full bg-[#F4F4F5] text-xs font-medium text-[#52525B] flex items-center border-r border-[#E4E4E7]">Rp</span>
                <input type="number" name="amount_idr" x-model.number="amount" min="100" required
                       :class="entryType === 'keluar' ? 'text-[#DC2626]' : 'text-[#15803D]'"
                       class="w-full h-full px-3 bg-white text-sm sm:text-[15px] font-medium tabular-nums outline-none">
            </div>
        </div>

        <button type="submit"
                :class="entryType === 'masuk' ? 'bg-[#16A34A] hover:bg-[#15803D]' : 'bg-[#DC2626] hover:bg-[#B91C1C]'"
                class="w-full h-11 rounded-xl text-white font-medium text-sm transition cursor-pointer">
            <span x-text="entryType === 'masuk' ? '+ Simpan Uang Masuk' : '- Simpan Uang Keluar'"></span>
        </button>
        @if (!($isPro ?? true))
            <div class="text-center text-xs font-medium text-[#71717A]">
                Sisa {{ $remainingCashflowQuota ?? 0 }}x input gratis Arus Kas sebelum paket Pro
            </div>
        @endif
    </form>
</div>
