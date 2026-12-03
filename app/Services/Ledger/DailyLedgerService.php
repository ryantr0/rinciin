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

class DailyLedgerService
{
    /**
     * Ringkasan terpadu Menu 3 (Laba Usaha) dan Menu 4 (Saldo Kas Riil) pada tanggal tertentu.
     *
     * @return array<string, mixed>
     */
    public function summaryForDate(BusinessProfile $profile, CarbonInterface $date): array
    {
        $dateString = $date->toDateString();

        $sales = DailySale::query()
            ->with('product')
            ->where('business_profile_id', $profile->id)
            ->whereDate('sale_date', $dateString)
            ->orderByDesc('id')
            ->get();

        $refunds = DailyRefund::query()
            ->where('business_profile_id', $profile->id)
            ->whereDate('sale_date', $dateString)
            ->orderByDesc('id')
            ->get();

        $entries = CashflowEntry::query()
            ->where('business_profile_id', $profile->id)
            ->whereDate('cash_date', $dateString)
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

        // Menu 3: Laba Bersih Usaha (bebas dobel potong belanja bahan baku)
        $pendapatanBersihUsaha = $omzetMasuk - $hppTerpakai - $totalRefund - $operationalOut;

        // Menu 4: Arus Kas Riil
        $openingInfo = $this->resolveOpeningBalance($profile, $dateString);
        $openingBalance = $openingInfo['opening_balance_idr'];

        $totalKasMasuk = $omzetMasuk + $cashInExtra;
        $totalKasKeluarRiil = $totalRefund + $operationalOut + $cogsPurchaseOut;
        $arusKasBersih = $totalKasMasuk - $totalKasKeluarRiil;
        $saldoKasAkhir = $openingBalance + $arusKasBersih;

        $boncosProducts = $profile->products()
            ->where('is_boncos', true)
            ->orderByDesc('cached_hpp_idr')
            ->get();

        return [
            'date' => $dateString,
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
}
