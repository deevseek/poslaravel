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
            color: #000;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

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

        /* CONTAINER UTAMA (10 x 15 cm) */
        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            background: #fff;
            border: 1px solid #000;
            overflow: hidden;
        }

        /* =========================================
           BAGIAN 10 CM ATAS (Sistem Koordinat Absolut)
           ========================================= */
        .section-10cm {
            position: absolute;
            top: 0; left: 0;
            width: 100mm; height: 100mm;
            border-bottom: 1px dashed #000;
        }

        /* 1. HEADER (Tinggi 12mm) */
        .header {
            position: absolute;
            top: 0; left: 0;
            width: 100mm; height: 12mm;
            border-bottom: 1px solid #000;
        }
        
        .h-logo {
            position: absolute;
            left: 2mm; top: 1mm;
            width: 30mm; height: 10mm;
            display: flex; align-items: center;
        }
        .h-logo img { max-width: 100%; max-height: 100%; object-fit: contain; }
        
        .h-jnt {
            position: absolute;
            left: 0; top: 0;
            width: 100mm; height: 12mm;
            text-align: center; line-height: 12mm;
            font-size: 16pt; font-style: italic; font-weight: 900; letter-spacing: -0.5px;
        }
        .h-jnt span { font-size: 7pt; font-style: normal; margin-left: 1mm; }
        
        .h-srv-lbl {
            position: absolute;
            right: 22mm; top: 3mm; /* Posisikan presisi di sebelah kiri EZ */
            font-size: 6pt; font-weight: bold;
            text-align: right; line-height: 1.1;
        }
        .h-srv-val {
            position: absolute;
            right: 2mm; top: -1mm;
            font-size: 38pt; font-weight: 900;
        }

        /* 2. KOLOM NOMOR SERI KIRI & KANAN (Tinggi 88mm) */
        .serial-left-col {
            position: absolute;
            top: 12mm; left: 0;
            width: 6mm; height: 88mm;
            border-right: 1px solid #000;
        }
        .serial-right-col {
            position: absolute;
            top: 12mm; right: 0;
            width: 6mm; height: 88mm;
            border-left: 1px solid #000;
        }
        
        /* Teknik Putar Teks Anti-Gagal (Pivot Tengah) */
        .serial-text {
            position: absolute;
            width: 88mm; height: 6mm;
            top: 41mm; left: -41mm; /* Menggeser center ke tengah kolom */
            display: flex; justify-content: space-around; align-items: center;
            font-size: 8pt; font-weight: bold; letter-spacing: 1px;
        }
        .serial-left-col .serial-text { transform: rotate(-90deg); }
        .serial-right-col .serial-text { transform: rotate(90deg); }

        /* 3. KONTEN TENGAH (Lebar 88mm) */
        .mid-content {
            position: absolute;
            top: 12mm; left: 6mm;
            width: 88mm; height: 88mm;
        }

        /* --- Barcode (Tinggi 31mm) --- */
        .barcode-box {
            position: absolute;
            top: 0; left: 0;
            width: 88mm; height: 31mm;
            border-bottom: 1px solid #000;
            display: flex; flex-direction: column;
            align-items: center; justify-content: flex-end;
            padding-bottom: 1mm;
        }
        .barcode-box img { width: 75mm; height: 21mm; }
        .awb-num { font-size: 14pt; font-weight: 900; margin-top: 1.5mm; letter-spacing: 1px; }

        /* --- TLC (Tinggi 16mm) --- */
        .tlc-box {
            position: absolute;
            top: 31mm; left: 0;
            width: 88mm; height: 16mm;
            border-bottom: 1px solid #000;
            display: flex; align-items: center; justify-content: center;
            font-size: 36pt; font-weight: 900; letter-spacing: -1px;
        }

        /* --- SENDER / RECEIVER / QR (Tinggi 25mm) --- */
        .party-box {
            position: absolute;
            top: 47mm; left: 0;
            width: 88mm; height: 25mm;
            border-bottom: 1px solid #000;
        }
        .party-left {
            position: absolute;
            top: 0; left: 0;
            width: 62mm; height: 25mm;
            border-right: 1px solid #000;
        }
        .qr-right {
            position: absolute;
            top: 0; right: 0;
            width: 26mm; height: 25mm;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
        }

        .sender {
            position: absolute;
            top: 0; left: 0;
            width: 62mm; height: 11mm;
            border-bottom: 1px solid #000;
            padding: 1.5mm 2mm; box-sizing: border-box;
        }
        .receiver {
            position: absolute;
            top: 11mm; left: 0;
            width: 62mm; height: 14mm;
            padding: 1.5mm 2mm; box-sizing: border-box;
        }
        .p-title { font-size: 7.5pt; font-weight: bold; }
        .p-name { font-size: 7.5pt; margin-left: 2mm; }
        .p-phone { position: absolute; right: 2mm; top: 1.5mm; font-size: 7.5pt; font-weight: bold; }
        .p-addr { font-size: 6.5pt; line-height: 1.1; margin-top: 1mm; }

        .qr-img { width: 16mm; height: 16mm; }
        .qr-lbl { font-size: 5pt; font-weight: bold; margin-top: 1mm; }

        /* --- TABLE ROW 1: COD, Berat, 1-2-3 (Tinggi 9mm) --- */
        .t-row1 {
            position: absolute;
            top: 72mm; left: 0;
            width: 88mm; height: 9mm;
            border-bottom: 1px solid #000;
        }
        .t-cod {
            position: absolute; top: 0; left: 0;
            width: 38mm; height: 9mm; border-right: 1px solid #000;
            display: flex; align-items: center; padding-left: 2mm;
            font-size: 9pt; font-weight: bold; box-sizing: border-box;
        }
        .t-weight {
            position: absolute; top: 0; left: 38mm;
            width: 24mm; height: 9mm; border-right: 1px solid #000;
            display: flex; align-items: center; padding-left: 2mm;
            font-size: 7.5pt; font-weight: bold; box-sizing: border-box;
        }
        .t-1 { position: absolute; top: 0; left: 62mm; width: 8.66mm; height: 9mm; border-right: 1px solid #000; display: flex; align-items: center; justify-content: center; font-size: 9pt; font-weight: bold; }
        .t-2 { position: absolute; top: 0; left: 70.66mm; width: 8.66mm; height: 9mm; border-right: 1px solid #000; display: flex; align-items: center; justify-content: center; font-size: 9pt; font-weight: bold; }
        .t-3 { position: absolute; top: 0; left: 79.33mm; width: 8.67mm; height: 9mm; display: flex; align-items: center; justify-content: center; font-size: 9pt; font-weight: bold; }

        /* --- TABLE ROW 2: Order ID, Tanggal (Tinggi 7mm) --- */
        .t-row2 {
            position: absolute;
            top: 81mm; left: 0;
            width: 88mm; height: 7mm;
        }
        .t-order {
            position: absolute; top: 0; left: 0;
            width: 38mm; height: 7mm; border-right: 1px solid #000;
            display: flex; align-items: center; padding-left: 2mm;
            font-size: 6.5pt; box-sizing: border-box;
        }
        .t-date {
            position: absolute; top: 0; left: 38mm;
            width: 50mm; height: 7mm;
            display: flex; align-items: center; padding-left: 2mm;
            font-size: 6.5pt; box-sizing: border-box;
        }

        /* =========================================
           BAGIAN 5 CM BAWAH (Keperluan Klien)
           ========================================= */
        .section-5cm {
            position: absolute;
            top: 100mm; left: 0;
            width: 100mm; height: 50mm;
            padding: 3mm; font-size: 8pt; line-height: 1.5; box-sizing: border-box;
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
            
            <div class="section-10cm">
                
                <div class="header">
                    <div class="h-logo">
                        <img src="{{ $applicationLogoUrl ?? asset('favicon.png') }}" alt="Logo">
                    </div>
                    <div class="h-jnt">
                        J&amp;T<span>EXPRESS</span>
                    </div>
                    <div class="h-srv-lbl">
                        Jenis<br>layanan
                    </div>
                    <div class="h-srv-val">
                        {{ $serviceType }}
                    </div>
                </div>

                <div class="serial-left-col">
                    <div class="serial-text">
                        <span>{{ $awbNo }}</span>
                        <span>{{ $awbNo }}</span>
                    </div>
                </div>

                <div class="mid-content">
                    
                    <div class="barcode-box">
                        <img src="{{ $barcodeUrl ?? '' }}" alt="Barcode">
                        <div class="awb-num">{{ $awbNo }}</div>
                    </div>

                    <div class="tlc-box">
                        {{ $desCode }}
                    </div>

                    <div class="party-box">
                        <div class="party-left">
                            <div class="sender">
                                <div><span class="p-title">Pengirim</span> <span class="p-name">{{ $shipment->shipper_name ?: config('app.name') }}</span></div>
                                <div class="p-addr">{{ $shipment->shipper_address ?: '-' }}</div>
                            </div>
                            <div class="receiver">
                                <div><span class="p-title">Penerima</span> <span class="p-name">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span></div>
                                <div class="p-phone">{{ $shipment->receiver_phone ?: '-' }}</div>
                                <div class="p-addr">{{ $receiverAddress ?: '-' }}</div>
                            </div>
                        </div>
                        <div class="qr-right">
                            <img class="qr-img" src="{{ $qrUrl ?? '' }}" alt="QR">
                            <div class="qr-lbl">QR code no. AWB</div>
                        </div>
                    </div>

                    <div class="t-row1">
                        <div class="t-cod">{{ $codLabel }}</div>
                        <div class="t-weight">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                        <div class="t-1">1</div>
                        <div class="t-2">2</div>
                        <div class="t-3">3</div>
                    </div>

                    <div class="t-row2">
                        <div class="t-order">Order ID: {{ $orderId }}</div>
                        <div class="t-date">Tanggal Order: {{ $orderDate }}</div>
                    </div>

                </div>

                <div class="serial-right-col">
                    <div class="serial-text">
                        <span>{{ $awbNo }}</span>
                        <span>{{ $awbNo }}</span>
                    </div>
                </div>

            </div>

            <div class="section-5cm">
                @if($showClientExtra)
                    <div>
                        <strong>Order:</strong> {{ $orderId }}<br>
                        <strong>Barang:</strong> {{ $itemName ?: '-' }}<br>
                        <strong>Catatan:</strong> {{ $transaction?->notes ?: '-' }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</body>
</html>
