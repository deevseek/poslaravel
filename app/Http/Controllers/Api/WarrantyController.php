<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warranty;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class WarrantyController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Warranty::refreshExpired();

        $query = Warranty::with('customer')->latest();

        if ($request->filled('search')) {
            $search = mb_strtolower(trim((string) $request->input('search')));
            $query->where(function ($builder) use ($search): void {
                $like = "%{$search}%";
                $builder->whereRaw('LOWER(status) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(type) LIKE ?', [$like]);
            });
        }

        $perPage = $request->integer('per_page', 15);
        $warranties = $query->paginate($perPage);

        return response()->json([
            'data' => $warranties->items(),
            'meta' => [
                'current_page' => $warranties->currentPage(),
                'last_page' => $warranties->lastPage(),
                'per_page' => $warranties->perPage(),
                'total' => $warranties->total(),
                'from' => $warranties->firstItem(),
                'to' => $warranties->lastItem(),
            ],
            'links' => [
                'first' => $warranties->url(1),
                'last' => $warranties->url($warranties->lastPage()),
                'prev' => $warranties->previousPageUrl(),
                'next' => $warranties->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:' . implode(',', Warranty::types())],
            'reference_id' => ['required', 'integer'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:' . implode(',', Warranty::statuses())],
            'max_claims' => ['nullable', 'integer', 'min:1'],
            'claims_used' => ['nullable', 'integer', 'min:0'],
            'coverage_json' => ['nullable'],
        ]);

        $validated['coverage_json'] = $this->normalizeCoveragePayload($validated['coverage_json'] ?? null);

        $warranty = Warranty::create($validated)->load('customer');

        return response()->json(['data' => $warranty], 201);
    }

    public function show(Warranty $warranty): JsonResponse
    {
        Warranty::refreshExpired();

        $warranty->load([
            'customer',
            'claims.serviceJob',
            'claims.logs.changedBy',
            'claims.approvedBy',
        ]);

        return response()->json(['data' => $warranty]);
    }

    public function update(Request $request, Warranty $warranty): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:' . implode(',', Warranty::types())],
            'reference_id' => ['sometimes', 'integer'],
            'customer_id' => ['sometimes', 'nullable', 'exists:customers,id'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'in:' . implode(',', Warranty::statuses())],
            'max_claims' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'claims_used' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'coverage_json' => ['sometimes', 'nullable'],
        ]);

        if (array_key_exists('coverage_json', $validated)) {
            $validated['coverage_json'] = $this->normalizeCoveragePayload($validated['coverage_json']);
        }

        if (array_key_exists('start_date', $validated) || array_key_exists('end_date', $validated)) {
            $startDate = $validated['start_date'] ?? $warranty->start_date?->toDateString();
            $endDate = $validated['end_date'] ?? $warranty->end_date?->toDateString();

            if ($startDate !== null && $endDate !== null && $endDate < $startDate) {
                return response()->json([
                    'message' => 'The end date field must be a date after or equal to start date.',
                    'errors' => [
                        'end_date' => ['The end date field must be a date after or equal to start date.'],
                    ],
                ], 422);
            }
        }

        $warranty->update($validated);

        return response()->json(['data' => $warranty->fresh('customer')]);
    }

    public function destroy(Warranty $warranty): JsonResponse
    {
        $warranty->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function normalizeCoveragePayload(mixed $coverage): array|null
    {
        if ($coverage === null || $coverage === '') {
            return null;
        }

        if (is_array($coverage)) {
            return $coverage;
        }

        if (is_string($coverage)) {
            $decoded = json_decode($coverage, true);

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                throw ValidationException::withMessages([
                    'coverage_json' => ['The coverage json field must contain valid JSON object or array.'],
                ]);
            }

            return $decoded;
        }

        throw ValidationException::withMessages([
            'coverage_json' => ['The coverage json field must contain valid JSON object or array.'],
        ]);
    }
}
