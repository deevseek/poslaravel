<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\StockOpnameLog;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

class StockMovementController extends Controller
{
    public function index(): View
    {
        $movements = StockMovement::with('product.category')->latest()->paginate(15);
        $products = Product::orderBy('name')->get();

        return view('stock-movements.index', compact('movements', 'products'));
    }

    public function opname(): View
    {
        $products = Product::with('category')->orderBy('name')->get();
        $stockOpnames = StockOpname::with('user')
            ->withCount('items')
            ->latest()
            ->paginate(10);

        return view('stock-movements.opname', compact('products', 'stockOpnames'));
    }

    public function exportOpnameAuditXlsx()
    {
        $products = Product::with('category')->orderBy('name')->get();
        $filename = 'posisi-stok-opname-' . now()->format('Ymd-His') . '.xlsx';
        $relativePath = 'exports/' . $filename;
        $absolutePath = Storage::disk('local')->path($relativePath);
        $directory = dirname($absolutePath);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $writer = new XlsxWriter();
        $writer->openToFile($absolutePath);
        $writer->addRow(Row::fromValues([
            'ID Produk',
            'SKU',
            'Nama Produk',
            'Kategori',
            'Stok Sistem',
            'Stok Fisik (isi saat audit)',
            'Selisih (fisik - sistem)',
            'Status',
            'Catatan Audit',
        ]));

        foreach ($products as $product) {
            $writer->addRow(Row::fromValues([
                $product->id,
                $product->sku,
                $product->name,
                $product->category?->name ?? '-',
                (int) $product->stock,
                '',
                '',
                'Belum Dicek',
                '',
            ]));
        }

        $writer->close();

        return response()->download($absolutePath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:in,out'],
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        StockMovement::create($validated);

        return redirect()->route('stock-movements.index')->with('success', 'Pergerakan stok berhasil dicatat.');
    }

    public function storeOpnameDraft(Request $request): RedirectResponse
    {
        $products = Product::orderBy('name')->get();

        $validated = $request->validate([
            'physical_stock' => ['required', 'array'],
            'physical_stock.*' => ['required', 'integer', 'min:0'],
        ]);

        $missingProducts = $products->pluck('id')->diff(array_keys($validated['physical_stock']));
        if ($missingProducts->isNotEmpty()) {
            return redirect()
                ->back()
                ->withErrors(['physical_stock' => 'Semua produk wajib diisi stok fisik.'])
                ->withInput();
        }

        $stockOpname = DB::transaction(function () use ($products, $validated) {
            $opname = StockOpname::create([
                'status' => StockOpname::STATUS_DRAFT,
                'counted_at' => Carbon::now()->toDateString(),
                'user_id' => auth()->id(),
            ]);

            $items = $products->map(function (Product $product) use ($validated, $opname) {
                $physical = (int) $validated['physical_stock'][$product->id];
                $system = (int) $product->stock;
                $difference = $physical - $system;
                $status = $difference === 0
                    ? StockOpnameItem::STATUS_MATCH
                    : ($difference > 0 ? StockOpnameItem::STATUS_OVER : StockOpnameItem::STATUS_LESS);

                return [
                    'stock_opname_id' => $opname->id,
                    'product_id' => $product->id,
                    'system_stock' => $system,
                    'physical_stock' => $physical,
                    'difference' => $difference,
                    'status' => $status,
                    'cost_price' => (float) $product->cost_price,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            })->all();

            StockOpnameItem::insert($items);

            StockOpnameLog::create([
                'stock_opname_id' => $opname->id,
                'user_id' => auth()->id(),
                'action' => 'draft_created',
                'description' => 'Draft stock opname dibuat.',
                'metadata' => [
                    'total_products' => count($items),
                ],
            ]);

            return $opname;
        });

        return redirect()
            ->route('stock-movements.opname')
            ->with('success', "Draft stock opname #{$stockOpname->id} berhasil disimpan.");
    }

    public function finalizeOpname(StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status === StockOpname::STATUS_FINAL) {
            return redirect()
                ->back()
                ->withErrors(['stock_opname' => 'Stock opname sudah difinalisasi.']);
        }

        DB::transaction(function () use ($stockOpname) {
            $stockOpname->load('items.product');
            $totalIn = 0;
            $totalOut = 0;
            $totalValue = 0;

            foreach ($stockOpname->items as $item) {
                $difference = (int) $item->difference;
                if ($difference === 0) {
                    continue;
                }

                $type = $difference > 0 ? StockMovement::TYPE_IN : StockMovement::TYPE_OUT;
                $quantity = abs($difference);
                $noteDate = $stockOpname->counted_at->format('d M Y');

                StockMovement::create([
                    'product_id' => $item->product_id,
                    'type' => $type,
                    'source' => 'STOCK_OPNAME',
                    'reference' => $stockOpname->id,
                    'quantity' => $quantity,
                    'note' => "Penyesuaian stock opname tanggal {$noteDate}",
                ]);

                if ($difference > 0) {
                    $totalIn += $quantity;
                } else {
                    $totalOut += $quantity;
                }

                $totalValue += $quantity * (float) $item->cost_price;
            }

            $stockOpname->update([
                'status' => StockOpname::STATUS_FINAL,
                'document_number' => StockOpname::generateDocumentNumber($stockOpname->counted_at->copy()),
                'finalized_at' => now(),
                'total_products' => $stockOpname->items->count(),
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'total_value' => $totalValue,
            ]);

            StockOpnameLog::create([
                'stock_opname_id' => $stockOpname->id,
                'user_id' => auth()->id(),
                'action' => 'finalized',
                'description' => 'Stock opname difinalisasi dan menghasilkan penyesuaian stok.',
                'metadata' => [
                    'total_in' => $totalIn,
                    'total_out' => $totalOut,
                    'total_value' => $totalValue,
                ],
            ]);
        });

        return redirect()
            ->route('stock-movements.opname')
            ->with('success', 'Stock opname berhasil difinalisasi dan pergerakan stok tercatat.');
    }

    public function showOpnameReport(StockOpname $stockOpname): View
    {
        $stockOpname->load(['items.product', 'user', 'logs.user']);

        StockOpnameLog::create([
            'stock_opname_id' => $stockOpname->id,
            'user_id' => auth()->id(),
            'action' => 'report_viewed',
            'description' => 'Laporan stock opname dilihat.',
        ]);

        return view('stock-movements.opname-report', [
            'stockOpname' => $stockOpname,
        ]);
    }

    public function printOpnameReport(StockOpname $stockOpname)
    {
        if ($stockOpname->status !== StockOpname::STATUS_FINAL) {
            return redirect()
                ->back()
                ->withErrors(['stock_opname' => 'Laporan hanya bisa dicetak untuk stock opname final.']);
        }

        $stockOpname->load(['items.product', 'user']);

        $store = $this->buildStoreProfile();
        $store['logo_path'] = $this->resolveLogoPath($store['logo'] ?? null);

        $pdf = Pdf::loadView('stock-movements.opname-report-pdf', [
            'stockOpname' => $stockOpname,
            'store' => $store,
            'printedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $filename = $stockOpname->document_number
            ? 'laporan-stock-opname-' . $stockOpname->document_number . '.pdf'
            : 'laporan-stock-opname.pdf';

        return $pdf->stream($filename);
    }

    private function buildStoreProfile(): array
    {
        return [
            'name' => Setting::getValue(Setting::STORE_NAME, config('app.name')),
            'address' => Setting::getValue(Setting::STORE_ADDRESS),
            'phone' => Setting::getValue(Setting::STORE_PHONE),
            'email' => Setting::getValue(Setting::STORE_EMAIL),
            'logo' => Setting::getValue(Setting::STORE_LOGO_PATH),
        ];
    }

    private function resolveLogoPath(?string $logoPath): ?string
    {
        if (! $logoPath) {
            return null;
        }

        if (is_file($logoPath)) {
            return $logoPath;
        }

        $normalized = ltrim($logoPath, '/');
        $candidate = public_path($normalized);

        return is_file($candidate) ? $candidate : null;
    }
}
