<x-app-layout title="Detail Produk">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-gray-900">Detail Produk</h1>
        <p class="text-sm text-gray-600 sm:text-base">Informasi lengkap produk dan pergerakan stok terakhir.</p>
    </div>

    <style>
        .barcode-image,
        .product-label__barcode {
            image-rendering: pixelated;
            image-rendering: crisp-edges;
            max-width: 100%;
            height: auto;
        }

        .product-label-sheet {
            display: none;
        }

        @media print {
            @page {
                size: 80mm 130mm;
                margin: 0;
            }

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 80mm;
                background: #fff !important;
            }

            body * {
                visibility: hidden;
            }

            .print-hidden,
            #barcode-print > :not(.product-label-sheet) {
                display: none !important;
            }

            #barcode-print,
            #barcode-print * {
                visibility: visible;
            }

            #barcode-print {
                position: absolute;
                left: 0;
                top: 0;
                width: 80mm;
                margin: 0;
                padding: 0;
                border: 0 !important;
                box-shadow: none !important;
            }

            .product-label-sheet {
                display: grid !important;
                grid-template-columns: repeat(2, 29mm);
                width: 80mm;
                column-gap: 2mm;
                row-gap: 0;
                justify-content: center;
            }

            .product-label {
                box-sizing: border-box;
                width: 29mm;
                height: 12mm;
                overflow: hidden;
                padding: 0.8mm 1mm 0.6mm;
                text-align: center;
                break-inside: avoid;
                page-break-inside: avoid;
                font-family: Arial, Helvetica, sans-serif;
                color: #000;
            }

            .product-label__name {
                display: block;
                margin: 0;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
                font-size: 5pt;
                font-weight: 700;
                line-height: 1;
            }

            .product-label__price {
                display: block;
                margin: 0.2mm 0 0;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
                font-size: 4.5pt;
                font-weight: 700;
                line-height: 1;
            }

            .product-label__barcode {
                display: block;
                width: 25mm;
                height: 5mm;
                margin: 0.2mm auto 0;
                object-fit: fill;
            }

            .product-label__code {
                display: block;
                margin: 0.1mm 0 0;
                overflow: hidden;
                white-space: nowrap;
                text-overflow: ellipsis;
                font-size: 4pt;
                line-height: 1;
            }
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
                    <button type="button" onclick="window.print()" class="print-hidden rounded-lg border border-gray-200 px-4 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                        Cetak Label
                    </button>
                </div>

                <div class="product-label-sheet" aria-hidden="true">
                    @for ($i = 0; $i < 2; $i++)
                        <div class="product-label">
                            <span class="product-label__name">{{ $product->name }}</span>
                            <span class="product-label__price">Rp {{ number_format($product->price, 0, ',', '.') }}</span>
                            <img class="product-label__barcode" src="{{ $labelBarcodeUrl }}" alt="Barcode {{ $barcodeValue }}">
                            <span class="product-label__code">{{ $barcodeValue }}</span>
                        </div>
                    @endfor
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
</x-app-layout>
