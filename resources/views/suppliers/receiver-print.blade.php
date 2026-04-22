<x-app-layout title="Cetak Supplier">
    <style>
        /* =================================================
            PRINT SETUP - SAMA DENGAN INVOICE
        ================================================== */
        @media print {
            @page { margin: 0; }

            .receiver-container[data-format="standard"] { width: 210mm; }
            .receiver-container[data-format="thermal80"] { width: 80mm; }
            .receiver-container[data-format="thermal58"] { width: 58mm; }

            body { margin: 0; padding: 0; }
            body * { visibility: hidden; }
            .receiver-container, .receiver-container * { visibility: visible; }
            .receiver-container {
                position: absolute;
                left: 0;
                top: 0 !important;
                width: 100%;
                padding: 5mm 10mm;
                box-sizing: border-box;
            }

            .receiver-container[data-format="thermal80"],
            .receiver-container[data-format="thermal58"] {
                padding: 5mm 4mm !important;
            }

            .no-print { display: none !important; }
        }

        /* =================================================
            DESAIN NOTA - GLOBAL BOLD
        ================================================== */
        .receiver-container {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.35;
            color: #000;
            margin: 0 auto;
        }

        .receiver-container table {
            table-layout: fixed;
        }

        table { width: 100%; border-collapse: collapse; }
        td {
            vertical-align: top;
            padding: 2px 0;
            word-break: break-word;
        }

        .receiver-container table,
        .receiver-container td,
        .receiver-container th,
        .receiver-container div,
        .receiver-container span {
            font-weight: bold !important;
        }

        .standard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10mm;
        }

        .party-box {
            border: 1px solid #000;
            padding: 3mm;
            min-height: 26mm;
        }

        .party-title {
            font-size: 10pt;
            font-weight: 700;
            margin-bottom: 2mm;
        }

        .party-line {
            font-size: 9pt;
            margin-bottom: 1mm;
            white-space: pre-line;
            word-break: break-word;
        }

        .header-logo {
            width: 60px;
            height: auto;
            max-height: 60px;
            float: left;
            margin-right: 12px;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .line-double { border-bottom: 4px double #000; margin: 5px 0; }
        .line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }

        /* =================================================
            LOGIKA KHUSUS THERMAL (CENTERING)
        ================================================== */
        .thermal-only { display: none; }
        .standard-only { display: block; }

        .receiver-container[data-format^="thermal"] .store-identity {
            text-align: center !important;
            width: 100% !important;
        }

        .receiver-container[data-format^="thermal"] .header-logo {
            float: none !important;
            margin: 0 auto 5px auto !important;
            display: block !important;
        }

        .receiver-container[data-format^="thermal"] .standard-only { display: none; }
        .receiver-container[data-format^="thermal"] .thermal-only { display: block; }
        .receiver-container[data-format^="thermal"] .line-dashed { margin: 4px 0; }

        .receiver-container[data-format="thermal58"] { font-size: 8.5pt; }
    </style>

    {{-- TOMBOL CETAK & PEMILIH FORMAT --}}
    <div class="no-print p-4 bg-gray-800 flex flex-wrap justify-between items-center border-b gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">📄 A4 Standard</button>
            <button id="format-thermal80" onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 80mm</button>
            <button id="format-thermal58" onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 58mm</button>
        </div>

        <div class="flex items-center gap-4">
            <div class="text-xs text-yellow-400 font-bold italic text-right">
                *Margins: NONE<br>*Headers: OFF
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('suppliers.show', $supplier) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Kembali</a>
                <button type="button" onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Cetak</button>
            </div>
        </div>
    </div>

    <div class="receiver-container" data-format="standard" id="receiverBox">
        <div class="line-double"></div>

        {{-- DETAIL PENGIRIM & PENERIMA --}}
        <div class="standard-only">
            <div class="standard-grid">
                <div class="party-box">
                    <div class="party-title">[ PENGIRIM ]</div>
                    <div class="party-line">{{ $store['name'] ?? '-' }}</div>
                    <div class="party-line">{{ $store['address'] ?? '-' }}</div>
                    <div class="party-line">Telp: {{ $store['phone'] ?? '-' }}</div>
                </div>
                <div class="party-box">
                    <div class="party-title">[ PENERIMA ]</div>
                    <div class="party-line">{{ $supplier->name }}</div>
                    <div class="party-line">{{ $supplier->address ?? '-' }}</div>
                    <div class="party-line">Telp: {{ $supplier->phone ?? '-' }}</div>
                </div>
            </div>
            <div class="line-dashed"></div>
            <div class="text-center" style="font-size: 9pt; margin-top: 8px;">
                DICETAK: {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>

        <div class="thermal-only">
            <table>
                <colgroup>
                    <col style="width: 30%">
                    <col style="width: 5%">
                    <col style="width: 65%">
                </colgroup>
                <tr><td>PENGIRIM</td><td>:</td><td>{{ $store['name'] ?? '-' }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $store['address'] ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $store['phone'] ?? '-' }}</td></tr>
            </table>
            <div class="line-dashed"></div>
            <table>
                <colgroup>
                    <col style="width: 30%">
                    <col style="width: 5%">
                    <col style="width: 65%">
                </colgroup>
                <tr><td>PENERIMA</td><td>:</td><td>{{ $supplier->name }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $supplier->address ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $supplier->phone ?? '-' }}</td></tr>
            </table>
            <div class="line-dashed"></div>
            <div class="text-center" style="font-size: 9pt; margin-top: 8px;">
                DICETAK: {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

    <script>
        const ALLOWED_FORMATS = ['standard', 'thermal80', 'thermal58'];

        function updateActiveFormatButton(format) {
            ALLOWED_FORMATS.forEach((item) => {
                const button = document.getElementById(`format-${item}`);
                if (!button) return;

                const isActive = item === format;
                button.classList.toggle('bg-blue-600', isActive);
                button.classList.toggle('hover:bg-blue-500', isActive);
                button.classList.toggle('bg-gray-600', !isActive);
                button.classList.toggle('hover:bg-gray-500', !isActive);
            });
        }

        function setFormat(format) {
            const selectedFormat = ALLOWED_FORMATS.includes(format) ? format : 'standard';
            const box = document.getElementById('receiverBox');
            box?.setAttribute('data-format', selectedFormat);
            updateActiveFormatButton(selectedFormat);
        }

        document.addEventListener('DOMContentLoaded', () => {
            setFormat('standard');
        });
    </script>
</x-app-layout>
