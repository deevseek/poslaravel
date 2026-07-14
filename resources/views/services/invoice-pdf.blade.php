@php
    $paymentMethod = strtoupper(str_replace('-', ' ', (string) ($transaction->payment_method ?? '-')));
    $logo = ($store['logo'] ?? null) ? asset($store['logo']) : null;
    $customerName = strtoupper($service->customer?->name ?? '-');
    $warrantyDays = (int) ($service->warranty_days ?? 0);
    $warrantyEnd = $warrantyDays > 0 && $transaction->created_at
        ? $transaction->created_at->copy()->addDays($warrantyDays)->translatedFormat('d F Y')
        : null;
    $modelSerial = trim(implode(' / ', array_filter([$service->model, $service->serial_number], fn ($value) => filled($value))));
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice Service {{ $service->service_number }}</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #000; font-family: "Courier New", monospace; font-size: 10pt; font-weight: bold; line-height: 1.15; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { vertical-align: top; padding: 2px 0; word-wrap: break-word; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .header-logo { width: 20mm; height: 20mm; object-fit: contain; }
        .store-name { font-size: 16pt; line-height: 1.15; }
        .invoice-title { font-size: 14pt; line-height: 1.15; }
        .line-double { border-bottom: 3px double #000; margin: 10px 0 6px; }
        .line-dashed { border-bottom: 3px dashed #000; margin: 0; }
        .items th { border-bottom: 3px dashed #000; }
        .items tbody tr:first-child td { border-bottom: 3px dashed #000; }
        .box { border: 1px solid #000; padding: 8px; }
        .terms { border: 1px solid #000; margin-top: 18px; padding: 8px; }
        .signature { margin-top: 20px; }
        .thanks { margin-top: 14px; text-align: center; font-size: 11pt; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td style="width: 64%;">
                <table>
                    <tr>
                        @if ($logo)
                            <td style="width: 24mm; padding-right: 4mm;"><img src="{{ $logo }}" class="header-logo" alt="Logo"></td>
                        @endif
                        <td>
                            <div class="store-name">{{ strtoupper($store['name'] ?? config('app.name')) }}</div>
                            <div>{{ $store['address'] ?? '-' }}</div>
                            <div>Telp/WA: {{ $store['phone'] ?? '-' }}</div>
                            @foreach (($store['bank_account_numbers'] ?? []) as $bankAccountNumber)
                                <div>Rekening: {{ $bankAccountNumber }}</div>
                            @endforeach
                            @if (filled($store['npwp_number'] ?? null))
                                <div>NPWP: {{ $store['npwp_number'] }}</div>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
            <td style="width: 36%;" class="text-right">
                <div class="invoice-title">INVOICE SERVIS</div>
                <table>
                    <tr><td class="text-right" style="width: 38%;">No:</td><td class="text-right">{{ $transaction->invoice_number }}</td></tr>
                    <tr><td class="text-right">Service:</td><td class="text-right">{{ $service->service_number }}</td></tr>
                    <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td></tr>
                    <tr><td class="text-right">Cust:</td><td class="text-right">{{ $customerName }}</td></tr>
                    <tr><td class="text-right">Metode:</td><td class="text-right">{{ $paymentMethod ?: '-' }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>

    <table style="margin-bottom: 8px;">
        <tr><td style="width: 18%;">Perangkat</td><td>: {{ $service->device ?? '-' }}</td></tr>
        <tr><td>Model/Seri</td><td>: {{ $modelSerial !== '' ? $modelSerial : '-' }}</td></tr>
        <tr><td>Teknisi</td><td>: {{ $service->technician_name ?? '-' }}</td></tr>
        <tr><td>Diagnosa</td><td>: {{ $service->diagnosis ?: '-' }}</td></tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th class="text-center" style="width: 12%;">QTY</th>
                <th style="width: 62%; text-align: left;">DESKRIPSI</th>
                <th class="text-right" style="width: 26%;">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $item)
                <tr>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td>{{ strtoupper($item->productDisplayName('Jasa Service')) }}</td>
                    <td class="text-right">Rp {{ number_format((float) $item->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top: 8px;">
        <tr>
            <td style="width: 55%; padding-right: 10px;">
                @if ($warrantyDays > 0)
                    <div class="box">
                        <div>GARANSI SERVICE: {{ $warrantyDays }} HARI</div>
                        <div>S/D: {{ $warrantyEnd }}</div>
                    </div>
                @endif
            </td>
            <td style="width: 45%;">
                <table>
                    <tr><td>SUBTOTAL:</td><td class="text-right">Rp {{ number_format((float) $transaction->subtotal, 0, ',', '.') }}</td></tr>
                    @if ((float) $transaction->discount > 0)
                        <tr><td>DISKON:</td><td class="text-right">-Rp {{ number_format((float) $transaction->discount, 0, ',', '.') }}</td></tr>
                    @endif
                    @if ((float) $transaction->tax_amount > 0)
                        <tr><td>PPN:</td><td class="text-right">Rp {{ number_format((float) $transaction->tax_amount, 0, ',', '.') }}</td></tr>
                    @endif
                    <tr><td>TOTAL:</td><td class="text-right">Rp {{ number_format((float) $transaction->total, 0, ',', '.') }}</td></tr>
                    <tr><td colspan="2"><div class="line-dashed" style="margin: 8px 0;"></div></td></tr>
                    <tr><td>BAYAR:</td><td class="text-right">Rp {{ number_format((float) $transaction->paid_amount, 0, ',', '.') }}</td></tr>
                    <tr><td>KEMBALI:</td><td class="text-right">Rp {{ number_format((float) $transaction->change_amount, 0, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if (! empty($warrantyTermLines))
        <div class="terms">
            <div class="text-center">SYARAT & KETENTUAN</div>
            @foreach ($warrantyTermLines as $index => $line)
                <div>{{ $index + 1 }}. {{ $line }}</div>
            @endforeach
        </div>
    @endif

    <table class="signature">
        <tr>
            <td class="text-center" style="width: 50%;">PELANGGAN,</td>
            <td class="text-center" style="width: 50%;">HORMAT KAMI,</td>
        </tr>
        <tr><td style="height: 28px;"></td><td></td></tr>
        <tr>
            <td class="text-center">({{ $customerName }})</td>
            <td class="text-center">({{ $service->technician_name ?: '-' }})</td>
        </tr>
    </table>

    <div class="thanks">
        <div>Terima kasih atas kepercayaan Anda.</div>
        <div>{{ strtoupper($store['name'] ?? config('app.name')) }}</div>
    </div>
</body>
</html>
