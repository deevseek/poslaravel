<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSerialNumber;
use App\Models\StockMovement;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('inventory.view', Product::class);

        $refundScope = $request->input('refund_scope');
        $stockScope = $request->input('stock_scope');
        $query = Product::with('category')
            ->with('serialNumbers')
            ->withCount(['stockMovements as warranty_refund_service_count' => function ($query) {
                $query->where('type', StockMovement::TYPE_IN)
                    ->where('note', 'like', 'Refund sparepart garansi%')
                    ->select(DB::raw('COUNT(DISTINCT reference)'));
            }])
            ->withSum(['stockMovements as warranty_refund_quantity' => function ($query) {
                $query->where('type', StockMovement::TYPE_IN)
                    ->where('note', 'like', 'Refund sparepart garansi%');
            }], 'quantity');

        if ($request->filled('search')) {
            $search = mb_strtolower(trim((string) $request->input('search')));
            $query->where(function ($query) use ($search): void {
                $like = "%{$search}%";
                $query->whereRaw('LOWER(name) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(sku) LIKE ?', [$like]);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($stockScope === 'out_of_stock') {
            $query->where('stock', '<=', 0);
        }

        if ($refundScope === 'warranty_refund') {
            $query->whereHas('stockMovements', function ($builder): void {
                $builder->where('type', StockMovement::TYPE_IN)
                    ->where('note', 'like', 'Refund sparepart garansi%');
            });
        }

        $perPage = $request->integer('per_page', 15);
        $products = $query->latest()->paginate($perPage);

        return response()->json([
            'data' => $products->items(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
            'links' => [
                'first' => $products->url(1),
                'last' => $products->url($products->lastPage()),
                'prev' => $products->previousPageUrl(),
                'next' => $products->nextPageUrl(),
            ],
        ]);
    }

    public function show(Product $product)
    {
        Gate::authorize('inventory.view', Product::class);

        $product->load([
            'category',
            'serialNumbers',
            'stockMovements' => function ($query) {
                $query->latest()->take(5);
            },
        ]);

        $warrantyRefundCount = (int) $product->stockMovements()
            ->where('type', StockMovement::TYPE_IN)
            ->where('note', 'like', 'Refund sparepart garansi%')
            ->distinct('reference')
            ->count('reference');

        $warrantyRefundQty = (int) $product->stockMovements()
            ->where('type', StockMovement::TYPE_IN)
            ->where('note', 'like', 'Refund sparepart garansi%')
            ->sum('quantity');

        $barcodeValue = Product::barcodeEan13Value($product->sku, (int) $product->id, $product->created_at ?: now());
        $barcodeUrl = Product::ean13SvgDataUri($barcodeValue);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($barcodeValue);

        return response()->json([
            'data' => $product,
            'meta' => [
                'barcode_value' => $barcodeValue,
                'barcode_url' => $barcodeUrl,
                'qr_url' => $qrUrl,
                'warranty_refund_service_count' => $warrantyRefundCount,
                'warranty_refund_quantity' => $warrantyRefundQty,
            ],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('inventory.create', Product::class);

        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'cost_price' => [
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf($request->input('pricing_mode') === Product::PRICING_MODE_PERCENTAGE),
                Rule::when($request->input('pricing_mode') === Product::PRICING_MODE_PERCENTAGE, ['gt:0']),
            ],
            'price' => ['required_if:pricing_mode,' . Product::PRICING_MODE_MANUAL, 'nullable', 'numeric', 'min:0'],
            'pricing_mode' => ['required', 'in:' . implode(',', [Product::PRICING_MODE_MANUAL, Product::PRICING_MODE_PERCENTAGE])],
            'margin_percentage' => ['required_if:pricing_mode,' . Product::PRICING_MODE_PERCENTAGE, 'nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'serial_numbers_text' => ['nullable', 'string'],
            'wholesale_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_margin_percentage' => ['required_if:wholesale_pricing_mode,'.Product::PRICING_MODE_PERCENTAGE, 'nullable', 'numeric', 'min:0'],
            'retail_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'retail_price' => ['nullable', 'numeric', 'min:0'],
            'retail_margin_percentage' => ['required_if:retail_pricing_mode,'.Product::PRICING_MODE_PERCENTAGE, 'nullable', 'numeric', 'min:0'],
        ]);

        $category = Category::findOrFail($validated['category_id']);
        $validated['sku'] = Product::generateSku($category);

        $validated = $this->applyPricingRules($validated);

        $this->validateSerialNumbers((string) ($validated['serial_numbers_text'] ?? ''));

        $attempts = 0;

        while (true) {
            try {
                $product = Product::create($validated);
                break;
            } catch (QueryException $exception) {
                if ($this->isUniqueConstraintViolation($exception) && $attempts < 3) {
                    $validated['sku'] = Product::generateSku($category);
                    $attempts++;
                    continue;
                }

                throw $exception;
            }
        }

        $this->syncSerialNumbers($product, (string) ($validated['serial_numbers_text'] ?? ''));

        $product->load('serialNumbers');

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, Product $product)
    {
        Gate::authorize('inventory.update', Product::class);

        $validated = $request->validate([
            'category_id' => ['sometimes', 'exists:categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'sku' => [
                'sometimes',
                'nullable',
                'unique:products,sku,' . $product->id,
                function (string $attribute, mixed $value, \Closure $fail) use ($product): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    $sku = (string) $value;
                    $isCurrentLegacySku = $sku === (string) $product->sku
                        && ! preg_match('/^[0-9]{13}$/', (string) $product->sku);

                    if ($isCurrentLegacySku) {
                        return;
                    }

                    if (! preg_match('/^[0-9]{13}$/', $sku)) {
                        $fail('The sku field format is invalid.');
                        return;
                    }

                    if (! Product::hasValidEan13CheckDigit($sku)) {
                        $fail('The sku field must use a valid EAN-13 check digit.');
                    }
                },
            ],
            'cost_price' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                Rule::requiredIf($request->input('pricing_mode') === Product::PRICING_MODE_PERCENTAGE),
                Rule::when($request->input('pricing_mode') === Product::PRICING_MODE_PERCENTAGE, ['gt:0']),
            ],
            'price' => ['required_if:pricing_mode,' . Product::PRICING_MODE_MANUAL, 'nullable', 'numeric', 'min:0'],
            'pricing_mode' => ['sometimes', 'in:' . implode(',', [Product::PRICING_MODE_MANUAL, Product::PRICING_MODE_PERCENTAGE])],
            'margin_percentage' => ['required_if:pricing_mode,' . Product::PRICING_MODE_PERCENTAGE, 'nullable', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'integer', 'min:0'],
            'warranty_days' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'description' => ['sometimes', 'nullable', 'string'],
            'serial_numbers_text' => ['sometimes', 'nullable', 'string'],
            'wholesale_pricing_mode' => ['sometimes', 'required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'wholesale_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'wholesale_margin_percentage' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'retail_pricing_mode' => ['sometimes', 'required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'retail_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'retail_margin_percentage' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]);

        $serialNumbersText = array_key_exists('serial_numbers_text', $validated)
            ? (string) $validated['serial_numbers_text']
            : null;

        if ($serialNumbersText !== null) {
            $this->validateSerialNumbers($serialNumbersText, $product->id);
        }

        $payload = $this->applyPricingRulesForUpdate($product, $validated);

        if (array_key_exists('sku', $payload) && empty($payload['sku'])) {
            $payload['sku'] = $product->sku ?: Product::generateSku($product->category);
        }

        $product->update($payload);

        if ($serialNumbersText !== null) {
            $this->syncSerialNumbers($product, $serialNumbersText);
        }

        $product->load('serialNumbers');

        return response()->json(['data' => $product->fresh(['category', 'serialNumbers'])]);
    }

    public function destroy(Product $product)
    {
        Gate::authorize('inventory.delete', Product::class);

        $product->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function isUniqueConstraintViolation(QueryException $exception): bool
    {
        return $exception->getCode() === '23000';
    }

    private function applyPricingRules(array $validated): array
    {
        $validated['cost_price'] = $validated['cost_price'] ?? 0;

        if ($validated['pricing_mode'] === Product::PRICING_MODE_MANUAL) {
            $validated['margin_percentage'] = null;
        } else {
            $validated['price'] = Product::calculateSellingPrice(
                (float) $validated['cost_price'],
                (float) $validated['margin_percentage']
            );
        }

        $validated = $this->applyTierPricingRules($validated, 'wholesale');
        $validated = $this->applyTierPricingRules($validated, 'retail');

        return $validated;
    }

    private function applyTierPricingRules(array $data, string $prefix): array
    {
        $modeKey = "{$prefix}_pricing_mode";
        $priceKey = "{$prefix}_price";
        $marginKey = "{$prefix}_margin_percentage";
        $mode = $data[$modeKey] ?? Product::PRICING_MODE_MANUAL;

        $data[$modeKey] = $mode;

        if ($mode === Product::PRICING_MODE_PERCENTAGE) {
            $data[$priceKey] = Product::calculateSellingPrice(
                (float) ($data['cost_price'] ?? 0),
                (float) ($data[$marginKey] ?? 0)
            );
        } else {
            $data[$marginKey] = null;
        }

        return $data;
    }

    private function applyPricingRulesForUpdate(Product $product, array $validated): array
    {
        $pricingMode = $validated['pricing_mode'] ?? $product->pricing_mode;
        $costPrice = $validated['cost_price'] ?? $product->cost_price ?? 0;
        $margin = $validated['margin_percentage'] ?? $product->margin_percentage;

        if ($pricingMode === Product::PRICING_MODE_MANUAL) {
            if (array_key_exists('margin_percentage', $validated)) {
                $validated['margin_percentage'] = null;
            }
        } elseif ($margin !== null) {
            $validated['price'] = Product::calculateSellingPrice(
                (float) $costPrice,
                (float) $margin
            );
        }

        $validated = $this->applyTierPricingRulesForUpdate($product, $validated, 'wholesale');
        $validated = $this->applyTierPricingRulesForUpdate($product, $validated, 'retail');

        return $validated;
    }

    private function applyTierPricingRulesForUpdate(Product $product, array $validated, string $prefix): array
    {
        $modeKey = "{$prefix}_pricing_mode";
        $priceKey = "{$prefix}_price";
        $marginKey = "{$prefix}_margin_percentage";
        $mode = $validated[$modeKey] ?? $product->{$modeKey} ?? Product::PRICING_MODE_MANUAL;
        $margin = $validated[$marginKey] ?? $product->{$marginKey};

        if ($mode === Product::PRICING_MODE_PERCENTAGE) {
            $validated[$modeKey] = $mode;
            if ($margin !== null) {
                $validated[$marginKey] = $margin;
            }
            $validated[$priceKey] = Product::calculateSellingPrice(
                (float) ($validated['cost_price'] ?? $product->cost_price ?? 0),
                (float) $margin
            );
        } else {
            if (array_key_exists($modeKey, $validated)) {
                $validated[$modeKey] = $mode;
            }
            if (array_key_exists($marginKey, $validated)) {
                $validated[$marginKey] = null;
            }
        }

        return $validated;
    }

    private function syncSerialNumbers(Product $product, string $serialNumbersText): void
    {
        $serialNumbers = $this->validateSerialNumbers($serialNumbersText, $product->id);

        $existing = $product->serialNumbers()->get();
        $keep = $serialNumbers->intersect($existing->pluck('serial_number'))->all();

        $product->serialNumbers()->whereNotIn('serial_number', $keep)->delete();

        foreach ($serialNumbers as $serialNumber) {
            if (! $existing->contains('serial_number', $serialNumber)) {
                ProductSerialNumber::create([
                    'product_id' => $product->id,
                    'serial_number' => $serialNumber,
                ]);
            }
        }
    }

    private function validateSerialNumbers(string $serialNumbersText, ?int $excludeProductId = null): Collection
    {
        $serialNumbers = collect(preg_split('/[\r\n,]+/', $serialNumbersText))
            ->map(fn (string $serialNumber): string => trim($serialNumber))
            ->filter()
            ->values();

        if ($serialNumbers->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'serial_numbers_text' => 'Setiap serial number harus unik dan tidak boleh diinput berulang.',
            ]);
        }

        if ($serialNumbers->contains(fn (string $serialNumber): bool => mb_strlen($serialNumber) > 255)) {
            throw ValidationException::withMessages([
                'serial_numbers_text' => 'Serial number maksimal 255 karakter.',
            ]);
        }

        $usedSerialNumber = ProductSerialNumber::query()
            ->whereIn('serial_number', $serialNumbers)
            ->when($excludeProductId !== null, fn ($query) => $query->where('product_id', '!=', $excludeProductId))
            ->value('serial_number');

        if ($usedSerialNumber) {
            throw ValidationException::withMessages([
                'serial_numbers_text' => "Serial number {$usedSerialNumber} sudah digunakan produk lain.",
            ]);
        }

        return $serialNumbers;
    }

}
