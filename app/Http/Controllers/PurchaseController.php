<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\ProductSerialNumber;
use App\Models\Finance;
use App\Models\CashSession;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = Supplier::orderBy('name')->get();
        $query = Purchase::with(['supplier', 'items.product'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');

            $query->where(function ($builder) use ($search) {
                $builder->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.product', function ($productQuery) use ($search) {
                        $productQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('items.serialNumbers', function ($serialQuery) use ($search) {
                        $serialQuery->where('serial_number', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->input('payment_status'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('purchase_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('purchase_date', '<=', $request->input('date_to'));
        }

        $purchases = $query->paginate(10)->withQueryString();

        return view('purchases.index', compact('purchases', 'suppliers'));
    }

    public function create(): View
    {
        $suppliers = Supplier::orderBy('name')->get();
        $products = Product::orderBy('name')->get();

        return view('purchases.create', compact('suppliers', 'products'));
    }

    public function store(Request $request): RedirectResponse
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
            'items.*.pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'items.*.selling_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'items.*.retail_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'items.*.retail_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.retail_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'items.*.wholesale_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'items.*.wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.wholesale_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'items.*.serial_numbers_text' => ['nullable', 'string'],
        ]);

        $this->validatePurchaseSerialNumbers($validated['items']);

        DB::transaction(function () use ($validated) {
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

                foreach ($this->parseSerialNumbers($item['serial_numbers_text'] ?? null) as $serialNumber) {
                    ProductSerialNumber::create([
                        'product_id' => $purchaseItem->product_id,
                        'purchase_item_id' => $purchaseItem->id,
                        'serial_number' => $serialNumber,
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

                $this->syncProductPricingFromPurchaseItem($product, $item);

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
            } else {
                Finance::create([
                    'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
                    'type' => 'expense',
                    'category' => 'Hutang',
                    'nominal' => abs($purchase->total_amount),
                    'note' => 'Hutang Pembelian - ' . $purchase->invoice_number,
                    'recorded_at' => $purchase->purchase_date,
                    'impact_cash' => false,
                    'source' => 'purchase',
                    'reference_id' => $purchase->id,
                    'reference_type' => 'purchase',
                    'debt_direction' => 'out',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return redirect()->route('purchases.index')->with('success', 'Pembelian berhasil dicatat dan stok telah diperbarui.');
    }

    /** @return array<int, string> */
    private function parseSerialNumbers(?string $value): array
    {
        return collect(preg_split('/[\r\n,]+/', (string) $value))
            ->map(fn (string $serialNumber): string => trim($serialNumber))
            ->filter()
            ->values()
            ->all();
    }

    private function validatePurchaseSerialNumbers(array $items): void
    {
        $allSerialNumbers = collect();

        foreach ($items as $index => $item) {
            $serialNumbers = collect($this->parseSerialNumbers($item['serial_numbers_text'] ?? null));

            if ($serialNumbers->duplicates()->isNotEmpty()) {
                throw ValidationException::withMessages([
                    "items.{$index}.serial_numbers_text" => 'Setiap serial number harus unik dan tidak boleh diinput berulang.',
                ]);
            }

            if ($serialNumbers->count() > (int) $item['quantity']) {
                throw ValidationException::withMessages([
                    "items.{$index}.serial_numbers_text" => 'Jumlah serial number tidak boleh melebihi jumlah barang.',
                ]);
            }

            if ($serialNumbers->contains(fn (string $serialNumber): bool => mb_strlen($serialNumber) > 255)) {
                throw ValidationException::withMessages([
                    "items.{$index}.serial_numbers_text" => 'Serial number maksimal 255 karakter.',
                ]);
            }

            $allSerialNumbers = $allSerialNumbers->concat($serialNumbers);
        }

        if ($duplicate = $allSerialNumbers->duplicates()->first()) {
            throw ValidationException::withMessages([
                'items' => "Serial number {$duplicate} diinput lebih dari satu kali.",
            ]);
        }

        if ($used = ProductSerialNumber::whereIn('serial_number', $allSerialNumbers)->value('serial_number')) {
            throw ValidationException::withMessages([
                'items' => "Serial number {$used} sudah terdaftar.",
            ]);
        }
    }

    private function syncProductPricingFromPurchaseItem(Product $product, array $item): void
    {
        $costPrice = (float) ($product->cost_price ?? 0);

        $this->syncProductPriceTier(
            $product,
            'pricing_mode',
            'price',
            'margin_percentage',
            $item['pricing_mode'] ?? $product->pricing_mode ?? Product::PRICING_MODE_MANUAL,
            $item['selling_price'] ?? $product->price,
            $item['margin_percentage'] ?? $product->margin_percentage,
            $costPrice
        );

        $this->syncProductPriceTier(
            $product,
            'retail_pricing_mode',
            'retail_price',
            'retail_margin_percentage',
            $item['retail_pricing_mode'] ?? $product->retail_pricing_mode ?? Product::PRICING_MODE_MANUAL,
            $item['retail_price'] ?? $product->retail_price,
            $item['retail_margin_percentage'] ?? $product->retail_margin_percentage,
            $costPrice
        );

        $this->syncProductPriceTier(
            $product,
            'wholesale_pricing_mode',
            'wholesale_price',
            'wholesale_margin_percentage',
            $item['wholesale_pricing_mode'] ?? $product->wholesale_pricing_mode ?? Product::PRICING_MODE_MANUAL,
            $item['wholesale_price'] ?? $product->wholesale_price,
            $item['wholesale_margin_percentage'] ?? $product->wholesale_margin_percentage,
            $costPrice
        );
    }

    private function syncProductPriceTier(
        Product $product,
        string $modeAttribute,
        string $priceAttribute,
        string $marginAttribute,
        string $mode,
        mixed $manualPrice,
        mixed $marginPercentage,
        float $costPrice
    ): void {
        $product->{$modeAttribute} = $mode;

        if ($mode === Product::PRICING_MODE_PERCENTAGE) {
            $margin = (float) ($marginPercentage ?? 0);
            $product->{$marginAttribute} = $margin;
            $product->{$priceAttribute} = Product::calculateSellingPrice($costPrice, $margin);

            return;
        }

        $product->{$marginAttribute} = null;
        $product->{$priceAttribute} = (float) ($manualPrice ?? 0);
    }


    public function settleDebt(Request $request, Purchase $purchase): RedirectResponse
    {
        if ($purchase->payment_status !== Purchase::STATUS_DEBT) {
            return redirect()->route('purchases.index')->with('success', 'Pembelian ini sudah lunas.');
        }

        $validated = $request->validate([
            'recorded_at' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($purchase, $validated): void {
            $purchase->forceFill(['payment_status' => Purchase::STATUS_PAID])->save();

            $session = CashSession::active()->latest('opened_at')->first();
            $note = $validated['note'] ?? 'Pelunasan hutang pembelian - ' . $purchase->invoice_number;

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'expense',
                'category' => 'Pembelian',
                'nominal' => abs($purchase->total_amount),
                'note' => $note,
                'recorded_at' => $validated['recorded_at'],
                'source' => 'purchase',
                'reference_id' => $purchase->id,
                'reference_type' => 'purchase',
                'created_by' => auth()->id(),
            ]);


            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'expense',
                'category' => 'Hutang',
                'nominal' => -abs($purchase->total_amount),
                'note' => 'Pengurang Hutang Pembelian - ' . $purchase->invoice_number,
                'recorded_at' => $validated['recorded_at'],
                'impact_cash' => false,
                'source' => 'purchase',
                'reference_id' => $purchase->id,
                'reference_type' => 'purchase',
                'debt_direction' => 'out',
                'created_by' => auth()->id(),
            ]);
        });

        return redirect()->route('purchases.index')->with('success', 'Hutang pembelian berhasil dilunasi.');
    }

    public function destroy(Purchase $purchase): RedirectResponse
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
                        !is_null($product->margin_percentage)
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

        return redirect()->route('purchases.index')->with('success', 'Pembelian berhasil dihapus.');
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
