<x-layouts.app title="Catat Terjual & Refund" activeMenu="sales" headerTitle="Catat Terjual" :backUrl="route('app.sales.index', ['date' => $date->toDateString()])" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-5">
        @include('app.sales.partials.forms', ['products' => $products, 'date' => $date])

        <a href="{{ route('app.sales.index', ['date' => $date->toDateString()]) }}"
           class="w-full h-12 rounded-2xl bg-white border border-[#E4E4E7] font-bold text-sm text-[#18181B] flex items-center justify-center">
            Simpan & Kembali ke Penjualan ->
        </a>
    </div>
</x-layouts.app>
