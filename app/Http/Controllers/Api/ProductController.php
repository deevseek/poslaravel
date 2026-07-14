<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        Product::rebuildStoredSkusToEan13();

        $refundScope = $request->input('refund_scope');
        $stockScope = $request->input('stock_scope');
        $query = Product::with('category')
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
        $product->load([
            'category',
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

        $barcodeValue = $product->sku ?: Product::generateSkuForProductNumber((int) $product->id, $product->created_at ?: now());
        $barcodeType = 'ean13';
        $barcodeUrl = 'https://bwipjs-api.metafloor.com/?bcid=' . $barcodeType . '&scale=2&height=12&includetext&textxalign=center&paddingwidth=8&paddingheight=6&text=' . urlencode($barcodeValue);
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
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'regex:/^[0-9]{13}$/', 'unique:products,sku', $this->uniqueSkuProductNumberRule()],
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
        ]);

        $category = Category::findOrFail($validated['category_id']);
        $shouldGenerateSku = ! $request->filled('sku');

        if ($shouldGenerateSku) {
            $validated['sku'] = Product::generateSku($category);
        }

        $validated = $this->applyPricingRules($validated);

        $attempts = 0;

        while (true) {
            try {
                $product = Product::create($validated);
                break;
            } catch (QueryException $exception) {
                if ($shouldGenerateSku && $this->isUniqueConstraintViolation($exception) && $attempts < 3) {
                    $validated['sku'] = Product::generateSku($category);
                    $attempts++;
                    continue;
                }

                throw $exception;
            }
        }

        return response()->json(['data' => $product], 201);
    }

    public function update(Request $request, Product $product)
    {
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

                    if (Product::skuProductNumberExists($sku, (int) $product->id)) {
                        $fail('The sku product number has already been used.');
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
        ]);

        $payload = $this->applyPricingRulesForUpdate($product, $validated);

        if (array_key_exists('sku', $payload) && empty($payload['sku'])) {
            $payload['sku'] = $product->sku ?: Product::generateSku($product->category);
        }

        $product->update($payload);

        return response()->json(['data' => $product->fresh('category')]);
    }

    public function destroy(Product $product)
    {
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

        return $validated;
    }


    private function uniqueSkuProductNumberRule(?int $exceptProductId = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($exceptProductId): void {
            if ($value === null || $value === '') {
                return;
            }

            if (Product::skuProductNumberExists((string) $value, $exceptProductId)) {
                $fail('The sku product number has already been used.');
            }
        };
    }

    private function applyPricingRulesForUpdate(Product $product, array $validated): array
    {
        $pricingMode = $validated['pricing_mode'] ?? $product->pricing_mode;
        $costPrice = $validated['cost_price'] ?? $product->cost_price ?? 0;
        $margin = $validated['margin_percentage'] ?? $product->margin_percentage;

        if ($pricingMode === Product::PRICING_MODE_MANUAL) {
            $validated['margin_percentage'] = null;
        } elseif ($margin !== null) {
            $validated['price'] = Product::calculateSellingPrice(
                (float) $costPrice,
                (float) $margin
            );
        }

        return $validated;
    }

}
