<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Arus Kas - {{ $profile->business_name_optional }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #18181B; font-size: 12px; }
        .header { border-bottom: 2px solid #EA580C; padding-bottom: 10px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; color: #EA580C; }
        .box { background: #FAFAFA; border: 1px solid #E4E4E7; padding: 12px; border-radius: 8px; margin-bottom: 16px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th { text-align: left; font-size: 10px; text-transform: uppercase; color: #71717A; border-bottom: 1px solid #E4E4E7; padding: 6px 4px; }
        td { padding: 7px 4px; border-bottom: 1px solid #F4F4F5; }
        .num { text-align: right; font-weight: bold; }
        .red { color: #DC2626; }
        .green { color: #15803D; }
        .orange { color: #C2410C; }
    </style>
</head>
<body>
    <div class="header">
        <div class="title">Rinciin · Rekap Arus Kas Harian</div>
        <div><strong>{{ $profile->business_name_optional }}</strong> · Tanggal: {{ $date->translatedFormat('d F Y') }}</div>
    </div>

    <div class="box">
        <table>
            <tr><td>Saldo Kas Awal</td><td class="num">Rp {{ number_format($summary['opening_balance_idr'], 0, ',', '.') }}</td></tr>
            <tr><td>Total Kas Masuk</td><td class="num green">+Rp {{ number_format($summary['total_kas_masuk'], 0, ',', '.') }}</td></tr>
            <tr><td>Total Kas Keluar Riil</td><td class="num red">-Rp {{ number_format($summary['total_kas_keluar_riil'], 0, ',', '.') }}</td></tr>
            <tr><td><strong>Saldo Kas Akhir</strong></td><td class="num"><strong>Rp {{ number_format($summary['saldo_kas_akhir'], 0, ',', '.') }}</strong></td></tr>
            <tr><td>Laba Bersih Usaha (Menu 3)</td><td class="num orange">Rp {{ number_format($summary['pendapatan_bersih_usaha'], 0, ',', '.') }}</td></tr>
        </table>
    </div>

    <table>
        <thead>
            <tr>
                <th>Keterangan Transaksi</th>
                <th>Platform</th>
                <th>Qty &amp; Satuan</th>
                <th class="num">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($summary['sales'] as $s)
                <tr>
                    <td>Penjualan: {{ $s->product_name_snapshot }}</td>
                    <td>Offline / Warung</td>
                    <td>{{ $s->qty }} Porsi</td>
                    <td class="num green">+Rp {{ number_format($s->total_omzet_idr, 0, ',', '.') }}</td>
                </tr>
            @endforeach
            @foreach ($summary['entries'] as $e)
                <tr>
                    <td>{{ $e->description }} ({{ $e->expense_category->label() }})</td>
                    <td>{{ $e->platformLabel() }}</td>
                    <td>{{ $e->formattedQty() }} {{ $e->unit_name }}</td>
                    <td class="num {{ $e->entry_type->value === 'keluar' ? 'red' : 'green' }}">
                        {{ $e->entry_type->value === 'keluar' ? '-Rp ' : '+Rp ' }}{{ number_format($e->amount_idr, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
            @foreach ($summary['refunds'] as $r)
                <tr>
                    <td class="red">Refund: {{ $r->item_note }} ({{ $r->customer_name }} · {{ $r->order_number }})</td>
                    <td>Aplikasi / Online</td>
                    <td>{{ $r->qty }} Porsi</td>
                    <td class="num red">-Rp {{ number_format($r->manual_refund_idr, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
