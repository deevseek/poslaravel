<?php

namespace App\Http\Controllers\Api;

use App\Models\CashSession;
use App\Models\Finance;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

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

        $session = DB::transaction(function () use ($validated): CashSession {
            CashSession::query()->update(['active' => null]);

            return CashSession::create([
                'opening_balance' => $validated['opening_balance'],
                'note' => $validated['note'] ?? null,
                'opened_at' => $validated['opened_at'] ?? now(),
                'opened_by_id' => auth()->id(),
                'closed_at' => $validated['closed_at'] ?? null,
                'active' => empty($validated['closed_at']) ? 1 : null,
                'closing_balance' => $validated['closing_balance'] ?? null,
                'counted_cash' => $validated['counted_cash'] ?? null,
                'expected_cash' => null,
                'discrepancy' => null,
                'closing_note' => $validated['closing_note'] ?? null,
            ]);
        });

        if (! empty($session->closed_at) && empty($session->closing_balance)) {
            $session->update([
                'closing_balance' => $this->calculateClosingBalance($session),
            ]);
        }

        return response()->json([
            'data' => $this->sessionPayload($session->fresh()),
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $perPage = $request->integer('per_page', 20);
        $sessions = CashSession::query()
            ->with(['openedBy:id,name', 'closedBy:id,name'])
            ->latest('opened_at')
            ->paginate($perPage);

        $data = array_map(
            fn (CashSession $session): array => $this->sessionPayload($session),
            $sessions->items(),
        );

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
        ]);
    }

    public function expenses(Request $request, CashSession $session): JsonResponse
    {
        $session = CashSession::findOrFail($request->route('cashSession'));
        Gate::authorize('finance.view', Finance::class);

        $perPage = $request->integer('per_page', 50);
        $finances = $session->finances()
            ->where('type', 'expense')
            ->latest('recorded_at')
            ->paginate($perPage);

        return response()->json([
            'data' => $finances->items(),
            'meta' => [
                'current_page' => $finances->currentPage(),
                'last_page' => $finances->lastPage(),
                'per_page' => $finances->perPage(),
                'total' => $finances->total(),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $session = $this->findModel($request);
        $isClosing = $request->filled('closed_at');

        if ($isClosing && ! $request->filled('counted_cash')) {
            return response()->json([
                'message' => 'Uang diterima di meja wajib diisi saat menutup kas.',
            ], 422);
        }

        $validated = $request->validate($this->rules());

        if ($isClosing && empty($validated['counted_cash'])) {
            return response()->json([
                'message' => 'Uang diterima di meja wajib diisi saat menutup kas.',
            ], 422);
        }

        unset(
            $validated['opening_balance'],
            $validated['closing_balance'],
            $validated['active'],
        );

        if ($session->closed_at !== null && empty($validated['closed_at'])) {
            return response()->json([
                'message' => 'Session kas yang sudah ditutup tidak bisa dibuka kembali.',
            ], 422);
        }

        $session->fill($validated);

        if ($isClosing) {
            $session->closed_by_id = auth()->id();
            $session->expected_cash = $this->calculateClosingBalance($session);
            $session->counted_cash = (float) $validated['counted_cash'];
            $session->discrepancy = round(
                $session->counted_cash - (float) $session->expected_cash,
                2,
            );
            $session->closing_balance = $session->counted_cash;
            $session->active = null;
        } else {
            $session->closed_by_id = null;
            $session->expected_cash = null;
            $session->counted_cash = null;
            $session->discrepancy = null;
            $session->closing_note = $validated['closing_note'] ?? $session->closing_note;
        }

        $session->save();

        return response()->json([
            'data' => $this->sessionPayload($session->fresh()),
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        $session = $this->findModel($request);

        return response()->json([
            'data' => $this->sessionPayload($session->fresh()),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $session = $this->findModel($request);
        Gate::authorize('cash_session.delete', $session);

        if ($session->active) {
            return response()->json([
                'message' => 'Kas yang masih terbuka tidak bisa dihapus.',
            ], 422);
        }

        $session->delete();

        return response()->json(['message' => 'Sesi kas berhasil dihapus.']);
    }

    protected function rules(): array
    {
        $isCreate = request()->isMethod('post');
        $isClosing = request()->has('closed_at') && ! empty(request('closed_at'));

        return [
            'opening_balance' => [$isCreate ? 'required' : 'sometimes', 'numeric', 'min:0'],
            'closing_balance' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
            'opened_at' => ['nullable', 'date'],
            'closed_at' => ['nullable', 'date', 'after_or_equal:opened_at'],
            'counted_cash' => [$isClosing ? 'required' : 'nullable', 'numeric', 'min:0'],
            'closing_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function calculateClosingBalance(CashSession $session): float
    {
        return $this->cashTotals($session)['expected_cash'];
    }

    /** @return array{cash_sales: float, cash_expenses: float, expected_cash: float} */
    protected function cashTotals(CashSession $session): array
    {
        $cashSales = (float) $session->finances()
            ->withoutProductAssets()
            ->where('type', 'income')
            ->where('impact_cash', true)
            ->sum('nominal');

        $cashExpenses = (float) $session->finances()
            ->where('type', 'expense')
            ->where('impact_cash', true)
            ->sum('nominal');

        return [
            'cash_sales' => $cashSales,
            'cash_expenses' => $cashExpenses,
            'expected_cash' => (float) $session->opening_balance + $cashSales - $cashExpenses,
        ];
    }

    /** @return array<string, mixed> */
    protected function sessionPayload(CashSession $session): array
    {
        $totals = $this->cashTotals($session);
        $expected = $session->active || $session->expected_cash === null
            ? $totals['expected_cash']
            : $session->expected_cash;

        return array_merge($session->toArray(), [
            'opened_by' => [
                'id' => $session->opened_by_id,
                'name' => $session->openedBy?->name,
            ],
            'closed_by' => $session->closed_by_id === null
                ? null
                : [
                    'id' => $session->closed_by_id,
                    'name' => $session->closedBy?->name,
                ],
            'cash_sales' => $totals['cash_sales'],
            'cash_expenses' => $totals['cash_expenses'],
            'expected_cash' => $expected,
        ]);
    }
}
