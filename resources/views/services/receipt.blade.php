<x-app-layout :title="'Tanda Terima Servis'">

<style>
/* =================================================
    RESET & PRINT SETUP (WAJIB)
================================================== */
@media print {
    @page {
        size: A4; 
        margin: 0; /* Nol kan margin browser agar kontrol penuh di CSS */
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    /* Sembunyikan elemen layout bawaan */
    body * { visibility: hidden; }
    
    /* Hanya tampilkan area print dan paksa di posisi paling atas */
    .print-container, .print-container * {
        visibility: visible;
    }

    .print-container {
        position: absolute;
        left: 0;
        top: 0 !important; /* Paksa ke paling atas */
        width: 100%;
        padding: 5mm; /* Padding internal sebagai ganti margin kertas */
    }

    .no-print { display: none !important; }
}

/* =================================================
    DESAIN NOTA (Dot Matrix Style)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1; /* Dipersempit agar lebih rapat */
    width: 100%;
    position: relative;
}

table.layout-table {
    width: 100%;
    border-collapse: collapse;
}

table.layout-table td {
    vertical-align: top;
    padding: 1px 0; /* Rapatkan padding antar baris */
}

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis-garis Pemisah - Dipertebal agar tidak hilang saat print */
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }

/* Logo */
.header-logo {
    width: 45px;
    height: 45px;
    object-fit: contain;
    float: left;
    margin-right: 8px;
}

/* Perbaikan Titik-titik agar terlihat saat diprint */
.dots-fill {
    border-bottom: 1.5pt dashed #000; /* Gunakan dashed agar lebih tebal dari dotted */
    display: block;
    width: 100%;
    height: 12px;
    margin-bottom: 4px;
}

/* Watermark */
.watermark {
    position: absolute;
    top: 25%;
    left: 50%;
    transform: translate(-50%, -50%) rotate(-15deg);
    font-size: 60pt;
    font-weight: 900;
    color: rgba(0, 0, 0, 0.05);
    z-index: -1;
    pointer-events: none;
    white-space: nowrap;
}
</style>

@php
$logoUrl = $store['logo']
    ? (\Illuminate\Support\Str::startsWith($store['logo'], ['http://','https://'])
        ? $store['logo']
        : asset($store['logo']))
    : null;
@endphp

{{-- TOMBOL (Hanya di layar) --}}
<div class="no-print mb-4 flex gap-2 p-4">
    <button onclick="window.print()" class="bg-black text-white px-5 py-2 font-bold shadow-lg">
        🖨️ CETAK SEKARANG
    </button>
</div>

<div class="print-container">
    <div class="watermark">{{ strtoupper($store['name']) }}</div>

    <div class="text-center text-bold" style="font-size: 14pt; margin-bottom: 5px;">
        TANDA TERIMA SERVIS
    </div>

    <table class="layout-table">
        <tr>
            <td width="60%">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" class="header-logo">
                @endif
                <div class="text-bold uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
                <div style="font-size: 9pt;">
                    {{ $store['address'] }}<br>
                    Telp/WA: {{ $store['phone'] }}
                </div>
            </td>
            <td width="40%">
                <table style="width: 100%; font-size: 9pt;">
                    <tr>
                        <td width="45%" class="text-right">No. Servis</td>
                        <td width="5%">:</td>
                        <td class="text-bold text-right">{{ $service->service_number }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Tanggal</td>
                        <td>:</td>
                        <td class="text-right">{{ $service->created_at->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="text-right">Teknisi</td>
                        <td>:</td>
                        <td class="text-right">{{ Auth::user()->name ?? '-' }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="line-double"></div>
    <div class="text-bold" style="margin: 2px 0; font-size: 9pt;">DATA BARANG SERVIS</div>
    <div class="line-dashed"></div>

    <table class="layout-table">
        <tr>
            <td width="55%" style="border-right: 1.5pt dashed #000; padding-right: 10px;">
                <table style="width: 100%; font-size: 10pt;">
                    <tr>
                        <td width="90px">Nama Barang</td><td width="10px">:</td>
                        <td class="text-bold">{{ $service->device }}</td>
                    </tr>
                    <tr>
                        <td>Model/Seri</td><td>:</td>
                        <td>{{ $service->model ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>No. Serial</td><td>:</td>
                        <td>{{ $service->serial_number ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Kelengkapan</td><td>:</td>
                        <td>{{ $service->accessories ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Kerusakan</td><td>:</td>
                        <td style="font-style: italic;">{{ $service->complaint }}</td>
                    </tr>
                    <tr>
                        <td class="text-bold">Uang Muka</td><td>:</td>
                        <td class="text-bold">Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td>
                    </tr>
                </table>
            </td>

            <td width="45%" style="padding-left: 10px;">
                <div>
                    <span class="text-bold" style="font-size: 9pt;">Estimasi Biaya (Sparepart + Jasa)</span>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                </div>
                <div style="margin-top: 5px;">
                    <span class="text-bold" style="font-size: 9pt;">Keterangan / Catatan</span>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="line-dashed" style="margin-top: 5px;"></div>

    <table class="layout-table" style="margin-top: 5px;">
        <tr>
            <td width="20%" class="text-center">
                <img src="{{ $progressQrUrl }}" style="width: 65px; height: 65px; border: 1px solid #000; padding: 1px;">
                <div style="font-size: 7pt; margin-top: 2px;">Cek Status</div>
            </td>
            
            <td width="60%" style="padding: 0 10px;">
                <div style="font-size: 7.5pt; border: 1px dashed #000; padding: 4px; line-height: 1.2;">
                    <strong>SYARAT & KETENTUAN:</strong><br>
                    1. Nota ini wajib dibawa saat pengambilan barang.<br>
                    2. Kerusakan akibat pengecekan bukan tanggung jawab kami.<br>
                    3. Barang tidak diambil > 1 bulan diluar tanggung jawab kami.
                </div>
            </td>

            <td width="20%" class="text-center">
                <img src="{{ $trackingQrUrl ?? $progressQrUrl }}" style="width: 65px; height: 65px; border: 1px solid #000; padding: 1px;">
                <div style="font-size: 7pt; margin-top: 2px;">Tracking</div>
            </td>
        </tr>
    </table>

    <table class="layout-table" style="margin-top: 15px;">
        <tr>
            <td width="33%" class="text-center">
                Penerima
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                <div class="text-bold" style="font-size: 9pt;">({{ Auth::user()->name ?? 'Admin' }})</div>
            </td>
            <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 7pt; color: #555;">
                Dicetak: {{ now()->format('d/m/Y H:i') }}
            </td>
            <td width="33%" class="text-center">
                Pemilik Barang
                <div style="margin-top: 35px; border-bottom: 1px solid #000; width: 70%; margin-left: auto; margin-right: auto;"></div>
                <div class="text-bold" style="font-size: 9pt;">({{ $service->customer->name }})</div>
            </td>
        </tr>
    </table>
</div>

</x-app-layout>
