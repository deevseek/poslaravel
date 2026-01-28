<x-app-layout :title="'Tanda Terima Servis'">

<style>
/* =================================================
   RESET & PRINT SETUP (WAJIB)
================================================== */
@media print {
    @page {
        size: A4; 
        margin: 4mm; /* Margin kertas sangat tipis agar mepet */
    }
    
    body {
        margin: 0;
        padding: 0;
        background: #fff;
    }

    /* Sembunyikan elemen layout bawaan (sidebar/navbar) */
    body * { visibility: hidden; }
    
    /* Hanya tampilkan area print */
    .print-container, .print-container * {
        visibility: visible;
    }

    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }

    .no-print { display: none !important; }
}

/* =================================================
   DESAIN NOTA (Dot Matrix Style)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace; /* Font struk */
    font-size: 10pt; /* Ukuran standar */
    color: #000;
    line-height: 1.2;
    width: 100%;
    border-bottom: 2px dashed #000; /* Garis potong bawah kertas */
    padding-bottom: 20px;
    position: relative;
}

/* Tabel Utama untuk Layout yang Kokoh */
table.layout-table {
    width: 100%;
    border-collapse: collapse;
}
table.layout-table td {
    vertical-align: top;
    padding: 2px 0;
}

/* Utilities */
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.uppercase { text-transform: uppercase; }

/* Garis-garis Pemisah */
.line-dashed { border-bottom: 2px dashed #000; margin: 5px 0; }
.line-double { border-bottom: 3px double #000; margin: 5px 0; }

/* Logo */
.header-logo {
    width: 50px; /* Ukuran logo */
    height: 50px;
    object-fit: contain;
    float: left;
    margin-right: 10px;
}

/* Inputan Manual (Titik-titik) */
.dots-fill {
    border-bottom: 1px dotted #000;
    display: inline-block;
    width: 100%;
    height: 14px;
}

/* Watermark */
.watermark {
    position: absolute;
    top: 30%;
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
// Logika Logo
$logoUrl = $store['logo']
    ? (\Illuminate\Support\Str::startsWith($store['logo'], ['http://','https://'])
        ? $store['logo']
        : asset($store['logo']))
    : null;
@endphp

{{-- TOMBOL (Hanya di layar) --}}
<div class="no-print mb-4 flex gap-2">
    <button onclick="window.print()" class="bg-black text-white px-5 py-2 font-bold shadow-lg">
        🖨️ CETAK SEKARANG
    </button>
</div>

<div class="print-container">
    <div class="watermark">{{ strtoupper($store['name']) }}</div>

    <div style="margin-bottom: 10px;">
        <div class="text-center text-bold" style="font-size: 14pt; margin-bottom: 10px;">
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
                <td width="40%" class="text-right">
                    <table style="width: 100%; font-size: 9pt;">
                        <tr>
                            <td width="50%" class="text-right">No. Servis</td>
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
    </div>

    <div class="line-double"></div>
    <div class="text-bold" style="margin: 4px 0;">DATA BARANG SERVIS</div>
    <div class="line-dashed"></div>

    <table class="layout-table">
        <tr>
            <td width="55%" style="border-right: 2px dashed #000; padding-right: 10px;">
                <table style="width: 100%;">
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
                        <td>Uang Muka</td><td>:</td>
                        <td>Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td>
                    </tr>
                </table>
            </td>

            <td width="45%" style="padding-left: 10px;">
                <div>
                    <span class="text-bold">Estimasi Biaya (Sparepart + Jasa)</span>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                </div>
                <div style="margin-top: 8px;">
                    <span class="text-bold">Keterangan / Catatan</span>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                    <div class="dots-fill"></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="line-dashed" style="margin-top: 10px;"></div>

    <table class="layout-table" style="margin-top: 10px;">
        <tr>
            <td width="20%" class="text-center">
                <img src="{{ $progressQrUrl }}" style="width: 75px; height: 75px; border: 1px solid #000; padding: 2px;">
                <div style="font-size: 8pt; margin-top: 2px;">Cek Status</div>
            </td>
            
            <td width="60%" style="padding: 0 15px;">
                <div style="font-size: 8pt; border: 1px dashed #666; padding: 5px;">
                    <strong>SYARAT & KETENTUAN:</strong><br>
                    1. Nota ini wajib dibawa saat pengambilan barang.<br>
                    2. Kerusakan baru akibat pengecekan/cancel bukan tanggung jawab kami.<br>
                    3. Barang tidak diambil > 1 bulan diluar tanggung jawab toko.
                </div>
            </td>

            <td width="20%" class="text-center">
                <img src="{{ $trackingQrUrl ?? $progressQrUrl }}" style="width: 75px; height: 75px; border: 1px solid #000; padding: 2px;">
                <div style="font-size: 8pt; margin-top: 2px;">Tracking</div>
            </td>
        </tr>
    </table>

    <table class="layout-table" style="margin-top: 25px;">
        <tr>
            <td width="33%" class="text-center">
                Penerima
                <div style="margin-top: 40px; border-bottom: 1px solid #000; width: 80%; margin-left: auto; margin-right: auto;"></div>
                <div class="text-bold">({{ Auth::user()->name ?? 'Admin' }})</div>
            </td>
            <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 8pt; color: #555;">
                Dicetak: {{ now()->format('d/m/Y H:i') }}
            </td>
            <td width="33%" class="text-center">
                Pemilik Barang
                <div style="margin-top: 40px; border-bottom: 1px solid #000; width: 80%; margin-left: auto; margin-right: auto;"></div>
                <div class="text-bold">({{ $service->customer->name }})</div>
            </td>
        </tr>
    </table>

</div>

</x-app-layout>
