@php
    $awbNo = (string) ($shipment->awb_no ?? '');
    $transaction = $shipment->transaction;
    $customer = $transaction?->customer;

    $serviceType = $shipment->product_type
        ?: $shipment->service_code
        ?: $shipment->service_name
        ?: 'EZ';
    $serviceType = strtoupper(trim((string) $serviceType));

    $desCode = data_get($shipment->response_payload, 'detail.0.desCode');

    if (! $desCode) {
        $destinationCode = trim((string) ($shipment->destination_code ?? ''));
        $receiverArea = trim((string) ($shipment->receiver_area ?? ''));
        $desCode = trim($destinationCode . '-' . $receiverArea, '-');
    }

    $desCode = $desCode ?: '-';

    $codAmount = (float) ($shipment->cod ?? 0);
    $codLabel = $codAmount > 0 ? 'TANPA UANG TUNAI' : 'NON COD';
    $orderId = $transaction?->invoice_number ?: $shipment->provider_order_id ?: '-';
    $orderDateSource = $shipment->billed_at ?: $shipment->created_at;
    $orderDate = $orderDateSource ? $orderDateSource->format('d/m/Y H:i') : '-';
    $receiverAddress = trim(collect([$shipment->receiver_address, $shipment->receiver_area, $shipment->receiver_zip])->filter()->implode(', '));
    $shipperContact = $shipment->shipper_contact ?: $shipment->shipper_phone;
    $showClientExtra = (bool) ($showClientExtra ?? false);
    $itemName = $shipment->item_name ?: $shipment->goods_desc;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label AWB J&amp;T {{ $awbNo }}</title>
    <style>
        @page {
            size: 100mm 150mm;
            margin: 0;
        }

        html, body {
            margin: 0;
            padding: 0;
            width: 100mm;
            height: 150mm;
            background: #fff;
            font-family: Arial, Helvetica, sans-serif;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        body {
            color: #000;
        }

        .no-print {
            position: fixed;
            left: 104mm;
            top: 5mm;
            display: flex;
            gap: 8px;
            font-family: Arial, Helvetica, sans-serif;
        }

        .no-print a,
        .no-print button {
            border: 1px solid #000;
            background: #fff;
            color: #000;
            cursor: pointer;
            font-size: 12px;
            padding: 6px 10px;
            text-decoration: none;
        }

        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            border: 0.3mm solid #000;
            background: #fff;
            overflow: hidden;
            color: #000;
        }

        .main-section {
            position: absolute;
            left: 0;
            top: 0;
            width: 100mm;
            height: 100mm;
            border-bottom: 0.25mm dashed #000;
        }

        .client-section {
            position: absolute;
            left: 0;
            top: 100mm;
            width: 100mm;
            height: 50mm;
            background: #fff;
        }

        .label-header {
            position: absolute;
            left: 0;
            top: 0;
            width: 100mm;
            height: 13mm;
            border-bottom: 0.3mm solid #000;
        }

        .header-cell {
            position: absolute;
            top: 0;
            height: 13mm;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            text-align: center;
        }

        .header-client {
            left: 0;
            width: 32mm;
            border-right: 0.3mm solid #000;
            flex-direction: column;
            font-size: 6pt;
            font-weight: 700;
            line-height: 1.15;
        }

        .header-client img {
            max-width: 28mm;
            max-height: 8mm;
            object-fit: contain;
        }

        .header-brand {
            left: 32mm;
            width: 36mm;
            border-right: 0.3mm solid #000;
            font-size: 14pt;
            font-weight: 900;
            letter-spacing: -0.2mm;
            line-height: 1;
            text-transform: uppercase;
        }

        .header-service {
            left: 68mm;
            width: 32mm;
            flex-direction: column;
            line-height: 1;
        }

        .service-label {
            display: block;
            margin-bottom: 0.8mm;
            font-size: 5.5pt;
            font-weight: 700;
        }

        .service-value {
            display: block;
            font-size: 24pt;
            font-weight: 900;
            letter-spacing: -0.3mm;
        }

        .barcode-section {
            position: absolute;
            left: 0;
            top: 13mm;
            width: 100mm;
            height: 35mm;
            border-bottom: 0.3mm solid #000;
        }

        .vertical-awb {
            position: absolute;
            top: 0;
            width: 7mm;
            height: 35mm;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 6pt;
            font-weight: 700;
            line-height: 1;
            white-space: nowrap;
            writing-mode: vertical-rl;
            text-orientation: mixed;
        }

        .vertical-awb.left { left: 0; transform: rotate(180deg); }
        .vertical-awb.right { right: 0; }

        .barcode-main {
            position: absolute;
            left: 8mm;
            top: 3mm;
            width: 84mm;
            height: 23mm;
        }

        .barcode-main img {
            display: block;
            width: 84mm;
            height: 23mm;
            object-fit: fill;
        }

        .awb-text {
            position: absolute;
            left: 8mm;
            top: 26mm;
            width: 84mm;
            height: 7mm;
            overflow: hidden;
            font-size: 15pt;
            font-weight: 900;
            letter-spacing: 0.5mm;
            line-height: 7mm;
            text-align: center;
            white-space: nowrap;
        }

        .routing-code {
            position: absolute;
            left: 0;
            top: 48mm;
            width: 100mm;
            height: 16mm;
            border-bottom: 0.3mm solid #000;
            overflow: hidden;
            font-size: 38pt;
            font-weight: 900;
            letter-spacing: -0.5mm;
            line-height: 16mm;
            text-align: center;
            white-space: nowrap;
        }

        .party-qr-section {
            position: absolute;
            left: 0;
            top: 64mm;
            width: 100mm;
            height: 24mm;
            border-bottom: 0.3mm solid #000;
        }

        .sender-block,
        .receiver-block {
            position: absolute;
            left: 0;
            width: 72mm;
            overflow: hidden;
            padding: 0.8mm 1mm;
        }

        .sender-block {
            top: 0;
            height: 9mm;
            border-bottom: 0.25mm solid #000;
            font-size: 6pt;
            line-height: 1.12;
        }

        .receiver-block {
            top: 9mm;
            height: 15mm;
            font-size: 7pt;
            font-weight: 700;
            line-height: 1.15;
        }

        .party-label {
            font-size: 5.8pt;
            font-weight: 900;
        }

        .party-name {
            font-weight: 900;
        }

        .receiver-phone {
            float: right;
            max-width: 28mm;
            overflow: hidden;
            font-size: 6pt;
            font-weight: 700;
            text-align: right;
            white-space: nowrap;
        }

        .qr-block {
            position: absolute;
            left: 72mm;
            top: 0;
            width: 28mm;
            height: 24mm;
            border-left: 0.3mm solid #000;
            overflow: hidden;
            text-align: center;
        }

        .qr-title {
            display: block;
            height: 2.5mm;
            overflow: hidden;
            font-size: 4.5pt;
            font-weight: 700;
            line-height: 2.5mm;
        }

        .qr-block img {
            display: block;
            width: 20mm;
            height: 20mm;
            margin: 0 auto;
            object-fit: contain;
        }

        .qr-caption {
            display: block;
            height: 1.5mm;
            overflow: hidden;
            font-size: 5pt;
            font-weight: 700;
            line-height: 1.5mm;
        }

        .bottom-table {
            position: absolute;
            left: 0;
            top: 88mm;
            width: 100mm;
            height: 12mm;
            border-bottom: 0.3mm solid #000;
            overflow: hidden;
            font-size: 5.5pt;
            line-height: 1.05;
        }

        .table-cell {
            position: absolute;
            top: 0;
            height: 12mm;
            overflow: hidden;
            padding: 0.8mm 0.8mm;
            border-right: 0.25mm solid #000;
        }

        .pay-cell { left: 0; width: 20mm; }
        .weight-cell { left: 20mm; width: 16mm; }
        .attempt-cell { width: 12mm; text-align: center; }
        .attempt-one { left: 36mm; }
        .attempt-two { left: 48mm; }
        .attempt-three { left: 60mm; }
        .order-cell { left: 72mm; width: 28mm; border-right: 0; }

        .table-label {
            display: block;
            margin-bottom: 0.8mm;
            font-weight: 900;
        }

        .table-value {
            display: block;
            font-size: 6.5pt;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .attempt-number {
            display: block;
            margin-top: 2.7mm;
            font-size: 12pt;
            font-weight: 900;
        }

        .order-row {
            height: 5.8mm;
            overflow: hidden;
        }

        .order-row:first-child {
            border-bottom: 0.25mm solid #000;
            margin: -0.8mm -0.8mm 0.5mm;
            padding: 0.7mm 0.8mm 0;
        }

        .order-row:last-child {
            margin: 0 -0.8mm;
            padding: 0 0.8mm;
        }

        .client-extra {
            padding: 1.5mm;
            font-size: 6pt;
            line-height: 1.2;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body * {
                visibility: hidden;
            }

            .awb-label,
            .awb-label * {
                visibility: visible;
            }

            .awb-label {
                position: absolute;
                left: 0;
                top: 0;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <a href="{{ route('shipments.show', $shipment) }}">Kembali</a>
        <button type="button" onclick="window.print()">Print Label</button>
    </div>

    <main class="awb-label">
        <section class="main-section">
            <header class="label-header">
                <div class="header-cell header-client">
                    @if($storeLogoUrl)
                        <img src="{{ $storeLogoUrl }}" alt="Logo klien">
                    @else
                        <span>Logo klien</span>
                        <span>客户商标</span>
                    @endif
                </div>
                <div class="header-cell header-brand">J&amp;T EXPRESS</div>
                <div class="header-cell header-service">
                    <span class="service-label">Jenis layanan<br>产品类型</span>
                    <span class="service-value">{{ $serviceType }}</span>
                </div>
            </header>

            <section class="barcode-section">
                <div class="vertical-awb left">{{ $awbNo }}</div>
                <div class="barcode-main">
                    <img src="{{ $barcodeUrl }}" alt="Barcode Code128 AWB {{ $awbNo }}">
                </div>
                <div class="awb-text">{{ $awbNo }}</div>
                <div class="vertical-awb right">{{ $awbNo }}</div>
            </section>

            <section class="routing-code">{{ $desCode }}</section>

            <section class="party-qr-section">
                <div class="sender-block">
                    <span class="party-label">Pengirim</span>
                    <span class="party-name">{{ $shipment->shipper_name ?: config('app.name') }}</span>{{ $shipperContact ? ' / '.$shipperContact : '' }}<br>
                    {{ $shipment->shipper_address ?: '-' }}
                </div>
                <div class="receiver-block">
                    <span class="receiver-phone">{{ $shipment->receiver_phone ?: '-' }}</span>
                    <span class="party-label">Penerima</span>
                    <span class="party-name">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span><br>
                    {{ $receiverAddress ?: '-' }}
                </div>
                <div class="qr-block">
                    <span class="qr-title">运单号的一维码</span>
                    <img src="{{ $qrUrl }}" alt="QR AWB {{ $awbNo }}">
                    <span class="qr-caption">QR code no. AWB</span>
                </div>
            </section>

            <section class="bottom-table">
                <div class="table-cell pay-cell"><span class="table-label">COD或非COD</span><span class="table-value">{{ $codLabel }}</span></div>
                <div class="table-cell weight-cell"><span class="table-label">重量</span><span class="table-value">{{ number_format((float) $shipment->weight_kg, 2, ',', '.') }} kg</span></div>
                <div class="table-cell attempt-cell attempt-one"><span class="table-label">Attempt</span><span class="attempt-number">1</span></div>
                <div class="table-cell attempt-cell attempt-two"><span class="table-label">Attempt</span><span class="attempt-number">2</span></div>
                <div class="table-cell attempt-cell attempt-three"><span class="table-label">Attempt</span><span class="attempt-number">3</span></div>
                <div class="table-cell order-cell">
                    <div class="order-row"><span class="table-label">Order ID</span><span class="table-value">{{ $orderId }}</span></div>
                    <div class="order-row"><span class="table-label">Tanggal Order</span><span class="table-value">{{ $orderDate }}</span></div>
                </div>
            </section>
        </section>

        <section class="client-section">
            @if($showClientExtra)
                <div class="client-extra">
                    <strong>Order:</strong> {{ $orderId }}<br>
                    <strong>Barang:</strong> {{ $itemName ?: '-' }}<br>
                    <strong>Catatan:</strong> {{ $transaction?->notes ?: '-' }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
