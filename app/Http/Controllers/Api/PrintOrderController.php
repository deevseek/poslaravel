<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashSession;
use App\Models\Finance;
use App\Models\PrintOrder;
use App\Models\PrintOrderItem;
use App\Models\PrintPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrintOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orders = PrintOrder::with('customer')
            ->when($request->filled('search'), fn ($q) => $q->where('code', 'like', '%' . $request->string('search') . '%'))
            ->latest()
            ->paginate((int) $request->integer('per_page', 15));

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => ['nullable', 'exists:customers,id'],
            'order_date' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.price' => ['required', 'numeric', 'min:0'],
            'items.*.product_id' => ['nullable', 'exists:print_products,id'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'shipping_cost' => ['nullable', 'numeric', 'min:0'],
        ]);

        $order = DB::transaction(function () use ($validated) {
            $subtotal = collect($validated['items'])->sum(fn ($item) => (float) $item['qty'] * (float) $item['price']);
            $total = round($subtotal - (float) ($validated['discount'] ?? 0) + (float) ($validated['shipping_cost'] ?? 0), 2);
            $order = PrintOrder::create([
                'code' => 'PRT-' . now()->format('YmdHis'),
                'order_number' => 'PRT-' . now()->format('YmdHis'),
                'customer_id' => $validated['customer_id'] ?? null,
                'order_date' => $validated['order_date'],
                'subtotal' => $subtotal,
                'discount' => (float) ($validated['discount'] ?? 0),
                'shipping_cost' => (float) ($validated['shipping_cost'] ?? 0),
                'total' => $total,
                'selling_price' => $total,
                'remaining_amount' => $total,
                'payment_status' => 'piutang',
                'production_status' => 'draft',
                'status' => 'draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                PrintOrderItem::create([
                    'print_order_id' => $order->id,
                    'product_id' => $item['product_id'] ?? null,
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'subtotal' => round((float) $item['qty'] * (float) $item['price'], 2),
                ]);
            }

            Finance::create([
                'cash_session_id' => CashSession::active()->latest('opened_at')->value('id'),
                'reference_type' => 'print_order',
                'reference_id' => $order->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => $total,
                'note' => 'Piutang order percetakan ' . $order->code,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'printing',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);

            return $order;
        });

        return response()->json(['data' => $order->load('items')], 201);
    }

    public function show(PrintOrder $printOrder): JsonResponse
    {
        return response()->json(['data' => $printOrder->load(['items', 'payments', 'files'])]);
    }

    public function update(Request $request, PrintOrder $printOrder): JsonResponse
    {
        $validated = $request->validate([
            'production_status' => ['sometimes', 'in:' . implode(',', PrintOrder::PRODUCTION_STATUSES)],
            'delivery_status' => ['sometimes', 'in:menunggu_pengambilan,diambil,dikirim'],
            'notes' => ['nullable', 'string'],
        ]);

        $printOrder->update($validated);

        return response()->json(['data' => $printOrder->fresh()]);
    }

    public function destroy(PrintOrder $printOrder): JsonResponse
    {
        $printOrder->delete();

        return response()->json(status: 204);
    }

    public function payment(Request $request, PrintOrder $printOrder): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string'],
        ]);

        $payment = PrintPayment::create([
            'print_order_id' => $printOrder->id,
            'payment_date' => $validated['payment_date'],
            'amount' => $validated['amount'],
            'payment_method' => $validated['payment_method'],
            'notes' => $validated['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        return response()->json(['data' => $payment], 201);
    }
}
