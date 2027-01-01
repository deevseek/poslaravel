<?php

namespace App\Http\Controllers\Api;

use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Support\ReceiptTemplate;
use App\Support\SequentialDocumentNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionController extends BaseApiResourceController
{
    protected string $model = Transaction::class;

    public function index(Request $request): JsonResponse
    {
        $query = Transaction::query()
            ->with(['customer', 'items.product'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = (string) $request->input('search');

                $query->where(function ($searchQuery) use ($search): void {
                    $searchQuery->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('payment_method', 'like', "%{$search}%")
                        ->orWhereHas('customer', function ($customerQuery) use ($search): void {
                            $customerQuery->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($request->filled('customer_id'), function ($query) use ($request): void {
                $query->where('customer_id', $request->integer('customer_id'));
            })
            ->when($request->filled('from'), function ($query) use ($request): void {
                $query->whereDate('created_at', '>=', $request->input('from'));
            })
            ->when($request->filled('to'), function ($query) use ($request): void {
                $query->whereDate('created_at', '<=', $request->input('to'));
            })
            ->latest();

        $perPage = $request->integer('per_page', 15);
        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'invoice_number' => ['nullable', 'string', 'max:255', 'unique:transactions,invoice_number'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'payment_method' => ['required', 'in:cash,transfer,e-wallet,debt'],
            'paid_amount' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_amount' => ['nullable', 'numeric', 'min:0'],
            'subtotal' => ['required_without:items', 'numeric', 'min:0'],
            'total' => ['nullable', 'numeric', 'min:0'],
            'change_amount' => ['nullable', 'numeric', 'min:0'],
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'exists:products,id'],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'items.*.hpp' => ['nullable', 'numeric', 'min:0'],
            'items.*.subtotal_hpp' => ['nullable', 'numeric', 'min:0'],
            'items.*.total' => ['nullable', 'numeric', 'min:0'],
        ]);

        $transaction = DB::transaction(function () use ($validated): Transaction {
            $itemsPayload = $validated['items'] ?? [];
            $discount = (float) ($validated['discount'] ?? 0);
            $discountPercent = min(100.0, (float) ($validated['discount_percent'] ?? 0));

            $subtotal = $itemsPayload !== []
                ? (float) collect($itemsPayload)
                    ->sum(fn (array $item): float => (float) $item['price'] * (int) $item['quantity'])
                : (float) ($validated['subtotal'] ?? 0);

            $itemDiscountTotal = 0.0;

            foreach ($itemsPayload as $item) {
                $price = (float) $item['price'];
                $quantity = (int) $item['quantity'];
                $gross = $price * $quantity;
                $nominal = min($gross, (float) ($item['discount'] ?? 0));
                $percent = min(100.0, (float) ($item['discount_percent'] ?? 0));
                $percentAmount = $gross * $percent / 100;
                $itemDiscount = min($gross, $nominal + $percentAmount);
                $lineTotal = max($gross - $itemDiscount, 0.0);

                $itemDiscountTotal += $itemDiscount;
                $lines[] = [
                    'item' => $item,
                    'gross' => round($gross, 2),
                    'discount' => round($itemDiscount, 2),
                    'total' => round($lineTotal, 2),
                ];
            }

            $base = max($subtotal - $itemDiscountTotal, 0.0);
            $transactionDiscount = min(
                $base,
                $discount + $base * $discountPercent / 100,
            );
            $net = max($base - $transactionDiscount, 0.0);

            $taxRate = (float) ($validated['tax_rate'] ?? 0);
            $taxAmount = $taxRate > 0
                ? round($net * $taxRate / 100, 2)
                : (float) ($validated['tax_amount'] ?? 0);
            $total = $net + $taxAmount;
            $paidAmount = (float) $validated['paid_amount'];

            if ($validated['payment_method'] !== 'debt' && $paidAmount < $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'Jumlah pembayaran kurang dari total.',
                ]);
            }

            if ($validated['payment_method'] === 'debt' && $paidAmount > $total) {
                throw ValidationException::withMessages([
                    'paid_amount' => 'DP tidak boleh melebihi total transaksi.',
                ]);
            }

            if ($validated['payment_method'] === 'debt' && $paidAmount > 0 && ! CashSession::active()->exists()) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Buka kas dahulu sebelum mencatat pembayaran tunai/DP.',
                ]);
            }

            if ($validated['payment_method'] !== 'debt' && ! CashSession::active()->exists()) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Buka kas dahulu sebelum transaksi tunai.',
                ]);
            }

            $transaction = Transaction::create([
                'invoice_number' => $validated['invoice_number'] ?? $this->generateInvoiceNumber(),
                'customer_id' => $validated['customer_id'] ?? null,
                'subtotal' => $subtotal,
                'discount' => $transactionDiscount,
                'item_discount' => round($itemDiscountTotal, 2),
                'discount_percent' => $discountPercent,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'total' => $total,
                'payment_method' => $validated['payment_method'],
                'paid_amount' => $paidAmount,
                'change_amount' => (float) ($validated['change_amount'] ?? max($paidAmount - $total, 0)),
            ]);

            if ($itemsPayload !== []) {
                foreach ($lines as $line) {
                    $item = $line['item'];
                    $product = Product::query()->findOrFail($item['product_id']);
                    $quantity = (int) $item['quantity'];
                    $hpp = (float) ($product->cost_price ?? 0);
                    $subtotalHpp = $hpp * $quantity;

                    $transaction->items()->create([
                        'product_id' => $product->id,
                        ...TransactionItem::snapshotForProduct($product),
                        'quantity' => $quantity,
                        'price' => $item['price'],
                        'discount' => $line['discount'],
                        'discount_percent' => min(100.0, (float) ($item['discount_percent'] ?? 0)),
                        'hpp' => $hpp,
                        'subtotal_hpp' => $subtotalHpp,
                        'total' => $line['total'],
                    ]);
                }
            }

            $this->postTransactionToFinance($transaction);

            return $transaction;
        });

        $transaction->load(['customer', 'items.product']);

        return response()->json([
            'data' => $transaction,
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $transaction = $this->findModel($request);
        $transaction->load(['customer', 'items.product']);

        return response()->json([
            'data' => $transaction,
        ]);
    }

    public function receipt(Request $request): JsonResponse
    {
        $transaction = $this->findModel($request);
        $transaction->load(['customer', 'items.product']);

        $store = $this->storeProfile();
        $warrantyTermLines = Setting::warrantyTermLines(Setting::POS_WARRANTY_TERMS);

        return response()->json([
            'data' => [
                'transaction' => $transaction,
                'store' => $store,
                'warranty_term_lines' => $warrantyTermLines,
                'payment_method_label' => strtoupper(str_replace('-', ' ', (string) $transaction->payment_method)),
                'receipt' => ReceiptTemplate::build(
                    $transaction,
                    $store,
                    $warrantyTermLines,
                    $request->user(),
                ),
            ],
        ]);
    }


    public function settleDebt(Request $request): JsonResponse
    {
        $transaction = $this->findModel($request);

        $validated = $request->validate([
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $result = DB::transaction(function () use ($transaction, $validated): array {
            $transaction = Transaction::query()->lockForUpdate()->findOrFail($transaction->id);

            if ($transaction->payment_method !== 'debt') {
                return ['error' => 'Transaksi ini bukan pembayaran hutang.'];
            }

            $remaining = round((float) $transaction->total - (float) $transaction->paid_amount, 2);

            if ($remaining < 0.01) {
                return ['error' => 'Hutang transaksi ini sudah lunas.'];
            }

            $requestedAmount = isset($validated['amount'])
                ? round((float) $validated['amount'], 2)
                : $remaining;
            $amount = min($requestedAmount, $remaining);

            if ($amount < 0.01) {
                return ['error' => 'Nominal pelunasan tidak valid.'];
            }

            $session = CashSession::active()->latest('opened_at')->first();
            $newPaidAmount = round(min((float) $transaction->total, (float) $transaction->paid_amount + $amount), 2);

            $transaction->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => round(max($newPaidAmount - (float) $transaction->total, 0), 2),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Penjualan',
                'nominal' => $amount,
                'note' => 'Pelunasan Hutang POS - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => true,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'created_by' => auth()->id(),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => -$amount,
                'note' => 'Pengurang Piutang POS - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            return [
                'remaining_after' => round(max((float) $transaction->total - $newPaidAmount, 0), 2),
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        $transaction->refresh()->load(['customer', 'items.product']);

        return response()->json([
            'message' => 'Pembayaran hutang POS berhasil dicatat.',
            'data' => $transaction,
            'summary' => [
                'remaining_after' => (float) ($result['remaining_after'] ?? 0),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $transaction = $this->findModel($request);
        $validated = $request->validate([
            'customer_id' => ['sometimes', 'nullable', 'exists:customers,id'],
            'payment_method' => ['sometimes', 'in:cash,transfer,e-wallet'],
            'paid_amount' => ['sometimes', 'numeric', 'min:0'],
            'discount' => ['sometimes', 'numeric', 'min:0'],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'total' => ['sometimes', 'numeric', 'min:0'],
            'change_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $transaction->fill($validated);
        $transaction->save();
        $transaction->load(['customer', 'items.product']);

        return response()->json([
            'data' => $transaction,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $transaction = $this->findModel($request);

        if (Service::where('transaction_id', $transaction->id)->exists()) {
            return response()->json([
                'message' => 'Transaksi ini terhubung dengan data service dan tidak dapat dihapus.',
            ], 422);
        }

        DB::transaction(function () use ($transaction): void {
            $cashImpact = (float) Finance::where('reference_type', 'pos')
                ->where('reference_id', $transaction->id)
                ->where('impact_cash', true)
                ->sum('nominal');

            if ($cashImpact > 0) {
                $cashAccount = CashAccount::query()->first();
                $cashAccount?->decrement('balance', $cashImpact);
            }

            Finance::where('reference_type', 'pos')
                ->where('reference_id', $transaction->id)
                ->delete();

            $transaction->items()->delete();
            $transaction->delete();
        });

        return response()->json([
            'message' => 'Transaksi berhasil dihapus.',
        ]);
    }


    protected function postTransactionToFinance(Transaction $transaction): void
    {
        $transaction->loadMissing('items');

        $session = CashSession::active()->latest('opened_at')->first();
        $recordedAt = $transaction->created_at?->toDateString() ?? now()->toDateString();
        $total = (float) $transaction->total;
        $taxAmount = (float) ($transaction->tax_amount ?? 0);
        $totalHpp = (float) $transaction->items->sum(
            fn (TransactionItem $item): float => (float) ($item->subtotal_hpp ?? 0)
        );

        if ($taxAmount > 0) {
            Finance::create([
                'type' => 'expense',
                'category' => 'PPN Keluaran',
                'nominal' => $taxAmount,
                'note' => 'PPN POS - '.$transaction->invoice_number,
                'recorded_at' => $recordedAt,
                'impact_cash' => false,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'created_by' => auth()->id(),
            ]);
        }

        if ($transaction->payment_method !== 'debt') {
            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Penjualan',
                'nominal' => $total,
                'note' => 'Pembayaran POS - '.$transaction->invoice_number,
                'recorded_at' => $recordedAt,
                'impact_cash' => $transaction->payment_method === 'cash',
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $total);
        } else {
            $paidAmount = min((float) $transaction->paid_amount, $total);
            $remainingDebt = round(max($total - $paidAmount, 0), 2);

            if ($paidAmount > 0) {
                Finance::create([
                    'cash_session_id' => $session?->id,
                    'type' => 'income',
                    'category' => 'Penjualan',
                    'nominal' => $paidAmount,
                    'note' => 'DP POS - '.$transaction->invoice_number.' (DP: Rp '.number_format($paidAmount, 0, ',', '.').', Sisa piutang: Rp '.number_format($remainingDebt, 0, ',', '.').')',
                    'recorded_at' => $recordedAt,
                    'impact_cash' => true,
                    'source' => 'pos',
                    'reference_id' => $transaction->id,
                    'reference_type' => 'pos',
                    'created_by' => auth()->id(),
                ]);

                $cashAccount = CashAccount::query()->firstOrCreate(
                    ['name' => 'Kas Toko'],
                    ['balance' => 0]
                );
                $cashAccount->increment('balance', $paidAmount);
            }

            Finance::create([
                'cash_session_id' => $session?->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => $remainingDebt,
                'note' => 'Piutang POS - '.$transaction->invoice_number.' (Total: Rp '.number_format($total, 0, ',', '.').', DP: Rp '.number_format($paidAmount, 0, ',', '.').', Sisa piutang: Rp '.number_format($remainingDebt, 0, ',', '.').')',
                'recorded_at' => $recordedAt,
                'impact_cash' => false,
                'source' => 'pos',
                'reference_id' => $transaction->id,
                'reference_type' => 'pos',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);
        }

        Finance::create([
            'type' => 'expense',
            'category' => 'HPP',
            'nominal' => $totalHpp,
            'note' => 'HPP POS - '.$transaction->invoice_number,
            'recorded_at' => $recordedAt,
            'impact_cash' => false,
            'source' => 'pos',
            'reference_id' => $transaction->id,
            'reference_type' => 'pos',
            'created_by' => auth()->id(),
        ]);
    }

    protected function generateInvoiceNumber(): string
    {
        $date = now()->format('Ymd');
        $prefix = Setting::getValue(Setting::TRANSACTION_PREFIX, 'INV');
        $padding = (int) Setting::getValue(Setting::TRANSACTION_PADDING, 4);

        return SequentialDocumentNumber::next(
            Transaction::query()->whereDate('transactions.created_at', now()->toDateString()),
            'transactions.invoice_number',
            $prefix,
            $date,
            $padding
        );
    }

    protected function storeProfile(): array
    {
        $logo = Setting::getValue(Setting::STORE_LOGO_PATH);

        return [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'bank_account_number' => Setting::getValue(Setting::STORE_BANK_ACCOUNT_NUMBER),
            'bank_account_numbers' => Setting::getBankAccountNumbers(),
            'npwp_number' => Setting::getValue(Setting::STORE_NPWP_NUMBER),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => $logo,
            'logo_url' => $logo
                ? (str_starts_with($logo, 'http') ? $logo : url($logo))
                : null,
        ];
    }
}
