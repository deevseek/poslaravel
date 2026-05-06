<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\CsvXlsxImportTrait;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use CsvXlsxImportTrait;

    private const CUSTOMER_CATEGORIES = [
        'pelanggan biasa',
        'pelanggan pedagang besar',
        'pelanggan pedagang kecil',
    ];

    public function index(Request $request): View
    {
        $search = $request->query('search');

        $customers = Customer::query()
            ->when($search, function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%' . $search . '%')
                        ->orWhere('category', 'like', '%' . $search . '%')
                        ->orWhere('email', 'like', '%' . $search . '%')
                        ->orWhere('phone', 'like', '%' . $search . '%')
                        ->orWhere('address', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function suggestions(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('query', ''));

        $suggestions = Customer::query()
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $query->where('name', 'like', '%' . $keyword . '%');
            })
            ->orderBy('name')
            ->limit(8)
            ->get(['id', 'name', 'phone'])
            ->map(fn (Customer $customer) => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
            ]);

        return response()->json([
            'data' => $suggestions,
        ]);
    }

    public function create(): View
    {
        $categories = self::CUSTOMER_CATEGORIES;

        return view('customers.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:' . implode(',', self::CUSTOMER_CATEGORIES)],
            'email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        $duplicateCustomer = null;

        if (!empty($validated['email']) || !empty($validated['phone'])) {
            $duplicateCustomer = Customer::query()
                ->where(function ($query) use ($validated): void {
                    $hasCondition = false;

                    if (!empty($validated['email'])) {
                        $query->where('email', $validated['email']);
                        $hasCondition = true;
                    }

                    if (!empty($validated['phone'])) {
                        if ($hasCondition) {
                            $query->orWhere('phone', $validated['phone']);
                        } else {
                            $query->where('phone', $validated['phone']);
                        }
                    }
                })
                ->first();
        }

        if ($duplicateCustomer) {
            return redirect()
                ->route('customers.create')
                ->with('duplicate_customer_alert', 'data pelanggan ini sudah ada di database dengan atas nama ' . $duplicateCustomer->name . ' nomer telp ' . ($duplicateCustomer->phone ?? '-'));
        }

        Customer::create($validated);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    public function show(Customer $customer): View
    {
        $services = $customer->services()
            ->withSum('items', 'total')
            ->latest('received_at')
            ->latest()
            ->get();

        $transactions = $customer->transactions()
            ->with('items.product')
            ->latest()
            ->get();

        return view('customers.show', compact('customer', 'services', 'transactions'));
    }

    public function print(Customer $customer): View
    {
        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'hours' => Setting::getValue(Setting::STORE_HOURS),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];

        return view('customers.print', compact('customer', 'store'));
    }

    public function edit(Customer $customer): View
    {
        $categories = self::CUSTOMER_CATEGORIES;

        return view('customers.edit', compact('customer', 'categories'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'in:' . implode(',', self::CUSTOMER_CATEGORIES)],
            'email' => ['nullable', 'email', 'max:255', 'unique:customers,email,' . $customer->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        $customer->update($validated);

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('success', 'Customer berhasil dihapus.');
    }

    /**
     * IMPORT CSV / XLSX / XLS
     */
    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $rows = $this->readSpreadsheetFile($request->file('csv'));
        } catch (\Throwable $e) {
            return redirect()
                ->route('customers.index')
                ->with('csv_errors', ['Gagal membaca file: ' . $e->getMessage()]);
        }

        if (empty($rows)) {
            return redirect()
                ->route('customers.index')
                ->with('csv_errors', ['File kosong atau tidak memiliki data.']);
        }

        /** ================= HEADER ================= */
        $headerRow = $rows[0] ?? null;

        if (!is_array($headerRow)) {
            return redirect()
                ->route('customers.index')
                ->with('csv_errors', ['Header tidak ditemukan atau format tidak valid.']);
        }

        $headerMap = $this->mapCsvHeaders($headerRow);

        if (!in_array('name', $headerMap, true)) {
            return redirect()
                ->route('customers.index')
                ->with('csv_errors', ['Kolom "name" wajib ada.']);
        }

        /** ================= DATA ================= */
        $errors = [];
        $created = 0;
        $updated = 0;
        $rowNumber = 1;

        foreach (array_slice($rows, 1) as $row) {
            $rowNumber++;

            if (!is_array($row)) {
                continue;
            }

            $data = $this->extractCsvRow($headerMap, $row);

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'category' => ['nullable', 'string', 'in:' . implode(',', self::CUSTOMER_CATEGORIES)],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());
                continue;
            }

            $validated = $validator->validated();

            if (!empty($validated['email'])) {
                $customer = Customer::updateOrCreate(
                    ['email' => $validated['email']],
                    [
                        'name' => $validated['name'],
                        'category' => $validated['category'] ?? 'pelanggan biasa',
                        'phone' => $validated['phone'] ?? null,
                        'address' => $validated['address'] ?? null,
                    ]
                );

                $customer->wasRecentlyCreated ? $created++ : $updated++;
            } else {
                Customer::create([
                    'name' => $validated['name'],
                    'category' => $validated['category'] ?? 'pelanggan biasa',
                    'email' => null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                ]);
                $created++;
            }
        }

        $redirect = redirect()->route('customers.index');

        if ($created || $updated) {
            $messages = [];
            if ($created) $messages[] = "{$created} customer ditambahkan";
            if ($updated) $messages[] = "{$updated} customer diperbarui";

            $redirect->with('csv_success', implode(', ', $messages) . '.');
        }

        if (!empty($errors)) {
            $redirect->with('csv_errors', $errors);
        }

        return $redirect;
    }

    /** ================= HELPERS ================= */

    private function mapCsvHeaders(array $headers): array
    {
        return array_map(function ($header) {
            $normalized = $this->normalizeCsvHeader((string)$header);

            return match ($normalized) {
                'nama' => 'name',
                'kategori', 'category' => 'category',
                'telepon', 'telp', 'no_hp', 'no_telp' => 'phone',
                'alamat' => 'address',
                default => $normalized,
            };
        }, $headers);
    }

    private function normalizeCsvHeader(string $header): string
    {
        return Str::of($header)
            ->lower()
            ->trim()
            ->replace([' ', '-'], '_')
            ->replaceMatches('/[^a-z0-9_]/', '')
            ->toString();
    }

    private function extractCsvRow(array $headerMap, array $row): array
    {
        $data = [];

        foreach ($headerMap as $index => $key) {
            if ($key === '') continue;

            $value = $row[$index] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $data[$key] = $value === '' ? null : $value;
        }

        return $data;
    }

    private function isEmptyRow(array $data): bool
    {
        foreach ($data as $value) {
            if ($value !== null && $value !== '') {
                return false;
            }
        }
        return true;
    }
}
