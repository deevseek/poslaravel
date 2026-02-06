<x-app-layout title="Cetak Alamat Customer">
    <style>
        @media print {
            @page { margin: 0; }

            .print-container[data-format="standard"] { width: 210mm; }
            .print-container[data-format="thermal80"] { width: 80mm; }
            .print-container[data-format="thermal58"] { width: 58mm; }

            body { margin: 0; padding: 0; }
            body * { visibility: hidden; }
            .print-container, .print-container * { visibility: visible; }
            .print-container {
                position: absolute;
                left: 0;
                top: 0 !important;
                width: 100%;
                padding: 5mm 10mm;
                box-sizing: border-box;
            }

            .print-container[data-format="thermal80"],
            .print-container[data-format="thermal58"] {
                padding: 5mm 4mm !important;
            }

            .print-actions {
                display: none !important;
            }

            .print-card {
                box-shadow: none !important;
                border: none !important;
            }
        }

        .print-container {
            font-family: 'Courier New', Courier, monospace;
            font-size: 10pt;
            font-weight: bold;
            line-height: 1.2;
            color: #000;
            margin: 0 auto;
        }

        .print-container table,
        .print-container td,
        .print-container th,
        .print-container div,
        .print-container span {
            font-weight: bold !important;
        }

        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 2px 0; }

        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .line-double { border-bottom: 4px double #000; margin: 5px 0; }
        .line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }

        .thermal-only { display: none; }
        .print-container[data-format^="thermal"] .standard-only { display: none; }
        .print-container[data-format^="thermal"] .thermal-only { display: block; }

        .print-container[data-format="thermal58"] { font-size: 8.5pt; }
    </style>

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4 print-actions">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900">Cetak Alamat Customer</h1>
                <p class="text-gray-600">Gunakan untuk label pengiriman.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="setFormat('standard')" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">📄 A4</button>
                <button type="button" onclick="setFormat('thermal80')" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">🧾 Thermal 80mm</button>
                <button type="button" onclick="setFormat('thermal58')" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">🧾 Thermal 58mm</button>
                <a href="{{ route('customers.show', $customer) }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50">Kembali</a>
                <button type="button" onclick="window.print()" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700">Cetak</button>
            </div>
        </div>

        <div class="print-container" data-format="standard" id="customerPrintBox">
            <div class="print-card rounded-lg border border-gray-200 bg-white p-6 shadow-sm standard-only">
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="space-y-3">
                        <p class="text-xs uppercase text-gray-500">Pengirim</p>
                        <p class="text-lg font-semibold text-gray-900">{{ $store['name'] }}</p>
                        <p class="text-sm text-gray-700 whitespace-pre-line">{{ $store['address'] ?? '-' }}</p>
                        <p class="text-sm text-gray-700">Telp: {{ $store['phone'] ?? '-' }}</p>
                    </div>
                    <div class="space-y-3">
                        <p class="text-xs uppercase text-gray-500">Penerima</p>
                        <p class="text-lg font-semibold text-gray-900">{{ $customer->name }}</p>
                        <p class="text-sm text-gray-700 whitespace-pre-line">{{ $customer->address ?? '-' }}</p>
                        <p class="text-sm text-gray-700">Telp: {{ $customer->phone ?? '-' }}</p>
                    </div>
                </div>
            </div>

            <div class="thermal-only">
                <div class="text-center" style="font-size: 11pt;">CETAK ALAMAT CUSTOMER</div>
                <div class="text-center" style="font-size: 9pt;">{{ now()->format('d/m/Y H:i') }}</div>
                <div class="line-double"></div>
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
                    <tr><td>PENERIMA</td><td>:</td><td>{{ $customer->name }}</td></tr>
                    <tr><td>ALAMAT</td><td>:</td><td>{{ $customer->address ?? '-' }}</td></tr>
                    <tr><td>TELP</td><td>:</td><td>{{ $customer->phone ?? '-' }}</td></tr>
                </table>
                <div class="line-dashed"></div>
                <div class="text-center" style="font-size: 9pt; margin-top: 8px;">
                    DICETAK: {{ now()->format('d/m/Y H:i') }}
                </div>
            </div>
        </div>
    </div>

    <script>
        function setFormat(format) {
            const box = document.getElementById('customerPrintBox');
            box.setAttribute('data-format', format);
        }
    </script>
</x-app-layout>
