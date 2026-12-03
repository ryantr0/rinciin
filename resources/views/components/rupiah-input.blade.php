@props([
    'name',
    'value' => 0,
    'placeholder' => '',
    'required' => false,
    'accent' => 'orange',
])
@php
    $numeric = (int) old($name, $value);
    $borderClass = $accent === 'red'
        ? 'border-[#DC2626] focus-within:ring-2 focus-within:ring-[#FECACA]'
        : 'border-[#E4E4E7] focus-within:border-[#EA580C] focus-within:ring-2 focus-within:ring-[#FED7AA]';
    $textClass = $accent === 'red' ? 'text-[#DC2626]' : 'text-[#18181B]';
@endphp
<div x-data="{
        raw: {{ $numeric }},
        display: '{{ $numeric > 0 ? number_format($numeric, 0, ',', '.') : '' }}',
        onInput(e) {
            const digits = e.target.value.replace(/[^0-9]/g, '');
            this.raw = digits ? parseInt(digits, 10) : 0;
            this.display = digits ? this.raw.toLocaleString('id-ID') : '';
        }
    }"
    @rinciin-set-rupiah.window="if ($event.detail && $event.detail.name === '{{ $name }}') { const n = parseInt($event.detail.value || 0, 10) || 0; raw = n; display = n > 0 ? n.toLocaleString('id-ID') : ''; }"
    class="rinciin-input-group flex items-center h-11 rounded-xl bg-[#FFFFFF] border {{ $borderClass }} overflow-hidden transition">
    <span class="rinciin-input-addon px-3.5 h-full bg-[#F4F4F5] text-xs font-medium text-[#52525B] flex items-center border-r border-[#E4E4E7]">Rp</span>
    <input type="text"
           inputmode="numeric"
           x-model="display"
           @input="onInput"
           {{ $required ? 'required' : '' }}
           class="w-full h-full px-3 text-sm sm:text-[15px] font-medium tabular-nums bg-transparent outline-none {{ $textClass }}">
    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
