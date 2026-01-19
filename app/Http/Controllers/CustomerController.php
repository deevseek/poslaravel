<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\CsvXlsxImportTrait;
use App\Models\Customer;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CustomerController extends Controller
{
    use CsvXlsxImportTrait;

    public function index(): View
    {
        $customers = Customer::orderBy('name')->paginate(10);

        return view('customers.index', compact('customers'));
    }

    public function create(): View
    {
        return view('customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:customers,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        Customer::create($validated);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil ditambahkan.');
    }

    public function show(Customer $customer): View
    {
        return view('customers.show', compact('customer'));
    }

    public function print(Customer $customer): View
    {
        $store = [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
        ];

        return view('customers.print', compact('customer', 'store'));
    }

    public function edit(Customer $customer): View
    {
        return view('customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:customers,email,' . $customer->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
        ]);

        $customer->update($validated);

        return redirect()->route('customers.index')->with('success', 'Customer berhasil diperbarui.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer berhasil dihapus.');
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt,xlsx,xls'],
        ]);

        try {
            $allRows = $this->readSpreadsheetFile($request->file('csv'));
        } catch (\Exception $e) {
            return redirect()->route('customers.index')->with('csv_errors', ["Gagal membaca file: {$e->getMessage()}"]);
        }

        if (empty($allRows)) {
            return redirect()->route('customers.index')->with('csv_errors', ['File kosong atau tidak memiliki data.']);
        }

        // Convert first row (header) to ensure it's strings
        $headerRow = $this->convertCellsToValues($allRows[0]);

        if (! $headerRow) {
            return redirect()->route('customers.index')->with('csv_errors', ['Header tidak ditemukan.']);
        }

        $headerMap = $this->mapCsvHeaders($headerRow);

        if (! in_array('name', $headerMap, true)) {
            return redirect()->route('customers.index')->with('csv_errors', ['Kolom "name" wajib ada.']);
        }

        $errors = [];
        $created = 0;
        $updated = 0;
        $rowNumber = 1;

        // Process data rows (skip header)
        foreach (array_slice($allRows, 1) as $excelRow) {
            $rowNumber++;
            $row = $this->convertCellsToValues($excelRow);
            $data = $this->extractCsvRow($headerMap, $row);

            if ($this->isEmptyRow($data)) {
                continue;
            }

            $validator = Validator::make($data, [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'address' => ['nullable', 'string'],
            ]);

            if ($validator->fails()) {
                $errors[] = "Baris {$rowNumber}: " . implode(', ', $validator->errors()->all());
                continue;
            }

            $validated = $validator->validated();

            if (! empty($validated['email'])) {
                $customer = Customer::updateOrCreate(
                    ['email' => $validated['email']],
                    [
                        'name' => $validated['name'],
                        'phone' => $validated['phone'] ?? null,
                        'address' => $validated['address'] ?? null,
                    ]
                );

                if ($customer->wasRecentlyCreated) {
                    $created++;
                } else {
                    $updated++;
                }
            } else {
                Customer::create([
                    'name' => $validated['name'],
                    'email' => null,
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                ]);
                $created++;
            }
        }

        $redirect = redirect()->route('customers.index');

        if ($created > 0 || $updated > 0) {
            $messages = [];

            if ($created > 0) {
                $messages[] = "{$created} customer ditambahkan";
            }

            if ($updated > 0) {
                $messages[] = "{$updated} customer diperbarui";
            }

            $redirect = $redirect->with('csv_success', implode(', ', $messages) . '.');
        }

        if (! empty($errors)) {
            $redirect = $redirect->with('csv_errors', $errors);
        }

        return $redirect;
    }

    private function mapCsvHeaders(array $headers): array
    {
        return array_map(function (?string $header) {
            $normalized = $this->normalizeCsvHeader($header ?? '');

            return match ($normalized) {
                'nama' => 'name',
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
            if ($key === '') {
                continue;
            }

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
