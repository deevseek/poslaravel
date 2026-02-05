<?php

namespace App\Http\Controllers\Api;

use App\Models\Customer;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends BaseApiResourceController
{
    protected string $model = Service::class;

    public function index(Request $request): JsonResponse
    {
        $search = $request->query('search');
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
        ]);

        $service->fill($validated);
        $service->save();

        $service->addLog('Data service diperbarui');
        $service->load(['customer', 'items.product', 'logs.user', 'transaction']);

        return response()->json([
            'data' => $service,
        ]);
    }
}
