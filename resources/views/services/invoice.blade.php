<x-app-layout :title="'Invoice Service ' . $service->service_number">

<style>
/* =================================================
    PRINT RESET (TOTAL CONTROL)
================================================== */
@media print {
    @page { margin: 0; }
    .print-container[data-format="standard"] { width: 210mm !important; }
    .print-container[data-format="thermal80"] { width: 76mm !important; }
    .print-container[data-format="thermal58"] { width: 48mm !important; }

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

    .print-container[data-format="thermal80"] {
        padding: 2mm !important;
    }

    .print-container[data-format="thermal58"] {
        padding: 0.5mm !important;
    }
    .no-print { display: none !important; }

    body.is-printing-invoice > :not(#printable-area) {
        display: none !important;
    }

    body.is-printing-invoice #printable-area {
        display: block !important;
        visibility: visible !important;
    }

    /* =================================================
       KUNCI PERBAIKAN LOGO TENGAH UNTUK THERMAL
    ================================================== */
    /* Saat cetak thermal, matikan float dan buat logo rata tengah */
    .print-container[data-format="thermal80"] .header-logo,
    .print-container[data-format="thermal58"] .header-logo {
        float: none !important;    /* Matikan float left */
        display: block !important; /* Buat jadi block agar margin auto bekerja */
        margin: 0 auto 5px auto !important; /* Rata tengah (kiri-kanan auto) */
        text-align: center;
    }
    
    /* Pastikan kontainer teks di thermal juga rata tengah */
    .print-container[data-format="thermal80"] .thermal-header-text,
    .print-container[data-format="thermal58"] .thermal-header-text {
        text-align: center !important;
        width: 100%;
    }
}

/* =================================================
    THERMAL 80/58 LONG TEXT PROTECTION
================================================== */
.print-container[data-format="thermal80"] .thermal-box,
.print-container[data-format="thermal58"] .thermal-box {
    border: 1px solid #000;
    box-sizing: border-box;
    display: block;
    margin-bottom: 10px;
    max-width: 100%;
    padding: 8px;
    width: 100%;
}

.print-container[data-format="thermal80"] .thermal-box-title,
.print-container[data-format="thermal58"] .thermal-box-title {
    display: block;
    font-weight: bold;
    margin-bottom: 2px;
}

.print-container[data-format="thermal80"] .thermal-box-content,
.print-container[data-format="thermal58"] .thermal-box-content {
    display: block;
    max-width: 100%;
    overflow: hidden;
    overflow-wrap: anywhere !important;
    white-space: pre-wrap !important;
    word-break: break-word !important;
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
.print-container[data-format="thermal80"] .thermal-view { display: block; width: 100%; font-size: 10pt; font-weight: bolder; }
.print-container[data-format="thermal58"] .thermal-view { display: block; width: 100%; font-size: 8.5pt; font-weight: bolder; }

/* Perbesar hanya teks kecil di Thermal 58mm agar tidak terlihat mengecil di kertas 58x297mm. */
.print-container[data-format="thermal58"] .thermal-view,
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 7"],
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 8"],
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 9"] {
    font-size: 8.5pt !important;
    line-height: 1.12 !important;
}

/* Sesuaikan teks Thermal 58mm agar masuk area cetak efektif printer POS-58. */
.print-container[data-format="thermal58"] .thermal-view,
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 7"],
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 8"],
.print-container[data-format="thermal58"] .thermal-view [style*="font-size: 9"] {
    font-size: 8pt !important;
    line-height: 1.1 !important;
}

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

/* CSS Global untuk Logo (digunakan A4) */
.header-logo { 
    width: 75px; 
    height: 75px; 
    object-fit: contain; 
    float: left; /* Ini yang buat A4 rapi, tapi ngerusak Thermal */
    margin-right: 12px; 
}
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
            <a href="{{ route('services.invoice.pdf', $service) }}" class="bg-red-600 hover:bg-red-500 px-6 py-2 font-bold rounded shadow-lg transition-all">DOWNLOAD PDF A4</a>
            @if ($service->customer?->phone)
                <a href="{{ route('services.invoice.whatsapp', $service) }}" target="_blank" class="bg-green-600 hover:bg-green-500 px-6 py-2 font-bold rounded shadow-lg transition-all">KIRIM WA INVOICE</a>
            @endif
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
        $modelSerial = trim(implode(' / ', array_filter([
            $service->model,
            $service->serial_number,
        ], fn ($value) => filled($value))));
        $depositAmount = max((float) ($service->deposit ?? 0), 0);
        $remainingAfterDeposit = max((float) $transaction->total - $depositAmount, 0);
        $currentPaymentAmount = max((float) $transaction->paid_amount, 0);
    @endphp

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
                        
                        <div style="flex-grow: 1; margin-left: -12px;">
                            <div class="uppercase" style="font-size: 16pt; line-height: 1.2; margin-bottom: 2px; white-space: nowrap;">
                                {{ $store['name'] }}
                            </div>
                            
                            <div style="font-size: 10pt; line-height: 1.3;">
                                <div style="margin-bottom: 2px;">{{ $store['address'] }}</div>
                                <div style="display: block;">Telp/WA: {{ $store['phone'] }}</div>
                                @foreach(($store['bank_account_numbers'] ?? []) as $bankAccountNumber)
                                    <div style="display: block;">Rekening: {{ $bankAccountNumber }}</div>
                                @endforeach
                                @if(filled($store['npwp_number'] ?? null))
                                    <div style="display: block;">NPWP: {{ $store['npwp_number'] }}</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </td>
                <td width="35%" class="text-right">
                    <div style="font-size: 14pt; margin-bottom: 2px;">INVOICE SERVIS</div>
                    <table style="width: 100%; font-size: 10pt;">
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
                        <td>{{ strtoupper($item->productDisplayName('Jasa Service')) }}</td>
                        <td class="text-right">Rp {{ number_format($item->total, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="line-dashed"></div>

        <table class="layout-table" style="margin-top: 5px;">
            <tr>
                <td width="50%" style="padding-right: 5px; margin-bottom: 10px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt;">PERANGKAT: {{ strtoupper($service->device ?? '-') }}</td></tr>
                        <tr><td style="font-size: 9pt;">MODEL/SERI: {{ strtoupper($modelSerial !== '' ? $modelSerial : '-') }}</td></tr>
                        <tr><td style="font-size: 9pt;">TEKNISI: {{ strtoupper($service->technician_name ?? '-') }}</td></tr>
                        <tr><td style="font-size: 9pt;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }}</td></tr>
                        @if($warrantyEnd)
                            <tr><td style="font-size: 9pt;">S/D: {{ $warrantyEnd }}</td></tr>
                        @endif
                    </table>
                </td>
                <td width="50%" style="padding-left: 5px; vertical-align: top;">
                    <table style="width: 100%; font-size: 9pt;">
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
                        @if($depositAmount > 0)
                            <tr>
                                <td style="text-align: left;">DP/UANG MUKA:</td>
                                <td class="text-right">-Rp {{ number_format($depositAmount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr style="font-size: 10pt; font-weight: bold;">
                            <td style="text-align: left;">TOTAL:</td>
                            <td class="text-right">Rp {{ number_format($remainingAfterDeposit, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                    <div class="line-dashed" style="margin-bottom: 5px; margin-top: 5px;"></div>
                </td>
            </tr>
            <tr>
                <td width="50%" style="padding-right: 5px; margin-top: 5px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt; font-weight: bold; margin-bottom: 2px;">DIAGNOSA:</td></tr>
                        <tr><td style="font-size: 9pt; word-wrap: break-word; white-space: normal;">{{ $service->diagnosis ?? '-' }}</td></tr>
                    </table>
                </td>
                <td width="50%" style="padding-left: 5px; margin-top: 5px; vertical-align: top;">
                    <table style="width: 100%; font-size: 9pt;">
                        @if($depositAmount > 0)
                            <tr>
                                <td style="text-align: left;">DP/UANG MUKA:</td>
                                <td class="text-right">Rp {{ number_format($depositAmount, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td style="text-align: left;">BAYAR:</td>
                            <td class="text-right">Rp {{ number_format($currentPaymentAmount, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td style="text-align: left;">KEMBALI:</td>
                            <td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td width="50%" style="padding-right: 5px; margin-top: 5px;">
                    <table style="width: 100%; border: 1px solid #000; padding: 8px;">
                        <tr><td style="font-size: 9pt; font-weight: bold; margin-bottom: 2px;">KETERANGAN:</td></tr>
                        <tr><td style="font-size: 9pt; word-wrap: break-word; white-space: normal;">{{ $service->notes ?? '-' }}</td></tr>
                    </table>
                </td>
                <td width="50%"></td>
            </tr>
        </table>

        <div style="border: 1px solid #000; padding: 8px; margin-top: 8px; font-size: 7.5pt; line-height: 1.3; width: 100%; box-sizing: border-box;">
            <div class="text-center" style="font-weight: bold; margin-bottom: 4px;">SYARAT & KETENTUAN</div>
            @foreach (($warrantyTermLines ?? App\Models\Setting::warrantyTermLines(App\Models\Setting::SERVICE_WARRANTY_TERMS)) as $index => $termLine)
                <div style="margin-bottom: 1px;">{{ $index + 1 }}. {{ $termLine }}</div>
            @endforeach
        </div>

        <table class="layout-table" style="margin-top: 15px;">
            <tr>
                <td width="50%" class="text-center">PENERIMA,<br><br><br><div>({{ Auth::user()->name ?? 'Admin' }})</div></td>
                <td width="50%" class="text-center">PELANGGAN,<br><br><br><div>({{ strtoupper($service->customer?->name ?? 'KONSUMEN') }})</div></td>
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
            <div style="font-size: 9pt; margin-bottom: 8px;">
                {{ $store['address'] }}<br>WA: {{ $store['phone'] }}
                @foreach(($store['bank_account_numbers'] ?? []) as $bankAccountNumber)
                    <br>Rek: {{ $bankAccountNumber }}
                @endforeach
                @if(filled($store['npwp_number'] ?? null))
                    <br>NPWP: {{ $store['npwp_number'] }}
                @endif
            </div>
            <div class="line-dashed" style="margin-bottom: 8px;"></div>
            <div style="font-size: 11pt; margin-bottom: 4px;">INVOICE SERVIS</div>
            <div style="margin-bottom: 8px;">#{{ $transaction->invoice_number }}</div>
            <div class="line-double" style="margin-bottom: 10px;"></div>
        </div>

        <table class="layout-table" style="font-size: 9pt; margin-bottom: 10px;">
            <tr style="margin-bottom: 4px;"><td width="30%">TGL</td><td width="5%">:</td><td>{{ $transaction->created_at->format('d/m/y H:i') }}</td></tr>
            <tr style="margin-bottom: 4px;"><td>CUST</td><td>:</td><td>{{ strtoupper($service->customer?->name ?? '-') }}</td></tr>
            <tr style="margin-bottom: 4px;"><td>TEKNISI</td><td>:</td><td>{{ strtoupper($service->technician_name ?? '-') }}</td></tr>
            <tr style="margin-bottom: 4px;"><td>METODE</td><td>:</td><td>{{ $paymentMethod ?: '-' }}</td></tr>
        </table>

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        @foreach ($transaction->items as $item)
            <div style="margin-bottom: 8px;">
                <div style="display: flex; justify-content: space-between; font-size: 9pt; margin-bottom: 2px;">
                    <span style="font-weight: bold;">{{ $item->quantity }}x</span>
                    <span style="text-align: right;">Rp {{ number_format($item->total, 0, ',', '.') }}</span>
                </div>
                <div style="font-size: 9pt; word-wrap: break-word; overflow-wrap: break-word; white-space: normal;">{{ strtoupper($item->productDisplayName('Jasa Service')) }}</div>
            </div>
        @endforeach

        <div class="line-dashed" style="margin-bottom: 10px;"></div>

        <table class="layout-table" style="font-size: 9pt;">
            <tr><td>TOTAL</td><td class="text-right">Rp {{ number_format($remainingAfterDeposit, 0, ',', '.') }}</td></tr>
            @if($depositAmount > 0)
                <tr><td>DP/UANG MUKA</td><td class="text-right">Rp {{ number_format($depositAmount, 0, ',', '.') }}</td></tr>
            @endif
            <tr><td>BAYAR</td><td class="text-right">Rp {{ number_format($currentPaymentAmount, 0, ',', '.') }}</td></tr>
            <tr><td>KEMBALI</td><td class="text-right">Rp {{ number_format($transaction->change_amount, 0, ',', '.') }}</td></tr>
        </table>

        <div class="line-dashed" style="margin: 10px 0;"></div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 5px;">PERANGKAT: {{ strtoupper($service->device ?? '-') }}</div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 5px;">MODEL/SERI: {{ strtoupper($modelSerial !== '' ? $modelSerial : '-') }}</div>
        <div class="text-center" style="font-size: 8pt; margin-bottom: 5px;">GARANSI: {{ $warrantyDays > 0 ? $warrantyDays . ' HARI' : '-' }}</div>

        <div class="thermal-box" style="font-size: 8pt;">
            <div class="thermal-box-title">DIAGNOSA:</div>
            <div class="thermal-box-content">{{ $service->diagnosis ?? '-' }}</div>
        </div>

        <div class="thermal-box" style="font-size: 8pt;">
            <div class="thermal-box-title">KETERANGAN:</div>
            <div class="thermal-box-content">{{ $service->notes ?? '-' }}</div>
        </div>
        
        <div class="text-center" style="font-size: 8pt; font-weight: bold; margin-bottom: 4px;">SYARAT & KETENTUAN</div>
        <div style="font-size: 7pt; text-align: left; line-height: 1.3;">
            @foreach (($warrantyTermLines ?? App\Models\Setting::warrantyTermLines(App\Models\Setting::SERVICE_WARRANTY_TERMS)) as $index => $termLine)
                <div style="margin-bottom: 2px;">{{ $index + 1 }}. {{ $termLine }}</div>
            @endforeach
        </div>

        <div class="line-dashed" style="margin: 10px 0;"></div>
        <div class="text-center" style="font-size: 8pt; font-weight: bold;">{{ $store['name'] }}</div>
    </div>
</div>

<script>
const ALLOWED_FORMATS = ['standard', 'thermal80', 'thermal58'];
let printableRestorePoint = null;

function isolatePrintableAreaForPrint() {
    const printableArea = document.getElementById('printable-area');
    if (!printableArea || printableRestorePoint) return;

    printableRestorePoint = {
        parent: printableArea.parentNode,
        nextSibling: printableArea.nextSibling,
    };

    document.body.classList.add('is-printing-invoice');
    document.body.appendChild(printableArea);
}

function restorePrintableAreaAfterPrint() {
    const printableArea = document.getElementById('printable-area');
    if (!printableArea || !printableRestorePoint) return;

    const { parent, nextSibling } = printableRestorePoint;
    parent.insertBefore(printableArea, nextSibling);
    printableRestorePoint = null;
    document.body.classList.remove('is-printing-invoice');
}

window.addEventListener('beforeprint', isolatePrintableAreaForPrint);
window.addEventListener('afterprint', restorePrintableAreaAfterPrint);

function updateActiveFormatButton(format) {
    ALLOWED_FORMATS.forEach((item) => {
        const button = document.getElementById(`format-${item}`);
        if (!button) return;
        const isActive = item === format;
        button.classList.toggle('bg-blue-600', isActive);
        button.classList.toggle('bg-gray-600', !isActive);
    });
}
function syncPrintPageSize(format) {
    const pageStyleId = 'dynamic-print-page-size';
    const existingStyle = document.getElementById(pageStyleId);
    if (existingStyle) existingStyle.remove();

    const printProfiles = {
        standard: { page: 'A4', bodyWidth: '210mm' },
        thermal80: { page: '76mm 297mm', bodyWidth: '76mm' },
        thermal58: { page: '58mm 297mm', bodyWidth: '48mm' },
    };
    const profile = printProfiles[format] || printProfiles.standard;

    const style = document.createElement('style');
    style.id = pageStyleId;
    style.textContent = `@media print {
        @page { size: ${profile.page}; margin: 0; }
        html, body {
            width: ${profile.bodyWidth} !important;
            min-width: ${profile.bodyWidth} !important;
            max-width: ${profile.bodyWidth} !important;
            min-height: ${profile.bodyHeight} !important;
            margin: 0 !important;
            overflow: visible !important;
        }
    }`;
    document.head.appendChild(style);
}
function switchFormat(format) {
    const selectedFormat = ALLOWED_FORMATS.includes(format) ? format : 'standard';
    document.getElementById('printable-area').setAttribute('data-format', selectedFormat);
    syncPrintPageSize(selectedFormat);
    updateActiveFormatButton(selectedFormat);
}
document.addEventListener('DOMContentLoaded', () => { switchFormat('standard'); });
</script>

</x-app-layout>
