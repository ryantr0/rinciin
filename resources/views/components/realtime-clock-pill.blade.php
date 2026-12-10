@props([
    'label' => 'Jam Realtime',
])
<div x-data="{
        timeText: '',
        timerId: null,
        syncNow() {
            const now = new Date();
            const hh = String(now.getHours()).padStart(2, '0');
            const mm = String(now.getMinutes()).padStart(2, '0');
            const ss = String(now.getSeconds()).padStart(2, '0');
            this.timeText = `${hh}:${mm}:${ss} WIB`;
        },
        init() {
            this.syncNow();
            this.timerId = setInterval(() => this.syncNow(), 1000);
        },
        destroy() {
            if (this.timerId) clearInterval(this.timerId);
        }
     }"
     class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FAFAFA] border border-[#E4E4E7] text-xs font-normal text-[#52525B] tabular-nums shrink-0"
     title="{{ $label }}">
    <span class="w-1.5 h-1.5 rounded-full bg-[#16A34A] shrink-0"></span>
    <span class="text-[#71717A]">{{ $label }}</span>
    <span class="text-[#18181B]" x-text="timeText">--:--:-- WIB</span>
</div>
