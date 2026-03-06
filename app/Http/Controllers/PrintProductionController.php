<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\CsvXlsxImportTrait;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\InkProfile;
use App\Models\PrintMaterial;
use App\Models\PrintOrder;
use App\Models\PrintOrderComponent;
use App\Models\PrintProduct;
use App\Models\PrintProductComponent;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Services\PrintProduction\PrintCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PrintProductionController extends Controller
{
    use CsvXlsxImportTrait;

    public function __construct(private readonly PrintCalculationService $calculator)
    {
    }

    public function dashboard(): View
    {
        $today = now()->toDateString();
        $orderToday = PrintOrder::whereDate('created_at', $today)->count();
        $orderProcess = PrintOrder::whereIn('status', ['design', 'printing', 'finishing'])->count();
        $orderDone = PrintOrder::where('status', PrintOrder::STATUS_COMPLETED)->count();
        $lowMaterials = PrintMaterial::where('stock_qty', '<=', 10)->orderBy('stock_qty')->take(5)->get();
        $todayRevenue = (float) PrintOrder::whereDate('created_at', $today)
            ->where('status', PrintOrder::STATUS_COMPLETED)
            ->sum('selling_price');
        $estimatedProfit = (float) PrintOrder::where('status', PrintOrder::STATUS_COMPLETED)->sum('profit');
        $recentOrders = PrintOrder::with(['customer', 'product'])
            ->latest()
            ->take(8)
            ->get();

        return view('print.dashboard', compact(
            'orderToday',
            'orderProcess',
            'orderDone',
            'lowMaterials',
            'estimatedProfit',
            'todayRevenue',
            'recentOrders'
        ));
    }

    public function products(): View
    {
        $search = trim((string) request('search'));
        $category = trim((string) request('category'));

        $query = PrintProduct::with(['components.material']);

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('material_type', 'like', "%{$search}%")
                    ->orWhere('ink_type', 'like', "%{$search}%");
            });
        }

        if ($category !== '') {
            $query->where('category', $category);
        }

        $products = $query->latest()->paginate(10)->withQueryString();

        $products->getCollection()->transform(function (PrintProduct $product): PrintProduct {
            $material = $product->material_type ?: 'material standar';
            $ink = $product->ink_type ?: 'tinta standar';
            $product->ui_description = sprintf('%s untuk printing %s.', $material, $ink);

            return $product;
        });

        $categories = PrintProduct::query()
            ->select('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('print.products.index', compact('products', 'search', 'category', 'categories'))
            ->with('materials', PrintMaterial::orderBy('name')->get());
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'material_type' => ['nullable', 'string', 'max:255'],
            'ink_type' => ['nullable', 'string', 'max:255'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'minimum_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
            'components' => ['nullable', 'array'],
            'components.*.component_name' => ['nullable', 'string', 'max:255'],
            'components.*.component_type' => ['nullable', 'in:printing,material,finishing,inventory'],
            'components.*.material_id' => ['nullable', 'exists:print_materials,id'],
            'components.*.quantity' => ['nullable', 'numeric', 'gt:0'],
            'components.*.cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? true);
        if (! Schema::hasColumn('print_products', 'description')) {
            unset($data['description']);
        }
        $components = $data['components'] ?? [];
        unset($data['components']);

        $product = PrintProduct::create($data);

        foreach ($components as $component) {
            if (empty($component['component_name']) || empty($component['component_type'])) {
                continue;
            }

            $product->components()->create([
                'component_name' => $component['component_name'],
                'component_type' => $component['component_type'],
                'material_id' => $component['material_id'] ?: null,
                'quantity' => (float) ($component['quantity'] ?? 1),
                'cost' => (float) ($component['cost'] ?? 0),
            ]);
        }

        return back()->with('success', 'Produk print berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, PrintProduct $printProduct): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'material_type' => ['nullable', 'string', 'max:255'],
            'ink_type' => ['nullable', 'string', 'max:255'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'minimum_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['is_active'] = (bool) ($data['is_active'] ?? false);
        if (! Schema::hasColumn('print_products', 'description')) {
            unset($data['description']);
        }

        $printProduct->update($data);

        return back()->with('success', 'Produk print berhasil diperbarui.');
    }

    public function destroyProduct(PrintProduct $printProduct): RedirectResponse
    {
        $printProduct->delete();

        return back()->with('success', 'Produk print berhasil dihapus.');
    }

    public function importProductCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = $this->readSpreadsheetFile($request->file('csv'));
        } catch (\Throwable $e) {
            return redirect()
                ->route('print.products.index')
                ->with('csv_errors', ['Gagal membaca file: ' . $e->getMessage()]);
        }

        if (empty($rows) || ! is_array($rows[0] ?? null)) {
            return redirect()
                ->route('print.products.index')
                ->with('csv_errors', ['Header tidak ditemukan atau file kosong.']);
        }

        $headerMap = array_map(function ($header) {
            return match ($this->normalizeCsvHeader((string) $header)) {
                'nama' => 'name',
                'kategori' => 'category',
                'tipe_material' => 'material_type',
                'jenis_material' => 'material_type',
                'tipe_tinta' => 'ink_type',
                'jenis_tinta' => 'ink_type',
                'harga_dasar' => 'base_price',
                'min_order', 'minimum_pesanan' => 'minimum_order',
                'aktif' => 'is_active',
                default => $this->normalizeCsvHeader((string) $header),
            };
        }, $rows[0]);

        $required = ['name', 'category', 'base_price', 'minimum_order'];
        if ($missing = array_diff($required, $headerMap)) {
            return redirect()
                ->route('print.products.index')
                ->with('csv_errors', ['Kolom wajib tidak lengkap: ' . implode(', ', $missing)]);
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $rowNumber = 1;

        foreach (array_slice($rows, 1) as $row) {
            $rowNumber++;

            if (! is_array($row)) {
                continue;
            }

            $data = [];
            foreach ($headerMap as $index => $key) {
                if ($key === '') {
                    continue;
                }

                $value = $row[$index] ?? null;
                $data[$key] = is_string($value) ? trim($value) : $value;
            }

            if ($this->isEmptyRow($data)) {
                continue;
            }

            if (isset($data['is_active'])) {
                $data['is_active'] = filter_var($data['is_active'], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
                $data['is_active'] = $data['is_active'] ?? true;
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'category' => ['required', 'string', 'max:255'],
                'material_type' => ['nullable', 'string', 'max:255'],
                'ink_type' => ['nullable', 'string', 'max:255'],
                'base_price' => ['required', 'numeric', 'min:0'],
                'minimum_order' => ['required', 'integer', 'min:1'],
                'is_active' => ['nullable', 'boolean'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());

                continue;
            }

            $validated = $validator->validated();
            $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

            $product = PrintProduct::where('name', $validated['name'])
                ->where('category', $validated['category'])
                ->first();

            if ($product) {
                $product->update($validated);
                $updated++;
            } else {
                PrintProduct::create($validated);
                $created++;
            }
        }

        if ($created === 0 && $updated === 0 && ! empty($errors)) {
            return redirect()
                ->route('print.products.index')
                ->with('csv_errors', $errors);
        }

        $message = "Import produk percetakan selesai. {$created} dibuat, {$updated} diperbarui.";

        return redirect()
            ->route('print.products.index')
            ->with('csv_success', $message)
            ->with('csv_errors', $errors);
    }

    public function materials(): View
    {
        $search = trim((string) request('search'));
        $materialType = trim((string) request('material_type'));

        $query = PrintMaterial::with(['supplier', 'inventoryProduct'])->latest();

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('material_type', 'like', "%{$search}%");

                if (Schema::hasColumn('print_materials', 'description')) {
                    $builder->orWhere('description', 'like', "%{$search}%");
                }
            });
        }

        if ($materialType !== '') {
            $query->where('material_type', $materialType);
        }

        $materials = $query->paginate(10)->withQueryString();

        $materials->getCollection()->transform(function (PrintMaterial $material): PrintMaterial {
            $defaultMinimumStock = 10;
            $minimumStock = Schema::hasColumn('print_materials', 'minimum_stock')
                ? (float) ($material->minimum_stock ?? $defaultMinimumStock)
                : $defaultMinimumStock;

            $material->ui_minimum_stock = $minimumStock;
            $material->ui_is_low_stock = (float) $material->stock_qty < $minimumStock;
            $material->ui_length_meter = $material->length_cm
                ? round(((float) $material->length_cm) / 100, 2)
                : null;

            if (Schema::hasColumn('print_materials', 'description')) {
                $material->ui_description = $material->description;
            } else {
                $material->ui_description = null;
            }

            return $material;
        });

        $materialTypes = PrintMaterial::query()
            ->select('material_type')
            ->distinct()
            ->orderBy('material_type')
            ->pluck('material_type');

        return view('print.materials.index', [
            'materials' => $materials,
            'suppliers' => \App\Models\Supplier::orderBy('name')->get(),
            'inventoryProducts' => \App\Models\Product::orderBy('name')->get(),
            'search' => $search,
            'materialType' => $materialType,
            'materialTypes' => $materialTypes,
        ]);
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'material_type' => ['required', 'string', 'max:255'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_meter' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'in:meter,lembar,roll'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['length_cm'] = isset($data['length_meter']) ? ((float) $data['length_meter'] * 100) : null;
        unset($data['length_meter']);

        if (! Schema::hasColumn('print_materials', 'minimum_stock')) {
            unset($data['minimum_stock']);
        }

        if (! Schema::hasColumn('print_materials', 'description')) {
            unset($data['description']);
        }

        PrintMaterial::create($data);

        return back()->with('success', 'Bahan print berhasil ditambahkan.');
    }

    public function updateMaterial(Request $request, PrintMaterial $printMaterial): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'material_type' => ['required', 'string', 'max:255'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_meter' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'in:meter,lembar,roll'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
            'minimum_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['length_cm'] = isset($data['length_meter']) ? ((float) $data['length_meter'] * 100) : null;
        unset($data['length_meter']);

        if (! Schema::hasColumn('print_materials', 'minimum_stock')) {
            unset($data['minimum_stock']);
        }

        if (! Schema::hasColumn('print_materials', 'description')) {
            unset($data['description']);
        }

        $printMaterial->update($data);

        return back()->with('success', 'Material berhasil diperbarui.');
    }

    public function destroyMaterial(PrintMaterial $printMaterial): RedirectResponse
    {
        $printMaterial->delete();

        return back()->with('success', 'Material berhasil dihapus.');
    }

    public function addMaterialStock(Request $request, PrintMaterial $printMaterial): RedirectResponse
    {
        $validated = $request->validate([
            'stock_addition' => ['required', 'numeric', 'min:0.01'],
        ]);

        $printMaterial->increment('stock_qty', (float) $validated['stock_addition']);

        return back()->with('success', 'Stok material berhasil ditambahkan.');
    }

    public function importMaterialCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = $this->readSpreadsheetFile($request->file('csv'));
        } catch (\Throwable $e) {
            return redirect()
                ->route('print.materials.index')
                ->with('csv_errors', ['Gagal membaca file: ' . $e->getMessage()]);
        }

        if (empty($rows) || ! is_array($rows[0] ?? null)) {
            return redirect()
                ->route('print.materials.index')
                ->with('csv_errors', ['Header tidak ditemukan atau file kosong.']);
        }

        $headerMap = array_map(function ($header) {
            return match ($this->normalizeCsvHeader((string) $header)) {
                'nama' => 'name',
                'tipe_material', 'jenis_material' => 'material_type',
                'lebar_cm', 'lebar' => 'width_cm',
                'panjang_cm', 'panjang' => 'length_cm',
                'stok' => 'stock_qty',
                'satuan' => 'unit',
                'biaya_per_unit', 'harga_per_unit' => 'cost_per_unit',
                default => $this->normalizeCsvHeader((string) $header),
            };
        }, $rows[0]);

        $required = ['name', 'material_type', 'stock_qty', 'unit', 'cost_per_unit'];
        if ($missing = array_diff($required, $headerMap)) {
            return redirect()
                ->route('print.materials.index')
                ->with('csv_errors', ['Kolom wajib tidak lengkap: ' . implode(', ', $missing)]);
        }

        $created = 0;
        $updated = 0;
        $errors = [];
        $rowNumber = 1;

        foreach (array_slice($rows, 1) as $row) {
            $rowNumber++;

            if (! is_array($row)) {
                continue;
            }

            $data = [];
            foreach ($headerMap as $index => $key) {
                if ($key === '') {
                    continue;
                }

                $value = $row[$index] ?? null;
                $data[$key] = is_string($value) ? trim($value) : $value;
            }

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'material_type' => ['required', 'string', 'max:255'],
                'width_cm' => ['nullable', 'numeric', 'min:0'],
                'length_cm' => ['nullable', 'numeric', 'min:0'],
                'stock_qty' => ['required', 'numeric', 'min:0'],
                'unit' => ['required', 'in:meter,lembar,roll'],
                'cost_per_unit' => ['required', 'numeric', 'min:0'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());

                continue;
            }

            $validated = $validator->validated();
            $material = PrintMaterial::where('name', $validated['name'])
                ->where('material_type', $validated['material_type'])
                ->first();

            if ($material) {
                $material->update($validated);
                $updated++;
            } else {
                PrintMaterial::create($validated);
                $created++;
            }
        }

        if ($created === 0 && $updated === 0 && ! empty($errors)) {
            return redirect()
                ->route('print.materials.index')
                ->with('csv_errors', $errors);
        }

        $message = "Import bahan print selesai. {$created} dibuat, {$updated} diperbarui.";

        return redirect()
            ->route('print.materials.index')
            ->with('csv_success', $message)
            ->with('csv_errors', $errors);
    }

    public function downloadMaterialTemplate(string $format)
    {
        $headers = ['name', 'material_type', 'width_cm', 'length_cm', 'stock_qty', 'unit', 'cost_per_unit'];
        $example = ['Flexi China', 'Banner', '125', '5000', '3', 'roll', '350000'];

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers, $example) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, $headers);
                fputcsv($handle, $example);
                fclose($handle);
            }, 'Template_Material_Print.csv', [
                'Content-Type' => 'text/csv',
            ]);
        }

        if ($format === 'xlsx') {
            return response()->streamDownload(function () use ($headers, $example) {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->fromArray([$headers, $example], null, 'A1');

                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            }, 'Template_Material_Print.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        }

        abort(404);
    }

    public function productComposition(): View
    {
        $search = trim((string) request('search'));

        $products = PrintProduct::with(['components.material'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($builder) use ($search) {
                    $builder->where('name', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->get();

        return view('print.products.composition', [
            'products' => $products,
            'materials' => PrintMaterial::orderBy('name')->get(),
            'componentTypes' => [
                PrintProductComponent::TYPE_PRINTING,
                PrintProductComponent::TYPE_MATERIAL,
                PrintProductComponent::TYPE_FINISHING,
                PrintProductComponent::TYPE_INVENTORY,
            ],
        ]);
    }

    public function storeProductComponent(Request $request, PrintProduct $printProduct): RedirectResponse
    {
        $validated = $this->validateProductComponent($request);

        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        $printProduct->components()->create($validated);

        return back()->with('success', 'Komponen produk berhasil ditambahkan.');
    }

    public function updateProductComponent(Request $request, PrintProductComponent $printProductComponent): RedirectResponse
    {
        $validated = $this->validateProductComponent($request);

        if ($validated instanceof RedirectResponse) {
            return $validated;
        }

        $printProductComponent->update($validated);

        return back()->with('success', 'Komponen produk berhasil diperbarui.');
    }

    private function validateProductComponent(Request $request): array|RedirectResponse
    {
        $validated = $request->validate([
            'component_name' => ['required', 'string', 'max:255'],
            'component_type' => ['required', 'in:printing,material,finishing,inventory'],
            'material_id' => ['nullable', 'exists:print_materials,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        if (in_array($validated['component_type'], [PrintProductComponent::TYPE_MATERIAL, PrintProductComponent::TYPE_INVENTORY], true)
            && empty($validated['material_id'])) {
            return back()->with('error', 'Komponen material/inventory wajib memilih material master.');
        }

        if ($validated['component_type'] === PrintProductComponent::TYPE_MATERIAL && ! empty($validated['material_id'])) {
            $material = PrintMaterial::find($validated['material_id']);
            if ($material) {
                $validated['cost'] = (float) $material->cost_per_unit;
            }
        }

        $validated['material_id'] = $validated['material_id'] ?: null;
        $validated['cost'] = (float) ($validated['cost'] ?? 0);

        return $validated;
    }

    public function destroyProductComponent(PrintProductComponent $printProductComponent): RedirectResponse
    {
        $printProductComponent->delete();

        return back()->with('success', 'Komponen produk berhasil dihapus.');
    }

    public function orders(): View
    {
        $orders = PrintOrder::with(['customer', 'product', 'material', 'components'])->latest()->paginate(10);

        return view('print.orders.index', [
            'orders' => $orders,
            'customers' => Customer::orderBy('name')->get(),
            'products' => PrintProduct::where('is_active', true)->orderBy('name')->get(),
            'inkProfiles' => InkProfile::orderBy('printer_type')->get(),
            'statusOptions' => $this->statusOptions(),
            'statusClasses' => $this->statusClasses(),
            'printPricingSettings' => $this->printPricingSettings(),
        ]);
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'product_id' => ['required', 'exists:print_products,id'],
            'width' => ['required', 'numeric', 'gt:0'],
            'height' => ['required', 'numeric', 'gt:0'],
            'unit' => ['required', 'in:mm,cm,m'],
            'qty' => ['required', 'integer', 'min:1'],
            'ink_profile_id' => ['nullable', 'exists:ink_profiles,id'],
            'finishing_cost' => ['nullable', 'numeric', 'min:0'],
            'operator_cost' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:draft,design,printing,finishing,completed,cancelled'],
        ]);

        $product = PrintProduct::with(['components.material'])->findOrFail($data['product_id']);
        $components = $product->components;

        if ($components->isEmpty()) {
            return back()->with('error', 'Produk belum memiliki komposisi/BOM. Tambahkan komponen terlebih dahulu.');
        }

        $inkProfile = isset($data['ink_profile_id']) ? InkProfile::find($data['ink_profile_id']) : null;
        $pricingSettings = $this->printPricingSettings();
        $additionalFinishing = (float) ($data['finishing_cost'] ?? 0);
        $operator = (float) ($data['operator_cost'] ?? $pricingSettings['default_operator_cost']);
        $qty = (int) $data['qty'];
        $area = $this->calculator->areaM2((float) $data['width'], (float) $data['height'], $data['unit'], $qty);
        $sellingInput = isset($data['selling_price']) ? (float) $data['selling_price'] : null;

        $componentMetrics = $this->calculator->calculateBomComponentCosts($components, $qty);
        $ink = $this->calculator->inkUsage($area, $inkProfile);
        $finishingCost = (float) $componentMetrics['finishing_cost'] + $additionalFinishing;
        $productionCost = $this->calculator->productionCost(
            (float) $componentMetrics['material_cost'],
            (float) $ink['ink_cost'],
            (float) $componentMetrics['inventory_cost'],
            $finishingCost,
            $operator
        );

        $sellingFromBase = $area * (float) $product->base_price;
        $sellingPrice = $sellingInput ?? $sellingFromBase;

        if ($sellingInput === null) {
            $sellingPrice = $this->calculator->suggestedSellingPrice(
                $productionCost,
                $pricingSettings['markup_percent'],
                $pricingSettings['minimum_profit']
            );
        }

        $primaryMaterialComponent = $components->first(fn (PrintProductComponent $component) =>
            in_array($component->component_type, [PrintProductComponent::TYPE_MATERIAL, PrintProductComponent::TYPE_INVENTORY], true)
            && $component->material
        );
        $material = $primaryMaterialComponent?->material;

        $metrics = [
            'area_m2' => $area,
            'material_usage' => (float) $components
                ->whereIn('component_type', [PrintProductComponent::TYPE_MATERIAL, PrintProductComponent::TYPE_INVENTORY])
                ->sum(fn (PrintProductComponent $component) => (float) $component->quantity * $qty),
            'ink_usage' => (float) $ink['ink_usage'],
            'material_cost' => (float) $componentMetrics['material_cost'],
            'ink_cost' => (float) $ink['ink_cost'],
            'inventory_cost' => (float) $componentMetrics['inventory_cost'],
            'finishing_cost' => round($finishingCost, 2),
            'operator_cost' => round($operator, 2),
            'production_cost' => round($productionCost, 2),
            'selling_price' => round($sellingPrice, 2),
            'profit' => round($sellingPrice - $productionCost, 2),
        ];

        $order = PrintOrder::create([
            ...$data,
            'material_id' => $material?->id,
            'order_number' => 'PRN-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT),
            'status' => $data['status'] ?? PrintOrder::STATUS_DRAFT,
            'total_area' => $metrics['area_m2'],
            'total_material_usage' => $metrics['material_usage'],
            'estimated_ink_usage' => $metrics['ink_usage'],
            'material_cost' => $metrics['material_cost'],
            'ink_cost' => $metrics['ink_cost'],
            'inventory_cost' => $metrics['inventory_cost'],
            'finishing_cost' => $metrics['finishing_cost'],
            'operator_cost' => $metrics['operator_cost'],
            'production_cost' => $metrics['production_cost'],
            'selling_price' => $metrics['selling_price'],
            'profit' => $metrics['profit'],
            'items_per_sheet' => $this->resolveItemsPerSheet($material, (float) $data['width'], (float) $data['height'], $data['unit']),
        ]);

        foreach ($componentMetrics['details'] as $detail) {
            /** @var PrintProductComponent $component */
            $component = $detail['component'];
            PrintOrderComponent::create([
                'print_order_id' => $order->id,
                'print_product_component_id' => $component->id,
                'component_name' => $component->component_name,
                'component_type' => $component->component_type,
                'material_id' => $component->material_id,
                'quantity' => $detail['quantity'],
                'unit_cost' => $detail['unit_cost'],
                'total_cost' => $detail['total_cost'],
            ]);
        }

        if ($order->status === PrintOrder::STATUS_PRINTING) {
            $this->consumeStock($order);
        }

        if ($order->status === PrintOrder::STATUS_COMPLETED) {
            $this->recordFinanceIncome($order);
        }

        return back()->with('success', 'Order print berhasil dibuat.');
    }

    public function updateStatus(Request $request, PrintOrder $printOrder): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:draft,design,printing,finishing,completed,cancelled'],
        ]);

        $previousStatus = $printOrder->status;
        $printOrder->update(['status' => $validated['status']]);

        if ($validated['status'] === PrintOrder::STATUS_PRINTING && $previousStatus !== PrintOrder::STATUS_PRINTING) {
            $this->consumeStock($printOrder);
        }

        if ($validated['status'] === PrintOrder::STATUS_COMPLETED && $previousStatus !== PrintOrder::STATUS_COMPLETED) {
            $this->recordFinanceIncome($printOrder);
        }

        return back()->with('success', 'Status order berhasil diperbarui.');
    }

    public function destroyOrder(PrintOrder $printOrder): RedirectResponse
    {
        if (StockMovement::where('print_order_id', $printOrder->id)->exists()) {
            return back()->with('error', 'Order tidak bisa dihapus karena sudah memiliki riwayat pemakaian stok.');
        }

        $hasFinanceRecord = Finance::query()
            ->where('source', 'print_production')
            ->where('reference_id', $printOrder->id)
            ->where('reference_type', PrintOrder::class)
            ->exists();

        if ($hasFinanceRecord) {
            return back()->with('error', 'Order tidak bisa dihapus karena sudah tercatat di keuangan.');
        }

        $printOrder->delete();

        return back()->with('success', 'Order print berhasil dihapus.');
    }

    public function showOrder(PrintOrder $printOrder): View
    {
        $printOrder->loadMissing(['customer', 'product', 'material', 'components.material']);

        return view('print.orders.show', [
            'order' => $printOrder,
            'statusClasses' => $this->statusClasses(),
        ]);
    }

    public function reports(): View
    {
        $orders = PrintOrder::with(['product', 'material'])->latest()->get();

        return view('print.reports.index', [
            'orders' => $orders,
            'productionCount' => $orders->count(),
            'materialUsage' => (float) $orders->sum('total_material_usage'),
            'inkUsage' => (float) $orders->sum('estimated_ink_usage'),
            'profit' => (float) $orders->sum('profit'),
            'turnover' => (float) $orders->sum('selling_price'),
        ]);
    }

    private function consumeStock(PrintOrder $order): void
    {
        DB::transaction(function () use ($order): void {
            $order->loadMissing(['components.material.inventoryProduct', 'material.inventoryProduct']);

            if ($order->components->isNotEmpty()) {
                foreach ($order->components as $component) {
                    if (! in_array($component->component_type, [PrintProductComponent::TYPE_MATERIAL, PrintProductComponent::TYPE_INVENTORY], true)) {
                        continue;
                    }

                    if (! $component->material || (float) $component->quantity <= 0) {
                        continue;
                    }

                    $material = $component->material;
                    $material->stock_qty = max(0, (float) $material->stock_qty - (float) $component->quantity);
                    $material->save();

                    if ($material->inventoryProduct) {
                        StockMovement::create([
                            'product_id' => $material->inventoryProduct->id,
                            'print_material_id' => $material->id,
                            'print_order_id' => $order->id,
                            'type' => StockMovement::TYPE_OUT,
                            'source' => 'print_production',
                            'movement_type' => StockMovement::MOVEMENT_TYPE_PRODUCTION_USAGE,
                            'reference' => $order->id,
                            'quantity' => (int) ceil((float) $component->quantity),
                            'note' => sprintf('Pemakaian komponen %s untuk order %s', $component->component_name, $order->order_number),
                        ]);
                    }
                }

                return;
            }

            $material = $order->material;
            if (! $material || $order->total_material_usage <= 0) {
                return;
            }

            $material->stock_qty = max(0, (float) $material->stock_qty - (float) $order->total_material_usage);
            $material->save();

            if ($material->inventoryProduct) {
                StockMovement::create([
                    'product_id' => $material->inventoryProduct->id,
                    'print_material_id' => $material->id,
                    'print_order_id' => $order->id,
                    'type' => StockMovement::TYPE_OUT,
                    'source' => 'print_production',
                    'movement_type' => StockMovement::MOVEMENT_TYPE_PRODUCTION_USAGE,
                    'reference' => $order->id,
                    'quantity' => (int) ceil($order->total_material_usage),
                    'note' => 'Pemakaian bahan produksi percetakan ' . $order->order_number,
                ]);
            }
        });
    }

    private function recordFinanceIncome(PrintOrder $order): void
    {
        $exists = Finance::where('source', 'print_production')
            ->where('reference_id', $order->id)
            ->where('reference_type', PrintOrder::class)
            ->exists();

        if ($exists) {
            return;
        }

        Finance::create([
            'type' => 'income',
            'category' => 'Pendapatan Percetakan',
            'nominal' => $order->selling_price,
            'note' => 'Pendapatan Percetakan - ' . $order->order_number,
            'recorded_at' => now()->toDateString(),
            'reference_id' => $order->id,
            'reference_type' => PrintOrder::class,
            'source' => 'print_production',
            'impact_cash' => true,
            'created_by' => auth()->id(),
        ]);
    }

    private function resolveItemsPerSheet(?PrintMaterial $material, float $width, float $height, string $unit): ?int
    {
        if (! $material || $material->unit !== 'lembar' || ! $material->width_cm || ! $material->length_cm) {
            return null;
        }

        $nesting = $this->calculator->simpleNesting(
            (float) $material->width_cm,
            (float) $material->length_cm,
            $unit === 'm' ? $width * 100 : ($unit === 'mm' ? $width / 10 : $width),
            $unit === 'm' ? $height * 100 : ($unit === 'mm' ? $height / 10 : $height)
        );

        return $nesting['total_per_sheet'];
    }


    public function settings(): View
    {
        return view('print.settings.index', [
            'settings' => $this->printPricingSettings(),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'markup_percent' => ['required', 'numeric', 'min:0', 'max:1000'],
            'minimum_profit' => ['required', 'numeric', 'min:0'],
            'default_operator_cost' => ['required', 'numeric', 'min:0'],
            'finishing_eyelet_cost' => ['required', 'numeric', 'min:0'],
            'finishing_lamination_cost' => ['required', 'numeric', 'min:0'],
            'finishing_cutting_cost' => ['required', 'numeric', 'min:0'],
        ]);

        Setting::setValue(Setting::PRINT_PRICE_MARKUP_PERCENT, $validated['markup_percent']);
        Setting::setValue(Setting::PRINT_MINIMUM_PROFIT, $validated['minimum_profit']);
        Setting::setValue(Setting::PRINT_DEFAULT_OPERATOR_COST, $validated['default_operator_cost']);
        Setting::setValue(Setting::PRINT_FINISHING_EYELET_COST, $validated['finishing_eyelet_cost']);
        Setting::setValue(Setting::PRINT_FINISHING_LAMINATION_COST, $validated['finishing_lamination_cost']);
        Setting::setValue(Setting::PRINT_FINISHING_CUTTING_COST, $validated['finishing_cutting_cost']);

        return back()->with('success', 'Pengaturan harga percetakan berhasil diperbarui.');
    }

    private function printPricingSettings(): array
    {
        return [
            'markup_percent' => Setting::getNumericValue(Setting::PRINT_PRICE_MARKUP_PERCENT) ?? 20,
            'minimum_profit' => Setting::getNumericValue(Setting::PRINT_MINIMUM_PROFIT) ?? 10000,
            'default_operator_cost' => Setting::getNumericValue(Setting::PRINT_DEFAULT_OPERATOR_COST) ?? 5000,
            'finishing_eyelet_cost' => Setting::getNumericValue(Setting::PRINT_FINISHING_EYELET_COST) ?? 8000,
            'finishing_lamination_cost' => Setting::getNumericValue(Setting::PRINT_FINISHING_LAMINATION_COST) ?? 12000,
            'finishing_cutting_cost' => Setting::getNumericValue(Setting::PRINT_FINISHING_CUTTING_COST) ?? 5000,
        ];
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

    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }

        return true;
    }

    private function statusOptions(): array
    {
        return ['draft', 'design', 'printing', 'finishing', 'completed', 'cancelled'];
    }

    private function statusClasses(): array
    {
        return [
            'draft' => 'bg-gray-100 text-gray-700',
            'design' => 'bg-blue-100 text-blue-700',
            'printing' => 'bg-amber-100 text-amber-700',
            'finishing' => 'bg-purple-100 text-purple-700',
            'completed' => 'bg-green-100 text-green-700',
            'cancelled' => 'bg-red-100 text-red-700',
        ];
    }
}
