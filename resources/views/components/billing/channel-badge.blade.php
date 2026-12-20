@props([
    'code' => 'qris',
])
@php
    $normalized = strtolower(trim((string) $code));
    $logoMap = [
        'qris' => ['src' => '/images/platforms/qris_logo.png', 'alt' => 'QRIS', 'h' => 'h-5'],
        'va/mandiri' => ['src' => '/images/banks/mandiri.png', 'alt' => 'Bank Mandiri', 'h' => 'h-4.5'],
        'va/bni' => ['src' => '/images/banks/bni.png', 'alt' => 'Bank BNI', 'h' => 'h-4.5'],
        'va/bsi' => ['src' => '/images/banks/bsi.png', 'alt' => 'Bank BSI', 'h' => 'h-4.5'],
        'va/bri' => ['src' => '/images/banks/bri.png', 'alt' => 'Bank BRI', 'h' => 'h-4.5'],
        'ewallet/ovo' => ['src' => '/images/banks/ovo.png', 'alt' => 'OVO', 'h' => 'h-4'],
        'ewallet/dana' => ['src' => '/images/banks/dana.png', 'alt' => 'DANA', 'h' => 'h-4'],
        'ewallet/shopeepay' => ['src' => '/images/banks/shopeepay.png', 'alt' => 'ShopeePay', 'h' => 'h-5'],
        'ewallet/gopay' => ['src' => '/images/banks/gopay.png', 'alt' => 'GoPay', 'h' => 'h-5'],
        'retail/alfamart' => ['src' => '/images/banks/alfamart.png', 'alt' => 'Alfamart', 'h' => 'h-4.5'],
        'outlet/alfamart' => ['src' => '/images/banks/alfamart.png', 'alt' => 'Alfamart', 'h' => 'h-4.5'],
        'retail/indomaret' => ['src' => '/images/banks/indomaret.png', 'alt' => 'Indomaret', 'h' => 'h-4.5'],
        'retail/bri' => ['src' => '/images/banks/brilink.svg', 'alt' => 'BRILink', 'h' => 'h-4.5'],
    ];
    $logo = $logoMap[$normalized] ?? null;
@endphp
@if ($logo)
    <span class="rinciin-logo-plate w-16 h-10 rounded-xl bg-white border border-[#E4E4E7] px-2 flex items-center justify-center shrink-0">
        <img src="{{ $logo['src'] }}" alt="{{ $logo['alt'] }}" class="{{ $logo['h'] }} w-auto max-w-full object-contain">
    </span>
@else
    <span class="w-16 h-10 rounded-xl bg-[#F4F4F5] border border-[#E4E4E7] text-[#52525B] text-[10px] font-normal flex items-center justify-center shrink-0">
        {{ strtoupper(str_replace(['va/', 'ewallet/', 'retail/', 'outlet/'], '', $normalized)) }}
    </span>
@endif
