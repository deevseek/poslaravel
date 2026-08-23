<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\ProductSerialNumber;
use App\Models\Finance;
use App\Models\CashSession;
use App\Models\Setting;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    // GET /api/v1/purchases
    public function index(Request $request): JsonResponse
    {
        $query = Purchase::with(['supplier', 'items.product', 'items.serialNumbers'])->latest();

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where('invoice_number', 'like', "%{$search}%")
                ->orWhere('notes', 'like', "%{$search}%")
                ->orWhereHas('supplier', function ($supplierQuery) use ($search): void {
                    $supplierQuery->where('name', 'like', "%{$search}%");
                });
        }

        $perPage = $request->integer('per_page', 15);
        $purchases = $query->paginate($perPage);

        return response()->json([
            'data' => $purchases->items(),
            'meta' => [
                'current_page' => $purchases->currentPage(),
                'last_page' => $purchases->lastPage(),
                'per_page' => $purchases->perPage(),
                'total' => $purchases->total(),
                'from' => $purchases->firstItem(),
                'to' => $purchases->lastItem(),
            ],
            'links' => [
                'first' => $purchases->url(1),
                'last' => $purchases->url($purchases->lastPage()),
                'prev' => $purchases->previousPageUrl(),
                'next' => $purchases->nextPageUrl(),
            ],
        ]);
    }

    // GET /api/v1/purchases/{id}
    public function show(Purchase $purchase): JsonResponse
    {
        $purchase->load(['supplier', 'items.product', 'items.serialNumbers']);

        return response()->json(['data' => $purchase]);
    }

    // POST /api/v1/purchases
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'invoice_number' => ['nullable', 'string', 'max:255', 'unique:purchases,invoice_number'],
            'purchase_date' => ['required', 'date'],
            'payment_status' => ['required', 'in:' . implode(',', [Purchase::STATUS_PAID, Purchase::STATUS_DEBT])],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.serial_numbers' => ['nullable', 'array'],
            'items.*.serial_numbers.*' => ['required', 'string', 'max:255', 'distinct', 'unique:product_serial_numbers,serial_number'],
        ]);

        foreach ($validated['items'] as $index => $item) {
            if (count($item['serial_numbers'] ?? []) > (int) $item['quantity']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    "items.{$index}.serial_numbers" => 'Jumlah serial number tidak boleh melebihi jumlah barang.',
                ]);
            }
        }

        $purchase = DB::transaction(function () use ($validated) {
            $items = collect($validated['items'])->map(function ($item) {
                $quantity = (int) $item['quantity'];
                $price = (float) $item['price'];

                return array_merge($item, [
                    'quantity' => $quantity,
                    'price' => $price,
                    'subtotal' => $quantity * $price,
                ]);
            });

            $purchase = Purchase::create([
                'supplier_id' => $validated['supplier_id'],
                'invoice_number' => $this->resolveInvoiceNumber($validated['invoice_number'] ?? null),
                'purchase_date' => $validated['purchase_date'],
                'payment_status' => $validated['payment_status'],
                'total_amount' => $items->sum('subtotal'),
                'notes' => $validated['notes'] ?? null,
            ]);

            $items->each(function ($item) use ($purchase) {
                $purchaseItem = PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'price' => $item['price'],
                    'subtotal' => $item['subtotal'],
                    'applied_to_stock' => false,
                ]);

                foreach ($item['serial_numbers'] ?? [] as $serialNumber) {
                    ProductSerialNumber::create([
                        'product_id' => $purchaseItem->product_id,
                        'purchase_item_id' => $purchaseItem->id,
                        'serial_number' => trim($serialNumber),
                    ]);
                }

                if ($purchaseItem->applied_to_stock) {
                    return;
                }

                $product = Product::lockForUpdate()->findOrFail($item['product_id']);
                $currentStock = (int) $product->stock;
                $currentCostPrice = (float) ($product->cost_price ?? 0);
                $newStockTotal = $currentStock + $purchaseItem->quantity;
                $newCostPrice = $newStockTotal > 0
                    ? (($currentStock * $currentCostPrice) + ($purchaseItem->quantity * $purchaseItem->price)) / $newStockTotal
                    : $purchaseItem->price;

                $product->cost_price = round($newCostPrice, 2);
                $product->avg_cost = $product->cost_price;

                if (
                    $product->pricing_mode === Product::PRICING_MODE_PERCENTAGE &&
                    ! is_null($product->margin_percentage)
                ) {
                    $product->price = Product::calculateSellingPrice(
                        (float) $product->cost_price,
                        (float) $product->margin_percentage
                    );
                }

                $product->save();

                StockMovement::create([
                    'product_id' => $purchaseItem->product_id,
                    'type' => StockMovement::TYPE_IN,
                    'source' => 'purchase',
                    'reference' => $purchase->id,
                    'quantity' => $purchaseItem->quantity,
                    'note' => 'Pembelian Supplier - ' . $purchase->invoice_number,
                ]);

                $purchaseItem->forceFill(['applied_to_stock' => true])->save();
            });

            if ($purchase->payment_status === Purchase::STATUS_PAID) {
                $session = CashSession::active()->latest('opened_at')->first();

                Finance::create([
                    'cash_session_id' => $session?->id,
                    'type' => 'expense',
                    'category' => 'Pembelian',
                    'nominal' => abs($purchase->total_amount),
                    'note' => 'Pembelian Supplier - ' . $purchase->invoice_number . ' (Lunas)',
                    'recorded_at' => $purchase->purchase_date,
                    'source' => 'purchase',
                    'reference_id' => $purchase->id,
                    'reference_type' => 'purchase',
                    'created_by' => auth()->id(),
                ]);
            }

            return $purchase;
        });

        $purchase->load(['supplier', 'items.product', 'items.serialNumbers']);

        return response()->json(['data' => $purchase], 201);
    }

    // PATCH /api/v1/purchases/{id}
    public function update(Request $request, Purchase $purchase): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['sometimes', 'exists:suppliers,id'],
            'purchase_date' => ['sometimes', 'date'],
            'payment_status' => ['sometimes', 'in:' . implode(',', [Purchase::STATUS_PAID, Purchase::STATUS_DEBT])],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        $purchase->update($validated);
        $purchase->load(['supplier', 'items.product']);

        return response()->json(['data' => $purchase]);
    }

    // DELETE /api/v1/purchases/{id}
    public function destroy(Purchase $purchase): JsonResponse
    {
        DB::transaction(function () use ($purchase) {
            $purchase->load('items');

            $appliedItems = $purchase->items->where('applied_to_stock', true);

            $appliedItems
                ->groupBy('product_id')
                ->each(function ($groupedItems, $productId): void {
                    $product = Product::lockForUpdate()->findOrFail($productId);

                    $currentStock = (int) $product->stock;
                    $currentCostPrice = (float) ($product->cost_price ?? 0);
                    $totalQty = $groupedItems->sum('quantity');
                    $totalCost = $groupedItems->sum(function ($item) {
                        return $item->quantity * $item->price;
                    });

                    $newStockTotal = $currentStock - $totalQty;
                    $newCostPrice = $newStockTotal > 0
                        ? (($currentStock * $currentCostPrice) - $totalCost) / $newStockTotal
                        : 0;

                    $product->cost_price = round(max(0, $newCostPrice), 2);
                    $product->avg_cost = $product->cost_price;

                    if (
                        $product->pricing_mode === Product::PRICING_MODE_PERCENTAGE &&
                        ! is_null($product->margin_percentage)
                    ) {
                        $product->price = Product::calculateSellingPrice(
                            (float) $product->cost_price,
                            (float) $product->margin_percentage
                        );
                    }

                    $product->save();
                });

            if ($appliedItems->isNotEmpty()) {
                StockMovement::where('source', 'purchase')
                    ->where('reference', $purchase->id)
                    ->get()
                    ->each
                    ->delete();
            }

            Finance::where('source', 'purchase')
                ->where('reference_id', $purchase->id)
                ->where('reference_type', 'purchase')
                ->delete();

            $purchase->items()->delete();
            $purchase->delete();
        });

        return response()->json(['message' => 'Pembelian berhasil dihapus.']);
    }

    protected function resolveInvoiceNumber(?string $invoiceNumber): string
    {
        $invoiceNumber = trim((string) $invoiceNumber);

        if ($invoiceNumber !== '') {
            return $invoiceNumber;
        }

        return $this->generateInvoiceNumber();
    }

    protected function generateInvoiceNumber(): string
    {
        $prefix = Setting::getValue(Setting::TRANSACTION_PREFIX, 'PB');
        $date = now()->format('Ymd');
        $padding = (int) Setting::getValue(Setting::TRANSACTION_PADDING, 4);
        $base = $prefix . '-' . $date . '-';

        $latestInvoice = Purchase::where('invoice_number', 'like', $base . '%')
            ->orderByDesc('invoice_number')
            ->value('invoice_number');

        $nextNumber = 1;

        if ($latestInvoice) {
            $latestSequence = (int) substr($latestInvoice, strlen($base));
            $nextNumber = $latestSequence + 1;
        }

        do {
            $invoiceNumber = $base . str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (Purchase::where('invoice_number', $invoiceNumber)->exists());

        return $invoiceNumber;
    }
}
