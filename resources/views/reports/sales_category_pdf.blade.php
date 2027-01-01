<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Penjualan per Kategori</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #222; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { color: #555; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #999; padding: 4px; text-align: right; }
        th { background: #d9e1f2; text-align: center; }
        td.left, th.left { text-align: left; }
        tr.total { font-weight: bold; background: #f2f2f2; }
        .note { color: #555; font-size: 8px; }
    </style>
</head>
<body>
    <h1>Penjualan per Kategori</h1>
    <div class="meta">Periode: {{ $report['period']['from'] }} - {{ $report['period']['to'] }}</div>
    <table>
        <thead>
            <tr>
                <th class="left">Kategori</th>
                <th>Qty</th>
                <th>Subtotal Kotor</th>
                <th>Diskon Item</th>
                <th>Diskon Transaksi</th>
                <th>Net</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($report['categories'] as $category)
            <tr>
                <td class="left">{{ $category['name'] }}</td>
                <td>{{ $category['quantity'] }}</td>
                <td>Rp {{ number_format($category['gross'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($category['item_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($category['transaction_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($category['net'], 0, ',', '.') }}</td>
            </tr>
            @foreach ($category['products'] as $product)
                <tr>
                    <td class="left" style="padding-left: 18px;">{{ $product['name'] }}</td>
                    <td>{{ $product['quantity'] }}</td>
                    <td>Rp {{ number_format($product['gross'], 0, ',', '.') }}</td>
                    <td>Rp {{ number_format($product['discount'], 0, ',', '.') }}</td>
                    <td></td>
                    <td>Rp {{ number_format($product['subtotal'], 0, ',', '.') }}</td>
                </tr>
            @endforeach
        @endforeach
            <tr>
                <td class="left">Jasa/Lainnya</td>
                <td>{{ $report['other']['quantity'] }}</td>
                <td>Rp {{ number_format($report['other']['gross'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['other']['item_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['other']['transaction_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['other']['net'], 0, ',', '.') }}</td>
            </tr>
            <tr class="total">
                <td class="left">TOTAL</td>
                <td>{{ $report['grand_total']['quantity'] }}</td>
                <td>Rp {{ number_format($report['grand_total']['gross'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['grand_total']['item_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['grand_total']['transaction_discount'], 0, ',', '.') }}</td>
                <td>Rp {{ number_format($report['grand_total']['net'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>
    <div class="note">
        Reconciliation: transaksi net Rp {{ number_format($report['reconciliation']['transactions_net'], 0, ',', '.') }};
        Finance Penjualan penerimaan Rp {{ number_format($report['reconciliation']['finance_penjualan_paid'], 0, ',', '.') }};
        selisih Rp {{ number_format($report['reconciliation']['difference'], 0, ',', '.') }}.
        Selisih wajar karena Finance memakai nominal penerimaan/DP, pajak, ongkir, dan transaksi utang.
        Data lama tanpa diskon item memakai alokasi estimasi diskon transaksi per garis item.
    </div>
</body>
</html>