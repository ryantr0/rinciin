@props([
    'code' => 'qris',
])
@php
    $normalized = strtolower(trim((string) $code));
@endphp
@if ($normalized === 'qris')
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="/images/platforms/qris_logo.png" alt="QRIS" class="h-5 w-auto object-contain">
    </span>
@elseif ($normalized === 'va/mandiri')
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="/images/banks/mandiri.png" alt="Bank Mandiri" class="h-4.5 w-auto object-contain">
    </span>
@elseif ($normalized === 'va/bni')
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="/images/banks/bni.png" alt="Bank BNI" class="h-4.5 w-auto object-contain">
    </span>
@elseif ($normalized === 'va/bri')
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="/images/banks/bri.png" alt="Bank BRI" class="h-4.5 w-auto object-contain">
    </span>
@elseif ($normalized === 'outlet/alfamart')
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="/images/banks/alfamart.png" alt="Alfamart" class="h-4.5 w-auto object-contain">
    </span>
@else
    <span class="w-16 h-10 rounded-xl bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] text-[10px] font-normal flex items-center justify-center shrink-0">
        {{ strtoupper(str_replace(['va/', 'outlet/'], '', $normalized)) }}
    </span>
@endif
