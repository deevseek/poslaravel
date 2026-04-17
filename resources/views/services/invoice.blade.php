<x-app-layout :title="'Invoice Service ' . $service->service_number">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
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
}

/* =================================================
    DESAIN NOTA (GLOBAL BOLD)
================================================== */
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

.line-dashed { border-bottom: 2pt dashed #000; margin: 0; }
.line-double { border-bottom: 2pt double #000; margin: 12px 0; }

.header-logo { width: 45px; height: 45px; object-fit: contain; float: left; margin-right: 8px; }
.dots-fill { border-bottom: 1.5pt dashed #000; display: block; width: 100%; height: 12px; margin-bottom: 4px; }
</style>

<div class="no-print mb-4 p-4 bg-gray-800 text-white shadow-xl">
    <div class="max-w-5xl mx-auto flex flex-wrap justify-between items-center gap-4">
        <div class="flex gap-2">
            <button id="format-standard" onclick="switchFormat('standard')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Default / A4</button>
            <button id="format-thermal80" onclick="switchFormat('thermal80')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 80mm</button>
            <button id="format-thermal58" onclick="switchFormat('thermal58')" class="bg-gray-600 hover:bg-gray-500 px-4 py-2 rounded text-sm font-bold transition"> Thermal 58mm</button>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-xs italic text-yellow-400 font-bold">*Set Margin: NONE & Headers: OFF</span>
            <button onclick="window.print()" class="bg-blue-500 hover:bg-blue-400 px-8 py-2 font-bold rounded shadow-lg transition-all"> CETAK NOTA</button>
        </div>
    </div>
</div>

<div class="print-container" data-format="standard" id="printable-area">
    @php
        $warrantyDays = (int) ($service->warranty_days ?? 0);
        $warrantyEnd = $warrantyDays > 0 && $transaction->created_at
            ? $transaction->created_at->copy()->addDays($warrantyDays)->format('d F Y')
            : null;
        $paymentMethod = strtoupper(str_replace('-', ' ', (string) ($transaction->payment_method ?? '-')));
    @endphp

    <div class="format-content standard-view">
        <table class="layout-table">
            <tr>
                <td width="60%">
                    @if($store['logo'])
                        <img src="{{ asset($store['logo']) }}" class="header-logo">
                    @endif
                    <div class="uppercase" style="font-size: 12pt">{{ $store['name'] }}</div>
                    <div style="font-size: 9pt;">{{ $store['address'] }}<br>Telp/WA: {{ $store['phone'] }}</div>
                </td>
                <td width="40%" class="text-right">
                    <div style="font-size: 14pt; margin-bottom: 2px;">INVOICE SERVIS</div>
                    <table style="width: 100%; font-size: 9pt;">
                        <tr><td class="text-right">No:</td><td class="text-right">{{ $transaction->invoice_number }}</td></tr>
                        <tr><td class="text-right">Tgl:</td><td class="text-right">{{ $transaction->created_at->format('d/m/Y H:i') }}</td></tr>
                        <tr><td class="text-right">Cust:</td><td class="text-right">{{ strtoupper($service->customer?->name ?? '-') }}</td></tr>
                        <tr><td class="text-right">Metode:</td><td class="text-right">{{ $paymentMethod ?: '-' }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>

        <div class="line-double"></div>
        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 0; font-size: 10pt;">
            <thead>
                <tr style="border-bottom: 2pt dashed #000; padding: 8px 0;">
                    <th style="width: 15%;" class="text-center">QTY</th>
                    <th style="width: 65%; text-align: left;">DESKRIPSI</th>
                    <th style="width: 20%;" class="text-right">TOTAL</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaction->items as $item)
                    <tr>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td>{{ strtoupper($item->product?->name ?? 'Jasa Service') }}</td>
                        <td class="text-right">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="55%" style="padding-right: 10px; vertical-align: top;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }}</td></tr>
                        @if($warrantyEnd)
                            <tr><td style="font-size: 9pt;">S/D: {{ $warrantyEnd }}</td></tr>
                        @endif
                    </table>
                </td>
                <td width="45%" style="vertical-align: top;">
                    <table style="width: 100%; font-size: 10pt;">
                        <tr>
                            <td style="text-align: left;">SUBTOTAL:</td>
                            <td class="text-right">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td>
                        </tr>
                        @if($transaction->discount > 0)
                            <tr>
                                <td style="text-align: left;">DISKON:</td>
                                <td class="text-right">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr style="font-size: 11pt;">
                            <td style="text-align: left;">TOTAL:</td>
                            <td class="text-right">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="55%" style="padding-right: 10px; vertical-align: top;">
                    <div style="border: 1px solid #000; padding: 8px; font-size: 7pt; line-height: 1.3;">
                        <div class="text-center" style="font-weight: bold; margin-bottom: 6px;">SYARAT & KETENTUAN</div>
                        <div style="margin-bottom: 3px;">1. Invoice ini merupakan bukti resmi atas transaksi servis yang telah dilakukan.</div>
                        <div style="margin-bottom: 3px;">2. Pembayaran yang telah dilakukan tidak dapat dikembalikan (non-refundable).</div>
                        <div style="margin-bottom: 3px;">3. Garansi servis berlaku sesuai keterangan pada invoice (jika dicantumkan).</div>
                        <div style="margin-bottom: 3px;">4. Garansi tidak berlaku untuk kerusakan akibat jatuh, terkena air, kelistrikan, atau kesalahan penggunaan.</div>
                        <div style="margin-bottom: 3px;">5. Segala risiko kehilangan data menjadi tanggung jawab pelanggan.</div>
                        <div style="margin-bottom: 3px;">6. Komplain terkait hasil servis dapat dilakukan maksimal sesuai masa garansi yang diberikan.</div>
                        <div style="margin-bottom: 3px;">7. Dengan diterimanya invoice ini, pelanggan dianggap menyetujui seluruh ketentuan yang berlaku.</div>
                    </div>
                </td>
                <td width="45%" style="vertical-align: top;">
                     <div style="border-bottom: 2pt dashed #000; width: 100%; margin-top: 0px;"></div>
                </td>
            </tr>
        </table>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="55%"></td>
                <td width="45%">
                    <table style="width: 100%; font-size: 10pt;">
                        <tr>
                            <td style="text-align: left;">BAYAR:</td>
                            <td class="text-right">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">KEMBALI:</td>
                            <td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="50%" class="text-center">PENERIMA,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="50%" class="text-center">PELANGGAN,<br><br><br><div>({{ strtoupper($service->customer?->name ?? 'KONSUMEN') }})</div></td>
            </tr>
        </table>

        <div class="text-center" style="font-size: 10pt; margin: 15px 0 10px 0;">Terima kasih atas kepercayaan Anda.</div>
        <div class="text-center" style="font-size: 12pt; font-weight: bold;">{{ $store['name'] }}</div>
    </div>

    <div class="format-content thermal-view">
        <div class="text-center">
            <div class="uppercase" style="font-size: 11pt; margin-bottom: 4px;">{{ $store['name'] }}</div>
            <div style="font-size: 8pt; margin-bottom: 2px;">{{ $store['address'] }}</div>
            <div style="font-size: 8pt; margin-bottom: 8px;">WA: {{ $store['phone'] }}</div>
            <div class="line-dashed" style="margin-bottom: 8px;"></div>
            <div style="font-size: 11pt; margin-bottom: 4px;">INVOICE SERVIS</div>
            <div style="margin-bottom: 8px;">#{{ $transaction->invoice_number }}</div>
            <div class="line-double" style="margin-bottom: 10px;"></div>
        </div>

        <table class="layout-table" style="font-size: 9pt; margin-bottom: 10px;">
            <colgroup>
                <col style="width: 30%;">
                <col style="width: 5%;">
                <col style="width: 65%;">
            </colgroup>
            <tr style="margin-bottom: 4px;"><td style="padding-bottom: 4px;">TGL</td><td style="padding-bottom: 4px;">:</td><td style="padding-bottom: 4px;">{{ $transaction->created_at->format('d/m/y H:i') }}</td></tr>
            <tr style="margin-bottom: 4px;"><td style="padding-bottom: 4px;">CUST</td><td style="padding-bottom: 4px;">:</td><td style="padding-bottom: 4px;">{{ strtoupper($service->customer?->name ?? '-') }}</td></tr>
            <tr><td>METODE</td><td>:</td><td>{{ $paymentMethod ?: '-' }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        @foreach ($transaction->items as $item)
            <div style="display: flex; justify-content: space-between; font-size: 9pt; margin-bottom: 6px; padding: 4px 0;">
                <span>{{ $item->quantity }}x {{ strtoupper(
                    Illuminate\Support\Str::limit($item->product?->name ?? 'Jasa Service', 20)
                ) }}</span>
                <span>Rp {{ number_format($item->total, 0, ',', '.') }}</span>
            </div>
        @endforeach

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        <table class="layout-table" style="font-size: 9pt; margin-bottom: 10px;">
            <tr style="padding-bottom: 4px;"><td style="padding-bottom: 6px;">SUBTOTAL</td><td class="text-right" style="padding-bottom: 6px;">Rp {{ number_format($transaction->subtotal, 0, ',', '.') }}</td></tr>
            @if($transaction->discount > 0)
                <tr style="padding-bottom: 4px;"><td style="padding-bottom: 6px;">DISKON</td><td class="text-right" style="padding-bottom: 6px;">-Rp {{ number_format($transaction->discount, 0, ',', '.') }}</td></tr>
            @endif
            <tr style="padding-bottom: 4px; font-size: 10pt;"><td style="padding-bottom: 6px;">TOTAL</td><td class="text-right" style="padding-bottom: 6px;">Rp {{ number_format($transaction->total, 0, ',', '.') }}</td></tr>
            <tr style="padding-bottom: 4px;"><td style="padding-bottom: 6px;">BAYAR</td><td class="text-right" style="padding-bottom: 6px;">Rp {{ number_format($transaction->paid_amount, 0, ',', '.') }}</td></tr>
            <tr><td>KEMBALI</td><td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 10px;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }} {{ $warrantyEnd ? '(s/d ' . $warrantyEnd . ')' : '' }}</div>
        <div class="line-dashed" style="margin-bottom: 10px;"></div>
        <div class="text-center" style="font-size: 7pt; margin-bottom: 8px; font-weight: bold;">SYARAT & KETENTUAN</div>
        <div style="font-size: 6pt; margin-bottom: 6px; line-height: 1.3;">
            <div style="margin-bottom: 3px;">1. Invoice resmi transaksi servis.</div>
            <div style="margin-bottom: 3px;">2. Pembayaran non-refundable.</div>
            <div style="margin-bottom: 3px;">3. Garansi sesuai keterangan.</div>
            <div style="margin-bottom: 3px;">4. Garansi tdk berlaku utk jatuh/air/listrik/kesalahan.</div>
            <div style="margin-bottom: 3px;">5. Risiko hilang data tanggung jawab pelanggan.</div>
            <div style="margin-bottom: 3px;">6. Komplain maks masa garansi.</div>
            <div style="margin-bottom: 6px;">7. Diterima invoice = setuju ketentuan.</div>
        </div>
        <div class="line-dashed" style="margin-bottom: 8px;"></div>
        <div style="margin-top: 8px;" class="text-center" style="font-size: 7pt;">Terima kasih atas kepercayaan Anda.</div>
        <div style="margin-top: 4px;" class="text-center" style="font-size: 8pt; font-weight: bold;">{{ $store['name'] }}</div>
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
    const selectedFormat = ALLOWED_FORMATS.includes(format) ? format : 'standard';
    document.getElementById('printable-area').setAttribute('data-format', selectedFormat);
    updateActiveFormatButton(selectedFormat);
}

document.addEventListener('DOMContentLoaded', () => {
    switchFormat('standard');
});
</script>

</x-app-layout>
