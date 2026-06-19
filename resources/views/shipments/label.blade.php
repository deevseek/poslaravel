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
    $codLabel = $codAmount > 0 ? 'COD' : 'TANPA UANG TUNAI';
    $orderId = $transaction?->invoice_number ?: $shipment->provider_order_id ?: '-';
    $orderDateSource = $shipment->billed_at ?: $shipment->created_at;
    $orderDate = $orderDateSource ? $orderDateSource->format('Y-m-d H:i') : '-';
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
            z-index: 100;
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
            border: 1px solid #000;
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
            border-bottom: 1px dashed #000;
        }

        /* HEADER SECTION */
        .label-header {
            position: absolute;
            left: 0;
            top: 0;
            width: 100mm;
            height: 12mm;
            border-bottom: 1px solid #000;
            display: flex;
        }

        .header-cell {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            border-right: 1px solid #000;
        }

        .header-client {
            width: 32mm;
            flex-direction: column;
            font-size: 6pt;
            font-weight: 700;
            line-height: 1.2;
        }

        .header-client img {
            max-width: 28mm;
            max-height: 8mm;
            object-fit: contain;
        }

        .header-brand {
            width: 40mm;
        }
        
        .brand-jnt {
            font-size: 16pt;
            font-style: italic;
            font-weight: 900;
            letter-spacing: -0.5mm;
        }

        .brand-express {
            font-size: 6pt;
            font-weight: 900;
            margin-left: 1mm;
        }

        .header-service {
            width: 28mm;
            border-right: none;
            justify-content: space-between;
            padding: 0 2mm;
        }

        .service-text {
            display: flex;
            flex-direction: column;
            font-size: 5pt;
            font-weight: 700;
            line-height: 1.2;
        }

        .service-value {
            font-size: 26pt; /* Disesuaikan agar muat & proporsional */
            font-weight: 900;
            letter-spacing: -0.5mm;
            line-height: 1;
        }

        /* SIDE SERIALS */
        .side-serial {
            position: absolute;
            top: 12mm;
            width: 7mm;
            height: 88mm;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
            align-items: center;
            padding: 2mm 0;
        }

        .side-serial.left {
            left: 0;
            border-right: 1px solid #000;
        }

        .side-serial.right {
            right: 0;
            border-left: 1px solid #000;
        }

        .serial-item {
            font-size: 6.5pt;
            font-weight: 700;
            white-space: nowrap;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            letter-spacing: 0.5mm;
        }

        .side-serial.left .serial-item {
            transform: rotate(180deg);
        }

        /* MIDDLE COLUMN */
        .middle-column {
            position: absolute;
            left: 7mm;
            top: 12mm;
            width: 86mm;
            height: 88mm;
        }

        /* BARCODE SECTION */
        .barcode-section {
            height: 32mm;
            border-bottom: 1px solid #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding-top: 2mm;
        }

        .barcode-main img {
            display: block;
            width: 76mm;
            height: 20mm;
            object-fit: fill;
        }

        .awb-text {
            font-size: 14pt;
            font-weight: 900;
            letter-spacing: 0.5mm;
            margin-top: 1mm;
        }

        /* ROUTING CODE (TLC) */
        .routing-code {
            height: 16mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 38pt;
            font-weight: 900;
            letter-spacing: -0.5mm;
        }

        /* SENDER / RECEIVER / QR */
        .party-qr-section {
            height: 25mm;
            border-bottom: 1px solid #000;
            display: flex;
        }

        .party-block {
            width: 61mm;
            display: flex;
            flex-direction: column;
        }

        .sender-block {
            height: 10mm;
            border-bottom: 1px solid #000;
            padding: 1mm;
            font-size: 6pt;
        }

        .receiver-block {
            height: 15mm;
            padding: 1mm;
            font-size: 6.5pt;
            position: relative;
        }

        .party-row {
            display: flex;
            justify-content: flex-start;
            margin-bottom: 0.5mm;
        }

        .party-label {
            font-weight: 900;
            margin-right: 2mm;
        }

        .party-meta-right {
            margin-left: auto;
            font-weight: 700;
            font-size: 5.5pt;
        }

        .party-address {
            line-height: 1.2;
            padding-right: 2mm;
        }

        .receiver-meta-bottom {
            position: absolute;
            bottom: 1mm;
            right: 1mm;
            font-size: 5.5pt;
            font-weight: 700;
        }

        .qr-block {
            width: 25mm;
            border-left: 1px solid #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .qr-title {
            font-size: 4.5pt;
            font-weight: 700;
            margin-bottom: 0.5mm;
        }

        .qr-block img {
            width: 17mm;
            height: 17mm;
            object-fit: contain;
        }

        .qr-caption {
            font-size: 4.5pt;
            font-weight: 700;
            margin-top: 0.5mm;
        }

        /* BOTTOM TABLE */
        .bottom-table {
            height: 15mm;
            display: flex;
            flex-direction: column;
        }

        .t-row {
            display: flex;
            width: 100%;
        }

        .t-row-1 {
            height: 9mm;
            border-bottom: 1px solid #000;
        }

        .t-row-2 {
            height: 6mm;
        }

        .t-cell {
            border-right: 1px solid #000;
            padding: 0.5mm 1mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .t-cell:last-child {
            border-right: none;
        }

        /* Table Row 1 Cells */
        .cod-cell {
            width: 34mm;
            position: relative;
        }
        
        .cod-cn {
            position: absolute;
            top: 0.5mm;
            right: 1mm;
            font-size: 4.5pt;
            text-align: right;
            font-weight: 700;
            line-height: 1.1;
        }
        
        .cod-val {
            position: absolute;
            bottom: 1mm;
            left: 1mm;
            font-size: 6.5pt;
            font-weight: 900;
        }

        .weight-cell {
            width: 28mm;
        }

        .weight-cn {
            font-size: 5pt;
            font-weight: 700;
            margin-bottom: 1mm;
        }

        .weight-val {
            font-size: 6pt;
            font-weight: 900;
        }

        .attempt-cell {
            width: 8mm;
            align-items: center;
            font-size: 8pt;
            font-weight: 900;
        }

        /* Table Row 2 Cells */
        .order-cell {
            width: 40mm;
            font-size: 5.5pt;
        }

        .date-cell {
            width: 46mm;
            font-size: 5.5pt;
        }

        /* CLIENT SECTION (BOTTOM 50MM) */
        .client-section {
            position: absolute;
            left: 0;
            top: 100mm;
            width: 100mm;
            height: 50mm;
            padding: 2mm;
            background: #fff;
            font-size: 7pt;
            line-height: 1.4;
        }

        @media print {
            .no-print { display: none !important; }
            body * { visibility: hidden; }
            .awb-label, .awb-label * { visibility: visible; }
            .awb-label { position: absolute; left: 0; top: 0; }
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
            
            <!-- HEADER -->
            <header class="label-header">
                <div class="header-cell header-client">
                    @if(isset($storeLogoUrl) && $storeLogoUrl)
                        <img src="{{ $storeLogoUrl }}" alt="Logo klien">
                    @else
                        <span>Logo klien</span>
                        <span>客户商标</span>
                    @endif
                </div>
                <div class="header-cell header-brand">
                    <span class="brand-jnt">J&amp;T</span><span class="brand-express">EXPRESS</span>
                </div>
                <div class="header-cell header-service">
                    <div class="service-text">
                        <span>Jenis layanan</span>
                        <span>产品类型</span>
                    </div>
                    <div class="service-value">{{ $serviceType }}</div>
                </div>
            </header>

            <!-- SIDE SERIALS -->
            <div class="side-serial left">
                @for($i = 0; $i < 4; $i++)
                    <span class="serial-item">{{ $awbNo }}</span>
                @endfor
            </div>
            <div class="side-serial right">
                @for($i = 0; $i < 4; $i++)
                    <span class="serial-item">{{ $awbNo }}</span>
                @endfor
            </div>

            <!-- MIDDLE COLUMN -->
            <div class="middle-column">
                
                <!-- BARCODE -->
                <section class="barcode-section">
                    <div class="barcode-main">
                        <img src="{{ $barcodeUrl ?? '' }}" alt="Barcode Code128 AWB {{ $awbNo }}">
                    </div>
                    <div class="awb-text">{{ $awbNo }}</div>
                </section>

                <!-- TLC -->
                <section class="routing-code">
                    {{ $desCode }}
                </section>

                <!-- SENDER & RECEIVER & QR -->
                <section class="party-qr-section">
                    <div class="party-block">
                        <div class="sender-block">
                            <div class="party-row">
                                <span class="party-label">Pengirim</span>
                                <span>{{ $shipment->shipper_name ?: config('app.name') }} {{ $shipperContact ? ' / '.$shipperContact : '' }}</span>
                                <span class="party-meta-right">寄件人信息</span>
                            </div>
                            <div class="party-address">{{ $shipment->shipper_address ?: '-' }}</div>
                        </div>
                        <div class="receiver-block">
                            <div class="party-row">
                                <span class="party-label">Penerima</span>
                                <span class="party-name">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span>
                                <span class="party-meta-right">{{ $shipment->receiver_phone ?: '-' }}</span>
                            </div>
                            <div class="party-address">{{ $receiverAddress ?: '-' }}</div>
                            <div class="receiver-meta-bottom">收件人信息</div>
                        </div>
                    </div>
                    <div class="qr-block">
                        <span class="qr-title">运单号的一维码</span>
                        <img src="{{ $qrUrl ?? '' }}" alt="QR AWB {{ $awbNo }}">
                        <span class="qr-caption">QR code no. AWB</span>
                    </div>
                </section>

                <!-- BOTTOM TABLE -->
                <section class="bottom-table">
                    <div class="t-row t-row-1">
                        <div class="t-cell cod-cell">
                            <div class="cod-cn">COD或非COD<br>备注</div>
                            <div class="cod-val">{{ $codLabel }}</div>
                        </div>
                        <div class="t-cell weight-cell">
                            <div class="weight-cn">重量</div>
                            <div class="weight-val">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                        </div>
                        <div class="t-cell attempt-cell">1</div>
                        <div class="t-cell attempt-cell">2</div>
                        <div class="t-cell attempt-cell">3</div>
                    </div>
                    <div class="t-row t-row-2">
                        <div class="t-cell order-cell">
                            Order ID: 订单号 {{ $orderId }}
                        </div>
                        <div class="t-cell date-cell">
                            Tanggal Order: {{ $orderDate }}<br>买家在平台下单时间
                        </div>
                    </div>
                </section>

            </div>
        </section>

        <!-- CLIENT SECTION (BOTTOM 5 CM) -->
        <section class="client-section">
            @if($showClientExtra)
                <div>
                    <strong>Order:</strong> {{ $orderId }}<br>
                    <strong>Barang:</strong> {{ $itemName ?: '-' }}<br>
                    <strong>Catatan:</strong> {{ $transaction?->notes ?: '-' }}
                </div>
            @endif
        </section>
    </main>
</body>
</html>
