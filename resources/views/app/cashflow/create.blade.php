<x-layouts.app title="Input Arus Kas Detail" activeMenu="cashflow" headerTitle="Input Arus Kas" :backUrl="route('app.cashflow.index', ['date' => $date->toDateString()])" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-4">
        @include('app.cashflow.partials.entry-form', ['date' => $date, 'summary' => $summary, 'units' => $units, 'platformOptions' => $platformOptions])
    </div>
</x-layouts.app>
