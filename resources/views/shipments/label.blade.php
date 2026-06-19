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

        /* CONTAINER UTAMA */
        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            border: 1px solid #000;
            background: #fff;
            overflow: hidden;
            color: #000;
        }

        /* BAGIAN ATAS (10 CM) */
        .main-section {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            height: 100mm;
            border-bottom: 1px dashed #000; /* Garis putus-putus sesuai instruksi */
            display: flex;
            flex-direction: column;
        }

        /* 1. HEADER */
        .label-header {
            height: 12mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 3mm;
        }

        .header-left {
            width: 30mm;
            font-size: 6pt;
            font-weight: bold;
            line-height: 1.2;
            text-align: center;
        }

        .header-center {
            flex: 1;
            text-align: center;
        }

        .brand-jnt {
            font-size: 18pt;
            font-style: italic;
            font-weight: 900;
            letter-spacing: -0.5mm;
        }

        .brand-express {
            font-size: 7pt;
            font-weight: 900;
            margin-left: 1mm;
        }

        .header-right {
            width: 30mm;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .srv-label {
            font-size: 5pt;
            font-weight: bold;
            text-align: right;
            margin-right: 2mm;
            line-height: 1.2;
        }

        .srv-val {
            font-size: 24pt;
            font-weight: 900;
            line-height: 1;
        }

        /* BUNGKUSAN TENGAH (Di Bawah Header) */
        .middle-wrapper {
            display: flex;
            height: 88mm;
        }

        /* SIDE SERIALS (Kiri & Kanan) */
        .side-serial {
            width: 6mm;
            display: flex;
            flex-direction: column;
            justify-content: space-around;
            align-items: center;
            font-size: 6.5pt;
            font-weight: bold;
            letter-spacing: 0.5mm;
        }

        .side-serial.left {
            border-right: 1px solid #000;
            writing-mode: vertical-rl;
            transform: rotate(180deg); /* Membaca dari bawah ke atas */
        }

        .side-serial.right {
            border-left: 1px solid #000;
            writing-mode: vertical-rl; /* Membaca dari atas ke bawah */
        }

        .serial-item {
            white-space: nowrap;
        }

        /* KONTEN TENGAH (Lebar 88mm) */
        .center-content {
            width: 88mm;
            display: flex;
            flex-direction: column;
        }

        /* 2. BARCODE SECTION */
        .barcode-section {
            height: 32mm;
            border-bottom: 1px solid #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding-top: 2mm;
        }

        .barcode-section img {
            width: 76mm;
            height: 20mm;
            object-fit: fill;
        }

        .awb-text {
            font-size: 14pt;
            font-weight: bold;
            letter-spacing: 0.5mm;
            margin-top: 2mm;
        }

        /* 3. TLC SECTION */
        .tlc-section {
            height: 16mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 34pt;
            font-weight: 900;
            letter-spacing: -0.5mm;
        }

        /* 4. SENDER, RECEIVER & QR */
        .party-qr-section {
            height: 24mm;
            border-bottom: 1px solid #000;
            display: flex;
        }

        .party-block {
            width: 64mm; /* Sejajar dengan batas COD dan Berat di bawah */
            border-right: 1px solid #000;
            display: flex;
            flex-direction: column;
        }

        .sender-block {
            height: 10mm;
            border-bottom: 1px solid #000;
            padding: 1mm 2mm;
        }

        .receiver-block {
            height: 14mm;
            padding: 1mm 2mm;
            position: relative;
        }

        .flex-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            font-size: 6pt;
        }

        .bold {
            font-weight: bold;
        }

        .address {
            font-size: 6pt;
            line-height: 1.2;
            margin-top: 0.5mm;
            padding-right: 2mm;
        }

        .cn-bottom-right {
            position: absolute;
            bottom: 1mm;
            right: 2mm;
            font-size: 5pt;
            font-weight: bold;
        }

        .qr-block {
            width: 24mm; /* Sisa dari 88mm - 64mm */
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .qr-title {
            font-size: 4.5pt;
            font-weight: bold;
            margin-bottom: 1mm;
        }

        .qr-block img {
            width: 15mm;
            height: 15mm;
            object-fit: contain;
        }

        .qr-caption {
            font-size: 4.5pt;
            font-weight: bold;
            margin-top: 1mm;
        }

        /* 5. BOTTOM TABLE */
        .table-section {
            height: 16mm;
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
            height: 7mm;
        }

        .t-cell {
            border-right: 1px solid #000;
            padding: 1mm 2mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .t-cell.no-border {
            border-right: none;
        }

        /* ROW 1 */
        .cell-cod {
            width: 40mm;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
        }

        .cod-val {
            font-size: 7pt;
            font-weight: bold;
        }

        .cod-cn {
            font-size: 5pt;
            text-align: right;
            font-weight: bold;
            line-height: 1.1;
        }

        .cell-weight {
            width: 24mm;
        }

        .weight-cn {
            font-size: 5pt;
            font-weight: bold;
        }

        .weight-val {
            font-size: 6pt;
            font-weight: bold;
            margin-top: 0.5mm;
        }

        .cell-attempt {
            width: 8mm;
            align-items: center;
            font-size: 8pt;
            font-weight: bold;
            padding: 0;
        }

        /* ROW 2 */
        .cell-order {
            width: 40mm;
            font-size: 6pt;
            font-weight: normal;
        }

        .cell-date {
            width: 48mm;
            font-size: 6pt;
            font-weight: normal;
        }

        /* BAGIAN BAWAH (5 CM CLIENT SECTION) */
        .client-section {
            position: absolute;
            left: 0;
            top: 100mm;
            width: 100mm;
            height: 50mm;
            padding: 3mm;
            background: #fff;
            font-size: 7pt;
            line-height: 1.5;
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
            
            <header class="label-header">
                <div class="header-left">
                    @if(isset($applicationLogoUrl) && $applicationLogoUrl)
                        <img src="{{ $applicationLogoUrl }}" alt="Logo" style="max-height: 8mm; max-width: 25mm; object-fit: contain;">
                    @else
                        Logo klien<br>客户商标
                    @endif
                </div>
                <div class="header-center">
                    <span class="brand-jnt">J&amp;T</span><span class="brand-express">EXPRESS</span>
                </div>
                <div class="header-right">
                    <div class="srv-label">
                        <div>Jenis layanan</div>
                        <div>产品类型</div>
                    </div>
                    <div class="srv-val">{{ $serviceType }}</div>
                </div>
            </header>

            <div class="middle-wrapper">
                
                <div class="side-serial left">
                    <span class="serial-item">{{ $awbNo }}</span>
                    <span class="serial-item">{{ $awbNo }}</span>
                    <span class="serial-item">{{ $awbNo }}</span>
                </div>

                <div class="center-content">
                    
                    <div class="barcode-section">
                        <img src="{{ $barcodeUrl ?? '' }}" alt="Barcode Code128">
                        <div class="awb-text">{{ $awbNo }}</div>
                    </div>

                    <div class="tlc-section">
                        {{ $desCode }}
                    </div>

                    <div class="party-qr-section">
                        <div class="party-block">
                            <div class="sender-block">
                                <div class="flex-row">
                                    <div><span class="bold">Pengirim</span> <span style="margin-left:2mm;">{{ $shipment->shipper_name ?: config('app.name') }}</span></div>
                                    <div class="bold">寄件人信息</div>
                                </div>
                                <div class="address">{{ $shipment->shipper_address ?: '-' }}</div>
                            </div>
                            <div class="receiver-block">
                                <div class="flex-row">
                                    <div><span class="bold">Penerima</span> <span style="margin-left:2mm;">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span></div>
                                    <div class="bold">{{ $shipment->receiver_phone ?: '-' }}</div>
                                </div>
                                <div class="address">{{ $receiverAddress ?: '-' }}</div>
                                <div class="cn-bottom-right">收件人信息</div>
                            </div>
                        </div>
                        <div class="qr-block">
                            <div class="qr-title">运单号的二维码</div>
                            <img src="{{ $qrUrl ?? '' }}" alt="QR">
                            <div class="qr-caption">QR code no. AWB</div>
                        </div>
                    </div>

                    <div class="table-section">
                        <div class="t-row t-row-1">
                            <div class="t-cell cell-cod">
                                <span class="cod-val">{{ $codLabel }}</span>
                                <span class="cod-cn">COD或非COD<br>备注</span>
                            </div>
                            <div class="t-cell cell-weight">
                                <div class="weight-cn">重量</div>
                                <div class="weight-val">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                            </div>
                            <div class="t-cell cell-attempt">1</div>
                            <div class="t-cell cell-attempt">2</div>
                            <div class="t-cell cell-attempt no-border">3</div>
                        </div>
                        <div class="t-row t-row-2">
                            <div class="t-cell cell-order">
                                Order ID: 订单号 {{ $orderId }}
                            </div>
                            <div class="t-cell cell-date no-border">
                                Tanggal Order: {{ $orderDate }} 买家在平台下单时间
                            </div>
                        </div>
                    </div>

                </div>

                <div class="side-serial right">
                    <span class="serial-item">{{ $awbNo }}</span>
                    <span class="serial-item">{{ $awbNo }}</span>
                    <span class="serial-item">{{ $awbNo }}</span>
                </div>

            </div>
        </section>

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
