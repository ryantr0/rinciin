<?php

namespace App\Services\Ledger;

use App\Enums\CashflowEntryType;
use App\Enums\CashflowExpenseCategory;
use App\Models\BusinessProfile;
use App\Models\CashflowDay;
use App\Models\CashflowEntry;
use App\Models\DailyRefund;
use App\Models\DailySale;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DailyLedgerService
{
    /**
     * Ringkasan terpadu Menu 3 (Laba Usaha) dan Menu 4 (Saldo Kas Riil) pada tanggal tertentu.
     *
     * @param  BusinessProfile|Collection<int, BusinessProfile>  $scope
     * @return array<string, mixed>
     */
    public function summaryForDate(BusinessProfile|Collection $scope, CarbonInterface $date): array
    {
        return $this->summaryForRange($scope, $date, $date);
    }

    /**
     * Ringkasan terpadu Menu 3 dan Menu 4 untuk rentang tanggal [startDate..endDate].
     *
     * @param  BusinessProfile|Collection<int, BusinessProfile>  $scope
     * @return array<string, mixed>
     */
    public function summaryForRange(BusinessProfile|Collection $scope, CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        $profiles = $scope instanceof BusinessProfile ? collect([$scope]) : $scope->values();
        $profileIds = $profiles->pluck('id')->filter()->values()->all();

        $start = $startDate->copy()->startOfDay();
        $end = $endDate->copy()->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $startString = $start->toDateString();
        $endString = $end->toDateString();
        $isSingleDay = $startString === $endString;

        $sales = $profileIds === []
            ? collect()
            : DailySale::query()
                ->with(['product', 'businessProfile'])
                ->whereIn('business_profile_id', $profileIds)
                ->whereBetween('sale_date', [$startString, $endString])
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->get();

        $refunds = $profileIds === []
            ? collect()
            : DailyRefund::query()
                ->with(['product', 'businessProfile'])
                ->whereIn('business_profile_id', $profileIds)
                ->whereBetween('sale_date', [$startString, $endString])
                ->orderByDesc('sale_date')
                ->orderByDesc('id')
                ->get();

        $entries = $profileIds === []
            ? collect()
            : CashflowEntry::query()
                ->with('businessProfile')
                ->whereIn('business_profile_id', $profileIds)
                ->whereBetween('cash_date', [$startString, $endString])
                ->orderByDesc('cash_date')
                ->orderByDesc('id')
                ->get();

        $totalPorsi = (int) $sales->sum('qty');
        $omzetMasuk = (int) $sales->sum('total_omzet_idr');
        $hppTerpakai = (int) $sales->sum(fn (DailySale $s) => $s->qty * $s->unit_hpp_idr);
        $totalRefund = (int) $refunds->sum('manual_refund_idr');

        $operationalOut = (int) $entries
            ->where('entry_type', CashflowEntryType::Keluar)
            ->where('expense_category', CashflowExpenseCategory::Operational)
            ->sum('amount_idr');

        $cogsPurchaseOut = (int) $entries
            ->where('entry_type', CashflowEntryType::Keluar)
            ->where('expense_category', CashflowExpenseCategory::CogsPurchase)
            ->sum('amount_idr');

        $cashInExtra = (int) $entries
            ->where('entry_type', CashflowEntryType::Masuk)
            ->sum('amount_idr');

        // Menu 3: Estimasi Pendapatan Bersih Harian murni dari Penjualan & Refund (tanpa potongan Arus Kas)
        $pendapatanBersihUsaha = $omzetMasuk - $hppTerpakai - $totalRefund;

        // Menu 4: Arus Kas Riil (saldo awal berjangkar pada startDate)
        if ($profiles->count() === 1) {
            $openingInfo = $this->resolveOpeningBalance($profiles->first(), $startString);
        } else {
            $openingInfo = [
                'opening_balance_idr' => (int) $profiles->sum(
                    fn (BusinessProfile $bp): int => $this->resolveOpeningBalance($bp, $startString)['opening_balance_idr']
                ),
                'is_manual' => false,
            ];
        }
        $openingBalance = $openingInfo['opening_balance_idr'];

        $totalKasMasuk = $omzetMasuk + $cashInExtra;
        $totalKasKeluarRiil = $totalRefund + $operationalOut + $cogsPurchaseOut;
        $arusKasBersih = $totalKasMasuk - $totalKasKeluarRiil;
        $saldoKasAkhir = $openingBalance + $arusKasBersih;

        $boncosProducts = $profileIds === []
            ? collect()
            : \App\Models\Product::query()
                ->with('businessProfile')
                ->whereIn('business_profile_id', $profileIds)
                ->where('is_boncos', true)
                ->orderByDesc('cached_hpp_idr')
                ->get();

        $saleGroups = $this->groupByOrder($sales);
        $refundGroups = $this->groupByOrder($refunds);
        $platformBreakdown = $this->buildPlatformBreakdown($saleGroups, $refundGroups, $entries);

        return [
            'date' => $endString,
            'start_date' => $startString,
            'end_date' => $endString,
            'is_single_day' => $isSingleDay,
            'days_count' => $start->diffInDays($end) + 1,
            'sales' => $sales,
            'sale_groups' => $saleGroups,
            'refunds' => $refunds,
            'refund_groups' => $refundGroups,
            'entries' => $entries,
            'income_entries' => $entries->where('entry_type', CashflowEntryType::Masuk)->values(),
            'expense_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->values(),
            'operational_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->where('expense_category', CashflowExpenseCategory::Operational)->values(),
            'cogs_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->where('expense_category', CashflowExpenseCategory::CogsPurchase)->values(),
            'platform_breakdown' => $platformBreakdown,
            'platform_sales_breakdown' => $platformBreakdown
                ->filter(fn (array $row): bool => $row['sales_orders_count'] > 0 || $row['refund_orders_count'] > 0)
                ->sortByDesc('sales_omzet_idr')
                ->values(),
            'platform_income_breakdown' => $platformBreakdown
                ->filter(fn (array $row): bool => $row['total_income_idr'] > 0)
                ->sortByDesc('total_income_idr')
                ->values(),
            'total_porsi' => $totalPorsi,
            'omzet_masuk' => $omzetMasuk,
            'hpp_terpakai' => $hppTerpakai,
            'total_refund' => $totalRefund,
            'operational_out' => $operationalOut,
            'cogs_purchase_out' => $cogsPurchaseOut,
            'pendapatan_bersih_usaha' => $pendapatanBersihUsaha,
            'opening_balance_idr' => $openingBalance,
            'is_opening_manual_override' => $openingInfo['is_manual'],
            'cash_in_extra' => $cashInExtra,
            'total_kas_masuk' => $totalKasMasuk,
            'total_kas_keluar_riil' => $totalKasKeluarRiil,
            'arus_kas_bersih' => $arusKasBersih,
            'saldo_kas_akhir' => $saldoKasAkhir,
            'boncos_products' => $boncosProducts,
            'has_alarm_boncos' => $boncosProducts->isNotEmpty() || $pendapatanBersihUsaha < 0 || $arusKasBersih < 0,
        ];
    }

    /**
     * Kelompokkan entri penjualan/refund berdasarkan nomor order atau batch transaksi per toko, platform, dan tanggal.
     *
     * @param  Collection<int, mixed>  $items
     * @return Collection<int, Collection<int, mixed>>
     */
    private function groupByOrder(Collection $items): Collection
    {
        return $items
            ->groupBy(function ($item): string {
                $order = trim((string) ($item->order_number ?? ''));
                $dateKey = $item->sale_date?->toDateString() ?? '';
                $storeId = (int) ($item->business_profile_id ?? 0);
                $platform = (string) ($item->platform_code ?? 'offline');

                if ($order !== '') {
                    return 'order-'.$storeId.'-'.$platform.'-'.$dateKey.'-'.mb_strtolower($order);
                }

                $groupKey = trim((string) ($item->order_group_key ?? ''));
                if ($groupKey !== '') {
                    return 'batch-'.$storeId.'-'.$platform.'-'.$dateKey.'-'.$groupKey;
                }

                return 'single-'.$item->id;
            })
            ->values();
    }

    /**
     * Bangun rincian pendapatan dan penjualan per platform untuk Menu Penjualan dan Arus Kas.
     *
     * @param  Collection<int, Collection<int, mixed>>  $saleGroups
     * @param  Collection<int, Collection<int, mixed>>  $refundGroups
     * @param  Collection<int, \App\Models\CashflowEntry>  $entries
     * @return Collection<int, array<string, mixed>>
     */
    private function buildPlatformBreakdown(Collection $saleGroups, Collection $refundGroups, Collection $entries): Collection
    {
        $options = \App\Models\DailySale::platformOptions();
        $rows = [];

        foreach ($options as $code => $meta) {
            $rows[$code] = [
                'code' => $code,
                'name' => $meta['name'],
                'logo' => $meta['logo'],
                'sales_orders_count' => 0,
                'sales_items_count' => 0,
                'sales_porsi_count' => 0,
                'sales_omzet_idr' => 0,
                'sales_profit_idr' => 0,
                'refund_orders_count' => 0,
                'refund_idr' => 0,
                'cash_in_count' => 0,
                'cash_in_extra_idr' => 0,
                'cash_out_count' => 0,
                'cash_out_idr' => 0,
                'total_income_idr' => 0,
            ];
        }

        foreach ($saleGroups as $group) {
            $first = $group->first();
            $code = isset($rows[$first->platform_code ?? '']) ? $first->platform_code : 'offline';
            $rows[$code]['sales_orders_count']++;
            $rows[$code]['sales_items_count'] += $group->count();
            $rows[$code]['sales_porsi_count'] += (int) $group->sum('qty');
            $rows[$code]['sales_omzet_idr'] += (int) $group->sum('total_omzet_idr');
            $rows[$code]['sales_profit_idr'] += (int) $group->sum('total_profit_idr');
        }

        foreach ($refundGroups as $group) {
            $first = $group->first();
            $code = isset($rows[$first->platform_code ?? '']) ? $first->platform_code : 'offline';
            $rows[$code]['refund_orders_count']++;
            $rows[$code]['refund_idr'] += (int) $group->sum('manual_refund_idr');
        }

        foreach ($entries as $entry) {
            $code = isset($rows[$entry->platform_code ?? '']) ? $entry->platform_code : 'umum';
            if ($entry->entry_type === CashflowEntryType::Masuk) {
                $rows[$code]['cash_in_count']++;
                $rows[$code]['cash_in_extra_idr'] += (int) $entry->amount_idr;
            } else {
                $rows[$code]['cash_out_count']++;
                $rows[$code]['cash_out_idr'] += (int) $entry->amount_idr;
            }
        }

        foreach ($rows as $code => $row) {
            $rows[$code]['total_income_idr'] = $row['sales_omzet_idr'] + $row['cash_in_extra_idr'];
        }

        return collect(array_values($rows));
    }

    /**
     * Auto carry-over Saldo Kas Awal dari Saldo Kas Akhir hari terakhir sebelum tanggal target.
     *
     * @return array{opening_balance_idr: int, is_manual: bool}
     */
    public function resolveOpeningBalance(BusinessProfile $profile, string $dateString): array
    {
        $dayRecord = CashflowDay::query()
            ->where('business_profile_id', $profile->id)
            ->whereDate('cash_date', $dateString)
            ->first();

        if ($dayRecord !== null) {
            return [
                'opening_balance_idr' => (int) $dayRecord->opening_balance_idr,
                'is_manual' => (bool) $dayRecord->is_opening_manual_override,
            ];
        }

        // Cari titik override manual terakhir sebelum tanggal target sebagai anchor carry-over
        $anchorDay = CashflowDay::query()
            ->where('business_profile_id', $profile->id)
            ->whereDate('cash_date', '<', $dateString)
            ->orderByDesc('cash_date')
            ->first();

        $anchorBalance = $anchorDay ? (int) $anchorDay->opening_balance_idr : 0;
        $fromDate = $anchorDay?->cash_date?->toDateString();

        $salesTotal = (int) DailySale::query()
            ->where('business_profile_id', $profile->id)
            ->when($fromDate, fn ($q) => $q->whereDate('sale_date', '>=', $fromDate))
            ->whereDate('sale_date', '<', $dateString)
            ->sum('total_omzet_idr');

        $refundTotal = (int) DailyRefund::query()
            ->where('business_profile_id', $profile->id)
            ->when($fromDate, fn ($q) => $q->whereDate('sale_date', '>=', $fromDate))
            ->whereDate('sale_date', '<', $dateString)
            ->sum('manual_refund_idr');

        $cashInTotal = (int) CashflowEntry::query()
            ->where('business_profile_id', $profile->id)
            ->where('entry_type', CashflowEntryType::Masuk)
            ->when($fromDate, fn ($q) => $q->whereDate('cash_date', '>=', $fromDate))
            ->whereDate('cash_date', '<', $dateString)
            ->sum('amount_idr');

        $cashOutTotal = (int) CashflowEntry::query()
            ->where('business_profile_id', $profile->id)
            ->where('entry_type', CashflowEntryType::Keluar)
            ->when($fromDate, fn ($q) => $q->whereDate('cash_date', '>=', $fromDate))
            ->whereDate('cash_date', '<', $dateString)
            ->sum('amount_idr');

        return [
            'opening_balance_idr' => $anchorBalance + $salesTotal + $cashInTotal - $refundTotal - $cashOutTotal,
            'is_manual' => false,
        ];
    }

    /**
     * Data kalender bulanan untuk halaman Penjualan & Pendapatan Harian (mobile interactive calendar).
     *
     * @param  BusinessProfile|Collection<int, BusinessProfile>  $scope
     * @return array<string, mixed>
     */
    public function salesCalendarMonth(BusinessProfile|Collection $scope, CarbonInterface $selectedDate): array
    {
        $profiles = $scope instanceof BusinessProfile ? collect([$scope]) : $scope->values();
        $profileIds = $profiles->pluck('id')->filter()->values()->all();

        $monthStart = $selectedDate->copy()->startOfMonth();
        $monthEnd = $selectedDate->copy()->endOfMonth();
        $today = now()->startOfDay();

        $salesByDay = $profileIds === []
            ? collect()
            : DailySale::query()
                ->select(['id', 'sale_date', 'qty', 'total_omzet_idr'])
                ->whereIn('business_profile_id', $profileIds)
                ->whereBetween('sale_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get()
                ->groupBy(fn (DailySale $sale): string => $sale->sale_date->toDateString());

        $refundsByDay = $profileIds === []
            ? collect()
            : DailyRefund::query()
                ->select(['id', 'sale_date', 'manual_refund_idr'])
                ->whereIn('business_profile_id', $profileIds)
                ->whereBetween('sale_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                ->get()
                ->groupBy(fn (DailyRefund $refund): string => $refund->sale_date->toDateString());

        $days = [];
        $cursor = $monthStart->copy();
        while ($cursor->lessThanOrEqualTo($monthEnd)) {
            $dStr = $cursor->toDateString();
            $daySales = $salesByDay->get($dStr, collect());
            $dayRefunds = $refundsByDay->get($dStr, collect());
            $salesCount = $daySales->count();
            $refundCount = $dayRefunds->count();

            $days[] = [
                'date' => $dStr,
                'day' => $cursor->day,
                'is_selected' => $dStr === $selectedDate->toDateString(),
                'is_today' => $dStr === $today->toDateString(),
                'is_future' => $cursor->greaterThan($today),
                'sales_count' => $salesCount,
                'sales_qty' => (int) $daySales->sum('qty'),
                'omzet_idr' => (int) $daySales->sum('total_omzet_idr'),
                'refund_count' => $refundCount,
                'tx_count' => $salesCount + $refundCount,
                'has_activity' => ($salesCount + $refundCount) > 0,
            ];

            $cursor->addDay();
        }

        $prevMonthEnd = $monthStart->copy()->subMonth()->endOfMonth();
        $prevMonthDate = $prevMonthEnd->greaterThan($today) ? $today->toDateString() : $prevMonthEnd->toDateString();

        $nextMonthStart = $monthStart->copy()->addMonth()->startOfMonth();
        $nextMonthDate = $nextMonthStart->greaterThan($today) ? null : $nextMonthStart->toDateString();

        return [
            'month_label' => $monthStart->translatedFormat('F Y'),
            'leading_blanks' => (int) $monthStart->dayOfWeek,
            'prev_date' => $prevMonthDate,
            'next_date' => $nextMonthDate,
            'today_date' => $today->toDateString(),
            'days' => $days,
        ];
    }
}
