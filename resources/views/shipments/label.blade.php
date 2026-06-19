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
            background: #f4f4f4; 
            font-family: Arial, Helvetica, sans-serif;
            display: flex;
            justify-content: center;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        /* PEMBUNGKUS LAYAR (UNTUK PREVIEW) */
        .screen-wrapper {
            padding-top: 10px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .no-print {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
        }

        .no-print a, .no-print button {
            border: 1px solid #000;
            background: #fff;
            color: #000;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            padding: 8px 16px;
            text-decoration: none;
        }

        /* CONTAINER LABEL UTAMA 10x15 CM */
        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            border: 1px solid #000;
            background: #fff;
            color: #000;
            overflow: hidden;
        }

        /* BAGIAN ATAS (10 CM - LABEL UTAMA) */
        .main-section {
            width: 100%;
            height: 100mm;
            border-bottom: 1px dashed #000;
            display: flex;
            flex-direction: column;
        }

        /* 1. HEADER (Tinggi 12mm) - Sesuai SS, Tanpa Garis Vertikal */
        .label-header {
            height: 12mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2mm;
        }

        .header-left {
            width: 32mm;
            display: flex;
            align-items: center;
            justify-content: flex-start;
        }
        
        /* LOGO KLIEN */
        .header-left img {
            max-width: 30mm;
            max-height: 10mm;
            object-fit: contain;
        }

        .header-center {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .brand-jnt { font-size: 18px; font-style: italic; font-weight: 900; letter-spacing: -0.5px; }
        .brand-express { font-size: 8px; font-weight: 900; margin-left: 1mm; }

        .header-right {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            width: 32mm;
        }

        .srv-label { font-size: 8px; font-weight: bold; line-height: 1.2; text-align: right; }
        
        /* ATURAN: Types of Service Font Size 48 */
        .srv-val { font-size: 48px; font-weight: 900; line-height: 1; margin-left: 2mm; }

        /* AREA TENGAH (Di Bawah Header, Tinggi 88mm) */
        .middle-wrapper {
            flex: 1;
            display: flex;
            width: 100%;
        }

        /* SIDE SERIALS (Kolom Teks Vertikal J016...) */
        .side-serial-left {
            width: 7mm;
            border-right: 1px solid #000;
            position: relative;
        }
        
        .side-serial-right {
            width: 7mm;
            border-left: 1px solid #000;
            position: relative;
        }

        /* Teks Rotasi Aman & Anti Numpuk */
        .rotate-left {
            position: absolute;
            bottom: 0; left: 0;
            transform-origin: bottom left;
            transform: rotate(-90deg);
            width: 88mm; height: 7mm;
            display: flex; justify-content: space-around; align-items: center;
            font-size: 10px; font-weight: bold; letter-spacing: 1px; white-space: nowrap;
        }

        .rotate-right {
            position: absolute;
            top: 0; left: 7mm;
            transform-origin: top left;
            transform: rotate(90deg);
            width: 88mm; height: 7mm;
            display: flex; justify-content: space-around; align-items: center;
            font-size: 10px; font-weight: bold; letter-spacing: 1px; white-space: nowrap;
        }

        /* KONTEN TENGAH (Lebar 86mm) */
        .center-content {
            width: 86mm;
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
        }
        
        /* ATURAN: Barcode size 12x3 cm (Skala dipadatkan di kolom 8.6cm) */
        .barcode-section img { height: 20mm; width: 80mm; object-fit: fill; }
        
        /* ATURAN: Airwaybill No Font Size 18 */
        .awb-text { font-size: 18px; font-weight: 900; letter-spacing: 1px; margin-top: 2px; }

        /* 3. TLC SECTION */
        .tlc-section {
            height: 16mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: center;
            /* ATURAN: TLC Font Size 48 */
            font-size: 48px;
            font-weight: 900;
            letter-spacing: -1px;
        }

        /* 4. SENDER, RECEIVER & QR */
        .party-qr-section {
            height: 24mm;
            border-bottom: 1px solid #000;
            display: flex;
        }
        
        .party-block {
            width: 62mm;
            border-right: 1px solid #000;
            display: flex;
            flex-direction: column;
        }

        .sender-block {
            height: 10mm;
            border-bottom: 1px solid #000;
            padding: 2px 3mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .receiver-block {
            height: 14mm;
            padding: 2px 3mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .flex-row { display: flex; justify-content: space-between; font-size: 9px; align-items: baseline; }
        .bold { font-weight: bold; }
        .address { font-size: 8px; line-height: 1.2; margin-top: 1mm; padding-right: 2mm; }
        
        .qr-block {
            width: 24mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .qr-block img { width: 16mm; height: 16mm; object-fit: contain; margin-bottom: 2px; }
        .qr-caption { font-size: 7px; font-weight: bold; }

        /* 5. TABEL BAWAH */
        .table-section {
            height: 16mm;
            display: flex;
            flex-direction: column;
        }
        
        .t-row { display: flex; width: 100%; }
        
        /* Baris 1: COD, Berat, Upaya 1 2 3 */
        .t-row-1 { height: 9mm; border-bottom: 1px solid #000; }
        
        .cell-cod { 
            width: 38mm; 
            border-right: 1px solid #000; 
            padding: 2px 3mm; 
            display: flex; 
            align-items: center; 
            font-size: 10px; 
            font-weight: bold; 
        }
        
        .cell-weight { 
            width: 24mm; 
            border-right: 1px solid #000; 
            padding: 2px 3mm; 
            display: flex; 
            align-items: center; 
            font-size: 9px; 
            font-weight: bold; 
        }
        
        .cell-attempt { 
            width: 8mm; 
            border-right: 1px solid #000; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            font-size: 11px; 
            font-weight: bold; 
        }
        .cell-attempt.last { border-right: none; }

        /* Baris 2: Order ID, Tanggal Order */
        .t-row-2 { height: 7mm; }
        
        /* Garis vertikal ini presisi lurus dengan garis batas COD & Berat (38mm) */
        .cell-order { 
            width: 38mm; 
            border-right: 1px solid #000; 
            padding: 0 3mm; 
            display: flex; 
            align-items: center; 
            font-size: 8px; 
        }
        
        .cell-date { 
            flex: 1; /* Sisa 48mm */
            padding: 0 3mm; 
            display: flex; 
            align-items: center; 
            font-size: 8px; 
        }

        /* BAGIAN BAWAH 5 CM (Client Extra Section) */
        .client-section {
            position: absolute;
            left: 0;
            top: 100mm;
            width: 100%;
            height: 50mm;
            padding: 3mm;
            font-size: 10px;
            line-height: 1.5;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .awb-label { border: none; }
        }
    </style>
</head>
<body>
    <div class="screen-wrapper">
        <div class="no-print">
            <a href="{{ route('shipments.show', $shipment) }}">Kembali</a>
            <button type="button" onclick="window.print()">Print Label</button>
        </div>

        <div class="awb-label">
            <div class="main-section">
                
                <header class="label-header">
                    <div class="header-left">
                        <img src="{{ $applicationLogoUrl ?? asset('favicon.png') }}" alt="Logo Klien">
                    </div>
                    <div class="header-center">
                        <span class="brand-jnt">J&amp;T</span><span class="brand-express">EXPRESS</span>
                    </div>
                    <div class="header-right">
                        <div class="srv-label">Jenis layanan</div>
                        <div class="srv-val">{{ $serviceType }}</div>
                    </div>
                </header>

                <div class="middle-wrapper">
                    
                    <div class="side-serial-left">
                        <div class="rotate-left">
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                        </div>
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
                                        <div><span class="bold">Pengirim</span> &nbsp;&nbsp; {{ $shipment->shipper_name ?: config('app.name') }}</div>
                                    </div>
                                    <div class="address">{{ $shipment->shipper_address ?: '-' }}</div>
                                </div>
                                <div class="receiver-block">
                                    <div class="flex-row">
                                        <div><span class="bold">Penerima</span> &nbsp;&nbsp; {{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</div>
                                        <div class="bold">{{ $shipment->receiver_phone ?: '-' }}</div>
                                    </div>
                                    <div class="address">{{ $receiverAddress ?: '-' }}</div>
                                </div>
                            </div>
                            <div class="qr-block">
                                <img src="{{ $qrUrl ?? '' }}" alt="QR">
                                <div class="qr-caption">QR code no. AWB</div>
                            </div>
                        </div>

                        <div class="table-section">
                            <div class="t-row t-row-1">
                                <div class="cell-cod">{{ $codLabel }}</div>
                                <div class="cell-weight">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                                <div class="cell-attempt">1</div>
                                <div class="cell-attempt">2</div>
                                <div class="cell-attempt last">3</div>
                            </div>
                            <div class="t-row t-row-2">
                                <div class="cell-order">Order ID: {{ $orderId }}</div>
                                <div class="cell-date">Tanggal Order: {{ $orderDate }}</div>
                            </div>
                        </div>

                    </div>

                    <div class="side-serial-right">
                        <div class="rotate-right">
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                        </div>
                    </div>

                </div>
            </div>

            <section class="client-section">
                @if($showClientExtra)
                    <div>
                        <strong>Order:</strong> {{ $orderId }}<br>
                        <strong>Barang:</strong> {{ $itemName ?: '-' }}<br>
                        <strong>Catatan:</strong> {{ $transaction?->notes ?: '-' }}
                    </div>
                @endif
            </section>
        </div>
    </div>
</body>
</html>
