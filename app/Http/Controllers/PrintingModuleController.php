<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\InkProfile;
use App\Models\PrintMaterial;
use App\Models\PrintOrder;
use App\Models\PrintOrderComponent;
use App\Models\PrintProduct;
use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrintingModuleController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');

        $orders = PrintOrder::query()
            ->with(['customer', 'product', 'material', 'inkProfile'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('order_number', 'like', '%' . $search . '%')
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', '%' . $search . '%'))
                        ->orWhereHas('product', fn ($product) => $product->where('name', 'like', '%' . $search . '%'));
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'total_order' => PrintOrder::count(),
            'proses_order' => PrintOrder::whereIn('status', ['design', 'production', 'printing', 'finishing'])->count(),
            'order_selesai' => PrintOrder::where('status', 'completed')->count(),
            'nilai_penjualan' => (float) PrintOrder::sum('selling_price'),
        ];

        return view('printing.index', [
            'orders' => $orders,
            'summary' => $summary,
            'products' => PrintProduct::query()->where('is_active', true)->orderBy('name')->get(),
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'inkProfiles' => InkProfile::query()->orderBy('printer_type')->get(),
            'customers' => Customer::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'statuses' => PrintOrder::STATUSES,
        ]);
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'ink_type' => ['nullable', 'string', 'max:100'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'minimum_order' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        PrintProduct::create($validated);

        return redirect()->route('printing.index')->with('success', 'Produk percetakan berhasil ditambahkan.');
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'material_type' => ['required', 'string', 'max:100'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['required', 'numeric', 'min:0'],
            'unit' => ['required', 'in:meter,lembar,roll'],
            'cost_per_unit' => ['required', 'numeric', 'min:0'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
        ]);

        PrintMaterial::create($validated);

        return redirect()->route('printing.index')->with('success', 'Material percetakan berhasil ditambahkan.');
    }

    public function storeInkProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'printer_type' => ['required', 'string', 'max:100'],
            'ink_type' => ['required', 'string', 'max:100'],
            'ink_ml_per_m2' => ['required', 'numeric', 'min:0.0001'],
            'cost_per_ml' => ['required', 'numeric', 'min:0'],
        ]);

        InkProfile::create($validated);

        return redirect()->route('printing.index')->with('success', 'Profil tinta berhasil ditambahkan.');
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'product_id' => ['required', 'exists:print_products,id'],
            'width' => ['required', 'numeric', 'min:0.01'],
            'height' => ['required', 'numeric', 'min:0.01'],
            'unit' => ['required', 'in:mm,cm,m'],
            'qty' => ['required', 'integer', 'min:1'],
            'material_id' => ['nullable', 'exists:print_materials,id'],
            'ink_profile_id' => ['nullable', 'exists:ink_profiles,id'],
            'status' => ['required', 'in:' . implode(',', PrintOrder::STATUSES)],
            'finishing_cost' => ['nullable', 'numeric', 'min:0'],
            'operator_cost' => ['nullable', 'numeric', 'min:0'],
            'inventory_cost' => ['nullable', 'numeric', 'min:0'],
            'items_per_sheet' => ['nullable', 'integer', 'min:1'],
            'markup_percentage' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = PrintProduct::findOrFail($validated['product_id']);
        $material = isset($validated['material_id']) ? PrintMaterial::find($validated['material_id']) : null;
        $inkProfile = isset($validated['ink_profile_id']) ? InkProfile::find($validated['ink_profile_id']) : null;

        $totalArea = $this->calculateTotalAreaSquareMeter(
            (float) $validated['width'],
            (float) $validated['height'],
            $validated['unit'],
            (int) $validated['qty']
        );

        $totalMaterialUsage = $totalArea;
        $estimatedInkUsage = $inkProfile ? round($totalArea * (float) $inkProfile->ink_ml_per_m2, 4) : 0;
        $materialCost = $material ? round($totalMaterialUsage * (float) $material->cost_per_unit, 2) : 0;
        $inkCost = $inkProfile ? round($estimatedInkUsage * (float) $inkProfile->cost_per_ml, 2) : 0;

        $finishingCost = (float) ($validated['finishing_cost'] ?? 0);
        $operatorCost = (float) ($validated['operator_cost'] ?? 0);
        $inventoryCost = (float) ($validated['inventory_cost'] ?? 0);

        $productionCost = round(
            $materialCost
            + $inkCost
            + $finishingCost
            + $operatorCost
            + $inventoryCost
            + ((float) $product->base_price * (int) $validated['qty']),
            2
        );

        $markupPercentage = (float) ($validated['markup_percentage'] ?? 35);
        $sellingPrice = isset($validated['selling_price']) && $validated['selling_price'] > 0
            ? (float) $validated['selling_price']
            : round($productionCost + ($productionCost * $markupPercentage / 100), 2);

        $order = PrintOrder::create([
            ...$validated,
            'order_number' => $this->generateOrderNumber(),
            'total_area' => $totalArea,
            'total_material_usage' => $totalMaterialUsage,
            'estimated_ink_usage' => $estimatedInkUsage,
            'material_cost' => $materialCost,
            'ink_cost' => $inkCost,
            'finishing_cost' => $finishingCost,
            'operator_cost' => $operatorCost,
            'inventory_cost' => $inventoryCost,
            'production_cost' => $productionCost,
            'selling_price' => $sellingPrice,
            'profit' => round($sellingPrice - $productionCost, 2),
            'items_per_sheet' => $validated['items_per_sheet'] ?? null,
        ]);

        return redirect()->route('printing.show', $order)->with('success', 'Order percetakan berhasil dibuat.');
    }

    public function show(PrintOrder $order): View
    {
        $order->load(['customer', 'product', 'material', 'inkProfile', 'components.material']);

        return view('printing.show', [
            'order' => $order,
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'statuses' => PrintOrder::STATUSES,
        ]);
    }

    public function updateStatus(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', PrintOrder::STATUSES)],
        ]);

        $order->update($validated);

        return redirect()->route('printing.show', $order)->with('success', 'Status order berhasil diperbarui.');
    }

    public function storeComponent(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'component_name' => ['required', 'string', 'max:255'],
            'component_type' => ['required', 'in:printing,material,finishing,inventory'],
            'material_id' => ['nullable', 'exists:print_materials,id'],
            'quantity' => ['required', 'numeric', 'min:0.0001'],
            'unit_cost' => ['required', 'numeric', 'min:0'],
        ]);

        DB::transaction(function () use ($validated, $order): void {
            PrintOrderComponent::create([
                ...$validated,
                'print_order_id' => $order->id,
                'total_cost' => round((float) $validated['quantity'] * (float) $validated['unit_cost'], 2),
            ]);

            $this->recalculateOrderCost($order->fresh());
        });

        return redirect()->route('printing.show', $order)->with('success', 'Komponen produksi berhasil ditambahkan.');
    }

    public function destroyComponent(PrintOrder $order, PrintOrderComponent $component): RedirectResponse
    {
        abort_if($component->print_order_id !== $order->id, 404);

        DB::transaction(function () use ($component, $order): void {
            $component->delete();
            $this->recalculateOrderCost($order->fresh());
        });

        return redirect()->route('printing.show', $order)->with('success', 'Komponen produksi berhasil dihapus.');
    }

    protected function recalculateOrderCost(PrintOrder $order): void
    {
        $componentSums = $order->components()
            ->selectRaw('component_type, SUM(total_cost) as total')
            ->groupBy('component_type')
            ->pluck('total', 'component_type');

        $finishingCost = (float) ($componentSums['finishing'] ?? $order->finishing_cost);
        $inventoryCost = (float) ($componentSums['inventory'] ?? $order->inventory_cost);
        $materialCost = max((float) $order->material_cost, (float) ($componentSums['material'] ?? 0));

        $productionCost = round(
            $materialCost
            + (float) $order->ink_cost
            + $finishingCost
            + (float) $order->operator_cost
            + $inventoryCost
            + (float) ($componentSums['printing'] ?? 0),
            2
        );

        $order->update([
            'material_cost' => $materialCost,
            'finishing_cost' => $finishingCost,
            'inventory_cost' => $inventoryCost,
            'production_cost' => $productionCost,
            'profit' => round((float) $order->selling_price - $productionCost, 2),
        ]);
    }

    protected function calculateTotalAreaSquareMeter(float $width, float $height, string $unit, int $qty): float
    {
        $factor = match ($unit) {
            'mm' => 1000,
            'cm' => 100,
            default => 1,
        };

        $widthMeter = $width / $factor;
        $heightMeter = $height / $factor;

        return round($widthMeter * $heightMeter * $qty, 4);
    }

    protected function generateOrderNumber(): string
    {
        $date = now()->format('Ymd');

        $lastOrder = PrintOrder::query()
            ->whereDate('created_at', now()->toDateString())
            ->latest('id')
            ->first();

        $next = 1;

        if ($lastOrder && preg_match('/(\d{4})$/', (string) $lastOrder->order_number, $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('PO-%s-%04d', $date, $next);
    }
}
