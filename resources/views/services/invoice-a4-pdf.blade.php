@php
    $warrantyDays = (int) ($service->warranty_days ?? 0);
    $warrantyEnd = $warrantyDays > 0 && $transaction->created_at
        ? $transaction->created_at->copy()->addDays($warrantyDays)->format('d F Y')
        : null;
    $paymentMethod = strtoupper(str_replace('-', ' ', (string) ($transaction->payment_method ?? '-')));
    $modelSerial = trim(implode(' / ', array_filter([
        $service->model,
        $service->serial_number,
    ], fn ($value) => filled($value))));
    $depositAmount = max((float) ($service->deposit ?? 0), 0);
    $remainingAfterDeposit = max((float) $transaction->total - $depositAmount, 0);
    $currentPaymentAmount = max((float) $transaction->paid_amount, 0);
    $receiverName = $receiver?->name ?? auth()->user()?->name ?? 'Admin';
    $logo = null;

    if ($store['logo'] ?? null) {
        if (Str::startsWith($store['logo'], ['http', 'https', 'data:'])) {
            $logo = $store['logo'];
        } elseif (is_file(public_path($store['logo']))) {
            $logo = public_path($store['logo']);
        }
    }
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice Service {{ $service->service_number }}</title>
    <style>
        body { margin: 0; padding: 0; background: #fff; }
        .print-container {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            color: #000;
            line-height: 1.1;
            font-weight: bold;
        }
        .print-container * { font-weight: bold; }
        table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.layout-table td { vertical-align: top; padding: 2px 0; }
        table.layout-table th { padding: 2px 0; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .line-dashed { border-bottom: 2pt dashed #000; margin: 0; height: 0; }
        .line-double { border-bottom: 2pt double #000; margin: 12px 0; height: 0; }
        .header-logo { width: 75px; height: 75px; }
    </style>
</head>
<body>
<div class="print-container">
    <table class="layout-table">
        <tr>
            <td width="65%">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        @if($logo)
                            <td style="width: 92px; padding-right: 15px; vertical-align: top;">
                                <img src="{{ $logo }}" class="header-logo" style="width: 80px; height: 80px;">
                            </td>
                        @endif
                        <td style="vertical-align: top;">
                            <div style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px;">
                                {{ strtoupper($store['name'] ?? 'INDOCOM') }}
                            </div>
                            <div style="font-size: 10pt; line-height: 1.3;">
                                <div style="margin-bottom: 2px;">{{ $store['address'] ?? 'Alamat' }}</div>
                                <div>Telp/WA: {{ $store['phone'] ?? '-' }}</div>
                                @foreach(($store['bank_account_numbers'] ?? []) as $bankAccountNumber)
                                    <div>Rekening: {{ $bankAccountNumber }}</div>
                                @endforeach
                                @if(filled($store['npwp_number'] ?? null))
                                    <div>NPWP: {{ $store['npwp_number'] }}</div>
                                @endif
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
            <td width="35%" class="text-right">
                <div style="font-size: 14pt; margin-bottom: 2px;">INVOICE SERVIS</div>
                <table style="width: 100%; font-size: 10pt; border-collapse: collapse;">
                    <tr><td class="text-right" style="width: 30%;">No:</td><td class="text-right">{{ $transaction->invoice_number }}</td></tr>
                    <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td></tr>
                    <tr><td class="text-right">Cust:</td><td class="text-right">{{ strtoupper($service->customer?->name ?? '-') }}</td></tr>
                    <tr><td class="text-right">Metode:</td><td class="text-right">{{ $paymentMethod ?: '-' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>
    <div class="line-dashed"></div>

    <table class="layout-table" style="margin-top: 0; font-size: 10pt;">
        <thead>
            <tr style="border-bottom: 2pt dashed #000; padding: 8px 0;">
                <th style="width: 15%;" class="text-center">QTY</th>
                <th style="width: 65%; text-align: left;">DESKRIPSI</th>
                <th style="width: 20%;" class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $item)
                <tr>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td>{{ strtoupper($item->productDisplayName('Jasa Service')) }}</td>
                    <td class="text-right">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table class="layout-table" style="margin-top: 5px;">
        <tr>
            <td width="50%" style="padding-right: 5px;">
                <table style="width: 100%; border: 1px solid #000; padding: 8px; border-collapse: collapse;">
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">PERANGKAT: {{ strtoupper($service->device ?? '-') }}</td></tr>
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">MODEL/SERI: {{ strtoupper($modelSerial !== '' ? $modelSerial : '-') }}</td></tr>
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">TEKNISI: {{ strtoupper($service->technician_name ?? '-') }}</td></tr>
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }}</td></tr>
                    @if($warrantyEnd)
                        <tr><td style="font-size: 9pt; padding: 2px 8px;">S/D: {{ $warrantyEnd }}</td></tr>
                    @endif
                </table>
            </td>
            <td width="50%" style="padding-left: 5px; vertical-align: top;">
                <table style="width: 100%; font-size: 9pt; border-collapse: collapse;">
                    <tr><td>SUBTOTAL:</td><td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td></tr>
                    @if($transaction->discount > 0)
                        <tr><td>DISKON:</td><td class="text-right">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td></tr>
                    @endif
                    @if($depositAmount > 0)
                        <tr><td>DP/UANG MUKA:</td><td class="text-right">-Rp {{ number_format($depositAmount, 0, ',', '.') }}</td></tr>
                    @endif
                    <tr style="font-size: 10pt;"><td>TOTAL:</td><td class="text-right">Rp {{ number_format($remainingAfterDeposit, 0, ',', '.') }}</td></tr>
                </table>
                <div class="line-dashed" style="margin: 5px 0;"></div>
                <table style="width: 100%; font-size: 9pt; border-collapse: collapse;">
                    @if($depositAmount > 0)
                        <tr><td>DP/UANG MUKA:</td><td class="text-right">Rp {{ number_format($depositAmount, 0, ',', '.') }}</td></tr>
                    @endif
                    <tr><td>BAYAR:</td><td class="text-right">Rp {{ number_format($currentPaymentAmount, 0, ',', '.') }}</td></tr>
                    <tr><td>KEMBALI:</td><td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="layout-table" style="margin-top: 5px;">
        <tr>
            <td width="50%" style="padding-right: 5px;">
                <table style="width: 100%; border: 1px solid #000; padding: 8px; border-collapse: collapse;">
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">DIAGNOSA:</td></tr>
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">{{ $service->diagnosis ?? '-' }}</td></tr>
                </table>
            </td>
            <td width="50%" style="padding-left: 5px;">
                <table style="width: 100%; border: 1px solid #000; padding: 8px; border-collapse: collapse;">
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">KETERANGAN:</td></tr>
                    <tr><td style="font-size: 9pt; padding: 2px 8px;">{{ $service->notes ?? '-' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="border: 1px solid #000; padding: 8px; margin-top: 8px; font-size: 7.5pt; line-height: 1.3; width: 100%; box-sizing: border-box;">
        <div class="text-center" style="font-weight: bold; margin-bottom: 4px;">SYARAT &amp; KETENTUAN</div>
        @foreach (($warrantyTermLines ?? App\Models\Setting::warrantyTermLines(App\Models\Setting::SERVICE_WARRANTY_TERMS)) as $index => $termLine)
            <div style="margin-bottom: 1px;">{{ $index + 1 }}. {{ $termLine }}</div>
        @endforeach
    </div>

    <table class="layout-table" style="margin-top: 15px;">
        <tr>
            <td width="50%" class="text-center">PENERIMA,<br><br><br><div>({{ $receiverName }})</div></td>
            <td width="50%" class="text-center">PELANGGAN,<br><br><br><div>({{ strtoupper($service->customer?->name ?? 'KONSUMEN') }})</div></td>
        </tr>
    </table>

    <div class="text-center" style="font-size: 10pt; margin: 10px 0 5px 0;">Terima kasih atas kepercayaan Anda.</div>
    <div class="text-center" style="font-size: 12pt; font-weight: bold;">{{ strtoupper($store['name'] ?? 'INDOCOM') }}</div>
</div>
</body>
</html>
