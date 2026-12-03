@props([
    'title' => 'Belum ada data',
    'description' => '',
    'ctaLabel' => null,
    'ctaHref' => null,
])
<div class="rounded-2xl border border-dashed border-[#E4E4E7] bg-[#FAFAFA] p-6 text-center space-y-2">
    <div class="font-bold text-base text-[#18181B]">{{ $title }}</div>
    @if ($description)
        <p class="text-sm text-[#71717A] max-w-md mx-auto">{{ $description }}</p>
    @endif
    @if ($ctaLabel && $ctaHref)
        <div class="pt-2">
            <a href="{{ $ctaHref }}" class="inline-flex items-center justify-center h-11 px-5 rounded-xl bg-[#EA580C] text-white text-sm font-semibold hover:bg-[#C2410C] transition">
                {{ $ctaLabel }}
            </a>
        </div>
    @endif
</div>
