<x-layouts.app title="Catat Terjual & Refund" activeMenu="sales" headerTitle="Catat Terjual" :backUrl="route('app.sales.index', ['date' => $date->toDateString()])" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-5">
        @include('app.sales.partials.forms', ['products' => $products, 'date' => $date])
    </div>
</x-layouts.app>
