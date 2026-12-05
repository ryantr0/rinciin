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
                ->with('businessProfile')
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

        return [
            'date' => $endString,
            'start_date' => $startString,
            'end_date' => $endString,
            'is_single_day' => $isSingleDay,
            'days_count' => $start->diffInDays($end) + 1,
            'sales' => $sales,
            'refunds' => $refunds,
            'entries' => $entries,
            'income_entries' => $entries->where('entry_type', CashflowEntryType::Masuk)->values(),
            'expense_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->values(),
            'operational_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->where('expense_category', CashflowExpenseCategory::Operational)->values(),
            'cogs_entries' => $entries->where('entry_type', CashflowEntryType::Keluar)->where('expense_category', CashflowExpenseCategory::CogsPurchase)->values(),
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
