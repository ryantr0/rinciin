@php
    $storesCount = ($stores ?? collect())->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 1 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
@endphp
<x-layouts.app title="Catat Terjual & Refund" activeMenu="sales" headerTitle="Catat Terjual" :backUrl="route('app.sales.index', array_merge(['date' => $date->toDateString()], $tokoQuery))" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-5">
        @include('app.sales.partials.forms', [
            'products' => $products,
            'date' => $date,
            'stores' => $stores ?? collect(),
            'selectedToko' => $activeToko,
            'targetStore' => $targetStore ?? null,
        ])
    </div>
</x-layouts.app>
