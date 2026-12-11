@props([
    'entry',
    'tone' => 'sale',
    'compact' => true,
])
@php
    $isRefund = $tone === 'refund';
    $isIncome = $tone === 'income';
    $plateBorder = $isRefund
        ? 'border-[#FECACA]'
        : ($isIncome ? 'border-[#BBF7D0]' : 'border-[#E4E4E7]');
    $storeImgBorder = $isRefund
        ? 'border-[#FECACA]'
        : ($isIncome ? 'border-[#BBF7D0]' : 'border-[#FED7AA]');
    $storeColors = $isRefund
        ? 'bg-white border-[#FECACA] text-[#DC2626]'
        : ($isIncome
            ? 'bg-white border-[#BBF7D0] text-[#15803D]'
            : 'bg-[#FFF7ED] border-[#FED7AA] text-[#C2410C]');
@endphp
<span class="rinciin-logo-plate inline-flex items-center justify-center {{ $compact ? 'h-5 px-1.5' : 'h-6 px-2' }} rounded-full bg-white border {{ $plateBorder }} shrink-0" title="{{ $entry->platformLabel() }}">
    <img src="{{ $entry->platformLogo() }}" alt="{{ $entry->platformLabel() }}" class="{{ $compact ? 'h-3' : 'h-3.5' }} w-auto object-contain shrink-0">
</span>
@if ($entry->businessProfile)
    @if ($entry->businessProfile->photoUrl())
        <span class="rinciin-logo-plate inline-flex items-center justify-center {{ $compact ? 'w-5 h-5' : 'w-6 h-6' }} rounded-full bg-white border {{ $storeImgBorder }} overflow-hidden shrink-0" title="{{ $entry->businessProfile->business_name_optional }}">
            <img src="{{ $entry->businessProfile->photoUrl() }}" alt="{{ $entry->businessProfile->business_name_optional }}" class="w-full h-full object-cover">
        </span>
    @else
        <span class="{{ $compact ? 'px-1.5 py-0.5 text-[10px]' : 'px-2 py-0.5 text-[11px]' }} rounded-full border {{ $storeColors }} font-normal leading-none truncate max-w-[140px]">{{ $entry->businessProfile->business_name_optional }}</span>
    @endif
@endif
