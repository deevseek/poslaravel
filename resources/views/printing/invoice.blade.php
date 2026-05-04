<x-app-layout :title="'Invoice Percetakan ' . ($order->code ?? $order->order_number)">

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

.print-container * { font-weight: bold !important; }

.format-content { display: none; }
.print-container[data-format="standard"] .standard-view { display: block; }
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 10pt; font-weight: bolder; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 9pt; font-weight: bolder; }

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
.line-dashed { border-bottom: 2pt dashed #000; margin: 0; }
.line-double { border-bottom: 2pt double #000; margin: 12px 0; }

.header-logo {
    width: 75px;
    height: 75px;
    object-fit: contain;
    float: left;
    margin-right: 12px;
}
</style>

@php
    $orderDate = $order->order_date ? \Illuminate\Support\Carbon::parse($order->order_date) : $order->created_at;
    $deadline = $order->deadline ? \Illuminate\Support\Carbon::parse($order->deadline) : null;
    $paymentStatus = strtoupper(str_replace('_', ' ', (string) ($order->payment_status ?? '-')));
    $productionStatus = strtoupper(str_replace('_', ' ', (string) ($order->production_status ?? '-')));
    $deliveryStatus = strtoupper(str_replace('_', ' ', (string) ($order->delivery_status ?? '-')));
    $mainItem = $order->items->first();
    $formatQty = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
    $itemSpecs = function ($item) {
        $dimension = null;
        if ((float) ($item?->dimension_p ?? 0) > 0 && (float) ($item?->dimension_l ?? 0) > 0) {
            $p = rtrim(rtrim(number_format((float) $item->dimension_p, 2, '.', ''), '0'), '.');
            $l = rtrim(rtrim(number_format((float) $item->dimension_l, 2, '.', ''), '0'), '.');
            $dimension = $p . ' x ' . $l . ' m';
        }

        return trim(implode(' / ', array_filter([
            $item?->category?->name,
            $item?->material?->name,
            $item?->ukuran_text,
            $dimension,
            $item?->size?->name,
            $item?->finishing?->name,
        ], fn ($value) => filled($value))));
    };

    $mainSpecs = $itemSpecs($mainItem);
    $taxAmount = round(max((float) $order->subtotal + (float) $order->shipping_cost + (float) $order->design_cost + (float) $order->extra_cost + (float) $order->revision_cost - (float) $order->discount, 0) * ((float) $order->tax / 100), 2);
    $lastPaymentMethod = $order->payments->sortByDesc('payment_date')->first()?->payment_method;
@endphp

<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 58mm</button>
        </div>
        <div class="flex items-center gap-4">
            <a href="{{ route('printing.show', $order) }}" class="rounded bg-gray-700 px-4 py-2 text-sm font-bold hover:bg-gray-600">Kembali ke Detail</a>
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all"> CETAK NOTA</button>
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
                            <div class="uppercase" style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px; white-space: nowrap;">
                                {{ $store['name'] }}
                            </div>

                            <div style="font-size: 10pt; line-height: 1.3;">
                                <div style="margin-bottom: 2px;">{{ $store['address'] }}</div>
                                <div style="display: block;">Telp/WA: {{ $store['phone'] }}</div>
                            </div>
                        </div>
                    </div>
                </td>
                <td width="35%" class="text-right">
                    <div style="font-size: 14pt; margin-bottom: 2px;">INVOICE PERCETAKAN</div>
                    <table style="width: 100%; font-size: 10pt;">
                        <tr><td class="text-right">No:</td><td class="text-right">{{ $order->code ?? $order->order_number }}</td></tr>
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $orderDate?->format('d/m/Y H:i') }}</td></tr>
                        <tr><td class="text-right">Deadline:</td><td class="text-right">{{ $deadline?->format('d/m/Y') ?? '-' }}</td></tr>
                        <tr><td class="text-right">Cust:</td><td class="text-right">{{ strtoupper($order->customer?->name ?? 'UMUM') }}</td></tr>
                        <tr><td class="text-right">Status:</td><td class="text-right">{{ $paymentStatus ?: '-' }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="line-double"></div>
        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 0; font-size: 10pt;">
            <thead>
                <tr style="border-bottom: 2pt dashed #000; padding: 8px 0;">
                    <th style="width: 10%;" class="text-center">QTY</th>
                    <th style="width: 55%; text-align: left;">DESKRIPSI</th>
                    <th style="width: 15%;" class="text-right">HARGA</th>
                    <th style="width: 20%;" class="text-right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td class="text-center">{{ rtrim(rtrim(number_format((float) $item->qty, 2, '.', ''), '0'), '.') }}</td>
                        <td>
                            {{ strtoupper($item->order_name ?: ($item->product?->name ?? 'Layanan Percetakan')) }}
                            @php($specText = $itemSpecs($item))
                            @if($specText !== '')
                                <div style="font-size: 8pt;">{{ strtoupper($specText) }}</div>
                            @endif
                            @if(filled($item->priority))
                                <div style="font-size: 8pt;">PRIORITAS: {{ strtoupper((string) $item->priority) }}</div>
                            @endif
                            @if(filled($item->notes))
                                <div style="font-size: 8pt;">NOTE: {{ strtoupper((string) $item->notes) }}</div>
                            @endif
                        </td>
                        <td class="text-right">Rp {{ number_format((float) $item->price, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="50%" style="padding-right: 5px; margin-bottom: 10px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt;">LAYANAN: {{ strtoupper($mainItem?->product?->name ?? '-') }}</td></tr>
                        <tr><td style="font-size: 9pt;">SPESIFIKASI: {{ strtoupper($mainSpecs !== '' ? $mainSpecs : '-') }}</td></tr>
                        <tr><td style="font-size: 9pt;">TOTAL ITEM: {{ $order->items->count() }}</td></tr>
                        <tr><td style="font-size: 9pt;">STATUS PRODUKSI: {{ $productionStatus }}</td></tr>
                        <tr><td style="font-size: 9pt;">STATUS PENYERAHAN: {{ $deliveryStatus }}</td></tr>
                    </table>
                </td>
                <td width="50%" style="padding-left: 5px; vertical-align: top;">
                    <table style="width: 100%; font-size: 9pt;">
                        <tr>
                            <td style="text-align: left;">SUBTOTAL:</td>
                            <td class="text-right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if((float) $order->discount > 0)
                            <tr>
                                <td style="text-align: left;">DISKON:</td>
                                <td class="text-right">-Rp {{ number_format((float) $order->discount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if((float) $order->shipping_cost > 0)
                            <tr>
                                <td style="text-align: left;">ONGKIR:</td>
                                <td class="text-right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if((float) $order->design_cost > 0)
                            <tr>
                                <td style="text-align: left;">BIAYA DESAIN:</td>
                                <td class="text-right">Rp {{ number_format((float) $order->design_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if((float) $order->extra_cost > 0)
                            <tr>
                                <td style="text-align: left;">BIAYA TAMBAHAN:</td>
                                <td class="text-right">Rp {{ number_format((float) $order->extra_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if((float) $order->revision_cost > 0)
                            <tr>
                                <td style="text-align: left;">BIAYA REVISI:</td>
                                <td class="text-right">Rp {{ number_format((float) $order->revision_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        @if((float) $order->tax > 0)
                            <tr>
                                <td style="text-align: left;">PAJAK ({{ rtrim(rtrim(number_format((float) $order->tax, 2, '.', ''), '0'), '.') }}%):</td>
                                <td class="text-right">Rp {{ number_format((float) $taxAmount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td style="text-align: left;">TOTAL:</td>
                            <td class="text-right">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                    <div class="line-dashed" style="margin-bottom: 5px; margin-top: 5px;"></div>
                </td>
            </tr>
            <tr>
                <td width="50%" style="padding-right: 5px; margin-top: 5px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt; font-weight: bold; margin-bottom: 2px;">CATATAN PESANAN:</td></tr>
                        <tr><td style="font-size: 9pt; word-wrap: break-word; white-space: normal;">{{ $order->notes ?? '-' }}</td></tr>
                    </table>
                </td>
                <td width="50%" style="padding-left: 5px; margin-top: 5px; vertical-align: top;">
                    <table style="width: 100%; font-size: 9pt;">
                        @if((float) $order->dp_amount > 0)
                            <tr>
                                <td style="text-align: left;">DP/UANG MUKA:</td>
                                <td class="text-right">Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td style="text-align: left;">BAYAR:</td>
                            <td class="text-right">Rp {{ number_format((float) $order->paid_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">SISA:</td>
                            <td class="text-right">Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">METODE PELUNASAN:</td>
                            <td class="text-right">{{ strtoupper(str_replace('_', ' ', (string) ($lastPaymentMethod ?? ($order->payment_status === 'piutang' ? 'hutang/piutang' : '-')))) }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%" style="padding-right: 5px; margin-top: 5px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt; font-weight: bold; margin-bottom: 2px;">KETERANGAN TAMBAHAN:</td></tr>
                        <tr><td style="font-size: 9pt; word-wrap: break-word; white-space: normal;">{{ $order->additional_notes ?? '-' }}</td></tr>
                    </table>
                </td>
                <td width="50%"></td>
            </tr>
        </table>

        <div style="border: 1px solid #000; padding: 8px; margin-top: 8px; font-size: 7.5pt; line-height: 1.3; width: 100%; box-sizing: border-box;">
            <div class="text-center" style="font-weight: bold; margin-bottom: 4px;">SYARAT & KETENTUAN</div>
            <div style="margin-bottom: 1px;">1. Uang muka yang sudah dibayarkan tidak dapat dikembalikan.</div>
            <div style="margin-bottom: 1px;">2. Komplain hasil cetak maksimal 1x24 jam setelah pesanan diterima.</div>
            <div style="margin-bottom: 1px;">3. Dengan diterimanya invoice ini, pelanggan dianggap menyetujui seluruh ketentuan yang berlaku.</div>
        </div>

        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="50%" class="text-center">PENERIMA,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="50%" class="text-center">PELANGGAN,<br><br><br><div>({{ strtoupper($order->customer?->name ?? 'UMUM') }})</div></td>
            </tr>
        </table>

        <div class="text-center" style="font-size: 10pt; margin: 10px 0 5px 0;">Terima kasih atas kepercayaan Anda.</div>
        <div class="text-center" style="font-size: 12pt; font-weight: bold;">{{ $store['name'] }}</div>
    </div>

    <div class="format-content thermal-view">
        <div class="text-center thermal-header-text">
            @if($store['logo'])
                <img src="{{ asset($store['logo']) }}" class="header-logo" style="width: 50px; height: 50px;">
            @endif
            <div class="uppercase" style="font-size: 12pt; margin-bottom: 4px;">{{ $store['name'] }}</div>
            <div style="font-size: 9pt; margin-bottom: 8px;">{{ $store['address'] }}<br>WA: {{ $store['phone'] }}</div>
            <div class="line-dashed" style="margin-bottom: 8px;"></div>
            <div style="font-size: 11pt; margin-bottom: 4px;">INVOICE PERCETAKAN</div>
            <div style="margin-bottom: 8px;">#{{ $order->code ?? $order->order_number }}</div>
            <div class="line-double" style="margin-bottom: 10px;"></div>
        </div>

        <table class="layout-table" style="font-size: 9pt; margin-bottom: 10px;">
            <tr><td width="30%">TGL</td><td width="5%">:</td><td>{{ $orderDate?->format('d/m/y H:i') }}</td></tr>
            <tr><td>DEADLINE</td><td>:</td><td>{{ $deadline?->format('d/m/y') ?? '-' }}</td></tr>
            <tr><td>CUST</td><td>:</td><td>{{ strtoupper($order->customer?->name ?? 'UMUM') }}</td></tr>
            <tr><td>STATUS</td><td>:</td><td>{{ $paymentStatus ?: '-' }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        @foreach ($order->items as $item)
            <div style="margin-bottom: 8px;">
                <div style="display: flex; justify-content: space-between; font-size: 9pt; margin-bottom: 2px;">
                    <span style="font-weight: bold;">{{ $formatQty($item->qty) }}x</span>
                    <span style="text-align: right;">Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}</span>
                </div>
                <div style="font-size: 9pt; word-wrap: break-word; overflow-wrap: break-word; white-space: normal;">{{ strtoupper($item->order_name ?: ($item->product?->name ?? 'LAYANAN PERCETAKAN')) }}</div>
                @php($specText = $itemSpecs($item))
                @if($specText !== '')
                    <div style="font-size: 8pt;">{{ strtoupper($specText) }}</div>
                @endif
                @if(filled($item->priority))
                    <div style="font-size: 8pt;">PRIORITAS: {{ strtoupper((string) $item->priority) }}</div>
                @endif
            </div>
        @endforeach

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        <table class="layout-table" style="font-size: 9pt;">
            <tr><td>SUBTOTAL</td><td class="text-right">Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}</td></tr>
            @if((float) $order->discount > 0)
                <tr><td>DISKON</td><td class="text-right">-Rp {{ number_format((float) $order->discount, 0, ',', '.') }}</td></tr>
            @endif
            @if((float) $order->shipping_cost > 0)
                <tr><td>ONGKIR</td><td class="text-right">Rp {{ number_format((float) $order->shipping_cost, 0, ',', '.') }}</td></tr>
            @endif
            @if((float) $order->tax > 0)
                <tr><td>PAJAK</td><td class="text-right">Rp {{ number_format((float) $taxAmount, 0, ',', '.') }}</td></tr>
            @endif
            <tr><td>TOTAL</td><td class="text-right">Rp {{ number_format((float) $order->total, 0, ',', '.') }}</td></tr>
            @if((float) $order->dp_amount > 0)
                <tr><td>DP/UANG MUKA</td><td class="text-right">Rp {{ number_format((float) $order->dp_amount, 0, ',', '.') }}</td></tr>
            @endif
            <tr><td>BAYAR</td><td class="text-right">Rp {{ number_format((float) $order->paid_amount, 0, ',', '.') }}</td></tr>
            <tr><td>SISA</td><td class="text-right">Rp {{ number_format((float) $order->remaining_amount, 0, ',', '.') }}</td></tr>
            <tr><td>METODE PELUNASAN</td><td class="text-right">{{ strtoupper(str_replace('_', ' ', (string) ($lastPaymentMethod ?? ($order->payment_status === 'piutang' ? 'hutang/piutang' : '-')))) }}</td></tr>
        </table>

        <div class="line-dashed" style="margin: 10px 0;"></div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 5px;">LAYANAN: {{ strtoupper($mainItem?->product?->name ?? '-') }}</div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 5px;">SPESIFIKASI: {{ strtoupper($mainSpecs !== '' ? $mainSpecs : '-') }}</div>

        <div style="margin-bottom: 10px;">
            <table style="width: 100%; border: 1px solid #000; padding: 8px; font-size: 8pt;">
                <tr><td style="font-weight: bold; margin-bottom: 2px;">CATATAN PESANAN:</td></tr>
                <tr><td style="word-wrap: break-word; white-space: normal;">{{ $order->notes ?? '-' }}</td></tr>
            </table>
        </div>

        <div style="margin-bottom: 10px;">
            <table style="width: 100%; border: 1px solid #000; padding: 8px; font-size: 8pt;">
                <tr><td style="font-weight: bold; margin-bottom: 2px;">KETERANGAN TAMBAHAN:</td></tr>
                <tr><td style="word-wrap: break-word; white-space: normal;">{{ $order->additional_notes ?? '-' }}</td></tr>
            </table>
        </div>

        <div class="text-center" style="font-size: 8pt; font-weight: bold; margin-bottom: 4px;">SYARAT & KETENTUAN</div>
        <div style="font-size: 7pt; text-align: left; line-height: 1.3;">
            <div style="margin-bottom: 2px;">1. Uang muka yang sudah dibayarkan tidak dapat dikembalikan.</div>
            <div style="margin-bottom: 2px;">2. Komplain hasil cetak maksimal 1x24 jam setelah pesanan diterima.</div>
            <div>3. Pelanggan menyetujui ketentuan ini.</div>
        </div>

        <div class="line-dashed" style="margin: 10px 0;"></div>
        <div class="text-center" style="font-size: 8pt; font-weight: bold;">{{ $store['name'] }}</div>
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
        button.classList.toggle('bg-gray-600', !isActive);
    });
}
function switchFormat(format) {
    const selectedFormat = ALLOWED_FORMATS.includes(format) ? format : 'standard';
    document.getElementById('printable-area').setAttribute('data-format', selectedFormat);
    updateActiveFormatButton(selectedFormat);

    if (window.localStorage) {
        window.localStorage.setItem('printing_order_invoice_format', selectedFormat);
    }
}
document.addEventListener('DOMContentLoaded', () => {
    const savedFormat = window.localStorage?.getItem('printing_order_invoice_format');
    switchFormat(ALLOWED_FORMATS.includes(savedFormat) ? savedFormat : 'standard');

    const shouldAutoPrint = @json((bool) request()->boolean('auto_print'));
    if (shouldAutoPrint) {
        setTimeout(() => window.print(), 350);
    }
});
</script>

</x-app-layout>
