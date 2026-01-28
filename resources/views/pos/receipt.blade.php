<x-app-layout title="Tanda Terima Servis">

<style>
@media print {
    @page { size: A4; margin: 0; }
    body { margin: 0; padding: 0; }
    body * { visibility: hidden; }
    .receipt-layout, .receipt-layout * { visibility: visible; }
    .receipt-layout {
        position: absolute;
        left: 0;
        top: 0 !important;
        width: 100% !important;
        padding: 5mm 10mm !important; /* Jarak aman agar tidak terpotong printer */
    }
    .no-print { display: none !important; }
}

.receipt-layout {
    font-family: 'Courier New', Courier, monospace;
    font-size: 9pt;
    color: #000;
}

.header-table, .content-table { width: 100%; border-collapse: collapse; }
.text-bold { font-weight: bold; }
.text-right { text-align: right; }
.text-center { text-align: center; }
.line-db { border-bottom: 2px double #000; margin: 2mm 0; }
.line-sh { border-bottom: 1px dashed #000; margin: 1mm 0; }

/* Grid untuk Data Barang */
.info-grid { display: grid; grid-template-columns: 120px 10px 1fr; gap: 2px; margin-bottom: 1mm; }
</style>

<div class="max-w-4xl mx-auto p-4 no-print">
    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-4">
        <p class="text-sm"><strong>Tips Print:</strong> Set <b>Margins: None</b> dan <b>Headers/Footers: Off</b> di pengaturan browser agar tidak turun ke bawah.</p>
    </div>
    <button onclick="window.print()" class="w-full bg-blue-600 text-white py-2 rounded font-bold shadow">🖨️ CETAK TANDA TERIMA</button>
</div>

<div class="receipt-layout">
    {{-- HEADER --}}
    <table class="header-table">
        <tr>
            <td width="50%" style="vertical-align: top;">
                <div class="text-bold" style="font-size: 12pt;">{{ $store['name'] ?? 'INDOCOM' }}</div>
                <div>{{ $store['address'] ?? 'Alamat Toko' }}</div>
                <div>Telp/WA: {{ $store['phone'] ?? '-' }}</div>
            </td>
            <td width="50%" class="text-right" style="vertical-align: top;">
                <div class="text-bold" style="font-size: 11pt;">TANDA TERIMA SERVIS</div>
                <div>No. Servis: {{ $service->service_number ?? $service->invoice_number ?? '-' }}</div>
                <div>Tanggal: {{ isset($service->created_at) ? $service->created_at->format('d/m/Y H:i') : date('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <div class="line-db"></div>

    {{-- DATA PELANGGAN --}}
    <div style="margin-bottom: 3mm;">
        <strong>DATA PELANGGAN:</strong> {{ $service->customer->name ?? 'Umum' }} ({{ $service->customer->phone ?? '-' }})
    </div>

    {{-- DATA BARANG SERVIS --}}
    <div class="text-bold" style="text-decoration: underline; margin-bottom: 1mm;">DATA BARANG SERVIS:</div>
    
    <div class="info-grid"><span>Nama Barang</span><span>:</span><span>{{ $service->device_name ?? $service->product_name ?? '-' }}</span></div>
    <div class="info-grid"><span>Model/Merk</span><span>:</span><span>{{ $service->device_model ?? '-' }}</span></div>
    <div class="info-grid"><span>No. Serial</span><span>:</span><span>{{ $service->serial_number ?? '-' }}</span></div>
    <div class="info-grid"><span>Kelengkapan</span><span>:</span><span>{{ $service->equipment ?? '-' }}</span></div>
    <div class="info-grid"><span>Kerusakan</span><span>:</span><span>{{ $service->problem_description ?? '-' }}</span></div>
    
    <div class="line-sh"></div>

    {{-- TANDA TANGAN --}}
    <table width="100%" style="margin-top: 5mm;">
        <tr>
            <td class="text-center" width="33%">
                Penerima,<br><br><br><br>
                ( {{ Auth::user()->name ?? 'Admin' }} )
            </td>
            <td width="33%"></td>
            <td class="text-center" width="33%">
                Pelanggan,<br><br><br><br>
                ( {{ $service->customer->name ?? '.................' }} )
            </td>
        </tr>
    </table>

    <div class="text-center" style="margin-top: 10mm; font-size: 8pt; border-top: 1px solid #eee; padding-top: 2mm;">
        Terima kasih telah mempercayakan servis Anda kepada kami.
    </div>
</div>

</x-app-layout>
