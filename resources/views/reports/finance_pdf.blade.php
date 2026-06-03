<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 20mm 15mm 15mm 15mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            color: #111;
        }

        .section {
            margin-bottom: 18px;
        }

        .section + .section {
            page-break-before: always;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #1e3a8a;
            margin-bottom: 4px;
        }

        .section-meta {
            font-size: 11px;
            color: #444;
            margin-bottom: 10px;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table thead th {
            font-weight: bold;
            text-align: left;
            border-bottom: 1px solid #333;
            padding: 6px 4px;
        }

        .table tbody td {
            padding: 4px;
            vertical-align: top;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .muted {
            color: #666;
        }

        .indent {
            padding-left: 14px;
        }

        .section-row td {
            font-weight: bold;
            padding-top: 6px;
        }

        .subtotal td {
            border-top: 1px solid #333;
            font-weight: bold;
        }

        .note {
            margin-top: 8px;
            font-style: italic;
            color: #444;
        }

        .detail-table thead th {
            font-size: 10px;
        }

        .detail-table tbody td {
            font-size: 10px;
            border-bottom: 1px solid #ddd;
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
    </style>
</head>
<body>
@php
    $formatRupiah = function ($value) {
        return 'Rp ' . number_format((float) ($value ?? 0), 0, ',', '.');
    };

    $finances = $finances ?? collect();
    foreach ([
        'omsetPos',
        'omsetService',
        'manualIncome',
        'omsetPrinting',
        'totalIncome',
        'hppPos',
        'hppService',
        'hppPrinting',
        'hppWarranty',
        'employeePartLoanIncome',
        'employeePartLoanHpp',
        'employeePartLoanReceivable',
        'employeePartLoanPayment',
        'employeePartLoanGrossProfit',
        'totalHpp',
        'taxExpense',
        'operationalExpense',
        'grossProfit',
        'netProfit',
        'cashIn',
        'purchasingCash',
        'operationalCash',
        'netCashIncrease',
        'cashAdvanceRepayment',
        'cashAdvanceDisbursement',
        'cashAccountBalance',
        'inventoryValue',
        'customerDebt',
        'cashAdvanceReceivable',
        'supplierDebt',
        'taxPayable',
        'totalAssets',
        'totalLiabilities',
        'equity',
    ] as $moneyVariable) {
        if (! isset($$moneyVariable)) {
            $$moneyVariable = 0;
        }
    }
@endphp

<div class="section">
    <div class="section-title">LAPORAN LABA RUGI</div>
    <div class="section-meta">
        <div>Periode: {{ $start->translatedFormat('d F Y') }} s/d {{ $end->translatedFormat('d F Y') }}</div>
        <div>Nama Toko: {{ $storeName }}</div>
    </div>
    <table class="table">
        <thead>
        <tr>
            <th>KETERANGAN</th>
            <th class="text-right">NOMINAL (Rp)</th>
        </tr>
        </thead>
        <tbody>
        <tr class="section-row">
            <td>A. Pendapatan</td>
            <td></td>
        </tr>
        <tr>
            <td class="indent">Omset POS</td>
            <td class="text-right">{{ $formatRupiah($omsetPos) }}</td>
        </tr>
        <tr>
            <td class="indent">Omset Service</td>
            <td class="text-right">{{ $formatRupiah($omsetService) }}</td>
        </tr>
        <tr>
            <td class="indent">Omset Percetakan</td>
            <td class="text-right">{{ $formatRupiah($omsetPrinting ?? 0) }}</td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Total Pendapatan</td>
            <td class="text-right">{{ $formatRupiah($totalIncome) }}</td>
        </tr>

        <tr class="section-row">
            <td>B. Harga Pokok Penjualan (HPP)</td>
            <td></td>
        </tr>
        <tr>
            <td class="indent">HPP POS</td>
            <td class="text-right">{{ $formatRupiah($hppPos) }}</td>
        </tr>
        <tr>
            <td class="indent">HPP Service</td>
            <td class="text-right">{{ $formatRupiah($hppService) }}</td>
        </tr>
        <tr>
            <td class="indent">HPP Percetakan</td>
            <td class="text-right">{{ $formatRupiah($hppPrinting ?? 0) }}</td>
        </tr>
        <tr>
            <td class="indent">HPP Garansi Service</td>
            <td class="text-right">{{ $formatRupiah($hppWarranty ?? 0) }}</td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Total HPP</td>
            <td class="text-right">{{ $formatRupiah($totalHpp) }}</td>
        </tr>

        <tr class="section-row subtotal">
            <td>C. Laba Kotor</td>
            <td class="text-right">{{ $formatRupiah($grossProfit) }}</td>
        </tr>

        <tr class="section-row">
            <td>D. Biaya Operasional</td>
            <td class="text-right">{{ $formatRupiah($operationalExpense) }}</td>
        </tr>
        <tr>
            <td class="indent">PPN Keluaran</td>
            <td class="text-right">{{ $formatRupiah($taxExpense ?? 0) }}</td>
        </tr>

        <tr class="section-row subtotal">
            <td>E. Laba Bersih</td>
            <td class="text-right">{{ $formatRupiah($netProfit) }}</td>
        </tr>
        </tbody>
    </table>
    <div class="note">Pembelian stok dan kasbon tidak mengurangi laba, hanya mengubah kas menjadi persediaan/piutang kasbon.</div>
</div>

<div class="section">
    <div class="section-title">LAPORAN ARUS KAS</div>
    <table class="table">
        <thead>
        <tr>
            <th>KETERANGAN</th>
            <th class="text-right">NOMINAL (Rp)</th>
        </tr>
        </thead>
        <tbody>
        <tr class="section-row">
            <td>Kas Masuk</td>
            <td class="text-right">{{ $formatRupiah($cashIn) }}</td>
        </tr>
        <tr>
            <td class="indent">Pembayaran Kasbon</td>
            <td class="text-right">{{ $formatRupiah($cashAdvanceRepayment ?? 0) }}</td>
        </tr>
        <tr class="section-row">
            <td>Kas Keluar</td>
            <td></td>
        </tr>
        <tr>
            <td class="indent">Belanja Stok / Purchasing</td>
            <td class="text-right">{{ $formatRupiah($purchasingCash) }}</td>
        </tr>
        <tr>
            <td class="indent">Biaya Operasional Kas</td>
            <td class="text-right">{{ $formatRupiah($operationalCash) }}</td>
        </tr>
        <tr>
            <td class="indent">Pencairan Kasbon</td>
            <td class="text-right">{{ $formatRupiah($cashAdvanceDisbursement ?? 0) }}</td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Total Kas Keluar</td>
            <td class="text-right">{{ $formatRupiah($purchasingCash + $operationalCash + ($cashAdvanceDisbursement ?? 0)) }}</td>
        </tr>
        <tr class="section-row subtotal">
            <td>Kenaikan / Penurunan Kas Bersih</td>
            <td class="text-right">{{ $formatRupiah($netCashIncrease) }}</td>
        </tr>
        <tr class="section-row subtotal">
            <td>Saldo Kas Global Saat Ini</td>
            <td class="text-right">{{ $formatRupiah($cashAccountBalance) }}</td>
        </tr>
        </tbody>
    </table>
    <div class="note">HPP tidak mempengaruhi arus kas karena merupakan pengakuan beban non-kas; kasbon disajikan sebagai arus kas pembiayaan/piutang karyawan.</div>
</div>

<div class="section">
    <div class="section-title">NERACA</div>
    <div class="section-meta">Per {{ $end->translatedFormat('d F Y') }}</div>
    <table class="table">
        <thead>
        <tr>
            <th>POS</th>
            <th class="text-right">NOMINAL (Rp)</th>
        </tr>
        </thead>
        <tbody>
        <tr class="section-row">
            <td>ASET</td>
            <td></td>
        </tr>
        <tr>
            <td class="indent">Kas</td>
            <td class="text-right">{{ $formatRupiah($cashAccountBalance) }}</td>
        </tr>
        <tr>
            <td class="indent">Persediaan</td>
            <td class="text-right">{{ $formatRupiah($inventoryValue) }}</td>
        </tr>
        <tr>
            <td class="indent">Piutang (Hutang Customer)</td>
            <td class="text-right">{{ $formatRupiah($customerDebt ?? 0) }}</td>
        </tr>
        <tr>
            <td class="indent">Piutang Kasbon Karyawan</td>
            <td class="text-right">{{ $formatRupiah($cashAdvanceReceivable ?? 0) }}</td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Total Aset</td>
            <td class="text-right">{{ $formatRupiah($totalAssets) }}</td>
        </tr>
        <tr class="section-row">
            <td>KEWAJIBAN</td>
            <td></td>
        </tr>
        <tr>
            <td class="indent">Hutang Supplier</td>
            <td class="text-right">{{ $formatRupiah($supplierDebt ?? 0) }}</td>
        </tr>
        <tr>
            <td class="indent">Utang PPN Keluaran</td>
            <td class="text-right">{{ $formatRupiah($taxPayable ?? 0) }}</td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Total Kewajiban</td>
            <td class="text-right">{{ $formatRupiah($totalLiabilities) }}</td>
        </tr>
        <tr class="section-row">
            <td>MODAL</td>
            <td></td>
        </tr>
        <tr class="subtotal">
            <td class="indent">Modal (Residual)</td>
            <td class="text-right">{{ $formatRupiah($equity) }}</td>
        </tr>
        </tbody>
    </table>
    <div class="note">
        Modal dihitung secara residual. Jika kelak ada setoran/penarikan modal, gunakan akun modal terpisah.
    </div>
</div>

<div class="section">
    <div class="section-title">DETAIL TRANSAKSI</div>
    <table class="table detail-table">
        <thead>
        <tr>
            <th width="12%">Tanggal</th>
            <th width="10%">Jenis</th>
            <th width="18%">Kategori</th>
            <th width="14%">Sumber</th>
            <th width="16%">Dampak</th>
            <th width="12%" class="text-right">Nominal</th>
            <th width="18%">Catatan</th>
        </tr>
        </thead>
        <tbody>
        @forelse($finances as $finance)
            @php
                $impactLabel = 'Lainnya';
                if ($finance->source === 'kasbon') {
                    $impactLabel = 'Kas & Piutang Kasbon';
                } elseif ($finance->source === 'kasbon_payment') {
                    $impactLabel = 'Kas & Pelunasan Kasbon';
                } elseif ($finance->category === 'Hutang' && $finance->debt_direction === 'in') {
                    $impactLabel = 'Piutang';
                } elseif ($finance->category === 'Hutang' && $finance->debt_direction === 'out') {
                    $impactLabel = 'Kewajiban';
                } elseif ($finance->type === 'income' && $finance->impact_cash) {
                    $impactLabel = 'Kas & Laba';
                } elseif ($finance->type === 'expense' && in_array($finance->category, ['HPP', 'HPP Garansi'], true)) {
                    $impactLabel = 'Laba';
                } elseif ($finance->type === 'expense' && $finance->source === 'purchase') {
                    $impactLabel = 'Kas & Aset';
                } elseif ($finance->type === 'expense' && $finance->impact_cash) {
                    $impactLabel = 'Kas & Laba';
                }
            @endphp
            <tr>
                <td>{{ $finance->recorded_at->format('d/m/Y') }}</td>
                <td>{{ ucfirst($finance->type) }}</td>
                <td>{{ $finance->category ?? '-' }}</td>
                <td>{{ $finance->source ?? '-' }}</td>
                <td>{{ $impactLabel }}</td>
                <td class="text-right">{{ $formatRupiah($finance->nominal) }}</td>
                <td>{{ $finance->note ?? '-' }}</td>
            </tr>
        @empty
            <tr>
                <td colspan="7" class="text-center muted">Tidak ada transaksi</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="footer">
    Laporan ini dihasilkan otomatis oleh Sistem Keuangan {{ $appName }} — Tanggal cetak:
    {{ now()->translatedFormat('d F Y H:i') }}
</div>
</body>
</html>
