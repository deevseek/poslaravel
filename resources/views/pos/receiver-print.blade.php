<x-app-layout title="Cetak Penerima POS">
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
            line-height: 1.2;
            color: #000;
            margin: 0 auto;
        }

        .receiver-container table,
        .receiver-container td,
        .receiver-container th,
        .receiver-container div,
        .receiver-container span {
            font-weight: bold !important;
        }

        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }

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

        .receiver-container[data-format="thermal58"] { font-size: 8.5pt; }
    </style>

    {{-- TOMBOL CETAK & PEMILIH FORMAT --}}
    <div class="no-print p-4 bg-gray-800 flex flex-wrap justify-between items-center border-b gap-4">
        <div class="flex gap-2">
            <button onclick="setFormat('standard')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">📄 A4 Standard</button>
            <button onclick="setFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 80mm</button>
            <button onclick="setFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 text-white px-4 py-2 rounded text-xs font-bold transition">🧾 Thermal 58mm</button>
        </div>

        <div class="flex items-center gap-4">
            <div class="text-xs text-yellow-400 font-bold italic text-right">
                *Margins: NONE<br>*Headers: OFF
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('pos.receipt', $transaction) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Kembali</a>
                <button type="button" onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Cetak</button>
            </div>
        </div>
    </div>

    <div class="receiver-container" data-format="standard" id="receiverBox">
        {{-- HEADER --}}
        <table>
            <tr>
                <td class="store-identity">
                    @php
                        $logo = $store['logo']
                            ? (Str::startsWith($store['logo'], ['http','https']) ? $store['logo'] : asset($store['logo']))
                            : null;
                    @endphp
                    @if($logo)
                        <img src="{{ $logo }}" class="header-logo">
                    @endif
                    <div style="font-size: 13pt; line-height: 1;">{{ strtoupper($store['name'] ?? 'TOKO') }}</div>
                    <div style="font-size: 9pt; margin-top: 4px;">
                        {{ $store['address'] ?? '-' }}<br>
                        Telp/WA: {{ $store['phone'] ?? '-' }}
                    </div>
                </td>
                <td width="40%" class="text-right standard-only">
                    <div style="font-size: 14pt;">CETAK PENERIMA</div>
                    <div style="font-size: 9pt;">
                        NO: {{ $transaction->invoice_number }}<br>
                        TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}
                    </div>
                </td>
            </tr>
        </table>

        {{-- Info Khusus Thermal --}}
        <div class="thermal-only text-center" style="margin-top:10px; border-top:2pt dashed #000; padding-top:5px;">
            <div style="font-size: 11pt;">CETAK PENERIMA #{{ $transaction->invoice_number }}</div>
            <div>TGL: {{ $transaction->created_at->format('d/m/Y H:i') }}</div>
        </div>

        <div class="line-double"></div>

        {{-- DETAIL PENGIRIM & PENERIMA --}}
        <div class="standard-only">
            <table>
                <tr>
                    <td width="50%">
                        <div style="font-size: 10pt; margin-bottom: 3px;">[ PENGIRIM ]</div>
                        <div>{{ $store['name'] ?? '-' }}</div>
                        <div style="font-size: 9pt;">{{ $store['address'] ?? '-' }}</div>
                        <div style="font-size: 9pt;">Telp: {{ $store['phone'] ?? '-' }}</div>
                    </td>
                    <td width="50%">
                        <div style="font-size: 10pt; margin-bottom: 3px;">[ PENERIMA ]</div>
                        <div>{{ $transaction->customer->name }}</div>
                        <div style="font-size: 9pt;">{{ $transaction->customer->address ?? '-' }}</div>
                        <div style="font-size: 9pt;">Telp: {{ $transaction->customer->phone ?? '-' }}</div>
                    </td>
                </tr>
            </table>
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
                <tr><td>PENERIMA</td><td>:</td><td>{{ $transaction->customer->name }}</td></tr>
                <tr><td>ALAMAT</td><td>:</td><td>{{ $transaction->customer->address ?? '-' }}</td></tr>
                <tr><td>TELP</td><td>:</td><td>{{ $transaction->customer->phone ?? '-' }}</td></tr>
            </table>
            <div class="line-dashed"></div>
            <div class="text-center" style="font-size: 9pt; margin-top: 8px;">
                DICETAK: {{ now()->format('d/m/Y H:i') }}
            </div>
        </div>
    </div>

    <script>
        function setFormat(format) {
            const box = document.getElementById('receiverBox');
            box.setAttribute('data-format', format);
        }
    </script>
</x-app-layout>
