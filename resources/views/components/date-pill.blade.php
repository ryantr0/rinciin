@props(['date', 'routeName'])
@php
    $prevDate = $date->copy()->subDay()->toDateString();
    $nextDate = $date->copy()->addDay()->toDateString();
    $isToday = $date->isToday();
@endphp
<div class="inline-flex items-center gap-1 rounded-2xl bg-[#FFFFFF] border border-[#E4E4E7] p-1">
    <a href="{{ route($routeName, ['date' => $prevDate]) }}"
       class="w-9 h-9 rounded-xl hover:bg-[#F4F4F5] flex items-center justify-center text-[#52525B]" title="Hari sebelumnya">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
    </a>
    <form method="GET" action="{{ route($routeName) }}" class="flex items-center">
        <input type="date"
               name="date"
               value="{{ $date->toDateString() }}"
               max="{{ today()->toDateString() }}"
               onchange="this.form.submit()"
               class="px-2 py-1 text-xs sm:text-sm font-normal text-[#C2410C] bg-[#FFF7ED] border border-[#FED7AA] rounded-xl cursor-pointer outline-none">
    </form>
    @if (!$isToday)
        <a href="{{ route($routeName, ['date' => $nextDate]) }}"
           class="w-9 h-9 rounded-xl hover:bg-[#F4F4F5] flex items-center justify-center text-[#52525B]" title="Hari berikutnya">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </a>
    @else
        <span class="w-9 h-9 rounded-xl flex items-center justify-center text-[#E4E4E7]">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
        </span>
    @endif
</div>
