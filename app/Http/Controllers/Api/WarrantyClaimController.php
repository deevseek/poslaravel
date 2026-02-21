<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarrantyClaimController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = WarrantyClaim::query()
            ->with(['warranty.customer', 'approvedBy', 'serviceJob'])
            ->latest();

        if ($request->filled('search')) {
            $search = mb_strtolower(trim((string) $request->input('search')));
            $like = "%{$search}%";

            $query->where(function ($builder) use ($like): void {
                $builder->whereRaw('LOWER(status) LIKE ?', [$like])
                    ->orWhereRaw('CAST(warranty_id AS CHAR) LIKE ?', [$like])
                    ->orWhereRaw('LOWER(technician_notes) LIKE ?', [$like]);
            });
        }

        if ($request->filled('status') && in_array($request->input('status'), WarrantyClaim::statuses(), true)) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('warranty_id')) {
            $query->where('warranty_id', $request->integer('warranty_id'));
        }

        $perPage = $request->integer('per_page', 15);
        $claims = $query->paginate($perPage);

        return response()->json([
            'data' => $claims->items(),
            'meta' => [
                'current_page' => $claims->currentPage(),
                'last_page' => $claims->lastPage(),
                'per_page' => $claims->perPage(),
                'total' => $claims->total(),
                'from' => $claims->firstItem(),
                'to' => $claims->lastItem(),
            ],
            'links' => [
                'first' => $claims->url(1),
                'last' => $claims->url($claims->lastPage()),
                'prev' => $claims->previousPageUrl(),
                'next' => $claims->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'warranty_id' => ['required', 'exists:warranties,id'],
            'claim_date' => ['required', 'date'],
            'technician_notes' => ['required', 'string'],
            'status' => ['sometimes', 'in:' . implode(',', WarrantyClaim::statuses())],
            'resolution' => ['sometimes', 'nullable', 'string'],
            'approved_by' => ['sometimes', 'nullable', 'exists:users,id'],
            'approved_at' => ['sometimes', 'nullable', 'date'],
            'rejected_reason' => ['sometimes', 'nullable', 'string'],
            'closed_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $warranty = Warranty::query()->findOrFail($validated['warranty_id']);

        if (! $warranty->canBeClaimed()) {
            return response()->json([
                'message' => 'Garansi tidak dapat diklaim saat ini.',
            ], 422);
        }

        $hasActiveClaim = $warranty->claims()
            ->whereIn('status', WarrantyClaim::activeStatuses())
            ->exists();

        if ($hasActiveClaim) {
            return response()->json([
                'message' => 'Garansi ini masih memiliki klaim aktif.',
            ], 422);
        }

        $claim = DB::transaction(function () use ($validated, $request, $warranty): WarrantyClaim {
            $status = $validated['status'] ?? WarrantyClaim::STATUS_SUBMITTED;

            $claim = $warranty->claims()->create([
                'claim_date' => $validated['claim_date'],
                'technician_notes' => $validated['technician_notes'],
                'status' => $status,
                'resolution' => $validated['resolution'] ?? null,
                'approved_by' => $validated['approved_by'] ?? null,
                'approved_at' => $validated['approved_at'] ?? null,
                'rejected_reason' => $validated['rejected_reason'] ?? null,
                'closed_at' => $validated['closed_at'] ?? null,
            ]);

            $claim->logs()->create([
                'old_status' => null,
                'new_status' => $status,
                'changed_by' => $request->user()?->id,
                'notes' => $validated['technician_notes'],
            ]);

            return $claim;
        });

        return response()->json([
            'data' => $claim->load(['warranty.customer', 'approvedBy', 'serviceJob', 'logs.changedBy']),
        ], 201);
    }

    public function show(WarrantyClaim $warrantyClaim): JsonResponse
    {
        $warrantyClaim->load(['warranty.customer', 'approvedBy', 'serviceJob', 'service', 'logs.changedBy']);

        return response()->json([
            'data' => $warrantyClaim,
        ]);
    }

    public function update(Request $request, WarrantyClaim $warrantyClaim): JsonResponse
    {
        $validated = $request->validate([
            'claim_date' => ['sometimes', 'date'],
            'technician_notes' => ['sometimes', 'string'],
            'status' => ['sometimes', 'in:' . implode(',', WarrantyClaim::statuses())],
            'resolution' => ['sometimes', 'nullable', 'string'],
            'approved_by' => ['sometimes', 'nullable', 'exists:users,id'],
            'approved_at' => ['sometimes', 'nullable', 'date'],
            'rejected_reason' => ['sometimes', 'nullable', 'string'],
            'closed_at' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string'],
        ]);

        DB::transaction(function () use ($validated, $warrantyClaim, $request): void {
            $newStatus = $validated['status'] ?? null;
            unset($validated['status']);

            $notes = $validated['notes'] ?? null;
            unset($validated['notes']);

            if ($validated !== []) {
                $warrantyClaim->update($validated);
            }

            if ($newStatus !== null) {
                $warrantyClaim->transitionStatus(
                    $newStatus,
                    $notes,
                    $request->user()?->id
                );
            }
        });

        return response()->json([
            'data' => $warrantyClaim->fresh(['warranty.customer', 'approvedBy', 'serviceJob', 'service', 'logs.changedBy']),
        ]);
    }

    public function destroy(WarrantyClaim $warrantyClaim): JsonResponse
    {
        $warrantyClaim->delete();

        return response()->json([
            'message' => 'Deleted.',
        ]);
    }
}
