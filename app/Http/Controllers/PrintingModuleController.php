<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\InkProfile;
use App\Models\PrintFile;
use App\Models\PrintFinishing;
use App\Models\PrintMaterial;
use App\Models\PrintOrder;
use App\Models\PrintOrderComponent;
use App\Models\PrintOrderItem;
use App\Models\PrintPayment;
use App\Models\PrintProduct;
use App\Models\PrintSize;
use App\Models\PrintStatusLog;
use App\Models\Setting;
use App\Models\Supplier;
use App\Services\WhatsAppService;
use App\Services\Printing\OrderPriceEstimator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PrintingModuleController extends Controller
{
    private const PRODUCTION_STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'dikerjakan' => 'Sedang Dikerjakan',
        'selesai' => 'Selesai',
    ];

    private const PAYMENT_STATUS_LABELS = [
        'belum_bayar' => 'Belum Bayar',
        'dp' => 'DP / Sebagian',
        'lunas' => 'Lunas',
        'piutang' => 'Piutang',
    ];

    private const DELIVERY_STATUS_LABELS = [
        'menunggu_pengambilan' => 'Menunggu Pengambilan',
        'diambil' => 'Sudah Diambil',
        'dikirim' => 'Sudah Dikirim',
    ];

    public function index(): View
    {
        $summary = [
            'order_hari_ini' => PrintOrder::whereDate('order_date', now()->toDateString())->count(),
            'order_diproses' => PrintOrder::where('production_status', 'dikerjakan')->count(),
            'order_selesai' => PrintOrder::where('production_status', 'selesai')->count(),
            'order_belum_lunas' => PrintOrder::where('payment_status', '!=', 'lunas')->count(),
            'omzet' => (float) PrintOrder::sum('paid_amount'),
        ];

        return view('printing.dashboard', [
            'summary' => $summary,
            'latestOrders' => PrintOrder::with('customer')->latest()->limit(8)->get(),
            'ordersBelumLunas' => PrintOrder::with('customer')->where('payment_status', '!=', 'lunas')->latest()->limit(8)->get(),
            'ordersDiproses' => PrintOrder::with('customer')->where('production_status', 'dikerjakan')->latest()->limit(8)->get(),
        ]);
    }

    public function orders(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $paymentStatus = $request->query('payment_status');
        $perPage = (int) $request->query('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;

        $ordersQuery = PrintOrder::query()
            ->with(['customer', 'product', 'items.product', 'creator', 'files'])
            ->when($search, fn ($query) => $query->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"));
            }))
            ->when($status, fn ($query) => $query->where('production_status', $status))
            ->when($paymentStatus, fn ($query) => $query->where('payment_status', $paymentStatus));

        $orders = (clone $ordersQuery)
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('printing.orders.index', [
            'orders' => $orders,
            'search' => $search,
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'perPage' => $perPage,
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'paymentStatuses' => PrintOrder::PAYMENT_STATUSES,
            'statusLabels' => self::PRODUCTION_STATUS_LABELS,
            'paymentStatusLabels' => self::PAYMENT_STATUS_LABELS,
            'deliveryStatusLabels' => self::DELIVERY_STATUS_LABELS,
            'summary' => [
                'total' => (clone $ordersQuery)->count(),
                'belum_lunas' => PrintOrder::query()->whereIn('payment_status', ['belum_bayar', 'dp', 'piutang'])->count(),
                'dalam_produksi' => PrintOrder::query()->whereIn('production_status', ['menunggu', 'dikerjakan'])->count(),
                'siap_serah' => PrintOrder::query()->where('production_status', 'selesai')->where('delivery_status', 'menunggu_pengambilan')->count(),
            ],
        ]);
    }

    public function createOrder(): View
    {
        $products = PrintProduct::query()->where('is_active', true)->orderBy('name')->get();
        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
        ];

        return view('printing.orders.create', [
            'products' => $products,
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'sizes' => PrintSize::query()->orderBy('name')->get(),
            'finishings' => PrintFinishing::query()->orderBy('name')->get(),
            'customers' => Customer::query()->orderBy('name')->get(),
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'priorities' => ['normal' => 'Normal', 'cepat' => 'Cepat', 'urgent' => 'Urgent', 'vip' => 'VIP'],
            'cuttingTypes' => ['standar' => 'Standar', 'presisi' => 'Presisi', 'laser' => 'Laser'],
            'divisions' => [1 => 'Deskprint', 2 => 'Digital Printing', 3 => 'Offset'],
            'store' => $store,
        ]);
    }

    public function estimateOrder(Request $request, OrderPriceEstimator $estimator): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_category' => ['nullable', 'string', 'max:100'],
            'priority' => ['nullable', 'in:normal,cepat,urgent,vip'],
            'product_id' => ['nullable', 'exists:print_products,id'],
            'finishing_id' => ['nullable', 'exists:print_finishings,id'],
            'qty' => ['required', 'numeric', 'min:0.01'],
            'cutting_type' => ['nullable', 'string', 'max:50'],
            'extra_cost' => ['nullable', 'numeric', 'min:0'],
            'design_cost' => ['nullable', 'numeric', 'min:0'],
            'revision_cost' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'dimension_p' => ['nullable', 'numeric', 'min:0'],
            'dimension_l' => ['nullable', 'numeric', 'min:0'],
            'print_count' => ['nullable', 'integer', 'min:1'],
        ]);

        $product = isset($validated['product_id']) ? PrintProduct::query()->find($validated['product_id']) : null;
        $isPxL = ($product?->price_calculation_mode ?? 'qty') === 'pxl';
        $dimensionP = max((float) ($validated['dimension_p'] ?? 0), 0);
        $dimensionL = max((float) ($validated['dimension_l'] ?? 0), 0);
        $pxlResult = $dimensionP > 0 && $dimensionL > 0
            ? round($dimensionP * $dimensionL, 4)
            : 0;

        if ($isPxL && $pxlResult <= 0) {
            throw ValidationException::withMessages([
                'dimension_p' => 'Untuk produk mode PXL, panjang dan lebar wajib diisi lebih dari 0.',
                'dimension_l' => 'Untuk produk mode PXL, panjang dan lebar wajib diisi lebih dari 0.',
            ]);
        }

        $printCount = max((int) ($validated['print_count'] ?? 1), 1);
        $validated['qty'] = $isPxL ? $pxlResult * $printCount : (float) $validated['qty'];

        $this->assertMinimumOrder($validated['product_id'] ?? null, (float) $validated['qty']);

        return response()->json($estimator->estimate($validated));
    }

    public function reports(Request $request): View
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();

        $orders = PrintOrder::query()
            ->with(['customer', 'items.product'])
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $topServices = PrintOrderItem::query()
            ->selectRaw('product_id, SUM(qty) total_qty')
            ->whereHas('order', fn ($q) => $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]))
            ->groupBy('product_id')
            ->with('product:id,name')
            ->orderByDesc('total_qty')
            ->limit(10)
            ->get();

        $debtOrders = PrintOrder::query()
            ->with(['customer:id,name,phone', 'items:id,print_order_id,notes,product_id', 'items.product:id,name'])
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('customer_id')
            ->where('remaining_amount', '>', 0)
            ->orderByDesc('order_date')
            ->get();

        return view('printing.reports', compact('orders', 'topServices', 'debtOrders', 'from', 'to'));
    }

    public function exportDebtReportCsv(Request $request)
    {
        [$from, $to] = $this->resolveReportRange($request);
        $debtOrders = $this->debtOrdersQuery($from, $to)->get();
        $filename = 'laporan-hutang-piutang-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv';

        return Response::streamDownload(function () use ($debtOrders) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Nama Customer', 'No HP', 'Orderan Masih Hutang', 'Nilai Hutang']);

            foreach ($debtOrders as $order) {
                fputcsv($handle, [
                    $order->customer?->name ?? '-',
                    $order->customer?->phone ?? '-',
                    $order->order_number ?? $order->code ?? ('#'.$order->id),
                    (float) $order->remaining_amount,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function exportDebtReportXlsx(Request $request)
    {
        [$from, $to] = $this->resolveReportRange($request);
        $debtOrders = $this->debtOrdersQuery($from, $to)->get();
        $filename = 'laporan-hutang-piutang-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Hutang Piutang');
        $sheet->fromArray(['Nama Customer', 'No HP', 'Orderan Masih Hutang', 'Nilai Hutang'], null, 'A1');

        $row = 2;
        foreach ($debtOrders as $order) {
            $sheet->fromArray([
                $order->customer?->name ?? '-',
                $order->customer?->phone ?? '-',
                $order->order_number ?? $order->code ?? ('#'.$order->id),
                (float) $order->remaining_amount,
            ], null, 'A'.$row);
            $row++;
        }

        $sheet->getStyle('D2:D'.$row)->getNumberFormat()->setFormatCode('#,##0.00');

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $content = ob_get_clean();

        return response($content, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function resolveReportRange(Request $request): array
    {
        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now();

        return [$from, $to];
    }

    private function debtOrdersQuery($from, $to)
    {
        return PrintOrder::query()
            ->with(['customer:id,name,phone'])
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('customer_id')
            ->where('remaining_amount', '>', 0)
            ->orderByDesc('order_date');
    }

    public function products(): View
    {
        $selectedCategory = request()->query('category');

        return view('printing.master.products', [
            'products' => PrintProduct::query()
                ->when($selectedCategory, fn ($query) => $query->where('category', $selectedCategory))
                ->latest()
                ->paginate(10)
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(),
            'selectedCategory' => $selectedCategory,
        ]);
    }

    public function createProduct(): View
    {
        return view('printing.master.products-create', [
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function editProduct(PrintProduct $product): View
    {
        return view('printing.master.products-edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function materials(): View
    {
        return view('printing.master.materials', [
            'materials' => PrintMaterial::query()->latest()->paginate(10),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
        ]);
    }

    public function sizes(): View
    {
        return view('printing.master.sizes', [
            'sizes' => PrintSize::query()->latest()->paginate(10),
        ]);
    }

    public function finishings(): View
    {
        return view('printing.master.finishings', [
            'finishings' => PrintFinishing::query()->latest()->paginate(10),
        ]);
    }

    public function production(Request $request): View
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $perPage = (int) $request->query('per_page', 20);
        $perPage = in_array($perPage, [10, 20, 50, 100], true) ? $perPage : 20;

        $ordersQuery = PrintOrder::query()
            ->with(['customer', 'product', 'items.product', 'creator', 'files'])
            ->when($search, fn ($query) => $query->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"));
            }))
            ->when($status, fn ($query) => $query->where('production_status', $status))
            ->whereIn('production_status', ['menunggu', 'dikerjakan']);

        return view('printing.production', [
            'orders' => (clone $ordersQuery)
                ->latest()
                ->paginate($perPage)
                ->withQueryString(),
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'statusLabels' => self::PRODUCTION_STATUS_LABELS,
            'status' => $status,
            'search' => $search,
            'perPage' => $perPage,
        ]);
    }

    public function payments(Request $request): View
    {
        $orderId = $request->query('order_id');

        $payments = PrintPayment::query()
            ->with('order.customer')
            ->when($orderId, fn ($query) => $query->where('print_order_id', $orderId))
            ->latest('payment_date')
            ->paginate(15)
            ->withQueryString();

        return view('printing.payments', [
            'payments' => $payments,
            'orders' => PrintOrder::with('customer')->latest()->limit(100)->get(),
            'selectedOrderId' => $orderId,
            'selectedOrder' => $orderId ? PrintOrder::with('customer')->find($orderId) : null,
        ]);
    }

    public function invoices(Request $request): View
    {
        $search = $request->query('search');

        $orders = PrintOrder::query()
            ->with('customer')
            ->when($search, fn ($query) => $query->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"));
            }))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('printing.invoices', compact('orders', 'search'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100', 'exists:categories,name'],
            'product_code' => ['nullable', 'string', 'max:50'],
            'product_size' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'ink_type' => ['nullable', 'string', 'max:100'],
            'production_system' => ['nullable', 'in:ps,pl'],
            'price_calculation_mode' => ['nullable', 'in:qty,pxl'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'hpp_value' => ['nullable', 'numeric', 'min:0'],
            'general_min_qty' => ['nullable', 'integer', 'min:1'],
            'reseller_min_qty' => ['nullable', 'integer', 'min:1'],
            'reseller_price' => ['nullable', 'numeric', 'min:0'],
            'reseller_besar_price' => ['nullable', 'numeric', 'min:0'],
            'reseller_kecil_price' => ['nullable', 'numeric', 'min:0'],
            'minimum_order' => ['nullable', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PrintProduct::create($validated + ['is_active' => (bool) ($validated['is_active'] ?? true)]);

        return redirect()
            ->route('printing.master.products.index')
            ->with('success', 'Produk/Layanan percetakan berhasil ditambahkan.');
    }

    public function updateProduct(Request $request, PrintProduct $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100', 'exists:categories,name'],
            'product_code' => ['nullable', 'string', 'max:50'],
            'product_size' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'production_system' => ['nullable', 'in:ps,pl'],
            'price_calculation_mode' => ['nullable', 'in:qty,pxl'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'hpp_value' => ['nullable', 'numeric', 'min:0'],
            'general_min_qty' => ['nullable', 'integer', 'min:1'],
            'reseller_min_qty' => ['nullable', 'integer', 'min:1'],
            'reseller_price' => ['nullable', 'numeric', 'min:0'],
            'reseller_besar_price' => ['nullable', 'numeric', 'min:0'],
            'reseller_kecil_price' => ['nullable', 'numeric', 'min:0'],
            'minimum_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $product->update($validated + ['is_active' => (bool) ($validated['is_active'] ?? false)]);

        return redirect()
            ->route('printing.master.products.index')
            ->with('success', 'Produk/Layanan percetakan berhasil diperbarui.');
    }

    public function destroyProduct(PrintProduct $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Produk/Layanan percetakan berhasil dihapus.');
    }

    public function storeMaterial(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'grammage' => ['nullable', 'string', 'max:100'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'width_cm' => ['nullable', 'numeric', 'min:0'],
            'length_cm' => ['nullable', 'numeric', 'min:0'],
            'stock_qty' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:30'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'extra_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'],
            'inventory_product_id' => ['nullable', 'exists:products,id'],
        ]);

        PrintMaterial::create($validated);

        return back()->with('success', 'Bahan percetakan berhasil ditambahkan.');
    }

    public function updateMaterial(Request $request, PrintMaterial $material): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'grammage' => ['nullable', 'string', 'max:100'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'stock_qty' => ['nullable', 'numeric', 'min:0'],
            'cost_per_unit' => ['nullable', 'numeric', 'min:0'],
            'extra_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $material->update($validated);

        return back()->with('success', 'Bahan percetakan berhasil diperbarui.');
    }

    public function destroyMaterial(PrintMaterial $material): RedirectResponse
    {
        $material->delete();

        return back()->with('success', 'Bahan percetakan berhasil dihapus.');
    }

    public function storeSize(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string'],
        ]);

        PrintSize::create($validated + ['unit' => $validated['unit'] ?? 'cm']);

        return back()->with('success', 'Ukuran percetakan berhasil ditambahkan.');
    }

    public function updateSize(Request $request, PrintSize $size): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'width' => ['nullable', 'numeric', 'min:0'],
            'height' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:20'],
        ]);

        $size->update($validated);

        return back()->with('success', 'Ukuran percetakan berhasil diperbarui.');
    }

    public function destroySize(PrintSize $size): RedirectResponse
    {
        $size->delete();

        return back()->with('success', 'Ukuran percetakan berhasil dihapus.');
    }

    public function storeFinishing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'extra_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['extra_price'] = $validated['extra_price'] ?? 0;

        PrintFinishing::create($validated);

        return back()->with('success', 'Finishing percetakan berhasil ditambahkan.');
    }

    public function updateFinishing(Request $request, PrintFinishing $finishing): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'extra_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['extra_price'] = $validated['extra_price'] ?? 0;

        $finishing->update($validated);

        return back()->with('success', 'Finishing percetakan berhasil diperbarui.');
    }

    public function destroyFinishing(PrintFinishing $finishing): RedirectResponse
    {
        $finishing->delete();

        return back()->with('success', 'Finishing percetakan berhasil dihapus.');
    }


    private function findDuplicateNewCustomer(array $validated): ?Customer
    {
        if (empty($validated['new_customer_email']) && empty($validated['new_customer_phone'])) {
            return null;
        }

        return Customer::query()
            ->where(function ($query) use ($validated) {
                if (! empty($validated['new_customer_email'])) {
                    $query->where('email', $validated['new_customer_email']);
                }

                if (! empty($validated['new_customer_phone'])) {
                    if (! empty($validated['new_customer_email'])) {
                        $query->orWhere('phone', $validated['new_customer_phone']);
                    } else {
                        $query->where('phone', $validated['new_customer_phone']);
                    }
                }
            })
            ->first();
    }

    public function storeOrder(Request $request, OrderPriceEstimator $estimator): RedirectResponse
    {
        $isCreatingNewCustomer = $request->input('customer_id') === '__new__';
        if ($isCreatingNewCustomer) {
            $request->merge(['customer_id' => null]);
        }

        abort_unless(auth()->user()?->can('print.order.create'), 403);

        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:50'],
            'new_customer_email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'new_customer_address' => ['nullable', 'string'],
            'product_id' => ['nullable', 'exists:print_products,id'],
            'order_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'additional_notes' => ['nullable', 'string'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'extra_cost' => ['nullable', 'numeric', 'min:0'],
            'design_cost' => ['nullable', 'numeric', 'min:0'],
            'revision_cost' => ['nullable', 'numeric', 'min:0'],
            'dp_amount' => ['nullable', 'numeric', 'min:0'],
            'design_file' => ['nullable', 'file', 'max:20480'],
            'production_status' => ['nullable', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'delivery_status' => ['nullable', 'in:menunggu_pengambilan,diambil,dikirim'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category_id' => ['nullable', 'exists:categories,id'],
            'items.*.priority' => ['nullable', 'in:normal,cepat,urgent,vip'],
            'items.*.product_id' => ['nullable', 'exists:print_products,id'],
            'items.*.material_id' => ['nullable', 'exists:print_materials,id'],
            'items.*.size_id' => ['nullable', 'exists:print_sizes,id'],
            'items.*.ukuran_text' => ['nullable', 'string', 'max:255'],
            'items.*.order_name' => ['nullable', 'string', 'max:255'],
            'items.*.due_date' => ['nullable', 'date'],
            'items.*.due_time' => ['nullable', 'date_format:H:i'],
            'items.*.finishing_id' => ['nullable', 'exists:print_finishings,id'],
            'items.*.cutting_type' => ['nullable', 'string', 'max:50'],
            'items.*.division_id' => ['nullable', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.dimension_p' => ['nullable', 'numeric', 'min:0'],
            'items.*.dimension_l' => ['nullable', 'numeric', 'min:0'],
            'items.*.print_count' => ['nullable', 'integer', 'min:1'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        if ($isCreatingNewCustomer && empty($validated['new_customer_name'])) {
            return back()
                ->withErrors(['new_customer_name' => 'Nama customer baru wajib diisi.'])
                ->withInput();
        }

        if ($isCreatingNewCustomer && ($duplicateCustomer = $this->findDuplicateNewCustomer($validated))) {
            $duplicateMessage = 'data pelanggan ini sudah ada di database dengan atas nama ' . $duplicateCustomer->name . ' nomer telp ' . ($duplicateCustomer->phone ?? '-');

            return back()
                ->withErrors(['new_customer_name' => $duplicateMessage])
                ->with('duplicate_customer_alert', $duplicateMessage)
                ->withInput([
                    'customer_id' => '',
                    'new_customer_name' => '',
                    'new_customer_phone' => '',
                    'new_customer_email' => '',
                    'new_customer_address' => '',
                ] + $request->except(['new_customer_name', 'new_customer_phone', 'new_customer_email', 'new_customer_address']));
        }

        foreach ($validated['items'] as $index => $item) {
            $product = isset($item['product_id']) ? PrintProduct::query()->find($item['product_id']) : null;
            $isPxL = ($product?->price_calculation_mode ?? 'qty') === 'pxl';
            $dimensionP = max((float) ($item['dimension_p'] ?? 0), 0);
            $dimensionL = max((float) ($item['dimension_l'] ?? 0), 0);
            $pxlResult = $dimensionP > 0 && $dimensionL > 0
                ? round($dimensionP * $dimensionL, 4)
                : 0;
            $printCount = max((int) ($item['print_count'] ?? 1), 1);
            $qty = $isPxL && $pxlResult > 0
                ? $pxlResult * $printCount
                : (float) ($item['qty'] ?? 0);

            if ($isPxL && $pxlResult <= 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.dimension_p" => 'Untuk produk mode PXL, panjang wajib diisi lebih dari 0.',
                    "items.{$index}.dimension_l" => 'Untuk produk mode PXL, lebar wajib diisi lebih dari 0.',
                ]);
            }

            $this->assertMinimumOrder($item['product_id'] ?? null, $qty, "items.{$index}.qty");
        }

        $order = DB::transaction(function () use ($validated, $request, $estimator) {
            $resolvedCustomerId = $validated['customer_id'] ?? null;
            $resolvedCustomerCategory = 'pelanggan biasa';

            if ($resolvedCustomerId) {
                $resolvedCustomerCategory = strtolower(trim((string) (Customer::query()
                    ->whereKey($resolvedCustomerId)
                    ->value('category') ?: 'pelanggan biasa')));
            }

            if (! $resolvedCustomerId && ! empty($validated['new_customer_name'])) {
                $customer = Customer::create([
                    'name' => $validated['new_customer_name'],
                    'category' => 'pelanggan biasa',
                    'phone' => $validated['new_customer_phone'] ?? null,
                    'email' => $validated['new_customer_email'] ?? null,
                    'address' => $validated['new_customer_address'] ?? null,
                ]);
                $resolvedCustomerId = $customer->id;
            }

            $pricedItems = collect($validated['items'])->map(function ($item) use ($estimator, $resolvedCustomerId, $resolvedCustomerCategory) {
                $product = isset($item['product_id']) ? PrintProduct::query()->find($item['product_id']) : null;
                $isPxL = ($product?->price_calculation_mode ?? 'qty') === 'pxl';

                $dimensionP = max((float) ($item['dimension_p'] ?? 0), 0);
                $dimensionL = max((float) ($item['dimension_l'] ?? 0), 0);
                $pxlResult = $dimensionP > 0 && $dimensionL > 0
                    ? round($dimensionP * $dimensionL, 4)
                    : 0;
                $printCount = max((int) ($item['print_count'] ?? 1), 1);
                $qty = $isPxL
                    ? $pxlResult * $printCount
                    : (float) ($item['qty'] ?? 1);
                $ukuranText = $item['ukuran_text'] ?? null;
                if ($dimensionP > 0 && $dimensionL > 0) {
                    $formattedP = rtrim(rtrim(number_format($dimensionP, 2, '.', ''), '0'), '.');
                    $formattedL = rtrim(rtrim(number_format($dimensionL, 2, '.', ''), '0'), '.');
                    $ukuranText = $formattedP . ' x ' . $formattedL . ' m';
                }

                $estimation = $estimator->estimate([
                    'customer_id' => $resolvedCustomerId,
                    'customer_category' => $resolvedCustomerCategory,
                    'product_id' => $item['product_id'] ?? null,
                    'finishing_id' => $item['finishing_id'] ?? null,
                    'qty' => $qty,
                    'priority' => $item['priority'] ?? 'normal',
                    'cutting_type' => $item['cutting_type'] ?? 'standar',
                ]);

                $unitPrice = (float) ($estimation['unit_price'] ?? 0);

                return $item + [
                    'qty' => $qty,
                    'dimension_p' => $dimensionP > 0 ? $dimensionP : null,
                    'dimension_l' => $dimensionL > 0 ? $dimensionL : null,
                    'ukuran_text' => $ukuranText,
                    'unit_price' => $unitPrice,
                    'price' => $unitPrice,
                ];
            })->values()->all();

            $subtotal = collect($pricedItems)->sum(fn ($item) => (float) $item['qty'] * (float) ($item['unit_price'] ?? 0));
            $discount = (float) ($validated['discount'] ?? 0);
            $shipping = (float) ($validated['shipping_cost'] ?? 0);
            $designCost = (float) ($validated['design_cost'] ?? 0);
            $extraCost = (float) ($validated['extra_cost'] ?? 0);
            $revisionCost = (float) ($validated['revision_cost'] ?? 0);
            $taxRate = (float) ($validated['tax'] ?? 0);
            $beforeTax = max($subtotal + $shipping + $designCost + $extraCost + $revisionCost - $discount, 0);
            $taxAmount = round($beforeTax * ($taxRate / 100), 2);
            $total = round($beforeTax + $taxAmount, 2);
            $dp = min((float) ($validated['dp_amount'] ?? 0), $total);

            $orderNumber = $this->generateOrderNumber();

            $order = PrintOrder::create([
                'code' => $orderNumber,
                'order_number' => $orderNumber,
                'customer_id' => $resolvedCustomerId,
                'product_id' => $validated['product_id'] ?? collect($pricedItems)->pluck('product_id')->filter()->first(),
                'order_date' => $validated['order_date'],
                'deadline' => $this->resolveOrderDeadline($validated['deadline'] ?? null, $pricedItems),
                'notes' => $validated['notes'] ?? null,
                'additional_notes' => $validated['additional_notes'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'design_cost' => $designCost,
                'extra_cost' => $extraCost,
                'revision_cost' => $revisionCost,
                'tax' => $taxRate,
                'total' => $total,
                'selling_price' => $total,
                'dp_amount' => $dp,
                'paid_amount' => $dp,
                'remaining_amount' => round(max($total - $dp, 0), 2),
                'payment_status' => $this->resolvePaymentStatus($total, $dp),
                'production_status' => $validated['production_status'] ?? 'menunggu',
                'status' => 'menunggu',
                'delivery_status' => $validated['delivery_status'] ?? 'menunggu_pengambilan',
                'created_by' => auth()->id(),
            ]);

            $designPath = null;
            $designOriginalName = null;
            if ($request->hasFile('design_file')) {
                $file = $request->file('design_file');
                $designPath = $file->store('printing/orders', 'public');
                $designOriginalName = $file->getClientOriginalName();
            }

            foreach ($pricedItems as $item) {
                PrintOrderItem::create([
                    'print_order_id' => $order->id,
                    'category_id' => $item['category_id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'material_id' => $item['material_id'] ?? null,
                    'size_id' => $item['size_id'] ?? null,
                    'ukuran_text' => $item['ukuran_text'] ?? null,
                    'order_name' => $item['order_name'] ?? null,
                    'due_date' => $item['due_date'] ?? null,
                    'due_time' => $item['due_time'] ?? null,
                    'finishing_id' => $item['finishing_id'] ?? null,
                    'priority' => $item['priority'] ?? 'normal',
                    'cutting_type' => $item['cutting_type'] ?? null,
                    'division_id' => $item['division_id'] ?? null,
                    'qty' => $item['qty'],
                    'dimension_p' => $item['dimension_p'] ?? null,
                    'dimension_l' => $item['dimension_l'] ?? null,
                    'unit_price' => (float) ($item['unit_price'] ?? $item['price'] ?? 0),
                    'price' => (float) ($item['unit_price'] ?? $item['price'] ?? 0),
                    'subtotal' => round((float) $item['qty'] * (float) ($item['unit_price'] ?? $item['price'] ?? 0), 2),
                    'notes' => $item['notes'] ?? null,
                    'design_file' => $designPath,
                ]);
            }

            if ($designPath !== null) {
                PrintFile::create([
                    'print_order_id' => $order->id,
                    'file_name' => $designOriginalName,
                    'file_path' => $designPath,
                    'status' => 'file_diterima',
                    'notes' => 'Upload saat create order',
                ]);
            }

            PrintStatusLog::create([
                'print_order_id' => $order->id,
                'status' => 'created',
                'notes' => 'Order percetakan dibuat',
                'created_by' => auth()->id(),
            ]);

            $this->syncFinanceOnOrderCreated($order);
            $this->syncFinanceHppEntries($order);

            if ($dp > 0) {
                $this->createFinancePaymentEntry($order, $dp, 'DP order percetakan ' . $order->code, true);
            }

            return $order;
        });

        $redirectRoute = auth()->user()?->can('print.order.view')
            ? redirect()->route('printing.orders.receipt', ['order' => $order])
            : redirect()->route('printing.orders.create');

        return $redirectRoute->with('success', 'Pesanan percetakan berhasil dibuat.');
    }

    public function show(PrintOrder $order, WhatsAppService $whatsAppService): View
    {
        $order->load([
            'customer', 'product', 'material', 'inkProfile', 'components.material',
            'items.product', 'items.material', 'items.size', 'items.finishing',
            'payments', 'files', 'statusLogs',
        ]);

        $financialTransactions = Finance::query()
            ->where('reference_type', 'print_order')
            ->where('reference_id', $order->id)
            ->latest('recorded_at')
            ->latest('id')
            ->get();

        return view('printing.show', [
            'order' => $order,
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'financialTransactions' => $financialTransactions,
            'statusLabels' => self::PRODUCTION_STATUS_LABELS,
            'paymentStatusLabels' => self::PAYMENT_STATUS_LABELS,
            'deliveryStatusLabels' => self::DELIVERY_STATUS_LABELS,
            'nextProductionStatuses' => $this->nextProductionStatuses($order->production_status),
            'whatsappNotifications' => $this->buildOrderWhatsappNotifications($order, $whatsAppService),
        ]);
    }

    public function editOrder(PrintOrder $order): View
    {
        $order->load('items');
        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
        ];

        return view('printing.orders.edit', [
            'order' => $order,
            'products' => PrintProduct::query()->where('is_active', true)->orderBy('name')->get(),
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'sizes' => PrintSize::query()->orderBy('name')->get(),
            'finishings' => PrintFinishing::query()->orderBy('name')->get(),
            'customers' => Customer::query()->orderBy('name')->get(),
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'store' => $store,
        ]);
    }

    public function updateOrder(Request $request, PrintOrder $order): RedirectResponse
    {
        $isCreatingNewCustomer = ! $request->filled('customer_id');

        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'new_customer_name' => ['nullable', 'string', 'max:255'],
            'new_customer_phone' => ['nullable', 'string', 'max:50'],
            'new_customer_email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'new_customer_address' => ['nullable', 'string'],
            'order_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'production_status' => ['nullable', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'items' => ['required', 'array', 'min:1'],
            'items.*.category_id' => ['nullable', 'exists:categories,id'],
            'items.*.product_id' => ['nullable', 'exists:print_products,id'],
            'items.*.material_id' => ['nullable', 'exists:print_materials,id'],
            'items.*.size_id' => ['nullable', 'exists:print_sizes,id'],
            'items.*.finishing_id' => ['nullable', 'exists:print_finishings,id'],
            'items.*.order_name' => ['nullable', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.dimension_p' => ['nullable', 'numeric', 'min:0'],
            'items.*.dimension_l' => ['nullable', 'numeric', 'min:0'],
            'items.*.print_count' => ['nullable', 'integer', 'min:1'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        if ($isCreatingNewCustomer && empty($validated['new_customer_name'])) {
            return back()
                ->withErrors(['new_customer_name' => 'Nama customer baru wajib diisi saat customer belum tersedia.'])
                ->withInput();
        }

        if ($isCreatingNewCustomer && ($duplicateCustomer = $this->findDuplicateNewCustomer($validated))) {
            $duplicateMessage = 'data pelanggan ini sudah ada di database dengan atas nama ' . $duplicateCustomer->name . ' nomer telp ' . ($duplicateCustomer->phone ?? '-');

            return back()
                ->withErrors(['new_customer_name' => $duplicateMessage])
                ->with('duplicate_customer_alert', $duplicateMessage)
                ->withInput([
                    'customer_id' => '',
                    'new_customer_name' => '',
                    'new_customer_phone' => '',
                    'new_customer_email' => '',
                    'new_customer_address' => '',
                ] + $request->except(['new_customer_name', 'new_customer_phone', 'new_customer_email', 'new_customer_address']));
        }

        foreach ($validated['items'] as $index => $item) {
            $product = isset($item['product_id']) ? PrintProduct::query()->find($item['product_id']) : null;
            $isPxL = ($product?->price_calculation_mode ?? 'qty') === 'pxl';
            $dimensionP = max((float) ($item['dimension_p'] ?? 0), 0);
            $dimensionL = max((float) ($item['dimension_l'] ?? 0), 0);
            $pxlResult = $dimensionP > 0 && $dimensionL > 0
                ? round($dimensionP * $dimensionL, 4)
                : 0;
            $printCount = max((int) ($item['print_count'] ?? 1), 1);
            $qty = $isPxL && $pxlResult > 0
                ? $pxlResult * $printCount
                : (float) ($item['qty'] ?? 0);

            $this->assertMinimumOrder($item['product_id'] ?? null, $qty, "items.{$index}.qty");
        }

        DB::transaction(function () use ($order, $validated): void {
            $resolvedCustomerId = $validated['customer_id'] ?? null;
            if (! $resolvedCustomerId && ! empty($validated['new_customer_name'])) {
                $customer = Customer::create([
                    'name' => $validated['new_customer_name'],
                    'category' => 'pelanggan biasa',
                    'phone' => $validated['new_customer_phone'] ?? null,
                    'email' => $validated['new_customer_email'] ?? null,
                    'address' => $validated['new_customer_address'] ?? null,
                ]);
                $resolvedCustomerId = $customer->id;
            }

            $normalizedItems = collect($validated['items'])->map(function ($item) {
                $product = isset($item['product_id']) ? PrintProduct::query()->find($item['product_id']) : null;
                $isPxL = ($product?->price_calculation_mode ?? 'qty') === 'pxl';
                $dimensionP = max((float) ($item['dimension_p'] ?? 0), 0);
                $dimensionL = max((float) ($item['dimension_l'] ?? 0), 0);
                $pxlResult = $dimensionP > 0 && $dimensionL > 0
                    ? round($dimensionP * $dimensionL, 4)
                    : 0;
                $printCount = max((int) ($item['print_count'] ?? 1), 1);
                $qty = $isPxL && $pxlResult > 0
                    ? $pxlResult * $printCount
                    : (float) ($item['qty'] ?? 0);

                return [
                    ...$item,
                    'normalized_qty' => $qty,
                ];
            })->values();

            $subtotal = $normalizedItems->sum(fn ($item) => (float) ($item['normalized_qty'] ?? 0) * (float) $item['price']);
            $discount = (float) ($validated['discount'] ?? 0);
            $shipping = (float) ($validated['shipping_cost'] ?? 0);
            $total = round(max($subtotal - $discount, 0) + $shipping, 2);
            $paid = (float) $order->dp_amount + (float) $order->payments()->sum('amount');
            $remaining = round(max($total - $paid, 0), 2);

            $order->update([
                'customer_id' => $resolvedCustomerId,
                'product_id' => $normalizedItems->pluck('product_id')->filter()->first(),
                'order_date' => $validated['order_date'],
                'deadline' => $this->resolveOrderDeadline($validated['deadline'] ?? null, $normalizedItems->all()),
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'total' => $total,
                'selling_price' => $total,
                'remaining_amount' => $remaining,
                'payment_status' => $this->resolvePaymentStatus($total, $paid),
                'production_status' => $validated['production_status'] ?? $order->production_status,
            ]);

            $order->items()->delete();

            foreach ($normalizedItems as $item) {
                $dimensionP = max((float) ($item['dimension_p'] ?? 0), 0);
                $dimensionL = max((float) ($item['dimension_l'] ?? 0), 0);
                $qty = (float) ($item['normalized_qty'] ?? 0);
                $ukuranText = $item['ukuran_text'] ?? null;
                if ($dimensionP > 0 && $dimensionL > 0) {
                    $formattedP = rtrim(rtrim(number_format($dimensionP, 2, '.', ''), '0'), '.');
                    $formattedL = rtrim(rtrim(number_format($dimensionL, 2, '.', ''), '0'), '.');
                    $ukuranText = $formattedP . ' x ' . $formattedL . ' m';
                }

                PrintOrderItem::create([
                    'print_order_id' => $order->id,
                    'category_id' => $item['category_id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'material_id' => $item['material_id'] ?? null,
                    'size_id' => $item['size_id'] ?? null,
                    'ukuran_text' => $ukuranText,
                    'order_name' => $item['order_name'] ?? null,
                    'finishing_id' => $item['finishing_id'] ?? null,
                    'qty' => $qty,
                    'dimension_p' => $dimensionP > 0 ? $dimensionP : null,
                    'dimension_l' => $dimensionL > 0 ? $dimensionL : null,
                    'unit_price' => (float) $item['price'],
                    'price' => $item['price'],
                    'subtotal' => round($qty * (float) $item['price'], 2),
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            $this->syncFinanceHppEntries($order);
        });

        return redirect()->route('printing.show', $order)->with('success', 'Pesanan percetakan berhasil diperbarui.');
    }

    public function updateStatus(Request $request, PrintOrder $order): RedirectResponse
    {
        if ($request->input('source') === 'order_show') {
            abort_unless(auth()->user()?->can('print.order.view'), 403);
            if ($order->production_status !== 'selesai' || $order->delivery_status !== 'menunggu_pengambilan') {
                return back()->withErrors([
                    'delivery_status' => 'Order hanya bisa diubah ke Diambil saat produksi sudah selesai.',
                ]);
            }

            $order->update([
                'delivery_status' => 'diambil',
            ]);

            PrintStatusLog::create([
                'print_order_id' => $order->id,
                'status' => 'diambil',
                'notes' => $request->input('notes') ?: $this->defaultStatusLogNote('diambil'),
                'created_by' => auth()->id(),
            ]);

            return back()->with('success', 'Status penyerahan order berhasil diperbarui menjadi Diambil.');
        }

        abort_unless(auth()->user()?->can('print.production.manage'), 403);

        $validated = $request->validate([
            'production_status' => ['required', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'notes' => ['nullable', 'string'],
            'source' => ['required', 'in:production_module'],
        ], [
            'source.in' => 'Status order percetakan hanya bisa diperbarui dari modul Produksi.',
            'source.required' => 'Status order percetakan hanya bisa diperbarui dari modul Produksi.',
        ]);

        $transitions = [
            'menunggu' => ['menunggu', 'dikerjakan'],
            'dikerjakan' => ['dikerjakan', 'selesai'],
            'selesai' => ['selesai'],
        ];

        $currentStatus = in_array($order->production_status, PrintOrder::PRODUCTION_STATUSES, true)
            ? $order->production_status
            : 'menunggu';

        if (! in_array($validated['production_status'], $transitions[$currentStatus] ?? [$currentStatus], true)) {
            return back()->withErrors([
                'production_status' => 'Urutan status harus: Menunggu → Dikerjakan → Selesai.',
            ]);
        }

        $order->update([
            'production_status' => $validated['production_status'],
        ]);

        PrintStatusLog::create([
            'print_order_id' => $order->id,
            'status' => $validated['production_status'],
            'notes' => $validated['notes'] ?? $this->defaultStatusLogNote($validated['production_status']),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Status produksi order berhasil diperbarui.');
    }

    public function storePayment(Request $request, PrintOrder $order): RedirectResponse
    {
        $remainingBeforePayment = round(max((float) $order->total - (float) $order->paid_amount, 0), 2);

        if ($remainingBeforePayment <= 0) {
            return back()->withErrors([
                'amount' => 'Order ini sudah lunas. Tidak bisa menambahkan pembayaran lagi.',
            ]);
        }

        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        if ((float) $validated['amount'] > $remainingBeforePayment) {
            return back()->withErrors([
                'amount' => 'Nominal pembayaran melebihi sisa tagihan (Rp ' . number_format($remainingBeforePayment, 0, ',', '.') . ').',
            ]);
        }

        DB::transaction(function () use ($validated, $order, $remainingBeforePayment): void {
            PrintPayment::create([
                'print_order_id' => $order->id,
                'payment_date' => $validated['payment_date'],
                'amount' => $validated['amount'],
                'payment_method' => $validated['payment_method'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $paid = (float) $order->payments()->sum('amount') + (float) $order->dp_amount;
            $remaining = round(max((float) $order->total - $paid, 0), 2);

            $order->update([
                'paid_amount' => $paid,
                'remaining_amount' => $remaining,
                'payment_status' => $this->resolvePaymentStatus((float) $order->total, $paid),
            ]);

            $this->createFinancePaymentEntry($order, (float) $validated['amount'], 'Pembayaran order percetakan ' . $order->code, true);

            if ($remaining <= 0) {
                $this->createDebtSettlementEntry($order, $remainingBeforePayment);
            }
        });

        return back()->with('success', 'Pembayaran order percetakan berhasil dicatat.');
    }


    public function markAsDebt(PrintOrder $order): RedirectResponse
    {
        if ((float) $order->remaining_amount <= 0) {
            return back()->withErrors([
                'order_id' => 'Order sudah lunas, tidak bisa ditandai sebagai hutang/piutang.',
            ]);
        }

        $order->update([
            'payment_status' => 'piutang',
        ]);

        return back()->with('success', 'Status pembayaran order ditandai sebagai hutang/piutang.');
    }

    public function storeFile(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'design_file' => ['required', 'file', 'max:10240'],
            'status' => ['required', 'in:belum_ada_file,file_diterima,revisi,acc'],
            'notes' => ['nullable', 'string'],
        ]);

        $file = $validated['design_file'];
        $path = $file->store('printing-designs', 'public');
        $nextVersion = (int) $order->files()->max('version') + 1;

        PrintFile::create([
            'print_order_id' => $order->id,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'version' => $nextVersion,
            'status' => $validated['status'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'File desain berhasil diunggah.');
    }

    public function destroy(PrintOrder $order): RedirectResponse
    {
        abort_unless(auth()->user()?->hasRole(['admin', 'owner']), 403);

        DB::transaction(function () use ($order): void {
            Finance::query()
                ->where('reference_type', 'print_order')
                ->where('reference_id', $order->id)
                ->delete();

            $order->statusLogs()->delete();
            $order->files()->delete();
            $order->payments()->delete();
            $order->components()->delete();
            $order->items()->delete();
            $order->delete();
        });

        return redirect()->route('printing.orders.index')->with('success', 'Order percetakan berhasil dihapus.');
    }

    public function invoice(PrintOrder $order): View
    {
        $order->load([
            'customer',
            'payments',
            'items.category',
            'items.product',
            'items.material',
            'items.size',
            'items.finishing',
        ]);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        return view('printing.invoice', compact('order', 'store'));
    }

    public function receipt(PrintOrder $order): View
    {
        $order->load([
            'customer',
            'items.category',
            'items.product',
            'items.material',
            'items.size',
            'items.finishing',
            'payments',
        ]);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        $progressUrl = $this->buildProgressUrl($order);
        $progressQrUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=' . urlencode($progressUrl);
        $progressBarcodeUrl = 'https://bwipjs-api.metafloor.com/?bcid=code128&scale=2&includetext&text=' . urlencode($progressUrl);

        return view('printing.receipt', compact('order', 'store', 'progressUrl', 'progressQrUrl', 'progressBarcodeUrl'));
    }

    public function progress(PrintOrder $order): View
    {
        $order->load([
            'customer',
            'items.product',
            'items.material',
            'items.size',
            'items.finishing',
            'statusLogs.creator',
        ]);

        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
        ];

        return view('printing.progress', [
            'order' => $order,
            'store' => $store,
            'statusLabels' => self::PRODUCTION_STATUS_LABELS,
            'paymentStatusLabels' => self::PAYMENT_STATUS_LABELS,
            'deliveryStatusLabels' => self::DELIVERY_STATUS_LABELS,
        ]);
    }

    protected function syncFinanceOnOrderCreated(PrintOrder $order): void
    {
        if ((float) $order->remaining_amount <= 0) {
            return;
        }

        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
            'reference_type' => 'print_order',
            'reference_id' => $order->id,
            'type' => 'income',
            'category' => 'Hutang',
            'nominal' => (float) $order->remaining_amount,
            'note' => 'Piutang order percetakan - ' . $order->code,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => false,
            'source' => 'printing',
            'debt_direction' => 'in',
            'created_by' => auth()->id(),
        ]);
    }

    protected function createFinancePaymentEntry(PrintOrder $order, float $amount, string $note, bool $impactCash): void
    {
        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
            'reference_type' => 'print_order',
            'reference_id' => $order->id,
            'type' => 'income',
            'category' => 'Penjualan Percetakan',
            'nominal' => $amount,
            'note' => $note,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => $impactCash,
            'source' => 'printing',
            'created_by' => auth()->id(),
        ]);
    }

    protected function syncFinanceHppEntries(PrintOrder $order): void
    {
        $order->loadMissing('items.product');

        $hppNominal = (float) $order->items->sum(function (PrintOrderItem $item): float {
            $hpp = (float) ($item->product?->hpp_value ?? 0);

            return $hpp * (float) ($item->qty ?? 0);
        });

        Finance::query()
            ->where('reference_type', 'print_order')
            ->where('reference_id', $order->id)
            ->where('type', 'expense')
            ->where('category', 'HPP')
            ->where('source', 'printing')
            ->delete();

        if ($hppNominal <= 0) {
            return;
        }

        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
            'reference_type' => 'print_order',
            'reference_id' => $order->id,
            'type' => 'expense',
            'category' => 'HPP',
            'nominal' => round($hppNominal, 2),
            'note' => 'HPP Percetakan - ' . $order->code,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => false,
            'source' => 'printing',
            'created_by' => auth()->id(),
        ]);
    }

    protected function createDebtSettlementEntry(PrintOrder $order, float $remainingBeforePayment): void
    {
        $alreadyClosed = Finance::query()
            ->where('reference_type', 'print_order')
            ->where('reference_id', $order->id)
            ->where('category', 'Hutang')
            ->where('nominal', '<', 0)
            ->exists();

        if ($alreadyClosed) {
            return;
        }

        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
            'reference_type' => 'print_order',
            'reference_id' => $order->id,
            'type' => 'income',
            'category' => 'Hutang',
            'nominal' => -$remainingBeforePayment,
            'note' => 'Penutupan piutang percetakan - ' . $order->code,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => false,
            'source' => 'printing',
            'debt_direction' => 'in',
            'created_by' => auth()->id(),
        ]);
    }

    protected function resolvePaymentStatus(float $total, float $paid): string
    {
        if ($paid <= 0) {
            return 'belum_bayar';
        }

        if ($paid >= $total) {
            return 'lunas';
        }

        return 'dp';
    }

    protected function resolveOrderDeadline(?string $orderDeadline, array $items): ?string
    {
        if (! empty($orderDeadline)) {
            return $orderDeadline;
        }

        foreach ($items as $item) {
            if (! empty($item['due_date'])) {
                return $item['due_date'];
            }
        }

        return null;
    }

    protected function generateOrderNumber(): string
    {
        $date = now()->format('Ymd');
        $lastOrder = PrintOrder::query()->whereDate('created_at', now()->toDateString())->latest('id')->first();
        $next = 1;

        if ($lastOrder && preg_match('/(\d{4})$/', (string) ($lastOrder->code ?: $lastOrder->order_number), $matches)) {
            $next = ((int) $matches[1]) + 1;
        }

        return sprintf('PRT-%s-%04d', $date, $next);
    }

    protected function assertMinimumOrder(?int $productId, float $qty, string $field = 'qty'): void
    {
        if (! $productId) {
            return;
        }

        $product = PrintProduct::query()->find($productId);
        if (! $product) {
            return;
        }

        $minOrder = (float) ($product->price_calculation_mode === 'pxl'
            ? ($product->minimum_order ?? 0)
            : ($product->general_min_qty ?? 1));
        $minOrder = max($minOrder, 0.01);

        if ($qty < $minOrder) {
            throw ValidationException::withMessages([
                $field => "Minimal order untuk produk {$product->name} adalah {$minOrder}.",
            ]);
        }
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

        return back()->with('success', 'Profil tinta berhasil ditambahkan.');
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

        PrintOrderComponent::create([
            ...$validated,
            'print_order_id' => $order->id,
            'total_cost' => round((float) $validated['quantity'] * (float) $validated['unit_cost'], 2),
        ]);

        return back()->with('success', 'Komponen produksi berhasil ditambahkan.');
    }

    public function destroyComponent(PrintOrder $order, PrintOrderComponent $component): RedirectResponse
    {
        if ($component->print_order_id !== $order->id) {
            abort(404);
        }

        $component->delete();

        return back()->with('success', 'Komponen produksi berhasil dihapus.');
    }

    protected function nextProductionStatuses(?string $status): array
    {
        $transitions = [
            'menunggu' => ['menunggu', 'dikerjakan'],
            'dikerjakan' => ['dikerjakan', 'selesai'],
            'selesai' => ['selesai'],
        ];

        return $transitions[$status ?? 'menunggu'] ?? ['menunggu'];
    }

    protected function defaultStatusLogNote(string $status): string
    {
        return match ($status) {
            'menunggu' => 'Order masuk ke antrian produksi.',
            'dikerjakan' => 'Order mulai diproses produksi.',
            'selesai' => 'Produksi order telah selesai.',
            'diambil' => 'Pesanan telah diambil pelanggan.',
            'dikirim' => 'Pesanan telah dikirim ke pelanggan.',
            default => 'Status order diperbarui.',
        };
    }

    protected function buildOrderWhatsappNotifications(PrintOrder $order, WhatsAppService $whatsAppService): array
    {
        $storeName = Setting::getValue(Setting::STORE_NAME, config('app.name'));
        $storePhone = Setting::getValue(Setting::STORE_PHONE);
        $orderCode = $order->code ?? $order->order_number;
        $orderDate = optional($order->order_date)->translatedFormat('d F Y');
        $deadline = optional($order->deadline)->translatedFormat('d F Y');
        $total = number_format((float) $order->total, 0, ',', '.');
        $paid = number_format((float) $order->paid_amount, 0, ',', '.');
        $remaining = number_format((float) $order->remaining_amount, 0, ',', '.');
        $paymentStatus = self::PAYMENT_STATUS_LABELS[$order->payment_status] ?? strtoupper((string) $order->payment_status);
        $productionStatus = self::PRODUCTION_STATUS_LABELS[$order->production_status] ?? strtoupper((string) $order->production_status);
        $deliveryStatus = self::DELIVERY_STATUS_LABELS[$order->delivery_status] ?? strtoupper((string) $order->delivery_status);
        $customerName = $order->customer?->name ?? 'Pelanggan';
        $contact = $storePhone ?: '-';
        $phone = $order->customer?->phone;
        $progressUrl = $this->buildProgressUrl($order);
        $orderItems = $order->items()
            ->with(['product:id,name,price_calculation_mode,unit', 'material:id,name', 'size:id,name', 'finishing:id,name'])
            ->get();
        $totalPrintQty = (int) $orderItems
            ->sum(function (PrintOrderItem $item): float {
                $isPxL = ($item->product?->price_calculation_mode ?? 'qty') === 'pxl';
                if (! $isPxL) {
                    return (float) ($item->qty ?? 0);
                }

                $dimensionP = max((float) ($item->dimension_p ?? 0), 0);
                $dimensionL = max((float) ($item->dimension_l ?? 0), 0);
                $pxlResult = $dimensionP > 0 && $dimensionL > 0
                    ? round($dimensionP * $dimensionL, 4)
                    : 0;

                if ($pxlResult <= 0) {
                    return 0;
                }

                return max((float) round((float) ($item->qty ?? 0) / $pxlResult), 1);
            });
        $itemsSummary = $orderItems
            ->map(function (PrintOrderItem $item, int $index): string {
                $qty = rtrim(rtrim(number_format((float) ($item->qty ?? 0), 2, '.', ''), '0'), '.');
                $unit = $item->product?->unit ?: 'pcs';
                $price = number_format((float) ($item->price ?? 0), 0, ',', '.');
                $subtotal = number_format((float) ($item->subtotal ?? 0), 0, ',', '.');
                $productName = $item->order_name ?: ($item->product?->name ?? 'Layanan Percetakan');
                $materialName = $item->material?->name ?? '-';
                $sizeName = $item->size?->name ?? ($item->ukuran_text ?: '-');
                $finishingName = $item->finishing?->name ?? '-';
                $priority = filled($item->priority) ? ucfirst((string) $item->priority) : '-';
                $itemNotes = filled($item->notes) ? (string) $item->notes : '-';

                $dimensionText = '-';
                if ((float) ($item->dimension_p ?? 0) > 0 && (float) ($item->dimension_l ?? 0) > 0) {
                    $dimensionP = rtrim(rtrim(number_format((float) $item->dimension_p, 2, '.', ''), '0'), '.');
                    $dimensionL = rtrim(rtrim(number_format((float) $item->dimension_l, 2, '.', ''), '0'), '.');
                    $dimensionText = "{$dimensionP} x {$dimensionL} m";
                }

                return sprintf(
                    "%d) %s\n   - Qty: %s %s\n   - Bahan/Ukuran: %s / %s\n   - Finishing/Prioritas: %s / %s\n   - Dimensi: %s\n   - Harga: Rp %s | Subtotal: Rp %s\n   - Catatan item: %s",
                    $index + 1,
                    $productName,
                    $qty,
                    $unit,
                    $materialName,
                    $sizeName,
                    $finishingName,
                    $priority,
                    $dimensionText,
                    $price,
                    $subtotal,
                    $itemNotes
                );
            })
            ->implode("\n");
        $itemsSummary = $itemsSummary !== '' ? $itemsSummary : '-';
        $designFiles = $order->files()
            ->pluck('file_name')
            ->filter(fn ($fileName) => filled($fileName))
            ->unique()
            ->implode(', ');

        if ($designFiles === '') {
            $designFiles = $order->items()
                ->pluck('order_name')
                ->filter(fn ($fileName) => filled($fileName))
                ->unique()
                ->implode(', ');
        }

        if ($designFiles === '') {
            $designFiles = $order->items()
                ->pluck('design_file')
                ->filter(fn ($filePath) => filled($filePath))
                ->map(fn ($filePath) => basename((string) $filePath))
                ->unique()
                ->implode(', ');
        }
        $designFileText = $designFiles !== '' ? $designFiles : '-';
        $shippingCost = number_format((float) $order->shipping_cost, 0, ',', '.');
        $discount = number_format((float) $order->discount, 0, ',', '.');
        $dp = number_format((float) $order->dp_amount, 0, ',', '.');
        $notes = filled($order->notes) ? (string) $order->notes : '-';

        $messages = [
            [
                'key' => 'order_created',
                'label' => 'Notifikasi Order Diterima',
                'message' => "Halo {$customerName},\n\nPesanan percetakan Anda sudah kami terima di {$storeName}.\n\nDetail Pesanan\n- Kode: {$orderCode}\n- Tanggal order: {$orderDate}\n- Deadline: {$deadline}\n- Status produksi: {$productionStatus}\n- Status penyerahan: {$deliveryStatus}\n- Status pembayaran: {$paymentStatus}\n- Jumlah item: {$orderItems->count()}\n- Jumlah cetakan: {$totalPrintQty}\n- Nama file desain: {$designFileText}\n\nRincian Item\n{$itemsSummary}\n\nRingkasan Biaya\n- Subtotal: Rp " . number_format((float) $order->subtotal, 0, ',', '.') . "\n- Diskon: Rp {$discount}\n- Ongkir: Rp {$shippingCost}\n- DP: Rp {$dp}\n- Total: Rp {$total}\n- Sudah dibayar: Rp {$paid}\n- Sisa tagihan: Rp {$remaining}\n- Catatan order: {$notes}\n\nCek progress pesanan: {$progressUrl}\nKontak toko: {$contact}\n\nTerima kasih.",
            ],
            [
                'key' => 'order_progress',
                'label' => 'Notifikasi Update Status',
                'message' => "Halo {$customerName},\n\nUpdate pesanan {$orderCode}:\n- Status produksi: {$productionStatus}\n- Status penyerahan: {$deliveryStatus}\n- Status pembayaran: {$paymentStatus}\n- Deadline: {$deadline}\n- Jumlah item: {$orderItems->count()}\n- Jumlah cetakan: {$totalPrintQty}\n- Nama file desain: {$designFileText}\n\nRincian Item\n{$itemsSummary}\n\nRingkasan Biaya\n- Subtotal: Rp " . number_format((float) $order->subtotal, 0, ',', '.') . "\n- Diskon: Rp {$discount}\n- Ongkir: Rp {$shippingCost}\n- DP: Rp {$dp}\n- Total: Rp {$total}\n- Sudah dibayar: Rp {$paid}\n- Sisa tagihan: Rp {$remaining}\n- Catatan order: {$notes}\n\nCek progress pesanan: {$progressUrl}\nKontak toko: {$contact}",
            ],
            [
                'key' => 'order_done',
                'label' => 'Notifikasi Pesanan Selesai',
                'message' => "Halo {$customerName},\n\nPesanan {$orderCode} sudah selesai diproduksi dan siap diproses penyerahan.\n\nStatus saat ini\n- Status produksi: {$productionStatus}\n- Status penyerahan: {$deliveryStatus}\n- Status pembayaran: {$paymentStatus}\n- Deadline: {$deadline}\n\nRincian Item\n{$itemsSummary}\n\nRingkasan Biaya\n- Total: Rp {$total}\n- Sudah dibayar: Rp {$paid}\n- Sisa tagihan: Rp {$remaining}\n- Catatan order: {$notes}\n- Nama file desain: {$designFileText}\n\nCek progress pesanan: {$progressUrl}\nKontak toko: {$contact}\n\n{$storeName}",
            ],
        ];

        $notifications = array_map(function (array $item) use ($phone, $whatsAppService) {
            $item['link'] = $whatsAppService->buildLink($phone, $item['message']);
            $item['web_link'] = $whatsAppService->buildWebLink($phone, $item['message']);

            return $item;
        }, $messages);

        return [
            'phone' => $phone,
            'store_phone' => $storePhone,
            'items' => $notifications,
        ];
    }

    protected function buildProgressUrl(PrintOrder $order): string
    {
        $progressPath = URL::signedRoute('printing.progress', $order, absolute: false);

        return URL::to($progressPath);
    }
}
