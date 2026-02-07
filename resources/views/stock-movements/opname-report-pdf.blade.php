<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stock Opname</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 18mm 15mm 22mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            color: #111;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .logo-cell {
            width: 70px;
            vertical-align: top;
        }

        .logo {
            width: 64px;
            height: 64px;
            object-fit: contain;
        }

        .store-name {
            font-size: 16px;
            font-weight: bold;
        }

        .store-meta {
            font-size: 10px;
            color: #444;
            line-height: 1.4;
        }

        .divider {
            border-bottom: 1px solid #333;
            margin: 8px 0 14px 0;
        }

        .doc-title {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 6px;
        }

        .info-table,
        .summary-table,
        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 4px 6px;
            vertical-align: top;
        }

        .label {
            color: #555;
            width: 32%;
        }

        .summary-table th,
        .summary-table td,
        .detail-table th,
        .detail-table td {
            padding: 6px 5px;
            border: 1px solid #e0e0e0;
        }

        .summary-table th {
            background: #f3f4f6;
            text-align: left;
        }

        .detail-table th {
            background: #f9fafb;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.02em;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .section-title {
            font-weight: bold;
            margin: 14px 0 6px 0;
        }

        .footer {
            position: fixed;
            left: 15mm;
            right: 15mm;
            bottom: 8mm;
            border-top: 1px solid #ccc;
            padding-top: 4px;
            font-size: 9px;
            color: #555;
        }

        .footer-table {
            width: 100%;
            border-collapse: collapse;
        }

        .footer-table td {
            vertical-align: top;
        }
    </style>
</head>
<body>
@php
    $formatRupiah = function ($value) {
        return 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    };
@endphp

<table class="header-table">
    <tr>
        <td class="logo-cell">
            @if (!empty($store['logo_path']))
                <img src="{{ $store['logo_path'] }}" alt="{{ $store['name'] }}" class="logo">
            @endif
        </td>
        <td>
            <div class="store-name">{{ $store['name'] }}</div>
            <div class="store-meta">
                @if (!empty($store['address']))
                    <div>{{ $store['address'] }}</div>
                @endif
                @if (!empty($store['phone']))
                    <div>Telp/WA: {{ $store['phone'] }}</div>
                @endif
                @if (!empty($store['email']))
                    <div>Email: {{ $store['email'] }}</div>
                @endif
            </div>
        </td>
    </tr>
</table>

<div class="divider"></div>

<div class="doc-title">LAPORAN STOCK OPNAME</div>

<table class="info-table">
    <tr>
        <td class="label">Nomor Dokumen</td>
        <td>: {{ $stockOpname->document_number ?? '-' }}</td>
        <td class="label">Tanggal Cetak</td>
        <td>: {{ $printedAt->format('d M Y H:i') }}</td>
    </tr>
    <tr>
        <td class="label">Tanggal Opname</td>
        <td>: {{ $stockOpname->counted_at->format('d M Y') }}</td>
        <td class="label">Petugas Opname</td>
        <td>: {{ $stockOpname->user?->name ?? '-' }}</td>
    </tr>
    <tr>
        <td class="label">Status Dokumen</td>
        <td>: {{ ucfirst($stockOpname->status) }}</td>
        <td></td>
        <td></td>
    </tr>
</table>

<div class="section-title">Ringkasan Stock Opname</div>
<table class="summary-table">
    <thead>
        <tr>
            <th>Total Produk</th>
            <th>Total Selisih Masuk</th>
            <th>Total Selisih Keluar</th>
            <th>Total Nilai Selisih (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td class="text-center">{{ $stockOpname->total_products ?: $stockOpname->items->count() }}</td>
            <td class="text-center">{{ $stockOpname->total_in }}</td>
            <td class="text-center">{{ $stockOpname->total_out }}</td>
            <td class="text-right">{{ $formatRupiah($stockOpname->total_value) }}</td>
        </tr>
    </tbody>
</table>

<div class="section-title">Detail Produk</div>
<table class="detail-table">
    <thead>
        <tr>
            <th style="width: 4%;">No</th>
            <th>Nama Produk</th>
            <th style="width: 12%;">Stok Sistem</th>
            <th style="width: 12%;">Stok Fisik</th>
            <th style="width: 10%;">Selisih</th>
            <th style="width: 12%;">Status</th>
            <th style="width: 16%;">Nilai Selisih (Rp)</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($stockOpname->items as $index => $item)
            @php
                $statusLabel = match ($item->status) {
                    'sesuai' => 'Sesuai',
                    'lebih' => 'Lebih',
                    'kurang' => 'Kurang',
                    default => ucfirst($item->status),
                };
            @endphp
            <tr>
                <td class="text-center">{{ $index + 1 }}</td>
                <td>{{ $item->product->name }}</td>
                <td class="text-center">{{ $item->system_stock }}</td>
                <td class="text-center">{{ $item->physical_stock }}</td>
                <td class="text-center">{{ $item->difference }}</td>
                <td class="text-center">{{ $statusLabel }}</td>
                <td class="text-right">{{ $formatRupiah(abs($item->difference) * $item->cost_price) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="footer">
    <table class="footer-table">
        <tr>
            <td>Catatan: Dokumen ini dihasilkan otomatis oleh sistem.</td>
            <td class="text-right">Dicetak: {{ $printedAt->format('d M Y H:i') }}</td>
        </tr>
    </table>
</div>

<script type="text/php">
    if (isset($pdf)) {
        $text = "Page {PAGE_NUM} of {PAGE_COUNT}";
        $font = $fontMetrics->getFont("Helvetica", "normal");
        $pdf->text(520, 820, $text, $font, 8);
    }
</script>
</body>
</html>
