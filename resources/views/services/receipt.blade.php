<x-app-layout :title="'Tanda Terima Servis'">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page {
        size: A4;
        margin: 0; /* Menghapus margin default browser */
    }
    
    body {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff;
    }

    /* Sembunyikan elemen UI */
    body * { visibility: hidden; }
    
    /* Paksa container ke titik 0,0 */
    .print-container, .print-container * {
        visibility: visible;
    }

    .print-container {
        position: absolute;
        left: 0;
        top: 0; /* Menempel ke paling atas */
        width: 100%;
        padding: 5mm 10mm; /* Padding atas kecil saja agar tidak terpotong printer */
        box-sizing: border-box;
    }

    .no-print { display: none !important; }
}

/* =================================================
    DESAIN NOTA
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1;
    width: 100%;
}

table.layout-table {
    width: 100%;
    border-collapse: collapse;
}

table.layout-table td {
    vertical-align: top;
    padding: 1px 0;
}

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis Pemisah (Dashed agar terlihat jelas) */
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }

.header-logo {
    width: 45px;
    height: 45px;
    object-fit: contain;
    float: left;
    margin-right: 8px;
}

.dots-fill {
    border-bottom: 1.5pt dashed #000;
    display: block;
    width: 100%;
    height: 12px;
    margin-bottom: 4px;
}
</style>

{{-- TOMBOL CETAK --}}
<div class="no-print mb-4 p-4 bg-gray-100 border-b">
    <div class="max-w-5xl mx-auto flex justify-between items-center">
        <span class="text-sm text-red-600 font-bold italic">
            *Pastikan "Headers & Footers" tidak dicentang saat print agar tidak turun ke bawah.
        </span>
        <button onclick="window.print()" class="bg-blue-600 text-white px-6 py-2 font-bold rounded shadow-lg">
            🖨️ CETAK NOTA
        </button>
    </div>
</div>

<div class="print-container">
    {{-- Header Header --}}
    <table class="layout-table">
        <tr>
            <td width="65%">
                @if($store['logo'])
                    <img src="{{ asset($store['logo']) }}" class="header-logo">
                @endif
                <div class="text-bold uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
                <div style="font-size: 8.5pt;">
                    {{ $store['address'] }}<br>
                    Telp/WA: {{ $store['phone'] }}
                </div>
            </td>
            <td width="35%" class="text-right">
                <div class="text-bold" style="font-size: 13pt; margin-bottom: 2px;">TANDA TERIMA SERVIS</div>
                <table style="width: 100%; font-size: 8.5pt;">
                    <tr>
                        <td class="text-right">No:</td>
                        <td class="text-bold text-right">{{ $service->service_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Tgl:</td>
                        <td class="text-right">{{ $service->created_at->format('d/m/Y') }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>

    {{-- Data Barang --}}
    <table class="layout-table" style="margin-top: 5px;">
        <tr>
            <td width="55%" style="border-right: 1.5pt dashed #000; padding-right: 10px;">
                <div class="text-bold" style="font-size: 9pt; margin-bottom: 3px;">[ DATA BARANG SERVIS ]</div>
                <table style="width: 100%; font-size: 9.5pt;">
                    <tr><td width="90px">Barang</td><td>: {{ $service->device }}</td></tr>
                    <tr><td>Model/Seri</td><td>: {{ $service->model ?? '-' }}</td></tr>
                    <tr><td>S/N</td><td>: {{ $service->serial_number ?? '-' }}</td></tr>
                    <tr><td>Kelengkapan</td><td>: {{ $service->accessories ?? '-' }}</td></tr>
                    <tr><td>Kerusakan</td><td>: <span style="font-style: italic;">{{ $service->complaint }}</span></td></tr>
                    <tr><td class="text-bold">Uang Muka</td><td class="text-bold">: Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td></tr>
                </table>
            </td>
            <td width="45%" style="padding-left: 10px;">
                <div class="text-bold" style="font-size: 9pt;">Estimasi Biaya & Sparepart:</div>
                <div class="dots-fill"></div>
                <div class="dots-fill"></div>
                <div style="margin-top: 8px;">
                    <span class="text-bold" style="font-size: 9pt;">Keterangan / Catatan:</span>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="line-dashed"></div>

    {{-- QR & S&K --}}
    <table class="layout-table" style="margin-top: 5px;">
        <tr>
            <td width="15%" class="text-center">
                <img src="{{ $progressQrUrl }}" style="width: 60px; height: 60px; border: 1px solid #000;">
                <div style="font-size: 7pt; margin-top: 2px;">Status</div>
            </td>
            <td width="70%" style="padding: 0 10px;">
                <div style="font-size: 7.5pt; border: 1px dashed #000; padding: 4px;">
                    <strong>SYARAT & KETENTUAN:</strong><br>
                    1. Nota wajib dibawa saat pengambilan barang.<br>
                    2. Kerusakan akibat pengecekan/cancel bukan tanggung jawab kami.<br>
                    3. Barang tidak diambil > 1 bulan diluar tanggung jawab kami.
                </div>
            </td>
            <td width="15%" class="text-center">
                <img src="{{ $trackingQrUrl ?? $progressQrUrl }}" style="width: 60px; height: 60px; border: 1px solid #000;">
                <div style="font-size: 7pt; margin-top: 2px;">Tracking</div>
            </td>
        </tr>
    </table>

    {{-- Tanda Tangan --}}
    <table class="layout-table" style="margin-top: 15px;">
        <tr>
            <td width="33%" class="text-center">
                Penerima,
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 60%; margin: 35px auto 0 auto;"></div>
                <div class="text-bold" style="font-size: 9pt;">({{ Auth::user()->name ?? 'Admin' }})</div>
            </td>
            <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 7pt; color: #555;">
                Dicetak: {{ now()->format('d/m/Y H:i') }}
            </td>
            <td width="33%" class="text-center">
                Pemilik Barang,
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 60%; margin: 35px auto 0 auto;"></div>
                <div class="text-bold" style="font-size: 9pt;">({{ $service->customer->name }})</div>
            </td>
        </tr>
    </table>
</div>

</x-app-layout>
