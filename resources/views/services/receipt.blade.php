<x-app-layout :title="'Tanda Terima Servis'">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page { margin: 0; }
    
    /* Deteksi otomatis ukuran kertas berdasarkan data-format */
    .print-container[data-format="standard"] { width: 210mm; }
    .print-container[data-format="thermal80"] { width: 80mm; }
    .print-container[data-format="thermal58"] { width: 58mm; }

    body { margin: 0 !important; padding: 0 !important; background: #fff; }
    body * { visibility: hidden; }
    
    .print-container, .print-container * { visibility: visible; }

    .print-container {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 5mm 5mm; /* Padding disesuaikan */
        box-sizing: border-box;
    }
    .no-print { display: none !important; }
}

/* =================================================
    DESAIN NOTA (GLOBAL)
================================================== */
.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1;
    margin: 0 auto;
}

/* SWITCHER LOGIC */
.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 72mm; font-size: 9pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 50mm; font-size: 8pt; }

table.layout-table { width: 100%; border-collapse: collapse; }
.text-bold { font-weight: bold; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.line-dashed { border-bottom: 1.5pt dashed #000; margin: 4px 0; }
.line-double { border-bottom: 3px double #000; margin: 4px 0; }

.header-logo { width: 45px; height: 45px; object-fit: contain; float: left; margin-right: 8px; }
.dots-fill { border-bottom: 1pt dashed #000; display: block; width: 100%; height: 12px; margin-bottom: 4px; }
</style>

{{-- TOMBOL CETAK & PEMILIH UKURAN --}}
<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">📄 A4 / Kertas Biasa</button>
            <button onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 80mm</button>
            <button onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 58mm</button>
        </div>
        
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK NOTA</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
    
    {{-- =================================================
        VIEW 1: STANDARD (A4) - TIDAK DIUBAH
    ================================================== --}}
    <div class="format-content standard-view">
        <table class="layout-table">
            <tr>
                <td width="65%">
                    @if($store['logo'])
                        <img src="{{ asset($store['logo']) }}" class="header-logo">
                    @endif
                    <div class="text-bold uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
                    <div style="font-size: 8.5pt;">{{ $store['address'] }}<br>Telp/WA: {{ $store['phone'] }}</div>
                </td>
                <td width="35%" class="text-right">
                    <div class="text-bold" style="font-size: 13pt; margin-bottom: 2px;">TANDA TERIMA SERVIS</div>
                    <table style="width: 100%; font-size: 8.5pt;">
                        <tr><td class="text-right">No:</td><td class="text-bold text-right">{{ $service->service_number }}</td></tr>
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $service->created_at->format('d/m/Y') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
        <div class="line-double"></div>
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
                    <div class="dots-fill"></div><div class="dots-fill"></div>
                    <div style="margin-top: 8px;">
                        <span class="text-bold" style="font-size: 9pt;">Keterangan / Catatan:</span>
                        <div class="dots-fill"></div><div class="dots-fill"></div>
                    </div>
                </td>
            </tr>
        </table>
        <div class="line-dashed"></div>
        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="15%" class="text-center">
                    <img src="{{ $progressQrUrl }}" style="width: 60px; height: 60px; border: 1px solid #000;">
                    <div style="font-size: 7pt;">Status</div>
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
                    <div style="font-size: 7pt;">Tracking</div>
                </td>
            </tr>
        </table>
        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="33%" class="text-center">Penerima,<br><br><br><div class="text-bold">({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 7pt;">Dicetak: {{ now()->format('d/m/Y H:i') }}</td>
                <td width="33%" class="text-center">Pemilik Barang,<br><br><br><div class="text-bold">({{ $service->customer->name }})</div></td>
            </tr>
        </table>
    </div>

    {{-- =================================================
        VIEW 2: THERMAL (80mm & 58mm)
    ================================================== --}}
    <div class="format-content thermal-view">
        <div class="text-center">
            <div class="text-bold uppercase">{{ $store['name'] }}</div>
            <div style="font-size: 8pt;">{{ $store['address'] }}</div>
            <div style="font-size: 8pt;">WA: {{ $store['phone'] }}</div>
            <div class="line-dashed"></div>
            <div class="text-bold">TANDA TERIMA SERVIS</div>
            <div>#{{ $service->service_number }}</div>
            <div class="line-dashed"></div>
        </div>
        
        <table class="layout-table">
            <tr><td>Tgl</td><td>: {{ $service->created_at->format('d/m/Y H:i') }}</td></tr>
            <tr><td>Pelanggan</td><td>: {{ $service->customer->name }}</td></tr>
            <tr><td>Barang</td><td>: {{ $service->device }}</td></tr>
            <tr><td>Model</td><td>: {{ $service->model ?? '-' }}</td></tr>
            <tr><td>Kerusakan</td><td>: {{ $service->complaint }}</td></tr>
            <tr><td>U. Muka</td><td class="text-bold">: Rp {{ number_format($service->deposit ?? 0,0,',','.') }}</td></tr>
        </table>

        <div class="line-dashed"></div>
        <div class="text-center">
            <img src="{{ $progressQrUrl }}" style="width: 80px; height: 80px; margin: 5px 0;">
            <div style="font-size: 7pt;">Scan untuk cek status servis</div>
            <div class="line-dashed"></div>
            <div style="font-size: 7pt;">Simpan nota ini untuk pengambilan barang</div>
            <div style="margin-top: 10px;">Terima Kasih</div>
        </div>
    </div>
</div>

<script>
function switchFormat(format) {
    document.getElementById('printable-area').setAttribute('data-format', format);
}
</script>

</x-app-layout>
