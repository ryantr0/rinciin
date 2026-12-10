@php
    $standardUnitNames = $units->pluck('name')->all();
    $currentUnit = trim((string) old('unit_name', $entry->unit_name ?? ''));
    $isCustomInitial = $currentUnit !== '' && ! in_array($currentUnit, $standardUnitNames, true);
    $initialChoice = $currentUnit === '' ? '' : ($isCustomInitial ? 'Lainnya' : $currentUnit);
@endphp
<x-layouts.app title="Ubah Catatan Arus Kas" activeMenu="cashflow" headerTitle="Ubah Catatan Arus Kas" :backUrl="route('app.cashflow.index', ['date' => $entry->cash_date->toDateString()])" :headerBadge="$entry->cash_date->translatedFormat('d M Y')">
    <div class="max-w-lg mx-auto space-y-5"
         x-data="{
             entryType: @js(old('entry_type', $entry->entry_type->value)),
             expenseCategory: @js(old('expense_category', $entry->expense_category->value === 'cogs_purchase' ? 'cogs_purchase' : 'operational')),
             platformCode: @js(old('platform_code', $entry->platform_code ?? 'offline')),
             unitChoice: @js($initialChoice),
             customUnit: @js($isCustomInitial ? $currentUnit : ''),
             get effectiveUnitName() {
                 return this.unitChoice === 'Lainnya' ? (this.customUnit || '').trim() : this.unitChoice;
             }
         }">

        <div class="bg-white rounded-3xl border border-[#E4E4E7] p-5 sm:p-6 space-y-4">
            <h2 class="font-normal text-lg text-[#18181B]">Ubah Catatan Arus Kas</h2>

            <form method="POST" action="{{ route('app.cashflow.update', $entry) }}"
                  data-swal-confirm="edit"
                  data-swal-title="Simpan Perubahan Arus Kas?"
                  data-swal-text="Nominal dan keterangan catatan arus kas ini akan diperbarui."
                  data-swal-confirm-text="Ya, Simpan"
                  class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="entry_type" :value="entryType">
                <input type="hidden" name="expense_category" :value="expenseCategory">
                <input type="hidden" name="platform_code" :value="platformCode">
                <input type="hidden" name="unit_name" :value="effectiveUnitName">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="cashflow-edit-date" class="block text-xs font-normal text-[#18181B] mb-1.5">Tanggal Transaksi</label>
                        <input id="cashflow-edit-date"
                               type="date"
                               name="cash_date"
                               value="{{ old('cash_date', $entry->cash_date->toDateString()) }}"
                               max="{{ now()->toDateString() }}"
                               required
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] tabular-nums focus:border-[#EA580C] outline-none">
                    </div>
                    <x-time-input name="transacted_time" id="cashflow-edit-time" label="Jam Transaksi" :value="old('transacted_time', $entry->resolvedTimeLabel() !== '-' ? $entry->resolvedTimeLabel() : null)" :liveDefault="false" />
                </div>

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Jenis Transaksi</label>
                    <div class="grid grid-cols-2 gap-2.5">
                        <button type="button" @click="entryType = 'masuk'"
                                :class="entryType === 'masuk' ? 'bg-[#F0FDF4] border-2 border-[#16A34A] text-[#15803D]' : 'bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B]'"
                                class="h-11 rounded-full font-normal text-sm transition cursor-pointer">
                            (+) Uang Masuk
                        </button>
                        <button type="button" @click="entryType = 'keluar'"
                                :class="entryType === 'keluar' ? 'bg-[#FEF2F2] border-2 border-[#DC2626] text-[#DC2626]' : 'bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B]'"
                                class="h-11 rounded-full font-normal text-sm transition cursor-pointer">
                            (-) Uang Keluar
                        </button>
                    </div>
                </div>

                <div x-show="entryType === 'keluar'" x-collapse>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Keperluan Uang Keluar</label>
                    <div class="grid grid-cols-2 gap-2">
                        <button type="button" @click="expenseCategory = 'operational'"
                                :class="expenseCategory === 'operational' ? 'bg-[#FEF2F2] border-2 border-[#DC2626] text-[#DC2626]' : 'bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]'"
                                class="px-3 py-2.5 rounded-xl text-xs font-normal text-left cursor-pointer">
                            Operasional / Gas / Lainnya
                            <span class="block text-[10px] font-normal text-[#71717A]">Memotong Kas &amp; Laba</span>
                        </button>
                        <button type="button" @click="expenseCategory = 'cogs_purchase'"
                                :class="expenseCategory === 'cogs_purchase' ? 'bg-[#FEF2F2] border-2 border-[#DC2626] text-[#DC2626]' : 'bg-[#FAFAFA] border border-[#E4E4E7] text-[#52525B]'"
                                class="px-3 py-2.5 rounded-xl text-xs font-normal text-left cursor-pointer">
                            Belanja Bahan Baku / Stok
                            <span class="block text-[10px] font-normal text-[#71717A]">Memotong Kas Riil saja</span>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Platform / Sumber</label>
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
                        <label for="cashflow-edit-description"
                               class="block text-xs font-normal text-[#18181B] mb-1.5"
                               x-text="entryType === 'masuk' ? 'Nama Pemasukan' : 'Nama Pengeluaran'">Nama Pengeluaran</label>
                        <input id="cashflow-edit-description" type="text" name="description" required value="{{ old('description', $entry->description) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-normal focus:border-[#EA580C] outline-none">
                    </div>
                    <div>
                        <label for="cashflow-edit-notes" class="block text-xs font-normal text-[#18181B] mb-1.5">Deskripsi (Opsional)</label>
                        <textarea id="cashflow-edit-notes"
                                  name="notes"
                                  rows="2"
                                  maxlength="500"
                                  class="w-full px-3.5 py-2.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] focus:border-[#EA580C] outline-none">{{ old('notes', $entry->notes) }}</textarea>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="cashflow-edit-qty" class="block text-xs font-normal text-[#18181B] mb-1.5">Kuantitas / Qty (Opsional)</label>
                        <input id="cashflow-edit-qty" type="number" name="qty" step="0.01" min="0.01" value="{{ old('qty', $entry->qty) }}"
                               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] text-sm font-medium tabular-nums focus:border-[#EA580C] outline-none">
                    </div>
                    <div>
                        <label for="cashflow-edit-unit" class="block text-xs font-normal text-[#18181B] mb-1.5">Jenis Satuan (Opsional)</label>
                        <select id="cashflow-edit-unit" x-model="unitChoice" class="w-full h-11 px-3 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal outline-none focus:border-[#EA580C]">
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
                    <input type="text" x-model="customUnit" :required="unitChoice === 'Lainnya'"
                           class="w-full h-11 px-3.5 rounded-xl border border-[#FED7AA] bg-[#FFF7ED] text-sm font-normal outline-none">
                </div>

                <div>
                    <label class="block text-xs font-normal text-[#18181B] mb-1.5">Nominal (Rp)</label>
                    <x-rupiah-input name="amount_idr" :value="old('amount_idr', $entry->amount_idr)" required />
                </div>

                <button type="submit" class="w-full h-12 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white font-normal text-sm transition cursor-pointer">
                    Simpan Perubahan Arus Kas
                </button>
            </form>
        </div>
    </div>
</x-layouts.app>
