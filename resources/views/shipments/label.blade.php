@php
    $awbNo = trim((string) $shipment->awb_no);
    $transaction = $shipment->transaction;
    $customer = $transaction?->customer;
    $serviceType = strtoupper(trim((string) ($shipment->product_type ?: $shipment->service_code ?: $shipment->service_name ?: '')));
    $serviceType = $serviceType ?: '-';
    $desCode = data_get($shipment->response_payload, 'detail.0.desCode');

    if (! $desCode) {
        $destinationCode = trim((string) ($shipment->destination_code ?? ''));
        $receiverArea = trim((string) ($shipment->receiver_area ?? ''));
        $desCode = trim($destinationCode . '-' . $receiverArea, '-');
    }

    $desCode = $desCode ?: '-';
    $codAmount = (float) ($shipment->cod ?? 0);
    $codLabel = $codAmount > 0 ? 'COD Rp '.number_format($codAmount, 0, ',', '.') : 'Non COD';
    $orderId = $transaction?->invoice_number ?: $shipment->provider_order_id ?: '';
    $orderDate = ($shipment->created_at ?: $shipment->billed_at)?->format('d/m/Y H:i');
    $receiverAddress = trim(collect([$shipment->receiver_address, $shipment->receiver_area, $shipment->receiver_zip])->filter()->implode(', '));
    $shipperContact = $shipment->shipper_contact ?: $shipment->shipper_phone;
    $itemName = $shipment->item_name ?: $shipment->goods_desc;
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label AWB J&amp;T {{ $awbNo }}</title>
    <style>
        @page { size: 100mm 150mm; margin: 0; }

        * { box-sizing: border-box; }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .awb-label {
            width: 100mm;
            height: 150mm;
            border: 0.35mm solid #000;
            background: #fff;
            overflow: hidden;
        }

        .main-label {
            height: 100mm;
            border-bottom: 0.35mm dashed #000;
        }

        .header {
            display: grid;
            grid-template-columns: 28mm 44mm 28mm;
            height: 12mm;
            border-bottom: 0.35mm solid #000;
        }

        .header-cell {
            min-width: 0;
            border-right: 0.35mm solid #000;
            overflow: hidden;
        }

        .header-cell:last-child { border-right: 0; }

        .client-logo,
        .jnt-brand,
        .service-type {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            text-align: center;
        }

        .client-logo {
            padding: 1mm;
            font-size: 7pt;
            font-weight: 700;
            line-height: 1.1;
        }

        .client-logo img {
            max-width: 24mm;
            max-height: 9mm;
            object-fit: contain;
        }

        .jnt-brand {
            gap: 1.2mm;
            font-size: 14pt;
            font-weight: 900;
            letter-spacing: -0.25mm;
            white-space: nowrap;
        }

        .jnt-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 8mm;
            height: 8mm;
            border: 0.35mm solid #000;
            border-radius: 50%;
            font-size: 6pt;
            font-weight: 900;
            line-height: 1;
        }

        .service-type {
            flex-direction: column;
            padding: 0.8mm;
            line-height: 1;
        }

        .service-type-label {
            margin-bottom: 0.8mm;
            font-size: 5.5pt;
            font-weight: 700;
            text-transform: uppercase;
        }

        .service-type-value {
            font-size: 26pt;
            font-weight: 900;
            letter-spacing: -0.4mm;
        }

        .barcode-area {
            display: grid;
            grid-template-columns: 6mm 88mm 6mm;
            height: 34mm;
            border-bottom: 0.35mm solid #000;
        }

        .vertical-awb {
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            font-size: 6.5pt;
            font-weight: 700;
            line-height: 1;
            letter-spacing: 0.15mm;
            writing-mode: vertical-rl;
            text-orientation: mixed;
            white-space: nowrap;
        }

        .vertical-awb.left { transform: rotate(180deg); }

        .barcode-main {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 2mm 0 1.2mm;
            min-width: 0;
        }

        .barcode-main img {
            display: block;
            width: 84mm;
            height: 23mm;
            object-fit: fill;
        }

        .awb-text {
            margin-top: 0.7mm;
            font-size: 15pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: 0.25mm;
            white-space: nowrap;
        }

        .routing-code {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 16mm;
            border-bottom: 0.35mm solid #000;
            font-size: 38pt;
            font-weight: 900;
            line-height: 1;
            letter-spacing: -0.4mm;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
        }

        .party-qr {
            display: grid;
            grid-template-columns: 72mm 28mm;
            height: 26mm;
            border-bottom: 0.35mm solid #000;
        }

        .party-info {
            display: grid;
            grid-template-rows: 10mm 16mm;
            min-width: 0;
        }

        .party-block {
            padding: 0.8mm 1.2mm;
            overflow: hidden;
            font-size: 6.8pt;
            line-height: 1.12;
        }

        .party-block.sender { border-bottom: 0.35mm solid #000; }

        .party-title {
            display: block;
            margin-bottom: 0.2mm;
            font-size: 5.8pt;
            font-weight: 900;
        }

        .party-name { font-weight: 900; }
        .receiver .party-name { font-size: 8pt; }

        .qr-block {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-left: 0.35mm solid #000;
            padding: 1mm;
            text-align: center;
            font-size: 5.8pt;
            font-weight: 700;
            line-height: 1.1;
        }

        .qr-block img {
            width: 23mm;
            height: 23mm;
            object-fit: contain;
        }

        .info-table {
            display: grid;
            grid-template-columns: 18mm 15mm 17mm 30mm 20mm;
            height: 12mm;
        }

        .info-cell {
            padding: 0.8mm 1mm;
            border-right: 0.35mm solid #000;
            overflow: hidden;
        }

        .info-cell:last-child { border-right: 0; }

        .info-label {
            display: block;
            margin-bottom: 0.5mm;
            font-size: 5.4pt;
            font-weight: 900;
            line-height: 1;
            text-transform: uppercase;
        }

        .info-value {
            display: block;
            font-size: 7pt;
            font-weight: 800;
            line-height: 1.1;
            overflow-wrap: anywhere;
        }

        .client-area { height: 50mm; }

        .client-area-title {
            display: flex;
            align-items: center;
            height: 7mm;
            padding: 0 1.5mm;
            border-bottom: 0.35mm solid #000;
            font-size: 7pt;
            font-weight: 900;
            text-transform: uppercase;
        }

        .client-area-body {
            display: grid;
            grid-template-columns: 38mm 62mm;
            height: 43mm;
        }

        .internal-order,
        .client-notes {
            padding: 2mm;
            overflow: hidden;
            font-size: 7.2pt;
            line-height: 1.25;
        }

        .internal-order {
            border-right: 0.35mm solid #000;
            text-align: center;
        }

        .client-label {
            display: block;
            margin-bottom: 1mm;
            font-size: 6pt;
            font-weight: 900;
            text-transform: uppercase;
        }

        .client-value { font-weight: 800; }
        .client-notes p { margin: 0 0 1.8mm; }

        @media print {
            @page {
                size: 100mm 150mm;
                margin: 0;
            }

            html,
            body {
                margin: 0;
                padding: 0;
                width: 100mm;
                height: 150mm;
                background: #fff;
            }

            body * { visibility: hidden; }

            .awb-label,
            .awb-label * { visibility: visible; }

            .awb-label {
                position: absolute;
                left: 0;
                top: 0;
                width: 100mm;
                height: 150mm;
            }

            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <main class="awb-label">
        <section class="main-label">
            <header class="header">
                <div class="header-cell client-logo">
                    @if($storeLogoUrl)
                        <img src="{{ $storeLogoUrl }}" alt="Logo klien">
                    @else
                        {{ config('app.name') }}
                    @endif
                </div>
                <div class="header-cell jnt-brand"><span class="jnt-mark">J&amp;T</span><span>J&amp;T Express</span></div>
                <div class="header-cell service-type"><span class="service-type-label">Jenis layanan</span><span class="service-type-value">{{ $serviceType }}</span></div>
            </header>

            <section class="barcode-area">
                <div class="vertical-awb left">{{ $awbNo }}</div>
                <div class="barcode-main">
                    <img src="{{ $barcodeUrl }}" alt="Barcode Code128 AWB {{ $awbNo }}">
                    <div class="awb-text">{{ $awbNo }}</div>
                </div>
                <div class="vertical-awb right">{{ $awbNo }}</div>
            </section>

            <section class="routing-code">{{ $desCode }}</section>

            <section class="party-qr">
                <div class="party-info">
                    <div class="party-block sender">
                        <span class="party-title">PENGIRIM</span>
                        <span class="party-name">{{ $shipment->shipper_name ?: config('app.name') }}</span>{{ $shipperContact ? ' / '.$shipperContact : '' }}<br>
                        {{ $shipment->shipper_address ?: '-' }}
                    </div>
                    <div class="party-block receiver">
                        <span class="party-title">PENERIMA</span>
                        <span class="party-name">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span> / {{ $shipment->receiver_phone ?: '-' }}<br>
                        {{ $receiverAddress ?: '-' }}
                    </div>
                </div>
                <div class="qr-block">
                    <img src="{{ $qrUrl }}" alt="QR AWB {{ $awbNo }}">
                    <span>QR code no. AWB</span>
                </div>
            </section>

            <section class="info-table">
                <div class="info-cell"><span class="info-label">Pembayaran</span><span class="info-value">{{ $codLabel }}</span></div>
                <div class="info-cell"><span class="info-label">Berat</span><span class="info-value">{{ number_format((float) $shipment->weight_kg, 2, ',', '.') }} kg</span></div>
                <div class="info-cell"><span class="info-label">Attempt</span><span class="info-value">0 / 3</span></div>
                <div class="info-cell"><span class="info-label">Order ID</span><span class="info-value">{{ $orderId }}</span></div>
                <div class="info-cell"><span class="info-label">Tanggal</span><span class="info-value">{{ $orderDate }}</span></div>
            </section>
        </section>

        <section class="client-area">
            <div class="client-area-title">Area tambahan klien</div>
            <div class="client-area-body">
                <div class="internal-order">
                    <span class="client-label">Order internal</span>
                    <span class="client-value">{{ $transaction?->invoice_number ?: $orderId }}</span>
                </div>
                <div class="client-notes">
                    <p><span class="client-label">Nama barang</span>{{ $itemName ?: '' }}</p>
                    <p><span class="client-label">Catatan</span>{{ $transaction?->notes ?? '' }}</p>
                    <p><span class="client-label">No. order</span>{{ $orderId }}</p>
                </div>
            </div>
        </section>
    </main>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
