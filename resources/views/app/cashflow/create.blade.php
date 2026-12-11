@php
    $storesList = $stores ?? collect();
    $storesCount = $storesList->count();
    $activeToko = $selectedToko ?? 'all';
    $tokoQuery = ($storesCount > 1 && $activeToko !== 'all') ? ['toko' => $activeToko] : [];
@endphp
<x-layouts.app title="Input Arus Kas Detail" activeMenu="cashflow" headerTitle="Input Arus Kas" :backUrl="route('app.cashflow.index', array_merge(['date' => $date->toDateString()], $tokoQuery))" :headerBadge="$date->translatedFormat('d M')">
    <div class="max-w-lg mx-auto space-y-4">
        @if ($isCashflowLockedByPlan ?? false)
            <div class="bg-white rounded-3xl border border-[#FED7AA] p-6 space-y-4 text-center">
                <div class="space-y-1">
                    <h2 class="text-base font-normal text-[#18181B]">Input Arus Kas Tersedia di Paket Pro+</h2>
                    <p class="text-xs text-[#71717A]">
                        Data arus kas sebelumnya tetap aman. Upgrade paket untuk lanjut mencatat pemasukan &amp; pengeluaran kas harian.
                    </p>
                </div>
                <a href="{{ route('app.billing.paywall', ['reason' => 'plan_upgrade', 'feature' => 'cashflow', 'tier' => 'pro_plus']) }}"
                   class="w-full h-11 rounded-2xl bg-[#EA580C] hover:bg-[#C2410C] text-white text-sm font-normal inline-flex items-center justify-center transition">
                    {{ ! empty($proPlusOffer) ? 'Upgrade ke Pro+ · Bayar Rp '.number_format((int) $proPlusOffer['payable_idr'], 0, ',', '.') : 'Upgrade ke Pro+' }}
                </a>
            </div>
        @else
            @include('app.cashflow.partials.entry-form', [
                'date' => $date,
                'summary' => $summary,
                'units' => $units,
                'platformOptions' => $platformOptions,
                'stores' => $storesList,
                'targetStore' => $targetStore ?? null,
            ])
        @endif
    </div>
</x-layouts.app>
