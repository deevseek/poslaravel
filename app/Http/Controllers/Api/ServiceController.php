<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Finance;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Warranty;
use App\Services\ServiceWhatsAppNotification;
use App\Services\WhatsAppService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

class ServiceController extends BaseApiResourceController
{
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
