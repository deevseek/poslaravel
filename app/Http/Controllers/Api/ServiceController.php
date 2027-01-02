<?php

namespace App\Http\Controllers\Api;

use App\Events\DashboardRealtimeEvent;
use App\Events\ServiceStatusUpdated;
use App\Http\Controllers\Concerns\EnsuresServiceDetailsEditable;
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
use App\Models\ServicePhoto;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use App\Services\ServiceWhatsAppNotification;
use App\Services\WhatsAppService;
use App\Support\ServiceReceiptTemplate;
use App\Support\Realtime;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceController extends BaseApiResourceController
{
    use EnsuresServiceDetailsEditable;

    private const WARRANTY_REFUND_NOTE_PREFIX = 'Refund sparepart garansi';
    private const PRICE_TIER_REGULAR = 'regular';
    private const PRICE_TIER_WHOLESALE = 'wholesale';
    private const PRICE_TIER_RETAIL = 'retail';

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
            'customer_id' => ['nullable', 'exists:customers,id'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:50'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'customer_address' => ['nullable', 'string'],
            'guest' => ['nullable', 'boolean'],
            'device' => ['required', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'serial_number' => ['nullable', 'string', 'max:255'],
            'accessories' => ['nullable', 'string'],
            'complaint' => ['required', 'string'],
            'deposit' => ['nullable', 'numeric', 'min:0'],
            'service_fee' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'warranty_days' => ['nullable', 'integer', 'min:0'],
            'technician_name' => ['nullable', 'string', 'max:255'],
            'technician' => ['nullable', 'string', 'max:255'],
            'technician_id' => ['nullable', 'exists:users,id'],
        ]);

        $customerId = $validated['customer_id'] ?? null;
        $isGuest = ($validated['guest'] ?? false) === true;

        if ($isGuest) {
            $customer = Customer::firstOrCreate(
                ['name' => 'Tamu'],
                [
                    'phone' => null,
                    'category' => 'pelanggan biasa',
                ],
            );
            $customerId = $customer->id;
        } elseif ($customerId) {
            $customer = Customer::findOrFail($customerId);
        } else {
            $name = trim((string) ($validated['customer_name'] ?? ''));

            if ($name === '') {
                $customer = Customer::firstOrCreate(
                    ['name' => 'Tamu'],
                    [
                        'phone' => null,
                        'category' => 'pelanggan biasa',
                    ],
                );
                $customerId = $customer->id;
            } else {
                $customer = Customer::firstOrCreate(
                    [
                        'name' => $name,
                        'phone' => $validated['customer_phone'] ?? null,
                    ],
                    [
                        'email' => $validated['customer_email'] ?? null,
                        'address' => $validated['customer_address'] ?? null,
                        'category' => 'pelanggan biasa',
                    ],
                );
                $customerId = $customer->id;
            }
        }

        $serviceFee = (float) ($validated['service_fee'] ?? 0);
        $taxRate = (float) ($validated['tax_rate'] ?? 0);
        $technicianName = trim((string) ($validated['technician_name'] ?? $validated['technician'] ?? ''));

        if ($technicianName === '' && ! empty($validated['technician_id'])) {
            $technicianName = (string) (User::query()->whereKey($validated['technician_id'])->value('name') ?? '');
        }

        $service = Service::create([
            'customer_id' => $customerId,
            'device' => $validated['device'],
            'model' => $validated['model'] ?? null,
            'serial_number' => $validated['serial_number'] ?? null,
            'accessories' => $validated['accessories'] ?? null,
            'complaint' => $validated['complaint'],
            'deposit' => $validated['deposit'] ?? 0,
            'service_fee' => $serviceFee,
            'tax_rate' => $taxRate,
            'tax_amount' => $this->calculateInclusiveTaxAmount($serviceFee, $taxRate),
            'warranty_days' => $validated['warranty_days'] ?? 0,
            'status' => Service::STATUS_MENUNGGU,
            'received_at' => now(),
            'technician_name' => $technicianName !== '' ? $technicianName : null,
        ]);

        $service->addLog('Service dibuat');

        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

        return response()->json([
            'data' => $service,
        ], 201);
    }

    public function show(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

        return response()->json([
            'data' => $service,
            'meta' => [
                'tracking' => $this->trackingPayload($service),
                'photos' => $service->photos->map(fn (ServicePhoto $photo) => $this->servicePhotoPayload($photo))->values(),
                'receipt_terms' => Setting::warrantyTermLines(Setting::SERVICE_RECEIPT_TERMS),
            ],
        ]);
    }

    public function tracking(Request $request): JsonResponse
    {
        $service = $this->findModel($request);
        $service->loadMissing(['customer', 'photos']);

        return response()->json([
            'data' => [
                'service' => $service,
                'tracking' => $this->trackingPayload($service),
                'photos' => $service->photos->map(fn (ServicePhoto $photo) => $this->servicePhotoPayload($photo))->values(),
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
        $service->load(['customer', 'items.product', 'photos']);

        $store = $this->storeProfile();
        $terms = Setting::warrantyTermLines(Setting::SERVICE_RECEIPT_TERMS);
        $template = ServiceReceiptTemplate::buildReceipt(
            $service,
            $store,
            $terms,
            $request->user(),
        );
        $template['tracking'] = $this->trackingPayload($service);

        return response()->json([
            'data' => [
                'service' => $service,
                'store' => $store,
                'tracking' => $template['tracking'],
                'photos' => $service->photos->map(fn (ServicePhoto $photo) => $this->servicePhotoPayload($photo))->values(),
                'receipt_terms' => $terms,
                'template' => $template,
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

        $service->load(['customer', 'items.product', 'transaction.items.product', 'photos']);

        $store = $this->storeProfile();
        $terms = Setting::warrantyTermLines(Setting::SERVICE_WARRANTY_TERMS);
        $template = ServiceReceiptTemplate::buildInvoice(
            $service,
            $store,
            $terms,
            $request->user(),
        );

        return response()->json([
            'data' => [
                'service' => $service,
                'transaction' => $service->transaction,
                'store' => $store,
                'warranty_terms' => $terms,
                'template' => $template,
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $service = $this->findModel($request);

        if ($this->serviceDetailConflicts($request, $service) !== []) {
            return response()->json([
                'message' => $this->serviceDetailLockedMessage($service),
                'errors' => ['detail' => $this->serviceDetailLockedMessage($service)],
            ], 422);
        }

        $validated = $request->validate([
            'diagnosis' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'service_fee' => ['sometimes', 'numeric', 'min:0', 'max:99999999999.99'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'warranty_days' => ['sometimes', 'integer', 'min:0'],
            'items' => ['sometimes', 'array'],
            'items.*.price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $service->loadMissing('items.product');
        $itemsPayload = $validated['items'] ?? [];
        unset($validated['items']);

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

        if (array_key_exists('tax_rate', $dirty)) {
            $before = number_format((float) ($original['tax_rate'] ?? 0), 2, ',', '.');
            $after = number_format((float) ($service->tax_rate ?? 0), 2, ',', '.');
            $logMessages[] = "PPN service diperbarui: {$before}% → {$after}%";
        }

        if (array_key_exists('warranty_days', $dirty)) {
            $before = (int) ($original['warranty_days'] ?? 0);
            $after = (int) ($service->warranty_days ?? 0);
            $logMessages[] = "Garansi diperbarui: {$before} hari → {$after} hari";

            if ($service->status === Service::STATUS_DIAMBIL && $after > 0) {
                $this->createServiceWarranty($service);
                $service->load('serviceWarranty');
            }
        }

        if ($logMessages === []) {
            $logMessages[] = 'Data service diperbarui';
        }

        foreach ($logMessages as $message) {
            $service->addLog($message);
        }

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
                    $item->total = round((float) $item->price * (int) $item->quantity, 2);
                    $item->save();

                    if ($before !== (float) $item->price) {
                        $beforeFormatted = $this->formatCurrency($before);
                        $afterFormatted = $this->formatCurrency((float) $item->price);
                        $service->addLog("Harga sparepart {$item->product->name} diperbarui: Rp {$beforeFormatted} → Rp {$afterFormatted}");
                    }
                }
            }
        }

        $service->tax_amount = $this->calculateInclusiveTaxAmount($service->subtotalBeforeTax(), (float) $service->tax_rate);
        $service->save();
        $this->syncPostedServiceTransaction($service);

        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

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

            Realtime::send(new ServiceStatusUpdated($service, $request->user()?->name));

            if (in_array($service->status, [Service::STATUS_SELESAI, Service::STATUS_DIAMBIL], true)) {
                Realtime::send(new DashboardRealtimeEvent('service.completed', [
                    'service_id' => $service->id,
                    'service_number' => $service->service_number,
                    'status' => $service->status,
                ]));
            }
        }

        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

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

            $effectivePaidAmount = max(
                (float) $transaction->paid_amount,
                min((float) $service->deposit, (float) $transaction->total)
            );
            $remaining = round((float) $transaction->total - $effectivePaidAmount, 2);

            $ledgerOutstanding = round((float) Finance::query()
                ->where('reference_type', 'service')
                ->where('reference_id', $service->id)
                ->where('category', 'Hutang')
                ->where('debt_direction', 'in')
                ->sum('nominal'), 2);

            if ($remaining < 0.01) {
                return ['error' => 'Hutang service ini sudah lunas.'];
            }

            $amount = round(min($remaining, max($ledgerOutstanding, 0)), 2);

            if ($amount < 0.01) {
                return ['error' => 'Saldo piutang service ini sudah lunas atau perlu direkonsiliasi.'];
            }
            $session = CashSession::active()->latest('opened_at')->first();
            $newPaidAmount = round(min((float) $transaction->total, $effectivePaidAmount + $amount), 2);

            $transaction->update([
                'paid_amount' => $newPaidAmount,
                'change_amount' => round(max($newPaidAmount - (float) $transaction->total, 0), 2),
            ]);

            $hasSalesEntry = Finance::query()
                ->where('reference_type', 'service')
                ->where('reference_id', $service->id)
                ->where('type', 'income')
                ->where('category', 'Penjualan')
                ->exists();

            if (! $hasSalesEntry) {
                Finance::create([
                    'cash_session_id' => $session?->id,
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'income',
                    'category' => 'Penjualan',
                    'nominal' => $amount,
                    'note' => 'Pelunasan Hutang Service - ' . $transaction->invoice_number,
                    'recorded_at' => now()->toDateString(),
                    'impact_cash' => true,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

            Finance::create([
                'cash_session_id' => $session?->id,
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'income',
                'category' => 'Hutang',
                'nominal' => -$amount,
                'note' => 'Pengurang Piutang Service - ' . $transaction->invoice_number,
                'recorded_at' => now()->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'debt_direction' => 'in',
                'created_by' => auth()->id(),
            ]);

            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );
            $cashAccount->increment('balance', $amount);

            $service->addLog('Pelunasan hutang service: Rp ' . number_format($amount, 0, ',', '.'));
            $service->addLog('Status pembayaran service diperbarui: lunas');

            return [
                'remaining_after' => round(max((float) $transaction->total - $newPaidAmount, 0), 2),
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
            ],
        ]);
    }

    public function addItem(Request $request, Service $service): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'price_tier' => ['nullable', 'in:' . implode(',', [
                self::PRICE_TIER_REGULAR,
                self::PRICE_TIER_WHOLESALE,
                self::PRICE_TIER_RETAIL,
            ])],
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
                $selectedTier = $this->resolvePriceTierForService(
                    $service,
                    $validated['price_tier'] ?? null
                );
                $unitPrice = $this->resolveProductPriceByTier($product, $selectedTier);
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

        $service->tax_amount = $this->calculateInclusiveTaxAmount($service->subtotalBeforeTax(), (float) $service->tax_rate);
        $service->save();
        $this->syncPostedServiceTransaction($service);
        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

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

        $service->load(['customer', 'items.product', 'logs.user', 'photos', 'transaction']);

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
                $this->removeServicePhotoFiles($service);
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
            'logo_url' => is_string($logo) && $logo !== ''
                ? (Str::startsWith($logo, ['http', 'https']) ? $logo : asset($logo))
                : null,
        ];
    }


    protected function removeServicePhotoFiles(Service $service): void
    {
        Storage::disk('public')->deleteDirectory('service-photos/' . $service->id);
    }

    protected function removeServiceFinanceRecords(Service $service): void
    {
        $financeRecords = Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->get();

        $cashImpact = $financeRecords
            ->where('impact_cash', true)
            ->sum(function (Finance $finance): float {
                $nominal = (float) $finance->nominal;

                return $finance->type === 'expense' ? -$nominal : $nominal;
            });

        if (abs($cashImpact) > 0.00001) {
            $cashAccount = CashAccount::query()->firstOrCreate(
                ['name' => 'Kas Toko'],
                ['balance' => 0]
            );

            if ($cashImpact > 0) {
                $cashAccount->decrement('balance', $cashImpact);
            } else {
                $cashAccount->increment('balance', abs($cashImpact));
            }
        }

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
        $movements = StockMovement::where('source', 'service')
            ->where('reference', $service->id)
            ->get(['product_id', 'type', 'quantity']);

        $stockAdjustments = [];
        foreach ($movements as $movement) {
            $quantity = (int) $movement->quantity;
            $adjustment = $movement->type === StockMovement::TYPE_OUT ? $quantity : -$quantity;
            $stockAdjustments[$movement->product_id] = ($stockAdjustments[$movement->product_id] ?? 0) + $adjustment;
        }

        foreach ($stockAdjustments as $productId => $adjustment) {
            if ($adjustment === 0) {
                continue;
            }

            $product = Product::query()->lockForUpdate()->find($productId);

            if (! $product) {
                continue;
            }

            $product->stock = max(0, (int) $product->stock + $adjustment);
            $product->save();
        }

        DB::table('stock_movements')
            ->where('source', 'service')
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

    protected function resolvePriceTierForService(Service $service, ?string $requestedTier): string
    {
        if (in_array($requestedTier, [self::PRICE_TIER_REGULAR, self::PRICE_TIER_WHOLESALE, self::PRICE_TIER_RETAIL], true)) {
            return $requestedTier;
        }

        $category = strtolower(trim((string) ($service->customer?->category ?? '')));

        return match ($category) {
            'pelanggan pedagang besar' => self::PRICE_TIER_WHOLESALE,
            'pelanggan pedagang kecil' => self::PRICE_TIER_RETAIL,
            default => self::PRICE_TIER_REGULAR,
        };
    }

    protected function resolveProductPriceByTier(Product $product, string $tier): float
    {
        return match ($tier) {
            self::PRICE_TIER_WHOLESALE => (float) ($product->wholesale_price ?? $product->price),
            self::PRICE_TIER_RETAIL => (float) ($product->retail_price ?? $product->price),
            default => (float) $product->price,
        };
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

        $this->syncPostedServiceTransaction($service, $item);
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

            if (! CashSession::active()->exists()) {
                throw ValidationException::withMessages([
                    'payment_method' => 'Buka kas dahulu sebelum mencatat pembayaran service.',
                ]);
            }

            $items = $service->items()->with('product')->get();
            $subtotal = $service->subtotalBeforeTax();
            $taxAmount = $this->calculateInclusiveTaxAmount($subtotal, (float) $service->tax_rate);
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
                        'tax_rate' => $service->tax_rate,
                        'tax_amount' => $taxAmount,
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
                    'product_name' => $item->product?->name,
                    'product_sku' => $item->product?->sku,
                    'product_warranty_days' => $item->product?->warranty_days,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'discount' => 0,
                    'hpp' => $hpp,
                    'subtotal_hpp' => $subtotalHpp,
                    'total' => $item->total,
                ]);
            }

            if ($service->service_fee > 0) {
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => null,
                    'product_name' => 'Jasa Service',
                    'product_sku' => 'SERVICE-FEE',
                    'product_warranty_days' => 0,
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

            if ($taxAmount > 0) {
                Finance::create([
                    'reference_type' => 'service',
                    'reference_id' => $service->id,
                    'type' => 'expense',
                    'category' => 'PPN Keluaran',
                    'nominal' => $taxAmount,
                    'note' => 'PPN Service - ' . $transaction->invoice_number,
                    'recorded_at' => $transaction->created_at->toDateString(),
                    'impact_cash' => false,
                    'source' => 'service',
                    'created_by' => auth()->id(),
                ]);
            }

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

    protected function calculateInclusiveTaxAmount(float $amount, float $taxRate): float
    {
        $normalizedRate = max(0, min(100, $taxRate));
        $normalizedAmount = max(0, $amount);

        if ($normalizedRate <= 0 || $normalizedAmount <= 0) {
            return 0;
        }

        return round($normalizedAmount - ($normalizedAmount * (100 / (100 + $normalizedRate))), 2);
    }

    protected function syncPostedServiceTransaction(Service $service, ?ServiceItem $removedItem = null): void
    {
        $service->refresh()->load(['items.product', 'transaction.items']);
        $transaction = $service->transaction;

        if (! $transaction) {
            return;
        }

        if ($removedItem) {
            $transactionItem = $transaction->items()
                ->where('product_id', $removedItem->product_id)
                ->where('price', $removedItem->price)
                ->where('quantity', $removedItem->quantity)
                ->first();

            if (! $transactionItem) {
                $transactionItem = $transaction->items()->where('product_id', $removedItem->product_id)->orderByDesc('id')->first();
            }

            $transactionItem?->delete();
        }

        $subtotal = $service->subtotalBeforeTax();
        $taxAmount = $this->calculateInclusiveTaxAmount($subtotal, (float) $service->tax_rate);
        $paidAmount = $transaction->payment_method === 'debt'
            ? min((float) $transaction->paid_amount, $subtotal)
            : $subtotal;

        $transaction->update([
            'subtotal' => $subtotal,
            'tax_rate' => $service->tax_rate,
            'tax_amount' => $taxAmount,
            'total' => $subtotal,
            'paid_amount' => $paidAmount,
            'change_amount' => 0,
        ]);

        $service->updateQuietly(['tax_amount' => $taxAmount]);

        Finance::where('reference_type', 'service')->where('reference_id', $service->id)->where('category', 'PPN Keluaran')->delete();
        if ($taxAmount > 0) {
            Finance::create([
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'expense',
                'category' => 'PPN Keluaran',
                'nominal' => $taxAmount,
                'note' => 'PPN Service - ' . $transaction->invoice_number,
                'recorded_at' => $transaction->created_at->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);
        }

        $salesCategory = $transaction->payment_method === 'debt' ? 'Hutang' : 'Penjualan';
        $salesNote = $transaction->payment_method === 'debt' ? 'Piutang Service - ' : 'Pembayaran Service - ';
        $previousCashIncome = (float) Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->where('category', 'Penjualan')
            ->sum('nominal');
        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->whereIn('category', ['Penjualan', 'Hutang'])
            ->delete();

        Finance::create([
            'cash_session_id' => CashSession::active()->latest('opened_at')->first()?->id,
            'reference_type' => 'service',
            'reference_id' => $service->id,
            'type' => 'income',
            'category' => $salesCategory,
            'nominal' => $subtotal,
            'note' => $salesNote . $transaction->invoice_number,
            'recorded_at' => $transaction->created_at->toDateString(),
            'impact_cash' => $transaction->payment_method !== 'debt',
            'source' => 'service',
            'debt_direction' => $transaction->payment_method === 'debt' ? 'in' : null,
            'created_by' => auth()->id(),
        ]);

        if ($transaction->payment_method !== 'debt') {
            $cashAccount = CashAccount::query()->firstOrCreate(['name' => 'Kas Toko'], ['balance' => 0]);
            $cashAccount->increment('balance', $subtotal - $previousCashIncome);
        } elseif ($previousCashIncome > 0) {
            $cashAccount = CashAccount::query()->firstOrCreate(['name' => 'Kas Toko'], ['balance' => 0]);
            $cashAccount->decrement('balance', $previousCashIncome);
        }

        Finance::where('reference_type', 'service')
            ->where('reference_id', $service->id)
            ->whereIn('category', ['HPP', 'HPP Garansi'])
            ->delete();

        $hppTotals = ['HPP' => 0, 'HPP Garansi' => 0];
        foreach ($service->items as $serviceItem) {
            $category = $service->warranty_claim_id && (float) $serviceItem->price <= 0 ? 'HPP Garansi' : 'HPP';
            $hppTotals[$category] += (float) ($serviceItem->hpp ?? $serviceItem->product?->cost_price ?? 0) * (int) $serviceItem->quantity;
        }

        foreach ($hppTotals as $category => $nominal) {
            if ($nominal <= 0) {
                continue;
            }

            Finance::create([
                'reference_type' => 'service',
                'reference_id' => $service->id,
                'type' => 'expense',
                'category' => $category,
                'nominal' => $nominal,
                'note' => $category . ' Service - ' . $transaction->invoice_number,
                'recorded_at' => $transaction->created_at->toDateString(),
                'impact_cash' => false,
                'source' => 'service',
                'created_by' => auth()->id(),
            ]);
        }
    }


    protected function createServiceWarranty(Service $service): void
    {
        if ($service->warranty_days <= 0) {
            return;
        }

        if (Warranty::where('type', Warranty::TYPE_SERVICE)->where('reference_id', $service->id)->exists()) {
            return;
        }

        $startDate = ($service->picked_up_at ?? now())->copy()->startOfDay();

        Warranty::create([
            'type' => Warranty::TYPE_SERVICE,
            'reference_id' => $service->id,
            'customer_id' => $service->customer_id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $startDate->copy()->addDays($service->warranty_days)->toDateString(),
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


    protected function servicePhotoPayload(ServicePhoto $photo): array
    {
        return [
            'id' => $photo->id,
            'service_id' => $photo->service_id,
            'photo_path' => $photo->photo_path,
            'original_name' => $photo->original_name,
            'file_size' => $photo->file_size,
            'url' => $photo->url,
            'created_at' => $photo->created_at,
            'updated_at' => $photo->updated_at,
        ];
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
