<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\CsvXlsxImportTrait;
use App\Models\Category;
use App\Models\Finance;
use App\Models\Product;
use App\Models\ProductSerialNumber;
use App\Models\StockMovement;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    use CsvXlsxImportTrait;

    public function index(): View
    {
        $search = request('search');
        $refundScope = request('refund_scope');
        $stockScope = request('stock_scope');
        $page = request('page', 1);

        // Reset page to 1 if search or filter is applied, otherwise store current page
        if ($search || $refundScope || $stockScope) {
            session(['products_page' => 1]);
        } else {
            session(['products_page' => $page]);
        }

        $products = Product::with('category')
            ->withCount(['stockMovements as warranty_refund_service_count' => function ($query) {
                $query->where('type', StockMovement::TYPE_IN)
                    ->where('note', 'like', 'Refund sparepart garansi%')
                    ->select(DB::raw('COUNT(DISTINCT reference)'));
            }])
            ->withSum(['stockMovements as warranty_refund_quantity' => function ($query) {
                $query->where('type', StockMovement::TYPE_IN)
                    ->where('note', 'like', 'Refund sparepart garansi%');
            }], 'quantity')
            ->when($search, function ($query) use ($search) {
                $like = '%' . mb_strtolower(trim($search)) . '%';
                $query->where(function ($builder) use ($like): void {
                    $builder->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw('LOWER(sku) LIKE ?', [$like])
                        ->orWhereHas('serialNumbers', function ($serialQuery) use ($like): void {
                            $serialQuery->whereRaw('LOWER(serial_number) LIKE ?', [$like]);
                        });
                });
            })
            ->when($stockScope === 'out_of_stock', function ($query) {
                $query->where('stock', '<=', 0);
            })
            ->when($refundScope === 'warranty_refund', function ($query) {
                $query->whereHas('stockMovements', function ($builder) {
                    $builder->where('type', StockMovement::TYPE_IN)
                        ->where('note', 'like', 'Refund sparepart garansi%');
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('products.index', compact('products', 'refundScope', 'stockScope'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();
        return view('products.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'wholesale_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'retail_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'retail_price' => ['nullable', 'numeric', 'min:0'],
            'retail_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'serial_numbers_text' => ['nullable', 'string'],
        ]);

        $serialNumbers = $this->validateSerialNumbers($request);
        unset($validated['serial_numbers_text']);

        $validated = $this->applyPricingRules($validated);

        $category = Category::findOrFail($validated['category_id']);
        $validated['sku'] = Product::generateSku($category);

        DB::transaction(function () use ($validated, $serialNumbers): void {
            $product = Product::create($validated);
            $product->serialNumbers()->createMany(array_map(
                fn (string $serialNumber): array => ['serial_number' => $serialNumber],
                $serialNumbers
            ));
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load('serialNumbers');
        $categories = Category::orderBy('name')->get();
        $page = session('products_page', 1);
        return view('products.edit', compact('product', 'categories', 'page'));
    }

    public function show(Product $product): View
    {
        $product->load([
            'category',
            'serialNumbers.purchaseItem.purchase',
            'stockMovements' => function ($query) {
                $query->latest()->take(5);
            },
        ]);

        $warrantyRefundMovements = $product->stockMovements()
            ->where('type', StockMovement::TYPE_IN)
            ->where('note', 'like', 'Refund sparepart garansi%')
            ->latest()
            ->take(5)
            ->get();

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
        $labelBarcodeUrl = Product::ean13SvgDataUri($barcodeValue, 3, 48, false);
        $qrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($barcodeValue);

        return view('products.show', compact('product', 'barcodeUrl', 'labelBarcodeUrl', 'qrUrl', 'barcodeValue', 'warrantyRefundMovements', 'warrantyRefundCount', 'warrantyRefundQty'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'sku' => [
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
                        $fail('SKU harus berupa 13 digit angka (EAN-13).');
                        return;
                    }

                    if (! Product::hasValidEan13CheckDigit($sku)) {
                        $fail('SKU harus menggunakan check digit EAN-13 yang valid.');
                    }
                },
            ],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'wholesale_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'wholesale_price' => ['nullable', 'numeric', 'min:0'],
            'wholesale_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'retail_pricing_mode' => ['required', Rule::in([
                Product::PRICING_MODE_MANUAL,
                Product::PRICING_MODE_PERCENTAGE,
            ])],
            'retail_price' => ['nullable', 'numeric', 'min:0'],
            'retail_margin_percentage' => ['nullable', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'serial_numbers_text' => ['nullable', 'string'],
        ]);

        $serialNumbers = $this->validateSerialNumbers($request, $product);
        unset($validated['serial_numbers_text']);

        // Extract page from validated data
        $page = (int) ($validated['page'] ?? session('products_page', 1));
        unset($validated['page']);

        $validated = $this->applyPricingRules($validated);

        if (empty($validated['sku'])) {
            $validated['sku'] = $product->sku ?: Product::generateSku($product->category);
        }

        DB::transaction(function () use ($product, $validated, $serialNumbers): void {
            $product->update($validated);
            $product->serialNumbers()->whereNotIn('serial_number', $serialNumbers)->delete();
            foreach ($serialNumbers as $serialNumber) {
                $product->serialNumbers()->firstOrCreate(['serial_number' => $serialNumber]);
            }
        });

        return redirect()
            ->route('products.index', ['page' => $page])
            ->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        try {
            $productName = $product->name;
            
            // Hitung jumlah data yang akan dihapus
            $stockMovementCount = StockMovement::where('product_id', $product->id)->count();
            $financeCount = Finance::where('reference_type', 'Product')
                ->where('reference_id', $product->id)
                ->count();
            
            // Hapus produk (cascade delete akan terjadi otomatis via model event)
            $product->delete();
            
            $message = "Produk '{$productName}' berhasil dihapus.";
            if ($stockMovementCount > 0 || $financeCount > 0) {
                $deleted = [];
                if ($stockMovementCount > 0) {
                    $deleted[] = "{$stockMovementCount} pergerakan stok";
                }
                if ($financeCount > 0) {
                    $deleted[] = "{$financeCount} data keuangan";
                }
                $message .= " Data terkait yang dihapus: " . implode(', ', $deleted) . '.';
            }
            
            return redirect()
                ->route('products.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            Log::error('Product deletion failed: ' . $e->getMessage());
            return redirect()
                ->route('products.index')
                ->with('error', 'Gagal menghapus produk. Silakan coba lagi.');
        }
    }

    /**
     * ================= IMPORT CSV / XLSX / XLS =================
     */

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = $this->readSpreadsheetFile($request->file('csv'));
        } catch (\Throwable $e) {
            return redirect()
                ->route('products.index')
                ->with('csv_errors', ['Gagal membaca file: ' . $e->getMessage()]);
        }

        if (empty($rows)) {
            return redirect()
                ->route('products.index')
                ->with('csv_errors', ['File kosong atau tidak memiliki data.']);
        }

        /** HEADER */
        $headerRow = $rows[0] ?? null;
        if (!is_array($headerRow)) {
            return redirect()
                ->route('products.index')
                ->with('csv_errors', ['Header tidak valid.']);
        }

        $headerMap = $this->mapCsvHeaders($headerRow);
        $required = ['name', 'category', 'stock'];

        if ($missing = array_diff($required, $headerMap)) {
            return redirect()
                ->route('products.index')
                ->with('csv_errors', ['Kolom wajib: ' . implode(', ', $missing)]);
        }

        /** DATA */
        $errors = [];
        $created = 0;
        $updated = 0;
        $rowNumber = 1;

        foreach (array_slice($rows, 1) as $row) {
            $rowNumber++;

            if (!is_array($row)) continue;

            $data = $this->extractCsvRow($headerMap, $row);
            if ($this->isEmptyRow($data)) continue;

            $data['pricing_mode'] = $this->normalizePricingMode($data['pricing_mode'] ?? null);

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:255'],
                'sku' => ['nullable', 'regex:/^[0-9]{13}$/'],
                'cost_price' => ['nullable', 'numeric', 'min:0'],
                'price' => ['nullable', 'numeric', 'min:0'],
                'pricing_mode' => ['required', Rule::in([
                    Product::PRICING_MODE_MANUAL,
                    Product::PRICING_MODE_PERCENTAGE,
                ])],
                'margin_percentage' => ['nullable', 'numeric', 'min:0'],
                'wholesale_pricing_mode' => ['nullable', Rule::in([
                    Product::PRICING_MODE_MANUAL,
                    Product::PRICING_MODE_PERCENTAGE,
                ])],
                'wholesale_price' => ['nullable', 'numeric', 'min:0'],
                'wholesale_margin_percentage' => ['nullable', 'numeric', 'min:0'],
                'retail_pricing_mode' => ['nullable', Rule::in([
                    Product::PRICING_MODE_MANUAL,
                    Product::PRICING_MODE_PERCENTAGE,
                ])],
                'retail_price' => ['nullable', 'numeric', 'min:0'],
                'retail_margin_percentage' => ['nullable', 'numeric', 'min:0'],
                'stock' => ['required', 'integer', 'min:0'],
                'warranty_days' => ['nullable', 'integer', 'min:0'],
                'description' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());
                continue;
            }

            $validated = $validator->validated();

            if (! empty($validated['sku'])) {
                $existingProductForSku = Product::where('sku', $validated['sku'])->first();

                if (! $existingProductForSku && Product::skuProductNumberExists($validated['sku'])) {
                    $errors[] = "Baris {$rowNumber}: Nomor produk pada SKU sudah digunakan produk lain.";
                    continue;
                }
            }

            $category = Category::firstOrCreate(['name' => $validated['category']]);

            $payload = [
                'category_id' => $category->id,
                'name' => $validated['name'],
                'sku' => $validated['sku'] ?? null,
                'cost_price' => $validated['cost_price'] ?? 0,
                'price' => $validated['price'] ?? null,
                'pricing_mode' => $validated['pricing_mode'],
                'margin_percentage' => $validated['margin_percentage'] ?? null,
                'wholesale_pricing_mode' => $validated['wholesale_pricing_mode'] ?? Product::PRICING_MODE_MANUAL,
                'wholesale_price' => $validated['wholesale_price'] ?? null,
                'wholesale_margin_percentage' => $validated['wholesale_margin_percentage'] ?? null,
                'retail_pricing_mode' => $validated['retail_pricing_mode'] ?? Product::PRICING_MODE_MANUAL,
                'retail_price' => $validated['retail_price'] ?? null,
                'retail_margin_percentage' => $validated['retail_margin_percentage'] ?? null,
                'stock' => $validated['stock'],
                'warranty_days' => $validated['warranty_days'] ?? null,
                'description' => $validated['description'] ?? null,
            ];

            $payload = $this->applyPricingRules($payload);

            if (!empty($payload['sku'])) {
                $product = Product::where('sku', $payload['sku'])->first();
                if ($product) {
                    $oldPrice = $product->cost_price;
                    $oldStock = $product->stock;
                    $product->update($payload);
                    // Sinkronkan pergerakan stok jika stok berubah
                    if ((int)$oldStock !== (int)$payload['stock']) {
                        try {
                            $this->syncStockMovement($product, $oldStock, $payload['stock']);
                        } catch (\Exception $e) {
                            \Log::error("Stock movement sync failed for product {$product->id}: " . $e->getMessage());
                        }
                    }
                    $updated++;
                    continue;
                }
            }

            if (empty($payload['sku'])) {
                $payload['sku'] = Product::generateSku($category);
            }

            try {
                $product = Product::create($payload);
                // Sinkronkan pergerakan stok untuk produk baru
                if ($product->stock > 0) {
                    try {
                        $this->syncStockMovement($product, 0, $product->stock);
                    } catch (\Exception $e) {
                        \Log::error("Stock movement sync failed for product {$product->id}: " . $e->getMessage());
                    }
                }
                $created++;
            } catch (QueryException $e) {
                $errors[] = "Baris {$rowNumber}: Gagal menyimpan produk.";
                \Log::error("Product creation failed on row {$rowNumber}: " . $e->getMessage());
            }
        }

        $redirect = redirect()->route('products.index');

        if ($created || $updated) {
            $msg = [];
            if ($created) $msg[] = "{$created} produk ditambahkan";
            if ($updated) $msg[] = "{$updated} produk diperbarui";
            $redirect->with('csv_success', implode(', ', $msg) . '.');
        }

        if ($errors) {
            $redirect->with('csv_errors', $errors);
        }

        return $redirect;
    }

    /** ================= HELPERS ================= */

    private function applyPricingRules(array $data): array
    {
        $data['cost_price'] = $data['cost_price'] ?? 0;

        if (($data['pricing_mode'] ?? Product::PRICING_MODE_MANUAL) === Product::PRICING_MODE_PERCENTAGE) {
            $data['price'] = Product::calculateSellingPrice(
                (float)$data['cost_price'],
                (float)($data['margin_percentage'] ?? 0)
            );
        } else {
            $data['margin_percentage'] = null;
        }

        $data = $this->applyTierPricingRules($data, 'wholesale');
        $data = $this->applyTierPricingRules($data, 'retail');

        return $data;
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

    private function normalizePricingMode(?string $mode): string
    {
        return match (Str::lower(trim((string)$mode))) {
            'persentase', 'percentage' => Product::PRICING_MODE_PERCENTAGE,
            default => Product::PRICING_MODE_MANUAL,
        };
    }

    private function mapCsvHeaders(array $headers): array
    {
        return array_map(function ($header) {
            return match ($this->normalizeCsvHeader((string)$header)) {
                'kategori' => 'category',
                'nama' => 'name',
                'stok' => 'stock',
                'hpp' => 'cost_price',
                'harga' => 'price',
                'mode_harga' => 'pricing_mode',
                'margin' => 'margin_percentage',
                'garansi' => 'warranty_days',
                'deskripsi' => 'description',
                default => $this->normalizeCsvHeader((string)$header),
            };
        }, $headers);
    }

    private function normalizeCsvHeader(string $header): string
    {
        return Str::of($header)
            ->lower()
            ->trim()
            ->replace([' ', '-'], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();
    }

    private function extractCsvRow(array $headerMap, array $row): array
    {
        $data = [];
        foreach ($headerMap as $i => $key) {
            if ($key === '') continue;
            $val = $row[$i] ?? null;
            $data[$key] = is_string($val) ? trim($val) : $val;
        }
        return $data;
    }

    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $v) {
            if ($v !== null && $v !== '') return false;
        }
        return true;
    }

    /**
     * Sinkronkan pergerakan stok produk
     * Membuat entry di tabel stock_movements ketika stok berubah
     *
     * @param Product $product
     * @param int $oldStock Stok sebelumnya
     * @param int $newStock Stok sekarang
     * @return void
     */
    private function syncStockMovement(Product $product, int $oldStock, int $newStock): void
    {
        $difference = $newStock - $oldStock;

        if ($difference === 0) {
            return;
        }

        $type = $difference > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT;
        $quantity = abs($difference);

        $sign = $type === StockMovement::TYPE_IN ? '+' : '-';
        
        StockMovement::withoutEvents(function () use ($product, $type, $quantity, $sign) {
            StockMovement::create([
                'product_id' => $product->id,
                'type' => $type,
                'source' => 'csv_import',
                'reference' => null,
                'quantity' => $quantity,
                'note' => "Import CSV: {$product->name} ({$sign}{$quantity} unit)",
            ]);
        });
    }

    /** @return array<int, string> */
    private function validateSerialNumbers(Request $request, ?Product $product = null): array
    {
        $serialNumbers = collect(preg_split('/[\r\n,]+/', (string) $request->input('serial_numbers_text')))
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
            ->when($product, fn ($query) => $query->where('product_id', '!=', $product->id))
            ->value('serial_number');

        if ($usedSerialNumber) {
            throw ValidationException::withMessages([
                'serial_numbers_text' => "Serial number {$usedSerialNumber} sudah digunakan produk lain.",
            ]);
        }

        return $serialNumbers->all();
    }

}
