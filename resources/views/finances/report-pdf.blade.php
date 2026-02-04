<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan</title>

    <style>
        /* =====================
           RESET & PAGE SETUP
        ====================== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 9px;
            color: #333;
            background: #fff;
        }

        @page {
            size: A4;
            margin: 15mm;
        }

        /* =====================
           CONTAINER PAGE
        ====================== */
        .page {
            width: 100%;
            page-break-after: always;
        }

        .page:last-child {
            page-break-after: auto;
        }

       /* =====================
        HEADER (FINAL & STABLE)
        ====================== */
        .header {
            border-bottom: 2px solid #1e40af;
            padding-bottom: 6px;
            margin-bottom: 10px;
        }

        .header-top {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr; /* KIRI - TENGAH - KANAN */
            align-items: start;
        }

        /* KIRI */
        .company-info {
            text-align: left;
            padding-left: 6mm;
        }

        .company-info h1 {
            font-size: 12px;
            font-weight: bold;
            color: #1e40af;
        }

        .company-info p {
            font-size: 8px;
            color: #555;
            line-height: 1.2;
        }

        /* TENGAH */
        .report-title {
            text-align: center;
        }

        .report-title h2 {
            font-size: 14px;
            color: #1e40af;
        }

        .report-title p {
            font-size: 9px;
            color: #666;
        }

        /* KANAN (SPACER VISUAL, SENGAJA KOSONG) */
        .header-top::after {
            content: "";
        }



        /* =====================
           SUMMARY
        ====================== */
        .summary-section {
            margin-top: 10px;
            background: #f0f9ff;
            padding: 8px;
            border-left: 3px solid #1e40af;
        }

        .summary-section h3 {
            font-size: 9px;
            margin-bottom: 6px;
            color: #1e40af;
            font-weight: bold;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 6px;
        }

        .summary-item {
            background: #fff;
            border: 1px solid #e5e7eb;
            padding: 4px;
        }

        .summary-item-label {
            font-size: 8px;
            color: #666;
            font-weight: bold;
        }

        .summary-item-value {
            font-size: 9px;
            font-weight: bold;
        }

        .income { color: #15803d; }
        .expense { color: #b91c1c; }
        .profit  { color: #0369a1; }

        /* =====================
           TABLE
        ====================== */
        .table-section {
            margin-top: 12px;
        }

        .table-title {
            font-size: 9px;
            font-weight: bold;
            color: #1e40af;
            border-bottom: 2px solid #1e40af;
            margin-bottom: 4px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 8px;
            page-break-inside: auto;
        }

        thead {
            display: table-header-group;
            background: #1e40af;
            color: #fff;
        }

        th, td {
            border: 1px solid #e5e7eb;
            padding: 3px 4px;
        }

        th {
            text-transform: uppercase;
            font-size: 8px;
        }

        tbody tr {
            page-break-inside: avoid;
        }

        tbody tr:nth-child(even) {
            background: #f9fafb;
        }

        .text-right {
            text-align: right;
            font-family: "Courier New", monospace;
        }

        .type-income {
            color: #15803d;
            font-weight: bold;
        }

        .type-expense {
            color: #b91c1c;
            font-weight: bold;
        }

        .type-inventory {
            color: #1d4ed8;
            font-weight: bold;
        }

        /* =====================
           FOOTER (FIXED)
        ====================== */
        .footer {
            margin-top: 15px;
            border-top: 1px solid #e5e7eb;
            padding-top: 8px;
            font-size: 7px;
            color: #777;
        }

        .footer-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-left: 6mm;   /* geser Tanggal Cetak dikit ke kanan */
        }

        .signature-area {
            margin-top: 10px;
            text-align: right;
            padding-right: 6mm;  /* geser Tanggal Cetak dikit ke kanan */
        }

        .signature {
            display: inline-block;
            width: 120px;
            text-align: center;
        }

        .signature-line {
            margin-top: 30px;
            border-top: 1px solid #333;
        }

        .signature-name {
            font-size: 8px;
            font-weight: bold;
        }

        /* === INI INTI PERBAIKAN === */
        .footer-note {
            margin-top: 15px;
            text-align: center;
            font-size: 9px;
            color: #999;
        }
    </style>
</head>

<body>
<div class="page">

    <!-- HEADER -->
    <div class="header">
        <div class="header-top">
            <div class="company-info">
                <h1>{{ $storeName ?? 'POS KOMPUTER' }}</h1>
                <p>{{ $storeDescription ?? 'Sistem Informasi Penjualan & Layanan' }}</p>
                <p>Telp: {{ $storePhone ?? '(0274) 123-456' }} | Email: {{ $storeEmail ?? 'info@poskomputer.com' }}</p>
            </div>
            <div class="report-title">
                <h2>LAPORAN KEUANGAN</h2>
                <p>Periode {{ $start->translatedFormat('d F Y') }} - {{ $end->translatedFormat('d F Y') }}</p>
            </div>
        </div>
    </div>

    <!-- SUMMARY -->
    <div class="summary-section">
        <h3>Ringkasan Keuangan</h3>

        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-item-label">Omset POS</div>
                <div class="summary-item-value income">Rp {{ number_format($omsetPos,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Omset Service</div>
                <div class="summary-item-value income">Rp {{ number_format($omsetService,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Total Pemasukan</div>
                <div class="summary-item-value income">Rp {{ number_format($incomeTotal,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Total Pengeluaran Kas</div>
                <div class="summary-item-value expense">Rp {{ number_format($cashExpenseTotal,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Total Beban Usaha</div>
                <div class="summary-item-value expense">Rp {{ number_format($businessExpense,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Laba Kotor</div>
                <div class="summary-item-value profit">Rp {{ number_format($grossProfit,0,',','.') }}</div>
            </div>
            <div class="summary-item">
                <div class="summary-item-label">Laba Bersih</div>
                <div class="summary-item-value profit">Rp {{ number_format($netProfit,0,',','.') }}</div>
            </div>
        </div>
        <div style="margin-top:6px; font-size:8px; color:#666;">
            Pembelian stok tidak mengurangi laba, hanya mengubah kas menjadi persediaan.
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-section">
        <div class="table-title">Detail Transaksi</div>

        <table>
            <thead>
                <tr>
                    <th width="12%">Tanggal</th>
                    <th width="12%">Jenis</th>
                    <th width="25%">Kategori</th>
                    <th width="18%" class="text-right">Nominal</th>
                    <th width="33%">Catatan</th>
                </tr>
            </thead>
            <tbody>
            @forelse($finances as $finance)
                @php
                    $typeLabel = $finance->type === 'income'
                        ? 'PEMASUKAN'
                        : ($finance->type === 'expense' ? 'PENGELUARAN' : 'PERSEDIAAN');
                    $typeClass = $finance->type === 'income'
                        ? 'type-income'
                        : ($finance->type === 'expense' ? 'type-expense' : 'type-inventory');
                @endphp
                <tr>
                    <td>{{ $finance->recorded_at->format('d/m/Y') }}</td>
                    <td class="{{ $typeClass }}">
                        {{ $typeLabel }}
                    </td>
                    <td>{{ $finance->category }}</td>
                    <td class="text-right">Rp {{ number_format($finance->nominal,0,',','.') }}</td>
                    <td>{{ $finance->note ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="text-align:center">Tidak ada transaksi</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <!-- FOOTER -->
    <div class="footer">
        <div class="footer-info">
            <div><strong>Tanggal Cetak:</strong> {{ now()->translatedFormat('d F Y H:i') }}</div>
            <div><strong>Periode:</strong> {{ $start->translatedFormat('F Y') }}</div>
        </div>

        <div class="signature-area">
            <div class="signature">
                Mengetahui,
                <div class="signature-line"></div>
                <div class="signature-name">Pimpinan</div>
            </div>
        </div>

        <!-- FIX UTAMA -->
        <div class="footer-note">
            Laporan ini dicetak secara otomatis oleh Sistem Informasi Keuangan POS Komputer.
        </div>
    </div>

</div>
</body>
</html>
