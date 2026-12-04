@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 1 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
@endphp
<x-layouts.app title="Input Arus Kas Detail" activeMenu="cashflow" headerTitle="Input Arus Kas" :backUrl="route('app.cashflow.index', array_merge(['date' => $date->toDateString()], $tokoQuery))" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-4">
        @include('app.cashflow.partials.entry-form', [
            'date' => $date,
            'summary' => $summary,
            'units' => $units,
            'platformOptions' => $platformOptions,
            'stores' => $storesList,
            'targetStore' => $targetStore ?? null,
        ])
    </div>
</x-layouts.app>
