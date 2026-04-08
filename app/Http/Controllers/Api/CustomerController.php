<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    private const CUSTOMER_CATEGORIES = [
        'pelanggan biasa',
        'pelanggan pedagang besar',
        'pelanggan pedagang kecil',
    ];

    // GET /api/v1/customers
    public function index(Request $request)
    {
        $query = Customer::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%");
        }

        $perPage = $request->per_page ?? 15;
        $customers = $query->paginate($perPage);

        return response()->json([
            'data' => $customers->items(),
            'meta' => [
                'current_page' => $customers->currentPage(),
                'last_page' => $customers->lastPage(),
                'per_page' => $customers->perPage(),
                'total' => $customers->total(),
                'from' => $customers->firstItem(),
                'to' => $customers->lastItem(),
            ],
            'links' => [
                'first' => $customers->url(1),
                'last' => $customers->url($customers->lastPage()),
                'prev' => $customers->previousPageUrl(),
                'next' => $customers->nextPageUrl(),
            ],
        ]);
    }

    // GET /api/v1/customers/{id}
    public function show(Customer $customer)
    {
        return response()->json(['data' => $customer]);
    }

    // POST /api/v1/customers
    public function store(Request $request)
    {
        $request->merge($this->normalizedInput($request));

        $validated = $request->validate([
            'name' => 'required|string',
            'category' => 'required|string|in:' . implode(',', self::CUSTOMER_CATEGORIES),
            'email' => 'nullable|email|unique:customers',
            'phone' => 'nullable|string',
            'address' => 'nullable|string',
        ]);

        $customer = Customer::create($validated);

        return response()->json(['data' => $customer], 201);
    }

    // PATCH /api/v1/customers/{id}
    public function update(Request $request, Customer $customer)
    {
        $request->merge($this->normalizedInput($request));

        $validated = $request->validate([
            'name' => 'sometimes|string',
            'category' => 'sometimes|string|in:' . implode(',', self::CUSTOMER_CATEGORIES),
            'email' => 'sometimes|nullable|email|unique:customers,email,' . $customer->id,
            'phone' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',
        ]);

        $customer->update($validated);

        return response()->json(['data' => $customer]);
    }

    // DELETE /api/v1/customers/{id}
    public function destroy(Customer $customer)
    {
        $customer->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    private function normalizedInput(Request $request): array
    {
        $input = collect($request->all())
            ->only(['name', 'category', 'email', 'phone', 'address'])
            ->all();

        foreach ($input as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            $value = trim($value);
            $input[$key] = $value === '' ? null : $value;
        }

        return $input;
    }
}
