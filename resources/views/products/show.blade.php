<x-app-layout title="Detail Produk">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Detail Produk</h1>
        <p class="text-sm text-gray-600 sm:text-base">Informasi lengkap produk dan pergerakan stok terakhir.</p>
    </div>

    <style>
        .barcode-image {
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            max-width: 100%;
            height: auto;
        }

        .label-print-help {
            max-width: 18rem;
        }
    </style>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
            <dl class="space-y-4">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Nama</dt>
                        <dd class="mt-1 text-lg font-semibold text-gray-900">{{ $product->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">SKU</dt>
                        <dd class="mt-1 text-gray-700">{{ $product->sku }}</dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Kategori</dt>
                        <dd class="mt-1 text-gray-700">{{ $product->category?->name ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Harga</dt>
                        <dd class="mt-1 text-gray-700">Rp {{ number_format($product->price, 0, ',', '.') }}</dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">
                            HPP (Rata-rata)
                        </dt>
                        <dd class="mt-1 text-gray-700">
                            @if (!is_null($product->cost_price) && $product->cost_price > 0)
                                Rp {{ number_format($product->cost_price, 0, ',', '.') }}
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    Belum ada HPP
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Mode Harga Utama</dt>
                        <dd class="mt-1 text-gray-700">
                            @if ($product->pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE)
                                <span class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Persentase</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-xs font-semibold text-blue-700">Manual</span>
                            @endif
                        </dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Keuntungan Harga Utama</dt>
                        <dd class="mt-1 text-gray-700">
                            @if (!is_null($product->cost_price) && $product->cost_price > 0)
                                @php
                                    $mainProfit = (float) $product->price - (float) $product->cost_price;
                                    $mainProfitPercentage = $product->cost_price > 0
                                        ? ($mainProfit / (float) $product->cost_price) * 100
                                        : null;
                                @endphp
                                <p class="{{ $mainProfit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($mainProfit, 0, ',', '.') }}
                                </p>
                                @if (!is_null($mainProfitPercentage))
                                    <p class="text-xs text-gray-500">{{ number_format($mainProfitPercentage, 2) }}%</p>
                                @endif
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Margin Harga Utama</dt>
                        <dd class="mt-1 text-gray-700">
                            @if ($product->pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->margin_percentage))
                                {{ number_format($product->margin_percentage, 2) }}%
                            @else
                                Harga manual
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Garansi Produk</dt>
                        <dd class="mt-1 text-gray-700">{{ (int) ($product->warranty_days ?? 0) }} hari</dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Harga Pedagang Kecil</dt>
                        <dd class="mt-1 text-gray-700">
                            <p>Rp {{ number_format($product->retail_price ?? 0, 0, ',', '.') }}</p>
                            @if ($product->retail_pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->retail_margin_percentage))
                                <p class="text-xs text-gray-500">Margin: {{ number_format($product->retail_margin_percentage, 2) }}%</p>
                            @else
                                <p class="text-xs text-gray-500">Manual</p>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Keuntungan Pedagang Kecil</dt>
                        <dd class="mt-1 text-gray-700">
                            @php
                                $retailProfit = !is_null($product->cost_price)
                                    ? (float) ($product->retail_price ?? 0) - (float) $product->cost_price
                                    : null;
                            @endphp
                            @if (!is_null($retailProfit))
                                <p class="{{ $retailProfit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($retailProfit, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Harga Pedagang Besar</dt>
                        <dd class="mt-1 text-gray-700">
                            <p>Rp {{ number_format($product->wholesale_price ?? 0, 0, ',', '.') }}</p>
                            @if ($product->wholesale_pricing_mode === \App\Models\Product::PRICING_MODE_PERCENTAGE && !is_null($product->wholesale_margin_percentage))
                                <p class="text-xs text-gray-500">Margin: {{ number_format($product->wholesale_margin_percentage, 2) }}%</p>
                            @else
                                <p class="text-xs text-gray-500">Manual</p>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Keuntungan Pedagang Besar</dt>
                        <dd class="mt-1 text-gray-700">
                            @php
                                $wholesaleProfit = !is_null($product->cost_price)
                                    ? (float) ($product->wholesale_price ?? 0) - (float) $product->cost_price
                                    : null;
                            @endphp
                            @if (!is_null($wholesaleProfit))
                                <p class="{{ $wholesaleProfit >= 0 ? 'text-green-700' : 'text-red-700' }} font-semibold">
                                    Rp {{ number_format($wholesaleProfit, 0, ',', '.') }}
                                </p>
                            @else
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-500">
                                    HPP belum ada
                                </span>
                            @endif
                        </dd>
                    </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Stok</dt>
                        <dd class="mt-1 text-xl font-semibold text-gray-900">{{ $product->stock }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Refund Garansi (Transaksi)</dt>
                        <dd class="mt-1 text-xl font-semibold text-amber-700">{{ $warrantyRefundCount ?? 0 }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Refund Garansi (Qty)</dt>
                        <dd class="mt-1 text-xl font-semibold text-amber-700">{{ $warrantyRefundQty ?? 0 }}</dd>
                    </div>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Dibuat</dt>
                    <dd class="mt-1 text-gray-700">{{ $product->created_at->format('d M Y H:i') }}</dd>
                </div>
                <div>
                    <dt class="text-sm font-medium text-gray-500">Deskripsi</dt>
                    <dd class="mt-1 text-gray-700">{{ $product->description ?? 'Tidak ada deskripsi' }}</dd>
                </div>
            </dl>

            <div class="mt-6 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center">
                <a href="{{ route('products.edit', $product) }}" class="inline-flex w-full items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-blue-700 sm:w-auto">Edit</a>
                <a href="{{ route('products.index') }}" class="inline-flex w-full items-center justify-center rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 sm:w-auto">Kembali</a>
            </div>
        </div>

        <div class="space-y-6">
            <div id="barcode-print" class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">Barcode &amp; QR Produk</h2>
                        <p class="text-sm text-gray-600">Gunakan untuk cetak label dan pemindaian barcode/QR standar.</p>
                    </div>
                    <div class="text-left sm:text-right">
                        <button type="button" id="open-label-print-modal" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                            Cetak Label
                        </button>
                        <p class="label-print-help mt-2 text-xs leading-5 text-gray-500 sm:ml-auto">
                            Gunakan Custom Paper Width 80 mm × Height 20 mm, Orientation Portrait, Rotation 0° / None, Margins None, Scale 100%, Headers and footers Off, Fit to page Off, dan Auto Rotate Off.
                        </p>
                    </div>
                </div>

                <div class="mt-5 grid gap-4 md:grid-cols-2">
                    <div class="rounded-lg border border-gray-100 px-4 py-4 text-center">
                        <p class="text-sm font-medium text-gray-700">Barcode (Code 128)</p>
                        <img class="barcode-image mx-auto mt-3" src="{{ $barcodeUrl }}" alt="Barcode {{ $barcodeValue }}" loading="lazy">
                        <p class="mt-2 text-xs text-gray-500">{{ $barcodeValue }}</p>
                    </div>
                    <div class="rounded-lg border border-gray-100 px-4 py-4 text-center">
                        <p class="text-sm font-medium text-gray-700">QR Code</p>
                        <img class="mx-auto mt-3 h-32 w-32" src="{{ $qrUrl }}" alt="QR {{ $barcodeValue }}" loading="lazy">
                        <p class="mt-2 text-xs text-gray-500">Scan untuk SKU: {{ $barcodeValue }}</p>
                    </div>
                </div>
            </div>


            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-amber-900">Riwayat Refund Garansi</h2>
                <p class="text-sm text-amber-800 mb-4">Pergerakan stok masuk dari penggantian sparepart garansi.</p>

                <ul class="space-y-3">
                    @forelse ($warrantyRefundMovements as $movement)
                        <li class="rounded-lg border border-amber-100 bg-white px-4 py-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-900">{{ $movement->created_at->format('d M Y H:i') }}</span>
                                <span class="rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">+{{ $movement->quantity }}</span>
                            </div>
                            <p class="mt-1 text-sm text-gray-600">{{ $movement->note }}</p>
                        </li>
                    @empty
                        <li class="rounded-lg border border-dashed border-amber-200 px-4 py-6 text-center text-sm text-amber-700">
                            Belum ada refund garansi untuk produk ini.
                        </li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 shadow-sm sm:p-6">
                <h2 class="text-lg font-semibold text-gray-900">Pergerakan Stok Terbaru</h2>
                <p class="text-sm text-gray-600 mb-4">Catatan stok terbaru untuk produk ini.</p>

                <ul class="space-y-3">
                    @forelse ($product->stockMovements as $movement)
                        <li class="rounded-lg border border-gray-100 px-4 py-3">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-semibold text-gray-900">{{ $movement->created_at->format('d M Y H:i') }}</span>
                                <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $movement->type === 'in' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ $movement->type === 'in' ? 'Masuk' : 'Keluar' }}
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-gray-700">Jumlah: {{ $movement->quantity }}</p>
                            @if (str_starts_with((string) $movement->note, 'Refund sparepart garansi'))
                                <p class="mt-1"><span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-1 text-xs font-semibold text-amber-700">Refund Garansi</span></p>
                            @endif
                            @if ($movement->note)
                                <p class="text-sm text-gray-500">Catatan: {{ $movement->note }}</p>
                            @endif
                        </li>
                    @empty
                        <li class="rounded-lg border border-dashed border-gray-200 px-4 py-6 text-center text-sm text-gray-500">
                            Belum ada pergerakan stok untuk produk ini.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
    <div id="label-print-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-gray-900/50 p-4" aria-hidden="true">
        <div class="w-full max-w-sm rounded-lg bg-white p-5 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="label-print-modal-title">
            <h3 id="label-print-modal-title" class="text-lg font-semibold text-gray-900">Cetak Label Produk</h3>
            <p class="mt-1 text-sm text-gray-600">Atur jumlah label dan posisi awal pada kertas thermal 80 × 20 mm dua kolom.</p>

            <div class="mt-4 space-y-4">
                <label class="block">
                    <span class="text-sm font-medium text-gray-700">Jumlah label</span>
                    <input id="label-print-quantity" type="number" min="1" max="200" step="1" value="{{ max(1, min((int) $product->stock, 20)) }}" class="mt-1 block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <span class="mt-1 block text-xs text-gray-500">Minimal 1, maksimal 200 label.</span>
                </label>

                <fieldset>
                    <legend class="text-sm font-medium text-gray-700">Posisi awal</legend>
                    <div class="mt-2 flex gap-4 text-sm text-gray-700">
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="label_start_position" value="left" class="border-gray-300 text-blue-600 focus:ring-blue-500" checked>
                            <span>Kiri</span>
                        </label>
                        <label class="inline-flex items-center gap-2">
                            <input type="radio" name="label_start_position" value="right" class="border-gray-300 text-blue-600 focus:ring-blue-500">
                            <span>Kanan</span>
                        </label>
                    </div>
                </fieldset>

                <label class="inline-flex items-start gap-2 text-sm text-gray-700">
                    <input id="label-print-calibration" type="checkbox" class="mt-1 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    <span>
                        <span class="font-medium">Mode kalibrasi</span>
                        <span class="block text-xs text-gray-500">Cetak border, garis tengah kertas, dan ukuran label untuk test posisi.</span>
                    </span>
                </label>

                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs leading-5 text-amber-900">
                    <p class="font-semibold">Pengaturan driver printer</p>
                    <p class="mt-1">Gunakan Custom Paper Width 80 mm × Height 20 mm, Orientation Portrait, Rotation 0° / None, Margins None, Scale 100%, Headers and footers Off, Fit to page Off, dan Auto Rotate Off.</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded border border-green-300 bg-green-50 p-2 text-green-900">
                            <p class="font-bold">BENAR:</p>
                            <p>Width 80 mm</p>
                            <p>Height 20 mm</p>
                            <p>Orientation Portrait</p>
                        </div>
                        <div class="rounded border border-red-300 bg-red-50 p-2 text-red-900">
                            <p class="font-bold">SALAH:</p>
                            <p>Width 20 mm</p>
                            <p>Height 80 mm</p>
                            <p>Orientation Landscape</p>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-xs leading-5 text-blue-900">
                    <p class="font-semibold">Panduan pengaturan printer</p>
                    <p class="mt-1">Preview cetak harus memperlihatkan dua label berjajar kiri-kanan dalam satu baris. Gunakan Custom Paper Width 80 mm × Height 20 mm, Orientation Portrait, Rotation 0° / None, Margins None, Scale 100%, Headers and footers Off, Fit to page Off, dan Auto Rotate Off.</p>
                </div>
            </div>

            <div class="mt-5 flex justify-end gap-2">
                <button type="button" id="cancel-label-print" class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">Batal</button>
                <button type="button" id="confirm-label-print" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Cetak</button>
            </div>
        </div>
    </div>

    @php
        $formattedLabelPrice = 'Rp ' . number_format($product->price, 0, ',', '.');
    @endphp

    <script>
        (() => {
            const labelData = {
                name: @json($product->name),
                price: @json($formattedLabelPrice),
                barcodeUrl: @json($labelBarcodeUrl),
                barcodeValue: @json($barcodeValue),
            };

            const modal = document.getElementById('label-print-modal');
            const openButton = document.getElementById('open-label-print-modal');
            const cancelButton = document.getElementById('cancel-label-print');
            const confirmButton = document.getElementById('confirm-label-print');
            const quantityInput = document.getElementById('label-print-quantity');
            const calibrationInput = document.getElementById('label-print-calibration');

            const openModal = () => {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                modal.setAttribute('aria-hidden', 'false');
                quantityInput.focus();
                quantityInput.select();
            };

            const closeModal = () => {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
                modal.setAttribute('aria-hidden', 'true');
            };

            const clampQuantity = () => {
                const parsed = Number.parseInt(quantityInput.value, 10);
                const safeValue = Number.isFinite(parsed) ? parsed : 1;
                const quantity = Math.min(Math.max(safeValue, 1), 200);
                quantityInput.value = quantity;
                return quantity;
            };

            const waitForImages = (doc) => {
                const images = Array.from(doc.images);

                return Promise.all(images.map((image) => {
                    if (image.complete && image.naturalWidth > 0) {
                        return Promise.resolve();
                    }

                    return new Promise((resolve) => {
                        image.addEventListener('load', resolve, { once: true });
                        image.addEventListener('error', resolve, { once: true });
                    });
                }));
            };

            const appendTextElement = (doc, parent, className, text) => {
                const element = doc.createElement('div');
                element.className = className;
                element.textContent = text;
                parent.appendChild(element);
            };

            const appendLabel = (doc, sheet) => {
                const label = doc.createElement('div');
                label.className = 'thermal-label';

                appendTextElement(doc, label, 'thermal-label__name', labelData.name);
                appendTextElement(doc, label, 'thermal-label__price', labelData.price);

                const barcode = doc.createElement('img');
                barcode.className = 'thermal-label__barcode';
                barcode.src = labelData.barcodeUrl;
                barcode.alt = `Barcode ${labelData.barcodeValue}`;
                barcode.decoding = 'sync';
                label.appendChild(barcode);

                appendTextElement(doc, label, 'thermal-label__code', labelData.barcodeValue);
                sheet.appendChild(label);
            };

            const buildPrintDocument = (quantity, startPosition, calibrationMode) => {
                const iframe = document.createElement('iframe');
                iframe.style.position = 'fixed';
                iframe.style.left = '-10000px';
                iframe.style.top = '0';
                iframe.style.width = '80mm';
                iframe.style.height = '20mm';
                iframe.style.border = '0';
                iframe.style.opacity = '0';
                iframe.style.pointerEvents = 'none';
                iframe.setAttribute('aria-hidden', 'true');
                document.body.appendChild(iframe);

                const doc = iframe.contentDocument || iframe.contentWindow.document;
                doc.open();
                doc.write(`<!doctype html><html><head><meta charset="utf-8"><title>Cetak Label Produk</title><meta name="viewport" content="width=device-width, initial-scale=1"></head><body></body></html>`);
                doc.close();

                const style = doc.createElement('style');
                style.textContent = `
                    :root {
                        --paper-width: 80mm;

                        /* Ukuran fisik stiker. */
                        --label-width: 33mm;
                        --label-height: 15mm;

                        /* Jarak dari awal stiker ke awal stiker baris berikutnya, termasuk celah vertikal. */
                        --row-pitch: 20mm;

                        --column-gap: 2mm;
                        --offset-left: 5mm;
                        --offset-top: 1mm;

                        --label-padding-x: 1mm;
                        --label-padding-y: 0.7mm;
                        --name-font-size: 5.5pt;
                        --price-font-size: 5.5pt;
                        --code-font-size: 4.5pt;
                        --barcode-width: 30mm;
                        --barcode-height: 6mm;
                    }

                    @page {
                        size: 80mm 20mm;
                        margin: 0;
                    }

                    html,
                    body {
                        box-sizing: border-box;
                        width: 80mm !important;
                        height: 20mm !important;
                        min-width: 80mm !important;
                        min-height: 20mm !important;
                        max-width: 80mm !important;
                        margin: 0 !important;
                        padding: 0 !important;
                        overflow: hidden !important;
                        background: #fff;
                    }

                    body,
                    .print-row,
                    .thermal-label,
                    .thermal-label * {
                        writing-mode: horizontal-tb !important;
                        direction: ltr !important;
                        transform: none !important;
                    }

                    *,
                    *::before,
                    *::after {
                        box-sizing: inherit;
                    }

                    body {
                        color: #000;
                        font-family: Arial, Helvetica, sans-serif;
                    }

                    @media print {
                        html,
                        body {
                            box-sizing: border-box;
                            width: 80mm !important;
                            height: 20mm !important;
                            min-width: 80mm !important;
                            min-height: 20mm !important;
                            max-width: 80mm !important;
                            margin: 0 !important;
                            padding: 0 !important;
                            overflow: hidden !important;
                            background: #fff;
                        }

                        body,
                        .print-row,
                        .thermal-label,
                        .thermal-label * {
                            writing-mode: horizontal-tb !important;
                            direction: ltr !important;
                            transform: none !important;
                        }
                    }

                    .print-row {
                        position: relative;
                        box-sizing: border-box;
                        display: grid;
                        grid-template-columns:
                            var(--label-width)
                            var(--label-width);
                        column-gap: var(--column-gap);
                        align-items: start;
                        justify-content: start;
                        width: 80mm;
                        height: 20mm;
                        padding-top: var(--offset-top);
                        padding-left: var(--offset-left);
                        overflow: hidden;
                        break-after: page;
                        page-break-after: always;
                    }

                    .print-row:last-child {
                        break-after: auto;
                        page-break-after: auto;
                    }

                    .print-row.is-calibration::before {
                        content: '';
                        position: absolute;
                        top: 0;
                        bottom: 0;
                        left: calc(var(--paper-width) / 2);
                        border-left: 0.2mm dashed #000;
                        pointer-events: none;
                    }

                    .thermal-label {
                        box-sizing: border-box;
                        width: var(--label-width);
                        height: var(--label-height);
                        overflow: hidden;
                        break-inside: avoid;
                        page-break-inside: avoid;
                    }

                    .thermal-label:not(.thermal-label--empty) {
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: flex-start;
                        padding: var(--label-padding-y) var(--label-padding-x);
                        text-align: center;
                    }

                    .print-row.is-calibration .thermal-label {
                        border: 0.2mm solid #000;
                    }

                    .thermal-label__name,
                    .thermal-label__price,
                    .thermal-label__code {
                        display: block;
                        max-width: 100%;
                        overflow: hidden;
                        white-space: nowrap;
                        text-overflow: ellipsis;
                        line-height: 1;
                    }

                    .thermal-label__name {
                        font-size: var(--name-font-size);
                        font-weight: 700;
                    }

                    .thermal-label__price {
                        margin-top: 0.25mm;
                        font-size: var(--price-font-size);
                        font-weight: 700;
                    }

                    .thermal-label__barcode {
                        display: block;
                        width: var(--barcode-width);
                        height: var(--barcode-height);
                        max-width: 100%;
                        margin-top: 0.35mm;
                        object-fit: contain;
                        image-rendering: pixelated;
                        image-rendering: crisp-edges;
                    }

                    .thermal-label__code {
                        margin-top: 0.2mm;
                        font-size: var(--code-font-size);
                    }

                    .print-row.is-calibration .thermal-label:not(.thermal-label--empty)::after {
                        content: '33 × 15 mm';
                        display: block;
                        margin-top: auto;
                        font-size: 3.5pt;
                        line-height: 1;
                    }
                `;
                doc.head.appendChild(style);

                const createEmptySlot = () => {
                    const emptySlot = doc.createElement('div');
                    emptySlot.className = 'thermal-label thermal-label--empty';
                    return emptySlot;
                };

                const placeholderCount = startPosition === 'right' ? 1 : 0;
                const totalGridItems = quantity + placeholderCount;
                const rowCount = Math.ceil(totalGridItems / 2);
                const slots = [];

                if (startPosition === 'right') {
                    slots.push(null);
                }

                for (let index = 0; index < quantity; index += 1) {
                    slots.push('label');
                }

                while (slots.length < rowCount * 2) {
                    slots.push(null);
                }

                for (let rowIndex = 0; rowIndex < rowCount; rowIndex += 1) {
                    const row = doc.createElement('div');
                    row.className = calibrationMode ? 'print-row is-calibration' : 'print-row';
                    doc.body.appendChild(row);

                    slots.slice(rowIndex * 2, rowIndex * 2 + 2).forEach((slot) => {
                        if (slot === 'label') {
                            appendLabel(doc, row);
                            return;
                        }

                        row.appendChild(createEmptySlot());
                    });
                }

                return { iframe, doc };
            };

            const printLabels = async () => {
                const quantity = clampQuantity();
                const startPosition = document.querySelector('input[name="label_start_position"]:checked')?.value || 'left';
                const calibrationMode = calibrationInput.checked;
                const { iframe, doc } = buildPrintDocument(quantity, startPosition, calibrationMode);

                await waitForImages(doc);

                const printWindow = iframe.contentWindow;
                printWindow.focus();
                setTimeout(() => {
                    printWindow.print();
                    setTimeout(() => iframe.remove(), 1000);
                }, 50);
            };

            openButton?.addEventListener('click', openModal);
            cancelButton?.addEventListener('click', closeModal);
            quantityInput?.addEventListener('change', clampQuantity);
            modal?.addEventListener('click', (event) => {
                if (event.target === modal) {
                    closeModal();
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                    closeModal();
                }
            });
            confirmButton?.addEventListener('click', async () => {
                confirmButton.disabled = true;
                confirmButton.textContent = 'Menyiapkan...';
                try {
                    await printLabels();
                    closeModal();
                } finally {
                    confirmButton.disabled = false;
                    confirmButton.textContent = 'Cetak';
                }
            });
        })();
    </script>

</x-app-layout>
