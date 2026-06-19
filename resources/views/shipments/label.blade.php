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

        /* --- PREVIEW DI LAYAR --- */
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

        /* --- CONTAINER UTAMA (10x15 CM) --- */
        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            background: #fff;
            color: #000;
            border: 1px solid #000;
            overflow: hidden;
        }

        /* =========================================
           BAGIAN 10 CM ATAS (INFO PAKET)
           ========================================= */
        .top-10cm {
            position: absolute;
            top: 0; left: 0;
            width: 100mm;
            height: 100mm;
            border-bottom: 1px dashed #000;
        }

        /* 1. HEADER (Tinggi: 12mm) */
        .header {
            height: 12mm;
            border-bottom: 1px solid #000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2mm;
            overflow: hidden;
        }
        
        .h-logo { width: 30mm; display: flex; align-items: center; }
        .h-logo img { max-width: 28mm; max-height: 10mm; object-fit: contain; }
        
        .h-jnt { 
            flex: 1; 
            display: flex; 
            align-items: baseline; 
            justify-content: center; 
        }
        .brand-jnt {
            font-family: "Arial Black", Arial, sans-serif;
            font-size: 20pt;
            font-style: italic;
            font-weight: 900;
            letter-spacing: -1px;
            line-height: 1;
        }
        .brand-express {
            font-family: Arial, sans-serif;
            font-size: 7.5pt;
            font-style: normal; 
            font-weight: 900;
            margin-left: 1.5px;
            letter-spacing: 0.5px;
            line-height: 1;
        }
        
        .h-srv { width: 35mm; display: flex; align-items: center; justify-content: flex-end; }
        .h-srv-lbl { font-size: 7pt; font-weight: bold; line-height: 1.1; text-align: right; margin-right: 2mm; }
        /* Font EZ disesuaikan agar tidak over-height di kotak 12mm */
        .h-srv-val { font-size: 28pt; font-weight: 900; line-height: 1; } 

        /* 2. BUNGKUSAN TENGAH (Tinggi Sisa: 88mm) */
        .mid-wrapper {
            display: flex;
            height: 88mm;
            width: 100mm;
        }

        /* --- KOLOM SERIAL KIRI & KANAN (Lebar 6mm, Tinggi 88mm) --- */
        .side-serial {
            width: 6mm;
            height: 88mm;
            position: relative;
            overflow: hidden;
        }
        .side-left { border-right: 1px solid #000; }
        .side-right { border-left: 1px solid #000; }

        .serial-txt-l {
            position: absolute; top: 88mm; left: 0;
            transform-origin: top left; transform: rotate(-90deg);
            width: 88mm; height: 6mm;
            display: flex; justify-content: space-evenly; align-items: center;
            font-size: 6.5pt; font-weight: bold; letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .serial-txt-r {
            position: absolute; top: 0; left: 6mm;
            transform-origin: top left; transform: rotate(90deg);
            width: 88mm; height: 6mm;
            display: flex; justify-content: space-evenly; align-items: center;
            font-size: 6.5pt; font-weight: bold; letter-spacing: 0.5px;
            white-space: nowrap;
        }

        /* --- KONTEN TENGAH (Lebar 88mm, Tinggi 88mm) --- */
        .center-content {
            width: 88mm;
            height: 88mm;
            display: flex;
            flex-direction: column;
        }

        /* a. Barcode (Tinggi: 28mm) */
        .barcode-sec {
            height: 28mm;
            border-bottom: 1px solid #000;
            display: flex; flex-direction: column;
            align-items: center; justify-content: center;
            overflow: hidden;
        }
        .barcode-sec img { width: 76mm; height: 18mm; object-fit: fill; }
        .awb-num { font-size: 14pt; font-weight: 900; letter-spacing: 1px; margin-top: 1mm; line-height: 1; }

        /* b. TLC (Tinggi: 14mm) */
        .tlc-sec {
            height: 14mm;
            border-bottom: 1px solid #000;
            display: flex; align-items: center; justify-content: center;
            
            /* PERBAIKAN: Font size dikurangi & diwajibkan 1 baris agar tidak terpotong (kepotong) */
            font-size: 26pt; 
            font-weight: 900; 
            letter-spacing: -0.5px;
            line-height: 1;
            white-space: nowrap; 
            overflow: hidden;
        }

        /* c. Pengirim, Penerima, QR (Tinggi: 24mm) */
        .party-qr-sec {
            height: 24mm;
            border-bottom: 1px solid #000;
            display: flex;
        }
        
        .party-col {
            width: 62mm;
            border-right: 1px solid #000;
            display: flex; flex-direction: column;
        }
        
        .sender-box {
            height: 10mm;
            border-bottom: 1px solid #000;
            padding: 0.5mm 1.5mm; 
            box-sizing: border-box;
            overflow: hidden;
        }
        .receiver-box {
            height: 14mm;
            padding: 0.5mm 1.5mm; 
            box-sizing: border-box;
            overflow: hidden;
        }

        .p-row { 
            display: flex; justify-content: space-between; 
            font-size: 6.5pt; font-weight: bold; 
            line-height: 1; margin-bottom: 0.5mm; 
        }
        .p-addr {
            font-size: 5.5pt; 
            line-height: 1.1;
        }

        .qr-col {
            width: 26mm;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            overflow: hidden;
        }
        .qr-col img { width: 16mm; height: 16mm; object-fit: contain; }
        .qr-lbl { font-size: 5pt; font-weight: bold; margin-top: 1mm; }

        /* d. Tabel Baris 1: COD, Berat, 1-2-3 (Tinggi: 10mm) */
        .t1-sec {
            height: 10mm;
            border-bottom: 1px solid #000;
            display: flex;
        }
        .t1-cod {
            width: 38mm; 
            border-right: 1px solid #000;
            padding: 0 1.5mm;
            display: flex; align-items: center; justify-content: space-between;
            overflow: hidden;
        }
        .cod-val { font-size: 8.5pt; font-weight: bold; }
        .cod-lbl { font-size: 5pt; font-weight: bold; text-align: right; line-height: 1.1; }

        .t1-weight {
            width: 24mm; 
            border-right: 1px solid #000;
            padding-left: 2mm; display: flex; align-items: center;
            font-size: 7.5pt; font-weight: bold; overflow: hidden;
        }
        .t1-num {
            width: 8.66mm;
            border-right: 1px solid #000;
            display: flex; align-items: center; justify-content: center;
            font-size: 9pt; font-weight: bold;
        }
        .t1-num.last { border-right: none; width: 8.68mm; }

        /* e. Tabel Baris 2: Order ID, Tanggal (Tinggi: 12mm) */
        .t2-sec {
            height: 12mm;
            display: flex;
        }
        .t2-order {
            width: 38mm; 
            border-right: 1px solid #000;
            padding-left: 2mm; display: flex; align-items: center;
            font-size: 7pt; overflow: hidden;
            white-space: nowrap;
        }
        .t2-date {
            width: 50mm; 
            padding-left: 2mm; display: flex; align-items: center;
            font-size: 7pt; overflow: hidden;
            white-space: nowrap;
        }

        /* =========================================
           BAGIAN 5 CM BAWAH (KEPERLUAN KLIEN)
           ========================================= */
        .bot-5cm {
            position: absolute;
            top: 100mm; left: 0;
            width: 100mm; height: 50mm;
            padding: 3mm; font-size: 8pt; line-height: 1.5;
            overflow: hidden;
        }

        /* --- SAAT CETAK --- */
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
            
            <div class="top-10cm">
                
                <div class="header">
                    <div class="h-logo">
                        <img src="{{ $applicationLogoUrl ?? asset('favicon.png') }}" alt="Logo">
                    </div>
                    
                    <div class="h-jnt">
                        <span class="brand-jnt">J&amp;T</span>
                        <span class="brand-express">EXPRESS</span>
                    </div>
                    
                    <div class="h-srv">
                        <div class="h-srv-lbl">Jenis<br>layanan</div>
                        <div class="h-srv-val">{{ $serviceType }}</div>
                    </div>
                </div>

                <div class="mid-wrapper">
                    
                    <div class="side-serial side-left">
                        <div class="serial-txt-l">
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                        </div>
                    </div>

                    <div class="center-content">
                        
                        <div class="barcode-sec">
                            <img src="{{ $barcodeUrl ?? '' }}" alt="Barcode">
                            <div class="awb-num">{{ $awbNo }}</div>
                        </div>

                        <div class="tlc-sec">
                            {{ $desCode }}
                        </div>

                        <div class="party-qr-sec">
                            <div class="party-col">
                                <div class="sender-box">
                                    <div class="p-row">
                                        <span>Pengirim <span style="margin-left:2mm; font-weight:normal;">{{ $shipment->shipper_name ?: config('app.name') }}</span></span>
                                    </div>
                                    <div class="p-addr">{{ $shipment->shipper_address ?: '-' }}</div>
                                </div>
                                <div class="receiver-box">
                                    <div class="p-row">
                                        <span>Penerima <span style="margin-left:2mm; font-weight:normal;">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span></span>
                                        <span>{{ $shipment->receiver_phone ?: '-' }}</span>
                                    </div>
                                    <div class="p-addr">{{ $receiverAddress ?: '-' }}</div>
                                </div>
                            </div>
                            <div class="qr-col">
                                <img src="{{ $qrUrl ?? '' }}" alt="QR">
                                <div class="qr-lbl">QR code no. AWB</div>
                            </div>
                        </div>

                        <div class="t1-sec">
                            <div class="t1-cod">
                                <span class="cod-val">{{ $codLabel }}</span>
                                <span class="cod-lbl">COD</span>
                            </div>
                            <div class="t1-weight">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                            <div class="t1-num">1</div>
                            <div class="t1-num">2</div>
                            <div class="t1-num last">3</div>
                        </div>

                        <div class="t2-sec">
                            <div class="t2-order">Order ID: {{ $orderId }}</div>
                            <div class="t2-date">Tanggal Order: {{ $orderDate }}</div>
                        </div>

                    </div>

                    <div class="side-serial side-right">
                        <div class="serial-txt-r">
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                        </div>
                    </div>

                </div>
            </div>

            <div class="bot-5cm">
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
