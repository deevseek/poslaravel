<x-app-layout title="Cetak Penerima POS">
    <style>
        /* =================================================
            PRINT RESET (TOTAL CONTROL)
        ================================================== */
        @media print {
            @page { margin: 0; }

            /* Deteksi otomatis ukuran kertas */
            .receiver-container[data-format="standard"] { width: 210mm; }
            .receiver-container[data-format="thermal80"] { width: 80mm; }
            .receiver-container[data-format="thermal58"] { width: 58mm; }

            body { margin: 0 !important; padding: 0 !important; background: #fff; }
            body * { visibility: hidden; }
            
            .receiver-container, .receiver-container * { visibility: visible; }
            
            .receiver-container {
                position: absolute;
                left: 0;
                top: 0 !important;
                width: 100%;
                padding: 5mm;
                box-sizing: border-box;
            }
            
            .no-print { display: none !important; }
            
            /* Reset style kartu saat print */
            .print-card { box-shadow: none !important; border: none !important; }
        }

        /* =================================================
            DESAIN GLOBAL (BOLD & COURIER)
        ================================================== */
        .receiver-container {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.2;
            color: #000;
            margin: 0 auto;
        }

        /* !IMPORTANT: MEMAKSA SEMUA ELEMEN JADI BOLD */
        .receiver-container * {
            font-weight: bold !important;
        }

        /* TABLE UTILS */
        table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.layout-table td { vertical-align: top; padding: 2px 0; word-wrap: break-word; }

        /* GARIS & BORDER */
        .line-double { border-bottom: 4pt double #000; margin: 8px 0; }
        .line-dashed { border-bottom: 2pt dashed #000; margin: 8px 0; }
        .box-border { border: 2pt solid #000; padding: 15px; margin-bottom: 10px; }

        /* SWITCHER LOGIC */
        .format-content { display: none; }
        .receiver-container[data-format="standard"] .standard-view { display: block; }
        .receiver-container[data-format^="thermal"] .thermal-view { display: block; }
        
        /* Font size adjustment for 58mm */
        .receiver-container[data-format="thermal58"] { font-size: 8.5pt; }

        .text-center { text-align: center; }
        .uppercase { text-transform: uppercase; }
    </style>

    {{-- TOMBOL NAVIGATION --}}
    <div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
        <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
            <div class="flex gap-2">
                <button onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">📄 A4 / Label</button>
                <button onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 80mm</button>
                <button onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold">🧾 Thermal 58mm</button>
                <a href="{{ route('pos.receipt', $transaction) }}" class="bg-white text-gray-800 px-4 py-2 rounded text-sm font-bold hover:bg-gray-200">Kembali</a>
            </div>

            <div class="flex items-center gap-4">
                <span class="text-xs italic text-yellow-400 font-bold">*Margins: NONE</span>
                <button type="button" onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK</button>
            </div>
        </div>
    </div>

    <div class="receiver-container" data-format="standard" id="receiverBox">
        
        {{-- =================================================
            VIEW 1: STANDARD (A4 / LABEL BESAR)
        ================================================== --}}
        <div class="format-content standard-view">
            <div class="box-border">
                <table class="layout-table">
                    <tr>
                        {{-- PENGIRIM --}}
                        <td width="50%" style="border-right: 2pt solid #000; padding-right: 15px;">
                            <div style="font-size: 10pt; margin-bottom: 5px;">[ PENGIRIM ]</div>
                            <div class="uppercase" style="font-size: 14pt;">{{ $store['name'] ?? '-' }}</div>
                            <div style="font-size: 11pt;">{{ $store['address'] ?? '-' }}</div>
                            <div style="font-size: 11pt;">Telp: {{ $store['phone'] ?? '-' }}</div>
                        </td>
                        {{-- PENERIMA --}}
                        <td width="50%" style="padding-left: 15px;">
                            <div style="font-size: 10pt; margin-bottom: 5px;">[ PENERIMA ]</div>
                            <div class="uppercase" style="font-size: 16pt;">{{ $transaction->customer->name }}</div>
                            <div style="font-size: 12pt;">{{ $transaction->customer->address ?? '-' }}</div>
                            <div style="font-size: 12pt; margin-top: 5px;">Telp: {{ $transaction->customer->phone ?? '-' }}</div>
                        </td>
                    </tr>
                </table>
            </div>
            
            {{-- Kotak Catatan Opsional --}}
            <div style="border: 2pt dashed #000; padding: 10px;">
                <div style="font-size: 10pt;">CATATAN:</div>
                <div style="height: 40px;"></div>
            </div>
        </div>

        {{-- =================================================
            VIEW 2: THERMAL (80mm & 58mm)
        ================================================== --}}
        <div class="format-content thermal-view">
            <div class="line-double"></div>

            {{-- Tabel PENGIRIM --}}
            <table class="layout-table">
                <colgroup>
                    <col style="width: 30%">
                    <col style="width: 5%">
                    <col style="width: 65%">
                </colgroup>
                <tr><td>PENGIRIM</td><td>:</td><td class="uppercase">{{ $store['name'] ?? '-' }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $store['address'] ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $store['phone'] ?? '-' }}</td></tr>
            </table>

            <div class="line-dashed"></div>

            {{-- Tabel PENERIMA --}}
            <table class="layout-table">
                <colgroup>
                    <col style="width: 30%">
                    <col style="width: 5%">
                    <col style="width: 65%">
                </colgroup>
                <tr><td>PENERIMA</td><td>:</td><td class="uppercase" style="font-size: 11pt;">{{ $transaction->customer->name }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $transaction->customer->address ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $transaction->customer->phone ?? '-' }}</td></tr>
            </table>

            <div class="line-dashed"></div>
            
            <div class="text-center" style="font-size: 9pt; margin-top: 10px;">
                DICETAK: {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

    <script>
        function setFormat(format) {
            document.getElementById('receiverBox').setAttribute('data-format', format);
        }
    </script>
</x-app-layout>
