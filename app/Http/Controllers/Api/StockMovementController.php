<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockMovementController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StockMovement::with('product.category')->latest();

        if ($request->filled('search')) {
            $search = (string) $request->input('search');
            $query->where(function ($movementQuery) use ($search): void {
                $movementQuery->where('reference', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('source', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($productQuery) use ($search): void {
                        $productQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        $perPage = $request->integer('per_page', 15);
        $movements = $query->paginate($perPage);

        return response()->json([
            'data' => $movements->items(),
            'meta' => [
                'current_page' => $movements->currentPage(),
                'last_page' => $movements->lastPage(),
                'per_page' => $movements->perPage(),
                'total' => $movements->total(),
                'from' => $movements->firstItem(),
                'to' => $movements->lastItem(),
            ],
            'links' => [
                'first' => $movements->url(1),
                'last' => $movements->url($movements->lastPage()),
                'prev' => $movements->previousPageUrl(),
                'next' => $movements->nextPageUrl(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'source' => ['nullable', 'string', 'max:100'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $movement = StockMovement::create($validated);
        $movement->load('product.category');

        return response()->json([
            'data' => $movement,
        ], 201);
    }

    public function show(StockMovement $stockMovement): JsonResponse
    {
        $stockMovement->load('product.category');

        return response()->json([
            'data' => $stockMovement,
        ]);
    }

    public function update(Request $request, StockMovement $stockMovement): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:in,out'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'source' => ['sometimes', 'nullable', 'string', 'max:100'],
            'reference' => ['sometimes', 'nullable', 'string', 'max:100'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $stockMovement->update($validated);
        $stockMovement->load('product.category');

        return response()->json([
            'data' => $stockMovement,
        ]);
    }

    public function destroy(StockMovement $stockMovement): JsonResponse
    {
        $stockMovement->delete();

        return response()->json([
            'message' => 'Pergerakan stok berhasil dihapus.',
        ]);
    }
}
