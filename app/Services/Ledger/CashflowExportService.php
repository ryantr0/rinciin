<?php

namespace App\Services\Ledger;

use App\Models\BusinessProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashflowExportService
{
    public function __construct(private readonly DailyLedgerService $ledger)
    {
    }

    /**
     * @param  BusinessProfile|Collection<int, BusinessProfile>  $scope
     */
    public function downloadPdf(BusinessProfile|Collection $scope, CarbonInterface $startDate, ?CarbonInterface $endDate = null)
    {
        $profiles = $scope instanceof BusinessProfile ? collect([$scope]) : $scope->values();
        $profile = $profiles->first();
        $isCombined = $profiles->count() > 1;
        $businessTitle = $isCombined
            ? 'Semua Toko ('.$profiles->pluck('business_name_optional')->implode(', ').')'
            : ($profile?->business_name_optional ?? 'Usaha Saya');

        [$start, $end] = $this->normalizeDates($startDate, $endDate);
        $summary = $this->ledger->summaryForRange($profiles->count() > 1 ? $profiles : $profile, $start, $end);
        $rows = $this->buildLedgerTimeline($summary, $isCombined);
        $periodLabel = $this->formatPeriodLabel($start, $end);
        $logoDataUri = $this->resolveLogoDataUri();

        $pdf = Pdf::loadView('app.cashflow.pdf-recap', [
            'profile' => $profile,
            'businessTitle' => $businessTitle,
            'isCombined' => $isCombined,
            'startDate' => $start,
            'endDate' => $end,
            'periodLabel' => $periodLabel,
            'summary' => $summary,
            'rows' => $rows,
            'logoDataUri' => $logoDataUri,
            'generatedAt' => now()->translatedFormat('d M Y H:i').' WIB',
        ])->setPaper('a4', 'portrait');

        return $pdf->download($this->buildFilename($start, $end, 'pdf'));
    }

    /**
     * @param  BusinessProfile|Collection<int, BusinessProfile>  $scope
     */
    public function downloadCsv(BusinessProfile|Collection $scope, CarbonInterface $startDate, ?CarbonInterface $endDate = null): StreamedResponse
    {
        $profiles = $scope instanceof BusinessProfile ? collect([$scope]) : $scope->values();
        $profile = $profiles->first();
        $isCombined = $profiles->count() > 1;
        $businessTitle = $isCombined
            ? 'Semua Toko ('.$profiles->pluck('business_name_optional')->implode(', ').')'
            : ($profile?->business_name_optional ?? 'Usaha Saya');

        [$start, $end] = $this->normalizeDates($startDate, $endDate);
        $summary = $this->ledger->summaryForRange($profiles->count() > 1 ? $profiles : $profile, $start, $end);
        $rows = $this->buildLedgerTimeline($summary, $isCombined);
        $periodLabel = $this->formatPeriodLabel($start, $end);
        $filename = $this->buildFilename($start, $end, 'csv');

        return response()->streamDownload(function () use ($profile, $isCombined, $businessTitle, $summary, $rows, $periodLabel): void {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel Windows membaca karakter & format angka rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['RINCIIN REKAP ARUS KAS', $businessTitle]);
            fputcsv($out, ['Periode', $periodLabel.' ('.$summary['days_count'].' hari)']);
            if (! $isCombined && $profile?->category_optional) {
                fputcsv($out, ['Jenis Usaha', $profile->category_optional]);
            }
            $locationParts = ! $isCombined && $profile ? array_filter([$profile->address_optional, $profile->city_optional]) : [];
            if ($locationParts !== []) {
                fputcsv($out, ['Alamat Outlet', implode(', ', $locationParts)]);
            }
            $contact = $isCombined ? $profile?->user?->formattedWhatsapp() : ($profile?->phone_optional ?: $profile?->user?->formattedWhatsapp());
            if ($contact) {
                fputcsv($out, ['Telepon / WhatsApp', $contact]);
            }
            fputcsv($out, ['Dicetak Pada', now()->translatedFormat('d M Y H:i').' WIB']);
            fputcsv($out, []);

            fputcsv($out, ['RINGKASAN KEUANGAN PERIODE', 'Nilai (Rp)']);
            fputcsv($out, ['Saldo Kas Awal', $summary['opening_balance_idr']]);
            fputcsv($out, ['Total Pemasukan Kas', $summary['total_kas_masuk']]);
            fputcsv($out, ['Total Pengeluaran Kas Riil', -$summary['total_kas_keluar_riil']]);
            fputcsv($out, ['Arus Kas Bersih Periode', $summary['arus_kas_bersih']]);
            fputcsv($out, ['Saldo Kas Akhir', $summary['saldo_kas_akhir']]);
            fputcsv($out, ['Total Porsi Terjual', $summary['total_porsi']]);
            fputcsv($out, ['Total Omzet Terjual', $summary['omzet_masuk']]);
            fputcsv($out, ['Modal HPP Terpakai', $summary['hpp_terpakai']]);
            fputcsv($out, ['Estimasi Laba Bersih Usaha', $summary['pendapatan_bersih_usaha']]);
            fputcsv($out, []);

            fputcsv($out, ['RINCIAN MUTASI ARUS KAS']);
            fputcsv($out, [
                'No',
                'Tanggal',
                'Arah Arus',
                'Platform / Sumber',
                'Kategori',
                'Keterangan',
                'Qty',
                'Satuan',
                'Pemasukan (Rp)',
                'Pengeluaran (Rp)',
                'Saldo Berjalan (Rp)',
            ]);

            foreach ($rows as $idx => $row) {
                $isIn = $row['direction'] === 'in';
                fputcsv($out, [
                    $idx + 1,
                    $row['date_formatted'],
                    $isIn ? 'Pemasukan' : 'Pengeluaran',
                    $row['platform'],
                    $row['category'],
                    $row['description'],
                    $row['qty'],
                    $row['unit'],
                    $isIn ? $row['amount_idr'] : 0,
                    $isIn ? 0 : $row['amount_idr'],
                    $row['running_balance_idr'],
                ]);
            }

            fputcsv($out, [
                '',
                '',
                '',
                '',
                '',
                'TOTAL PERIODE',
                '',
                '',
                $summary['total_kas_masuk'],
                $summary['total_kas_keluar_riil'],
                $summary['saldo_kas_akhir'],
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function normalizeDates(CarbonInterface $startDate, ?CarbonInterface $endDate): array
    {
        $start = $startDate->copy()->startOfDay();
        $end = ($endDate ?? $startDate)->copy()->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        return [$start, $end];
    }

    /**
     * @param  array<string, mixed>  $summary
     * @return array<int, array<string, mixed>>
     */
    private function buildLedgerTimeline(array $summary, bool $includeStorePrefix = false): array
    {
        $items = [];

        foreach ($summary['sales'] as $sale) {
            $storePrefix = $includeStorePrefix && $sale->businessProfile?->business_name_optional
                ? '['.$sale->businessProfile->business_name_optional.'] '
                : '';
            $items[] = [
                'sort_date' => $sale->sale_date->toDateString(),
                'sort_order' => 1,
                'sort_id' => (int) $sale->id,
                'date_formatted' => $sale->sale_date->translatedFormat('d M Y'),
                'direction' => 'in',
                'platform' => 'Offline / Warung',
                'category' => 'Penjualan Produk',
                'description' => $storePrefix.'Penjualan '.$sale->product_name_snapshot,
                'qty' => (string) $sale->qty,
                'unit' => 'Porsi',
                'amount_idr' => (int) $sale->total_omzet_idr,
            ];
        }

        foreach ($summary['entries'] as $entry) {
            $storePrefix = $includeStorePrefix && $entry->businessProfile?->business_name_optional
                ? '['.$entry->businessProfile->business_name_optional.'] '
                : '';
            $items[] = [
                'sort_date' => $entry->cash_date->toDateString(),
                'sort_order' => 2,
                'sort_id' => (int) $entry->id,
                'date_formatted' => $entry->cash_date->translatedFormat('d M Y'),
                'direction' => $entry->entry_type->value === 'masuk' ? 'in' : 'out',
                'platform' => $entry->platformLabel(),
                'category' => $entry->expense_category->label(),
                'description' => $storePrefix.$entry->description,
                'qty' => $entry->formattedQty(),
                'unit' => $entry->unit_name,
                'amount_idr' => (int) $entry->amount_idr,
            ];
        }

        foreach ($summary['refunds'] as $refund) {
            $storePrefix = $includeStorePrefix && $refund->businessProfile?->business_name_optional
                ? '['.$refund->businessProfile->business_name_optional.'] '
                : '';
            $items[] = [
                'sort_date' => $refund->sale_date->toDateString(),
                'sort_order' => 3,
                'sort_id' => (int) $refund->id,
                'date_formatted' => $refund->sale_date->translatedFormat('d M Y'),
                'direction' => 'out',
                'platform' => 'Aplikasi / Online',
                'category' => 'Refund Order',
                'description' => $storePrefix.'Refund '.$refund->item_note.' ('.$refund->customer_name.' · '.$refund->order_number.')',
                'qty' => (string) $refund->qty,
                'unit' => 'Porsi',
                'amount_idr' => (int) $refund->manual_refund_idr,
            ];
        }

        usort($items, static fn (array $a, array $b): int => [$a['sort_date'], $a['sort_order'], $a['sort_id']] <=> [$b['sort_date'], $b['sort_order'], $b['sort_id']]);

        $runningBalance = (int) $summary['opening_balance_idr'];

        foreach ($items as $idx => $item) {
            $runningBalance += $item['direction'] === 'in'
                ? $item['amount_idr']
                : -$item['amount_idr'];

            $items[$idx]['running_balance_idr'] = $runningBalance;
        }

        return $items;
    }

    private function formatPeriodLabel(CarbonInterface $start, CarbonInterface $end): string
    {
        if ($start->isSameDay($end)) {
            return $start->translatedFormat('d F Y');
        }

        return $start->translatedFormat('d M Y').' s.d. '.$end->translatedFormat('d M Y');
    }

    private function buildFilename(CarbonInterface $start, CarbonInterface $end, string $ext): string
    {
        if ($start->isSameDay($end)) {
            return 'rinciin-arus-kas-'.$start->format('Y-m-d').'.'.$ext;
        }

        return 'rinciin-arus-kas-'.$start->format('Y-m-d').'-sd-'.$end->format('Y-m-d').'.'.$ext;
    }

    private function resolveLogoDataUri(): ?string
    {
        $candidates = [
            public_path('images/rinciin/rinciin-logo-horizontal.png'),
            public_path('images/rinciin/rinciin-icon-192.png'),
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                $raw = file_get_contents($path);
                if ($raw !== false) {
                    return 'data:image/png;base64,'.base64_encode($raw);
                }
            }
        }

        return null;
    }
}
