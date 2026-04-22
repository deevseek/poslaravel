<?php

namespace App\Http\Controllers;

use App\Models\CashSession;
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
            ->with(['customer', 'product'])
            ->when($search, fn ($query) => $query->where(function ($inner) use ($search) {
                $inner->where('code', 'like', "%{$search}%")
                    ->orWhere('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', "%{$search}%"));
            }))
            ->when($status, fn ($query) => $query->where('production_status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'order_hari_ini' => PrintOrder::whereDate('order_date', now()->toDateString())->count(),
            'order_diproses' => PrintOrder::whereIn('production_status', ['diproses', 'finishing'])->count(),
            'order_selesai' => PrintOrder::where('production_status', 'selesai')->count(),
            'order_belum_lunas' => PrintOrder::where('payment_status', '!=', 'lunas')->count(),
            'omzet' => (float) PrintOrder::sum('paid_amount'),
        ];

        return view('printing.index', [
            'orders' => $orders,
            'summary' => $summary,
            'products' => PrintProduct::query()->where('is_active', true)->orderBy('name')->get(),
            'materials' => PrintMaterial::query()->orderBy('name')->get(),
            'sizes' => PrintSize::query()->orderBy('name')->get(),
            'finishings' => PrintFinishing::query()->orderBy('name')->get(),
            'inkProfiles' => InkProfile::query()->orderBy('printer_type')->get(),
            'customers' => Customer::query()->orderBy('name')->get(),
            'suppliers' => Supplier::query()->orderBy('name')->get(),
            'search' => $search,
            'status' => $status,
            'statuses' => PrintOrder::PRODUCTION_STATUSES,
            'latestOrders' => PrintOrder::with('customer')->latest()->limit(5)->get(),
        ]);
    }

    public function reports(Request $request): View
    {
        $from = $request->date('from', now()->startOfMonth());
        $to = $request->date('to', now());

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

        return view('printing.reports', compact('orders', 'topServices', 'from', 'to'));
    }

    public function storeProduct(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'material_type' => ['nullable', 'string', 'max:100'],
            'ink_type' => ['nullable', 'string', 'max:100'],
            'base_price' => ['required', 'numeric', 'min:0'],
            'minimum_order' => ['nullable', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        PrintProduct::create($validated + ['is_active' => (bool) ($validated['is_active'] ?? true)]);

        return back()->with('success', 'Produk/Layanan percetakan berhasil ditambahkan.');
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

    public function storeFinishing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'extra_price' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
        ]);

        PrintFinishing::create($validated + ['extra_price' => $validated['extra_price'] ?? 0]);

        return back()->with('success', 'Finishing percetakan berhasil ditambahkan.');
    }

    public function storeOrder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'product_id' => ['nullable', 'exists:print_products,id'],
            'order_date' => ['required', 'date'],
            'deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
            'dp_amount' => ['nullable', 'numeric', 'min:0'],
            'production_status' => ['nullable', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'delivery_status' => ['nullable', 'in:menunggu_pengambilan,diambil,dikirim'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:print_products,id'],
            'items.*.material_id' => ['nullable', 'exists:print_materials,id'],
            'items.*.size_id' => ['nullable', 'exists:print_sizes,id'],
            'items.*.finishing_id' => ['nullable', 'exists:print_finishings,id'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $subtotal = collect($validated['items'])->sum(fn ($item) => (float) $item['qty'] * (float) $item['price']);
            $discount = (float) ($validated['discount'] ?? 0);
            $shipping = (float) ($validated['shipping_cost'] ?? 0);
            $total = round(max($subtotal - $discount, 0) + $shipping, 2);
            $dp = min((float) ($validated['dp_amount'] ?? 0), $total);

            $order = PrintOrder::create([
                'code' => $this->generateOrderNumber(),
                'order_number' => $this->generateOrderNumber(),
                'customer_id' => $validated['customer_id'] ?? null,
                'product_id' => $validated['product_id'] ?? collect($validated['items'])->pluck('product_id')->filter()->first(),
                'order_date' => $validated['order_date'],
                'deadline' => $validated['deadline'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_cost' => $shipping,
                'total' => $total,
                'selling_price' => $total,
                'dp_amount' => $dp,
                'paid_amount' => $dp,
                'remaining_amount' => round(max($total - $dp, 0), 2),
                'payment_status' => $this->resolvePaymentStatus($total, $dp),
                'production_status' => $validated['production_status'] ?? 'draft',
                'status' => 'draft',
                'delivery_status' => $validated['delivery_status'] ?? 'menunggu_pengambilan',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                PrintOrderItem::create([
                    'print_order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'material_id' => $item['material_id'] ?? null,
                    'size_id' => $item['size_id'] ?? null,
                    'finishing_id' => $item['finishing_id'] ?? null,
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => round((float) $item['qty'] * (float) $item['price'], 2),
                    'notes' => $item['notes'] ?? null,
                ]);
            }

            PrintStatusLog::create([
                'print_order_id' => $order->id,
                'status' => 'created',
                'notes' => 'Order percetakan dibuat',
                'created_by' => auth()->id(),
            ]);

            $this->syncFinanceOnOrderCreated($order);

            if ($dp > 0) {
                $this->createFinancePaymentEntry($order, $dp, 'DP order percetakan ' . $order->code, true);
            }

            return $order;
        });

        return redirect()->route('printing.show', $order)->with('success', 'Pesanan percetakan berhasil dibuat.');
    }

    public function show(PrintOrder $order): View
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
        ]);
    }

    public function updateStatus(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'production_status' => ['required', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'notes' => ['nullable', 'string'],
        ]);

        $order->update(['production_status' => $validated['production_status']]);

        PrintStatusLog::create([
            'print_order_id' => $order->id,
            'status' => $validated['production_status'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        if ($validated['production_status'] === 'dibatalkan') {
            Finance::create([
                'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
                'reference_type' => 'print_order',
                'reference_id' => $order->id,
                'type' => 'expense',
                'category' => 'Pembatalan Percetakan',
                'nominal' => 0,
                'note' => 'Order dibatalkan: ' . $order->code,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'printing',
                'created_by' => auth()->id(),
            ]);
        }

        return back()->with('success', 'Status produksi order berhasil diperbarui.');
    }

    public function storePayment(Request $request, PrintOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $order): void {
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
                Finance::create([
                    'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
                    'reference_type' => 'print_order',
                    'reference_id' => $order->id,
                    'type' => 'income',
                    'category' => 'Hutang',
                    'nominal' => -(float) $order->total,
                    'note' => 'Penutupan piutang percetakan - ' . $order->code,
                    'recorded_at' => now()->toDateString(),
                    'impact_cash' => false,
                    'source' => 'printing',
                    'debt_direction' => 'in',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        return back()->with('success', 'Pembayaran order percetakan berhasil dicatat.');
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
        $order->delete();

        return redirect()->route('printing.index')->with('success', 'Order percetakan berhasil dihapus.');
    }

    public function invoice(PrintOrder $order): View
    {
        $order->load(['customer', 'items.product']);

        return view('printing.invoice', compact('order'));
    }

    public function receipt(PrintOrder $order): View
    {
        $order->load(['customer', 'payments']);

        return view('printing.receipt', compact('order'));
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

    // legacy methods retained for backward compatibility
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
}
