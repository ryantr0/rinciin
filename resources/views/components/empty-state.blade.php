@props([
    'title' => 'Belum ada data',
    'description' => '',
    'ctaLabel' => null,
    'ctaHref' => null,
])
<div class="rounded-2xl border border-dashed border-[#E4E4E7] bg-[#FAFAFA] p-5 text-center space-y-1.5">
    <div class="font-medium text-sm text-[#18181B]">{{ $title }}</div>
    @if ($description)
        <p class="text-[13px] text-[#71717A] max-w-md mx-auto leading-relaxed">{{ $description }}</p>
    @endif
    @if ($ctaLabel && $ctaHref)
        <div class="pt-2">
            <a href="{{ $ctaHref }}" class="inline-flex items-center justify-center h-10 px-4 rounded-xl bg-[#EA580C] text-white text-[13px] font-medium hover:bg-[#C2410C] transition">
                {{ $ctaLabel }}
            </a>
        </div>
    @endif
</div>
