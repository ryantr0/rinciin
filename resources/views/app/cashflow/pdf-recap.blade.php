<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Arus Kas {{ $businessTitle ?? $profile->business_name_optional }}</title>
    <style>
        @page {
            margin: 16mm 15mm 16mm 15mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #111111;
            background: #FFFFFF;
            font-size: 10px;
            line-height: 1.45;
            margin: 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table {
            border-bottom: 2px solid #111111;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .header-table td {
            vertical-align: middle;
            padding: 0 0 10px 0;
        }
        .logo-img {
            height: 44px;
            width: auto;
            display: block;
        }
        .doc-title {
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #000000;
            text-align: right;
            margin: 0;
        }
        .doc-subtitle {
            font-size: 9.5px;
            color: #52525B;
            text-align: right;
            margin-top: 2px;
        }
        .meta-box {
            border: 1px solid #111111;
            background: #FAFAFA;
            padding: 10px 12px;
            margin-bottom: 14px;
        }
        .meta-box td {
            padding: 2px 4px;
            vertical-align: top;
            font-size: 9.5px;
        }
        .meta-label {
            color: #71717A;
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-value {
            color: #111111;
            font-weight: bold;
            font-size: 10.5px;
        }
        .kpi-table {
            margin-bottom: 10px;
        }
        .kpi-cell {
            width: 25%;
            border: 1px solid #D4D4D8;
            background: #FFFFFF;
            padding: 9px 10px;
            vertical-align: top;
        }
        .kpi-cell-final {
            width: 25%;
            border: 1px solid #111111;
            background: #111111;
            color: #FFFFFF;
            padding: 9px 10px;
            vertical-align: top;
        }
        .kpi-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #71717A;
            margin-bottom: 4px;
        }
        .kpi-cell-final .kpi-label {
            color: #D4D4D8;
        }
        .kpi-num {
            font-size: 12.5px;
            font-weight: bold;
            color: #111111;
        }
        .kpi-cell-final .kpi-num {
            color: #FFFFFF;
        }
        .sub-summary {
            border: 1px solid #E4E4E7;
            background: #FAFAFA;
            margin-bottom: 16px;
        }
        .sub-summary td {
            padding: 7px 10px;
            font-size: 9px;
            border-right: 1px solid #E4E4E7;
        }
        .sub-summary td:last-child {
            border-right: none;
        }
        .section-heading {
            font-size: 10.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #111111;
            margin: 0 0 6px 0;
        }
        .ledger-table {
            border: 1px solid #111111;
        }
        .ledger-table thead th {
            background: #111111;
            color: #FFFFFF;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 7px 6px;
            text-align: left;
            border-right: 1px solid #27272A;
        }
        .ledger-table thead th.num,
        .ledger-table td.num {
            text-align: right;
            white-space: nowrap;
        }
        .ledger-table tbody td {
            padding: 6.5px 6px;
            border-bottom: 1px solid #E4E4E7;
            border-right: 1px solid #F4F4F5;
            font-size: 9px;
            vertical-align: top;
            color: #18181B;
        }
        .ledger-table tbody tr.alt {
            background: #FAFAFA;
        }
        .ledger-table tfoot td {
            padding: 8px 6px;
            background: #F4F4F5;
            border-top: 2px solid #111111;
            font-size: 9.5px;
            font-weight: bold;
            color: #111111;
        }
        .badge-in {
            display: inline-block;
            border: 1px solid #15803D;
            color: #15803D;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 4px;
            text-transform: uppercase;
        }
        .badge-out {
            display: inline-block;
            border: 1px solid #B91C1C;
            color: #B91C1C;
            font-size: 7.5px;
            font-weight: bold;
            padding: 1px 4px;
            text-transform: uppercase;
        }
        .income-text {
            color: #15803D !important;
            font-weight: bold;
        }
        .expense-text {
            color: #B91C1C !important;
            font-weight: bold;
        }
        .muted {
            color: #52525B;
            font-size: 8px;
        }
        .doc-footer {
            margin-top: 16px;
            padding-top: 8px;
            border-top: 1px solid #D4D4D8;
            font-size: 8px;
            color: #71717A;
        }
    </style>
</head>
<body>
    {{-- Header Resmi: Logo Rinciin (warna asli) + Judul Monokrom Hitam Putih --}}
    <table class="header-table">
        <tr>
            <td style="width: 50%;">
                @if (!empty($logoDataUri))
                    <img src="{{ $logoDataUri }}" alt="Rinciin" class="logo-img">
                @else
                    <div style="font-size: 18px; font-weight: bold; color: #000000;">Rinciin</div>
                @endif
            </td>
            <td style="width: 50%;">
                <div class="doc-title">LAPORAN REKAP ARUS KAS</div>
                <div class="doc-subtitle">Periode: <strong>{{ $periodLabel }}</strong> ({{ $summary['days_count'] }} hari)</div>
                <div class="doc-subtitle">Dicetak: {{ $generatedAt }}</div>
            </td>
        </tr>
    </table>

    {{-- Identitas Outlet / Usaha --}}
    <div class="meta-box">
        <table>
            <tr>
                <td style="width: 55%;">
                    <div class="meta-label">Nama Usaha / Outlet</div>
                    <div class="meta-value">{{ $businessTitle ?? $profile->business_name_optional }}</div>
                    @if (empty($isCombined) && $profile?->category_optional)
                        <div class="muted">Kategori: {{ $profile->category_optional }}</div>
                    @endif
                </td>
                <td style="width: 45%;">
                    <div class="meta-label">Kontak &amp; Lokasi</div>
                    <div style="color: #111111; font-weight: bold;">
                        {{ !empty($isCombined) ? ($profile?->user?->formattedWhatsapp() ?? '') : ($profile?->phone_optional ?: ($profile?->user?->formattedWhatsapp() ?? '')) }}
                    </div>
                    @if (empty($isCombined) && ($profile?->address_optional || $profile?->city_optional))
                        <div class="muted">{{ implode(', ', array_filter([$profile->address_optional, $profile->city_optional])) }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- Ringkasan 4 Kartu KPI Utama (Hitam Putih, Kecuali Pemasukan Hijau & Pengeluaran Merah) --}}
    <table class="kpi-table">
        <tr>
            <td class="kpi-cell">
                <div class="kpi-label">Saldo Kas Awal</div>
                <div class="kpi-num">Rp {{ number_format($summary['opening_balance_idr'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Pemasukan</div>
                <div class="kpi-num income-text">+Rp {{ number_format($summary['total_kas_masuk'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell">
                <div class="kpi-label">Total Pengeluaran</div>
                <div class="kpi-num expense-text">-Rp {{ number_format($summary['total_kas_keluar_riil'], 0, ',', '.') }}</div>
            </td>
            <td class="kpi-cell-final">
                <div class="kpi-label">Saldo Kas Akhir</div>
                <div class="kpi-num">Rp {{ number_format($summary['saldo_kas_akhir'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    {{-- Rekonsiliasi Tambahan --}}
    <table class="sub-summary">
        <tr>
            <td style="width: 25%;">
                <div class="meta-label">Arus Kas Bersih</div>
                <div class="{{ $summary['arus_kas_bersih'] >= 0 ? 'income-text' : 'expense-text' }}">
                    {{ $summary['arus_kas_bersih'] >= 0 ? '+Rp '.number_format($summary['arus_kas_bersih'], 0, ',', '.') : '-Rp '.number_format(abs($summary['arus_kas_bersih']), 0, ',', '.') }}
                </div>
            </td>
            <td style="width: 25%;">
                <div class="meta-label">Omzet Penjualan</div>
                <div class="income-text">+Rp {{ number_format($summary['omzet_masuk'], 0, ',', '.') }}</div>
            </td>
            <td style="width: 25%;">
                <div class="meta-label">Total Terjual</div>
                <div style="font-weight: bold; color: #111111;">{{ number_format($summary['total_porsi'], 0, ',', '.') }} Porsi</div>
            </td>
            <td style="width: 25%;">
                <div class="meta-label">Laba Bersih Usaha</div>
                <div style="font-weight: bold; color: #111111;">
                    {{ $summary['pendapatan_bersih_usaha'] >= 0 ? 'Rp '.number_format($summary['pendapatan_bersih_usaha'], 0, ',', '.') : '-Rp '.number_format(abs($summary['pendapatan_bersih_usaha']), 0, ',', '.') }}
                </div>
            </td>
        </tr>
    </table>

    {{-- Tabel Mutasi Kronologis --}}
    <div class="section-heading">Rincian Mutasi Arus Kas</div>
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 12%;">Tanggal</th>
                <th style="width: 9%;">Arus</th>
                <th style="width: 29%;">Keterangan &amp; Kategori</th>
                <th style="width: 13%;">Platform</th>
                <th style="width: 9%;">Qty</th>
                <th class="num" style="width: 14%;">Nominal</th>
                <th class="num" style="width: 14%;">Saldo</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                @php $isIn = $row['direction'] === 'in'; @endphp
                <tr class="{{ $idx % 2 === 1 ? 'alt' : '' }}">
                    <td>{{ $row['date_formatted'] }}</td>
                    <td>
                        <span class="{{ $isIn ? 'badge-in' : 'badge-out' }}">
                            {{ $isIn ? 'Masuk' : 'Keluar' }}
                        </span>
                    </td>
                    <td>
                        <div style="font-weight: bold; color: #111111;">{{ $row['description'] }}</div>
                        <div class="muted">{{ $row['category'] }}</div>
                    </td>
                    <td>{{ $row['platform'] }}</td>
                    <td>{{ $row['qty'] }} {{ $row['unit'] }}</td>
                    <td class="num {{ $isIn ? 'income-text' : 'expense-text' }}">
                        {{ $isIn ? '+Rp ' : '-Rp ' }}{{ number_format($row['amount_idr'], 0, ',', '.') }}
                    </td>
                    <td class="num" style="font-weight: bold; color: #111111;">
                        Rp {{ number_format($row['running_balance_idr'], 0, ',', '.') }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" style="text-align: center; padding: 18px; color: #71717A;">
                        Tidak ada catatan transaksi kas pada periode {{ $periodLabel }}.
                    </td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5">TOTAL MUTASI PERIODE ({{ count($rows) }} transaksi)</td>
                <td class="num">
                    <div class="income-text">+Rp {{ number_format($summary['total_kas_masuk'], 0, ',', '.') }}</div>
                    <div class="expense-text">-Rp {{ number_format($summary['total_kas_keluar_riil'], 0, ',', '.') }}</div>
                </td>
                <td class="num">Rp {{ number_format($summary['saldo_kas_akhir'], 0, ',', '.') }}</td>
            </tr>
        </tfoot>
    </table>

    <table class="doc-footer">
        <tr>
            <td>Dokumen rekap resmi dari Rinciin ({{ $profile->business_name_optional }})</td>
            <td style="text-align: right;">rinciin.com</td>
        </tr>
    </table>
</body>
</html>
