<?php

namespace App\Services\Ledger;

use App\Models\BusinessProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashflowExportService
{
    public function __construct(private readonly DailyLedgerService $ledger)
    {
    }

    public function downloadPdf(BusinessProfile $profile, Carbon $date)
    {
        $summary = $this->ledger->summaryForDate($profile, $date);

        $pdf = Pdf::loadView('app.cashflow.pdf-recap', [
            'profile' => $profile,
            'date' => $date,
            'summary' => $summary,
        ])->setPaper('a4', 'portrait');

        $filename = 'rinciin-arus-kas-'.$date->format('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }

    public function downloadCsv(BusinessProfile $profile, Carbon $date): StreamedResponse
    {
        $summary = $this->ledger->summaryForDate($profile, $date);
        $filename = 'rinciin-arus-kas-'.$date->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($profile, $date, $summary): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel Windows membaca format karakter & angka rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Rekap Arus Kas Rinciin', $profile->business_name_optional, $date->translatedFormat('d M Y')]);
            fputcsv($out, []);
            fputcsv($out, ['Ringkasan', 'Nominal (Rp)']);
            fputcsv($out, ['Saldo Kas Awal', $summary['opening_balance_idr']]);
            fputcsv($out, ['Total Kas Masuk', $summary['total_kas_masuk']]);
            fputcsv($out, ['Total Kas Keluar Riil', -$summary['total_kas_keluar_riil']]);
            fputcsv($out, ['Saldo Kas Akhir', $summary['saldo_kas_akhir']]);
            fputcsv($out, ['Laba Bersih Usaha (Menu 3)', $summary['pendapatan_bersih_usaha']]);
            fputcsv($out, []);
            fputcsv($out, ['Tipe', 'Platform', 'Kategori', 'Keterangan', 'Qty', 'Satuan', 'Nominal (Rp)']);

            foreach ($summary['sales'] as $sale) {
                fputcsv($out, ['Pemasukan Penjualan', 'Offline / Warung', 'Penjualan Produk', $sale->product_name_snapshot, $sale->qty, 'Porsi', $sale->total_omzet_idr]);
            }

            foreach ($summary['refunds'] as $refund) {
                fputcsv($out, ['Pengeluaran Refund', 'Aplikasi / Online', 'Refund Order', $refund->item_note.' ('.$refund->order_number.')', $refund->qty, 'Porsi', -$refund->manual_refund_idr]);
            }

            foreach ($summary['entries'] as $entry) {
                $sign = $entry->entry_type->value === 'masuk' ? 1 : -1;
                fputcsv($out, [
                    $entry->entry_type->value === 'masuk' ? 'Uang Masuk' : 'Uang Keluar',
                    $entry->platformLabel(),
                    $entry->expense_category->label(),
                    $entry->description,
                    $entry->qty,
                    $entry->unit_name,
                    $sign * $entry->amount_idr,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
