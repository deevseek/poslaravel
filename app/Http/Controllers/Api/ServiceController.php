<?php

namespace App\Http\Controllers\Api;

use App\Events\DashboardRealtimeEvent;
use App\Events\ServiceStatusUpdated;
use App\Models\CashAccount;
use App\Models\CashSession;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Finance;
use App\Models\Product;
use App\Models\Service;
use App\Models\ServiceJob;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\ServiceItem;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\ServiceWhatsAppNotification;
use App\Services\WhatsAppService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class ServiceController extends BaseApiResourceController
{
    private const WARRANTY_REFUND_NOTE_PREFIX = 'Refund sparepart garansi';

    protected string $model = Service::class;

    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
        $status = $request->query('status');
        $status = in_array($status, Service::STATUSES, true) ? $status : null;
        $serviceNumber = null;

        if ($search !== null) {
            $normalizedSearch = strtolower(trim($search));
            $normalizedSearch = ltrim($normalizedSearch, '#');

            if (str_starts_with($normalizedSearch, 'svc/')) {
                $segments = array_values(array_filter(explode('/', $normalizedSearch)));
                $normalizedSearch = end($segments) ?: $normalizedSearch;
            } elseif (preg_match('/^svc-(\d{8})-(\d+)$/i', $normalizedSearch, $matches)) {
                $normalizedSearch = $matches[2];
            }

            if (is_numeric($normalizedSearch)) {
                $serviceNumber = (int) ltrim($normalizedSearch, '0');
            }
        }

        $query = Service::query()
            ->with('customer')
            ->withSum('items', 'total')
            ->when($status, function ($query, $status): void {
                $query->where('status', $status);
            })
            ->when($search, function ($query) use ($search, $serviceNumber): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('device', 'like', '%' . $search . '%')
                        ->orWhere('model', 'like', '%' . $search . '%')
                        ->orWhere('serial_number', 'like', '%' . $search . '%')
                        ->orWhereHas('customer', function ($query) use ($search): void {
                            $query->where('name', 'like', '%' . $search . '%');
                        });
                });

                if ($serviceNumber !== null) {
                    $query->orWhere('id', $serviceNumber);
                }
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
            'customer_id' => ['nullable', 'exists:customers,id', 'required_without:customer_name'],
            'customer_name' => ['nullable', 'string', 'max:255', 'required_without:customer_id'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_address' => ['nullable', 'string'],
            'device' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'accessories' => ['nullable', 'string'],
            'complaint' => ['required', 'string'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'service_fee' => ['nullable', 'numeric', 'min:0'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
        ]);

        $customerId = $validated['customer_id'] ?? null;

        if (! $customerId) {
            $customer = Customer::firstOrCreate(
                [
                    'name' => $validated['customer_name'],
                    'phone' => $validated['customer_phone'] ?? null,
                ],
                [
                    'email' => $validated['customer_email'] ?? null,
                    'address' => $validated['customer_address'] ?? null,
                ]
            );
        }

        $service = Service::create([
            'customer_id' => $customerId ?? $customer->id,
            'device' => $validated['device'],
            'model' => $validated['model'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'accessories' => $validated['accessories'] ?? null,
            'complaint' => $validated['complaint'],
            'deposit' => $validated['deposit'] ?? 0,
            'service_fee' => $validated['service_fee'] ?? 0,
            'warranty_days' => $validated['warranty_days'] ?? 0,
            'status' => Service::STATUS_MENUNGGU,
            'received_at' => now(),
        ]);

        $service->addLog('Service dibuat');
        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'data' => $service,
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'data' => $service,
            'meta' => [
                'tracking' => $this->trackingPayload($service),
            ],
        ]);
    }

    public function tracking(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $service->loadMissing('customer');

        return response()->json([
            'data' => [
                'service' => $service,
                'tracking' => $this->trackingPayload($service),
            ],
        ]);
    }


    public function notifyWhatsApp(Request $request, ServiceWhatsAppNotification $whatsAppNotification, WhatsAppService $whatsAppService): JsonResponse
    {
        $service = $this->findModel($request);
        $service->loadMissing(['customer', 'transaction', 'items']);

        $validated = $request->validate([
            'template' => ['nullable', 'string', 'in:created,diagnosis,in_progress,done,picked_up,canceled'],
            'message' => ['nullable', 'string'],
        ]);

        $template = $validated['template'] ?? 'created';
        $notificationPayload = $whatsAppNotification->forService($service);
        $selectedTemplate = collect($notificationPayload['items'])->firstWhere('key', $template);

        if (! $selectedTemplate) {
            return response()->json([
                'message' => 'Template notifikasi tidak ditemukan.',
            ], 422);
        }

        $message = trim((string) ($validated['message'] ?? $selectedTemplate['message']));

        if ($message === '') {
            return response()->json([
                'message' => 'Pesan notifikasi kosong.',
            ], 422);
        }

        $selectedTemplate['message'] = $message;
        $selectedTemplate['link'] = $whatsAppService->buildLink($notificationPayload['phone'], $message);
        $selectedTemplate['web_link'] = $whatsAppService->buildWebLink($notificationPayload['phone'], $message);

        if (! $selectedTemplate['link']) {
            return response()->json([
                'message' => 'Nomor WhatsApp customer tidak valid.',
            ], 422);
        }

        return response()->json([
            'message' => 'Link notifikasi WhatsApp berhasil dibuat.',
            'data' => [
                'service_id' => $service->id,
                'template' => $template,
                'recipient_phone' => $notificationPayload['phone'],
                'notification' => $selectedTemplate,
            ],
        ]);
    }

    public function receipt(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $service->load(['customer']);

        return response()->json([
            'data' => [
                'service' => $service,
                'store' => $this->storeProfile(),
                'tracking' => $this->trackingPayload($service),
            ],
        ]);
    }

    public function invoice(Request $request): JsonResponse
    {
        $service = $this->findModel($request);

        if (! $service->transaction) {
            return response()->json([
                'message' => 'Invoice belum tersedia karena transaksi belum dibuat.',
            ], 422);
        }

        $service->load(['customer', 'transaction.items.product']);

        return response()->json([
            'data' => [
                'service' => $service,
                'transaction' => $service->transaction,
                'store' => $this->storeProfile(),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $validated = $request->validate([
            'diagnosis' => ['sometimes', 'nullable', 'string'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'service_fee' => ['sometimes', 'numeric', 'min:0'],
            'warranty_days' => ['sometimes', 'integer', 'min:0'],
            'items' => ['sometimes', 'array'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $service->loadMissing('items.product');
        $service->fill($validated);
        $dirty = $service->getDirty();
        $original = $service->getOriginal();
        $service->save();

        $logMessages = [];

        if (array_key_exists('diagnosis', $dirty)) {
            $before = trim((string) ($original['diagnosis'] ?? '')) ?: '-';
            $after = trim((string) ($service->diagnosis ?? '')) ?: '-';
            $logMessages[] = "Diagnosa diperbarui: {$before} → {$after}";
        }

        if (array_key_exists('notes', $dirty)) {
            $before = trim((string) ($original['notes'] ?? '')) ?: '-';
            $after = trim((string) ($service->notes ?? '')) ?: '-';
            $logMessages[] = "Catatan diperbarui: {$before} → {$after}";
        }

        if (array_key_exists('service_fee', $dirty)) {
            $before = $this->formatCurrency((float) ($original['service_fee'] ?? 0));
            $after = $this->formatCurrency((float) ($service->service_fee ?? 0));
            $logMessages[] = "Biaya jasa diperbarui: Rp {$before} → Rp {$after}";
        }

        if (array_key_exists('warranty_days', $dirty)) {
            $before = (int) ($original['warranty_days'] ?? 0);
            $after = (int) ($service->warranty_days ?? 0);
            $logMessages[] = "Garansi diperbarui: {$before} hari → {$after} hari";
        }

        if ($logMessages === []) {
            $logMessages[] = 'Data service diperbarui';
        }

        foreach ($logMessages as $message) {
            $service->addLog($message);
        }

        $itemsPayload = $validated['items'] ?? [];
        if ($itemsPayload !== []) {
            $serviceItems = $service->items->keyBy('id');
            foreach ($itemsPayload as $itemId => $itemData) {
                $item = $serviceItems->get((int) $itemId);
                if (! $item) {
                    continue;
                }

                if (array_key_exists('price', $itemData) && $itemData['price'] !== null) {
                    $before = (float) $item->price;
                    $item->price = $itemData['price'];
                    $item->save();

                    if ($before !== (float) $item->price) {
                        $beforeFormatted = $this->formatCurrency($before);
                        $afterFormatted = $this->formatCurrency((float) $item->price);
                        $service->addLog("Harga sparepart {$item->product->name} diperbarui: Rp {$beforeFormatted} → Rp {$afterFormatted}");
                    }
                }
            }
        }

        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'data' => $service,
        ]);
    }

    public function updateStatus(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $validated = $request->validate([
            'status' => ['required', 'in:' . implode(',', Service::STATUSES)],
        ]);

        $statusChanged = false;
        $userId = $request->user()?->id;

        try {
            DB::transaction(function () use (&$statusChanged, $validated, $service, $userId): void {
                if ($service->status === $validated['status']) {
                    return;
                }

                $previousStatus = $service->status;
                $updates = ['status' => $validated['status']];

                if ($validated['status'] === Service::STATUS_DIAMBIL && ! $service->picked_up_at) {
                    $updates['picked_up_at'] = now();
                }

                $service->update($updates);
                $service->addLog('Status diubah menjadi ' . $validated['status']);
                $statusChanged = true;

                if ($validated['status'] === Service::STATUS_DIAMBIL) {
                    $this->createServiceWarranty($service);
                    $this->createTransaction($service);
                }

                if (in_array($validated['status'], [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
                    $this->syncWarrantyClaimCompletion($service, $validated['status'], $userId);
                }

                if ($validated['status'] === Service::STATUS_BATAL) {
                    $this->handleServiceCancellation($service, $previousStatus);
                }
            });
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Status service gagal diperbarui.',
                'errors' => $exception->errors(),
            ], 422);
        }

        if ($statusChanged) {
            $service->refresh();

            broadcast(new ServiceStatusUpdated($service, $request->user()?->name));

            if (in_array($service->status, [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
                broadcast(new DashboardRealtimeEvent('service.completed', [
                    'service_id' => $service->id,
                    'service_number' => $service->service_number,
                    'status' => $service->status,
                ]));
            }
        }

        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'message' => $statusChanged ? 'Status service diperbarui.' : 'Status service tidak berubah.',
            'data' => $service,
        ]);
    }


    public function settleDebt(Request $request): JsonResponse
    {
        $service = $this->findModel($request);

        $result = DB::transaction(function () use ($service): array {
            $service = Service::query()
                ->with(['transaction', 'items.product'])
                ->lockForUpdate()
                ->findOrFail($service->id);

            if (! $service->transaction) {
                return ['error' => 'Transaksi service belum tersedia.'];
            }

            $transaction = Transaction::query()->lockForUpdate()->find($service->transaction->id);

            if (! $transaction) {
                return ['error' => 'Transaksi service tidak ditemukan.'];
            }

            if ($transaction->payment_method !== 'debt') {
                return ['error' => 'Transaksi service ini bukan hutang.'];
            }

            $remaining = round((float) $transaction->total - (float) $transaction->paid_amount, 2);

            if ($remaining < 0.01) {
                return ['error' => 'Hutang service ini sudah lunas.'];
            }

            $amount = $remaining;
            $session = CashSession::active()->latest('opened_at')->first();
            $newPaidAmount = round(min((float) $transaction->total, (float) $transaction->paid_amount + $amount), 2);
            $totals = $this->calculateServiceSettlementTotals($service);

            $transaction->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => round(max($newPaidAmount - (float) $transaction->total, 0), 2),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'income',
                'category' => 'service_payment',
                'nominal' => $amount,
                'note' => 'Pembayaran hutang service #' . $service->service_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => true,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);

            Finance::create([
                'cash_session_id' => $session?->id,
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'income',
                'category' => 'service_revenue',
                'nominal' => $totals['service_revenue'],
                'note' => 'Omset service #' . $service->service_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);

            if ($totals['sparepart_hpp'] > 0) {
                Finance::create([
                    'cash_session_id' => $session?->id,
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'hpp_sparepart',
                    'nominal' => $totals['sparepart_hpp'],
                    'note' => 'HPP sparepart service #' . $service->service_number,
                    'recorded_at' => now()->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            $service->addLog('Pelunasan hutang service: Rp ' . number_format($amount, 0, ',', '.'));
            $service->addLog('Status pembayaran service diperbarui: lunas');

            return [
                'remaining_after' => round(max((float) $transaction->total - $newPaidAmount, 0), 2),
                'service_revenue' => $totals['service_revenue'],
                'sparepart_hpp' => $totals['sparepart_hpp'],
            ];
        });

        if (isset($result['error'])) {
            return response()->json(['message' => $result['error']], 422);
        }

        $service->refresh()->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'message' => 'Hutang service berhasil dilunasi.',
            'data' => $service,
            'summary' => [
                'remaining_after' => (float) ($result['remaining_after'] ?? 0),
                'service_revenue' => (float) ($result['service_revenue'] ?? 0),
                'sparepart_hpp' => (float) ($result['sparepart_hpp'] ?? 0),
            ],
        ]);
    }

    public function addItem(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        try {
            DB::transaction(function () use ($validated, $service): void {
                $product = Product::lockForUpdate()->findOrFail($validated['product_id']);

                if ($product->stock < $validated['quantity']) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Stok produk tidak mencukupi.',
                    ]);
                }

                $quantity = (int) $validated['quantity'];
                $unitPrice = (float) $product->price;
                $hpp = (float) ($product->cost_price ?? 0);
                $warrantyReplacementQty = $this->resolveWarrantyReplacementQuantity($service, $product->id, $quantity);

                if ($warrantyReplacementQty > 0) {
                    ServiceItem::create([
                        'service_id' => $service->id,
                        'product_id' => $product->id,
                        'quantity' => $warrantyReplacementQty,
                        'price' => 0,
                        'total' => 0,
                        'hpp' => $hpp,
                    ]);

                    StockMovement::create([
                        'product_id' => $product->id,
                        'type' => StockMovement::TYPE_IN,
                        'source' => 'service',
                        'reference' => $service->id,
                        'quantity' => $warrantyReplacementQty,
                        'note' => sprintf(
                            '%s (service %s) x %d',
                            self::WARRANTY_REFUND_NOTE_PREFIX,
                            $service->service_number,
                            $warrantyReplacementQty
                        ),
                    ]);
                }

                $chargedQty = $quantity - $warrantyReplacementQty;
                if ($chargedQty > 0) {
                    ServiceItem::create([
                        'service_id' => $service->id,
                        'product_id' => $product->id,
                        'quantity' => $chargedQty,
                        'price' => $unitPrice,
                        'total' => $unitPrice * $chargedQty,
                        'hpp' => $hpp,
                    ]);
                }

                StockMovement::create([
                    'product_id' => $product->id,
                    'type' => StockMovement::TYPE_OUT,
                    'source' => 'service',
                    'reference' => $service->id,
                    'quantity' => $quantity,
                    'note' => 'Penggunaan untuk service ' . $service->service_number,
                ]);

                if ($warrantyReplacementQty > 0) {
                    $service->addLog(sprintf(
                        'Garansi: refund sparepart %s x %d ke inventory dan pasang sparepart pengganti tanpa biaya.',
                        $product->name,
                        $warrantyReplacementQty
                    ));
                }

                if ($chargedQty > 0) {
                    $service->addLog(sprintf('Menambahkan sparepart: %s x %d', $product->name, $chargedQty));
                }
            });
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'Sparepart gagal ditambahkan.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'message' => 'Sparepart berhasil ditambahkan.',
            'data' => $service,
        ], 201);
    }

    public function deleteItem(Service $service, ServiceItem $item): JsonResponse
    {
        if ($service->id !== $item->service_id) {
            return response()->json([
                'message' => 'Sparepart tidak ditemukan pada service ini.',
            ], 404);
        }

        if ($service->status === Service::STATUS_BATAL) {
            return response()->json([
                'message' => 'Sparepart tidak dapat dihapus karena service sudah dibatalkan.',
            ], 422);
        }

        DB::transaction(function () use ($service, $item): void {
            $item->loadMissing('product');
            $product = Product::lockForUpdate()->findOrFail($item->product_id);
            $itemTotal = (float) $item->total;
            $itemHppTotal = (float) ($item->hpp ?? $product->cost_price ?? 0) * (int) $item->quantity;

            StockMovement::create([
                'product_id' => $product->id,
                'type' => StockMovement::TYPE_IN,
                'source' => 'service',
                'reference' => $service->id,
                'quantity' => $item->quantity,
                'note' => 'Pengembalian sparepart dari service ' . $service->service_number,
            ]);

            if ($service->status === Service::STATUS_DIAMBIL) {
                $this->adjustServiceTransactionAfterItemRemoval($service, $item, $itemTotal, $itemHppTotal);
            }

            $item->delete();
            $service->addLog('Menghapus sparepart: ' . $product->name . ' x ' . $item->quantity);
        });

        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'message' => 'Sparepart berhasil dihapus.',
            'data' => $service,
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        /** @var Service $service */
        $service = $this->findModel($request);

        try {
            DB::transaction(function () use ($service): void {
                $this->removeServiceFinanceRecords($service);
                $this->removeServiceTransaction($service);
                $this->removeServiceWarranty($service);
                $this->removeServiceStockMovements($service);
                $service->delete();
            });
        } catch (QueryException $exception) {
            return response()->json([
                'message' => 'Service gagal dihapus.',
                'error' => $exception->getMessage(),
            ], 422);
        }

        return response()->json([
            'message' => 'Service berhasil dihapus.',
        ]);
    }

    protected function formatCurrency(float $amount): string
    {
        return number_format($amount, 0, ',', '.');
    }

    protected function storeProfile(): array
    {
        return [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];
    }

    protected function removeServiceFinanceRecords(Service $service): void
    {
        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->delete();
    }

    protected function removeServiceTransaction(Service $service): void
    {
        if (! $service->transaction_id) {
            return;
        }

        $transaction = $service->transaction()->first();

        $service->update(['transaction_id' => null]);

        if ($transaction) {
            $transaction->delete();
        }
    }

    protected function removeServiceWarranty(Service $service): void
    {
        Warranty::where('type', Warranty::TYPE_SERVICE)
            ->where('reference_id', $service->id)
            ->delete();
    }

    protected function removeServiceStockMovements(Service $service): void
    {
        StockMovement::where('source', 'service')
            ->where('reference', $service->id)
            ->delete();
    }

    protected function syncWarrantyClaimCompletion(Service $service, string $serviceStatus, ?int $userId): void
    {
        if (! $service->warranty_claim_id) {
            return;
        }

        $service->loadMissing(['warrantyClaim.serviceJob', 'warrantyClaim.warranty']);
        $claim = $service->warrantyClaim;

        if (! $claim) {
            return;
        }

        $serviceJob = $claim->serviceJob;

        if (
            $serviceJob
            && $serviceJob->status !== ServiceJob::STATUS_COMPLETED
            && $serviceJob->status !== ServiceJob::STATUS_CANCELLED
        ) {
            $serviceJob->update([
                'status' => ServiceJob::STATUS_COMPLETED,
                'completed_at' => $serviceJob->completed_at ?? now(),
            ]);
        }

        if ($serviceStatus !== Service::STATUS_DIAMBIL) {
            return;
        }

        if ($claim->status !== WarrantyClaim::STATUS_RESOLVED && $claim->status !== WarrantyClaim::STATUS_CLOSED) {
            $claim->transitionStatus(
                WarrantyClaim::STATUS_RESOLVED,
                'Service garansi selesai dan sudah diambil.',
                $userId
            );
        }

        if ($claim->status === WarrantyClaim::STATUS_CLOSED) {
            return;
        }

        $claim->transitionStatus(
            WarrantyClaim::STATUS_CLOSED,
            'Klaim garansi ditutup otomatis setelah perangkat diambil.',
            $userId
        );
        $claim->update(['closed_at' => now()]);

        $warranty = $claim->warranty;
        if ($warranty) {
            $claimsUsed = $warranty->claims_used + 1;
            $warranty->update([
                'claims_used' => $claimsUsed,
                'status' => $warranty->statusAfterClaimUsage($claimsUsed),
            ]);
        }
    }

    protected function handleServiceCancellation(Service $service, string $previousStatus): void
    {
        $this->removeServiceFinanceRecords($service);
        $this->removeServiceTransaction($service);
        $this->removeServiceWarranty($service);
        $this->recordCancelFeeIncome($service, $previousStatus);
    }

    protected function resolveWarrantyReplacementQuantity(Service $service, int $productId, int $requestedQty): int
    {
        if (! $service->warranty_claim_id) {
            return 0;
        }

        $service->loadMissing('warrantyClaim.warranty');
        $warranty = $service->warrantyClaim?->warranty;

        if (! $warranty || $warranty->type !== Warranty::TYPE_SERVICE || ! $warranty->reference_id) {
            return 0;
        }

        $previousQty = (int) ServiceItem::query()
            ->where('service_id', $warranty->reference_id)
            ->where('product_id', $productId)
            ->sum('quantity');

        if ($previousQty <= 0) {
            return 0;
        }

        $alreadyRefundedQty = (int) StockMovement::query()
            ->where('source', 'service')
            ->where('reference', $service->id)
            ->where('product_id', $productId)
            ->where('type', StockMovement::TYPE_IN)
            ->where('note', 'like', self::WARRANTY_REFUND_NOTE_PREFIX . '%')
            ->sum('quantity');

        return max(0, min($requestedQty, $previousQty - $alreadyRefundedQty));
    }

    protected function adjustServiceTransactionAfterItemRemoval(
        Service $service,
        ServiceItem $item,
        float $itemTotal,
        float $itemHppTotal
    ): void {
        $service->loadMissing('transaction.items');
        $transaction = $service->transaction;

        if (! $transaction) {
            return;
        }

        $transactionItem = $transaction->items()
            ->where('product_id', $item->product_id)
            ->where('price', $item->price)
            ->where('quantity', $item->quantity)
            ->first();

        if (! $transactionItem) {
            $transactionItem = $transaction->items()
                ->where('product_id', $item->product_id)
                ->orderByDesc('id')
                ->first();
        }

        if ($transactionItem) {
            $transactionItem->delete();
        }

        $transaction->update([
            'subtotal' => max(0, (float) $transaction->subtotal - $itemTotal),
            'total' => max(0, (float) $transaction->total - $itemTotal),
            'paid_amount' => max(0, (float) $transaction->paid_amount - $itemTotal),
            'change_amount' => 0,
        ]);

        $income = Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->where('type', 'income')
            ->where('note', 'like', 'Pembayaran Service -%')
            ->orderByDesc('id')
            ->first();

        if ($income) {
            $updatedNominal = max(0, (float) $income->nominal - $itemTotal);

            if ($updatedNominal > 0) {
                $income->update(['nominal' => $updatedNominal]);
            } else {
                $income->delete();
            }
        }

        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );
        $cashAccount->update([
            'balance' => max(0, (float) $cashAccount->balance - $itemTotal),
        ]);

        if ($itemHppTotal > 0) {
            $expenseCategory = $service->warranty_claim_id && (float) $item->price <= 0 ? 'HPP Garansi' : 'HPP';

            $expense = Finance::where('reference_type', 'service')
                ->where('reference_id', $service->id)
                ->where('type', 'expense')
                ->where('category', $expenseCategory)
                ->orderByDesc('id')
                ->first();

            if ($expense) {
                $updatedNominal = max(0, (float) $expense->nominal - $itemHppTotal);

                if ($updatedNominal > 0) {
                    $expense->update(['nominal' => $updatedNominal]);
                } else {
                    $expense->delete();
                }
            }
        }

        $service->addLog('Pendapatan service diperbarui karena penghapusan sparepart.');
    }

    protected function recordCancelFeeIncome(Service $service, string $previousStatus): void
    {
        if (! in_array($previousStatus, [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
            return;
        }

        $cancelFee = (float) $service->service_fee;

        if ($cancelFee <= 0) {
            return;
        }

        $session = CashSession::active()->latest('opened_at')->first();

        Finance::create([
            'cash_session_id' => $session?->id,
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => 'Penjualan',
            'nominal' => $cancelFee,
            'note' => 'Biaya cancel service - ' . $service->service_number,
            'recorded_at' => now()->toDateString(),
            'impact_cash' => true,
            'source' => 'service',
            'created_by' => auth()->id(),
        ]);

        $cashAccount = CashAccount::query()->firstOrCreate(
            ['name' => 'Kas Toko'],
            ['balance' => 0]
        );
        $cashAccount->increment('balance', $cancelFee);
    }

    protected function createTransaction(Service $service): void
    {
        DB::transaction(function () use ($service): void {
            $service = Service::query()->lockForUpdate()->findOrFail($service->id);

            if ($service->transaction_id) {
                return;
            }

            $items = $service->items()->with('product')->get();
            $itemsTotal = $items->sum('total');
            $subtotal = $itemsTotal + (float) $service->service_fee;
            $totalHpp = 0;
            $totalWarrantyHpp = 0;
            $session = CashSession::active()->latest('opened_at')->first();

            $maxAttempts = 5;
            $attempt = 0;

            do {
                $attempt++;

                try {
                    $transaction = Transaction::create([
                        'invoice_number' => $this->generateInvoiceNumber(),
                        'customer_id' => $service->customer_id,
                        'subtotal' => $subtotal,
                        'discount' => 0,
                        'total' => $subtotal,
                        'payment_method' => 'cash',
                        'paid_amount' => $subtotal,
                        'change_amount' => 0,
                    ]);

                    break;
                } catch (QueryException $exception) {
                    if (
                        $attempt >= $maxAttempts
                        || ! str_contains((string) $exception->getMessage(), 'transactions_invoice_number_unique')
                    ) {
                        throw $exception;
                    }
                }
            } while ($attempt < $maxAttempts);

            foreach ($items as $item) {
                $hpp = $item->hpp ?? $item->product?->cost_price ?? 0;
                $subtotalHpp = $hpp * $item->quantity;

                if ($service->warranty_claim_id && (float) $item->price <= 0) {
                    $totalWarrantyHpp += $subtotalHpp;
                } else {
                    $totalHpp += $subtotalHpp;
                }

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'discount' => 0,
                    'hpp' => $hpp,
                    'subtotal_hpp' => $subtotalHpp,
                    'total' => $item->total,
                ]);
            }

            if ($service->service_fee > 0) {
                $categoryId = Category::first()?->id;

                if (! $categoryId) {
                    $categoryId = Category::create(['name' => 'Layanan'])->id;
                }

                $placeholderProduct = Product::firstOrCreate(
                    ['sku' => 'SERVICE-FEE'],
                    [
                        'category_id' => $categoryId,
                        'name' => 'Jasa Service',
                        'price' => 0,
                        'stock' => 0,
                    ]
                );

                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $placeholderProduct->id,
                    'quantity' => 1,
                    'price' => $service->service_fee,
                    'discount' => 0,
                    'hpp' => 0,
                    'subtotal_hpp' => 0,
                    'total' => $service->service_fee,
                ]);
            }

            $service->update(['transaction_id' => $transaction->id]);
            $service->addLog('Transaksi POS otomatis dibuat: ' . $transaction->invoice_number);

            Finance::create([
                'cash_session_id' => $session?->id,
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'income',
                'category' => 'Penjualan',
                'nominal' => $subtotal,
                'note' => 'Pembayaran Service - ' . $transaction->invoice_number,
                'recorded_at' => $transaction->created_at->toDateString(),
                'impact_cash' => true,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $subtotal);

            if ($totalHpp > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'HPP',
                    'nominal' => $totalHpp,
                    'note' => 'HPP Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            if ($totalWarrantyHpp > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'HPP Garansi',
                    'nominal' => $totalWarrantyHpp,
                    'note' => 'HPP Garansi Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }


    protected function calculateServiceSettlementTotals(Service $service): array
    {
        $items = $service->items ?? collect();
        $totalSparepartSale = (float) $items->sum(fn (ServiceItem $item): float => (float) $item->total);
        $totalSparepartHpp = (float) $items->sum(function (ServiceItem $item): float {
            $unitHpp = (float) ($item->hpp ?? $item->product?->cost_price ?? 0);

            return $unitHpp * (float) $item->quantity;
        });
        $totalJasa = (float) ($service->service_fee ?? 0);

        return [
            'sparepart_sale' => round($totalSparepartSale, 2),
            'sparepart_hpp' => round($totalSparepartHpp, 2),
            'service_revenue' => round($totalJasa + ($totalSparepartSale - $totalSparepartHpp), 2),
        ];
    }

    protected function createServiceWarranty(Service $service): void
    {
        if ($service->warranty_days <= 0) {
            return;
        }

        if (Warranty::where('type', Warranty::TYPE_SERVICE)->where('reference_id', $service->id)->exists()) {
            return;
        }

        Warranty::create([
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => $service->id,
            'customer_id' => $service->customer_id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addDays($service->warranty_days)->toDateString(),
            'description' => 'Garansi layanan untuk ' . $service->device,
            'status' => Warranty::STATUS_ACTIVE,
        ]);
    }

    protected function generateInvoiceNumber(): string
    {
        $today = now()->toDateString();
        $date = now()->format('Ymd');
        $prefix = Setting::getValue(Setting::SERVICE_TRANSACTION_PREFIX, 'SRV');
        $padding = (int) Setting::getValue(Setting::SERVICE_TRANSACTION_PADDING, 4);

        $lastNumber = (int) Transaction::query()
            ->whereDate('transactions.created_at', $today)
            ->whereIn('transactions.id', Service::select('transaction_id')->whereNotNull('transaction_id'))
            ->where('transactions.invoice_number', 'like', $prefix . '-' . $date . '-%')
            ->selectRaw("MAX(CAST(SUBSTRING_INDEX(transactions.invoice_number, '-', -1) AS UNSIGNED)) as last_number")
            ->value('last_number');

        $nextNumber = $lastNumber + 1;

        do {
            $invoiceNumber = $prefix . '-' . $date . '-' . str_pad((string) $nextNumber, $padding, '0', STR_PAD_LEFT);
            $exists = Transaction::query()->where('invoice_number', $invoiceNumber)->exists();
            $nextNumber++;
        } while ($exists);

        return $invoiceNumber;
    }

    protected function trackingPayload(Service $service): array
    {
        $progressPath = URL::signedRoute('services.progress', $service, absolute: false);
        $progressUrl = URL::to($progressPath);

        return [
            'service_number' => $service->service_number,
            'progress_url' => $progressUrl,
            'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=' . urlencode($progressUrl),
        ];
    }
}
