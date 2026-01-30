<x-app-layout title="Tanda Terima Servis">

<style>
@media print {
    @page { margin: 0; }
    html, body { margin: 0 !important; padding: 0 !important; background: #fff; }
    
    .print-area[data-format="standard"] { width: 210mm; }
    .print-area[data-format="thermal80"] { width: 80mm; }
    .print-area[data-format="thermal58"] { width: 58mm; }

    body * { visibility: hidden; }
    .print-area, .print-area * { visibility: visible; }
    .print-area { position: absolute; top: 0; left: 0; width: 100%; padding: 5mm; }
    .no-print { display: none !important; }
}

.print-area { font-family: 'Courier New', Courier, monospace; font-size: 10pt; font-weight: bold; color: #000; }
.print-area * { font-weight: bold !important; }

table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { vertical-align: top; padding: 2px 0; }

.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }
.text-center { text-align: center; }

/* TABLE KHUSUS DATA AGAR TITIK DUA RATA */
.data-table tr td:nth-child(1) { width: 30%; } /* Label */
.data-table tr td:nth-child(2) { width: 5%; text-align: center; } /* Titik Dua */
.data-table tr td:nth-child(3) { width: 65%; } /* Isi */

/* Logic View */
.view-mode { display: none; }
.print-area[data-format="standard"] .standard-view { display: block; }
.print-area[data-format^="thermal"] .thermal-view { display: block; }

.print-area[data-format="thermal58"] { font-size: 9pt; }
</style>

<div class="no-print p-4 bg-gray-800 text-white flex gap-2">
    <button onclick="setMode('standard')" class="px-4 py-2 bg-gray-600 rounded font-bold">📄 A4</button>
    <button onclick="setMode('thermal80')" class="px-4 py-2 bg-gray-600 rounded font-bold">🧾 80mm</button>
    <button onclick="setMode('thermal58')" class="px-4 py-2 bg-gray-600 rounded font-bold">🧾 58mm</button>
    <button onclick="window.print()" class="px-4 py-2 bg-blue-600 rounded font-bold ml-auto">🖨️ CETAK</button>
</div>

<div class="print-area" data-format="standard" id="printBox">
    
    <div class="view-mode standard-view">
        <table>
            <tr>
                <td width="60%">
                    <div style="font-size: 14pt;">{{ strtoupper($store['name']) }}</div>
                    <div>{{ $store['address'] }}</div>
                </td>
                <td width="40%" class="text-right">
                    <div style="font-size: 14pt;">TANDA TERIMA</div>
                    <div>NO: {{ $service->service_number }}</div>
                    <div>TGL: {{ $service->created_at->format('d/m/Y') }}</div>
                </td>
            </tr>
        </table>
        <div class="line-double"></div>
        
        <table class="data-table">
            <tr><td>PELANGGAN</td><td>:</td><td>{{ strtoupper($service->customer->name) }}</td></tr>
            <tr><td>UNIT/DEVICE</td><td>:</td><td>{{ strtoupper($service->device) }}</td></tr>
            <tr><td>MODEL/SERI</td><td>:</td><td>{{ strtoupper($service->model ?? '-') }}</td></tr>
            <tr><td>KELENGKAPAN</td><td>:</td><td>{{ $service->accessories ?? '-' }}</td></tr>
            <tr><td>KELUHAN</td><td>:</td><td>{{ strtoupper($service->complaint) }}</td></tr>
            <tr><td>UANG MUKA</td><td>:</td><td>Rp {{ number_format($service->deposit, 0, ',', '.') }}</td></tr>
        </table>
        
        <div class="line-dashed"></div>
        <div style="margin-top: 20px;">
            <table style="width: 100%">
                <tr>
                    <td class="text-center" width="50%">
                        Penerima<br><br><br>({{ Auth::user()->name ?? 'Admin' }})
                    </td>
                    <td class="text-center" width="50%">
                        Pelanggan<br><br><br>({{ strtoupper($service->customer->name) }})
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <div class="view-mode thermal-view">
        <div class="text-center">
            <div style="font-size: 12pt;">{{ strtoupper($store['name']) }}</div>
            <div style="font-size: 9pt;">WA: {{ $store['phone'] }}</div>
            <div class="line-dashed"></div>
            <div style="font-size: 11pt;">TANDA TERIMA SERVIS</div>
            <div>#{{ $service->service_number }}</div>
            <div class="line-double"></div>
        </div>

        <table class="data-table">
            <tr><td>TGL</td><td>:</td><td>{{ $service->created_at->format('d/m/y') }}</td></tr>
            <tr><td>CUST</td><td>:</td><td>{{ strtoupper($service->customer->name) }}</td></tr>
            <tr><td>UNIT</td><td>:</td><td>{{ strtoupper($service->device) }}</td></tr>
            <tr><td>MODEL</td><td>:</td><td>{{ strtoupper($service->model ?? '-') }}</td></tr>
            <tr><td>RUSAK</td><td>:</td><td>{{ strtoupper($service->complaint) }}</td></tr>
            <tr><td>DP</td><td>:</td><td>Rp {{ number_format($service->deposit, 0, ',', '.') }}</td></tr>
        </table>

        <div class="line-dashed"></div>
        
        <div class="text-center">
            @if(isset($progressQrUrl))
                <img src="{{ $progressQrUrl }}" style="width: 80px; height: 80px; border: 2pt solid #000; margin: 5px;">
                <div style="font-size: 8pt;">SCAN UNTUK CEK STATUS</div>
            @endif
            <div class="line-dashed"></div>
            <div style="font-size: 8pt;">
                * Harap bawa nota ini saat pengambilan<br>
                * Barang >1 bulan tidak diambil diluar tanggung jawab kami
            </div>
            <div style="margin-top: 10px;">TERIMA KASIH</div>
        </div>
    </div>
</div>

<script>
function setMode(m){ document.getElementById('printBox').setAttribute('data-format', m); }
</script>
</x-app-layout>
