<x-app-layout :title="'Tanda Terima Pesanan Percetakan'">

@verbatim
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

    .print-container[data-format="thermal80"] .thermal-header-text,
    .print-container[data-format="thermal58"] .thermal-header-text {
        text-align: center !important;
        width: 100%;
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

.print-container * {
    font-weight: bold !important;
}

.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 9.5pt; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 8.5pt; }

table.layout-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
table.layout-table td, table.layout-table th,
.print-container, .print-container * {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
}
table.layout-table td { vertical-align: top; padding: 2px 0; word-wrap: break-word; }

.text-center { text-align: center; }
.text-right { text-align: right; }
.line-dashed { border-bottom: 2pt dashed #000; margin: 5px 0; }
.line-double { border-bottom: 4pt double #000; margin: 5px 0; }

.header-logo {
    width: 75px;
    height: 75px;
    object-fit: contain;
    float: left;
    margin-right: 12px;
}
.dots-fill { border-bottom: 1.5pt dashed #000; display: block; width: 100%; height: 12px; margin-bottom: 4px; }
</style>
@endverbatim

@php
    $orderDate = $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date) : $order->created_at;
    $deadline = $order->deadline ? \Illuminate\Support\Carbon::parse($order->deadline) : null;
    $mainItem = $order->items->first();
    $items = $order->items;
    $totalQty = (float) $order->items->sum('qty');
    $formattedTotalQty = rtrim(rtrim(number_format($totalQty, 2, '.', ''), '0'), '.');
    $formatQty = function ($value) {
        return rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    };
    $itemSpecs = function ($item) {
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
        ], function ($value) {
            return filled($value);
        })));
    };

    $mainItemUkuran = strtoupper($itemSpecs($mainItem) ?: '-');
@endphp

<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">📄 Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition">🧾 Thermal 58mm</button>
        </div>

        <div class="flex items-center gap-4">
            <a href="{{ route('printing.show', $order) }}" class="rounded bg-gray-700 px-4 py-2 text-sm font-bold hover:bg-gray-600">Kembali ke Detail</a>
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all">🖨️ CETAK TANDA TERIMA</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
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
                            <div class="uppercase" style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px; white-space: nowrap;">{{ $store['name'] }}</div>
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
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $orderDate ? $orderDate->format('d/m/Y') : '-' }}</td></tr>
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
                        <tr><td>Layanan</td><td>: {{ strtoupper(data_get($mainItem, 'product.name', data_get($order, 'product.name', '-'))) }}</td></tr>
                        <tr><td>Bahan</td><td>: {{ strtoupper(data_get($mainItem, 'material.name', '-')) }}</td></tr>
                        <tr><td>Ukuran</td><td>: {{ $mainItemUkuran }}</td></tr>
                        <tr><td>Finishing</td><td>: {{ strtoupper(data_get($mainItem, 'finishing.name', '-')) }}</td></tr>
                        <tr><td>Qty Total</td><td>: {{ $formattedTotalQty }}</td></tr>
                        <tr><td>Item</td><td>: {{ $items->count() }} BARIS</td></tr>
                        <tr><td>Deadline</td><td>: {{ $deadline ? $deadline->format('d/m/Y') : '-' }}</td></tr>
                        <tr><td>Status Produksi</td><td>: {{ strtoupper(str_replace('_', ' ', (string) $order->production_status)) }}</td></tr>
                        <tr><td>Status Bayar</td><td>: {{ strtoupper(str_replace('_', ' ', (string) $order->payment_status)) }}</td></tr>
                        <tr><td>Uang Muka</td><td>: Rp {{ number_format($order->dp_amount ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Sudah Bayar</td><td>: Rp {{ number_format($order->paid_amount ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Sisa</td><td>: Rp {{ number_format($order->remaining_amount ?? 0, 0, ',', '.') }}</td></tr>
                        <tr><td>Total</td><td>: Rp {{ number_format($order->total ?? 0, 0, ',', '.') }}</td></tr>
                    </table>
                </td>
                <td width="45%" style="padding-left: 10px;">
                    <div style="font-size: 10pt; margin-bottom: 4px;">Ringkasan Item:</div>
                    <div style="font-size: 8.5pt; margin-bottom: 8px; min-height: 42px;">
                        @foreach($items as $index => $item)
                            @php($specText = $itemSpecs($item))
                            <div style="margin-bottom: 4px;">
                                {{ $index + 1 }}. {{ strtoupper($item->order_name ?: data_get($item, 'product.name', 'ITEM')) }} ({{ $formatQty($item->qty) }})
                                @if($specText !== '')
                                    <div>↳ {{ strtoupper($specText) }}</div>
                                @endif
                                @if(filled($item->priority))
                                    <div>↳ PRIORITAS {{ strtoupper((string) $item->priority) }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div style="font-size: 10pt; margin-bottom: 4px;">Catatan Pesanan:</div>
                    <div style="font-size: 9pt; min-height: 42px;">
                        @php
                            $notes = $items
                                ->pluck('notes')
                                ->filter()
                                ->map(function ($note) {
                                    return strtoupper((string) $note);
                                })
                                ->values();
                        @endphp

                        @if($notes->isNotEmpty())
                            @foreach($notes as $index => $note)
                                <div>{{ $index + 1 }}. {{ $note }}</div>
                            @endforeach
                        @elseif($order->additional_notes)
                            <div>{{ strtoupper($order->additional_notes) }}</div>
                        @elseif($order->notes)
                            <div>{{ strtoupper($order->notes) }}</div>
                        @else
                            <div>-</div>
                        @endif
                    </div>
                </td>
            </tr>
        </table>

        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="15%" class="text-center">
                    <img src="{{ $progressQrUrl }}" style="width: 60px; height: 60px; border: 1.5pt solid #000;">
                    <div style="font-size: 8pt;">Progress</div>
                </td>
                <td width="70%" style="padding: 0 10px;">
                    <div style="font-size: 8pt; border: 1.5pt dashed #000; padding: 4px;">
                        <strong>SYARAT & KETENTUAN:</strong><br>
                        1. Tanda terima wajib dibawa saat pengambilan pesanan.<br>
                        2. Komplain hasil cetak maksimal 1x24 jam setelah diterima.<br>
                        3. Pesanan yang tidak diambil > 30 hari diluar tanggung jawab kami.
                    </div>
                </td>
                <td width="15%" class="text-center">
                    <img src="{{ $progressQrUrl }}" style="width: 60px; height: 60px; border: 1.5pt solid #000;">
                    <div style="font-size: 8pt;">Tracking</div>
                </td>
            </tr>
        </table>

        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="33%" class="text-center">Penerima,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="34%" class="text-center" style="vertical-align: bottom; font-size: 8pt;">Dicetak: {{ now()->format('d/m/Y H:i') }}</td>
                <td width="33%" class="text-center">Pemesan,<br><br><br><div>({{ strtoupper(data_get($order, 'customer.name', 'UMUM')) }})</div></td>
            </tr>
        </table>
    </div>

    <div class="format-content thermal-view">
        <div class="text-center thermal-header-text">
            @if($store['logo'])
                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 50px; height: 50px;">
            @endif
            <div class="uppercase" style="font-size: 11pt">{{ $store['name'] }}</div>
            <div style="font-size: 8pt;">{{ $store['address'] }}</div>
            <div style="font-size: 8pt;">WA: {{ $store['phone'] }}</div>
            <div class="line-dashed"></div>
            <div style="font-size: 11pt;">TANDA TERIMA PESANAN</div>
            <div>#{{ $order->code ?? $order->order_number }}</div>
            <div class="line-double"></div>
        </div>

        <table class="layout-table">
            <colgroup>
                <col style="width: 25%">
                <col style="width: 5%">
                <col style="width: 70%">
            </colgroup>
            <tr><td>TGL</td><td>:</td><td>{{ $orderDate ? $orderDate->format('d/m/y H:i') : '-' }}</td></tr>
            <tr><td>CUST</td><td>:</td><td>{{ strtoupper(data_get($order, 'customer.name', 'UMUM')) }}</td></tr>
            <tr><td>ITEM</td><td>:</td><td>{{ $items->count() }} BARIS</td></tr>
            <tr><td>QTY</td><td>:</td><td>{{ $formattedTotalQty }}</td></tr>
            <tr><td>DEADLINE</td><td>:</td><td>{{ $deadline ? $deadline->format('d/m/y') : '-' }}</td></tr>
            <tr><td>STATUS</td><td>:</td><td>{{ strtoupper(str_replace('_', ' ', (string) $order->payment_status)) }}</td></tr>
            <tr><td>DP</td><td>:</td><td>Rp {{ number_format($order->dp_amount ?? 0,0,',','.') }}</td></tr>
            <tr><td>BAYAR</td><td>:</td><td>Rp {{ number_format($order->paid_amount ?? 0,0,',','.') }}</td></tr>
            <tr><td>SISA</td><td>:</td><td>Rp {{ number_format($order->remaining_amount ?? 0,0,',','.') }}</td></tr>
            <tr><td>TOTAL</td><td>:</td><td>Rp {{ number_format($order->total ?? 0,0,',','.') }}</td></tr>
        </table>

        <div style="font-size: 8pt; margin-top: 6px;">
            @foreach($items as $index => $item)
                @php($specText = $itemSpecs($item))
                <div style="margin-bottom: 4px;">
                    {{ $index + 1 }}. {{ strtoupper($item->order_name ?: data_get($item, 'product.name', 'ITEM')) }} ({{ $formatQty($item->qty) }})
                    @if($specText !== '')
                        <div>- {{ strtoupper($specText) }}</div>
                    @endif
                </div>
            @endforeach
        </div>

        @php($itemNotes = $items->pluck('notes')->filter()->values())
        @if($itemNotes->isNotEmpty() || $order->additional_notes || $order->notes)
            <div style="font-size: 8pt; margin-top: 6px;">
                @foreach($itemNotes as $index => $itemNote)
                    <div>NOTE ITEM {{ $index + 1 }}: {{ strtoupper((string) $itemNote) }}</div>
                @endforeach
                @if($order->additional_notes)
                    <div>NOTE TAMBAHAN: {{ strtoupper($order->additional_notes) }}</div>
                @endif
                @if($order->notes)
                    <div>NOTE ORDER: {{ strtoupper($order->notes) }}</div>
                @endif
            </div>
        @endif

        <div class="line-dashed"></div>
        <div class="text-center">
            <img src="{{ $progressQrUrl }}" style="width: 80px; height: 80px; margin: 5px 0; border: 2pt solid #000;">
            <div style="font-size: 8pt;">SCAN PROGRESS PESANAN</div>
            <div style="font-size: 7.5pt; margin-top: 6px;">{{ $progressUrl }}</div>
            <div class="line-dashed" style="margin-bottom: 10px;"></div>
            <div class="text-center" style="font-size: 8pt; margin-bottom: 10px; font-weight: bold;">SYARAT & KETENTUAN:</div>
            <div style="font-size: 7.5pt; margin-bottom: 8px; line-height: 1.4;">
                <div style="margin-bottom: 5px;">Tanda terima wajib dibawa saat pengambilan pesanan.</div>
                <div style="margin-bottom: 5px;">Komplain hasil cetak maksimal 1x24 jam.</div>
                <div style="margin-bottom: 8px;">Pesanan tidak diambil > 30 hari diluar tanggung jawab kami.</div>
            </div>
            <div class="line-dashed" style="margin-bottom: 10px;"></div>
            <div style="margin-top: 10px;" class="text-center">TERIMA KASIH</div>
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

function switchFormat(format) {
    if (!ALLOWED_FORMATS.includes(format)) {
        return;
    }

    const container = document.getElementById('printable-area');
    if (!container) {
        return;
    }

    container.setAttribute('data-format', format);
    updateActiveFormatButton(format);

    if (window.localStorage) {
        window.localStorage.setItem('printing_order_receipt_format', format);
    }
}

function getInitialFormat() {
    if (!window.localStorage) {
        return 'standard';
    }

    const savedFormat = window.localStorage.getItem('printing_order_receipt_format');
    return ALLOWED_FORMATS.includes(savedFormat) ? savedFormat : 'standard';
}

document.addEventListener('DOMContentLoaded', () => {
    switchFormat(getInitialFormat());

    const shouldAutoPrint = @json((bool) request()->boolean('auto_print'));

    if (shouldAutoPrint) {
        setTimeout(() => window.print(), 350);
    }
});
</script>
</x-app-layout>
