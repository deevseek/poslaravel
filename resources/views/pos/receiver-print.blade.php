<x-app-layout title="Cetak Penerima POS">
    <style>
        @media print {
            @page { margin: 0; }

            .receiver-container[data-format="standard"] { width: 210mm; }
            .receiver-container[data-format="thermal80"] { width: 80mm; }
            .receiver-container[data-format="thermal58"] { width: 58mm; }

            body { margin: 0 !important; padding: 0 !important; background: #fff; }
            body * { visibility: hidden; }
            .receiver-container, .receiver-container * { visibility: visible; }

            .receiver-container {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                padding: 4mm;
                box-sizing: border-box;
            }

            .receiver-container[data-format="thermal80"],
            .receiver-container[data-format="thermal58"] {
                padding: 4mm 3mm;
            }

            .receiver-container[data-format^="thermal"] .header-logo {
                float: none !important;
                display: block !important;
                margin: 0 auto 5px auto !important;
            }

            .receiver-container[data-format^="thermal"] .thermal-header-text {
                text-align: center !important;
                width: 100%;
            }

            .no-print { display: none !important; }
        }

        .receiver-container {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            color: #000;
            line-height: 1.2;
            margin: 0 auto;
            font-weight: bold;
        }

        .receiver-container * {
            font-weight: bold !important;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        .header-logo {
            width: 70px;
            height: 70px;
            object-fit: contain;
            float: left;
            margin-right: 12px;
        }

        .format-content { display: none; }
        .receiver-container[data-format="standard"] .standard-view { display: block; }
        .receiver-container[data-format="thermal80"] .thermal-view { display: block; font-size: 9.5pt; }
        .receiver-container[data-format="thermal58"] .thermal-view { display: block; font-size: 8.5pt; }

        table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        table.layout-table td { vertical-align: top; padding: 2px 0; }

        .text-center { text-align: center; }
        .line-dashed { border-bottom: 2pt dashed #000; margin: 6px 0; }
        .line-double { border-bottom: 2pt double #000; margin: 10px 0; }

        .party-box {
            border: 1px solid #000;
            padding: 3mm;
            min-height: 30mm;
        }

        .party-title {
            font-size: 10pt;
            margin-bottom: 2mm;
        }

        .party-line {
            font-size: 9pt;
            margin-bottom: 1mm;
            white-space: pre-line;
        }
    </style>

    <div class="no-print p-4 bg-gray-800 text-white shadow-xl">
        <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
            <div class="flex gap-2">
                <button id="format-standard" onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">📄 A4 Standard</button>
                <button id="format-thermal80" onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 80mm</button>
                <button id="format-thermal58" onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 58mm</button>
            </div>

            <div class="flex items-center gap-4">
                <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
                <a href="{{ route('pos.receipt', $transaction) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-100">Kembali</a>
                <button type="button" onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-6 py-2 text-sm font-bold rounded shadow-lg transition-all">Cetak</button>
            </div>
        </div>
    </div>

    <div class="receiver-container" data-format="standard" id="receiverBox">
        @php
            $logo = $store['logo']
                ? (Str::startsWith($store['logo'], ['http', 'https']) ? $store['logo'] : asset($store['logo']))
                : null;
        @endphp

        <div class="format-content standard-view">
            <table class="layout-table">
                <tr>
                    <td width="65%">
                        <div style="display:flex; align-items:flex-start;">
                            @if($logo)
                                <img src="{{ $logo }}" class="header-logo" alt="Logo toko">
                            @endif
                            <div>
                                <div style="font-size:15pt; margin-bottom:2px;">{{ strtoupper($store['name'] ?? '-') }}</div>
                                <div style="font-size:9pt;">{{ $store['address'] ?? '-' }}</div>
                                <div style="font-size:9pt;">Telp/WA: {{ $store['phone'] ?? '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td width="35%" style="text-align:right;">
                        <div style="font-size:12pt;">PENERIMA POS</div>
                        <div style="font-size:9pt;">No: {{ $transaction->invoice_number }}</div>
                        <div style="font-size:9pt;">Tgl: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
                    </td>
                </tr>
            </table>

            <div class="line-double"></div>

            <table class="layout-table">
                <tr>
                    <td width="50%" style="padding-right:5px;">
                        <div class="party-box">
                            <div class="party-title">[ PENGIRIM ]</div>
                            <div class="party-line">{{ $store['name'] ?? '-' }}</div>
                            <div class="party-line">{{ $store['address'] ?? '-' }}</div>
                            <div class="party-line">Telp: {{ $store['phone'] ?? '-' }}</div>
                        </div>
                    </td>
                    <td width="50%" style="padding-left:5px;">
                        <div class="party-box">
                            <div class="party-title">[ PENERIMA ]</div>
                            <div class="party-line">{{ $transaction->customer->name }}</div>
                            <div class="party-line">{{ $transaction->customer->address ?? '-' }}</div>
                            <div class="party-line">Telp: {{ $transaction->customer->phone ?? '-' }}</div>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="line-dashed"></div>
            <div class="text-center" style="font-size:9pt;">DICETAK: {{ now()->format('d/m/Y H:i') }}</div>
        </div>

        <div class="format-content thermal-view">
            <div class="text-center thermal-header-text">
                @if($logo)
                    <img src="{{ $logo }}" class="header-logo" style="width:50px; height:50px;" alt="Logo toko">
                @endif
                <div style="font-size:12pt;">{{ strtoupper($store['name'] ?? '-') }}</div>
                <div style="font-size:9pt;">{{ $store['address'] ?? '-' }}<br>WA: {{ $store['phone'] ?? '-' }}</div>
                <div class="line-dashed"></div>
                <div style="font-size:11pt;">PENERIMA POS</div>
                <div style="font-size:9pt;">#{{ $transaction->invoice_number }}</div>
                <div class="line-double"></div>
            </div>

            <table class="layout-table">
                <tr><td width="30%">TGL</td><td width="5%">:</td><td>{{ $transaction->created_at->format('d/m/Y H:i') }}</td></tr>
                <tr><td>PENGIRIM</td><td>:</td><td>{{ $store['name'] ?? '-' }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $store['address'] ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $store['phone'] ?? '-' }}</td></tr>
            </table>

            <div class="line-dashed"></div>

            <table class="layout-table">
                <tr><td width="30%">PENERIMA</td><td width="5%">:</td><td>{{ $transaction->customer->name }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $transaction->customer->address ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $transaction->customer->phone ?? '-' }}</td></tr>
            </table>

            <div class="line-dashed"></div>
            <div class="text-center" style="font-size:9pt;">DICETAK: {{ now()->format('d/m/Y H:i') }}</div>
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
