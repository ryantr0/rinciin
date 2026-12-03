<x-layouts.app title="Input Arus Kas Detail" activeMenu="cashflow" headerTitle="Input Arus Kas" :backUrl="route('app.cashflow.index', ['date' => $date->toDateString()])" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-4">
        @include('app.cashflow.partials.entry-form', ['date' => $date, 'summary' => $summary, 'units' => $units, 'platformOptions' => $platformOptions])

        <a href="{{ route('app.cashflow.index', ['date' => $date->toDateString()]) }}"
           class="w-full h-12 rounded-2xl bg-white border border-[#E4E4E7] font-bold text-sm text-[#52525B] flex items-center justify-center">
            Batal & Kembali ke Arus Kas
        </a>
    </div>
</x-layouts.app>
