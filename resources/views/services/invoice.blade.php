<x-app-layout :title="'Invoice Service ' . $service->service_number">
<style>
@media print {
    @page {
        size: A4;
        margin: 12mm;
    }

    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    .invoice-container {
        position: relative;
        width: 100%;
        max-width: 210mm;
        margin: 0 auto;
        padding: 10mm;
        box-sizing: border-box;
    }

    .no-print {
        display: none !important;
    }
}

body {
    background: #fff;
}

.invoice-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 11pt;
    font-weight: bold;
    line-height: 1.3;
    color: #000;
    max-width: 210mm;
    margin: 0 auto;
    padding: 10mm;
    background: #fff;
}

table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

td,
th {
    vertical-align: top;
    padding: 2px 0;
}

.text-right {
    text-align: right;
}

.text-center {
    text-align: center;
}

.header-logo {
    width: 70px;
    height: auto;
    display: inline-block;
    vertical-align: middle;
    margin-right: 10px;
}

.line-solid {
    border-bottom: 1px solid #000;
    margin: 8px 0;
}

.line-dashed {
    border-bottom: 2px dashed #000;
    margin: 10px 0;
}

.price-cell {
    white-space: nowrap;
    text-align: right;
}

.break-content {
    word-wrap: break-word;
    overflow-wrap: break-word;
    white-space: normal;
    display: block;
}

.signature-box {
    padding-top: 30px;
}

@media screen {
    .invoice-container {
        box-shadow: 0 0 0.5rem rgba(0, 0, 0, 0.08);
    }
}
</style>

<div class="invoice-container">
    @php
        $warrantyDays = (int) ($service->warranty_days ?? 0);
        $warrantyEnd = $warrantyDays > 0 && $transaction->created_at
            ? $transaction->created_at->copy()->addDays($warrantyDays)->format('d F Y')
            : null;
        $paymentMethod = strtoupper(str_replace('-', ' ', (string) ($transaction->payment_method ?? '-')));
    @endphp

    <table>
        <tr>
            <td style="width: 60%;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    @php $logoPath = $storeLogo ?? ($store['logo'] ?? null); @endphp
                    @if($logoPath)
                        <img src="{{ asset($logoPath) }}" class="header-logo" alt="Logo">
                    @endif
                    <div>
                        <div style="font-size: 15pt;">{{ strtoupper($storeName ?? $store['name']) }}</div>
                        <div style="font-size: 9pt;">{{ $storeAddress ?? $store['address'] ?? '' }}</div>
                        @if(! empty($store['phone']))
                            <div style="font-size: 9pt;">{{ $store['phone'] }}</div>
                        @endif
                    </div>
                </div>
            </td>
            <td style="width: 40%; text-align: right; vertical-align: top;">
                <div style="font-size: 14pt;">INVOICE SERVIS</div>
                <div style="font-size: 9pt; margin-top: 4px;">
                    NO: {{ $transaction->invoice_number }}<br>
                    TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}<br>
                    CUST: {{ strtoupper($service->customer?->name ?? '-') }}
                </div>
            </td>
        </tr>
    </table>

    <div class="line-solid"></div>

    <div style="font-size: 10pt; margin-bottom: 6px;">METODE: {{ $paymentMethod ?: '-' }}</div>

    <table>
        <colgroup>
            <col style="width: 15%;">
            <col style="width: 65%;">
            <col style="width: 20%;">
        </colgroup>
        <thead>
            <tr>
                <th class="text-center">QTY</th>
                <th style="text-align: left;">DESKRIPSI</th>
                <th class="text-right">TOTAL</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transaction->items as $item)
                <tr>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td>{{ strtoupper($item->product?->name ?? 'Jasa Service') }}</td>
                    <td class="price-cell">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="line-dashed"></div>

    <table style="width: 100%; margin-top: 6px;">
        <tr>
            <td style="width: 55%; vertical-align: top; padding-right: 12px;">
                <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                    <tr>
                        <td style="font-size: 9pt;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }}</td>
                    </tr>
                    @if($warrantyEnd)
                        <tr>
                            <td style="font-size: 9pt;">S/D: {{ $warrantyEnd }}</td>
                        </tr>
                    @endif
                </table>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td style="text-align: left;">SUBTOTAL:</td>
                        <td class="price-cell">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                    </tr>
                    @if($transaction->discount > 0)
                        <tr>
                            <td style="text-align: left;">DISKON:</td>
                            <td class="price-cell">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                        </tr>
                    @endif
                    <tr style="font-size: 11pt;">
                        <td style="text-align: left;">TOTAL:</td>
                        <td class="price-cell">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table style="width: 100%; margin-top: 6px;">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
                <table style="width: 100%;">
                    <tr>
                        <td style="text-align: left;">BAYAR:</td>
                        <td class="price-cell">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td style="text-align: left;">KEMBALI:</td>
                        <td class="price-cell">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double" style="margin-top: 12px;"></div>

    <table style="width: 100%; margin-top: 18px;">
        <tr>
            <td style="width: 50%; text-align: center;">
                <div>HORMAT KAMI,</div>
                <div class="signature-box">( ADMIN )</div>
            </td>
            <td style="width: 50%; text-align: center;">
                <div>CUSTOMER,</div>
                <div class="signature-box">( {{ strtoupper($service->customer?->name ?? 'KONSUMEN') }} )</div>
            </td>
        </tr>
    </table>
</div>
</x-app-layout>
