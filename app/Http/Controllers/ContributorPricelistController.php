<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\CsvXlsxImportTrait;
use App\Models\ContributorPricelist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class ContributorPricelistController extends Controller
{
    use CsvXlsxImportTrait;

    public function index(): View
    {
        $search = trim((string) request('search', ''));
        $priceChange = strtoupper(trim((string) request('price_change', '')));
        $currentUserId = request()->user()?->id;

        $pricelists = ContributorPricelist::query()
            ->with('uploader:id,name')
            ->when($currentUserId, fn ($query) => $query->where('uploaded_by_user_id', $currentUserId))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery->where('importer_name', 'like', "%{$search}%")
                        ->orWhere('product_name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('unit', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%");
                });
            })
            ->when(in_array($priceChange, ['UP', 'DOWN'], true), function ($query) use ($priceChange) {
                $query->where('unit', $priceChange);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('contributor.pricelists.index', compact('pricelists', 'search', 'priceChange'));
    }

    public function create(): View
    {
        return view('contributor.pricelists.create');
    }


    public function downloadTemplate()
    {
        $fileName = 'format-pricelist-contributor.xlsx';
        $relativePath = 'templates/'.$fileName;

        if (! Storage::disk('local')->exists($relativePath)) {
            $absolutePath = Storage::disk('local')->path($relativePath);
            $directory = dirname($absolutePath);

            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $writer = new XlsxWriter();
            $writer->openToFile($absolutePath);
            $writer->addRow(Row::fromValues(['MERK', 'TYPE', 'DETAIL', 'HARGA']));
            $writer->addRow(Row::fromValues(['Contoh Merk', 'Contoh Type', 'Contoh detail produk', 100000]));
            $writer->close();
        }

        return Storage::disk('local')->download($relativePath, $fileName);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'importer_name' => ['required', 'string', 'max:120'],
            'product_name' => ['required', 'string', 'max:160'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['uploaded_by_user_id'] = $request->user()?->id;

        ContributorPricelist::create($data);

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil ditambahkan.');
    }

    public function import(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'xlsx' => ['required', 'file', 'mimes:xlsx'],
        ]);

        try {
            $rows = $this->readSpreadsheetFile($validated['xlsx']);
        } catch (\Throwable $e) {
            return back()->withErrors(['xlsx' => $e->getMessage()])->withInput();
        }

        if (count($rows) < 2) {
            return back()->withErrors(['xlsx' => 'File kosong atau tidak memiliki data.'])->withInput();
        }

        $inserted = 0;
        $updated = 0;
        $upCount = 0;
        $downCount = 0;
        $unchangedCount = 0;

        foreach (array_slice($rows, 1) as $row) {
            $merk = trim((string) ($row[0] ?? ''));
            $type = trim((string) ($row[1] ?? ''));
            $detail = trim((string) ($row[2] ?? ''));
            $hargaRaw = trim((string) ($row[3] ?? ''));

            if ($merk === '' && $type === '' && $detail === '' && $hargaRaw === '') {
                continue;
            }

            $normalized = preg_replace('/[^\d,\.]/', '', $hargaRaw) ?? '';
            $normalized = str_replace('.', '', $normalized);
            $normalized = str_replace(',', '.', $normalized);

            if ($merk === '' || $type === '' || $normalized === '' || ! is_numeric($normalized)) {
                continue;
            }

            $newPrice = (float) $normalized;
            $notesValue = $detail !== '' ? $detail : null;

            $merkNormalized = mb_strtolower($merk);
            $typeNormalized = mb_strtolower($type);
            $notesNormalized = $notesValue !== null ? mb_strtolower($notesValue) : null;

            $existing = ContributorPricelist::query()
                ->whereRaw('LOWER(TRIM(importer_name)) = ?', [$merkNormalized])
                ->whereRaw('LOWER(TRIM(product_name)) = ?', [$typeNormalized])
                ->where(function ($query) use ($notesValue, $notesNormalized) {
                    if ($notesValue === null) {
                        $query->whereNull('notes')->orWhereRaw("TRIM(notes) = ''");

                        return;
                    }

                    $query->whereRaw('LOWER(TRIM(notes)) = ?', [$notesNormalized]);
                })
                ->latest('id')
                ->first();

            $priceChangeUnit = null;

            if ($existing) {
                if ($newPrice > (float) $existing->price) {
                    $upCount++;
                    $priceChangeUnit = 'UP';
                } elseif ($newPrice < (float) $existing->price) {
                    $downCount++;
                    $priceChangeUnit = 'DOWN';
                } else {
                    $existing->update([
                        'uploaded_by_user_id' => $request->user()?->id,
                    ]);

                    $unchangedCount++;
                }
            }

            ContributorPricelist::create([
                'importer_name' => $merk,
                'product_name' => $type,
                'sku' => null,
                'unit' => $priceChangeUnit,
                'price' => $newPrice,
                'notes' => $notesValue,
                'uploaded_by_user_id' => $request->user()?->id,
            ]);

            $inserted++;
        }

        if ($inserted === 0) {
            return back()->withErrors(['xlsx' => 'Tidak ada baris valid yang bisa diproses. Pastikan kolom berisi MERK, TYPE, DETAIL, HARGA.'])->withInput();
        }

        return redirect()->route('contributor.pricelists.index')->with(
            'success',
            "Import pricelist selesai. {$inserted} baris ditambahkan (UP: {$upCount}, DOWN: {$downCount}, Tetap: {$unchangedCount})."
        );
    }

    public function edit(ContributorPricelist $pricelist): View
    {
        return view('contributor.pricelists.edit', compact('pricelist'));
    }

    public function update(Request $request, ContributorPricelist $pricelist): RedirectResponse
    {
        $data = $request->validate([
            'importer_name' => ['required', 'string', 'max:120'],
            'product_name' => ['required', 'string', 'max:160'],
            'sku' => ['nullable', 'string', 'max:100'],
            'unit' => ['nullable', 'string', 'max:50'],
            'price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['uploaded_by_user_id'] = $request->user()?->id;

        $pricelist->update($data);

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil diperbarui.');
    }

    public function destroy(ContributorPricelist $pricelist): RedirectResponse
    {
        $pricelist->delete();

        return redirect()->route('contributor.pricelists.index')->with('success', 'Data pricelist berhasil dihapus.');
    }

    public function destroyAll(Request $request): RedirectResponse
    {
        $deletedCount = ContributorPricelist::query()
            ->where('uploaded_by_user_id', $request->user()?->id)
            ->delete();

        if ($deletedCount === 0) {
            return redirect()->route('contributor.pricelists.index')->with('success', 'Tidak ada data upload yang perlu dihapus.');
        }

        return redirect()->route('contributor.pricelists.index')->with('success', "Berhasil menghapus {$deletedCount} data upload pricelist sekaligus.");
    }
}
