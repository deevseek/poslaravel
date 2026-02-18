<?php

namespace App\Http\Controllers\Api;

use App\Models\CashSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CashSessionController extends BaseApiResourceController
{
    protected string $model = CashSession::class;

    protected array $searchable = ['note'];

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());

        if (CashSession::active()->exists()) {
            return response()->json([
                'message' => 'Masih ada kas yang belum ditutup.',
            ], 422);
        }

        $session = CashSession::create([
            'opening_balance' => $validated['opening_balance'],
            'note' => $validated['note'] ?? null,
            'opened_at' => $validated['opened_at'] ?? now(),
            'closed_at' => $validated['closed_at'] ?? null,
            'closing_balance' => $validated['closing_balance'] ?? null,
        ]);

        if (! empty($session->closed_at) && empty($session->closing_balance)) {
            $session->update([
                'closing_balance' => $this->calculateClosingBalance($session),
            ]);
        }

        return response()->json([
            'data' => $session->fresh(),
        ], 201);
    }

    public function update(Request $request): JsonResponse
    {
        $session = $this->findModel($request);
        $validated = $request->validate($this->rules());

        $session->fill($validated);

        if (array_key_exists('closed_at', $validated) && ! empty($validated['closed_at']) && empty($validated['closing_balance'])) {
            $session->closing_balance = $this->calculateClosingBalance($session);
        }

        $session->save();

        return response()->json([
            'data' => $session->fresh(),
        ]);
    }

    protected function rules(): array
    {
        $isCreate = request()->isMethod('post');

        return [
            'opening_balance' => [$isCreate ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'closing_balance' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'opened_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date', 'after_or_equal:opened_at'],
        ];
    }

    protected function calculateClosingBalance(CashSession $session): float
    {
        $income = $session->finances()
            ->withoutProductAssets()
            ->where('type', 'income')
            ->sum('nominal');

        $expense = $session->finances()
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->sum('nominal');

        return (float) $session->opening_balance + (float) $income - (float) $expense;
    }
}
