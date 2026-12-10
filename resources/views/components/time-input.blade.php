@props([
    'name' => 'sale_time',
    'id' => null,
    'label' => 'Jam Transaksi',
    'value' => null,
    'liveDefault' => true,
])
@php
    $inputId = $id ?? 'time-input-'.str_replace('_', '-', $name).'-'.substr(md5($name.($label ?? '')), 0, 6);
    $initialValue = is_string($value) && trim($value) !== '' ? substr(trim($value), 0, 5) : '';
@endphp
<div x-data="{
        val: @js($initialValue),
        touched: @js($initialValue !== '' || ! $liveDefault),
        timerId: null,
        currentHhMm() {
            const now = new Date();
            return `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
        },
        setToNow() {
            this.val = this.currentHhMm();
            this.touched = true;
        },
        init() {
            if (! this.touched && this.val === '') {
                this.val = this.currentHhMm();
                this.timerId = setInterval(() => {
                    if (! this.touched) {
                        this.val = this.currentHhMm();
                    }
                }, 15000);
            }
        },
        destroy() {
            if (this.timerId) clearInterval(this.timerId);
        }
     }">
    <div class="flex items-center justify-between gap-2 mb-1.5">
        <label for="{{ $inputId }}" class="block text-xs font-normal text-[#18181B]">{{ $label }}</label>
        <button type="button"
                @click="setToNow()"
                class="text-[11px] font-normal text-[#EA580C] hover:underline cursor-pointer">
            Pakai jam sekarang
        </button>
    </div>
    <div class="flex items-center gap-2">
        <input id="{{ $inputId }}"
               type="time"
               name="{{ $name }}"
               x-model="val"
               @focus="touched = true"
               @input="touched = true"
               required
               class="w-full h-11 px-3.5 rounded-xl border border-[#E4E4E7] bg-white text-sm font-normal text-[#18181B] tabular-nums outline-none focus:border-[#EA580C]">
    </div>
</div>
