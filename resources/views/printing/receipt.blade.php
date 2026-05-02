<x-app-layout title="Tanda Terima Pesanan Percetakan">

<style>
@media print {
    @page { margin: 0; }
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
        padding: 4mm;
        box-sizing: border-box;
    }
    .no-print { display: none !important; }

    .print-container[data-format="thermal80"] .header-logo,
    .print-container[data-format="thermal58"] .header-logo {
        float: none !important;
        display: block !important;
        margin: 0 auto 5px auto !important;
        text-align: center;
    }
}

.print-container {
    font-family: 'Courier New', Courier, monospace;
    font-size: 10pt;
    color: #000;
    line-height: 1.1;
    margin: 0 auto;
    font-weight: bold;
}
.print-container * { font-weight: bold !important; }
.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 9.5pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 8.5pt; }

table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.layout-table td { vertical-align: top; padding: 2px 0; word-wrap: break-word; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }
.header-logo { width: 75px; height: 75px; object-fit: contain; float: left; margin-right: 12px; }
</style>

@php
    $orderDate = $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date) : $order->created_at;
    $deadline = $order->deadline ? \Illuminate\Support\Carbon::parse($order->deadline) : null;
    $items = $order->items;
    $mainItem = $items->first();
    $totalQty = (float) $items->sum('qty');
    $formattedTotalQty = rtrim(rtrim(number_format($totalQty, 2, '.', ''), '0'), '.');
    $formatQty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    
    $itemSpecs = function ($item) {
        if (!$item) return null;
        $dimension = null;
        if ((float) data_get($item, 'dimension_p', 0) > 0 && (float) data_get($item, 'dimension_l', 0) > 0) {
            $p = rtrim(rtrim(number_format((float) $item->dimension_p, 2, '.', ''), '0'), '.');
            $l = rtrim(rtrim(number_format((float) $item->dimension_l, 2, '.', ''), '0'), '.');
            $dimension = $p . ' x ' . $l . ' m';
        }
        return trim(implode(' / ', array_filter([
            data_get($item, 'category.name'),
            data_get($item, 'material.name'),
            data_get($item, 'ukuran_text'),
            $dimension,
            data_get($item, 'size.name'),
            data_get($item, 'finishing.name'),
        ], fn ($value) => filled($value))));
    };

    $mainItemUkuran = strtoupper($itemSpecs($mainItem) ?: '-');
@endphp

{{-- Toolbar Kontrol (Tidak Ikut Dicetak) --}}
<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">📄 Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 58mm</button>
        </div>

        <div class="flex items-center gap-4">
            <a href="{{ route('printing.show', $order) }}" class="rounded bg-gray-700 px-4 py-2 text-sm font-bold hover:bg-gray-600">Kembali</a>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK TANDA TERIMA</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
    
    {{-- TAMPILAN STANDARD (A4/F4) --}}
    <div class="format-content standard-view">
        <table class="layout-table">
            <tr>
                <td width="65%">
                    <div style="display: flex; align-items: flex-start;">
                        @if($store['logo'])
                            <div style="flex-shrink: 0; margin-right: 15px;">
                                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 80px; height: 80px;">
                            </div>
                        @endif
                        <div style="flex-grow: 1;">
                            <div class="uppercase" style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px;">{{ $store['name'] }}</div>
                            <div style="font-size: 10pt; line-height: 1.3;">
                                <div style="margin-bottom: 2px;">{{ $store['address'] }}</div>
                                <div style="display: block;">Telp/WA: {{ $store['phone'] }}</div>
                            </div>
                        </div>
                    </div>
                </td>
                <td width="35%" class="text-right">
                    <div style="font-size: 14pt; margin-bottom: 2px;">TANDA TERIMA PESANAN</div>
                    <table style="width: 100%; font-size: 9pt;">
                        <tr><td class="text-right">No:</td><td class="text-right">{{ $order->code ?? $order->order_number }}</td></tr>
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $orderDate->format('d/m/Y') }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="line-double"></div>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="55%" style="border-right: 2pt dashed #000; padding-right: 10px;">
                    <div style="font-size: 10pt; margin-bottom: 3px;">[ DATA PESANAN PERCETAKAN ]</div>
                    <table style="width: 100%; font-size: 10pt;">
                        <tr><td width="90px">Pelanggan</td><td>: {{ strtoupper(data_get($order, 'customer.name', 'UMUM')) }}</td></tr>
                        <tr><td>Bahan</td><td>: {{ strtoupper(data_get($mainItem, 'material.name', '-')) }}</td></tr>
                        <tr><td>Ukuran</td><td>: {{ $mainItemUkuran }}</td></tr>
                        <tr><td>Qty Total</td><td>: {{ $formattedTotalQty }}</td></tr>
                        <tr><td>Deadline</td><td>: {{ $deadline?->format('d/m/Y') ?? '-' }}</td></tr>
                        <tr><td>Sisa Bayar</td><td>: Rp {{ number_format($order->remaining_amount ?? 0, 0, ',', '.') }}</td></tr>
                    </table>
                </td>
                <td width="45%" style="padding-left: 10px;">
                    <div style="font-size: 10pt; margin-bottom: 4px;">Ringkasan Item:</div>
                    @foreach($items as $index => $item)
                        @php($specText = $itemSpecs($item))
                        <div style="font-size: 8.5pt; margin-bottom: 4px;">
                            {{ $index + 1 }}. {{ strtoupper($item->order_name ?: data_get($item, 'product.name', 'ITEM')) }} ({{ $formatQty($item->qty) }})
                            @if($specText) <div>↳ {{ strtoupper($specText) }}</div> @endif
                        </div>
                    @endforeach
                </td>
            </tr>
        </table>

        <div class="line-dashed"></div>

        <div class="text-center" style="margin: 10px 0 8px;">
            <img src="{{ $progressBarcodeUrl }}" alt="Barcode progress pesanan" style="width: 100%; max-width: 360px; height: 70px; object-fit: contain; border: 1.5pt solid #000; padding: 4px;">
            <div style="font-size: 8.5pt; margin-top: 4px;">SCAN BARCODE UNTUK CEK STATUS PROGRESS PESANAN</div>
        </div>

        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="33%" class="text-center">Penerima,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 8pt;">Dicetak: {{ now()->format('d/m/Y H:i') }}</td>
                <td width="33%" class="text-center">Pemesan,<br><br><br><div>({{ strtoupper(data_get($order, 'customer.name', 'UMUM')) }})</div></td>
            </tr>
        </table>
    </div>

    {{-- TAMPILAN THERMAL (80mm/58mm) --}}
    <div class="format-content thermal-view">
        <div class="text-center">
            @if($store['logo'])
                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 50px; height: 50px; float: none; margin: 0 auto;">
            @endif
            <div class="uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
            <div style="font-size: 8pt;">{{ $store['address'] }}</div>
            <div class="line-dashed"></div>
            <div style="font-size: 11pt;">TANDA TERIMA</div>
            <div>#{{ $order->code ?? $order->order_number }}</div>
            <div class="line-double"></div>
        </div>

        <table class="layout-table" style="font-size: 9pt;">
            <tr><td>CUST</td><td>: {{ strtoupper(data_get($order, 'customer.name', 'UMUM')) }}</td></tr>
            <tr><td>QTY</td><td>: {{ $formattedTotalQty }}</td></tr>
            <tr><td>SISA</td><td>: Rp {{ number_format($order->remaining_amount ?? 0, 0, ',', '.') }}</td></tr>
        </table>

        <div class="line-dashed"></div>
        <div style="font-size: 8pt;">
            @foreach($items as $index => $item)
                @php($specText = $itemSpecs($item))
                <div style="margin-bottom: 4px;">
                    {{ $index + 1 }}. {{ strtoupper($item->order_name ?: 'ITEM') }} ({{ $formatQty($item->qty) }})
                    @if($specText) <div>- {{ strtoupper($specText) }}</div> @endif
                </div>
            @endforeach
        </div>

        <div class="line-dashed"></div>
        <div class="text-center">
            <img src="{{ $progressQrUrl }}" style="width: 80px; height: 80px; margin: 5px auto; border: 2pt solid #000; display: block;">
            <div style="font-size: 8pt; margin-top: 5px;">SCAN PROGRESS PESANAN</div>
            <div class="line-dashed"></div>
            <div style="margin-top: 10px;">TERIMA KASIH</div>
        </div>
    </div>
</div>

<script>
const ALLOWED_FORMATS = ['standard', 'thermal80', 'thermal58'];

function switchFormat(format) {
    if (!ALLOWED_FORMATS.includes(format)) return;

    const container = document.getElementById('printable-area');
    if (!container) return;

    container.setAttribute('data-format', format);
    
    // Update Button UI
    ALLOWED_FORMATS.forEach((item) => {
        const button = document.getElementById(`format-${item}`);
        if (button) {
            const isActive = item === format;
            button.classList.toggle('bg-blue-600', isActive);
            button.classList.toggle('bg-gray-600', !isActive);
        }
    });

    localStorage.setItem('printing_order_receipt_format', format);
}

document.addEventListener('DOMContentLoaded', () => {
    const savedFormat = localStorage.getItem('printing_order_receipt_format') || 'standard';
    switchFormat(savedFormat);

    const shouldAutoPrint = {{ request()->boolean('auto_print') ? 'true' : 'false' }};
    if (shouldAutoPrint) {
        setTimeout(() => window.print(), 500);
    }
});
</script>

</x-app-layout>
