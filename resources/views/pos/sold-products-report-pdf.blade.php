<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Barang Terjual POS</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 11px; }
        h1 { margin: 0 0 6px; font-size: 20px; }
        .meta { margin-bottom: 14px; color: #4b5563; }
        .summary { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .summary td { border: 1px solid #e5e7eb; padding: 8px; }
        .summary .label { color: #6b7280; font-size: 10px; text-transform: uppercase; }
        .summary .value { margin-top: 2px; font-size: 15px; font-weight: bold; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #d1d5db; padding: 6px; }
        table.data th { background: #f3f4f6; text-transform: uppercase; font-size: 9px; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <h1>Laporan Barang yang Sudah Dijual - POS</h1>
    <div class="meta">
        Dicetak: {{ $printedAt->format('d/m/Y H:i') }}<br>
        Filter: {{ $filters['label'] }}
    </div>

    <table class="summary">
        <tr>
            <td>
                <div class="label">Total Qty Terjual</div>
                <div class="value">{{ number_format($summary['quantity'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total Penjualan</div>
                <div class="value">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Total HPP</div>
                <div class="value">Rp {{ number_format($summary['hpp'], 0, ',', '.') }}</div>
            </td>
            <td>
                <div class="label">Estimasi Laba</div>
                <div class="value">Rp {{ number_format($summary['profit'], 0, ',', '.') }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Invoice</th>
                <th>Customer</th>
                <th>Metode</th>
                <th>SKU</th>
                <th>Barang</th>
                <th class="text-center">Qty</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Subtotal</th>
                <th class="text-right">HPP</th>
                <th class="text-right">Estimasi Laba</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
                @php
                    $hppTotal = (float) ($item->subtotal_hpp ?? ((float) ($item->hpp ?? 0) * (int) $item->quantity));
                    $profit = (float) $item->total - $hppTotal;
                    $paymentMethods = [
                        'cash' => 'Tunai',
                        'transfer' => 'Transfer',
                        'e-wallet' => 'E-Wallet',
                        'debt' => 'Hutang',
                    ];
                    $paymentMethod = (string) ($item->transaction?->payment_method ?? '');
                @endphp
                <tr>
                    <td>{{ $item->transaction?->created_at?->format('d/m/Y H:i') ?? '-' }}</td>
                    <td>{{ $item->transaction?->invoice_number ?? '-' }}</td>
                    <td>{{ $item->transaction?->customer?->name ?? 'Tanpa customer' }}</td>
                    <td>{{ $paymentMethods[$paymentMethod] ?? ($paymentMethod !== '' ? ucfirst($paymentMethod) : '-') }}</td>
                    <td>{{ $item->productDisplaySku() }}</td>
                    <td>{{ $item->productDisplayName('-') }}</td>
                    <td class="text-center">{{ number_format((int) $item->quantity, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($hppTotal, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($profit, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" class="text-center muted">Belum ada barang yang terjual pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
