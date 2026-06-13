@php
    $modeManual = \App\Models\Product::PRICING_MODE_MANUAL;
    $modePercentage = \App\Models\Product::PRICING_MODE_PERCENTAGE;
    $tiers = [
        ['label' => 'Harga Jual', 'mode' => 'pricing_mode', 'price' => 'selling_price', 'margin' => 'margin_percentage'],
        ['label' => 'Harga Jual Pedagang Kecil', 'mode' => 'retail_pricing_mode', 'price' => 'retail_price', 'margin' => 'retail_margin_percentage'],
        ['label' => 'Harga Jual Pedagang Besar', 'mode' => 'wholesale_pricing_mode', 'price' => 'wholesale_price', 'margin' => 'wholesale_margin_percentage'],
    ];
@endphp

<div class="mt-3 rounded-lg bg-gray-50 p-3" data-pricing-fields>
    <p class="text-sm font-semibold text-gray-800">Sinkron Harga Produk</p>
    <p class="text-xs text-gray-500">Harga dan metode di bawah akan memperbarui data produk setelah pembelian disimpan.</p>
    <div class="mt-3 grid gap-3 md:grid-cols-3">
        @foreach ($tiers as $tier)
            <div class="rounded-lg border border-gray-200 bg-white p-3" data-price-tier>
                <label class="block text-sm font-medium text-gray-700">{{ $tier['label'] }}</label>
                <select name="items[{{ $index }}][{{ $tier['mode'] }}]" class="mt-2 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" data-tier-mode="{{ $tier['mode'] }}">
                    <option value="{{ $modeManual }}" @selected(($item[$tier['mode']] ?? $modeManual) === $modeManual)>Manual</option>
                    <option value="{{ $modePercentage }}" @selected(($item[$tier['mode']] ?? $modeManual) === $modePercentage)>Persentase</option>
                </select>
                <input type="number" step="0.01" min="0" name="items[{{ $index }}][{{ $tier['price'] }}]" value="{{ $item[$tier['price']] ?? '' }}" placeholder="Harga manual" class="mt-2 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" data-tier-price="{{ $tier['price'] }}">
                <input type="number" step="0.01" min="0" name="items[{{ $index }}][{{ $tier['margin'] }}]" value="{{ $item[$tier['margin']] ?? '' }}" placeholder="Margin %" class="mt-2 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" data-tier-margin="{{ $tier['margin'] }}">
            </div>
        @endforeach
    </div>
</div>
