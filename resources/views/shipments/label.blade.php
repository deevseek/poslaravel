@php
    $awbNo = (string) $shipment->awb_no;
    $transaction = $shipment->transaction;
    $customer = $transaction?->customer;
    $serviceType = strtoupper((string) ($shipment->product_type ?: $shipment->service_code ?: 'EZ'));
    $desCode = data_get($shipment->response_payload, 'detail.0.desCode');

    if (! $desCode) {
        $destinationCode = trim((string) ($shipment->destination_code ?? ''));
        $receiverArea = trim((string) ($shipment->receiver_area ?? ''));

        $desCode = trim($destinationCode . '-' . $receiverArea, '-');
    }

    $desCode = $desCode ?: '-';
    $codAmount = (float) ($shipment->cod ?? 0);
    $codLabel = $codAmount > 0 ? 'COD Rp '.number_format($codAmount, 0, ',', '.') : 'Non COD';
    $orderId = $shipment->provider_order_id ?: $transaction?->invoice_number ?: ('SHIP-'.$shipment->id);
    $orderDate = ($shipment->billed_at ?: $shipment->created_at)?->format('d/m/Y H:i');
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
        body { margin: 0; background: #f3f4f6; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .sheet { width: 100mm; height: 150mm; margin: 0 auto; background: #fff; border: .35mm solid #111; }
        .main { position: relative; height: 100mm; border-bottom: .35mm solid #111; }
        .client { height: 49.3mm; padding: 2.5mm; }
        .row { display: grid; }
        .header { height: 18mm; grid-template-columns: 27mm 1fr 25mm; border-bottom: .3mm solid #111; }
        .cell { border-right: .3mm solid #111; padding: 1.6mm; overflow: hidden; }
        .cell:last-child { border-right: 0; }
        .client-logo { display: flex; align-items: center; justify-content: center; height: 100%; font-size: 8pt; font-weight: 700; text-align: center; }
        .client-logo img { max-width: 22mm; max-height: 13mm; object-fit: contain; }
        .jnt-logo { display: flex; align-items: center; justify-content: center; gap: 1.5mm; height: 100%; font-size: 15pt; font-weight: 900; letter-spacing: -.4mm; }
        .jnt-mark { display: inline-flex; align-items: center; justify-content: center; width: 10mm; height: 10mm; border-radius: 50%; background: #e11; color: #fff; font-size: 8pt; font-weight: 900; }
        .service { display: flex; align-items: center; justify-content: center; font-size: 48pt; line-height: 1; font-weight: 900; letter-spacing: -1.5mm; }
        .barcode-area { position: relative; height: 34mm; padding: 2mm 7mm 1mm; border-bottom: .3mm solid #111; text-align: center; }
        .barcode-area img { width: 86mm; height: 22mm; object-fit: fill; display: block; margin: 0 auto; }
        .awb-text { margin-top: .8mm; font-size: 13pt; font-weight: 900; letter-spacing: .8mm; }
        .vertical-awb { position: absolute; top: 2mm; bottom: 2mm; display: flex; align-items: center; font-size: 6.5pt; font-weight: 700; letter-spacing: .5mm; writing-mode: vertical-rl; text-orientation: mixed; }
        .vertical-awb.left { left: 1mm; transform: rotate(180deg); }
        .vertical-awb.right { right: 1mm; }
        .sort-code { height: 14mm; border-bottom: .3mm solid #111; display: flex; align-items: center; justify-content: center; font-size: 27pt; font-weight: 900; letter-spacing: .2mm; }
        .party-grid { height: 24mm; grid-template-columns: 1fr 27mm; border-bottom: .3mm solid #111; }
        .party-info { display: grid; grid-template-rows: 8mm 1fr; }
        .sender { border-bottom: .3mm solid #111; }
        .section { padding: 1mm 1.5mm; font-size: 7.2pt; line-height: 1.15; overflow: hidden; }
        .section-title { font-size: 6.5pt; font-weight: 900; text-transform: uppercase; }
        .strong { font-weight: 900; }
        .qr { border-left: .3mm solid #111; display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 1.2mm; font-size: 6.5pt; text-align: center; }
        .qr img { width: 18mm; height: 18mm; object-fit: contain; }
        .info-table { height: 10mm; display: grid; grid-template-columns: 18mm 13mm 17mm 25mm 1fr; font-size: 6.7pt; }
        .info-table > div { border-right: .3mm solid #111; padding: 1mm; overflow: hidden; }
        .info-table > div:last-child { border-right: 0; }
        .label { display: block; font-size: 5.5pt; font-weight: 900; text-transform: uppercase; }
        .value { font-size: 7pt; font-weight: 700; }
        .client-title { font-size: 8pt; font-weight: 900; text-transform: uppercase; margin-bottom: 1mm; }
        .client-box { height: 39mm; border: .3mm solid #111; display: grid; grid-template-columns: 35mm 1fr; }
        .internal-barcode { border-right: .3mm solid #111; display: flex; align-items: center; justify-content: center; flex-direction: column; padding: 2mm; text-align: center; font-size: 7pt; }
        .notes { padding: 2mm; font-size: 8pt; line-height: 1.35; }
        @media print { body { background: #fff; } .sheet { margin: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="sheet">
        <section class="main">
            <div class="row header">
                <div class="cell client-logo">
                    @if($storeLogoUrl)<img src="{{ $storeLogoUrl }}" alt="Logo klien">@else{{ config('app.name') }}@endif
                </div>
                <div class="cell jnt-logo"><span class="jnt-mark">J&amp;T</span><span>J&amp;T Express</span></div>
                <div class="service">{{ $serviceType }}</div>
            </div>
            <div class="barcode-area">
                <div class="vertical-awb left">{{ $awbNo }}</div><div class="vertical-awb right">{{ $awbNo }}</div>
                <img src="{{ $barcodeUrl }}" alt="Barcode Code 128 AWB {{ $awbNo }}">
                <div class="awb-text">{{ $awbNo }}</div>
            </div>
            <div class="sort-code">{{ $desCode }}</div>
            <div class="row party-grid">
                <div class="party-info">
                    <div class="section sender"><span class="section-title">Pengirim</span> <span class="strong">{{ $shipment->shipper_name ?: config('app.name') }}</span>{{ $shipperContact ? ' / '.$shipperContact : '' }}<br>{{ $shipment->shipper_address ?: '-' }}</div>
                    <div class="section"><span class="section-title">Penerima</span> <span class="strong">{{ $shipment->receiver_name ?: $customer?->name ?: '-' }}</span> / {{ $shipment->receiver_phone ?: '-' }}<br>{{ $receiverAddress ?: '-' }}</div>
                </div>
                <div class="qr"><img src="{{ $qrUrl }}" alt="QR AWB {{ $awbNo }}"><div>QR code no. AWB</div></div>
            </div>
            <div class="info-table">
                <div><span class="label">Pembayaran</span><span class="value">{{ $codLabel }}</span></div>
                <div><span class="label">Berat</span><span class="value">{{ number_format((float) $shipment->weight_kg, 2, ',', '.') }} kg</span></div>
                <div><span class="label">Attempt</span><span class="value">0 / 3</span></div>
                <div><span class="label">Order ID</span><span class="value">{{ $orderId }}</span></div>
                <div><span class="label">Tanggal</span><span class="value">{{ $orderDate }}</span></div>
            </div>
        </section>
        <section class="client">
            <div class="client-title">Area tambahan klien</div>
            <div class="client-box">
                <div class="internal-barcode"><strong>Order Internal</strong><br>{{ $transaction?->invoice_number ?: $orderId }}</div>
                <div class="notes"><strong>Nama barang:</strong> {{ $itemName ?: '-' }}<br><strong>Catatan:</strong> {{ $transaction?->notes ?? '-' }}<br><strong>No. order:</strong> {{ $orderId }}</div>
            </div>
        </section>
    </div>
    <script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
