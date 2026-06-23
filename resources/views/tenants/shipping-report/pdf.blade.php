<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Pengiriman Tenant</title>
    <style>
        @page { size: A4 landscape; margin: 14mm 12mm 14mm 12mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 9px; color: #111827; }
        .header { border-bottom: 2px solid #1e40af; padding-bottom: 8px; margin-bottom: 10px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: top; }
        .company h1 { margin: 0; font-size: 13px; color: #1e40af; }
        .company p, .meta p { margin: 2px 0; color: #4b5563; }
        .title { text-align: center; }
        .title h2 { margin: 0; font-size: 15px; color: #1e40af; letter-spacing: .5px; }
        .title p { margin: 3px 0 0; color: #4b5563; }
        .meta { text-align: right; }
        .summary { margin: 10px 0 12px; border-left: 3px solid #1e40af; background: #eff6ff; padding: 8px; }
        .summary h3 { margin: 0 0 7px; font-size: 10px; color: #1e40af; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td { width: 25%; padding: 5px; border: 1px solid #dbeafe; background: #fff; }
        .label { display: block; font-size: 8px; color: #6b7280; font-weight: bold; text-transform: uppercase; }
        .value { display: block; margin-top: 3px; font-size: 11px; font-weight: bold; color: #111827; }
        .value.money { color: #1d4ed8; }
        .value.success { color: #15803d; }
        .section-title { margin: 12px 0 6px; font-size: 11px; font-weight: bold; color: #1e3a8a; }
        table.detail { width: 100%; border-collapse: collapse; }
        .detail thead th { border-bottom: 1px solid #111827; padding: 6px 4px; text-align: left; font-size: 8px; color: #111827; }
        .detail tbody td { border-bottom: 1px solid #e5e7eb; padding: 5px 4px; vertical-align: top; }
        .text-right { text-align: right; }
        .muted { color: #6b7280; }
        .badge { display: inline-block; border: 1px solid #bfdbfe; background: #eff6ff; border-radius: 999px; padding: 2px 6px; color: #1d4ed8; font-size: 8px; font-weight: bold; }
        .footer { position: fixed; left: 12mm; right: 12mm; bottom: 7mm; border-top: 1px solid #d1d5db; padding-top: 4px; color: #6b7280; font-size: 8px; }
    </style>
</head>
<body>
@php
    $formatRupiah = fn ($value) => 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
@endphp

<div class="header">
    <table class="header-table">
        <tr>
            <td class="company" style="width: 32%;">
                <h1>{{ config('app.name', 'POS Laravel') }}</h1>
                <p>Central Tenant Management</p>
                <p>Laporan operasional pengiriman POS</p>
            </td>
            <td class="title" style="width: 36%;">
                <h2>LAPORAN PENGIRIMAN TENANT</h2>
                <p>Tenant / Subdomain • Paket • Biaya • Tracking</p>
            </td>
            <td class="meta" style="width: 32%;">
                <p><strong>Periode:</strong> {{ \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d M Y') }} s/d {{ \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d M Y') }}</p>
                <p><strong>Dicetak:</strong> {{ now()->format('d M Y H:i') }}</p>
            </td>
        </tr>
    </table>
</div>

<div class="summary">
    <h3>RINGKASAN LAPORAN</h3>
    <table class="summary-table">
        <tr>
            <td><span class="label">Total Pengiriman</span><span class="value">{{ number_format($summary['total_shipments']) }}</span></td>
            <td><span class="label">Total Biaya Kirim</span><span class="value money">{{ $formatRupiah($summary['total_cost']) }}</span></td>
            <td><span class="label">Tenant Mengirim</span><span class="value">{{ number_format($summary['tenant_count']) }}</span></td>
            <td><span class="label">Delivered</span><span class="value success">{{ number_format($summary['delivered_count']) }}</span></td>
        </tr>
    </table>
</div>

<div class="section-title">DETAIL PENGIRIMAN</div>
<table class="detail">
    <thead>
        <tr>
            <th style="width: 14%;">Tenant / Subdomain</th>
            <th style="width: 13%;">Transaksi</th>
            <th style="width: 17%;">Paket Pengiriman</th>
            <th style="width: 10%;" class="text-right">Biaya</th>
            <th style="width: 11%;">Waktu</th>
            <th style="width: 10%;">Status</th>
            <th style="width: 13%;">Pengirim / Penerima</th>
            <th style="width: 12%;">Tracking</th>
        </tr>
    </thead>
    <tbody>
        @forelse($rows as $row)
            <tr>
                <td><strong>{{ $row['tenant_name'] }}</strong><br><span class="muted">{{ $row['subdomain'] }}</span></td>
                <td><strong>{{ $row['awb_no'] }}</strong><br><span class="muted">Invoice: {{ $row['invoice_number'] }}</span></td>
                <td><strong>{{ $row['package_label'] }}</strong><br><span class="muted">{{ strtoupper($row['provider']) }} • {{ $row['weight_kg'] }} kg</span></td>
                <td class="text-right"><strong>{{ $formatRupiah($row['shipping_cost']) }}</strong></td>
                <td>{{ $row['sent_at_label'] }}</td>
                <td><span class="badge">{{ $row['status_label'] }}</span></td>
                <td>{{ $row['shipper_name'] }}<br><span class="muted">{{ $row['receiver_name'] }}</span></td>
                <td>{{ $row['last_tracked_at_label'] }}</td>
            </tr>
        @empty
            <tr><td colspan="8" style="text-align:center; padding: 18px; color:#6b7280;">Tidak ada data pengiriman pada filter ini.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="footer">Laporan ini dibuat otomatis dari modul Central Tenant Management.</div>
</body>
</html>
