<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Absensi</title>
    <style>
        @page { size: A4 landscape; margin: 14mm 10mm 18mm 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 10px; color: #111; }
        .header-table, .info-table, .detail-table, .footer-table { width: 100%; border-collapse: collapse; }
        .logo-cell { width: 64px; vertical-align: top; }
        .store-logo { width: 56px; height: 56px; object-fit: contain; }
        .store-name { font-size: 16px; font-weight: bold; }
        .store-meta { font-size: 10px; color: #444; line-height: 1.35; }
        .divider { border-bottom: 1px solid #333; margin: 8px 0 10px; }
        .doc-title { text-align: center; font-size: 15px; font-weight: bold; margin-bottom: 6px; }
        .info-table td { padding: 4px 6px; }
        .label { width: 18%; color: #555; }
        .detail-table th, .detail-table td { border: 1px solid #e5e7eb; padding: 5px 4px; }
        .detail-table th { background: #f3f4f6; text-transform: uppercase; font-size: 9px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .footer { position: fixed; left: 10mm; right: 10mm; bottom: 6mm; border-top: 1px solid #d1d5db; padding-top: 4px; font-size: 9px; color: #555; }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            @if (!empty($store['logo_path']))
                <td class="logo-cell">
                    <img src="{{ $store['logo_path'] }}" alt="{{ $store['name'] ?? config('app.name') }}" class="store-logo">
                </td>
            @endif
            <td>
                <div class="store-name">{{ $store['name'] ?? config('app.name') }}</div>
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
    <div class="doc-title">LAPORAN ABSENSI KARYAWAN</div>

    <table class="info-table">
        <tr>
            <td class="label">Periode</td>
            <td>: {{ $report['periodLabel'] }}</td>
            <td class="label">Tanggal Cetak</td>
            <td>: {{ $printedAt->format('d M Y H:i') }}</td>
        </tr>
    </table>

    <table class="detail-table" style="margin-top: 8px;">
        <thead>
            <tr>
                <th style="width: 3%;">No</th>
                <th style="width: 9%;">Tanggal</th>
                <th style="width: 9%;">Hari</th>
                <th style="width: 14%;">Karyawan</th>
                <th style="width: 5%;">Shift</th>
                <th style="width: 8%;">Jam Masuk</th>
                <th style="width: 8%;">Jam Pulang</th>
                <th style="width: 10%;">Keterangan</th>
                <th style="width: 10%;">Telat (menit)</th>
                <th style="width: 10%;">Pulang Awal (menit)</th>
                <th style="width: 10%;">Lebih Waktu (menit)</th>
                <th>Keterangan Tambahan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $row['date']->format('d-m-Y') }}</td>
                    <td class="text-center">{{ $row['date']->locale('id')->isoFormat('dddd') }}</td>
                    <td>{{ $row['employee_name'] }}</td>
                    <td class="text-center">{{ $row['shift_number'] }}</td>
                    <td class="text-center">{{ $row['check_in_time'] }}</td>
                    <td class="text-center">{{ $row['check_out_time'] }}</td>
                    <td class="text-center">{{ $row['status'] }}</td>
                    <td class="text-center">{{ $row['late_minutes'] > 0 ? $row['late_minutes'] : '-' }}</td>
                    <td class="text-center">{{ $row['early_minutes'] > 0 ? $row['early_minutes'] : '-' }}</td>
                    <td class="text-center">{{ $row['overtime_minutes'] > 0 ? $row['overtime_minutes'] : '-' }}</td>
                    <td>{{ $row['note'] }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center">Tidak ada data absensi pada periode ini.</td>
                </tr>
            @endforelse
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
            $pdf->text(760, 575, $text, $font, 8);
        }
    </script>
</body>
</html>
