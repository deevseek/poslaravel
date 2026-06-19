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

        /* PEMBUNGKUS UTAMA LAYAR */
        .screen-wrapper {
            padding-top: 10px;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        /* TOMBOL MENU */
        .no-print {
            margin-bottom: 10px;
            display: flex;
            gap: 10px;
        }

        .no-print a,
        .no-print button {
            border: 1px solid #000;
            background: #fff;
            color: #000;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            padding: 8px 16px;
            text-decoration: none;
        }

        /* KANVAS LABEL AWB (10x15 CM) */
        .awb-label {
            position: relative;
            width: 100mm;
            height: 150mm;
            border: 1px solid #000;
            background: #fff;
            color: #000;
            overflow: hidden;
        }

        /* BAGIAN ATAS (10 CM) */
        .main-section {
            position: absolute;
            left: 0;
            top: 0;
            width: 100mm;
            height: 100mm;
            border-bottom: 1px dashed #000;
        }

        /* 1. HEADER (Tinggi: 12mm) - Tanpa garis vertikal */
        .label-header {
            height: 12mm;
            border-bottom: 1px solid #000;
            display: flex;
            padding: 0 2mm; /* Jarak kiri kanan agar tidak menempel garis luar */
        }

        .header-cell {
            height: 100%;
            display: flex;
            align-items: center;
            /* Garis vertikal (border-right) telah DIHAPUS di sini */
        }

        .header-client {
            width: 30mm;
            font-size: 8px;
            font-weight: bold;
            justify-content: flex-start; /* Rata Kiri */
        }

        .header-brand {
            flex: 1; /* Mengisi sisa ruang kosong di tengah */
            justify-content: center; /* Rata Tengah */
        }

        .brand-jnt { font-size: 18px; font-style: italic; font-weight: 900; letter-spacing: -0.5px; }
        .brand-express { font-size: 8px; font-weight: 900; margin-left: 1mm; }

        .header-service {
            width: 35mm;
            justify-content: flex-end; /* Rata Kanan */
        }

        .srv-label { font-size: 8px; font-weight: bold; line-height: 1.2; text-align: right; }
        
        /* ATURAN: Types of Service Font Size 48 */
        .srv-val { font-size: 48px; font-weight: 900; line-height: 1; margin-left: 2mm; }

        /* AREA TENGAH (Tinggi: 88mm) */
        .middle-wrapper {
            position: relative;
            width: 100mm;
            height: 88mm;
        }

        /* SIDE SERIALS */
        .side-serial-left {
            position: absolute; top: 0; left: 0;
            width: 7mm; height: 88mm;
            border-right: 1px solid #000;
            overflow: hidden;
        }
        
        .side-serial-right {
            position: absolute; top: 0; right: 0;
            width: 7mm; height: 88mm;
            border-left: 1px solid #000;
            overflow: hidden;
        }

        .serial-text {
            position: absolute;
            width: 88mm;
            height: 7mm;
            display: flex;
            justify-content: space-between;
            padding: 0 10mm;
            align-items: center;
            font-size: 10px;
            font-weight: bold;
            letter-spacing: 1.5px;
            white-space: nowrap;
        }

        .rotate-left {
            top: 88mm; left: 0;
            transform-origin: top left;
            transform: rotate(-90deg);
        }

        .rotate-right {
            top: 0; left: 7mm;
            transform-origin: top left;
            transform: rotate(90deg);
        }

        /* KONTEN TENGAH (Lebar: 86mm) */
        .center-content {
            position: absolute;
            top: 0; left: 7mm;
            width: 86mm; height: 88mm;
            display: flex;
            flex-direction: column;
        }

        /* 2. BARCODE (Tinggi: 32mm) */
        .barcode-section {
            height: 32mm;
            border-bottom: 1px solid #000;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        /* Barcode dipadatkan ke 80x20mm */
        .barcode-section img { height: 20mm; width: 80mm; object-fit: fill; }
        
        /* ATURAN: Airwaybill No Font Size 18 */
        .awb-text { font-size: 18px; font-weight: 900; letter-spacing: 1px; margin-top: 2mm; }

        /* 3. TLC (Tinggi: 16mm) */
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

        /* 4. PENGIRIM, PENERIMA, & QR (Tinggi: 24mm) */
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
            padding: 1mm 2mm;
        }

        .receiver-block {
            height: 14mm;
            padding: 1mm 2mm;
        }

        .flex-row { display: flex; justify-content: space-between; font-size: 9px; align-items: baseline; }
        .bold { font-weight: bold; }
        
        /* Alamat di-setting agar tidak kebesaran */
        .address { font-size: 8px; line-height: 1.2; margin-top: 1mm; padding-right: 2mm; }
        
        .qr-block {
            width: 24mm;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }
        
        .qr-block img { width: 15mm; height: 15mm; object-fit: contain; margin-bottom: 1mm; }
        .qr-caption { font-size: 6px; font-weight: bold; }

        /* 5. TABEL BAWAH (Tinggi: 16mm) */
        .table-section {
            height: 16mm;
            display: flex;
            flex-direction: column;
        }
        .t-row { display: flex; width: 100%; border-bottom: 1px solid #000; }
        .t-row:last-child { border-bottom: none; flex: 1; }
        
        .t-cell {
            border-right: 1px solid #000;
            padding: 1mm 2mm;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .t-cell:last-child { border-right: none; }

        /* Baris 1: Tinggi 9mm */
        .t-row-1 { height: 9mm; }
        
        /* Mengatur posisi COD tanpa tulisan mandarin */
        .cell-cod { width: 38mm; align-items: flex-start; }
        .cod-val { font-size: 10px; font-weight: bold; }
        
        .cell-weight { width: 24mm; }
        .weight-val { font-size: 9px; font-weight: bold; }
        
        .cell-attempt { width: 8mm; align-items: center; justify-content: center; font-size: 11px; font-weight: bold; padding: 0; }

        /* Baris 2: Sisa tinggi */
        .cell-order { width: 38mm; font-size: 8px; }
        .cell-date { width: 48mm; font-size: 8px; }

        /* BAGIAN BAWAH (5 CM CLIENT SECTION) */
        .client-section {
            position: absolute;
            left: 0;
            top: 100mm;
            width: 100mm;
            height: 50mm;
            padding: 3mm;
            font-size: 10px;
            line-height: 1.5;
        }

        /* SAAT CETAK, HILANGKAN WARNA LATAR & TOMBOL */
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
            <section class="main-section">
                
                <header class="label-header">
                    <div class="header-cell header-client">
                        @if(isset($applicationLogoUrl) && $applicationLogoUrl)
                            <img src="{{ $applicationLogoUrl }}" alt="Logo" style="max-height: 8mm; max-width: 26mm; object-fit: contain;">
                        @else
                            Logo klien
                        @endif
                    </div>
                    <div class="header-cell header-brand">
                        <span class="brand-jnt">J&amp;T</span><span class="brand-express">EXPRESS</span>
                    </div>
                    <div class="header-cell header-service">
                        <div class="srv-label">Jenis layanan</div>
                        <div class="srv-val">{{ $serviceType }}</div>
                    </div>
                </header>

                <div class="middle-wrapper">
                    
                    <div class="side-serial-left">
                        <div class="serial-text rotate-left">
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
                                <div class="t-cell cell-cod">
                                    <span class="cod-val">{{ $codLabel }}</span>
                                </div>
                                <div class="t-cell cell-weight">
                                    <div class="weight-val">Berat : {{ number_format((float) ($shipment->weight_kg ?? 0), 2, ',', '.') }} kg</div>
                                </div>
                                <div class="t-cell cell-attempt">1</div>
                                <div class="t-cell cell-attempt">2</div>
                                <div class="t-cell cell-attempt">3</div>
                            </div>
                            <div class="t-row">
                                <div class="t-cell cell-order">
                                    Order ID: {{ $orderId }}
                                </div>
                                <div class="t-cell cell-date">
                                    Tanggal Order: {{ $orderDate }}
                                </div>
                            </div>
                        </div>

                    </div>

                    <div class="side-serial-right">
                        <div class="serial-text rotate-right">
                            <span>{{ $awbNo }}</span>
                            <span>{{ $awbNo }}</span>
                        </div>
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
        </div>
    </div>
</body>
</html>
